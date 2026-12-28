<?php
// فقط روی دیتابیس آزمایشی: DB_USER=.. DB_PASS=.. DB_NAME=.. php tests/contacts/ContactLookupServiceTest.php
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require __DIR__ . '/../../app/services/ContactLookupService.php';

$db = new mysqli(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', getenv('DB_NAME') ?: 't');
$db->set_charset('utf8mb4');
$failed = 0;
$check = function (string $n, bool $ok) use (&$failed) { echo ($ok ? 'ok   ' : 'FAIL ') . $n . PHP_EOL; $failed += !$ok; };

foreach (['09120000001', '9120000001', '+989120000001', '909120000001', '99120000001'] as $raw) {
    $check("normalize $raw", ContactLookupService::normalize($raw) === '09120000001');
}
$check('extension is not a mobile', ContactLookupService::normalize('204') === null);
$r = (new ContactLookupService($db))->byNumbers(['909120000001', '204', '09999999999']);
$check('member found', ($r['909120000001']['is_member'] ?? 0) == 1);
$check('unknown numbers omitted', count($r) === 1);
exit($failed ? 1 : 0);
