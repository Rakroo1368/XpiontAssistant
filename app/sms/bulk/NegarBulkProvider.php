<?php

require_once __DIR__ . '/BulkSmsProviderInterface.php';

/**
 * Negar v2 bulk adapter. Provider reference IDs are always handled as strings.
 * The documented API does not expose a distinct blacklist status in getMessageState.
 */
final class NegarBulkProvider implements BulkSmsProviderInterface
{
    private string $username;
    private string $password;
    private string $originator;
    private string $baseUrl;
    private int $requestLimit;

    public function __construct(string $username, string $password, string $originator, string $baseUrl = 'https://negar.armaghan.net', int $requestLimit = 499)
    {
        $this->username = $username;
        $this->password = $password;
        $this->originator = $originator;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->requestLimit = max(1, $requestLimit);
    }

    private function request(string $endpoint, array $payload): array
    {
        $payload['username'] = $this->username;
        $payload['password'] = $this->password;
        $ch = curl_init($this->baseUrl . $endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 60,
        ]);
        $raw = curl_exec($ch);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        $errorCode = isset($data['errorModel']['errorCode']) ? (int)$data['errorModel']['errorCode'] : null;
        return [
            'success' => $curlError === '' && $httpCode >= 200 && $httpCode < 300 && $errorCode === 0,
            'http_code' => $httpCode,
            'error_code' => $errorCode,
            'message' => $data['errorModel']['message'] ?? ($curlError ?: null),
            'data' => is_array($data) ? $data : null,
            'raw' => is_string($raw) ? $raw : null,
            'curl_error' => $curlError ?: null,
            'curl_errno' => $curlErrno,
        ];
    }

    // public function send(array $recipients, string $message, string $sender, array $options = []): array
    // {
    //     $recipients = array_values(array_unique(array_map('strval', $recipients)));
    //     if (!$recipients || trim($message) === '') {
    //         return ['success' => false, 'safe_to_retry' => true, 'message' => 'گیرنده و متن پیام الزامی است'];
    //     }
    //     if (count($recipients) > $this->maxRecipientsPerRequest()) {
    //         return ['success' => false, 'safe_to_retry' => true, 'message' => 'تعداد گیرندگان از سقف درخواست تنظیم‌شده برای این پنل بیشتر است'];
    //     }
    //     if (!empty($options['send_time'])) {
    //         return ['success' => false, 'safe_to_retry' => true, 'message' => 'ارسال زمان‌بندی‌شده در این Adapter پشتیبانی نمی‌شود'];
    //     }

    //     $result = $this->request('/webservice/rest/v2/sendMessageOneToMany', [
    //         'originator' => $sender !== '' ? $sender : $this->originator,
    //         'content' => $message,
    //         'destinations' => $recipients,
    //     ]);
    //     $references = array_values(array_map('strval', $result['data']['references'] ?? []));
    //     return [
    //         'success' => $result['success'],
    //         'safe_to_retry' => false,
    //         'http_code' => $result['http_code'],
    //         'provider_error_code' => $result['error_code'],
    //         'references' => $references,
    //         'reference_count_matches_recipients' => count($references) === count($recipients),
    //         // API documentation does not explicitly guarantee reference ordering.
    //         // Do not map references to phone numbers until this is confirmed with a test.
    //         'reference_mapping_confirmed' => false,
    //         'data' => $result['data'],
    //         'raw' => $result['raw'],
    //         'message' => $result['message'],
    //     ];
    // }
    public function send(
        array $recipients,
        string $message,
        string $sender,
        array $options = []
    ): array {
        $recipients = array_values(
            array_unique(array_map('strval', $recipients))
        );

        if (!$recipients || trim($message) === '') {
            return [
                'success' => false,
                'safe_to_retry' => true,
                'message' => 'گیرنده و متن پیام الزامی است'
            ];
        }

        if (count($recipients) > $this->maxRecipientsPerRequest()) {
            return [
                'success' => false,
                'safe_to_retry' => true,
                'message' => 'تعداد گیرندگان از سقف درخواست تنظیم‌شده برای این پنل بیشتر است'
            ];
        }

        if (!empty($options['send_time'])) {
            return [
                'success' => false,
                'safe_to_retry' => true,
                'message' => 'ارسال زمان‌بندی‌شده در این Adapter پشتیبانی نمی‌شود'
            ];
        }

        $result = $this->request('/webservice/rest/v2/sendMessageOneToMany', [
            'originator' => $sender !== '' ? $sender : $this->originator,
            'content' => $message,
            'destinations' => $recipients,
        ]);

        $references = array_values(
            array_map('strval', $result['data']['references'] ?? [])
        );

        $countMatches = count($references) === count($recipients);

        $recipientReferences = [];

        if ($result['success'] && $countMatches) {
            foreach ($recipients as $index => $phone) {
                $recipientReferences[] = [
                    'phone' => $phone,
                    'reference' => $references[$index],
                ];
            }
        }

        return [
            'success' => $result['success'],
            // cURL 5/6/7 are failures to resolve the proxy/host or establish
            // the TCP connection. The HTTP request was not delivered to the API.
            // Timeouts and all other ambiguous transport failures remain non-retryable.
            'safe_to_retry' => in_array((int)($result['curl_errno'] ?? 0), [5, 6, 7], true),
            'retry_category' => in_array((int)($result['curl_errno'] ?? 0), [5, 6, 7], true)
                ? 'connection'
                : null,
            'http_code' => $result['http_code'],
            'provider_error_code' => $result['error_code'],
            'references' => $references,
            'recipient_references' => $recipientReferences,
            'reference_count_matches_recipients' => $countMatches,

            // فرض عملیاتی پروژه: ترتیب references مطابق destinations است.
            'reference_mapping_confirmed' => $result['success'] && $countMatches,

            'data' => $result['data'],
            'raw' => $result['raw'],
            'message' => $result['message'],
        ];
    }
    public function getBulkSummary(string $bulkId): array
    {
        return ['success' => false, 'message' => 'نگار برای این مسیر API آمار کلی بالک در مستند ارائه‌شده ندارد'];
    }

    public function getBulkRecipients(string $bulkId, int $page = 1, int $perPage = 100): array
    {
        return ['success' => false, 'message' => 'برای نگار از getDeliveryStates و شناسه‌های references استفاده شود'];
    }

    public function getDeliveryStates(array $references): array
    {
        $ids = array_values(array_unique(array_map('strval', $references)));
        $items = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            $res = $this->request('/webservice/rest/v2/getMessageState', ['ids' => $chunk]);
            if (!$res['success']) {
                foreach ($chunk as $id) {
                    $items[$id] = [
                        'success' => false,
                        'status' => 'unknown',
                        'final' => false,
                        'code' => $res['error_code'],
                        'message' => $res['message'],
                        'raw' => $res['raw'],
                    ];
                }
                continue;
            }

            $states = $res['data']['states'] ?? [];
            foreach ($states as $state) {
                if (!isset($state['id']) || !array_key_exists('state', $state)) {
                    continue;
                }
                $id = (string)$state['id'];
                $code = (int)$state['state'];
                [$status, $final] = $this->mapState($code);
                $items[$id] = [
                    'success' => true,
                    'status' => $status,
                    'final' => $final,
                    'code' => $code,
                    'message' => null,
                    'raw' => $res['raw'],
                ];
            }
            foreach ($chunk as $id) {
                if (!isset($items[$id])) {
                    $items[$id] = [
                        'success' => false,
                        'status' => 'unknown',
                        'final' => false,
                        'code' => null,
                        'message' => 'شناسه در پاسخ getMessageState برنگشت',
                        'raw' => $res['raw'],
                    ];
                }
            }
        }
        return ['success' => true, 'items' => $items];
    }

    private function mapState(int $code): array
    {
        return match ($code) {
            0, 4, 5 => ['unknown', false],
            1 => ['sent', false],
            2 => ['delivered', true],
            3 => ['failed', true],
            6 => ['cancelled', true],
            default => ['unknown', false],
        };
    }

    public function maxRecipientsPerRequest(): int
    {
        // The project's agreed operating limit is fewer than 500 destinations.
        return $this->requestLimit;
    }
}