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
            $dispatchStmt = $this->db->prepare("SELECT * FROM sms_bulk_dispatches WHERE id=?");
            $dispatchStmt->bind_param('i', $dispatchId);
            $dispatchStmt->execute();
            $dispatch = $dispatchStmt->get_result()->fetch_assoc();
            $dispatchStmt->close();
            if (!$dispatch) {
                throw new RuntimeException('کمپین مرتبط با کار صف پیدا نشد');
            }

            $recStmt = $this->db->prepare("SELECT id, recipient_number, recipient_fullname
                FROM sms_bulk_message_reports WHERE queue_id=? ORDER BY id");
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
                $path = $this->makeCsv($phones);
                try {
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

            $providerId = count($bulkIds) === 1
                ? $bulkIds[0]
                : null;
            $providerId = count($bulkIds) === 1 ? $bulkIds[0] : null;

            $this->db->begin_transaction();
            $update = $this->db->prepare("UPDATE sms_bulk_message_reports
            SET status=?, provider_bulk_id=?, provider_reference=?, error_message=?, provider_response=?, attempt_count=attempt_count+1
            WHERE id=? AND queue_id=?");
            $untrackableSuccess = $success && (($selected['class_name'] === 'negar' && !$mapping) || ($selected['class_name'] === 'mediana' && !$providerId));
            $status = !$success ? ($safeRetry ? 'failed' : 'unknown') : ($untrackableSuccess ? 'unknown' : 'submitted');
            $error = !$success ? (string)($result['message'] ?? 'ارسال ناموفق یا نامشخص') : ($untrackableSuccess ? 'پذیرش درخواست قطعی است، اما شناسه قابل پیگیری به دست نیامد؛ بررسی دستی لازم است' : null);
            $response = json_encode($result['data'] ?? $result['raw'] ?? null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            foreach ($reports as $i => $report) {
                $ref = $mapping
                    ? (string)$recipientReferences[$i]['reference']
                    : null;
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
                if (!$update->execute()) {
                    throw new RuntimeException('ثبت نتیجه گیرنده ناموفق بود: ' . $update->error);
                }
            }
            $update->close();

            $bulkJson = json_encode($bulkIds, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $queueStatus = !$success ? ($safeRetry ? 'failed' : 'unknown') : ($untrackableSuccess ? 'unknown' : 'submitted');
            $queueUpdate = $this->db->prepare("UPDATE sms_bulk_queue
                SET status=?, provider_bulk_ids=?, last_error=?, completed_at=NOW(), lock_token=NULL
                WHERE id=? AND lock_token=?");
            $queueUpdate->bind_param('sssis', $queueStatus, $bulkJson, $error, $queueId, $token);
            $queueUpdate->execute();
            $queueUpdate->close();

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

    private function closeExpiredLocksAsUnknown(): void
    {
        $this->db->query("UPDATE sms_bulk_message_reports r
            INNER JOIN sms_bulk_queue q ON q.id=r.queue_id
            SET r.status='unknown', r.error_message='Worker قبل از ثبت نتیجه متوقف شده است؛ برای جلوگیری از ارسال تکراری، نیاز به بررسی دستی دارد'
            WHERE q.status='processing' AND q.locked_at < NOW() - INTERVAL 10 MINUTE");
        $this->db->query("UPDATE sms_bulk_queue
            SET status='unknown', last_error='Worker قبل از ثبت نتیجه متوقف شده است؛ ارسال خودکار تکرار نمی‌شود',
                completed_at=NOW(), lock_token=NULL
            WHERE status='processing' AND locked_at < NOW() - INTERVAL 10 MINUTE");
        $this->db->query("UPDATE sms_bulk_dispatches d
            SET status=CASE
                WHEN EXISTS(SELECT 1 FROM sms_bulk_queue q WHERE q.dispatch_id=d.id AND q.status IN ('pending','processing')) THEN 'queued'
                ELSE 'unknown' END
            WHERE d.status IN ('queued','processing')
              AND EXISTS(SELECT 1 FROM sms_bulk_queue q WHERE q.dispatch_id=d.id AND q.status='unknown')");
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
        $stmt = $this->db->prepare("UPDATE sms_bulk_queue SET status='unknown', last_error=?, completed_at=NOW(), lock_token=NULL WHERE id=? AND lock_token=?");
        if ($stmt) {
            $stmt->bind_param('sis', $error, $queueId, $token);
            $stmt->execute();
            $stmt->close();
        }
        $dispatch = $this->db->prepare("UPDATE sms_bulk_dispatches SET status='unknown', last_error=? WHERE id=(SELECT dispatch_id FROM sms_bulk_queue WHERE id=?)");
        if ($dispatch) {
            $dispatch->bind_param('si', $error, $queueId);
            $dispatch->execute();
            $dispatch->close();
        }
    }

    private function refreshDispatch(int $dispatchId): void
    {
        $stmt = $this->db->prepare("UPDATE sms_bulk_dispatches d SET
            submitted_count=(SELECT COUNT(*) FROM sms_bulk_message_reports r WHERE r.dispatch_id=d.id AND r.status='submitted'),
            failed_count=(SELECT COUNT(*) FROM sms_bulk_message_reports r WHERE r.dispatch_id=d.id AND r.status='failed'),
            unknown_count=(SELECT COUNT(*) FROM sms_bulk_message_reports r WHERE r.dispatch_id=d.id AND r.status='unknown'),
            status=CASE
                WHEN EXISTS(SELECT 1 FROM sms_bulk_queue q WHERE q.dispatch_id=d.id AND q.status IN ('pending','processing')) THEN 'queued'
                WHEN EXISTS(SELECT 1 FROM sms_bulk_queue q WHERE q.dispatch_id=d.id AND q.status='unknown') THEN 'unknown'
                WHEN EXISTS(SELECT 1 FROM sms_bulk_queue q WHERE q.dispatch_id=d.id AND q.status='failed') THEN 'partial'
                ELSE 'submitted' END
            WHERE d.id=?");
        $stmt->bind_param('i', $dispatchId);
        $stmt->execute();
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