<?php

require_once __DIR__ . '/BulkSmsProviderFactory.php';
require_once __DIR__ . '/BulkSmsPhoneNormalizer.php';

/**
 * Synchronizes recipient-level reports for a bulk dispatch.
 * This class only updates sms_bulk_message_reports and sms_bulk_dispatches.
 */
final class BulkSmsReportSyncService
{
    private mysqli $db;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    /**
     * Serialize report synchronization per dispatch.
     *
     * Callers that already own the dispatch lock may pass $lockAlreadyAcquired=true.
     * The lock is connection-scoped and must be acquired/released on this same mysqli connection.
     */
    public function acquireDispatchLock(int $dispatchId, int $timeoutSeconds = 15): void
    {
        if ($dispatchId <= 0) {
            throw new InvalidArgumentException('شناسه عملیات برای قفل گزارش معتبر نیست.');
        }

        $lockName = $this->dispatchLockName($dispatchId);
        $stmt = $this->db->prepare('SELECT GET_LOCK(?, ?) AS acquired');
        if (!$stmt) {
            throw new RuntimeException('آماده‌سازی قفل همگام‌سازی گزارش ناموفق بود: ' . $this->db->error);
        }
        $stmt->bind_param('si', $lockName, $timeoutSeconds);
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException('دریافت قفل همگام‌سازی گزارش ناموفق بود: ' . $error);
        }
        $row = $stmt->get_result()->fetch_assoc() ?: [];
        $stmt->close();

        if ((int)($row['acquired'] ?? 0) !== 1) {
            throw new RuntimeException('عملیات دیگری در حال همگام‌سازی یا ارسال مجدد گزارش این کمپین است؛ چند لحظه بعد دوباره تلاش کنید.');
        }
    }

    public function releaseDispatchLock(int $dispatchId): void
    {
        if ($dispatchId <= 0) {
            return;
        }

        $lockName = $this->dispatchLockName($dispatchId);
        $stmt = $this->db->prepare('SELECT RELEASE_LOCK(?) AS released');
        if (!$stmt) {
            throw new RuntimeException('آماده‌سازی آزادسازی قفل گزارش ناموفق بود: ' . $this->db->error);
        }
        $stmt->bind_param('s', $lockName);
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException('آزادسازی قفل گزارش ناموفق بود: ' . $error);
        }
        $row = $stmt->get_result()->fetch_assoc() ?: [];
        $stmt->close();

        if ((int)($row['released'] ?? 0) !== 1) {
            throw new RuntimeException('قفل همگام‌سازی گزارش در این اتصال آزاد نشد.');
        }
    }

    private function dispatchLockName(int $dispatchId): string
    {
        return 'xpoint_bulk_report_' . $dispatchId;
    }

    public function sync(int $dispatchId, int $perPage = 250, bool $lockAlreadyAcquired = false): array
    {
        if (!$lockAlreadyAcquired) {
            $this->acquireDispatchLock($dispatchId);
        }

        try {
            return $this->syncUnlocked($dispatchId, $perPage);
        } finally {
            if (!$lockAlreadyAcquired) {
                $this->releaseDispatchLock($dispatchId);
            }
        }
    }

    private function syncUnlocked(int $dispatchId, int $perPage = 250): array
    {
        $stmt = $this->db->prepare("SELECT id, panel_id, sms_account_id, sender_number_id, status, provider_bulk_ids
            FROM sms_bulk_dispatches WHERE id = ? LIMIT 1");
        if (!$stmt) {
            throw new RuntimeException('خواندن عملیات ناموفق بود: ' . $this->db->error);
        }
        $stmt->bind_param('i', $dispatchId);
        $stmt->execute();
        $dispatch = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$dispatch) {
            throw new InvalidArgumentException('عملیات پیامک انبوه پیدا نشد');
        }
        if (empty($dispatch['sender_number_id'])) {
            throw new RuntimeException('سرشماره ذخیره‌شده برای این عملیات در دسترس نیست');
        }

        $providerBulkIds = json_decode((string)$dispatch['provider_bulk_ids'], true);
        if (!is_array($providerBulkIds)) {
            $providerBulkIds = [];
        }
        $selection = BulkSmsProviderFactory::create(
            $this->db,
            (int)$dispatch['panel_id'],
            (int)$dispatch['sms_account_id'],
            (int)$dispatch['sender_number_id']
        );
        $provider = $selection['provider'];
        $updated = 0;
        $errors = [];

        if ($selection['class_name'] === 'mediana') {
            $providerBulkIds = array_values(array_filter(
                array_unique(array_map('strval', $providerBulkIds)),
                static fn(string $id): bool => $id !== ''
            ));

            if (!$providerBulkIds) {
                $errors[] = ['message' => 'شناسه بالک مدیانا هنوز برای این عملیات ثبت نشده است؛ ابتدا اجرای صف را بررسی کنید.'];
            }

            foreach ($providerBulkIds as $bulkId) {
                $page = 1;
                do {
                    $response = $provider->getBulkRecipients($bulkId, $page, $perPage);
                    if (empty($response['success'])) {
                        $errors[] = ['bulk_id' => $bulkId, 'page' => $page, 'message' => $response['message'] ?? 'گزارش مدیانا دریافت نشد'];
                        break;
                    }
                    $rows = $this->extractRecipientRows($response['data'] ?? []);
                    foreach ($rows as $row) {
                        $phone = $this->extractPhone($row);
                        if ($phone === null) {
                            continue;
                        }
                        $statusCode = $row['message_status'] ?? $row['status'] ?? null;
                        if (!is_numeric($statusCode)) {
                            continue;
                        }
                        $status = $provider->normalizeRecipientStatus($statusCode);
                        $this->updateRecipient($dispatchId, $phone, $bulkId, null, $status, (string)$statusCode, $row);
                        $updated++;
                    }
                    $totalPages = $this->extractTotalPages($response['data'] ?? [], count($rows), $perPage, $page);
                    $page++;
                } while ($page <= $totalPages && $page < 10000);
            }
        } elseif ($selection['class_name'] === 'negar') {
            $pendingRefs = $this->getMappedNegarReferences($dispatchId);
            if ($pendingRefs) {
                $states = $provider->getDeliveryStates(array_column($pendingRefs, 'provider_reference'));
                foreach ($pendingRefs as $item) {
                    $reference = (string)$item['provider_reference'];
                    $state = $states['items'][$reference] ?? null;
                    if (!$state || empty($state['success'])) {
                        $errors[] = [
                            'reference' => $reference,
                            'message' => $state['message'] ?? 'وضعیت این شناسه از نگار دریافت نشد',
                        ];
                        continue;
                    }
                    $this->updateRecipient(
                        $dispatchId,
                        (string)$item['recipient_number'],
                        null,
                        $reference,
                        (string)($state['status'] ?? 'unknown'),
                        isset($state['code']) ? (string)$state['code'] : null,
                        $state
                    );
                    $updated++;
                }
            } else {
                $errors[] = ['message' => 'شناسه‌های نگار هنوز به‌صورت قطعی به شماره گیرنده نگاشت نشده‌اند؛ ابتدا نگاشت references را با ارسال آزمایشی تأیید کنید'];
            }
        }

        $this->refreshDispatchCounts($dispatchId);
        $stmt = $this->db->prepare("UPDATE sms_bulk_dispatches SET last_report_sync_at = NOW() WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param('i', $dispatchId);
            $stmt->execute();
            $stmt->close();
        }

        return [
            'success' => empty($errors),
            'dispatch_id' => $dispatchId,
            // Keep the original key for compatibility and expose the key used by the controller.
            'updated' => $updated,
            'updated_recipients' => $updated,
            'errors' => $errors,
        ];
    }

    private function extractRecipientRows(array $data): array
    {
        $candidates = [
            $data['data']['data'] ?? null,
            $data['data']['recipients'] ?? null,
            $data['recipients'] ?? null,
            $data['data'] ?? null,
        ];
        foreach ($candidates as $candidate) {
            if (is_array($candidate) && (function_exists('array_is_list') ? array_is_list($candidate) : (array_keys($candidate) === range(0, count($candidate) - 1)))) {
                return $candidate;
            }
        }
        return [];
    }

    private function extractTotalPages(array $data, int $count, int $perPage, int $currentPage): int
    {
        $meta = $data['data']['meta'] ?? $data['meta'] ?? [];
        foreach (['last_page', 'total_pages', 'lastPage', 'totalPages'] as $key) {
            if (isset($meta[$key]) && is_numeric($meta[$key])) {
                return max($currentPage, (int)$meta[$key]);
            }
        }
        foreach (['total', 'total_count', 'recordsTotal'] as $key) {
            if (isset($meta[$key]) && is_numeric($meta[$key])) {
                return max($currentPage, (int)ceil((int)$meta[$key] / max(1, $perPage)));
            }
        }
        return $count >= $perPage ? $currentPage + 1 : $currentPage;
    }

    private function extractPhone(array $row): ?string
    {
        foreach (['phone_number', 'recipient', 'destination', 'phone', 'number', 'to'] as $key) {
            if (isset($row[$key]) && is_scalar($row[$key])) {
                $normalized = BulkSmsPhoneNormalizer::normalize((string)$row[$key]);
                if ($normalized['valid']) {
                    return $normalized['phone'];
                }
            }
        }
        return null;
    }

    private function updateRecipient(int $dispatchId, string $phone, ?string $bulkId, ?string $reference, string $status, ?string $providerCode, $response): void
    {
        $allowed = ['pending', 'processing', 'submitted', 'sent', 'delivered', 'failed', 'blacklisted', 'not_sent', 'unknown', 'cancelled'];
        if (!in_array($status, $allowed, true)) {
            $status = 'unknown';
        }
        $responseJson = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        // Apply provider states monotonically. Older or less-informative responses
        // must never move a recipient backwards (for example delivered -> sent).
        // Terminal states are immutable; sent may advance to a final provider state.
        $stmt = $this->db->prepare("UPDATE sms_bulk_message_reports
            SET status = CASE
                    WHEN status IN ('delivered','failed','blacklisted','not_sent','cancelled') THEN status
                    WHEN status = 'sent' AND ? NOT IN ('delivered','failed','blacklisted') THEN status
                    WHEN status = 'unknown' AND ? IN ('pending','processing','submitted','unknown') THEN status
                    WHEN ? IN ('pending','processing','submitted') THEN status
                    ELSE ?
                END,
                provider_bulk_id = COALESCE(?, provider_bulk_id),
                provider_reference = COALESCE(?, provider_reference),
                provider_status_code = ?, provider_response = ?, last_checked_at = NOW(),
                sent_at = IF(? IN ('sent','delivered'), COALESCE(sent_at, NOW()), sent_at),
                delivered_at = IF(? = 'delivered', COALESCE(delivered_at, NOW()), delivered_at)
            WHERE dispatch_id = ? AND recipient_number = ?");
        if (!$stmt) {
            throw new RuntimeException('آماده‌سازی به‌روزرسانی گزارش ناموفق بود: ' . $this->db->error);
        }
        $stmt->bind_param(
            'ssssssssssis',
            $status,
            $status,
            $status,
            $status,
            $bulkId,
            $reference,
            $providerCode,
            $responseJson,
            $status,
            $status,
            $dispatchId,
            $phone
        );
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException('به‌روزرسانی گزارش گیرنده ناموفق بود: ' . $error);
        }
        $stmt->close();
    }

    private function getMappedNegarReferences(int $dispatchId): array
    {
        $stmt = $this->db->prepare("SELECT recipient_number, provider_reference FROM sms_bulk_message_reports
            WHERE dispatch_id = ? AND provider_reference IS NOT NULL AND provider_reference <> ''");
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('i', $dispatchId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    private function refreshDispatchCounts(int $dispatchId): void
    {
        $stmt = $this->db->prepare("UPDATE sms_bulk_dispatches d SET
            delivered_count = (SELECT COUNT(*) FROM sms_bulk_message_reports r WHERE r.dispatch_id=d.id AND r.status='delivered'),
            failed_count = (SELECT COUNT(*) FROM sms_bulk_message_reports r WHERE r.dispatch_id=d.id AND r.status IN ('failed','not_sent','cancelled')),
            blacklisted_count = (SELECT COUNT(*) FROM sms_bulk_message_reports r WHERE r.dispatch_id=d.id AND r.status='blacklisted'),
            submitted_count = (SELECT COUNT(*) FROM sms_bulk_message_reports r WHERE r.dispatch_id=d.id AND r.status IN ('submitted','sent')),
            unknown_count = (SELECT COUNT(*) FROM sms_bulk_message_reports r WHERE r.dispatch_id=d.id AND r.status='unknown')
            WHERE d.id = ?");
        if (!$stmt) {
            throw new RuntimeException('آماده‌سازی به‌روزرسانی آمار ناموفق بود: ' . $this->db->error);
        }
        $stmt->bind_param('i', $dispatchId);
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException('به‌روزرسانی آمار ناموفق بود: ' . $error);
        }
        $stmt->close();

        $countsStmt = $this->db->prepare("SELECT
            COUNT(*) AS total_count,
            SUM(status IN ('pending','processing','submitted','sent')) AS active_count,
            SUM(status = 'delivered') AS delivered_count,
            SUM(status IN ('failed','not_sent','cancelled')) AS failed_count,
            SUM(status = 'blacklisted') AS blacklisted_count,
            SUM(status = 'unknown') AS unknown_count
            FROM sms_bulk_message_reports WHERE dispatch_id = ?");
        if (!$countsStmt) {
            throw new RuntimeException('آماده‌سازی بررسی تکمیل عملیات ناموفق بود: ' . $this->db->error);
        }
        $countsStmt->bind_param('i', $dispatchId);
        $countsStmt->execute();
        $counts = $countsStmt->get_result()->fetch_assoc() ?: [];
        $countsStmt->close();

        $total = (int)($counts['total_count'] ?? 0);
        $active = (int)($counts['active_count'] ?? 0);
        $delivered = (int)($counts['delivered_count'] ?? 0);
        $failed = (int)($counts['failed_count'] ?? 0);
        $blacklisted = (int)($counts['blacklisted_count'] ?? 0);
        $unknown = (int)($counts['unknown_count'] ?? 0);

        if ($total > 0 && $active === 0) {
            if ($unknown === $total) {
                $newStatus = 'unknown';
            } elseif ($failed + $blacklisted === $total) {
                $newStatus = 'failed';
            } elseif ($delivered === $total) {
                $newStatus = 'completed';
            } else {
                $newStatus = 'partial';
            }
            $statusStmt = $this->db->prepare("UPDATE sms_bulk_dispatches SET status = ?, completed_at = COALESCE(completed_at, NOW()) WHERE id = ?");
            if ($statusStmt) {
                $statusStmt->bind_param('si', $newStatus, $dispatchId);
                $statusStmt->execute();
                $statusStmt->close();
            }
        } else {
            $statusStmt = $this->db->prepare("UPDATE sms_bulk_dispatches SET status = 'checking' WHERE id = ? AND status IN ('submitted','processing')");
            if ($statusStmt) {
                $statusStmt->bind_param('i', $dispatchId);
                $statusStmt->execute();
                $statusStmt->close();
            }
        }
    }
}
