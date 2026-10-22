<?php
require_once BASE_PATH . '/app/views/includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/pages/users-management.css" />


<?php if (can('view_units')): ?>
    <div class="card">

        <div class="card-header d-flex justify-content-between">

            <div>

                مدیریت واحدها

            </div>

            <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#unitModal" data-mode="create">

                افزودن واحد

            </button>

        </div>

        <div class="card-body p-0">
            <div class="mb-3">

                <input type="text" id="unitsSearch" class="form-control" placeholder="جستجوی واحد ...">

            </div>
            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0" id="unitsTable">

                    <thead>

                        <tr>

                            <th>#</th>
                            <th>نام</th>

                            <th>وضعیت</th>
                            <th class="text-end">عملیات</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($unitsRows as $index => $unit): ?>

                            <?php

                            $unitJson =
                                htmlspecialchars(
                                    json_encode([
                                        'id' => $unit['id'],
                                        'name' => $unit['name'],

                                        'is_active' => $unit['is_active']
                                    ]),
                                    ENT_QUOTES
                                );

                            ?>

                            <tr>

                                <td>
                                    <?= $index + 1 ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($unit['name']) ?>
                                </td>

                                <td>

                                    <?php if ($unit['is_active']): ?>

                                        <span class="badge bg-success">
                                            فعال
                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-secondary">
                                            غیرفعال
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td class="text-end">

                                    <div class="btn-group btn-group-sm">

                                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
                                            data-bs-target="#unitModal" data-mode="edit" data-unit='<?= $unitJson ?>'>

                                            ویرایش

                                        </button>


                                        <button type="button" class="btn btn-outline-danger" data-action="delete"
                                            data-id="<?= $unit['id'] ?>" data-name="<?= htmlspecialchars($unit['name']) ?>">

                                            حذف

                                        </button>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>
            <div id="unitsPagination" class="mt-3"></div>
        </div>

    </div>

    <form id="unitActionForm" method="post">

        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

        <input type="hidden" id="actionUnitId" name="id">

    </form>
    <div class="modal fade" id="unitModal">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form id="unitForm" method="post">

                    <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

                    <div class="modal-header">

                        <h5 id="unitModalTitle">

                            ایجاد واحد

                        </h5>

                    </div>

                    <div class="modal-body">

                        <input type="hidden" id="unitId" name="id">

                        <div class="mb-3">

                            <label class="form-label">

                                نام واحد

                            </label>

                            <input type="text" class="form-control" id="unitName" name="name" required>

                        </div>


                        <div class="form-check form-switch">

                            <input class="form-check-input" type="checkbox" id="unitStatus" name="is_active" value="1">

                            <label class="form-check-label">

                                فعال

                            </label>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">

                            انصراف

                        </button>
                        <button type="submit" class="btn btn-primary" id="unitSubmitBtn">
                            ذخیره
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php endif; ?>
<?php if (can('view_users')): ?>

    <div class="col-12">

        <div class="card">

            <div class="card-header d-flex justify-content-between align-items-center">

                <div class="fw-bold">
                    مدیریت کاربران
                </div>

                <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#userModal" data-mode="create">

                    افزودن کاربر

                </button>

            </div>

            <div class="card-body p-0">
                <div class="mb-3">

                    <input type="text" id="usersSearch" class="form-control" placeholder="جستجوی کاربر ...">

                </div>
                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0" id="usersTable">

                        <thead class="table-light">

                            <tr>

                                <th>#</th>
                                <th>نام</th>
                                <th>نام کاربری</th>
                                <th>نقش</th>
                                <th>واحد</th>
                                <th>شعبه اصلی</th>
                                <th>وضعیت</th>
                                <th class="text-end">عملیات</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($usersRows as $index => $user): ?>

                                <?php

                                $userJson = htmlspecialchars(json_encode([
                                    'id' => $user['id'],
                                    'full_name' => $user['full_name'],
                                    'username' => $user['username'],
                                    'role_id' => $user['role_id'],
                                    'unit_id' => $user['unit_id'],
                                    'branch_id' => $user['branch_id'],
                                    'status' => $user['status']
                                ], JSON_UNESCAPED_UNICODE), ENT_QUOTES);

                                ?>

                                <tr>

                                    <td><?= $index + 1 ?></td>

                                    <td>
                                        <?= htmlspecialchars($user['full_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($user['username']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($user['role_name'] ?: '-') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($user['unit_name'] ?: '-') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($user['branch_name']) ?>
                                    </td>

                                    <td>

                                        <?php if ($user['status']): ?>

                                            <span class="badge bg-success">
                                                فعال
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">
                                                غیرفعال
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td class="text-end">

                                        <div class="btn-group btn-group-sm">

                                            <button class="btn btn-outline-primary" data-bs-toggle="modal"
                                                data-bs-target="#userModal" data-mode="edit" data-user='<?= $userJson ?>'>

                                                ویرایش

                                            </button>

                                            <button class="btn btn-outline-danger" data-action="delete"
                                                data-id="<?= $user['id'] ?>">

                                                حذف

                                            </button>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>
                <div id="usersPagination" class="mt-3"></div>

            </div>

        </div>

    </div>
    <form id="userActionForm" method="post">

        <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

        <input type="hidden" id="actionUserId" name="id">

    </form>
    <div class="modal fade" id="userModal">

        <div class="modal-dialog modal-lg modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 id="userModalTitle">
                        ایجاد کاربر
                    </h5>

                    <button class="btn-close" data-bs-dismiss="modal">
                    </button>

                </div>

                <form id="userForm" method="post">

                    <div class="modal-body">

                        <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

                        <input type="hidden" id="userId" name="id">

                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    نام و نام خانوادگی
                                </label>

                                <input type="text" class="form-control" id="fullName" name="full_name" required>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    نام کاربری
                                </label>

                                <input type="text" class="form-control" id="username" name="username" required>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    رمز عبور
                                </label>

                                <input type="password" class="form-control" id="password" name="password">

                                <small class="text-muted">
                                    در ویرایش خالی بماند = بدون تغییر
                                </small>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    نقش
                                </label>

                                <select class="form-select" id="roleId" name="role_id" required>

                                    <?php foreach ($allowedRoles as $role): ?>
                                        <option value="<?= $role['id'] ?>">
                                            <?= htmlspecialchars($role['role_name']) ?>
                                        </option>
                                    <?php endforeach; ?>

                                </select>

                            </div>



                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    شعبه اصلی
                                </label>

                                <select class="form-select" id="branchId" name="user_branch_id" required>

                                    <?php foreach ($branchesRows as $branch): ?>

                                        <option value="<?= $branch['id'] ?>">
                                            <?= htmlspecialchars($branch['branch_name']) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="col-12">

                                <div class="form-check form-switch">

                                    <input class="form-check-input" type="checkbox" id="userStatus" name="status" value='1'>

                                    <label class="form-check-label">
                                        فعال
                                    </label>

                                </div>

                            </div>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">

                            انصراف

                        </button>

                        <button type="submit" class="btn btn-primary" id="userSubmitBtn">

                            ذخیره

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>




    <div class="box box-info" style="margin-bottom:10px;">

        <div class="container-fluid">

            <div class="row justify-content-center">

                <div class="col-12 ">

                    <div class="card shadow-sm border-0 rounded-4">

                        <div class="card-header bg-danger text-white rounded-top-4 py-3">

                            <div class="d-flex align-items-center justify-content-between">

                                <div>
                                    <h5 class="mb-1">
                                        تخصیص شعبه به کاربر
                                    </h5>

                                    <small class="text-white-50">
                                        در این بخش می‌توانید مشخص کنید هر کاربر به کدام شعب دسترسی داشته باشد.
                                    </small>
                                </div>

                                <div class="d-none d-md-block">
                                    <span class="badge bg-light text-primary px-3 py-2">
                                        مدیریت دسترسی کاربران
                                    </span>
                                </div>

                            </div>

                        </div>

                        <div class="card-body p-4">

                            <form id="userBranchesForm" method="post">

                                <div class="row g-4">

                                    <div class="col-12 col-md-6">

                                        <label for="user_id" class="form-label fw-semibold">
                                            کاربر
                                            <span class="text-danger">*</span>
                                        </label>

                                        <select name="user_id" id="user_id" placeholder="انتخاب کاربر..." required>


                                            <?php foreach ($usersRows as $user): ?>

                                                <option value="<?= $user['id'] ?>">
                                                    <?= htmlspecialchars($user['full_name']) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <div class="form-text">
                                            کاربری را انتخاب کنید که می‌خواهید دسترسی شعب برای آن ثبت شود.
                                        </div>

                                    </div>

                                    <div class="col-12 col-md-6">

                                        <label for="branch_ids" class="form-label fw-semibold">
                                            شعب مجاز
                                        </label>

                                        <select id="branch_ids" name="branch_ids[]" multiple placeholder="انتخاب شعب...">

                                            <?php foreach ($allowedBranches as $branch): ?>

                                                <option value="<?= $branch['id'] ?>">
                                                    <?= htmlspecialchars($branch['branch_name']) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <div class="form-text">
                                            یک یا چند شعبه را برای این کاربر انتخاب کنید.
                                        </div>

                                    </div>

                                </div>

                                <div class="alert alert-info border-0 rounded-3 mt-4 mb-0">

                                    <div class="d-flex align-items-start">

                                        <div class="me-2">
                                            <span class="badge bg-info text-dark">
                                                نکته
                                            </span>
                                        </div>

                                        <div>
                                            با استفاده از این بخش می‌توانید سطح دسترسی هر کاربر را بر اساس شعب مختلف مدیریت
                                            کنید.
                                        </div>

                                    </div>

                                </div>

                                <div class="d-flex flex-wrap gap-2 mt-4">

                                    <button type="button" class="btn btn-outline-success btn-sm" id="selectAllBranches">

                                        انتخاب همه شعب

                                    </button>

                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="clearBranches">

                                        حذف انتخاب‌ها

                                    </button>

                                </div>

                                <hr class="my-4">

                                <div class="d-flex justify-content-end gap-2">

                                    <button type="reset" class="btn btn-light border">

                                        انصراف

                                    </button>

                                    <button type="submit" class="btn btn-primary px-4">

                                        ثبت شعب

                                    </button>

                                </div>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        </div>
    </div>


  <script src="<?= BASE_URL ?>build/js/tom-select.complete.min.js"></script>  


<?php endif; ?>

<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
<!-- اسکریپت مربوط به انتخاب شعب کاربر  -->
<script src="<?= BASE_URL ?>build/js/ClientTable.js"></script>
<script src="<?= BASE_URL ?>build/js/pages/users-management.js"></script>