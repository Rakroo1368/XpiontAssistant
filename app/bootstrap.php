<?php
// فقط در محیط توسعه
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
date_default_timezone_set('Asia/Tehran');

define('APP_INIT', true);
// صفحه‌ی خطا قبل از هر چیز ثبت می‌شود تا قطع دیتابیس یا خطای تنظیمات هم صفحه‌ی ۵۰۰ تمیز نشان دهد
require_once __DIR__ . '/helpers/errors.php';
register_error_handlers();
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/app/helpers/functions.php';
require_once BASE_PATH . '/app/helpers/jdf.php';
require_once BASE_PATH . '/app/helpers/csrf.php';
require_once BASE_PATH . '/app/views/auth/auth.php';
require_once BASE_PATH . '/app/sms/SmsFactory.php';
require_once BASE_PATH . '/app/services/LogService.php';
if (!empty($_SESSION['user_id'])) {
    refresh_permissions_if_needed();
}
if (empty($_SESSION['_csrf_token'])) {
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
}