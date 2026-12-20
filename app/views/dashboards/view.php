<?php
require_once BASE_PATH . '/app/views/includes/header.php';
function dash_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$monthNames = [];
for ($m = 1; $m <= 12; $m++) $monthNames[$m] = DashboardService::monthName($m);
[$currentYear] = DashboardService::currentJalaliMonth();
$query = static fn(array $extra): string => '/dashboard?' . http_build_query(array_filter(array_merge(
    ['d' => $current['slug'], 'jy' => $jy, 'jm' => $jm, 'branch' => $branchId ?? ''],
    $extra
), static fn($v): bool => $v !== '' && $v !== null));
?>
<style>
    .dash-stat { padding: 4px 2px }
    .dash-stat-caption { color: #6b7280; font-size: 13px; margin-bottom: 4px }
    .dash-hint { margin-right: 5px; color: #9ca3af; cursor: help }
    .dash-stat-value { font-size: 30px; font-weight: 700; line-height: 1.2 }
    .dash-stat-unit { font-size: 13px; font-weight: 400; color: #6b7280 }
    .dash-stat-empty { color: #9ca3af }
    .dash-stat-note { font-size: 12px; color: #9ca3af; margin-top: 4px }
    .dash-stat-parts { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px }
    .dash-chip { font-size: 12px; padding: 3px 8px; border-radius: 999px; background: #f3f4f6; color: #374151 }
    .dash-chip-success { background: #dcfce7; color: #166534 }
    .dash-chip-danger { background: #fee2e2; color: #991b1b }
    .dash-chip-warning { background: #fef3c7; color: #92400e }
    .dash-primary .dash-stat-value { color: #1d4ed8 }
    .dash-success .dash-stat-value { color: #15803d }
    .dash-actions { display: flex; flex-direction: column; gap: 8px; justify-content: center; min-height: 64px }
    .dash-chart { position: relative; height: 280px }
    .dash-note { color: #6b7280; font-size: 13px; padding: 24px 8px; text-align: center }
    .dash-list-meta { font-size: 12px; color: #4b5563; background: #f3f4f6; border-radius: 8px; padding: 6px 10px; margin-bottom: 8px }
    .dash-table-wrap { max-height: 360px; overflow: auto }
    .dash-table th { position: sticky; top: 0; background: #f9fafb; font-size: 12px; white-space: nowrap }
    .dash-table td { font-size: 13px }
    .dash-cal { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 4px }
    .dash-cal-head { text-align: center; font-size: 12px; font-weight: 700; color: #4b5563; padding: 6px 0 }
    .dash-cal-cell { min-height: 104px; border: 1px solid #e5e7eb; border-radius: 8px; padding: 4px; background: #fff; display: flex; flex-direction: column; gap: 3px }
    .dash-cal-cell.is-empty { background: transparent; border-color: transparent }
    .dash-cal-cell.is-friday, .dash-cal-head.is-friday { color: #b91c1c }
    .dash-cal-cell.is-today { border: 2px solid #2563eb; background: #eff6ff }
    .dash-cal-day { font-size: 12px; font-weight: 700; color: #374151 }
    .dash-cal-items { display: flex; flex-direction: column; gap: 2px }
    .dash-cal-chip { display: block; font-size: 11px; line-height: 1.5; padding: 1px 5px; border-radius: 4px; border-right: 3px solid #999; color: #111827; text-decoration: none; overflow: hidden; white-space: nowrap; text-overflow: ellipsis }
    .dash-cal-chip.is-done { text-decoration: line-through; opacity: .6 }
    .dash-cal-chip.is-extra { display: none }
    .dash-cal-cell.is-open .dash-cal-chip.is-extra { display: block }
    .dash-cal-more { border: 0; background: none; font-size: 11px; color: #2563eb; padding: 0; text-align: right; cursor: pointer }
    .dash-cal-legend { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 10px; font-size: 12px; color: #4b5563 }
    .dash-cal-dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-left: 5px }
    @media (max-width: 767px) { .dash-cal-cell { min-height: 70px } .dash-cal-chip { font-size: 10px } }
</style>
<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h4 class="mb-0"><?= dash_h($current['title']) ?></h4>
        <?php if ($isManager): ?><a class="btn btn-outline-secondary btn-sm" href="/dashboards/manage"><i class="fa fa-cogs"></i> مدیریت داشبوردها</a><?php endif; ?>
    </div>

    <?php if (count($dashboards) > 1 || $showLegacy): ?>
        <ul class="nav nav-pills mb-3">
            <?php foreach ($dashboards as $dashboard): ?>
                <li class="nav-item"><a class="nav-link <?= (int)$dashboard['id'] === (int)$current['id'] ? 'active' : '' ?>"
                        href="/dashboard?d=<?= dash_h($dashboard['slug']) ?>&jy=<?= $jy ?>&jm=<?= $jm ?>"><?= dash_h($dashboard['title']) ?></a></li>
            <?php endforeach; ?>
            <?php if ($showLegacy): ?><li class="nav-item"><a class="nav-link" href="/dashboard?legacy=1">داشبورد تماس‌ها</a></li><?php endif; ?>
        </ul>
    <?php endif; ?>

    <form method="get" action="/dashboard" class="card shadow-sm mb-3">
        <div class="card-body d-flex flex-wrap align-items-end gap-2">
            <input type="hidden" name="d" value="<?= dash_h($current['slug']) ?>">
            <a class="btn btn-outline-secondary" href="<?= dash_h($query(['jy' => $prev[0], 'jm' => $prev[1]])) ?>" title="ماه قبل"><i class="fa fa-chevron-right"></i></a>
            <div>
                <label class="form-label mb-1 small" for="dashMonth">ماه</label>
                <select class="form-select" id="dashMonth" name="jm" onchange="this.form.submit()">
                    <?php foreach ($monthNames as $number => $name): ?><option value="<?= $number ?>" <?= $number === $jm ? 'selected' : '' ?>><?= dash_h($name) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label mb-1 small" for="dashYear">سال</label>
                <select class="form-select" id="dashYear" name="jy" onchange="this.form.submit()">
                    <?php for ($y = $currentYear - 4; $y <= $currentYear + 1; $y++): ?><option value="<?= $y ?>" <?= $y === $jy ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?>
                </select>
            </div>
            <a class="btn btn-outline-secondary" href="<?= dash_h($query(['jy' => $next[0], 'jm' => $next[1]])) ?>" title="ماه بعد"><i class="fa fa-chevron-left"></i></a>
            <?php if (count($branches) > 1): ?>
                <div>
                    <label class="form-label mb-1 small" for="dashBranch">شعبه</label>
                    <select class="form-select" id="dashBranch" name="branch" onchange="this.form.submit()">
                        <option value="">همه‌ی شعب مجاز (<?= count($branches) ?>)</option>
                        <?php foreach ($branches as $branch): ?><option value="<?= (int)$branch['id'] ?>" <?= $branchId === (int)$branch['id'] ? 'selected' : '' ?>><?= dash_h($branch['branch_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
            <?php elseif (count($branches) === 1): ?>
                <div class="small text-muted align-self-center">شعبه: <?= dash_h($branches[0]['branch_name']) ?></div>
            <?php endif; ?>
            <noscript><button class="btn btn-primary" type="submit">نمایش</button></noscript>
        </div>
    </form>

    <?php if (!$branches && array_filter($widgets, static fn(array $w): bool => $w['key'] !== 'calendar' && $w['key'] !== 'list_my_deadlines')): ?>
        <div class="alert alert-warning">شعبه‌ای به حساب شما اختصاص داده نشده است؛ آمار شعب خالی نمایش داده می‌شود.</div>
    <?php endif; ?>

    <div class="row g-3">
        <?php foreach ($widgets as $widget):
            $colClass = $widget['w'] === 12 ? 'col-12' : 'col-12 col-md-6 col-xl-' . $widget['w'];
            $isCard = in_array($widget['type'], ['card', 'action'], true); ?>
            <div class="<?= $colClass ?>">
                <div class="card shadow-sm h-100">
                    <?php if (!$isCard): ?><div class="card-header bg-white fw-bold"><?= dash_h($widget['title']) ?></div><?php endif; ?>
                    <div class="card-body" id="w-<?= dash_h($widget['key']) ?>"><div class="dash-note">در حال بارگذاری…</div></div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (!$widgets): ?><div class="col-12"><div class="alert alert-info">هنوز ویجتی برای این داشبورد انتخاب نشده است.</div></div><?php endif; ?>
    </div>
</div>
<script>window.XP_DASH = <?= json_encode($dashJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
<script src="<?= BASE_URL ?>build/js/chart.js"></script>
<script src="<?= BASE_URL ?>build/js/pages/dashboards-view.js?ver=1"></script>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
