<?php
require_once BASE_PATH . '/app/views/includes/header.php';

function notification_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="mb-1">اعلان‌های من</h2>
            <div class="text-muted"><?= number_format((int)$unreadCount) ?> اعلان خوانده‌نشده</div>
        </div>
        <?php if ($unreadCount > 0): ?>
            <button class="btn btn-outline-primary" id="markAllNotificationsRead" type="button">خواندن همه اعلان‌ها</button>
        <?php endif; ?>
    </div>

    <div id="notificationMessage" class="text-muted mb-3" role="status"></div>

    <?php if (!$notifications): ?>
        <div class="card"><div class="card-body text-center text-muted py-5">اعلانی برای نمایش وجود ندارد.</div></div>
    <?php else: ?>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($notifications as $notification): ?>
                <?php
                $isUnread = empty($notification['read_at']);
                $targetUrl = $notification['task_id']
                    ? BASE_URL . 'tasks/detail?id=' . (int)$notification['task_id']
                    : ($notification['event_id'] ? BASE_URL . 'events/detail?id=' . (int)$notification['event_id'] : '#');
                $relatedTitle = $notification['task_title'] ?: ($notification['event_title'] ?: '');
                ?>
                <article class="card <?= $isUnread ? 'border-primary' : '' ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <strong><?= notification_h($notification['title']) ?></strong>
                                    <?php if ($isUnread): ?><span class="badge bg-primary">جدید</span><?php endif; ?>
                                </div>
                                <div><?= notification_h($notification['message'] ?? '') ?></div>
                                <?php if ($relatedTitle !== ''): ?>
                                    <div class="mt-2"><a href="<?= notification_h($targetUrl) ?>"><?= notification_h($relatedTitle) ?></a></div>
                                <?php endif; ?>
                                <small class="text-muted d-block mt-2"><?= notification_h($notification['scheduled_at']) ?></small>
                            </div>
                            <?php if ($isUnread): ?>
                                <button class="btn btn-sm btn-outline-secondary markNotificationRead" type="button" data-id="<?= (int)$notification['id'] ?>">خواندم</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
(() => {
    const csrf = <?= json_encode($csrf) ?>;
    const message = document.getElementById('notificationMessage');

    async function post(operation, notificationId = null) {
        const body = new FormData();
        body.append('_csrf_token', csrf);
        body.append('operation', operation);
        if (notificationId) body.append('notification_id', notificationId);
        const response = await fetch('/notifications/tasks/ajax-handler', {method: 'POST', body, credentials: 'same-origin'});
        const result = await response.json();
        if (!result.success) throw new Error(result.message || 'عملیات انجام نشد.');
        return result;
    }

    document.querySelectorAll('.markNotificationRead').forEach(button => {
        button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                await post('mark_read', button.dataset.id);
                window.location.reload();
            } catch (error) {
                message.textContent = error.message;
                button.disabled = false;
            }
        });
    });

    const markAll = document.getElementById('markAllNotificationsRead');
    if (markAll) {
        markAll.addEventListener('click', async () => {
            markAll.disabled = true;
            try {
                await post('mark_all_read');
                window.location.reload();
            } catch (error) {
                message.textContent = error.message;
                markAll.disabled = false;
            }
        });
    }
})();
</script>

<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
