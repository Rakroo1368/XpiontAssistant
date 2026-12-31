<?php

require_once __DIR__ . '/BulkSmsProviderFactory.php';

final class BulkSmsQueueWorker
{
    private mysqli $db;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    public function runOne(): array
    {
        $this->closeExpiredLocksAsUnknown();
        $token = $this->uuid();
        $this->db->begin_transaction();
        try {
            $row = $this->db->query("SELECT id, dispatch_id, job_type
                FROM sms_bulk_queue
                WHERE status='pending' AND available_at <= NOW()
                ORDER BY available_at, id LIMIT 1 FOR UPDATE")->fetch_assoc();
            if (!$row) {
                $this->db->commit();
                return ['worked' => false];
            }
            $queueId = (int)$row['id'];
            $dispatchId = (int)$row['dispatch_id'];
            $jobType = (string)$row['job_type'];
            $lock = $this->db->prepare("UPDATE sms_bulk_queue
                SET status='processing', lock_token=?, locked_at=NOW(), started_at=COALESCE(started_at,NOW()),
                    attempt_count=attempt_count+1
                WHERE id=? AND status='pending'");
            $lock->bind_param('si', $token, $queueId);
            if (!$lock->execute() || $lock->affected_rows !== 1) {
                throw new RuntimeException('قفل‌کردن کار صف ناموفق بود');
            }
            $lock->close();
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }

        try {
            $dispatchStmt = $this->db->prepare("SELECT d.*,
                (
                    d.created_by IS NULL OR EXISTS(
                        SELECT 1 FROM user_regions ur
                        INNER JOIN regions r ON r.id=ur.region_id AND r.is_active=1
                        WHERE ur.user_id=d.created_by AND ur.region_id=d.region_id
                    )
                ) AS creator_region_allowed,
                (
                    EXISTS(
                        SELECT 1
                        FROM branch_sms_accounts ba
                        INNER JOIN branches b ON b.id=ba.branch_id AND b.is_active=1
                        INNER JOIN user_regions ur ON ur.user_id=d.created_by AND ur.region_id=b.region_id
                        INNER JOIN regions r ON r.id=b.region_id AND r.is_active=1
                        WHERE ba.sms_account_id=d.sms_account_id AND ba.is_active=1
                    )
                    OR (
                        d.created_by IS NULL AND EXISTS(
                            SELECT 1
                            FROM branch_sms_accounts ba
                            INNER JOIN branches b ON b.id=ba.branch_id AND b.is_active=1
                            INNER JOIN regions r ON r.id=b.region_id AND r.is_active=1
                            WHERE ba.sms_account_id=d.sms_account_id
                              AND ba.is_active=1 AND b.region_id=d.region_id
                        )
                    )
                ) AS account_region_allowed
                FROM sms_bulk_dispatches d WHERE d.id=?");
            $dispatchStmt->bind_param('i', $dispatchId);
            $dispatchStmt->execute();
            $dispatch = $dispatchStmt->get_result()->fetch_assoc();
            $dispatchStmt->close();
            if (!$dispatch) {
                throw new RuntimeException('کمپین مرتبط با کار صف پیدا نشد');
            }
            if (empty($dispatch['creator_region_allowed'])) {
                throw new RuntimeException('دسترسی کاربر ایجادکننده به منطقه کمپین دیگر معتبر نیست؛ ارسال به پنل انجام نشد');
            }
            if (empty($dispatch['account_region_allowed'])) {
                throw new RuntimeException('حساب پنل دیگر به شعبه فعالی در مناطق مجاز کاربر ایجادکننده متصل نیست؛ ارسال به پنل انجام نشد');
            }

            // گیرندگانی که پس از زمان‌بندی مسدود شده‌اند ارسال نمی‌شوند.
            require_once __DIR__ . '/../../services/ContactRegistry.php';
            $blockStmt = $this->db->prepare("UPDATE sms_bulk_message_reports r
                JOIN contacts_tb c ON c.phone_normalized = CONVERT(r.recipient_number USING utf8mb4) COLLATE utf8mb4_general_ci
                SET r.status='cancelled', r.error_message='عدم تمایل یا شماره غیرفعال'
                WHERE r.queue_id=? AND c.deleted_at IS NULL AND c.comm_status<>'allowed'");
            $blockStmt->bind_param('i', $queueId);
            $blockStmt->execute();
            $blockStmt->close();

            $recStmt = $this->db->prepare("SELECT id, recipient_number, recipient_fullname
                FROM sms_bulk_message_reports WHERE queue_id=? AND status<>'cancelled' ORDER BY id");
            $recStmt->bind_param('i', $queueId);
            $recStmt->execute();
            $reports = $recStmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $recStmt->close();
            if (!$reports) {
                throw new RuntimeException('گیرنده‌ای برای این کار صف ثبت نشده است');
            }
            $phones = array_column($reports, 'recipient_number');

            $selected = BulkSmsProviderFactory::create(
                $this->db,
                (int)$dispatch['panel_id'],
                (int)$dispatch['sms_account_id'],
                (int)$dispatch['sender_number_id']
            );
            $provider = $selected['provider'];

            if ($jobType === 'file_upload') {
                // Prepare the file before renewing the lease so the lease window
                // starts as close as possible to the external provider request.
                $path = $this->makeCsv($phones);
                try {
                    $this->renewLockBeforeProviderCall($queueId, $token);
                    $result = $provider->send($phones, (string)$dispatch['message_text'], (string)$dispatch['sender_number'], [
                        'method' => 'file',
                        'file_path' => $path,
                        'timeout' => 240,
                    ]);
                } finally {
                    if (is_file($path)) {
                        @unlink($path);
                    }
                }
            } else {
                // Renew immediately before the external side effect. The adapters
                // have bounded cURL timeouts (60/90 seconds in current implementations).
                $this->renewLockBeforeProviderCall($queueId, $token);
                $result = $provider->send($phones, (string)$dispatch['message_text'], (string)$dispatch['sender_number'], [
                    'method' => 'webservice',
                ]);
            }

            // $success = !empty($result['success']);
            // $safeRetry = array_key_exists('safe_to_retry', $result) && $result['safe_to_retry'] === true;
            // $bulkIds = array_values(array_map('strval', $result['bulk_ids'] ?? []));
            // $references = array_values(array_map('strval', $result['references'] ?? []));
            // // $mapping = !empty($result['reference_mapping_confirmed']) && count($references) === count($reports);
            // $mapping =
            //     !empty($result['reference_mapping_confirmed'])
            //     && count($references) === count($reports)
            //     && count($references) === count(array_unique($references));
            $success = !empty($result['success']);

            $safeRetry = array_key_exists('safe_to_retry', $result)
                && $result['safe_to_retry'] === true;

            $bulkIds = array_values(
                array_map('strval', $result['bulk_ids'] ?? [])
            );

            $recipientReferences = $result['recipient_references'] ?? [];

            $mapping = false;

            // بررسی صحت ارتباط شماره و شناسه
            if (
                $success
                && !empty($result['reference_mapping_confirmed'])
                && is_array($recipientReferences)
                && count($recipientReferences) === count($reports)
            ) {
                $mapping = true;

                $usedReferences = [];

                foreach ($reports as $i => $report) {
                    $item = $recipientReferences[$i] ?? null;

                    if (
                        !is_array($item)
                        || !isset($item['phone'], $item['reference'])
                        || (string)$item['phone'] !== (string)$report['recipient_number']
                        || (string)$item['reference'] === ''
                        || isset($usedReferences[(string)$item['reference']])
                    ) {
                        $mapping = false;
                        break;
                    }

                    $usedReferences[(string)$item['reference']] = true;
                }
            }

            $providerId = count($bulkIds) === 1 ? $bulkIds[0] : null;

            $this->db->begin_transaction();

            $untrackableSuccess = $success && (
                ($selected['class_name'] === 'negar' && !$mapping)
                || ($selected['class_name'] === 'mediana' && !$providerId)
            );
            $status = !$success
                ? ($safeRetry ? 'failed' : 'unknown')
                : ($untrackableSuccess ? 'unknown' : 'submitted');
            $error = !$success
                ? (
                    ($result['retry_category'] ?? null) === 'connection'
                        ? '[connection] ' . (string)($result['message'] ?? 'خطای اتصال به پنل پیامک')
                        : (string)($result['message'] ?? 'ارسال ناموفق یا نامشخص')
                )
                : ($untrackableSuccess
                    ? 'پذیرش درخواست قطعی است، اما شناسه قابل پیگیری به دست نیامد؛ بررسی دستی لازم است'
                    : null);
            $response = json_encode(
                $result['data'] ?? $result['raw'] ?? null,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            $bulkJson = json_encode($bulkIds, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $queueStatus = $status;

            // Fence stale workers: claim the queue row with the exact token before
            // writing any recipient result. The row lock remains held until commit.
            $queueUpdate = $this->db->prepare("UPDATE sms_bulk_queue
                SET status=?, provider_bulk_ids=?, last_error=?, completed_at=NOW(), lock_token=NULL
                WHERE id=? AND status='processing' AND lock_token=?");
            if (!$queueUpdate) {
                throw new RuntimeException('آماده‌سازی ثبت نتیجه صف ناموفق بود: ' . $this->db->error);
            }
            $queueUpdate->bind_param('sssis', $queueStatus, $bulkJson, $error, $queueId, $token);
            if (!$queueUpdate->execute()) {
                $queueError = $queueUpdate->error;
                $queueUpdate->close();
                throw new RuntimeException('ثبت نتیجه صف ناموفق بود: ' . $queueError);
            }
            $ownedQueueRow = $queueUpdate->affected_rows === 1;
            $queueUpdate->close();
            if (!$ownedQueueRow) {
                throw new RuntimeException('اعتبار قفل Worker منقضی شده یا این کار به Worker دیگری واگذار شده است؛ نتیجه قدیمی ثبت نشد');
            }

            $update = $this->db->prepare("UPDATE sms_bulk_message_reports
                SET status=?, provider_bulk_id=?, provider_reference=?, error_message=?, provider_response=?, attempt_count=attempt_count+1
                WHERE id=? AND queue_id=? AND status IN ('pending','processing')");
            if (!$update) {
                throw new RuntimeException('آماده‌سازی ثبت گزارش گیرنده ناموفق بود: ' . $this->db->error);
            }
            foreach ($reports as $i => $report) {
                $ref = $mapping ? (string)$recipientReferences[$i]['reference'] : null;
                $reportId = (int)$report['id'];
                $update->bind_param(
                    'sssssii',
                    $status,
                    $providerId,
                    $ref,
                    $error,
                    $response,
                    $reportId,
                    $queueId
                );
                if (!$update->execute() || $update->affected_rows !== 1) {
                    $updateError = $update->error ?: 'وضعیت گزارش تغییر کرده یا گزارش متعلق به این صف نیست';
                    $update->close();
                    throw new RuntimeException('ثبت نتیجه گیرنده ناموفق بود: ' . $updateError);
                }
            }
            $update->close();

            $existingStmt = $this->db->prepare("SELECT provider_bulk_ids FROM sms_bulk_dispatches WHERE id=?");
            $existingStmt->bind_param('i', $dispatchId);
            $existingStmt->execute();
            $existingRaw = $existingStmt->get_result()->fetch_assoc()['provider_bulk_ids'] ?? null;
            $existingStmt->close();
            $allIds = json_decode((string)$existingRaw, true);
            if (!is_array($allIds)) $allIds = [];
            foreach ($bulkIds as $bulkId) {
                if ($bulkId !== '' && !in_array($bulkId, $allIds, true)) $allIds[] = $bulkId;
            }
            $allIdsJson = json_encode($allIds, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $saveIds = $this->db->prepare("UPDATE sms_bulk_dispatches SET provider_bulk_ids=? WHERE id=?");
            $saveIds->bind_param('si', $allIdsJson, $dispatchId);
            $saveIds->execute();
            $saveIds->close();

            $this->refreshDispatch($dispatchId);
            $this->db->commit();
            return ['worked' => true, 'queue_id' => $queueId, 'dispatch_id' => $dispatchId, 'status' => $queueStatus];
        } catch (Throwable $e) {
            $this->db->rollback();
            $this->markUnknown($queueId, $token, $e->getMessage());
            throw $e;
        }
    }

    private function renewLockBeforeProviderCall(int $queueId, string $token): void
    {
        // Do not resurrect an already-expired lease. A stale worker must stop
        // before it can initiate a new external provider request.
        $renew = $this->db->prepare("UPDATE sms_bulk_queue
            SET locked_at=NOW()
            WHERE id=? AND status='processing' AND lock_token=?
              AND locked_at >= NOW() - INTERVAL 15 MINUTE");
        if (!$renew) {
            throw new RuntimeException('آماده‌سازی تمدید قفل Worker ناموفق بود: ' . $this->db->error);
        }
        $renew->bind_param('is', $queueId, $token);
        if (!$renew->execute()) {
            $error = $renew->error;
            $renew->close();
            throw new RuntimeException('تمدید قفل Worker ناموفق بود: ' . $error);
        }
        $renew->close();

        // Verify ownership separately because MySQL may report zero changed rows
        // when locked_at was already set to the current second.
        $verify = $this->db->prepare("SELECT id
            FROM sms_bulk_queue
            WHERE id=? AND status='processing' AND lock_token=?
              AND locked_at >= NOW() - INTERVAL 15 MINUTE
            LIMIT 1");
        if (!$verify) {
            throw new RuntimeException('بررسی قفل تمدیدشده Worker ناموفق بود: ' . $this->db->error);
        }
        $verify->bind_param('is', $queueId, $token);
        if (!$verify->execute()) {
            $error = $verify->error;
            $verify->close();
            throw new RuntimeException('بررسی قفل تمدیدشده Worker ناموفق بود: ' . $error);
        }
        $owned = (bool)$verify->get_result()->fetch_assoc();
        $verify->close();

        if (!$owned) {
            throw new RuntimeException('قفل این کار منقضی شده یا به Worker دیگری واگذار شده است؛ درخواست جدیدی به پنل ارسال نشد');
        }
    }

    private function closeExpiredLocksAsUnknown(): void
    {
        // Provider request timeouts in the current adapters are at most 240 seconds.
        // Keep a much larger lease window so a normal slow request is not mistaken
        // for a dead worker. Expiry is still conservative: the result becomes unknown,
        // never automatically re-queued.
        $this->db->begin_transaction();
        try {
            $expired = $this->db->query("SELECT id, dispatch_id, lock_token
                FROM sms_bulk_queue
                WHERE status='processing'
                  AND locked_at < NOW() - INTERVAL 15 MINUTE
                ORDER BY id
                FOR UPDATE");
            if (!$expired) {
                throw new RuntimeException('خواندن قفل‌های منقضی‌شده ناموفق بود: ' . $this->db->error);
            }

            $dispatchIds = [];
            $queueUpdate = $this->db->prepare("UPDATE sms_bulk_queue
                SET status='unknown',
                    last_error='مهلت اجرای Worker سپری شده است؛ نتیجه ارسال نامشخص است و ارسال خودکار تکرار نمی‌شود',
                    completed_at=NOW(), lock_token=NULL
                WHERE id=? AND status='processing' AND lock_token=?");
            $reportUpdate = $this->db->prepare("UPDATE sms_bulk_message_reports
                SET status='unknown',
                    error_message='مهلت اجرای Worker سپری شده است؛ برای جلوگیری از ارسال تکراری، بررسی وضعیت پنل لازم است'
                WHERE queue_id=? AND status IN ('pending','processing')");
            if (!$queueUpdate || !$reportUpdate) {
                throw new RuntimeException('آماده‌سازی تعیین تکلیف قفل منقضی‌شده ناموفق بود: ' . $this->db->error);
            }

            while ($row = $expired->fetch_assoc()) {
                $queueId = (int)$row['id'];
                $dispatchId = (int)$row['dispatch_id'];
                $lockToken = (string)$row['lock_token'];

                $queueUpdate->bind_param('is', $queueId, $lockToken);
                if (!$queueUpdate->execute()) {
                    throw new RuntimeException('تغییر وضعیت قفل منقضی‌شده ناموفق بود: ' . $queueUpdate->error);
                }
                if ($queueUpdate->affected_rows !== 1) {
                    continue;
                }

                $reportUpdate->bind_param('i', $queueId);
                if (!$reportUpdate->execute()) {
                    throw new RuntimeException('به‌روزرسانی گزارش‌های قفل منقضی‌شده ناموفق بود: ' . $reportUpdate->error);
                }
                $dispatchIds[$dispatchId] = true;
            }
            $queueUpdate->close();
            $reportUpdate->close();
            $expired->free();

            foreach (array_keys($dispatchIds) as $dispatchId) {
                $this->refreshDispatch((int)$dispatchId);
            }

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    private function makeCsv(array $phones): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'bulk_sms_');
        if ($tmp === false) {
            throw new RuntimeException('ساخت فایل موقت ناموفق بود');
        }
        $path = $tmp . '.csv';
        rename($tmp, $path);
        $handle = fopen($path, 'wb');
        if (!$handle) {
            @unlink($path);
            throw new RuntimeException('ایجاد CSV ناموفق بود');
        }
        fputcsv($handle, ['phone_number']);
        foreach ($phones as $phone) {
            fputcsv($handle, [(string)$phone]);
        }
        fclose($handle);
        return $path;
    }

    private function markUnknown(int $queueId, string $token, string $error): void
    {
        // A worker may only mark a queue/report unknown while it still owns
        // the processing lease. A stale worker must not overwrite a newer state.
        $this->db->begin_transaction();
        try {
            $stmt = $this->db->prepare("UPDATE sms_bulk_queue
                SET status='unknown', last_error=?, completed_at=NOW(), lock_token=NULL
                WHERE id=? AND status='processing' AND lock_token=?");
            if (!$stmt) {
                throw new RuntimeException('آماده‌سازی ثبت وضعیت نامشخص صف ناموفق بود: ' . $this->db->error);
            }
            $stmt->bind_param('sis', $error, $queueId, $token);
            if (!$stmt->execute()) {
                throw new RuntimeException('ثبت وضعیت نامشخص صف ناموفق بود: ' . $stmt->error);
            }
            $ownedQueueRow = $stmt->affected_rows === 1;
            $stmt->close();

            if (!$ownedQueueRow) {
                $this->db->commit();
                return;
            }

            $reports = $this->db->prepare("UPDATE sms_bulk_message_reports
                SET status='unknown', error_message=?
                WHERE queue_id=? AND status IN ('pending','processing')");
            if (!$reports) {
                throw new RuntimeException('آماده‌سازی گزارش وضعیت نامشخص ناموفق بود: ' . $this->db->error);
            }
            $reports->bind_param('si', $error, $queueId);
            if (!$reports->execute()) {
                throw new RuntimeException('ثبت گزارش وضعیت نامشخص ناموفق بود: ' . $reports->error);
            }
            $reports->close();

            $dispatchStmt = $this->db->prepare("SELECT dispatch_id FROM sms_bulk_queue WHERE id=?");
            if (!$dispatchStmt) {
                throw new RuntimeException('خواندن کمپین صف ناموفق بود: ' . $this->db->error);
            }
            $dispatchStmt->bind_param('i', $queueId);
            $dispatchStmt->execute();
            $dispatchId = (int)($dispatchStmt->get_result()->fetch_assoc()['dispatch_id'] ?? 0);
            $dispatchStmt->close();

            if ($dispatchId > 0) {
                $saveError = $this->db->prepare("UPDATE sms_bulk_dispatches SET last_error=? WHERE id=?");
                if (!$saveError) {
                    throw new RuntimeException('ثبت خطای کمپین ناموفق بود: ' . $this->db->error);
                }
                $saveError->bind_param('si', $error, $dispatchId);
                if (!$saveError->execute()) {
                    throw new RuntimeException('ثبت خطای کمپین ناموفق بود: ' . $saveError->error);
                }
                $saveError->close();
                $this->refreshDispatch($dispatchId);
            }

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            error_log('BulkSmsQueueWorker::markUnknown failed: ' . $e->getMessage());
        }
    }

    private function refreshDispatch(int $dispatchId): void
    {
        $stmt = $this->db->prepare("UPDATE sms_bulk_dispatches d SET
            submitted_count=(SELECT COUNT(*) FROM sms_bulk_message_reports r
                WHERE r.dispatch_id=d.id AND r.status IN ('submitted','sent')),
            failed_count=(SELECT COUNT(*) FROM sms_bulk_message_reports r
                WHERE r.dispatch_id=d.id AND r.status IN ('failed','not_sent','cancelled')),
            unknown_count=(SELECT COUNT(*) FROM sms_bulk_message_reports r
                WHERE r.dispatch_id=d.id AND r.status='unknown'),
            status=CASE
                WHEN EXISTS(
                    SELECT 1 FROM sms_bulk_queue q
                    WHERE q.dispatch_id=d.id AND q.status IN ('pending','processing')
                ) THEN 'queued'
                WHEN EXISTS(
                    SELECT 1 FROM sms_bulk_queue q
                    WHERE q.dispatch_id=d.id AND q.status='cancelled'
                ) AND EXISTS(
                    SELECT 1 FROM sms_bulk_queue q
                    WHERE q.dispatch_id=d.id AND q.status IN ('submitted','failed','unknown')
                ) THEN 'partial'
                WHEN EXISTS(
                    SELECT 1 FROM sms_bulk_queue q
                    WHERE q.dispatch_id=d.id AND q.status='unknown'
                ) THEN 'unknown'
                WHEN EXISTS(
                    SELECT 1 FROM sms_bulk_queue q
                    WHERE q.dispatch_id=d.id AND q.status='failed'
                ) THEN 'partial'
                WHEN EXISTS(
                    SELECT 1 FROM sms_bulk_queue q
                    WHERE q.dispatch_id=d.id AND q.status='cancelled'
                ) THEN 'cancelled'
                ELSE 'submitted'
            END,
            completed_at=CASE
                WHEN EXISTS(
                    SELECT 1 FROM sms_bulk_queue q
                    WHERE q.dispatch_id=d.id AND q.status IN ('pending','processing')
                ) THEN completed_at
                ELSE COALESCE(completed_at,NOW())
            END
            WHERE d.id=?");
        if (!$stmt) {
            throw new RuntimeException('آماده‌سازی به‌روزرسانی وضعیت کمپین ناموفق بود: ' . $this->db->error);
        }
        $stmt->bind_param('i', $dispatchId);
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException('به‌روزرسانی وضعیت کمپین ناموفق بود: ' . $error);
        }
        $stmt->close();
    }

    private function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);
        return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20);
    }
}