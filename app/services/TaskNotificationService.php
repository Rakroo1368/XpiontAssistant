<?php

declare(strict_types=1);

require_once __DIR__ . '/TaskScopeService.php';

final class TaskNotificationService
{
    private mysqli $db;
    private int $userId;

    public function __construct(mysqli $db, ?int $userId = null)
    {
        $this->db = $db;
        $this->userId = $userId ?? (int)($_SESSION['user_id'] ?? 0);
        if ($this->userId <= 0) throw new RuntimeException('کاربر واردشده معتبر نیست.');
    }

    /** اعلان‌های زمان‌بندی‌شده (یادآوری‌ها) تا رسیدن زمانشان دیده نمی‌شوند؛ زمان با ساعت PHP (Asia/Tehran) سنجیده می‌شود. */
    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    public function unreadCount(): int
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM task_notifications n
             WHERE n.recipient_user_id = ? AND n.scheduled_at <= ? AND n.read_at IS NULL AND n.status <> 'cancelled'
               AND (
                n.task_id IS NULL
                 OR EXISTS (
                    SELECT 1 FROM tasks nt
                    WHERE nt.id = n.task_id AND nt.creator_user_id = n.recipient_user_id
                      AND nt.deleted_at IS NULL
                 )
                 OR EXISTS (SELECT 1 FROM task_observers tob WHERE tob.task_id = n.task_id AND tob.observer_user_id = n.recipient_user_id)
                 OR EXISTS (
                    SELECT 1 FROM task_recipients tr
                    WHERE tr.task_id = n.task_id AND tr.is_active = 1
                      AND (
                            (tr.recipient_type = 'individual' AND tr.recipient_user_id = n.recipient_user_id)
                            OR
                            (tr.recipient_type = 'branch' AND " . TaskScopeService::branchRecipientAccessSql('tr', 'n.recipient_user_id') . " AND (
                                tr.recipient_branch_id = (
                                    SELECT u.user_branch_id FROM users u
                                    WHERE u.id = n.recipient_user_id
                                      AND u.status = 1 AND u.deleted_at IS NULL
                                    LIMIT 1
                                )
                                OR EXISTS (
                                    SELECT 1 FROM user_branches ub
                                    WHERE ub.user_id = n.recipient_user_id
                                      AND ub.branch_id = tr.recipient_branch_id
                                )
                            ))
                      )
                )
            )",
            [$this->userId, $this->now()]
        );
        return (int)($row['total'] ?? 0);
    }

    /**
     * Paged notification list. $state: 'all' | 'unread' | 'read'.
     * $search is matched in the database against title, message and related task/event title.
     * Fetches $limit + 1 rows so callers can tell whether more rows exist (see listPage()).
     */
    public function list(int $limit = 100, int $offset = 0, string $search = '', string $state = 'all'): array
    {
        $limit = max(1, min(300, $limit));
        $offset = max(0, $offset);
        $params = [$this->userId, $this->now()];
        $extra = ' AND n.scheduled_at <= ?';
        if ($state === 'unread') $extra .= ' AND n.read_at IS NULL';
        elseif ($state === 'read') $extra .= ' AND n.read_at IS NOT NULL';
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . strtr(mb_substr($search, 0, 100, 'UTF-8'), ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']) . '%';
            $extra .= ' AND (n.title LIKE ? OR n.message LIKE ? OR t.title LIKE ? OR e.title LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        return $this->fetchAll(
            "SELECT n.id, n.task_id, n.event_id, n.notification_type,
                    n.title, n.message, n.scheduled_at, n.sent_at, n.read_at,
                    n.status, t.title AS task_title, e.title AS event_title
             FROM task_notifications n
             LEFT JOIN tasks t ON t.id = n.task_id
             LEFT JOIN events e ON e.id = n.event_id
             WHERE n.recipient_user_id = ? AND n.status <> 'cancelled'
               AND (
                    n.task_id IS NULL
                 OR EXISTS (
                    SELECT 1 FROM tasks nt
                    WHERE nt.id = n.task_id AND nt.creator_user_id = n.recipient_user_id
                      AND nt.deleted_at IS NULL
                 )
                 OR EXISTS (SELECT 1 FROM task_observers tob WHERE tob.task_id = n.task_id AND tob.observer_user_id = n.recipient_user_id)
                 OR EXISTS (
                        SELECT 1
                        FROM task_recipients tr
                        WHERE tr.task_id = n.task_id AND tr.is_active = 1
                          AND (
                                (tr.recipient_type = 'individual' AND tr.recipient_user_id = n.recipient_user_id)
                                OR
                                (tr.recipient_type = 'branch' AND " . TaskScopeService::branchRecipientAccessSql('tr', 'n.recipient_user_id') . " AND (
                                    tr.recipient_branch_id = (
                                        SELECT u.user_branch_id FROM users u
                                        WHERE u.id = n.recipient_user_id
                                          AND u.status = 1 AND u.deleted_at IS NULL
                                        LIMIT 1
                                    )
                                    OR EXISTS (
                                        SELECT 1 FROM user_branches ub
                                        WHERE ub.user_id = n.recipient_user_id
                                          AND ub.branch_id = tr.recipient_branch_id
                                    )
                                ))
                          )
                    )
               )
               {$extra}
             ORDER BY n.scheduled_at DESC, n.id DESC
             LIMIT {$limit} OFFSET {$offset}",
            $params
        );
    }

    /** One page of $pageSize rows plus a has_more flag. */
    public function listPage(int $offset = 0, string $search = '', string $state = 'all', int $pageSize = 20): array
    {
        $pageSize = max(1, min(100, $pageSize));
        $rows = $this->list($pageSize + 1, $offset, $search, $state);
        $hasMore = count($rows) > $pageSize;
        if ($hasMore) array_pop($rows);
        return ['items' => $rows, 'has_more' => $hasMore, 'next_offset' => $offset + count($rows)];
    }

    public function recipientTasks(int $limit = 200): array
    {
        $limit = max(1, min(300, $limit));
        return $this->fetchAll(
            "SELECT t.id, MAX(t.title) AS title, MAX(t.description) AS description,
                    MAX(t.priority) AS priority, MAX(t.due_at) AS due_at, MAX(t.status) AS status,
                    MAX(t.delivery_type) AS delivery_type,
                    CASE
                        WHEN MIN(CASE WHEN tr.response_status = 'pending' THEN 0 ELSE 1 END) = 0 THEN 'pending'
                        WHEN MAX(CASE WHEN tr.response_status = 'responded' THEN 1 ELSE 0 END) = 1 THEN 'responded'
                        ELSE 'not_required'
                    END AS response_status,
                    MAX(tr.execution_status) AS execution_status,
                    MAX(creator.full_name) AS creator_name,
                    MIN(CASE WHEN tr.response_status = 'pending' THEN 0 ELSE 1 END) AS response_sort,
                    MIN(COALESCE(t.due_at, t.created_at)) AS due_sort
             FROM task_recipients tr
             INNER JOIN tasks t ON t.id = tr.task_id AND t.deleted_at IS NULL
             INNER JOIN users creator ON creator.id = t.creator_user_id
             WHERE tr.is_active = 1
               AND ((tr.recipient_type = 'individual' AND tr.recipient_user_id = ?)
                    OR (tr.recipient_type = 'branch' AND " . TaskScopeService::branchRecipientAccessSql('tr', (string)(int)$this->userId) . " AND tr.recipient_branch_id IN (
                        SELECT user_branch_id FROM users WHERE id = ? AND user_branch_id IS NOT NULL
                        UNION SELECT branch_id FROM user_branches WHERE user_id = ?
                    )))
             GROUP BY t.id
             ORDER BY response_sort, due_sort ASC, t.id DESC
             LIMIT {$limit}",
            [$this->userId, $this->userId, $this->userId]
        );
    }

    public function popupTasks(int $limit = 3): array
    {
        $limit = max(1, min(10, $limit));
        return $this->fetchAll(
            "SELECT DISTINCT n.id AS notification_id, t.id AS task_id, t.title, t.description,
                    t.priority, t.due_at, n.message, n.scheduled_at
             FROM task_notifications n
             INNER JOIN tasks t ON t.id = n.task_id AND t.deleted_at IS NULL
             WHERE n.recipient_user_id = ? AND n.scheduled_at <= ? AND n.read_at IS NULL AND n.popup_dismissed_at IS NULL
               AND n.status <> 'cancelled' AND n.notification_type IN ('task_assigned','task_followup')
               AND t.popup_enabled = 1
               AND EXISTS (
                    SELECT 1 FROM task_recipients tr
                    WHERE tr.task_id = t.id AND tr.is_active = 1
                      AND (
                        (tr.recipient_type = 'individual' AND tr.recipient_user_id = n.recipient_user_id)
                        OR
                        (tr.recipient_type = 'branch' AND " . TaskScopeService::branchRecipientAccessSql('tr', 'n.recipient_user_id') . " AND tr.recipient_branch_id IN (
                            SELECT user_branch_id FROM users WHERE id = n.recipient_user_id AND user_branch_id IS NOT NULL
                            UNION SELECT branch_id FROM user_branches WHERE user_id = n.recipient_user_id
                        ))
                      )
               )
             ORDER BY n.scheduled_at, n.id
             LIMIT {$limit}",
            [$this->userId, $this->now()]
        );
    }

    

    /**
     * پاپ‌آپ یادآوری‌هایی که زمانشان رسیده و در این نشست هنوز نمایش داده نشده‌اند.
     * هدر سایت این متد را به‌صورت دوره‌ای صدا می‌زند تا پاپ‌آپ دقیقاً در زمان یادآوری ظاهر شود.
     */
    public function dueReminderPopups(array $excludeIds = [], int $limit = 5): array
    {
        $limit = max(1, min(10, $limit));
        $excludeIds = array_values(array_unique(array_filter(array_map('intval', $excludeIds), static fn(int $id): bool => $id > 0)));
        $params = [$this->userId, $this->now()];
        $exclude = '';
        if ($excludeIds) {
            $exclude = ' AND n.id NOT IN (' . implode(',', array_fill(0, count($excludeIds), '?')) . ')';
            array_push($params, ...$excludeIds);
        }

        return $this->fetchAll(
            "SELECT DISTINCT n.id AS notification_id, t.id AS task_id, t.title, t.description,
                    t.due_at, t.task_kind, n.scheduled_at
             FROM task_notifications n
             INNER JOIN tasks t ON t.id = n.task_id AND t.deleted_at IS NULL
             WHERE n.recipient_user_id = ? AND n.scheduled_at <= ? AND n.read_at IS NULL
               AND n.popup_dismissed_at IS NULL AND n.status <> 'cancelled'
               AND n.notification_type IN ('task_assigned','task_followup')
               AND t.popup_enabled = 1 AND t.task_kind <> 'organizational'
               AND EXISTS (
                    SELECT 1 FROM task_recipients tr
                    WHERE tr.task_id = t.id AND tr.is_active = 1
                      AND tr.recipient_type = 'individual' AND tr.recipient_user_id = n.recipient_user_id
               )
               {$exclude}
             ORDER BY n.scheduled_at, n.id
             LIMIT {$limit}",
            $params
        );
    }

/** The popup for this notification was closed with the X: never show it again (the notification stays listed). */
    public function dismissPopup(int $notificationId): void
    {
        $this->execute(
            "UPDATE task_notifications
             SET popup_dismissed_at = COALESCE(popup_dismissed_at, NOW())
             WHERE id = ? AND recipient_user_id = ?",
            [$notificationId, $this->userId]
        );
        $exists = $this->fetchOne(
            "SELECT id FROM task_notifications WHERE id = ? AND recipient_user_id = ?",
            [$notificationId, $this->userId]
        );
        if (!$exists) throw new RuntimeException('اعلان موردنظر پیدا نشد یا متعلق به شما نیست.');
    }

    public function markRead(int $notificationId): void
    {
        $result = $this->execute(
            "UPDATE task_notifications n
             SET read_at = COALESCE(read_at, NOW())
             WHERE id = ? AND recipient_user_id = ? AND status <> 'cancelled'",
            [$notificationId, $this->userId]
        );
        if ($result === 0) {
            $exists = $this->fetchOne(
                "SELECT id FROM task_notifications WHERE id = ? AND recipient_user_id = ?",
                [$notificationId, $this->userId]
            );
            if (!$exists) throw new RuntimeException('اعلان موردنظر پیدا نشد یا متعلق به شما نیست.');
        }
    }

    public function markAllRead(): int
    {
        return $this->execute(
            "UPDATE task_notifications n
             SET read_at = NOW()
             WHERE n.recipient_user_id = ? AND n.scheduled_at <= ? AND n.read_at IS NULL AND n.status <> 'cancelled'
               AND (
                n.task_id IS NULL
                 OR EXISTS (
                    SELECT 1 FROM tasks nt
                    WHERE nt.id = n.task_id AND nt.creator_user_id = n.recipient_user_id
                      AND nt.deleted_at IS NULL
                 )
                 OR EXISTS (SELECT 1 FROM task_observers tob WHERE tob.task_id = n.task_id AND tob.observer_user_id = n.recipient_user_id)
                 OR EXISTS (
                    SELECT 1 FROM task_recipients tr
                    WHERE tr.task_id = n.task_id AND tr.is_active = 1
                      AND (
                            (tr.recipient_type = 'individual' AND tr.recipient_user_id = n.recipient_user_id)
                            OR
                            (tr.recipient_type = 'branch' AND " . TaskScopeService::branchRecipientAccessSql('tr', 'n.recipient_user_id') . " AND (
                                tr.recipient_branch_id = (
                                    SELECT u.user_branch_id FROM users u
                                    WHERE u.id = n.recipient_user_id
                                      AND u.status = 1 AND u.deleted_at IS NULL
                                    LIMIT 1
                                )
                                OR EXISTS (
                                    SELECT 1 FROM user_branches ub
                                    WHERE ub.user_id = n.recipient_user_id
                                      AND ub.branch_id = tr.recipient_branch_id
                                )
                            ))
                      )
                )
            )",
            [$this->userId, $this->now()]
        );
    }

    private function execute(string $sql, array $params): int
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) throw new RuntimeException('آماده‌سازی دستور اعلان ناموفق بود: ' . $this->db->error);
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
            throw new RuntimeException('اجرای دستور اعلان ناموفق بود: ' . $error);
        }
        $affected = $stmt->affected_rows;
        $stmt->close();
        return $affected;
    }

    private function fetchOne(string $sql, array $params): ?array
    {
        $rows = $this->fetchAll($sql, $params);
        return $rows[0] ?? null;
    }

    private function fetchAll(string $sql, array $params): array
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) throw new RuntimeException('آماده‌سازی پرس‌وجوی اعلان ناموفق بود: ' . $this->db->error);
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
            throw new RuntimeException('اجرای پرس‌وجوی اعلان ناموفق بود: ' . $error);
        }
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }
}
