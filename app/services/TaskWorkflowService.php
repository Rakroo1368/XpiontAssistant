<?php

declare(strict_types=1);

require_once __DIR__ . '/TaskScopeService.php';

final class TaskWorkflowService
{
    private mysqli $db;
    private int $actorId;
    private TaskScopeService $scope;

    public function __construct(mysqli $db, ?int $actorId = null)
    {
        $this->db = $db;
        $this->scope = new TaskScopeService($db, $actorId);
        $this->actorId = $this->scope->actorId();
    }

    public function taskForActor(int $taskId): array
    {
        $task = $this->fetchOne(
            "SELECT t.*, creator.full_name AS creator_name
             FROM tasks t
             INNER JOIN users creator ON creator.id = t.creator_user_id
             WHERE t.id = ? AND t.deleted_at IS NULL LIMIT 1",
            [$taskId]
        );
        if (!$task) {
            throw new RuntimeException('تسک موردنظر پیدا نشد.');
        }

        if ($this->canAccessTask($task)) {
            return $task;
        }
        throw new RuntimeException('شما به این تسک دسترسی ندارید.');
    }

    public function canAccessTask(array $task): bool
    {
        if ((int)$task['creator_user_id'] === $this->actorId) {
            return true;
        }

        $recipient = $this->fetchOne(
            "SELECT tr.id
             FROM task_recipients tr
             WHERE tr.task_id = ?
               AND (
                    (tr.recipient_type = 'individual' AND tr.recipient_user_id = ?)
                    OR
                    (tr.recipient_type = 'branch' AND tr.recipient_branch_id IN (
                        SELECT assigned.branch_id
                        FROM (
                            SELECT user_branch_id AS branch_id
                            FROM users
                            WHERE id = ? AND user_branch_id IS NOT NULL
                            UNION
                            SELECT branch_id FROM user_branches WHERE user_id = ?
                        ) assigned
                    ))
               )
             LIMIT 1",
            [(int)$task['id'], $this->actorId, $this->actorId, $this->actorId]
        );
        if ($recipient) {
            return true;
        }

        return $this->scope->canObserveTask($task);
    }

    public function submitResponse(int $taskId, string $responseText): int
    {
        $responseText = trim($responseText);
        if ($responseText === '') {
            throw new InvalidArgumentException('متن پاسخ را وارد کنید.');
        }
        if (mb_strlen($responseText, 'UTF-8') > 50000) {
            throw new InvalidArgumentException('متن پاسخ بیش از حد مجاز است.');
        }

        $this->db->begin_transaction();
        try {
            $task = $this->fetchOne(
                "SELECT * FROM tasks WHERE id = ? AND deleted_at IS NULL FOR UPDATE",
                [$taskId]
            );
            if (!$task) {
                throw new RuntimeException('تسک موردنظر پیدا نشد.');
            }
            if (!in_array($task['status'], ['active', 'awaiting_review'], true)) {
                throw new RuntimeException('برای تسک بسته‌شده امکان ثبت پاسخ وجود ندارد.');
            }
            if ($task['delivery_type'] !== 'report') {
                throw new RuntimeException('این تسک صرفاً اطلاع‌رسانی است و پاسخ نمی‌پذیرد.');
            }

            $recipient = $this->fetchOne(
                "SELECT * FROM task_recipients
                 WHERE task_id = ?
                   AND (
                        (recipient_type = 'individual' AND recipient_user_id = ?)
                        OR
                        (recipient_type = 'branch' AND recipient_branch_id IN (
                            SELECT assigned.branch_id
                            FROM (
                                SELECT user_branch_id AS branch_id
                                FROM users
                                WHERE id = ? AND user_branch_id IS NOT NULL
                                UNION
                                SELECT branch_id FROM user_branches WHERE user_id = ?
                            ) assigned
                        ))
                   )
                 LIMIT 1 FOR UPDATE",
                [$taskId, $this->actorId, $this->actorId, $this->actorId]
            );
            if (!$recipient) {
                throw new RuntimeException('شما مخاطب این تسک نیستید و امکان ثبت پاسخ ندارید.');
            }
            if ($recipient['recipient_type'] === 'branch' && $task['branch_response_policy'] === 'manager_only') {
                $branchId = (int)$recipient['recipient_branch_id'];
                $members = $this->fetchAll(
                    "SELECT DISTINCT u.id
                     FROM users u
                     LEFT JOIN user_branches ub ON ub.user_id = u.id
                     WHERE u.status = 1 AND u.deleted_at IS NULL
                       AND (u.user_branch_id = ? OR ub.branch_id = ?)
                       AND u.id <> ?",
                    [$branchId, $branchId, $this->actorId]
                );
                $isAuthorizedManager = false;
                foreach ($members as $member) {
                    if ($this->scope->isRoleAncestorOfUser($this->actorId, (int)$member['id'])) {
                        $isAuthorizedManager = true;
                        break;
                    }
                }
                if (!$isAuthorizedManager) {
                    throw new RuntimeException('طبق سیاست این تسک، فقط مدیر یا جانشین مجاز شعبه می‌تواند پاسخ دهد.');
                }
            }

            $latest = $this->fetchOne(
                "SELECT id FROM task_responses
                 WHERE task_recipient_id = ?
                 ORDER BY id DESC LIMIT 1",
                [(int)$recipient['id']]
            );
            $supersedesId = $latest ? (int)$latest['id'] : null;

            $this->execute(
                "INSERT INTO task_responses
                    (task_recipient_id, submitted_by, response_type, response_text, supersedes_response_id)
                 VALUES (?, ?, 'text', ?, ?)",
                'iisi',
                [(int)$recipient['id'], $this->actorId, $responseText, $supersedesId]
            );
            $responseId = (int)$this->db->insert_id;

            $this->execute(
                "UPDATE task_recipients
                 SET response_status = 'responded',
                     response_user_id = ?,
                     first_responded_at = COALESCE(first_responded_at, NOW()),
                     execution_status = CASE WHEN execution_status = 'new' THEN 'tracking' ELSE execution_status END
                 WHERE id = ?",
                'ii',
                [$this->actorId, (int)$recipient['id']]
            );

            $this->execute(
                "INSERT INTO task_recipient_history
                    (task_recipient_id, actor_user_id, action, before_data, after_data)
                 VALUES (?, ?, 'response_submitted', NULL, ?)",
                'iis',
                [
                    (int)$recipient['id'],
                    $this->actorId,
                    json_encode(['response_id' => $responseId, 'supersedes_response_id' => $supersedesId], JSON_UNESCAPED_UNICODE),
                ]
            );

            $pending = $this->fetchOne(
                "SELECT COUNT(*) AS total
                 FROM task_recipients
                 WHERE task_id = ? AND response_status = 'pending'",
                [$taskId]
            );
            if ((int)($pending['total'] ?? 0) === 0) {
                $this->execute(
                    "UPDATE tasks SET status = 'awaiting_review' WHERE id = ? AND status = 'active'",
                    'i',
                    [$taskId]
                );
            }

            $this->db->commit();
            return $responseId;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function closeTask(int $taskId, string $reason = ''): void
    {
        $reason = trim($reason);
        $this->db->begin_transaction();
        try {
            $task = $this->fetchOne(
                "SELECT * FROM tasks WHERE id = ? AND deleted_at IS NULL FOR UPDATE",
                [$taskId]
            );
            if (!$task) {
                throw new RuntimeException('تسک موردنظر پیدا نشد.');
            }
            if ((int)$task['creator_user_id'] !== $this->actorId) {
                throw new RuntimeException('فقط ثبت‌کننده تسک می‌تواند آن را نهایی و بسته کند.');
            }
            if (!in_array($task['status'], ['active', 'awaiting_review'], true)) {
                throw new RuntimeException('وضعیت فعلی تسک اجازه بستن آن را نمی‌دهد.');
            }

            $pending = $this->fetchOne(
                "SELECT COUNT(*) AS total
                 FROM task_recipients
                 WHERE task_id = ? AND response_status = 'pending'",
                [$taskId]
            );
            $pendingCount = (int)($pending['total'] ?? 0);
            if ($pendingCount > 0 && $reason === '') {
                throw new InvalidArgumentException('برای بستن تسک پیش از دریافت همه پاسخ‌ها، ثبت دلیل الزامی است.');
            }

            $snapshot = $this->fetchOne(
                "SELECT id FROM task_unanswered_snapshots WHERE task_id = ? LIMIT 1",
                [$taskId]
            );
            if (!$snapshot) {
                $this->execute(
                    "INSERT INTO task_unanswered_snapshots
                        (task_id, generated_by, snapshot_reason, snapshot_at)
                     VALUES (?, ?, 'creator_closed', NOW())",
                    'ii',
                    [$taskId, $this->actorId]
                );
                $snapshotId = (int)$this->db->insert_id;

                $unanswered = $this->fetchAll(
                    "SELECT recipient_type, recipient_user_id, recipient_branch_id,
                            recipient_name_snapshot, recipient_role_snapshot, recipient_branch_snapshot
                     FROM task_recipients
                     WHERE task_id = ? AND response_status = 'pending'",
                    [$taskId]
                );
                foreach ($unanswered as $item) {
                    $this->execute(
                        "INSERT INTO task_unanswered_snapshot_items
                            (snapshot_id, recipient_type, recipient_user_id, recipient_branch_id,
                             recipient_name_snapshot, recipient_role_snapshot, recipient_branch_snapshot)
                         VALUES (?, ?, ?, ?, ?, ?, ?)",
                        'isiisss',
                        [
                            $snapshotId,
                            $item['recipient_type'],
                            $item['recipient_user_id'] === null ? null : (int)$item['recipient_user_id'],
                            $item['recipient_branch_id'] === null ? null : (int)$item['recipient_branch_id'],
                            $item['recipient_name_snapshot'],
                            $item['recipient_role_snapshot'],
                            $item['recipient_branch_snapshot'],
                        ]
                    );
                }
            }

            $this->execute(
                "UPDATE tasks
                 SET status = 'closed', closed_by = ?, closed_at = NOW(), closed_reason = ?
                 WHERE id = ?",
                'isi',
                [$this->actorId, $reason !== '' ? $reason : null, $taskId]
            );
            $this->execute(
                "INSERT INTO task_history (task_id, actor_user_id, action, before_data, after_data, reason)
                 VALUES (?, ?, 'closed', ?, ?, ?)",
                'iisss',
                [
                    $taskId,
                    $this->actorId,
                    json_encode(['status' => $task['status']], JSON_UNESCAPED_UNICODE),
                    json_encode(['status' => 'closed', 'unanswered_count' => $pendingCount], JSON_UNESCAPED_UNICODE),
                    $reason !== '' ? $reason : null,
                ]
            );

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function softDeleteTask(int $taskId, string $reason): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('برای حذف نرم تسک، ثبت دلیل الزامی است.');
        }

        $this->db->begin_transaction();
        try {
            $task = $this->fetchOne(
                "SELECT * FROM tasks WHERE id = ? AND deleted_at IS NULL FOR UPDATE",
                [$taskId]
            );
            if (!$task) {
                throw new RuntimeException('تسک موردنظر پیدا نشد.');
            }
            if ((int)$task['creator_user_id'] !== $this->actorId) {
                throw new RuntimeException('فقط ثبت‌کننده تسک می‌تواند آن را حذف کند.');
            }

            $this->execute(
                "UPDATE tasks SET deleted_by = ?, deleted_at = NOW() WHERE id = ?",
                'ii',
                [$this->actorId, $taskId]
            );
            $this->execute(
                "INSERT INTO task_history (task_id, actor_user_id, action, before_data, after_data, reason)
                 VALUES (?, ?, 'soft_deleted', ?, ?, ?)",
                'iisss',
                [
                    $taskId,
                    $this->actorId,
                    json_encode(['deleted_at' => null], JSON_UNESCAPED_UNICODE),
                    json_encode(['deleted_at' => date('Y-m-d H:i:s')], JSON_UNESCAPED_UNICODE),
                    $reason,
                ]
            );
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function taskDetail(int $taskId): array
    {
        $task = $this->taskForActor($taskId);
        $recipients = $this->fetchAll(
            "SELECT tr.*,
                    responder.full_name AS response_user_name
             FROM task_recipients tr
             LEFT JOIN users responder ON responder.id = tr.response_user_id
             WHERE tr.task_id = ?
             ORDER BY tr.recipient_type, tr.recipient_name_snapshot, tr.id",
            [$taskId]
        );

        $responses = $this->fetchAll(
            "SELECT r.*, u.full_name AS submitter_name
             FROM task_responses r
             INNER JOIN task_recipients tr ON tr.id = r.task_recipient_id
             INNER JOIN users u ON u.id = r.submitted_by
             WHERE tr.task_id = ?
             ORDER BY r.created_at, r.id",
            [$taskId]
        );

        $isCreator = (int)$task['creator_user_id'] === $this->actorId;
        $myRecipientIds = [];
        foreach ($recipients as $recipient) {
            $isMyIndividual = $recipient['recipient_type'] === 'individual'
                && (int)$recipient['recipient_user_id'] === $this->actorId;
            $isMyBranch = $recipient['recipient_type'] === 'branch'
                && in_array((int)$recipient['recipient_branch_id'], $this->scope->branchIdsForUser($this->actorId), true);
            if ($isMyIndividual || $isMyBranch) {
                $myRecipientIds[] = (int)$recipient['id'];
            }
        }
        $isRecipient = (bool)$myRecipientIds;

        if (!$isCreator) {
            $recipients = array_values(array_filter(
                $recipients,
                static fn($recipient) => in_array((int)$recipient['id'], $myRecipientIds, true)
            ));
            $responses = array_values(array_filter(
                $responses,
                static fn($response) => in_array((int)$response['task_recipient_id'], $myRecipientIds, true)
            ));
        }

        return [
            'task' => $task,
            'recipients' => $recipients,
            'responses' => $responses,
            'is_creator' => $isCreator,
            'is_recipient' => $isRecipient,
            'can_respond' => $isRecipient && $task['delivery_type'] === 'report' && in_array($task['status'], ['active', 'awaiting_review'], true),
            'can_close' => $isCreator && in_array($task['status'], ['active', 'awaiting_review'], true),
            'can_delete' => $isCreator,
            'read_only_observer' => !$isCreator && !$isRecipient,
        ];
    }

    private function execute(string $sql, string $types, array $params): void
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('آماده‌سازی دستور دیتابیس ناموفق بود: ' . $this->db->error);
        }
        if ($params) {
            $refs = [];
            foreach ($params as $key => $value) {
                $refs[$key] = &$params[$key];
            }
            if (!$stmt->bind_param($types, ...$refs)) {
                $error = $stmt->error;
                $stmt->close();
                throw new RuntimeException('اتصال پارامترها ناموفق بود: ' . $error);
            }
        }
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException('اجرای دستور دیتابیس ناموفق بود: ' . $error);
        }
        $stmt->close();
    }

    private function fetchOne(string $sql, array $params): ?array
    {
        $rows = $this->fetchAll($sql, $params);
        return $rows[0] ?? null;
    }

    private function fetchAll(string $sql, array $params): array
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('آماده‌سازی پرس‌وجو ناموفق بود: ' . $this->db->error);
        }
        if ($params) {
            $types = '';
            foreach ($params as $value) {
                $types .= is_int($value) ? 'i' : (is_null($value) ? 's' : 's');
            }
            $refs = [];
            foreach ($params as $key => $value) {
                $refs[$key] = &$params[$key];
            }
            $stmt->bind_param($types, ...$refs);
        }
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException('اجرای پرس‌وجو ناموفق بود: ' . $error);
        }
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }
}
