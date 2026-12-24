<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsPhoneNormalizer.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsCampaignService.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsCsvImportService.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsExcelImportService.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsReportSyncService.php';
require_once BASE_PATH . '/app/services/ContractAccessService.php';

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

    private function flashAndGo(string $type, string $message, string $url = '/bulk-sms/groups'): void
    {
        set_flash($type, $message);
        error_log('FLASH SET: ' . json_encode([
            'session_id' => session_id(),
            'flash' => $_SESSION['flash'] ?? null
        ], JSON_UNESCAPED_UNICODE));
        $this->go($url);
    }

    private function userId(): int
    {
        return (int)($_SESSION['user_id'] ?? 0);
    }

    private function assertRegionAccess(int $regionId): void
    {
        if ($regionId < 1) {
            throw new InvalidArgumentException('استان معتبر نیست.');
        }
        $userId = $this->userId();
        $allowed = $this->one("SELECT 1 AS allowed
            FROM user_regions ur
            INNER JOIN regions r ON r.id=ur.region_id AND r.is_active=1
            WHERE ur.user_id=? AND ur.region_id=? LIMIT 1", 'ii', [$userId, $regionId]);
        if (!$allowed) {
            throw new InvalidArgumentException('شما به این استان دسترسی ندارید.');
        }
    }

    private function assertGroupContractAccess(int $contractId, int $regionId): void
    {
        if ($contractId <= 0) {
            return;
        }

        $contract = $this->one(
            "SELECT id, region_id, contract_type
             FROM contracts
             WHERE id=? AND status IN ('active','renewing','inactive')
             LIMIT 1",
            'i',
            [$contractId]
        );

        if (!$contract || !ContractAccessService::canSelectContract($this->userId(), $contractId)) {
            throw new InvalidArgumentException('قرارداد انتخاب‌شده معتبر نیست یا به آن دسترسی ندارید.');
        }

        if (
            ($contract['contract_type'] === 'national' && $contract['region_id'] !== null) ||
            ($contract['contract_type'] === 'provincial' && (int)$contract['region_id'] !== $regionId) ||
            !in_array($contract['contract_type'], ['national', 'provincial'], true)
        ) {
            throw new InvalidArgumentException('قرارداد استانی باید متعلق به استان گروه باشد؛ قرارداد سراسری برای همه استان‌های مجاز قابل استفاده است.');
        }
    }

    private function organizationForUser(int $organizationId): ?array
    {
        $organization = $this->one("SELECT o.*, r.name AS region_name, c.name AS city_name,
                ct.organization_name AS related_contract_name
            FROM sms_bulk_organizations o
            INNER JOIN regions r ON r.id=o.region_id AND r.is_active=1
            INNER JOIN user_regions ur ON ur.region_id=o.region_id AND ur.user_id=?
            LEFT JOIN cities c ON c.id=o.city_id
            LEFT JOIN contracts ct ON ct.id=o.contract_id
            WHERE o.id=? LIMIT 1", 'ii', [$this->userId(), $organizationId]);
        if (!$organization) {
            throw new InvalidArgumentException('گروه پیدا نشد یا به استان آن دسترسی ندارید.');
        }
        return $organization;
    }

    private function dispatchForUser(int $dispatchId, bool $forUpdate = false): ?array
    {
        $sql = "SELECT d.* FROM sms_bulk_dispatches d
            INNER JOIN regions r ON r.id=d.region_id AND r.is_active=1
            INNER JOIN user_regions ur ON ur.region_id=d.region_id AND ur.user_id=?
            WHERE d.id=? LIMIT 1";
        if ($forUpdate) $sql .= " FOR UPDATE";
        return $this->one($sql, 'ii', [$this->userId(), $dispatchId]);
    }

    private function assertAccountAccess(int $accountId, int $regionId): void
    {
        $allowed = $this->one("SELECT 1 AS allowed
            FROM branch_sms_accounts ba
            INNER JOIN branches b ON b.id=ba.branch_id AND b.is_active=1
            INNER JOIN user_regions ur ON ur.region_id=b.region_id AND ur.user_id=?
            INNER JOIN regions r ON r.id=b.region_id AND r.is_active=1
            WHERE ba.sms_account_id=? AND ba.is_active=1
            LIMIT 1", 'ii', [$this->userId(), $accountId]);
        if (!$allowed) {
            throw new InvalidArgumentException('حساب پنل به شعبه فعال در استان مجاز متصل نیست.');
        }
    }

    public function index(string $bulkPage = 'send'): void
    {
        $pagePermissions = [
            'send' => ['view_bulk_sms', 'send_bulk_sms'],
            'groups' => ['manage_bulk_sms_organizations', 'manage_bulk_sms_numbers'],
            'reports' => ['view_bulk_sms_reports'],
        ];
        if (!isset($pagePermissions[$bulkPage])) {
            http_response_code(404);
            echo '404 - صفحه پیدا نشد';
            return;
        }
        $this->guard($pagePermissions[$bulkPage]);

        $userId = $this->userId();
        $user_info = current_user();

        // Each page section is independently permission-gated. A send-only
        // user must never receive or see reports or contact-management data.
        $canSendBulkSms = can('send_bulk_sms');
        $canManageOrganizations = can('manage_bulk_sms_organizations');
        $canManageNumbers = can('manage_bulk_sms_numbers');
        $canViewReports = can('view_bulk_sms_reports');
        $canUseGroups = $canSendBulkSms || $canManageOrganizations || $canManageNumbers;

        $regions = ($bulkPage !== 'reports' && ($canSendBulkSms || $canManageOrganizations))
            ? $this->rows("SELECT r.id, r.name FROM regions r
                INNER JOIN user_regions ur ON ur.region_id=r.id
                WHERE ur.user_id=? AND r.is_active=1 ORDER BY r.name", 'i', [$userId])
            : [];

        $cities = ($bulkPage === 'groups' && $canUseGroups)
            ? $this->rows("SELECT c.id, c.name, c.region_id
                FROM cities c
                INNER JOIN regions r ON r.id=c.region_id AND r.is_active=1
                INNER JOIN user_regions ur ON ur.region_id=c.region_id AND ur.user_id=?
                WHERE c.is_active=1 ORDER BY r.name, c.name", 'i', [$userId])
            : [];
        $accessibleContracts = ($bulkPage === 'groups' && $canManageOrganizations)
            ? ContractAccessService::selectableContracts($userId)
            : [];
        $allowedGroupRegionIds = array_map('intval', array_column($regions, 'id'));
        $relatedContracts = array_values(array_filter(
            $accessibleContracts,
            static function (array $contract) use ($allowedGroupRegionIds): bool {
                $type = $contract['contract_type'] ?? '';
                return $type === 'national'
                    || ($type === 'provincial'
                        && in_array((int)($contract['region_id'] ?? 0), $allowedGroupRegionIds, true));
            }
        ));

        // Dropdown options are kept separate from the paginated group table.
        // This prevents table pagination from hiding groups in send/import forms.
        $organizationOptions = ($bulkPage !== 'reports' && $canUseGroups)
            ? $this->rows("SELECT o.id, o.organization_name, o.region_id, r.name AS region_name,
                    o.city_id, c.name AS city_name,
                    (SELECT COUNT(*) FROM sms_bulk_numbers an
                     WHERE an.organization_id=o.id AND an.is_active=1) AS active_count
                FROM sms_bulk_organizations o
                INNER JOIN regions r ON r.id=o.region_id AND r.is_active=1
                INNER JOIN user_regions ur ON ur.region_id=o.region_id AND ur.user_id=?
                LEFT JOIN cities c ON c.id=o.city_id
                ORDER BY o.organization_name, o.id DESC", 'i', [$userId])
            : [];

        $groupsSearch = '';
        $groupsPage = 1;
        $groupsTotal = 0;
        $groupsTotalPages = 1;
        $organizations = [];
        if ($bulkPage === 'groups') {
        // Group list: server-side search and 30-row pagination.
        $groupsSearch = trim((string)($_GET['groups_q'] ?? ''));
        $groupsSearch = mb_substr($groupsSearch, 0, 100, 'UTF-8');
        $groupsPage = max(1, (int)($_GET['groups_page'] ?? 1));
        $groupsPerPage = 30;
        $groupsLike = '%' . $groupsSearch . '%';
        $groupsWhere = '';
        $groupsTypes = 'i';
        $groupsParams = [$userId];
        if ($groupsSearch !== '') {
            $groupsWhere = " AND (o.organization_name LIKE ? OR ct.organization_name LIKE ?
                OR r.name LIKE ? OR c.name LIKE ?)";
            $groupsTypes .= 'ssss';
            array_push($groupsParams, $groupsLike, $groupsLike, $groupsLike, $groupsLike);
        }
        $groupsCount = $canUseGroups
            ? $this->one("SELECT COUNT(DISTINCT o.id) AS total
                FROM sms_bulk_organizations o
                INNER JOIN regions r ON r.id=o.region_id AND r.is_active=1
                INNER JOIN user_regions ur ON ur.region_id=o.region_id AND ur.user_id=?
                LEFT JOIN cities c ON c.id=o.city_id
                LEFT JOIN contracts ct ON ct.id=o.contract_id
                WHERE 1=1" . $groupsWhere, $groupsTypes, $groupsParams)
            : ['total' => 0];
        $groupsTotal = (int)($groupsCount['total'] ?? 0);
        $groupsTotalPages = max(1, (int)ceil($groupsTotal / $groupsPerPage));
        $groupsPage = min($groupsPage, $groupsTotalPages);
        $groupsOffset = ($groupsPage - 1) * $groupsPerPage;
        $organizations = $canUseGroups
            ? $this->rows("SELECT o.id, o.organization_name, o.description, o.created_at,
                o.region_id, r.name AS region_name, o.city_id, c.name AS city_name,
                o.contract_id, ct.organization_name AS related_contract_name,
                COUNT(n.id) AS number_count,
                SUM(CASE WHEN n.is_active = 1 THEN 1 ELSE 0 END) AS active_count
                FROM sms_bulk_organizations o
                INNER JOIN regions r ON r.id=o.region_id AND r.is_active=1
                INNER JOIN user_regions ur ON ur.region_id=o.region_id AND ur.user_id=?
                LEFT JOIN cities c ON c.id=o.city_id
                LEFT JOIN contracts ct ON ct.id=o.contract_id
                LEFT JOIN sms_bulk_numbers n ON n.organization_id=o.id
                WHERE 1=1" . $groupsWhere . "
                GROUP BY o.id, o.organization_name, o.description, o.created_at, o.region_id, r.name,
                    o.city_id, c.name, o.contract_id, ct.organization_name
                ORDER BY o.id DESC LIMIT ? OFFSET ?",
                $groupsTypes . 'ii',
                array_merge($groupsParams, [$groupsPerPage, $groupsOffset]))
            : [];

        }

        $totalNumbers = 0;
        $numbers = [];
        $numbersSearch = '';
        $numbersPage = 1;
        $numbersTotalPages = 1;
        if ($bulkPage === 'groups') {
        // Recent numbers: no fixed 250-row ceiling; search/count/page in SQL.
        $totalNumbers = 0;
        $numbers = [];
        $numbersSearch = trim((string)($_GET['numbers_q'] ?? ''));
        $numbersSearch = mb_substr($numbersSearch, 0, 100, 'UTF-8');
        $numbersPage = max(1, (int)($_GET['numbers_page'] ?? 1));
        $numbersPerPage = 30;
        $numbersWhere = '';
        $numbersTypes = 'i';
        $numbersParams = [$userId];
        if ($numbersSearch !== '') {
            $numbersWhere = " AND (n.fullname LIKE ? OR n.normalized_phone LIKE ?
                OR n.phone_number LIKE ? OR o.organization_name LIKE ? OR r.name LIKE ?
                OR c.name LIKE ? OR n.source LIKE ?)";
            $numbersTypes .= 'sssssss';
            $numbersLike = '%' . $numbersSearch . '%';
            array_push($numbersParams, $numbersLike, $numbersLike, $numbersLike,
                $numbersLike, $numbersLike, $numbersLike, $numbersLike);
        }
        $numbersCount = $canManageNumbers
            ? $this->one("SELECT COUNT(*) AS total
                FROM sms_bulk_numbers n
                INNER JOIN sms_bulk_organizations o ON o.id=n.organization_id
                INNER JOIN user_regions ur ON ur.region_id=o.region_id AND ur.user_id=?
                INNER JOIN regions r ON r.id=o.region_id AND r.is_active=1
                LEFT JOIN cities c ON c.id=n.city_id
                WHERE 1=1" . $numbersWhere, $numbersTypes, $numbersParams)
            : ['total' => 0];
        $totalNumbers = (int)($numbersCount['total'] ?? 0);
        $numbersTotalPages = max(1, (int)ceil($totalNumbers / $numbersPerPage));
        $numbersPage = min($numbersPage, $numbersTotalPages);
        $numbersOffset = ($numbersPage - 1) * $numbersPerPage;
        if ($canManageNumbers) {
            $numbers = $this->rows("SELECT n.id, n.phone_number, n.fullname, n.normalized_phone, n.description, n.is_active,
                n.source, n.region_id, n.city_id, n.contract_id, n.contact_status,
                o.organization_name, o.region_id, r.name AS region_name, c.name AS city_name,
                ct.organization_name AS related_contract_name
                FROM sms_bulk_numbers n
                INNER JOIN sms_bulk_organizations o ON o.id=n.organization_id
                INNER JOIN regions r ON r.id=o.region_id AND r.is_active=1
                INNER JOIN user_regions ur ON ur.region_id=o.region_id AND ur.user_id=?
                LEFT JOIN cities c ON c.id=n.city_id
                LEFT JOIN contracts ct ON ct.id=COALESCE(n.contract_id,o.contract_id)
                WHERE 1=1" . $numbersWhere . "
                ORDER BY n.id DESC LIMIT ? OFFSET ?",
                $numbersTypes . 'ii',
                array_merge($numbersParams, [$numbersPerPage, $numbersOffset]));
        }
        $numbersTotalPages = max(1, (int)ceil($totalNumbers / $numbersPerPage));

        }

        $dispatchesSearch = '';
        $dispatchesTotal = 0;
        $dispatchesTotalPages = 1;
        $dispatches = [];
        if ($bulkPage === 'reports') {
        // Dispatches: server-side search and 30-row pagination.
        $dispatchesSearch = trim((string)($_GET['dispatches_q'] ?? ''));
        $dispatchesSearch = mb_substr($dispatchesSearch, 0, 100, 'UTF-8');
        $dispatchesPage = max(1, (int)($_GET['dispatches_page'] ?? 1));
        $dispatchesPerPage = 30;
        $dispatchesWhere = '';
        $dispatchesTypes = 'i';
        $dispatchesParams = [$userId];
        if ($dispatchesSearch !== '') {
            $dispatchesWhere = " AND (CAST(d.id AS CHAR) LIKE ? OR o.organization_name LIKE ?
                OR r.name LIKE ? OR p.panel_name LIKE ? OR d.status LIKE ?)";
            $dispatchesTypes .= 'sssss';
            $dispatchesLike = '%' . $dispatchesSearch . '%';
            array_push($dispatchesParams, $dispatchesLike, $dispatchesLike,
                $dispatchesLike, $dispatchesLike, $dispatchesLike);
        }
        $dispatchesCount = $canViewReports
            ? $this->one("SELECT COUNT(*) AS total
                FROM sms_bulk_dispatches d
                INNER JOIN regions r ON r.id=d.region_id AND r.is_active=1
                INNER JOIN user_regions ur ON ur.region_id=d.region_id AND ur.user_id=?
                LEFT JOIN sms_bulk_organizations o ON o.id=d.organization_id
                LEFT JOIN sms_panels p ON p.id=d.panel_id
                WHERE 1=1" . $dispatchesWhere, $dispatchesTypes, $dispatchesParams)
            : ['total' => 0];
        $dispatchesTotal = (int)($dispatchesCount['total'] ?? 0);
        $dispatchesPerPage = 30;
        $dispatchesTotalPages = max(1, (int)ceil($dispatchesTotal / $dispatchesPerPage));
        $dispatchesPage = min($dispatchesPage, $dispatchesTotalPages);
        $dispatchesOffset = ($dispatchesPage - 1) * $dispatchesPerPage;
        $dispatches = $canViewReports
            ? $this->rows("SELECT d.*, o.organization_name, r.name AS region_name, p.panel_name
                FROM sms_bulk_dispatches d
                INNER JOIN regions r ON r.id=d.region_id AND r.is_active=1
                INNER JOIN user_regions ur ON ur.region_id=d.region_id AND ur.user_id=?
                LEFT JOIN sms_bulk_organizations o ON o.id=d.organization_id
                LEFT JOIN sms_panels p ON p.id=d.panel_id
                WHERE 1=1" . $dispatchesWhere . "
                ORDER BY d.id DESC LIMIT ? OFFSET ?",
                $dispatchesTypes . 'ii',
                array_merge($dispatchesParams, [$dispatchesPerPage, $dispatchesOffset]))
            : [];
        }

        $panels = ($bulkPage === 'send' && $canSendBulkSms)
            ? $this->rows("SELECT DISTINCT p.id, p.panel_name, p.class_name, p.max_recipients_per_request
                FROM sms_panels p
                INNER JOIN sms_panel_accounts a ON a.panel_id=p.id AND a.is_active=1
                INNER JOIN branch_sms_accounts ba ON ba.sms_account_id=a.id AND ba.is_active=1
                INNER JOIN branches b ON b.id=ba.branch_id AND b.is_active=1
                INNER JOIN user_regions ur ON ur.region_id=b.region_id AND ur.user_id=?
                INNER JOIN regions r ON r.id=b.region_id AND r.is_active=1
                WHERE p.is_active=1 ORDER BY p.panel_name", 'i', [$userId])
            : [];

        // Provider credentials are never needed by the view; only expose the
        // account identifiers and display fields required by the send form.
        $accounts = ($bulkPage === 'send' && $canSendBulkSms)
            ? $this->rows("SELECT DISTINCT a.id, a.panel_id, a.account_name, a.price
                FROM sms_panel_accounts a
                INNER JOIN branch_sms_accounts ba ON ba.sms_account_id=a.id AND ba.is_active=1
                INNER JOIN branches b ON b.id=ba.branch_id AND b.is_active=1
                INNER JOIN user_regions ur ON ur.region_id=b.region_id AND ur.user_id=?
                INNER JOIN regions r ON r.id=b.region_id AND r.is_active=1
                WHERE a.is_active=1 ORDER BY a.id", 'i', [$userId])
            : [];

        $senders = ($bulkPage === 'send' && $canSendBulkSms)
            ? $this->rows("SELECT DISTINCT n.id, n.panel_id, n.number
                FROM sms_numbers n
                INNER JOIN sms_panel_accounts a ON a.panel_id=n.panel_id AND a.is_active=1
                INNER JOIN branch_sms_accounts ba ON ba.sms_account_id=a.id AND ba.is_active=1
                INNER JOIN branches b ON b.id=ba.branch_id AND b.is_active=1
                INNER JOIN user_regions ur ON ur.region_id=b.region_id AND ur.user_id=?
                INNER JOIN regions r ON r.id=b.region_id AND r.is_active=1
                ORDER BY n.panel_id, n.number", 'i', [$userId])
            : [];

        $flash = get_flash();
        error_log('FLASH GET: ' . json_encode([
            'session_id' => session_id(),
            'flash' => $flash
        ], JSON_UNESCAPED_UNICODE));
        $csrf = csrf_token();
        $importPreview = ($bulkPage === 'groups' && $canManageNumbers) ? ($_SESSION['bulk_sms_import_preview'] ?? null) : null;
        $NAV = ['send' => 'ارسال پیامک انبوه', 'groups' => 'گروه‌ها و شماره‌ها', 'reports' => 'گزارش ارسال‌های پیامک انبوه'][$bulkPage];
        $bulkPageTitle = $NAV;
        include BASE_PATH . '/app/views/sms/bulk/index.php';
    }
    public function organizationStore(): void
    {
        $this->guard('manage_bulk_sms_organizations');
        $this->csrf();
        $name = trim((string)($_POST['organization_name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $regionId = (int)($_POST['region_id'] ?? 0);
        $cityId = (int)($_POST['city_id'] ?? 0);
        $contractId = (int)($_POST['contract_id'] ?? 0);
        $cityId = $cityId > 0 ? $cityId : null;
        $contractId = $contractId > 0 ? $contractId : null;
        try {
            $this->assertRegionAccess($regionId);
        } catch (Throwable $e) {
            $this->flashAndGo('error', $e->getMessage());
        }
        if ($name === '') {
            $this->flashAndGo('error', 'نام گروه الزامی است.');
        }
        if ($cityId !== null) {
            $validCity = $this->one("SELECT id FROM cities WHERE id=? AND region_id=? AND is_active=1 LIMIT 1", 'ii', [$cityId, $regionId]);
            if (!$validCity) $this->flashAndGo('error', 'شهر انتخاب‌شده متعلق به استان انتخابی نیست.');
        }
        if ($contractId !== null) {
            try {
                $this->assertGroupContractAccess($contractId, $regionId);
            } catch (Throwable $e) {
                $this->flashAndGo('error', $e->getMessage());
            }
        }
        $stmt = $this->db->prepare("INSERT INTO sms_bulk_organizations
            (organization_name, region_id, city_id, contract_id, description, created_by)
            VALUES (?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            $this->flashAndGo('error', 'آماده‌سازی ثبت گروه ناموفق بود.');
        }
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $stmt->bind_param('siiisi', $name, $regionId, $cityId, $contractId, $description, $userId);
        if (!$stmt->execute()) {
            $error = 'ثبت گروه انجام نشد: ' . $stmt->error;
            $stmt->close();
            $this->flashAndGo('error', $error);
        }
        $stmt->close();
        $this->flashAndGo('success', 'گروه مخاطبان ثبت شد.');
    }

    public function organizationUpdate(): void
    {
        $this->guard('manage_bulk_sms_organizations');
        $this->csrf();

        $id = (int)($_POST['organization_id'] ?? 0);
        $name = trim((string)($_POST['organization_name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $cityId = (int)($_POST['city_id'] ?? 0);
        $contractId = (int)($_POST['contract_id'] ?? 0);
        $cityId = $cityId > 0 ? $cityId : null;
        $contractId = $contractId > 0 ? $contractId : null;

        if ($id < 1 || $name === '') $this->flashAndGo('error', 'گروه و نام معتبر را انتخاب کنید.');

        try {
            $old = $this->organizationForUser($id);
        } catch (Throwable $e) {
            $this->flashAndGo('error', $e->getMessage());
        }
        $regionId = (int)$old['region_id'];

        if ($cityId !== null) {
            $validCity = $this->one("SELECT id FROM cities WHERE id=? AND region_id=? AND is_active=1 LIMIT 1", 'ii', [$cityId, $regionId]);
            if (!$validCity) $this->flashAndGo('error', 'شهر انتخاب‌شده متعلق به استان گروه نیست.');
        }
        if ($contractId !== null) {
            $validContract = $this->one("SELECT c.id FROM contracts c
                INNER JOIN user_regions ur ON ur.region_id=c.region_id AND ur.user_id=?
                WHERE c.id=? AND c.region_id=? AND c.contract_type='provincial'
                  AND c.status IN ('active','renewing','inactive') LIMIT 1",
                'iii', [$this->userId(), $contractId, $regionId]);
            if (!$validContract) $this->flashAndGo('error', 'قرارداد انتخاب‌شده در استان گروه قابل دسترس نیست.');
        }

        if (!$this->db->begin_transaction()) $this->flashAndGo('error', 'شروع تراکنش ویرایش گروه ناموفق بود.');
        try {
            $stmt = $this->db->prepare("UPDATE sms_bulk_organizations
                SET organization_name=?, city_id=?, contract_id=?, description=?
                WHERE id=?");
            if (!$stmt) throw new RuntimeException('آماده‌سازی ویرایش گروه ناموفق بود: ' . $this->db->error);
            $stmt->bind_param('siisi', $name, $cityId, $contractId, $description, $id);
            if (!$stmt->execute()) throw new RuntimeException('ویرایش گروه انجام نشد: ' . $stmt->error);
            $stmt->close();

            $oldContractId = $old['contract_id'] !== null ? (int)$old['contract_id'] : null;
            $stmt = $this->db->prepare("UPDATE sms_bulk_numbers
                SET contract_id=?
                WHERE organization_id=? AND (contract_id IS NULL OR contract_id=?)");
            if (!$stmt) throw new RuntimeException('آماده‌سازی همگام‌سازی قرارداد مخاطبان ناموفق بود.');
            $stmt->bind_param('iii', $contractId, $id, $oldContractId);
            if (!$stmt->execute()) throw new RuntimeException('همگام‌سازی قرارداد مخاطبان انجام نشد: ' . $stmt->error);
            $stmt->close();

            $oldCityId = $old['city_id'] !== null ? (int)$old['city_id'] : null;
            $stmt = $this->db->prepare("UPDATE sms_bulk_numbers
                SET city_id=?
                WHERE organization_id=? AND (city_id IS NULL OR city_id=?)");
            if (!$stmt) throw new RuntimeException('آماده‌سازی همگام‌سازی شهر مخاطبان ناموفق بود.');
            $stmt->bind_param('iii', $cityId, $id, $oldCityId);
            if (!$stmt->execute()) throw new RuntimeException('همگام‌سازی شهر مخاطبان انجام نشد: ' . $stmt->error);
            $stmt->close();

            if (!$this->db->commit()) throw new RuntimeException('ثبت نهایی ویرایش گروه ناموفق بود.');
        } catch (Throwable $e) {
            $this->db->rollback();
            error_log('[BulkSmsController::organizationUpdate] ' . $e->getMessage());
            $this->flashAndGo('error', 'ویرایش گروه انجام نشد؛ اطلاعات قبلی حفظ شد.');
        }

        LogService::update('sms_bulk_organizations', $id, 'ویرایش گروه مخاطبان', $old, [
            'organization_name' => $name,
            'region_id' => $regionId,
            'city_id' => $cityId,
            'contract_id' => $contractId,
            'description' => $description,
        ]);
        $this->flashAndGo('success', 'گروه مخاطبان با موفقیت بروزرسانی شد.');
    }

    public function organizationDelete(): void
    {
        $this->guard('manage_bulk_sms_organizations');
        $this->csrf();
        $id = (int)($_POST['organization_id'] ?? 0);
        if ($id < 1) {
            $this->flashAndGo('error', 'گروه انتخابی معتبر نیست.');
        }
        try {
            $this->organizationForUser($id);
        } catch (Throwable $e) {
            $this->flashAndGo('error', $e->getMessage());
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
        try {
            $organization = $this->organizationForUser($organizationId);
        } catch (Throwable $e) {
            $this->flashAndGo('error', $e->getMessage());
        }
        $stmt = $this->db->prepare("INSERT INTO sms_bulk_numbers
            (organization_id, region_id, city_id, contract_id, phone_number, fullname, normalized_phone, source, description, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'manual', ?, ?)");
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $phone = $normalized['phone'];
        $regionId = (int)$organization['region_id'];
        $cityId = $organization['city_id'] !== null ? (int)$organization['city_id'] : null;
        $contractId = $organization['contract_id'] !== null ? (int)$organization['contract_id'] : null;

        $stmt->bind_param('iiiissssi', $organizationId, $regionId, $cityId, $contractId, $raw, $fullname, $phone, $description, $userId);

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
        $stmt = $this->db->prepare("UPDATE sms_bulk_numbers n
            INNER JOIN sms_bulk_organizations o ON o.id=n.organization_id
            INNER JOIN user_regions ur ON ur.region_id=o.region_id AND ur.user_id=?
            INNER JOIN regions r ON r.id=o.region_id AND r.is_active=1
            SET n.is_active=IF(n.is_active=1,0,1) WHERE n.id=?");
        $userId = $this->userId();
        $stmt->bind_param('ii', $userId, $id);
        $stmt->execute();
        $changed = $stmt->affected_rows;
        $stmt->close();
        if ($changed !== 1) $this->flashAndGo('error', 'شماره پیدا نشد یا به استان شما تعلق ندارد.');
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

        try {
            $organization = $this->organizationForUser($organizationId);
        } catch (Throwable $e) {
            $this->flashAndGo('error', $e->getMessage());
        }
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
                'region_id' => (int)$organization['region_id'],
                'city_id' => $organization['city_id'] !== null ? (int)$organization['city_id'] : null,
                'contract_id' => $organization['contract_id'] !== null ? (int)$organization['contract_id'] : null,
                'organization_name' => $organization['organization_name'],
                'region_name' => $organization['region_name'],
                'city_name' => $organization['city_name'],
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
        try {
            $organization = $this->organizationForUser($organizationId);
            if (
                (int)($pending['region_id'] ?? 0) !== (int)$organization['region_id'] ||
                (int)($pending['city_id'] ?? 0) !== (int)($organization['city_id'] ?? 0) ||
                (int)($pending['contract_id'] ?? 0) !== (int)($organization['contract_id'] ?? 0)
            ) {
                throw new InvalidArgumentException('مشخصات مکانی یا سازمان مادر گروه از زمان پیش‌نمایش تغییر کرده است؛ فایل را دوباره بارگذاری کنید.');
            }
        } catch (Throwable $e) {
            $this->clearPendingImportPreview();
            $this->flashAndGo('error', $e->getMessage());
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
                    (organization_id, region_id, city_id, contract_id,
                     phone_number, fullname, normalized_phone, source, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'excel', ?)"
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
                $regionId = (int)$organization['region_id'];
                $cityId = $organization['city_id'] !== null ? (int)$organization['city_id'] : null;
                $contractId = $organization['contract_id'] !== null ? (int)$organization['contract_id'] : null;
                $stmt->bind_param('iiiisssi', $organizationId, $regionId, $cityId, $contractId, $phone, $fullname, $phone, $userId);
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

    public function dispatchDetail(): void
    {
        $userId = $_SESSION['user_id'];
        $user_info = current_user();
        $this->guard('view_bulk_sms_reports');
        $id = (int)($_GET['id'] ?? 0);
        $dispatch = $this->one("SELECT d.*, o.organization_name, r.name AS region_name, p.panel_name
            FROM sms_bulk_dispatches d
            INNER JOIN regions r ON r.id=d.region_id AND r.is_active=1
            INNER JOIN user_regions ur ON ur.region_id=d.region_id AND ur.user_id=?
            LEFT JOIN sms_bulk_organizations o ON o.id=d.organization_id
            LEFT JOIN sms_panels p ON p.id=d.panel_id
            WHERE d.id=?", 'ii', [$this->userId(), $id]);
        if (!$dispatch) {
            $this->flashAndGo('error', 'عملیات پیدا نشد.', '/bulk-sms/reports');
        }
        // Recipient reports are no longer capped at the latest 2,000 rows.
        // Search, count and pagination all run in SQL and only 30 rows are loaded.
        $reportsSearch = trim((string)($_GET['report_q'] ?? ''));
        $reportsSearch = mb_substr($reportsSearch, 0, 100, 'UTF-8');
        $reportsPage = max(1, (int)($_GET['report_page'] ?? 1));
        $reportsPerPage = 30;
        $reportsWhere = '';
        $reportsTypes = 'i';
        $reportsParams = [$id];
        if ($reportsSearch !== '') {
            $reportsWhere = " AND (recipient_fullname LIKE ? OR recipient_number LIKE ?
                OR status LIKE ? OR provider_status_code LIKE ? OR provider_reference LIKE ?
                OR provider_bulk_id LIKE ? OR error_message LIKE ?)";
            $reportsTypes .= 'sssssss';
            $reportsLike = '%' . $reportsSearch . '%';
            array_push($reportsParams, $reportsLike, $reportsLike, $reportsLike,
                $reportsLike, $reportsLike, $reportsLike, $reportsLike);
        }
        $reportsCount = $this->one("SELECT COUNT(*) AS total
            FROM sms_bulk_message_reports WHERE dispatch_id=?" . $reportsWhere,
            $reportsTypes, $reportsParams);
        $reportsTotal = (int)($reportsCount['total'] ?? 0);
        $reportsTotalPages = max(1, (int)ceil($reportsTotal / $reportsPerPage));
        $reportsPage = min($reportsPage, $reportsTotalPages);
        $reportsOffset = ($reportsPage - 1) * $reportsPerPage;
        $reports = $this->rows("SELECT * FROM sms_bulk_message_reports
            WHERE dispatch_id=?" . $reportsWhere . "
            ORDER BY id DESC LIMIT ? OFFSET ?",
            $reportsTypes . 'ii',
            array_merge($reportsParams, [$reportsPerPage, $reportsOffset]));
        $queueJobs = $this->rows("SELECT id, sequence_no, job_type, recipient_count, status, available_at, started_at, completed_at, attempt_count, last_error FROM sms_bulk_queue WHERE dispatch_id=? ORDER BY sequence_no", 'i', [$id]);
        $pendingQueueCount = (int)($this->one("SELECT COUNT(*) AS total FROM sms_bulk_queue WHERE dispatch_id=? AND status='pending'", 'i', [$id])['total'] ?? 0);
        $retryCounts = $this->one("SELECT
            SUM(status='blacklisted') AS blacklisted,
            SUM(status='sent' AND sent_at IS NOT NULL AND sent_at <= NOW() - INTERVAL 15 MINUTE) AS sent,
            SUM(
                status IN ('failed','not_sent')
                AND (
                    error_message IS NULL
                    OR (
                        error_message NOT LIKE '[connection]%'
                        AND error_message NOT LIKE 'Could not resolve host:%'
                        AND error_message NOT LIKE 'Could not resolve proxy:%'
                        AND error_message NOT LIKE 'Failed to connect%'
                    )
                )
            ) AS failed,
            SUM(
                status IN ('unknown','failed')
                AND (
                    error_message LIKE '[connection]%'
                    OR error_message LIKE 'Could not resolve host:%'
                    OR error_message LIKE 'Could not resolve proxy:%'
                    OR error_message LIKE 'Failed to connect%'
                )
            ) AS connection
            FROM sms_bulk_message_reports WHERE dispatch_id=?", 'i', [$id]) ?? [];
        $senders = $this->rows("SELECT id, panel_id, number FROM sms_numbers WHERE panel_id=? ORDER BY number", 'i', [(int)$dispatch['panel_id']]);
        $flash = get_flash();
        $csrf = csrf_token();
        $NAV = 'گزارش پیامک انبوه';
        include BASE_PATH . '/app/views/sms/bulk/dispatch-detail.php';
    }

    public function cancelQueuedDispatch(): void
    {
        $this->guard('cancel_bulk_sms');
        $this->csrf();
        $id = (int)($_POST['dispatch_id'] ?? 0);
        if ($id < 1) {
            $this->flashAndGo('error', 'شناسه کمپین معتبر نیست.');
        }

        try {
            if (!$this->db->begin_transaction()) {
                throw new RuntimeException('شروع تراکنش لغو کمپین ناموفق بود.');
            }

            // Lock the dispatch first, then pending queue rows. The worker uses
            // row locks and a pending -> processing conditional update as well.
            $userId = $this->userId();
            $dispatchStmt = $this->db->prepare("SELECT d.id FROM sms_bulk_dispatches d
                INNER JOIN regions r ON r.id=d.region_id AND r.is_active=1
                INNER JOIN user_regions ur ON ur.region_id=d.region_id AND ur.user_id=?
                WHERE d.id=? FOR UPDATE");
            $dispatchStmt->bind_param('ii', $userId, $id);
            $dispatchStmt->execute();
            $exists = $dispatchStmt->get_result()->fetch_assoc();
            $dispatchStmt->close();
            if (!$exists) {
                throw new InvalidArgumentException('کمپین پیدا نشد.');
            }

            $pendingStmt = $this->db->prepare("SELECT id FROM sms_bulk_queue
                WHERE dispatch_id=? AND status='pending' ORDER BY id FOR UPDATE");
            $pendingStmt->bind_param('i', $id);
            $pendingStmt->execute();
            $pendingRows = $pendingStmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $pendingStmt->close();

            if (!$pendingRows) {
                throw new InvalidArgumentException('کار در انتظار لغو وجود ندارد؛ کارهای در حال پردازش یا تحویل‌شده قابل لغو نیستند.');
            }

            $cancelQueue = $this->db->prepare("UPDATE sms_bulk_queue
                SET status='cancelled', completed_at=NOW(), last_error='لغو توسط اپراتور پیش از شروع ارسال'
                WHERE id=? AND dispatch_id=? AND status='pending'");
            $cancelReports = $this->db->prepare("UPDATE sms_bulk_message_reports
                SET status='cancelled', error_message='لغو توسط اپراتور پیش از شروع ارسال'
                WHERE queue_id=? AND status='pending'");
            $cancelledJobs = 0;
            foreach ($pendingRows as $pendingRow) {
                $queueId = (int)$pendingRow['id'];
                $cancelQueue->bind_param('ii', $queueId, $id);
                $cancelQueue->execute();
                if ($cancelQueue->affected_rows === 1) {
                    $cancelledJobs++;
                    $cancelReports->bind_param('i', $queueId);
                    $cancelReports->execute();
                }
            }
            $cancelQueue->close();
            $cancelReports->close();

            if ($cancelledJobs < 1) {
                throw new RuntimeException('هیچ کار در انتظاری لغو نشد؛ احتمالاً Worker زودتر آن را برداشته است.');
            }

            $statusStmt = $this->db->prepare("UPDATE sms_bulk_dispatches d SET
                status=CASE
                    WHEN EXISTS(SELECT 1 FROM sms_bulk_queue q WHERE q.dispatch_id=d.id AND q.status IN ('pending','processing')) THEN 'queued'
                    WHEN EXISTS(SELECT 1 FROM sms_bulk_queue q WHERE q.dispatch_id=d.id AND q.status IN ('submitted','failed','unknown')) THEN 'partial'
                    ELSE 'cancelled' END,
                completed_at=IF(
                    EXISTS(SELECT 1 FROM sms_bulk_queue q WHERE q.dispatch_id=d.id AND q.status IN ('pending','processing')),
                    completed_at, COALESCE(completed_at,NOW())
                )
                WHERE d.id=?");
            $statusStmt->bind_param('i', $id);
            $statusStmt->execute();
            $statusStmt->close();

            $this->db->commit();
            $this->flashAndGo('success', $cancelledJobs . ' کار در انتظار لغو شد؛ گزارش‌ها حفظ شدند.', '/bulk-sms/dispatch?id=' . $id);
        } catch (Throwable $e) {
            $this->db->rollback();
            $this->flashAndGo('error', 'لغو کمپین انجام نشد: ' . $e->getMessage(), '/bulk-sms/dispatch?id=' . $id);
        }
    }

    public function syncReports(): void
    {
        $this->guard('sync_bulk_sms_reports');
        $this->csrf();
        $id = (int)($_POST['dispatch_id'] ?? 0);
        try {
            if ($id < 1 || !$this->dispatchForUser($id)) {
                throw new InvalidArgumentException('کمپین پیدا نشد یا به استان آن دسترسی ندارید.');
            }
            $result = (new BulkSmsReportSyncService($this->db))->sync($id);
            $updated = (int)($result['updated'] ?? $result['updated_recipients'] ?? 0);

            if (empty($result['success'])) {
                $errors = $result['errors'] ?? [];
                $messages = [];
                foreach (array_slice($errors, 0, 3) as $error) {
                    if (!empty($error['message'])) {
                        $messages[] = (string)$error['message'];
                    }
                }
                $errorSummary = $messages
                    ? ' جزئیات: ' . implode('؛ ', $messages)
                    : ' برخی وضعیت‌ها از پنل دریافت نشدند.';
                $this->flashAndGo(
                    'error',
                    'همگام‌سازی کامل نشد؛ تعداد به‌روزرسانی: ' . $updated . '.' . $errorSummary,
                    '/bulk-sms/dispatch?id=' . $id
                );
            }

            $this->flashAndGo(
                'success',
                'همگام‌سازی گزارش انجام شد؛ تعداد به‌روزرسانی: ' . $updated,
                '/bulk-sms/dispatch?id=' . $id
            );
        } catch (Throwable $e) {
            $this->flashAndGo('error', 'همگام‌سازی گزارش ناموفق بود: ' . $e->getMessage(), '/bulk-sms/dispatch?id=' . $id);
        }
    }

}