<?php
require_once BASE_PATH . '/app/views/includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/pages/social-platforms.css" />



<div class="row g-4">
    <!-- ================= جدول مدیریت کمپین‌ها ================= -->
    <div class="col-12 mt-4">
        <div class="card">

            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="fw-bold">
                    بانک کمپین‌ها
                </div>

                <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#campaignModal"
                    data-mode="create">

                    افزودن کمپین

                </button>
            </div>

            <div class="card-body p-0">

                <div class="table-responsive">

                    <table id="campaignsTable" data-table-tools class="table table-hover align-middle mb-0">

                        <thead class="table-light">

                            <tr>

                                <th>#</th>

                                <th>نام کمپین</th>

                                <th>کد رهگیری</th>

                                <th>توضیحات</th>

                                <th>تاریخ ایجاد</th>

                                <th class="text-end">
                                    عملیات
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($campaignsRows as $index => $campaign): ?>

                            <?php

                                $campaignJson = htmlspecialchars(
                                    json_encode([
                                        'id' => $campaign['id'],
                                        'name' => $campaign['name'],
                                        'tracking_code' => $campaign['tracking_code'],
                                        'description' => $campaign['description'],
                                        'created_at' => $campaign['created_at']
                                    ], JSON_UNESCAPED_UNICODE),
                                    ENT_QUOTES
                                );

                                ?>

                            <tr>

                                <td>
                                    <?= $index + 1 ?>
                                </td>

                                <td>

                                    <span class="fw-bold">

                                        <?= htmlspecialchars(
                                                $campaign['name']
                                            ) ?>

                                    </span>

                                </td>

                                <td dir="ltr" class="text-start">

                                    <code>
                                            <?= htmlspecialchars(
                                                $campaign['tracking_code']
                                            ) ?>
                                        </code>

                                </td>

                                <td>

                                    <span class="text-muted small">

                                        <?= htmlspecialchars(
                                                $campaign['description']
                                                    ?: 'تعریف نشده'
                                            ) ?>

                                    </span>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                            $campaign['created_at']
                                        ) ?>

                                </td>

                                <td class="text-end">

                                    <div class="btn-group btn-group-sm">
                                        <a href="/Link_Analytics?campaign_id=<?= $campaign['id'] ?>"
                                            class="btn btn-outline-info" title="مشاهده آمار و تحلیل">
                                            <i class="fa fa-chart-bar me-1"></i> آنالیز
                                        </a>

                                        <button class="btn btn-outline-primary" data-bs-toggle="modal"
                                            data-bs-target="#campaignModal" data-mode="edit"
                                            data-campaign="<?= $campaignJson ?>">

                                            ویرایش

                                        </button>

                                        <button class="btn btn-outline-danger btn-delete-campaign"
                                            data-id="<?= $campaign['id'] ?>">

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

        </div>
    </div>
    <!-- ================= بانک محل‌های انتشار ================= -->

    <div class="col-12 mt-6">

        <div class="card">

            <div class="card-header d-flex justify-content-between align-items-center">

                <div class="fw-bold">
                    بانک محل‌های انتشار
                </div>

                <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#publishTargetModal"
                    data-mode="create">

                    افزودن محل انتشار

                </button>

            </div>


            <div class="card-body p-0">

                <div class="table-responsive">

                    <table id="publishTargetsTable" data-table-tools class="table table-hover align-middle mb-0">

                        <thead class="table-light">

                            <tr>

                                <th>#</th>

                                <th>
                                    عنوان انتشار
                                </th>

                                <th>
                                    کد رهگیری
                                </th>

                                <th>
                                    توضیحات
                                </th>

                                <th>
                                    تاریخ ایجاد
                                </th>

                                <th class="text-end">
                                    عملیات
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php foreach ($publishTargetsRows as $index => $target): ?>

                            <?php

                                $targetJson = htmlspecialchars(
                                    json_encode(
                                        [
                                            'id' => $target['id'],
                                            'name' => $target['name'],
                                            'tracking_code' => $target['tracking_code'],
                                            'description' => $target['description'],
                                        ],
                                        JSON_UNESCAPED_UNICODE
                                    ),
                                    ENT_QUOTES
                                );

                                ?>

                            <tr>

                                <td>
                                    <?= $index + 1 ?>
                                </td>


                                <td>

                                    <span class="fw-bold">

                                        <?= htmlspecialchars($target['name']) ?>

                                    </span>

                                </td>


                                <td dir="ltr" class="text-start">

                                    <code>

                                            <?= htmlspecialchars($target['tracking_code']) ?>

                                        </code>

                                </td>


                                <td>

                                    <span class="text-muted small">

                                        <?= htmlspecialchars(
                                                $target['description'] ?: 'تعریف نشده'
                                            ) ?>

                                    </span>

                                </td>


                                <td dir="ltr">

                                    <?= htmlspecialchars(
                                            $target['created_at']
                                        ) ?>

                                </td>


                                <td class="text-end">

                                    <div class="btn-group btn-group-sm">
                                        <a href="/Link_Analytics?publish_target_id=<?= (int)$target['id'] ?>"
                                            class="btn btn-outline-info" title="مشاهده آمار و تحلیل">
                                            <i class="fa fa-chart-bar me-1"></i> آنالیز
                                        </a>
                                        <button class="btn btn-outline-primary" data-bs-toggle="modal"
                                            data-bs-target="#publishTargetModal" data-mode="edit"
                                            data-target='<?= $targetJson ?>'>

                                            ویرایش

                                        </button>


                                        <button class="btn btn-outline-danger btn-delete-publish-target"
                                            data-id="<?= (int)$target['id'] ?>">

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

        </div>

    </div>

</div>
<!-- فرم‌های اکشن مخفی جهت حذف با توکن CSRF -->
<form id="socialActionForm" method="post">
    <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
    <input type="hidden" id="actionItemId" name="id">
</form>


<!-- ================= مودال ثبت و ویرایش کمپین ================= -->

<div class="modal fade" id="campaignModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

                <h5 id="campaignModalTitle" class="modal-title">

                    ثبت کمپین جدید

                </h5>

                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                </button>

            </div>

            <form id="campaignForm" method="post">

                <div class="modal-body">

                    <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

                    <input type="hidden" id="campaignId" name="id">


                    <!-- نام کمپین -->

                    <div class="mb-3">

                        <label class="form-label">
                            نام کمپین
                        </label>

                        <input type="text" class="form-control" id="campaignName" name="name"
                            placeholder="مثال: کمپین زمستانه" maxlength="150" required>

                    </div>


                    <!-- کد رهگیری -->

                    <div class="mb-3">

                        <label class="form-label">
                            کد رهگیری کمپین
                        </label>

                        <input type="text" class="form-control text-start" id="campaignTrackingCode"
                            name="tracking_code" placeholder="مثال: win" maxlength="50" dir="ltr" required>

                        <div class="form-text">

                            فقط حروف انگلیسی، عدد، خط تیره و زیرخط مجاز است.

                        </div>

                    </div>


                    <!-- توضیحات -->

                    <div class="mb-3">

                        <label class="form-label">
                            توضیحات
                        </label>

                        <textarea class="form-control" id="campaignDescription" name="description" rows="3"
                            placeholder="توضیحات کمپین..."></textarea>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">

                        انصراف

                    </button>

                    <button type="submit" class="btn btn-primary" id="campaignSubmitBtn">

                        ایجاد

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>
<!-- ================= مودال ثبت و ویرایش محل انتشار ================= -->

<div class="modal fade" id="publishTargetModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">


            <div class="modal-header">

                <h5 id="publishTargetModalTitle" class="modal-title">

                    ثبت محل انتشار جدید

                </h5>


                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">

                </button>

            </div>


            <form id="publishTargetForm" method="post">

                <div class="modal-body">


                    <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">


                    <input type="hidden" id="publishTargetId" name="id">


                    <!-- عنوان -->

                    <div class="mb-3">

                        <label class="form-label">

                            عنوان انتشار

                        </label>


                        <input type="text" class="form-control" id="publishTargetName" name="name"
                            placeholder="مثال: انتشار با پیامک" maxlength="100" required>

                    </div>


                    <!-- کد رهگیری -->

                    <div class="mb-3">

                        <label class="form-label">

                            کد رهگیری انتشار

                        </label>


                        <input type="text" class="form-control text-start" id="publishTargetTrackingCode"
                            name="tracking_code" placeholder="مثال: sms" maxlength="50" required dir="ltr">


                        <div class="form-text">

                            فقط حروف انگلیسی، عدد، خط تیره و زیرخط مجاز است.

                        </div>

                    </div>


                    <!-- توضیحات -->

                    <div class="mb-3">

                        <label class="form-label">

                            توضیحات

                        </label>


                        <input type="text" class="form-control" id="publishTargetDescription" name="description"
                            placeholder="مثال: لینک‌های منتشرشده از طریق پیامک" maxlength="255">

                    </div>


                </div>


                <div class="modal-footer">

                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">

                        انصراف

                    </button>


                    <button type="submit" class="btn btn-primary" id="publishTargetSubmitBtn">

                        ایجاد

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<?php
require_once BASE_PATH . '/app/views/includes/footer.php';

?>
<!-- اسکریپت مربوط به انتخاب شعب کاربر  -->

<script src="<?= BASE_URL ?>build/js/tom-select.complete.min.js"></script>

<script src="<?= BASE_URL ?>build/js/components/table-tools.js"></script>
<script src="<?= BASE_URL ?>build/js/pages/Campaigns_Publish_Target.js"></script>