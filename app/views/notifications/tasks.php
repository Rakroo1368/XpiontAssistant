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

    <div class="d-flex gap-2 mb-3">
        <button class="btn btn-primary notificationTab" type="button" data-target="notificationFeed">اعلان‌ها</button>
        <button class="btn btn-outline-primary notificationTab" type="button" data-target="recipientTaskFeed">تسک‌هایی که مخاطب آن‌ها هستم</button>
    </div>
    <section id="notificationFeed">
        <input class="form-control mb-3 notificationSearch" type="search" placeholder="جست‌وجو در اعلان‌ها">
        <h5>خوانده‌نشده</h5>
        <div class="d-flex flex-column gap-2 mb-4">
        <?php $unreadItems = array_values(array_filter($notifications, static fn($n) => empty($n['read_at']))); ?>
        <?php if (!$unreadItems): ?><div class="text-muted py-3">اعلان خوانده‌نشده‌ای وجود ندارد.</div><?php endif; ?>
        <?php foreach ($unreadItems as $notification): ?>
            <?php $targetUrl = $notification['task_id'] ? BASE_URL . 'tasks/detail?id=' . (int)$notification['task_id'] : ($notification['event_id'] ? BASE_URL . 'events/detail?id=' . (int)$notification['event_id'] : '#'); $relatedTitle = $notification['task_title'] ?: ($notification['event_title'] ?: ''); ?>
            <article class="card notificationCard" data-search="<?= notification_h(mb_strtolower($notification['title'].' '.$notification['message'].' '.$relatedTitle, 'UTF-8')) ?>">
                <div class="card-body d-flex justify-content-between gap-3">
                    <div><strong><a class="notificationOpen" data-notification-id="<?= (int)$notification['id'] ?>" href="<?= notification_h($targetUrl) ?>"><?= notification_h($notification['title']) ?></a></strong><div><?= notification_h($notification['message'] ?? '') ?></div>
                        <?php if ($relatedTitle !== ''): ?><div class="mt-2"><a class="notificationOpen" data-notification-id="<?= (int)$notification['id'] ?>" href="<?= notification_h($targetUrl) ?>"><?= notification_h($relatedTitle) ?></a></div><?php endif; ?>
                        <small class="text-muted"><?= function_exists('jdate') ? notification_h(jdate('Y/m/d H:i', strtotime($notification['scheduled_at']))) : notification_h($notification['scheduled_at']) ?></small>
                    </div>
                    <button class="btn btn-sm btn-outline-secondary markNotificationRead" type="button" data-id="<?= (int)$notification['id'] ?>">خواندم</button>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
        <h5>خوانده‌شده</h5>
        <div class="d-flex flex-column gap-2">
        <?php $readItems = array_values(array_filter($notifications, static fn($n) => !empty($n['read_at']))); ?>
        <?php if (!$readItems): ?><div class="text-muted py-3">اعلان خوانده‌شده‌ای وجود ندارد.</div><?php endif; ?>
        <?php foreach ($readItems as $notification): ?>
            <?php $targetUrl = $notification['task_id'] ? BASE_URL . 'tasks/detail?id=' . (int)$notification['task_id'] : ($notification['event_id'] ? BASE_URL . 'events/detail?id=' . (int)$notification['event_id'] : '#'); $relatedTitle = $notification['task_title'] ?: ($notification['event_title'] ?: ''); ?>
            <article class="card notificationCard" data-search="<?= notification_h(mb_strtolower($notification['title'].' '.$notification['message'].' '.$relatedTitle, 'UTF-8')) ?>">
                <div class="card-body"><strong><?= notification_h($notification['title']) ?></strong><div><?= notification_h($notification['message'] ?? '') ?></div>
                    <?php if ($relatedTitle !== ''): ?><div class="mt-2"><a class="notificationOpen" data-notification-id="<?= (int)$notification['id'] ?>" href="<?= notification_h($targetUrl) ?>"><?= notification_h($relatedTitle) ?></a></div><?php endif; ?>
                    <small class="text-muted"><?= function_exists('jdate') ? notification_h(jdate('Y/m/d H:i', strtotime($notification['scheduled_at']))) : notification_h($notification['scheduled_at']) ?></small>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
    </section>
    <section id="recipientTaskFeed" class="d-none">
        <input class="form-control mb-3" id="recipientTaskSearch" type="search" placeholder="جست‌وجو در تسک‌های مخاطب">
        <div class="d-flex flex-column gap-2">
        <?php if (!$recipientTasks): ?><div class="text-muted py-4 text-center">تسکی که مخاطب آن باشید وجود ندارد.</div><?php endif; ?>
        <?php foreach ($recipientTasks as $task): ?>
            <article class="card recipientTaskCard" data-search="<?= notification_h(mb_strtolower($task['title'].' '.$task['creator_name'], 'UTF-8')) ?>">
                <div class="card-body d-flex justify-content-between flex-wrap gap-2">
                    <div><a href="<?= BASE_URL ?>tasks/detail?id=<?= (int)$task['id'] ?>"><strong><?= notification_h($task['title']) ?></strong></a>
                        <div class="small text-muted">ثبت‌کننده: <?= notification_h($task['creator_name']) ?> · <?= $task['response_status'] === 'pending' ? 'منتظر پاسخ شما' : ($task['response_status'] === 'responded' ? 'پاسخ ثبت شده' : 'اطلاع‌رسانی') ?></div>
                    </div>
                    <span class="small text-muted"><?= $task['due_at'] && function_exists('jdate') ? notification_h(jdate('Y/m/d H:i', strtotime($task['due_at']))) : 'بدون مهلت' ?></span>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
    </section>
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

    document.querySelectorAll('.notificationTab').forEach(button => {
        button.addEventListener('click', () => {
            document.getElementById('notificationFeed').classList.toggle('d-none', button.dataset.target !== 'notificationFeed');
            document.getElementById('recipientTaskFeed').classList.toggle('d-none', button.dataset.target !== 'recipientTaskFeed');
            document.querySelectorAll('.notificationTab').forEach(tab => {
                tab.classList.toggle('btn-primary', tab === button);
                tab.classList.toggle('btn-outline-primary', tab !== button);
            });
        });
    });
    document.querySelectorAll('.notificationSearch').forEach(input => input.addEventListener('input', () => {
        const q = input.value.trim().toLocaleLowerCase('fa');
        document.querySelectorAll('.notificationCard').forEach(card => card.classList.toggle('d-none', !!q && !card.dataset.search.includes(q)));
    }));
    const taskSearch = document.getElementById('recipientTaskSearch');
    if (taskSearch) taskSearch.addEventListener('input', () => {
        const q = taskSearch.value.trim().toLocaleLowerCase('fa');
        document.querySelectorAll('.recipientTaskCard').forEach(card => card.classList.toggle('d-none', !!q && !card.dataset.search.includes(q)));
    });

    document.querySelectorAll('.notificationOpen').forEach(link => {
        link.addEventListener('click', async event => {
            event.preventDefault();
            const target = event.currentTarget.href;
            try {
                await post('mark_read', event.currentTarget.dataset.notificationId);
                window.location.href = target;
            } catch (error) {
                message.textContent = error.message;
            }
        });
    });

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
