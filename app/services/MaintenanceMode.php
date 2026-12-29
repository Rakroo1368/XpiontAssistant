<?php

/**
 * حالت «در حال به‌روزرسانی».
 * فعال: فایل storage/maintenance.flag ساخته شود. غیرفعال: همان فایل حذف شود.
 * API مرکز تماس و cron ها از routing.php عبور نمی‌کنند و متوقف نمی‌شوند.
 */
final class MaintenanceMode
{
    public static function isActive(): bool
    {
        return is_file(BASE_PATH . '/storage/maintenance.flag');
    }

    public static function set(bool $active): bool
    {
        $flag = BASE_PATH . '/storage/maintenance.flag';
        if (!$active) {
            return !is_file($flag) || unlink($flag);
        }

        return file_put_contents($flag, date('c')) !== false;
    }

    /** همان قاعده has_full_system_access برای کاربری که هنوز وارد نشده است. */
    public static function isSystemAdmin(int $userId): bool
    {
        return $userId === 1 && has_direct_user_permission('full_system_access', $userId);
    }

    public static function guard(string $uri): void
    {
        // آدرس maintenance برای پیش‌نمایش صفحه، حتی وقتی حالت فعال نیست.
        if ($uri === 'maintenance') {
            self::render(200);
        }
        if (!self::isActive() || in_array($uri, ['login', 'logout'], true)) {
            return;
        }
        if (self::isSystemAdmin((int) ($_SESSION['user_id'] ?? 0))) {
            return;
        }
        // نشست کاربران دیگر پاک می‌شود تا صفحه ورود برای مدیر قابل استفاده باشد.
        unset($_SESSION['user_id'], $_SESSION['permissions'], $_SESSION['current_user']);

        $isAjax = str_contains($uri, 'ajax_handler')
            || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
        if ($isAjax) {
            json_response(['success' => false, 'message' => 'سایت در حال به‌روزرسانی است.'], 503);
        }
        self::render(503);
    }

    private static function render(int $status): void
    {
        http_response_code($status);
        header('Cache-Control: no-store');
        if ($status === 503) {
            header('Retry-After: 600');
        }
        $baseUrl = BASE_URL;
        include BASE_PATH . '/app/views/errors/maintenance.php';
        exit;
    }
}
