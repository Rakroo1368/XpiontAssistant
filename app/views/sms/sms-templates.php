<?php
require_once BASE_PATH . '/app/views/includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/pages/sms-templates.css" />



<div class="box box-info" style="margin-bottom:10px;">
    <div class="box-header with-border">
        <i class="fa fa-bullhorn"></i>
        <h1 class="box-title">مدیریت الگوهای پیامکی</h1>
    </div>


    <!-- ===========================
        Template Categories Management
        - List + Actions (Edit/Delete/Toggle)
        - Modal for Create/Edit
        - Hidden POST form for actions
        Bootstrap 5 (RTL-ready)
        =========================== -->




    <div class="row g-3">
        <!-- Categories List -->
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <label class="form-label fw-semibold">
                        لیست دسته‌ها </label>


                    <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#categoryModal">

                        افزودن دسته

                    </button>
                </div>

                <div class="card-body p-0">
                    <div class="mb-3">

                        <input id="categorySearch" type="text" class="form-control" placeholder="نام دسته...">

                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="categoriesTable">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 80px;">#</th>
                                    <th>نام دسته</th>
                                    <th>محل استفاده</th>

                                    <th style="width: 140px;">وضعیت</th>
                                    <th style="width: 220px;" class="">عملیات</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (!empty($categoriesRows)): ?>


                                    <?php foreach ($categoriesRows as $index => $category): ?>
                                        <?php
                                        $id = (int) $category['id'];
                                        $name = $category['name'] ?? '';
                                        $isActive = (int) ($category['is_active'] ?? 0);
                                        $categoryKey = $category['category_key'] ?? '';

                                        $categoryKeyLabels = [
                                            'customers' => 'مشتریان',
                                            'orders' => 'سفارشات',
                                            'contact-bank' => 'بانک مخاطبین',
                                            'others' => 'سایر',
                                            'inbound-call' => 'تماس ورودی'
                                        ];

                                        $categoryKeyLabel = $categoryKeyLabels[$categoryKey] ?? 'نامشخص';

                                        $categoryJson = htmlspecialchars(json_encode([
                                            'id' => $id,
                                            'name' => $name,
                                            'is_active' => $isActive,
                                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                        ?>
                                        <tr data-row>
                                            <td class="text-muted"><?= $index + 1 ?></td>

                                            <td data-name><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?= htmlspecialchars($categoryKeyLabel, ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($isActive === 1): ?>
                                                    <span class="badge bg-success" data-status-badge data-is-active="1">فعال</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary" data-status-badge
                                                        data-is-active="0">غیرفعال</span>
                                                <?php endif; ?>
                                            </td>


                                            <td class="text-end">
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" data-bs-toggle="modal" data-bs-target="#categoryModal"
                                                        data-mode="edit"
                                                        data-category='<?= htmlspecialchars(json_encode($category), ENT_QUOTES, "UTF-8") ?>'>
                                                        ویرایش
                                                    </button>

                                                    <button type="button"
                                                        class="btn <?= $isActive === 1 ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                                                        title="فعال/غیرفعال" data-action="toggle" data-id="<?= $id ?>"
                                                        data-is-active="<?= $isActive ?>">
                                                        <?= $isActive === 1 ? 'غیرفعال کردن' : 'فعال کردن' ?>
                                                    </button>
                                                    <?php if ((int)$category['is_deletable'] === 1): ?>
                                                        <button type="button" class="btn btn-outline-danger" title="حذف"
                                                            data-action="delete" data-id="<?= $id ?>"
                                                            data-name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>">
                                                            حذف
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="btn bg-secondary">غیرقابل حذف</span>
                                                    <?php endif; ?>


                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            هیچ دسته‌ای ثبت نشده است.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>

                    </div>
                </div>

                <div class="card-footer text-muted small">
                    نکته: حذف دسته می‌تواند روی الگوهای مرتبط اثر بگذارد .
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden action form (POST) for delete/toggle -->
    <form id="categoryActionForm" method="post" action="">
        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="id" id="actionCategoryId" value="">
    </form>
    <!-- Create/Edit Modal -->
    <div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content" style="direction: rtl;">
                <div
                    class="modal-header bg-primary text-white d-flex justify-content-between align-items-center flex-row-reverse">
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                    <h5 class="modal-title" id="categoryModalTitle">
                        <i class="fas fa-plus-circle me-2"></i>ایجاد دسته
                    </h5>
                </div>

                <form id="categoryForm" method="post">
                    <div class="modal-body">
                        <input type="hidden" name="_csrf_token"
                            value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="id" id="categoryId" value="">

                        <div class="mb-3">
                            <label for="categoryName" class="form-label">نام دسته</label>
                            <input type="text" class="form-control" id="categoryName" name="name"
                                placeholder="مثلاً: اطلاع‌رسانی" required maxlength="255">
                            <div class="form-text">نام باید یکتا باشد.</div>
                        </div>

                        <div class="mb-3">
                            <label for="categoryKey" class="form-label">محل استفاده الگو</label>
                            <select class="form-select" id="categoryKey" name="category_key" required>
                                <option value="">انتخاب کنید</option>
                                <option value="customers">مشتریان</option>
                                <option value="orders">سفارشات</option>
                                <option value="contact-bank">بانک مخاطبین</option>
                                <option value="others">سایر</option>
                                <option value="inbound-call">تماس ورودی</option>
                            </select>
                            <div class="form-text">مشخص می‌کند این دسته از الگوها در کدام بخش سیستم استفاده می‌شود.
                            </div>
                        </div>

                        <div class="mb-0">
                            <label class="form-label d-block">وضعیت</label>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="categoryIsActive"
                                    name="is_active" value="1">
                                <label class="form-check-label" for="categoryIsActive">فعال</label>
                            </div>
                        </div>
                    </div>


                    <div class="modal-footer d-flex justify-content-start">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button>
                        <button type="submit" class="btn btn-primary" id="categorySubmitBtn">ذخیره</button>
                    </div>
                </form>
            </div>
        </div>
    </div>




    <div class="box-header with-border">
        <i class="fa fa-comment-medical"></i>
        <h5 class="box-title">مدیریت الگوها</h5>

    </div>


    <div class="row g-3">

        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <label class="form-label fw-semibold">
                لیست دسته‌ها </label>

            <!-- Optional search (frontend only) -->

            <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#addTemplateModal">

                افزودن الگو

            </button>
        </div>

        <div class="col-12">
            <div class="card border-info mb-3" id="inboundCallSmsCard">
                <div class="card-header d-flex align-items-center gap-2">
                    <i class="fa fa-phone-volume"></i>
                    <strong>ارسال خودکار پیامک برای تماس ورودی</strong>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">
                        وقتی از یک مرکز تماسِ فعال‌شده تماس ورودی ثبت شود، الگوی دسته‌ی «تماس ورودی» مربوط به شعبه‌ی تماس‌گرفته‌شده
                        (از روی صف یا داخلی) برای شماره‌ی تماس‌گیرنده پیامک می‌شود. هر الگو برای هر شماره فقط یک‌بار ارسال می‌شود.
                        فعال‌سازی برای هر مرکز تماس در «مدیریت مراکز تماس» انجام می‌شود.
                    </p>
                    <form id="inboundCallSmsSettingsForm" class="row g-2 align-items-end">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(function_exists('csrf_token') ? csrf_token() : '') ?>">
                        <div class="col-md-6">
                            <label class="form-label fw-bold" for="inboundDefaultAccount">اکانت پیش‌فرض ارسال</label>
                            <select class="form-select" id="inboundDefaultAccount" name="default_sms_account_id">
                                <option value="0">— انتخاب نشده (ارسال انجام نمی‌شود) —</option>
                                <?php foreach (($inboundSmsAccounts ?? []) as $account): ?>
                                    <option value="<?= (int)$account['id'] ?>" <?= (int)$account['id'] === (int)($inboundSmsDefaultAccountId ?? 0) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($account['panel_name'] . ' — ' . $account['account_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 d-flex align-items-center gap-3">
                            <button type="submit" class="btn btn-primary" id="inboundDefaultAccountSave">ذخیره</button>
                            <span class="text-muted small" id="inboundDefaultAccountMsg" role="status"></span>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="item">
            <div class="accordion" id="accordionPanelsStayOpenExample">
                <?php foreach ($grouped as $index => $category): ?>
                    <?php
                    $collapseId = 'panelsStayOpen-collapse-' . $category['category_id'];
                    $headingId = 'panelsStayOpen-heading-' . $category['category_id'];
                    $isFirst = ($index === 1);
                    ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="<?= $headingId ?>">
                            <button class="accordion-button <?= !$isFirst ? 'collapsed' : '' ?>" type="button"
                                data-bs-toggle="collapse" data-bs-target="#<?= $collapseId ?>"
                                aria-expanded="<?= $isFirst ? 'true' : 'false' ?>" aria-controls="<?= $collapseId ?>">
                                <?= htmlspecialchars($category['category_name']) ?>
                            </button>
                        </h2>

                        <div id="<?= $collapseId ?>" class="accordion-collapse collapse <?= $isFirst ? 'show' : '' ?>"
                            aria-labelledby="<?= $headingId ?>">
                            <div class="accordion-body">
                                <main>
                                    <div class="row row-cols-1 row-cols-md-3 mb-3 text-center">
                                        <?php if (!empty($category['templates'])): ?>
                                            <?php foreach ($category['templates'] as $template): ?>
                                                <div class="col">
                                                    <div class="card mb-4 rounded-3 shadow-sm">
                                                        <div
                                                            class="card-header py-3 <?= $template['template_is_active'] ? 'text-bg-primary' : 'text-bg-secondary' ?> ">
                                                            <h4 class="my-0 fw-normal ">
                                                                <?= htmlspecialchars($template['template_name']) ?>
                                                            </h4>
                                                        </div>
                                                        <div class="card-body">
                                                            <p class="card-title"
                                                                <?= $template['template_is_active'] ? '' : ' style="opacity: 50%;"' ?>>
                                                                <?= nl2br(htmlspecialchars($template['template_text'])) ?>
                                                            </p>
                                                            <div classs="buttom-list">

                                                                <button type="button"
                                                                    class="w-100 btn btn-lg btn-outline-primary mb-2 edit-template-btn"
                                                                    data-bs-toggle="modal" data-bs-target="#addTemplateModal"
                                                                    data-template='<?= json_encode([
                                                                                        "id" => $template["template_id"],
                                                                                        "title" => $template["template_name"],
                                                                                        "category_id" => $category["category_id"],
                                                                                        "status" => $template['template_is_active'] ? 'active' : 'inactive',
                                                                                        "content" => $template["template_text"],
                                                                                        "call_variant" => $template["call_variant"] ?? 'any',
                                                                                    ], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>'>
                                                                    ویرایش
                                                                </button>


                                                                <button type="button"
                                                                    class="w-100 btn btn-lg btn-outline-danger mb-2 js-delete-template"
                                                                    data-id="<?= (int)$template['template_id'] ?>"
                                                                    data-title="<?= htmlspecialchars($template['template_name'], ENT_QUOTES, 'UTF-8') ?>">
                                                                    حذف
                                                                </button>

                                                                <button type="button"
                                                                    class="w-100 btn btn-lg btn-outline-secondary js-toggle-template"
                                                                    data-id="<?= (int)$template['template_id'] ?>"
                                                                    data-title="<?= htmlspecialchars($template['template_name'], ENT_QUOTES, 'UTF-8') ?>"
                                                                    data-active="<?= $template['template_is_active'] ? '1' : '0' ?>">
                                                                    <?= $template['template_is_active'] ? 'غیرفعال کردن' : 'فعال کردن' ?>
                                                                </button>


                                                            </div>

                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="col-12">
                                                <div class="alert alert-secondary">
                                                    هیچ الگویی در این دسته‌بندی ثبت نشده است.
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </main>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>




        </div>
    </div>
    <?php
    $categories = fetch_all("SELECT * FROM template_categories ");
    $branches = fetch_all("SELECT * FROM branches ");


    ?>
    <div class="box box-info" style="margin-bottom:10px;">

        <div class="container-fluid">

            <div class="row justify-content-center">

                <div class="col-12  ">

                    <div class="card shadow-sm border-0 rounded-4">

                        <div class="card-header bg-danger text-white rounded-top-4 py-3">

                            <div class="d-flex align-items-center justify-content-between">

                                <div>
                                    <h5 class="mb-1">
                                        تخصیص دسته به شعب
                                    </h5>

                                    <small class="text-white-50">
                                        در این بخش می‌توانید مشخص کنید هر دسته پیامکی برای کدام شعب قابل مشاهده باشد.
                                    </small>
                                </div>

                                <div class="d-none d-md-block">
                                    <span class="badge bg-light text-primary px-3 py-2">
                                        مدیریت دسترسی
                                    </span>
                                </div>

                            </div>

                        </div>

                        <div class="card-body p-4">

                            <form id="categoryBranchForm">

                                <div class="row g-4">

                                    <div class="col-12 col-md-6">

                                        <label for="category_id" class="form-label fw-semibold">
                                            دسته الگو
                                            <span class="text-danger">*</span>
                                        </label>

                                        <select name="category_id" id="category_id" placeholder="انتخاب دسته..."
                                            required>

                                            <option value=""></option>

                                            <?php foreach ($categories as $cat): ?>

                                                <option value="<?= $cat['id'] ?>">
                                                    <?= htmlspecialchars($cat['name']) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>
                                        <div class="form-text">
                                            ابتدا دسته پیامکی موردنظر را انتخاب کنید.
                                        </div>

                                    </div>

                                    <div class="col-12 col-md-6">

                                        <label for="branch_ids" class="form-label fw-semibold">
                                            شعب مجاز
                                        </label>

                                        <select id="branch_ids" name="branch_ids[]" multiple
                                            placeholder="انتخاب شعب...">

                                            <?php foreach ($branches as $branch): ?>

                                                <option value="<?= $branch['id'] ?>">
                                                    <?= htmlspecialchars($branch['branch_name']) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <div class="form-text">
                                            اگر هیچ شعبه‌ای انتخاب نشود، دسته برای همه شعب عمومی خواهد بود.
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
                                            برای محدود کردن دسترسی، شعب موردنظر را انتخاب کنید.
                                            در صورت خالی بودن لیست شعب، این دسته به صورت عمومی در نظر گرفته می‌شود.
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

                                    <button type="submit" class="btn btn-primary px-4" id="saveCategoryBranchesBtn">
                                        ثبت دسترسی
                                    </button>

                                </div>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        </div>
    </div>


    </section>
    <!-- /.content -->
</div>


<!-- /.content-wrapper -->

<!-- Modal: افزودن الگوی پیامک -->
<!-- Modal -->
<div class="modal fade" id="addTemplateModal" tabindex="-1" aria-labelledby="addTemplateModalLabel" aria-hidden="true">
    <!-- اضافه شدن کلاس modal-dialog-scrollable و تنظیم استایل برای موبایل -->
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable custom-modal-mobile">
        <div class="modal-content shadow-lg border-0" style="border-radius: 15px;">

            <!-- Header -->
            <div
                class="modal-header bg-primary text-white d-flex justify-content-between align-items-center flex-row-reverse">
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
                <h5 class="modal-title" id="addTemplateModalLabel">
                    <i class="fas fa-plus-circle me-2"></i> تعریف الگوی پیامک جدید
                </h5>
            </div>

            <form action="" method="POST" id="addTemplateForm" class="d-flex flex-column" style="overflow: hidden;">
                <input type="hidden" name="id" id="templateId">
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">

                        <!-- ردیف اول: عنوان راست / دسته چپ -->
                        <div class="col-md-6 order-1">
                            <label class="form-label fw-bold">عنوان الگو</label>
                            <input type="text" name="title" id="templateTitle" class="form-control"
                                placeholder="مثلاً: خوش‌آمدگویی مشتری" required>
                        </div>

                        <div class="col-md-6 order-2">
                            <label class="form-label fw-bold">دسته‌بندی</label>
                            <select name="category_id" id="templateCategory" class="form-select" required>
                                <option value="">انتخاب کنید...</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= htmlspecialchars($category['id']) ?>" data-key="<?= htmlspecialchars($category['category_key'] ?? ($category['key'] ?? '')) ?>">
                                        <?= htmlspecialchars($category['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12 order-2 d-none" id="callVariantWrap">
                            <label class="form-label fw-bold" for="templateCallVariant">این الگو برای کدام تماس‌گیرنده است؟</label>
                            <select name="call_variant" id="templateCallVariant" class="form-select">
                                <option value="any">همه (مشتری ثبت‌شده و شماره‌ی ناشناس)</option>
                                <option value="known_customer">فقط مشتری ثبت‌شده (نام او جایگزین می‌شود)</option>
                                <option value="unknown_customer">فقط شماره‌ی ناشناس («مشتری گرامی»)</option>
                            </select>
                            <div class="form-text">
                                برای تماس‌گیرنده‌ی آشنا، اگر الگوی «مشتری ثبت‌شده» وجود داشته باشد همان ارسال می‌شود؛ وگرنه الگوی «همه».
                                متغیرهای <code>{{Gender}}</code> و <code>{{Name}}</code> برای مشتری ثبت‌شده مثل «آقا محمدی» و برای ناشناس «مشتری گرامی» پر می‌شوند.
                            </div>
                        </div>

                        <!-- ردیف دوم: متغیرها راست / متن الگو چپ -->
                        <div class="col-lg-4 order-3">
                            <label class="form-label fw-bold">متغیرهای الگو</label>

                            <div class="input-group">
                                <select id="templateVariableSelect" class="form-select">
                                    <option value="">انتخاب متغیر...</option>
                                    <?php foreach ($templateVariables as $v): ?>
                                        <?php $token = '{{' . $v['key'] . '}}'; ?>
                                        <option value="<?= htmlspecialchars($token) ?>">
                                            <?= htmlspecialchars($v['label']) ?> - <?= htmlspecialchars($token) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <button type="button" class="btn btn-outline-primary"
                                    onclick="insertSelectedVariable()">
                                    انتقال
                                </button>
                            </div>

                            <div class="form-text mt-2">
                                با انتخاب متغیر و زدن «انتقال»، متغیر در محل مکان‌نما داخل متن درج می‌شود.
                            </div>

                            <div class="mt-3">
                                <div class="fw-bold mb-2">متغیرهای سریع:</div>
                                <div class="d-flex flex-wrap gap-1">
                                    <!-- اضافه شدن فلکس برای چیدمان بهتر بجز margin -->
                                    <?php foreach (array_slice($templateVariables, 0, 8) as $v): ?>
                                        <?php $token = '{{' . $v['key'] . '}}'; ?>
                                        <span class="badge bg-light text-dark border p-2" style="cursor:pointer"
                                            onclick="insertVar('<?= htmlspecialchars($token, ENT_QUOTES) ?>')">
                                            + <?= htmlspecialchars($v['label']) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-8 order-4">
                            <label class="form-label fw-bold">متن الگو</label>
                            <textarea name="content" id="templateContent" class="form-control" rows="10"
                                placeholder="متن خود را اینجا بنویسید..." required
                                style="min-height: 200px;"></textarea>
                        </div>

                    </div>
                </div>

                <!-- Footer: راست وضعیت / چپ دکمه‌ها -->
                <div class="modal-footer bg-light d-flex align-items-center justify-content-between">

                    <!-- سمت راست: فعال/غیرفعال -->
                    <div class="d-flex align-items-center gap-2 gap-md-3">
                        <div class="fw-bold d-none d-sm-inline">وضعیت الگو:</div>

                        <div class="btn-group" role="group" aria-label="Template status">
                            <input type="radio" class="btn-check" name="status" id="statusActive" value="active"
                                checked>
                            <label class="btn btn-outline-success" for="statusActive">فعال</label>

                            <input type="radio" class="btn-check" name="status" id="statusInactive" value="inactive">
                            <label class="btn btn-outline-danger" for="statusInactive">غیرفعال</label>
                        </div>
                    </div>

                    <!-- سمت چپ: انصراف / ذخیره -->
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                        <button type="submit" class="btn btn-primary px-4" id="templateSubmitBtn">ذخیره</button>
                    </div>
                </div>
                <input type="hidden" name="_csrf_token"
                    value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            </form>

        </div>
    </div>
</div>

<form id="templateActionForm" method="POST" style="display:none;">
    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="id" id="actionTemplateId">
</form>

<script src="<?= BASE_URL ?>build/js/tom-select.complete.min.js"></script>

<script src="<?= BASE_URL ?>build/js/pages/sms-templates.js"></script>




<?php
require_once BASE_PATH . '/app/views/includes/footer.php';
?>