<?php
// فقط روی دیتابیس آزمایشی: DB_USER=.. DB_PASS=.. DB_NAME=.. php tests/contacts/InterestCampaignServiceTest.php
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require __DIR__ . '/../../app/services/InterestCampaignService.php';

$db = new mysqli(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', getenv('DB_NAME') ?: 't');
$db->set_charset('utf8mb4');
$s = new InterestCampaignService($db);
$failed = 0;
$check = function (string $n, bool $ok) use (&$failed) { echo ($ok ? 'ok   ' : 'FAIL ') . $n . PHP_EOL; $failed += !$ok; };
$throws = function (callable $f): bool { try { $f(); } catch (InvalidArgumentException) { return true; } return false; };

$cat = (int) $db->query("SELECT id FROM template_categories WHERE category_key = 'interests'")->fetch_row()[0];
$db->query("INSERT IGNORE INTO sms_templates (id, template_name, template_text, category_id) VALUES (900010, 'i', 'x', $cat), (900011, 'o', 'x', 1)");
$db->query("INSERT IGNORE INTO contact_interests (contact_id, topic_id, source) VALUES (20, 1, 'club'), (21, 1, 'club'), (22, 1, 'club')");
$db->query("REPLACE INTO contact_flags (phone_normalized, comm_status) SELECT phone_normalized, 'opted_out' FROM contacts WHERE id = 22");
$all = ['all' => true];
$none = ['all' => false, 'region_ids' => [], 'branch_ids' => []];

$check('counts exclude opt-out', (int) ($s->counts('topic', $all)[1] ?? 0) === 2);
$check('no scope, no counts', $s->counts('topic', $none) === []);
$check('other template category rejected', $throws(fn() => $s->queue('topic', 1, 900011, 1, 1, $all, 1)));
$check('queued', $s->queue('topic', 1, 900010, 1, 1, $all, 1) === 2);
$check('double submit rejected', $throws(fn() => $s->queue('topic', 1, 900010, 1, 1, $all, 1)));
$sent = [];
$send = function (array $job) use (&$sent) { $sent[] = $job['phone']; return 0; };
$stats = $s->processPending($send);
$s->processPending($send);
$check('each sent once', $stats['sent'] === 2 && count($sent) === 2);
exit($failed ? 1 : 0);
