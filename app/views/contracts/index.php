<?php
require_once BASE_PATH . '/app/views/includes/header.php';
function contract_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function contract_format_size(int $bytes): string
{
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 1) . ' MB';
    return max(1, (int)round($bytes / 1024)) . ' KB';
}
function contract_photo_url(int $contractId, array $photo): string
{
    return '/contracts/photo?c=' . $contractId . '&f=' . rawurlencode(basename((string)($photo['file_path'] ?? '')));
}
$contractStatuses = [
    'no_action' => 'بدون اقدام',
    'initial_negotiations' => 'مذاکرات اولیه',
    'contract_draft' => 'پیش‌نویس قرارداد',
    'awaiting_management_approval' => 'در انتظار تایید مدیران',
    'awaiting_organization_signature' => 'در انتظار امضای سازمان',
    'awaiting_company_signature' => 'در انتظار امضای شرکت',
    'active' => 'قرارداد فعال',
    'renewing' => 'درحال تمدید',
    'inactive' => 'قرارداد غیر فعال'
];
$mode = (string)($_GET['mode'] ?? '');
$isForm = $isCreate || in_array($mode, ['edit', 'renew'], true);
$editing = $mode === 'edit' && $contract;
$renewing = $mode === 'renew' && $contract;
$formData = $contract ?: [
    'organization_name' => '',
    'contract_type' => 'national',
    'region_id' => null,
    'region_name' => '',
    'visit_address' => '',
    'staff_count' => '',
    'has_showroom' => 0,
    'status' => 'no_action',
    'contract_terms' => '',
    'purchase_process' => '',
    'start_date' => null,
    'end_date' => null,
    'contacts' => [],
    'photos' => []
];
$contractId = (int)($contract['id'] ?? 0);
$canManageCurrent = $contract
    ? !empty($canManageThisContract)
    : !empty($canManage);

$contractTypes = [
    'national' => 'سراسری',
    'provincial' => 'استانی'
];
$canRenew = $canManageCurrent && $contract
    && ($contract['status'] ?? '') === 'active'
    && !empty($contract['end_date'])
    && (string)$contract['end_date'] <= date('Y-m-d');
$csrf = $_SESSION['_csrf_token'] ?? '';
?>
<style>
    .contract-page {
        direction: rtl
    }

    .contract-hero {
        display: flex;
        justify-content: space-between;
        align-items: center;
        /* background: #fff; */
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 20px;
        margin-bottom: 18px
    }

    .contract-hero h2 {
        margin: 0 0 6px
    }

    .contract-card {
        /* background: #fff; */
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 18px;
        margin-bottom: 16px
    }

    .contract-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 14px
    }

    .contract-page label {
        display: block;
        font-weight: 600;
        margin-bottom: 6px
    }

    .contract-page input,
    .contract-page select,
    .contract-page textarea {
        width: 100%;
        border: 1px solid #ced4da;
        border-radius: 7px;
        padding: 9px;
        /* background: #fff */
    }

    .contract-page select {
        height: 44px;
        min-height: 44px;
        padding: 8px 12px;
        line-height: 1.5;
        box-sizing: border-box;
        vertical-align: middle
    }

    .contract-page textarea {
        min-height: 100px
    }

    .contract-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin: 12px 0
    }

    .contract-btn {
        display: inline-block;
        padding: 8px 14px;
        border-radius: 7px;
        border: 0;
        text-decoration: none;
        cursor: pointer;
        background: #1769aa;
        color: #fff
    }

    .contract-btn.secondary {
        background: #667085
    }

    .contract-btn.success {
        background: #198754
    }

    .contract-btn.warning {
        background: #b7791f
    }

    .contract-table {
        width: 100%;
        border-collapse: collapse
    }

    .contract-table th,
    .contract-table td {
        padding: 10px;
        border-bottom: 1px solid #e5e7eb;
        text-align: right;
        vertical-align: middle
    }

    .contract-status {
        display: inline-block;
        padding: 4px 9px;
        border-radius: 20px;
        background: #eef2ff;
        color: #3445a3;
        font-size: 12px
    }

    .contract-contact-row {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr auto;
        gap: 8px;
        margin: 8px 0
    }

    .contract-photos {
        display: flex;
        gap: 10px;
        flex-wrap: wrap
    }

    .contract-photos img {
        width: 150px;
        height: 110px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #ddd
    }

    .contract-photo-item {
        position: relative
    }

    .contract-photo-del {
        position: absolute;
        top: 6px;
        left: 6px;
        width: 26px;
        height: 26px;
        padding: 0;
        border: 0;
        border-radius: 50%;
        background: #dc2626;
        color: #fff;
        font-size: 16px;
        line-height: 26px;
        cursor: pointer
    }

    .contract-doc {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        border: 1px solid #e5e7eb;
        border-radius: 9px;
        padding: 10px 12px;
        margin-bottom: 8px
    }

    .contract-doc-ext {
        min-width: 46px;
        text-align: center;
        padding: 4px 6px;
        border-radius: 6px;
        background: #eef2ff;
        color: #3730a3;
        font-size: 12px;
        font-weight: 700
    }

    .contract-doc-info {
        flex: 1 1 220px;
        min-width: 0
    }

    .contract-doc-info b {
        display: block;
        overflow-wrap: anywhere
    }

    .contract-doc-info small {
        color: #6b7280
    }

    .contract-btn.danger {
        background: #dc2626;
        color: #fff
    }

    .contract-entry {
        border: 1px solid #e5e7eb;
        border-radius: 9px;
        padding: 12px;
        margin: 10px 0
    }

    .contract-meta {
        color: #667085;
        font-size: 12px
    }

    .contract-comment {
        border-right: 3px solid #98a2b3;
        padding: 8px 12px;
        margin: 10px 0;
        background: #f8fafc;
        border-radius: 6px
    }

    .contract-page .ck-editor {
        width: 100%
    }

    .contract-page .ck-editor__editable[role="textbox"],
    .contract-page .ck-content {
        direction: rtl !important;
        text-align: right !important
    }

    .contract-page .ck-editor__editable_inline {
        min-height: 260px;
        padding: 14px 18px !important
    }

    @media(max-width:700px) {
        .contract-contact-row {
            grid-template-columns: 1fr
        }

        .contract-hero {
            align-items: flex-start;
            gap: 10px;
            flex-direction: column
        }
    }

    .contract-filter-form {
        display: grid;
        grid-template-columns: minmax(180px, 1fr) minmax(220px, 2fr) auto;
        gap: 12px;
        align-items: end;
        margin: 16px 0 20px;
    }

    .contract-filter-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    @media(max-width:700px) {
        .contract-filter-form {
            grid-template-columns: 1fr;
        }
    }
</style>
<div class="contract-page">
    <div class="contract-hero">
        <div>
            <h2>مدیریت قراردادها</h2>
            <div class="contract-meta">ثبت سازمان‌ها، پیگیری مذاکرات، قراردادهای جاری و تاریخچه تمدید</div>
        </div>
        <?php if ($isForm || $contract): ?>
            <a class="contract-btn secondary" href="/contracts"><i class="fa fa-arrow-right"></i> بازگشت به صفحه اصلی</a>
        <?php elseif ($canManageCurrent): ?>
            <a class="contract-btn" href="/contracts?new=1"><i class="fa fa-plus"></i> ثبت سازمان جدید</a>
        <?php endif; ?>
    </div>

    <?php if (!empty($flash)): ?>
        <div
            class="alert alert-<?= contract_h($flash['type'] === 'success' ? 'success' : ($flash['type'] === 'warning' ? 'warning' : 'danger')) ?>">
            <?= contract_h($flash['message']) ?></div>
    <?php endif; ?>

    <?php if ($isForm): ?>
        <?php if (!$canManageCurrent): ?>
            <div class="alert alert-danger">شما مجوز مدیریت قراردادها را ندارید.</div>
        <?php else: ?>
            <div class="contract-card">
                <h3><?= $renewing ? 'ثبت تمدید و ایجاد نسخه جدید' : ($editing ? 'ویرایش اطلاعات قرارداد' : 'ثبت سازمان و قرارداد') ?>
                </h3>
                <?php
                $formAction = $renewing ? '/contracts/renew' : ($editing ? '/contracts/update' : '/contracts/store');
                $startValue = $renewing ? '' : $this->sqlDateToJalali($formData['start_date'] ?? null);
                $endValue = $renewing ? '' : $this->sqlDateToJalali($formData['end_date'] ?? null);
                ?>
                <form method="post" action="<?= $formAction ?>" enctype="multipart/form-data">
                    <input type="hidden" name="_csrf_token" value="<?= contract_h($csrf) ?>">
                    <?php if ($contractId): ?><input type="hidden" name="contract_id" value="<?= $contractId ?>"><?php endif; ?>
                    <div class="contract-grid">
                        <div><label>نام سازمان</label><input name="organization_name" required maxlength="190"
                                value="<?= contract_h($formData['organization_name']) ?>"></div>
                        <div>
                            <label>نوع قرارداد</label>
                            <?php if ($renewing): ?>
                                <input type="hidden" name="contract_type"
                                    value="<?= contract_h($formData['contract_type'] ?? 'national') ?>">
                                <input type="hidden" name="region_id" value="<?= (int)($formData['region_id'] ?? 0) ?>">
                                <input
                                    value="<?= contract_h($contractTypes[$formData['contract_type'] ?? 'national'] ?? 'سراسری') ?>"
                                    disabled>
                            <?php else: ?>
                                <select name="contract_type" id="contractType" required>
                                    <?php foreach ($contractTypes as $key => $label): ?>
                                        <option value="<?= contract_h($key) ?>"
                                            <?= ($formData['contract_type'] ?? 'national') === $key ? 'selected' : '' ?>>
                                            <?= contract_h($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>

                        <div id="contractRegionWrapper">
                            <label>استان <span class="text-danger">*</span></label>
                            <?php if ($renewing): ?>
                                <input value="<?= contract_h($formData['region_name'] ?? 'استان ثبت‌شده') ?>" disabled>
                            <?php else: ?>
                                <?php if ($editing && empty($contractRegionIsAccessible) && (int)($contract['created_by'] ?? 0) === (int)($user_info['id'] ?? 0)): ?>
                                    <input value="<?= contract_h($formData['region_name'] ?? 'استان ثبت‌شده') ?>" disabled>
                                    <input type="hidden" name="region_id" value="<?= (int)($formData['region_id'] ?? 0) ?>">
                                <?php else: ?>
                                    <select name="region_id" id="contractRegion" required>
                                        <option value="">انتخاب استان</option>
                                        <?php foreach (($contractRegions ?? $regions ?? []) as $region): ?>
                                            <option value="<?= (int)$region['id'] ?>"
                                                <?= (int)($formData['region_id'] ?? 0) === (int)$region['id'] ? 'selected' : '' ?>>
                                                <?= contract_h($region['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <div><label>تعداد پرسنل / اعضا</label><input type="number" min="0" name="staff_count"
                                value="<?= contract_h($formData['staff_count']) ?>"></div>
                        <div><label>وضعیت قرارداد</label><select
                                name="status"><?php foreach ($contractStatuses as $key => $label): ?><option value="<?= $key ?>"
                                        <?= ($formData['status'] ?? 'no_action') === $key ? 'selected' : '' ?>><?= $label ?>
                                    </option><?php endforeach; ?></select></div>
                        <div><label>تاریخ شروع قرارداد (شمسی)</label><input name="start_date" data-jdp autocomplete="off"
                                placeholder="۱۴۰۵/۰۹/۰۱" value="<?= contract_h($startValue) ?>"
                                <?= $renewing ? 'required' : '' ?>></div>
                        <div><label>تاریخ پایان قرارداد (شمسی)</label><input name="end_date" data-jdp autocomplete="off"
                                placeholder="۱۴۰۶/۰۸/۳۰" value="<?= contract_h($endValue) ?>"
                                <?= $renewing ? 'required' : '' ?>></div>
                        <div style="display:flex;align-items:end"><label><input type="checkbox" name="has_showroom" value="1"
                                    style="width:auto" <?= !empty($formData['has_showroom']) ? 'checked' : '' ?>> سازمان فضای
                                نمایشگاه دارد</label></div>
                    </div>
                    <div style="margin-top:12px"><label>آدرس محل مراجعه</label><textarea name="visit_address"
                            rows="2"><?= contract_h($formData['visit_address']) ?></textarea></div>
                    <hr>
                    <h4>افراد مرتبط در سازمان</h4>
                    <div id="contractContacts">
                        <?php foreach (($formData['contacts'] ?? []) as $contact): ?>
                            <div class="contract-contact-row">
                                <input name="contact_role[]" placeholder="سمت (مسئول رفاهی، مالی، مدیرعامل...)"
                                    value="<?= contract_h($contact['contact_role']) ?>">
                                <input name="contact_name[]" placeholder="نام و نام خانوادگی"
                                    value="<?= contract_h($contact['full_name']) ?>">
                                <input name="contact_phone[]" placeholder="شماره تماس" value="<?= contract_h($contact['phone']) ?>">
                                <button type="button" class="btn btn-outline-danger remove-contact">حذف</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="addContractContact"><i
                            class="fa fa-plus"></i> افزودن فرد مرتبط</button>
                    <hr>
                    <div><label>شرایط قرارداد</label><textarea name="contract_terms" rows="5"
                            placeholder="مثلاً فروش اقساطی ۲۴ ماهه، درصد سود، پیش‌پرداخت و سایر شرایط..."><?= contract_h($formData['contract_terms']) ?></textarea>
                    </div>
                    <div style="margin-top:14px"><label>مراحل خرید (با امکان قالب‌بندی)</label><textarea
                            id="contractPurchaseProcess"
                            name="purchase_process"><?= contract_h($formData['purchase_process']) ?></textarea></div>
                    <div style="margin-top:14px"><label>تصاویر فضای سازمان (امکان انتخاب چند تصویر، JPG/PNG/WEBP، حداکثر ۸
                            مگابایت برای هر تصویر)</label><input type="file" name="contract_photos[]"
                            accept="image/jpeg,image/png,image/webp" multiple></div>
                    <?php if (!empty($formData['photos'])): ?><div class="contract-photos" style="margin-top:12px">
                            <?php foreach ($formData['photos'] as $photo): ?><div class="contract-photo-item"><a
                                        href="<?= contract_h(contract_photo_url($contractId, $photo)) ?>" target="_blank"
                                        rel="noopener"><img src="<?= contract_h(contract_photo_url($contractId, $photo)) ?>"
                                            alt="تصویر فضای سازمان"></a><?php if ($editing): ?><button type="submit"
                                        class="contract-photo-del" form="contractPhotoDeleteForm" name="photo_id"
                                        value="<?= (int)$photo['id'] ?>" title="حذف تصویر"
                                        onclick="return confirm('این تصویر حذف شود؟')">&times;</button><?php endif; ?></div><?php endforeach; ?>
                        </div><?php endif; ?>
                    <?php if ($renewing): ?><div style="margin-top:14px"><label>شرح تغییرات این تمدید</label><textarea
                                name="change_summary" rows="3" placeholder="تغییر شرایط مالی، افراد، تعداد پرسنل و..."></textarea>
                        </div>
                        <div class="alert alert-info">با ثبت تمدید، تصویر کامل قرارداد و اطلاعات فعلی آن در تاریخچه ذخیره و اطلاعات
                            فرم به‌عنوان نسخه جاری جایگزین می‌شود.</div><?php endif; ?>
                    <div class="contract-actions">
                        <button class="contract-btn success"
                            type="submit"><?= $renewing ? 'ثبت تمدید' : ($editing ? 'ذخیره تغییرات' : 'ثبت قرارداد') ?></button>
                        <a class="contract-btn secondary"
                            href="<?= $contractId ? '/contracts?id=' . $contractId : '/contracts' ?>">انصراف</a>
                    </div>
                </form>
                <?php if ($editing): ?><form id="contractPhotoDeleteForm" method="post" action="/contracts/photo-delete"
                        style="display:none"><input type="hidden" name="_csrf_token" value="<?= contract_h($csrf) ?>"><input
                            type="hidden" name="contract_id" value="<?= $contractId ?>"></form><?php endif; ?>
            </div>
        <?php endif; ?>
    <?php elseif ($contract): ?>
        <div class="contract-card">
            <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                <div>
                    <h3><?= contract_h($contract['organization_name']) ?></h3><span
                        class="contract-status"><?= contract_h($contractStatuses[$contract['status']] ?? $contract['status']) ?></span>
                </div>
                <?php if ($canManageCurrent): ?><div class="contract-actions"><a class="contract-btn secondary"
                            href="/contracts?id=<?= $contractId ?>&mode=edit">ویرایش</a><?php if ($canRenew): ?><a
                                class="contract-btn warning" href="/contracts?id=<?= $contractId ?>&mode=renew">تمدید
                                قرارداد</a><?php endif; ?></div><?php endif; ?>
            </div>

            <div class="contract-grid" style="margin-top:14px">
                <div><b>تعداد پرسنل:</b> <?= contract_h($contract['staff_count'] ?? 'ثبت نشده') ?></div>
                <div><b>فضای نمایشگاه:</b> <?= !empty($contract['has_showroom']) ? 'دارد' : 'ندارد' ?></div>
                <div><b>شروع:</b>
                    <?= $contract['start_date'] ? contract_h(jdate('Y/m/d', strtotime($contract['start_date']))) : 'ثبت نشده' ?>
                </div>
                <div><b>پایان:</b>
                    <?= $contract['end_date'] ? contract_h(jdate('Y/m/d', strtotime($contract['end_date']))) : 'ثبت نشده' ?>
                </div>
            </div>
            <p><b>آدرس محل مراجعه:</b><br><?= nl2br(contract_h($contract['visit_address'] ?? '')) ?></p>
            <h4>افراد مرتبط</h4>
            <?php if ($contract['contacts']): ?><div class="table-responsive">
                    <table class="contract-table">
                        <thead>
                            <tr>
                                <th>سمت</th>
                                <th>نام</th>
                                <th>شماره تماس</th>
                            </tr>
                        </thead>
                        <tbody><?php foreach ($contract['contacts'] as $person): ?><tr>
                                    <td><?= contract_h($person['contact_role']) ?></td>
                                    <td><?= contract_h($person['full_name']) ?></td>
                                    <td dir="ltr"><?= contract_h($person['phone']) ?></td>
                                </tr><?php endforeach; ?></tbody>
                    </table>
                </div><?php else: ?><p>فرد مرتبطی ثبت نشده است.</p><?php endif; ?>
            <h4>شرایط قرارداد</h4>
            <div><?= nl2br(contract_h($contract['contract_terms'] ?? '')) ?></div>
            <div class="contract-entry" style="margin-top:16px">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
                    <h4 style="margin:0">مراحل خرید</h4>
                    <?php if ($canManageCurrent): ?><button type="button" class="contract-btn" data-bs-toggle="modal"
                            data-bs-target="#purchaseProcessModal"><i class="fa fa-list-ol"></i> مراحل
                            خرید</button><?php endif; ?>
                </div>
                <div style="margin-top:12px"><?= $contract['purchase_process'] ?: 'مراحل خرید ثبت نشده است.' ?></div>
            </div>
            <?php if ($canManageCurrent): ?>
                <div class="modal fade" id="purchaseProcessModal" tabindex="-1" aria-labelledby="purchaseProcessModalTitle"
                    aria-hidden="true">
                    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                        <div class="modal-content">
                            <form id="purchaseProcessModalForm" method="post" action="/contracts/purchase-process">
                                <input type="hidden" name="_csrf_token" value="<?= contract_h($csrf) ?>">
                                <input type="hidden" name="contract_id" value="<?= $contractId ?>">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="purchaseProcessModalTitle">ویرایش مراحل خرید سازمان</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button>
                                </div>
                                <div class="modal-body">
                                    <p class="contract-meta">مراحل خرید را با تیتر، فهرست شماره‌دار، بولت و لینک تنظیم کنید.</p>
                                    <textarea id="contractPurchaseProcessModal" name="purchase_process"
                                        dir="rtl"><?= contract_h($contract['purchase_process'] ?? '') ?></textarea>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                                    <button type="submit" class="contract-btn success"><i class="fa fa-save"></i> ذخیره مراحل
                                        خرید</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            <h4>تصاویر فضای سازمان</h4>
            <div class="contract-photos"><?php foreach ($contract['photos'] as $photo): ?><a
                        href="<?= contract_h(contract_photo_url($contractId, $photo)) ?>" target="_blank" rel="noopener"><img
                            src="<?= contract_h(contract_photo_url($contractId, $photo)) ?>" alt="تصویر فضای سازمان"></a><?php endforeach; ?></div>
            <?php if ($canManageCurrent): ?>
            <h4 id="contract-documents" style="margin-top:18px">مدارک قرارداد</h4>
            <?php if (empty($contract['documents'])): ?><p style="color:#6b7280">هنوز مدرکی برای این قرارداد ثبت نشده است.</p>
            <?php else: foreach ($contract['documents'] as $doc):
                $docExt = strtolower(pathinfo((string)$doc['file_name'], PATHINFO_EXTENSION));
                $docCanInline = in_array($docExt, ['pdf', 'jpg', 'png', 'webp'], true);
                $docUrl = '/contracts/document?d=' . (int)$doc['id']; ?>
                <div class="contract-doc">
                    <span class="contract-doc-ext"><?= contract_h(strtoupper($docExt)) ?></span>
                    <div class="contract-doc-info"><b><?= contract_h($doc['original_name']) ?></b><small><?= contract_h(contract_format_size((int)$doc['file_size'])) ?>
                            · <?= contract_h($doc['uploader_name'] ?? '—') ?> ·
                            <?= contract_h(jdate('Y/m/d H:i', strtotime($doc['created_at']))) ?></small></div>
                    <div class="contract-actions" style="margin:0">
                        <?php if ($docCanInline): ?><a class="contract-btn secondary" href="<?= $docUrl ?>&inline=1" target="_blank"
                                rel="noopener">مشاهده</a><?php endif; ?>
                        <a class="contract-btn secondary" href="<?= $docUrl ?>">دانلود</a>
                        <?php if ($canManageCurrent): ?><button type="submit" class="contract-btn danger" form="contractDocDeleteForm"
                                name="document_id" value="<?= (int)$doc['id'] ?>"
                                onclick="return confirm('این مدرک حذف شود؟')">حذف</button><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; endif; ?>
            <?php if ($canManageCurrent): ?>
                <form method="post" action="/contracts/document-upload" enctype="multipart/form-data" class="contract-actions"
                    style="margin-top:10px"><input type="hidden" name="_csrf_token" value="<?= contract_h($csrf) ?>"><input
                        type="hidden" name="contract_id" value="<?= $contractId ?>"><input type="file"
                        name="contract_documents[]" multiple required
                        accept=".pdf,.doc,.docx,.msg,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"><button
                        class="contract-btn success" type="submit">بارگذاری مدارک</button></form>
                <small style="color:#6b7280">فرمت‌های مجاز: PDF، Word (doc, docx)، MSG و تصویر (JPG, PNG, WEBP) · حداکثر ۲۰ مگابایت برای
                    هر فایل</small>
                <form id="contractDocDeleteForm" method="post" action="/contracts/document-delete" style="display:none"><input
                        type="hidden" name="_csrf_token" value="<?= contract_h($csrf) ?>"><input type="hidden"
                        name="contract_id" value="<?= $contractId ?>"></form>
            <?php endif; ?>
            <?php endif; ?>
            <?php if ($canManageCurrent): ?><form method="post" action="/contracts/status" class="contract-actions"><input
                        type="hidden" name="_csrf_token" value="<?= contract_h($csrf) ?>"><input type="hidden"
                        name="contract_id" value="<?= $contractId ?>"><select name="status"
                        style="max-width:280px"><?php foreach ($contractStatuses as $key => $label): ?><option
                                value="<?= $key ?>" <?= $contract['status'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?></select><button class="contract-btn" type="submit">ثبت تغییر وضعیت</button></form>
            <?php endif; ?>
        </div>

        <?php if ($canManageCurrent): ?>
            <div class="contract-card">
                <h4>گزارش پیگیری و مراجعات</h4>
                <form method="post" action="/contracts/followup"><input type="hidden" name="_csrf_token"
                        value="<?= contract_h($csrf) ?>"><input type="hidden" name="contract_id" value="<?= $contractId ?>">
                    <div class="contract-grid">
                        <div><label>تاریخ مراجعه (شمسی)</label><input name="visit_date" data-jdp autocomplete="off"
                                placeholder="۱۴۰۵/۰۹/۰۱"></div>
                        <div><label>گزارش مراجعه و اقدامات</label><textarea name="report" required rows="2"></textarea></div>
                    </div><button class="contract-btn" type="submit">ثبت گزارش پیگیری</button>
                </form>
                <?php foreach ($contract['followups'] as $item): ?><div class="contract-entry">
                        <div class="contract-meta"><?= contract_h($item['full_name'] ?? 'کاربر حذف‌شده') ?> ·
                            <?= $item['visit_date'] ? contract_h(jdate('Y/m/d', strtotime($item['visit_date']))) : contract_h(jdate('Y/m/d H:i', strtotime($item['created_at']))) ?>
                        </div><?= nl2br(contract_h($item['report'])) ?>
                    </div><?php endforeach; ?>
            </div>

            <div class="contract-card">
                <h4>نظرات و گفتگو</h4>
                <form method="post" action="/contracts/comment"><input type="hidden" name="_csrf_token"
                        value="<?= contract_h($csrf) ?>"><input type="hidden" name="contract_id"
                        value="<?= $contractId ?>"><textarea name="comment_text" rows="3" required
                        placeholder="نظر یا توضیح خود را بنویسید..."></textarea><button class="contract-btn" type="submit">ثبت
                        نظر</button></form>
                <?php foreach ($contract['comments'] as $item): $isManager = in_array(($item['role_slug'] ?? ''), ['super-admin', 'admin', 'manager'], true); ?>
                    <div class="contract-comment">
                        <div class="contract-meta"><b><?= contract_h($item['full_name'] ?? 'کاربر حذف‌شده') ?></b> ·
                            <?= $isManager ? 'مدیر' : 'کاربر' ?> ·
                            <?= contract_h(jdate('Y/m/d H:i', strtotime($item['created_at']))) ?></div>
                        <?= nl2br(contract_h($item['comment_text'])) ?>
                    </div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="contract-card">
            <h4>تاریخچه تمدیدها</h4>
            <?php if (!$contract['renewals']): ?><p>هنوز تمدیدی ثبت نشده است.</p>
                <?php else: foreach ($contract['renewals'] as $renewal): $snapshot = json_decode($renewal['snapshot_json'], true) ?: [];
                    $old = $snapshot['contract'] ?? []; ?>
                    <details class="contract-entry">
                        <summary>تمدید شماره <?= (int)$renewal['renewal_no'] ?> ·
                            <?= contract_h(jdate('Y/m/d', strtotime($renewal['renewed_at']))) ?> · دوره قبلی
                            <?= $renewal['old_start_date'] ? contract_h(jdate('Y/m/d', strtotime($renewal['old_start_date']))) : '—' ?>
                            تا
                            <?= $renewal['old_end_date'] ? contract_h(jdate('Y/m/d', strtotime($renewal['old_end_date']))) : '—' ?>
                        </summary>
                        <p><b>سازمان:</b> <?= contract_h($old['organization_name'] ?? '') ?></p>
                        <p><b>شرایط قبلی:</b><br><?= nl2br(contract_h($old['contract_terms'] ?? '')) ?></p>
                        <p><b>تعداد پرسنل قبلی:</b> <?= contract_h($old['staff_count'] ?? '') ?> · <b>نمایشگاه:</b>
                            <?= !empty($old['has_showroom']) ? 'دارد' : 'ندارد' ?></p>
                        <p><b>شرح تغییرات ثبت‌شده:</b><br><?= nl2br(contract_h($renewal['change_summary'] ?? '')) ?></p>
                        <p><b>دوره جدید:</b> <?= contract_h(jdate('Y/m/d', strtotime($renewal['new_start_date']))) ?> تا
                            <?= contract_h(jdate('Y/m/d', strtotime($renewal['new_end_date']))) ?></p>
                        <?php if (!empty($snapshot['contacts'])): ?><b>افراد مرتبط در نسخه قبلی:</b>
                            <ul><?php foreach ($snapshot['contacts'] as $p): ?><li><?= contract_h($p['contact_role']) ?>:
                                        <?= contract_h($p['full_name']) ?> (<?= contract_h($p['phone']) ?>)</li><?php endforeach; ?></ul>
                        <?php endif; ?>
                        <?php if (!empty($snapshot['photos'])): ?><div class="contract-photos">
                                <?php foreach ($snapshot['photos'] as $p): ?><a href="<?= contract_h(contract_photo_url($contractId, $p)) ?>"
                                        target="_blank" rel="noopener"><img src="<?= contract_h(contract_photo_url($contractId, $p)) ?>"
                                            alt="تصویر نسخه قبلی"></a><?php endforeach; ?></div><?php endif; ?>
                    </details>
            <?php endforeach;
            endif; ?>
        </div>
        <?php if (!empty($canGrantThisContract)): ?>
            <details class="contract-card contract-access-accordion">
                <summary style="cursor:pointer;font-weight:700;display:flex;align-items:center;gap:8px">
                    <i class="fa fa-user-shield"></i>
                    مدیریت دسترسی اختصاصی قرارداد
                    <span class="contract-meta" style="font-weight:400"> (برای مشاهده و تغییر، باز کنید)</span>
                </summary>
                <div style="margin-top:16px">
                    <p class="contract-meta">فقط کاربران پایین‌دستِ ایجادکننده قرارداد که مجوز مدیریت قراردادها و دسترسی به
                        استان قرارداد یا شعب آن را دارند، در فهرست گیرندگان قرار می‌گیرند. دریافت‌کننده صرفاً به دلیل این
                        واگذاری، حق واگذاری مجدد ندارد.</p>
                    <form method="post" action="/contracts/grant-user" class="contract-filter-form">
                        <input type="hidden" name="_csrf_token" value="<?= contract_h($csrf) ?>">
                        <input type="hidden" name="contract_id" value="<?= $contractId ?>">
                        <div>
                            <label for="contractGrantUser">کاربر دریافت‌کننده</label>
                            <select name="user_id" id="contractGrantUser" required>
                                <option value="">انتخاب کاربر واجد شرایط</option>
                                <?php foreach (($delegationCandidates ?? []) as $candidate): ?>
                                    <option value="<?= (int)$candidate['id'] ?>">
                                        <?= contract_h($candidate['full_name']) ?> ·
                                        <?= contract_h($candidate['role_name'] ?? 'بدون نقش') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="contract-filter-actions">
                            <button type="submit" class="contract-btn success"
                                <?= empty($delegationCandidates) ? 'disabled' : '' ?>>واگذاری دسترسی</button>
                        </div>
                    </form>
                    <h5 style="margin-top:18px">واگذاری‌های مستقیم فعلی</h5>
                    <?php if (empty($delegatedUsers)): ?>
                        <p>هنوز دسترسی مستقیمی به کاربر دیگری واگذار نشده است.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="contract-table">
                                <thead>
                                    <tr>
                                        <th>کاربر</th>
                                        <th>نقش</th>
                                        <th>واگذارکننده</th>
                                        <th>عملیات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($delegatedUsers as $delegated): ?>
                                        <tr>
                                            <td><?= contract_h($delegated['full_name']) ?> (<?= contract_h($delegated['username']) ?>)
                                            </td>
                                            <td><?= contract_h($delegated['role_name'] ?? '—') ?></td>
                                            <td><?= contract_h($delegated['grantor_name'] ?? '—') ?></td>
                                            <td>
                                                <form method="post" action="/contracts/revoke-user"
                                                    onsubmit="return confirm('دسترسی مستقیم این کاربر به قرارداد لغو شود؟')">
                                                    <input type="hidden" name="_csrf_token" value="<?= contract_h($csrf) ?>">
                                                    <input type="hidden" name="contract_id" value="<?= $contractId ?>">
                                                    <input type="hidden" name="user_id" value="<?= (int)$delegated['user_id'] ?>">
                                                    <button type="submit" class="contract-btn danger">لغو دسترسی</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </details>
        <?php endif; ?> <?php else: ?>
        <div class="contract-card">
            <h3>فهرست سازمان‌ها و قراردادها</h3>
            <form method="get" action="/contracts" class="contract-filter-form">
                <div>
                    <label for="contractRegionFilter">استان</label>
                    <select name="region_id" id="contractRegionFilter">
                        <option value="">همه استان‌های مجاز</option>
                        <?php foreach (($regions ?? []) as $region): ?>
                            <option value="<?= (int)$region['id'] ?>"
                                <?= (string)($selectedRegionId ?? '') === (string)$region['id'] ? 'selected' : '' ?>>
                                <?= contract_h($region['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="contractSearch">جستجوی نام سازمان</label>
                    <input type="search" name="q" id="contractSearch" value="<?= contract_h($search ?? '') ?>"
                        placeholder="نام سازمان را وارد کنید...">
                </div>

                <div class="contract-filter-actions">
                    <button type="submit" class="contract-btn">
                        <i class="fa fa-search"></i> جستجو
                    </button>
                    <a href="/contracts" class="contract-btn secondary">پاک‌کردن فیلترها</a>
                </div>
            </form>
            <?php if (!$contracts): ?><p>هنوز سازمانی ثبت نشده است.</p><?php else: ?>
                <div class="table-responsive">
                    <table class="contract-table">
                        <thead>
                            <tr>
                                <th>سازمان</th>
                                <th>وضعیت</th>
                                <th>تعداد پرسنل</th>
                                <th>نوع قرارداد</th>
                                <th>استان</th>
                                <th>شروع</th>
                                <th>پایان</th>
                                <th>جزئیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($contracts as $row): ?><tr>
                                    <td><?= contract_h($row['organization_name']) ?></td>
                                    <td><span
                                            class="contract-status"><?= contract_h($contractStatuses[$row['status']] ?? $row['status']) ?></span>
                                    </td>
                                    <td><?= contract_h($row['staff_count'] ?? '—') ?></td>
                                    <td>
                                        <?= contract_h($contractTypes[$row['contract_type'] ?? 'national'] ?? 'سراسری') ?>
                                    </td>
                                    <td>
                                        <?= !empty($row['region_name'])
                                                                                ? contract_h($row['region_name'])
                                                                                : '—' ?>
                                    </td>
                                    <td><?= $row['start_date'] ? contract_h(jdate('Y/m/d', strtotime($row['start_date']))) : '—' ?>
                                    </td>
                                    <td><?= $row['end_date'] ? contract_h(jdate('Y/m/d', strtotime($row['end_date']))) : '—' ?></td>
                                    <td><a class="contract-btn" href="/contracts?id=<?= (int)$row['id'] ?>">مشاهده پرونده</a></td>
                                </tr><?php endforeach; ?>
                        </tbody>
                    </table>
                </div><?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php if (($isForm && $canManageCurrent) || ($contract && $canManageCurrent)): ?>
    <script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
<?php endif; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/jalalidatepicker.css">
<script src="<?= BASE_URL ?>build/js/jalalidatepicker.min.js"></script>
<script>
    jalaliDatepicker.startWatch({
        minDate: "attr",
        maxDate: "attr"
    });
    (function() {
        const list = document.getElementById('contractContacts');
        const add = document.getElementById('addContractContact');

        function row() {
            return '<div class="contract-contact-row"><input name="contact_role[]" placeholder="سمت (مسئول رفاهی، مالی، مدیرعامل...)"><input name="contact_name[]" placeholder="نام و نام خانوادگی"><input name="contact_phone[]" placeholder="شماره تماس"><button type="button" class="btn btn-outline-danger remove-contact">حذف</button></div>';
        }
        if (add && list) {
            add.addEventListener('click', () => list.insertAdjacentHTML('beforeend', row()));
            list.addEventListener('click', e => {
                if (e.target.closest('.remove-contact')) e.target.closest('.contract-contact-row').remove();
            });
            if (!list.children.length) list.insertAdjacentHTML('beforeend', row());
        }
        const editorOptions = {
            language: {
                ui: 'fa',
                content: 'fa'
            },
            toolbar: ['heading', 'bold', 'italic', 'bulletedList', 'numberedList', 'link', 'blockQuote', 'undo',
                'redo'
            ]
        };
        const editor = document.getElementById('contractPurchaseProcess');
        if (editor && window.ClassicEditor) {
            ClassicEditor.create(editor, editorOptions).catch(err => console.error(err));
        }
        const modalElement = document.getElementById('purchaseProcessModal');
        const modalTextarea = document.getElementById('contractPurchaseProcessModal');
        const modalForm = document.getElementById('purchaseProcessModalForm');
        let modalEditorInstance = null;
        if (modalElement && modalTextarea && window.ClassicEditor) {
            modalElement.addEventListener('shown.bs.modal', function() {
                if (modalEditorInstance) {
                    modalEditorInstance.editing.view.focus();
                    return;
                }
                ClassicEditor.create(modalTextarea, editorOptions).then(function(editor) {
                    modalEditorInstance = editor;
                    editor.editing.view.focus();
                }).catch(function(error) {
                    console.error('CKEditor purchase process:', error);
                });
            });
            if (modalForm) {
                modalForm.addEventListener('submit', function(event) {
                    if (!modalEditorInstance) {
                        event.preventDefault();
                        alert('ویرایشگر مراحل خرید هنوز آماده نشده است. چند لحظه دیگر دوباره تلاش کنید.');
                        return;
                    }
                    modalTextarea.value = modalEditorInstance.getData();
                });
            }
        }
        // استان برای هر دو نوع قرارداد اجباری است و با تغییر نوع پاک یا مخفی نمی‌شود.
        const regionWrapper = document.getElementById('contractRegionWrapper');
        const contractRegion = document.getElementById('contractRegion');
        if (regionWrapper) regionWrapper.style.display = '';
        if (contractRegion) contractRegion.required = true;
    })();
</script>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>