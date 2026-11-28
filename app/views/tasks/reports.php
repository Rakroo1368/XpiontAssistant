<?php
require_once BASE_PATH . '/app/views/includes/header.php';

function task_report_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$kindLabels = [
    'organizational' => 'سازمانی',
    'personal_reminder' => 'یادآوری شخصی',
    'branch_reminder' => 'یادآوری هم‌شعبه‌ای',
];
$statusLabels = [
    'draft' => 'پیش‌نویس',
    'active' => 'در جریان',
    'awaiting_review' => 'در انتظار بررسی',
    'closed' => 'بسته‌شده',
    'cancelled' => 'لغوشده',
];
?>
<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="mb-1">گزارش تسک‌های ثبت‌شده توسط من</h2>
            <div class="text-muted">این گزارش فقط شامل تسک‌هایی است که خودتان ثبت کرده‌اید.</div>
        </div>
        <a href="<?= BASE_URL ?>tasks" class="btn btn-outline-secondary">بازگشت به تسک‌ها</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted">کل تسک‌ها</div><div class="fs-3 fw-bold"><?= number_format((int)($summary['total_tasks'] ?? 0)) ?></div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted">در جریان</div><div class="fs-3 fw-bold"><?= number_format((int)($summary['active_tasks'] ?? 0)) ?></div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted">در انتظار بررسی</div><div class="fs-3 fw-bold"><?= number_format((int)($summary['awaiting_review_tasks'] ?? 0)) ?></div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted">بسته‌شده</div><div class="fs-3 fw-bold"><?= number_format((int)($summary['closed_tasks'] ?? 0)) ?></div></div></div></div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white"><strong>جزئیات عملکرد تسک‌ها</strong></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>عنوان</th><th>نوع</th><th>وضعیت</th><th>مخاطبان فعال</th><th>پاسخ‌داده</th><th>پاسخ‌نداده</th><th>تغییرات پاسخ</th><th>مهلت</th></tr></thead>
                <tbody>
                <?php if (!$tasks): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">هنوز تسکی ثبت نکرده‌اید.</td></tr>
                <?php else: ?>
                    <?php foreach ($tasks as $task): ?>
                    <tr>
                        <td><a href="<?= BASE_URL ?>tasks/detail?id=<?= (int)$task['id'] ?>"><?= task_report_h($task['title']) ?></a></td>
                        <td><?= task_report_h($kindLabels[$task['task_kind']] ?? $task['task_kind']) ?></td>
                        <td><?= task_report_h($statusLabels[$task['status']] ?? $task['status']) ?></td>
                        <td><?= number_format((int)$task['recipient_count']) ?></td>
                        <td><?= number_format((int)$task['responded_count']) ?></td>
                        <td><?= number_format((int)$task['pending_count']) ?></td>
                        <td><a href="<?= BASE_URL ?>tasks/recipient-status?id=<?= (int)$task['id'] ?>"><?= number_format((int)$task['response_change_count']) ?> — مشاهده جزئیات</a></td>
                        <td><?= $task['due_at'] ? task_report_h(function_exists('jdate') ? jdate('Y/m/d H:i', strtotime($task['due_at'])) : $task['due_at']) : '—' ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
