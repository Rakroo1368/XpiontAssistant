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
                                    <div class="border-top mt-2 pt-2"><strong><?= task_recipient_status_h($comment['author_name']) ?></strong><div><?= nl2br(task_recipient_status_h($comment['comment_text'])) ?></div></div>
                                <?php endforeach; ?>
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
</div>
<script>
(() => {
    const search = document.getElementById('recipientSearch');
    const status = document.getElementById('recipientStatusFilter');
    const execution = document.getElementById('recipientExecutionFilter');
    const cards = Array.from(document.querySelectorAll('.recipientStatusCard'));
    const empty = document.getElementById('recipientNoResults');
    function applyFilters() {
        const q = search.value.trim().toLocaleLowerCase('fa');
        let visible = 0;
        cards.forEach(card => {
            const matches = (!q || card.dataset.search.includes(q)) &&
                (!status.value || card.dataset.status === status.value) &&
                (!execution.value || card.dataset.execution === execution.value);
            card.classList.toggle('d-none', !matches);
            if (matches) visible++;
        });
        empty.classList.toggle('d-none', visible > 0);
    }
    search.addEventListener('input', applyFilters);
    status.addEventListener('change', applyFilters);
    execution.addEventListener('change', applyFilters);
})();
</script>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
