<?php
require_once BASE_PATH . '/app/views/includes/header.php';
$todayJalali = gregorian_to_jalali(
  date('Y'),
  date('m'),
  date('d'),
  '/'
);

function bulk_h($value): string
{
  return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function bulk_render_pagination(int $page, int $totalPages, string $pageKey, string $tab): string
{
    if ($totalPages <= 1) return '';
    $pages = [1];
    for ($p = max(2, $page - 2); $p <= min($totalPages - 1, $page + 2); $p++) $pages[] = $p;
    if ($totalPages > 1) $pages[] = $totalPages;
    $pages = array_values(array_unique($pages));
    $html = '<nav class="mt-3" aria-label="صفحه‌بندی جدول"><ul class="pagination pagination-sm justify-content-center flex-wrap">';
    $query = $_GET;
    $query['tab'] = $tab;
    $query[$pageKey] = max(1, $page - 1);
    $html .= '<li class="page-item' . ($page <= 1 ? ' disabled' : '') . '"><a class="page-link" href="/bulk-sms?' . bulk_h(http_build_query($query)) . '">قبلی</a></li>';
    $last = 0;
    foreach ($pages as $number) {
        if ($last && $number > $last + 1) $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        $query[$pageKey] = $number;
        $html .= '<li class="page-item' . ($number === $page ? ' active' : '') . '"><a class="page-link" href="/bulk-sms?' . bulk_h(http_build_query($query)) . '">' . $number . '</a></li>';
        $last = $number;
    }
    $query[$pageKey] = min($totalPages, $page + 1);
    $html .= '<li class="page-item' . ($page >= $totalPages ? ' disabled' : '') . '"><a class="page-link" href="/bulk-sms?' . bulk_h(http_build_query($query)) . '">بعدی</a></li>';
    return $html . '</ul></nav>';
}

$statusLabels = [
  'draft' => 'پیش‌نویس',
  'queued' => 'در صف',
  'processing' => 'در حال ارسال',
  'submitted' => 'ارسال به پنل',
  'checking' => 'در حال بررسی',
  'completed' => 'تکمیل‌شده',
  'partial' => 'ناقص',
  'failed' => 'ناموفق',
  'cancelled' => 'لغوشده',
  'unknown' => 'نامشخص'
];
$activeTab = $canSendBulkSms
  ? 'send'
  : (($canManageOrganizations || $canManageNumbers) ? 'groups' : ($canViewReports ? 'reports' : ''));
$requestedTab = (string)($_GET['tab'] ?? '');
if ($requestedTab === 'groups' && ($canManageOrganizations || $canManageNumbers)) $activeTab = 'groups';
if ($requestedTab === 'reports' && $canViewReports) $activeTab = 'reports';
if ($requestedTab === 'send' && $canSendBulkSms) $activeTab = 'send';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/jalalidatepicker.css">
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/pages/bulk-sms.css">
<div class="bulk-sms-page" dir="rtl">
    <div class="bulk-hero">
        <div><span class="bulk-kicker">XPOINT ASSISTANT</span>
            <h1>ارسال پیامک انبوه</h1>
            <p>مدیریت گروه مخاطبان، انتخاب پنل و سرشماره، ارسال و پیگیری گزارش‌ها</p>
        </div>
        <div class="bulk-hero-icon"><i class="fa fa-paper-plane"></i></div>
    </div>
    <?php if (!empty($flash)): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const message =
            <?= json_encode($flash['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const type = <?= json_encode($flash['type']) ?>;

        if (type === 'success') {
            showSuccess(message);
        } else {
            showError(message);
        }
    });
    </script>
    <?php endif; ?>
    <?php if ($canUseGroups || $canManageNumbers || $canViewReports): ?>
    <div class="bulk-stats">
        <?php if ($canUseGroups): ?><div><span>گروه مخاطبان</span><strong><?= number_format((int)$groupsTotal) ?></strong></div><?php endif; ?>
        <?php if ($canManageNumbers): ?>
        <div><span>شماره‌های ثبت‌شده</span><strong><?= number_format($totalNumbers) ?> <small>(صفحه‌بندی ۳۰ ردیفی)</small></strong></div>
        <?php endif; ?>
        <?php if ($canViewReports): ?><div><span>عملیات اخیر</span><strong><?= number_format((int)$dispatchesTotal) ?></strong></div><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($canManageNumbers && !empty($importPreview)): ?>
    <div class="bulk-card" id="bulkImportPreview" style="margin: 18px 0; border: 2px solid #0d6efd;">
        <h2><i class="fa fa-clipboard-check"></i> پیش‌نمایش درون‌ریزی مخاطبان</h2>
        <p>فایل: <strong><?= bulk_h($importPreview['filename'] ?? '') ?></strong> | گروه مقصد:
            <strong><?= bulk_h($importPreview['organization_name'] ?? '') ?> (<?= bulk_h($importPreview['region_name'] ?? '-') ?>)</strong>
        </p>
        <p>ستون شماره: <strong><?= bulk_h($importPreview['phone_column'] ?? '') ?></strong>
            | ستون نام: <strong><?= bulk_h($importPreview['fullname_column'] ?? 'وجود ندارد') ?></strong></p>
        <div class="bulk-stats">
            <div><span>ردیف‌های بررسی‌شده</span><strong><?= (int)$importPreview['processed_rows'] ?></strong></div>
            <div><span>شماره‌های معتبر و یکتا</span><strong><?= (int)$importPreview['valid_count'] ?></strong></div>
            <div><span>نامعتبر</span><strong><?= (int)$importPreview['invalid_count'] ?></strong></div>
            <div><span>تکراری در فایل</span><strong><?= (int)$importPreview['duplicate_count'] ?></strong></div>
        </div>
        <div class="bulk-warning"><i class="fa fa-info-circle"></i> تا این لحظه هیچ <?= $numbersSearch !== '' ? 'شماره‌ای با این عبارت پیدا نشد.' : 'شماره‌ای ثبت نشده است.' ?> فقط با انتخاب
            «تأیید و ثبت شماره‌ها» اطلاعات معتبر در گروه مقصد ذخیره می‌شوند. شماره‌های تکراری و نامعتبر ثبت نخواهند شد.
            حداکثر ۱۰۰ ردیف نمونه نمایش داده می‌شود.</div>
        <?php if (!empty($importPreview['valid_sample'])): ?>
        <h3>نمونه شماره‌های قابل ثبت</h3>
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>ردیف فایل</th>
                        <th>نام مخاطب</th>
                        <th>شماره موبایل</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($importPreview['valid_sample'] as $item): ?>
                    <tr>
                        <td><?= (int)$item['row'] ?></td>
                        <td><?= bulk_h($item['fullname'] ?? '') ?></td>
                        <td dir="ltr"><?= bulk_h($item['phone']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p>هیچ شماره معتبر و یکتایی برای ثبت پیدا نشد.</p>
        <?php endif; ?>
        <?php if (!empty($importPreview['invalid_sample'])): ?>
        <details>
            <summary>مشاهده نمونه شماره‌های نامعتبر (حداکثر ۱۰۰ مورد)</summary>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>ردیف</th>
                            <th>مقدار فایل</th>
                            <th>علت</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($importPreview['invalid_sample'] as $item): ?>
                        <tr>
                            <td><?= (int)$item['row'] ?></td>
                            <td dir="ltr"><?= bulk_h($item['input']) ?></td>
                            <td><?= bulk_h($item['reason']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
        <?php endif; ?>
        <?php if (!empty($importPreview['duplicate_sample'])): ?>
        <details>
            <summary>مشاهده نمونه شماره‌های تکراری (حداکثر ۱۰۰ مورد)</summary>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>ردیف تکراری</th>
                            <th>شماره</th>
                            <th>اولین ردیف</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($importPreview['duplicate_sample'] as $item): ?>
                        <tr>
                            <td><?= (int)$item['row'] ?></td>
                            <td dir="ltr"><?= bulk_h($item['phone']) ?></td>
                            <td><?= (int)$item['first_row'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
        <?php endif; ?>
        <div class="bulk-inline" style="display:flex; gap:10px; margin-top:16px;">
            <form method="post" action="/bulk-sms/numbers/import/confirm"
                onsubmit="return confirm('فقط شماره‌های معتبر و یکتای نمایش‌داده‌شده در پیش‌نمایش در گروه مقصد ثبت شوند؟')">
                <input type="hidden" name="_csrf_token" value="<?= bulk_h($csrf) ?>">
                <button class="btn btn-primary" type="submit"
                    <?= empty($importPreview['valid_count']) ? 'disabled' : '' ?>>تأیید و ثبت شماره‌ها</button>
            </form>
            <form method="post" action="/bulk-sms/numbers/import/cancel">
                <input type="hidden" name="_csrf_token" value="<?= bulk_h($csrf) ?>">
                <button class="btn btn-outline-secondary" type="submit">لغو و عدم ثبت</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($activeTab === ''): ?>
    <div class="bulk-card">برای این بخش هنوز مجوز عملیاتی فعالی برای حساب شما تعریف نشده است.</div>
    <?php else: ?>
    <div class="bulk-tabs" role="tablist">
        <?php if ($canSendBulkSms): ?><button class="<?= $activeTab === 'send' ? 'active' : '' ?>" data-bulk-tab="send">ارسال پیامک</button><?php endif; ?>
        <?php if ($canManageOrganizations || $canManageNumbers): ?><button class="<?= $activeTab === 'groups' ? 'active' : '' ?>" data-bulk-tab="groups">گروه‌ها و شماره‌ها</button><?php endif; ?>
        <?php if ($canViewReports): ?><button class="<?= $activeTab === 'reports' ? 'active' : '' ?>" data-bulk-tab="reports">گزارش ارسال‌ها</button><?php endif; ?>
    </div>
    <?php if ($canSendBulkSms): ?>
    <section class="bulk-panel <?= $activeTab === 'send' ? 'active' : '' ?>" data-bulk-panel="send">
        <div class="bulk-card">
            <h2><i class="fa fa-envelope"></i> آماده‌سازی پیامک</h2>
            <form method="post" action="/bulk-sms/send-queued" id="bulkSendForm">
                <input type="hidden" name="_csrf_token" value="<?= bulk_h($csrf) ?>">
                <div class="bulk-form-grid">
                    <label>گروه گیرندگان
                        <select name="organization_id" id="bulkOrganization">
                            <option value="0">شماره‌ها را دستی وارد می‌کنم</option>
                            <?php foreach ($organizationOptions as $org): ?><option value="<?= (int)$org['id'] ?>">
                                <?= bulk_h($org['organization_name']) ?> (<?= bulk_h($org['region_name']) ?><?= !empty($org['city_name']) ? ' - ' . bulk_h($org['city_name']) : ' - کل استان' ?>) — <?= (int)$org['active_count'] ?> شماره فعال
                            </option><?php endforeach; ?>
                        </select>
                    </label>
                    <label id="bulkManualRegionWrap">استان کمپین (برای شماره‌های دستی)
                        <select name="region_id" id="bulkManualRegion">
                            <option value="">انتخاب استان</option>
                            <?php foreach ($regions as $region): ?><option value="<?= (int)$region['id'] ?>"><?= bulk_h($region['name']) ?></option><?php endforeach; ?>
                        </select>
                    </label>
                    <label>پنل ارسال
                        <select name="panel_id" id="bulkPanel" required>
                            <option value="">انتخاب پنل</option>
                            <?php foreach ($panels as $panel): ?><option value="<?= (int)$panel['id'] ?>"
                                data-class="<?= bulk_h($panel['class_name']) ?>"><?= bulk_h($panel['panel_name']) ?>
                            </option><?php endforeach; ?>
                        </select>
                    </label>
                    <label>حساب پنل
                        <select name="sms_account_id" id="bulkAccount" required>
                            <option value="">ابتدا پنل را انتخاب کنید</option>
                            <?php foreach ($accounts as $account): ?><option value="<?= (int)$account['id'] ?>"
                                data-panel="<?= (int)$account['panel_id'] ?>">
                                <?= bulk_h($account['account_name'] . ' - قیمت هر بخش: ' . number_format((float)$account['price'], 4)) ?>
                            </option><?php endforeach; ?>
                        </select>
                    </label>
                    <label>سرشماره ارسال
                        <select name="sender_number_id" id="bulkSender" required>
                            <option value="">ابتدا پنل را انتخاب کنید</option>
                            <?php foreach ($senders as $sender): ?><option value="<?= (int)$sender['id'] ?>"
                                data-panel="<?= (int)$sender['panel_id'] ?>"><?= bulk_h($sender['number']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>روش ارسال
                        <select name="send_method" id="bulkMethod">
                            <option value="webservice">وب‌سرویس</option>
                            <option value="file">فایل CSV (مدیانا)</option>
                        </select>
                    </label>
                </div>
                <label>شرح کمپین<input name="description" maxlength="500"></label>
                <div id="bulkRecipientRangeWrap" class="bulk-form-grid">
                    <label>از ردیف مخاطب<input type="number" name="recipient_start" min="1" value="1"></label>
                    <label>تا ردیف مخاطب<input type="number" name="recipient_end" min="0"></label>
                </div>

                <div class="bulk-schedule-box bulk-wide-label">
                    <label>نحوه ارسال</label>

                    <div class="bulk-schedule-options">
                        <label>
                            <input type="radio" name="schedule_mode" value="immediate" checked>
                            ارسال فوری
                        </label>

                        <label>
                            <input type="radio" name="schedule_mode" value="scheduled">
                            زمان‌بندی ارسال
                        </label>
                    </div>

                    <div id="bulkScheduleFields" hidden>
                        <div class="bulk-form-grid">
                            <label>
                                تاریخ ارسال
                                <input type="text" name="scheduled_date" id="bulkScheduledDate" data-jdp
                                    min="<?= bulk_h($todayJalali) ?>" placeholder="۱۴۰۵/۰۸/۱۱" autocomplete="off">
                            </label>

                            <label>
                                ساعت ارسال
                                <input type="time" name="scheduled_time" id="bulkScheduledTime" value="09:00">
                            </label>
                        </div>
                    </div>
                </div>
                <label class="bulk-wide-label">متن پیامک
                    <textarea name="message_text" id="bulkMessage" rows="5" maxlength="3000" required
                        placeholder="متن پیامک را اینجا بنویسید..."></textarea>
                </label>
                <div class="bulk-message-meta"><span id="bulkCharCount">۰ کاراکتر</span><span
                        id="bulkSegmentCount">تعداد بخش: ۱</span><span>تعداد بخش تقریبی است؛ شمارش نهایی به پنل و نوع
                        متن وابسته است.</span></div>
                <label class="bulk-wide-label" id="bulkManualWrap">شماره‌های دستی <small>هر شماره در یک خط یا با ویرگول جدا شود. اگر گروهی انتخاب کرده‌اید، این شماره‌ها به همان کمپین و همان استان اضافه می‌شوند.</small>
                    <textarea name="manual_recipients" id="bulkManualRecipients" rows="3"
                        placeholder="0912xxxxxxx&#10;0935xxxxxxx"></textarea>
                </label>
                <div class="bulk-warning"><i class="fa fa-info-circle"></i> هر عملیات فقط از یک پنل انتخاب‌شده ارسال
                    می‌شود. قبل از ارسال، پنل، حساب و سرشماره را بررسی کنید.</div>
                <button class="btn btn-primary bulk-submit" type="submit"
                    onclick="return confirm('کمپین در صف ثبت شود؟ ارسال توسط Worker انجام می‌شود.')"><i
                        class="fa fa-paper-plane"></i> ثبت کمپین در صف</button>
            </form>
        </div>
    </section>
    <?php endif; // send permission ?>

    <?php if ($canManageOrganizations || $canManageNumbers): ?>
    <section class="bulk-panel <?= $activeTab === 'groups' ? 'active' : '' ?>" data-bulk-panel="groups">
        <?php if ($canManageOrganizations || $canManageNumbers): ?>
        <div class="bulk-two-col">
            <?php if ($canManageOrganizations): ?>
            <div class="bulk-card">
                <h2>ایجاد گروه مخاطبان</h2>
                <form method="post" action="/bulk-sms/organizations/store" class="bulk-stacked">
                    <input type="hidden" name="_csrf_token" value="<?= bulk_h($csrf) ?>">
                    <label>استان گروه<select name="region_id" id="bulkGroupRegion" required>
                            <option value="">انتخاب استان</option>
                            <?php foreach ($regions as $region): ?><option value="<?= (int)$region['id'] ?>"><?= bulk_h($region['name']) ?></option><?php endforeach; ?>
                        </select></label>
                    <label>شهر گروه (اختیاری؛ خالی = کل استان)
                        <select name="city_id" id="bulkGroupCity">
                            <option value="">کل استان</option>
                            <?php foreach ($cities as $city): ?><option value="<?= (int)$city['id'] ?>" data-region-id="<?= (int)$city['region_id'] ?>"><?= bulk_h($city['name']) ?></option><?php endforeach; ?>
                        </select>
                    </label>
                    <label>سازمان مادر<select name="master_organization_id" id="bulkGroupMasterOrganization">
                        <option value="">بدون اتصال به سازمان مادر</option>
                        <?php foreach ($masterOrganizations as $master): ?><option value="<?= (int)$master['id'] ?>"><?= bulk_h($master['organization_name']) ?></option><?php endforeach; ?>
                    </select></label>
                    <label>نام گروه مخاطبان<input name="organization_name" maxlength="190" required placeholder="مثلاً بازنشستگان آموزش‌وپرورش"></label>
                    <label>توضیحات<input name="description" maxlength="500" placeholder="توضیحات اختیاری"></label>
                    <button class="btn btn-primary">ثبت گروه</button>
                </form>
            </div>
            <?php endif; ?>

            <?php if ($canManageNumbers): ?>
            <div class="bulk-card">
                <h2>درون‌ریزی مخاطبان</h2>
                <form method="post" action="/bulk-sms/numbers/import" enctype="multipart/form-data" class="bulk-stacked">
                    <input type="hidden" name="_csrf_token" value="<?= bulk_h($csrf) ?>">
                    <label>گروه مقصد<select name="organization_id" id="bulkImportOrganization" required>
                        <option value="">انتخاب گروه</option>
                        <?php foreach ($organizationOptions as $org): ?><option value="<?= (int)$org['id'] ?>"><?= bulk_h($org['organization_name']) ?> (<?= bulk_h($org['region_name']) ?><?= !empty($org['city_name']) ? ' - ' . bulk_h($org['city_name']) : ' - کل استان' ?>)</option><?php endforeach; ?>
                    </select></label>
                    <label>فایل CSV یا XLSX<input type="file" name="contacts_file" accept=".csv,.xlsx" required></label>
                    <small>پس از بارگذاری، پیش‌نمایش نمایش داده می‌شود و ثبت فقط پس از تأیید شما انجام خواهد شد.</small>
                    <button class="btn btn-outline-primary">ایجاد پیش‌نمایش</button>
                </form>
            </div>
            <div class="bulk-card">
                <h2>افزودن شماره دستی</h2>
                <form method="post" action="/bulk-sms/numbers/store" class="bulk-stacked">
                    <input type="hidden" name="_csrf_token" value="<?= bulk_h($csrf) ?>">
                    <label>گروه<select name="organization_id" id="bulkManualOrganization" required>
                        <option value="">انتخاب گروه</option>
                        <?php foreach ($organizationOptions as $org): ?><option value="<?= (int)$org['id'] ?>"><?= bulk_h($org['organization_name']) ?> (<?= bulk_h($org['region_name']) ?><?= !empty($org['city_name']) ? ' - ' . bulk_h($org['city_name']) : ' - کل استان' ?>)</option><?php endforeach; ?>
                    </select></label>
                    <label>نام مخاطب<input name="fullname" maxlength="200" placeholder="نام و نام خانوادگی (اختیاری)"></label>
                    <label>شماره موبایل<input name="phone_number" inputmode="tel" required placeholder="0912xxxxxxx"></label>
                    <label>یادداشت<input name="description" maxlength="255" placeholder="اختیاری"></label>
                    <button class="btn btn-primary">افزودن شماره</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($canManageOrganizations || $canManageNumbers): ?>
        <div class="bulk-card">
            <h2>گروه‌های ثبت‌شده</h2>
            <form method="get" action="/bulk-sms" class="bulk-table-search d-flex gap-2 flex-wrap mb-3">
                <input type="hidden" name="tab" value="groups">
                <input type="search" class="form-control" name="groups_q" value="<?= bulk_h($groupsSearch) ?>" placeholder="جستجو در نام گروه، سازمان مادر، استان یا شهر" aria-label="جستجوی گروه‌ها">
                <button class="btn btn-outline-primary" type="submit">جستجو</button>
                <?php if ($groupsSearch !== ''): ?><a class="btn btn-outline-secondary" href="/bulk-sms?tab=groups">پاک‌کردن</a><?php endif; ?>
            </form>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr>
                        <th>گروه مخاطبان</th><th>سازمان مادر</th><th>استان / شهر</th><th>تعداد شماره</th><th>فعال</th><th>توضیحات</th>
                        <?php if ($canManageOrganizations): ?><th>عملیات</th><?php endif; ?>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($organizations as $org): ?>
                            <?php $groupPayload = htmlspecialchars(json_encode([
                                'id' => (int)$org['id'],
                                'organization_name' => $org['organization_name'],
                                'region_id' => (int)$org['region_id'],
                                'city_id' => $org['city_id'] !== null ? (int)$org['city_id'] : '',
                                'master_organization_id' => $org['master_organization_id'] !== null ? (int)$org['master_organization_id'] : '',
                                'description' => $org['description'] ?? '',
                            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                            <tr>
                            <td><?= bulk_h($org['organization_name']) ?></td>
                            <td><?= bulk_h($org['master_organization_name'] ?? '---') ?></td>
                            <td><?= bulk_h($org['region_name']) ?><?= !empty($org['city_name']) ? ' / ' . bulk_h($org['city_name']) : ' / کل استان' ?></td>
                            <td><?= (int)$org['number_count'] ?></td>
                            <td><?= (int)$org['active_count'] ?></td>
                            <td><?= bulk_h($org['description']) ?></td>
                            <?php if ($canManageOrganizations): ?><td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-group-edit='<?= $groupPayload ?>'>ویرایش</button>
                                <form method="post" action="/bulk-sms/organizations/delete" onsubmit="return confirm('گروه حذف شود؟')" class="bulk-inline">
                                    <input type="hidden" name="_csrf_token" value="<?= bulk_h($csrf) ?>">
                                    <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger">حذف</button>
                                </form>
                            </td><?php endif; ?>
                        </tr><?php endforeach; ?>
                        <?php if (!$organizations): ?><tr><td colspan="<?= $canManageOrganizations ? 7 : 6 ?>" class="text-center"><?= $groupsSearch !== '' ? 'موردی با این عبارت پیدا نشد.' : 'هنوز گروهی ثبت نشده است.' ?></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="small text-muted text-center">نمایش <?= count($organizations) ?> مورد از <?= number_format((int)$groupsTotal) ?> گروه</div>
            <?= bulk_render_pagination($groupsPage, $groupsTotalPages, 'groups_page', 'groups') ?>
        </div>
        <?php if ($canManageOrganizations): ?>
        <div class="modal fade" id="bulkGroupEditModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="post" action="/bulk-sms/organizations/update" id="bulkGroupEditForm">
                        <input type="hidden" name="_csrf_token" value="<?= bulk_h($csrf) ?>">
                        <input type="hidden" name="organization_id" id="bulkGroupEditId">
                        <div class="modal-header"><h5 class="modal-title">ویرایش گروه مخاطبان</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body bulk-stacked">
                            <label>نام گروه<input name="organization_name" id="bulkGroupEditName" maxlength="190" required></label>
                            <label>استان گروه<input id="bulkGroupEditRegionName" class="form-control" readonly></label>
                            <input type="hidden" id="bulkGroupEditRegionId">
                            <label>شهر گروه (خالی = کل استان)
                                <select name="city_id" id="bulkGroupEditCity">
                                    <option value="">کل استان</option>
                                    <?php foreach ($cities as $city): ?><option value="<?= (int)$city['id'] ?>" data-region-id="<?= (int)$city['region_id'] ?>"><?= bulk_h($city['name']) ?></option><?php endforeach; ?>
                                </select>
                            </label>
                            <label>سازمان مادر<select name="master_organization_id" id="bulkGroupEditMaster">
                                <option value="">بدون اتصال به سازمان مادر</option>
                                <?php foreach ($masterOrganizations as $master): ?><option value="<?= (int)$master['id'] ?>"><?= bulk_h($master['organization_name']) ?></option><?php endforeach; ?>
                            </select></label>
                            <label>توضیحات<input name="description" id="bulkGroupEditDescription" maxlength="500"></label>
                            <small>استان گروه ثابت است. در صورت تغییر شهر یا سازمان مادر، شماره‌هایی که هنوز مقدار اختصاصی ندارند با گروه هماهنگ می‌شوند.</small>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button><button class="btn btn-primary">ذخیره تغییرات</button></div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ($canManageNumbers): ?>
        <div class="bulk-card">
            <h2>شماره‌های اخیر</h2>
            <form method="get" action="/bulk-sms" class="bulk-table-search d-flex gap-2 flex-wrap mb-3">
                <input type="hidden" name="tab" value="groups">
                <input type="search" class="form-control" name="numbers_q" value="<?= bulk_h($numbersSearch) ?>" placeholder="جستجو در نام، شماره، گروه، استان یا منبع" aria-label="جستجوی شماره‌ها">
                <button class="btn btn-outline-primary" type="submit">جستجو</button>
                <?php if ($numbersSearch !== ''): ?><a class="btn btn-outline-secondary" href="/bulk-sms?tab=groups">پاک‌کردن</a><?php endif; ?>
            </form>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>نام مخاطب</th><th>شماره</th><th>گروه</th><th>منبع</th><th>وضعیت</th><th>عملیات</th></tr></thead>
                    <tbody>
                        <?php foreach ($numbers as $number): ?><tr>
                            <td><?= bulk_h($number['fullname'] ?? '-') ?></td>
                            <td dir="ltr"><?= bulk_h($number['normalized_phone']) ?></td>
                            <td><?= bulk_h($number['organization_name']) ?> (<?= bulk_h($number['region_name']) ?><?= !empty($number['city_name']) ? ' - ' . bulk_h($number['city_name']) : '' ?>)</td>
                            <td><?= bulk_h($number['source']) ?></td>
                            <td><?= (int)$number['is_active'] ? 'فعال' : 'غیرفعال' ?></td>
                            <td><form method="post" action="/bulk-sms/numbers/toggle" class="bulk-inline">
                                <input type="hidden" name="_csrf_token" value="<?= bulk_h($csrf) ?>">
                                <input type="hidden" name="number_id" value="<?= (int)$number['id'] ?>">
                                <button class="btn btn-sm btn-outline-secondary"><?= (int)$number['is_active'] ? 'غیرفعال‌کردن' : 'فعال‌کردن' ?></button>
                            </form></td>
                        </tr><?php endforeach; ?>
                        <?php if (!$numbers): ?><tr><td colspan="6" class="text-center">شماره‌ای ثبت نشده است.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="small text-muted text-center">نمایش <?= count($numbers) ?> مورد از <?= number_format((int)$totalNumbers) ?> شماره</div>
            <?= bulk_render_pagination($numbersPage, $numbersTotalPages, 'numbers_page', 'groups') ?>
        </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($canViewReports): ?>
    <section class="bulk-panel <?= $activeTab === 'reports' ? 'active' : '' ?>" data-bulk-panel="reports">
        <div class="bulk-card">
            <h2>عملیات اخیر</h2>
            <form method="get" action="/bulk-sms" class="bulk-table-search d-flex gap-2 flex-wrap mb-3">
                <input type="hidden" name="tab" value="reports">
                <input type="search" class="form-control" name="dispatches_q" value="<?= bulk_h($dispatchesSearch) ?>" placeholder="جستجو بر اساس شناسه، گروه، استان، پنل یا وضعیت" aria-label="جستجوی عملیات">
                <button class="btn btn-outline-primary" type="submit">جستجو</button>
                <?php if ($dispatchesSearch !== ''): ?><a class="btn btn-outline-secondary" href="/bulk-sms?tab=reports">پاک‌کردن</a><?php endif; ?>
            </form>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>شناسه</th>
                            <th>تاریخ</th>
                            <th>گروه</th>
                            <th>پنل</th>
                            <th>گیرندگان</th>
                            <th>ارسال‌شده</th>
                            <th>ناموفق</th>
                            <th>وضعیت</th>
                            <th>جزئیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dispatches as $dispatch): ?><tr>
                            <td>#<?= (int)$dispatch['id'] ?></td>
                            <td><?= bulk_h(format_jalali_datetime($dispatch['created_at'])) ?></td>
                            <td><?= bulk_h($dispatch['organization_name'] ? $dispatch['organization_name'] . ' (' . ($dispatch['region_name'] ?? '-') . ')' : 'شماره دستی (' . ($dispatch['region_name'] ?? '-') . ')') ?></td>
                            <td><?= bulk_h($dispatch['panel_name'] ?? '-') ?></td>
                            <td><?= (int)$dispatch['recipient_count'] ?></td>
                            <td><?= (int)$dispatch['submitted_count'] ?></td>
                            <td><?= (int)$dispatch['failed_count'] ?></td>
                            <td><span
                                    class="bulk-status"><?= bulk_h($statusLabels[$dispatch['status']] ?? $dispatch['status']) ?></span>
                            </td>
                            <td><a class="btn btn-sm btn-outline-primary"
                                    href="/bulk-sms/dispatch?id=<?= (int)$dispatch['id'] ?>">گزارش</a></td>
                        </tr><?php endforeach; ?>
                        <?php if (!$dispatches): ?><tr>
                            <td colspan="9" class="text-center"><?= $dispatchesSearch !== '' ? 'عملیاتی با این عبارت پیدا نشد.' : 'هنوز عملیات ارسالی وجود ندارد.' ?></td>
                        </tr><?php endif; ?></tbody>
                </table>
            </div>
            <div class="small text-muted text-center">نمایش <?= count($dispatches) ?> مورد از <?= number_format((int)$dispatchesTotal) ?> عملیات</div>
            <?= bulk_render_pagination($dispatchesPage, $dispatchesTotalPages, 'dispatches_page', 'reports') ?>
        </div>
    </section>
    <?php endif; // reports permission ?>
    <?php endif; // at least one section ?>
</div>


<link rel="stylesheet" href="<?= BASE_URL ?>build/css/jalalidatepicker.css">

<script src="<?= BASE_URL ?>build/js/jalalidatepicker.min.js"></script>

<script>
jalaliDatepicker.startWatch({
    minDate: "attr",
    maxDate: "attr"
});
</script>

<script src="<?= BASE_URL ?>build/js/pages/bulk-sms.js" defer></script>

<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>