<?php
// فقط روی دیتابیس آزمایشی با جدول‌ها و trigger ها: DB_USER=.. DB_PASS=.. DB_NAME=.. php tests/contacts/ScenarioServiceTest.php
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require __DIR__ . '/../../app/services/ScenarioService.php';

$db = new mysqli(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', getenv('DB_NAME') ?: 't');
$db->set_charset('utf8mb4');
$groups = new ContactGroupService($db);
$s = new ScenarioService($db);
$scope = ['full_region_ids' => [1], 'branch_region_ids' => [], 'branch_city_ids' => []];
$failed = 0;
$check = function (string $n, bool $ok) use (&$failed) { echo ($ok ? 'ok   ' : 'FAIL ') . $n . PHP_EOL; $failed += !$ok; };
$one = fn(string $q) => $db->query($q)->fetch_row()[0] ?? null;
$throws = function (callable $f): bool { try { $f(); } catch (InvalidArgumentException) { return true; } return false; };

foreach ([900001, 900002] as $u) {
    $db->query("INSERT IGNORE INTO users (id, full_name, username, password_hash) VALUES ($u, 't', 't$u', 'x')");
}
$db->query("INSERT IGNORE INTO user_regions (user_id, region_id) VALUES (900002, 1)");
$db->query("INSERT IGNORE INTO sms_templates (id, template_name, template_text, category_id) VALUES (900001, 'a', 'x', 1), (900002, 'b', 'y', 1)");

$db->query("INSERT INTO sms_bulk_organizations (organization_name, region_id) VALUES ('سناریو', 1)");
$gid = (int) $db->insert_id;
foreach (range(1, 5) as $i) {
    $db->query("INSERT INTO sms_bulk_numbers (organization_id, region_id, phone_number, normalized_phone) VALUES ($gid, 1, '0936111000$i', '0936111000$i')");
}
(new ContactRegistry($db))->syncNumbers();
$ids = array_column($db->query("SELECT contact_id FROM contact_group_members WHERE group_id = $gid ORDER BY contact_id")->fetch_all(MYSQLI_ASSOC), 'contact_id');
$sc = $s->createScenario('تست', [['type' => 'sms', 'message_text' => 'اول'], ['type' => 'sms', 'message_text' => 'دوم', 'delay_days' => 3], ['type' => 'call', 'delay_days' => 1]], 900001, 'سلام');
$input = ['scenario_id' => $sc, 'group_id' => $gid, 'branch_id' => 1, 'sms_account_id' => 1, 'batch_size' => 2, 'batch_interval_days' => 1, 'start_at' => '2027-01-01 12:00:00'];

$check('assignee outside region rejected', $throws(fn() => $s->createRun($scope, $input, $ids, [900001], 900001)));
$r = $s->createRun($scope, $input, $ids, [900002], 900001);
$check('enrolled all', $r['enrolled'] === 5);
$check('one active scenario per contact', $throws(fn() => $s->createRun($scope, $input, $ids, [900002], 900001)));

$sent = [];
$send = function (array $job) use (&$sent) { $sent[] = [$job['phone'], $job['message_text']]; return 0; };
$at = fn(string $d) => new DateTimeImmutable("2027-01-$d 12:00:00");
$s->processDue($send, new DateTimeImmutable('2027-01-01 11:59:00'));
$check('nothing before start', $sent === []);
$s->processDue($send, $at('01'));
$check('day 1: first batch of 2', count($sent) === 2);
$s->processDue($send, $at('01'));
$check('no double send', count($sent) === 2);
$s->processDue($send, $at('02'));
$s->processDue($send, $at('03'));
$check('batches follow each other', count($sent) === 5);
foreach (['04', '05', '06'] as $d) $s->processDue($send, $at($d));
$check('second template after 3 days', count(array_filter($sent, fn($x) => $x[1] === 'دوم')) === 5);
foreach (['07', '08'] as $d) $s->processDue($send, $at($d));
$tasks = array_column($db->query("SELECT id FROM scenario_step_runs WHERE status = 'waiting_user' ORDER BY id")->fetch_all(MYSQLI_ASSOC), 'id');
$check('calls referred to user', count($tasks) === 5 && (int) $one("SELECT COUNT(*) FROM scenario_step_runs WHERE assigned_user_id = 900002") === 5);

$check('other user cannot record', $throws(fn() => $s->recordCall((int) $tasks[0], 900001, 'no_answer')));
$s->recordCall((int) $tasks[0], 900002, 'no_answer');
$check('no answer stays', $one("SELECT status FROM scenario_step_runs WHERE id = {$tasks[0]}") === 'waiting_user');
$s->recordCall((int) $tasks[0], 900002, 'not_interested');
$phone = $one("SELECT e.phone_normalized FROM scenario_step_runs s JOIN contact_scenarios e ON e.id = s.enrollment_id WHERE s.id = {$tasks[0]}");
$check('opt out stops', $one("SELECT comm_status FROM contacts WHERE phone_normalized = '$phone'") === 'opted_out'
    && $one("SELECT COUNT(*) FROM contact_scenarios WHERE phone_normalized = '$phone' AND status = 'active'") == 0);
$db->query("UPDATE contacts_tb SET comm_status = 'allowed' WHERE phone_normalized = '$phone'");
$db->query("UPDATE sms_bulk_numbers SET is_active = 1 WHERE normalized_phone = '$phone'");
(new ContactRegistry($db))->setStatus($phone, 'opted_out');
$check('opted-out number is deactivated everywhere', (int) $one("SELECT COUNT(*) FROM sms_bulk_numbers WHERE normalized_phone = '$phone' AND is_active = 1") === 0
    && isset((new ContactRegistry($db))->blockedPhones([$phone])[$phone]));
$check('join needs membership', $throws(fn() => $s->recordCall((int) $tasks[1], 900002, 'joined')));

$p2 = $one("SELECT e.phone_normalized FROM scenario_step_runs s JOIN contact_scenarios e ON e.id = s.enrollment_id WHERE s.id = {$tasks[1]}");
$db->query("INSERT INTO customers_tb (customer_name, customer_phone_number, gender, age_group, contract_id) VALUES ('n', '$p2', 'آقا', 'جوان', 1)
    ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), customer_name = VALUES(customer_name), is_member = 1");
$s->closeJoined();
$check('club join completes scenario', $one("SELECT end_reason FROM contact_scenarios WHERE phone_normalized = '$p2'") === 'club_joined');
$check('club join credits the open task', $one("SELECT CONCAT(status, ':', result) FROM scenario_step_runs WHERE id = {$tasks[1]}") === 'done:joined');
$runId = $r['run_id'];
$enr = (int) $one("SELECT id FROM contact_scenarios WHERE run_id = $runId AND status = 'active' LIMIT 1");
$check('manager cancels one', $s->cancelByManager($runId, $enr) === 1);
$check('manager cancels the rest', $s->cancelByManager($runId) === 2);
$check('nothing left open', (int) $one("SELECT COUNT(*) FROM scenario_step_runs x JOIN contact_scenarios y ON y.id = x.enrollment_id WHERE y.run_id = $runId AND x.status IN ('waiting_user','scheduled')") === 0);
exit($failed ? 1 : 0);
