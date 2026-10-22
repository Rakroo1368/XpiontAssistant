    <?php
    require_once BASE_PATH . '/app/views/includes/header.php';
    ?>
    <link rel="stylesheet" href="/build/css/pages/dashboard.css">
    <div class="box box-info" style="margin-bottom:10px;">
        <div class="box-header with-border">
            <i class="fa fa-bullhorn"></i>
            <h1 class="box-title">نمایش کلی</h1>
        </div>


        <div class="container-fluid py-4" dir="rtl">

            <!-- هدر داشبورد و فیلتر فروشگاه‌ها -->
            <div class="row mb-4 align-items-center">
                <div class="col-md-6">
                    <h4 class="fw-bold">داشبورد مدیریت فروشگاه</h4>
                    <p class="text-muted small">خلاصه‌ای از عملکرد و سفارش‌های فروشگاه‌های مجاز شما.</p>
                </div>
                <div class="col-md-6 text-md-left">
                    <form method="GET" action="" id="branchFilterForm" class="d-inline-block">

                        <select name="branch_id" id="branch_id" class="form-control" onchange="this.form.submit()"
                            style="min-width:260px;">

                            <option value="" <?= $selectedBranchId === null ? 'selected' : '' ?>>
                                همه شعب
                            </option>

                            <?php foreach ($allowedBranches as $branch): ?>

                                <option value="<?= (int)$branch['id'] ?>"
                                    <?= $selectedBranchId === (int)$branch['id'] ? 'selected' : '' ?>>
                                    فروشگاه: <?= htmlspecialchars($branch['branch_name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </form>
                </div>
            </div>

            <!-- بلوک‌های آمار -->
            <div class="row g-3">

                <!-- بلوک ۱: مشتریان کل -->
                <div class="col-xl-3 col-sm-6">
                    <div class="card dashboard-card border-0 shadow-sm bg-primary text-white h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-white-50 small">کل مشتریان</span>
                                    <h3 class="fw-bold mt-2 mb-0"><?= number_format($totalCustomers) ?></h3>
                                </div>
                                <div class="fs-1 text-white-50">
                                    <i class="fa fa-users"></i>
                                </div>
                            </div>
                        </div>

                        <!-- تولتیپ: تفکیک بر اساس کاربر ثبت‌کننده -->
                        <div class="custom-tooltip-content">
                            <h6 class="border-bottom border-secondary pb-1 mb-2">
                                ثبت شده توسط کاربر:
                            </h6>

                            <?php if (!empty($customersByUser)): ?>
                                <ul class="list-unstyled mb-0">
                                    <?php foreach (array_slice($customersByUser, 0, 7) as $user): ?>
                                        <li class="d-flex justify-content-between py-1">
                                            <span>
                                                <?= htmlspecialchars($user['full_name'] ?? 'سیستم / ناشناس') ?>:
                                            </span>

                                            <span class="fw-bold">
                                                <?= number_format($user['count']) ?> نفر
                                            </span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <?php if (count($customersByUser) > 8): ?>
                                    <div class="text-muted small mt-2 border-top pt-1">
                                        و <?= number_format(count($customersByUser) - 8) ?> مورد دیگر...
                                    </div>
                                <?php endif; ?>

                            <?php else: ?>
                                <span class="text-muted">داده‌ای یافت نشد</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- بلوک ۲: سفارشات کل -->
                <div class="col-xl-3 col-sm-6">
                    <div class="card dashboard-card border-0 shadow-sm bg-success text-white h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-white-50 small">کل سفارش‌های فروشگاه</span>
                                    <h3 class="fw-bold mt-2 mb-0"><?= number_format($totalOrders) ?></h3>
                                </div>
                                <div class="fs-1 text-white-50">
                                    <i class="fa fa-shopping-bag"></i>
                                </div>
                            </div>
                        </div>

                        <!-- تولتیپ: تفکیک بر اساس وضعیت سفارش -->
                        <div class="custom-tooltip-content">
                            <h6 class="border-bottom border-secondary pb-1 mb-2">تفکیک وضعیت سفارشات:</h6>
                            <?php if (!empty($ordersByStatus)): ?>
                                <ul class="list-unstyled mb-0">
                                    <?php foreach ($ordersByStatus as $status): ?>
                                        <li class="d-flex justify-content-between py-1">
                                            <!-- استفاده از عملگر ?? برای جلوگیری از پاس دادن null به تابع htmlspecialchars -->
                                            <span><?= htmlspecialchars($status['status_name'] ?? 'نامشخص') ?>:</span>
                                            <span class="fw-bold"><?= number_format($status['count']) ?> سفارش</span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <span class="text-muted">سفارشی ثبت نشده است</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- بلوک ۳: مشتریان جدید ثبت شده در امروز -->
                <div class="col-xl-3 col-sm-6">
                    <div class="card dashboard-card border-0 shadow-sm bg-info text-white h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-white-50 small">ثبت‌نامی‌های امروز</span>
                                    <h3 class="fw-bold mt-2 mb-0"><?= number_format($todayCustomers) ?></h3>
                                </div>
                                <div class="fs-1 text-white-50">
                                    <i class="fa fa-user-plus"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- بلوک ۴: تماس‌های از دست رفته (آینده) -->
                <!-- بلوک ۴: تماس‌های از دست رفته -->
                <div class="col-xl-3 col-sm-6">

                    <div class="card dashboard-card border-0 shadow-sm bg-secondary text-white h-100">

                        <div class="card-body">

                            <div class="d-flex justify-content-between align-items-center">

                                <div>
                                    <span class="text-white-50 small">
                                        تماس‌های از دست رفته (ویپ)
                                    </span>

                                    <h3 class="fw-bold mt-2 mb-0">
                                        <?= number_format((int)$missedCallsTotal) ?>
                                    </h3>
                                </div>

                                <div class="fs-1 text-white-50">
                                    <i class="fa fa-phone-slash"></i>
                                </div>

                            </div>

                        </div>

                        <div class="custom-tooltip-content">

                            <?php if (!empty($missedCallsByBranch)): ?>

                                <div class="mb-2 fw-bold">
                                    تماس‌های از دست رفته به تفکیک فروشگاه
                                </div>

                                <?php foreach (array_slice($missedCallsByBranch, 0, 8) as $branch): ?>

                                    <div class="d-flex justify-content-between gap-3 mb-1">

                                        <span>
                                            <?= htmlspecialchars($branch['branch_name']) ?>
                                        </span>

                                        <strong>
                                            <?= number_format((int)$branch['missed_count']) ?>
                                        </strong>

                                    </div>

                                <?php endforeach; ?>

                                <hr class="my-2">

                                <div class="d-flex justify-content-between fw-bold">
                                    <span>مجموع</span>
                                    <span>
                                        <?= number_format((int)$missedCallsTotal) ?>
                                    </span>
                                </div>

                            <?php else: ?>

                                <span>
                                    تماس از دست رفته‌ای وجود ندارد
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            </div>
        </div>

        <div class="container-fluid pb-4" dir="rtl">
            <div class="row g-3 mt-1">

                <!-- نمودار مشتریان 30 روز اخیر -->
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white fw-bold">
                            نمودار ثبت مشتریان در ۳۰ روز اخیر
                        </div>
                        <div class="card-body">
                            <canvas id="customersDailyChart" height="90"></canvas>
                        </div>
                    </div>
                </div>

                <!-- نمودار نحوه آشنایی -->
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white fw-bold">
                            مشتریان بر اساس نحوه آشنایی
                        </div>
                        <div class="card-body">
                            <canvas id="customersSourceChart" height="140"></canvas>
                        </div>
                    </div>
                </div>

                <!-- نمودار سازمان -->
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white fw-bold">
                            مشتریان بر اساس سازمان طرف قرارداد
                        </div>
                        <div class="card-body">
                            <canvas id="customersOrganizationChart" height="140"></canvas>
                        </div>
                    </div>
                </div>

                <!-- نمودار سفارشات 30 روز اخیر -->
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white fw-bold">
                            نمودار ثبت سفارشات در ۳۰ روز اخیر
                        </div>
                        <div class="card-body">
                            <canvas id="ordersDailyChart" height="90"></canvas>
                        </div>
                    </div>
                </div>

            </div>
        </div>


        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->

    <div class="box box-info" style="margin-bottom:10px;">
        <div class="box-header with-border">
            <i class="fa fa-bullhorn"></i>
            <h3 class="box-title">اطلاعیه ها</h3>
        </div>
        <div class="box-body chat">
            <div class="item">






            </div>
        </div>
    </div>
    <script src="<?= BASE_URL ?>build/js/chart.js "></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // تزریق داده‌های PHP به JS
            const labelsFa = <?= json_encode($chartLabelsFa, JSON_UNESCAPED_UNICODE) ?>;
            const labelsRaw = <?= json_encode($chartLabelsRaw, JSON_UNESCAPED_UNICODE) ?>;

            const customerData = <?= json_encode(array_values($customerMap), JSON_UNESCAPED_UNICODE) ?>;
            const hUser = <?= json_encode($hUser, JSON_UNESCAPED_UNICODE) ?>;
            const hOrg = <?= json_encode($hOrg, JSON_UNESCAPED_UNICODE) ?>;
            const hSource = <?= json_encode($hSource, JSON_UNESCAPED_UNICODE) ?>;

            const orderData = <?= json_encode(array_values($orderMap), JSON_UNESCAPED_UNICODE) ?>;
            const hOrderStatus = <?= json_encode($hOrderStatus, JSON_UNESCAPED_UNICODE) ?>;

            const sourceLabels =
                <?= json_encode(array_column($customersBySource, 'source_name'), JSON_UNESCAPED_UNICODE) ?>;
            const sourceValues = <?= json_encode(array_column($customersBySource, 'total'), JSON_UNESCAPED_UNICODE) ?>;

            const orgLabels =
                <?= json_encode(array_column($customersByOrganization, 'organization_name'), JSON_UNESCAPED_UNICODE) ?>;
            const orgValues =
                <?= json_encode(array_column($customersByOrganization, 'total'), JSON_UNESCAPED_UNICODE) ?>;

            // تنظیمات پیش‌فرض فونت فارسی
            Chart.defaults.font.family = "Tahoma, Vazirmatn, sans-serif";

            // ۱. نمودار مشتریان (با تفکیک سازمان و تبلیغات در Tooltip)
            new Chart(document.getElementById('customersDailyChart'), {
                type: 'line',
                data: {
                    labels: labelsFa,
                    datasets: [{
                        label: 'مشتریان جدید',
                        data: customerData,
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13, 110, 253, 0.1)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        tooltip: {
                            rtl: true,
                            textDirection: 'rtl',
                            callbacks: {
                                title: (items) => 'تاریخ: ' + items[0].label,
                                afterBody: function(context) {
                                    const date = labelsRaw[context[0].dataIndex];
                                    let lines = [];

                                    if (hUser[date]?.length) {
                                        lines.push('👤 کاربران:');
                                        hUser[date].forEach(i => lines.push(`  - ${i.label}: ${i.total}`));
                                    }
                                    if (hOrg[date]?.length) {
                                        lines.push('', '🏢 سازمان‌ها:');
                                        hOrg[date].forEach(i => lines.push(`  - ${i.label}: ${i.total}`));
                                    }
                                    if (hSource[date]?.length) {
                                        lines.push('', '📢 تبلیغات و جذب:');
                                        hSource[date].forEach(i => lines.push(
                                            `  - ${i.label}: ${i.total}`));
                                    }
                                    return lines;
                                }
                            }
                        }
                    }
                }
            });

            // ۲. نمودار نحوه آشنایی (Doughnut)
            new Chart(document.getElementById('customersSourceChart'), {
                type: 'doughnut',
                data: {
                    labels: sourceLabels,
                    datasets: [{
                        data: sourceValues,
                        backgroundColor: ['#0d6efd', '#198754', '#ffc107', '#dc3545', '#6f42c1']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            rtl: true
                        }
                    }
                }
            });

            // ۳. نمودار سازمان‌ها (Horizontal Bar)
            new Chart(document.getElementById('customersOrganizationChart'), {
                type: 'bar',
                data: {
                    labels: orgLabels,
                    datasets: [{
                        label: 'تعداد',
                        data: orgValues,
                        backgroundColor: '#198754'
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            rtl: true
                        }
                    }
                }
            });

            // ۴. نمودار سفارشات
            new Chart(document.getElementById('ordersDailyChart'), {
                type: 'line',
                data: {
                    labels: labelsFa,
                    datasets: [{
                        label: 'تعداد سفارش',
                        data: orderData,
                        borderColor: '#198754',
                        backgroundColor: 'rgba(25, 135, 84, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        tooltip: {
                            rtl: true,
                            textDirection: 'rtl',
                            callbacks: {
                                afterBody: function(context) {
                                    const date = labelsRaw[context[0].dataIndex];
                                    return hOrderStatus[date]?.length ? ['📊 وضعیت‌ها:', ...hOrderStatus[
                                        date].map(i => `  - ${i.label}: ${i.total}`)] : [];
                                }
                            }
                        }
                    }
                }
            });
        });
    </script>

    </section>
    <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->

    <?php
    require_once BASE_PATH . '/app/views/includes/footer.php';
    ?>
    <script src="<?= BASE_URL ?>build/js/pages/dashboard.js "></script>