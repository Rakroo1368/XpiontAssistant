<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/sms/bulk/BulkSmsPhoneNormalizer.php';
// SmsFactory (providers, template parser) is loaded lazily in sendOne(): call ingestion only needs the normalizer.

/**
 * Automatic SMS for inbound calls.
 *
 * push.php calls enqueueForCall() for every INBOUND call that reaches central_calls; the cron worker
 * (cron/inbound_call_sms_worker.php) calls processPending() to actually send. Nothing here may break
 * call ingestion, so callers wrap enqueueForCall() in try/catch.
 *
 * Rules:
 *  - the call's source server must have inbound_sms_enabled = 1
 *  - the caller must be an Iranian mobile number
 *  - the branch comes from the queue, then from the dialled extension (same rule as call journeys)
 *  - the template comes from an active "inbound-call" category assigned to that branch (or public),
 *    preferring the variant that matches the caller (known customer / unknown number), newest first
 *  - one template is sent to one number once (UNIQUE template_id + phone); a failed one is retried
 *    on the number's next call
 */
final class InboundCallSmsService
{
    public const CATEGORY_KEY = 'inbound-call';
    private const MAX_ATTEMPTS = 3;
    private const STUCK_AFTER_MINUTES = 10;

    public function enqueueForCall(int $centralCallId): array
    {
        $call = fetch_one(
            "SELECT id, source_server_id, src, dst, queue, call_type FROM central_calls WHERE id = ? LIMIT 1",
            [$centralCallId]
        );
        if (!$call) return $this->ignored('CALL_NOT_FOUND');
        if (strtoupper(trim((string)$call['call_type'])) !== 'INBOUND') return $this->ignored('NOT_INBOUND');

        $server = fetch_one(
            "SELECT id, is_active, inbound_sms_enabled FROM source_servers WHERE id = ? LIMIT 1",
            [(int)$call['source_server_id']]
        );
        if (!$server || (int)$server['is_active'] !== 1 || (int)$server['inbound_sms_enabled'] !== 1) {
            return $this->ignored('SERVER_DISABLED');
        }

        $phoneInfo = BulkSmsPhoneNormalizer::normalize((string)($call['src'] ?? ''));
        if (!$phoneInfo['valid']) return $this->ignored('NOT_MOBILE');
        $phone = (string)$phoneInfo['phone'];
        require_once __DIR__ . '/ContactRegistry.php';
        global $mysqli;
        if ((new ContactRegistry($mysqli))->isBlocked($phone)) return $this->ignored('BLOCKED_CONTACT');

        $branchId = $this->resolveBranchId((int)$call['source_server_id'], (string)($call['queue'] ?? ''), (string)($call['dst'] ?? ''));
        if ($branchId === null) return $this->ignored('BRANCH_NOT_FOUND');

        $customerId = $this->findCustomerId($phone);
        $template = $this->pickTemplate($branchId, $customerId !== null);
        if (!$template) return $this->ignored('NO_TEMPLATE');

        $insert = execute_query(
            "INSERT IGNORE INTO inbound_call_sms_log
                (central_call_id, source_server_id, branch_id, template_id, customer_id, phone, status)
             VALUES (?, ?, ?, ?, ?, ?, 'pending')",
            [$centralCallId, (int)$call['source_server_id'], $branchId, (int)$template['id'], $customerId, $phone]
        );
        if (!empty($insert['success']) && (int)($insert['affected_rows'] ?? 0) === 1) {
            return ['status' => 'queued', 'template_id' => (int)$template['id'], 'phone' => $phone];
        }

        // Already known for this template+number: only a previously failed one is given another chance.
        $retry = execute_query(
            "UPDATE inbound_call_sms_log
             SET status = 'pending', attempts = 0, error = NULL, central_call_id = ?, branch_id = ?, customer_id = ?
             WHERE template_id = ? AND phone = ? AND status = 'failed'",
            [$centralCallId, $branchId, $customerId, (int)$template['id'], $phone]
        );
        if (!empty($retry['success']) && (int)($retry['affected_rows'] ?? 0) === 1) {
            return ['status' => 'queued', 'template_id' => (int)$template['id'], 'phone' => $phone, 'retry' => true];
        }
        return $this->ignored('ALREADY_SENT_OR_QUEUED');
    }

    /** Sends up to $limit pending messages. Returns counters. */
    public function processPending(int $limit = 20): array
    {
        $stats = ['sent' => 0, 'failed' => 0, 'retry' => 0, 'skipped' => 0];

        execute_query(
            "UPDATE inbound_call_sms_log SET status = 'pending'
             WHERE status = 'processing' AND claimed_at < (NOW() - INTERVAL " . self::STUCK_AFTER_MINUTES . " MINUTE)"
        );

        $rows = fetch_all(
            "SELECT id FROM inbound_call_sms_log WHERE status = 'pending' ORDER BY id ASC LIMIT " . max(1, $limit)
        );
        foreach ($rows as $row) {
            $claim = execute_query(
                "UPDATE inbound_call_sms_log
                 SET status = 'processing', attempts = attempts + 1, claimed_at = NOW()
                 WHERE id = ? AND status = 'pending'",
                [(int)$row['id']]
            );
            if (empty($claim['success']) || (int)($claim['affected_rows'] ?? 0) !== 1) {
                $stats['skipped']++;
                continue;
            }
            $outcome = $this->sendOne((int)$row['id']);
            $stats[$outcome]++;
        }
        return $stats;
    }

    public function defaultAccountId(): ?int
    {
        $row = fetch_one("SELECT default_sms_account_id FROM inbound_call_sms_settings WHERE id = 1 LIMIT 1");
        $id = (int)($row['default_sms_account_id'] ?? 0);
        return $id > 0 ? $id : null;
    }

    /** @return 'sent'|'failed'|'retry' */
    private function sendOne(int $logId): string
    {
        $log = fetch_one("SELECT * FROM inbound_call_sms_log WHERE id = ? LIMIT 1", [$logId]);
        if (!$log) return 'failed';

        $messageRowId = null;
        try {
            require_once BASE_PATH . '/app/sms/SmsFactory.php';
            $accountId = $this->defaultAccountId();
            $account = $accountId !== null
                ? fetch_one("SELECT id FROM sms_panel_accounts WHERE id = ? AND is_active = 1 LIMIT 1", [$accountId])
                : null;
            if (!$account) {
                // A configuration problem, not a delivery failure: keep the message pending and do not burn its attempts.
                execute_query("UPDATE inbound_call_sms_log SET attempts = GREATEST(attempts - 1, 0) WHERE id = ?", [$logId]);
                return $this->finish($logId, 0, $accountId === null ? 'NO_DEFAULT_ACCOUNT' : 'DEFAULT_ACCOUNT_INACTIVE', null);
            }

            $template = fetch_one(
                "SELECT st.template_text FROM sms_templates st
                 INNER JOIN template_categories tc ON tc.id = st.category_id
                 WHERE st.id = ? AND st.is_active = 1 AND tc.is_active = 1 LIMIT 1",
                [(int)$log['template_id']]
            );
            if (!$template) {
                return $this->finish($logId, self::MAX_ATTEMPTS, 'TEMPLATE_INACTIVE', null);
            }

            $phone = (string)$log['phone'];
            $branchId = (int)$log['branch_id'];
            $customerId = $log['customer_id'] !== null ? (int)$log['customer_id'] : null;
            $data = $customerId !== null
                ? buildSmsTemplateVariables($customerId, $branchId)
                : buildBranchSmsTemplateVariables($branchId, $phone);
            if (!$data) {
                return $this->finish($logId, self::MAX_ATTEMPTS, 'VARIABLES_NOT_AVAILABLE', null);
            }
            $data['PhoneNumber'] = $phone;
            if (trim((string)($data['Name'] ?? '')) === '') $data['Name'] = 'مشتری گرامی';
            if (($data['Gender'] ?? '') === 'نامشخص') $data['Gender'] = '';

            $text = parse_sms_template((string)$template['template_text'], $data);
            $segments = sms_segments($text);
            $panelInfo = SmsFactory::get_active_panel($accountId);
            $sms = SmsFactory::create($accountId);

            $insert = execute_query(
                "INSERT INTO sms_messages
                    (sender_user_id, receiver_number, panel_id, sms_account_id, template_id, message_text,
                     status, segments, sender_ip, created_at, customer_id)
                 VALUES (NULL, ?, ?, ?, ?, ?, 'pending', ?, 'inbound-call', NOW(), ?)",
                [$phone, (int)($panelInfo['id'] ?? 0), $accountId, (int)$log['template_id'], $text, $segments, $customerId],
                true
            );
            $messageRowId = (int)($insert['last_id'] ?? 0);
            if ($messageRowId <= 0) throw new RuntimeException('SMS_ROW_NOT_CREATED');

            $result = $sms->sendOneToMany([$phone], $text);
            if ($result && isset($result['success']) && $result['success'] == 1) {
                update_sms_message_status($messageRowId, 'sent', $result, $result['credit'] ?? null, $result['sms_ids'][0] ?? null);
                execute_query(
                    "UPDATE inbound_call_sms_log SET status = 'sent', sms_message_id = ?, error = NULL, processed_at = NOW() WHERE id = ?",
                    [$messageRowId, $logId]
                );
                return 'sent';
            }

            $error = (string)($result['message'] ?? $result['code'] ?? 'GATEWAY_ERROR');
            update_sms_message_status($messageRowId, 'failed', is_array($result) ? $result : [], null, null, null, $error);
            return $this->finish($logId, (int)$log['attempts'], $error, $messageRowId);
        } catch (Throwable $e) {
            error_log('[InboundCallSms] log #' . $logId . ': ' . $e->getMessage());
            if ($messageRowId) {
                try { update_sms_message_status($messageRowId, 'failed', ['exception' => $e->getMessage()], null, null, null, 'EXCEPTION'); } catch (Throwable $ignored) {}
            }
            return $this->finish($logId, (int)$log['attempts'], mb_substr($e->getMessage(), 0, 200), $messageRowId);
        }
    }

    /** Records a failed attempt: back to pending while attempts remain, otherwise failed. */
    private function finish(int $logId, int $attempts, string $error, ?int $messageRowId): string
    {
        $final = $attempts >= self::MAX_ATTEMPTS;
        execute_query(
            "UPDATE inbound_call_sms_log
             SET status = ?, error = ?, sms_message_id = COALESCE(?, sms_message_id), processed_at = IF(?, NOW(), processed_at)
             WHERE id = ?",
            [$final ? 'failed' : 'pending', mb_substr($error, 0, 250), $messageRowId, $final ? 1 : 0, $logId]
        );
        return $final ? 'failed' : 'retry';
    }

    private function resolveBranchId(int $sourceServerId, string $queue, string $extension): ?int
    {
        $queue = trim($queue);
        if ($queue !== '') {
            $row = fetch_one(
                "SELECT branch_id FROM phone_queues WHERE source_server_id = ? AND queue_number = ? AND is_active = 1 LIMIT 1",
                [$sourceServerId, $queue]
            );
            if ($row) return (int)$row['branch_id'];
        }
        $extension = trim($extension);
        if ($extension !== '') {
            $row = fetch_one(
                "SELECT branch_id FROM phone_extensions WHERE source_server_id = ? AND extension = ? AND is_active = 1 LIMIT 1",
                [$sourceServerId, $extension]
            );
            if ($row) return (int)$row['branch_id'];
        }
        return null;
    }

    private function findCustomerId(string $phone): ?int
    {
        $digits = substr($phone, 1); // 9123456789
        $row = fetch_one(
            "SELECT id FROM customers_tb WHERE deleted_at IS NULL AND customer_phone_number IN (?, ?, ?, ?, ?) LIMIT 1",
            [$phone, $digits, '+98' . $digits, '98' . $digits, '0098' . $digits]
        );
        return $row ? (int)$row['id'] : null;
    }

    private function pickTemplate(int $branchId, bool $knownCustomer): ?array
    {
        $variant = $knownCustomer ? 'known_customer' : 'unknown_customer';
        $row = fetch_one(
            "SELECT st.id
             FROM sms_templates st
             INNER JOIN template_categories tc ON tc.id = st.category_id
             WHERE st.is_active = 1 AND tc.is_active = 1 AND tc.category_key = ?
               AND st.call_variant IN (?, 'any')
               AND (NOT EXISTS (SELECT 1 FROM template_category_branches tcb WHERE tcb.category_id = tc.id)
                    OR EXISTS (SELECT 1 FROM template_category_branches tcb WHERE tcb.category_id = tc.id AND tcb.branch_id = ?))
             ORDER BY (st.call_variant = ?) DESC, st.id DESC
             LIMIT 1",
            [self::CATEGORY_KEY, $variant, $branchId, $variant]
        );
        return $row ?: null;
    }

    private function ignored(string $reason): array
    {
        return ['status' => 'ignored', 'reason' => $reason];
    }
}
