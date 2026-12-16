<?php
require_once BASE_PATH . '/app/views/includes/header.php';
function dash_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$isNew = !$dashboard;
$groups = [];
foreach ($catalog as $key => $meta) $groups[$meta['type']][$key] = $meta;
$order = 0;
?>
<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h4 class="mb-0"><?= $isNew ? 'داشبورد جدید' : 'ویرایش داشبورد' ?></h4>
        <a class="btn btn-outline-secondary btn-sm" href="/dashboards/manage">بازگشت</a>
    </div>
    <form method="post" action="/dashboards/manage/save">
        <input type="hidden" name="_csrf_token" value="<?= dash_h(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int)($dashboard['id'] ?? 0) ?>">
        <div class="card shadow-sm mb-3"><div class="card-body row g-3">
            <div class="col-md-6"><label class="form-label" for="dTitle">عنوان</label>
                <input class="form-control" id="dTitle" name="title" maxlength="150" required value="<?= dash_h($dashboard['title'] ?? '') ?>"></div>
            <div class="col-md-3"><label class="form-label" for="dSort">ترتیب نمایش</label>
                <input class="form-control" id="dSort" type="number" name="sort_order" value="<?= (int)($dashboard['sort_order'] ?? 100) ?>"></div>
            <div class="col-md-3 d-flex align-items-end"><div class="form-check">
                <input class="form-check-input" type="checkbox" id="dActive" name="is_active" value="1" <?= ($dashboard['is_active'] ?? 1) ? 'checked' : '' ?>>
                <label class="form-check-label" for="dActive">فعال</label></div></div>
            <div class="col-12"><label class="form-label" for="dDesc">توضیح</label>
                <input class="form-control" id="dDesc" name="description" maxlength="500" value="<?= dash_h($dashboard['description'] ?? '') ?>"></div>
        </div></div>

        <div class="card shadow-sm mb-3"><div class="card-header bg-white fw-bold">نقش‌های دارای دسترسی</div><div class="card-body">
            <p class="text-muted small">کاربرانی که یکی از این نقش‌ها را دارند، این داشبورد را در صفحه‌ی داشبورد خود می‌بینند. مدیران داشبورد همه‌ی داشبوردهای فعال را می‌بینند.</p>
            <div class="row g-2">
                <?php foreach ($roles as $role): ?>
                    <div class="col-6 col-md-3"><div class="form-check">
                        <input class="form-check-input" type="checkbox" id="role<?= (int)$role['id'] ?>" name="role_ids[]" value="<?= (int)$role['id'] ?>" <?= in_array((int)$role['id'], $selectedRoles, true) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="role<?= (int)$role['id'] ?>"><?= dash_h($role['role_name']) ?></label></div></div>
                <?php endforeach; ?>
            </div>
        </div></div>

        <div class="card shadow-sm mb-3"><div class="card-header bg-white fw-bold">ویجت‌ها</div><div class="card-body">
            <p class="text-muted small">ویجت‌های موردنظر را تیک بزنید، عرض و ترتیب (عدد کمتر = بالاتر) را مشخص کنید. ویجت‌های فروش پس از اتصال سیستم فروش داده نشان می‌دهند.</p>
            <?php foreach ($groups as $type => $items): ?>
                <h6 class="mt-3"><?= dash_h(DashboardRegistry::TYPE_LABELS[$type] ?? $type) ?></h6>
                <div class="table-responsive"><table class="table table-sm align-middle">
                    <tbody>
                    <?php foreach ($items as $key => $meta):
                        $order += 10;
                        $selected = $selectedWidgets[$key] ?? null; ?>
                        <tr>
                            <td style="width:40px"><input class="form-check-input" type="checkbox" name="widgets[<?= dash_h($key) ?>][enabled]" value="1" id="wg_<?= dash_h($key) ?>" <?= $selected ? 'checked' : '' ?>></td>
                            <td><label for="wg_<?= dash_h($key) ?>"><?= dash_h($meta['title']) ?></label></td>
                            <td style="width:150px"><select class="form-select form-select-sm" name="widgets[<?= dash_h($key) ?>][w]">
                                <?php foreach (DashboardRegistry::WIDTHS as $w => $label): ?><option value="<?= $w ?>" <?= (int)($selected['w'] ?? $meta['w']) === $w ? 'selected' : '' ?>><?= dash_h($label) ?></option><?php endforeach; ?>
                            </select></td>
                            <td style="width:100px"><input class="form-control form-control-sm" type="number" name="widgets[<?= dash_h($key) ?>][order]" value="<?= (int)($selected['order'] ?? $order + 1000) ?>" title="ترتیب"></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
            <?php endforeach; ?>
        </div></div>
        <button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> ذخیره</button>
    </form>
</div>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
