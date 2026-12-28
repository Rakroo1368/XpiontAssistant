<?php
// اجرای مراحل سررسیدشده سناریوها. هر دقیقه: * * * * * php /path/to/cron/scenario_worker.php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$projectRoot = dirname(__DIR__);
$_SERVER['DOCUMENT_ROOT'] = $projectRoot;
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

require_once $projectRoot . '/app/bootstrap.php';
require_once $projectRoot . '/app/sms/SmsFactory.php';
require_once $projectRoot . '/app/services/ScenarioService.php';
require_once $projectRoot . '/app/services/TemplateSmsSender.php';
require_once $projectRoot . '/app/services/InterestCampaignService.php';

$sendSms = static fn(array $job): int => TemplateSmsSender::send($job + ['source' => 'scenario']);

global $mysqli;
try {
    $stats = (new ScenarioService($mysqli))->processDue($sendSms);
    echo date('Y-m-d H:i:s') . ' scenarios ' . json_encode($stats) . PHP_EOL;
    $stats = (new InterestCampaignService($mysqli))->processPending([TemplateSmsSender::class, 'send']);
    echo date('Y-m-d H:i:s') . ' interests ' . json_encode($stats) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, date('Y-m-d H:i:s') . ' scenario-worker: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
