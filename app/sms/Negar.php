<?php
// فایل: C:\xampp\htdocs\app\sms\Negar.php

require_once __DIR__ . '/SmsProviderInterface.php';
class Negar implements SmsProviderInterface
{
    private $username;
    private $password;
    private $originator;
    private $baseUrl = "https://negar.armaghan.net";

    public function __construct($username, $password, $originator)
    {
        $this->username = $username;
        $this->password = $password;
        $this->originator = $originator;
    }

    /**
     * نگاشت کدهای خطا به متن فارسی (کمپایل کدهای خطا)
     */
    private function getErrorMessage(int $code): string
    {
        $errors = [
            0    => "عملیات با موفقیت انجام شد",
            -101 => "خطای احراز هویت (نام کاربری یا رمز عبور اشتباه است)",
            -103 => "سرشماره وارد شده اشتباه است یا متعلق به کاربر نیست",
            -104 => "کمبود اعتبار پنل",
            -105 => "مشکلی در ساختار درخواست (Malformed Request)",
            -107 => "شماره گیرنده پیام اشتباه است",
            -110 => "آی پی شما در سیستم ثبت نشده است",
            -119 => "وب سرویس برای شما فعال نشده است",
            -160 => "مشکل در قالب انتخابی برای ارسال بر اساس الگو",
            -161 => "خطا در پارامترهای ورودی ارسال بر اساس الگو",
            -201 => "خطای داخلی سیستم"
        ];

        return $errors[$code] ?? "خطای ناشناخته (کد: $code)";
    }

    private function request(string $method, string $endpoint, array $params = []): array
    {
        $url = $this->baseUrl . $endpoint;

        $params['username'] = $this->username;
        $params['password'] = $this->password;

        $ch = curl_init();

        if ($method === 'GET') {
            $url .= '?' . http_build_query($params);
        } else {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params, JSON_UNESCAPED_UNICODE));
        }

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT => 30
        ]);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($curlError) {
            return [
                'data' => null,
                'raw' => $curlError,
                'http_code' => $httpCode
            ];
        }

        return [
            'data' => json_decode($response, true),
            'raw' => $response,
            'http_code' => $httpCode
        ];
    }

    private function parseResponse(array $res): array
    {
        $data = $res['data'] ?? [];
        $errorModel = $data['errorModel'] ?? [];

        // استخراج کد خطا (در صورت نبودن، کد HTTP یا -1 قرار می‌گیرد)
        $errorCode = isset($errorModel['errorCode']) ? (int)$errorModel['errorCode'] : -1;

        // اگر سرور مسیج را null فرستاده بود، از تابع خودمان متن خطا را برمی‌داریم
        $message = (!empty($errorModel['message']))
            ? $errorModel['message']
            : $this->getErrorMessage($errorCode);

        // return [
        //     'success' => ($errorCode === 0),
        //     'message' => $message,
        //     'code'    => $errorCode,
        //     'sms_ids' => $data['references'] ?? [],
        //     'credit'  => (float)($data['userInfo']['credit'] ?? 0),
        //     'raw'     => $res['raw']
        // ];
        $references = array_values(array_map(
            'strval',
            $data['references'] ?? []
        ));

        return [
            'success' => ($errorCode === 0),
            'message' => $message,
            'code' => $errorCode,

            // ساختار استاندارد مورد استفاده Worker
            'references' => $references,
            'reference_mapping_confirmed' =>
            $errorCode === 0 && count($references) > 0,

            // حفظ سازگاری با کدهای قبلی
            'sms_ids' => $references,

            'bulk_ids' => [],
            'credit' => (float)($data['userInfo']['credit'] ?? 0),

            'raw' => $res['raw'],
            'data' => $data
        ];
    }

    public function getCredit(): array
    {
        $res = $this->request('GET', '/webservice/rest/getUserInfo');
        return $this->parseResponse($res);
    }

    public function sendOneToMany(array $to, string $message, ?string $sendTime = null): array
    {
        if (!empty($sendTime)) {
            return [
                'success' => false,
                'message' => 'پنل نگار از ارسال زمان‌بندی شده پشتیبانی نمی‌کند',
                'code'    => 'SCHEDULE_NOT_SUPPORTED',
                'sms_ids' => [],
                'credit'  => 0,
                'raw'     => null
            ];
        }

        $payload = [
            'originator'   => $this->originator,
            'destinations' => $to,
            'content'      => $message
        ];

        $res = $this->request('POST', '/webservice/rest/sendMessageOneToMany', $payload);
        return $this->parseResponse($res);
    }

    public function sendManyToMany(array $pairs): array
    {
        $destinations = [];
        $contents = [];

        foreach ($pairs as $pair) {
            if (isset($pair['to'], $pair['message'])) {
                $destinations[] = $pair['to'];
                $contents[] = $pair['message'];
            }
        }

        $payload = [
            'originator'   => $this->originator,
            'destinations' => $destinations,
            'contents'     => $contents
        ];

        $res = $this->request('POST', '/webservice/rest/sendMessageManyToMany', $payload);
        return $this->parseResponse($res);
    }


    public function getDeliveryStatus(array $messageIds): array
    {
        $items = [];

        foreach ($messageIds as $id) {
            $id  = (string)$id;
            $res = $this->request('POST', '/webservice/rest/getMessageState', ['ids' => [$id]]);

            $parsed    = $this->parseResponse($res);
            $stateCode = $this->extractStateCode($res['data'] ?? null);
            $status    = self::mapDeliveryStatus($stateCode);

            $items[$id] = [
                'success' => ($res['data'] ?? null) !== null && $stateCode !== null,
                'status'  => $status,
                'final'   => $status !== null,
                'code'    => $stateCode ?? $parsed['code'],
                'message' => $parsed['message'],
                'raw'     => $res['raw'] ?? null,
            ];
        }

        return ['success' => true, 'items' => $items];
    }

    /**
     * اولین فیلد state / status / messageState عددی را در JSON پیدا می‌کند
     * (ساختار دقیق پاسخ باید با نمونه‌ی واقعی تایید شود)
     */
    private function extractStateCode($data): ?int
    {
        if (!is_array($data)) return null;

        foreach ($data as $k => $v) {
            if ($k === 'errorModel') continue;
            if (in_array($k, ['state', 'status', 'messageState'], true) && is_numeric($v)) {
                return (int)$v;
            }
        }
        foreach ($data as $k => $v) {
            if ($k !== 'errorModel' && is_array($v)) {
                $r = $this->extractStateCode($v);
                if ($r !== null) return $r;
            }
        }
        return null;
    }

    private static function mapDeliveryStatus(?int $code): ?string
    {
        return match ($code) {
            2       => 'delivered',   // دریافت شده
            3, 6    => 'failed',      // دریافت نشده / کنسل شده
            default => null,          // 0,1,4,5 → هنوز نهایی نیست
        };
    }
    //وضعیتها
    // کد توضیحات
    // 0 زمانبندی شده
    // 1 ارسال شده
    // 2 دریافت شده
    // 3 دریافت نشده
    // 4 نامشخص
    // 5 آماده به ارسال
    // 6 کنسل شده
    public function supportsScheduledSend(): bool
    {
        return false;
    }
}