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
            <p>مخاطبان استان‌ها و شهرهای مجاز شما</p>
        </div>
    </div>

    <form method="get" action="/contact-bank" class="contact-bank-filters">
        <label>استان
            <select name="region_id" class="form-select">
                <option value="">همه استان‌های مجاز</option>
                <?php foreach ($regions as $item): ?>
                    <option value="<?= (int)$item['id'] ?>" <?= (int)$item['id'] === (int)$regionId ? 'selected' : '' ?>>
                        <?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>شهر
            <select name="city_id" class="form-select">
                <option value="">همه شهرهای مجاز</option>
                <?php foreach ($cities as $item): ?>
                    <option value="<?= (int)$item['id'] ?>" data-region-id="<?= (int)$item['region_id'] ?>" <?= (int)$item['id'] === (int)$cityId ? 'selected' : '' ?>>
                        <?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>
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

    <?php if (!$regionIds): ?>
        <div class="contact-bank-empty">برای حساب شما محدوده جغرافیایی فعالی تعریف نشده است.</div>
    <?php elseif (!$groups): ?>
        <div class="contact-bank-empty">در حال حاضر گروهی برای استان یا شهر انتخاب‌شده ثبت نشده است.</div>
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
                        <th>قرارداد مرتبط</th>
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
                        'region_id' => (int)$number['display_region_id'],
                        'city_id' => $number['display_city_id'] !== null ? (int)$number['display_city_id'] : '',
                        'contract_id' => $number['contract_id'] !== null ? (int)$number['contract_id'] : '',
                    ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                    $contactStatus = $number['contact_status'] ?? 'unchecked';
                    ?>
                    <tr>
                        <td><?= (($page - 1) * $perPage) + $index + 1 ?></td>
                        <td class="contact-bank-phone" dir="ltr"><?= htmlspecialchars($number['normalized_phone'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($number['display_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($number['related_contract_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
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
                    <?php $query = http_build_query(['region_id'=>$regionId,'city_id'=>$cityId,'group_id'=>$groupId,'status'=>$status,'page'=>$p]); ?>
                    <a class="<?= $p === $page ? 'active' : '' ?>" href="/contact-bank?<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>"><?= $p ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php if ($canManage): ?>
<div class="modal fade" id="contactDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="contactDetailsForm">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="number_id" id="contactNumberId">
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
                            <label class="form-label" for="contactMasterOrganization">قرارداد مرتبط</label>
                            <select class="form-select" id="contactMasterOrganization" name="contract_id" required>
                                <option value="">انتخاب قرارداد</option>
                                <?php foreach ($contracts as $contract): ?>
                                    <option value="<?= (int)$contract['id'] ?>"
                                        data-region-id="<?= $contract['region_id'] !== null ? (int)$contract['region_id'] : '' ?>"
                                        data-contract-type="<?= htmlspecialchars($contract['contract_type'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($contract['organization_name'], ENT_QUOTES, 'UTF-8') ?>
                                        (<?= $contract['contract_type'] === 'national' ? 'سراسری' : htmlspecialchars($contract['region_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>)
                                    </option>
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
                    <?php $interestPhoneSource = '#contactModalPhone'; include BASE_PATH . '/app/views/includes/interests.php'; ?>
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

<div class="modal fade" id="contactSmsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered sms-phone-modal">
        <div class="modal-content sms-phone-frame">
            <div class="sms-phone-header">
                <div>
                    <strong>ارسال پیامک</strong>
                    <small id="contactSmsRecipient">یک مخاطب انتخاب شده</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="sms-phone-body">
                <div class="mb-3">
                    <label class="form-label fw-bold" for="contactSmsStore">انتخاب فروشگاه</label>
                    <select class="form-select" id="contactSmsStore" required>
                        <option value="">انتخاب فروشگاه از استان شعبه شما</option>
                        <?php foreach ($smsStores as $store): ?>
                            <option value="<?= (int)$store['id'] ?>" data-city-id="<?= (int)($store['city_id'] ?? 0) ?>">
                                <?= htmlspecialchars($store['branch_name'] . (!empty($store['city_name']) ? ' (' . $store['city_name'] . ')' : ''), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">فروشگاه شهر مخاطب به‌صورت خودکار انتخاب می‌شود؛ در صورت نیاز می‌توانید آن را تغییر دهید.</small>
                </div>
                <hr>
                <div class="mb-3">
                    <label class="form-label fw-bold mb-2">انتخاب پنل ارسال</label>
                    <div id="contactSmsAccountList" class="sms-account-list"></div>
                </div>
                <hr>
                <div class="sms-search-box mb-3">
                    <input type="text" class="form-control" id="contactSmsTemplateSearch" placeholder="جستجوی الگو...">
                </div>
                <div id="contactSmsTemplateList" class="sms-template-list"></div>
            </div>
            <div class="sms-phone-footer">
                <button type="button" class="btn btn-light w-100 mb-2" data-bs-dismiss="modal">انصراف</button>
                <button type="button" class="btn btn-primary w-100" id="contactSmsSendButton" disabled>ارسال پیامک</button>
            </div>
        </div>
    </div>
</div>
<script type="application/json" id="contactBankSmsOptions"><?= json_encode([
    'accounts' => $smsAccounts,
    'templates' => $contactBankTemplates
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>

<script src="<?= BASE_URL ?>build/js/pages/contact-bank.js" defer></script>
<?php endif; ?>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
