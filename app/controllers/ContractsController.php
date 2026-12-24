<?php

declare(strict_types=1);



require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';



final class ContractsController

{

    private mysqli $db;

    private array $branchIdsCache = [];
    private array $regionIdsCache = [];
    private array $branchScopeCache = [];
    private array $fullSystemAccessCache = [];



    private const STATUSES = [

        'no_action' => 'بدون اقدام',

        'initial_negotiations' => 'مذاکرات اولیه',

        'contract_draft' => 'پیش‌نویس قرارداد',

        'awaiting_management_approval' => 'در انتظار تایید مدیران',

        'awaiting_organization_signature' => 'در انتظار امضای سازمان',

        'awaiting_company_signature' => 'در انتظار امضای شرکت',

        'active' => 'قرارداد فعال',

        'renewing' => 'درحال تمدید',

        'inactive' => 'قرارداد غیر فعال',

    ];



    public function __construct(mysqli $mysqli) { $this->db = $mysqli; }



    private function guard(string|array $permissions): void

    {

        require_login();

        abort_if_cannot($permissions);

    }



    private function csrf(): void { verify_csrf(); }

    private function userId(): int { return (int)($_SESSION['user_id'] ?? 0); }


    /** شعب مجاز کاربر؛ ترکیب شعبه اصلی و واگذاری‌های چندشعبه‌ای */
    private function accessibleBranchIds(?int $userId = null): array
    {
        $userId = $userId ?? $this->userId();
        if (array_key_exists($userId, $this->branchIdsCache)) return $this->branchIdsCache[$userId];

        $rows = $this->rows(
            "SELECT branch_id FROM user_branches WHERE user_id = ?
             UNION
             SELECT user_branch_id AS branch_id FROM users
             WHERE id = ? AND user_branch_id IS NOT NULL",
            'ii',
            [$userId, $userId]
        );

        return $this->branchIdsCache[$userId] = array_values(array_unique(array_map('intval', array_column($rows, 'branch_id'))));
    }

    /** استان‌های مجاز از شعب کاربر و جدول user_regions */
    private function accessibleRegionIds(?int $userId = null): array
    {
        $userId = $userId ?? $this->userId();
        if (array_key_exists($userId, $this->regionIdsCache)) return $this->regionIdsCache[$userId];

        $rows = $this->rows(
            "SELECT DISTINCT x.region_id
             FROM (
                 SELECT b.region_id
                 FROM user_branches ub
                 INNER JOIN branches b ON b.id = ub.branch_id
                 WHERE ub.user_id = ? AND b.region_id IS NOT NULL
                 UNION
                 SELECT b.region_id
                 FROM users u
                 INNER JOIN branches b ON b.id = u.user_branch_id
                 WHERE u.id = ? AND b.region_id IS NOT NULL
                 UNION
                 SELECT ur.region_id
                 FROM user_regions ur
                 WHERE ur.user_id = ?
             ) x",
            'iii',
            [$userId, $userId, $userId]
        );

        return $this->regionIdsCache[$userId] = array_values(array_unique(array_map('intval', array_column($rows, 'region_id'))));
    }

    private function userHasFullSystemAccess(int $userId): bool
    {
        if (array_key_exists($userId, $this->fullSystemAccessCache)) return $this->fullSystemAccessCache[$userId];
        if ($userId !== 1) return $this->fullSystemAccessCache[$userId] = false;

        return $this->fullSystemAccessCache[$userId] = ($this->one(
            "SELECT 1 AS allowed
             FROM user_permissions up
             INNER JOIN permissions p ON p.id = up.permission_id
             WHERE up.user_id = ? AND p.permissions_slug = 'full_system_access'
             LIMIT 1",
            'i',
            [$userId]
        ) !== null);
    }

    private function userHasRegionAccess(int $userId, int $regionId): bool
    {
        if ($userId <= 0 || $regionId <= 0) return false;
        if ($this->userHasFullSystemAccess($userId)) return true;

        return in_array($regionId, $this->accessibleRegionIds($userId), true);
    }

    /** تشخیص سطح شعبه‌ای از روی محدوده تخصیص‌یافته، بدون وابستگی به نام نقش‌ها */
    private function isBranchScopedUser(int $userId): bool
    {
        if (array_key_exists($userId, $this->branchScopeCache)) return $this->branchScopeCache[$userId];

        $explicitRegions = $this->one(
            'SELECT 1 AS assigned FROM user_regions WHERE user_id = ? LIMIT 1',
            'i',
            [$userId]
        );
        $branches = $this->accessibleBranchIds($userId);

        // تا وقتی دسترسی صریح استانی ثبت نشده، انتساب شعبه‌ای به معنی scope شعبه است؛
        // حتی اگر کاربر به چند شعبه دسترسی داشته باشد، فقط همان شعبه مشترک ملاک مدیریت است.
        return $this->branchScopeCache[$userId] = ($explicitRegions === null && count($branches) > 0);
    }

    /** بررسی محدوده جغرافیایی؛ مدیر شعبه باید شعبه ایجادکننده را نیز پوشش دهد. */
    private function userHasContractGeographicScope(int $userId, array $contract): bool
    {
        $regionId = (int)($contract['region_id'] ?? 0);
        if ($this->userHasFullSystemAccess($userId)) return true;
        if (!$this->userHasRegionAccess($userId, $regionId)) return false;

        if ($this->isBranchScopedUser($userId)) {
            $creatorId = (int)($contract['created_by'] ?? 0);
            if ($creatorId <= 0) return false;

            return (bool)array_intersect(
                $this->accessibleBranchIds($userId),
                $this->accessibleBranchIds($creatorId)
            );
        }

        return true;
    }

    /** آیا نقش کاربر جاری در زنجیره والدهای نقش کاربر هدف قرار دارد؟ */
    private function isRoleAncestorOfUser(int $targetUserId): bool
    {
        $actor = current_user();
        $actorRoleId = (int)($actor['role_id'] ?? 0);
        if ($actorRoleId <= 0 || $targetUserId <= 0) return false;

        $target = $this->one(
            'SELECT role_id FROM users WHERE id = ? AND deleted_at IS NULL AND status = 1 LIMIT 1',
            'i',
            [$targetUserId]
        );
        $roleId = (int)($target['role_id'] ?? 0);
        if ($roleId <= 0 || $roleId === $actorRoleId) return false;

        $visited = [];
        while ($roleId > 0 && !isset($visited[$roleId])) {
            $visited[$roleId] = true;
            $role = $this->one(
                'SELECT parent_role_id FROM roles WHERE id = ? AND is_active = 1 LIMIT 1',
                'i',
                [$roleId]
            );
            if (!$role || $role['parent_role_id'] === null) return false;

            $parentRoleId = (int)$role['parent_role_id'];
            if ($parentRoleId === $actorRoleId) return true;
            $roleId = $parentRoleId;
        }

        return false;
    }


    /** بررسی می‌کند نقش کاربر هدف، پایین‌دستِ نقش کاربر مبنا باشد. */
    private function isRoleDescendantOfUser(int $candidateUserId, int $ancestorUserId): bool
    {
        if ($candidateUserId <= 0 || $ancestorUserId <= 0 || $candidateUserId === $ancestorUserId) return false;

        $ancestor = $this->one(
            'SELECT role_id FROM users WHERE id = ? AND deleted_at IS NULL AND status = 1 LIMIT 1',
            'i',
            [$ancestorUserId]
        );
        $candidate = $this->one(
            'SELECT role_id FROM users WHERE id = ? AND deleted_at IS NULL AND status = 1 LIMIT 1',
            'i',
            [$candidateUserId]
        );

        $ancestorRoleId = (int)($ancestor['role_id'] ?? 0);
        $roleId = (int)($candidate['role_id'] ?? 0);
        if ($ancestorRoleId <= 0 || $roleId <= 0 || $roleId === $ancestorRoleId) return false;

        $visited = [];
        while ($roleId > 0 && !isset($visited[$roleId])) {
            $visited[$roleId] = true;
            $role = $this->one(
                'SELECT parent_role_id FROM roles WHERE id = ? AND is_active = 1 LIMIT 1',
                'i',
                [$roleId]
            );
            if (!$role || $role['parent_role_id'] === null) return false;

            $parentRoleId = (int)$role['parent_role_id'];
            if ($parentRoleId === $ancestorRoleId) return true;
            $roleId = $parentRoleId;
        }

        return false;
    }

    /**
     * گیرنده باید مجوز manage_contracts داشته و هم‌استان قرارداد (ایجادکننده) باشد.
     * سطح نقش گیرنده مهم نیست، جز مدیران بالادستی که از قبل دسترسی دارند و از لیست حذف می‌شوند.
     */
    private function isEligibleDelegationCandidate(int $candidateUserId, array $contract): bool
    {
        $creatorId = (int)($contract['created_by'] ?? 0);
        $regionId = (int)($contract['region_id'] ?? 0);

        return $creatorId > 0
            && $regionId > 0
            && $candidateUserId > 0
            && $candidateUserId !== $creatorId
            && $this->userCanManageContracts($candidateUserId)
            && $this->userHasRegionAccess($candidateUserId, $regionId)
            // مدیر بالادستِ واجد شرایط از قبل دسترسی دارد؛ grant برای او بی‌اثر است
            && !$this->isDynamicManagerUser($candidateUserId, $contract);
    }

    /** مدیر بالادست باید هم در زنجیره نقش و هم در محدوده جغرافیایی قرارداد باشد. */
    private function isDynamicManagerForContract(array $contract): bool
    {
        return $this->isDynamicManagerUser($this->userId(), $contract);
    }

    /** همان قاعده‌ی مدیر بالادست برای هر کاربر دلخواه (بدون نیاز به grant). */
    private function isDynamicManagerUser(int $userId, array $contract): bool
    {
        $creatorId = (int)($contract['created_by'] ?? 0);
        $regionId = (int)($contract['region_id'] ?? 0);

        if ($userId <= 0 || $creatorId <= 0 || $creatorId === $userId || $regionId <= 0) return false;
        if (!$this->isRoleDescendantOfUser($creatorId, $userId)) return false;
        if (!$this->userHasRegionAccess($userId, $regionId)) return false;
        if ($this->userHasFullSystemAccess($userId)) return true;

        if ($this->isBranchScopedUser($userId)) {
            return (bool)array_intersect(
                $this->accessibleBranchIds($userId),
                $this->accessibleBranchIds($creatorId)
            );
        }

        return true;
    }

    private function canManageContract(array $contract): bool
    {
        if (!can('manage_contracts')) return false;

        $userId = $this->userId();
        if ((int)($contract['created_by'] ?? 0) === $userId) return true;

        $directGrant = $this->one(
            'SELECT contract_id FROM user_contracts
             WHERE contract_id = ? AND user_id = ? LIMIT 1',
            'ii',
            [(int)$contract['id'], $userId]
        );

        if ($directGrant !== null) {
            // واگذاری مستقیم بر اساس استان انجام شده؛ همان قاعده‌ی انتخاب گیرنده اینجا هم اعمال می‌شود
            return $this->userHasRegionAccess($userId, (int)($contract['region_id'] ?? 0));
        }

        return $this->isDynamicManagerForContract($contract);
    }

    /** واگذاری فقط توسط ایجادکننده یا مدیر بالادست واجد شرایط انجام می‌شود. */
    private function canGrantContract(array $contract): bool
    {
        if (!can('manage_contracts')) return false;
        if ((int)($contract['created_by'] ?? 0) === $this->userId()) return true;

        return $this->isDynamicManagerForContract($contract);
    }

    private function userCanManageContracts(int $userId): bool
    {
        return $this->one(
            "SELECT 1 AS allowed
             FROM users u
             LEFT JOIN role_permissions rp ON rp.role_id = u.role_id
             LEFT JOIN permissions role_p ON role_p.id = rp.permission_id
             LEFT JOIN user_permissions up ON up.user_id = u.id
             LEFT JOIN permissions user_p ON user_p.id = up.permission_id
             WHERE u.id = ? AND u.status = 1 AND u.deleted_at IS NULL
               AND (
                   role_p.permissions_slug = 'manage_contracts'
                   OR user_p.permissions_slug = 'manage_contracts'
                   OR (u.id = 1 AND user_p.permissions_slug = 'full_system_access')
               )
             LIMIT 1",
            'i',
            [$userId]
        ) !== null;
    }

    private function delegationCandidates(array $contract): array
    {
        $regionId = (int)($contract['region_id'] ?? 0);
        if ($regionId <= 0) return [];

        $rows = $this->rows(
            "SELECT DISTINCT u.id, u.full_name, u.username, r.role_name
             FROM users u
             LEFT JOIN roles r ON r.id = u.role_id
             WHERE u.status = 1 AND u.deleted_at IS NULL
               AND u.id <> ? AND u.id <> ?
               AND NOT EXISTS (
                   SELECT 1 FROM user_contracts uc
                   WHERE uc.contract_id = ? AND uc.user_id = u.id
               )
               AND (
                   u.id = 1
                   OR u.user_branch_id IN (SELECT id FROM branches WHERE region_id = ?)
                   OR EXISTS (
                       SELECT 1 FROM user_branches ub
                       INNER JOIN branches b ON b.id = ub.branch_id
                       WHERE ub.user_id = u.id AND b.region_id = ?
                   )
                   OR EXISTS (
                       SELECT 1 FROM user_regions ur
                       WHERE ur.user_id = u.id AND ur.region_id = ?
                   )
               )
             ORDER BY u.full_name",
            'iiiiii',
            [(int)($contract['created_by'] ?? 0), $this->userId(), (int)$contract['id'], $regionId, $regionId, $regionId]
        );

        return array_values(array_filter($rows, function (array $candidate) use ($contract): bool {
            return $this->isEligibleDelegationCandidate((int)$candidate['id'], $contract);
        }));
    }

    private function canViewContract(array $contract): bool
    {
        if (can('view_contracts')) {
            $type = (string)($contract['contract_type'] ?? 'national');
            if ($type === 'national') return true;

            if ($type === 'provincial') {
                return $this->userHasRegionAccess(
                    $this->userId(),
                    (int)($contract['region_id'] ?? 0)
                );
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



    private function readForm(?int $creatorOwnedRegionId = null): array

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

        $regionId = (int)($_POST['region_id'] ?? 0);
        if ($regionId < 1 || !$this->one(
            'SELECT id FROM regions WHERE id = ? AND is_active = 1 LIMIT 1',
            'i',
            [$regionId]
        )) {
            throw new InvalidArgumentException('انتخاب استان برای هر دو نوع قرارداد الزامی است.');
        }
        if (!$this->userHasRegionAccess($this->userId(), $regionId) && $regionId !== $creatorOwnedRegionId) {
            throw new InvalidArgumentException('به استان انتخاب‌شده دسترسی ثبت یا مدیریت قرارداد ندارید.');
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
        // مدارک فقط برای مدیران مجاز همین قرارداد بارگذاری می‌شوند؛ همان شرط گزارش پیگیری و نظرات.
        $contract['documents'] = $this->canManageContract($contract)
            ? $this->rows('SELECT d.*, u.full_name AS uploader_name FROM contract_documents d LEFT JOIN users u ON u.id=d.uploaded_by WHERE d.contract_id=? ORDER BY d.id DESC', 'i', [$id])
            : [];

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
        $allActiveRegions = $this->rows(
            'SELECT id, name FROM regions WHERE is_active = 1 ORDER BY name'
        );

        // فهرست استان‌ها در فیلتر و فرم فقط از محدوده جغرافیایی واقعی کاربر ساخته می‌شود.
        // view_contracts می‌تواند مشاهده بعضی قراردادهای سراسری را گسترده کند، نه انتخاب استان را.
        $regions = array_values(array_filter(
            $allActiveRegions,
            fn(array $region): bool => $this->userHasRegionAccess($userId, (int)$region['id'])
        ));
        $filterRegionIds = array_map('intval', array_column($regions, 'id'));
        $contractRegions = $regions;

        $selectedRegionId = (int)($_GET['region_id'] ?? 0);
        $search = trim((string)($_GET['q'] ?? ''));

        $where = [];
        $types = '';
        $params = [];

        if ($selectedRegionId > 0) {
            if (in_array($selectedRegionId, $filterRegionIds, true)) {
                // فیلتر استان مستقل از نوع قرارداد است.
                $where[] = 'c.region_id = ?';
                $types .= 'i';
                $params[] = $selectedRegionId;
            } else {
                $selectedRegionId = 0;
            }
        }

        // کاربران فاقد مجوز مدیریت، فقط قراردادهای فعال، درحال تمدید و غیر فعال را می‌بینند.
        // وضعیت‌های قبل از عقد قرارداد فقط برای کاربران دارای manage_contracts قابل مشاهده است.
        if (!can('manage_contracts')) {
            $where[] = "c.status IN ('active', 'renewing', 'inactive')";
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
             LEFT JOIN regions r ON r.id = c.region_id"
             . ($where ? " WHERE " . implode(' AND ', $where) : '') . "
             ORDER BY c.updated_at DESC, c.id DESC",
            $types,
            $params
        );

        // کنترل نهایی دسترسی در سمت سرور: مشاهده، ایجادکننده، واگذاری و مدیر پویا.
        $contracts = array_values(array_filter(
            $contracts,
            fn(array $row): bool => $this->canViewContract($row)
        ));

        $contract = null;
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) $contract = $this->loadContract($id);

        $canManageThisContract = $contract
            ? $this->canManageContract($contract)
            : false;
        $canManage = $contract
            ? $canManageThisContract
            : can('manage_contracts');

        $canGrantThisContract = $contract
            ? $this->canGrantContract($contract)
            : false;
        $contractRegionIsAccessible = $contract
            ? $this->userHasRegionAccess($userId, (int)($contract['region_id'] ?? 0))
            : true;
        $delegatedUsers = [];
        $delegationCandidates = [];
        if ($contract && $canGrantThisContract) {
            $delegatedUsers = $this->rows(
                'SELECT uc.user_id, uc.granted_by, uc.created_at, u.full_name,
                        u.username, r.role_name, g.full_name AS grantor_name
                 FROM user_contracts uc
                 INNER JOIN users u ON u.id = uc.user_id
                 LEFT JOIN roles r ON r.id = u.role_id
                 LEFT JOIN users g ON g.id = uc.granted_by
                 WHERE uc.contract_id = ?
                 ORDER BY u.full_name',
                'i',
                [$id]
            );
            $delegationCandidates = $this->delegationCandidates($contract);
        }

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
            $currentContract = $this->requireContractManagement($id);
            $creatorOwnedRegionId = (int)($currentContract['created_by'] ?? 0) === $this->userId()
                ? (int)($currentContract['region_id'] ?? 0)
                : null;
            $data = $this->readForm($creatorOwnedRegionId);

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

            $creatorOwnedRegionId = (int)($old['created_by'] ?? 0) === $this->userId()
                ? (int)($old['region_id'] ?? 0)
                : null;
            $data = $this->readForm($creatorOwnedRegionId);

            // تمدید اجازه تغییر نوع یا استان قرارداد را ندارد؛ مقدار اصلی مرجع است.
            $data['contract_type'] = (string)$old['contract_type'];
            $data['region_id'] = (int)($old['region_id'] ?? 0);
            if ($data['region_id'] <= 0) {
                throw new InvalidArgumentException('استان این قرارداد قدیمی ثبت نشده است؛ ابتدا استان آن را در ویرایش قرارداد مشخص کنید.');
            }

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


    public function grantUser(): void
    {
        $this->guard('manage_contracts');
        $this->csrf();

        $contractId = (int)($_POST['contract_id'] ?? 0);
        $targetUserId = (int)($_POST['user_id'] ?? 0);

        try {
            $contract = $this->one('SELECT * FROM contracts WHERE id = ? LIMIT 1', 'i', [$contractId]);
            if (!$contract) throw new InvalidArgumentException('قرارداد پیدا نشد.');
            if (!$this->canGrantContract($contract)) {
                throw new InvalidArgumentException('فقط ایجادکننده یا مدیر بالادست واجد شرایط می‌تواند دسترسی مستقیم واگذار کند.');
            }
            if ($targetUserId <= 0 || $targetUserId === (int)$contract['created_by']) {
                throw new InvalidArgumentException('کاربر انتخاب‌شده معتبر نیست.');
            }
            if (!$this->isEligibleDelegationCandidate($targetUserId, $contract)) {
                throw new InvalidArgumentException('کاربر انتخاب‌شده باید زیرمجموعه سازمانی ایجادکننده قرارداد، دارای مجوز مدیریت قراردادها و دارای دسترسی به استان قرارداد باشد.');
            }

            $exists = $this->one(
                'SELECT contract_id FROM user_contracts WHERE contract_id = ? AND user_id = ? LIMIT 1',
                'ii',
                [$contractId, $targetUserId]
            );
            if (!$exists) {
                $this->execute(
                    'INSERT INTO user_contracts (contract_id, user_id, granted_by) VALUES (?, ?, ?)',
                    'iii',
                    [$contractId, $targetUserId, $this->userId()]
                );
            }

            $this->flash('success', $exists ? 'این دسترسی قبلاً واگذار شده است.' : 'دسترسی اختصاصی قرارداد واگذار شد.', '/contracts?id=' . $contractId);
        } catch (Throwable $e) {
            $message = $e instanceof InvalidArgumentException ? $e->getMessage() : 'واگذاری دسترسی انجام نشد.';
            $this->flash('error', $message, '/contracts?id=' . max(0, $contractId));
        }
    }

    public function revokeUser(): void
    {
        $this->guard('manage_contracts');
        $this->csrf();

        $contractId = (int)($_POST['contract_id'] ?? 0);
        $targetUserId = (int)($_POST['user_id'] ?? 0);

        try {
            $contract = $this->one('SELECT * FROM contracts WHERE id = ? LIMIT 1', 'i', [$contractId]);
            if (!$contract) throw new InvalidArgumentException('قرارداد پیدا نشد.');
            if (!$this->canGrantContract($contract)) {
                throw new InvalidArgumentException('فقط ایجادکننده یا مدیر بالادست واجد شرایط می‌تواند دسترسی مستقیم را لغو کند.');
            }
            if ($targetUserId <= 0) throw new InvalidArgumentException('کاربر انتخاب‌شده معتبر نیست.');

            $this->execute(
                'DELETE FROM user_contracts WHERE contract_id = ? AND user_id = ?',
                'ii',
                [$contractId, $targetUserId]
            );
            $this->flash('success', 'واگذاری مستقیم دسترسی لغو شد.', '/contracts?id=' . $contractId);
        } catch (Throwable $e) {
            $message = $e instanceof InvalidArgumentException ? $e->getMessage() : 'لغو واگذاری انجام نشد.';
            $this->flash('error', $message, '/contracts?id=' . max(0, $contractId));
        }
    }

    /** نمایش تصویر قرارداد با کنترل دسترسی؛ فایل‌ها مستقیم از وب سرو نمی‌شوند. */
    public function photo(): void
    {
        require_login();
        $contractId = (int)($_GET['c'] ?? 0);
        $file = basename((string)($_GET['f'] ?? ''));

        if ($contractId <= 0 || !preg_match('/^[a-f0-9]{36}\.(jpg|png|webp)$/', $file, $m)) {
            http_response_code(404);
            exit;
        }

        $contract = $this->one('SELECT * FROM contracts WHERE id = ? LIMIT 1', 'i', [$contractId]);
        if (!$contract || !$this->canViewContract($contract)) {
            http_response_code(404);
            exit;
        }

        $path = BASE_PATH . '/storage/uploads/contracts/' . $contractId . '/' . $file;
        if (!is_file($path) || !is_readable($path)) {
            http_response_code(404);
            exit;
        }

        $types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: ' . $types[$m[1]]);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=86400');
        readfile($path);
        exit;
    }

    /** حذف یک تصویر قرارداد؛ اگر در تاریخچه تمدید استفاده شده باشد فایل برای نمایش تاریخچه می‌ماند. */
    public function deletePhoto(): void
    {
        $this->guard('manage_contracts');
        $this->csrf();
        $contractId = (int)($_POST['contract_id'] ?? 0);
        $photoId = (int)($_POST['photo_id'] ?? 0);
        $back = '/contracts?id=' . max(0, $contractId) . '&mode=edit';

        try {
            $this->requireContractManagement($contractId);

            $photo = $this->one(
                'SELECT * FROM contract_photos WHERE id = ? AND contract_id = ? LIMIT 1',
                'ii',
                [$photoId, $contractId]
            );
            if (!$photo) throw new InvalidArgumentException('تصویر پیدا نشد.');

            $this->execute('DELETE FROM contract_photos WHERE id = ? AND contract_id = ?', 'ii', [$photoId, $contractId]);

            $file = basename((string)$photo['file_path']);
            if (preg_match('/^[a-f0-9]{36}\.(jpg|png|webp)$/', $file)) {
                $usedInHistory = $this->one(
                    'SELECT 1 AS used FROM contract_renewals WHERE contract_id = ? AND snapshot_json LIKE ? LIMIT 1',
                    'is',
                    [$contractId, '%' . $file . '%']
                );
                if ($usedInHistory === null) {
                    $path = BASE_PATH . '/storage/uploads/contracts/' . $contractId . '/' . $file;
                    if (is_file($path)) @unlink($path);
                }
            }

            $this->flash('success', 'تصویر حذف شد.', $back);
        } catch (Throwable $e) {
            error_log('[ContractsController::deletePhoto] ' . $e->getMessage());
            $message = $e instanceof InvalidArgumentException ? $e->getMessage() : 'حذف تصویر انجام نشد.';
            $this->flash('error', $message, $back);
        }
    }

    private const DOCUMENT_MAX_SIZE = 20 * 1024 * 1024;
    private const DOCUMENT_MAX_FILES = 10;
    private const DOCUMENT_MIMES = [
        'pdf'  => 'application/pdf',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'msg'  => 'application/vnd.ms-outlook',
        'jpg'  => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    ];

    /** نوع واقعی فایل را از روی امضای محتوا (نه فقط پسوند) تشخیص می‌دهد؛ null یعنی مجاز نیست. */
    private function detectDocumentExtension(string $tmp, string $originalName): ?string
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === 'jpeg') $ext = 'jpg';
        if (!isset(self::DOCUMENT_MIMES[$ext])) return null;

        $head = (string)file_get_contents($tmp, false, null, 0, 1024);
        $ole = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";

        switch ($ext) {
            case 'pdf':
                return strpos($head, '%PDF-') !== false ? $ext : null;
            case 'doc':
            case 'msg':
                return strncmp($head, $ole, 8) === 0 ? $ext : null;
            case 'docx':
                if (strncmp($head, "PK\x03\x04", 4) !== 0) return null;
                if (class_exists('ZipArchive')) {
                    $zip = new ZipArchive();
                    if ($zip->open($tmp) !== true) return null;
                    $ok = $zip->locateName('word/document.xml') !== false;
                    $zip->close();
                    if (!$ok) return null;
                }
                return $ext;
            default: // jpg, png, webp
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
                return $mime === self::DOCUMENT_MIMES[$ext] ? $ext : null;
        }
    }

    /** ذخیره‌ی مدارک قرارداد؛ تعداد فایل‌های ثبت‌شده را برمی‌گرداند. */
    private function saveDocuments(int $contractId): int
    {
        $files = $_FILES['contract_documents'] ?? null;
        if (!$files || !is_array($files['name'] ?? null)) return 0;

        $baseDir = BASE_PATH . '/storage/uploads/contracts/' . $contractId . '/documents';
        if (!is_dir($baseDir) && !mkdir($baseDir, 0750, true) && !is_dir($baseDir)) {
            throw new RuntimeException('ساخت پوشه مدارک قرارداد ناموفق بود.');
        }

        $selected = 0;
        foreach ($files['name'] as $i => $original) {
            if ((int)($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) $selected++;
        }
        if ($selected > self::DOCUMENT_MAX_FILES) {
            throw new InvalidArgumentException('در هر بارگذاری حداکثر ' . self::DOCUMENT_MAX_FILES . ' فایل مجاز است.');
        }

        $saved = 0;
        foreach ($files['name'] as $i => $original) {
            $error = (int)($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_NO_FILE) continue;
            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                throw new InvalidArgumentException('حجم فایل بیشتر از حد مجاز سرور است.');
            }
            if ($error !== UPLOAD_ERR_OK) throw new RuntimeException('بارگذاری یکی از فایل‌ها با خطا مواجه شد.');

            $tmp = (string)($files['tmp_name'][$i] ?? '');
            $size = (int)($files['size'][$i] ?? 0);
            if ($size < 1 || $size > self::DOCUMENT_MAX_SIZE) {
                throw new InvalidArgumentException('حجم هر فایل باید حداکثر ۲۰ مگابایت باشد.');
            }

            $name = trim(preg_replace('/[\x00-\x1F\x7F]+/u', '', basename((string)$original)) ?? '');
            $ext = $this->detectDocumentExtension($tmp, $name);
            if ($ext === null) {
                throw new InvalidArgumentException('فقط فایل‌های PDF، Word (doc/docx)، MSG و تصویر (JPG/PNG/WEBP) معتبر قابل بارگذاری هستند: ' . mb_substr($name, 0, 60));
            }

            $stored = bin2hex(random_bytes(18)) . '.' . $ext;
            $target = $baseDir . '/' . $stored;
            if (!move_uploaded_file($tmp, $target)) throw new RuntimeException('ذخیره یکی از فایل‌ها ناموفق بود.');

            try {
                $this->execute(
                    'INSERT INTO contract_documents (contract_id, file_name, original_name, mime_type, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)',
                    'isssii',
                    [$contractId, $stored, mb_substr($name, 0, 255), self::DOCUMENT_MIMES[$ext], $size, $this->userId()]
                );
            } catch (Throwable $e) {
                @unlink($target);
                throw $e;
            }
            $saved++;
        }

        return $saved;
    }

    private function documentPath(array $doc): ?string
    {
        $file = basename((string)($doc['file_name'] ?? ''));
        if (!preg_match('/^[a-f0-9]{36}\.(pdf|doc|docx|msg|jpg|png|webp)$/', $file)) return null;
        return BASE_PATH . '/storage/uploads/contracts/' . (int)$doc['contract_id'] . '/documents/' . $file;
    }

    public function uploadDocument(): void
    {
        $this->guard('manage_contracts');
        $this->csrf();
        $contractId = (int)($_POST['contract_id'] ?? 0);
        $back = '/contracts?id=' . max(0, $contractId) . '#contract-documents';

        try {
            $this->requireContractManagement($contractId);
            $saved = $this->saveDocuments($contractId);
            if ($saved === 0) throw new InvalidArgumentException('فایلی برای بارگذاری انتخاب نشده است.');
            $this->flash('success', $saved . ' مدرک به قرارداد اضافه شد.', $back);
        } catch (Throwable $e) {
            error_log('[ContractsController::uploadDocument] ' . $e->getMessage());
            $message = $e instanceof InvalidArgumentException ? $e->getMessage() : 'بارگذاری مدارک انجام نشد.';
            $this->flash('error', $message, $back);
        }
    }

    /** مشاهده یا دانلود مدرک فقط برای مدیران مجاز همان قرارداد. */
    public function document(): void
    {
        require_login();
        $doc = $this->one('SELECT * FROM contract_documents WHERE id = ? LIMIT 1', 'i', [(int)($_GET['d'] ?? 0)]);
        $contract = $doc ? $this->one('SELECT * FROM contracts WHERE id = ? LIMIT 1', 'i', [(int)$doc['contract_id']]) : null;
        $path = $doc ? $this->documentPath($doc) : null;

        if (!$doc || !$contract || !$path || !$this->canManageContract($contract) || !is_file($path) || !is_readable($path)) {
            http_response_code(404);
            exit;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $inline = ($_GET['inline'] ?? '') === '1' && in_array($ext, ['pdf', 'jpg', 'png', 'webp'], true);
        $original = (string)($doc['original_name'] ?: ('document.' . $ext));

        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: ' . (self::DOCUMENT_MIMES[$ext] ?? 'application/octet-stream'));
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment')
            . '; filename="contract-document-' . (int)$doc['id'] . '.' . $ext . '"'
            . "; filename*=UTF-8''" . rawurlencode($original));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=0, must-revalidate');
        readfile($path);
        exit;
    }

    public function deleteDocument(): void
    {
        $this->guard('manage_contracts');
        $this->csrf();
        $contractId = (int)($_POST['contract_id'] ?? 0);
        $documentId = (int)($_POST['document_id'] ?? 0);
        $back = '/contracts?id=' . max(0, $contractId) . '#contract-documents';

        try {
            $this->requireContractManagement($contractId);
            $doc = $this->one(
                'SELECT * FROM contract_documents WHERE id = ? AND contract_id = ? LIMIT 1',
                'ii',
                [$documentId, $contractId]
            );
            if (!$doc) throw new InvalidArgumentException('مدرک پیدا نشد.');

            $this->execute('DELETE FROM contract_documents WHERE id = ? AND contract_id = ?', 'ii', [$documentId, $contractId]);
            $path = $this->documentPath($doc);
            if ($path !== null && is_file($path)) @unlink($path);

            $this->flash('success', 'مدرک حذف شد.', $back);
        } catch (Throwable $e) {
            error_log('[ContractsController::deleteDocument] ' . $e->getMessage());
            $message = $e instanceof InvalidArgumentException ? $e->getMessage() : 'حذف مدرک انجام نشد.';
            $this->flash('error', $message, $back);
        }
    }
}
