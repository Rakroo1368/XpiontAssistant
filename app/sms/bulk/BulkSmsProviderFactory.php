<?php

require_once __DIR__ . '/BulkSmsProviderInterface.php';
require_once __DIR__ . '/MedianaBulkProvider.php';
require_once __DIR__ . '/NegarBulkProvider.php';

final class BulkSmsProviderFactory
{
    public static function create(mysqli $db, int $panelId, int $accountId, int $senderNumberId): array
    {
        $sql = "SELECT p.id AS panel_id, p.class_name, p.panel_name,
                       p.max_recipients_per_request,
                       a.id AS account_id, a.username, a.password, a.api_key AS account_api_key,
                       a.price AS unit_segment_price,
                       n.id AS sender_number_id, n.number AS sender_number
                FROM sms_panels p
                INNER JOIN sms_panel_accounts a ON a.panel_id = p.id
                INNER JOIN sms_numbers n ON n.panel_id = p.id
                WHERE p.id = ? AND a.id = ? AND n.id = ?
                  AND p.is_active = 1 AND a.is_active = 1
                LIMIT 1";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('آماده‌سازی انتخاب پنل پیامک ناموفق بود: ' . $db->error);
        }
        $stmt->bind_param('iii', $panelId, $accountId, $senderNumberId);
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException('خواندن تنظیمات پنل ناموفق بود: ' . $error);
        }
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) {
            throw new InvalidArgumentException('پنل، حساب یا سرشماره انتخابی معتبر نیست یا به یک پنل تعلق ندارند');
        }

        $className = strtolower(trim((string)$row['class_name']));
        $maxRecipients = max(1, (int)$row['max_recipients_per_request']);
        if ($className === 'mediana') {
            $provider = new MedianaBulkProvider((string)$row['account_api_key'], 'https://edge.ippanel.com/v1', 'file', $maxRecipients);
        } elseif ($className === 'negar') {
            $provider = new NegarBulkProvider(
                (string)$row['username'],
                (string)$row['password'],
                (string)$row['sender_number'],
                'https://negar.armaghan.net',
                $maxRecipients
            );
        } else {
            throw new RuntimeException('ارسال انبوه برای این پنل پیاده‌سازی نشده است: ' . $className);
        }

        return [
            'provider' => $provider,
            'panel_id' => (int)$row['panel_id'],
            'sms_account_id' => (int)$row['account_id'],
            'sender_number_id' => (int)$row['sender_number_id'],
            'sender_number' => (string)$row['sender_number'],
            'panel_name' => (string)$row['panel_name'],
            'class_name' => $className,
            'max_recipients_per_request' => $maxRecipients,
            'unit_segment_price' => (float)$row['unit_segment_price'],
        ];
    }
}
