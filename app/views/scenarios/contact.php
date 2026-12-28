<?php
require_once BASE_PATH . '/app/views/includes/header.php';
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<div class="container-fluid py-3">
    <p><a href="<?= BASE_URL ?>scenario-tasks">بازگشت به کارتابل</a></p>
    <div class="card"><div class="card-body">
        <h5>ثبت اطلاعات و عضویت در باشگاه</h5>
        <form method="post" action="<?= BASE_URL ?>scenario-contact?step=<?= (int) $task['id'] ?>">
            <input type="hidden" name="_csrf_token" value="<?= $e(csrf_token()) ?>">
            <div class="row g-2">
                <div class="col-md-4"><label>موبایل</label><input class="form-control" id="taskPhone" dir="ltr" value="<?= $e($task['phone']) ?>" readonly></div>
                <div class="col-md-4"><label>نام و نام خانوادگی</label><input class="form-control" name="customer_name" maxlength="100" value="<?= $e($task['full_name']) ?>" required></div>
                <div class="col-md-4"><label>سازمان (قرارداد)</label><select class="form-select" name="contract_id" required>
                    <option value="">انتخاب کنید</option>
                    <?php foreach ($contracts as $c): ?><option value="<?= (int) $c['id'] ?>"><?= $e($c['organization_name']) ?></option><?php endforeach; ?>
                </select></div>
                <div class="col-md-4"><label>جنسیت</label><select class="form-select" name="gender" required>
                    <option value="">انتخاب کنید</option><?php foreach (['آقا', 'خانم'] as $v): ?><option <?= $task['gender'] === $v ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
                </select></div>
                <div class="col-md-4"><label>رده سنی</label><select class="form-select" name="age_group" required>
                    <option value="">انتخاب کنید</option><?php foreach (['جوان', 'میانسال', 'کهنسال'] as $v): ?><option <?= $task['age_group'] === $v ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
                </select></div>
            </div>
            <?php $interestPhoneSource = '#taskPhone'; include BASE_PATH . '/app/views/includes/interests.php'; ?>
            <button class="btn btn-success mt-3">ذخیره و عضویت</button>
        </form>
    </div></div>
</div>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
