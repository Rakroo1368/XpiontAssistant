<?php
require_once BASE_PATH . '/app/views/includes/header.php';
function task_recipient_status_h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$task = $detail['task'];
$responsesByRecipient = [];
foreach ($detail['responses'] as $response) $responsesByRecipient[(int)$response['task_recipient_id']][] = $response;
$statusLabels = ['pending' => 'پاسخ نداده', 'responded' => 'پاسخ داده', 'not_required' => 'بدون نیاز به پاسخ'];
$executionLabels = ['new' => 'جدید', 'tracking' => 'در حال پیگیری', 'in_progress' => 'در حال انجام', 'done' => 'انجام‌شده'];
?>
<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div><h2 class="mb-1">وضعیت پاسخ مخاطبان</h2><div class="text-muted"><?= task_recipient_status_h($task['title']) ?></div></div>
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>tasks/detail?id=<?= (int)$task['id'] ?>">بازگشت به تسک</a>
    </div>
    <div class="row g-2 mb-3">
        <div class="col-md-6"><input class="form-control" id="recipientSearch" type="search" placeholder="جست‌وجو بر اساس نام مخاطب یا پاسخ‌دهنده"></div>
        <div class="col-md-3"><select class="form-select" id="recipientStatusFilter"><option value="">همه وضعیت‌های پاسخ</option><option value="pending">پاسخ نداده</option><option value="responded">پاسخ داده</option><option value="not_required">بدون نیاز به پاسخ</option></select></div>
        <div class="col-md-3"><select class="form-select" id="recipientExecutionFilter"><option value="">همه وضعیت‌های اجرا</option><option value="new">جدید</option><option value="tracking">در حال پیگیری</option><option value="in_progress">در حال انجام</option><option value="done">انجام‌شده</option></select></div>
    </div>
    <div class="d-flex justify-content-between text-muted small mb-2"><span>تعداد مخاطبان: <?= count($detail['recipients']) ?></span><span>افرادی که پاسخ خود را تغییر داده‌اند در ابتدای فهرست قرار دارند.</span></div>
    <div id="recipientStatusList" class="d-flex flex-column gap-2">
    <?php foreach ($detail['recipients'] as $recipient): ?>
        <?php
        $rid = (int)$recipient['id'];
        $responses = $responsesByRecipient[$rid] ?? [];
        $lastResponder = $responses ? end($responses)['submitter_name'] : '';
        $searchText = mb_strtolower(($recipient['recipient_name_snapshot'] ?? '') . ' ' . ($recipient['response_user_name'] ?? '') . ' ' . $lastResponder, 'UTF-8');
        ?>
        <article class="card recipientStatusCard"
            data-search="<?= task_recipient_status_h($searchText) ?>"
            data-status="<?= task_recipient_status_h($recipient['response_status']) ?>"
            data-execution="<?= task_recipient_status_h($recipient['execution_status']) ?>">
            <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                <strong><?= task_recipient_status_h($recipient['recipient_name_snapshot'] ?: $recipient['recipient_branch_snapshot']) ?></strong>
                <span class="small text-muted"><?= (int)($recipient['response_change_count'] ?? 0) ?> تغییر پاسخ</span>
            </div>
            <div class="card-body">
                <div class="row g-2 small mb-2">
                    <div class="col-md-3">پاسخ: <strong><?= task_recipient_status_h($statusLabels[$recipient['response_status']] ?? $recipient['response_status']) ?></strong></div>
                    <div class="col-md-3">اجرا: <strong><?= task_recipient_status_h($executionLabels[$recipient['execution_status']] ?? $recipient['execution_status']) ?></strong></div>
                    <div class="col-md-3">پاسخ‌دهنده: <?= task_recipient_status_h($recipient['response_user_name'] ?? '—') ?></div>
                    <div class="col-md-3">آخرین تغییر: <?= !empty($recipient['last_response_change_at']) && function_exists('jdate') ? task_recipient_status_h(jdate('Y/m/d H:i', strtotime($recipient['last_response_change_at']))) : '—' ?></div>
                </div>
                <?php if (!$responses): ?>
                    <div class="text-muted">هنوز پاسخی ثبت نشده است.</div>
                <?php else: ?>
                    <details>
                        <summary class="text-primary" style="cursor:pointer">مشاهده پاسخ‌ها، گفت‌وگو و فایل‌ها (<?= count($responses) ?>)</summary>
                        <div class="pt-3">
                        <?php foreach ($responses as $response): ?>
                            <div class="border rounded p-3 mb-2">
                                <div class="d-flex justify-content-between flex-wrap gap-2 small text-muted mb-2">
                                    <strong><?= task_recipient_status_h($response['submitter_name']) ?> · <?= ($response['response_kind'] ?? 'report') === 'question' ? 'سؤال' : 'گزارش' ?></strong>
                                    <span><?= function_exists('jdate') ? task_recipient_status_h(jdate('Y/m/d H:i', strtotime($response['created_at']))) : task_recipient_status_h($response['created_at']) ?></span>
                                </div>
                                <div style="white-space:pre-wrap"><?= task_recipient_status_h($response['response_text'] ?? '') ?></div>
                                <?php if (!empty($responseAttachments[(int)$response['id']])): ?>
                                    <ul class="mt-2"><?php foreach ($responseAttachments[(int)$response['id']] as $attachment): ?><li><a href="<?= BASE_URL ?>work-attachments/download?id=<?= (int)$attachment['id'] ?>"><?= task_recipient_status_h($attachment['original_name']) ?></a></li><?php endforeach; ?></ul>
                                <?php endif; ?>
                                <?php if (!empty($response['events'])): ?>
                                    <div class="mt-2"><strong>ایونت‌ها:</strong> <?php foreach ($response['events'] as $event): ?><a class="ms-2" href="<?= BASE_URL ?>events/detail?id=<?= (int)$event['event_id'] ?>"><?= task_recipient_status_h($event['title']) ?></a><?php endforeach; ?></div>
                                <?php endif; ?>
                                <?php foreach (($response['comments'] ?? []) as $comment): ?>
                                    <div class="border-top mt-2 pt-2">
                                        <div class="d-flex justify-content-between flex-wrap gap-2">
                                            <strong><?= task_recipient_status_h($comment['author_name']) ?></strong>
                                            <small class="text-muted"><?= !empty($comment['created_at']) && function_exists('jdate') ? task_recipient_status_h(jdate('Y/m/d H:i', strtotime($comment['created_at']))) : task_recipient_status_h($comment['created_at'] ?? '') ?></small>
                                        </div>
                                        <div style="white-space:pre-wrap"><?= task_recipient_status_h($comment['comment_text']) ?></div>
                                    </div>
                                <?php endforeach; ?>
                                <form class="recipientStatusCommentForm border-top mt-3 pt-3">
                                    <input type="hidden" name="_csrf_token" value="<?= task_recipient_status_h($csrf) ?>">
                                    <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                                    <input type="hidden" name="response_id" value="<?= (int)$response['id'] ?>">
                                    <label class="form-label"><?= ($response['response_kind'] ?? 'report') === 'question' ? 'پاسخ ثبت‌کننده به سؤال مخاطب' : 'پاسخ / توضیح ثبت‌کننده درباره این گزارش' ?></label>
                                    <textarea class="form-control mb-2" name="comment_text" rows="2" maxlength="5000" required placeholder="پاسخ یا توضیح خود را بنویسید..."></textarea>
                                    <button class="btn btn-sm btn-primary" type="submit">ثبت پاسخ</button>
                                    <span class="text-muted ms-2 recipientStatusCommentMessage" role="status"></span>
                                </form>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    </details>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
    <div id="recipientNoResults" class="alert alert-light text-center d-none mt-3">مخاطبی با این فیلترها پیدا نشد.</div>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3" id="recipientPagination">
        <small class="text-muted" id="recipientPageInfo"></small>
        <div class="btn-group" dir="ltr">
            <button type="button" class="btn btn-outline-secondary btn-sm" id="recipientPrev">قبلی</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="recipientNext">بعدی</button>
        </div>
    </div>
</div>
<script>
(() => {
    const search = document.getElementById('recipientSearch');
    const status = document.getElementById('recipientStatusFilter');
    const execution = document.getElementById('recipientExecutionFilter');
    const cards = Array.from(document.querySelectorAll('.recipientStatusCard'));
    const empty = document.getElementById('recipientNoResults');
    const pageInfo = document.getElementById('recipientPageInfo');
    const prev = document.getElementById('recipientPrev');
    const next = document.getElementById('recipientNext');
    const pageSize = 10;
    let currentPage = 1;

    function render() {
        const q = search.value.trim().toLocaleLowerCase('fa');
        const filtered = cards.filter(card =>
            (!q || card.dataset.search.includes(q)) &&
            (!status.value || card.dataset.status === status.value) &&
            (!execution.value || card.dataset.execution === execution.value)
        );
        const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
        currentPage = Math.min(currentPage, totalPages);
        const start = (currentPage - 1) * pageSize;
        const visible = new Set(filtered.slice(start, start + pageSize));
        cards.forEach(card => card.classList.toggle('d-none', !visible.has(card)));
        empty.classList.toggle('d-none', filtered.length > 0);
        pageInfo.textContent = filtered.length
            ? 'نمایش ' + (start + 1) + ' تا ' + Math.min(start + pageSize, filtered.length) + ' از ' + filtered.length + ' مخاطب — صفحه ' + currentPage + ' از ' + totalPages
            : '۰ مخاطب';
        prev.disabled = currentPage <= 1 || filtered.length === 0;
        next.disabled = currentPage >= totalPages || filtered.length === 0;
    }

    search.addEventListener('input', () => { currentPage = 1; render(); });
    status.addEventListener('change', () => { currentPage = 1; render(); });
    execution.addEventListener('change', () => { currentPage = 1; render(); });
    prev.addEventListener('click', () => { if (currentPage > 1) { currentPage--; render(); } });
    next.addEventListener('click', () => { currentPage++; render(); });
    document.querySelectorAll('.recipientStatusCommentForm').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            const message = form.querySelector('.recipientStatusCommentMessage');
            const body = new FormData(form);
            body.append('operation', 'add_response_comment');
            button.disabled = true;
            message.textContent = 'در حال ثبت پاسخ...';
            try {
                const response = await fetch('/tasks/ajax-handler', {
                    method: 'POST',
                    body,
                    credentials: 'same-origin'
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'ثبت پاسخ انجام نشد.');
                }
                message.textContent = result.message || 'پاسخ ثبت شد.';
                window.location.reload();
            } catch (error) {
                message.textContent = error.message || 'خطا در ثبت پاسخ.';
                button.disabled = false;
            }
        });
    });

    render();
})();
</script>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
