<?php
// CLI worker that sends the queued "inbound call" SMS messages.
// Run it every minute, e.g.:  * * * * * php /path/to/cron/inbound_call_sms_worker.php 30
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$projectRoot = dirname(__DIR__);
$_SERVER['DOCUMENT_ROOT'] = $projectRoot;
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

require_once $projectRoot . '/app/bootstrap.php';
require_once $projectRoot . '/app/services/InboundCallSmsService.php';

$limit = isset($argv[1]) ? max(1, min(200, (int)$argv[1])) : 30;

try {
    $stats = (new InboundCallSmsService())->processPending($limit);
    echo date('Y-m-d H:i:s') . ' inbound-call-sms ' . json_encode($stats, JSON_UNESCAPED_UNICODE) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, date('Y-m-d H:i:s') . ' inbound-call-sms-worker: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
