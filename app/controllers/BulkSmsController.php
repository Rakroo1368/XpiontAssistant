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
        error_log('FLASH SET: ' . json_encode([
            'session_id' => session_id(),
            'flash' => $_SESSION['flash'] ?? null
        ], JSON_UNESCAPED_UNICODE));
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
        $countResult = $this->rows("
    SELECT COUNT(*) AS total
    FROM sms_bulk_numbers
");

        $totalNumbers = (int)($countResult[0]['total'] ?? 0);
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
        error_log('FLASH GET: ' . json_encode([
            'session_id' => session_id(),
            'flash' => $flash
        ], JSON_UNESCAPED_UNICODE));
        $csrf = csrf_token();
        $importPreview = $_SESSION['bulk_sms_import_preview'] ?? null;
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

        try {
            if (!$stmt->execute()) {
                $errno = $stmt->errno;
                $stmt->close();

                $message = $errno === 1062
                    ? 'این شماره قبلاً در همین گروه ثبت شده است.'
                    : 'ثبت شماره ناموفق بود. لطفاً دوباره تلاش کنید.';

                $this->flashAndGo('error', $message);
                return;
            }
        } catch (mysqli_sql_exception $e) {
            $errno = (int)$e->getCode();
            error_log('Bulk SMS numberStore: ' . $e->getMessage());

            $stmt->close();

            $message = $errno === 1062
                ? 'این شماره قبلاً در همین گروه ثبت شده است.'
                : 'خطا در ثبت شماره. لطفاً دوباره تلاش کنید.';

            $this->flashAndGo('error', $message);
            return;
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

    private function clearPendingImportPreview(): void
    {
        $pending = $_SESSION['bulk_sms_import_preview'] ?? null;
        if (is_array($pending) && !empty($pending['path']) && is_file($pending['path'])) {
            @unlink($pending['path']);
        }
        unset($_SESSION['bulk_sms_import_preview']);
    }

    public function importNumbers(): void
    {
        $this->guard('manage_bulk_sms_numbers');
        $this->csrf();

        $organizationId = (int)($_POST['organization_id'] ?? 0);
        $file = $_FILES['contacts_file'] ?? null;
        if (
            $organizationId < 1 ||
            !is_array($file) ||
            empty($file['tmp_name']) ||
            (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        ) {
            $this->flashAndGo('error', 'گروه و فایل معتبر را انتخاب کنید.');
        }
        if ((int)($file['size'] ?? 0) > 15 * 1024 * 1024) {
            $this->flashAndGo('error', 'حداکثر حجم فایل ۱۵ مگابایت است.');
        }

        $organization = $this->one(
            "SELECT id, organization_name FROM sms_bulk_organizations WHERE id=?",
            'i',
            [$organizationId]
        );
        if (!$organization) {
            $this->flashAndGo('error', 'گروه مقصد پیدا نشد.');
        }

        $filename = basename((string)($file['name'] ?? ''));
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        // A new import attempt replaces any earlier unconfirmed preview.
        $this->clearPendingImportPreview();

        try {
            if ($extension === 'csv') {
                $preview = (new BulkSmsCsvImportService())->preview($file['tmp_name']);
            } elseif ($extension === 'xlsx') {
                $preview = (new BulkSmsExcelImportService())->preview($file['tmp_name']);
            } else {
                throw new InvalidArgumentException('فقط فایل CSV یا XLSX پذیرفته می‌شود.');
            }

            // The full valid list stays in a private temporary file; only a small
            // sample and summary are kept in the session for the preview screen.
            $temporaryPath = tempnam(sys_get_temp_dir(), 'bulk_sms_import_');
            if ($temporaryPath === false) {
                throw new RuntimeException('ساخت فایل موقت برای پیش‌نمایش ناموفق بود.');
            }

            $payload = json_encode(
                ['valid' => $preview['valid']],
                JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
            );
            if ($payload === false || file_put_contents($temporaryPath, $payload, LOCK_EX) === false) {
                @unlink($temporaryPath);
                throw new RuntimeException('ذخیره اطلاعات پیش‌نمایش ناموفق بود.');
            }

            $_SESSION['bulk_sms_import_preview'] = [
                'path' => $temporaryPath,
                'organization_id' => $organizationId,
                'organization_name' => $organization['organization_name'],
                'filename' => $filename,
                'created_at' => time(),
                'processed_rows' => (int)$preview['processed_rows'],
                'valid_count' => (int)$preview['valid_count'],
                'invalid_count' => (int)$preview['invalid_count'],
                'duplicate_count' => (int)$preview['duplicate_count'],
                'phone_column' => (string)$preview['phone_column'],
                'fullname_column' => $preview['fullname_column'],
                'valid_sample' => array_slice($preview['valid'], 0, 100),
                'invalid_sample' => array_slice($preview['invalid'], 0, 100),
                'duplicate_sample' => array_slice($preview['duplicates'], 0, 100),
            ];

            $this->flashAndGo(
                'success',
                'پیش‌نمایش آماده شد. هنوز هیچ شماره‌ای در گروه ثبت نشده است.'
            );
        } catch (Throwable $e) {
            $this->flashAndGo('error', 'اعتبارسنجی فایل انجام نشد: ' . $e->getMessage());
        }
    }

    public function confirmImportNumbers(): void
    {
        $this->guard('manage_bulk_sms_numbers');
        $this->csrf();

        $pending = $_SESSION['bulk_sms_import_preview'] ?? null;
        if (!is_array($pending) || empty($pending['path']) || empty($pending['organization_id'])) {
            $this->flashAndGo('error', 'پیش‌نمایش معتبری برای ثبت وجود ندارد.');
        }

        if (time() - (int)($pending['created_at'] ?? 0) > 1800) {
            $this->clearPendingImportPreview();
            $this->flashAndGo('error', 'مهلت پیش‌نمایش تمام شده است؛ لطفاً فایل را دوباره انتخاب کنید.');
        }

        $temporaryPath = realpath((string)$pending['path']);
        $temporaryDirectory = realpath(sys_get_temp_dir());
        if (
            $temporaryPath === false ||
            $temporaryDirectory === false ||
            dirname($temporaryPath) !== $temporaryDirectory ||
            !is_file($temporaryPath) ||
            !is_readable($temporaryPath)
        ) {
            $this->clearPendingImportPreview();
            $this->flashAndGo('error', 'فایل موقت پیش‌نمایش معتبر یا قابل خواندن نیست.');
        }

        $organizationId = (int)$pending['organization_id'];
        $organization = $this->one(
            "SELECT id FROM sms_bulk_organizations WHERE id=?",
            'i',
            [$organizationId]
        );
        if (!$organization) {
            $this->clearPendingImportPreview();
            $this->flashAndGo('error', 'گروه مقصد دیگر وجود ندارد.');
        }

        $decoded = json_decode((string)file_get_contents($temporaryPath), true);
        if (!is_array($decoded) || !isset($decoded['valid']) || !is_array($decoded['valid'])) {
            $this->clearPendingImportPreview();
            $this->flashAndGo('error', 'اطلاعات پیش‌نمایش قابل بازیابی نیست؛ لطفاً فایل را دوباره بارگذاری کنید.');
        }

        $inserted = 0;
        try {
            if (!$this->db->begin_transaction()) {
                throw new RuntimeException('شروع تراکنش ثبت شماره‌ها ناموفق بود.');
            }

            $stmt = $this->db->prepare(
                "INSERT IGNORE INTO sms_bulk_numbers
                    (organization_id, phone_number, fullname, normalized_phone, source, created_by)
                 VALUES (?, ?, ?, ?, 'excel', ?)"
            );
            if (!$stmt) {
                throw new RuntimeException('آماده‌سازی ثبت شماره‌ها ناموفق بود: ' . $this->db->error);
            }

            $userId = (int)($_SESSION['user_id'] ?? 0);
            foreach ($decoded['valid'] as $item) {
                $phone = (string)($item['phone'] ?? '');
                $fullname = (string)($item['fullname'] ?? '');
                if ($phone === '') {
                    continue;
                }
                $stmt->bind_param('isssi', $organizationId, $phone, $fullname, $phone, $userId);
                if (!$stmt->execute()) {
                    throw new RuntimeException('ثبت شماره ناموفق بود: ' . $stmt->error);
                }
                $inserted += $stmt->affected_rows;
            }
            $stmt->close();

            if (!$this->db->commit()) {
                throw new RuntimeException('ثبت نهایی شماره‌ها ناموفق بود.');
            }

            $invalidCount = (int)$pending['invalid_count'];
            $duplicateCount = (int)$pending['duplicate_count'];
            $this->clearPendingImportPreview();
            $this->flashAndGo(
                'success',
                "درون‌ریزی با تأیید شما انجام شد؛ {$inserted} شماره جدید ثبت شد، {$invalidCount} شماره نامعتبر و {$duplicateCount} تکراری در فایل نادیده گرفته شد."
            );
        } catch (Throwable $e) {
            $this->db->rollback();
            $this->clearPendingImportPreview();
            $this->flashAndGo('error', 'ثبت شماره‌ها ناموفق بود: ' . $e->getMessage());
        }
    }

    public function cancelImportNumbers(): void
    {
        $this->guard('manage_bulk_sms_numbers');
        $this->csrf();
        $this->clearPendingImportPreview();
        $this->flashAndGo('success', 'پیش‌نمایش لغو شد؛ هیچ شماره‌ای ثبت نشد.');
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
        $userId = $_SESSION['user_id'];
        $user_info = current_user();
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
                ['panel_id' => (int)$original['panel_id'], 'sms_account_id' => (int)$original['sms_account_id'], 'sender_number_id' => $senderId],
                [
                    'organization_id' => $original['organization_id'] ? (int)$original['organization_id'] : null,
                    'send_method' => (string)$original['send_method'],
                    'created_by' => (int)($_SESSION['user_id'] ?? 0),
                    'retry_of_dispatch_id' => $id
                ]
            );
            $this->flashAndGo('success', 'ارسال مجدد انجام شد. شناسه عملیات جدید: ' . $result['dispatch_id'], '/bulk-sms/dispatch?id=' . $result['dispatch_id']);
        } catch (Throwable $e) {
            $this->flashAndGo('error', 'ارسال مجدد ناموفق بود: ' . $e->getMessage(), '/bulk-sms/dispatch?id=' . $id);
        }
    }
}