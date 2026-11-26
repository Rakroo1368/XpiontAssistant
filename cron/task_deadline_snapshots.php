<?php
// CLI job: freeze unanswered recipients for tasks whose deadline has passed.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$projectRoot = dirname(__DIR__);
$_SERVER['DOCUMENT_ROOT'] = $projectRoot;
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

require_once $projectRoot . '/app/bootstrap.php';
require_once $projectRoot . '/app/services/TaskDeadlineSnapshotService.php';

$limit = isset($argv[1]) ? max(1, min(500, (int)$argv[1])) : 100;

try {
    $service = new TaskDeadlineSnapshotService($mysqli);
    $result = $service->processDueTasks($limit);
    echo date('Y-m-d H:i:s') . ' ' . json_encode($result, JSON_UNESCAPED_UNICODE) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, date('Y-m-d H:i:s') . ' task-deadline-snapshot: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
