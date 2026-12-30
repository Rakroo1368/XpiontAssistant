<?php

class AuthController
{
    private $mysqli;

    public function __construct($mysqli)
    {
        $this->mysqli = $mysqli;
    }

    public function login($username, $password)
    {
        $user = fetch_one(
            "
            SELECT
                u.id,
                u.password_hash,
                u.role_id,
                r.role_slug,
                r.unit_id,
                u.deleted_at,
                (
                    SELECT GROUP_CONCAT(DISTINCT p.permissions_slug)
                    FROM role_permissions rp
                    INNER JOIN permissions p ON p.id = rp.permission_id
                    WHERE rp.role_id = u.role_id
                      AND p.permissions_slug NOT IN (
                          'create_super_admin',
                          'full_system_access'
                      )
                ) AS role_permissions,
                (
                    SELECT GROUP_CONCAT(DISTINCT p.permissions_slug)
                    FROM user_permissions up
                    INNER JOIN permissions p ON p.id = up.permission_id
                    WHERE up.user_id = u.id
                      AND p.permissions_slug NOT IN (
                          'create_super_admin',
                          'full_system_access'
                      )
                ) AS direct_permissions
            FROM users u
            LEFT JOIN roles r ON r.id = u.role_id
            WHERE u.username = ?
            LIMIT 1
            ",
            [$username]
        );

        if (!$user || !empty($user['deleted_at'])) {
            LogService::login(
                null,
                "ورود ناموفق - نام کاربری {$username} یافت نشد",
                'fail'
            );

            set_flash('error', 'نام کاربری یا کلمه عبور اشتباه است');
            redirect('/login');
            return;
        }

        if (!password_verify($password, $user['password_hash'])) {
            LogService::login(
                (int)$user['id'],
                'ورود ناموفق به سیستم (کلمه عبور اشتباه است)',
                'fail'
            );

            set_flash('error', 'نام کاربری یا کلمه عبور اشتباه است');
            redirect('/login');
            return;
        }

        require_once BASE_PATH . '/app/services/UserSessionGuard.php';
        if (!UserSessionGuard::isActive((int) $user['id'])) {
            LogService::login((int) $user['id'], 'ورود ناموفق - حساب کاربری غیرفعال است', 'fail');
            set_flash('error', 'حساب کاربری شما غیرفعال است.');
            redirect('/login');
            return;
        }

        require_once BASE_PATH . '/app/services/MaintenanceMode.php';
        if (MaintenanceMode::isActive() && !MaintenanceMode::isSystemAdmin((int) $user['id'])) {
            set_flash('error', 'سایت در حال به‌روزرسانی است و فقط مدیر سیستم می‌تواند وارد شود.');
            redirect('/login');
            return;
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);

        // مجوزهای عادی نقش و مجوزهای مستقیم کاربر در نشست قرار می‌گیرند.
        // مجوزهای ویژه از نشست خوانده نمی‌شوند و در auth.php مستقیماً
        // از user_permissions بررسی خواهند شد.
        $permissions = [];

        foreach (['role_permissions', 'direct_permissions'] as $field) {
            if (!empty($user[$field])) {
                $permissions = array_merge(
                    $permissions,
                    explode(',', $user[$field])
                );
            }
        }

        $permissions = array_values(array_unique(array_filter(
            $permissions,
            static function ($permission) {
                return $permission !== ''
                    && $permission !== 'full_system_access'
                    && $permission !== 'create_super_admin';
            }
        )));

        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['role_id'] = (int)($user['role_id'] ?? 0);
        $_SESSION['role_slug'] = $user['role_slug'] ?? null;
        $_SESSION['unit_id'] = $user['unit_id'] ?? null;
        $_SESSION['permissions'] = $permissions;

        unset(
            $_SESSION['current_user'],
            $_SESSION['permissions_version'],
            $_SESSION['permissions_refreshed_at']
        );

        LogService::login(
            (int)$user['id'],
            'ورود موفق به سیستم'
        );

        redirect('/dashboard');
    }

    public function logout()
    {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }

        $userId = $_SESSION['user_id'] ?? 0;

        LogService::logout(
            $userId,
            'خروج کاربر از سیستم'
        );

        session_destroy();

        header('Location: /login');
        exit;
    }
}
