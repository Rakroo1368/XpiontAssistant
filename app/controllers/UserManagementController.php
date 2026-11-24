<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';

class UserManagementController
{
    private function hasFullSystemAccess(?array $user = null): bool
    {
        $user = $user ?? current_user();
        return (int)($user['id'] ?? 0) === 1 && has_full_system_access();
    }

    private function hasDirectPermission(string $slug, ?int $userId = null): bool
    {
        $userId = $userId ?? (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            return false;
        }

        return (bool) fetch_one(
            "SELECT 1 AS allowed
             FROM user_permissions up
             INNER JOIN permissions p ON p.id = up.permission_id
             WHERE up.user_id = ? AND p.permissions_slug = ?
             LIMIT 1",
            [$userId, $slug]
        );
    }

    private function getDescendantRoleIds(array $roles, int $parentId): array
    {
        $childrenByParent = [];
        foreach ($roles as $role) {
            $parent = $role['parent_role_id'] === null ? 0 : (int)$role['parent_role_id'];
            $childrenByParent[$parent][] = (int)$role['id'];
        }

        $result = [];
        $visited = [$parentId => true];
        $stack = $childrenByParent[$parentId] ?? [];
        while ($stack) {
            $id = (int)array_pop($stack);
            if (isset($visited[$id])) {
                continue;
            }
            $visited[$id] = true;
            $result[] = $id;
            foreach ($childrenByParent[$id] ?? [] as $childId) {
                $stack[] = $childId;
            }
        }
        return $result;
    }

    private function getAllowedRoleIds(array $actor, array $roles): array
    {
        if ($this->hasFullSystemAccess($actor)) {
            return array_values(array_map(static fn($r) => (int)$r['id'], $roles));
        }
        // super-admin فقط ریشه ساختار است و بدون full_system_access scope سراسری ندارد.
        if (($actor['role_slug'] ?? '') === 'super-admin') {
            return [];
        }
        return $this->getDescendantRoleIds($roles, (int)$actor['role_id']);
    }

    private function denyJson(string $message, int $status = 403): void
    {
        json_response(['success' => false, 'message' => $message], $status);
    }

    private function assertUserInScope(int $userId, bool $allowSelf = false): array
    {
        $actor = current_user();
        $target = fetch_one(
            "SELECT id, role_id FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1",
            [$userId]
        );
        if (!$target) {
            $this->denyJson('کاربر موردنظر یافت نشد.', 404);
        }

        if ($this->hasFullSystemAccess($actor) || ($allowSelf && $userId === (int)$actor['id'])) {
            return $target;
        }

        if (empty($target['role_id'])) {
            $this->denyJson('شما اجازه دسترسی به این کاربر را ندارید.');
        }

        $roles = fetch_all("SELECT id, role_slug, parent_role_id FROM roles");
        $allowedRoleIds = $this->getAllowedRoleIds($actor, $roles);
        if (!in_array((int)$target['role_id'], $allowedRoleIds, true)) {
            $this->denyJson('شما اجازه دسترسی به این کاربر را ندارید.');
        }

        return $target;
    }

    public function index()
    {

        require_login();


        $user_info = current_user();
        $canManageUnits = $this->hasFullSystemAccess($user_info);

        $currentUser = $user_info;
        $allRoleRows = fetch_all("SELECT id, role_name, role_slug, unit_id, parent_role_id FROM roles ORDER BY role_name");
        $allowedRoleIds = $this->getAllowedRoleIds($currentUser, $allRoleRows);
        $canCreateSuperAdmin = $this->hasDirectPermission('create_super_admin');
        $canKeepOrAssignRootRole = $this->hasFullSystemAccess($currentUser) || $canCreateSuperAdmin;
        $allowedRoles = array_values(array_filter(
            $allRoleRows,
            static fn($role) => in_array((int)$role['id'], $allowedRoleIds, true)
                && (($role['role_slug'] ?? '') !== 'super-admin' || $canKeepOrAssignRootRole)
        ));
        if ($canKeepOrAssignRootRole) {
            foreach ($allRoleRows as $roleRow) {
                if (($roleRow['role_slug'] ?? '') === 'super-admin'
                    && !in_array((int)$roleRow['id'], array_map(static fn($r) => (int)$r['id'], $allowedRoles), true)
                ) {
                    $allowedRoles[] = $roleRow;
                    break;
                }
            }
        }

        if ($this->hasFullSystemAccess($currentUser)) {
            $usersRows = fetch_all("
                SELECT u.id, u.full_name, u.username, u.status,
                       r.role_name, r.id AS role_id, r.role_slug,
                       un.name AS unit_name, un.id AS unit_id,
                       b.branch_name, b.id AS branch_id
                FROM users u
                LEFT JOIN roles r ON r.id = u.role_id
                LEFT JOIN units un ON un.id = r.unit_id
                LEFT JOIN branches b ON b.id = u.user_branch_id
                WHERE u.deleted_at IS NULL
                ORDER BY u.id ASC
            ");
        } elseif ($allowedRoleIds) {
            $placeholders = implode(',', array_fill(0, count($allowedRoleIds), '?'));
            $usersRows = fetch_all("
                SELECT u.id, u.full_name, u.username, u.status,
                       r.role_name, r.id AS role_id, r.role_slug,
                       un.name AS unit_name, un.id AS unit_id,
                       b.branch_name, b.id AS branch_id
                FROM users u
                LEFT JOIN roles r ON r.id = u.role_id
                LEFT JOIN units un ON un.id = r.unit_id
                LEFT JOIN branches b ON b.id = u.user_branch_id
                WHERE u.deleted_at IS NULL AND u.role_id IN ({$placeholders})
                ORDER BY u.id ASC
            ", $allowedRoleIds);
        } else {
            $usersRows = [];
        }







        $unitsRows = $this->hasFullSystemAccess($currentUser)
            ? fetch_all("SELECT * FROM units ORDER BY name")
            : ($currentUser['unit_id']
                ? fetch_all("SELECT * FROM units WHERE id = ? ORDER BY name", [(int)$currentUser['unit_id']])
                : []);

        $branchesRows = fetch_all("
                                SELECT *
                                FROM branches
                                ORDER BY branch_name
                                ");


        /* ======================
           متغیرهای View
        ====================== */
        $allowedBranches = fetch_all("
    SELECT
        b.id,
        b.branch_name
    FROM branches b

    

   

    ORDER BY b.branch_name
");


        $NAV = "مدیریت واحد‌ها و کاربران";

        include BASE_PATH . '/app/views/users/users-management.php';
    }



    private const ACTIONS = [

        // Users
        'user_store' => [
            'method' => 'user_store',
            'permission' => 'create_user',
        ],

        'user_update' => [
            'method' => 'user_update',
            'permission' => 'edit_user',
        ],

        'user_delete' => [
            'method' => 'user_delete',
            'permission' => 'delete_user'
        ],

        // Units
        'unit_store' => [
            'method' => 'unit_store',
            'permission' => 'create_unit'
        ],

        'unit_update' => [
            'method' => 'unit_update',
            'permission' => 'edit_unit'
        ],

        'unit_delete' => [
            'method' => 'unit_delete',
            'permission' => 'delete_unit'
        ],

        // User Branches
        'get_user_branches' => [
            'method' => 'get_user_branches',
            'permission' => 'edit_user'
        ],

        'add_users_branches' => [
            'method' => 'add_users_branches',
            'permission' => 'edit_user'
        ],
        'user_change_pass' => [
            'method' => 'user_change_pass',
            'permission' => 'edit_user'
        ],
    ];

    public function ajaxHandler(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {

            $this->requireAjaxLogin();
            $this->ensurePostRequest();
            $this->verifyAjaxCsrf();

            $operation = $this->postString('operation', true);
            error_log($_POST['operation'] ?? 'NO_OPERATION');
            $this->dispatch($operation);
        } catch (Throwable $e) {

            error_log(sprintf(
                '[SocialMediaController] %s in %s:%d',
                $e->getMessage(),
                $e->getFile(),
                $e->getLine()
            ));

            json_response([
                'success' => false,
                'message' => 'خطایی در پردازش درخواست رخ داد.',
            ], 500);
        }
    }

    private function dispatch(string $operation): void
    {
        $action = self::ACTIONS[$operation] ?? null;

        if ($action === null) {
            json_response([
                'success' => false,
                'message' => 'عملیات نامعتبر است.',
            ], 400);
        }

        $method = $action['method'];
        $permission = $action['permission'];

        if (str_starts_with($operation, 'unit_') && !$this->hasFullSystemAccess(current_user())) {
            $this->denyJson('مدیریت واحدها فقط در اختیار مدیر سیستم است.');
        }

        if (!method_exists($this, $method)) {
            throw new RuntimeException("Undefined action method: {$method}");
        }

        $this->requireAjaxPermission($permission);

        $this->{$method}();
    }

    public function user_store(): void
    {
        $actor = current_user();
        $currentRoleId = (int)$actor['role_id'];

        $fullName      = $this->postString('full_name', true);
        $username      = $this->postString('username', true);
        $password      = $this->postString('password', true);
        $roleId        = $this->postInt('role_id');
        $userBranchId  = $this->postInt('user_branch_id');
        $status        = $this->postStatus('status');

        // جلوگیری از ثبت نام کاربری تکراری
        $duplicate = fetch_one(
            "SELECT id
         FROM users
         WHERE username = ?",
            [$username]
        );

        if ($duplicate) {
            json_response([
                'success' => false,
                'message' => 'این نام کاربری قبلاً ثبت شده است.'
            ], 409);
        }

        // دریافت نقش‌های مجاز
        $rolesRows = fetch_all("SELECT id, role_slug, parent_role_id FROM roles");
        $allowedRoleIds = $this->getAllowedRoleIds($actor, $rolesRows);

        $targetRole = fetch_one("SELECT role_slug FROM roles WHERE id = ?", [$roleId]);
        $isRootRoleTarget = ($targetRole['role_slug'] ?? '') === 'super-admin';
        $hasSuperAdminGrant = $isRootRoleTarget && $this->hasDirectPermission('create_super_admin');

        if (!in_array($roleId, $allowedRoleIds, true) && !$hasSuperAdminGrant) {
            $this->denyJson('شما اجازه انتخاب این نقش را ندارید.');
        }
        if ($isRootRoleTarget && !$hasSuperAdminGrant) {
            $this->denyJson('برای ایجاد مدیر سیستم، مجوز مستقیم «ایجاد مدیر سیستم» لازم است.');
        }

        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $result = execute_query(
            "INSERT INTO users
        (
            full_name,
            username,
            password_hash,
            role_id,
            user_branch_id,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?)",
            [
                $fullName,
                $username,
                $passwordHash,
                $roleId,
                $userBranchId,
                $status
            ],
            true
        );

        if (!$result) {

            LogService::create(
                'users',
                0,
                'خطا در ایجاد کاربر جدید',
                [
                    'full_name'      => $fullName,
                    'username'       => $username,
                    'role_id'        => $roleId,
                    'user_branch_id' => $userBranchId,
                    'status'         => $status
                ],
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'خطا در ثبت کاربر.'
            ], 500);
        }

        LogService::create(
            'users',
            $result['last_id'],
            'ایجاد کاربر جدید',
            [
                'full_name'      => $fullName,
                'username'       => $username,
                'role_id'        => $roleId,
                'user_branch_id' => $userBranchId,
                'status'         => $status
            ],
            'success'
        );

        json_response([
            'success' => true,
            'message' => 'کاربر جدید با موفقیت ایجاد شد.'
        ]);
    }
    private function user_update(): void
    {
        $actor = current_user();
        $currentRoleId = (int)$actor['role_id'];

        $id           = $this->postInt('id');
        $fullName     = $this->postString('full_name', true);
        $username     = $this->postString('username', true);
        $password     = $this->postString('password');
        $roleId       = $this->postInt('role_id');
        $userBranchId = $this->postInt('user_branch_id');
        $status       = $this->postStatus('status');

        /*
    |--------------------------------------------------------------------------
    | اطلاعات فعلی کاربر
    |--------------------------------------------------------------------------
    */

        $oldData = fetch_one(
            "SELECT * FROM users WHERE id = ? AND deleted_at IS NULL",
            [$id]
        );

        if (!$oldData) {
            json_response([
                'success' => false,
                'message' => 'کاربر یافت نشد.'
            ], 404);
        }

        /*
    |--------------------------------------------------------------------------
    | بررسی تکراری بودن نام کاربری
    |--------------------------------------------------------------------------
    */

        $duplicate = fetch_one(
            "SELECT id
         FROM users
         WHERE username = ?
           AND id <> ?
           AND deleted_at IS NULL",
            [$username, $id]
        );

        if ($duplicate) {
            json_response([
                'success' => false,
                'message' => 'این نام کاربری قبلاً ثبت شده است.'
            ], 409);
        }

        /*
    |--------------------------------------------------------------------------
    | نقش‌های مجاز
    |--------------------------------------------------------------------------
    */

        $rolesRows = fetch_all("SELECT id, role_slug, parent_role_id FROM roles");
        $allowedRoleIds = $this->getAllowedRoleIds($actor, $rolesRows);

        if (!$this->hasFullSystemAccess($actor) && !in_array((int)$oldData['role_id'], $allowedRoleIds, true)) {
            $this->denyJson('شما اجازه ویرایش این کاربر را ندارید.');
        }
        $targetRole = fetch_one("SELECT role_slug FROM roles WHERE id = ?", [$roleId]);
        $oldRole = fetch_one("SELECT role_slug FROM roles WHERE id = ?", [(int)$oldData['role_id']]);
        $isRootRoleTarget = ($targetRole['role_slug'] ?? '') === 'super-admin';
        $hasSuperAdminGrant = $isRootRoleTarget && $this->hasDirectPermission('create_super_admin');

        if (!in_array($roleId, $allowedRoleIds, true) && !$hasSuperAdminGrant) {
            $this->denyJson('شما اجازه انتخاب این نقش را ندارید.');
        }
        if (
            $isRootRoleTarget
            && ($oldRole['role_slug'] ?? '') !== 'super-admin'
            && !$hasSuperAdminGrant
        ) {
            $this->denyJson('برای ارتقای کاربر به مدیر سیستم، مجوز مستقیم «ایجاد مدیر سیستم» لازم است.');
        }

        /*
    |--------------------------------------------------------------------------
    | ساخت UPDATE به صورت پویا
    |--------------------------------------------------------------------------
    */

        $fields = [
            'full_name = ?',
            'username = ?',
            'role_id = ?',
            'user_branch_id = ?',
            'status = ?'
        ];

        $params = [
            $fullName,
            $username,
            $roleId,
            $userBranchId,
            $status
        ];

        /*
    |--------------------------------------------------------------------------
    | فقط اگر پسورد ارسال شده باشد تغییر کند
    |--------------------------------------------------------------------------
    */

        $passwordHash = null;

        if ($password !== '') {

            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $fields[] = 'password_hash = ?';
            $params[] = $passwordHash;
        }

        /*
    |--------------------------------------------------------------------------
    | شناسه کاربر
    |--------------------------------------------------------------------------
    */

        $params[] = $id;

        $sql = "
        UPDATE users
        SET " . implode(', ', $fields) . "
        WHERE id = ?
    ";

        $result = execute_query(
            $sql,
            $params
        );

        /*
    |--------------------------------------------------------------------------
    | اطلاعات جدید برای Log
    |--------------------------------------------------------------------------
    */

        $newData = [
            'full_name'      => $fullName,
            'username'       => $username,
            'role_id'        => $roleId,
            'user_branch_id' => $userBranchId,
            'status'         => $status,
        ];

        /*
    |--------------------------------------------------------------------------
    | اگر پسورد تغییر کرده، در Log هم ثبت شود
    |--------------------------------------------------------------------------
    */

        if ($passwordHash !== null) {
            $newData['password_hash'] = $passwordHash;
        }

        /*
    |--------------------------------------------------------------------------
    | نتیجه
    |--------------------------------------------------------------------------
    */

        if ($result) {

            LogService::update(
                'users',
                $id,
                'ویرایش اطلاعات کاربر',
                $oldData,
                $newData,
                'success'
            );

            json_response([
                'success' => true,
                'message' => 'اطلاعات کاربر با موفقیت بروزرسانی شد.'
            ]);
        }

        LogService::update(
            'users',
            $id,
            'خطا در ویرایش اطلاعات کاربر',
            $oldData,
            $newData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'تغییری اعمال نشد یا خطایی رخ داد.'
        ], 500);
    }
    private function user_delete(): void
    {
        $actor = current_user();
        $currentRoleId = (int)$actor['role_id'];

        $id = $this->postInt('id');

        // جلوگیری از حذف خود
        if ($id === (int)$actor['id']) {
            json_response([
                'success' => false,
                'message' => 'شما نمی‌توانید حساب کاربری خودتان را حذف کنید.'
            ], 403);
        }

        // دریافت اطلاعات کاربر
        $user = fetch_one(
            "SELECT *
         FROM users
         WHERE id = ?
           AND deleted_at IS NULL",
            [$id]
        );

        if (!$user) {
            json_response([
                'success' => false,
                'message' => 'کاربر یافت نشد.'
            ], 404);
        }

        // بررسی سطح دسترسی
        $rolesRows = fetch_all("SELECT id, role_slug, parent_role_id FROM roles");
        $allowedRoleIds = $this->getAllowedRoleIds($actor, $rolesRows);

        if (!$this->hasFullSystemAccess($actor) && !in_array((int)$user['role_id'], $allowedRoleIds, true)) {
            json_response([
                'success' => false,
                'message' => 'شما اجازه حذف این کاربر را ندارید.'
            ], 403);
        }

        // کاربر باید غیرفعال باشد
        if ((int)$user['status'] !== 0) {
            json_response([
                'success' => false,
                'message' => 'ابتدا باید کاربر را غیرفعال کنید.'
            ], 422);
        }

        $result = execute_query(
            "UPDATE users
         SET deleted_at = NOW()
         WHERE id = ?",
            [$id]
        );

        if ($result) {

            LogService::delete(
                'users',
                $id,
                'حذف کاربر',
                $user,
                'success'
            );

            json_response([
                'success' => true,
                'message' => 'کاربر با موفقیت حذف شد.'
            ]);
        }

        LogService::delete(
            'users',
            $id,
            'خطا در حذف کاربر',
            $user,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطایی در حذف کاربر رخ داد.'
        ], 500);
    }

    private function user_change_pass(): void
    {
        $userId         = $this->postInt('user_id');
        $this->assertUserInScope($userId, true);
        $oldPassword    = $this->postString('old_password', true);
        $newPassword    = $this->postString('new_password', true);
        $repeatPassword = $this->postString('repeat_password', true);

        if ($newPassword !== $repeatPassword) {
            json_response([
                'success' => false,
                'message' => 'رمز جدید و تکرار آن یکسان نیستند.'
            ], 422);
        }

        $user = fetch_one(
            "SELECT id, password_hash
         FROM users
         WHERE id = ?
           AND deleted_at IS NULL
         LIMIT 1",
            [$userId]
        );

        if (!$user) {
            json_response([
                'success' => false,
                'message' => 'کاربر یافت نشد.'
            ], 404);
        }

        if (!password_verify($oldPassword, $user['password_hash'])) {
            json_response([
                'success' => false,
                'message' => 'رمز عبور فعلی اشتباه است.'
            ], 422);
        }

        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);

        $result = execute_query(
            "UPDATE users
         SET password_hash = ?
         WHERE id = ?
           AND deleted_at IS NULL",
            [
                $passwordHash,
                $userId
            ]
        );

        if ($result) {

            LogService::update(
                'users',
                $userId,
                'تغییر رمز عبور کاربر',
                null,
                ['password_changed' => true],
                'success'
            );

            json_response([
                'success' => true,
                'message' => 'رمز عبور با موفقیت تغییر یافت.'
            ]);
        }

        LogService::update(
            'users',
            $userId,
            'خطا در تغییر رمز عبور کاربر',
            null,
            ['password_changed' => false],
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در تغییر رمز عبور.'
        ], 500);
    }


    private function unit_store(): void
    {
        $name = $this->postString('name', true);
        $isActive = $this->postStatus('is_active');

        $duplicate = fetch_one(
            "SELECT id
         FROM units
         WHERE name = ?",
            [$name]
        );

        if ($duplicate) {
            json_response([
                'success' => false,
                'message' => 'این واحد قبلاً ثبت شده است.'
            ], 409);
        }

        $result = execute_query(
            "INSERT INTO units
            (name, is_active)
         VALUES (?, ?)",
            [$name, $isActive],
            true
        );

        if ($result) {

            LogService::create(
                'units',
                $result['last_id'],
                'ایجاد واحد جدید',
                [
                    'name'      => $name,
                    'is_active' => $isActive
                ],
                'success'
            );

            json_response([
                'success' => true,
                'message' => 'واحد جدید با موفقیت ایجاد شد.'
            ]);
        }

        LogService::create(
            'units',
            0,
            'خطا در ایجاد واحد',
            [
                'name'      => $name,
                'is_active' => $isActive
            ],
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در ایجاد واحد.'
        ], 500);
    }
    private function unit_update(): void
    {
        $id = $this->postInt('id');
        $name = $this->postString('name', true);
        $isActive = $this->postStatus('is_active');

        $oldData = fetch_one(
            "SELECT *
         FROM units
         WHERE id = ?",
            [$id]
        );

        if (!$oldData) {
            json_response([
                'success' => false,
                'message' => 'واحد موردنظر یافت نشد.'
            ], 404);
        }

        $duplicate = fetch_one(
            "SELECT id
         FROM units
         WHERE name = ?
           AND id <> ?",
            [$name, $id]
        );

        if ($duplicate) {
            json_response([
                'success' => false,
                'message' => 'این نام قبلاً برای واحد دیگری ثبت شده است.'
            ], 409);
        }

        $newData = [
            'name'      => $name,
            'is_active' => $isActive,
        ];

        $result = execute_query(
            "UPDATE units
         SET name = ?,
             is_active = ?
         WHERE id = ?",
            [
                $name,
                $isActive,
                $id
            ]
        );

        if ($result) {

            LogService::update(
                'units',
                $id,
                'ویرایش واحد',
                $oldData,
                $newData,
                'success'
            );

            json_response([
                'success' => true,
                'message' => 'واحد با موفقیت بروزرسانی شد.'
            ]);
        }

        LogService::update(
            'units',
            $id,
            'خطا در ویرایش واحد',
            $oldData,
            $newData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'تغییری اعمال نشد.'
        ], 500);
    }
    private function unit_delete(): void
    {
        $id = $this->postInt('id');

        $hasRoles = fetch_one(
            "SELECT id
         FROM roles
         WHERE unit_id = ?
         LIMIT 1",
            [$id]
        );

        if ($hasRoles) {
            json_response([
                'success' => false,
                'message' => 'این واحد دارای نقش است و قابل حذف نیست. ابتدا نقش‌ها را منتقل کنید.'
            ], 409);
        }

        $unit = fetch_one(
            "SELECT id,
                name,
                is_active,
                deleted_at
         FROM units
         WHERE id = ?",
            [$id]
        );

        if (!$unit) {
            json_response([
                'success' => false,
                'message' => 'واحد موردنظر یافت نشد.'
            ], 404);
        }

        if ((int)$unit['is_active'] !== 0) {
            json_response([
                'success' => false,
                'message' => 'ابتدا باید واحد را غیرفعال کنید.'
            ], 422);
        }

        $result = execute_query(
            "DELETE
         FROM units
         WHERE id = ?",
            [$id]
        );

        if ($result) {

            LogService::delete(
                'units',
                $id,
                'حذف واحد',
                $unit,
                'success'
            );

            json_response([
                'success' => true,
                'message' => 'واحد با موفقیت حذف شد.'
            ]);
        }

        LogService::delete(
            'units',
            $id,
            'خطا در حذف واحد',
            $unit,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در حذف واحد.'
        ], 500);
    }
    private function get_user_branches(): void
    {
        $userId = $this->postInt('user_id');
        $this->assertUserInScope($userId);

        $rows = fetch_all(
            "SELECT branch_id
         FROM user_branches
         WHERE user_id = ?",
            [$userId]
        );

        $branchIds = array_map(
            static fn(array $row): string => (string)$row['branch_id'],
            $rows
        );

        json_response([
            'success'    => true,
            'message'    => 'شعب کاربر دریافت شد.',
            'branch_ids' => $branchIds,
        ]);
    }
    private function add_users_branches(): void
    {
        $userId = $this->postInt('user_id');
        $this->assertUserInScope($userId);

        $branchIds = $this->postIntArray('branch_ids');

        if (!is_array($branchIds)) {
            $branchIds = [];
        }

        $oldData = fetch_all(
            "SELECT branch_id
         FROM user_branches
         WHERE user_id = ?",
            [$userId]
        );

        execute_query(
            "DELETE
         FROM user_branches
         WHERE user_id = ?",
            [$userId]
        );

        $newData = [];

        $branchIds = array_unique(
            array_filter(
                array_map('intval', $branchIds),
                static fn(int $id): bool => $id > 0
            )
        );

        foreach ($branchIds as $branchId) {

            execute_query(
                "INSERT INTO user_branches
                (user_id, branch_id)
             VALUES (?, ?)",
                [$userId, $branchId]
            );

            $newData[] = [
                'branch_id' => $branchId,
            ];
        }

        LogService::update(
            'users',
            $userId,
            'بروزرسانی شعب کاربر',
            $oldData,
            $newData,
            'success'
        );

        json_response([
            'success' => true,
            'message' => 'شعب کاربر با موفقیت بروزرسانی شد.'
        ]);
    }


    private function ensurePostRequest(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            json_response([
                'success' => false,
                'message' => 'Method Not Allowed',
            ], 405);
        }
    }
    private function postInt(string $key, bool $required = true): int
    {
        $value = $_POST[$key] ?? null;

        if ($value === null || $value === '') {
            if ($required) {
                json_response([
                    'success' => false,
                    'message' => "فیلد {$key} الزامی است.",
                ], 422);
            }
            return 0;
        }

        if (!is_scalar($value) || !preg_match('/^-?\d+$/', (string)$value)) {
            json_response([
                'success' => false,
                'message' => "مقدار {$key} نامعتبر است.",
            ], 422);
        }

        return (int)$value;
    }
    private function postString(string $key, bool $required = false): string
    {
        $value = $_POST[$key] ?? null;

        if ($value === null) {
            if ($required) {
                json_response([
                    'success' => false,
                    'message' => "فیلد {$key} الزامی است.",
                ], 422);
            }
            return '';
        }

        if (is_array($value)) {
            json_response([
                'success' => false,
                'message' => "مقدار {$key} نامعتبر است.",
            ], 422);
        }

        $value = trim((string)$value);

        if ($required && $value === '') {
            json_response([
                'success' => false,
                'message' => "فیلد {$key} الزامی است.",
            ], 422);
        }

        return $value;
    }
    private function postStatus(string $key): int
    {
        $value = $_POST[$key] ?? null;

        if ($value === null) {
            return 0;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            if (in_array($normalized, ['1', 'true', 'on', 'yes'], true)) {
                return 1;
            }

            if (in_array($normalized, ['0', 'false', 'off', 'no', ''], true)) {
                return 0;
            }
        }

        return (int)((bool)$value);
    }
    private function requireAjaxLogin(): void
    {
        require_login();
    }
    private function requireAjaxPermission(string $permission): void
    {
        abort_if_cannot($permission);
    }
    private function verifyAjaxCsrf(): void
    {
        $token = $_POST['_csrf_token'] ?? '';

        if (
            empty($_SESSION['_csrf_token']) ||
            empty($token) ||
            !hash_equals($_SESSION['_csrf_token'], $token)
        ) {
            json_response([
                'success' => false,
                'message' => 'نشست شما منقضی شده است. لطفاً صفحه را دوباره بارگذاری کنید.'
            ], 419);
        }
    }
    private function postIntArray(string $key): array
    {
        $values = $_POST[$key] ?? [];

        if (!is_array($values)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('intval', $values),
            static fn(int $id): bool => $id > 0
        )));
    }
}
