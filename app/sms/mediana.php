<?php
class Mediana implements SmsProviderInterface
{
    private $apiKey;
    private $originator;
    private $baseUrl = "https://edge.ippanel.com/v1";

    public function __construct($apiKey, $originator)
    {
        $this->apiKey = $apiKey;
        $this->originator = $originator;
    }

    private function request(string $method, string $uri, ?array $data = null): array
    {
        $url = $this->baseUrl . $uri;

        $ch = curl_init($url);

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: ' . $this->apiKey
            ]
        ];

        if ($data !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($data, JSON_UNESCAPED_UNICODE);
        }

        curl_setopt_array($ch, $options);

        $raw = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($curlError) {
            return [
                'success' => false,
                'message' => $curlError,
                'code' => $httpCode,
                'sms_ids' => [],
                'credit' => 0,
                'raw' => $raw
            ];
        }

        $decoded = json_decode($raw, true);

        return [
            'http_code' => $httpCode,
            'data' => $decoded,
            'raw' => $raw
        ];
    }

    private function parseResponse(array $res): array
    {
        $data = $res['data'] ?? [];
        $meta = $data['meta'] ?? [];
        $body = $data['data'] ?? [];

        return [
            'success' => ($meta['status'] ?? false) === true,
            'message' => $meta['message'] ?? 'خطای ناشناخته',
            'code' => $meta['message_code'] ?? ($res['http_code'] ?? 0),
            'sms_ids' => $body['message_outbox_ids'] ?? [],
            'credit' => (float)($body['credit'] ?? 0),
            'raw' => $res['raw'] ?? null
        ];
    }

    public function getCredit(): array
    {
        $res = $this->request('GET', '/api/payment/credit/mine');
        return $this->parseResponse($res);
    }

    public function sendOneToMany(array $to, string $message, ?string $sendTime = null): array
    {
        $payload = [
            'sending_type' => 'webservice',
            'from_number'  => $this->originator,
            'message'      => $message,
            'params' => [
                'recipients' => $to
            ]
        ];

        if (!empty($sendTime)) {
            $payload['send_time'] = $sendTime;
        }

        $res = $this->request('POST', '/api/send', $payload);

        return $this->parseResponse($res);
    }

    public function sendManyToMany(array $pairs): array
    {
        $params = [];

        foreach ($pairs as $item) {

            if (!isset($item['to'], $item['message'])) {
                continue;
            }

            $params[] = [
                'recipients' => (array)$item['to'],
                'message' => $item['message']
            ];
        }

        $payload = [
            'sending_type' => 'peer_to_peer',
            'from_number' => $this->originator,
            'params' => $params
        ];

        $res = $this->request('POST', '/api/send', $payload);

        return $this->parseResponse($res);
    }

    // public function getDeliveryStatus(array $messageId): array
    // {
    //     $res = $this->request(
    //         'GET',
    //         "/api/report/by_bulk?messages_outbox_id=" . $messageId
    //     );

    //     return $this->parseResponse($res);
    // }
    public function getDeliveryStatus(array $messageIds): array
    {
        $items = [];

        foreach ($messageIds as $id) {
            $res = $this->request(
                'GET',
                '/api/report/recipients?page=1&per_page=10&bulk_id=' . urlencode((string)$id)
            );

            $data = $res['data'] ?? [];
            $meta = $data['meta'] ?? [];
            $ok   = ($meta['status'] ?? false) === true;

            $code   = null;
            $status = null;

            if ($ok && !empty($data['data'][0]) && isset($data['data'][0]['message_status'])) {
                $code   = (int)$data['data'][0]['message_status'];
                $status = self::mapDeliveryStatus($code);
            }
            $items[(string)$id] = [
                'success'   => $ok,
                'status'    => $status,
                'final'     => $status !== null,
                'not_found' => ($res['http_code'] ?? 0) === 404,   // ← جدید
                'code'      => $code ?? ($meta['message_code'] ?? ($res['http_code'] ?? 0)),
                'message'   => $meta['message'] ?? 'خطای ناشناخته',
                'raw'       => $res['raw'] ?? null,
            ];
        }

        return ['success' => true, 'items' => $items];
    }

    private static function mapDeliveryStatus(int $code): ?string
    {
        return match ($code) {
            2       => 'delivered',
            3       => 'failed',
            4       => 'blacklist',
            default => null,   // 0 و 1: هنوز در مسیر اپراتور
        };
    }
    public function supportsScheduledSend(): bool
    {
        return true;
    }
}
