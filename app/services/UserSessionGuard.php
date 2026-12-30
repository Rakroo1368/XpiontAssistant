<?php

/** کاربر غیرفعال یا حذف‌شده نه وارد می‌شود و نه با نشست قبلی ادامه می‌دهد. */
final class UserSessionGuard
{
    public static function isActive(int $userId): bool
    {
        return (bool) fetch_one(
            'SELECT 1 FROM users WHERE id = ? AND status = 1 AND deleted_at IS NULL',
            [$userId]
        );
    }

    /** روی هر درخواست: اگر کاربر وارد‌شده غیرفعال شده باشد، نشست او پاک می‌شود. */
    public static function enforce(string $uri): void
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId === 0 || self::isActive($userId)) {
            return;
        }

        $_SESSION = [];
        session_regenerate_id(true);

        if ($uri === 'login') {
            return;
        }
        $isAjax = str_contains($uri, 'ajax_handler')
            || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
        if ($isAjax) {
            json_response(['success' => false, 'message' => 'حساب کاربری شما غیرفعال شده است.'], 401);
        }
        set_flash('error', 'حساب کاربری شما غیرفعال شده است.');
        redirect('/login');
        exit;
    }
}
