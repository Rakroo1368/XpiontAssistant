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
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">کل تسک‌ها</div>
                    <div class="fs-3 fw-bold"><?= number_format((int)($summary['total_tasks'] ?? 0)) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">در جریان</div>
                    <div class="fs-3 fw-bold"><?= number_format((int)($summary['active_tasks'] ?? 0)) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">در انتظار بررسی</div>
                    <div class="fs-3 fw-bold"><?= number_format((int)($summary['awaiting_review_tasks'] ?? 0)) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">بسته‌شده</div>
                    <div class="fs-3 fw-bold"><?= number_format((int)($summary['closed_tasks'] ?? 0)) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white"><strong>جزئیات عملکرد تسک‌ها</strong></div>
        <div class="row g-2 p-3">
            <div class="col-md-4"><input type="search" class="form-control" id="taskReportSearch"
                    placeholder="جست‌وجوی عنوان یا نوع تسک"></div>
            <div class="col-md-3"><select class="form-select" id="taskReportStatus">
                    <option value="">همه وضعیت‌ها</option>
                    <option value="active">در جریان</option>
                    <option value="awaiting_review">در انتظار بررسی</option>
                    <option value="closed">بسته‌شده</option>
                    <option value="cancelled">لغوشده</option>
                </select></div>
            <div class="col-md-3"><select class="form-select" id="taskReportKind">
                    <option value="">همه انواع</option>
                    <option value="organizational">سازمانی</option>
                    <option value="personal_reminder">یادآوری شخصی</option>
                    <option value="branch_reminder">یادآوری هم‌شعبه‌ای</option>
                </select></div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>عنوان</th>
                        <th>نوع</th>
                        <th>وضعیت</th>
                        <th>مخاطبان فعال</th>
                        <th>پاسخ‌داده</th>
                        <th>پاسخ‌نداده</th>
                        <th>تغییرات پاسخ</th>
                        <th>مهلت</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$tasks): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">هنوز تسکی ثبت نکرده‌اید.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tasks as $task): ?>
                            <?php $taskSearch = mb_strtolower(($task['title'] ?? '') . ' ' . ($kindLabels[$task['task_kind']] ?? $task['task_kind']), 'UTF-8'); ?>
                            <tr class="taskReportRow" data-search="<?= task_report_h($taskSearch) ?>"
                                data-status="<?= task_report_h($task['status']) ?>"
                                data-kind="<?= task_report_h($task['task_kind']) ?>">
                                <td><a
                                        href="<?= BASE_URL ?>tasks/detail?id=<?= (int)$task['id'] ?>"><?= task_report_h($task['title']) ?></a>
                                </td>
                                <td><?= task_report_h($kindLabels[$task['task_kind']] ?? $task['task_kind']) ?></td>
                                <td><?= task_report_h($statusLabels[$task['status']] ?? $task['status']) ?></td>
                                <td><?= number_format((int)$task['recipient_count']) ?></td>
                                <td><?= number_format((int)$task['responded_count']) ?></td>
                                <td><?= number_format((int)$task['pending_count']) ?></td>
                                <td><a href="<?= BASE_URL ?>tasks/recipient-status?id=<?= (int)$task['id'] ?>"><?= number_format((int)$task['response_change_count']) ?>
                                        — مشاهده جزئیات</a></td>
                                <td><?= $task['due_at'] ? task_report_h(function_exists('jdate') ? jdate('Y/m/d H:i', strtotime($task['due_at'])) : $task['due_at']) : '—' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3">
            <small class="text-muted" id="taskReportPageInfo"></small>
            <div class="btn-group" dir="ltr">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="taskReportPrev">قبلی</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="taskReportNext">بعدی</button>
            </div>
        </div>
    </div>
</div>
<script>
    (() => {
        const rows = Array.from(document.querySelectorAll('.taskReportRow'));
        const search = document.getElementById('taskReportSearch');
        const status = document.getElementById('taskReportStatus');
        const kind = document.getElementById('taskReportKind');
        const info = document.getElementById('taskReportPageInfo');
        const prev = document.getElementById('taskReportPrev');
        const next = document.getElementById('taskReportNext');
        let page = 1;
        const size = 10;

        function render() {
            const q = search.value.trim().toLocaleLowerCase('fa');
            const filtered = rows.filter(row => (!q || row.dataset.search.includes(q)) && (!status.value || row.dataset
                .status === status.value) && (!kind.value || row.dataset.kind === kind.value));
            const pages = Math.max(1, Math.ceil(filtered.length / size));
            page = Math.min(page, pages);
            const start = (page - 1) * size;
            const visible = new Set(filtered.slice(start, start + size));
            rows.forEach(row => row.classList.toggle('d-none', !visible.has(row)));
            info.textContent = filtered.length ? 'نمایش ' + (start + 1) + ' تا ' + Math.min(start + size, filtered
                .length) + ' از ' + filtered.length + ' تسک — صفحه ' + page + ' از ' + pages : 'تسکی پیدا نشد';
            prev.disabled = page <= 1 || !filtered.length;
            next.disabled = page >= pages || !filtered.length;
        }
        search.addEventListener('input', () => {
            page = 1;
            render();
        });
        status.addEventListener('change', () => {
            page = 1;
            render();
        });
        kind.addEventListener('change', () => {
            page = 1;
            render();
        });
        prev.addEventListener('click', () => {
            page--;
            render();
        });
        next.addEventListener('click', () => {
            page++;
            render();
        });
        render();
    })();
</script>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>