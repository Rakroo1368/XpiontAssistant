<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';

class RolesManagementController
{
    private const ROOT_ROLE_SLUG = 'super-admin';
    private const SUPER_ADMIN_PERMISSION = 'create_super_admin';
    private const FULL_SYSTEM_PERMISSION = 'full_system_access';

    private function hasFullSystemAccess(?array $actor = null): bool
    {
        $actor = $actor ?? current_user();
        return (int)($actor['id'] ?? 0) === 1 && has_full_system_access();
    }

    private function hasDirectPermission(string $slug, ?int $userId = null): bool
    {
        $userId = $userId ?? (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            return false;
        }
        return (bool)fetch_one(
            "SELECT 1 AS allowed
             FROM user_permissions up
             INNER JOIN permissions p ON p.id = up.permission_id
             WHERE up.user_id = ? AND p.permissions_slug = ?
             LIMIT 1",
            [$userId, $slug]
        );
    }

    private function getRoleRows(): array
    {
        return fetch_all("SELECT id, role_slug, unit_id, parent_role_id FROM roles");
    }

    private function getDescendantRoleIds(array $roles, int $parentId): array
    {
        $childrenByParent = [];
        foreach ($roles as $role) {
            $parentIdKey = $role['parent_role_id'] === null ? 0 : (int)$role['parent_role_id'];
            $childrenByParent[$parentIdKey][] = (int)$role['id'];
        }
        $visited = [$parentId => true];
        $result = [];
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

    private function getManagedRoleIds(?array $actor = null): array
    {
        $actor = $actor ?? current_user();
        $roles = $this->getRoleRows();
        if ($this->hasFullSystemAccess($actor)) {
            return array_values(array_map(static fn($r) => (int)$r['id'], $roles));
        }
        // نقش ریشه فقط والد ساختاری است؛ بدون مجوز مستقیم، scope سراسری نمی‌دهد.
        if (($actor['role_slug'] ?? '') === self::ROOT_ROLE_SLUG) {
            return [];
        }
        return $this->getDescendantRoleIds($roles, (int)($actor['role_id'] ?? 0));
    }

    private function assertRoleInScope(int $roleId, string $message = 'به این نقش دسترسی ندارید.'): void
    {
        $actor = current_user();
        if ($this->hasFullSystemAccess($actor)) {
            return;
        }
        if (!in_array($roleId, $this->getManagedRoleIds($actor), true)) {
            json_response(['success' => false, 'message' => $message], 403);
        }
    }

    private function getRootRole(): ?array
    {
        return fetch_one("SELECT id, role_name, role_slug, unit_id, parent_role_id FROM roles WHERE role_slug = ? LIMIT 1", [self::ROOT_ROLE_SLUG]);
    }

    private function assertCanCreateSuperAdmin(): void
    {
        if (!$this->hasDirectPermission(self::SUPER_ADMIN_PERMISSION)) {
            json_response([
                'success' => false,
                'message' => 'برای ایجاد یا ارتقای مدیر سیستم، مجوز مستقیم «ایجاد مدیر سیستم» لازم است.'
            ], 403);
        }
    }

    private function assertRoleParentAndUnit(int $parentRoleId, ?int $unitId, ?int $editingRoleId = null): array
    {
        $parent = fetch_one("SELECT id, role_slug, unit_id FROM roles WHERE id = ? LIMIT 1", [$parentRoleId]);
        if (!$parent) {
            json_response(['success' => false, 'message' => 'نقش والد معتبر نیست.'], 422);
        }

        if ($editingRoleId !== null) {
            $roles = $this->getRoleRows();
            $blocked = $this->getDescendantRoleIds($roles, $editingRoleId);
            if ($parentRoleId === $editingRoleId || in_array($parentRoleId, $blocked, true)) {
                json_response(['success' => false, 'message' => 'نقش نمی‌تواند والد خودش یا یکی از زیرنقش‌های خودش باشد.'], 422);
            }
        }

        $actor = current_user();
        if (!$this->hasFullSystemAccess($actor)) {
            $allowedParents = array_merge([(int)$actor['role_id']], $this->getManagedRoleIds($actor));
            if (!in_array($parentRoleId, $allowedParents, true)) {
                json_response(['success' => false, 'message' => 'انتخاب این نقش به‌عنوان والد خارج از محدوده مدیریتی شماست.'], 403);
            }
        }

        if (($parent['role_slug'] ?? '') === self::ROOT_ROLE_SLUG) {
            if ($unitId === null || $unitId <= 0) {
                json_response(['success' => false, 'message' => 'برای نقش زیرمجموعه مدیر سیستم، انتخاب واحد الزامی است.'], 422);
            }
        } else {
            $parentUnitId = $parent['unit_id'] === null ? null : (int)$parent['unit_id'];
            if ($parentUnitId === null || $unitId === null || $unitId !== $parentUnitId) {
                json_response(['success' => false, 'message' => 'واحد نقش باید با واحد نقش والد یکسان باشد.'], 422);
            }
        }

        return $parent;
    }


    public function index()
    {

        require_login();
        abort_if_cannot([
            'apply_permissions',
            'manage_roles'
        ]);

        $user_id = (int)$_SESSION['user_id'];
        $user_info = current_user();
        $hasFullSystemAccess = $this->hasFullSystemAccess($user_info);
        $canManagePermissionCatalog = $hasFullSystemAccess;
        $managedRoleIds = $this->getManagedRoleIds($user_info);
        $unit_id = $user_info['unit_id'] ?? null;
        $rootRoleForView = $this->getRootRole();
        $defaultParentRoleId = $hasFullSystemAccess
            ? (int)($rootRoleForView['id'] ?? 0)
            : (int)($user_info['role_id'] ?? 0);
        $defaultParentRole = $defaultParentRoleId > 0
            ? fetch_one("SELECT role_name FROM roles WHERE id = ?", [$defaultParentRoleId])
            : null;
        $defaultParentRoleName = $defaultParentRole['role_name'] ?? 'نقش والد';

        /* ======================
           لیست واحدها
        ====================== */
        $units = [];


        $permissions = fetch_all("SELECT * FROM permissions WHERE permissions_slug NOT IN ('create_super_admin', 'full_system_access')");
        $units = $hasFullSystemAccess
            ? fetch_all("SELECT * FROM units ORDER BY name")
            : ($unit_id ? fetch_all("SELECT * FROM units WHERE id = ? ORDER BY name", [(int)$unit_id]) : []);
        $roles = fetch_all("SELECT * FROM roles");
        // map role_id => [permission_id, permission_id, ...]
        $rolePermissions = [];

        $rows = fetch_all("SELECT role_id, permission_id FROM role_permissions");

        foreach ($rows as $row) {
            $rolePermissions[$row['role_id']][] = $row['permission_id'];
        }


        $rolesRows = fetch_all("
    SELECT
        r.id,
        r.role_name,
        r.role_slug,
        r.unit_id,

        u.name AS unit_name,

        r.parent_role_id,

        pr.role_name AS parent_role_name

    FROM roles r

    LEFT JOIN units u
        ON u.id = r.unit_id

    LEFT JOIN roles pr
        ON pr.id = r.parent_role_id


    ORDER BY r.id ASC
");

        if (!$hasFullSystemAccess) {
            $rolesRows = array_values(array_filter($rolesRows, static fn($r) => in_array((int)$r['id'], $managedRoleIds, true)));
        }

        $parentRolesRows = fetch_all("SELECT id, role_name, role_slug, unit_id, parent_role_id FROM roles ORDER BY id ASC");
        if (!$hasFullSystemAccess) {
            $parentScopeIds = array_merge([(int)$user_info['role_id']], $managedRoleIds);
            $parentRolesRows = array_values(array_filter($parentRolesRows, static fn($r) => in_array((int)$r['id'], $parentScopeIds, true)));
        }

        $permissionsRows = fetch_all("
    SELECT *
    FROM permissions
    ORDER BY id DESC
");



        /* ======================
           ویرایش نقش
        ====================== */
        $editrole = null;

        if (isset($_GET['edit_role'])) {

            $editrole = fetch_one(
                "SELECT *
                 FROM roles
                 WHERE id = ?
                 ",
                [(int)$_GET['edit_role']]
            );
            // print_r($editrole);
            if (!$editrole) {
                set_flash('error', 'نقش موردنظر یافت نشد.');
                redirect('/roles-management');
            }
            if (!$hasFullSystemAccess && !in_array((int)$editrole['id'], $managedRoleIds, true)) {
                http_response_code(403);
                exit('شما به این نقش دسترسی ندارید.');
            }
        }



        /* ======================
           متغیرهای View
        ====================== */
        // همه نقش‌ها
        $roles = fetch_all("SELECT * FROM roles ORDER BY role_name");
        if (!$hasFullSystemAccess) {
            $roles = array_values(array_filter($roles, static fn($r) => in_array((int)$r['id'], $managedRoleIds, true)));
        }

        // دسترسی‌های قابل تخصیص به نقش؛ مجوزهای ویژه به نقش ارث داده نمی‌شوند.
        $permissions = fetch_all("SELECT * FROM permissions WHERE permissions_slug NOT IN ('create_super_admin', 'full_system_access') ORDER BY permissions_module, permissions_name");

        // دسترسی‌های قابل تخصیص مستقیم به کاربر؛ create_super_admin فقط در این فهرست مجاز است.
        $directPermissions = fetch_all("SELECT * FROM permissions WHERE permissions_slug <> 'full_system_access' ORDER BY permissions_module, permissions_name");

        // رابطه نقش-دسترسی فعلی
        $rolePermissions = fetch_all("SELECT role_id, permission_id FROM role_permissions");

        // ساخت یک آرایه سریع برای دسترسی‌ها
        $rolePermMap = [];
        foreach ($rolePermissions as $rp) {
            $rolePermMap[$rp['role_id']][] = $rp['permission_id'];
        }


        $roles = fetch_all("
            SELECT r.id, r.role_name, r.role_slug, r.unit_id, r.parent_role_id,
                   COUNT(u.id) AS users_count
            FROM roles r
            LEFT JOIN users u ON u.role_id = r.id
            GROUP BY r.id
            ORDER BY r.id
        ");
        if (!$hasFullSystemAccess) {
            $roles = array_values(array_filter($roles, static fn($r) => in_array((int)$r['id'], $managedRoleIds, true)));
        }

        if ($hasFullSystemAccess) {
            $users = fetch_all("
                SELECT id, full_name, role_id
                FROM users
                WHERE deleted_at IS NULL
            ");
        } elseif ($managedRoleIds) {
            $scopeMarks = implode(',', array_fill(0, count($managedRoleIds), '?'));
            $users = fetch_all("
                SELECT id, full_name, role_id
                FROM users
                WHERE deleted_at IS NULL AND role_id IN ({$scopeMarks})
            ", $managedRoleIds);
        } else {
            $users = [];
        }

        $totalRoles = count($roles);
        $totalUsers = count($users);

        $permissionsCount = fetch_one("
    SELECT COUNT(*) total
    FROM permissions
")['total'] ?? 0;


        $indexed = [];

        foreach ($roles as $role) {

            $role['children'] = [];
            $role['users'] = [];

            $indexed[$role['id']] = $role;
        }

        foreach ($users as $user) {

            if (isset($indexed[$user['role_id']])) {

                $indexed[$user['role_id']]['users'][] = $user;
            }
        }

        $tree = [];

        foreach ($indexed as $id => &$role) {

            $parentId = $role['parent_role_id'];

            if (
                !empty($parentId) &&
                $parentId != $id &&
                isset($indexed[$parentId])
            ) {

                $indexed[$parentId]['children'][] = &$role;
            } else {

                $tree[$id] = &$role;
            }
        }
        unset($role);





        function renderRoleTree($nodes)
        {
            if (empty($nodes)) {
                return;
            }

            echo '<ul class="role-tree">';

            foreach ($nodes as $node) {

                echo '<li>';

                echo '<div class="role-card">';

                echo '<div class="d-flex justify-content-between align-items-center">';

                echo '<div>';

                echo '<h6 class="mb-1">'
                    . htmlspecialchars($node['role_name'])
                    . '</h6>';

                echo '<small class="text-muted">'
                    . htmlspecialchars($node['role_slug'])
                    . '</small>';

                echo '</div>';

                echo '<span class="badge bg-primary">'
                    . count($node['users'])
                    . ' نفر'
                    . '</span>';

                echo '</div>';

                if (!empty($node['users'])) {

                    echo '<hr class="my-2">';

                    foreach ($node['users'] as $user) {

                        echo '<span class="badge bg-light text-dark border me-1 mb-1">';

                        echo htmlspecialchars($user['full_name']);

                        echo '</span>';
                    }
                }

                echo '<div class="btn-group btn-group-sm mt-3 w-100">';
                echo '<button class="btn btn-outline-info btn-role-details"
                data-role-id="' . $node['id'] . '">
                جزئیات
              </button>';
                echo '<button
        class="btn btn-outline-success btn-role-add"
        data-role-id="' . $node['id'] . '"
        data-unit-id="' . $node['unit_id'] . '"
        data-role-name="' . htmlspecialchars($node['role_name']) . '">
        + زیر نقش
      </button>';

                echo '<button
        class="btn btn-outline-primary btn-role-edit"
        data-role=\'' . htmlspecialchars(json_encode($node, JSON_UNESCAPED_UNICODE), ENT_QUOTES) . '\'>
        ویرایش
      </button>';

                if (($node['role_slug'] ?? '') !== 'super-admin') {
                    echo '<button
            class="btn btn-outline-danger btn-role-delete"
            data-role-id="' . $node['id'] . '"
            data-role-name="' . htmlspecialchars($node['role_name']) . '">
            حذف
          </button>';
                }
                echo '</div>';

                echo '</div>';

                if (!empty($node['children'])) {

                    renderRoleTree($node['children']);
                }

                echo '</li>';
            }

            echo '</ul>';
        }




        $NAV = "مدیریت نقش‌ها و دسترسی‌ها";
        include BASE_PATH . '/app/views/users/roles-management.php';
    }


    private const ACTIONS = [

        // Roles
        'roles_store' => [
            'method' => 'createRole',
            'permission' => 'manage_roles',
        ],
        'roles_update' => [
            'method' => 'updateRole',
            'permission' => 'manage_roles',
        ],
        'roles_delete' => [
            'method' => 'deleteRole',
            'permission' => 'manage_roles',
        ],

        // Permissions
        'permissions_store' => [
            'method' => 'createPermission',
            'permission' => 'manage_permissions',
        ],
        'permissions_update' => [
            'method' => 'updatePermission',
            'permission' => 'manage_permissions',
        ],
        'permissions_delete' => [
            'method' => 'deletePermission',
            'permission' => 'manage_permissions',
        ],

        // Role Permissions
        'update_permissions_access' => [
            'method' => 'updatePermissionsAccess',
            'permission' => 'apply_permissions',
        ],

        // Details
        'get_role_details' => [
            'method' => 'getRoleDetails',
            'permission' => 'manage_roles',
        ],
        'get_user_access_details' => [
            'method' => 'getUserAccessDetails',
            'permission' => 'apply_permissions',
        ],
        'update_user_permissions' => [
            'method' => 'updateUserPermissions',
            'permission' => 'apply_permissions',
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

        if (str_starts_with($operation, 'permissions_') && !$this->hasFullSystemAccess(current_user())) {
            json_response(['success' => false, 'message' => 'مدیریت فهرست سراسری دسترسی‌ها فقط در اختیار مدیر سیستم است.'], 403);
        }

        if (!method_exists($this, $method)) {
            throw new RuntimeException("Undefined action method: {$method}");
        }

        $this->requireAjaxPermission($permission);

        $this->{$method}();
    }


    private function createRole(): void
    {
        $roleName = $this->postString('role_name', true);
        $roleSlug = $this->postString('role_slug', true);

        if ($roleSlug === self::ROOT_ROLE_SLUG) {
            json_response(['success' => false, 'message' => 'نقش ریشه مدیر سیستم از قبل باید به‌صورت یکتا وجود داشته باشد؛ نقش ریشه دوم ایجاد نمی‌شود.'], 409);
        }

        $duplicate = fetch_one("SELECT id FROM roles WHERE role_slug = ?", [$roleSlug]);
        if ($duplicate) {
            json_response(['success' => false, 'message' => 'این اسلاگ قبلاً ثبت شده است.'], 409);
        }

        $root = $this->getRootRole();
        if (!$root) {
            json_response(['success' => false, 'message' => 'نقش ریشه با اسلاگ super-admin در دیتابیس پیدا نشد. ابتدا ساختار نقش ریشه را اصلاح کنید.'], 409);
        }

        $unitId = (isset($_POST['unit_id']) && $_POST['unit_id'] !== '') ? $this->postInt('unit_id') : null;
        $actor = current_user();
        $defaultParentId = $this->hasFullSystemAccess($actor) ? (int)$root['id'] : (int)$actor['role_id'];
        $parentRoleId = (isset($_POST['parent_role_id']) && $_POST['parent_role_id'] !== '')
            ? $this->postInt('parent_role_id')
            : $defaultParentId;

        $this->assertRoleParentAndUnit($parentRoleId, $unitId);

        $newData = [
            'role_name' => $roleName,
            'role_slug' => $roleSlug,
            'unit_id' => $unitId,
            'parent_role_id' => $parentRoleId,
        ];

        $result = execute_query(
            "INSERT INTO roles (role_name, role_slug, unit_id, parent_role_id) VALUES (?, ?, ?, ?)",
            [$roleName, $roleSlug, $unitId, $parentRoleId],
            true
        );

        if (!$result || empty($result['success'])) {
            LogService::create('roles', 0, 'خطا در ایجاد نقش', $newData, 'fail');
            json_response(['success' => false, 'message' => 'خطا در ایجاد نقش.'], 500);
        }

        LogService::create('roles', $result['last_id'], 'ایجاد نقش', $newData);
        json_response(['success' => true, 'message' => 'نقش با موفقیت ایجاد شد.']);
    }

    private function updateRole(): void
    {
        $id = $this->postInt('id');
        $oldData = fetch_one("SELECT * FROM roles WHERE id = ?", [$id]);
        if (!$oldData) {
            json_response(['success' => false, 'message' => 'نقش موردنظر یافت نشد.'], 404);
        }

        $this->assertRoleInScope($id);
        $isRootRole = ($oldData['role_slug'] ?? '') === self::ROOT_ROLE_SLUG;

        $roleName = $this->postString('role_name', true);
        $roleSlug = $this->postString('role_slug', true);

        if ($isRootRole) {
            // نقش ریشه به واحد مدیریت سیستم تعلق دارد؛ زیرنقش‌ها می‌توانند
            // واحد مستقل خود را هنگام ایجاد زیرنقش از همین ریشه انتخاب کنند.
            $roleName = 'مدیر سیستم';
            $roleSlug = self::ROOT_ROLE_SLUG;
            $unitId = 1;
            $parentRoleId = null;
        } else {
            if ($roleSlug === self::ROOT_ROLE_SLUG) {
                $this->assertCanCreateSuperAdmin();
                json_response(['success' => false, 'message' => 'تبدیل یک نقش عادی به نقش ریشه از این فرم مجاز نیست.'], 422);
            }

            $duplicate = fetch_one("SELECT id FROM roles WHERE role_slug = ? AND id <> ?", [$roleSlug, $id]);
            if ($duplicate) {
                json_response(['success' => false, 'message' => 'این اسلاگ قبلاً ثبت شده است.'], 409);
            }

            $unitId = (isset($_POST['unit_id']) && $_POST['unit_id'] !== '') ? $this->postInt('unit_id') : null;
            $root = $this->getRootRole();
            if (!$root) {
                json_response(['success' => false, 'message' => 'نقش ریشه مدیر سیستم پیدا نشد.'], 409);
            }
            $actor = current_user();
            $defaultParentId = $this->hasFullSystemAccess($actor) ? (int)$root['id'] : (int)$actor['role_id'];
            $parentRoleId = (isset($_POST['parent_role_id']) && $_POST['parent_role_id'] !== '')
                ? $this->postInt('parent_role_id')
                : $defaultParentId;

            $this->assertRoleParentAndUnit($parentRoleId, $unitId, $id);

            // تغییر واحد یک شاخه دارای زیرنقش، ساختار سلسله‌مراتبی را ناسازگار می‌کند.
            $hasChildren = fetch_one("SELECT id FROM roles WHERE parent_role_id = ? LIMIT 1", [$id]);
            if ($hasChildren && (int)$oldData['unit_id'] !== (int)$unitId) {
                json_response(['success' => false, 'message' => 'برای تغییر واحد، ابتدا زیرنقش‌های این شاخه را منتقل کنید.'], 422);
            }
        }

        $newData = [
            'role_name' => $roleName,
            'role_slug' => $roleSlug,
            'unit_id' => $unitId,
            'parent_role_id' => $parentRoleId,
        ];

        try {
            $result = execute_query(
                "UPDATE roles SET role_name = ?, role_slug = ?, unit_id = ?, parent_role_id = ? WHERE id = ?",
                [$roleName, $roleSlug, $unitId, $parentRoleId, $id]
            );
            if (!$result) {
                LogService::update('roles', $id, 'خطا در بروزرسانی نقش', $oldData, $newData, 'fail');
                json_response(['success' => false, 'message' => 'خطا در بروزرسانی نقش.'], 500);
            }

            LogService::update('roles', $id, 'بروزرسانی نقش', $oldData, $newData);
            json_response(['success' => true, 'message' => 'نقش با موفقیت بروزرسانی شد.']);
        } catch (Throwable $e) {
            LogService::exception('update', 'roles', $id, $e);
            json_response(['success' => false, 'message' => 'خطا در بروزرسانی نقش.'], 500);
        }
    }

    private function deleteRole(): void
    {
        $id = $this->postInt('id');

        $oldData = fetch_one(
            "
        SELECT *
        FROM roles
        WHERE id = ?
        ",
            [$id]
        );

        if (!$oldData) {
            json_response(['success' => false, 'message' => 'نقش موردنظر یافت نشد.'], 404);
        }
        if (($oldData['role_slug'] ?? '') === self::ROOT_ROLE_SLUG) {
            json_response(['success' => false, 'message' => 'نقش ریشه مدیر سیستم قابل حذف نیست.'], 403);
        }
        $this->assertRoleInScope($id);

        $hasChildren = fetch_one(
            "
        SELECT id
        FROM roles
        WHERE parent_role_id = ?
        LIMIT 1
        ",
            [$id]
        );

        if ($hasChildren) {

            LogService::delete(
                'roles',
                $id,
                'خطا در حذف نقش (دارای زیرمجموعه)',
                $oldData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'این نقش دارای زیرمجموعه است. ابتدا نقش‌های زیرمجموعه را منتقل یا حذف کنید.'
            ], 422);
        }

        $hasUsers = fetch_one(
            "
        SELECT id
        FROM users
        WHERE role_id = ?
        LIMIT 1
        ",
            [$id]
        );

        if ($hasUsers) {

            LogService::delete(
                'roles',
                $id,
                'خطا در حذف نقش (دارای کاربر)',
                $oldData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'کاربر به این نقش تخصیص داده شده است.'
            ], 422);
        }

        try {

            $result = execute_query(
                "
            DELETE
            FROM roles
            WHERE id = ?
            ",
                [$id]
            );

            if (!$result) {

                LogService::delete(
                    'roles',
                    $id,
                    'خطا در حذف نقش',
                    $oldData,
                    'fail'
                );

                json_response([
                    'success' => false,
                    'message' => 'خطا در حذف نقش.'
                ], 500);
            }

            LogService::delete(
                'roles',
                $id,
                'حذف نقش',
                $oldData
            );

            json_response([
                'success' => true,
                'message' => 'نقش با موفقیت حذف شد.'
            ]);
        } catch (Throwable $e) {

            LogService::exception(
                'delete',
                'roles',
                $id,
                $e
            );

            json_response([
                'success' => false,
                'message' => 'خطا در حذف نقش.'
            ], 500);
        }
    }
    private function createPermission(): void
    {
        $permissionName = $this->postString('permissions_name', true);
        $permissionSlug = $this->postString('permissions_slug', true);
        $permissionModule = $this->postString('permissions_module');

        if (in_array($permissionSlug, [self::SUPER_ADMIN_PERMISSION, self::FULL_SYSTEM_PERMISSION], true)) {
            json_response(['success' => false, 'message' => 'شناسه این مجوز سیستمی رزرو شده و از این بخش قابل ایجاد نیست.'], 403);
        }

        $duplicate = fetch_one(
            "
        SELECT id
        FROM permissions
        WHERE permissions_slug = ?
        LIMIT 1
        ",
            [$permissionSlug]
        );

        if ($duplicate) {

            json_response([
                'success' => false,
                'message' => 'این Slug قبلاً ثبت شده است.'
            ], 409);
        }

        $newData = [
            'permissions_name'   => $permissionName,
            'permissions_slug'   => $permissionSlug,
            'permissions_module' => $permissionModule,
        ];

        $result = execute_query(
            "
        INSERT INTO permissions
        (
            permissions_name,
            permissions_slug,
            permissions_module
        )
        VALUES
        (
            ?, ?, ?
        )
        ",
            [
                $permissionName,
                $permissionSlug,
                $permissionModule,
            ],
            true
        );

        if (!$result || empty($result['success'])) {

            LogService::create(
                'permissions',
                0,
                'خطا در ایجاد دسترسی',
                $newData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'خطا در ایجاد دسترسی.'
            ], 500);
        }

        LogService::create(
            'permissions',
            $result['last_id'],
            'ایجاد دسترسی',
            $newData
        );

        json_response([
            'success' => true,
            'message' => 'دسترسی با موفقیت ایجاد شد.'
        ]);
    }
    private function updatePermission(): void
    {
        $id = $this->postInt('id');

        $permissionName = $this->postString('permissions_name', true);
        $permissionSlug = $this->postString('permissions_slug', true);
        $permissionModule = $this->postString('permissions_module');

        $oldData = fetch_one(
            "
        SELECT *
        FROM permissions
        WHERE id = ?
        LIMIT 1
        ",
            [$id]
        );

        if (!$oldData) {

            json_response([
                'success' => false,
                'message' => 'دسترسی موردنظر یافت نشد.'
            ], 404);
        }

        if (
            in_array(($oldData['permissions_slug'] ?? ''), [self::SUPER_ADMIN_PERMISSION, self::FULL_SYSTEM_PERMISSION], true)
            || in_array($permissionSlug, [self::SUPER_ADMIN_PERMISSION, self::FULL_SYSTEM_PERMISSION], true)
        ) {
            json_response(['success' => false, 'message' => 'شناسه مجوزهای سیستمی قابل تغییر یا جایگزینی نیست.'], 403);
        }

        $duplicate = fetch_one(
            "
        SELECT id
        FROM permissions
        WHERE permissions_slug = ?
          AND id <> ?
        LIMIT 1
        ",
            [
                $permissionSlug,
                $id
            ]
        );

        if ($duplicate) {

            LogService::update(
                'permissions',
                $id,
                'خطا در بروزرسانی دسترسی (Slug تکراری)',
                $oldData,
                [
                    'permissions_name'   => $permissionName,
                    'permissions_slug'   => $permissionSlug,
                    'permissions_module' => $permissionModule,
                ],
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'این Slug قبلاً ثبت شده است.'
            ], 409);
        }

        $newData = [
            'permissions_name'   => $permissionName,
            'permissions_slug'   => $permissionSlug,
            'permissions_module' => $permissionModule,
        ];

        try {

            $result = execute_query(
                "
            UPDATE permissions
            SET
                permissions_name = ?,
                permissions_slug = ?,
                permissions_module = ?
            WHERE id = ?
            ",
                [
                    $permissionName,
                    $permissionSlug,
                    $permissionModule,
                    $id
                ]
            );

            if (!$result) {

                LogService::update(
                    'permissions',
                    $id,
                    'خطا در بروزرسانی دسترسی',
                    $oldData,
                    $newData,
                    'fail'
                );

                json_response([
                    'success' => false,
                    'message' => 'خطا در بروزرسانی دسترسی.'
                ], 500);
            }

            LogService::update(
                'permissions',
                $id,
                'بروزرسانی دسترسی',
                $oldData,
                $newData
            );

            json_response([
                'success' => true,
                'message' => 'دسترسی با موفقیت بروزرسانی شد.'
            ]);
        } catch (Throwable $e) {

            LogService::exception(
                'update',
                'permissions',
                $id,
                $e
            );

            json_response([
                'success' => false,
                'message' => 'خطا در بروزرسانی دسترسی.'
            ], 500);
        }
    }
    private function deletePermission(): void
    {
        $id = $this->postInt('id');

        $oldData = fetch_one(
            "
        SELECT *
        FROM permissions
        WHERE id = ?
        LIMIT 1
        ",
            [$id]
        );

        if (!$oldData) {

            json_response([
                'success' => false,
                'message' => 'دسترسی موردنظر یافت نشد.'
            ], 404);
        }

        if (in_array(($oldData['permissions_slug'] ?? ''), [self::SUPER_ADMIN_PERMISSION, self::FULL_SYSTEM_PERMISSION], true)) {
            json_response(['success' => false, 'message' => 'مجوزهای سیستمی قابل حذف نیستند.'], 403);
        }

        $used = fetch_one(
            "
        SELECT role_id
        FROM role_permissions
        WHERE permission_id = ?
        LIMIT 1
        ",
            [$id]
        );

        if ($used) {

            LogService::delete(
                'permissions',
                $id,
                'خطا در حذف دسترسی (اختصاص یافته به نقش)',
                $oldData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'این دسترسی به یک یا چند نقش اختصاص داده شده و قابل حذف نیست.'
            ], 422);
        }

        try {

            $result = execute_query(
                "
            DELETE
            FROM permissions
            WHERE id = ?
            ",
                [$id]
            );

            if (!$result) {

                LogService::delete(
                    'permissions',
                    $id,
                    'خطا در حذف دسترسی',
                    $oldData,
                    'fail'
                );

                json_response([
                    'success' => false,
                    'message' => 'خطا در حذف دسترسی.'
                ], 500);
            }

            LogService::delete(
                'permissions',
                $id,
                'حذف دسترسی',
                $oldData
            );

            json_response([
                'success' => true,
                'message' => 'دسترسی با موفقیت حذف شد.'
            ]);
        } catch (Throwable $e) {

            LogService::exception(
                'delete',
                'permissions',
                $id,
                $e
            );

            json_response([
                'success' => false,
                'message' => 'خطا در حذف دسترسی.'
            ], 500);
        }
    }
    private function updatePermissionsAccess(): void
    {
        $roleId = $this->postInt('role_id');
        $permissions = $_POST['permissions'] ?? [];
        if (!is_array($permissions)) {
            $permissions = [];
        }
        $permissions = array_values(array_unique(array_filter(
            array_map('intval', $permissions),
            static fn(int $id): bool => $id > 0
        )));

        $role = fetch_one("SELECT id FROM roles WHERE id = ?", [$roleId]);
        if (!$role) {
            json_response(['success' => false, 'message' => 'نقش موردنظر یافت نشد.'], 404);
        }
        $this->assertRoleInScope($roleId);

        if ($permissions) {
            $marks = implode(',', array_fill(0, count($permissions), '?'));
            $containsSpecialPermission = fetch_one(
                "SELECT id FROM permissions WHERE permissions_slug IN (?, ?) AND id IN ({$marks}) LIMIT 1",
                array_merge([self::SUPER_ADMIN_PERMISSION, self::FULL_SYSTEM_PERMISSION], $permissions)
            );
            if ($containsSpecialPermission) {
                json_response(['success' => false, 'message' => 'مجوزهای ایجاد مدیر سیستم و دسترسی کامل فقط در سطح مستقیم کاربر مدیریت می‌شوند و به نقش اختصاص داده نمی‌شوند.'], 403);
            }
        }

        $oldPermissions = fetch_all(
            "SELECT permission_id FROM role_permissions WHERE role_id = ? ORDER BY permission_id",
            [$roleId]
        );

        $validPermissions = [];
        if ($permissions) {
            $placeholders = implode(',', array_fill(0, count($permissions), '?'));
            $validPermissions = fetch_all(
                "SELECT id FROM permissions WHERE id IN ({$placeholders})",
                $permissions
            );
        }
        if (count($validPermissions) !== count($permissions)) {
            json_response(['success' => false, 'message' => 'فهرست دسترسی‌ها معتبر نیست؛ صفحه را تازه‌سازی کنید.'], 422);
        }

        global $mysqli;
        try {
            $mysqli->begin_transaction();

            $deleted = execute_query("DELETE FROM role_permissions WHERE role_id = ?", [$roleId]);
            if (empty($deleted['success'])) {
                throw new RuntimeException('Could not clear role permissions.');
            }

            foreach ($permissions as $permissionId) {
                $inserted = execute_query(
                    "INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)",
                    [$roleId, $permissionId]
                );
                if (empty($inserted['success'])) {
                    throw new RuntimeException('Could not insert role permission.');
                }
            }

            $version = execute_query(
                "UPDATE roles SET permissions_version = permissions_version + 1 WHERE id = ?",
                [$roleId]
            );
            if (empty($version['success'])) {
                throw new RuntimeException('Could not update permission version.');
            }

            $mysqli->commit();
            LogService::update(
                'role_permissions',
                $roleId,
                'بروزرسانی دسترسی‌های نقش',
                ['permissions' => array_column($oldPermissions, 'permission_id')],
                ['permissions' => $permissions]
            );
            json_response(['success' => true, 'message' => 'دسترسی‌های نقش با موفقیت ثبت شد.']);
        } catch (Throwable $e) {
            $mysqli->rollback();
            LogService::exception('update', 'role_permissions', $roleId, $e);
            json_response(['success' => false, 'message' => 'خطا در بروزرسانی دسترسی‌های نقش؛ تغییرات قبلی حفظ شد.'], 500);
        }
    }

    private function getUserAccessDetails(): void
    {
        $userId = $this->postInt('user_id');
        $user = fetch_one(
            "SELECT u.id, u.full_name, u.username, u.role_id, r.role_name
             FROM users u LEFT JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? AND u.deleted_at IS NULL",
            [$userId]
        );
        if (!$user) {
            json_response(['success' => false, 'message' => 'کاربر موردنظر یافت نشد.'], 404);
        }
        if (!$this->hasFullSystemAccess(current_user())) {
            if (empty($user['role_id'])) {
                json_response(['success' => false, 'message' => 'به اطلاعات دسترسی این کاربر دسترسی ندارید.'], 403);
            }
            $this->assertRoleInScope((int)$user['role_id'], 'به اطلاعات دسترسی این کاربر دسترسی ندارید.');
        }

        $rolePermissions = [];
        if (!empty($user['role_id'])) {
            $rolePermissions = fetch_all(
                "SELECT p.id, p.permissions_name, p.permissions_slug, p.permissions_module
                 FROM role_permissions rp
                 INNER JOIN permissions p ON p.id = rp.permission_id
                 WHERE rp.role_id = ?
                   AND p.permissions_slug NOT IN ('create_super_admin', 'full_system_access')
                 ORDER BY p.permissions_module, p.permissions_name",
                [(int)$user['role_id']]
            );
        }
        $directPermissions = fetch_all(
            "SELECT p.id, p.permissions_name, p.permissions_slug, p.permissions_module
             FROM user_permissions up
             INNER JOIN permissions p ON p.id = up.permission_id
             WHERE up.user_id = ?
               AND p.permissions_slug <> 'full_system_access'
             ORDER BY p.permissions_module, p.permissions_name",
            [$userId]
        );

        json_response([
            'success' => true,
            'user' => $user,
            'role_permissions' => $rolePermissions,
            'direct_permissions' => $directPermissions
        ]);
    }

    private function updateUserPermissions(): void
    {
        $userId = $this->postInt('user_id');
        $user = fetch_one("SELECT id, role_id FROM users WHERE id = ? AND deleted_at IS NULL", [$userId]);
        if (!$user) {
            json_response(['success' => false, 'message' => 'کاربر موردنظر یافت نشد.'], 404);
        }
        if (!$this->hasFullSystemAccess(current_user())) {
            if (empty($user['role_id'])) {
                json_response(['success' => false, 'message' => 'اجازه تغییر دسترسی این کاربر را ندارید.'], 403);
            }
            $this->assertRoleInScope((int)$user['role_id'], 'اجازه تغییر دسترسی این کاربر را ندارید.');
        }

        $permissions = $_POST['permissions'] ?? [];
        if (!is_array($permissions)) {
            json_response(['success' => false, 'message' => 'فهرست دسترسی‌ها نامعتبر است.'], 422);
        }
        $permissions = array_values(array_unique(array_filter(
            array_map('intval', $permissions),
            static fn(int $id): bool => $id > 0
        )));

        $valid = [];
        if ($permissions) {
            $placeholders = implode(',', array_fill(0, count($permissions), '?'));
            $valid = fetch_all("SELECT id FROM permissions WHERE id IN ({$placeholders})", $permissions);
        }
        if (count($valid) !== count($permissions)) {
            json_response(['success' => false, 'message' => 'یک یا چند دسترسی انتخاب‌شده معتبر نیست.'], 422);
        }

        if ($permissions) {
            $marks = implode(',', array_fill(0, count($permissions), '?'));
            $requestedFullAccess = fetch_one(
                "SELECT id FROM permissions WHERE permissions_slug = ? AND id IN ({$marks}) LIMIT 1",
                array_merge([self::FULL_SYSTEM_PERMISSION], $permissions)
            );
            if ($requestedFullAccess) {
                json_response(['success' => false, 'message' => 'مجوز دسترسی کامل فقط از طریق migration اختصاصی قابل اعطا است و از این بخش قابل ثبت یا انتقال نیست.'], 403);
            }

            $special = fetch_one(
                "SELECT id FROM permissions WHERE permissions_slug = ? AND id IN ({$marks}) LIMIT 1",
                array_merge([self::SUPER_ADMIN_PERMISSION], $permissions)
            );
            if ($special && !$this->hasDirectPermission(self::SUPER_ADMIN_PERMISSION)) {
                json_response(['success' => false, 'message' => 'فقط کاربری که مجوز مستقیم ایجاد مدیر سیستم را دارد می‌تواند این مجوز را به افراد دیگر اعطا کند.'], 403);
            }
        }

        // این انتساب هرگز از رابط کاربری حذف یا جایگزین نمی‌شود؛ فقط migration اختصاصی مجاز است.
        $fullAccessRow = fetch_one("SELECT id FROM permissions WHERE permissions_slug = ? LIMIT 1", [self::FULL_SYSTEM_PERMISSION]);
        $protectedFullAccessId = ($userId === 1 && $fullAccessRow) ? (int)$fullAccessRow['id'] : null;

        global $mysqli;
        try {
            $mysqli->begin_transaction();
            $deleted = $protectedFullAccessId
                ? execute_query("DELETE FROM user_permissions WHERE user_id = ? AND permission_id <> ?", [$userId, $protectedFullAccessId])
                : execute_query("DELETE FROM user_permissions WHERE user_id = ?", [$userId]);
            if (empty($deleted['success'])) {
                throw new RuntimeException('Could not clear direct user permissions.');
            }
            foreach ($permissions as $permissionId) {
                if ($protectedFullAccessId !== null && (int)$permissionId === $protectedFullAccessId) {
                    continue;
                }
                $inserted = execute_query(
                    "INSERT INTO user_permissions (user_id, permission_id) VALUES (?, ?)",
                    [$userId, $permissionId]
                );
                if (empty($inserted['success'])) {
                    throw new RuntimeException('Could not insert direct user permission.');
                }
            }
            $mysqli->commit();
            LogService::update(
                'user_permissions',
                $userId,
                'بروزرسانی دسترسی‌های مستقیم کاربر',
                null,
                ['user_id' => $userId, 'permissions' => $permissions]
            );
            json_response(['success' => true, 'message' => 'دسترسی‌های مستقیم کاربر ذخیره شد.']);
        } catch (Throwable $e) {
            $mysqli->rollback();
            LogService::exception('update', 'user_permissions', $userId, $e);
            json_response(['success' => false, 'message' => 'ذخیره دسترسی‌های مستقیم انجام نشد؛ اطلاعات قبلی حفظ شد.'], 500);
        }
    }

    private function getRoleDetails(): void
    {
        $roleId = $this->postInt('roleId');

        $role = fetch_one(
            "
        SELECT
            r.*,
            u.name AS unit_name,
            p.role_name AS parent_role_name
        FROM roles r

        LEFT JOIN units u
            ON u.id = r.unit_id

        LEFT JOIN roles p
            ON p.id = r.parent_role_id

        WHERE r.id = ?
        ",
            [$roleId]
        );

        if (!$role) {
            json_response(['success' => false, 'message' => 'نقش یافت نشد.'], 404);
        }
        $this->assertRoleInScope((int)$roleId);

        /*
    |--------------------------------------------------------------------------
    | Users
    |--------------------------------------------------------------------------
    */

        $role['users'] = fetch_all(
            "
        SELECT
            id,
            full_name,
            username
        FROM users
        WHERE role_id = ?
          AND deleted_at IS NULL
        ORDER BY full_name
        ",
            [$roleId]
        );

        /*
    |--------------------------------------------------------------------------
    | Children
    |--------------------------------------------------------------------------
    */

        $role['children'] = fetch_all(
            "
        SELECT
            id,
            role_name,
            role_slug
        FROM roles
        WHERE parent_role_id = ?
        ORDER BY role_name
        ",
            [$roleId]
        );

        /*
    |--------------------------------------------------------------------------
    | Permissions
    |--------------------------------------------------------------------------
    */

        $role['permissions'] = fetch_all(
            "
        SELECT
            p.id,
            p.permissions_name,
            p.permissions_slug,
            p.permissions_module
        FROM role_permissions rp

        INNER JOIN permissions p
            ON p.id = rp.permission_id

        WHERE rp.role_id = ?

        ORDER BY
            p.permissions_module,
            p.permissions_name
        ",
            [$roleId]
        );

        json_response([
            'success' => true,
            'role' => $role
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
}
