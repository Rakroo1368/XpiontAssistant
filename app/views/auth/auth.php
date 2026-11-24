<?php
if (!defined('APP_INIT')) {
    exit('No direct access');
}

// بررسی لاگین
function require_login()
{
    if (!isset($_SESSION['user_id'])) {
        http_response_code(403);

        // اگر فایل ویو برای خطا دارید نمایش دهید، در غیر این صورت یک پیام ساده
        echo "<div style='direction:rtl; font-family:tahoma; text-align:center; padding:50px;'>";
        echo "<h2>خطای دسترسی!</h2>";
        echo "<p>شما اجازه مشاهده این بخش را ندارید.</p>";
        echo "<a href='/login'>بازگشت به ورود</a>";
        echo "</div>";
        exit;
        exit;
    }
}


// گرفتن یوزر جاری
function current_user($refresh = false)
{
    global $mysqli;

    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    // اگر قبلاً در سشن کش شده و refresh نخواستیم
    // if (!$refresh && isset($_SESSION['current_user'])) {
    //     return $_SESSION['current_user'];
    // }

    $user = fetch_one(
        "
        SELECT 
            u.id,
            u.full_name,
            u.username,
            u.role_id,
            r.role_name AS role_name,
            r.role_slug  AS role_slug,
            r.unit_id,
            un.name AS unit_name,
            u.user_branch_id,
            u.status,
            u.created_at,
            u.deleted_at
        FROM users u
        LEFT JOIN roles r ON u.role_id = r.id
        LEFT JOIN units un ON r.unit_id = un.id
        WHERE u.id = ?
        LIMIT 1
    ",
        [$_SESSION['user_id']]
    );
    if (!$user) {
        return null;
    }

    // یک کش سبک داخل سشن
    $_SESSION['current_user'] = $user;

    return $user;
}


/**
 * مجوز دسترسی کامل فقط از انتساب مستقیم در user_permissions خوانده می‌شود.
 * شناسه کاربر ۱ تنها حساب مجاز است؛ نقش super-admin هیچ امتیاز ضمنی ندارد.
 */
function has_full_system_access(): bool
{
    static $checkedUserId = null;
    static $cachedResult = false;

    $userId = (int)($_SESSION['user_id'] ?? 0);
    if ($userId <= 0 || $userId !== 1) {
        return false;
    }

    if ($checkedUserId === $userId) {
        return $cachedResult;
    }

    $checkedUserId = $userId;
    $cachedResult = (bool)fetch_one(
        "SELECT 1 AS allowed
         FROM user_permissions up
         INNER JOIN permissions p ON p.id = up.permission_id
         WHERE up.user_id = ?
           AND p.permissions_slug = 'full_system_access'
         LIMIT 1",
        [$userId]
    );

    return $cachedResult;
}

/** مجوزهای ویژه فقط از جدول user_permissions خوانده می‌شوند. */
function has_direct_user_permission(string $permissionSlug, ?int $userId = null): bool
{
    $userId = $userId ?? (int)($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        return false;
    }

    return (bool)fetch_one(
        "SELECT 1 AS allowed
         FROM user_permissions up
         INNER JOIN permissions p ON p.id = up.permission_id
         WHERE up.user_id = ? AND p.permissions_slug = ?
         LIMIT 1",
        [$userId, $permissionSlug]
    );
}

function can_access_branch($branch_id)
{
    if (has_full_system_access()) {
        return true;
    }

    $allowedBranches = $_SESSION['branches'] ?? [];
    if (!is_array($allowedBranches)) {
        return false;
    }

    return in_array((int)$branch_id, array_map('intval', $allowedBranches), true);
}

function refresh_permissions_if_needed()
{
    static $refreshedThisRequest = false;
    if ($refreshedThisRequest || empty($_SESSION['user_id'])) {
        return;
    }
    $refreshedThisRequest = true;

    $userId = (int)$_SESSION['user_id'];
    $roleId = (int)($_SESSION['role_id'] ?? 0);
    $dbVersion = 0;

    if ($roleId > 0) {
        $role = fetch_one("
            SELECT permissions_version
            FROM roles
            WHERE id = ?
            LIMIT 1
        ", [$roleId]);

        if ($role) {
            $dbVersion = (int)$role['permissions_version'];
        }
    }

    $permissions = fetch_all("
        SELECT p.permissions_slug
        FROM role_permissions rp
        INNER JOIN permissions p ON p.id = rp.permission_id
        WHERE rp.role_id = ?
          AND p.permissions_slug NOT IN ('create_super_admin', 'full_system_access')

        UNION

        SELECT p.permissions_slug
        FROM user_permissions up
        INNER JOIN permissions p ON p.id = up.permission_id
        WHERE up.user_id = ?
          AND p.permissions_slug NOT IN ('create_super_admin', 'full_system_access')
    ", [$roleId, $userId]);

    $_SESSION['permissions'] = array_values(array_unique(array_column($permissions, 'permissions_slug')));
    $_SESSION['permissions_version'] = $dbVersion;
    $_SESSION['permissions_refreshed_at'] = time();
}


function can($permission_slugs): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!is_array($permission_slugs)) {
        $permission_slugs = [$permission_slugs];
    }

    $permission_slugs = array_values(array_unique(array_filter(
        $permission_slugs,
        static fn($slug): bool => is_string($slug) && $slug !== ''
    )));
    if (!$permission_slugs) {
        return false;
    }

    // full_system_access فقط یک مجوز مستقیم و غیرقابل‌اعطا از رابط کاربری است.
    if (in_array('full_system_access', $permission_slugs, true)) {
        return has_full_system_access();
    }

    // این مجوز هرگز از نقش یا full_system_access ارث‌بری نمی‌شود.
    $requestsSpecialPermission = in_array('create_super_admin', $permission_slugs, true);
    $otherPermissions = array_values(array_diff($permission_slugs, ['create_super_admin']));

    if ($otherPermissions && has_full_system_access()) {
        return true;
    }

    if ($requestsSpecialPermission && has_direct_user_permission('create_super_admin')) {
        return true;
    }

    if (!$otherPermissions) {
        return false;
    }

    refresh_permissions_if_needed();

    if (empty($_SESSION['permissions']) || !is_array($_SESSION['permissions'])) {
        return false;
    }

    foreach ($otherPermissions as $permission) {
        if (in_array($permission, $_SESSION['permissions'], true)) {
            return true;
        }
    }

    return false;
}



/**
 * جلوگیری از ادامه اجرا در صورت عدم دسترسی
 * 
 * @param string $permissions
 */
function abort_if_cannot(string|array $permissions): void
{
    if (!can($permissions)) {
        // تنظیم کد وضعیت ۴۰۳ (Forbidden)
        http_response_code(403);

        // اگر فایل ویو برای خطا دارید نمایش دهید، در غیر این صورت یک پیام ساده
        echo "<div style='direction:rtl; font-family:tahoma; text-align:center; padding:50px;'>";
        echo "<h2>خطای دسترسی!</h2>";
        echo "<p>شما اجازه مشاهده این بخش را ندارید.</p>";
        echo "<a href='/dashboard'>بازگشت به داشبورد</a>";
        echo "</div>";
        exit;
    }
}
