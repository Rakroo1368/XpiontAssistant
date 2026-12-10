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
        <input class="form-control mb-3" id="notificationSearch" type="search" placeholder="جست‌وجو در اعلان‌ها (در تمام سوابق)">
        <h5>خوانده‌نشده</h5>
        <div class="d-flex flex-column gap-2 mb-2" id="list-unread" data-offset="<?= (int)$unreadPage['next_offset'] ?>" data-has-more="<?= $unreadPage['has_more'] ? '1' : '0' ?>">
        <?php if (!$unreadPage['items']): ?><div class="text-muted py-3 emptyNote">اعلان خوانده‌نشده‌ای وجود ندارد.</div><?php endif; ?>
        <?php foreach ($unreadPage['items'] as $notification): ?>
            <?php $targetUrl = $notification['task_id'] ? BASE_URL . (in_array($notification['notification_type'] ?? '', ['task_question', 'task_response'], true) ? 'tasks/recipient-status?id=' : 'tasks/detail?id=') . (int)$notification['task_id'] : ($notification['event_id'] ? BASE_URL . 'events/detail?id=' . (int)$notification['event_id'] : '#'); $relatedTitle = $notification['task_title'] ?: ($notification['event_title'] ?: ''); ?>
            <article class="card notificationCard notificationCardUnread" style="cursor:pointer" data-notification-id="<?= (int)$notification['id'] ?>" data-url="<?= notification_h($targetUrl) ?>">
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
        <button class="btn btn-outline-secondary btn-sm mb-4 loadMore <?= $unreadPage['has_more'] ? '' : 'd-none' ?>" type="button" data-state="unread">نمایش بیشتر</button>
        <h5>خوانده‌شده</h5>
        <div class="d-flex flex-column gap-2 mb-2" id="list-read" data-offset="<?= (int)$readPage['next_offset'] ?>" data-has-more="<?= $readPage['has_more'] ? '1' : '0' ?>">
        <?php if (!$readPage['items']): ?><div class="text-muted py-3 emptyNote">اعلان خوانده‌شده‌ای وجود ندارد.</div><?php endif; ?>
        <?php foreach ($readPage['items'] as $notification): ?>
            <?php $targetUrl = $notification['task_id'] ? BASE_URL . (in_array($notification['notification_type'] ?? '', ['task_question', 'task_response'], true) ? 'tasks/recipient-status?id=' : 'tasks/detail?id=') . (int)$notification['task_id'] : ($notification['event_id'] ? BASE_URL . 'events/detail?id=' . (int)$notification['event_id'] : '#'); $relatedTitle = $notification['task_title'] ?: ($notification['event_title'] ?: ''); ?>
            <article class="card notificationCard">
                <div class="card-body"><strong><?= notification_h($notification['title']) ?></strong><div><?= notification_h($notification['message'] ?? '') ?></div>
                    <?php if ($relatedTitle !== ''): ?><div class="mt-2"><a class="notificationOpen" data-notification-id="<?= (int)$notification['id'] ?>" href="<?= notification_h($targetUrl) ?>"><?= notification_h($relatedTitle) ?></a></div><?php endif; ?>
                    <small class="text-muted"><?= function_exists('jdate') ? notification_h(jdate('Y/m/d H:i', strtotime($notification['scheduled_at']))) : notification_h($notification['scheduled_at']) ?></small>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
        <button class="btn btn-outline-secondary btn-sm loadMore <?= $readPage['has_more'] ? '' : 'd-none' ?>" type="button" data-state="read">نمایش بیشتر</button>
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
    const searchInput = document.getElementById('notificationSearch');
    const esc = value => String(value ?? '').replace(/[&<>"']/g, ch => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[ch]));
    const cardHtml = (n, state) => {
        const related = n.related_title ? `<div class="mt-2"><a class="notificationOpen" data-notification-id="${n.id}" href="${esc(n.url)}">${esc(n.related_title)}</a></div>` : '';
        const date = `<small class="text-muted">${esc(n.date_text)}</small>`;
        if (state === 'unread') {
            return `<article class="card notificationCard notificationCardUnread" style="cursor:pointer" data-notification-id="${n.id}" data-url="${esc(n.url)}"><div class="card-body d-flex justify-content-between gap-3"><div><strong><a class="notificationOpen" data-notification-id="${n.id}" href="${esc(n.url)}">${esc(n.title)}</a></strong><div>${esc(n.message)}</div>${related}${date}</div><button class="btn btn-sm btn-outline-secondary markNotificationRead" type="button" data-id="${n.id}">خواندم</button></div></article>`;
        }
        return `<article class="card notificationCard"><div class="card-body"><strong>${esc(n.title)}</strong><div>${esc(n.message)}</div>${related}${date}</div></article>`;
    };
    async function loadNotifications(state, reset) {
        const list = document.getElementById('list-' + state);
        const more = document.querySelector(`.loadMore[data-state="${state}"]`);
        const body = new FormData();
        body.append('_csrf_token', csrf);
        body.append('operation', 'list');
        body.append('state', state);
        body.append('offset', reset ? 0 : list.dataset.offset);
        body.append('search', searchInput ? searchInput.value.trim() : '');
        more.disabled = true;
        try {
            const response = await fetch('/notifications/tasks/ajax-handler', {method: 'POST', body, credentials: 'same-origin'});
            const result = await response.json();
            if (!result.success) throw new Error(result.message || 'بارگذاری انجام نشد.');
            if (reset) list.innerHTML = '';
            list.querySelectorAll('.emptyNote').forEach(node => node.remove());
            list.insertAdjacentHTML('beforeend', result.items.map(n => cardHtml(n, state)).join(''));
            if (!list.children.length) list.innerHTML = '<div class="text-muted py-3 emptyNote">موردی یافت نشد.</div>';
            list.dataset.offset = result.next_offset;
            more.classList.toggle('d-none', !result.has_more);
            bindNotificationActions(list);
        } catch (error) {
            message.textContent = error.message;
        } finally {
            more.disabled = false;
        }
    }
    document.querySelectorAll('.loadMore').forEach(button => button.addEventListener('click', () => loadNotifications(button.dataset.state, false)));
    let searchTimer = null;
    if (searchInput) searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => { loadNotifications('unread', true); loadNotifications('read', true); }, 350);
    });
    const taskSearch = document.getElementById('recipientTaskSearch');
    if (taskSearch) taskSearch.addEventListener('input', () => {
        const q = taskSearch.value.trim().toLocaleLowerCase('fa');
        document.querySelectorAll('.recipientTaskCard').forEach(card => card.classList.toggle('d-none', !!q && !card.dataset.search.includes(q)));
    });

    function bindNotificationActions(root) {
        root.querySelectorAll('.notificationOpen:not([data-bound])').forEach(link => {
            link.dataset.bound = '1';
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
        root.querySelectorAll('.notificationCardUnread:not([data-bound])').forEach(card => {
            card.dataset.bound = '1';
            card.addEventListener('click', async event => {
                // Links and the "خواندم" button keep their own handlers.
                if (event.target.closest('a, button') || card.dataset.busy) return;
                const target = card.dataset.url;
                card.dataset.busy = '1';
                try {
                    await post('mark_read', card.dataset.notificationId);
                    if (!target || target === '#') window.location.reload(); else window.location.href = target;
                } catch (error) {
                    delete card.dataset.busy;
                    message.textContent = error.message;
                }
            });
        });
        root.querySelectorAll('.markNotificationRead:not([data-bound])').forEach(button => {
            button.dataset.bound = '1';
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
    }
    bindNotificationActions(document);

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
