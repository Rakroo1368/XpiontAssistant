<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsPhoneNormalizer.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsCampaignService.php';

final class BulkSmsQueuedSubmitController
{
    private mysqli $db;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    private function redirect(string $type, string $message, string $url = '/bulk-sms'): void
    {
        set_flash($type, $message);
        header('Location: ' . $url);
        exit;
    }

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

    private function parseManualRecipients(): array
    {
        $recipients = [];
        foreach (preg_split('/[\r\n,;]+/u', (string)($_POST['manual_recipients'] ?? '')) as $phone) {
            $phone = trim($phone);
            if ($phone === '') continue;
            $normalized = BulkSmsPhoneNormalizer::normalize($phone);
            if ($normalized['valid']) {
                $recipients[] = ['phone' => $normalized['phone']];
            }
        }
        return $recipients;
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
            throw new InvalidArgumentException('این حساب پنل پیامک به شعبه فعالِ منطقه انتخاب‌شده متصل نیست یا دسترسی آن برای شما مجاز نیست.');
        }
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
        $regionId = (int)($_POST['region_id'] ?? 0);

        try {
            $scheduledAt = $this->resolveScheduledAt();
            if ($organizationId > 0) {
                $orgStmt = $this->db->prepare("SELECT region_id FROM sms_bulk_organizations
                    WHERE id=? AND is_active=1 LIMIT 1");
                $orgStmt->bind_param('i', $organizationId);
                $orgStmt->execute();
                $organization = $orgStmt->get_result()->fetch_assoc();
                $orgStmt->close();
                if (!$organization) throw new InvalidArgumentException('گروه انتخاب‌شده وجود ندارد یا غیرفعال است.');
                $regionId = (int)$organization['region_id'];
                if (!$this->userCanAccessRegion($regionId)) {
                    throw new InvalidArgumentException('شما به منطقه این گروه دسترسی ندارید.');
                }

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
                // Optional manual numbers join the selected group's recipients
                // and inherit the group's region in this same campaign.
                $recipients = array_merge($recipients, $this->parseManualRecipients());
            } else {
                if ($regionId < 1 || !$this->userCanAccessRegion($regionId)) {
                    throw new InvalidArgumentException('برای ارسال دستی باید یک منطقه مجاز انتخاب کنید.');
                }
                $recipients = $this->parseManualRecipients();
                $start = null;
                $end = null;
            }

            $this->assertAccountAccess($accountId, $regionId);

            $result = (new BulkSmsCampaignService($this->db))->create($recipients, $message, [
                'panel_id' => $panelId,
                'sms_account_id' => $accountId,
                'sender_number_id' => $senderId,
            ], [
                'organization_id' => $organizationId > 0 ? $organizationId : null,
                'region_id' => $regionId,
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
    private function resolveScheduledAt(): ?string
    {
        $mode = (string)($_POST['schedule_mode'] ?? 'immediate');

        // ارسال فوری: زمان‌بندی مشخصی ندارد
        if ($mode === 'immediate') {
            return null;
        }

        if ($mode !== 'scheduled') {
            throw new InvalidArgumentException('نحوه ارسال معتبر نیست.');
        }

        $date = trim((string)($_POST['scheduled_date'] ?? ''));
        $time = trim((string)($_POST['scheduled_time'] ?? ''));

        // تاریخ شمسی با قالب YYYY/MM/DD
        $date = str_replace(
            ['-', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['/', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            $date
        );

        if (!preg_match('/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/', $date, $matches)) {
            throw new InvalidArgumentException('فرمت تاریخ ارسال معتبر نیست.');
        }

        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
            throw new InvalidArgumentException('ساعت ارسال معتبر نیست.');
        }

        $jy = (int)$matches[1];
        $jm = (int)$matches[2];
        $jd = (int)$matches[3];

        // تبدیل تاریخ شمسی به میلادی
        $gregorian = jalali_to_gregorian($jy, $jm, $jd, '-');

        if (!is_string($gregorian)) {
            throw new InvalidArgumentException('تاریخ ارسال معتبر نیست.');
        }

        $gregorianParts = explode('-', $gregorian);

        if (
            count($gregorianParts) !== 3 ||
            !checkdate(
                (int)$gregorianParts[1],
                (int)$gregorianParts[2],
                (int)$gregorianParts[0]
            )
        ) {
            throw new InvalidArgumentException('تاریخ ارسال معتبر نیست.');
        }

        // استانداردسازی قالب تاریخ میلادی
        $gregorian = sprintf(
            '%04d-%02d-%02d',
            (int)$gregorianParts[0],
            (int)$gregorianParts[1],
            (int)$gregorianParts[2]
        );

        // کنترل صحت واقعی تاریخ با تبدیل مجدد به شمسی
        $checkDate = explode('-', $gregorian);
        $backToJalali = gregorian_to_jalali(
            (int)$checkDate[0],
            (int)$checkDate[1],
            (int)$checkDate[2],
            '/'
        );

        $backParts = explode('/', str_replace('-', '/', $backToJalali));

        if (
            count($backParts) !== 3 ||
            (int)$backParts[0] !== $jy ||
            (int)$backParts[1] !== $jm ||
            (int)$backParts[2] !== $jd
        ) {
            throw new InvalidArgumentException('تاریخ شمسی واردشده معتبر نیست.');
        }

        // زمان برنامه با منطقه زمانی تهران بررسی می‌شود
        $timezone = new DateTimeZone('Asia/Tehran');

        $scheduledDateTime = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i',
            $gregorian . ' ' . $time,
            $timezone
        );

        if (!$scheduledDateTime) {
            throw new InvalidArgumentException('تاریخ و ساعت ارسال معتبر نیست.');
        }

        $now = new DateTimeImmutable('now', $timezone);

        if ($scheduledDateTime <= $now) {
            throw new InvalidArgumentException(
                'زمان ارسال باید از زمان فعلی جلوتر باشد.'
            );
        }

        return $scheduledDateTime->format('Y-m-d H:i:s');
    }
}
