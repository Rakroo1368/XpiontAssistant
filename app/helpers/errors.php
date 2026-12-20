<?php

/**
 * صفحه‌های خطا (400/401/403/404/405/419/429/500/502/503) و گرفتن خطاهای PHP.
 *
 * - render_error_page(404)   : نمایش صفحه‌ی خطا (برای درخواست‌های Ajax، JSON برمی‌گرداند)
 * - register_error_handlers(): استثناهای کنترل‌نشده و خطاهای fatal را به صفحه‌ی ۵۰۰ تبدیل می‌کند
 */

function error_page_catalog(): array
{
    return [
        400 => ['title' => 'درخواست نامعتبر', 'message' => 'اطلاعات ارسال‌شده کامل یا معتبر نیست. صفحه را دوباره باز کنید و تلاش کنید.', 'tone' => 'warn', 'icon' => 'doc'],
        401 => ['title' => 'ورود به سیستم لازم است', 'message' => 'نشست شما به پایان رسیده یا هنوز وارد حساب کاربری خود نشده‌اید. برای ادامه وارد شوید.', 'tone' => 'brand', 'icon' => 'key'],
        403 => ['title' => 'دسترسی ندارید', 'message' => 'شما اجازه‌ی مشاهده‌ی این بخش را ندارید. اگر فکر می‌کنید باید دسترسی داشته باشید، با مدیر سیستم تماس بگیرید.', 'tone' => 'brand', 'icon' => 'lock'],
        404 => ['title' => 'صفحه پیدا نشد', 'message' => 'آدرسی که وارد کرده‌اید وجود ندارد یا جابه‌جا شده است.', 'tone' => 'brand', 'icon' => 'search'],
        405 => ['title' => 'روش درخواست مجاز نیست', 'message' => 'این آدرس با روشی که استفاده شده قابل دسترسی نیست. از داخل خود سیستم دوباره تلاش کنید.', 'tone' => 'warn', 'icon' => 'doc'],
        419 => ['title' => 'اعتبار صفحه تمام شده', 'message' => 'برای حفظ امنیت، اعتبار این صفحه به پایان رسیده است. صفحه را تازه‌سازی کنید و دوباره تلاش کنید.', 'tone' => 'warn', 'icon' => 'clock'],
        429 => ['title' => 'درخواست‌های زیاد', 'message' => 'در مدت کوتاهی درخواست‌های زیادی ارسال شده است. کمی صبر کنید و دوباره تلاش کنید.', 'tone' => 'warn', 'icon' => 'clock'],
        500 => ['title' => 'خطای داخلی سرور', 'message' => 'در پردازش درخواست شما مشکلی پیش آمد. این خطا ثبت شد و بررسی می‌شود؛ لطفاً کمی بعد دوباره تلاش کنید.', 'tone' => 'danger', 'icon' => 'alert'],
        502 => ['title' => 'سرویس پاسخ نمی‌دهد', 'message' => 'ارتباط با سرور برقرار نشد. چند لحظه بعد دوباره تلاش کنید.', 'tone' => 'danger', 'icon' => 'alert'],
        503 => ['title' => 'سرویس موقتاً در دسترس نیست', 'message' => 'سیستم در حال به‌روزرسانی یا پرترافیک است. چند دقیقه بعد دوباره امتحان کنید.', 'tone' => 'warn', 'icon' => 'tool'],
    ];
}

/** درخواست‌های Ajax/API به‌جای صفحه‌ی HTML، پاسخ JSON می‌گیرند. */
function error_request_wants_json(): bool
{
    $xhr = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
    $path = strtolower((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH));

    return $xhr
        || strpos($accept, 'application/json') !== false
        || strpos($path, 'ajax') !== false
        || strpos($path, '/api/') !== false
        || substr($path, -5) === '/data';
}

/** جزئیات فنی فقط وقتی APP_ENV صراحتاً local/development باشد نشان داده می‌شود (پیش‌فرض امن: نمایش نمی‌دهد). */
function error_debug_enabled(): bool
{
    return in_array(strtolower((string)($_ENV['APP_ENV'] ?? 'production')), ['local', 'development', 'dev'], true);
}

function render_error_page(int $code = 500, ?string $message = null, array $options = []): void
{
    static $rendering = false;

    $catalog = error_page_catalog();
    if (!isset($catalog[$code])) {
        $code = 500;
    }
    $page = $catalog[$code];
    $message = ($message !== null && $message !== '') ? $message : $page['message'];

    if (!headers_sent()) {
        http_response_code($code);
    }

    if ($rendering) { // جلوگیری از حلقه اگر خود صفحه‌ی خطا خطا بدهد
        echo $code . ' - ' . $page['title'];
        exit;
    }
    $rendering = true;

    while (ob_get_level() > 0) {
        @ob_end_clean();
    }

    if (error_request_wants_json()) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode(array_filter([
            'success' => false,
            'code' => $code,
            'message' => $message,
            'incident' => $options['incident'] ?? null,
            'redirect' => $code === 401 ? '/login' : null,
        ], static fn($value): bool => $value !== null), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
    }

    $baseUrl = defined('BASE_URL') ? BASE_URL : '/';
    $isLoggedIn = !empty($_SESSION['user_id']);
    $incident = $options['incident'] ?? null;
    $debug = $options['debug'] ?? null;
    $errorCode = $code;
    $errorTitle = $page['title'];
    $errorMessage = $message;
    $errorTone = $page['tone'];
    $errorIcon = $page['icon'];

    require __DIR__ . '/../views/errors/error.php';
    exit;
}

function register_error_handlers(): void
{
    set_exception_handler(static function (Throwable $e): void {
        $incident = strtoupper(bin2hex(random_bytes(4)));
        error_log('[incident ' . $incident . '] Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        render_error_page(500, null, [
            'incident' => $incident,
            'debug' => error_debug_enabled() ? get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() : null,
        ]);
    });

    register_shutdown_function(static function (): void {
        $error = error_get_last();
        $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR];
        if (!$error || !in_array($error['type'], $fatal, true) || headers_sent()) {
            return;
        }

        $incident = strtoupper(bin2hex(random_bytes(4)));
        error_log('[incident ' . $incident . '] Fatal: ' . $error['message'] . ' @ ' . $error['file'] . ':' . $error['line']);
        render_error_page(500, null, [
            'incident' => $incident,
            'debug' => error_debug_enabled() ? $error['message'] . "\n" . $error['file'] . ':' . $error['line'] : null,
        ]);
    });
}
