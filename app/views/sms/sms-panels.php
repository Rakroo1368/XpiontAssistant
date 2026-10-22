<?php
require_once BASE_PATH . '/app/views/includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/pages/sms-panels.css" />

<?php if (can('edite_sms_panel_details')): ?>
    <div class="box box-info" style="margin-bottom:10px;">
        <div class="box-header with-border">
            <i class="fa fa-folder-plus"></i>
            <h5 class="box-title">مدیریت پنل‌های پیامکی</h5>
        </div>


        <div class="col-12">


            <div class="card mt-4">

                <!-- Card Header -->
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">

                    <label class="form-label fw-semibold mb-0">
                        لیست پنل‌های پیامکی
                    </label>

                    <div class="d-flex align-items-center gap-2 flex-wrap">

                        <!-- Search -->



                    </div>
                    <!-- Add Button -->
                    <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#panelModal">

                        افزودن پنل

                    </button>
                </div>

                <!-- Card Body -->
                <div class="card-body p-0">
                    <div class="mb-3">

                        <input id="panelsSearch" type="text" class="form-control" placeholder="نام پنل...">

                    </div>
                    <div class="table-responsive">

                        <table class="table table-hover align-middle mb-0" id="panelsTable">

                            <thead class="table-light">

                                <tr>

                                    <th style="width: 80px;">
                                        #
                                    </th>

                                    <th>
                                        نام پنل
                                    </th>

                                    <th>
                                        کلاس
                                    </th>

                                    <th style="min-width: 180px;">
                                        شماره پیش‌فرض
                                    </th>

                                    <th style="width: 120px;">
                                        وضعیت
                                    </th>

                                    <th style="width: 220px;">
                                        عملیات
                                    </th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php

                                $i = 1;
                                $numbersByPanel = [];

                                foreach ($numbers as $n) {
                                    $numbersByPanel[$n['panel_id']][] = $n;
                                }

                                foreach ($panels as $panel):

                                ?>

                                    <tr>

                                        <td class="text-muted">
                                            <?= $i++ ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($panel['panel_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($panel['class_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>

                                        <td>

                                            <div class="fw-bold text-success mb-2">

                                                <?= !empty($panel['active_number'])
                                                    ? htmlspecialchars($panel['active_number'], ENT_QUOTES, 'UTF-8')
                                                    : 'انتخاب نشده' ?>

                                            </div>

                                            <button type="button" class="btn btn-success btn-sm select-number"
                                                data-panel="<?= $panel['id'] ?>" data-numbers='<?= htmlspecialchars(
                                                                                                    json_encode(
                                                                                                        $numbersByPanel[$panel['id']] ?? [],
                                                                                                        JSON_UNESCAPED_UNICODE
                                                                                                    ),
                                                                                                    ENT_QUOTES,
                                                                                                    "UTF-8"
                                                                                                ) ?>'
                                                data-bs-toggle="modal" data-bs-target="#selectNumberModal">

                                                انتخاب شماره

                                            </button>

                                        </td>

                                        <td>

                                            <?php if ((int)$panel['is_active'] === 1): ?>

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

                                                <button type="button" class="btn btn-outline-warning edit-panel" data-panel='<?= htmlspecialchars(
                                                                                                                                    json_encode(
                                                                                                                                        $panel,
                                                                                                                                        JSON_UNESCAPED_UNICODE
                                                                                                                                    ),
                                                                                                                                    ENT_QUOTES,
                                                                                                                                    "UTF-8"
                                                                                                                                ) ?>' data-bs-toggle="modal"
                                                    data-bs-target="#panelModal">

                                                    ویرایش

                                                </button>

                                                <button type="button" class="btn btn-outline-danger delete-panel"
                                                    data-id="<?= $panel['id'] ?>">

                                                    حذف

                                                </button>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

                <!-- Pagination -->
                <div class="card-footer text-muted small">

                    <div id="panelsPagination"></div>

                </div>

            </div>


        </div>
        <div class="col-12">


            <div class="card mt-4">

                <!-- Card Header -->
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">

                    <label class="form-label fw-semibold mb-0">
                        لیست شماره‌های ارسال
                    </label>

                    <div class="d-flex align-items-center gap-2 flex-wrap">




                    </div>

                    <!-- Add Button -->
                    <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#numberModal">

                        افزودن شماره

                    </button>
                </div>

                <!-- Card Body -->
                <div class="card-body p-0">
                    <div class="mb-3">

                        <input id="numbersSearch" type="text" class="form-control" placeholder="شماره یا پنل...">

                    </div>
                    <div class="table-responsive">

                        <table class="table table-hover align-middle mb-0" id="numbersTable">

                            <thead class="table-light">

                                <tr>

                                    <th style="width: 80px;">
                                        #
                                    </th>

                                    <th>
                                        پنل
                                    </th>

                                    <th>
                                        شماره
                                    </th>

                                    <th>
                                        توضیح
                                    </th>

                                    <th style="width: 130px;">
                                        وضعیت
                                    </th>

                                    <th style="width: 220px;">
                                        عملیات
                                    </th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php $i = 1; ?>

                                <?php foreach ($numbers as $n): ?>

                                    <tr>

                                        <td class="text-muted">
                                            <?= $i++ ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($n['panel_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>

                                        <td class="fw-semibold">
                                            <?= htmlspecialchars($n['number'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($n['description'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>

                                        <td>

                                            <?php if ((int)$n['is_active'] === 1): ?>

                                                <span class="badge bg-success">
                                                    پیش‌فرض
                                                </span>

                                            <?php else: ?>

                                                <span class="text-muted">
                                                    -
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td class="text-end">

                                            <div class="btn-group btn-group-sm">

                                                <button type="button" class="btn btn-outline-warning edit-number" data-number='<?= htmlspecialchars(
                                                                                                                                    json_encode(
                                                                                                                                        $n,
                                                                                                                                        JSON_UNESCAPED_UNICODE
                                                                                                                                    ),
                                                                                                                                    ENT_QUOTES,
                                                                                                                                    "UTF-8"
                                                                                                                                ) ?>' data-bs-toggle="modal"
                                                    data-bs-target="#numberModal">

                                                    ویرایش

                                                </button>

                                                <button type="button" class="btn btn-outline-danger delete-number"
                                                    data-id="<?= $n['id'] ?>">

                                                    حذف

                                                </button>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

                <!-- Pagination -->
                <div class="card-footer text-muted small">

                    <div id="numbersPagination"></div>

                </div>

            </div>


        </div>



        <div class="col-12">


            <div class="card mt-4">

                <!-- Card Header -->
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">

                    <label class="form-label fw-semibold mb-0">
                        لیست اکانت‌های پیامکی
                    </label>

                    <div class="d-flex align-items-center gap-2 flex-wrap">




                    </div>

                    <!-- Add Button -->
                    <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#accountModal">

                        افزودن اکانت

                    </button>
                </div>

                <!-- Card Body -->
                <div class="card-body p-0">
                    <div class="mb-3">


                        <input id="accountsSearch" type="text" class="form-control"
                            placeholder="نام اکانت یا نام کاربری...">
                    </div>
                    <div class="table-responsive">

                        <table class="table table-hover align-middle mb-0" id="accountsTable">

                            <thead class="table-light">

                                <tr>

                                    <th style="width: 80px;">
                                        #
                                    </th>

                                    <th>
                                        پنل
                                    </th>

                                    <th>
                                        نام اکانت
                                    </th>

                                    <th>
                                        نام کاربری
                                    </th>

                                    <th style="width: 140px;">
                                        اعتبار
                                    </th>

                                    <th style="width: 120px;">
                                        وضعیت
                                    </th>

                                    <th style="width: 220px;">
                                        عملیات
                                    </th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($accounts as $i => $account): ?>

                                    <tr>

                                        <td class="text-muted">
                                            <?= $i + 1 ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $account['panel_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td class="fw-semibold">

                                            <?= htmlspecialchars(
                                                $account['account_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </td>

                                        <td>

                                            <?= htmlspecialchars(
                                                $account['username'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </td>

                                        <td>

                                            <span class="fw-bold">
                                                <?= number_format($account['balance']) ?>
                                            </span>

                                        </td>

                                        <td>

                                            <?php if ((int)$account['is_active'] === 1): ?>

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

                                                <button type="button" class="btn btn-outline-warning edit-account" data-account='<?= htmlspecialchars(
                                                                                                                                        json_encode(
                                                                                                                                            $account,
                                                                                                                                            JSON_UNESCAPED_UNICODE
                                                                                                                                        ),
                                                                                                                                        ENT_QUOTES,
                                                                                                                                        "UTF-8"
                                                                                                                                    ) ?>' data-bs-toggle="modal"
                                                    data-bs-target="#accountModal">

                                                    ویرایش

                                                </button>

                                                <button type="button" class="btn btn-outline-danger delete-account"
                                                    data-id="<?= $account['id'] ?>">

                                                    حذف

                                                </button>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

                <!-- Pagination -->
                <div class="card-footer text-muted small">

                    <div id="accountsPagination"></div>

                </div>

            </div>


        </div>


        <div class="box box-info" style="margin-bottom:10px;">

            <div class="container-fluid">

                <div class="row justify-content-center">

                    <div class="col-12">

                        <div class="card shadow-sm border-0 rounded-4">

                            <div class="card-header bg-danger text-white rounded-top-4 py-3">

                                <div class="d-flex align-items-center justify-content-between">

                                    <div>

                                        <h5 class="mb-1">
                                            تخصیص شعبه به اکانت پیامکی
                                        </h5>

                                        <small class="text-white-50">
                                            مشخص کنید هر اکانت پیامکی در چه شعبه‌هایی قابل استفاده باشد.
                                        </small>

                                    </div>

                                    <div class="d-none d-md-block">

                                        <span class="badge bg-light text-success px-3 py-2">
                                            مدیریت اکانت‌ها
                                        </span>

                                    </div>

                                </div>

                            </div>

                            <div class="card-body p-4">

                                <form id="accountBranchesForm" method="post">

                                    <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

                                    <div class="row g-4">

                                        <div class="col-md-6">

                                            <label class="form-label fw-semibold">
                                                اکانت پیامکی
                                            </label>

                                            <select id="account_id" name="account_id" placeholder="انتخاب اکانت..."
                                                required>
                                                <option value=""></option>
                                                <?php foreach ($accounts as $account): ?>
                                                    <option value="<?= $account['id'] ?>">
                                                        <?= htmlspecialchars($account['account_name']) ?>
                                                    </option>

                                                <?php endforeach; ?>

                                            </select>

                                        </div>

                                        <div class="col-md-6">

                                            <label class="form-label fw-semibold">
                                                شعب مجاز
                                            </label>

                                            <select id="account_branch_ids" name="branch_ids[]" multiple>

                                                <?php foreach ($branches as $branch): ?>

                                                    <option value="<?= $branch['id'] ?>">
                                                        <?= htmlspecialchars($branch['branch_name']) ?>
                                                    </option>

                                                <?php endforeach; ?>

                                            </select>

                                        </div>

                                    </div>

                                    <div class="alert alert-primary mt-4">

                                        هر شعبه‌ای که انتخاب شود،
                                        هنگام ارسال پیامک از این اکانت استفاده خواهد کرد.

                                    </div>

                                    <div class="d-flex gap-2">

                                        <button type="button" class="btn btn-outline-success btn-sm"
                                            id="selectAllAccountBranches">

                                            انتخاب همه

                                        </button>

                                        <button type="button" class="btn btn-outline-secondary btn-sm"
                                            id="clearAccountBranches">

                                            حذف انتخاب‌ها

                                        </button>

                                    </div>

                                    <hr>

                                    <div class="text-end">

                                        <button type="submit" class="btn btn-danger">

                                            ذخیره تخصیص

                                        </button>

                                    </div>

                                </form>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- ==================== Account Modal ==================== -->
        <div class="modal fade" id="accountModal" tabindex="-1" aria-labelledby="accountModalLabel" aria-hidden="true">

            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable custom-modal-mobile">

                <div class="modal-content shadow-lg border-0" style="border-radius: 15px;">

                    <!-- Header -->
                    <div
                        class="modal-header bg-primary text-white d-flex justify-content-between align-items-center flex-row-reverse">

                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>

                        <h5 class="modal-title" id="accountModalLabel">
                            <i class="fas fa-user-circle me-2"></i>
                            <span id="accountModalTitle">ایجاد اکانت</span>
                        </h5>

                    </div>

                    <form id="accountForm" class="d-flex flex-column" style="overflow: hidden;">

                        <input type="hidden" name="_csrf_token"
                            value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                        <input type="hidden" name="id">

                        <div class="modal-body p-3 p-md-4">

                            <div class="row g-3">

                                <!-- پنل -->
                                <div class="col-md-6">

                                    <label class="form-label fw-bold">
                                        پنل
                                    </label>

                                    <select class="form-select" name="panel_id" required>

                                        <?php foreach ($panels as $panel): ?>

                                            <option value="<?= htmlspecialchars($panel['id']) ?>">
                                                <?= htmlspecialchars($panel['panel_name']) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>

                                <!-- نام اکانت -->
                                <div class="col-md-6">

                                    <label class="form-label fw-bold">
                                        نام اکانت
                                    </label>

                                    <input type="text" class="form-control" name="account_name"
                                        placeholder="مثلاً: اکانت اصلی پیامک" required>

                                </div>

                                <!-- Username -->
                                <div class="col-md-6">

                                    <label class="form-label fw-bold">
                                        نام کاربری
                                    </label>

                                    <input type="text" class="form-control" name="username" placeholder="Username" required>

                                </div>

                                <!-- Password -->
                                <div class="col-md-6">

                                    <label class="form-label fw-bold">
                                        رمز عبور
                                    </label>

                                    <input type="password" class="form-control" name="password" placeholder="Password"
                                        required>

                                </div>

                                <!-- API Key -->
                                <div class="col-md-12">

                                    <label class="form-label fw-bold">
                                        API Key
                                    </label>

                                    <input type="text" class="form-control" name="api_key" placeholder="API Key">

                                </div>

                                <!-- وضعیت -->
                                <div class="col-md-12">

                                    <div class="d-flex align-items-center gap-2">

                                        <div class="fw-bold">
                                            وضعیت اکانت:
                                        </div>

                                        <div class="form-check form-switch mb-0">

                                            <input class="form-check-input" type="checkbox" name="is_active" value="1">

                                            <label class="form-check-label">
                                                فعال
                                            </label>

                                        </div>

                                    </div>

                                </div>

                            </div>

                        </div>

                        <!-- Footer -->
                        <div class="modal-footer bg-light d-flex align-items-center justify-content-end">

                            <div class="d-flex gap-2">

                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                    انصراف
                                </button>

                                <button type="submit" class="btn btn-primary px-4" id="accountSubmitBtn">
                                    ذخیره
                                </button>

                            </div>

                        </div>

                    </form>

                </div>

            </div>

        </div>


        <!-- ==================== Panel Modal ==================== -->
        <div class="modal fade" id="panelModal" tabindex="-1" aria-labelledby="panelModalLabel" aria-hidden="true">

            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable custom-modal-mobile">

                <div class="modal-content shadow-lg border-0" style="border-radius: 15px;">

                    <!-- Header -->
                    <div
                        class="modal-header bg-primary text-white d-flex justify-content-between align-items-center flex-row-reverse">

                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>

                        <h5 class="modal-title" id="panelModalLabel">

                            <i class="fas fa-server me-2"></i>

                            <span id="panelModalTitle">
                                ایجاد پنل
                            </span>

                        </h5>

                    </div>

                    <form method="post" id="panelForm" class="d-flex flex-column" style="overflow: hidden;">

                        <input type="hidden" name="_csrf_token"
                            value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                        <input type="hidden" name="id" id="panelId">

                        <div class="modal-body p-3 p-md-4">

                            <div class="row g-3">

                                <!-- نام پنل -->
                                <div class="col-md-6">

                                    <label class="form-label fw-bold">
                                        نام پنل
                                    </label>

                                    <input type="text" class="form-control" name="panel_name"
                                        placeholder="مثلاً: پنل پیامک اصلی" required>

                                </div>

                                <!-- Class -->
                                <div class="col-md-6">

                                    <label class="form-label fw-bold">
                                        نام کلاس
                                    </label>

                                    <input type="text" class="form-control" name="class_name" placeholder="Class Name"
                                        required>

                                </div>

                                <!-- Setting -->
                                <div class="col-md-12">

                                    <label class="form-label fw-bold">
                                        تنظیمات پنل
                                    </label>

                                    <textarea class="form-control" name="setting" rows="8"
                                        placeholder="تنظیمات پنل را وارد کنید..."></textarea>

                                </div>

                                <!-- وضعیت -->
                                <div class="col-md-12">

                                    <div class="d-flex align-items-center gap-2">

                                        <div class="fw-bold">
                                            وضعیت پنل:
                                        </div>

                                        <div class="form-check form-switch mb-0">

                                            <input class="form-check-input" type="checkbox" name="is_active" value="1">

                                            <label class="form-check-label">
                                                فعال
                                            </label>

                                        </div>

                                    </div>

                                </div>

                            </div>

                        </div>

                        <!-- Footer -->
                        <div class="modal-footer bg-light d-flex align-items-center justify-content-end">

                            <div class="d-flex gap-2">

                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                    انصراف
                                </button>

                                <button type="submit" class="btn btn-primary px-4" id="panelSubmitBtn">
                                    ذخیره
                                </button>

                            </div>

                        </div>

                    </form>

                </div>

            </div>

        </div>


        <!-- ==================== Number Modal ==================== -->
        <div class="modal fade" id="numberModal" tabindex="-1" aria-labelledby="numberModalLabel" aria-hidden="true">

            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable custom-modal-mobile">

                <div class="modal-content shadow-lg border-0" style="border-radius: 15px;">

                    <!-- Header -->
                    <div
                        class="modal-header bg-primary text-white d-flex justify-content-between align-items-center flex-row-reverse">

                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>

                        <h5 class="modal-title" id="numberModalLabel">

                            <i class="fas fa-phone-alt me-2"></i>

                            <span id="numberModalTitle">
                                افزودن شماره
                            </span>

                        </h5>

                    </div>

                    <form method="post" id="numberForm" class="d-flex flex-column" style="overflow: hidden;">

                        <input type="hidden" name="_csrf_token"
                            value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                        <input type="hidden" name="id" id="numberId">

                        <div class="modal-body p-3 p-md-4">

                            <div class="row g-3">

                                <!-- پنل -->
                                <div class="col-md-6">

                                    <label class="form-label fw-bold">
                                        پنل
                                    </label>

                                    <select class="form-select" name="panel_id" required>

                                        <?php foreach ($panels as $p): ?>

                                            <option value="<?= htmlspecialchars($p['id']) ?>">
                                                <?= htmlspecialchars($p['panel_name']) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>

                                <!-- شماره -->
                                <div class="col-md-6">

                                    <label class="form-label fw-bold">
                                        شماره
                                    </label>

                                    <input type="text" class="form-control" name="number" placeholder="شماره ارسال‌کننده"
                                        required>

                                </div>

                                <!-- توضیح -->
                                <div class="col-md-12">

                                    <label class="form-label fw-bold">
                                        توضیحات
                                    </label>

                                    <input type="text" class="form-control" name="description" placeholder="توضیح شماره"
                                        required>

                                </div>

                                <!-- وضعیت -->
                                <div class="col-md-12">

                                    <div class="d-flex align-items-center gap-2">

                                        <div class="fw-bold">
                                            وضعیت شماره:
                                        </div>

                                        <div class="form-check form-switch mb-0">

                                            <input class="form-check-input" type="checkbox" name="is_active" value="1">

                                            <label class="form-check-label">
                                                پیش‌فرض
                                            </label>

                                        </div>

                                    </div>

                                </div>

                            </div>

                        </div>

                        <!-- Footer -->
                        <div class="modal-footer bg-light d-flex align-items-center justify-content-end">

                            <div class="d-flex gap-2">

                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                    انصراف
                                </button>

                                <button type="submit" class="btn btn-success px-4" id="numberSubmitBtn">
                                    ذخیره
                                </button>

                            </div>

                        </div>

                    </form>

                </div>

            </div>

        </div>


        <!-- ==================== Select Number Modal ==================== -->
        <div class="modal fade" id="selectNumberModal" tabindex="-1" aria-labelledby="selectNumberModalLabel"
            aria-hidden="true">

            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable custom-modal-mobile">

                <div class="modal-content shadow-lg border-0" style="border-radius: 15px;">

                    <!-- Header -->
                    <div
                        class="modal-header bg-primary text-white d-flex justify-content-between align-items-center flex-row-reverse">

                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>

                        <h5 class="modal-title" id="selectNumberModalLabel">

                            <i class="fas fa-star me-2"></i>

                            انتخاب شماره پیش‌فرض

                        </h5>

                    </div>

                    <form method="post" action="/sms-numbers/set-default" class="d-flex flex-column"
                        style="overflow: hidden;">

                        <input type="hidden" name="_csrf_token"
                            value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                        <input type="hidden" name="panel_id" id="selectPanelId">

                        <div class="modal-body p-3 p-md-4">

                            <div class="mb-3">

                                <label class="form-label fw-bold">
                                    شماره‌های موجود
                                </label>

                                <div id="numbersList">

                                    <!-- لیست شماره‌ها توسط JS قرار می‌گیرد -->

                                </div>

                            </div>

                        </div>

                        <!-- Footer -->
                        <div class="modal-footer bg-light d-flex align-items-center justify-content-end">

                            <div class="d-flex gap-2">

                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                    انصراف
                                </button>

                                <button type="submit" class="btn btn-primary px-4">
                                    ثبت شماره
                                </button>

                            </div>

                        </div>

                    </form>

                </div>

            </div>

        </div>
        <form method="post" id="smsActionForm" style="display:none;">
            <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="id" id="actionId">
            <input type="hidden" name="panel_id" id="actionPanelId">
            <input type="hidden" name="number_id" id="actionNumberId">
        </form>

        </section>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->
<?php endif ?>
<?php
require_once BASE_PATH . '/app/views/includes/footer.php';
?>
<script src="<?= BASE_URL ?>build/js/tom-select.complete.min.js"></script>

<script src="<?= BASE_URL ?>build/js/ClientTable.js"></script>
<script src="<?= BASE_URL ?>build/js/pages/sms-panels.js"></script>