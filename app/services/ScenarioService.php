<?php

require_once __DIR__ . '/ContactGroupService.php';
require_once __DIR__ . '/ContactRegistry.php';

/**
 * سناریوهای ارتباطی: اجرای دسته‌ای، پیامک زمان‌بندی‌شده و ارجاع تماس.
 * کنترل مجوز کاربر بر عهده کنترلر است؛ $scope محدوده مکانی مدیر است.
 */
final class ScenarioService
{
    public const RESULTS = ['no_answer', 'wrong_number', 'not_interested', 'joined'];

    public function __construct(private mysqli $db)
    {
    }

    /**
     * سناریوی مخاطبی که عضو باشگاه شده تکمیل می‌شود و تماس باز او «عضو شد» ثبت می‌شود.
     * (به‌جای trigger؛ پیش از هر اجرا و نمایش فراخوانی می‌شود.)
     */
    public function closeJoined(): void
    {
        $rows = $this->rows(
            "SELECT e.id, c.created_by
             FROM contact_scenarios e
             JOIN customers_tb c ON c.deleted_at IS NULL
              AND CONVERT(c.phone_normalized USING utf8mb4) COLLATE utf8mb4_unicode_ci = e.phone_normalized
             WHERE e.status = 'active'"
        );
        foreach ($rows as $row) {
            $this->run(
                "UPDATE scenario_step_runs SET status = 'done', result = 'joined', completed_by = ?, completed_at = NOW()
                 WHERE enrollment_id = ? AND status = 'waiting_user'",
                [$row['created_by'], $row['id']]
            );
            $this->cancel((int) $row['id'], 'club_joined', 'completed');
        }
    }

    /** تعداد تماس‌های انجام‌نشده محول‌شده به کاربر (برای اعلان منو). */
    public function pendingCalls(int $userId): int
    {
        $this->closeJoined();

        return (int) $this->rows(
            "SELECT COUNT(*) AS n FROM scenario_step_runs s
             JOIN contact_scenarios e ON e.id = s.enrollment_id AND e.status = 'active'
             WHERE s.status = 'waiting_user' AND s.assigned_user_id = ?",
            [$userId]
        )[0]['n'];
    }

    /**
     * $steps: [['type'=>'sms','delay_days'=>0,'message_text'=>'...'], ['type'=>'call','delay_days'=>1]]
     * متن پیامک فقط متعلق به همین سناریو است. $callScript نمونه مکالمه برای کاربران تماس است.
     */
    public function createScenario(string $title, array $steps, int $userId, string $callScript = ''): int
    {
        if (trim($title) === '' || !$steps) {
            throw new InvalidArgumentException('عنوان و حداقل یک مرحله الزامی است.');
        }
        $this->db->begin_transaction();
        try {
            $this->run(
                'INSERT INTO scenarios (title, created_by, call_script) VALUES (?, ?, ?)',
                [trim($title), $userId, mb_substr(trim($callScript), 0, 5000) ?: null]
            );
            $id = (int) $this->db->insert_id;
            foreach (array_values($steps) as $i => $step) {
                $type = $step['type'] ?? '';
                $text = trim((string) ($step['message_text'] ?? ''));
                if (!in_array($type, ['sms', 'call'], true)) {
                    throw new InvalidArgumentException('مرحله سناریو معتبر نیست.');
                }
                if ($type === 'sms' && ($text === '' || mb_strlen($text) > 1000)) {
                    throw new InvalidArgumentException('متن پیامک هر مرحله الزامی و حداکثر ۱۰۰۰ نویسه است.');
                }
                $this->run(
                    'INSERT INTO scenario_steps (scenario_id, step_no, step_type, delay_days, message_text)
                     VALUES (?, ?, ?, ?, ?)',
                    [$id, $i + 1, $type, max(0, (int) ($step['delay_days'] ?? 0)), $type === 'sms' ? $text : null]
                );
            }
            $this->db->commit();

            return $id;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * اجرای سناریو برای مخاطبان انتخاب‌شده یک گروه، در دسته‌های متوالی.
     * اعضای باشگاه، عدم‌تمایل، شماره نامعتبر و دارای سناریوی فعال کنار گذاشته می‌شوند.
     */
    public function createRun(array $scope, array $input, array $contactIds, array $assigneeIds, int $userId): array
    {
        $scenarioId = (int) ($input['scenario_id'] ?? 0);
        $groupId = (int) ($input['group_id'] ?? 0);
        $branchId = (int) ($input['branch_id'] ?? 0);
        $accountId = (int) ($input['sms_account_id'] ?? 0);
        $size = (int) ($input['batch_size'] ?? 0);
        $interval = (int) ($input['batch_interval_days'] ?? 1);
        $start = new DateTimeImmutable((string) ($input['start_at'] ?? 'now'));
        $contactIds = array_values(array_unique(array_map('intval', $contactIds)));
        $assigneeIds = array_values(array_unique(array_map('intval', $assigneeIds)));

        $group = (new ContactGroupService($this->db))->findGroup($scope, $groupId);
        $steps = $this->rows(
            'SELECT s.* FROM scenario_steps s JOIN scenarios c ON c.id = s.scenario_id
             WHERE s.scenario_id = ? AND c.is_active = 1 ORDER BY s.step_no',
            [$scenarioId]
        );
        if (!$steps || !$contactIds || $size < 1 || $interval < 0 || $branchId <= 0 || $accountId <= 0) {
            throw new InvalidArgumentException('اطلاعات اجرای سناریو کامل نیست.');
        }
        if (in_array('call', array_column($steps, 'step_type'), true)) {
            $this->assertAssignees($assigneeIds, (int) $group['region_id']);
        }

        $this->db->begin_transaction();
        try {
            $marks = implode(',', array_fill(0, count($contactIds), '?'));
            $eligible = $this->rows(
                "SELECT c.phone_normalized
                 FROM contact_group_members m
                 JOIN contacts c ON c.id = m.contact_id
                 WHERE m.group_id = ? AND m.removed_at IS NULL AND c.id IN ($marks)
                   AND c.comm_status = 'allowed' AND c.archived_at IS NULL
                   AND c.phone_normalized IS NOT NULL
                   AND NOT EXISTS (SELECT 1 FROM contact_club_profiles p WHERE p.contact_id = c.id)
                   AND NOT EXISTS (SELECT 1 FROM contact_scenarios e
                                    WHERE e.active_guard = c.phone_normalized)
                 ORDER BY c.id FOR UPDATE",
                array_merge([$groupId], $contactIds)
            );
            if (!$eligible) {
                throw new InvalidArgumentException('هیچ مخاطب واجد شرایطی انتخاب نشده است.');
            }

            $this->run(
                'INSERT INTO scenario_runs (scenario_id, group_id, branch_id, sms_account_id, batch_size,
                    batch_interval_days, start_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$scenarioId, $groupId, $branchId, $accountId, $size, $interval, $start->format('Y-m-d H:i:s'), $userId]
            );
            $runId = (int) $this->db->insert_id;
            foreach ($assigneeIds as $assignee) {
                $this->run('INSERT INTO scenario_run_assignees (run_id, user_id) VALUES (?, ?)', [$runId, $assignee]);
            }

            foreach ($eligible as $i => $row) {
                $batch = intdiv($i, $size) + 1;
                $this->run(
                    'INSERT INTO contact_scenarios (run_id, phone_normalized, batch_no) VALUES (?, ?, ?)',
                    [$runId, $row['phone_normalized'], $batch]
                );
                $days = ($batch - 1) * $interval + (int) $steps[0]['delay_days'];
                $this->schedule((int) $this->db->insert_id, (int) $steps[0]['id'], $start->modify("+$days days"));
            }
            $this->db->commit();

            return ['run_id' => $runId, 'enrolled' => count($eligible), 'skipped' => count($contactIds) - count($eligible)];
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * مراحل سررسیدشده را اجرا می‌کند.
     * $sendSms(array $job): int شناسه sms_messages را برمی‌گرداند و در خطا استثنا می‌دهد.
     * پیامک ناموفق خودکار تکرار نمی‌شود تا ارسال دوباره رخ ندهد.
     */
    public function processDue(callable $sendSms, ?DateTimeImmutable $now = null, int $limit = 100): array
    {
        $now ??= new DateTimeImmutable();
        $this->closeJoined();
        $stats = ['sms' => 0, 'call' => 0, 'failed' => 0];
        $jobs = $this->rows(
            "SELECT s.id, s.enrollment_id, p.step_type, p.template_id, p.message_text, e.phone_normalized AS phone,
                    r.id AS run_id, r.branch_id, r.sms_account_id, r.start_at,
                    c.full_name, c.gender, c.comm_status
             FROM scenario_step_runs s
             JOIN contact_scenarios e ON e.id = s.enrollment_id AND e.status = 'active'
             JOIN scenario_runs r ON r.id = e.run_id AND r.status = 'running'
             JOIN scenario_steps p ON p.id = s.step_id
             JOIN contacts c ON c.phone_normalized = e.phone_normalized
             WHERE s.status = 'scheduled' AND s.due_at <= ?
             ORDER BY s.due_at, s.id LIMIT " . max(1, $limit),
            [$now->format('Y-m-d H:i:s')]
        );

        foreach ($jobs as $job) {
            $id = (int) $job['id'];
            if ($job['comm_status'] !== 'allowed') {
                $this->cancel((int) $job['enrollment_id'], $job['comm_status']);
                continue;
            }
            // قفل اتمی: اجرای هم‌زمان دو worker یک مرحله را دوبار برنمی‌دارد.
            $claim = $this->run(
                "UPDATE scenario_step_runs SET status = 'processing', attempts = attempts + 1
                 WHERE id = ? AND status = 'scheduled'",
                [$id]
            );
            if ($claim->affected_rows !== 1) {
                continue;
            }
            if ($job['step_type'] === 'call') {
                $this->run(
                    "UPDATE scenario_step_runs SET status = 'waiting_user', assigned_user_id = ? WHERE id = ?",
                    [$this->nextAssignee((int) $job['run_id']), $id]
                );
                $stats['call']++;
                continue;
            }
            try {
                $messageId = (int) $sendSms($job);
                $this->run('UPDATE scenario_step_runs SET sms_message_id = ? WHERE id = ?', [$messageId ?: null, $id]);
                $this->completeStep($id, null, 'sent', $now);
                $stats['sms']++;
            } catch (Throwable $e) {
                $this->run(
                    "UPDATE scenario_step_runs SET status = 'failed', last_error = ? WHERE id = ?",
                    [mb_substr($e->getMessage(), 0, 255), $id]
                );
                $stats['failed']++;
            }
        }

        return $stats;
    }

    /** ثبت نتیجه تماس توسط کاربر مسئول. */
    public function recordCall(int $stepRunId, int $userId, string $result, ?string $note = null): void
    {
        if (!in_array($result, self::RESULTS, true)) {
            throw new InvalidArgumentException('نتیجه تماس معتبر نیست.');
        }
        $rows = $this->rows(
            "SELECT s.enrollment_id, e.phone_normalized AS phone
             FROM scenario_step_runs s
             JOIN contact_scenarios e ON e.id = s.enrollment_id AND e.status = 'active'
             JOIN scenario_run_assignees a ON a.run_id = e.run_id AND a.user_id = ?
             WHERE s.id = ? AND s.status = 'waiting_user' AND s.assigned_user_id = ?",
            [$userId, $stepRunId, $userId]
        );
        if (!$rows) {
            throw new InvalidArgumentException('این وظیفه به شما محول نشده یا بسته شده است.');
        }
        ['enrollment_id' => $enrollment, 'phone' => $phone] = $rows[0];
        $note = $note !== null ? mb_substr(trim($note), 0, 500) : null;

        if ($result === 'joined' && !$this->rows(
            'SELECT 1 FROM contact_club_profiles p JOIN contacts c ON c.id = p.contact_id WHERE c.phone_normalized = ?',
            [$phone]
        )) {
            throw new InvalidArgumentException('ابتدا مخاطب را در باشگاه ثبت کنید.');
        }

        $this->run('UPDATE scenario_step_runs SET result = ?, note = ? WHERE id = ?', [$result, $note, $stepRunId]);

        if ($result === 'no_answer') {
            // مخاطب در همین مرحله می‌ماند.
            $this->run('UPDATE scenario_step_runs SET attempts = attempts + 1 WHERE id = ?', [$stepRunId]);
        } elseif ($result === 'joined') {
            $this->completeStep($stepRunId, $userId, 'joined', new DateTimeImmutable());
            $this->cancel((int) $enrollment, 'club_joined', 'completed');
        } else {
            $status = $result === 'wrong_number' ? 'invalid' : 'opted_out';
            // شماره مسدود می‌شود و در هیچ ارسالی (از جمله انبوه) قرار نمی‌گیرد.
            (new ContactRegistry($this->db))->setStatus($phone, $status);
            $this->completeStep($stepRunId, $userId, $result, new DateTimeImmutable(), false);
            $this->cancel((int) $enrollment, $result);
        }
    }

    /** لغو سناریوی فعال؛ پس از آن سناریوی جدید قابل تخصیص است. */
    public function cancel(int $enrollmentId, string $reason, string $status = 'cancelled'): void
    {
        $this->run(
            "UPDATE scenario_step_runs SET status = 'cancelled'
             WHERE enrollment_id = ? AND status IN ('scheduled','processing','waiting_user')",
            [$enrollmentId]
        );
        $this->run(
            "UPDATE contact_scenarios SET status = ?, end_reason = ?, ended_at = NOW()
             WHERE id = ? AND status = 'active'",
            [$status, mb_substr($reason, 0, 30), $enrollmentId]
        );
    }

    /** لغو توسط مدیر: یک مخاطب ($enrollmentId) یا همه مخاطبان فعال اجرا. */
    public function cancelByManager(int $runId, ?int $enrollmentId = null): int
    {
        $rows = $this->rows(
            "SELECT id FROM contact_scenarios WHERE run_id = ? AND status = 'active'"
            . ($enrollmentId !== null ? ' AND id = ?' : ''),
            $enrollmentId !== null ? [$runId, $enrollmentId] : [$runId]
        );
        foreach ($rows as $row) {
            $this->cancel((int) $row['id'], 'manager');
        }

        return count($rows);
    }

    private function completeStep(int $stepRunId, ?int $userId, string $result, DateTimeImmutable $now, bool $advance = true): void
    {
        $this->run(
            "UPDATE scenario_step_runs SET status = 'done', result = ?, completed_by = ?, completed_at = ? WHERE id = ?",
            [$result, $userId, $now->format('Y-m-d H:i:s'), $stepRunId]
        );
        if (!$advance || $result === 'joined') {
            return;
        }
        $next = $this->rows(
            'SELECT s.enrollment_id, n.id, n.delay_days, r.start_at
             FROM scenario_step_runs s
             JOIN scenario_steps p ON p.id = s.step_id
             JOIN contact_scenarios e ON e.id = s.enrollment_id
             JOIN scenario_runs r ON r.id = e.run_id
             LEFT JOIN scenario_steps n ON n.scenario_id = p.scenario_id AND n.step_no = p.step_no + 1
             WHERE s.id = ?',
            [$stepRunId]
        )[0];

        if ($next['id'] === null) {
            $this->cancel((int) $next['enrollment_id'], 'finished', 'completed');
            return;
        }
        // روز = روز انجام مرحله + تأخیر؛ ساعت = ساعت شروع اجرا.
        $time = (new DateTimeImmutable($next['start_at']))->format('H:i:s');
        $due = new DateTimeImmutable($now->modify('+' . (int) $next['delay_days'] . ' days')->format('Y-m-d') . ' ' . $time);
        $this->schedule((int) $next['enrollment_id'], (int) $next['id'], $due);
    }

    private function schedule(int $enrollmentId, int $stepId, DateTimeImmutable $due): void
    {
        $this->run(
            'INSERT INTO scenario_step_runs (enrollment_id, step_id, due_at) VALUES (?, ?, ?)',
            [$enrollmentId, $stepId, $due->format('Y-m-d H:i:s')]
        );
    }

    /** توزیع یکنواخت تماس‌ها بین کاربران انتخاب‌شده. */
    private function nextAssignee(int $runId): ?int
    {
        $row = $this->rows(
            'SELECT a.user_id,
                    (SELECT COUNT(*) FROM scenario_step_runs s
                       JOIN contact_scenarios e ON e.id = s.enrollment_id
                      WHERE e.run_id = a.run_id AND s.assigned_user_id = a.user_id) AS load_count
             FROM scenario_run_assignees a WHERE a.run_id = ?
             ORDER BY load_count, a.user_id LIMIT 1',
            [$runId]
        );

        return $row ? (int) $row[0]['user_id'] : null;
    }

    /** کاربران مسئول باید فعال و در استان گروه باشند. */
    private function assertAssignees(array $ids, int $regionId): void
    {
        if (!$ids) {
            throw new InvalidArgumentException('برای مرحله تماس حداقل یک کاربر انتخاب کنید.');
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $valid = $this->rows(
            "SELECT u.id FROM users u
             WHERE u.id IN ($marks) AND u.status = 1 AND u.deleted_at IS NULL
               AND (EXISTS (SELECT 1 FROM user_regions g WHERE g.user_id = u.id AND g.region_id = ?)
                 OR EXISTS (SELECT 1 FROM branches b WHERE b.region_id = ? AND (b.id = u.user_branch_id
                        OR b.id IN (SELECT branch_id FROM user_branches x WHERE x.user_id = u.id))))",
            array_merge($ids, [$regionId, $regionId])
        );
        if (count($valid) !== count($ids)) {
            throw new InvalidArgumentException('برخی کاربران خارج از محدوده مکانی گروه هستند.');
        }
    }

    private function run(string $sql, array $params = []): mysqli_stmt
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params ?: null);

        return $stmt;
    }

    private function rows(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
