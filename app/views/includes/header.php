<!DOCTYPE html>
<html lang="fa">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta charset="utf-8" />
    <title><?= htmlspecialchars($NAV) ?></title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="">

    <link href='<?= BASE_URL ?>build/img/favicon.png' type='image/x-icon' rel='icon' />
    <link href='<?= BASE_URL ?>build/img/favicon.png' type='image/x-icon' rel='shortcut icon' />
    <link rel="stylesheet" href="<?= BASE_URL ?>build/css/dashboard.min.rtl.css" />
    <link rel="stylesheet" href="<?= BASE_URL ?>build/Font-Awesome-5.15.4/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>build/css/aditional.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>build/bootstrap/assets/dist/css/pricing.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>build/bootstrap/assets/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>build/bootstrap/assets/dist/css/dropdowns.css">
    <link href="<?= BASE_URL ?>build/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>build/css/jalalidatepicker.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>build/css/xpoint-theme.css?v=20261219">
    <link rel="stylesheet" href="<?= BASE_URL ?>build/css/xpoint-dark-compat.css">
    <script src="<?= BASE_URL ?>build/js/xpoint-theme.js"></script>
    <script src="<?= BASE_URL ?>build/js/jalalidatepicker.min.js"></script>
    <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 9]>
    <script src="//oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
    <script src="//oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
</head>
<style>
.toast {
    position: fixed;
    top: -100px;
    left: 50%;
    transform: translateX(-50%);
    min-width: 280px;
    max-width: 90%;
    padding: 14px 20px;
    border-radius: 6px;
    font-size: 14px;
    color: #fff;
    text-align: center;
    z-index: 9999;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
    transition: all 0.4s ease;
    opacity: 0;
}

/* نمایش */
.toast.show {
    top: 20px;
    opacity: 1;
}

/* انواع پیام */
.toast-success {
    background-color: #28a745;
}

.toast-error {
    background-color: #dc3545;
}

.toast-warning {
    background-color: #ffc107;
    color: #000;
}

.toast-info {
    background-color: #17a2b8;
}
</style>


<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">

        <!-- Main Header -->
        <header class="main-header">

            <!-- Logo -->
            <a href="/dashboard" class="logo">
                <!-- mini logo for sidebar mini 50x50 pixels -->
                <span class="logo-mini">
                </span>
                <!-- logo for regular state and mobile devices -->
                <span class="logo-lg"><img style="height: 100%; max-width: 230px;"
                        src='<?= BASE_URL ?>build/img/xpoint-logo-dark.png' alt='XPOINT' /></span>
            </a>

            <!-- Header Navbar -->
            <nav class="navbar navbar-static-top" role="navigation">
                <!-- Sidebar toggle button-->
                <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
                    <span class="sr-only">تغییر ناوبری</span>
                </a>
                <!-- Navbar Right Menu -->
                <div class="navbar-custom-menu">
                    <ul class="nav navbar-nav">




                        <!-- User Account Menu -->
                        <li class="dropdown user user-menu">
                            <!-- Menu Toggle Button -->
                            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                                <!-- The user image in the navbar-->
                                <img src="" class="fa fa-user fa-lg" style="overflow: visible;">
                                <!-- hidden-xs hides the username on small devices so only the image appears. -->
                                <span class="hidden-xs"><?= htmlspecialchars($user_info["full_name"]) ?></span>
                                <!-- <span class="caret"></span> -->
                            </a>

                            <ul class="dropdown-menu">
                                <!-- The user image in the menu -->
                                <li class="user-header" style="height:80px;border-color: #000000;
    border-bottom: inset;">
                                    <p><small><?= htmlspecialchars($user_info['role_name']) ?>
                                            ( <?= htmlspecialchars($user_info['unit_name'] ?? '') ?> )</small></p>
                                    <p><small>تاریخ ایجاد :
                                            <?= htmlspecialchars(jdate('Y/m/d ', strtotime($user_info['created_at']))) ?></small>
                                    </p>
                                </li>
                                <!-- Menu Footer-->
                                <li class="user-footer">
                                    <div class="pull-left">
                                        <a href="<?= BASE_URL ?>profile" class="btn btn-default btn-flat">پروفایل</a>
                                    </div>
                                    <div class="pull-right">
                                        <a href="<?= BASE_URL ?>logout" class="btn btn-default btn-flat">خروج</a>
                                    </div>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </nav>
        </header>
        <?php if ($headerFlash = get_flash()): ?>
        <div id="toast" class="toast toast-<?= htmlspecialchars($headerFlash['type']) ?>">
            <?= htmlspecialchars($headerFlash['message']) ?>
        </div>
        <?php endif; ?>

        <script>
        document.addEventListener("DOMContentLoaded", function() {
            const toast = document.getElementById("toast");
            if (!toast) return;

            // نمایش
            setTimeout(() => toast.classList.add("show"), 100);

            // مخفی شدن بعد از 2 ثانیه
            setTimeout(() => {
                toast.classList.remove("show");
            }, 2000);
        });
        </script>

        <?php
        require_once BASE_PATH . '/app/services/TaskScopeService.php';
        $taskLoginPopups = [];
        if (!empty($_SESSION['user_id']) && empty($_SESSION['task_popup_shown']) && function_exists('fetch_all')) {
            try {
                $taskLoginPopups = fetch_all(
                    "SELECT n.id AS notification_id, t.id AS task_id, t.title, t.description, t.due_at, t.task_kind
             FROM task_notifications n
             INNER JOIN tasks t ON t.id = n.task_id AND t.deleted_at IS NULL
             WHERE n.recipient_user_id = ? AND n.scheduled_at <= ? AND n.read_at IS NULL AND n.popup_dismissed_at IS NULL
               AND n.status <> 'cancelled' AND n.notification_type IN ('task_assigned','task_followup')
               AND t.popup_enabled = 1
               AND EXISTS (
                    SELECT 1 FROM task_recipients tr
                    WHERE tr.task_id = t.id AND tr.is_active = 1
                      AND (
                        (tr.recipient_type = 'individual' AND tr.recipient_user_id = n.recipient_user_id)
                        OR (tr.recipient_type = 'branch' AND " . TaskScopeService::branchRecipientAccessSql('tr', 'n.recipient_user_id') . " AND tr.recipient_branch_id IN (
                            SELECT user_branch_id FROM users WHERE id = n.recipient_user_id AND user_branch_id IS NOT NULL
                            UNION SELECT branch_id FROM user_branches WHERE user_id = n.recipient_user_id
                        ))
                      )
               )
             ORDER BY n.scheduled_at, n.id LIMIT 5",
                    [(int)$_SESSION['user_id'], date('Y-m-d H:i:s')]
                ) ?: [];
            } catch (Throwable $popupError) {
                error_log('[Task login popup] ' . $popupError->getMessage());
            }
        }
        ?>
        <?php if ($taskLoginPopups):
            $_SESSION['task_popup_shown'] = true;
            $_SESSION['task_popup_seen'] = array_slice(array_values(array_unique(array_merge(
                array_map('intval', (array)($_SESSION['task_popup_seen'] ?? [])),
                array_map('intval', array_column($taskLoginPopups, 'notification_id'))
            ))), -200);
        ?>
        <div id="taskPopupStack" dir="rtl" role="region" aria-label="اعلان تسک‌های جدید">
            <?php foreach ($taskLoginPopups as $popupIndex => $popupTask): ?>
            <article class="taskPopupCard" style="--i:<?= (int)$popupIndex ?>"
                data-notification-id="<?= (int)$popupTask['notification_id'] ?>">
                <button type="button" class="taskPopupClose" aria-label="بستن و دیگر نمایش نده"
                    title="بستن (دیگر نمایش داده نمی‌شود)">&times;</button>
                <div class="taskPopupHead"><span class="taskPopupIcon" aria-hidden="true"><i
                            class="fa <?= ($popupTask['task_kind'] ?? 'organizational') === 'organizational' ? 'fa-tasks' : 'fa-bell' ?>"></i></span><span class="taskPopupBadge"><?= ($popupTask['task_kind'] ?? 'organizational') === 'organizational' ? 'تسک جدید' : 'یادآوری' ?></span></div>
                <h6 class="taskPopupTitle"><?= htmlspecialchars($popupTask['title'], ENT_QUOTES, 'UTF-8') ?></h6>
                <?php if (!empty($popupTask['description'])): ?><p class="taskPopupDesc">
                    <?= htmlspecialchars($popupTask['description'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <?php if (!empty($popupTask['due_at'])): ?><div class="taskPopupMeta"><i class="fa fa-clock"
                        aria-hidden="true"></i> <?= ($popupTask['task_kind'] ?? 'organizational') === 'organizational' ? 'مهلت:' : 'زمان یادآوری:' ?>
                    <?= htmlspecialchars(function_exists('jdate') ? jdate('Y/m/d H:i', strtotime($popupTask['due_at'])) : $popupTask['due_at'], ENT_QUOTES, 'UTF-8') ?>
                </div><?php endif; ?>
                <div class="taskPopupActions"><a class="btn btn-primary btn-sm taskPopupOpen"
                        href="<?= BASE_URL ?>tasks/detail?id=<?= (int)$popupTask['task_id'] ?>">مشاهده تسک <i
                            class="fa fa-arrow-left" aria-hidden="true"></i></a></div>
            </article>
            <?php endforeach; ?>
        </div>
        <script>
        (() => {
            const stack = document.getElementById('taskPopupStack');
            if (!stack) return;
            const csrf = <?= json_encode(function_exists('csrf_token') ? csrf_token() : '') ?>;
            const send = (operation, card) => {
                const body = new FormData();
                body.append('_csrf_token', csrf);
                body.append('operation', operation);
                body.append('notification_id', card.dataset.notificationId);
                return fetch('/notifications/tasks/ajax-handler', {
                    method: 'POST',
                    body,
                    credentials: 'same-origin',
                    keepalive: true
                });
            };
            const remove = card => {
                card.remove();
                if (!stack.children.length) stack.remove();
            };
            stack.querySelectorAll('.taskPopupCard').forEach(card => {
                // X: this popup never comes back (the notification stays in the list).
                card.querySelector('.taskPopupClose').addEventListener('click', () => {
                    remove(card);
                    send('dismiss_popup', card).catch(() => {});
                });
                // Opening the task: the notification is read and leaves the unread list.
                card.querySelector('.taskPopupOpen').addEventListener('click', async event => {
                    event.preventDefault();
                    const target = event.currentTarget.href;
                    try {
                        await send('mark_read', card);
                    } finally {
                        window.location.href = target;
                    }
                });
            });
        })();
        </script>
        <?php endif; ?>

        <?php if (!empty($_SESSION['user_id'])): ?>
        <script>
        // یادآوری‌ها دقیقاً در زمان تعیین‌شده: هر ۳۰ ثانیه بررسی می‌شود که یادآوری‌ای رسیده یا نه.
        (() => {
            const endpoint = '/notifications/tasks/ajax-handler';
            const csrf = <?= json_encode(function_exists('csrf_token') ? csrf_token() : '') ?>;
            const call = (operation, extra = {}) => {
                const body = new FormData();
                body.append('_csrf_token', csrf);
                body.append('operation', operation);
                Object.entries(extra).forEach(([key, value]) => body.append(key, value));
                return fetch(endpoint, {method: 'POST', body, credentials: 'same-origin', keepalive: true});
            };
            const ensureStack = () => {
                let stack = document.getElementById('taskPopupStack');
                if (!stack) {
                    stack = document.createElement('div');
                    stack.id = 'taskPopupStack';
                    stack.setAttribute('dir', 'rtl');
                    stack.setAttribute('role', 'region');
                    stack.setAttribute('aria-label', 'اعلان تسک‌ها و یادآوری‌ها');
                    document.body.appendChild(stack);
                }
                return stack;
            };
            const el = (tag, className, text) => {
                const node = document.createElement(tag);
                if (className) node.className = className;
                if (text !== undefined) node.textContent = text;
                return node;
            };
            const render = popup => {
                const stack = ensureStack();
                const card = el('article', 'taskPopupCard');
                card.style.setProperty('--i', String(stack.children.length));
                card.dataset.notificationId = String(popup.notification_id);

                const close = el('button', 'taskPopupClose', '×');
                close.type = 'button';
                close.setAttribute('aria-label', 'بستن و دیگر نمایش نده');
                close.title = 'بستن (دیگر نمایش داده نمی‌شود)';

                const head = el('div', 'taskPopupHead');
                const icon = el('span', 'taskPopupIcon');
                icon.setAttribute('aria-hidden', 'true');
                icon.appendChild(el('i', 'fa fa-bell'));
                head.append(icon, el('span', 'taskPopupBadge', 'یادآوری'));

                card.append(close, head, el('h6', 'taskPopupTitle', popup.title));
                if (popup.description) card.appendChild(el('p', 'taskPopupDesc', popup.description));

                const actions = el('div', 'taskPopupActions');
                const open = el('a', 'btn btn-primary btn-sm taskPopupOpen', 'مشاهده یادآوری ');
                open.href = popup.url;
                open.appendChild(el('i', 'fa fa-arrow-left'));
                actions.appendChild(open);
                card.appendChild(actions);

                const remove = () => {
                    card.remove();
                    if (!stack.children.length) stack.remove();
                };
                close.addEventListener('click', () => {
                    remove();
                    call('dismiss_popup', {notification_id: popup.notification_id}).catch(() => {});
                });
                open.addEventListener('click', async event => {
                    event.preventDefault();
                    try {
                        await call('mark_read', {notification_id: popup.notification_id});
                    } finally {
                        window.location.href = popup.url;
                    }
                });
                stack.appendChild(card);
            };
            const updateBadge = count => {
                const badge = document.getElementById('taskUnreadBadge');
                if (!badge || typeof count !== 'number') return;
                badge.textContent = count.toLocaleString('en-US');
                badge.style.display = count > 0 ? '' : 'none';
            };
            let busy = false;
            const poll = async () => {
                if (busy || document.hidden) return;
                busy = true;
                try {
                    const response = await call('due_popups');
                    const result = await response.json();
                    if (result && result.success) {
                        (result.popups || []).forEach(render);
                        updateBadge(result.unread_count);
                    }
                } catch (error) {
                    // خطای شبکه: در دور بعد دوباره تلاش می‌شود
                } finally {
                    busy = false;
                }
            };
            setTimeout(poll, 2000);
            setInterval(poll, 30000);
            document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
        })();
        </script>
        <?php endif; ?>

        <?php
        $taskUnreadNotificationCount = 0;
        if (!empty($_SESSION['user_id']) && function_exists('fetch_one')) {
            try {
                $unreadNotificationRow = fetch_one(
                    "SELECT COUNT(*) AS total
             FROM task_notifications n
             WHERE n.recipient_user_id = ?
               AND n.scheduled_at <= ?
               AND n.read_at IS NULL
               AND n.status <> 'cancelled'
               AND (
                    n.task_id IS NULL
                    OR EXISTS (
                        SELECT 1 FROM tasks nt
                        WHERE nt.id = n.task_id
                          AND nt.creator_user_id = n.recipient_user_id
                          AND nt.deleted_at IS NULL
                    )
                    OR EXISTS (
                        SELECT 1 FROM task_observers tob
                        WHERE tob.task_id = n.task_id
                          AND tob.observer_user_id = n.recipient_user_id
                    )
                    OR EXISTS (
                        SELECT 1 FROM task_recipients tr
                        WHERE tr.task_id = n.task_id
                          AND tr.is_active = 1
                          AND (
                                (tr.recipient_type = 'individual' AND tr.recipient_user_id = n.recipient_user_id)
                                OR
                                (tr.recipient_type = 'branch' AND " . TaskScopeService::branchRecipientAccessSql('tr', 'n.recipient_user_id') . " AND (
                                    tr.recipient_branch_id = (
                                        SELECT u.user_branch_id FROM users u
                                        WHERE u.id = n.recipient_user_id
                                          AND u.status = 1 AND u.deleted_at IS NULL
                                        LIMIT 1
                                    )
                                    OR EXISTS (
                                        SELECT 1 FROM user_branches ub
                                        WHERE ub.user_id = n.recipient_user_id
                                          AND ub.branch_id = tr.recipient_branch_id
                                    )
                                ))
                          )
                    )
               )",
                    [(int)$_SESSION['user_id'], date('Y-m-d H:i:s')]
                );
                $taskUnreadNotificationCount = (int)($unreadNotificationRow['total'] ?? 0);
            } catch (Throwable $notificationCountError) {
                error_log('[Task notification unread count] ' . $notificationCountError->getMessage());
            }
        }
        ?>

        <!-- Left side column. contains the logo and sidebar -->
        <aside class="main-sidebar">

            <!-- sidebar: style can be found in sidebar.less -->
            <section class="sidebar">

                <br>

                <!-- <button type="button" class="btn btn-block btn-social btn-github btn-lg shorten-button"
                    data-toggle="modal" data-target="#myModal"><i class="fa fa-cut"></i> <span>کوتاه کردن لینک</span>
                </button> -->

                <br>

                <!-- Sidebar Menu -->
                <ul class="sidebar-menu">

                    <?php
                    $xpHasDashboards = false;
                    if (!empty($_SESSION['user_id']) && function_exists('fetch_one')) {
                        $xpDashboardRow = fetch_one(
                            'SELECT 1 AS ok FROM dashboards d
                             INNER JOIN dashboard_roles dr ON dr.dashboard_id = d.id
                             INNER JOIN users u ON u.role_id = dr.role_id
                             WHERE d.is_active = 1 AND u.id = ? LIMIT 1',
                            [(int)$_SESSION['user_id']]
                        );
                        $xpHasDashboards = !empty($xpDashboardRow);
                    }
                    ?>
                    <?php
                    // تعداد تماس‌های در صف کاربر برای اعلان کنار منو
                    $pendingCalls = 0;
                    if (can('handle_scenario_calls')) {
                        try {
                            require_once BASE_PATH . '/app/services/ScenarioService.php';
                            global $mysqli;
                            $pendingCalls = (new ScenarioService($mysqli))->pendingCalls((int) ($_SESSION['user_id'] ?? 0));
                        } catch (Throwable $e) {
                            error_log('[scenario badge] ' . $e->getMessage());
                        }
                    }
                    ?>
                    <?php if (can(['view_customers', 'view_orders', 'view_contact_bank', 'manage_scenarios', 'handle_scenario_calls', 'manage_interest_topics', 'send_interest_sms', 'view_contact_reports', 'view_contacts']) || $xpHasDashboards || can('manage_dashboards')): ?>
                    <li><a href="<?= BASE_URL ?>dashboard"><i class="fa fa-tachometer-alt dashboard"></i>
                            <span>داشبورد</span></a></li>
                    <?php endif ?>
                    <?php if (can('manage_dashboards')): ?>
                    <li><a href="<?= BASE_URL ?>dashboards/manage"><i class="fa fa-th-large"></i>
                            <span>مدیریت داشبوردها</span></a></li>
                    <?php endif ?>

                    <?php if (can(['view_customers', 'view_orders', 'view_contact_bank', 'manage_scenarios', 'handle_scenario_calls', 'manage_interest_topics', 'send_interest_sms', 'view_contact_reports', 'view_contacts'])): ?>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-link"></i> <span>مدیریت مشتریان</span>
                            <span class="badge rounded-pill bg-danger scenario-task-badge"<?= $pendingCalls ? '' : ' hidden' ?>><?= $pendingCalls ?></span> <i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <?php if (can('view_customers')): ?>

                            <li><a href="<?= BASE_URL ?>customers">باشگاه مشتریان</a></li>
                            <?php endif ?>
                            <?php if (can('view_contact_bank')): ?>
                            <li><a href="<?= BASE_URL ?>contact-bank">بانک اطلاعات مخاطبان</a></li>
                            <?php endif ?>
                            <?php if (can('manage_scenarios')): ?>
                            <li><a href="<?= BASE_URL ?>scenarios">سناریوهای ارتباطی</a></li>
                            <?php endif ?>
                            <?php if (can(['manage_interest_topics', 'send_interest_sms'])): ?>
                            <li><a href="<?= BASE_URL ?>interest-topics">دسته‌های علاقه‌مندی</a></li>
                            <?php endif ?>
<?php if (can('view_contacts')): ?>
<li><a href="<?= BASE_URL ?>contacts">همه مخاطبین</a></li>
<?php endif ?>
                            <?php if (can('view_contact_reports')): ?>
                            <li><a href="<?= BASE_URL ?>contact-reports">گزارش مخاطبین</a></li>
                            <?php endif ?>
                            <?php if (can('handle_scenario_calls')): ?>
                            <li><a href="<?= BASE_URL ?>scenario-tasks">کارتابل تماس سناریو
                                    <span class="badge rounded-pill bg-danger scenario-task-badge"<?= $pendingCalls ? '' : ' hidden' ?>><?= $pendingCalls ?></span></a></li>
                            <?php endif ?>
                            <?php if (can('view_orders')): ?>

                            <li><a href="<?= BASE_URL ?>orders">جدول سفارشات</a></li>
                            <?php endif ?>


                            <li><a href="<?= BASE_URL ?>customers-orders-inactive">حذف شده‌ها</a></li>


                        </ul>
                    </li>
                    <?php endif ?>
                    <!-- <li class="treeview">
                        <a href="#"><i class="fa fa-link"></i> <span>مدیریت لینک ها</span> <i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li><a href="<?= BASE_URL ?>links">همه لینک ها</a></li>
                            <li><a href="<?= BASE_URL ?>hidden">لینک های پنهان</a></li>
                            <li><a href="<?= BASE_URL ?>inactive">لینک های حذف شده</a></li>
                        </ul>
                    </li> -->

                    <!-- <li><a href="<?= BASE_URL ?>app/withdraws.php"><i class="fa fa-dollar"></i> <span>برداشت
                                موجودی</span></a></li> -->
                    <?php if (can(['ManageSocialMedia'])): ?>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-wrench"></i> <span>فضای‌مجازی</span> <i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <li><a href="<?= BASE_URL ?>social-platforms">پلتفرم‌هاو‌لینک‌ها</a></li>
                            <li><a href="<?= BASE_URL ?>campaigns_publish_target">کمپین‌ها‌و‌محل‌انتشار</a></li>
                            <li><a href="<?= BASE_URL ?>Link_Analytics">مانیتورینگ لینک‌ها</a></li>
                            <!-- <li><a href="<?= BASE_URL ?>app/tools/full.php">اسکریپت(مخصوص وبسایت ها)</a></li>
                            <li><a href="<?= BASE_URL ?>app/tools/api.php">API توسعه دهندگان</a></li>
                            <li><a href="<?= BASE_URL ?>app/tools/bookmarklet.php">نشانه گذاری</a></li> -->
                        </ul>
                    </li>
                    <?php endif ?>
                    <?php if (can(['view_contracts', 'manage_contracts'])): ?>
                    <li><a href="<?= BASE_URL ?>contracts"><i class="fa fa-file-signature"></i> <span>مدیریت
                                قراردادها</span></a></li>
                    <?php endif ?>
                    <?php if (can('view_tasks')): ?>
                    <li><a href="<?= BASE_URL ?>tasks"><i class="fa fa-tasks"></i> <span>تسک‌ها و یادآوری‌ها</span></a>
                    </li>
                    <?php endif ?>
                    <?php if (can('view_task_reports')): ?>
                    <li><a href="<?= BASE_URL ?>tasks/reports"><i class="fa fa-chart-bar"></i> <span>گزارش
                                تسک‌ها</span></a></li>
                    <?php endif ?>
                    <?php if (can('manage_task_unit_permissions')): ?>
                    <li><a href="<?= BASE_URL ?>tasks/unit-permissions"><i class="fa fa-exchange-alt"></i> <span>مجوزهای
                                بین‌واحدی تسک</span></a></li>
                    <?php endif ?>
                    <?php if (can('view_events')): ?>
                    <li><a href="<?= BASE_URL ?>events"><i class="fa fa-calendar-check"></i> <span>ایونت‌های
                                کاری</span></a></li>
                    <?php endif ?>
                    <?php if (!empty($_SESSION['user_id'])): ?>
                    <li><a href="<?= BASE_URL ?>notifications/tasks"><i class="fa fa-bell"></i>
                            <span>اعلان</span> <span id="taskUnreadBadge" class="label label-danger pull-left"
                                <?= $taskUnreadNotificationCount > 0 ? '' : 'style="display:none"' ?>><?= number_format($taskUnreadNotificationCount) ?></span></a>
                    </li>
                    <?php endif ?>
                    <?php if (can(['voip_management', 'View_Calls_List'])): ?>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-headset"></i> <span>مراکز تماس</span> <i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">

                            <?php if (can(['View_Calls_List'])): ?> <li><a href="<?= BASE_URL ?>voip">لیست تماس ها</a>
                            </li><?php endif ?>
                            <?php if (can(['voip_management'])): ?><li><a href="<?= BASE_URL ?>phone-management">مدیریت
                                    مراکز تماس</a></li><?php endif ?>
                            <!-- <li><a href="<?= BASE_URL ?>Link_Analytics">مانیتورینگ لینک‌ها</a></li> -->
                            <!-- <li><a href="<?= BASE_URL ?>app/tools/full.php">اسکریپت(مخصوص وبسایت ها)</a></li>
                            <li><a href="<?= BASE_URL ?>app/tools/api.php">API توسعه دهندگان</a></li>
                            <li><a href="<?= BASE_URL ?>app/tools/bookmarklet.php">نشانه گذاری</a></li> -->
                        </ul>
                    </li>
                    <?php endif ?>
                    <?php if (can(['view_bulk_sms', 'send_bulk_sms', 'manage_bulk_sms_organizations', 'manage_bulk_sms_numbers', 'view_bulk_sms_reports'])): ?>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-paper-plane"></i> <span>پیامک انبوه</span> <i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <?php if (can(['view_bulk_sms', 'send_bulk_sms'])): ?>
                            <li><a href="<?= BASE_URL ?>bulk-sms">ارسال پیامک</a></li>
                            <?php endif ?>
                            <?php if (can(['manage_bulk_sms_organizations', 'manage_bulk_sms_numbers'])): ?>
                            <li><a href="<?= BASE_URL ?>bulk-sms/groups">گروه‌ها و شماره‌ها</a></li>
                            <?php endif ?>
                            <?php if (can('view_bulk_sms_reports')): ?>
                            <li><a href="<?= BASE_URL ?>bulk-sms/reports">گزارش ارسال‌ها</a></li>
                            <?php endif ?>
                        </ul>
                    </li>
                    <?php endif ?>

                    <?php if (can(['view_sms_log', 'edite_sms_panel_details', 'manage_sms_templates'])): ?>

                    <li class="treeview">
                        <a href="#"><i class="fa fa-envelope"></i> <span>تنظیمات پیامک</span> <i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <?php if (can(['edite_sms_panel_details'])): ?>
                            <li><a href="<?= BASE_URL ?>sms-panels">مدیریت پنل پیامک</a></li>
                            <?php endif ?>
                            <?php if (can(['manage_sms_templates'])): ?>
                            <li><a href="<?= BASE_URL ?>sms-templates">الگوهای پیامک</a></li>
                            <?php endif ?>
                            <?php if (can(['view_sms_log'])): ?>
                            <li><a href="<?= BASE_URL ?>sms-reports">پیامک‌های ارسال</a></li>
                            <?php endif ?>
                        </ul>
                    </li>
                    <?php endif ?>
                    <li class="treeview">
                        <a href="#"><i class="fa fa-gears"></i> <span>تنظیمات</span> <i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">

                            <li><a href="<?= BASE_URL ?>profile">پروفایل</a></li>
                            <?php if (has_full_system_access()): ?>
                            <li><a href="<?= BASE_URL ?>site-settings">تنظیمات سایت</a></li>
                            <?php endif ?>
                            <?php if (can(['view_users', 'view_units'])): ?>
                            <li><a href="<?= BASE_URL ?>users-management">مدیریت کاربران</a></li>
                            <?php endif ?>
                            <?php if (can(['apply_permissions', 'manage_permissions', 'manage_roles'])): ?>
                            <li><a href="<?= BASE_URL ?>roles-management">مدیریت نقش‌ها</a></li>
                            <?php endif ?>
                            <?php if (can(['manage_branches', 'manage_regions'])): ?>
                            <li><a href="<?= BASE_URL ?>Regions-Branches">شعب و استان‌ها</a></li>
                            <?php endif ?>
                            <?php if (can(['data_managment'])): ?>
                            <li><a href="<?= BASE_URL ?>data-management">اطلاعات پایه</a></li>
                            <?php endif ?>
                            <?php if (can(['data_managment'])): ?>
                            <li><a href="<?= BASE_URL ?>categories-products">محصولات و دسته‌بندی</a></li>
                            <?php endif ?>

                        </ul>
                    </li>

                    <!-- <li><a href="<?= BASE_URL ?>app/forms/support.php"><i class="fa fa-life-ring"></i>
                            <span>پشتیبانی</span></a></li> -->

                </ul>
                <!-- /.sidebar-menu -->


            </section>
            <!-- /.sidebar -->
        </aside>



        <!-- Content Wrapper. Contains page content -->
        <div class="content-wrapper">

            <style>
            .box-body input,
            pre {
                direction: rtl !important;
            }
            </style>
            <?php $NAV = $NAV ?? ''; ?>

            <!-- Content Header (Page header) -->
            <section class="content-header">
                <h1><?= htmlspecialchars($NAV) ?></h1>
                <ol class="breadcrumb">
                    <li><a href="#"><i class="fa fa-dashboard"></i> داشبورد</a></li>
                    <li class="active"><?= htmlspecialchars($NAV) ?></li>
                </ol>
            </section>

            <!-- Main content -->
            <section class="content">

                <div class="box-short" style="margin-bottom: 10px; display: none;">
                    <div class="box box-success box-solid shorten-member">

                    </div>
                </div>