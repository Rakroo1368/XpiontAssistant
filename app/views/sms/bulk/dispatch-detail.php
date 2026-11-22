<?php
require_once BASE_PATH . '/app/views/includes/header.php';
function bulk_detail_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function bulk_detail_render_pagination(int $page, int $totalPages): string
{
    if ($totalPages <= 1) return '';
    $pages = [1];
    for ($p = max(2, $page - 2); $p <= min($totalPages - 1, $page + 2); $p++) $pages[] = $p;
    if ($totalPages > 1) $pages[] = $totalPages;
    $pages = array_values(array_unique($pages));
    $query = $_GET;
    $html = '<nav class="mt-3" aria-label="صفحه‌بندی گزارش گیرندگان"><ul class="pagination pagination-sm justify-content-center flex-wrap">';
    $query['report_page'] = max(1, $page - 1);
    $html .= '<li class="page-item' . ($page <= 1 ? ' disabled' : '') . '"><a class="page-link" href="/bulk-sms/dispatch?' . bulk_detail_h(http_build_query($query)) . '">قبلی</a></li>';
    $last = 0;
    foreach ($pages as $number) {
        if ($last && $number > $last + 1) $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        $query['report_page'] = $number;
        $html .= '<li class="page-item' . ($number === $page ? ' active' : '') . '"><a class="page-link" href="/bulk-sms/dispatch?' . bulk_detail_h(http_build_query($query)) . '">' . $number . '</a></li>';
        $last = $number;
    }
    $query['report_page'] = min($totalPages, $page + 1);
    $html .= '<li class="page-item' . ($page >= $totalPages ? ' disabled' : '') . '"><a class="page-link" href="/bulk-sms/dispatch?' . bulk_detail_h(http_build_query($query)) . '">بعدی</a></li>';
    return $html . '</ul></nav>';
}

$labels = ['pending' => 'در انتظار', 'processing' => 'در حال پردازش', 'submitted' => 'تحویل به پنل', 'sent' => 'ارسال‌شده', 'delivered' => 'تحویل‌شده', 'failed' => 'ناموفق', 'blacklisted' => 'مسدود', 'not_sent' => 'ارسال‌نشده', 'unknown' => 'نامشخص', 'cancelled' => 'لغوشده'];
?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/pages/bulk-sms.css">
<div class="bulk-sms-page" dir="rtl">
    <div class="bulk-hero">
        <div><span class="bulk-kicker">BULK SMS REPORT</span>
            <h1>گزارش عملیات شماره <?= (int)$dispatch['id'] ?></h1>
            <p><?= bulk_detail_h($dispatch['organization_name'] ? $dispatch['organization_name'] . ' (' . ($dispatch['region_name'] ?? '-') . ')' : 'شماره‌های دستی (' . ($dispatch['region_name'] ?? '-') . ')') ?> ·
                <?= bulk_detail_h($dispatch['panel_name'] ?? '') ?></p>
        </div>
        <div><a href="/bulk-sms" class="btn btn-light">بازگشت به پیامک انبوه</a></div>
    </div>
    <?php if (!empty($flash)): ?><div
        class="alert alert-<?= bulk_detail_h($flash['type'] === 'error' ? 'danger' : $flash['type']) ?>">
        <?= bulk_detail_h($flash['message']) ?></div><?php endif; ?>
    <div class="bulk-stats">
        <div><span>کل گیرندگان</span><strong><?= (int)$dispatch['recipient_count'] ?></strong></div>
        <div><span>ارسال‌شده به پنل</span><strong><?= (int)$dispatch['submitted_count'] ?></strong></div>
        <div><span>تحویل‌شده</span><strong><?= (int)$dispatch['delivered_count'] ?></strong></div>
        <div><span>ناموفق</span><strong><?= (int)$dispatch['failed_count'] ?></strong></div>
        <div><span>مسدود</span><strong><?= (int)$dispatch['blacklisted_count'] ?></strong></div>
        <div><span>نامشخص</span><strong><?= (int)$dispatch['unknown_count'] ?></strong></div>
    </div>
    <div class="bulk-card">
        <h2>اطلاعات عملیات</h2>
        <div class="bulk-form-grid">
            <div><b>استان:</b> <?= bulk_detail_h($dispatch['region_name'] ?? '-') ?></div>
            <div><b>وضعیت:</b> <?= bulk_detail_h($dispatch['status']) ?></div>
            <div><b>سرشماره:</b> <span dir="ltr"><?= bulk_detail_h($dispatch['sender_number']) ?></span></div>
            <div><b>تاریخ ایجاد:</b> <?= bulk_detail_h(format_jalali_datetime($dispatch['created_at'])) ?></div>
            <div><b>روش ارسال:</b> <?= bulk_detail_h($dispatch['send_method']) ?></div>
            <div><b>بخش پیام:</b> <?= (int)($dispatch['message_segments'] ?? 1) ?></div>
            <div><b>قیمت هر بخش:</b> <?= number_format((float)($dispatch['unit_segment_price'] ?? 0), 4) ?></div>
            <div><b>هزینه تخمینی:</b> <?= number_format((float)($dispatch['estimated_cost'] ?? 0), 2) ?></div>
            <div><b>شرح:</b> <?= bulk_detail_h($dispatch['description'] ?? '-') ?></div>
        </div>
        <div class="bulk-warning"><b>متن پیام:</b><br><?= nl2br(bulk_detail_h($dispatch['message_text'])) ?></div>
        <?php if (($pendingQueueCount ?? 0) > 0 && can('cancel_bulk_sms')): ?>
        <form method="post" action="/bulk-sms/dispatch/cancel" class="mt-3"
            onsubmit="return confirm('فقط کارهای در انتظار این کمپین لغو می‌شوند. کارهای در حال پردازش یا تحویل‌شده دست‌نخورده می‌مانند. ادامه می‌دهید؟')">
            <input type="hidden" name="_csrf_token" value="<?= bulk_detail_h($csrf) ?>">
            <input type="hidden" name="dispatch_id" value="<?= (int)$dispatch['id'] ?>">
            <button class="btn btn-outline-danger">لغو <?= (int)$pendingQueueCount ?> کار در انتظار</button>
        </form>
        <?php endif; ?>
        <div class="d-flex flex-column gap-3">
            <?php if (can('sync_bulk_sms_reports')): ?>
            <form method="post" action="/bulk-sms/reports/sync">
                <input type="hidden" name="_csrf_token" value="<?= bulk_detail_h($csrf) ?>">
                <input type="hidden" name="dispatch_id" value="<?= (int)$dispatch['id'] ?>">
                <button class="btn btn-outline-primary">به‌روزرسانی وضعیت از پنل</button>
            </form>
            <?php endif; ?>
            <?php if (can('retry_bulk_sms')): ?>
            <?php
            $retryGroups = [
                ['type' => 'blacklisted', 'label' => 'ارسال مجدد گیرندگان مسدود', 'count' => (int)($retryCounts['blacklisted'] ?? 0), 'warning' => 'این گروه فقط برای سرشماره خدماتی جایگزین است.'],
                ['type' => 'sent_stale', 'label' => 'ارسال مجدد وضعیت‌های sent مانده', 'count' => (int)($retryCounts['sent'] ?? 0), 'warning' => 'فقط گیرندگانی که حداقل ۱۵ دقیقه از زمان ثبت sent آن‌ها گذشته باشد و استعلام تازه همچنان sent برگرداند، وارد صف می‌شوند. تحویل‌شده‌ها هرگز انتخاب نمی‌شوند.'],
                ['type' => 'connection', 'label' => 'ارسال مجدد خطاهای قطعی اتصال', 'count' => (int)($retryCounts['connection'] ?? 0), 'warning' => 'فقط خطاهای قطعی اتصال شامل DNS، پراکسی و برقراری اتصال انتخاب می‌شوند.'],
                ['type' => 'failed', 'label' => 'ارسال مجدد ناموفق‌ها', 'count' => (int)($retryCounts['failed'] ?? 0), 'warning' => 'فقط وضعیت‌های failed و not_sent انتخاب می‌شوند.'],
            ];
            ?>
            <?php foreach ($retryGroups as $group): ?>
            <form method="post" action="/bulk-sms/retry-queued" class="d-flex flex-wrap align-items-center gap-2 border rounded p-2"
                onsubmit="return confirm('<?= bulk_detail_h($group['label']) ?>؛ عملیات در صف جدید ثبت می‌شود. ادامه می‌دهید؟')">
                <input type="hidden" name="_csrf_token" value="<?= bulk_detail_h($csrf) ?>">
                <input type="hidden" name="dispatch_id" value="<?= (int)$dispatch['id'] ?>">
                <input type="hidden" name="retry_type" value="<?= bulk_detail_h($group['type']) ?>">
                <div class="me-2">
                    <strong><?= bulk_detail_h($group['label']) ?></strong>
                    <span class="badge bg-secondary"><?= $group['count'] ?></span>
                    <div class="small text-muted"><?= bulk_detail_h($group['warning']) ?></div>
                </div>
                <?php if ($group['type'] === 'sent_stale'): ?>
                <label class="small text-danger">
                    <input type="checkbox" name="confirm_duplicate_risk" value="1" required>
                    احتمال ارسال تکراری را می‌پذیرم؛ پس از استعلام تازه، اگر وضعیت همچنان sent باشد ادامه می‌دهم.
                </label>
                <?php endif; ?>
                <select name="sender_number_id" required>
                    <option value="">انتخاب سرشماره</option>
                    <?php foreach ($senders as $sender): ?>
                    <?php if ($group['type'] !== 'blacklisted' || (int)$sender['id'] !== (int)$dispatch['sender_number_id']): ?>
                    <option value="<?= (int)$sender['id'] ?>"><?= bulk_detail_h($sender['number']) ?></option>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-warning" <?= $group['count'] < 1 ? 'disabled' : '' ?>>ثبت در صف جدید</button>
            </form>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php if (!empty($dispatch['last_error'])): ?><div class="alert alert-warning mt-3">
            <?= bulk_detail_h($dispatch['last_error']) ?></div><?php endif; ?>
    </div>
    <div class="bulk-card">
        <h2>وضعیت کارهای صف</h2>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ردیف</th>
                        <th>نوع کار</th>
                        <th>گیرنده</th>
                        <th>وضعیت</th>
                        <th>زمان اجرا</th>
                        <th>تلاش</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (($queueJobs ?? []) as $job): ?><tr>
                        <td><?= (int)$job['sequence_no'] ?></td>
                        <td><?= bulk_detail_h($job['job_type']) ?></td>
                        <td><?= (int)$job['recipient_count'] ?></td>
                        <td><?= bulk_detail_h($job['status']) ?></td>
                        <td><?= bulk_detail_h(format_jalali_datetime($job['available_at'])) ?></td>
                        <td><?= (int)$job['attempt_count'] ?></td>
                    </tr><?php endforeach; ?>
                    <?php if (empty($queueJobs)): ?><tr>
                        <td colspan="6" class="text-center">کار صفی ثبت نشده است.</td>
                    </tr><?php endif; ?></tbody>
            </table>
        </div>
    </div>
    <div class="bulk-card">
        <h2>گزارش هر گیرنده</h2>
        <form method="get" action="/bulk-sms/dispatch" class="bulk-table-search d-flex gap-2 flex-wrap mb-3">
            <input type="hidden" name="id" value="<?= (int)$dispatch['id'] ?>">
            <input type="search" class="form-control" name="report_q" value="<?= bulk_detail_h($reportsSearch) ?>" placeholder="جستجو در نام، شماره، وضعیت، کد پنل، شناسه مرجع یا خطا" aria-label="جستجوی گزارش گیرندگان">
            <button class="btn btn-outline-primary" type="submit">جستجو</button>
            <?php if ($reportsSearch !== ''): ?><a class="btn btn-outline-secondary" href="/bulk-sms/dispatch?id=<?= (int)$dispatch['id'] ?>">پاک‌کردن</a><?php endif; ?>
        </form>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>نام مخاطب</th>
                        <th>شماره</th>
                        <th>وضعیت</th>
                        <th>کد پنل</th>
                        <th>شناسه مرجع</th>
                        <th>تلاش</th>
                        <th>پیام خطا</th>
                        <th>آخرین بررسی</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $report): ?><tr>
                        <td><?= bulk_detail_h($report['recipient_fullname'] ?? '-') ?></td>
                        <td dir="ltr"><?= bulk_detail_h($report['recipient_number']) ?></td>
                        <td><?= bulk_detail_h($labels[$report['status']] ?? $report['status']) ?></td>
                        <td><?= bulk_detail_h($report['provider_status_code'] ?? '-') ?></td>
                        <td><?= bulk_detail_h($report['provider_reference'] ?? $report['provider_bulk_id'] ?? '-') ?>
                        </td>
                        <td><?= (int)$report['attempt_count'] ?></td>
                        <td><?= bulk_detail_h($report['error_message'] ?? '') ?></td>
                        <td><?= bulk_detail_h($report['last_checked_at'] ?? '-') ?></td>
                    </tr><?php endforeach; ?>
                    <?php if (!$reports): ?><tr>
                        <td colspan="8" class="text-center"><?= $reportsSearch !== '' ? 'گزارشی با این عبارت پیدا نشد.' : 'گزارشی برای گیرندگان ثبت نشده است.' ?></td>
                    </tr><?php endif; ?></tbody>
            </table>
        </div>
        <div class="small text-muted text-center">نمایش <?= count($reports) ?> مورد از <?= number_format((int)$reportsTotal) ?> گزارش</div>
        <?= bulk_detail_render_pagination($reportsPage, $reportsTotalPages) ?>
    </div>
</div>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>