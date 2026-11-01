<?php
// CLI worker for the bulk SMS queue. Configure this script in Windows Task Scheduler or cron.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$projectRoot = dirname(__DIR__);
$_SERVER['DOCUMENT_ROOT'] = $projectRoot;
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

require_once $projectRoot . '/app/bootstrap.php';
require_once $projectRoot . '/app/sms/bulk/BulkSmsQueueWorker.php';

$maxJobs = isset($argv[1]) ? max(1, min(100, (int)$argv[1])) : 10;
$worker = new BulkSmsQueueWorker($mysqli);
$processed = 0;

for ($i = 0; $i < $maxJobs; $i++) {
    try {
        $result = $worker->runOne();
        if (empty($result['worked'])) {
            break;
        }
        $processed++;
        echo date('Y-m-d H:i:s') . ' ' . json_encode($result, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    } catch (Throwable $e) {
        fwrite(STDERR, date('Y-m-d H:i:s') . ' bulk-sms-worker: ' . $e->getMessage() . PHP_EOL);
        break;
    }
}

echo "Processed jobs: {$processed}" . PHP_EOL;
