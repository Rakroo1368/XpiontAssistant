<?php

require_once BASE_PATH . '/app/services/MaintenanceMode.php';

/** تنظیمات سایت؛ فقط مدیر سیستم. تنظیمات بعدی به همین صفحه اضافه می‌شوند. */
class SiteSettingsController
{
    public function index(): void
    {
        require_login();
        if (!has_full_system_access()) {
            render_error_page(403);
        }

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            verify_csrf();
            $action = (string) ($_POST['action'] ?? '');

            if ($action === 'maintenance_on' || $action === 'maintenance_off') {
                $enable = $action === 'maintenance_on';
                if (MaintenanceMode::set($enable)) {
                    LogService::login(
                        (int) $_SESSION['user_id'],
                        $enable ? 'فعال‌سازی حالت به‌روزرسانی سایت' : 'غیرفعال‌سازی حالت به‌روزرسانی سایت'
                    );
                    set_flash('success', $enable ? 'سایت به حالت به‌روزرسانی رفت.' : 'سایت دوباره در دسترس کاربران است.');
                } else {
                    set_flash('error', 'تغییر وضعیت انجام نشد؛ مجوز نوشتن پوشه storage را بررسی کنید.');
                }
            }
            redirect(BASE_URL . 'site-settings');
            exit;
        }

        $maintenance = MaintenanceMode::isActive();
        $user_info = current_user();
        $NAV = 'تنظیمات سایت';
        include BASE_PATH . '/app/views/settings/index.php';
    }
}
