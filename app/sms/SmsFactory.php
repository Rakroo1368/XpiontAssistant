<?php
// فایل: C:\xampp\htdocs\app\sms\SmsFactory.php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
// ۱. اول اینترفیس لود شود
require_once __DIR__ . '/SmsProviderInterface.php';

// ۲. حالا کلاس‌ها لود شوند
require_once __DIR__ . '/mediana.php';
require_once __DIR__ . '/Negar.php';
// require_once __DIR__ . '/MeliPayamak.php';

class SmsFactory
{
    /**
     * ساخت آبجکت پنل فعال
     */
    public static function create(?int $accountId = null): SmsProviderInterface
    {
        $config = self::get_active_panel($accountId);

        if (!$config) {
            throw new Exception("هیچ پنل پیامکی فعالی در دیتابیس یافت نشد.");
        }

        switch (strtolower($config['class_name'])) {

            case 'mediana':
                return new Mediana(
                    $config['api_key'],
                    $config['originator']
                );

            case 'negar':
                return new Negar(
                    $config['username'],
                    $config['password'],
                    $config['originator']
                );

            default:
                throw new Exception(
                    "کلاس تعریف شده برای این پنل یافت نشد: " . $config['class_name']
                );
        }
    }

    /**
     * گرفتن اطلاعات پنل فعال از دیتابیس
     */
    public static function get_active_panel($accountId): ?array
    {



        $panelRow = fetch_one("
SELECT

    p.id,
    p.setting,
    p.panel_name,
    p.class_name,

    a.id AS account_id,
    a.username,
    a.password,
    a.api_key,

    n.number
FROM sms_panel_accounts a
INNER JOIN sms_panels p
ON p.id=a.panel_id
INNER JOIN sms_numbers n
ON n.panel_id=p.id
WHERE
a.id=?
AND p.is_active=1
AND n.is_active=1

LIMIT 1
        ", [$accountId]);

        if (!$panelRow) {
            return null;
        }

        return [
            "setting"    => $panelRow["setting"],
            "panel_name" => $panelRow["panel_name"],
            "id"         => (int)$panelRow["id"],
            "account_id" => (int)$panelRow["account_id"],
            "username"   => $panelRow["username"],
            "password"   => $panelRow["password"],
            "api_key"    => $panelRow["api_key"],
            "originator" => $panelRow["number"],
            "class_name" => strtolower($panelRow["class_name"]),
        ];
    }
}
function sms_segments(string $text): int
{
    $len = mb_strlen($text);

    if ($len <= 70) return 1;

    return (int) ceil($len / 67);
}

/**
 * ارسال پیامک با قالب
 */

function sendSmsByTemplate(
    int $receiverId,
    int $templateId,
    int $smsAccountId,
    string $source = 'customers',
    $branchOverrideId = null
) {
    $messageRowId = null;
    $userId = 0;

    try {
        if ($source === 'orders') {
            $data = buildOrderSmsTemplateVariables($receiverId);
        } else {
            $data = buildSmsTemplateVariables($receiverId, $source === 'contact-bank' ? (int)$branchOverrideId : null);
        }

        if (!$data) {
            return [
                'status' => false,
                'error' => 'Customer not found'
            ];
        }

        $blocked = fetch_one(
            "SELECT 1 FROM customers_tb WHERE id = ? AND comm_status <> 'allowed'",
            [$source === 'orders'
                ? (int) (fetch_one('SELECT customer_id FROM orders_tb WHERE id = ?', [$receiverId])['customer_id'] ?? 0)
                : $receiverId]
        );
        if ($blocked) {
            return [
                'status' => false,
                'error' => 'این مخاطب عدم تمایل دارد یا شماره او غیرفعال است.'
            ];
        }

        if (empty($data['PhoneNumber'])) {
            return [
                'status' => false,
                'error' => 'Phone number not found'
            ];
        }

        $user_info = current_user();
        $userId = (int)($user_info['id'] ?? 0);

        $customerId = null;
        $orderId = null;

        if ($source === 'orders') {
            $orderId = $receiverId;

            $customerId = $data['customer_id']
                ?? $data['CustomerId']
                ?? $data['customerId']
                ?? null;
        } else {
            $customerId = $receiverId;
        }

        // خواندن قالب پیامک
        $row = fetch_one(
            "SELECT template_text
             FROM sms_templates
             WHERE id = ? AND is_active = 1",
            [$templateId]
        );

        if (!$row) {
            return [
                'status' => false,
                'error' => 'الگوی پیامک یافت نشد'
            ];
        }

        $template = parse_sms_template(
            $row['template_text'],
            $data
        );

        $segments = sms_segments($template);

        // دریافت پنل و سرویس ارسال
        $panelInfo = SmsFactory::get_active_panel($smsAccountId);
        $sms = SmsFactory::create($smsAccountId);

        // ثبت اولیه پیامک
        $inSql = "INSERT INTO sms_messages
        (
            sender_user_id,
            receiver_number,
            panel_id,
            sms_account_id,
            template_id,
            message_text,
            status,
            segments,
            sender_ip,
            created_at,
            customer_id,
            order_id
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?)";

        $inParams = [
            $userId,
            $data['PhoneNumber'],
            $panelInfo['id'] ?? 0,
            $smsAccountId,
            $templateId,
            $template,
            'pending',
            $segments,
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            $customerId,
            $orderId
        ];

        $insertResult = execute_query(
            $inSql,
            $inParams,
            true
        );

        $messageRowId = (int)(
            is_array($insertResult)
            ? ($insertResult['last_id'] ?? 0)
            : $insertResult
        );

        if ($messageRowId <= 0) {
            $messageRowId = null;
            throw new RuntimeException('خطا در ثبت پیامک');
        }

        // ارسال پیامک
        $result = $sms->sendOneToMany(
            [$data['PhoneNumber']],
            $template
        );

        $logData = [
            'source' => $source,
            'receiver_id' => $receiverId,
            'customer_id' => $customerId,
            'order_id' => $orderId,
            'phone' => $data['PhoneNumber'],
            'template_id' => $templateId,
            'message_id' => $messageRowId
        ];

        // ارسال موفق
        if (
            $result &&
            isset($result['success']) &&
            $result['success'] == 1
        ) {
            $providerId = $result['sms_ids'][0] ?? null;

            update_sms_message_status(
                $messageRowId,
                'sent',
                $result,
                $result['credit'] ?? null,
                $providerId
            );

            $logData['provider_id'] = $providerId;

            LogService::event(
                'sms_sent',
                'sms',
                $messageRowId,
                'ارسال پیامک با موفقیت انجام شد',
                $logData,
                'success',
                $userId > 0 ? $userId : null
            );

            return [
                'status' => true,
                'message_id' => $messageRowId,
                'customer_id' => $customerId,
                'order_id' => $orderId
            ];
        }

        // ارسال ناموفق
        $errorCode = $result['message']
            ?? $result['code']
            ?? 'GATEWAY_ERROR';

        update_sms_message_status(
            $messageRowId,
            'failed',
            $result,
            null,
            null,
            null,
            $errorCode
        );

        $logData['error'] = $errorCode;

        LogService::event(
            'sms_failed',
            'sms',
            $messageRowId,
            'خطا در ارسال پیامک',
            $logData,
            'failed',
            $userId > 0 ? $userId : null
        );

        return [
            'status' => false,
            'error' => $errorCode,
            'message_id' => $messageRowId,
            'customer_id' => $customerId,
            'order_id' => $orderId
        ];
    } catch (Throwable $e) {

        // ثبت وضعیت ناموفق، فقط در صورت وجود شناسه معتبر
        if ($messageRowId !== null && $messageRowId > 0) {
            try {
                update_sms_message_status(
                    $messageRowId,
                    'failed',
                    ['exception' => $e->getMessage()],
                    null,
                    null,
                    null,
                    (string)$e->getCode()
                );
            } catch (Throwable $updateError) {
                error_log(
                    'SMS status update error: ' .
                        $updateError->getMessage()
                );
            }

            // ثبت Exception از طریق LogService
            try {
                LogService::exception(
                    'sms_exception',
                    'sms',
                    $messageRowId,
                    $e,
                    [
                        'source' => $source,
                        'receiver_id' => $receiverId,
                        'template_id' => $templateId,
                        'message_id' => $messageRowId
                    ]
                );
            } catch (Throwable $logError) {
                error_log(
                    'SMS exception logging error: ' .
                        $logError->getMessage()
                );
            }
        } else {
            // پیش از ایجاد رکورد پیامک، شناسه‌ای برای ثبت لاگ
            // مرتبط با sms_messages وجود ندارد.
            error_log(
                'SMS exception before message creation: ' .
                    $e->getMessage() .
                    ' | File: ' . $e->getFile() .
                    ' | Line: ' . $e->getLine()
            );
        }

        return [
            'status' => false,
            'error' => $e->getMessage(),
            'message_id' => $messageRowId
        ];
    }
}





function update_sms_message_status(
    int $message_id,
    string $status,
    array $api_response = null,
    $cost = null,
    $provider_sms_id = null,
    $delivery_datetime = null,
    $error_code = null,
    $operator_name = null
) {
    $fields = ["status = ?", "send_datetime = NOW()"];
    $params = [$status];


    if ($api_response !== null) {
        $fields[] = "api_response = ?";
        $params[] = json_encode($api_response, JSON_UNESCAPED_UNICODE);
    }

    if ($cost !== null) {
        $fields[] = "cost = ?";
        $params[] = $cost;
    }

    if ($provider_sms_id !== null) {
        $fields[] = "provider_sms_id = ?";
        $params[] = $provider_sms_id;
    }

    if ($delivery_datetime !== null) {
        $fields[] = "delivery_datetime = ?";
        $params[] = $delivery_datetime;
    }

    if ($error_code !== null) {
        $fields[] = "error_code = ?";
        $params[] = $error_code;
    }

    if ($operator_name !== null) {
        $fields[] = "operator_name = ?";
        $params[] = $operator_name;
    }

    $params[] = $message_id;

    $sql = "UPDATE sms_messages SET " . implode(", ", $fields) . " WHERE id = ?";
    return execute_query($sql, $params);
}

/**
 * استخراج اطلاعات مشتری برای قالب پیامک
 */
/**
 * Variables like {{eitaa}} / {{telegram}} built from the branch's active social links.
 */
function smsBranchSocialVariables(int $branchId): array
{
    $data = [];
    $socials = fetch_all(
        "SELECT sp.name_en, sp.name_fa, sl.short_code
         FROM branch_socials bs
         INNER JOIN social_links sl ON bs.social_link_id = sl.id
         INNER JOIN social_platforms sp ON sl.platform_id = sp.id
         WHERE bs.branch_id = ? AND sl.is_active = 1 AND sp.is_active = 1
         ORDER BY sp.id ASC",
        [$branchId]
    );
    foreach ($socials as $social) {
        $key = strtolower(trim($social['name_en'] ?? ''));
        $shortCode = strtolower(trim($social['short_code'] ?? ''));
        $nameFa = trim($social['name_fa'] ?? '');
        // Incomplete data: do not create the variable.
        if ($key === '' || $shortCode === '' || $nameFa === '') {
            continue;
        }
        // e.g. "ایتا : mdcs.ir/sms/ABC123" replaces {{eitaa}} directly.
        $data[$key] = $nameFa . ' : mdcs.ir/sms/' . rawurlencode($shortCode);
    }
    return $data;
}

/**
 * Template variables for a caller who is NOT in customers_tb: only branch data is available.
 */
function buildBranchSmsTemplateVariables(int $branchId, string $phone): array|false
{
    $branch = fetch_one(
        "SELECT b.id, b.branch_number, b.branch_name, b.address, b.location, b.Full_Name,
                r.name AS region_name, b.region_id
         FROM branches b LEFT JOIN regions r ON r.id = b.region_id
         WHERE b.id = ? LIMIT 1",
        [$branchId]
    );
    if (!$branch) return false;
    $data = [
        'Name'           => 'مشتری گرامی',
        'PhoneNumber'    => $phone,
        'Gender'         => '',
        'BranchNumber'   => $branch['branch_number'] ?? '',
        'branch_id'      => $branch['id'],
        'BranchName'     => $branch['branch_name'] ?? '',
        'Address'        => $branch['address'] ?? '',
        'BranchFullName' => $branch['Full_Name'] ?? '',
        'region_id'      => $branch['region_id'] ?? '',
        'RegionName'     => $branch['region_name'] ?? '',
        'state_id'       => $branch['region_id'] ?? '',
        'StateName'      => $branch['region_name'] ?? '',
    ];
    if (trim((string)($branch['location'] ?? '')) !== '') {
        $data['Location'] = 'مکان : mdcs.ir/loc/' . (int)$branch['id'];
    }
    return array_merge($data, smsBranchSocialVariables((int)$branch['id']));
}

function buildSmsTemplateVariables($customerId, $branchOverrideId = null)
{
    $sql = "
        SELECT 
            c.id AS customer_id,
            c.customer_name,
            c.customer_phone_number,
            c.gender,
            c.age_group,
            c.contract_id,
            COALESCE(NULLIF(?, 0), c.customer_branch_id) AS customer_branch_id,
            c.region_id,
            COALESCE(c.organization_name_snapshot, ct.organization_name) AS organization_name,
            r.name AS region_name,
            b.id AS branch_id,
            branch_number,
            b.branch_name,
            b.address,
            b.location,
            b.Full_Name
        FROM customers_tb c
        LEFT JOIN contracts ct ON c.contract_id = ct.id
        LEFT JOIN regions r ON c.region_id = r.id
        LEFT JOIN branches b ON b.id = COALESCE(NULLIF(?, 0), c.customer_branch_id)
        WHERE c.id = ?
        LIMIT 1
    ";

    $customer = fetch_one($sql, [$branchOverrideId, $branchOverrideId, $customerId]);
    if (!$customer) return false;

    $data = [
        'customer_id'        => $customer['customer_id'] ?? '',
        'Name'               => $customer['customer_name'] ?? '',
        'PhoneNumber'        => $customer['customer_phone_number'] ?? '',
        'Gender'             => $customer['gender'] ?? '',
        'AgeGroup'           => $customer['age_group'] ?? '',
        'BranchNumber'       => $customer['branch_number'] ?? '',
        'OrganizationName'   => $customer['organization_name'] ?? '',
        'customer_branch_id' => $customer['customer_branch_id'] ?? '',
        'branch_id'          => $customer['branch_id'] ?? '',
        'BranchName'         => $customer['branch_name'] ?? '',
        'Address'            => $customer['address'] ?? '',
        'BranchFullName'     => $customer['Full_Name'] ?? '',
        'region_id'          => $customer['region_id'] ?? '',
        'RegionName'         => $customer['region_name'] ?? '',
        // نام‌های قدیمی برای سازگاری با قالب‌های موجود
        'state_id'           => $customer['region_id'] ?? '',
        'StateName'          => $customer['region_name'] ?? '',
    ];
    /*
|--------------------------------------------------------------------------
| لینک موقعیت شعبه
|--------------------------------------------------------------------------
|
| اگر شعبه مختصات داشته باشد:
|
| مکان : https://mdcs.ir/loc/12
|
| در غیر این صورت متغیر Location اصلاً ساخته نمی‌شود.
|
*/

    $branchId  = (int)($customer['branch_id'] ?? 0);
    $location  = trim((string)($customer['location'] ?? ''));

    if ($branchId > 0 && $location !== '') {

        $data['Location'] = 'مکان : mdcs.ir/loc/' . $branchId;
    }
    if (!empty($customer['branch_id'])) {
        $data = array_merge($data, smsBranchSocialVariables((int)$customer['branch_id']));
    }

    return $data;
}

function buildOrderSmsTemplateVariables(int $orderId)
{
    $sql = "
    SELECT

        o.id AS order_id,
        o.customer_id,
        o.category_id,
        o.product_search_text AS ProductName,
        o.order_description,
        o.created_at,

        c.category_name

    FROM orders_tb o

    LEFT JOIN categories c
        ON o.category_id = c.id

    WHERE o.id = ?

    LIMIT 1
    ";


    $order = fetch_one(
        $sql,
        [$orderId]
    );


    if (!$order) {
        return false;
    }



    // اطلاعات مشتری
    $customerData =
        buildSmsTemplateVariables(
            $order['customer_id']
        );


    if (!$customerData) {
        return false;
    }



    /*
        اطلاعات سفارش
        محصول = متن درخواست مشتری
    */

    $orderData = [

        'OrderId' =>
        $order['order_id'] ?? '',


        'ProductName' =>
        $order['ProductName'] ?? '',


        'ProductDescription' =>
        '',


        'CategoryName' =>
        $order['category_name'] ?? '',


        'OrderDescription' =>
        $order['order_description'] ?? '',


        'OrderDate' =>
        $order['created_at'] ?? '',

    ];



    return array_merge(
        $customerData,
        $orderData
    );
}

function parse_sms_template(string $text, array $data): string
{
    /*
     * متغیرهایی که مقدار دارند
     */
    foreach ($data as $key => $value) {

        $value = trim((string) $value);

        $placeholder = '{{' . $key . '}}';

        $text = str_replace(
            $placeholder,
            $value,
            $text
        );
    }

    /*
     * متغیرهای ناشناخته یا خالی را حذف کن.
     *
     * اگر یک خط فقط شامل متغیر باشد،
     * کل خط حذف می‌شود.
     *
     * مثال:
     *
     * {{eitaa}}
     *
     * تبدیل می‌شود به:
     *
     * ''
     */
    $text = preg_replace(
        '/^[ \t]*{{[^{}\r\n]+}}[ \t]*\r?\n?/m',
        '',
        $text
    );

    /*
     * هر متغیر باقی‌مانده که وسط متن باشد حذف شود.
     */
    $text = preg_replace(
        '/{{[^{}]+}}/',
        '',
        $text
    );

    /*
     * چند خط خالی پشت سر هم را به یک خط خالی تبدیل کن.
     */
    $text = preg_replace(
        "/(\r?\n){3,}/",
        "\n\n",
        $text
    );

    return trim($text);
}

function getSmsPanelCredit(?int $smsAccountId = null): array
{
    try {

        $panelInfo =
            SmsFactory::get_active_panel($smsAccountId);

        if (!$panelInfo) {

            return [

                'success' => false,

                'message' => 'اکانت پیامکی یافت نشد'

            ];
        }

        $sms =
            SmsFactory::create($smsAccountId);

        $creditResult =
            $sms->getCredit();

        $creditResult['panel_id']
            = $panelInfo['id'];

        $creditResult['sms_account_id']
            = $panelInfo['account_id'];

        return $creditResult;
    } catch (Exception $e) {

        return [

            'success' => false,

            'message' => $e->getMessage()

        ];
    }
}
/* ======================================================================
 *  استعلام وضعیت تحویل پیامک‌ها
 * ====================================================================== */

/**
 * ثبت وضعیت نهایی تحویل.
 * send_datetime و api_response (پاسخ ارسال) دست‌نخورده می‌مانند.
 * شرط status='sent' جلوی بازنویسی وضعیت نهایی را می‌گیرد.
 */
/* ======================================================================
 *  استعلام وضعیت تحویل پیامک‌ها (با لاگ مرحله‌به‌مرحله)
 * ====================================================================== */

const SMS_STATUS_VALUES = ['pending', 'sent', 'delivered', 'failed', 'expired', 'blacklist', 'not_found'];
/**
 * لاگر: هم در فایل app/sms/logs/sms_status_YYYY-MM-DD.log می‌نویسد
 * و هم خطوط را در حافظه نگه می‌دارد (برای نمایش در صفحه‌ی تست)
 */
class SmsStatusLog
{
    private static array $lines = [];

    public static function reset(): void
    {
        self::$lines = [];
    }

    public static function lines(): array
    {
        return self::$lines;
    }

    public static function write(string $level, string $message, ?int $rowId = null): void
    {
        $line = sprintf(
            '[%s] [%-5s]%s %s',
            date('Y-m-d H:i:s'),
            $level,
            $rowId !== null ? " [#{$rowId}]" : '',
            $message
        );

        self::$lines[] = $line;

        $dir = __DIR__ . '/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . '/sms_status_' . date('Y-m-d') . '.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}

function sms_mask_number(?string $n): string
{
    $n   = (string)$n;
    $len = strlen($n);
    return $len <= 7 ? $n : substr($n, 0, 4) . str_repeat('*', $len - 7) . substr($n, -3);
}

function sms_short($v, int $max = 300): string
{
    $v = is_string($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE);
    $v = (string)$v;
    return mb_strlen($v) > $max ? mb_substr($v, 0, $max) . '…' : $v;
}

/**
 * ثبت وضعیت نهایی تحویل (delivered / failed / blacklist)
 * send_datetime و api_response دست‌نخورده می‌مانند.
 */
function update_sms_delivery_status(int $messageId, string $status, ?array $item = null)
{
    $errorCode = in_array($status, ['failed', 'blacklist'], true)
        ? (string)($item['code'] ?? '')
        : null;

    return execute_query(
        "UPDATE sms_messages
         SET status = ?,
             delivery_datetime = IF(? = 'delivered', NOW(), delivery_datetime),
             error_code = COALESCE(?, error_code)
         WHERE id = ? AND status IN ('pending', 'sent')",
        [$status, $status, $errorCode, $messageId]
    );
}

/**
 * تغییر وضعیت ردیفی که شرایط استعلام ندارد
 */
function update_sms_status_unqualified(int $messageId, string $newStatus, string $errorCode)
{
    if (!in_array($newStatus, SMS_STATUS_VALUES, true)) {
        throw new InvalidArgumentException("وضعیت نامعتبر: {$newStatus}");
    }

    return execute_query(
        "UPDATE sms_messages
         SET status = ?, error_code = ?
         WHERE id = ? AND status IN ('pending', 'sent')",
        [$newStatus, mb_substr($errorCode, 0, 100), $messageId]
    );
}

/**
 * ردیف‌های pending و sent به‌همراه اطلاعات اکانت (LEFT JOIN تا ردیف‌های بدون اکانت هم دیده شوند)
 */
function sms_status_select_sql(bool $onlyDue = false): string
{
    return "
        SELECT m.id, m.status, m.panel_id, m.sms_account_id, m.provider_sms_id,
               m.receiver_number, m.status_check_count,
               TIMESTAMPDIFF(SECOND, COALESCE(m.send_datetime, m.created_at), NOW()) AS age_seconds,
               a.id AS account_id,
               a.is_active AS account_active
        FROM sms_messages m
        LEFT JOIN sms_panel_accounts a ON a.id = m.sms_account_id
        WHERE m.status IN ('pending', 'sent')"
        . ($onlyDue ? " AND (m.next_status_check_at IS NULL OR m.next_status_check_at <= NOW())" : "");
}

/**
 * تشخیص اینکه با هر ردیف چه کار کنیم:
 *  inquire = استعلام از پنل | mark = تغییر وضعیت بدون استعلام | skip = فعلاً هیچ‌کاری
 */
function sms_classify_row(array $row, int $minAgeSeconds, int $pendingStaleMinutes): array
{
    $status = $row['status'];
    $age    = (int)$row['age_seconds'];
    $hasId  = trim((string)($row['provider_sms_id'] ?? '')) !== '';

    if (!$hasId) {
        if ($status === 'pending') {
            if ($age < $pendingStaleMinutes * 60) {
                return ['action' => 'skip', 'reason' => "pending بدون شناسه، هنوز در بازه‌ی انتظار ({$age}s < " . ($pendingStaleMinutes * 60) . "s)"];
            }
            return [
                'action' => 'mark',
                'status' => 'failed',
                'code' => 'STALE_PENDING',
                'reason' => "pending بدون provider_sms_id و گذشته از {$pendingStaleMinutes} دقیقه"
            ];
        }
        return [
            'action' => 'mark',
            'status' => 'expired',
            'code' => 'NO_PROVIDER_ID',
            'reason' => 'provider_sms_id ندارد؛ امکان استعلام نیست'
        ];
    }

    if (empty($row['account_id'])) {
        return [
            'action' => 'mark',
            'status' => 'expired',
            'code' => 'NO_ACCOUNT',
            'reason' => 'sms_account_id خالی است یا اکانت حذف شده'
        ];
    }

    if (!(int)$row['account_active']) {
        return [
            'action' => 'mark',
            'status' => 'expired',
            'code' => 'ACCOUNT_INACTIVE',
            'reason' => "اکانت {$row['account_id']} غیرفعال است"
        ];
    }

    if ($age < $minAgeSeconds) {
        return ['action' => 'skip', 'reason' => "هنوز زود است ({$age}s < {$minAgeSeconds}s)"];
    }

    return ['action' => 'inquire', 'reason' => 'شرایط استعلام کامل است'];
}

function sms_mark_row(array $row, string $newStatus, string $code, string $reason, array &$summary): void
{
    $id = (int)$row['id'];
    update_sms_status_unqualified($id, $newStatus, $code);

    SmsStatusLog::write(
        'WARN',
        "تغییر وضعیت: {$row['status']} → {$newStatus} | کد={$code} | دلیل: {$reason}",
        $id
    );
    $summary['marked_' . $newStatus]++;
}

/**
 * هسته: دسته‌بندی ردیف‌ها، استعلام از پنل هر اکانت، ثبت نتیجه (همراه لاگ هر مرحله)
 *
 * $opts: minAge, expireH, hardExpireH, pendingStaleMin
 */
function sms_process_rows(array $rows, array $opts): array
{
    $summary = [
        'total'            => 0,
        'skipped'          => 0,
        'inquired'         => 0,
        'delivered'        => 0,
        'failed'           => 0,
        'blacklist'        => 0,
        'still_sent'       => 0,
        'errors'           => 0,
        'marked_failed'    => 0,
        'marked_expired'   => 0,
        'marked_not_found' => 0,
    ];

    $toInquire = [];

    /* ---------- مرحله ۱: بررسی شرایط هر ردیف ---------- */
    foreach ($rows as $row) {
        $id = (int)$row['id'];
        $summary['total']++;

        SmsStatusLog::write('INFO', sprintf(
            'بررسی ردیف | وضعیت=%s | provider_sms_id=%s | account=%s | panel=%s | سن=%ds | گیرنده=%s',
            $row['status'],
            ($row['provider_sms_id'] ?? '') !== '' ? $row['provider_sms_id'] : '-',
            $row['sms_account_id'] ?? '-',
            $row['panel_id'] ?? '-',
            (int)$row['age_seconds'],
            sms_mask_number($row['receiver_number'] ?? '')
        ), $id);

        $c = sms_classify_row($row, $opts['minAge'], $opts['pendingStaleMin']);

        switch ($c['action']) {
            case 'skip':
                $summary['skipped']++;
                SmsStatusLog::write('INFO', 'رد شد (بدون تغییر): ' . $c['reason'], $id);
                break;

            case 'mark':
                sms_mark_row($row, $c['status'], $c['code'], $c['reason'], $summary);
                break;

            case 'inquire':
                SmsStatusLog::write('INFO', 'شرایط استعلام کامل است ← در صف استعلام اکانت ' . $row['account_id'], $id);
                $toInquire[(int)$row['account_id']][] = $row;
                break;
        }
    }

    /* ---------- مرحله ۲: استعلام، به تفکیک اکانت ---------- */
    foreach ($toInquire as $accountId => $list) {

        $ids = array_column($list, 'provider_sms_id');
        SmsStatusLog::write('INFO', "اکانت {$accountId}: ارسال " . count($ids) . ' شناسه به پنل برای استعلام');

        $result = null;
        try {
            $sms    = SmsFactory::create($accountId);
            $result = $sms->getDeliveryStatus($ids);
        } catch (Throwable $e) {
            SmsStatusLog::write('ERROR', "اکانت {$accountId}: خطا در ساخت Provider یا استعلام: " . $e->getMessage());
        }

        foreach ($list as $row) {
            $id  = (int)$row['id'];
            $pid = (string)$row['provider_sms_id'];
            $age = (int)$row['age_seconds'];
            $checks = (int)($row['status_check_count'] ?? 0);
            $summary['inquired']++;

            $item = $result['items'][$pid] ?? null;

            // --- استعلام ناموفق ---
            if (!$item || empty($item['success'])) {
                $summary['errors']++;

                $why = $item
                    ? 'پاسخ پنل: ' . ($item['message'] ?? '-') . ' (code=' . ($item['code'] ?? '-') . ')'
                    : 'پاسخی از Provider دریافت نشد';
                SmsStatusLog::write('ERROR', "استعلام ناموفق | {$why} | raw=" . sms_short($item['raw'] ?? null), $id);
                // پنل صریحاً می‌گوید این شناسه را نمی‌شناسد (HTTP 404)
                if (!empty($item['not_found'])) {
                    if ($age >= $opts['notFoundMin'] * 60) {
                        sms_mark_row(
                            $row,
                            'not_found',
                            'NOT_FOUND',
                            "پنل شناسه را نمی‌شناسد (HTTP 404) و بیش از {$opts['notFoundMin']} دقیقه گذشته",
                            $summary
                        );
                    } else {
                        SmsStatusLog::write(
                            'INFO',
                            "پنل هنوز شناسه را نمی‌شناسد؛ مهلت {$opts['notFoundMin']} دقیقه تمام نشده ({$age}s)",
                            $id
                        );
                    }
                    continue;
                }
                if ($age >= $opts['hardExpireH'] * 3600 || $checks + 1 >= $opts['maxChecks']) {
                    sms_mark_row(
                        $row,
                        'expired',
                        'INQUIRY_ERROR',
                        "استعلام بعد از " . ($checks + 1) . " تلاش یا {$opts['hardExpireH']} ساعت هنوز خطا می‌دهد",
                        $summary
                    );
                } else {
                    $delay = sms_schedule_next_check($id, $checks);
                    SmsStatusLog::write('INFO', "بدون تغییر؛ استعلام بعدی {$delay} ثانیه‌ی دیگر (تلاش " . ($checks + 1) . ")", $id);
                }
                continue;
            }

            SmsStatusLog::write('INFO', sprintf(
                'نتیجه استعلام | code=%s | status=%s | final=%s | پیام پنل: %s',
                $item['code'] ?? '-',
                $item['status'] ?? 'null',
                !empty($item['final']) ? 'yes' : 'no',
                $item['message'] ?? '-'
            ), $id);

            // --- هنوز نهایی نشده ---
            if (empty($item['final'])) {
                $summary['still_sent']++;

                if ($age >= $opts['expireH'] * 3600 || $checks + 1 >= $opts['maxChecks']) {
                    sms_mark_row(
                        $row,
                        'expired',
                        'NO_FINAL_STATUS',
                        "پنل بعد از " . ($checks + 1) . " تلاش یا {$opts['expireH']} ساعت وضعیت نهایی نداد",
                        $summary
                    );
                } else {
                    $delay = sms_schedule_next_check($id, $checks);
                    SmsStatusLog::write('INFO', "هنوز نهایی نیست؛ استعلام بعدی {$delay} ثانیه‌ی دیگر (تلاش " . ($checks + 1) . ")", $id);
                }
                continue;
            }

            // --- وضعیت نهایی ---
            update_sms_delivery_status($id, $item['status'], $item);
            $summary[$item['status']]++;
            SmsStatusLog::write('OK', "ثبت در دیتابیس: {$row['status']} → {$item['status']}", $id);
        }
    }

    return $summary;
}

/**
 * تابع ۱: استعلام دسته‌ای (cron)
 */
function syncSmsDeliveryStatuses(
    int $limit = 100,
    int $minAgeSeconds = 60,
    int $expireAfterHours = 72,
    int $hardExpireAfterHours = 168,
    int $pendingStaleMinutes = 30,
    int $notFoundAfterMinutes = 60,
    int $maxChecks = 8
): array {
    SmsStatusLog::reset();
    $limit = max(1, $limit);

    // جلوگیری از اجرای هم‌زمان دو cron
    $lock = fetch_one("SELECT GET_LOCK('sms_status_sync', 0) AS l");
    if (!$lock || (int)$lock['l'] !== 1) {
        SmsStatusLog::write('WARN', 'اجرای قبلی هنوز تمام نشده؛ این اجرا رد شد');
        return ['locked' => true];
    }

    try {
        SmsStatusLog::write('INFO', "===== شروع | limit={$limit} minAge={$minAgeSeconds}s maxChecks={$maxChecks} =====");

        $rows = fetch_all(
            sms_status_select_sql(true) . "
              AND COALESCE(m.send_datetime, m.created_at) <= NOW() - INTERVAL ? SECOND
            ORDER BY COALESCE(m.next_status_check_at, m.created_at) ASC
            LIMIT {$limit}",
            [$minAgeSeconds]
        );
        SmsStatusLog::write('INFO', 'ردیف‌های سررسیده: ' . count($rows ?: []));

        $summary = sms_process_rows($rows ?: [], [
            'minAge'          => $minAgeSeconds,
            'expireH'         => $expireAfterHours,
            'hardExpireH'     => $hardExpireAfterHours,
            'pendingStaleMin' => $pendingStaleMinutes,
            'notFoundMin'     => $notFoundAfterMinutes,
            'maxChecks'       => $maxChecks,
        ]);

        SmsStatusLog::write('INFO', '===== پایان | ' . json_encode($summary, JSON_UNESCAPED_UNICODE) . ' =====');
        return $summary;
    } finally {
        fetch_one("SELECT RELEASE_LOCK('sms_status_sync')");
    }
}

/**
 * تابع ۲: استعلام یک پیامک (بدون حداقل سن)
 */
function refreshSmsDeliveryStatus(
    int $messageId,
    int $expireAfterHours = 72,
    int $hardExpireAfterHours = 168,
    int $pendingStaleMinutes = 30,
    int $notFoundAfterMinutes = 60

): array {
    SmsStatusLog::reset();
    SmsStatusLog::write('INFO', "===== استعلام تکی پیامک #{$messageId} =====");

    $cur = fetch_one("SELECT id, status FROM sms_messages WHERE id = ?", [$messageId]);

    if (!$cur) {
        SmsStatusLog::write('ERROR', 'ردیف یافت نشد', $messageId);
        return ['status' => false, 'error' => 'پیامک یافت نشد', 'log' => SmsStatusLog::lines()];
    }

    if (!in_array($cur['status'], ['pending', 'sent'], true)) {
        SmsStatusLog::write('INFO', "وضعیت قبلاً نهایی شده ({$cur['status']}) ← نیازی به استعلام نیست", $messageId);
        return ['status' => true, 'current_status' => $cur['status'], 'changed' => false, 'log' => SmsStatusLog::lines()];
    }

    $rows = fetch_all(sms_status_select_sql() . " AND m.id = ? LIMIT 1", [$messageId]);

    $summary = sms_process_rows($rows ?: [], [
        'minAge'          => 0,
        'expireH'         => $expireAfterHours,
        'hardExpireH'     => $hardExpireAfterHours,
        'pendingStaleMin' => $pendingStaleMinutes,
        'notFoundMin' => $notFoundAfterMinutes,
    ]);

    $new = fetch_one("SELECT status FROM sms_messages WHERE id = ?", [$messageId]);

    return [
        'status'         => true,
        'current_status' => $new['status'] ?? null,
        'changed'        => ($new['status'] ?? null) !== $cur['status'],
        'summary'        => $summary,
        'log'            => SmsStatusLog::lines(),
    ];
}
/**
 * فاصله‌ی تا استعلام بعدی (ثانیه) بر اساس تعداد استعلام‌های انجام‌شده
 */
function sms_next_check_delay(int $checksDone): int
{
    $steps = [60, 300, 900, 3600, 10800, 21600, 43200, 86400];
    return $steps[min($checksDone, count($steps) - 1)];
}

/**
 * ثبت این استعلام و زمان‌بندی استعلام بعدی (فقط برای ردیفی که نهایی نشد)
 */
function sms_schedule_next_check(int $messageId, int $checksDone): int
{
    $delay = sms_next_check_delay($checksDone);

    execute_query(
        "UPDATE sms_messages
         SET status_check_count = status_check_count + 1,
             last_status_check_at = NOW(),
             next_status_check_at = NOW() + INTERVAL ? SECOND
         WHERE id = ? AND status IN ('pending', 'sent')",
        [$delay, $messageId]
    );

    return $delay;
}
