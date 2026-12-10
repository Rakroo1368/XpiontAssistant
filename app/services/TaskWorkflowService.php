<?php

declare(strict_types=1);

require_once __DIR__ . '/TaskScopeService.php';
require_once __DIR__ . '/TaskAudienceService.php';
require_once __DIR__ . '/TaskObserverService.php';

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
        if (!$this->scope->userRow($this->actorId)) {
            return false;
        }
        if ((int)$task['creator_user_id'] === $this->actorId) {
            return true;
        }

        $recipient = $this->fetchOne(
            "SELECT tr.id
             FROM task_recipients tr
             WHERE tr.task_id = ? AND tr.is_active = 1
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

        $observer = $this->fetchOne(
            "SELECT id FROM task_observers WHERE task_id = ? AND observer_user_id = ? LIMIT 1",
            [(int)$task['id'], $this->actorId]
        );
        return (bool)$observer;
    }

    public function submitResponse(int $taskId, string $responseText, bool $hasAttachments = false, ?int $recipientId = null, string $responseKind = 'report'): int
    {
        $this->assertActiveActor();
        $responseText = trim($responseText);
        if ($responseText === '' && !$hasAttachments) {
            throw new InvalidArgumentException('متن پاسخ یا حداقل یک فایل پیوست کنید.');
        }
        if (!in_array($responseKind, ['report', 'question'], true)) throw new InvalidArgumentException('نوع پاسخ معتبر نیست.');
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

            if ($recipientId !== null && $recipientId > 0) {
                $recipient = $this->fetchOne(
                    "SELECT * FROM task_recipients
                     WHERE id = ? AND task_id = ? AND is_active = 1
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
                    [$recipientId, $taskId, $this->actorId, $this->actorId, $this->actorId]
                );
            } else {
                $recipient = $this->fetchOne(
                    "SELECT * FROM task_recipients
                     WHERE task_id = ? AND is_active = 1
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
                     ORDER BY CASE WHEN recipient_type = 'individual' THEN 0 ELSE 1 END, id
                     LIMIT 1 FOR UPDATE",
                    [$taskId, $this->actorId, $this->actorId, $this->actorId]
                );
            }
            if (!$recipient) {
                throw new RuntimeException('شما مخاطب این تسک نیستید و امکان ثبت پاسخ ندارید.');
            }
            if ($recipient['recipient_type'] === 'branch' && $recipient['response_status'] === 'responded') {
                throw new RuntimeException('این شعبه قبلاً پاسخ خود را ثبت کرده است؛ پاسخ دوم برای گیرنده مشترک مجاز نیست.');
            }
$latest = $this->fetchOne(
                "SELECT id FROM task_responses
                 WHERE task_recipient_id = ? AND author_side = 'recipient'
                 ORDER BY id DESC LIMIT 1",
                [(int)$recipient['id']]
            );
            $supersedesId = $latest ? (int)$latest['id'] : null;

            $this->execute(
                "INSERT INTO task_responses
                    (task_recipient_id, submitted_by, response_type, response_kind, response_text, supersedes_response_id)
                 VALUES (?, ?, ?, ?, ?, ?)",
                'iisssi',
                [
                    (int)$recipient['id'],
                    $this->actorId,
                    $hasAttachments ? 'mixed' : 'text',
                    $responseKind,
                    $responseText !== '' ? $responseText : null,
                    $supersedesId,
                ]
            );
            $responseId = (int)$this->db->insert_id;

            $this->execute(
                "UPDATE task_recipients
                 SET response_status = 'responded',
                     response_user_id = ?,
                     first_responded_at = COALESCE(first_responded_at, NOW()),
                     execution_status = CASE WHEN execution_status = 'new' THEN 'tracking' ELSE execution_status END,
                     activity_version = activity_version + 1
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
                 WHERE task_id = ? AND is_active = 1 AND response_status = 'pending'",
                [$taskId]
            );
            if ((int)($pending['total'] ?? 0) === 0) {
                $this->execute(
                    "UPDATE tasks SET status = 'awaiting_review' WHERE id = ? AND status = 'active'",
                    'i',
                    [$taskId]
                );
            }

            // Notify only the task creator (never observers): a question or a report
            // from a recipient is a conversation between recipient and creator.
            if ((int)$task['creator_user_id'] !== $this->actorId) {
                $isQuestion = $responseKind === 'question';
                $this->execute(
                    "INSERT INTO task_notifications
                        (recipient_user_id, task_id, notification_type, title, message, scheduled_at, status)
                     VALUES (?, ?, ?, ?, ?, NOW(), 'pending')",
                    'iisss',
                    [
                        (int)$task['creator_user_id'],
                        $taskId,
                        $isQuestion ? 'task_question' : 'task_response',
                        (string)$task['title'],
                        $isQuestion
                            ? 'یکی از مخاطبان درباره این تسک سؤال ثبت کرده است.'
                            : 'یکی از مخاطبان پاسخ جدیدی برای این تسک ثبت کرده است.',
                    ]
                );
            }

            $this->db->commit();
            return $responseId;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    private function isActorRecipientMember(array $recipient): bool
    {
        if ($recipient['recipient_type'] === 'individual') {
            return (int)$recipient['recipient_user_id'] === $this->actorId;
        }
        return in_array((int)$recipient['recipient_branch_id'], $this->scope->branchIdsForUser($this->actorId), true);
    }

    /**
     * One chat message in a recipient's conversation, from either side.
     * - creator: allowed any time (task not deleted); notifies the recipient(s)
     * - recipient member: only while the task accepts responses; the first message of a
     *   still-pending recipient is a normal report (submitResponse) so statuses stay consistent
     * The kind (report|question) only drives the creator's notification text.
     */
    public function postThreadMessage(int $taskId, int $recipientId, string $text, string $kind = 'report', bool $hasAttachments = false): int
    {
        $this->assertActiveActor();
        $text = trim($text);
        if ($text === '' && !$hasAttachments) {
            throw new InvalidArgumentException('متن پیام یا حداقل یک فایل پیوست کنید.');
        }
        if (mb_strlen($text, 'UTF-8') > 50000) {
            throw new InvalidArgumentException('متن پیام بیش از حد مجاز است.');
        }
        if (!in_array($kind, ['report', 'question'], true)) {
            throw new InvalidArgumentException('نوع پیام معتبر نیست.');
        }

        $task = $this->fetchOne("SELECT * FROM tasks WHERE id = ? AND deleted_at IS NULL", [$taskId]);
        if (!$task) throw new RuntimeException('تسک موردنظر پیدا نشد.');
        $recipient = $this->fetchOne(
            "SELECT * FROM task_recipients WHERE id = ? AND task_id = ? AND is_active = 1",
            [$recipientId, $taskId]
        );
        if (!$recipient) throw new RuntimeException('مخاطب موردنظر در این تسک پیدا نشد.');

        $isCreator = (int)$task['creator_user_id'] === $this->actorId;
        if (!$isCreator) {
            if (!$this->isActorRecipientMember($recipient)) {
                throw new RuntimeException('شما اجازه ثبت پیام در این گفت‌وگو را ندارید.');
            }
            if (!in_array($task['status'], ['active', 'awaiting_review'], true)) {
                throw new RuntimeException('برای تسک بسته‌شده امکان ثبت پیام وجود ندارد.');
            }
            if ($task['delivery_type'] !== 'report') {
                throw new RuntimeException('این تسک صرفاً اطلاع‌رسانی است و پیام نمی‌پذیرد.');
            }
            if ($recipient['response_status'] === 'pending') {
                return $this->submitResponse($taskId, $text, $hasAttachments, $recipientId, $kind);
            }
        }

        $this->db->begin_transaction();
        try {
            $lastRecipientKind = $isCreator ? $this->fetchOne(
                "SELECT response_kind FROM task_responses
                 WHERE task_recipient_id = ? AND author_side = 'recipient' ORDER BY id DESC LIMIT 1",
                [$recipientId]
            ) : null;

            $this->execute(
                "INSERT INTO task_responses
                    (task_recipient_id, submitted_by, author_side, response_type, response_kind, response_text)
                 VALUES (?, ?, ?, ?, ?, ?)",
                'iissss',
                [
                    $recipientId,
                    $this->actorId,
                    $isCreator ? 'creator' : 'recipient',
                    $hasAttachments ? 'mixed' : 'text',
                    $isCreator ? 'report' : $kind,
                    $text !== '' ? $text : null,
                ]
            );
            $messageId = (int)$this->db->insert_id;

            if ($isCreator) {
                if ($recipient['recipient_type'] === 'individual') {
                    $notifyIds = [(int)$recipient['recipient_user_id']];
                } else {
                    $notifyIds = array_map('intval', array_column($this->fetchAll(
                        "SELECT DISTINCT u.id
                         FROM users u LEFT JOIN user_branches ub ON ub.user_id = u.id
                         WHERE u.status = 1 AND u.deleted_at IS NULL
                           AND (u.user_branch_id = ? OR ub.branch_id = ?)",
                        [(int)$recipient['recipient_branch_id'], (int)$recipient['recipient_branch_id']]
                    ), 'id'));
                }
                $answeredQuestion = $lastRecipientKind && $lastRecipientKind['response_kind'] === 'question';
                foreach (array_unique($notifyIds) as $userId) {
                    if ($userId <= 0 || $userId === $this->actorId) continue;
                    $this->execute(
                        "INSERT INTO task_notifications
                            (recipient_user_id, task_id, notification_type, title, message, scheduled_at, status)
                         VALUES (?, ?, ?, ?, ?, NOW(), 'pending')",
                        'iisss',
                        [
                            $userId,
                            $taskId,
                            $answeredQuestion ? 'task_question_answered' : 'task_response_comment',
                            (string)$task['title'],
                            $answeredQuestion
                                ? 'ثبت‌کننده تسک به سؤال شما پاسخ داده است.'
                                : 'ثبت‌کننده تسک در گفت‌وگوی شما پیام جدیدی ثبت کرده است.',
                        ]
                    );
                }
            } else {
                $this->execute(
                    "UPDATE task_recipients SET activity_version = activity_version + 1 WHERE id = ?",
                    'i',
                    [$recipientId]
                );
                $isQuestion = $kind === 'question';
                $this->execute(
                    "INSERT INTO task_notifications
                        (recipient_user_id, task_id, notification_type, title, message, scheduled_at, status)
                     VALUES (?, ?, ?, ?, ?, NOW(), 'pending')",
                    'iisss',
                    [
                        (int)$task['creator_user_id'],
                        $taskId,
                        $isQuestion ? 'task_question' : 'task_response',
                        (string)$task['title'],
                        $isQuestion
                            ? 'یکی از مخاطبان در گفت‌وگوی تسک سؤال ثبت کرده است.'
                            : 'یکی از مخاطبان در گفت‌وگوی تسک پاسخ جدیدی ثبت کرده است.',
                    ]
                );
            }

            $this->db->commit();
            return $messageId;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function updateExecutionStatus(int $taskId, int $recipientId, string $status): void
    {
        $this->assertActiveActor();
        if (!in_array($status, ['new', 'tracking', 'in_progress', 'done'], true)) {
            throw new InvalidArgumentException('وضعیت اجرای انتخاب‌شده معتبر نیست.');
        }

        $this->db->begin_transaction();
        try {
            $task = $this->fetchOne(
                "SELECT * FROM tasks WHERE id = ? AND deleted_at IS NULL FOR UPDATE",
                [$taskId]
            );
            if (!$task) throw new RuntimeException('تسک موردنظر پیدا نشد.');
            if (!in_array($task['status'], ['active', 'awaiting_review'], true)) {
                throw new RuntimeException('وضعیت اجرای تسک بسته‌شده قابل تغییر نیست.');
            }

            $recipient = $this->fetchOne(
                "SELECT * FROM task_recipients
                 WHERE id = ? AND task_id = ? AND is_active = 1
                 LIMIT 1 FOR UPDATE",
                [$recipientId, $taskId]
            );
            if (!$recipient) throw new RuntimeException('گیرنده فعال این تسک پیدا نشد.');

            $isAssigned = false;
            if ($recipient['recipient_type'] === 'individual') {
                $isAssigned = (int)$recipient['recipient_user_id'] === $this->actorId;
            } else {
                $isAssigned = in_array(
                    (int)$recipient['recipient_branch_id'],
                    $this->scope->branchIdsForUser($this->actorId),
                    true
                );
            }
            if (!$isAssigned) {
                throw new RuntimeException('شما اجازه تغییر وضعیت اجرای این مخاطب را ندارید.');
            }

            $before = [
                'execution_status' => $recipient['execution_status'],
                'completed_at' => $recipient['completed_at'],
            ];
            $activityVersionSql = $before['execution_status'] !== $status
                ? ', activity_version = activity_version + 1'
                : '';
            $this->execute(
                "UPDATE task_recipients
                 SET execution_status = ?,
                     completed_at = CASE WHEN ? = 'done' THEN COALESCE(completed_at, NOW()) ELSE NULL END{$activityVersionSql}
                 WHERE id = ?",
                'ssi',
                [$status, $status, $recipientId]
            );
            $this->execute(
                "INSERT INTO task_recipient_history
                    (task_recipient_id, actor_user_id, action, before_data, after_data)
                 VALUES (?, ?, 'execution_status_changed', ?, ?)",
                'iiss',
                [
                    $recipientId,
                    $this->actorId,
                    json_encode($before, JSON_UNESCAPED_UNICODE),
                    json_encode(['execution_status' => $status], JSON_UNESCAPED_UNICODE),                ]            );
            

            $this->notifyTaskObservers(
                $taskId,
                'task_observer_status',
                (string)$task['title'],
                'وضعیت اجرای یکی از مخاطبان این تسک تغییر کرد.',
                $this->actorId
            );

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Records every active recipient with the status they have at close time.
     * Membership of the "unanswered" list stays frozen (in_unanswered_list); only statuses are refreshed.
     */
    private function captureCloseSnapshot(int $taskId): void
    {
        $snapshot = $this->fetchOne(
            "SELECT id FROM task_unanswered_snapshots WHERE task_id = ? LIMIT 1",
            [$taskId]
        );
        $isNewSnapshot = !$snapshot;
        if ($isNewSnapshot) {
            $this->execute(
                "INSERT INTO task_unanswered_snapshots (task_id, generated_by, snapshot_reason, snapshot_at)
                 VALUES (?, ?, 'creator_closed', NOW())",
                'ii',
                [$taskId, $this->actorId]
            );
            $snapshotId = (int)$this->db->insert_id;
        } else {
            $snapshotId = (int)$snapshot['id'];
        }

        $recipients = $this->fetchAll(
            "SELECT recipient_type, recipient_user_id, recipient_branch_id, recipient_name_snapshot,
                    recipient_role_snapshot, recipient_branch_snapshot, response_status, execution_status
             FROM task_recipients
             WHERE task_id = ? AND is_active = 1",
            [$taskId]
        );
        $existing = [];
        foreach ($this->fetchAll(
            "SELECT id, recipient_type, recipient_user_id, recipient_branch_id
             FROM task_unanswered_snapshot_items WHERE snapshot_id = ?",
            [$snapshotId]
        ) as $row) {
            $existing[$row['recipient_type'] . ':' . (int)($row['recipient_user_id'] ?? $row['recipient_branch_id'])] = (int)$row['id'];
        }

        foreach ($recipients as $item) {
            $key = $item['recipient_type'] . ':' . (int)($item['recipient_user_id'] ?? $item['recipient_branch_id']);
            if (isset($existing[$key])) {
                $this->execute(
                    "UPDATE task_unanswered_snapshot_items
                     SET response_status = ?, execution_status = ?, status_captured_at = NOW()
                     WHERE id = ?",
                    'ssi',
                    [$item['response_status'], $item['execution_status'], $existing[$key]]
                );
                continue;
            }
            $inUnanswered = ($isNewSnapshot && $item['response_status'] === 'pending') ? 1 : 0;
            $this->execute(
                "INSERT INTO task_unanswered_snapshot_items
                    (snapshot_id, recipient_type, recipient_user_id, recipient_branch_id,
                     recipient_name_snapshot, recipient_role_snapshot, recipient_branch_snapshot,
                     response_status, execution_status, status_captured_at, in_unanswered_list)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)",
                'isiisssssi',
                [
                    $snapshotId,
                    $item['recipient_type'],
                    $item['recipient_user_id'] === null ? null : (int)$item['recipient_user_id'],
                    $item['recipient_branch_id'] === null ? null : (int)$item['recipient_branch_id'],
                    $item['recipient_name_snapshot'],
                    $item['recipient_role_snapshot'],
                    $item['recipient_branch_snapshot'],
                    $item['response_status'],
                    $item['execution_status'],
                    $inUnanswered,
                ]
            );
        }
    }

    public function closeTask(int $taskId, string $reason = ''): void
    {
        $this->assertActiveActor();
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
                 WHERE task_id = ? AND is_active = 1 AND response_status = 'pending'",
                [$taskId]
            );
            $pendingCount = (int)($pending['total'] ?? 0);
            if ($pendingCount > 0 && $reason === '') {
                throw new InvalidArgumentException('برای بستن تسک پیش از دریافت همه پاسخ‌ها، ثبت دلیل الزامی است.');
            }

            $this->captureCloseSnapshot($taskId);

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

            $this->notifyTaskObservers(
                $taskId,
                'task_observer_closed',
                (string)$task['title'],
                'این تسک توسط ثبت‌کننده بسته شد.',
                $this->actorId
            );

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function reopenTask(int $taskId, string $reason): void
    {
        $this->assertActiveActor();
        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('برای بازگشایی تسک، ثبت دلیل الزامی است.');
        }

        $this->db->begin_transaction();
        try {
            $task = $this->fetchOne(
                "SELECT * FROM tasks WHERE id = ? AND deleted_at IS NULL FOR UPDATE",
                [$taskId]
            );
            if (!$task) throw new RuntimeException('تسک موردنظر پیدا نشد.');
            if ((int)$task['creator_user_id'] !== $this->actorId) {
                throw new RuntimeException('فقط ثبت‌کننده تسک می‌تواند آن را بازگشایی کند.');
            }
            if ($task['status'] !== 'closed') {
                throw new RuntimeException('فقط تسک بسته‌شده قابل بازگشایی است.');
            }

            $this->execute(
                "UPDATE tasks
                 SET status = 'active', closed_by = NULL, closed_at = NULL, closed_reason = NULL
                 WHERE id = ?",
                'i',
                [$taskId]
            );

            $recipients = $this->fetchAll(
                "SELECT recipient_type, recipient_user_id, recipient_branch_id
                 FROM task_recipients
                 WHERE task_id = ? AND is_active = 1",
                [$taskId]
            );
            $notifyUsers = [];
            foreach ($recipients as $recipient) {
                if ($recipient['recipient_type'] === 'individual') {
                    $notifyUsers[(int)$recipient['recipient_user_id']] = true;
                } else {
                    $members = $this->fetchAll(
                        "SELECT DISTINCT u.id
                         FROM users u LEFT JOIN user_branches ub ON ub.user_id = u.id
                         WHERE u.status = 1 AND u.deleted_at IS NULL
                           AND (u.user_branch_id = ? OR ub.branch_id = ?)",
                        [(int)$recipient['recipient_branch_id'], (int)$recipient['recipient_branch_id']]
                    );
                    foreach ($members as $member) $notifyUsers[(int)$member['id']] = true;
                }
            }
            foreach (array_keys($notifyUsers) as $userId) {
                $this->execute(
                    "INSERT INTO task_notifications
                        (recipient_user_id, task_id, notification_type, title, message, scheduled_at, status)
                     VALUES (?, ?, 'task_reopened', ?, ?, NOW(), 'pending')",
                    'iiss',
                    [$userId, $taskId, (string)$task['title'], 'این تسک توسط ثبت‌کننده بازگشایی شده است.']
                );
            }

            $this->execute(
                "INSERT INTO task_history (task_id, actor_user_id, action, before_data, after_data, reason)
                 VALUES (?, ?, 'reopened', ?, ?, ?)",
                'iisss',
                [
                    $taskId,
                    $this->actorId,
                    json_encode([
                        'status' => $task['status'],
                        'closed_by' => $task['closed_by'],
                        'closed_at' => $task['closed_at'],
                        'closed_reason' => $task['closed_reason'],
                    ], JSON_UNESCAPED_UNICODE),
                    json_encode(['status' => 'active'], JSON_UNESCAPED_UNICODE),
                    $reason,
                ]
            );

            $this->notifyTaskObservers(
                $taskId,
                'task_observer_reopened',
                (string)$task['title'],
                'این تسک توسط ثبت‌کننده بازگشایی شد.',
                $this->actorId
            );

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function softDeleteTask(int $taskId, string $reason): void
    {
        $this->assertActiveActor();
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
                "UPDATE task_notifications SET status = 'cancelled'
                 WHERE task_id = ? AND status = 'pending'",
                'i',
                [$taskId]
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

    public function createFollowUpTask(int $originalTaskId, array $snapshotItemIds, array $input): int
    {
        $this->assertActiveActor();
        $snapshotItemIds = array_values(array_unique(array_filter(
            array_map('intval', $snapshotItemIds),
            static fn($id) => $id > 0
        )));
        if (!$snapshotItemIds) {
            throw new InvalidArgumentException('حداقل یک مخاطب از فهرست نهایی را انتخاب کنید.');
        }

        $purpose = (string)($input['purpose'] ?? 'followup');
        if (!in_array($purpose, ['followup', 'next_stage'], true)) {
            throw new InvalidArgumentException('نوع تسک جدید معتبر نیست.');
        }
        $title = trim((string)($input['title'] ?? ''));
        if ($title === '') {
            $title = ($purpose === 'next_stage' ? 'مرحله بعد: ' : 'پیگیری: ') . trim((string)($input['original_title'] ?? ''));
        }
        if ($title === '' || mb_strlen($title, 'UTF-8') > 200) {
            throw new InvalidArgumentException('عنوان تسک پیگیری الزامی و حداکثر ۲۰۰ کاراکتر است.');
        }
        $priority = (string)($input['priority'] ?? 'important');
        if (!in_array($priority, ['normal', 'important', 'urgent'], true)) {
            throw new InvalidArgumentException('اولویت تسک پیگیری معتبر نیست.');
        }
        $dueAt = $this->normalizeFollowUpDate($input['due_at'] ?? null);

        $this->db->begin_transaction();
        try {
            $original = $this->fetchOne(
                "SELECT * FROM tasks WHERE id = ? AND deleted_at IS NULL FOR UPDATE",
                [$originalTaskId]            );
            if (!$original) throw new RuntimeException('تسک اصلی پیدا نشد.');            if ((int)$original['creator_user_id'] !== $this->actorId) {
                throw new RuntimeException('فقط ثبت‌کننده تسک اصلی می‌تواند تسک پیگیری بسازد.');
            }
            $snapshot = $this->fetchOne(
                "SELECT * FROM task_unanswered_snapshots WHERE task_id = ? LIMIT 1",
                [$originalTaskId]
            );
            if (!$snapshot) {
                throw new RuntimeException('فهرست نهایی پاسخ‌نداده‌ها هنوز تثبیت نشده است.');
            }

            $placeholders = implode(',', array_fill(0, count($snapshotItemIds), '?'));
            $items = $this->fetchAll(
                "SELECT * FROM task_unanswered_snapshot_items
                 WHERE snapshot_id = ? AND id IN ({$placeholders})
                 ORDER BY id",
                array_merge([(int)$snapshot['id']], $snapshotItemIds)
            );
            if (count($items) !== count($snapshotItemIds)) {
                throw new InvalidArgumentException('فهرست انتخاب‌شده شامل مخاطبی خارج از snapshot نهایی است.');
            }

            $audienceService = new TaskAudienceService($this->db, $this->actorId);
            $eligibleUserIds = array_fill_keys(
                array_map('intval', array_column($audienceService->eligibleUsers((string)$original['task_kind'], ['unit_id' => (int)($original['target_unit_id'] ?? $original['creator_unit_id'] ?? 0)]), 'id')),
                true
            );
            $eligibleBranchIds = array_fill_keys(
                array_map('intval', array_column($audienceService->eligibleBranches((int)($original['target_unit_id'] ?? $original['creator_unit_id'] ?? 0)), 'id')),
                true
            );

            foreach ($items as $item) {
                if ($item['recipient_type'] === 'individual') {
                    if (!isset($eligibleUserIds[(int)$item['recipient_user_id']])) {
                        throw new RuntimeException('یکی از افراد انتخاب‌شده دیگر در محدوده مجاز ارجاع شما نیست.');
                    }
                    $active = $this->fetchOne(
                        "SELECT id FROM users WHERE id = ? AND status = 1 AND deleted_at IS NULL",
                        [(int)$item['recipient_user_id']]
                    );
                } else {
                    if (!isset($eligibleBranchIds[(int)$item['recipient_branch_id']])) {
                        throw new RuntimeException('یکی از شعب انتخاب‌شده دیگر در محدوده مجاز ارجاع شما نیست.');
                    }
                    $active = $this->fetchOne(
                        "SELECT id FROM branches WHERE id = ? AND is_active = 1",
                        [(int)$item['recipient_branch_id']]
                    );
                }
                if (!$active) {
                    throw new RuntimeException('یکی از مخاطبان snapshot دیگر فعال نیست؛ آن را از انتخاب پیگیری خارج کنید.');
                }
            }

            $creator = $this->scope->userRow($this->actorId);
            $creatorUnitId = (int)($creator['unit_id'] ?? 0);
            $creatorUnitId = $creatorUnitId > 0 ? $creatorUnitId : null;
            $targetUnitId = (int)($original['target_unit_id'] ?? $original['creator_unit_id'] ?? $creatorUnitId ?? 0);
            $this->execute(
                "INSERT INTO tasks
                    (creator_user_id, creator_unit_id, target_unit_id, task_kind, delivery_type, title,
                     description, priority, due_at, hierarchy_visibility, popup_enabled,
                     branch_response_policy, status)
                 VALUES (?, ?, ?, ?, 'report', ?, ?, ?, ?, 0, ?, 'any_member', 'active')",
                'iiisssssi',
                [
                    $this->actorId,
                    $creatorUnitId,
                    $targetUnitId > 0 ? $targetUnitId : null,
                    $original['task_kind'],
                    $title,
                    $input['description'] ?? (($purpose === 'next_stage' ? 'مرحله بعد تسک شماره ' : 'پیگیری تسک شماره ') . $originalTaskId),
                    $priority,
                    $dueAt,
                    !empty($original['popup_enabled']) ? 1 : 0,
                ]
            );
            $followupTaskId = (int)$this->db->insert_id;

            $notificationUsers = [];
            foreach ($items as $item) {
                if ($item['recipient_type'] === 'individual') {
                    $userId = (int)$item['recipient_user_id'];
                    $this->execute(
                        "INSERT INTO task_recipients
                            (task_id, recipient_type, recipient_user_id,
                             recipient_name_snapshot, recipient_role_snapshot,
                             recipient_branch_snapshot, response_status, execution_status)
                         VALUES (?, 'individual', ?, ?, ?, ?, 'pending', 'new')",
                        'iisss',
                        [
                            $followupTaskId,
                            $userId,
                            $item['recipient_name_snapshot'],
                            $item['recipient_role_snapshot'],
                            $item['recipient_branch_snapshot'],
                        ]
                    );
                    $notificationUsers[$userId] = true;
                } else {
                    $branchId = (int)$item['recipient_branch_id'];
                    $this->execute(
                        "INSERT INTO task_recipients
                            (task_id, recipient_type, recipient_branch_id,
                             recipient_name_snapshot, recipient_branch_snapshot,
                             response_status, execution_status)
                         VALUES (?, 'branch', ?, ?, ?, 'pending', 'new')",
                        'iiss',
                        [
                            $followupTaskId,
                            $branchId,
                            $item['recipient_name_snapshot'],
                            $item['recipient_branch_snapshot'],
                        ]
                    );
                    $members = $this->fetchAll(
                        "SELECT DISTINCT u.id
                         FROM users u LEFT JOIN user_branches ub ON ub.user_id = u.id
                         WHERE u.status = 1 AND u.deleted_at IS NULL
                           AND (u.user_branch_id = ? OR ub.branch_id = ?)",
                        [$branchId, $branchId]
                    );
                    foreach ($members as $member) $notificationUsers[(int)$member['id']] = true;
                }
            }

            foreach (array_keys($notificationUsers) as $userId) {
                $this->execute(
                    "INSERT INTO task_notifications
                        (recipient_user_id, task_id, notification_type, title, message, scheduled_at, status)
                     VALUES (?, ?, 'task_followup', ?, ?, NOW(), 'pending')",
                    'iiss',
                    [$userId, $followupTaskId, $title, 'یک تسک پیگیری برای شما ثبت شده است.']
                );
            }

            $this->execute(
                "INSERT INTO task_followups (original_task_id, followup_task_id, snapshot_id, purpose, created_by)
                 VALUES (?, ?, ?, ?, ?)",
                'iiisi',
                [$originalTaskId, $followupTaskId, (int)$snapshot['id'], $purpose, $this->actorId]
            );
            $this->execute(
                "INSERT INTO task_history (task_id, actor_user_id, action, before_data, after_data, reason)
                 VALUES (?, ?, 'created', NULL, ?, ?)",
                'iiss',
                [
                    $followupTaskId,
                    $this->actorId,
                    json_encode([
                        'follow_up_of_task_id' => $originalTaskId,
                        'snapshot_id' => (int)$snapshot['id'],
                        'snapshot_item_ids' => $snapshotItemIds,
                        'purpose' => $purpose,
                    ], JSON_UNESCAPED_UNICODE),
                    ($purpose === 'next_stage' ? 'مرحله بعد برای مخاطبان تسک شماره ' : 'پیگیری مخاطبان تسک شماره ') . $originalTaskId,
                ]
            );

            $this->db->commit();
            return $followupTaskId;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    private function normalizeFollowUpDate($value): ?string
    {
        if ($value === null || trim((string)$value) === '') return null;
        $raw = str_replace('T', ' ', trim((string)$value));
        if (preg_match('/^\\d{4}-\\d{2}-\\d{2} \\d{2}:\\d{2}$/', $raw)) $raw .= ':00';
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $raw);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m-d H:i:s') !== $raw) {
            throw new InvalidArgumentException('مهلت تسک پیگیری معتبر نیست.');
        }
        return $raw;
    }


    public function markRecipientRead(int $taskId, int $recipientId): void
    {
        $this->assertActiveActor();
        $task = $this->fetchOne(
            "SELECT creator_user_id FROM tasks WHERE id = ? AND deleted_at IS NULL",
            [$taskId]
        );
        if (!$task || (int)$task['creator_user_id'] !== $this->actorId) {
            throw new RuntimeException('فقط ثبت‌کننده تسک می‌تواند وضعیت مشاهده مخاطبان را تغییر دهد.');
        }
        $this->execute(
            "UPDATE task_recipients SET creator_read_version = activity_version WHERE id = ? AND task_id = ? AND is_active = 1",
            'ii',
            [$recipientId, $taskId]
        );
    }

    public function addResponseComment(int $taskId, int $responseId, string $comment): void
    {
        $this->assertActiveActor();
        $comment = trim($comment);
        if ($comment === '' || mb_strlen($comment, 'UTF-8') > 5000) {
            throw new InvalidArgumentException('متن پاسخ یا توضیح الزامی و حداکثر ۵۰۰۰ کاراکتر است.');
        }
        $task = $this->taskForActor($taskId);
        if ((int)$task['creator_user_id'] !== $this->actorId) {
            throw new RuntimeException('فقط ثبت‌کننده تسک می‌تواند به پاسخ مخاطب توضیح اضافه کند.');
        }
        $response = $this->fetchOne(
            "SELECT r.id, r.submitted_by, r.response_kind FROM task_responses r
             INNER JOIN task_recipients tr ON tr.id = r.task_recipient_id
             WHERE r.id = ? AND tr.task_id = ? AND tr.is_active = 1 LIMIT 1",
            [$responseId, $taskId]
        );
        if (!$response) throw new RuntimeException('پاسخ موردنظر متعلق به این تسک نیست.');
        $this->execute(
            "INSERT INTO task_response_comments (response_id, author_user_id, comment_text)
             VALUES (?, ?, ?)",
            'iis',
            [$responseId, $this->actorId, $comment]
        );
        // Notify only the recipient who wrote the response/question the creator answered;
        // observers are intentionally not notified of the conversation.
        if ((int)$response['submitted_by'] !== $this->actorId) {
            $isQuestion = $response['response_kind'] === 'question';
            $this->execute(
                "INSERT INTO task_notifications
                    (recipient_user_id, task_id, notification_type, title, message, scheduled_at, status)
                 VALUES (?, ?, ?, ?, ?, NOW(), 'pending')",
                'iisss',
                [
                    (int)$response['submitted_by'],
                    $taskId,
                    $isQuestion ? 'task_question_answered' : 'task_response_comment',
                    (string)$task['title'],
                    $isQuestion
                        ? 'ثبت‌کننده تسک به سؤال شما پاسخ داده است.'
                        : 'ثبت‌کننده تسک درباره پاسخ شما توضیح جدیدی ثبت کرده است.',
                ]
            );
        }
    }

    public function assertCanCreateEventForResponse(int $taskId, int $responseId): void
    {
        $this->assertActiveActor();
        $task = $this->taskForActor($taskId);
        $response = $this->fetchOne(
            "SELECT r.id, r.submitted_by, r.author_side FROM task_responses r
             INNER JOIN task_recipients tr ON tr.id = r.task_recipient_id
             WHERE r.id = ? AND tr.task_id = ? AND tr.is_active = 1 LIMIT 1",
            [$responseId, $taskId]
        );
        // Events are recorded by the recipient who wrote the response; the task creator never creates events.
        if (!$response || (string)($response['author_side'] ?? 'recipient') !== 'recipient'
            || (int)$response['submitted_by'] !== $this->actorId || (int)$task['creator_user_id'] === $this->actorId) {
            throw new RuntimeException('شما اجازه ایجاد ایونت برای این پاسخ را ندارید.');
        }
    }

    public function linkEventToResponse(int $taskId, int $responseId, int $eventId): void
    {
        $this->assertCanCreateEventForResponse($taskId, $responseId);
        $event = $this->fetchOne("SELECT id FROM events WHERE id = ? AND creator_user_id = ? AND deleted_at IS NULL", [$eventId, $this->actorId]);
        if (!$event) throw new RuntimeException('ایونت معتبر یا متعلق به شما نیست.');
        $existingLink = $this->fetchOne(
            "SELECT response_id FROM task_response_events WHERE response_id = ? AND event_id = ? LIMIT 1",
            [$responseId, $eventId]
        );
        if (!$existingLink) {
            $this->execute(
                "INSERT IGNORE INTO task_response_events (response_id, event_id) VALUES (?, ?)",
                'ii',
                [$responseId, $eventId]
            );
            $this->execute(
                "UPDATE task_recipients tr
                 INNER JOIN task_responses r ON r.task_recipient_id = tr.id
                 INNER JOIN tasks t ON t.id = tr.task_id
                 SET tr.activity_version = tr.activity_version + 1
                 WHERE r.id = ? AND tr.task_id = ? AND t.creator_user_id <> ?",
                'iii',
                [$responseId, $taskId, $this->actorId]
            );
        }
    }

    private function notifyTaskObservers(int $taskId, string $type, string $title, string $message, int $excludeUserId = 0): void
    {
        (new TaskObserverService($this->db, $this->actorId))->notifyTaskObservers(
            $taskId,
            $type,
            $title,
            $message,
            $excludeUserId > 0 ? [$excludeUserId] : []
        );
    }

    public function taskDetail(int $taskId): array
    {
        $task = $this->taskForActor($taskId);
        $isCreator = (int)$task['creator_user_id'] === $this->actorId;
        $recipientOrder = $isCreator ? "tr.activity_version > tr.creator_read_version DESC, " : "";
        $recipients = $this->fetchAll(
            "SELECT tr.*,
                    CASE WHEN tr.activity_version > tr.creator_read_version THEN 1 ELSE 0 END AS creator_unread,
                    responder.full_name AS response_user_name,
                    (SELECT COUNT(*) FROM task_responses rr
                     WHERE rr.task_recipient_id = tr.id AND rr.supersedes_response_id IS NOT NULL) AS response_change_count,
                    (SELECT MAX(rr.created_at) FROM task_responses rr
                     WHERE rr.task_recipient_id = tr.id AND rr.supersedes_response_id IS NOT NULL) AS last_response_change_at,
                    (SELECT MAX(rr.created_at) FROM task_responses rr
                     WHERE rr.task_recipient_id = tr.id AND rr.author_side = 'recipient') AS last_response_at
             FROM task_recipients tr
             LEFT JOIN users responder ON responder.id = tr.response_user_id
             WHERE tr.task_id = ?
             ORDER BY {$recipientOrder}response_change_count DESC, last_response_change_at DESC, tr.recipient_type, tr.recipient_name_snapshot, tr.id",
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
        $responseIds = array_map('intval', array_column($responses, 'id'));
        if ($responseIds) {
            $marks = implode(',', array_fill(0, count($responseIds), '?'));
            $comments = $this->fetchAll(
                "SELECT c.*, u.full_name AS author_name
                 FROM task_response_comments c
                 INNER JOIN users u ON u.id = c.author_user_id
                 WHERE c.response_id IN ({$marks})
                 ORDER BY c.created_at, c.id",
                $responseIds
            );
            $commentsByResponse = [];
            foreach ($comments as $comment) $commentsByResponse[(int)$comment['response_id']][] = $comment;
            foreach ($responses as &$responseRow) {
                $responseRow['comments'] = $commentsByResponse[(int)$responseRow['id']] ?? [];
            }
            unset($responseRow);
            $responseEvents = $this->fetchAll(
                "SELECT re.response_id, e.id AS event_id, e.title, e.occurred_at
                 FROM task_response_events re                 INNER JOIN events e ON e.id = re.event_id AND e.deleted_at IS NULL
                 WHERE re.response_id IN ({$marks})
                 ORDER BY e.occurred_at DESC",                $responseIds
            );
            $eventsByResponse = [];
            foreach ($responseEvents as $eventRow) $eventsByResponse[(int)$eventRow['response_id']][] = $eventRow;
            foreach ($responses as &$responseRow) {
                $responseRow['events'] = $eventsByResponse[(int)$responseRow['id']] ?? [];
            }
            unset($responseRow);
        }

        $observers = $isCreator ? $this->fetchAll(
            "SELECT observer_user_id, observer_type, observer_name_snapshot, observer_role_snapshot
             FROM task_observers WHERE task_id = ? ORDER BY observer_type, observer_name_snapshot",
            [$taskId]
        ) : [];
        $snapshot = $isCreator ? $this->fetchOne(
            "SELECT * FROM task_unanswered_snapshots WHERE task_id = ? LIMIT 1",
            [$taskId]
        ) : null;
        $snapshotItems = $snapshot ? $this->fetchAll(
            "SELECT * FROM task_unanswered_snapshot_items WHERE snapshot_id = ? ORDER BY id",
            [(int)$snapshot['id']]
        ) : [];
        $followups = $isCreator ? $this->fetchAll(
            "SELECT t.id, t.title, t.status, t.created_at, f.purpose
             FROM task_followups f
             INNER JOIN tasks t ON t.id = f.followup_task_id
             WHERE f.original_task_id = ? AND t.deleted_at IS NULL
             ORDER BY f.created_at DESC",
            [$taskId]
        ) : [];
        $myRecipientIds = [];
        $respondableRecipientIds = [];
        $respondableRecipients = [];
        $updateableRecipients = [];
        foreach ($recipients as $recipient) {
            if (empty($recipient['is_active'])) continue;
            $isMyIndividual = $recipient['recipient_type'] === 'individual'
                && (int)$recipient['recipient_user_id'] === $this->actorId;
            $isMyBranch = $recipient['recipient_type'] === 'branch'
                && in_array((int)$recipient['recipient_branch_id'], $this->scope->branchIdsForUser($this->actorId), true);
            if ($isMyIndividual || $isMyBranch) {
                $myRecipientIds[] = (int)$recipient['id'];
                $updateableRecipients[] = $recipient;
                if ($recipient['recipient_type'] === 'individual' || $recipient['response_status'] === 'pending') {
                    $respondableRecipientIds[] = (int)$recipient['id'];
                    $respondableRecipients[] = $recipient;
                }
            }
        }
        $isRecipient = (bool)$myRecipientIds;
        $isObserver = !$isCreator && !$isRecipient && (bool)$this->fetchOne(
            "SELECT id FROM task_observers WHERE task_id = ? AND observer_user_id = ? LIMIT 1",
            [$taskId, $this->actorId]
        );

        if (!$isCreator && !$isObserver) {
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
            'is_observer' => $isObserver,
            'read_only_observer' => $isObserver,
            'observers' => $observers,
            'is_observer' => $isObserver,
            'read_only_observer' => $isObserver,
            'can_respond' => (bool)$respondableRecipientIds && $task['delivery_type'] === 'report' && in_array($task['status'], ['active', 'awaiting_review'], true),
            'respondable_recipients' => $respondableRecipients,
            'updateable_recipients' => $updateableRecipients,
            'can_update_execution' => (bool)$updateableRecipients && in_array($task['status'], ['active', 'awaiting_review'], true),
            'can_close' => $isCreator && in_array($task['status'], ['active', 'awaiting_review'], true),
            'can_reopen' => $isCreator && $task['status'] === 'closed',
            'can_edit' => $isCreator && in_array($task['status'], ['active', 'awaiting_review'], true),
            'can_delete' => $isCreator,
            'followups' => $followups,
            'snapshot' => $snapshot,
            'snapshot_items' => $snapshotItems,
        ];
    }

    private function assertActiveActor(): void
    {
        if (!$this->scope->userRow($this->actorId)) {
            throw new RuntimeException('حساب کاربری فعال برای انجام این عملیات پیدا نشد.');
        }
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