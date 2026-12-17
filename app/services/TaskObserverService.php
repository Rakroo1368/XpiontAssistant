<?php

declare(strict_types=1);

require_once __DIR__ . '/TaskAudienceService.php';

/**
 * Maintains read-only task observers separately from actionable recipients.
 * Role selections are expanded to active users at save time and are immutable
 * snapshots; hierarchy observers are derived from the actual role ancestry.
 */
final class TaskObserverService
{
    private mysqli $db;
    private int $actorId;
    private TaskScopeService $scope;
    private TaskAudienceService $audience;

    public function __construct(mysqli $db, ?int $actorId = null)
    {
        $this->db = $db;
        $this->scope = new TaskScopeService($db, $actorId);
        $this->actorId = $this->scope->actorId();
        $this->audience = new TaskAudienceService($db, $this->actorId);
    }

    public function syncForTask(int $taskId, bool $hierarchyEnabled, array $selection = []): array
    {
        $task = $this->fetchOne(
            "SELECT id, creator_user_id, creator_unit_id, target_unit_id, title, task_kind FROM tasks WHERE id = ? AND deleted_at IS NULL",
            [$taskId]
        );
        if (!$task || (int)$task['creator_user_id'] !== $this->actorId) {
            throw new RuntimeException('فقط ثبت‌کننده تسک می‌تواند مطلعین آن را مدیریت کند.');
        }
        if ($hierarchyEnabled && $task['task_kind'] !== 'organizational') {
            throw new InvalidArgumentException('اعلان سلسله‌مراتبی فقط برای تسک سازمانی مجاز است.');
        }
        if ($task['task_kind'] !== 'organizational') {
            // Observers (مطلعین) exist only on organizational tasks, not on personal/branch reminders.
            foreach (['role_ids', 'user_ids', 'unit_ids'] as $selectionKey) {
                if (!empty($selection[$selectionKey])) {
                    throw new InvalidArgumentException('مطلعین فقط برای تسک سازمانی قابل استفاده است.');
                }
            }
        }
        if ($hierarchyEnabled) {
            // The role chain only means something inside the creator's own unit; for another
            // unit nobody sits above the recipients in the creator's chart.
            $ownUnitId = $this->scope->organizationalUnitId($this->actorId);
            $targetUnitId = (int)($task['target_unit_id'] ?? $task['creator_unit_id'] ?? 0);
            if ($ownUnitId <= 0 || $targetUnitId !== $ownUnitId) {
                throw new InvalidArgumentException('اعلان سلسله‌مراتبی فقط برای تسک‌هایی که برای واحد خودتان ثبت می‌کنید قابل استفاده است.');
            }
        }

        $recipientRows = $this->fetchAll(
            "SELECT tr.recipient_type, tr.recipient_user_id, tr.recipient_branch_id
             FROM task_recipients tr
             WHERE tr.task_id = ? AND tr.is_active = 1",
            [$taskId]
        );
        $recipientIds = [];
        $branchIds = [];
        foreach ($recipientRows as $row) {
            if ($row['recipient_type'] === 'individual') {
                $recipientIds[] = (int)$row['recipient_user_id'];
            } elseif (!empty($row['recipient_branch_id'])) {
                $branchIds[] = (int)$row['recipient_branch_id'];
            }
        }
        if ($branchIds) {
            $marks = implode(',', array_fill(0, count($branchIds), '?'));
            $members = $this->fetchAll(
                "SELECT DISTINCT u.id
                 FROM users u
                 LEFT JOIN user_branches ub ON ub.user_id = u.id
                 WHERE u.status = 1 AND u.deleted_at IS NULL
                   AND (u.user_branch_id IN ({$marks}) OR ub.branch_id IN ({$marks}))",
                array_merge($branchIds, $branchIds)
            );
            foreach ($members as $member) $recipientIds[] = (int)$member['id'];
        }
        $recipientIds = array_values(array_unique(array_filter($recipientIds)));

        $selected = $this->resolveSelectedObservers($selection, $taskId);
        $hierarchical = $hierarchyEnabled ? $this->resolveHierarchicalObservers($recipientIds) : [];
        $recipientSet = array_fill_keys($recipientIds, true);
        $desired = [];

        foreach ($selected as $userId => $snapshot) {
            if (!isset($recipientSet[$userId])) {
                $desired[$userId] = [
                    'type' => 'selected',
                    'name' => $snapshot['name'],
                    'role' => $snapshot['role'],
                ];
            }
        }
        foreach ($hierarchical as $userId => $snapshot) {
            if (isset($recipientSet[$userId])) continue;
            if (isset($desired[$userId])) {
                $desired[$userId]['type'] = 'both';
            } else {
                $desired[$userId] = [
                    'type' => 'hierarchical',
                    'name' => $snapshot['name'],
                    'role' => $snapshot['role'],
                ];
            }
        }

        $existingRows = $this->fetchAll(
            "SELECT observer_user_id FROM task_observers WHERE task_id = ?",
            [$taskId]
        );
        $existing = array_fill_keys(array_map('intval', array_column($existingRows, 'observer_user_id')), true);
        $desiredIds = array_map('intval', array_keys($desired));
        $removeIds = array_values(array_diff(array_keys($existing), $desiredIds));

        if ($removeIds) {
            $marks = implode(',', array_fill(0, count($removeIds), '?'));
            $this->execute(
                "DELETE FROM task_observers WHERE task_id = ? AND observer_user_id IN ({$marks})",
                array_merge([$taskId], $removeIds)
            );
            $this->execute(
                "UPDATE task_notifications
                 SET status = 'cancelled'
                 WHERE task_id = ? AND recipient_user_id IN ({$marks})
                   AND notification_type LIKE 'task_observer_%' AND status = 'pending'",
                array_merge([$taskId], $removeIds)
            );
        }

        $newObserverIds = [];
        foreach ($desired as $userId => $observer) {
            $isNew = !isset($existing[(int)$userId]);
            $this->execute(
                "INSERT INTO task_observers
                    (task_id, observer_user_id, observer_type, observer_name_snapshot, observer_role_snapshot)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    observer_type = VALUES(observer_type),
                    observer_name_snapshot = VALUES(observer_name_snapshot),
                    observer_role_snapshot = VALUES(observer_role_snapshot)",
                [$taskId, (int)$userId, $observer['type'], $observer['name'], $observer['role']]
            );
            if ($isNew) {
                $newObserverIds[] = (int)$userId;
                $this->execute(
                    "INSERT INTO task_notifications
                        (recipient_user_id, task_id, notification_type, title, message, scheduled_at, status)
                     VALUES (?, ?, 'task_observer_added', ?, 'شما به‌عنوان مطلع این تسک اضافه شده‌اید.', NOW(), 'pending')",
                    [(int)$userId, $taskId, (string)$task['title']]
                );
            }
        }
        return $newObserverIds;
    }

    public function notifyTaskObservers(int $taskId, string $notificationType, string $title, string $message, array $excludeUserIds = []): void
    {
        if (!preg_match('/^task_observer_[a-z0-9_]+$/', $notificationType)) {
            throw new InvalidArgumentException('نوع اعلان مطلع معتبر نیست.');
        }
        $excludeUserIds = $this->normalizeIds($excludeUserIds);
        $sql = "INSERT INTO task_notifications
                    (recipient_user_id, task_id, notification_type, title, message, scheduled_at, status)
                SELECT observer_user_id, ?, ?, ?, ?, NOW(), 'pending'
                FROM task_observers
                WHERE task_id = ?";
        $params = [$taskId, $notificationType, $title, mb_substr($message, 0, 500, 'UTF-8'), $taskId];
        if ($excludeUserIds) {
            $marks = implode(',', array_fill(0, count($excludeUserIds), '?'));
            $sql .= " AND observer_user_id NOT IN ({$marks})";
            $params = array_merge($params, $excludeUserIds);
        }
        $this->execute($sql, $params);
    }

    private function resolveSelectedObservers(array $selection, int $taskId): array
    {
        $userIds = $this->normalizeIds($selection['user_ids'] ?? []);
        $roleIds = $this->normalizeIds($selection['role_ids'] ?? []);
        $requestedUnits = $this->normalizeIds($selection['unit_ids'] ?? []);
        $allowedUnits = array_map('intval', array_column($this->audience->eligibleUnits(), 'id'));
        $unitIds = $requestedUnits ?: $allowedUnits;

        if (array_diff($unitIds, $allowedUnits)) {
            throw new InvalidArgumentException('یک یا چند واحد انتخاب‌شده برای تعیین مطلع خارج از محدوده مجاز شماست.');
        }

        $eligibleById = [];
        foreach ($unitIds as $unitId) {
            $rows = $this->audience->eligibleObserverUsers([
                'unit_id' => $unitId,
                'role_ids' => $roleIds,
            ]);
            foreach ($rows as $row) $eligibleById[(int)$row['id']] = $row;
        }

        if ($roleIds) {
            $matchedRoleIds = [];
            foreach ($eligibleById as $row) {
                $matchedRoleIds[(int)$row['role_id']] = true;
            }
            if (array_diff($roleIds, array_keys($matchedRoleIds))) {
                throw new InvalidArgumentException('یک یا چند سمت انتخاب‌شده در واحدهای مجاز شما قابل انتخاب نیست.');
            }
        }

        foreach ($userIds as $userId) {
            if (!isset($eligibleById[$userId])) {
                $found = false;
                foreach ($unitIds as $unitId) {
                    $rows = $this->audience->eligibleObserverUsers(['unit_id' => $unitId]);
                    foreach ($rows as $row) {
                        if ((int)$row['id'] === $userId) {
                            $eligibleById[$userId] = $row;
                            $found = true;
                            break 2;
                        }
                    }
                }
                if (!$found) {
                    $existing = $this->fetchOne(
                        "SELECT observer_name_snapshot, observer_role_snapshot
                         FROM task_observers
                         WHERE task_id = ? AND observer_user_id = ? LIMIT 1",
                        [$taskId, $userId]
                    );
                    if ($existing) {
                        $eligibleById[$userId] = [
                            'id' => $userId,
                            'full_name' => (string)$existing['observer_name_snapshot'],
                            'role_name' => (string)$existing['observer_role_snapshot'],
                            'role_id' => 0,
                        ];
                        $found = true;
                    }
                }
                if (!$found) {
                    throw new InvalidArgumentException('یک یا چند فرد انتخاب‌شده برای مطلع خارج از محدوده مجاز شماست.');
                }
            }
        }

        $selected = [];
        foreach ($eligibleById as $id => $row) {
            if ($id !== $this->actorId && (($roleIds && in_array((int)$row['role_id'], $roleIds, true)) || in_array($id, $userIds, true))) {
                $selected[$id] = ['name' => (string)$row['full_name'], 'role' => (string)$row['role_name']];
            }
        }
        return $selected;
    }

    private function resolveHierarchicalObservers(array $recipientIds): array
    {
        if (!$recipientIds) return [];
        $users = $this->fetchAll(
            "SELECT id FROM users WHERE status = 1 AND deleted_at IS NULL AND role_id IS NOT NULL",
            []
        );
        $observers = [];
        foreach ($recipientIds as $recipientId) {
            if (!$this->scope->isRoleAncestorOfUser($this->actorId, $recipientId)) continue;
            $recipient = $this->scope->userRow($recipientId);
            $recipientUnitId = (int)($recipient['unit_id'] ?? 0);
            foreach ($users as $candidate) {
                $candidateId = (int)$candidate['id'];
                if ($candidateId === $this->actorId || $candidateId === $recipientId) continue;
                if (!$this->scope->isRoleAncestorOfUser($this->actorId, $candidateId)) continue;
                if (!$this->scope->isRoleAncestorOfUser($candidateId, $recipientId)) continue;
                $candidateRow = $this->scope->userRow($candidateId);
                if (!$candidateRow || (int)($candidateRow['unit_id'] ?? 0) !== $recipientUnitId) continue;
                $observers[$candidateId] = [
                    'name' => (string)$candidateRow['full_name'],
                    'role' => (string)($candidateRow['role_name'] ?? ''),
                ];
            }
        }
        return $observers;
    }

    private function normalizeIds($values): array
    {
        if (!is_array($values)) $values = [$values];
        return array_values(array_unique(array_filter(array_map('intval', $values), static fn($id) => $id > 0)));
    }

    private function execute(string $sql, array $params): void
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) throw new RuntimeException('آماده‌سازی عملیات مطلعین ناموفق بود: ' . $this->db->error);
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
            throw new RuntimeException('اجرای عملیات مطلعین ناموفق بود: ' . $error);
        }
        $stmt->close();
    }

    private function fetchAll(string $sql, array $params): array
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) throw new RuntimeException('آماده‌سازی پرس‌وجوی مطلعین ناموفق بود: ' . $this->db->error);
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
            throw new RuntimeException('اجرای پرس‌وجوی مطلعین ناموفق بود: ' . $error);
        }
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }

    private function fetchOne(string $sql, array $params): ?array
    {
        $rows = $this->fetchAll($sql, $params);
        return $rows[0] ?? null;
    }
}
