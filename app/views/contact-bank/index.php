<?php
require_once BASE_PATH . '/app/views/includes/header.php';
$statusLabels = [
    'unchecked' => 'بررسی‌نشده',
    'in_club' => 'موجود در باشگاه',
    'no_data' => 'بدون اطلاعات',
];
?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/pages/contact-bank.css">
<div class="contact-bank-page">
    <div class="contact-bank-heading">
        <div>
            <h2>بانک اطلاعات مخاطبان</h2>
            <p>مخاطبان قابل دسترس برای استان و شهر شعبه انتخاب‌شده</p>
        </div>
        <?php if ($branch): ?>
            <span class="contact-bank-branch"><?= htmlspecialchars($branch['branch_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($branch['region_name'], ENT_QUOTES, 'UTF-8') ?><?= !empty($branch['city_name']) ? ' / ' . htmlspecialchars($branch['city_name'], ENT_QUOTES, 'UTF-8') : '' ?></span>
        <?php endif; ?>
    </div>

    <form method="get" action="/contact-bank" class="contact-bank-filters">
        <label>شعبه
            <select name="branch_id" class="form-select" required>
                <option value="">انتخاب شعبه</option>
                <?php foreach ($branchesRows as $item): ?>
                    <option value="<?= (int)$item['id'] ?>" <?= (int)$item['id'] === (int)$branchId ? 'selected' : '' ?>>
                        <?= htmlspecialchars($item['branch_name'] . ' (' . $item['region_name'] . (!empty($item['city_name']) ? ' - ' . $item['city_name'] : '') . ')', ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>گروه مخاطبان
            <select name="group_id" class="form-select" <?= !$groups ? 'disabled' : '' ?>>
                <option value="">انتخاب گروه</option>
                <?php foreach ($groups as $item): ?>
                    <option value="<?= (int)$item['id'] ?>" <?= (int)$item['id'] === (int)$groupId ? 'selected' : '' ?>>
                        <?= htmlspecialchars($item['organization_name'], ENT_QUOTES, 'UTF-8') ?>
                        · <?= htmlspecialchars($item['region_name'], ENT_QUOTES, 'UTF-8') ?><?= !empty($item['city_name']) ? ' / ' . htmlspecialchars($item['city_name'], ENT_QUOTES, 'UTF-8') : ' / کل استان' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>وضعیت بررسی
            <select name="status" class="form-select">
                <option value="">همه وضعیت‌ها</option>
                <?php foreach ($statusLabels as $key => $label): ?>
                    <option value="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" <?= $status === $key ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="btn btn-primary" type="submit">نمایش مخاطبان</button>
    </form>

    <?php if (!$branch): ?>
        <div class="contact-bank-empty">برای حساب شما شعبه فعالی با دسترسی استانی تعریف نشده است.</div>
    <?php elseif (!$groups): ?>
        <div class="contact-bank-empty">در حال حاضر گروهی برای شهر این شعبه یا کل استان آن ثبت نشده است.</div>
    <?php elseif (!$groupId): ?>
        <div class="contact-bank-empty">برای نمایش مخاطبان، یک گروه انتخاب کنید.</div>
    <?php else: ?>
        <div class="contact-bank-summary">
            <span>تعداد مخاطبان: <strong><?= number_format($totalNumbers) ?></strong></span>
            <span>صفحه <?= number_format($page) ?> از <?= number_format($totalPages) ?></span>
            <?php if ($canManage): ?><span>برای انتقال مخاطب به باشگاه، ابتدا شماره را بررسی و سپس جزئیات را ذخیره کنید.</span><?php endif; ?>
        </div>
        <div class="table-responsive contact-bank-table-wrap">
            <table class="table table-hover align-middle contact-bank-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>شماره موبایل</th>
                        <th>نام مخاطب</th>
                        <th>سازمان</th>
                        <th>جنسیت</th>
                        <th>رده سنی</th>
                        <th>استان / شهر</th>
                        <th>وضعیت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($numbers as $index => $number): ?>
                    <?php
                    $contactPayload = htmlspecialchars(json_encode([
                        'id' => (int)$number['id'],
                        'phone' => $number['normalized_phone'],
                        'name' => $number['display_name'] ?? '',
                        'gender' => $number['display_gender'] ?? 'نامشخص',
                        'age_group' => $number['display_age_group'] ?? 'نامشخص',
                        'region_id' => (int)$number['region_id'],
                        'city_id' => $number['city_id'] !== null ? (int)$number['city_id'] : '',
                        'master_organization_id' => $number['master_organization_id'] !== null ? (int)$number['master_organization_id'] : '',
                    ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                    $contactStatus = $number['contact_status'] ?? 'unchecked';
                    ?>
                    <tr>
                        <td><?= (($page - 1) * $perPage) + $index + 1 ?></td>
                        <td class="contact-bank-phone" dir="ltr"><?= htmlspecialchars($number['normalized_phone'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($number['display_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($number['master_organization_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($number['display_gender'] ?? 'نامشخص', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($number['display_age_group'] ?? 'نامشخص', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($number['region_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?><?= !empty($number['city_name']) ? ' / ' . htmlspecialchars($number['city_name'], ENT_QUOTES, 'UTF-8') : '' ?></td>
                        <td><span class="contact-bank-status status-<?= htmlspecialchars($contactStatus, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$contactStatus] ?? 'بررسی‌نشده', ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td>
                            <div class="contact-bank-actions">
                                <?php if ($canManage): ?>
                                    <button type="button" class="btn btn-sm btn-outline-info" data-contact-check="<?= (int)$number['id'] ?>">بررسی شماره</button>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-contact-details="<?= $contactPayload ?>">جزئیات</button>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$numbers): ?>
                    <tr><td colspan="9" class="text-center py-4">برای این فیلتر مخاطبی پیدا نشد.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="contact-bank-pagination" aria-label="صفحه‌بندی مخاطبان">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php $query = http_build_query(['branch_id'=>$branchId,'group_id'=>$groupId,'status'=>$status,'page'=>$p]); ?>
                    <a class="<?= $p === $page ? 'active' : '' ?>" href="/contact-bank?<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>"><?= $p ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php if ($canManage): ?>
<div class="modal fade" id="contactDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form id="contactDetailsForm">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="operation" value="save_contact">
                <input type="hidden" name="number_id" id="contactNumberId">
                <input type="hidden" name="branch_id" value="<?= (int)$branchId ?>">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">جزئیات مخاطب</h5>
                        <div class="contact-bank-modal-phone" id="contactModalPhone" dir="ltr"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="contactCustomerName">نام و نام خانوادگی</label>
                            <input class="form-control" id="contactCustomerName" name="customer_name" maxlength="100" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="contactMasterOrganization">سازمان</label>
                            <select class="form-select" id="contactMasterOrganization" name="master_organization_id">
                                <option value="">انتخاب سازمان</option>
                                <?php foreach ($masterOrganizations as $org): ?>
                                    <option value="<?= (int)$org['id'] ?>"><?= htmlspecialchars($org['organization_name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="contactGender">جنسیت</label>
                            <select class="form-select" id="contactGender" name="gender">
                                <option>نامشخص</option><option>آقا</option><option>خانم</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="contactAgeGroup">رده سنی</label>
                            <select class="form-select" id="contactAgeGroup" name="age_group">
                                <option>نامشخص</option><option>جوان</option><option>میانسال</option><option>کهنسال</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="contactRegion">استان</label>
                            <select class="form-select" id="contactRegion" name="region_id" required>
                                <?php foreach ($regions as $region): ?>
                                    <option value="<?= (int)$region['id'] ?>"><?= htmlspecialchars($region['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="contactCity">شهر</label>
                            <select class="form-select" id="contactCity" name="city_id">
                                <option value="">بدون انتخاب شهر</option>
                                <?php foreach ($cities as $city): ?>
                                    <option value="<?= (int)$city['id'] ?>" data-region-id="<?= (int)$city['region_id'] ?>"><?= htmlspecialchars($city['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <p class="small text-muted mt-3 mb-0">با ذخیره، اطلاعات باشگاه مشتریان نیز ایجاد یا بروزرسانی می‌شود و این مخاطب به رکورد مشتری متصل خواهد شد.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" class="btn btn-primary" id="contactSaveButton">ذخیره و انتقال به باشگاه مشتریان</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="<?= BASE_URL ?>build/js/pages/contact-bank.js"></script>
<?php endif; ?>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
