<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsPhoneNormalizer.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsCampaignService.php';

final class BulkSmsQueuedSubmitController
{
    private mysqli $db;

    public function __construct(mysqli $db) { $this->db = $db; }

    private function redirect(string $type, string $message, string $url = '/bulk-sms'): void
    {
        set_flash($type, $message);
        header('Location: ' . $url);
        exit;
    }

    public function submit(): void
    {
        require_login();
        abort_if_cannot('send_bulk_sms');
        verify_csrf();

        $organizationId = (int)($_POST['organization_id'] ?? 0);
        $panelId = (int)($_POST['panel_id'] ?? 0);
        $accountId = (int)($_POST['sms_account_id'] ?? 0);
        $senderId = (int)($_POST['sender_number_id'] ?? 0);
        $method = (string)($_POST['send_method'] ?? 'webservice');
        $message = trim((string)($_POST['message_text'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $schedule = trim((string)($_POST['scheduled_at'] ?? ''));
        $scheduledAt = $schedule === '' ? null : str_replace('T', ' ', $schedule) . (strlen($schedule) === 16 ? ':00' : '');

        try {
            if ($organizationId > 0) {
                $start = max(1, (int)($_POST['recipient_start'] ?? 1));
                $end = (int)($_POST['recipient_end'] ?? 0);
                $countStmt = $this->db->prepare("SELECT COUNT(*) AS total FROM sms_bulk_numbers WHERE organization_id=? AND is_active=1");
                $countStmt->bind_param('i', $organizationId);
                $countStmt->execute();
                $total = (int)($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
                $countStmt->close();
                if ($total < 1) throw new InvalidArgumentException('این گروه مخاطب فعال ندارد.');
                $end = $end > 0 ? $end : $total;
                if ($start > $end || $end > $total) throw new InvalidArgumentException('بازه مخاطبان معتبر نیست؛ تعداد فعال: ' . $total);
                $limit = $end - $start + 1;
                $offset = $start - 1;
                $stmt = $this->db->prepare("SELECT id AS bulk_number_id, normalized_phone AS phone, fullname
                    FROM sms_bulk_numbers WHERE organization_id=? AND is_active=1 ORDER BY id ASC LIMIT ? OFFSET ?");
                $stmt->bind_param('iii', $organizationId, $limit, $offset);
                $stmt->execute();
                $recipients = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();
            } else {
                $recipients = [];
                foreach (preg_split('/[\r\n,;]+/u', (string)($_POST['manual_recipients'] ?? '')) as $phone) {
                    $phone = trim($phone);
                    if ($phone === '') continue;
                    $normalized = BulkSmsPhoneNormalizer::normalize($phone);
                    if ($normalized['valid']) $recipients[] = ['phone' => $normalized['phone']];
                }
                $start = null;
                $end = null;
            }

            $result = (new BulkSmsCampaignService($this->db))->create($recipients, $message, [
                'panel_id' => $panelId, 'sms_account_id' => $accountId, 'sender_number_id' => $senderId,
            ], [
                'organization_id' => $organizationId > 0 ? $organizationId : null,
                'send_method' => $method,
                'created_by' => (int)($_SESSION['user_id'] ?? 0),
                'description' => $description,
                'recipient_start' => $start,
                'recipient_end' => $end,
                'scheduled_at' => $scheduledAt,
            ]);
            $this->redirect('success', 'کمپین در صف ثبت شد؛ شناسه: ' . $result['dispatch_id'] . '؛ تعداد کارهای صف: ' . $result['job_count'] . '؛ هزینه تخمینی: ' . number_format($result['estimated_cost'], 2), '/bulk-sms/dispatch?id=' . $result['dispatch_id']);
        } catch (Throwable $e) {
            $this->redirect('error', 'ثبت کمپین ناموفق بود: ' . $e->getMessage());
        }
    }
}
