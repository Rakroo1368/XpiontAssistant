<?php

require_once __DIR__ . '/BulkSmsProviderInterface.php';

/**
 * Mediana Edge bulk API adapter.
 *
 * This adapter intentionally does not mutate sms_messages. It returns raw provider
 * data so the bulk service can persist it in the dedicated bulk tables.
 */
final class MedianaBulkProvider implements BulkSmsProviderInterface
{
    private string $apiKey;
    private string $baseUrl;
    private string $fileSendMode;
    private int $requestLimit;

    public function __construct(string $apiKey, string $baseUrl = 'https://edge.ippanel.com/v1', string $fileSendMode = 'file', int $requestLimit = 1000)
    {
        $this->apiKey = trim($apiKey);
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->fileSendMode = $fileSendMode;
        $this->requestLimit = max(1, $requestLimit);
    }

    private function request(string $method, string $uri, ?array $payload = null): array
    {
        $ch = curl_init($this->baseUrl . $uri);
        $headers = ['Authorization: ' . $this->apiKey, 'Accept: application/json'];
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 90,
            CURLOPT_HTTPHEADER => $headers,
        ];
        if ($payload !== null) {
            $opts[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
            $opts[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return [
            'success' => $curlError === '' && $httpCode >= 200 && $httpCode < 300
                && (($decoded['meta']['status'] ?? false) === true),
            'http_code' => $httpCode,
            'curl_error' => $curlError ?: null,
            'data' => is_array($decoded) ? $decoded : null,
            'raw' => is_string($raw) ? $raw : null,
            'message' => $decoded['meta']['message'] ?? ($curlError ?: 'پاسخ نامعتبر از مدیانا'),
        ];
    }

    public function send(array $recipients, string $message, string $sender, array $options = []): array
    {
        $recipients = array_values(array_unique(array_map('strval', $recipients)));
        if (!$recipients || trim($message) === '' || trim($sender) === '') {
            return ['success' => false, 'safe_to_retry' => true, 'message' => 'گیرنده، متن و سرشماره الزامی است'];
        }

        $method = (string)($options['method'] ?? $this->fileSendMode);
        if ($method === 'file') {
            $filePath = $options['file_path'] ?? null;
            if (!is_string($filePath) || !is_file($filePath) || !is_readable($filePath)) {
                return ['success' => false, 'safe_to_retry' => true, 'message' => 'فایل CSV/XLSX خواندنی برای ارسال فایل مشخص نشده است'];
            }

            $ch = curl_init($this->baseUrl . '/api/send');
            $post = [
                'sending_type' => 'file',
                'from_number' => $sender,
                'message' => $message,
                'files[]' => new CURLFile($filePath),
            ];
            if (!empty($options['send_time'])) {
                $post['send_time'] = (string)$options['send_time'];
            }
            $opts = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $post,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_TIMEOUT => (int)($options['timeout'] ?? 180),
                CURLOPT_HTTPHEADER => ['Authorization: ' . $this->apiKey, 'Accept: application/json'],
            ];
            curl_setopt_array($ch, $opts);
            $raw = curl_exec($ch);
            $curlError = curl_error($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            $ok = $curlError === '' && $httpCode >= 200 && $httpCode < 300
                && (($decoded['meta']['status'] ?? false) === true);
            return [
                'success' => $ok,
                // Network failure may mean the provider accepted the file but the response was lost.
                'safe_to_retry' => false,
                'http_code' => $httpCode,
                'curl_error' => $curlError ?: null,
                'bulk_ids' => array_values(array_map('strval', $decoded['data']['message_outbox_ids'] ?? [])),
                'data' => is_array($decoded) ? $decoded : null,
                'raw' => is_string($raw) ? $raw : null,
                'message' => $decoded['meta']['message'] ?? ($curlError ?: 'پاسخ نامعتبر از مدیانا'),
            ];
        }

        if ($method !== 'webservice') {
            return ['success' => false, 'safe_to_retry' => true, 'message' => 'روش ارسال مدیانا پشتیبانی نمی‌شود'];
        }

        $payload = [
            'sending_type' => 'webservice',
            'from_number' => $sender,
            'message' => $message,
            'params' => ['recipients' => $recipients],
        ];
        if (!empty($options['send_time'])) {
            $payload['send_time'] = (string)$options['send_time'];
        }
        $result = $this->request('POST', '/api/send', $payload);
        return [
            'success' => $result['success'],
            // Never automatically retry an ambiguous provider/network result.
            'safe_to_retry' => false,
            'http_code' => $result['http_code'],
            'bulk_ids' => array_values(array_map('strval', $result['data']['data']['message_outbox_ids'] ?? [])),
            'data' => $result['data'],
            'raw' => $result['raw'],
            'message' => $result['message'],
        ];
    }

    public function getBulkSummary(string $bulkId): array
    {
        return $this->request('GET', '/api/report/by_bulk?messages_outbox_id=' . rawurlencode($bulkId));
    }

    public function getBulkStats(string $bulkId): array
    {
        return $this->request('GET', '/api/report/bulk_stats?bulk_id=' . rawurlencode($bulkId));
    }

    public function getBulkRecipients(string $bulkId, int $page = 1, int $perPage = 100): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(1000, $perPage));
        return $this->request(
            'GET',
            '/api/report/recipients?page=' . $page . '&per_page=' . $perPage . '&bulk_id=' . rawurlencode($bulkId)
        );
    }

    public function getDeliveryStates(array $references): array
    {
        // Mediana statuses are fetched from recipient reports, not message-reference states.
        $items = [];
        foreach (array_values(array_unique(array_map('strval', $references))) as $id) {
            $items[$id] = ['success' => false, 'status' => 'unknown', 'message' => 'برای مدیانا از getBulkRecipients استفاده شود'];
        }
        return ['success' => false, 'items' => $items, 'message' => 'گزارش مدیانا مبتنی بر شناسه بالک است'];
    }

    public function maxRecipientsPerRequest(): int
    {
        // The documented web-service path is intended for batches up to 1,000;
        // file sending is handled as one upload and is not split by this limit.
        return $this->requestLimit;
    }

    public function normalizeRecipientStatus($status): string
    {
        return match ((int)$status) {
            0 => 'sent',
            1 => 'sent',
            2 => 'delivered',
            3 => 'failed',
            4 => 'blacklisted',
            default => 'unknown',
        };
    }
}
