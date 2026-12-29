<?php
require_once BASE_PATH . '/app/views/includes/header.php';
$token = '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
?>
<div class="container-fluid py-3">
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="m-0">حالت به‌روزرسانی سایت</h5>
                        <span class="badge <?= $maintenance ? 'bg-warning text-dark' : 'bg-success' ?>"><?= $maintenance ? 'فعال' : 'غیرفعال' ?></span>
                    </div>
                    <p class="text-muted">در این حالت فقط مدیر سیستم وارد سایت می‌شود و دیگران صفحه «در حال به‌روزرسانی» را می‌بینند.
                        مرکز تماس و ارسال‌های زمان‌بندی‌شده متوقف نمی‌شوند.</p>
                    <form method="post" onsubmit="return confirm('وضعیت سایت تغییر کند؟')">
                        <?= $token ?>
                        <button class="btn <?= $maintenance ? 'btn-success' : 'btn-warning' ?>" name="action"
                                value="<?= $maintenance ? 'maintenance_off' : 'maintenance_on' ?>">
                            <?= $maintenance ? 'خروج از حالت به‌روزرسانی' : 'فعال‌سازی حالت به‌روزرسانی' ?>
                        </button>
                        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>maintenance" target="_blank" rel="noopener">پیش‌نمایش صفحه</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once BASE_PATH . '/app/views/includes/footer.php'; ?>
