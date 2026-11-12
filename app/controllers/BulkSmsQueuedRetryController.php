<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsCampaignService.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsProviderFactory.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsReportSyncService.php';

final class BulkSmsQueuedRetryController
{
    private mysqli $db;

    public function __construct(mysqli $db) { $this->db = $db; }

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

        try {
            $stmt = $this->db->prepare("SELECT * FROM sms_bulk_dispatches WHERE id=?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $original = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$original) throw new InvalidArgumentException('عملیات اصلی پیدا نشد.');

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

            if ($retryType === 'sent_stale') {
                if (!$confirmDuplicateRisk) {
                    throw new InvalidArgumentException('برای ارسال مجدد وضعیت sent باید هشدار احتمال ارسال تکراری را تأیید کنید.');
                }

                // A fresh provider lookup is mandatory immediately before creating the retry.
                $syncResult = (new BulkSmsReportSyncService($this->db))->sync($id);
                if (empty($syncResult['success'])) {
                    throw new RuntimeException('استعلام تازه از پنل کامل نشد؛ برای جلوگیری از ارسال تکراری، این گروه قابل ارسال مجدد نیست.');
                }

                // Lock the freshly checked sent rows through retry-campaign creation.
                // A concurrent report sync cannot change sent to delivered between
                // eligibility checking and insertion of the new queued campaign.
                if (!$this->db->begin_transaction()) {
                    throw new RuntimeException('شروع تراکنش بررسی ارسال مجدد ناموفق بود.');
                }
                $retryTransaction = true;

                $stmt = $this->db->prepare("SELECT recipient_number AS phone, bulk_number_id, recipient_fullname AS fullname
                    FROM sms_bulk_message_reports
                    WHERE dispatch_id=? AND status='sent'
                      AND sent_at IS NOT NULL
                      AND sent_at <= NOW() - INTERVAL 15 MINUTE
                      AND last_checked_at >= NOW() - INTERVAL 2 MINUTE
                    ORDER BY id FOR UPDATE");
            } elseif ($retryType === 'blacklisted') {
                $stmt = $this->db->prepare("SELECT recipient_number AS phone, bulk_number_id, recipient_fullname AS fullname
                    FROM sms_bulk_message_reports WHERE dispatch_id=? AND status='blacklisted' ORDER BY id");
            } elseif ($retryType === 'connection') {
                $stmt = $this->db->prepare("SELECT recipient_number AS phone, bulk_number_id, recipient_fullname AS fullname
                    FROM sms_bulk_message_reports
                    WHERE dispatch_id=? AND status IN ('unknown','failed')
                      AND (
                          error_message LIKE '[connection]%'
                          OR error_message LIKE 'Could not resolve host:%'
                          OR error_message LIKE 'Could not resolve proxy:%'
                          OR error_message LIKE 'Failed to connect%'
                      )
                    ORDER BY id");
            } else {
                $stmt = $this->db->prepare("SELECT recipient_number AS phone, bulk_number_id, recipient_fullname AS fullname
                    FROM sms_bulk_message_reports
                    WHERE dispatch_id=? AND status IN ('failed','not_sent')
                      AND (
                          error_message IS NULL
                          OR (
                              error_message NOT LIKE '[connection]%'
                              AND error_message NOT LIKE 'Could not resolve host:%'
                              AND error_message NOT LIKE 'Could not resolve proxy:%'
                              AND error_message NOT LIKE 'Failed to connect%'
                          )
                      )
                    ORDER BY id");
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
                'send_method' => (string)$original['send_method'],
                'created_by' => (int)($_SESSION['user_id'] ?? 0),
                'description' => 'ارسال مجدد ' . $labels[$retryType] . ' کمپین #' . $id,
                'retry_of_dispatch_id' => $id,
            ]);
            if ($retryTransaction) {
                $this->db->commit();
                $retryTransaction = false;
            }
            set_flash('success', 'ارسال مجدد در صف ثبت شد؛ شناسه کمپین جدید: ' . $result['dispatch_id']);
            header('Location: /bulk-sms/dispatch?id=' . $result['dispatch_id']);
            exit;
        } catch (Throwable $e) {
            if ($retryTransaction) {
                $this->db->rollback();
            }
            set_flash('error', 'ثبت ارسال مجدد ناموفق بود: ' . $e->getMessage());
            header('Location: /bulk-sms/dispatch?id=' . $id);
            exit;
        }
    }
}
