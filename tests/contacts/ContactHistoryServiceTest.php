<?php
// فقط روی دیتابیس آزمایشی: DB_USER=.. DB_PASS=.. DB_NAME=.. php tests/contacts/ContactHistoryServiceTest.php
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require __DIR__ . '/../../app/services/ContactHistoryService.php';

$db = new mysqli(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', getenv('DB_NAME') ?: 't');
$db->set_charset('utf8mb4');
$failed = 0;
$check = function (string $n, bool $ok) use (&$failed) { echo ($ok ? 'ok   ' : 'FAIL ') . $n . PHP_EOL; $failed += !$ok; };

$db->query("SET FOREIGN_KEY_CHECKS = 0");
$db->query("INSERT IGNORE INTO sms_templates (id, template_name, template_text, category_id) VALUES (900020, '<b>خوشامد</b>', 'SECRET-TEXT', 1)");
$db->query("INSERT INTO sms_messages (receiver_number, panel_id, template_id, message_text, status, customer_id) VALUES ('09120000030', 1, 900020, 'SECRET-TEXT', 'sent', 30)");
$db->query("INSERT INTO orders_tb (customer_id, product_search_text) VALUES (30, 'تلویزیون')");
$db->query("INSERT INTO central_calls (id, source_server_id, linkedid, disposition, calldate) VALUES (900030, 1, 'h-30', 'ANSWERED', NOW())");
$db->query("INSERT INTO call_journeys (id, source_server_id, customer_number, journey_type, started_at, last_activity_at) VALUES (900030, 1, '909120000030', 'INBOUND', NOW(), NOW())");
$db->query("INSERT INTO call_journey_items (journey_id, central_call_id, sequence_no, relation_type) VALUES (900030, 900030, 1, 'x')");

$t = (new ContactHistoryService($db))->timeline(30);
$types = array_unique(array_column($t, 'entity_type'));
foreach (['customer', 'order', 'sms', 'call'] as $type) {
    $check("has $type", in_array($type, $types, true));
}
$all = json_encode($t, JSON_UNESCAPED_UNICODE);
$check('sms text not shown', !str_contains($all, 'SECRET-TEXT'));
$check('values escaped', !str_contains($all, '<b>'));
$times = array_column($t, 'event_time');
$sorted = $times;
rsort($sorted);
$check('newest first', $times === $sorted);
$check('unknown customer is empty', (new ContactHistoryService($db))->timeline(999999) === []);
$db->query("INSERT IGNORE INTO order_statuses (id, status_name) VALUES (901, 'جدید'), (902, 'تحویل شد')");
$json = (new ContactHistoryService($db))->readableChanges('{"order_status_id":{"old":"901","new":902},"status_note":{"old":null,"new":""}}');
$check('status ids become names', str_contains((string) $json, 'جدید') && str_contains((string) $json, 'تحویل شد'));
$check('empty note is dropped', !str_contains((string) $json, 'توضیح وضعیت'));
exit($failed ? 1 : 0);
