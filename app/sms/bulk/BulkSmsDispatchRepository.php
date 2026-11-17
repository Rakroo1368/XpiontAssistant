<?php

/**
 * Persistence helpers for bulk SMS only. Intentionally never queries or writes
 * sms_messages or sms_reports.
 */
final class BulkSmsDispatchRepository
{
    public function __construct(private mysqli $db) {}

    public function createDispatch(array $data): int
    {
        $sql = "INSERT INTO sms_bulk_dispatches
            (organization_id, region_id, panel_id, sms_account_id, sender_number_id, sender_number,
             send_method, message_text, status, recipient_count, valid_count, invalid_count,
             duplicate_count, scheduled_at, retry_of_dispatch_id, created_by, description,
             recipient_start, recipient_end, message_segments, unit_segment_price, estimated_cost)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'draft', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('آماده‌سازی ثبت عملیات ناموفق بود: ' . $this->db->error);
        }

        $organizationId = isset($data['organization_id']) ? (int)$data['organization_id'] : null;
        $regionId = (int)($data['region_id'] ?? 0);
        if ($regionId < 1) {
            $stmt->close();
            throw new InvalidArgumentException('منطقه کمپین برای ثبت الزامی است.');
        }
        $panelId = (int)$data['panel_id'];
        $accountId = (int)$data['sms_account_id'];
        $senderId = isset($data['sender_number_id']) ? (int)$data['sender_number_id'] : null;
        $senderNumber = (string)$data['sender_number'];
        $method = (string)$data['send_method'];
        $message = (string)$data['message_text'];
        $recipientCount = (int)($data['recipient_count'] ?? 0);
        $validCount = (int)($data['valid_count'] ?? 0);
        $invalidCount = (int)($data['invalid_count'] ?? 0);
        $duplicateCount = (int)($data['duplicate_count'] ?? 0);
        $scheduledAt = $data['scheduled_at'] ?? null;
        $retryOf = isset($data['retry_of_dispatch_id']) ? (int)$data['retry_of_dispatch_id'] : null;
        $createdBy = isset($data['created_by']) ? (int)$data['created_by'] : null;
        $description = isset($data['description']) ? (string)$data['description'] : null;
        $recipientStart = isset($data['recipient_start']) ? (int)$data['recipient_start'] : null;
        $recipientEnd = isset($data['recipient_end']) ? (int)$data['recipient_end'] : null;
        $messageSegments = max(1, (int)($data['message_segments'] ?? 1));
        $unitPrice = (string)($data['unit_segment_price'] ?? '0');
        $estimatedCost = (string)($data['estimated_cost'] ?? '0');

        $stmt->bind_param(
            'iiiiisssiiiisiisiiiss',
            $organizationId, $regionId, $panelId, $accountId, $senderId, $senderNumber,
            $method, $message, $recipientCount, $validCount, $invalidCount,
            $duplicateCount, $scheduledAt, $retryOf, $createdBy, $description,
            $recipientStart, $recipientEnd, $messageSegments, $unitPrice, $estimatedCost
        );
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException('ثبت عملیات ناموفق بود: ' . $error);
        }
        $id = (int)$stmt->insert_id;
        $stmt->close();
        return $id;
    }

    public function addRecipients(int $dispatchId, array $recipients, string $message): void
    {
        $this->db->begin_transaction();
        try {
            $stmt = $this->db->prepare("INSERT INTO sms_bulk_message_reports
                (dispatch_id, bulk_number_id, recipient_number, recipient_fullname, message_text, status)
                VALUES (?, ?, ?, ?, ?, 'pending')");
            if (!$stmt) {
                throw new RuntimeException('آماده‌سازی گیرندگان ناموفق بود: ' . $this->db->error);
            }
            foreach ($recipients as $recipient) {
                $bulkNumberId = isset($recipient['bulk_number_id']) ? (int)$recipient['bulk_number_id'] : null;
                $phone = (string)($recipient['phone'] ?? '');
                $fullname = trim((string)($recipient['fullname'] ?? ''));
                if ($phone === '') {
                    continue;
                }
                $stmt->bind_param('iisss', $dispatchId, $bulkNumberId, $phone, $fullname, $message);
                if (!$stmt->execute()) {
                    throw new RuntimeException('ثبت گیرنده ناموفق بود: ' . $stmt->error);
                }
            }
            $stmt->close();
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function setDispatchStatus(int $dispatchId, string $status, ?string $error = null): void
    {
        $allowed = ['draft', 'queued', 'processing', 'submitted', 'checking', 'completed', 'partial', 'failed', 'cancelled', 'unknown'];
        if (!in_array($status, $allowed, true)) {
            throw new InvalidArgumentException('وضعیت عملیات نامعتبر است');
        }
        $stmt = $this->db->prepare("UPDATE sms_bulk_dispatches SET status = ?, last_error = ?, started_at = IF(? = 'processing' AND started_at IS NULL, NOW(), started_at), completed_at = IF(? IN ('completed','partial','failed','cancelled'), NOW(), completed_at) WHERE id = ?");
        if (!$stmt) {
            throw new RuntimeException('آماده‌سازی تغییر وضعیت ناموفق بود: ' . $this->db->error);
        }
        $stmt->bind_param('ssssi', $status, $error, $status, $status, $dispatchId);
        if (!$stmt->execute()) {
            $errorText = $stmt->error;
            $stmt->close();
            throw new RuntimeException('تغییر وضعیت ناموفق بود: ' . $errorText);
        }
        $stmt->close();
    }
}
