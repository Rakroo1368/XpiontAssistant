<?php
// فایل: cron/sms_status_sync.php

// فقط از خط فرمان (cron)؛ از مرورگر قابل اجرا نیست
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

// در CLI مقدار DOCUMENT_ROOT خالی است و require اول SmsFactory.php می‌شکند
$_SERVER['DOCUMENT_ROOT'] = '/home3/nmgzmatq/admin.mdcs.ir';   // Document Root واقعی خودت   // پوشه‌ی والد cron/ (یعنی htdocs یا public_html)
$_SERVER['REMOTE_ADDR']   = '127.0.0.1';

set_time_limit(240);

require_once $_SERVER['DOCUMENT_ROOT'] . '/app/sms/SmsFactory.php';

// استعلام
$summary = syncSmsDeliveryStatuses(100, 60);

// پاک‌سازی لاگ‌های قدیمی‌تر از ۳۰ روز
foreach (glob($_SERVER['DOCUMENT_ROOT'] . '/app/sms/logs/sms_status_*.log') ?: [] as $f) {
    if (filemtime($f) < time() - 30 * 86400) {
        @unlink($f);
    }
}

echo date('Y-m-d H:i:s') . ' ' . json_encode($summary, JSON_UNESCAPED_UNICODE) . PHP_EOL;
