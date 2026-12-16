<?php

declare(strict_types=1);

final class TaskDeadlineSnapshotService
{
    private mysqli $db;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    /**
     * Freeze unanswered recipients for due report tasks.
     * Tasks remain open so late responses can still be recorded; the snapshot
     * is immutable and is not recalculated after late responses.
     */
    public function processDueTasks(int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));
        $stmt = $this->db->prepare(
            "SELECT id, creator_user_id
             FROM tasks
             WHERE deleted_at IS NULL
               AND task_kind = 'organizational'
               AND delivery_type = 'report'
               AND status IN ('active', 'awaiting_review')
               AND due_at IS NOT NULL
               AND due_at <= NOW()
               AND NOT EXISTS (
                    SELECT 1 FROM task_unanswered_snapshots s WHERE s.task_id = tasks.id
               )
             ORDER BY due_at, id
             LIMIT ?
             FOR UPDATE"
        );
        if (!$stmt) {
            throw new RuntimeException('آماده‌سازی فهرست تسک‌های سررسیدشده ناموفق بود: ' . $this->db->error);
        }
        $stmt->bind_param('i', $limit);

        $processed = 0;
        $createdSnapshots = 0;
        $errors = [];

        // Lock and process a bounded batch in one transaction.
        $this->db->begin_transaction();
        try {
            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            }
            $result = $stmt->get_result();
            $tasks = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
            $stmt->close();

            foreach ($tasks as $task) {
                $taskId = (int)$task['id'];
                $processed++;

                $existing = $this->fetchOne(
                    "SELECT id FROM task_unanswered_snapshots WHERE task_id = ? LIMIT 1",
                    [$taskId]
                );
                if ($existing) {
                    continue;
                }

                $this->execute(
                    "INSERT INTO task_unanswered_snapshots
                        (task_id, generated_by, snapshot_reason, snapshot_at)
                     VALUES (?, ?, 'deadline', NOW())",
                    'ii',
                    [$taskId, (int)$task['creator_user_id']]
                );
                $snapshotId = (int)$this->db->insert_id;

                $unanswered = $this->fetchAll(
                    "SELECT recipient_type, recipient_user_id, recipient_branch_id,
                            recipient_name_snapshot, recipient_role_snapshot, recipient_branch_snapshot
                     FROM task_recipients
                     WHERE task_id = ? AND is_active = 1 AND response_status = 'pending'",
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
                $createdSnapshots++;
            }

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            if (isset($stmt) && $stmt instanceof mysqli_stmt) {
                $stmt->close();
            }
            throw $e;
        }

        return [
            'processed_tasks' => $processed,
            'created_snapshots' => $createdSnapshots,
        ];
    }

    private function execute(string $sql, string $types, array $params): void
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) throw new RuntimeException('آماده‌سازی دستور دیتابیس ناموفق بود: ' . $this->db->error);
        if ($params) {
            $refs = [];
            foreach ($params as $key => $value) $refs[$key] = &$params[$key];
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
        if (!$stmt) throw new RuntimeException('آماده‌سازی پرس‌وجو ناموفق بود: ' . $this->db->error);
        if ($params) {
            $types = '';
            foreach ($params as $value) $types .= is_int($value) ? 'i' : 's';
            $refs = [];
            foreach ($params as $key => $value) $refs[$key] = &$params[$key];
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
