<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsCampaignService.php';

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

        try {
            $stmt = $this->db->prepare("SELECT * FROM sms_bulk_dispatches WHERE id=?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $original = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$original) throw new InvalidArgumentException('عملیات اصلی پیدا نشد.');

            $stmt = $this->db->prepare("SELECT recipient_number AS phone, bulk_number_id, recipient_fullname AS fullname
                FROM sms_bulk_message_reports
                WHERE dispatch_id=? AND (
                    status IN ('failed','blacklisted','not_sent')
                    OR (status='unknown' AND error_message LIKE 'Could not resolve host:%')
                ) ORDER BY id");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $recipients = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            if (!$recipients) throw new InvalidArgumentException('گیرنده ناموفق یا مسدود برای تلاش مجدد وجود ندارد.');

            $result = (new BulkSmsCampaignService($this->db))->create($recipients, (string)$original['message_text'], [
                'panel_id' => (int)$original['panel_id'],
                'sms_account_id' => (int)$original['sms_account_id'],
                'sender_number_id' => $senderId,
            ], [
                'organization_id' => $original['organization_id'] ? (int)$original['organization_id'] : null,
                'send_method' => (string)$original['send_method'],
                'created_by' => (int)($_SESSION['user_id'] ?? 0),
                'description' => 'ارسال مجدد کمپین #' . $id,
                'retry_of_dispatch_id' => $id,
            ]);
            set_flash('success', 'ارسال مجدد در صف ثبت شد؛ شناسه کمپین جدید: ' . $result['dispatch_id']);
            header('Location: /bulk-sms/dispatch?id=' . $result['dispatch_id']);
            exit;
        } catch (Throwable $e) {
            set_flash('error', 'ثبت ارسال مجدد ناموفق بود: ' . $e->getMessage());
            header('Location: /bulk-sms/dispatch?id=' . $id);
            exit;
        }
    }
}
