<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsPhoneNormalizer.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsDispatchService.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsCampaignService.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsCsvImportService.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsExcelImportService.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsReportSyncService.php';

final class BulkSmsController
{
    private mysqli $db;

    public function __construct(mysqli $mysqli)
    {
        $this->db = $mysqli;
    }

    private function guard(string|array $permission): void
    {
        require_login();
        abort_if_cannot($permission);
    }

    private function csrf(): void
    {
        verify_csrf();
    }

    private function go(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    private function rows(string $sql, string $types = '', array $params = []): array
    {
        if ($types === '') {
            return fetch_all($sql);
        }
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('خطا در آماده‌سازی پرس‌وجو: ' . $this->db->error);
        }
        $bind = [$types];
        foreach ($params as $index => &$value) {
            $bind[] = &$value;
        }
        call_user_func_array([$stmt, 'bind_param'], $bind);
        unset($value);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $result;
    }

    private function one(string $sql, string $types = '', array $params = []): ?array
    {
        $rows = $this->rows($sql, $types, $params);
        return $rows[0] ?? null;
    }

    private function flashAndGo(string $type, string $message, string $url = '/bulk-sms'): void
    {
        set_flash($type, $message);
        $this->go($url);
    }

    public function index(): void
    {
        $userId = $_SESSION['user_id'];
        $user_info = current_user();
        $this->guard(['view_bulk_sms', 'send_bulk_sms', 'manage_bulk_sms_organizations', 'manage_bulk_sms_numbers', 'view_bulk_sms_reports']);
        $organizations = $this->rows("SELECT o.id, o.organization_name, o.description, o.created_at,
            COUNT(n.id) AS number_count,
            SUM(CASE WHEN n.is_active = 1 THEN 1 ELSE 0 END) AS active_count
            FROM sms_bulk_organizations o
            LEFT JOIN sms_bulk_numbers n ON n.organization_id = o.id
            GROUP BY o.id ORDER BY o.id DESC");
        $numbers = $this->rows("SELECT n.id, n.phone_number, n.fullname, n.normalized_phone, n.description, n.is_active,
            n.source, o.organization_name
            FROM sms_bulk_numbers n JOIN sms_bulk_organizations o ON o.id=n.organization_id
            ORDER BY n.id DESC LIMIT 250");
        $dispatches = $this->rows("SELECT d.*, o.organization_name, p.panel_name
            FROM sms_bulk_dispatches d
            LEFT JOIN sms_bulk_organizations o ON o.id=d.organization_id
            LEFT JOIN sms_panels p ON p.id=d.panel_id
            ORDER BY d.id DESC LIMIT 100");
        $panels = $this->rows("SELECT id, panel_name, class_name, max_recipients_per_request FROM sms_panels WHERE is_active=1 ORDER BY panel_name");
        $accounts = $this->rows("SELECT id, panel_id, account_name, username, api_key, price FROM sms_panel_accounts WHERE is_active=1 ORDER BY id");
        $senders = $this->rows("SELECT id, panel_id, number FROM sms_numbers ORDER BY panel_id, number");
        $flash = get_flash();
        $csrf = csrf_token();
        $NAV = 'ارسال پیامک انبوه';
        include BASE_PATH . '/app/views/sms/bulk/index.php';
    }

    public function organizationStore(): void
    {
        $this->guard('manage_bulk_sms_organizations');
        $this->csrf();
        $name = trim((string)($_POST['organization_name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        if ($name === '') {
            $this->flashAndGo('error', 'نام سازمان یا گروه الزامی است.');
        }
        $stmt = $this->db->prepare("INSERT INTO sms_bulk_organizations (organization_name, description, created_by) VALUES (?, ?, ?)");
        if (!$stmt) {
            $this->flashAndGo('error', 'آماده‌سازی ثبت گروه ناموفق بود.');
        }
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $stmt->bind_param('ssi', $name, $description, $userId);
        if (!$stmt->execute()) {
            $error = $stmt->errno === 1062 ? 'این نام گروه قبلاً ثبت شده است.' : 'ثبت گروه انجام نشد: ' . $stmt->error;
            $stmt->close();
            $this->flashAndGo('error', $error);
        }
        $stmt->close();
        $this->flashAndGo('success', 'گروه مخاطبان ثبت شد.');
    }

    public function organizationDelete(): void
    {
        $this->guard('manage_bulk_sms_organizations');
        $this->csrf();
        $id = (int)($_POST['organization_id'] ?? 0);
        if ($id < 1) {
            $this->flashAndGo('error', 'گروه انتخابی معتبر نیست.');
        }
        $stmt = $this->db->prepare("DELETE FROM sms_bulk_organizations WHERE id=?");
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            $stmt->close();
            $this->flashAndGo('error', 'حذف گروه ممکن نیست؛ اگر شماره یا سابقه ارسال دارد ابتدا آن‌ها را بررسی کنید.');
        }
        $stmt->close();
        $this->flashAndGo('success', 'گروه حذف شد.');
    }

    public function numberStore(): void
    {
        $this->guard('manage_bulk_sms_numbers');
        $this->csrf();
        $organizationId = (int)($_POST['organization_id'] ?? 0);
        $raw = trim((string)($_POST['phone_number'] ?? ''));
        $fullname = trim((string)($_POST['fullname'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $normalized = BulkSmsPhoneNormalizer::normalize($raw);
        if ($organizationId < 1 || !$normalized['valid']) {
            $this->flashAndGo('error', $normalized['valid'] ? 'گروه را انتخاب کنید.' : 'شماره معتبر نیست: ' . ($normalized['reason'] ?? ''));
        }
        $stmt = $this->db->prepare("INSERT INTO sms_bulk_numbers (organization_id, phone_number, fullname, normalized_phone, source, description, created_by) VALUES (?, ?, ?, ?, 'manual', ?, ?)");
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $phone = $normalized['phone'];
        $stmt->bind_param('issssi', $organizationId, $raw, $fullname, $phone, $description, $userId);
        if (!$stmt->execute()) {
            $message = $stmt->errno === 1062 ? 'این شماره قبلاً در همین گروه ثبت شده است.' : 'ثبت شماره ناموفق بود: ' . $stmt->error;
            $stmt->close();
            $this->flashAndGo('error', $message);
        }
        $stmt->close();
        $this->flashAndGo('success', 'شماره به گروه اضافه شد.');
    }

    public function numberToggle(): void
    {
        $this->guard('manage_bulk_sms_numbers');
        $this->csrf();
        $id = (int)($_POST['number_id'] ?? 0);
        $stmt = $this->db->prepare("UPDATE sms_bulk_numbers SET is_active=IF(is_active=1,0,1) WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $this->flashAndGo('success', 'وضعیت شماره تغییر کرد.');
    }

    public function importNumbers(): void
    {
        $this->guard('manage_bulk_sms_numbers');
        $this->csrf();
        $organizationId = (int)($_POST['organization_id'] ?? 0);
        if ($organizationId < 1 || empty($_FILES['contacts_file']['tmp_name']) || $_FILES['contacts_file']['error'] !== UPLOAD_ERR_OK) {
            $this->flashAndGo('error', 'گروه و فایل معتبر را انتخاب کنید.');
        }
        if ($_FILES['contacts_file']['size'] > 15 * 1024 * 1024) {
            $this->flashAndGo('error', 'حداکثر حجم فایل ۱۵ مگابایت است.');
        }
        $name = strtolower((string)($_FILES['contacts_file']['name'] ?? ''));
        try {
            if (str_ends_with($name, '.csv')) {
                $preview = (new BulkSmsCsvImportService())->preview($_FILES['contacts_file']['tmp_name']);
            } elseif (str_ends_with($name, '.xlsx')) {
                $preview = (new BulkSmsExcelImportService())->preview($_FILES['contacts_file']['tmp_name']);
            } else {
                throw new InvalidArgumentException('فقط فایل CSV یا XLSX پذیرفته می‌شود.');
            }
            $stmt = $this->db->prepare("INSERT IGNORE INTO sms_bulk_numbers (organization_id, phone_number, fullname, normalized_phone, source, created_by) VALUES (?, ?, ?, ?, 'excel', ?)");
            $userId = (int)($_SESSION['user_id'] ?? 0);
            $inserted = 0;
            foreach ($preview['valid'] as $item) {
                $phone = $item['phone'];
                $fullname = (string)($item['fullname'] ?? '');
                $stmt->bind_param('isssi', $organizationId, $phone, $fullname, $phone, $userId);
                if ($stmt->execute()) {
                    $inserted += $stmt->affected_rows;
                }
            }
            $stmt->close();
            $this->flashAndGo('success', "درون‌ریزی پایان یافت؛ {$inserted} شماره جدید ثبت شد، {$preview['invalid_count']} شماره نامعتبر و {$preview['duplicate_count']} تکراری در فایل نادیده گرفته شد.");
        } catch (Throwable $e) {
            $this->flashAndGo('error', 'درون‌ریزی انجام نشد: ' . $e->getMessage());
        }
    }

    public function send(): void
    {
        $this->guard('send_bulk_sms');
        $this->csrf();
        $organizationId = (int)($_POST['organization_id'] ?? 0);
        $panelId = (int)($_POST['panel_id'] ?? 0);
        $accountId = (int)($_POST['sms_account_id'] ?? 0);
        $senderId = (int)($_POST['sender_number_id'] ?? 0);
        $method = (string)($_POST['send_method'] ?? 'webservice');
        $message = trim((string)($_POST['message_text'] ?? ''));
        if ($message === '') {
            $this->flashAndGo('error', 'متن پیامک الزامی است.');
        }
        try {
            if ($organizationId > 0) {
                $recipients = $this->rows("SELECT id AS bulk_number_id, normalized_phone AS phone, fullname FROM sms_bulk_numbers WHERE organization_id=? AND is_active=1 ORDER BY id", 'i', [$organizationId]);
            } else {
                $recipients = [];
                foreach (preg_split('/[\r\n,;]+/u', (string)($_POST['manual_recipients'] ?? '')) as $phone) {
                    if (trim($phone) !== '') {
                        $normalized = BulkSmsPhoneNormalizer::normalize(trim($phone));
                        if ($normalized['valid']) {
                            $recipients[] = ['phone' => $normalized['phone']];
                        }
                    }
                }
            }
            $service = new BulkSmsDispatchService($this->db);
            $result = $service->createAndSend($recipients, $message, [
                'panel_id' => $panelId,
                'sms_account_id' => $accountId,
                'sender_number_id' => $senderId,
            ], [
                'organization_id' => $organizationId > 0 ? $organizationId : null,
                'send_method' => $method,
                'created_by' => (int)($_SESSION['user_id'] ?? 0),
            ]);
            $this->flashAndGo('success', 'درخواست ارسال ثبت شد. شناسه عملیات: ' . $result['dispatch_id'] . ' | وضعیت: ' . $result['status'], '/bulk-sms/dispatch?id=' . $result['dispatch_id']);
        } catch (Throwable $e) {
            $this->flashAndGo('error', 'ارسال انجام نشد: ' . $e->getMessage());
        }
    }

    public function dispatchDetail(): void
    {
        $this->guard('view_bulk_sms_reports');
        $id = (int)($_GET['id'] ?? 0);
        $dispatch = $this->one("SELECT d.*, o.organization_name, p.panel_name FROM sms_bulk_dispatches d
            LEFT JOIN sms_bulk_organizations o ON o.id=d.organization_id
            LEFT JOIN sms_panels p ON p.id=d.panel_id WHERE d.id=?", 'i', [$id]);
        if (!$dispatch) {
            $this->flashAndGo('error', 'عملیات پیدا نشد.');
        }
        $reports = $this->rows("SELECT * FROM sms_bulk_message_reports WHERE dispatch_id=? ORDER BY id DESC LIMIT 2000", 'i', [$id]);
        $queueJobs = $this->rows("SELECT id, sequence_no, job_type, recipient_count, status, available_at, started_at, completed_at, attempt_count, last_error FROM sms_bulk_queue WHERE dispatch_id=? ORDER BY sequence_no", 'i', [$id]);
        $senders = $this->rows("SELECT id, panel_id, number FROM sms_numbers ORDER BY panel_id, number");
        $flash = get_flash();
        $csrf = csrf_token();
        $NAV = 'گزارش پیامک انبوه';
        include BASE_PATH . '/app/views/sms/bulk/dispatch-detail.php';
    }

    public function syncReports(): void
    {
        $this->guard('sync_bulk_sms_reports');
        $this->csrf();
        $id = (int)($_POST['dispatch_id'] ?? 0);
        try {
            $result = (new BulkSmsReportSyncService($this->db))->sync($id);
            $this->flashAndGo('success', 'همگام‌سازی گزارش انجام شد؛ تعداد به‌روزرسانی: ' . (int)($result['updated'] ?? 0), '/bulk-sms/dispatch?id=' . $id);
        } catch (Throwable $e) {
            $this->flashAndGo('error', 'همگام‌سازی گزارش ناموفق بود: ' . $e->getMessage(), '/bulk-sms/dispatch?id=' . $id);
        }
    }

    public function retryFailed(): void
    {
        $this->guard('retry_bulk_sms');
        $this->csrf();
        $id = (int)($_POST['dispatch_id'] ?? 0);
        $senderId = (int)($_POST['sender_number_id'] ?? 0);
        try {
            $original = $this->one("SELECT * FROM sms_bulk_dispatches WHERE id=?", 'i', [$id]);
            if (!$original) {
                throw new InvalidArgumentException('عملیات اصلی پیدا نشد.');
            }
            $recipients = $this->rows("SELECT recipient_number AS phone, bulk_number_id, recipient_fullname AS fullname FROM sms_bulk_message_reports
                WHERE dispatch_id=? AND status IN ('failed','blacklisted','not_sent') ORDER BY id", 'i', [$id]);
            if (!$recipients) {
                throw new InvalidArgumentException('گیرنده ناموفق یا مسدود برای تلاش مجدد وجود ندارد.');
            }
            $result = (new BulkSmsDispatchService($this->db))->createAndSend(
                $recipients,
                (string)$original['message_text'],
                ['panel_id'=>(int)$original['panel_id'], 'sms_account_id'=>(int)$original['sms_account_id'], 'sender_number_id'=>$senderId],
                ['organization_id'=>$original['organization_id'] ? (int)$original['organization_id'] : null,
                 'send_method'=>(string)$original['send_method'], 'created_by'=>(int)($_SESSION['user_id'] ?? 0),
                 'retry_of_dispatch_id'=>$id]
            );
            $this->flashAndGo('success', 'ارسال مجدد انجام شد. شناسه عملیات جدید: ' . $result['dispatch_id'], '/bulk-sms/dispatch?id=' . $result['dispatch_id']);
        } catch (Throwable $e) {
            $this->flashAndGo('error', 'ارسال مجدد ناموفق بود: ' . $e->getMessage(), '/bulk-sms/dispatch?id=' . $id);
        }
    }
}
