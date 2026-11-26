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
                        src='<?= BASE_URL ?>build/img/xpoint logo.png' alt='XPOINT' /></span>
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
                                <li class="user-header" style="height:80px;">
                                    <p><small><?= htmlspecialchars($user_info['role_name']) ?>
                                            <?= htmlspecialchars($user_info['unit_name'] ?? '') ?></small></p>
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

                    <?php if (can(['view_customers', 'view_orders', 'view_contact_bank'])): ?>
                    <li><a href="<?= BASE_URL ?>dashboard"><i class="fa fa-tachometer-alt dashboard"></i>
                            <span>داشبورد</span></a></li>

                    <li class="treeview">
                        <a href="#"><i class="fa fa-link"></i> <span>مدیریت مشتریان</span> <i
                                class="fa fa-angle-left pull-right"></i></a>
                        <ul class="treeview-menu">
                            <?php if (can('view_customers')): ?>

                            <li><a href="<?= BASE_URL ?>customers">باشگاه مشتریان</a></li>
                            <?php endif ?>
                            <?php if (can('view_contact_bank')): ?>
                            <li><a href="<?= BASE_URL ?>contact-bank">بانک اطلاعات مخاطبان</a></li>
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
                    <li><a href="<?= BASE_URL ?>contracts"><i class="fa fa-file-signature"></i> <span>مدیریت قراردادها</span></a></li>
                    <?php endif ?>
                    <?php if (can('view_tasks')): ?>
                    <li><a href="<?= BASE_URL ?>tasks"><i class="fa fa-tasks"></i> <span>تسک‌ها و یادآوری‌ها</span></a></li>
                    <?php endif ?>
                    <?php if (can('view_task_reports')): ?>
                    <li><a href="<?= BASE_URL ?>tasks/reports"><i class="fa fa-chart-bar"></i> <span>گزارش تسک‌ها</span></a></li>
                    <?php endif ?>
                    <?php if (can('manage_task_unit_permissions')): ?>
                    <li><a href="<?= BASE_URL ?>tasks/unit-permissions"><i class="fa fa-exchange-alt"></i> <span>مجوزهای بین‌واحدی تسک</span></a></li>
                    <?php endif ?>
                    <?php if (can('view_events')): ?>
                    <li><a href="<?= BASE_URL ?>events"><i class="fa fa-calendar-check"></i> <span>ایونت‌های کاری</span></a></li>
                    <?php endif ?>
                    <?php if (!empty($_SESSION['user_id'])): ?>
                    <li><a href="<?= BASE_URL ?>notifications/tasks"><i class="fa fa-bell"></i> <span>اعلان‌ها</span></a></li>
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