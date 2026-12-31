<?php
require_once BASE_PATH . '/app/views/includes/header.php';
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$token = '<input type="hidden" name="_csrf_token" value="' . $e(csrf_token()) . '">';
?>
<div class="container-fluid py-3">
    <div class="card mb-3"><div class="card-body">
        <h5>تعریف سناریو</h5>
        <form method="post">
            <?= $token ?><input type="hidden" name="action" value="create_scenario">
            <input class="form-control mb-2" name="title" placeholder="عنوان سناریو" maxlength="150" required>
            <?php for ($i = 0; $i < 5; $i++): ?>
                <div class="border rounded p-2 mb-2 sc-step">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-4">
                            <select class="form-select sc-type" name="step_type[]">
                                <option value="">مرحله <?= $i + 1 ?> (خالی)</option>
                                <option value="sms">پیامک</option>
                                <option value="call">تماس</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <div class="input-group">
                                <input class="form-control" type="number" min="0" name="step_delay[]" value="0">
                                <span class="input-group-text">روز پس از مرحله قبل</span>
                            </div>
                        </div>
                    </div>
                    <div class="sc-message mt-2" hidden>
                        <label class="form-label">ساخت الگوی پیامک این مرحله (فقط برای همین سناریو)</label>
                        <div class="d-flex flex-wrap gap-1 mb-1">
                            <?php foreach ($variables as $v): ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary sc-var" data-token="{{<?= $e($v['variable_key']) ?>}}"><?= $e($v['variable_title_fa']) ?></button>
                            <?php endforeach; ?>
                        </div>
                        <textarea class="form-control sc-text" name="step_message[]" rows="4" maxlength="1000" placeholder="متن پیامک"></textarea>
                        <small class="text-muted sc-count">۰ نویسه</small>
                    </div>
                </div>
            <?php endfor; ?>
            <label class="form-label">نمونه مکالمه برای کاربران تماس</label>
            <textarea class="form-control mb-2" name="call_script" rows="4" maxlength="5000" placeholder="مثلاً: سلام، از فروشگاه ... تماس می‌گیرم ..."></textarea>
            <button class="btn btn-primary">ذخیره سناریو</button>
        </form>
    </div></div>

    <div class="card mb-3"><div class="card-body">
        <h5>اجرای سناریو</h5>
        <form method="get" class="mb-3">
            <select class="form-select" name="group_id" onchange="this.form.submit()">
                <option value="">گروه مخاطبین را انتخاب کنید</option>
                <?php foreach ($groups as $g): ?>
                    <option value="<?= (int) $g['id'] ?>" <?= $groupId === (int) $g['id'] ? 'selected' : '' ?>><?= $e($g['group_name']) ?> (<?= (int) $g['member_count'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php if ($groupId): ?>
        <form method="post" onsubmit="return confirm('پیامک واقعی در زمان تعیین‌شده ارسال می‌شود. ادامه می‌دهید؟')">
            <?= $token ?><input type="hidden" name="action" value="create_run"><input type="hidden" name="group_id" value="<?= $groupId ?>">
            <div class="row g-2 mb-2">
                <div class="col-md-4"><label>سناریو</label><select class="form-select" name="scenario_id" required><?php foreach ($scenarios as $s): ?><option value="<?= (int) $s['id'] ?>"><?= $e($s['title']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-2"><label>حساب پیامک</label><select class="form-select" name="sms_account_id" required><?php foreach ($accounts as $a): ?><option value="<?= (int) $a['id'] ?>"><?= $e($a['account_name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-2"><label>اندازه دسته</label><input class="form-control" type="number" name="batch_size" value="50" min="1" required></div>
                <div class="col-md-2"><label>فاصله دسته‌ها (روز)</label><input class="form-control" type="number" name="batch_interval_days" value="1" min="0" required></div>
                <div class="col-md-2"><label>تاریخ شروع</label><input class="form-control" type="text" name="start_date" data-jdp data-jdp-only-date autocomplete="off" placeholder="۱۴۰۵/۱۰/۰۸" required></div>
                <div class="col-md-2"><label>ساعت شروع</label><input class="form-control" type="time" name="start_time" value="09:00" required></div>
            </div>
            <div class="row">
                <div class="col-md-7">
                    <label>مخاطبان واجد شرایط (<?= count($contacts) ?>)</label>
                    <div class="input-group mb-1">
                        <input class="form-control" type="number" id="pickCount" value="200" min="0">
                        <button type="button" class="btn btn-outline-primary" onclick="document.querySelectorAll('.sc-contact').forEach((x,i)=>x.checked=i<+document.getElementById('pickCount').value)">انتخاب این تعداد</button>
                    </div>
                    <div class="border rounded p-2" style="max-height:300px;overflow:auto">
                        <?php foreach ($contacts as $c): ?>
                            <label class="d-block"><input type="checkbox" class="sc-contact" name="contacts[]" value="<?= (int) $c['id'] ?>"> <span dir="ltr"><?= $e($c['phone_normalized']) ?></span> <?= $e($c['full_name']) ?></label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-md-5">
                    <label>کاربران مسئول تماس</label>
                    <div class="border rounded p-2" style="max-height:340px;overflow:auto">
                        <?php foreach ($users as $u): ?>
                            <label class="d-block"><input type="checkbox" name="assignees[]" value="<?= (int) $u['id'] ?>"> <?= $e($u['full_name']) ?></label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <button class="btn btn-success mt-2">شروع اجرا</button>
        </form>
        <?php endif; ?>
    </div></div>

    <?php
    $runTable = static function (array $list, bool $open) use ($e, $token) { ?>
        <table class="table">
            <thead><tr><th>سناریو</th><th>گروه</th><th>شروع</th><th>کل</th><th>فعال</th><th>تکمیل</th><th>لغو</th><th>ارسال ناموفق</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($list as $r): ?>
                <tr>
                    <td><?= $e($r['title']) ?></td><td><?= $e($r['group_name']) ?></td><td dir="ltr"><?= $e(format_jalali_datetime($r['start_at'])) ?></td>
                    <td><?= (int) $r['total'] ?></td><td><?= (int) $r['active'] ?></td><td><?= (int) $r['completed'] ?></td><td><?= (int) $r['cancelled'] ?></td><td><?= (int) $r['failed'] ?></td>
                    <td class="d-flex gap-1">
                        <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>scenario-run?id=<?= (int) $r['id'] ?>">جزئیات</a>
                        <?php if ($open): ?>
                        <form method="post"><?= $token ?><input type="hidden" name="run_id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn-sm btn-outline-warning" name="action" value="<?= $r['status'] === 'running' ? 'stop_run' : 'resume_run' ?>"><?= $r['status'] === 'running' ? 'توقف' : 'ادامه' ?></button>
                        </form>
                        <form method="post" onsubmit="return confirm('همه مخاطبان فعال این اجرا لغو شوند؟')"><?= $token ?><input type="hidden" name="run_id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" name="action" value="cancel_run">لغو</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$list): ?><tr><td colspan="9" class="text-center">موردی نیست.</td></tr><?php endif; ?>
            </tbody>
        </table>
    <?php }; ?>
    <div class="card mb-3"><div class="card-body table-responsive">
        <h5>اجراهای جاری</h5>
        <?php $runTable($runs, true); ?>
    </div></div>
    <div class="card"><div class="card-body table-responsive">
        <details>
            <summary><h5 class="d-inline">بایگانی (<?= count($archived) ?>)</h5></summary>
            <?php $runTable($archived, false); ?>
        </details>
    </div></div>
</div>
<script src="<?= BASE_URL ?>build/js/jalalidatepicker.min.js"></script>
<script>
document.querySelectorAll('.sc-step').forEach(step => {
    const type = step.querySelector('.sc-type');
    const box = step.querySelector('.sc-message');
    const text = step.querySelector('.sc-text');
    const count = step.querySelector('.sc-count');
    // هر پیامک تا ۷۰ نویسه یک بخش و بعد از آن هر ۶۷ نویسه یک بخش است.
    const update = () => {
        const length = [...text.value].length;
        const parts = length <= 70 ? 1 : Math.ceil(length / 67);
        count.textContent = `${length} نویسه، ${parts} بخش`;
    };
    type.addEventListener('change', () => { box.hidden = type.value !== 'sms'; text.required = type.value === 'sms'; });
    text.addEventListener('input', update);
    step.querySelectorAll('.sc-var').forEach(button => button.addEventListener('click', () => {
        text.setRangeText(button.dataset.token, text.selectionStart, text.selectionEnd, 'end');
        text.focus();
        update();
    }));
});
</script>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
