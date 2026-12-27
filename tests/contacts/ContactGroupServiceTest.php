<?php
// اجرا فقط روی دیتابیس آزمایشی: DB_HOST/DB_USER/DB_PASS/DB_NAME=... php tests/contacts/ContactGroupServiceTest.php
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require __DIR__ . '/../../app/services/ContactGroupService.php';

$db = new mysqli(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', getenv('DB_NAME') ?: 't');
$db->set_charset('utf8mb4');
$service = new ContactGroupService($db);
$scope = ['full_region_ids' => [1], 'branch_region_ids' => [], 'branch_city_ids' => []];
$none = ['full_region_ids' => [], 'branch_region_ids' => [], 'branch_city_ids' => []];
$failed = 0;
$check = function (string $name, bool $ok) use (&$failed) { echo ($ok ? 'ok   ' : 'FAIL ') . $name . PHP_EOL; $failed += !$ok; };
$count = fn(string $sql): int => (int) $db->query($sql)->fetch_row()[0];
$throws = function (callable $f): bool { try { $f(); } catch (InvalidArgumentException) { return true; } return false; };

$db->query("INSERT IGNORE INTO users (id, full_name, username, password_hash) VALUES (900001, 'test', 'contacts_test', 'x')");
$uid = 900001;

$gid = $service->saveGroup($scope, ['group_name' => 'تست ' . uniqid(), 'region_id' => 1], $uid);
$before = $count('SELECT COUNT(*) FROM contacts');
$customerName = $db->query('SELECT full_name FROM contacts WHERE id = 1')->fetch_row()[0];
$rows = [
    ['phone' => '9350000001', 'full_name' => 'جدید'],
    ['phone' => '+989350000001'],
    ['phone' => '123'],
    ['phone' => '09120000001', 'full_name' => 'نام اکسل'],
];

$r = $service->import($scope, $gid, $rows, 'a.xlsx', $uid, true);
$check('dry run counts', [$r['new'], $r['matched'], $r['duplicate'], $r['invalid']] === [1, 1, 1, 1]);
$check('dry run saves nothing', $count('SELECT COUNT(*) FROM contacts') === $before);

$service->import($scope, $gid, $rows, 'a.xlsx', $uid);
$service->import($scope, $gid, $rows, 'a.xlsx', $uid);
$check('one contact per phone', $count('SELECT COUNT(*) FROM contacts') === $before + 1);
$check('no duplicate membership', $count("SELECT COUNT(*) FROM contact_group_members WHERE group_id = $gid") === 2);
$check('customer name kept', $db->query('SELECT full_name FROM contacts WHERE id = 1')->fetch_row()[0] === $customerName);
$member = fn() => array_values(array_filter($service->listGroups($scope), fn($g) => (int) $g['id'] === $gid))[0]['member_count'];
$check('computed member count', (int) $member() === 2);
$service->removeMember($scope, $gid, 1, $uid);
$check('remove member', (int) $member() === 1);
$service->import($scope, $gid, [['phone' => '09120000001']], 'b.xlsx', $uid);
$check('re-import restores member', (int) $member() === 2);
$check('club member cannot be removed', $throws(fn() => $service->removeMember($scope, 1000000, 1, $uid)));
$check('club cannot be deactivated', $throws(fn() => $service->setActive($scope, 1000000, false)));
$check('no scope, no groups', $service->listGroups($none) === []);
$check('no scope, no import', $throws(fn() => $service->import($none, $gid, $rows, 'c', $uid)));
$service->setActive($scope, $gid, false);
$check('inactive group rejects import', $throws(fn() => $service->import($scope, $gid, $rows, 'd', $uid)));

exit($failed ? 1 : 0);
