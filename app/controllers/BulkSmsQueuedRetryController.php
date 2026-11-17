<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsCampaignService.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsProviderFactory.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsReportSyncService.php';

final class BulkSmsQueuedRetryController
{
    private mysqli $db;

    public function __construct(mysqli $db) { $this->db = $db; }

    private function userCanAccessRegion(int $regionId): bool
    {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId < 1 || $regionId < 1) return false;
        $stmt = $this->db->prepare("SELECT 1 FROM user_regions ur
            INNER JOIN regions r ON r.id=ur.region_id AND r.is_active=1
            WHERE ur.user_id=? AND ur.region_id=? LIMIT 1");
        $stmt->bind_param('ii', $userId, $regionId);
        $stmt->execute();
        $allowed = (bool)$stmt->get_result()->fetch_row();
        $stmt->close();
        return $allowed;
    }

    private function assertAccountAccess(int $accountId, int $regionId): void
    {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $stmt = $this->db->prepare("SELECT 1
            FROM branch_sms_accounts ba
            INNER JOIN branches b ON b.id=ba.branch_id AND b.is_active=1
            INNER JOIN user_regions ur ON ur.region_id=b.region_id AND ur.user_id=?
            INNER JOIN regions r ON r.id=b.region_id AND r.is_active=1
            WHERE ba.sms_account_id=? AND ba.is_active=1 AND b.region_id=?
            LIMIT 1");
        $stmt->bind_param('iii', $userId, $accountId, $regionId);
        $stmt->execute();
        $allowed = (bool)$stmt->get_result()->fetch_row();
        $stmt->close();
        if (!$allowed) {
            throw new InvalidArgumentException('حساب پنل کمپین اصلی برای منطقه شما مجاز نیست.');
        }
    }

    public function retry(): void
    {
        require_login();
        abort_if_cannot('retry_bulk_sms');
        verify_csrf();
        $id = (int)($_POST['dispatch_id'] ?? 0);
        $senderId = (int)($_POST['sender_number_id'] ?? 0);
        $retryType = (string)($_POST['retry_type'] ?? '');
        $confirmDuplicateRisk = (string)($_POST['confirm_duplicate_risk'] ?? '') === '1';
        $retryTransaction = false;
        $reportLockHeld = false;
        $reportSyncService = null;

        try {
            $stmt = $this->db->prepare("SELECT * FROM sms_bulk_dispatches WHERE id=?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $original = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$original) throw new InvalidArgumentException('عملیات اصلی پیدا نشد.');
            $regionId = (int)($original['region_id'] ?? 0);
            if (!$this->userCanAccessRegion($regionId)) {
                throw new InvalidArgumentException('شما به منطقه کمپین اصلی دسترسی ندارید.');
            }
            $this->assertAccountAccess((int)$original['sms_account_id'], $regionId);

            $allowedTypes = ['blacklisted', 'sent_stale', 'connection', 'failed'];
            if (!in_array($retryType, $allowedTypes, true)) {
                throw new InvalidArgumentException('گروه ارسال مجدد معتبر نیست.');
            }

            // Validate the selected sender against the original panel and account before queueing.
            BulkSmsProviderFactory::create(
                $this->db,
                (int)$original['panel_id'],
                (int)$original['sms_account_id'],
                $senderId
            );

            if ($retryType === 'blacklisted' && $senderId === (int)$original['sender_number_id']) {
                throw new InvalidArgumentException('برای گیرندگان مسدود باید سرشماره خدماتی جایگزین انتخاب کنید.');
            }

            // Serialize every retry group against report sync and other retry requests
            // for this source dispatch. This also prevents two clicks from creating
            // overlapping retry campaigns for the same recipients.
            $reportSyncService = new BulkSmsReportSyncService($this->db);
            $reportSyncService->acquireDispatchLock($id);
            $reportLockHeld = true;

            if ($retryType === 'sent_stale') {
                if (!$confirmDuplicateRisk) {
                    throw new InvalidArgumentException('برای ارسال مجدد وضعیت sent باید هشدار احتمال ارسال تکراری را تأیید کنید.');
                }

                // The fresh provider lookup runs while this request owns the shared lock.
                $syncResult = $reportSyncService->sync($id, 250, true);
                if (empty($syncResult['success'])) {
                    throw new RuntimeException('استعلام تازه از پنل کامل نشد؛ برای جلوگیری از ارسال تکراری، این گروه قابل ارسال مجدد نیست.');
                }
            }

            // All retry groups use one transaction so recipient selection and creation
            // of the child dispatch are committed or rolled back as a single operation.
            if (!$this->db->begin_transaction()) {
                throw new RuntimeException('شروع تراکنش بررسی ارسال مجدد ناموفق بود.');
            }
            $retryTransaction = true;

            if ($retryType === 'sent_stale') {
                $stmt = $this->db->prepare("SELECT r.recipient_number AS phone, r.bulk_number_id, r.recipient_fullname AS fullname
                    FROM sms_bulk_message_reports r
                    WHERE r.dispatch_id=? AND r.status='sent'
                      AND r.sent_at IS NOT NULL
                      AND r.sent_at <= NOW() - INTERVAL 15 MINUTE
                      AND r.last_checked_at >= NOW() - INTERVAL 2 MINUTE
                      AND NOT EXISTS (
                          SELECT 1
                          FROM sms_bulk_dispatches rd
                          INNER JOIN sms_bulk_message_reports rr ON rr.dispatch_id = rd.id
                          WHERE rd.retry_of_dispatch_id = r.dispatch_id
                            AND rr.recipient_number = r.recipient_number
                            AND rr.status NOT IN ('failed','not_sent','blacklisted','cancelled')
                      )
                    ORDER BY r.id FOR UPDATE");
            } elseif ($retryType === 'blacklisted') {
                $stmt = $this->db->prepare("SELECT r.recipient_number AS phone, r.bulk_number_id, r.recipient_fullname AS fullname
                    FROM sms_bulk_message_reports r
                    WHERE r.dispatch_id=? AND r.status='blacklisted'
                      AND NOT EXISTS (
                          SELECT 1
                          FROM sms_bulk_dispatches rd
                          INNER JOIN sms_bulk_message_reports rr ON rr.dispatch_id = rd.id
                          WHERE rd.retry_of_dispatch_id = r.dispatch_id
                            AND rr.recipient_number = r.recipient_number
                            AND rr.status NOT IN ('failed','not_sent','blacklisted','cancelled')
                      )
                    ORDER BY r.id");
            } elseif ($retryType === 'connection') {
                $stmt = $this->db->prepare("SELECT r.recipient_number AS phone, r.bulk_number_id, r.recipient_fullname AS fullname
                    FROM sms_bulk_message_reports r
                    WHERE r.dispatch_id=? AND r.status IN ('unknown','failed')
                      AND (
                          r.error_message LIKE '[connection]%'
                          OR r.error_message LIKE 'Could not resolve host:%'
                          OR r.error_message LIKE 'Could not resolve proxy:%'
                          OR r.error_message LIKE 'Failed to connect%'
                      )
                      AND NOT EXISTS (
                          SELECT 1
                          FROM sms_bulk_dispatches rd
                          INNER JOIN sms_bulk_message_reports rr ON rr.dispatch_id = rd.id
                          WHERE rd.retry_of_dispatch_id = r.dispatch_id
                            AND rr.recipient_number = r.recipient_number
                            AND rr.status NOT IN ('failed','not_sent','blacklisted','cancelled')
                      )
                    ORDER BY r.id");
            } else {
                $stmt = $this->db->prepare("SELECT r.recipient_number AS phone, r.bulk_number_id, r.recipient_fullname AS fullname
                    FROM sms_bulk_message_reports r
                    WHERE r.dispatch_id=? AND r.status IN ('failed','not_sent')
                      AND (
                          r.error_message IS NULL
                          OR (
                              r.error_message NOT LIKE '[connection]%'
                              AND r.error_message NOT LIKE 'Could not resolve host:%'
                              AND r.error_message NOT LIKE 'Could not resolve proxy:%'
                              AND r.error_message NOT LIKE 'Failed to connect%'
                          )
                      )
                      AND NOT EXISTS (
                          SELECT 1
                          FROM sms_bulk_dispatches rd
                          INNER JOIN sms_bulk_message_reports rr ON rr.dispatch_id = rd.id
                          WHERE rd.retry_of_dispatch_id = r.dispatch_id
                            AND rr.recipient_number = r.recipient_number
                            AND rr.status NOT IN ('failed','not_sent','blacklisted','cancelled')
                      )
                    ORDER BY r.id");
            }

            $stmt->bind_param('i', $id);
            $stmt->execute();
            $recipients = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            if (!$recipients) {
                throw new InvalidArgumentException('در این گروه، گیرنده واجد شرایطی برای ارسال مجدد وجود ندارد؛ وضعیت‌ها را تازه‌سازی و دوباره بررسی کنید.');
            }

            $labels = [
                'blacklisted' => 'مسدودها',
                'sent_stale' => 'ارسال‌شده‌های بدون تأیید تحویل',
                'connection' => 'خطاهای قطعی اتصال',
                'failed' => 'ناموفق‌ها',
            ];
            $result = (new BulkSmsCampaignService($this->db))->create($recipients, (string)$original['message_text'], [
                'panel_id' => (int)$original['panel_id'],
                'sms_account_id' => (int)$original['sms_account_id'],
                'sender_number_id' => $senderId,
            ], [
                'organization_id' => $original['organization_id'] ? (int)$original['organization_id'] : null,
                'region_id' => $regionId,
                'send_method' => (string)$original['send_method'],
                'created_by' => (int)($_SESSION['user_id'] ?? 0),
                'description' => 'ارسال مجدد ' . $labels[$retryType] . ' کمپین #' . $id,
                'retry_of_dispatch_id' => $id,
            ]);
            if ($retryTransaction) {
                if (!$this->db->commit()) {
                    throw new RuntimeException('ثبت تراکنش ارسال مجدد ناموفق بود.');
                }
                $retryTransaction = false;
            }
            if ($reportLockHeld && $reportSyncService instanceof BulkSmsReportSyncService) {
                try {
                    $reportSyncService->releaseDispatchLock($id);
                } catch (Throwable $lockError) {
                    // The campaign is already committed; do not report a false retry failure.
                    error_log('Bulk SMS report lock release failed after retry commit for dispatch #' . $id . ': ' . $lockError->getMessage());
                }
                $reportLockHeld = false;
            }
            set_flash('success', 'ارسال مجدد در صف ثبت شد؛ شناسه کمپین جدید: ' . $result['dispatch_id']);
            header('Location: /bulk-sms/dispatch?id=' . $result['dispatch_id']);
            exit;
        } catch (Throwable $e) {
            if ($retryTransaction) {
                $this->db->rollback();
                $retryTransaction = false;
            }
            if ($reportLockHeld && $reportSyncService instanceof BulkSmsReportSyncService) {
                try {
                    $reportSyncService->releaseDispatchLock($id);
                } catch (Throwable $lockError) {
                    error_log('Bulk SMS report lock release failed for dispatch #' . $id . ': ' . $lockError->getMessage());
                }
                $reportLockHeld = false;
            }
            set_flash('error', 'ثبت ارسال مجدد ناموفق بود: ' . $e->getMessage());
            header('Location: /bulk-sms/dispatch?id=' . $id);
            exit;
        }
    }
}
