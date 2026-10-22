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
            "SELECT 
            u.id,
            u.password_hash,
            u.role_id,
            r.role_slug,
            r.unit_id,
            u.deleted_at,
            GROUP_CONCAT(p.permissions_slug) AS permissions
        FROM users u
        LEFT JOIN roles r ON u.role_id = r.id
        LEFT JOIN role_permissions rp ON rp.role_id = r.id
        LEFT JOIN permissions p ON p.id = rp.permission_id
        WHERE u.username = ?
        GROUP BY u.id",
            [$username]
        );

        if (!$user) {

            LogService::login(
                null,
                "ورود ناموفق - نام کاربری {$username} یافت نشد",
                'fail'
            );

            set_flash('error', 'نام کاربری یا کلمه عبور اشتباه است');
            redirect('/login');
        }

        if (!password_verify($password, $user['password_hash'])) {

            LogService::login(
                (int)$user['id'],
                'ورود ناموفق به سیستم (کلمه عبور اشتباه است)',
                'fail'
            );

            set_flash('error', 'نام کاربری یا کلمه عبور اشتباه است');
            redirect('/login');
        }

        // تبدیل permissions به آرایه
        $permissions = [];

        if (!empty($user['permissions'])) {
            $permissions = explode(',', $user['permissions']);
        }

        // ذخیره اطلاعات در Session
        $_SESSION['user_id']     = (int)$user['id'];
        $_SESSION['role_id']     = (int)$user['role_id'];
        $_SESSION['role_slug']   = $user['role_slug'];
        $_SESSION['unit_id']     = $user['unit_id'];
        $_SESSION['permissions'] = $permissions;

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

        // ثبت لاگ خروج
        LogService::logout(
            $userId,
            'خروج کاربر از سیستم'
        );

        session_destroy();

        header('Location: /login');
        exit;
    }
}