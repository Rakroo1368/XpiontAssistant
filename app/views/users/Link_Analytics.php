<?php
require_once BASE_PATH . '/app/views/includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/pages/Link_Analytics.css" />

<div class="link-analytics-page container-fluid py-3">

    <!-- ۱. هدر صفحه و مشخصات آیتم فعال -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="h4 mb-1 text-primary font-weight-bold">
                <?= htmlspecialchars($activeEntity['title'] ?? 'تحلیل کلیک‌ها') ?>
            </h2>
            <p class="text-muted mb-0 small">
                <?= htmlspecialchars($activeEntity['sub'] ?? '') ?>
            </p>
        </div>
        <div>
            <button type="button" onclick="window.history.back()" class="btn btn-outline-secondary btn-sm">
                <i class="fa fa-arrow-right ml-1"></i> بازگشت به لیست
            </button>
        </div>
    </div>

    <!-- ۲. کارت‌های آمار خلاصه -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center">
                    <div class="p-3 bg-light rounded-circle me-3 text-primary">
                        <i class="fa fa-mouse-pointer fa-2x"></i>
                    </div>
                    <div>
                        <span class="text-muted d-block small">کل کلیک‌ها</span>
                        <h4 class="mb-0 fw-bold"><?= number_format((int)($summary['total_clicks'] ?? 0)) ?></h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center">
                    <div class="p-3 bg-light rounded-circle me-3 text-success">
                        <i class="fa fa-users fa-2x"></i>
                    </div>
                    <div>
                        <span class="text-muted d-block small">بازدیدکننده یکتا</span>
                        <h4 class="mb-0 fw-bold"><?= number_format((int)($summary['unique_visitors'] ?? 0)) ?></h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center">
                    <div class="p-3 bg-light rounded-circle me-3 text-info">
                        <i class="fa fa-calendar-day fa-2x"></i>
                    </div>
                    <div>
                        <span class="text-muted d-block small">کلیک‌های امروز</span>
                        <h4 class="mb-0 fw-bold"><?= number_format((int)($summary['today_clicks'] ?? 0)) ?></h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center">
                    <div class="p-3 bg-light rounded-circle me-3 text-warning">
                        <i class="fa fa-calendar-week fa-2x"></i>
                    </div>
                    <div>
                        <span class="text-muted d-block small">۷ روز گذشته</span>
                        <h4 class="mb-0 fw-bold"><?= number_format((int)($summary['week_clicks'] ?? 0)) ?></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ۳. دو نمودار اصلی: روند خطی و تفکیک موجودیت‌ها -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-transparent border-0 pt-3">
                    <h5 class="card-title h6 fw-bold">سیر زمانی کلیک‌ها</h5>
                </div>
                <div class="card-body" style="min-height: 320px; position: relative;">
                    <canvas id="clicksTrendChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-transparent border-0 pt-3">
                    <!-- عنوان هوشمند بر اساس نوع فیلتر -->
                    <h5 class="card-title h6 fw-bold"><?= htmlspecialchars($activeEntity['breakdown_title']) ?></h5>
                </div>
                <div class="card-body" style="min-height: 320px; position: relative;">
                    <canvas id="publishTargetsChart"></canvas>
                </div>
            </div>
        </div>
    </div>


    <!-- ۴. چهار نمودار گرد: کشور، دستگاه، سیستم‌عامل و مرورگر -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-transparent border-0 text-center pt-3">
                    <h6 class="fw-bold mb-0">کشورها</h6>
                </div>
                <div class="card-body" style="min-height: 260px; position: relative;">
                    <canvas id="countryChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-transparent border-0 text-center pt-3">
                    <h6 class="fw-bold mb-0">نوع دستگاه</h6>
                </div>
                <div class="card-body" style="min-height: 260px; position: relative;">
                    <canvas id="deviceChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-transparent border-0 text-center pt-3">
                    <h6 class="fw-bold mb-0">سیستم‌عامل</h6>
                </div>
                <div class="card-body" style="min-height: 260px; position: relative;">
                    <canvas id="osChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-transparent border-0 text-center pt-3">
                    <h6 class="fw-bold mb-0">مرورگر</h6>
                </div>
                <div class="card-body" style="min-height: 260px; position: relative;">
                    <canvas id="browserChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- ۵. جدول آخرین کلیک‌ها -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-transparent border-0 pt-3">
            <h5 class="card-title h6 fw-bold">آخرین کلیک‌های ثبت‌شده</h5>
        </div>
        <div class="table-responsive">
            <table id="recentClicksTable" data-table-tools class="table align-middle mb-0 table-hover">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>زمان</th>
                        <th>محل انتشار</th>
                        <th>لینک</th>
                        <th>دستگاه</th>
                        <th>سیستم‌عامل</th>
                        <th>مرورگر</th>
                        <th>کشور</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($clicks)): ?>
                        <?php foreach ($clicks as $index => $click): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($click['click_time'] ?? '') ?></td>
                                <td><?= htmlspecialchars($click['publish_target_name'] ?? '-') ?></td>
                                <td><code><?= htmlspecialchars($click['short_code'] ?? '-') ?></code></td>
                                <td><?= htmlspecialchars($click['device_type'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($click['os'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($click['browser'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($click['country'] ?? '-') ?></td>
                                <td><small class="text-muted"><?= htmlspecialchars($click['ip_address'] ?? '-') ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted" data-table-empty-state>هیچ کلیکی برای این موجودیت ثبت نشده است.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
<!-- اسکریپت Chart.js ابتدا لود شود -->
<script src="<?= BASE_URL ?>build/js/components/table-tools.js"></script>
<script src="<?= BASE_URL ?>build/js/chart.js"></script>

<!-- سپس داده‌ها در آبجکت ویندوز قرار گیرند -->
<script>
    window.linkAnalyticsData = {
        trend: <?= json_encode($clicksByDate ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        targetsBreakdown: <?= json_encode($targetsBreakdown ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        devices: <?= json_encode($deviceStats ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        operatingSystems: <?= json_encode($osStats ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        browsers: <?= json_encode($browserStats ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        countries: <?= json_encode($countryStats ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
    };
</script>

<!-- در نهایت اسکریپت رسم نمودارها -->
<script src="<?= BASE_URL ?>build/js/pages/Link_Analytics.js"></script>

<?php
require_once BASE_PATH . '/app/views/includes/footer.php';
?>