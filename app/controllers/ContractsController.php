<?php

declare(strict_types=1);



require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';



final class ContractsController

{

    private mysqli $db;



    private const STATUSES = [

        'no_action' => 'بدون اقدام',

        'initial_negotiations' => 'مذاکرات اولیه',

        'contract_draft' => 'پیش‌نویس قرارداد',

        'awaiting_management_approval' => 'در انتظار تایید مدیران',

        'awaiting_organization_signature' => 'در انتظار امضای سازمان',

        'awaiting_company_signature' => 'در انتظار امضای شرکت',

        'active' => 'قرارداد فعال',

        'renewing' => 'درحال تمدید',

    ];



    public function __construct(mysqli $mysqli) { $this->db = $mysqli; }



    private function guard(string|array $permissions): void

    {

        require_login();

        abort_if_cannot($permissions);

    }



    private function csrf(): void { verify_csrf(); }

    private function userId(): int { return (int)($_SESSION['user_id'] ?? 0); }


    /** استان‌های مجاز از شعب کاربر و جدول user_regions */
    private function accessibleRegionIds(): array
    {
        $userId = $this->userId();
        $rows = $this->rows(
            "SELECT DISTINCT x.region_id
             FROM (
                 SELECT b.region_id
                 FROM user_branches ub
                 INNER JOIN branches b ON b.id = ub.branch_id
                 WHERE ub.user_id = ? AND b.region_id IS NOT NULL
                 UNION
                 SELECT ur.region_id
                 FROM user_regions ur
                 WHERE ur.user_id = ?
             ) x",
            'ii',
            [$userId, $userId]
        );

        return array_values(array_unique(array_map('intval', array_column($rows, 'region_id'))));
    }

    private function canManageContract(array $contract): bool
    {
        if (!can('manage_contracts')) return false;

        $userId = $this->userId();
        if ((int)($contract['created_by'] ?? 0) === $userId) return true;

        return $this->one(
            'SELECT contract_id FROM user_contracts
             WHERE contract_id = ? AND user_id = ? LIMIT 1',
            'ii',
            [(int)$contract['id'], $userId]
        ) !== null;
    }

    private function canViewContract(array $contract): bool
    {
        if (can('view_contracts')) {
            $type = (string)($contract['contract_type'] ?? 'national');
            if ($type === 'national') return true;

            if ($type === 'provincial') {
                return in_array((int)($contract['region_id'] ?? 0), $this->accessibleRegionIds(), true);
            }
        }

        return $this->canManageContract($contract);
    }

    private function requireContractManagement(int $contractId): array
    {
        $contract = $this->one('SELECT * FROM contracts WHERE id = ? LIMIT 1', 'i', [$contractId]);
        if (!$contract) throw new InvalidArgumentException('پرونده قرارداد پیدا نشد.');
        if (!$this->canManageContract($contract)) {
            throw new InvalidArgumentException('شما اجازه مدیریت این قرارداد را ندارید.');
        }
        return $contract;
    }




    private function rows(string $sql, string $types = '', array $params = []): array

    {

        if ($types === '') return fetch_all($sql);

        $stmt = $this->db->prepare($sql);

        if (!$stmt) throw new RuntimeException($this->db->error);

        $bind = [$types];

        foreach ($params as $i => &$value) $bind[] = &$value;

        call_user_func_array([$stmt, 'bind_param'], $bind);

        unset($value);

        if (!$stmt->execute()) throw new RuntimeException($stmt->error);

        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $result;

    }



    private function one(string $sql, string $types = '', array $params = []): ?array

    {

        return $this->rows($sql, $types, $params)[0] ?? null;

    }



    private function execute(string $sql, string $types = '', array $params = []): int

    {

        $stmt = $this->db->prepare($sql);

        if (!$stmt) throw new RuntimeException($this->db->error);

        if ($types !== '') {

            $bind = [$types];

            foreach ($params as $i => &$value) $bind[] = &$value;

            call_user_func_array([$stmt, 'bind_param'], $bind);

            unset($value);

        }

        if (!$stmt->execute()) throw new RuntimeException($stmt->error);

        $id = $stmt->insert_id;

        $stmt->close();

        return (int)$id;

    }



    private function sanitizePurchaseProcess(string $html): string

    {

        if (trim($html) === '') return '';



        $previous = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');

        $source = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="purchase-root">' . $html . '</div></body></html>';

        $dom->loadHTML('<?xml encoding="UTF-8">' . $source, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();

        libxml_use_internal_errors($previous);



        $root = $dom->getElementById('purchase-root');

        if (!$root) return '';



        $allowedTags = ['div','p','br','h2','h3','h4','h5','strong','b','em','i','u','ul','ol','li','blockquote','a'];

        $removeTags = ['script','style','iframe','object','embed','svg','math','form','input','button','textarea','video','audio'];



        $clean = function (DOMNode $node) use (&$clean, $allowedTags, $removeTags): void {

            for ($child = $node->firstChild; $child !== null;) {

                $next = $child->nextSibling;

                if ($child instanceof DOMElement) {

                    $tag = strtolower($child->tagName);

                    if (in_array($tag, $removeTags, true)) {

                        $node->removeChild($child);

                        $child = $next;

                        continue;

                    }

                    $clean($child);

                    if (!in_array($tag, $allowedTags, true)) {

                        while ($child->firstChild) $node->insertBefore($child->firstChild, $child);

                        $node->removeChild($child);

                    } else {

                        $allowedAttributes = $tag === 'a' ? ['href','title'] : [];

                        for ($i = $child->attributes->length - 1; $i >= 0; $i--) {

                            $attribute = $child->attributes->item($i);

                            if (!$attribute || !in_array(strtolower($attribute->name), $allowedAttributes, true)) {

                                $child->removeAttributeNode($attribute);

                            }

                        }

                        if ($tag === 'a' && $child->hasAttribute('href')) {

                            $href = trim($child->getAttribute('href'));

                            $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));

                            if ($scheme !== '' && !in_array($scheme, ['http','https','mailto'], true)) {

                                $child->removeAttribute('href');

                            }

                        }

                    }

                } elseif ($child->nodeType !== XML_TEXT_NODE) {

                    $node->removeChild($child);

                }

                $child = $next;

            }

        };

        $clean($root);



        $result = '';

        foreach ($root->childNodes as $child) $result .= $dom->saveHTML($child);

        return $result;

    }



    private function canRenewContract(array $contract): bool

    {

        return ($contract['status'] ?? '') === 'active'

            && !empty($contract['end_date'])

            && (string)$contract['end_date'] <= date('Y-m-d');

    }



    private function redirect(string $url = '/contracts'): void

    {

        header('Location: ' . $url);

        exit;

    }



    private function flash(string $type, string $message, string $url = '/contracts'): void

    {

        set_flash($type, $message);

        $this->redirect($url);

    }



    private function normalizeDigits(string $value): string

    {

        return strtr(trim($value), [

            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',

            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9'

        ]);

    }



    private function jalaliToSqlDate(?string $value, bool $required = false): ?string

    {

        $value = $this->normalizeDigits((string)$value);

        if ($value === '') {

            if ($required) throw new InvalidArgumentException('تاریخ شروع و پایان قرارداد را انتخاب کنید.');

            return null;

        }

        $parts = preg_split('~[/-]~', $value);

        if (count($parts) !== 3) {

            throw new InvalidArgumentException('قالب تاریخ شمسی معتبر نیست.');

        }

        $jy = (int)$parts[0];

        $jm = (int)$parts[1];

        $jd = (int)$parts[2];

        if ($jy < 1200 || $jy > 1600 || $jm < 1 || $jm > 12 || $jd < 1 || $jd > 31) {

            throw new InvalidArgumentException('تاریخ شمسی خارج از محدوده معتبر است.');

        }

        $gregorian = jalali_to_gregorian($jy, $jm, $jd, '-');

        $roundTrip = gregorian_to_jalali(...array_map('intval', explode('-', (string)$gregorian)));

        if ((int)$roundTrip[0] !== $jy || (int)$roundTrip[1] !== $jm || (int)$roundTrip[2] !== $jd) {

            throw new InvalidArgumentException('روز انتخاب‌شده در این ماه شمسی معتبر نیست.');

        }

        $date = (string)$gregorian;

        if (!preg_match('/^\d{4}-\d{1,2}-\d{1,2}$/', $date)) {

            throw new InvalidArgumentException('تبدیل تاریخ شمسی انجام نشد.');

        }

        return sprintf('%04d-%02d-%02d', ...array_map('intval', explode('-', $date)));

    }



    private function sqlDateToJalali(?string $value): string

    {

        if (!$value) return '';

        $parts = explode('-', substr($value, 0, 10));

        if (count($parts) !== 3) return '';

        return gregorian_to_jalali((int)$parts[0], (int)$parts[1], (int)$parts[2], '/');

    }



    private function readForm(): array

    {

        $name = trim((string)($_POST['organization_name'] ?? ''));

        if ($name === '') throw new InvalidArgumentException('نام سازمان را وارد کنید.');

        $status = (string)($_POST['status'] ?? 'no_action');

        if (!isset(self::STATUSES[$status])) throw new InvalidArgumentException('وضعیت قرارداد معتبر نیست.');

        $start = $this->jalaliToSqlDate($_POST['start_date'] ?? '', false);

        $end = $this->jalaliToSqlDate($_POST['end_date'] ?? '', false);

        if ($start && $end && $end < $start) throw new InvalidArgumentException('تاریخ پایان نمی‌تواند قبل از تاریخ شروع باشد.');

        $staff = trim((string)($_POST['staff_count'] ?? ''));

        if ($staff !== '' && (!ctype_digit($staff) || (int)$staff < 0)) throw new InvalidArgumentException('تعداد پرسنل باید عدد معتبر باشد.');

        $contractType = (string)($_POST['contract_type'] ?? 'national');
        if (!in_array($contractType, ['national', 'provincial'], true)) {
            throw new InvalidArgumentException('نوع قرارداد معتبر نیست.');
        }

        $regionId = null;
        if ($contractType === 'provincial') {
            $regionId = (int)($_POST['region_id'] ?? 0);
            if ($regionId < 1 || !$this->one(
                'SELECT id FROM regions WHERE id = ? AND is_active = 1 LIMIT 1',
                'i',
                [$regionId]
            )) {
                throw new InvalidArgumentException('برای قرارداد استانی، انتخاب استان معتبر الزامی است.');
            }
        }

        return [

            'organization_name' => $name,
            'contract_type' => $contractType,
            'region_id' => $regionId,

            'visit_address' => trim((string)($_POST['visit_address'] ?? '')),

            'staff_count' => $staff === '' ? null : (int)$staff,

            'has_showroom' => isset($_POST['has_showroom']) ? 1 : 0,

            'status' => $status,

            'contract_terms' => trim((string)($_POST['contract_terms'] ?? '')),

            'purchase_process' => $this->sanitizePurchaseProcess((string)($_POST['purchase_process'] ?? '')),

            'start_date' => $start,

            'end_date' => $end,

        ];

    }



    private function contactsFromPost(): array

    {

        $roles = $_POST['contact_role'] ?? [];

        $names = $_POST['contact_name'] ?? [];

        $phones = $_POST['contact_phone'] ?? [];

        if (!is_array($roles) || !is_array($names) || !is_array($phones)) return [];

        $contacts = [];

        foreach ($roles as $i => $role) {

            $role = trim((string)$role);

            $name = trim((string)($names[$i] ?? ''));

            $phone = trim((string)($phones[$i] ?? ''));

            if ($role === '' && $name === '' && $phone === '') continue;

            if ($role === '') throw new InvalidArgumentException('عنوان سمت هر فرد مرتبط را وارد کنید.');

            $contacts[] = ['contact_role'=>$role, 'full_name'=>$name, 'phone'=>$phone, 'sort_order'=>count($contacts)];

        }

        return $contacts;

    }



    private function saveContacts(int $contractId, array $contacts): void

    {

        $this->execute('DELETE FROM contract_contacts WHERE contract_id=?', 'i', [$contractId]);

        foreach ($contacts as $contact) {

            $this->execute(

                'INSERT INTO contract_contacts (contract_id, contact_role, full_name, phone, sort_order) VALUES (?, ?, ?, ?, ?)',

                'isssi',

                [$contractId, $contact['contact_role'], $contact['full_name'], $contact['phone'], $contact['sort_order']]

            );

        }

    }



    private function uploadPhotos(int $contractId): void

    {

        if (empty($_FILES['contract_photos']) || !is_array($_FILES['contract_photos']['name'] ?? null)) return;

        $baseDir = BASE_PATH . '/storage/uploads/contracts/' . $contractId;

        if (!is_dir($baseDir) && !mkdir($baseDir, 0750, true) && !is_dir($baseDir)) {

            throw new RuntimeException('ساخت پوشه تصاویر قرارداد ناموفق بود.');

        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $allowed = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];

        foreach ($_FILES['contract_photos']['name'] as $i => $original) {

            $error = (int)($_FILES['contract_photos']['error'][$i] ?? UPLOAD_ERR_NO_FILE);

            if ($error === UPLOAD_ERR_NO_FILE) continue;

            if ($error !== UPLOAD_ERR_OK) throw new RuntimeException('بارگذاری یکی از تصاویر با خطا مواجه شد.');

            $tmp = (string)($_FILES['contract_photos']['tmp_name'][$i] ?? '');

            $size = (int)($_FILES['contract_photos']['size'][$i] ?? 0);

            if ($size < 1 || $size > 8 * 1024 * 1024) throw new InvalidArgumentException('حجم هر تصویر باید حداکثر ۸ مگابایت باشد.');

            $mime = $finfo->file($tmp);

            if (!isset($allowed[$mime])) throw new InvalidArgumentException('فقط تصاویر JPG، PNG و WEBP قابل بارگذاری هستند.');

            $filename = bin2hex(random_bytes(18)) . '.' . $allowed[$mime];

            if (!move_uploaded_file($tmp, $baseDir . '/' . $filename)) throw new RuntimeException('ذخیره یکی از تصاویر ناموفق بود.');

            $relative = '/storage/uploads/contracts/' . $contractId . '/' . $filename;

            $this->execute(

                'INSERT INTO contract_photos (contract_id, file_path, original_name, mime_type, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)',

                'isssii',

                [$contractId, $relative, basename((string)$original), $mime, $size, $this->userId()]

            );

        }

    }



    private function loadContract(int $id): ?array

    {

        $contract = $this->one(
            'SELECT c.*, u.full_name AS creator_name, r.name AS region_name
             FROM contracts c
             LEFT JOIN users u ON u.id = c.created_by
             LEFT JOIN regions r ON r.id = c.region_id
             WHERE c.id = ? LIMIT 1',
            'i',
            [$id]
        );

        if (!$contract || !$this->canViewContract($contract)) return null;

        $contract['purchase_process'] = $this->sanitizePurchaseProcess((string)($contract['purchase_process'] ?? ''));

        $contract['contacts'] = $this->rows('SELECT * FROM contract_contacts WHERE contract_id=? ORDER BY sort_order, id', 'i', [$id]);

        $contract['photos'] = $this->rows('SELECT * FROM contract_photos WHERE contract_id=? ORDER BY id DESC', 'i', [$id]);

        $contract['followups'] = $this->rows('SELECT f.*, u.full_name, r.role_name, r.role_slug FROM contract_followups f LEFT JOIN users u ON u.id=f.user_id LEFT JOIN roles r ON r.id=u.role_id WHERE f.contract_id=? ORDER BY f.id DESC', 'i', [$id]);

        $contract['comments'] = $this->rows('SELECT c.*, u.full_name, r.role_name, r.role_slug FROM contract_comments c LEFT JOIN users u ON u.id=c.user_id LEFT JOIN roles r ON r.id=u.role_id WHERE c.contract_id=? ORDER BY c.id DESC', 'i', [$id]);

        $contract['renewals'] = $this->rows('SELECT cr.*, u.full_name FROM contract_renewals cr LEFT JOIN users u ON u.id=cr.renewed_by WHERE cr.contract_id=? ORDER BY cr.renewal_no DESC', 'i', [$id]);

        return $contract;

    }



    public function index(): void
    {
        $this->guard(['view_contracts', 'manage_contracts']);

        $user_info = current_user();
        $userId = $this->userId();
        $regionIds = $this->accessibleRegionIds();
        $filterRegionIds = $regionIds;

        // مدیر قرارداد علاوه بر استان‌های مجاز، استان قراردادهایی را هم
        // می‌بیند که خودش ثبت کرده یا به او واگذار شده‌اند.
        if (can('manage_contracts')) {
            $managedRegions = $this->rows(
                'SELECT DISTINCT c.region_id
                 FROM contracts c
                 WHERE c.region_id IS NOT NULL
                   AND (
                       c.created_by = ?
                       OR EXISTS (
                           SELECT 1 FROM user_contracts uc
                           WHERE uc.contract_id = c.id AND uc.user_id = ?
                       )
                   )',
                'ii',
                [$userId, $userId]
            );

            $filterRegionIds = array_values(array_unique(array_merge(
                $filterRegionIds,
                array_map('intval', array_column($managedRegions, 'region_id'))
            )));
        }

        $regions = [];
        if ($filterRegionIds) {
            $placeholders = implode(',', array_fill(0, count($filterRegionIds), '?'));
            $regions = $this->rows(
                "SELECT id, name FROM regions
                 WHERE is_active = 1 AND id IN ($placeholders)
                 ORDER BY name",
                str_repeat('i', count($filterRegionIds)),
                $filterRegionIds
            );
        }

        $contractRegions = $this->rows(
            'SELECT id, name FROM regions WHERE is_active = 1 ORDER BY name'
        );

        $selectedRegionId = (int)($_GET['region_id'] ?? 0);
        $search = trim((string)($_GET['q'] ?? ''));

        $visibility = [];
        $types = '';
        $params = [];

        if (can('view_contracts')) {
            $visibility[] = "c.contract_type = 'national'";
            if ($regionIds) {
                $placeholders = implode(',', array_fill(0, count($regionIds), '?'));
                $visibility[] = "(c.contract_type = 'provincial' AND c.region_id IN ($placeholders))";
                $types .= str_repeat('i', count($regionIds));
                array_push($params, ...$regionIds);
            }
        }

        if (can('manage_contracts')) {
            $visibility[] = 'c.created_by = ?';
            $types .= 'i';
            $params[] = $userId;

            $visibility[] = 'EXISTS (
                SELECT 1 FROM user_contracts uc
                WHERE uc.contract_id = c.id AND uc.user_id = ?
            )';
            $types .= 'i';
            $params[] = $userId;
        }

        $where = ['(' . implode(' OR ', $visibility) . ')'];

        if ($selectedRegionId > 0 && in_array($selectedRegionId, $filterRegionIds, true)) {
            $where[] = "(
                c.contract_type = 'national'
                OR (c.contract_type = 'provincial' AND c.region_id = ?)
            )";
            $types .= 'i';
            $params[] = $selectedRegionId;
        } else {
            $selectedRegionId = 0;
        }

        if ($search !== '') {
            $where[] = 'c.organization_name LIKE ?';
            $types .= 's';
            $params[] = '%' . $search . '%';
        }

        $contracts = $this->rows(
            "SELECT c.id, c.organization_name, c.contract_type, c.region_id,
                    r.name AS region_name, c.status, c.staff_count,
                    c.has_showroom, c.start_date, c.end_date, c.updated_at,
                    c.created_by
             FROM contracts c
             LEFT JOIN regions r ON r.id = c.region_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY c.updated_at DESC, c.id DESC",
            $types,
            $params
        );

        $contract = null;
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) $contract = $this->loadContract($id);

        $canManageThisContract = $contract
            ? $this->canManageContract($contract)
            : false;
        $canManage = $contract
            ? $canManageThisContract
            : can('manage_contracts');

        $requestedMode = (string)($_GET['mode'] ?? '');
        if ($requestedMode === 'renew') {
            if (!$contract || !$canManageThisContract || !$this->canRenewContract($contract)) {
                $this->flash(
                    'warning',
                    'تمدید فقط برای قراردادی مجاز است که اجازه مدیریت آن را دارید و تاریخ پایان آن رسیده باشد.',
                    $contract ? '/contracts?id=' . $id : '/contracts'
                );
            }
        }

        if ($requestedMode === 'edit' && !$canManageThisContract) {
            $this->flash(
                'warning',
                'شما اجازه ویرایش این قرارداد را ندارید.',
                $contract ? '/contracts?id=' . $id : '/contracts'
            );
        }

        $isCreate = isset($_GET['new']) && can('manage_contracts');
        $flash = get_flash();
        $NAV = 'مدیریت قراردادها';

        include BASE_PATH . '/app/views/contracts/index.php';
    }

    public function store(): void

    {

        $this->guard('manage_contracts'); $this->csrf();

        try {

            $data = $this->readForm();

            $contacts = $this->contactsFromPost();

            $this->db->begin_transaction();

            $id = $this->execute(

                'INSERT INTO contracts (organization_name, contract_type, region_id, visit_address, staff_count, has_showroom, status, contract_terms, purchase_process, start_date, end_date, created_by, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',

                'ssisiisssssii',

                [$data['organization_name'], $data['contract_type'], $data['region_id'], $data['visit_address'], $data['staff_count'], $data['has_showroom'], $data['status'], $data['contract_terms'], $data['purchase_process'], $data['start_date'], $data['end_date'], $this->userId(), $this->userId()]

            );

            $this->saveContacts($id, $contacts);

            $this->uploadPhotos($id);

            $this->db->commit();

            $this->flash('success', 'پرونده قرارداد سازمان ثبت شد.', '/contracts?id=' . $id);

        } catch (Throwable $e) {

            $this->db->rollback();

            error_log('[ContractsController::store] ' . $e->getMessage());

            $message = $e instanceof InvalidArgumentException ? $e->getMessage() : 'ثبت قرارداد انجام نشد. نام سازمان ممکن است قبلاً ثبت شده باشد.';

            $this->flash('error', $message, '/contracts?new=1');

        }

    }



    public function update(): void

    {

        $this->guard('manage_contracts'); $this->csrf();

        $id = (int)($_POST['contract_id'] ?? 0);

        try {

            if ($id < 1) throw new InvalidArgumentException('شناسه قرارداد معتبر نیست.');
            $this->requireContractManagement($id);

            $data = $this->readForm();

            $contacts = $this->contactsFromPost();

            $this->db->begin_transaction();

            $this->execute(

                'UPDATE contracts SET organization_name=?, contract_type=?, region_id=?, visit_address=?, staff_count=?, has_showroom=?, status=?, contract_terms=?, purchase_process=?, start_date=?, end_date=?, updated_by=? WHERE id=?',

                'ssisiisssssii',

                [$data['organization_name'], $data['contract_type'], $data['region_id'], $data['visit_address'], $data['staff_count'], $data['has_showroom'], $data['status'], $data['contract_terms'], $data['purchase_process'], $data['start_date'], $data['end_date'], $this->userId(), $id]

            );

            $this->saveContacts($id, $contacts);

            $this->uploadPhotos($id);

            $this->db->commit();

            $this->flash('success', 'اطلاعات قرارداد به‌روزرسانی شد.', '/contracts?id=' . $id);

        } catch (Throwable $e) {

            $this->db->rollback();

            error_log('[ContractsController::update] ' . $e->getMessage());

            $message = $e instanceof InvalidArgumentException ? $e->getMessage() : 'ویرایش قرارداد انجام نشد؛ ممکن است نام سازمان تکراری باشد.';

            $this->flash('error', $message, '/contracts?id=' . $id);

        }

    }



    public function renew(): void

    {

        $this->guard('manage_contracts'); $this->csrf();

        $id = (int)($_POST['contract_id'] ?? 0);

        try {

            $this->requireContractManagement($id);
            $old = $this->loadContract($id);

            if (!$old) throw new InvalidArgumentException('پرونده قرارداد پیدا نشد یا دسترسی مشاهده ندارید.');

            if (!$this->canRenewContract($old)) {

                throw new InvalidArgumentException('تمدید فقط برای قرارداد فعال و پس از رسیدن تاریخ پایان آن امکان‌پذیر است.');

            }

            $data = $this->readForm();

            $contacts = $this->contactsFromPost();

            if (!$data['start_date'] || !$data['end_date']) throw new InvalidArgumentException('برای دوره تمدید، تاریخ شروع و پایان الزامی است.');

            $snapshot = [

                'contract' => array_intersect_key($old, array_flip(['organization_name','contract_type','region_id','visit_address','staff_count','has_showroom','status','contract_terms','purchase_process','start_date','end_date'])),

                'contacts' => $old['contacts'],

                'photos' => $old['photos'],

            ];

            $next = (int)($this->one('SELECT COALESCE(MAX(renewal_no),0)+1 AS next_no FROM contract_renewals WHERE contract_id=?', 'i', [$id])['next_no'] ?? 1);

            $this->db->begin_transaction();

            $this->execute(

                'INSERT INTO contract_renewals (contract_id, renewal_no, snapshot_json, old_start_date, old_end_date, new_start_date, new_end_date, change_summary, renewed_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',

                'iissssssi',

                [$id, $next, json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $old['start_date'], $old['end_date'], $data['start_date'], $data['end_date'], trim((string)($_POST['change_summary'] ?? '')), $this->userId()]

            );

            $this->execute(

                'UPDATE contracts SET organization_name=?, contract_type=?, region_id=?, visit_address=?, staff_count=?, has_showroom=?, status=?, contract_terms=?, purchase_process=?, start_date=?, end_date=?, updated_by=? WHERE id=?',

                'ssisiisssssii',

                [$data['organization_name'], $data['contract_type'], $data['region_id'], $data['visit_address'], $data['staff_count'], $data['has_showroom'], $data['status'], $data['contract_terms'], $data['purchase_process'], $data['start_date'], $data['end_date'], $this->userId(), $id]

            );

            $this->saveContacts($id, $contacts);

            $this->uploadPhotos($id);

            $this->db->commit();

            $this->flash('success', 'تمدید ثبت شد و نسخه کامل قرارداد قبلی در تاریخچه نگهداری شد.', '/contracts?id=' . $id);

        } catch (Throwable $e) {

            $this->db->rollback();

            error_log('[ContractsController::renew] ' . $e->getMessage());

            $message = $e instanceof InvalidArgumentException ? $e->getMessage() : 'ثبت تمدید انجام نشد.';

            $this->flash('error', $message, '/contracts?id=' . $id);

        }

    }



    public function status(): void

    {

        $this->guard('manage_contracts'); $this->csrf();

        $id = (int)($_POST['contract_id'] ?? 0);

        $status = (string)($_POST['status'] ?? '');

        if (!isset(self::STATUSES[$status])) $this->flash('error', 'وضعیت انتخاب‌شده معتبر نیست.', '/contracts?id=' . $id);
        try {
            $this->requireContractManagement($id);
        } catch (Throwable $e) {
            $this->flash('error', 'شما اجازه مدیریت این قرارداد را ندارید.', '/contracts');
        }

        $this->execute('UPDATE contracts SET status=?, updated_by=? WHERE id=?', 'sii', [$status, $this->userId(), $id]);

        $this->flash('success', 'وضعیت قرارداد تغییر کرد.', '/contracts?id=' . $id);

    }



    public function followup(): void

    {

        $this->guard('manage_contracts'); $this->csrf();

        $id = (int)($_POST['contract_id'] ?? 0);

        try {
            $this->requireContractManagement($id);
        } catch (Throwable $e) {
            $this->flash('error', 'شما اجازه مدیریت این قرارداد را ندارید.', '/contracts');
        }
        $report = trim((string)($_POST['report'] ?? ''));

        if ($report === '') $this->flash('error', 'متن گزارش پیگیری را وارد کنید.', '/contracts?id=' . $id);

        $date = $this->jalaliToSqlDate($_POST['visit_date'] ?? '', false);

        $this->execute('INSERT INTO contract_followups (contract_id, user_id, visit_date, report) VALUES (?, ?, ?, ?)', 'iiss', [$id, $this->userId(), $date, $report]);

        $this->flash('success', 'گزارش پیگیری ثبت شد.', '/contracts?id=' . $id);

    }



    public function purchaseProcess(): void

    {

        $this->guard('manage_contracts');

        $this->csrf();

        $id = (int)($_POST['contract_id'] ?? 0);

        try {
            $this->requireContractManagement($id);
        } catch (Throwable $e) {
            $this->flash('error', 'شما اجازه مدیریت این قرارداد را ندارید.', '/contracts');
        }

        $html = $this->sanitizePurchaseProcess((string)($_POST['purchase_process'] ?? ''));

        $this->execute('UPDATE contracts SET purchase_process=?, updated_by=? WHERE id=?', 'sii', [$html, $this->userId(), $id]);

        $this->flash('success', 'مراحل خرید ثبت شد.', '/contracts?id=' . $id);

    }



    public function comment(): void

    {

        $this->guard('manage_contracts'); $this->csrf();

        $id = (int)($_POST['contract_id'] ?? 0);

        try {
            $this->requireContractManagement($id);
        } catch (Throwable $e) {
            $this->flash('error', 'شما اجازه مدیریت این قرارداد را ندارید.', '/contracts');
        }
        $comment = trim((string)($_POST['comment_text'] ?? ''));

        if ($comment === '') $this->flash('error', 'متن نظر را وارد کنید.', '/contracts?id=' . $id);

        $this->execute('INSERT INTO contract_comments (contract_id, user_id, comment_text) VALUES (?, ?, ?)', 'iis', [$id, $this->userId(), $comment]);

        $this->flash('success', 'نظر ثبت شد.', '/contracts?id=' . $id);

    }

}
