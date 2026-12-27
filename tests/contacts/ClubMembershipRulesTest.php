<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../../app/services/ClubMembershipRules.php';

$ok = ['customer_phone_number' => '۰۹۱۲۱۲۳۴۵۶۷', 'customer_name' => 'الف', 'gender' => 'آقا', 'age_group' => 'جوان', 'contract_id' => 1];
$failed = 0;
$check = function (string $name, bool $pass) use (&$failed) { echo ($pass ? 'ok   ' : 'FAIL ') . $name . PHP_EOL; $failed += !$pass; };

$check('complete data', ClubMembershipRules::errors($ok) === []);
foreach (['customer_phone_number' => '123', 'customer_name' => ' ', 'gender' => 'نامشخص', 'age_group' => '', 'contract_id' => 0] as $key => $bad) {
    $check("rejects $key", ClubMembershipRules::errors([$key => $bad] + $ok) !== []);
}
$check('variants', ClubMembershipRules::phoneVariants('+98 912 123 4567')[0] === '09121234567');
exit($failed ? 1 : 0);
