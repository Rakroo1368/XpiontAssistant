<?php
require_once BASE_PATH . '/app/views/includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/pages/roles-management.css" />


<?php if (can('manage_roles')): ?>
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="fw-semibold">لیست نقش‌ها</div>
                <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#roleModal" data-mode="create">
                    <i class="bi bi-plus-lg"></i> افزودن نقش
                </button>
            </div>

            <div class="card-body p-0">
                <div class="mb-3">

                    <input type="text" id="rolesSearch" class="form-control" placeholder="جستجوی نقش ...">

                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="rolesTable">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 80px;">#</th>
                                <th>نام نقش</th>
                                <th>نقش والد</th>
                                <th>واحد</th>
                                <th>Slug</th>
                                <th style="width: 220px;" class="text-end">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($rolesRows)): ?>
                                <?php foreach ($rolesRows as $index => $role): ?>
                                    <?php
                                    $id = (int)$role['id'];
                                    $name = $role['role_name'] ?? '';
                                    $parent_id = $role['parent_role_id'] ?? '';
                                    $unit_name = $role['unit_name'] ?? '';
                                    $unit_id = $role['unit_id'] ?? '';
                                    $parent_name = $role['parent_role_name'] ?? '';
                                    $slug = $role['role_slug'] ?? '';

                                    $roleJson = htmlspecialchars(json_encode([
                                        'id'             => $id,
                                        'role_name'      => $name,
                                        'role_slug'      => $slug,
                                        'unit_id'        => $unit_id,
                                        'parent_role_id' => $parent_id,
                                    ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <tr data-row>
                                        <td class="text-muted"><?= $index + 1 ?></td>
                                        <td data-name><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td data-name><?= htmlspecialchars($parent_name, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td data-name><?= htmlspecialchars($unit_name, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal"
                                                    data-bs-target="#roleModal" data-mode="edit" data-role='<?= $roleJson ?>'>
                                                    ویرایش
                                                </button>
                                                <?php if ($slug !== 'super-admin'): ?>
                                                    <button type="button" class="btn btn-outline-danger" data-action="delete"
                                                        data-id="<?= $id ?>"
                                                        data-name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>">
                                                        حذف
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">هیچ نقشی ثبت نشده است.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div id="rolesPagination" class="mt-3"></div>

            </div>
        </div>
    </div>


    <!-- Hidden action form -->
    <form id="roleActionForm" method="post" action="">
        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="id" id="actionRoleId" value="">
    </form>

    <!-- Create/Edit Modal -->
    <div class="modal fade" id="roleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content" style="direction: rtl;">
                <div
                    class="modal-header bg-danger text-white d-flex justify-content-between align-items-center flex-row-reverse">
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    <h5 class="modal-title" id="roleModalTitle"><i class="fas fa-plus-circle me-2"></i>ایجاد نقش</h5>
                </div>
                <form id="roleForm" method="post" action="">
                    <div class="modal-body">
                        <input type="hidden" name="_csrf_token"
                            value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="id" id="roleId" value="">
                        <div class="mb-3">
                            <label for="roleName" class="form-label">نام نقش</label>
                            <input type="text" class="form-control" id="roleName" name="role_name" required maxlength="100">
                        </div>
                        <div class="mb-3">
                            <label for="roleSlug" class="form-label">Slug</label>
                            <input type="text" class="form-control" id="roleSlug" name="role_slug" required maxlength="100">
                        </div>
                        <div class="mb-3">

                            <label class="form-label">

                                واحد

                            </label>

                            <select class="form-select" id="unitId" name="unit_id">

                                <option value="">
                                    بدون واحد
                                </option>

                                <?php foreach ($units as $unit): ?>

                                    <option value="<?= $unit['id'] ?>">

                                        <?= htmlspecialchars(
                                            $unit['name']
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">

                                نقش والد

                            </label>

                            <select class="form-select" id="parentId" name="parent_role_id">

                                <option value="">
                                    بدون والد
                                </option>

                                <?php foreach ($rolesRows as $parent): ?>
                                    <option value="<?= $parent['id'] ?>">

                                        <?= htmlspecialchars(
                                            $parent['role_name']
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>
                            <p>در صورتیکه مدیر واحد است خالی بگذارید</p>
                        </div>


                    </div>
                    <div class="modal-footer d-flex justify-content-start">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button>
                        <button type="submit" class="btn btn-primary" id="roleSubmitBtn">ذخیره</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php endif; ?>


<?php if ($canManagePermissionCatalog): ?>

    <div class="row">

        <div class="col-12">

            <div class="card">

                <div class="card-header d-flex justify-content-between align-items-center">

                    <h5 class="mb-0">مدیریت دسترسی‌ها</h5>

                    <?php if ($canManagePermissionCatalog): ?>
                        <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#permissionModal"
                            data-mode="create">

                            <i class="bi bi-plus-lg"></i>
                            افزودن دسترسی

                        </button>
                    <?php endif; ?>

                </div>

                <div class="card-body p-0">
                    <div class="mb-3">

                        <input type="text" id="permissionsSearch" class="form-control" placeholder="جستجوی دسترسی ...">

                    </div>
                    <div class="table-responsive">

                        <table class="table table-hover align-middle mb-0" id="permissionsTable">

                            <thead class="table-light">

                                <tr>
                                    <th width="70">#</th>
                                    <th>عنوان دسترسی</th>
                                    <th>Slug</th>
                                    <th>ماژول</th>
                                    <th width="200" class="text-end">عملیات</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php if (!empty($permissionsRows)): ?>

                                    <?php foreach ($permissionsRows as $index => $row): ?>

                                        <?php
                                        $json = htmlspecialchars(
                                            json_encode($row, JSON_UNESCAPED_UNICODE),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );
                                        ?>

                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= htmlspecialchars($row['permissions_name']) ?></td>
                                            <td><code><?= htmlspecialchars($row['permissions_slug']) ?></code></td>
                                            <td><?= htmlspecialchars($row['permissions_module']) ?></td>
                                            <td class="text-end">
                                                <div class="btn-group btn-group-sm">
                                                    <?php $isProtectedSystemPermission = in_array(($row['permissions_slug'] ?? ''), ['create_super_admin', 'full_system_access'], true); ?>
                                                    <?php if ($canManagePermissionCatalog && !$isProtectedSystemPermission): ?>
                                                        <button class="btn btn-outline-primary" data-bs-toggle="modal"
                                                            data-bs-target="#permissionModal" data-mode="edit"
                                                            data-permission='<?= $json ?>'>
                                                            ویرایش
                                                        </button>
                                                        <button class="btn btn-outline-danger" data-action="delete"
                                                            data-id="<?= $row['id'] ?>"
                                                            data-name="<?= htmlspecialchars($row['permissions_name']) ?>">
                                                            حذف
                                                        </button>
                                                    <?php elseif ($isProtectedSystemPermission): ?>
                                                        <span class="badge bg-secondary">مجوز سیستمی ثابت</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">
                                            هیچ دسترسی ثبت نشده است
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>
                    <div id="permissionsPagination" class="mt-3"></div>

                </div>

            </div>

        </div>

    </div>

    <form id="permissionActionForm" method="post" action="">
        <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="id" id="actionPermissionId">
    </form>

    <div class="modal fade" id="permissionModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="permissionModalTitle">ایجاد دسترسی</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <form id="permissionForm" method="post">
                    <div class="modal-body">

                        <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" id="permissionId" name="id">

                        <div class="mb-3">
                            <label class="form-label">عنوان دسترسی</label>
                            <input type="text" class="form-control" id="permissionName" name="permissions_name" required
                                maxlength="255">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Slug</label>
                            <input type="text" class="form-control" id="permissionSlug" name="permissions_slug" required
                                maxlength="255">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">ماژول</label>
                            <input type="text" class="form-control" id="permissionModule" name="permissions_module"
                                maxlength="100">
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button>
                        <button type="submit" class="btn btn-primary" id="permissionSubmitBtn">ذخیره</button>
                    </div>
                </form>

            </div>
        </div>
    </div>


<?php endif; ?>

<?php if (can('apply_permissions')): ?>


    <div class="row">

        <div class="col-12">
            <div class="card">

                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0">تخصیص دسترسی‌ها به نقش‌ها</h5>

                    <!-- 🔍 Search -->
                    <input type="text" id="permSearch" class="form-control" style="max-width:250px"
                        placeholder="جستجوی دسترسی...">
                </div>

                <div class="card-body">
                    <form id="rolePermissionsForm" method="post" action="/role/updatePermissionsAccess">
                        <div class="row g-3 align-items-end mb-4">
                            <div class="col-12 col-lg-5">
                                <label class="form-label" for="roleSelect">انتخاب نقش</label>
                                <select class="form-select" name="role_id" id="roleSelect" required>
                                    <option value="">-- انتخاب نقش --</option>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?= (int)$role['id'] ?>">
                                            <?= htmlspecialchars($role['role_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div id="rolePermissionInfo"
                            class="alert alert-light border d-flex flex-wrap justify-content-between gap-2 mb-3">
                            <span>ابتدا یک نقش انتخاب کنید تا دسترسی‌های آن نمایش داده شود.</span>
                            <span id="rolePermissionSelectedCount" class="text-muted">۰ دسترسی انتخاب‌شده</span>
                        </div>

                        <div id="rolePermissionGroups" class="role-permission-list">
                            <?php
                            $modules = [];
                            foreach ($permissions as $p) {
                                $moduleName = $p['permissions_module'] ?: 'سایر';
                                $modules[$moduleName][] = $p;
                            }
                            ksort($modules);
                            ?>

                            <?php foreach ($modules as $module => $perms): ?>
                                <section class="role-permission-module" data-role-module>
                                    <div class="role-permission-module-header">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span
                                                class="fw-semibold"><?= htmlspecialchars($module, ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="badge bg-secondary"><?= count($perms) ?></span>
                                        </div>
                                        <label class="role-module-select-all">
                                            <input type="checkbox" class="form-check-input select-all-module"
                                                data-module="<?= htmlspecialchars($module, ENT_QUOTES, 'UTF-8') ?>">
                                            <span>انتخاب همه</span>
                                        </label>
                                    </div>

                                    <div class="role-permission-grid">
                                        <?php foreach ($perms as $perm): ?>
                                            <label class="role-permission-item"
                                                data-name="<?= htmlspecialchars($perm['permissions_name'], ENT_QUOTES, 'UTF-8') ?>"
                                                data-slug="<?= htmlspecialchars($perm['permissions_slug'], ENT_QUOTES, 'UTF-8') ?>"
                                                data-module="<?= htmlspecialchars($module, ENT_QUOTES, 'UTF-8') ?>">
                                                <span class="role-permission-item-text">
                                                    <span
                                                        class="fw-semibold"><?= htmlspecialchars($perm['permissions_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    <small class="text-muted"
                                                        dir="ltr"><?= htmlspecialchars($perm['permissions_slug'], ENT_QUOTES, 'UTF-8') ?></small>
                                                </span>
                                                <input type="checkbox" class="form-check-input perm-checkbox" name="permissions[]"
                                                    value="<?= (int)$perm['id'] ?>">
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </section>
                            <?php endforeach; ?>

                            <?php if (empty($modules)): ?>
                                <div class="text-center text-muted py-4">هیچ دسترسی‌ای برای تخصیص ثبت نشده است.</div>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" class="btn btn-primary" id="saveRolePermissions" disabled>
                                <i class="bi bi-save me-1"></i>
                                ذخیره دسترسی‌های نقش
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h5 class="mb-0">تخصیص دسترسی مستقیم به کاربران</h5>
            <small class="text-muted">این دسترسی‌ها مستقل از نقش کاربر ذخیره می‌شوند.</small>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <label for="directPermissionUser" class="form-label">انتخاب کاربر</label>
                <select class="form-select" id="directPermissionUser">
                    <option value="">-- انتخاب کاربر --</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= (int)$user['id'] ?>"><?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div id="directPermissionUserInfo" class="alert alert-light border d-none mb-3"></div>
            <input type="text" id="directPermissionSearch" class="form-control mb-3" placeholder="جستجوی دسترسی...">
            <div id="directPermissionList" class="direct-permission-list">
                <div class="text-muted text-center py-4">ابتدا یک کاربر انتخاب کنید.</div>
            </div>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                <small class="text-muted">برچسب «از نقش» مجوزهای ارث‌رسیده را نشان می‌دهد؛ تیک‌ها فقط مجوزهای مستقیم را
                    کنترل می‌کنند.</small>
                <button type="button" class="btn btn-primary" id="saveDirectPermissions" disabled>ذخیره دسترسی‌های
                    مستقیم</button>
            </div>
        </div>
    </div>

<?php endif; ?>







<?php

?>
<?php if (can('manage_roles')): ?>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <h2><?= $totalRoles ?></h2>
                    <div class="text-muted">
                        تعداد نقش‌ها
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <h2><?= $totalUsers ?></h2>
                    <div class="text-muted">
                        تعداد کاربران
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <h2><?= $permissionsCount ?></h2>
                    <div class="text-muted">
                        تعداد دسترسی‌ها
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="card shadow-sm">

        <div class="card-header bg-danger text-white">

            <div class="d-flex justify-content-between align-items-center">

                <h5 class="mb-0">
                    ساختار سازمانی نقش‌ها
                </h5>

            </div>

        </div>

        <div class="card">
            <div class="card-header">
                ...
            </div>

            <div class="card-body">

                <div class="role-tree-scroll">

                    <?php renderRoleTree($tree); ?>

                </div>

            </div>
        </div>

    </div>

    <!-- //-------------------مودال ها  -->
    <!-- // 1- مودال جزئیات نقش -->
    <div class="modal fade" id="roleDetailsModal" tabindex="-1">

        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">

            <div class="modal-content">

                <div class="modal-header bg-info text-white">

                    <h5 class="modal-title">
                        جزئیات نقش
                    </h5>

                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <div id="roleDetailsLoader" class="text-center py-5">

                        <div class="spinner-border text-info"></div>

                        <div class="mt-3">
                            در حال دریافت اطلاعات...
                        </div>

                    </div>

                    <div id="roleDetailsBody" class="d-none">

                        <div class="row g-3">

                            <div class="col-md-6">

                                <div class="card">

                                    <div class="card-body">

                                        <div class="fw-bold">
                                            نام نقش
                                        </div>

                                        <div id="detailRoleName"></div>

                                    </div>

                                </div>

                            </div>

                            <div class="col-md-6">

                                <div class="card">

                                    <div class="card-body">

                                        <div class="fw-bold">
                                            شناسه سیستمی
                                        </div>

                                        <div id="detailRoleSlug"></div>

                                    </div>

                                </div>

                            </div>

                            <div class="col-md-6">

                                <div class="card">

                                    <div class="card-body">

                                        <div class="fw-bold">
                                            نقش والد
                                        </div>

                                        <div id="detailParentRole"></div>

                                    </div>

                                </div>

                            </div>

                            <div class="col-md-6">

                                <div class="card">

                                    <div class="card-body">

                                        <div class="fw-bold">
                                            تعداد کاربران
                                        </div>

                                        <div id="detailUsersCount"></div>

                                    </div>

                                </div>

                            </div>

                        </div>

                        <hr>

                        <h6>
                            کاربران نقش
                        </h6>

                        <div id="roleUsersContainer"></div>

                        <hr>

                        <h6>
                            زیرنقش ها
                        </h6>

                        <div id="roleChildrenContainer"></div>

                        <hr>

                        <h6>
                            دسترسی ها
                        </h6>

                        <div id="rolePermissionsContainer"></div>

                    </div>

                </div>

            </div>

        </div>

    </div>
    <div class="modal fade" id="treeRoleModal" tabindex="-1">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form id="treeRoleForm" method="post">

                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">

                    <input type="hidden" name="id" id="treeRoleId">

                    <input type="hidden" name="parent_role_id" id="treeParentRoleId">

                    <div class="modal-header bg-primary text-white">

                        <h5 class="modal-title" id="treeRoleModalTitle">
                            ایجاد زیر نقش
                        </h5>

                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal">
                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="alert alert-info py-2">

                            نقش والد:
                            <strong id="treeParentRoleName">
                                -
                            </strong>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">
                                نام نقش
                            </label>

                            <input type="text" class="form-control" id="treeRoleName" name="role_name" required>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">
                                Slug
                            </label>

                            <input type="text" class="form-control" id="treeRoleSlug" name="role_slug" required>

                        </div>
                        <div class="mb-3 d-none" id="unitWrapper">

                            <label class="form-label">
                                واحد
                            </label>

                            <select class="form-select" id="treeUnitId" name="unit_id">

                                <option value="">
                                    انتخاب واحد
                                </option>

                                <?php foreach ($units as $unit): ?>

                                    <option value="<?= $unit['id'] ?>">
                                        <?= htmlspecialchars($unit['name']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                            انصراف
                        </button>

                        <button type="submit" class="btn btn-primary" id="treeRoleSubmitBtn">
                            ذخیره
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>
<?php endif; ?>

<?php
require_once BASE_PATH . '/app/views/includes/footer.php';
?>
<script>
    window.AppData = {
        defaultParentRoleId: <?= (int)$defaultParentRoleId ?>,
        defaultParentRoleName: <?= json_encode($defaultParentRoleName, JSON_UNESCAPED_UNICODE) ?>,

        allRoles: <?= json_encode(
                        array_map(function ($role) {
                            return [
                                'id' => (int)$role['id'],
                                'role_name' => $role['role_name'],
                                'role_slug' => $role['role_slug'],
                                'unit_id' => $role['unit_id'] === null ? null : (int)$role['unit_id'],
                                'parent_role_id' => $role['parent_role_id'] === null ? null : (int)$role['parent_role_id']
                            ];
                        }, $parentRolesRows),
                        JSON_UNESCAPED_UNICODE
                    ); ?>,

        rolePermMap: <?= json_encode(
                            $rolePermMap,
                            JSON_UNESCAPED_UNICODE
                        ); ?>,

        treeRoles: <?= json_encode(array_values($indexed), JSON_UNESCAPED_UNICODE); ?>,
        permissions: <?= json_encode(array_map(static function ($permission) {
                            return [
                                'id' => (int)$permission['id'],
                                'name' => $permission['permissions_name'],
                                'slug' => $permission['permissions_slug'],
                                'module' => $permission['permissions_module'] ?: 'سایر'
                            ];
                        }, $directPermissions), JSON_UNESCAPED_UNICODE); ?>

    };
</script>
<script src="<?= BASE_URL ?>build/js/ClientTable.js"></script>

<script src="<?= BASE_URL ?>build/js/pages/roles-management.js"></script>