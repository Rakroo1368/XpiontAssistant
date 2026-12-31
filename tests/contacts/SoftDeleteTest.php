<?php
// حذف نرم و آزاد شدن شماره؛ فقط روی دیتابیس آزمایشی.
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require __DIR__ . '/../../app/services/InterestService.php';
require __DIR__ . '/../../app/services/ContactRegistry.php';

$db = new mysqli(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', getenv('DB_NAME') ?: 't');
$db->set_charset('utf8mb4');
$failed = 0;
$check = function (string $n, bool $ok) use (&$failed) { echo ($ok ? 'ok   ' : 'FAIL ') . $n . PHP_EOL; $failed += !$ok; };
$one = fn(string $q) => $db->query($q)->fetch_row()[0] ?? null;
$insert = "INSERT INTO customers_tb (id, customer_name, customer_phone_number, gender, age_group, contract_id) VALUES (%d, 'n', '09395550000', 'آقا', 'جوان', 1)";
$service = new InterestService($db);

$db->query(sprintf($insert, 901001));
$db->query('UPDATE customers_tb SET deleted_at = NOW() WHERE id = 901001');
$check('deleted customer not found by phone', $service->memberIdByPhone('09395550000') === null);
$db->query(sprintf($insert, 901002));
$check('same phone registers again', $service->memberIdByPhone('09395550000') === 901002);
$check('new contact owns the phone', (int) $one("SELECT id FROM contacts WHERE phone_normalized = '09395550000'") === 901002);
$db->query("INSERT INTO sms_bulk_organizations (organization_name, region_id) VALUES ('g', 1)");
$gid = (int) $db->insert_id;
$check('manual number insert works', (bool) $db->query("INSERT INTO sms_bulk_numbers (organization_id, region_id, phone_number, normalized_phone) VALUES ($gid, 1, '09395550000', '09395550000')")
    && (int) $one("SELECT contact_id FROM contact_group_members WHERE group_id = $gid") === 901002);
$db->query("INSERT INTO sms_bulk_numbers (organization_id, region_id, phone_number, normalized_phone) VALUES ($gid, 1, '09395550001', '09395550001')");
(new ContactRegistry($db))->syncNumbers();
$check('bulk number becomes a non-member person', (int) $one("SELECT is_member FROM contacts_tb WHERE phone_normalized = '09395550001'") === 0);
$check('two active rows impossible', (function () use ($db, $insert) {
    try { $db->query(sprintf($insert, 901003)); } catch (mysqli_sql_exception) { return true; }
    return false;
})());
$db->query('UPDATE customers_tb SET deleted_at = NOW() WHERE id = 901002');
$db->query('UPDATE customers_tb SET deleted_at = NULL WHERE id = 901001');
$check('restore gives the phone back', (int) $one("SELECT id FROM contacts WHERE phone_normalized = '09395550000'") === 901001);
exit($failed ? 1 : 0);
