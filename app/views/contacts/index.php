<?php
require_once BASE_PATH . '/app/views/includes/header.php';
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$token = '<input type="hidden" name="_csrf_token" value="' . $e(csrf_token()) . '">';
$query = ['q' => $q, 'type' => $type, 'status' => $status];
$labels = ['allowed' => 'فعال', 'opted_out' => 'عدم تمایل', 'invalid' => 'شماره اشتباه'];
?>
<div class="container-fluid py-3">
    <div class="card"><div class="card-body table-responsive">
        <form method="get" class="row g-2 mb-3">
            <div class="col-md-4"><input class="form-control" name="q" value="<?= $e($q) ?>" placeholder="نام یا شماره"></div>
            <div class="col-md-3"><select class="form-select" name="type">
                <option value="">همه</option>
                <option value="member" <?= $type === 'member' ? 'selected' : '' ?>>عضو باشگاه</option>
                <option value="other" <?= $type === 'other' ? 'selected' : '' ?>>غیرعضو</option>
            </select></div>
            <div class="col-md-3"><select class="form-select" name="status">
                <option value="">همه وضعیت‌ها</option>
                <?php foreach ($labels + ['deleted' => 'حذف‌شده'] as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select></div>
            <div class="col-md-2"><button class="btn btn-primary w-100">نمایش</button></div>
        </form>
        <p><?= number_format($total) ?> مخاطب</p>
        <table class="table table-hover align-middle">
            <thead><tr><th>شماره</th><th>نام</th><th>عضویت</th><th>سازمان</th><th>استان</th><th>گروه‌ها</th><th>وضعیت</th><th>تاریخ ثبت</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($contacts as $c): ?>
                <tr>
                    <td dir="ltr"><?= $e($c['customer_phone_number']) ?></td>
                    <td><?= $e($c['customer_name']) ?></td>
                    <td><span class="badge <?= $c['is_member'] ? 'bg-success' : 'bg-secondary' ?>"><?= $c['is_member'] ? 'عضو' : 'غیرعضو' ?></span></td>
                    <td><?= $e($c['organization_name']) ?></td>
                    <td><?= $e($c['region_name']) ?></td>
                    <td><?= $e($c['group_names']) ?></td>
                    <td><?= $c['deleted_at'] ? 'حذف‌شده' : $e($labels[$c['comm_status']] ?? '') ?></td>
                    <td dir="ltr"><?= $e(format_jalali_datetime($c['created_at'])) ?></td>
                    <td>
                        <?php if ($canManage): ?>
                        <form method="post" action="<?= BASE_URL ?>contacts?<?= $e(http_build_query($query + ['page' => $page])) ?>"
                              class="d-flex gap-1" onsubmit="return confirm('این تغییر اعمال شود؟')">
                            <?= $token ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                            <?php if ($c['deleted_at']): ?>
                                <button class="btn btn-sm btn-outline-success" name="action" value="restore">برگشت</button>
                            <?php else: ?>
                                <?php if ($c['comm_status'] === 'allowed'): ?>
                                    <button class="btn btn-sm btn-outline-warning" name="action" value="block">عدم تمایل</button>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-outline-success" name="action" value="unblock">فعال‌سازی</button>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-outline-danger" name="action" value="delete">حذف</button>
                            <?php endif; ?>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$contacts): ?><tr><td colspan="9" class="text-center">موردی یافت نشد.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <?php if ($pages > 1): for ($i = max(1, $page - 5); $i <= min($pages, $page + 5); $i++): ?>
            <a class="btn btn-sm <?= $i === $page ? 'btn-secondary' : 'btn-outline-secondary' ?>" href="<?= BASE_URL ?>contacts?<?= $e(http_build_query($query + ['page' => $i])) ?>"><?= $i ?></a>
        <?php endfor; endif; ?>
    </div></div>
</div>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
