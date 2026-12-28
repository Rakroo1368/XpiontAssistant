<?php
require_once BASE_PATH . '/app/views/includes/header.php';
?>
<link rel="stylesheet" href="/build/css/pages/order-table.css">
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/jalalidatepicker.css">

<div class="box box-info" style="margin-bottom:10px;">


    <div class="row" style="padding:10px 20px;">
        <div class="order-actions">

            <button class="btn-action btn-default" id="btnAddCustomer" onclick="openCustomerModal('add')">
                <div>
                    <i class="fa fa-user-plus"></i>
                    <i class="fa fa fa-clipboard"></i>
                </div>
                <p>افزودن مشتری و سفارش</p>
            </button>
            <button class="btn-action btn-default" id="btnEditOrder">
                <i class="fa fa fa-edit"></i>
                ویرایش سفارش
            </button>


            <button class="btn-action btn-default" id="btnDeleteOrder">
                <i class="fa fa-trash-alt"></i>
                حذف سفارش
            </button>

            <button class="btn-action btn-default" id="openSmsModalBtn">
                <i class="fa fa-sms"></i>
                ارسال پیامک
            </button>

            <!-- 
            <button class="btn-action btn-digital-card" id="btnDigitalCard">
                <i class="fa fa-id-card"></i>
                کارت ویزیت
            </button> -->

        </div>

    </div>

    <div class="box-header with-border">
        <i class="fa fa-clipboard-list"></i>
        <h1 class="box-title">سفارشات مشتریان</h1>
    </div>
    <div class="row" style="padding:10px 20px;">


        <!-- بخش جدول سفارشات -->
        <div class="row">

            <div class="col-12">


                <div class="card mb-4">
                    <div class="card-header">
                        فیلتر و خروجی سفارشات
                    </div>
                    <div class="card-body">
                        <form action="/orders/export" method="post">
                            <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

                            <div class="row g-3 align-items-end">
                                <div class="col-md-4">
                                    <label for="branch_id" class="form-label">شعبه</label>
                                    <select name="branch_id" id="branch_id" class="form-select">
                                        <option value="">همه شعب</option>
                                        <?php foreach ($allowedBranches as $branch): ?>
                                        <option value="<?= (int)$branch['id'] ?>">
                                            <?= htmlspecialchars($branch['branch_name']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label>از تاریخ:</label>
                                    <input type="text" id="start_date" class="form-control filter-input" data-jdp
                                        placeholder="۱۴۰۳/۰۱/۰۱" data-col="start_date">
                                </div>
                                <div class="col-md-3">
                                    <label>تا تاریخ:</label>
                                    <input type="text" id="end_date" class="form-control filter-input" data-jdp
                                        placeholder="۱۴۰۳/۱۲/۲۹" data-col="end_date">
                                </div>
                                <?php if (can('export_orders')): ?>
                                <div class="col-md-2 d-grid">
                                    <button type="button" id="exportExcelBtn" class="btn btn-danger">
                                        خروجی اکسل
                                    </button>
                                </div>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm">

                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">

                        <h5 class="mb-0">
                            لیست سفارشات
                        </h5>



                    </div>

                    <div class="card-body p-0">

                        <div class="table-responsive">

                            <table id="orderTable" class="table table-hover table-striped align-middle mb-0">

                                <thead class="table-light">

                                    <!-- فیلترها -->

                                    <tr>

                                        <th style="width:60px">
                                            <input type="checkbox" id="selectAllOrders" class="form-check-input">
                                        </th>

                                        <th>
                                            <input class="form-control form-control-sm filter-input-order"
                                                data-col="customer_name" id="customer_name_Filter"
                                                placeholder="فیلتر نام">
                                        </th>

                                        <th>
                                            <input class="form-control form-control-sm filter-input-order"
                                                id="customer_phone_number_Filter" data-col="customer_phone_number"
                                                placeholder="فیلتر موبایل">
                                        </th>

                                        <th>
                                            <select class="form-select form-select-sm filter-select-order"
                                                id="age_group_Filter" data-col="age_group">

                                                <option value="">
                                                    همه سن‌ها
                                                </option>

                                                <option value="جوان">
                                                    جوان
                                                </option>

                                                <option value="میانسال">
                                                    میانسال
                                                </option>

                                                <option value="کهنسال">
                                                    کهنسال
                                                </option>

                                            </select>
                                        </th>

                                        <th>
                                            <select class="form-select form-select-sm filter-select-order"
                                                id="organizationId_Filter" data-col="organizationId">

                                                <option value="">
                                                    همه قراردادها
                                                </option>

                                                <?php foreach ($all_data["contracts"] as $org): ?>

                                                <option value="<?= htmlspecialchars($org['id']) ?>">
                                                    <?= htmlspecialchars($org['organization_name']) ?>
                                                </option>

                                                <?php endforeach ?>

                                            </select>
                                        </th>

                                        <th>
                                            <select class="form-select form-select-sm filter-select-order"
                                                id="categoryId_Filter" data-col="categoryId">

                                                <option value="">
                                                    همه گروه‌ها
                                                </option>

                                                <?php foreach ($all_data["categories"] as $categories): ?>

                                                <option value="<?= htmlspecialchars($categories['id']) ?>">
                                                    <?= htmlspecialchars($categories['category_name']) ?>
                                                </option>

                                                <?php endforeach ?>

                                            </select>
                                        </th>

                                        <th>
                                            <select class="form-select form-select-sm filter-select-order"
                                                id="productId_Filter" data-col="productId">

                                                <option value="">
                                                    همه محصولات
                                                </option>

                                                <?php foreach ($all_data["products"] as $product): ?>

                                                <option value="<?= htmlspecialchars($product['id']) ?>">
                                                    <?= htmlspecialchars($product['product_name']) ?>
                                                </option>

                                                <?php endforeach ?>

                                            </select>
                                        </th>

                                        <th></th>

                                        <th>
                                            <select class="form-select form-select-sm filter-select-order"
                                                id="order_status_id_Filter" data-col="order_status_id">

                                                <option value="">
                                                    همه وضعیت‌ها
                                                </option>

                                                <?php foreach ($all_data["order_statuses"] as $status): ?>

                                                <option value="<?= htmlspecialchars($status['id']) ?>">
                                                    <?= htmlspecialchars($status['status_name']) ?>
                                                </option>

                                                <?php endforeach ?>

                                            </select>
                                        </th>

                                        <th>
                                            <select class="form-select form-select-sm filter-select-order"
                                                id="customer_branch_id_Filter" data-col="customer_branch_id">

                                                <option value="">
                                                    همه شعب
                                                </option>

                                                <?php foreach ($all_data["branches"] as $branch): ?>

                                                <option value="<?= htmlspecialchars($branch['id']) ?>">
                                                    <?= htmlspecialchars($branch['branch_name']) ?>
                                                </option>

                                                <?php endforeach ?>

                                            </select>
                                        </th>

                                        <th>
                                            <!-- <select class="form-select form-select-sm filter-select-order"
                                                id="date_Filter" data-col="date_filter">

                                                <option value="">
                                                    همه تاریخ‌ها
                                                </option>

                                                <option value="today">
                                                    امروز
                                                </option>

                                                <option value="last_week">
                                                    هفته اخیر
                                                </option>

                                                <option value="last_month">
                                                    ماه اخیر
                                                </option>

                                            </select> -->
                                        </th>

                                        <th></th>

                                    </tr>

                                    <!-- عنوان ستون ها -->

                                    <tr>

                                        <th>انتخاب</th>

                                        <th>نام مشتری</th>

                                        <th>شماره تلفن</th>

                                        <th>سن</th>

                                        <th>قرارداد مرتبط</th>

                                        <th>گروه محصولی</th>

                                        <th>نام محصول</th>

                                        <th>توضیحات</th>

                                        <th>وضعیت سفارش</th>

                                        <th>شعبه مشتری</th>

                                        <th>تاریخ ثبت</th>

                                        <th style="width:180px">
                                            عملیات
                                        </th>

                                    </tr>

                                </thead>

                                <tbody>

                                </tbody>

                            </table>

                        </div>

                    </div>

                    <div class="card-footer">

                        <div id="orderPagination" class="d-flex justify-content-center">
                        </div>

                    </div>

                </div>

            </div>

        </div>



    <!-- ===================== مودال افزودن/ویرایش مشتری ===================== -->

    <div class="modal fade" id="modalAddCustomer" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content">
                <form method="post" action="" id="customerForm">

                    <!-- Header -->
                    <div class="modal-header modal-header-brand">
                        <h5 class="modal-title" id="hader_content">
                            افزودن مشتری
                        </h5>

                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>

                    <div class="modal-body">

                        <input type="hidden" name="customer_id" id="customer_id">

                        <!-- Error -->
                        <p id="error_customer_form" class="alert  py-2 px-3 small mb-3" style="display:none;"></p>


                        <!-- =========================
                         اطلاعات اصلی
                    ========================== -->
                        <div class="card section-card mb-3">

                            <div class="card-header section-toggle" onclick="toggleFirstFields()">

                                <span class="fw-bold">
                                    اطلاعات اصلی
                                </span>

                                <span id="firstIcon" class="toggle-badge">
                                    −
                                </span>

                            </div>

                            <div id="firstFields" class="card-body">

                                <div class="row g-3">

                                    <!-- شماره تلفن -->
                                    <div class="col-12 col-md-6">

                                        <label class="form-label">
                                            شماره تلفن
                                        </label>

                                        <div class="input-group">

                                            <input type="tel" inputmode="numeric" class="form-control"
                                                name="customer_phone_number" id="customerPhone"
                                                placeholder="09120000000">

                                            <button id="inquire-button" type="button" class="btn btn-outline-primary">
                                                استعلام
                                            </button>

                                        </div>

                                    </div>


                                    <!-- نام -->
                                    <div class="col-12 col-md-6">

                                        <label class="form-label">
                                            نام مشتری
                                        </label>

                                        <input type="text" class="form-control" name="customer_name" id="customerName"
                                            placeholder="نام مشتری">

                                    </div>


                                    <!-- جنسیت -->
                                    <div class="col-12 col-md-6">

                                        <label class="form-label d-block">
                                            جنسیت
                                        </label>

                                        <div class="btn-group-pills">

                                            <input class="btn-check" type="radio" name="gender" id="genderMale"
                                                value="آقا" autocomplete="off">

                                            <label class="btn btn-outline-secondary" for="genderMale">
                                                آقا
                                            </label>


                                            <input class="btn-check" type="radio" name="gender" id="genderFemale"
                                                value="خانم" autocomplete="off">

                                            <label class="btn btn-outline-secondary" for="genderFemale">
                                                خانم
                                            </label>

                                        </div>

                                    </div>


                                    <!-- سن -->
                                    <div class="col-12 col-md-6">

                                        <label class="form-label d-block">
                                            بازه سنی
                                        </label>

                                        <div class="btn-group-pills">

                                            <input class="btn-check" type="radio" name="age_group" id="ageYoung"
                                                value="جوان" autocomplete="off">

                                            <label class="btn btn-outline-secondary" for="ageYoung">
                                                جوان
                                            </label>


                                            <input class="btn-check" type="radio" name="age_group" id="ageMiddle"
                                                value="میانسال" autocomplete="off">

                                            <label class="btn btn-outline-secondary" for="ageMiddle">
                                                میانسال
                                            </label>


                                            <input class="btn-check" type="radio" name="age_group" id="ageOld"
                                                value="کهنسال" autocomplete="off">

                                            <label class="btn btn-outline-secondary" for="ageOld">
                                                کهنسال
                                            </label>

                                        </div>

                                    </div>


                                    <!-- سازمان -->
                                    <div class="col-12 col-md-6">

                                        <label class="form-label">
                                            انتخاب قرارداد مرتبط
                                        </label>

                                        <div id="organization" class="search-select-placeholder"></div>

                                    </div>


                                    <!-- نحوه آشنایی -->
                                    <?php
                                    require_once BASE_PATH . '/app/services/CustomerFormFields.php';
                                    $fieldSettings = CustomerFormFields::all();
                                    $fieldHidden = static fn(string $key): string => $fieldSettings[$key]['enabled'] ? '' : ' hidden';
                                    $fieldAttrs = static fn(string $key): string => ' data-required="' . ($fieldSettings[$key]['required'] ? '1' : '0') . '"' . ($fieldSettings[$key]['enabled'] ? '' : ' disabled');
                                    $fieldStar = static fn(string $key): string => $fieldSettings[$key]['required'] ? ' <span class="text-danger">*</span>' : '';
                                    ?>
                                    <div class="col-12 col-md-6"<?= $fieldHidden('information_source') ?>>

                                        <label class="form-label">
                                            نحوه آشنایی<?= $fieldStar('information_source') ?>
                                        </label>

                                        <select name="information_source" id="relationType" class="form-select"<?= $fieldAttrs('information_source') ?>>

                                            <option value="">
                                                انتخاب ...
                                            </option>

                                            <?php foreach ($all_data["information_sources"] as $information): ?>

                                                <option value="<?= htmlspecialchars($information['id']) ?>">
                                                    <?= htmlspecialchars($information['source_name']) ?>
                                                </option>

                                            <?php endforeach ?>

                                        </select>

                                    </div>

                                    <!-- دلیل و نتیجه مراجعه (از بخش اطلاعات پایه) -->
                                    <?php
                                    $visitReasons = fetch_all('SELECT id, reason_name FROM visit_reasons WHERE is_active = 1 ORDER BY sort_order, id');
                                    $visitResults = fetch_all('SELECT id, result_name FROM visit_results WHERE is_active = 1 ORDER BY sort_order, id');
                                    ?>
                                    <div class="col-12 col-md-6"<?= $fieldHidden('visit_reason') ?>>
                                        <label class="form-label" for="visitReason">دلیل مراجعه<?= $fieldStar('visit_reason') ?></label>
                                        <select name="visit_reason_id" id="visitReason" class="form-select"<?= $fieldAttrs('visit_reason') ?>>
                                            <option value="">انتخاب ...</option>
                                            <?php foreach ($visitReasons as $visitReason): ?>
                                                <option value="<?= (int)$visitReason['id'] ?>"><?= htmlspecialchars($visitReason['reason_name']) ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    </div>

                                    <div class="col-12 col-md-6"<?= $fieldHidden('visit_result') ?>>
                                        <label class="form-label" for="visitResult">نتیجه مراجعه<?= $fieldStar('visit_result') ?></label>
                                        <select name="visit_result_id" id="visitResult" class="form-select"<?= $fieldAttrs('visit_result') ?>>
                                            <option value="">انتخاب ...</option>
                                            <?php foreach ($visitResults as $visitResult): ?>
                                                <option value="<?= (int)$visitResult['id'] ?>"><?= htmlspecialchars($visitResult['result_name']) ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    </div>

                                </div>

                            </div>

                        </div>


                        <!-- =========================
                         اطلاعات تکمیلی
                    ========================== -->
                        <div class="card section-card">

                            <div class="card-header section-toggle" onclick="toggleExtraFields()">

                                <span class="fw-bold">
                                    اطلاعات تکمیلی
                                </span>

                                <span id="extraIcon" class="toggle-badge">
                                    +
                                </span>

                            </div>

                            <div id="extraFields" class="card-body" style="display:none;">

                                <div class="row g-3">

                                    <div class="col-12 col-md-6">

                                        <label class="form-label">
                                            کدملی
                                        </label>

                                        <input type="text" inputmode="numeric" class="form-control" name="nationalCode"
                                            id="nationalCode">

                                    </div>


                                    <div class="col-12 col-md-6">

                                        <label class="form-label">
                                            سمت سازمانی
                                        </label>

                                        <input type="text" class="form-control" name="customer_official_position"
                                            id="customer_official_position">

                                    </div>


                                    <div class="col-12">

                                        <label class="form-label">
                                            آدرس
                                        </label>

                                        <textarea class="form-control" rows="3" name="customer_address"
                                            id="customer_address"></textarea>

                                    </div>


                                    <div class="col-12">

                                        <label class="form-label">
                                            توضیحات
                                        </label>

                                        <textarea class="form-control" rows="4" name="customer_description"
                                            id="customer_description"></textarea>

                                    </div>

                                </div>

                            </div>

                        </div>


<?php $interestPhoneSource = '#customerPhone'; $interestAsSection = true; include BASE_PATH . '/app/views/includes/interests.php'; ?>
                        <!-- افزودن سفارش -->
                        <div class="mt-4">

                            <button type="button" class="btn btn-outline-primary w-100" onclick="openOrderModal('add')">

                                <span class="customer-add-order-icon">+</span>
                                افزودن سفارش

                            </button>

                        </div>

                    </div>


                    <!-- Footer -->
                    <div class="modal-footer flex-column flex-sm-row">

                        <button type="submit" class="btn btn-primary order-sm-2 w-100 w-sm-auto"
                            id="customerSaveButton">

                            ذخیره

                        </button>


                        <button type="button" class="btn btn-secondary order-sm-1 w-100 w-sm-auto"
                            data-bs-dismiss="modal" onclick="closeCustomerModal()">

                            انصراف

                        </button>

                    </div>

                </form>
            </div>
        </div>
    </div>



    <!-- ===================== مودال افزودن/ویرایش سفارش ===================== -->


    <div class="modal fade" id="modalOrder" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">

            <div class="modal-content">

                <form method="post" action="" id="OrderForm">

                    <!-- =========================
                     Header
                ========================== -->
                    <div class="modal-header modal-header-brand">

                        <h5 class="modal-title" id="order_hader_content">
                            افزودن سفارش
                        </h5>

                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="closeOrderModal()"
                            aria-label="Close">
                        </button>

                    </div>


                    <!-- =========================
                     Body
                ========================== -->
                    <div class="modal-body">

                        <!-- Hidden fields -->
                        <input type="hidden" name="order_id" id="order_id">

                        <input type="hidden" name="order_customer_id" id="order_customer_id">


                        <!-- Global error -->
                        <p id="error_order_form" class="alert  py-2 px-3 small mb-3" style="display:none;">
                        </p>


                        <!-- =========================
                         Order Card
                    ========================== -->
                        <div class="card section-card">

                            <div class="card-header">

                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">

                                    <div class="d-flex flex-column">

                                        <span class="fw-bold">
                                            سفارش محصول
                                        </span>

                                        <span id="order-customer-span" class="customer-chip mt-2" style="display:none;">

                                            مشتری:
                                            <span id="order-customer"></span>

                                        </span>

                                    </div>

                                </div>

                            </div>


                            <div class="card-body">

                                <div class="row g-3">


                                    <!-- =========================
                                     Product Category
                                ========================== -->
                                    <div class="col-12">

                                        <label class="form-label fw-semibold">
                                            گروه محصولی
                                        </label>

                                        <p id="error_category" class="text-danger small mb-1" style="display:none;">
                                        </p>

                                        <div id="category" class="search-select-placeholder categoryContainer">
                                        </div>

                                    </div>


                                    <!-- =========================
                                     Product
                                ========================== -->
                                    <div class="col-12">

                                        <label class="form-label fw-semibold">
                                            نام محصول
                                        </label>

                                        <p id="error_product" class="text-danger small mb-1" style="display:none;">
                                        </p>

                                        <div id="product" class="search-select-placeholder product">
                                        </div>

                                        <input type="hidden" name="product_search_text" id="productSearchText">

                                        <input type="hidden" name="product_ids" id="productIds">

                                    </div>


                                    <!-- =========================
                                     Description
                                ========================== -->
                                    <div class="col-12">

                                        <label class="form-label fw-semibold">
                                            توضیحات
                                        </label>

                                        <p id="error_order_description" class="text-danger small mb-1">
                                        </p>

                                        <textarea class="form-control" name="order_description" id="order_description"
                                            rows="3" placeholder="توضیحات سفارش"></textarea>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>


                    <!-- =========================
                     Footer
                ========================== -->
                    <div class="modal-footer flex-column flex-sm-row">

                        <button id="save-order-button" type="submit" class="btn btn-primary order-sm-2 w-100 w-sm-auto">

                            ذخیره سفارش

                        </button>

                        <button type="button" class="btn btn-secondary order-sm-1 w-100 w-sm-auto"
                            data-bs-dismiss="modal" onclick="closeOrderModal()">

                            انصراف

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>
        <div class="modal fade" id="orderHistoryModal" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">

                    <div class="modal-header">
                        <h5 class="modal-title">تاریخچه سفارش</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        <div id="orderTimelineContainer">
                            <!-- Timeline here -->
                        </div>
                    </div>

                </div>
            </div>
        </div>
        <!-- Modal برای تغییر وضعیت سفارش -->
        <div class="modal fade" id="orderStatusModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">تغییر وضعیت سفارش <span id="statusModalOrderNo"
                                class="text-primary"></span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="orderStatusForm">
                        <div class="modal-body">
                            <input type="hidden" name="order_id" id="statusOrderId">

                            <div class="mb-3">
                                <label class="form-label">انتخاب وضعیت جدید:</label>
                                <select class="form-select" name="order_status_id" id="statusSelect" required>
                                    <option value="">انتخاب کنید...</option>
                                    <?php foreach ($all_data["order_statuses"] as $status): ?>
                                    <option value="<?= htmlspecialchars($status['id']) ?>">
                                        <?= htmlspecialchars($status['status_name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">توضیحات (اختیاری):</label>
                                <textarea class="form-control" name="status_note" rows="3"
                                    placeholder="دلیل تغییر وضعیت یا نکته اضافه..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                            <button type="submit" class="btn btn-primary">ثبت وضعیت جدید</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade" id="smsTemplateModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered sms-phone-modal">
                <div class="modal-content sms-phone-frame">

                    <!-- Header -->
                    <div class="sms-phone-header">

                        <div>
                            <strong>ارسال پیامک</strong>
                            <small id="smsSelectedCount">
                                0 مورد انتخاب شده
                            </small>
                        </div>

                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal">
                        </button>

                    </div>

                    <!-- Body -->
                    <div class="sms-phone-body">

                        <!-- انتخاب اکانت -->
                        <div class="mb-3">

                            <label class="form-label fw-bold mb-2">
                                انتخاب پنل ارسال
                            </label>

                            <div id="smsAccountList" class="sms-account-list">

                                <!--
                        توسط جاوااسکریپت ساخته می‌شود

                        <label class="sms-account-card">

                            <input
                                type="radio"
                                name="sms_account"
                                value="1"
                                class="d-none">

                            <div class="sms-account-content">

                                <div class="d-flex justify-content-between align-items-center">

                                    <div>

                                        <strong>
                                            مدیر منطقه شمال
                                        </strong>

                                        <div class="small text-muted">

                                            ملی پیامک

                                        </div>

                                    </div>

                                    <span class="badge bg-success">

                                        245,000

                                    </span>

                                </div>

                            </div>

                        </label>
                        -->

                            </div>

                        </div>

                        <hr>

                        <!-- جستجوی قالب -->
                        <div class="sms-search-box mb-3">

                            <input type="text" class="form-control" id="smsTemplateSearch" placeholder="جستجوی الگو...">

                        </div>

                        <!-- لیست قالب ها -->
                        <div id="smsTemplateList" class="sms-template-list">

                        </div>

                    </div>

                    <!-- Footer -->
                    <div class="sms-phone-footer">

                        <button type="button" class="btn btn-light w-100" data-bs-dismiss="modal">

                            انصراف

                        </button>

                    </div>

                </div>
            </div>
        </div>

        </section>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->
    <?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
    <script>
    window.permissions = {
        exportOrders: <?= json_encode(can('export_orders')) ?>
    };
    </script>
    <script src="<?= BASE_URL ?>build/js/sms_sender.js"></script>
    <script src="<?= BASE_URL ?>build/js/jalalidatepicker.min.js"></script>
    <script src="<?= BASE_URL ?>build/js/pages/order-table.js"></script>