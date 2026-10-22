<?php
require_once BASE_PATH . '/app/views/includes/header.php';
?>

<div class="box box-primary">

    <div class="container">

        <div class="row">
            <div class="box-body col-sm-6">
                <div class="box-body">
                    <legend>اطلاعات کاربر</legend>
                </div>


                <?php if ($user_info): ?>
                    <input type="hidden" name="user_id" value="">
                <?php endif; ?>
                <div class="form-group ">
                    <label>نام‌و‌نام‌خانوادگی</label>
                    <input class="form-control" readonly type="text" name="full_name"
                        placeholder="نام‌و‌نام‌خانوادگی را وارد کنید" required
                        value="<?= htmlspecialchars($user_info['full_name'] ?? '') ?>">
                    <label>نام کاربری</label>
                    <input class="form-control" readonly type="text" name="username"
                        placeholder="نام‌ کاربری را وارد کنید" required
                        value="<?= htmlspecialchars($user_info['username'] ?? '') ?>">
                    <label>نقش</label>
                    <input class="form-control" readonly type="text" name="role_name" placeholder="" required
                        value="<?= htmlspecialchars($user_info['role_name']) ?>">

                    <label>واحد</label>
                    <input class="form-control" readonly type="text" name="unit_id" required
                        value="<?= htmlspecialchars($user_info['unit_name'] ?: '-') ?>">

                </div>



            </div>

            <div class="box-body col-sm-6">
                <div class="box-body">
                    <legend>تغییر رمز عبور</legend>
                </div>

                <form id="changePasswordForm" method="post">
                    <input type="hidden" name="_csrf_token"
                        value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="form-group ">
                        <?php if ($user_info): ?>
                            <input type="hidden" name="user_id" value="<?= htmlspecialchars($user_info['id'] ?? '') ?>">
                        <?php endif; ?>
                        <label>رمز قبلی</label>
                        <input class="form-control" type="password" name="old_password"
                            placeholder="رمز قبلی خود را وارد کنید" required value="">
                        <label>رمز جدید</label>
                        <input class="form-control" type="password" name="new_password"
                            placeholder="رمز جدید خود را وارد کنید" required value="">
                        <label>تکرار رمز جدید</label>
                        <input class="form-control" type="password" name="repeat_password"
                            placeholder="رمز جدید را دوباره وارد کنید" required value="">
                    </div>

                    <button class="btn btn-primary">ذخیره تغییرات</button>
                </form>




            </div>
        </div>
    </div>


    </section>
    <!-- /.content -->
</div>




<?php
require_once BASE_PATH . '/app/views/includes/footer.php';
?>
<script src="<?= BASE_URL ?>build/js/pages/profile.js"></script>