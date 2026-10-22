<?php
// فایل config.php شما
if (!defined('APP_INIT')) {
    exit('No direct access');
}

/**
 * تنظیمات امنیتی Session
 */
if (session_status() === PHP_SESSION_NONE) {

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => !empty($_SERVER['HTTPS']),
        'samesite' => 'Lax'
    ]);

    session_start();
}

// // اتصال به دیتابیس
// $host = 'localhost';
// $db   = 'nmgzmatq_Maadiran_URLS';
// $user = 'root';
// $pass = '';
// $charset = 'utf8mb4';
/**
 * Load .env
 */
define('BASE_URL', '/');
define('BASE_PATH', rtrim($_SERVER['DOCUMENT_ROOT'], '/'));
$envFile = BASE_PATH . '/config/.env';
// var_dump($envFile);
// var_dump(file_exists($envFile));
// die();


if (file_exists($envFile)) {

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {

        if (str_starts_with(trim($line), '#')) {
            continue;
        }

        if (!str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);

        $_ENV[trim($key)] = trim($value);
    }
}
$host    = $_ENV['DB_HOST'] ?? 'localhost';
$db      = $_ENV['DB_NAME'] ?? '';
$user    = $_ENV['DB_USER'] ?? '';
$pass    = $_ENV['DB_PASS'] ?? '';
$charset = $_ENV['DB_CHARSET'] ?? 'utf8mb4';
// استفاده از یک متغیر static برای اطمینان از یک اتصال واحد
// اگر فایل config.php شما فقط یک اتصال ایجاد می کند، این روش ساده تر است
// اما اگر بخواهیم از اتصال مجدد جلوگیری کنیم، بهتر است از یک تابع یا متغیر static استفاده کنیم.
// برای سادگی، فرض می کنیم $mysqli فقط یک بار در این فایل تعریف می شود.
$isProduction = ($_ENV['APP_ENV'] ?? 'local') === 'production';
$isProduction = ($_ENV['APP_ENV'] ?? 'local') === 'production';

if ($isProduction) {

    ini_set('display_errors', 0);
    error_reporting(0);
} else {

    ini_set('display_errors', 1);
    error_reporting(E_ALL);
}

/**
 * ثبت خطاها در فایل
 */
ini_set('log_errors', 1);
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');

$mysqli = new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_errno) {
    // در محیط واقعی، بهتر است خطا را لاگ کنید و پیام عمومی بدهید
    error_log("Database Connection Error: " . $mysqli->connect_error);
    die("خطای اتصال به دیتابیس. لطفاً بعداً دوباره تلاش کنید.");
}

// تعیین charset
if (!$mysqli->set_charset($charset)) {
    error_log("Error setting charset: " . $mysqli->error);
}

function db_stmt($query, $params = [])
{
    global $mysqli;

    $stmt = $mysqli->prepare($query);

    if (!$stmt) {
        error_log("Prepare failed: " . $mysqli->error);
        return false;
    }

    if (!empty($params)) {

        $types = '';
        $refs  = [];

        foreach ($params as $k => $param) {

            if (is_int($param)) $types .= 'i';
            elseif (is_float($param)) $types .= 'd';
            else $types .= 's';

            $refs[] = &$params[$k];
        }

        array_unshift($refs, $types);

        if (!call_user_func_array([$stmt, 'bind_param'], $refs)) {
            error_log("Bind param failed: " . $stmt->error);
            return false;
        }
    }

    return $stmt;
}



function execute_query($query, $params = [], $return_last_id = false)
{

    global $mysqli;

    $stmt = db_stmt($query, $params);

    if (!$stmt) {
        return ['success' => false];
    }

    if (!$stmt->execute()) {
        error_log("Execute failed: " . $stmt->error);
        return ['success' => false];
    }

    $result = [
        'success' => true,
        'affected_rows' => $stmt->affected_rows
    ];

    if ($return_last_id) {
        $result['last_id'] = $mysqli->insert_id;
    }

    $stmt->close();

    return $result;
}


function fetch_all($query, $params = [])
{

    $stmt = db_stmt($query, $params);

    if (!$stmt) return [];

    if (!$stmt->execute()) {
        error_log("Execute failed: " . $stmt->error);
        return [];
    }

    $result = $stmt->get_result();

    $rows = $result->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    return $rows;
}


function fetch_one($query, $params = [])
{

    $rows = fetch_all($query, $params);

    return $rows[0] ?? null;
}



// تابع کمکی برای پاکسازی ورودی ها
function sanitize_input($data, $db_connection = null)
{ // $db_connection اختیاری است
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8'); // استفاده از ENT_QUOTES و UTF-8 برای امنیت بیشتر

    // اگر اتصال دیتابیس موجود باشد، می توان از real_escape_string استفاده کرد
    // اما بهترین روش همچنان Prepared Statements است
    // if ($db_connection && is_object($db_connection) && method_exists($db_connection, 'real_escape_string')) {
    //    return $db_connection->real_escape_string($data);
    // }
    return $data;
}

function normalizeForCompare($value)
{
    // اگه عددی است، به int یا float تبدیل کن
    if (is_numeric($value)) {
        // اگه رشته عدد اعشاری داره، float کن، وگرنه int
        return strpos((string)$value, '.') !== false ? (float)$value : (int)$value;
    }
    // سایر مقادیر رو به صورت trim‌شده و رشته‌ای برگردون
    if (is_string($value)) {
        return trim($value);
    }
    return $value ?? null;
}

function addLog(
    $userId,
    $action,
    $description = "",
    $oldData = null,
    $newData = null,
    $status = "success",
    $section = null,
    $sectionId = null
) {
    // -------------------------------------
    // آماده‌سازی داده‌ها
    // -------------------------------------
    $ip      = $_SERVER['REMOTE_ADDR'] ?? null;
    $browser = $_SERVER['HTTP_USER_AGENT'] ?? null;

    $changedFields = null;
    $oldDataForLog  = $oldData;
    $newDataForLog   = $newData;

    // -------------------------------------
    // اگر هر دو آرایه باشند، فقط فیلدهای newData بررسی شوند
    // -------------------------------------
    if (is_array($oldData) && is_array($newData)) {
        $changedFields = [];

        // فقط کلیدهایی که در newData هستند برای مقایسه مهم‌اند
        // oldData ممکن است کلیدهای بیشتری داشته باشد که نادیده گرفته می‌شوند
        $oldDataForLog = array_intersect_key($oldData, $newData);

        foreach ($newData as $field => $newValue) {
            $fieldExists = array_key_exists($field, $oldData);

            $oldValue = $fieldExists ? $oldData[$field] : null;

            $normOld = normalizeForCompare($oldValue);
            $normNew = normalizeForCompare($newValue);

            // اگر فیلد در oldData نبود یا مقدارش فرق داشت، تغییر محسوب شود
            if (!$fieldExists || $normOld !== $normNew) {
                $changedFields[$field] = [
                    'old' => $oldValue,
                    'new' => $newValue
                ];
            }
        }

        // اگر هیچ تغییری نبود، لاگ ثبت نشود
        if (empty($changedFields)) {
            return [
                'success' => true,
                'message' => 'No changes detected. Log skipped.'
            ];
        }

        // برای ذخیره‌سازی فقط تغییرات واقعی را new_data بگذار
        $newDataForLog = $changedFields;
    }

    // -------------------------------------
    // تبدیل به JSON
    // -------------------------------------
    $jsonOld = is_array($oldDataForLog)
        ? json_encode($oldDataForLog, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        : $oldDataForLog;

    $jsonNew = is_array($newDataForLog)
        ? json_encode($newDataForLog, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        : $newDataForLog;

    // اگر json_encode خطا داد، لاگ نزن
    if ($jsonOld === false) {
        $jsonOld = null;
    }

    if ($jsonNew === false) {
        $jsonNew = null;
    }

    // -------------------------------------
    // درج در جدول logs
    // -------------------------------------
    $query = "
        INSERT INTO logs
        (
            user_id,
            action,
            description,
            old_data,
            new_data,
            ip_address,
            browser_info,
            section,
            section_id,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $params = [
        $userId,
        $action,
        $description,
        $jsonOld,
        $jsonNew,
        $ip,
        $browser,
        $section,
        $sectionId,
        $status
    ];

    return execute_query($query, $params, true);
}
