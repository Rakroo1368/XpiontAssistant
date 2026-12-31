<?php
require_once BASE_PATH . '/app/views/includes/header.php';
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$token = '<input type="hidden" name="_csrf_token" value="' . $e(csrf_token()) . '">';
$link = static fn(array $q): string => BASE_URL . 'scenario-run?' . http_build_query($q + ['id' => $runId, 'state' => $filterState, 'user_id' => $filterUser]);
$results = ['sent' => 'ارسال شد', 'no_answer' => 'پاسخ نداد', 'wrong_number' => 'شماره اشتباه', 'not_interested' => 'عدم تمایل', 'joined' => 'عضو شد'];
?>
<div class="container-fluid py-3">
    <p><a href="<?= BASE_URL ?>scenarios">بازگشت به سناریوها</a></p>
    <h5><?= $e($run['title']) ?> — <?= $e($run['group_name']) ?> <small dir="ltr"><?= $e(format_jalali_datetime($run['start_at'])) ?></small></h5>

    <div class="mb-3">
        <a class="btn btn-sm <?= $filterState === '' ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= $e($link(['state' => ''])) ?>">همه (<?= array_sum($stateCounts) ?>)</a>
        <?php foreach ($states as $key => $label): if (empty($stateCounts[$key])) continue; ?>
            <a class="btn btn-sm <?= $filterState === $key ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= $e($link(['state' => $key])) ?>"><?= $label ?> (<?= (int) $stateCounts[$key] ?>)</a>
        <?php endforeach; ?>
    </div>

    <div class="card mb-3"><div class="card-body">
        <h6>مراحل و متن پیامک‌ها</h6>
        <?php foreach ($stepTexts as $step): ?>
            <div class="border rounded p-2 mb-2">
                <strong>مرحله <?= (int) $step['step_no'] ?>: <?= $step['step_type'] === 'sms' ? 'پیامک' : 'تماس' ?></strong>
                <small class="text-muted">(<?= (int) $step['delay_days'] ?> روز پس از مرحله قبل)</small>
                <?php if ($step['message_text']): ?><div style="white-space:pre-wrap"><?= $e($step['message_text']) ?></div><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if ($callScript !== ''): ?>
            <strong>نمونه مکالمه</strong><div style="white-space:pre-wrap"><?= $e($callScript) ?></div>
        <?php endif; ?>
    </div></div>

    <div class="card mb-3"><div class="card-body table-responsive">
        <h6>عملکرد کاربران</h6>
        <table class="table">
            <thead><tr><th>کاربر</th><th>محول‌شده</th><th>انجام‌شده</th><th>در انتظار</th><th>پاسخ نداده (در انتظار)</th><th>عضو شد</th><th>لغو</th></tr></thead>
            <tbody>
            <?php foreach ($userStats as $u): ?>
                <tr>
                    <td><a href="<?= $e($link(['user_id' => (int) $u['id']])) ?>"><?= $e($u['full_name']) ?></a></td>
                    <td><?= (int) $u['assigned'] ?></td><td><?= (int) $u['done'] ?></td><td><?= (int) $u['waiting'] ?></td>
                    <td><?= (int) $u['no_answer'] ?></td><td><?= (int) $u['joined'] ?></td><td><?= (int) $u['cancelled'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($filterUser): ?><a href="<?= $e($link(['user_id' => 0])) ?>">حذف فیلتر کاربر</a><?php endif; ?>
    </div></div>

    <div class="card"><div class="card-body table-responsive">
        <h6>شماره‌ها (<?= number_format($total) ?>)</h6>
        <table class="table table-hover">
            <thead><tr><th>شماره</th><th>نام</th><th>دسته</th><th>مرحله</th><th>وضعیت</th><th>مسئول تماس</th><th>آخرین نتیجه</th><th>یادداشت / خطا</th><th>موعد / انجام</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td dir="ltr"><?= $e($r['phone']) ?>
                        <?php if (!empty($messages[$r['enrollment_id']])): ?>
                            <details dir="rtl"><summary class="small">پیامک‌ها (<?= count($messages[$r['enrollment_id']]) ?>)</summary>
                                <?php foreach ($messages[$r['enrollment_id']] as $m): ?>
                                    <div class="border rounded p-1 mb-1 small" style="white-space:pre-wrap;min-width:220px"><?= $e($m['message_text']) ?>
<span class="text-muted">مرحله <?= (int) $m['step_no'] ?> · <?= $e(format_jalali_datetime($m['created_at'])) ?> · <?= $m['status'] === 'failed' ? 'ناموفق' : 'ارسال شد' ?></span></div>
                                <?php endforeach; ?>
                            </details>
                        <?php endif; ?>
                    </td>
                    <td><?= $e($r['full_name']) ?></td>
                    <td><?= (int) $r['batch_no'] ?></td>
                    <td><?= (int) $r['step_no'] ?> (<?= $r['step_type'] === 'sms' ? 'پیامک' : 'تماس' ?>)</td>
                    <td><?= $e($states[$r['state']] ?? $r['state']) ?></td>
                    <td><?= $e($r['user_name']) ?></td>
                    <td><?= $e($results[$r['result']] ?? '') ?></td>
                    <td><?= $e($r['last_error'] ?: $r['note']) ?></td>
                    <td dir="ltr"><?= $e(format_jalali_datetime($r['completed_at'] ?: $r['due_at'])) ?></td>
                    <td>
                        <?php if ($r['status'] === 'active'): ?>
                        <form method="post" action="<?= BASE_URL ?>scenarios" onsubmit="return confirm('سناریوی این مخاطب لغو شود؟')">
                            <?= $token ?>
                            <input type="hidden" name="back" value="run">
                            <input type="hidden" name="run_id" value="<?= $runId ?>">
                            <input type="hidden" name="enrollment_id" value="<?= (int) $r['enrollment_id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" name="action" value="cancel_contact">لغو</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="10" class="text-center">موردی نیست.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <?php for ($i = 1; $i <= $pages && $pages > 1; $i++): ?>
            <a class="btn btn-sm <?= $i === $page ? 'btn-secondary' : 'btn-outline-secondary' ?>" href="<?= $e($link(['page' => $i])) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div></div>
</div>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
