<?php
// فقط روی دیتابیس آزمایشی: DB_USER=.. DB_PASS=.. DB_NAME=.. php tests/contacts/InterestServiceTest.php
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require __DIR__ . '/../../app/services/InterestService.php';

$db = new mysqli(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', getenv('DB_NAME') ?: 't');
$db->set_charset('utf8mb4');
$s = new InterestService($db);
$failed = 0;
$check = function (string $n, bool $ok) use (&$failed) { echo ($ok ? 'ok   ' : 'FAIL ') . $n . PHP_EOL; $failed += !$ok; };

$db->query("INSERT IGNORE INTO categories (id, category_name, category_key) VALUES (900001, 'تلویزیون', 'tv-test')");
$check('two levels offered', count($s->options()['topics']) >= 4 && $s->options()['categories'] !== []);
$id = $s->memberIdByPhone('+989120000002');
$check('member by any phone format', $id === 2);
$s->save($id, [1, 2], [900001], 0, 'club');
$s->save($id, [2, 3, 99999], [], 0, 'call');
$got = $s->forContact($id);
sort($got['topics']);
$check('selection replaced, unknown ignored', $got['topics'] === [2, 3] && $got['categories'] === []);
$check('first source kept', $db->query("SELECT source FROM contact_interests WHERE contact_id = 2 AND topic_id = 2")->fetch_row()[0] === 'club');
$s->saveFromForm([], $id, '09120000002', 0, 'club');
$s->saveFromForm(['interests_phone' => '09121111111'], $id, '09120000002', 0, 'club');
$check('form without loaded data keeps interests', count($s->forContact($id)['topics']) === 2);
exit($failed ? 1 : 0);
