<?php
require_once BASE_PATH . '/app/views/includes/header.php';
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$results = ['no_answer' => 'پاسخ نداد', 'wrong_number' => 'شماره اشتباه', 'not_interested' => 'عدم تمایل'];
?>
<div class="container-fluid py-3">
    <div class="card"><div class="card-body table-responsive">
        <h5>تماس‌های من (<?= count($tasks) ?>)</h5>
        <p class="text-muted">برای عضویت، دکمه «ثبت اطلاعات و عضویت» را بزنید؛ تماس خودکار با نتیجه «عضو شد» بسته می‌شود.</p>
        <table class="table align-middle">
            <thead><tr><th>شماره</th><th>نام</th><th>سناریو / گروه</th><th>موعد</th><th>نتیجه</th></tr></thead>
            <tbody>
            <?php foreach ($tasks as $t): ?>
                <tr>
                    <td dir="ltr"><a href="tel:<?= $e($t['phone']) ?>"><?= $e($t['phone']) ?></a></td>
                    <td><?= $e($t['full_name']) ?><br><a class="btn btn-sm btn-outline-success" href="<?= BASE_URL ?>scenario-contact?step=<?= (int) $t['id'] ?>">ثبت اطلاعات و عضویت</a></td>
                    <td><?= $e($t['title']) ?> / <?= $e($t['group_name']) ?>
                        <?php if (!empty($messages[$t['enrollment_id']])): ?>
                            <details><summary class="small">پیامک‌های ارسال‌شده (<?= count($messages[$t['enrollment_id']]) ?>)</summary>
                                <?php foreach ($messages[$t['enrollment_id']] as $m): ?>
                                    <div class="border rounded p-1 mb-1 small" style="white-space:pre-wrap"><?= $e($m['message_text']) ?>
<span class="text-muted"><?= $e(format_jalali_datetime($m['created_at'])) ?> · <?= $m['status'] === 'failed' ? 'ناموفق' : 'ارسال شد' ?></span></div>
                                <?php endforeach; ?>
                            </details>
                        <?php endif; ?>
                        <?php if (!empty($t['call_script'])): ?>
                            <details><summary class="small">نمونه مکالمه</summary>
                                <div class="border rounded p-2 small" style="white-space:pre-wrap"><?= $e($t['call_script']) ?></div>
                            </details>
                        <?php endif; ?>
                    </td>
                    <td dir="ltr"><?= $e(format_jalali_datetime($t['due_at'])) ?><?= $t['result'] === 'no_answer' ? '<br><span class="badge bg-warning">پاسخ نداده</span>' : '' ?></td>
                    <td>
                        <form method="post" class="d-flex gap-1">
                            <input type="hidden" name="_csrf_token" value="<?= $e(csrf_token()) ?>">
                            <input type="hidden" name="step_run_id" value="<?= (int) $t['id'] ?>">
                            <select class="form-select" name="result" required>
                                <option value="">انتخاب</option>
                                <?php foreach ($results as $key => $label): ?><option value="<?= $key ?>"><?= $label ?></option><?php endforeach; ?>
                            </select>
                            <input class="form-control" name="note" maxlength="500" placeholder="یادداشت" value="<?= $e($t['note']) ?>">
                            <button class="btn btn-primary">ثبت</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$tasks): ?><tr><td colspan="5" class="text-center">تماسی برای شما ثبت نشده است.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div></div>
</div>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
