<?php
require_once BASE_PATH . '/app/views/includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/pages/social-platforms.css" />



<div class="row g-4">
    <!-- ================= جدول مدیریت پلتفرم‌ها ================= -->
    <div class="col-12 mt-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="fw-bold">پلتفرم‌های اجتماعی</div>
                <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#platformModal"
                    data-mode="create">
                    افزودن پلتفرم
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="socialPlatformsTable" data-table-tools class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>نام فارسی</th>
                                <th>نام انگلیسی</th>
                                <th>آیکون</th>
                                <th>وضعیت</th>
                                <th class="text-end">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($platformsRows as $index => $platform): ?>
                            <?php
                                $platformJson = htmlspecialchars(json_encode([
                                    'id' => $platform['id'],
                                    'name_fa' => $platform['name_fa'],
                                    'name_en' => $platform['name_en'],
                                    'icon' => $platform['icon'],
                                    'is_active' => $platform['is_active']
                                ], JSON_UNESCAPED_UNICODE), ENT_QUOTES);
                                ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($platform['name_fa']) ?></td>
                                <td><?= htmlspecialchars($platform['name_en']) ?></td>
                                <td><i class="<?= htmlspecialchars($platform['icon'] ?: 'bi bi-link') ?> fs-5"></i></td>
                                <td>
                                    <span class="badge bg-<?= $platform['is_active'] ? 'success' : 'secondary' ?>">
                                        <?= $platform['is_active'] ? 'فعال' : 'غیرفعال' ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary" data-bs-toggle="modal"
                                            data-bs-target="#platformModal" data-mode="edit"
                                            data-platform='<?= $platformJson ?>'>ویرایش</button>
                                        <button class="btn btn-outline-danger btn-delete-platform"
                                            data-id="<?= $platform['id'] ?>">حذف</button>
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

    <!-- ================= جدول مدیریت لینک‌ها (با ستون توضیحات شعب متصل) ================= -->
    <div class="col-md-4">
        <label class="form-label">فیلتر پلتفرم‌ها</label>

        <select id="filterPlatform" class="form-select">
            <option value="">همه پلتفرم‌ها</option>

            <?php foreach ($platformsRows as $platform): ?>
            <option value="<?= htmlspecialchars($platform['name_fa']) ?>">
                <?= htmlspecialchars($platform['name_fa']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12 mt-6">
        <div class="card">

            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="fw-bold">بانک لینک‌های شبکه مجازی</div>
                <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#linkModal"
                    data-mode="create">
                    افزودن لینک پلتفرم
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="socialLinksTable" data-table-tools class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>پلتفرم</th>
                                <th>آدرس لینک</th>
                                <th>کد کوتاه</th>
                                <th>توصیف شعب مرتبط</th>
                                <th>وضعیت</th>
                                <th class="text-end">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($linksRows as $index => $link): ?>
                            <?php
                                $linkJson = htmlspecialchars(json_encode([
                                    'id' => $link['id'],
                                    'platform_id' => $link['platform_id'],
                                    'link_value' => $link['link_value'],
                                    'short_code' => $link['short_code'],
                                    'description' => $link['description'],
                                    'is_active' => $link['is_active']
                                ], JSON_UNESCAPED_UNICODE), ENT_QUOTES);
                                ?>
                            <tr data-platform="<?= htmlspecialchars($link['platform_name_fa']) ?>">
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($link['platform_name_fa']) ?></td>
                                <td dir="ltr" class="text-start">
                                    <a href="<?= htmlspecialchars($link['link_value']) ?>" target="_blank"
                                        class="text-decoration-none">
                                        <?= htmlspecialchars($link['link_value']) ?>
                                    </a>
                                </td>
                                <td dir="ltr" class="text-start">
                                    <code>
                                            <?= htmlspecialchars($link['short_code']) ?>
                                        </code>
                                </td>
                                <td>
                                    <span
                                        class="text-muted small"><?= htmlspecialchars($link['description'] ?: 'تعریف نشده') ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $link['is_active'] ? 'success' : 'secondary' ?>">
                                        <?= $link['is_active'] ? 'فعال' : 'غیرفعال' ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="/Link_Analytics?social_link_id=<?= $link['id'] ?>"
                                            class="btn btn-outline-info" title="مشاهده آمار و تحلیل">
                                            <i class="fa fa-chart-bar me-1"></i> آنالیز
                                        </a>
                                        <button class="btn btn-outline-primary" data-bs-toggle="modal"
                                            data-bs-target="#linkModal" data-mode="edit"
                                            data-link='<?= $linkJson ?>'>ویرایش</button>
                                        <button class="btn btn-outline-danger btn-delete-link"
                                            data-id="<?= $link['id'] ?>">حذف</button>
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

    <!-- ================= جدول تخصیص لینک‌ها به شعب ================= -->
    <div class="col-md-4">
        <label class="form-label">فیلتر شعبه</label>

        <select id="filterBranch" class="form-select">
            <option value="">همه شعب</option>

            <?php foreach ($branches as $branch): ?>
            <option value="<?= htmlspecialchars($branch['branch_name']) ?>">
                <?= htmlspecialchars($branch['branch_name']) ?>
            </option>
            <?php endforeach; ?>

        </select>
    </div>
    <div class="col-12 mt-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="fw-bold">تخصیص لینک‌ها به شعب</div>
                <button class="btn btn-danger  btn-sm" data-bs-toggle="modal" data-bs-target="#assignModal">
                    تخصیص لینک جدید به شعبه
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="socialAssignmentsTable" data-table-tools class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>نام شعبه</th>
                                <th>پلتفرم متصل</th>
                                <th>لینک اختصاص یافته</th>
                                <th>تگ توضیحی لینک</th>
                                <th class="text-end">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignmentsRows as $index => $assign): ?>
                            <tr data-branch="<?= htmlspecialchars($assign['branch_name']) ?>">
                                <td><?= $index + 1 ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($assign['branch_name']) ?></td>
                                <td>
                                    <i class="<?= htmlspecialchars($assign['icon'] ?: 'bi bi-link') ?> me-1"></i>
                                    <?= htmlspecialchars($assign['platform_name_fa']) ?>
                                </td>
                                <td dir="ltr" class="text-start"><?= htmlspecialchars($assign['link_value']) ?></td>
                                <td><span
                                        class="badge bg-light text-dark"><?= htmlspecialchars($assign['description'] ?: '-') ?></span>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-danger btn-delete-assign"
                                        data-branch-id="<?= (int)$assign['branch_id'] ?>"
                                        data-social-link-id="<?= (int)$assign['social_link_id'] ?>">
                                        لغو تخصیص
                                    </button>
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
<!-- ۱. مودال ثبت و ویرایش پلتفرم -->
<div class="modal fade" id="platformModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="platformModalTitle" class="modal-title">ایجاد پلتفرم جدید</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="platformForm" method="post" action="/Social-Media/save-platform">
                <div class="modal-body">
                    <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" id="platformId" name="id">

                    <div class="mb-3">
                        <label class="form-label">نام فارسی</label>
                        <input type="text" class="form-control" id="platformNameFa" name="name_fa" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">نام انگلیسی</label>
                        <input type="text" class="form-control" id="platformNameEn" name="name_en" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">آیکون (Bootstrap Icons class)</label>
                        <input type="text" class="form-control text-start" id="platformIcon" name="icon"
                            placeholder="مثال: bi bi-instagram">
                    </div>
                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" id="platformStatus" name="is_active" value="1"
                            checked>
                        <label class="form-check-label" for="platformStatus">پلتفرم فعال باشد</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" class="btn btn-primary" id="platformSubmitBtn">ذخیره</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- ۲. مودال ثبت و ویرایش لینک -->
<div class="modal fade" id="linkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="linkModalTitle" class="modal-title">ثبت لینک جدید</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="linkForm" method="post" action="/Social-Media/save-link">
                <div class="modal-body">
                    <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" id="linkId" name="id">

                    <div class="mb-3">
                        <label class="form-label">پلتفرم اجتماعی</label>
                        <select class="form-select" id="linkPlatformId" name="platform_id" required>
                            <option value="">انتخاب کنید...</option>
                            <?php foreach ($platformsRows as $platform): ?>
                            <?php if ($platform['is_active']): ?>
                            <option value="<?= $platform['id'] ?>"><?= htmlspecialchars($platform['name_fa']) ?>
                            </option>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">آدرس لینک (URL)</label>
                        <input type="url" class="form-control text-start" id="linkValue" name="link_value"
                            placeholder="https://instagram.com/username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">کد کوتاه لینک</label>

                        <input type="text" class="form-control text-start" id="linkShortCode" name="short_code"
                            placeholder="مثال: tel_gil" maxlength="50" required dir="ltr">

                        <div class="form-text">
                            فقط حروف انگلیسی، عدد، خط تیره و زیرخط مجاز است.
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">توصیف شعب مرتبط (صرفاً جهت اطلاع اپراتور)</label>
                        <input type="text" class="form-control" id="linkBranchTags" name="description"
                            placeholder="مثال: مخصوص شعب تهران و حومه یا عمومی">
                    </div>
                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" id="linkStatus" name="is_active" value="1"
                            checked>
                        <label class="form-check-label" for="linkStatus">لینک فعال باشد</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" class="btn btn-primary" id="linkSubmitBtn">ذخیره</button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- مودال تخصیص یک لینک به چند شعبه -->
<div class="modal fade" id="assignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="assignModalTitle" class="modal-title">تخصیص لینک به چند شعبه</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button>
            </div>
            <form id="assignForm" method="post">
                <div class="modal-body">
                    <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
                    <div class="mb-3">
                        <label class="form-label" for="assignPlatformId">۱. انتخاب پلتفرم</label>
                        <select class="form-select" id="assignPlatformId" name="platform_id" required>
                            <option value="">ابتدا پلتفرم را انتخاب کنید...</option>
                            <?php foreach ($platformsRows as $platform): ?>
                                <?php if ((int)$platform['is_active'] === 1): ?>
                                    <option value="<?= (int)$platform['id'] ?>"><?= htmlspecialchars($platform['name_fa']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="assignSocialLinkId">۲. انتخاب لینک</label>
                        <select class="form-select" id="assignSocialLinkId" name="social_link_id" required disabled>
                            <option value="">ابتدا پلتفرم را انتخاب کنید...</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="assignBranchIds">۳. انتخاب شعب (چند انتخابی)</label>
                        <select class="form-select" id="assignBranchIds" name="branch_ids[]" multiple required disabled></select>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <button type="button" class="btn btn-outline-success btn-sm" id="assignSelectAllBranches" disabled>
                                انتخاب همه شعب
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="assignClearBranches" disabled>
                                حذف انتخاب‌ها
                            </button>
                        </div>
                        <div class="form-text">برای پیدا کردن شعبه، نام آن را جستجو کنید و یک یا چند مورد را انتخاب کنید.</div>
                        <div id="assignBranchesEmpty" class="small text-muted mt-2" hidden>شعبه واجد شرایطی برای این پلتفرم باقی نمانده است.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" class="btn btn-primary" id="assignSubmitBtn" disabled>تخصیص لینک به شعب انتخاب‌شده</button>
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
<script src="<?= BASE_URL ?>build/js/pages/social-platforms.js"></script>


<script>
const filterBranch = createSearchSelect(
    '#filterBranch',
    'جستجوی شعبه...'
);

const filterPlatform = createSearchSelect(
    '#filterPlatform',
    'جستجوی پلتفرم...'
);


filterPlatform.on('change', value => {
    window.TableTools?.setFilter('#socialLinksTable', row =>
        !value || row.dataset.platform === value
    );
});
filterBranch.on('change', value => {
    window.TableTools?.setFilter('#socialAssignmentsTable', row =>
        !value || row.dataset.branch === value
    );
});
</script>