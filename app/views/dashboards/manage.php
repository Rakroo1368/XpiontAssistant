<?php
require_once BASE_PATH . '/app/views/includes/header.php';
function dash_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h4 class="mb-0">مدیریت داشبوردها</h4>
        <a class="btn btn-primary" href="/dashboards/manage/edit"><i class="fa fa-plus"></i> داشبورد جدید</a>
    </div>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>عنوان</th><th>نقش‌های دارای دسترسی</th><th class="text-center">ویجت</th><th class="text-center">ترتیب</th><th class="text-center">وضعیت</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($dashboards as $dashboard): ?>
                        <tr>
                            <td><b><?= dash_h($dashboard['title']) ?></b>
                                <?php if ($dashboard['description']): ?><div class="small text-muted"><?= dash_h($dashboard['description']) ?></div><?php endif; ?></td>
                            <td><?= $dashboard['role_names'] ? dash_h($dashboard['role_names']) : '<span class="text-muted">هیچ نقشی (فقط مدیران داشبورد)</span>' ?></td>
                            <td class="text-center"><?= count(DashboardService::widgetsOf($dashboard)) ?></td>
                            <td class="text-center"><?= (int)$dashboard['sort_order'] ?></td>
                            <td class="text-center"><?= $dashboard['is_active'] ? '<span class="badge bg-success">فعال</span>' : '<span class="badge bg-secondary">غیرفعال</span>' ?></td>
                            <td class="text-nowrap text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="/dashboard?d=<?= dash_h($dashboard['slug']) ?>">مشاهده</a>
                                <a class="btn btn-sm btn-outline-primary" href="/dashboards/manage/edit?id=<?= (int)$dashboard['id'] ?>">ویرایش</a>
                                <form method="post" action="/dashboards/manage/delete" class="d-inline" onsubmit="return confirm('این داشبورد حذف شود؟')">
                                    <input type="hidden" name="_csrf_token" value="<?= dash_h(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$dashboard['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">حذف</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$dashboards): ?><tr><td colspan="6" class="text-center text-muted py-4">هنوز داشبوردی ساخته نشده است.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
