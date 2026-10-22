<?php
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('forbidden');
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/app/sms/SmsFactory.php';

header('Content-Type: text/plain; charset=utf-8');


// $panel = SmsFactory::get_active_panel(2);          // اکانت مدیانا
// $id    = '1481657325';   // provider_sms_id
// $base  = 'https://edge.ippanel.com/v1';

// $endpoints = [
//     'recipients' => "/api/report/recipients?page=1&per_page=10&bulk_id={$id}",
//     'by_bulk'    => "/api/report/by_bulk?messages_outbox_id={$id}",
//     'bulk_stats' => "/api/report/bulk_stats?bulk_id={$id}",
// ];

// foreach ($endpoints as $name => $uri) {
//     $ch = curl_init($base . $uri);
//     curl_setopt_array($ch, [
//         CURLOPT_RETURNTRANSFER => true,
//         CURLOPT_TIMEOUT        => 30,
//         CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Authorization: ' . $panel['api_key']],
//     ]);
//     $raw  = curl_exec($ch);
//     $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
//     curl_close($ch);

//     echo "===== {$name} | HTTP {$code} =====\n";
//     $j = json_decode($raw, true);
//     echo $j ? json_encode($j, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : $raw;
//     echo "\n\n";
// }
// $r = refreshSmsDeliveryStatus(132, 72, 168, 30, 0);

// print_r($r);

// تست تابع ۱: دسته‌ای
$r = syncSmsDeliveryStatuses(150, 0);
print_r($r);
echo "\n----- LOG -----\n" . implode("\n", SmsStatusLog::lines());
