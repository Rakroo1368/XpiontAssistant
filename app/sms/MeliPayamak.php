<?php
// sms/MeliPayamak.php

require_once __DIR__ . '/SmsProviderInterface.php';

class MeliPayamak implements SmsProviderInterface
{
    private string $apiKey;
    private string $username;
    private string $password;
    private string $baseUrl;

    /**
     * @param string $username نام کاربری پنل
     * @param string $password رمز عبور پنل (یا ApiKey بسته به تنظیم شما)
     * @param string $baseUrl  مثلا: https://rest.payamak-panel.com/api
     */
    public function __construct(string $username, string $password, string $baseUrl = 'https://rest.payamak-panel.com/api')
    {
        $this->username = $username;
        $this->password = $password;
        $this->baseUrl  = rtrim($baseUrl, '/');
    }

    private function request(string $method, string $uri, array $params = []): array
    {
        $url = $this->baseUrl . $uri;

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
        ]);

        $fields = http_build_query($params);

        if (strtoupper($method) === 'POST') {
            curl_setopt_array($ch, [
                CURLOPT_POST       => true,
                CURLOPT_POSTFIELDS => $fields,
            ]);
        } elseif (!empty($fields)) {
            // برای GET با پارامتر
            curl_setopt($ch, CURLOPT_URL, $url . '?' . $fields);
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded',
        ]);

        $raw      = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode($raw, true);

        return [
            'http_code' => $httpCode,
            'error'     => $curlErr ?: null,
            'raw'       => $raw,
            'data'      => $decoded,
        ];
    }

    public function getCredit(): array
    {
        // /SendSMS/GetCredit
        return $this->request('POST', '/SendSMS/GetCredit', [
            'username' => $this->username,
            'password' => $this->password,
        ]);
    }

    public function sendOneToMany(string $from, array $to, string $message, ?string $sendTime = null): array
    {
        // /SendSMS/SendSMS
        // برای ملی‌پیامک، شماره‌ها رشته با , جدا می‌شوند
        $params = [
            'username' => $this->username,
            'password' => $this->password,
            'to'       => implode(',', $to),
            'from'     => $from,
            'text'     => $message,
            'isflash'  => false,
        ];

        // اگر ملی‌پیامک برنامه‌ریزی زمان ارسال داشته باشد، می‌شود اینجا اضافه کرد
        return $this->request('POST', '/SendSMS/SendSMS', $params);
    }

    public function sendManyToMany(string $from, array $pairs): array
    {
        // ملی‌پیامک SendArraySms دارد. اگر خواستی دقیق مطابق مستنداتش پیاده کنیم
        // فعلا یک پیاده‌سازی ساده (یا Not Implemented) می‌گذارم
        return [
            'http_code' => 501,
            'error'     => 'sendManyToMany not implemented for MeliPayamak',
            'raw'       => null,
            'data'      => null,
        ];
    }

    public function getStatus(string $bulkId): array
    {
        // مثلا /SendSMS/GetDeliveries2
        return $this->request('POST', '/SendSMS/GetDeliveries2', [
            'username' => $this->username,
            'password' => $this->password,
            'recID'    => $bulkId,
        ]);
    }

    public function getMessages(array $filters = []): array
    {
        // نمونه ساده از GetMessages
        return $this->request('POST', '/SendSMS/GetMessages', array_merge([
            'username' => $this->username,
            'password' => $this->password,
        ], $filters));
    }
}
