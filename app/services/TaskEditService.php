<?php

declare(strict_types=1);

require_once __DIR__ . '/TaskAudienceService.php';
require_once __DIR__ . '/TaskObserverService.php';

final class TaskEditService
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

    public function updateTask(int $taskId, array $input): void
    {
        if (!$this->scope->userRow($this->actorId)) {
            throw new RuntimeException('حساب کاربری فعال برای ویرایش تسک پیدا نشد.');
        }
        $title = trim((string)($input['title'] ?? ''));
        $description = trim((string)($input['description'] ?? ''));
        $priority = (string)($input['priority'] ?? 'normal');
        $dueAt = $this->normalizeDateTime($input['due_at'] ?? null);
        $hierarchyVisibility = !empty($input['hierarchy_visibility']) ? 1 : 0;
        $branchPolicy = 'any_member';
        $popupEnabled = !empty($input['popup_enabled']) ? 1 : 0;
        if ($title === '' || mb_strlen($title, 'UTF-8') > 200) {
            throw new InvalidArgumentException('عنوان تسک الزامی و حداکثر ۲۰۰ کاراکتر است.');
        }
        if (!in_array($priority, ['normal', 'important', 'urgent'], true)) {
            throw new InvalidArgumentException('اولویت تسک معتبر نیست.');
        }
        if ($branchPolicy !== 'any_member') {
            throw new InvalidArgumentException('سیاست پاسخ‌دهی شعبه معتبر نیست.');
        }

        $this->db->begin_transaction();
        try {
            $task = $this->fetchOne(
                "SELECT * FROM tasks WHERE id = ? AND deleted_at IS NULL FOR UPDATE",
                [$taskId]
            );
            if (!$task) throw new RuntimeException('تسک موردنظر پیدا نشد.');
            if (!array_key_exists('hierarchy_visibility', $input) || $input['hierarchy_visibility'] === null) {
                $hierarchyVisibility = (int)($task['hierarchy_visibility'] ?? 0);
            }
            if ((int)$task['creator_user_id'] !== $this->actorId) {
                throw new RuntimeException('فقط ثبت‌کننده تسک می‌تواند آن را ویرایش کند.');
            }
            if (!in_array($task['status'], ['active', 'awaiting_review'], true)) {
                throw new RuntimeException('تسک بسته‌شده یا لغوشده قابل ویرایش نیست.');
            }
            if ($task['task_kind'] !== 'organizational' && $hierarchyVisibility) {
                throw new InvalidArgumentException('نمایش سلسله‌مراتبی فقط برای تسک سازمانی مجاز است.');
            }

            $selection = is_array($input['audience'] ?? null) ? $input['audience'] : [];
            $snapshot = $this->fetchOne(
                "SELECT id FROM task_unanswered_snapshots WHERE task_id = ? LIMIT 1",
                [$taskId]
            );
            $currentRecipients = $this->fetchAll(
                "SELECT * FROM task_recipients WHERE task_id = ? AND is_active = 1",
                [$taskId]
            );
            $currentKeys = [];
            foreach ($currentRecipients as $recipient) {
                $key = $recipient['recipient_type'] === 'individual'
                    ? 'individual:' . (int)$recipient['recipient_user_id']
                    : 'branch:' . (int)$recipient['recipient_branch_id'];
                $currentKeys[$key] = true;
            }

            $validated = null;
            if ($snapshot) {
                // A finalized snapshot freezes audience membership. Compare the
                // submitted IDs to the exact current assignment without re-running
                // eligibility rules that may have changed since the snapshot.
                $rawUsers = is_array($selection['user_ids'] ?? null) ? $selection['user_ids'] : [];
                $rawBranches = is_array($selection['branch_ids'] ?? null) ? $selection['branch_ids'] : [];
                $desiredUsers = array_values(array_unique(array_filter(array_map('intval', $rawUsers), static fn($id) => $id > 0)));
                $desiredBranches = array_values(array_unique(array_filter(array_map('intval', $rawBranches), static fn($id) => $id > 0)));
            } else {
                $selection['unit_id'] = (int)($selection['unit_id'] ?? $task['target_unit_id'] ?? $task['creator_unit_id'] ?? 0);
                $validated = $this->audience->validateAudience((string)$task['task_kind'], $selection, (string)($task['delivery_type'] ?? 'report'), false);
                $desiredUsers = array_values(array_unique(array_map('intval', $validated['individual_user_ids'] ?? [])));
                $desiredBranches = array_values(array_unique(array_map('intval', $validated['branch_ids'] ?? [])));

                // Preserve existing assignments that are no longer eligible under
                // today's scope; the editor may not add them anew or silently erase them.
                $eligibleUsers = array_fill_keys(
                    array_map('intval', array_column($this->audience->eligibleUsers((string)$task['task_kind'], ['unit_id' => (int)$selection['unit_id']]), 'id')),
                    true
                );
                $eligibleBranches = array_fill_keys(
                    array_map('intval', array_column($this->audience->eligibleBranches((int)$selection['unit_id']), 'id')),
                    true
                );
                $previousTargetUnitId = (int)($task['target_unit_id'] ?? $task['creator_unit_id'] ?? 0);
                $requestedTargetUnitId = (int)$selection['unit_id'];
                $targetUnitChanged = $task['task_kind'] === 'organizational' && $previousTargetUnitId !== $requestedTargetUnitId;
                $requestedMode = (string)($selection['mode'] ?? 'individuals');
                if (!$targetUnitChanged) {
                    foreach ($currentRecipients as $existingRecipient) {
                        if ($requestedMode === 'branches' && $existingRecipient['recipient_type'] === 'branch') {
                            $existingBranchId = (int)$existingRecipient['recipient_branch_id'];
                            if (!isset($eligibleBranches[$existingBranchId])) $desiredBranches[] = $existingBranchId;
                        } elseif ($requestedMode !== 'branches' && $existingRecipient['recipient_type'] === 'individual') {
                            $existingUserId = (int)$existingRecipient['recipient_user_id'];
                            if (!isset($eligibleUsers[$existingUserId])) $desiredUsers[] = $existingUserId;
                        }
                    }
                }
                $desiredUsers = array_values(array_unique($desiredUsers));
                $desiredBranches = array_values(array_unique($desiredBranches));
            }

            $desiredKeys = [];
            foreach ($desiredUsers as $id) $desiredKeys['individual:' . $id] = ['type' => 'individual', 'id' => $id];
            foreach ($desiredBranches as $id) $desiredKeys['branch:' . $id] = ['type' => 'branch', 'id' => $id];

            $audienceChanged = array_diff_key($desiredKeys, $currentKeys) || array_diff_key($currentKeys, $desiredKeys);
            $dueChanged = (string)($task['due_at'] ?? '') !== (string)($dueAt ?? '');
            if ($snapshot && ($audienceChanged || $dueChanged)) {
                throw new RuntimeException('پس از تثبیت فهرست پاسخ‌نداده‌ها، تغییر مخاطبان یا مهلت مجاز نیست؛ snapshot نهایی باید ثابت بماند.');
            }

            // در یادآوری‌ها «مهلت» همان زمان یادآوری است و باید همیشه مقدار داشته باشد.
            $isReminder = $task['task_kind'] !== 'organizational';
            if ($isReminder) {
                if ($dueAt === null) {
                    throw new InvalidArgumentException('زمان یادآوری الزامی است.');
                }
                if ($dueChanged && new DateTimeImmutable($dueAt) <= new DateTimeImmutable('now')) {
                    throw new InvalidArgumentException('زمان یادآوری باید در آینده باشد.');
                }
            }

            $targetUnitId = $task['task_kind'] === 'organizational'
                ? (int)($validated['target_unit_id'] ?? $task['target_unit_id'] ?? $task['creator_unit_id'] ?? 0)
                : (int)($task['creator_unit_id'] ?? 0);
            $before = [
                'title' => $task['title'],
                'description' => $task['description'],
                'priority' => $task['priority'],
                'due_at' => $task['due_at'],
                'hierarchy_visibility' => (int)$task['hierarchy_visibility'],
                'branch_response_policy' => 'any_member',
                'target_unit_id' => $task['target_unit_id'] ?? null,
                'popup_enabled' => (int)($task['popup_enabled'] ?? 0),
                'active_recipients' => array_keys($currentKeys),
            ];

            $this->execute(
                "UPDATE tasks
                 SET title = ?, description = ?, priority = ?, due_at = ?,
                     hierarchy_visibility = ?, target_unit_id = ?, popup_enabled = ?, branch_response_policy = ?
                 WHERE id = ?",
                'ssssiiisi',
                [
                    $title,
                    $description !== '' ? $description : null,
                    $priority,
                    $dueAt,
                    $hierarchyVisibility,
                    $targetUnitId > 0 ? $targetUnitId : null,
                    $popupEnabled,
                    $branchPolicy,
                    $taskId,
                ]
            );

            if ($isReminder && $dueChanged) {
                // زمان جدید: اعلان و پاپ‌آپ یادآوری دوباره در همان زمان فعال می‌شود
                $this->execute(
                    "UPDATE task_notifications
                     SET scheduled_at = ?, message = ?, read_at = NULL, popup_dismissed_at = NULL
                     WHERE task_id = ? AND notification_type = 'task_assigned' AND status <> 'cancelled'",
                    'ssi',
                    [$dueAt, 'زمان یادآوری شما فرا رسیده است.', $taskId]
                );
            }

            foreach ($currentRecipients as $recipient) {
                $key = $recipient['recipient_type'] === 'individual'
                    ? 'individual:' . (int)$recipient['recipient_user_id']
                    : 'branch:' . (int)$recipient['recipient_branch_id'];
                if (!isset($desiredKeys[$key])) {
                    $this->execute(
                        "UPDATE task_recipients
                         SET is_active = 0, removed_at = NOW(), removed_by = ?
                         WHERE id = ? AND is_active = 1",
                        'ii',
                        [$this->actorId, (int)$recipient['id']]
                    );
                    $this->recipientHistory((int)$recipient['id'], 'removed', $recipient, ['is_active' => 0]);
                    if ($recipient['recipient_type'] === 'individual') {
                        $this->execute(
                            "UPDATE task_notifications SET status = 'cancelled'
                             WHERE task_id = ? AND recipient_user_id = ? AND status = 'pending'",
                            'ii',
                            [$taskId, (int)$recipient['recipient_user_id']]
                        );
                    } else {
                        $this->execute(
                            "UPDATE task_notifications SET status = 'cancelled'
                             WHERE task_id = ? AND recipient_user_id IN (
                                SELECT member_id FROM (
                                    SELECT u.id AS member_id
                                    FROM users u LEFT JOIN user_branches ub ON ub.user_id = u.id
                                    WHERE u.status = 1 AND u.deleted_at IS NULL
                                      AND (u.user_branch_id = ? OR ub.branch_id = ?)
                                ) branch_members
                             )
                               AND recipient_user_id NOT IN (
                                   SELECT remaining.user_id
                                   FROM (
                                       SELECT recipient_user_id AS user_id
                                       FROM task_recipients
                                       WHERE task_id = ? AND is_active = 1
                                         AND recipient_type = 'individual'
                                       UNION
                                       SELECT DISTINCT u2.id AS user_id
                                       FROM task_recipients tr2
                                       INNER JOIN users u2 ON u2.status = 1 AND u2.deleted_at IS NULL
                                       LEFT JOIN user_branches ub2 ON ub2.user_id = u2.id
                                       WHERE tr2.task_id = ? AND tr2.is_active = 1
                                         AND tr2.recipient_type = 'branch'
                                         AND (u2.user_branch_id = tr2.recipient_branch_id
                                              OR ub2.branch_id = tr2.recipient_branch_id)
                                         AND u2.id <> (SELECT ct2.creator_user_id FROM tasks ct2 WHERE ct2.id = tr2.task_id)
                                         AND (NOT EXISTS (SELECT 1 FROM task_recipient_roles rr2 WHERE rr2.task_recipient_id = tr2.id)
                                              OR u2.role_id IN (SELECT rr3.role_id FROM task_recipient_roles rr3 WHERE rr3.task_recipient_id = tr2.id))
                                   ) remaining
                               )
                               AND status = 'pending'",
                            'iiiii',
                            [$taskId, (int)$recipient['recipient_branch_id'], (int)$recipient['recipient_branch_id'], $taskId, $taskId]
                        );
                    }
                }
            }

            $newRecipientStatus = $task['delivery_type'] === 'notice' ? 'not_required' : 'pending';
            $notificationUsers = [];
            foreach ($desiredKeys as $key => $target) {
                if (isset($currentKeys[$key])) continue;

                $existing = $target['type'] === 'individual'
                    ? $this->fetchOne(
                        "SELECT * FROM task_recipients WHERE task_id = ? AND recipient_user_id = ? LIMIT 1",
                        [$taskId, $target['id']]
                    )
                    : $this->fetchOne(
                        "SELECT * FROM task_recipients WHERE task_id = ? AND recipient_branch_id = ? LIMIT 1",
                        [$taskId, $target['id']]
                    );

                if ($existing) {
                    $this->execute(
                        "UPDATE task_recipients
                         SET is_active = 1, removed_at = NULL, removed_by = NULL
                         WHERE id = ?",
                        'i',
                        [(int)$existing['id']]
                    );
                    $this->recipientHistory((int)$existing['id'], 'reactivated', $existing, ['is_active' => 1]);
                    if ($target['type'] === 'individual') {
                        $notificationUsers[$target['id']] = true;
                    } else {
                        $this->addBranchMembersToNotifications((int)$existing['id'], $notificationUsers);
                    }
                    continue;
                }

                if ($target['type'] === 'individual') {
                    $user = $this->scope->userRow($target['id']);
                    if (!$user) throw new RuntimeException('یکی از مخاطبان دیگر فعال نیست.');
                    $branchNames = $this->branchNames($target['id']);
                    $this->execute(
                        "INSERT INTO task_recipients
                            (task_id, recipient_type, recipient_user_id, recipient_name_snapshot,
                             recipient_role_snapshot, recipient_branch_snapshot, response_status, execution_status)
                         VALUES (?, 'individual', ?, ?, ?, ?, ?, 'new')",
                        'iissss',
                        [
                            $taskId,
                            $target['id'],
                            mb_substr((string)$user['full_name'], 0, 150, 'UTF-8'),
                            mb_substr((string)($user['role_name'] ?? ''), 0, 100, 'UTF-8'),
                            mb_substr($branchNames, 0, 100, 'UTF-8'),
                            $newRecipientStatus,
                        ]
                    );
                    $newId = (int)$this->db->insert_id;
                    $this->recipientHistory($newId, 'added', null, ['user_id' => $target['id']]);
                    $notificationUsers[$target['id']] = true;
                } else {
                    $branch = $this->fetchOne(
                        "SELECT id, branch_name FROM branches WHERE id = ? AND is_active = 1",
                        [$target['id']]
                    );
                    if (!$branch) throw new RuntimeException('یکی از شعب انتخاب‌شده دیگر فعال نیست.');
                    $this->execute(
                        "INSERT INTO task_recipients
                            (task_id, recipient_type, recipient_branch_id, recipient_name_snapshot,
                             recipient_branch_snapshot, response_status, execution_status)
                         VALUES (?, 'branch', ?, ?, ?, ?, 'new')",
                        'iisss',
                        [
                            $taskId,
                            $target['id'],
                            $branch['branch_name'],
                            $branch['branch_name'],
                            $newRecipientStatus,
                        ]
                    );
                    $newId = (int)$this->db->insert_id;
                    $templateRecipient = $this->fetchOne(
                        "SELECT tr.id FROM task_recipients tr
                         INNER JOIN task_recipient_roles rr ON rr.task_recipient_id = tr.id
                         WHERE tr.task_id = ? AND tr.recipient_type = 'branch' AND tr.id <> ? LIMIT 1",
                        [$taskId, $newId]
                    );
                    if ($templateRecipient) {
                        (new TaskScopeService($this->db, $this->actorId))->copyRecipientRoles((int)$templateRecipient['id'], $newId);
                    }
                    $this->recipientHistory($newId, 'added', null, ['branch_id' => $target['id']]);
                    $this->addBranchMembersToNotifications($newId, $notificationUsers);
                }
            }

            $addedUsers = $notificationUsers;

            $activeRecipients = $this->fetchAll(
                "SELECT id, recipient_type, recipient_user_id, recipient_branch_id
                 FROM task_recipients
                 WHERE task_id = ? AND is_active = 1",
                [$taskId]
            );
            foreach ($activeRecipients as $activeRecipient) {
                if ($activeRecipient['recipient_type'] === 'individual') {
                    $activeUserId = (int)$activeRecipient['recipient_user_id'];
                    if ($activeUserId > 0 && $activeUserId !== $this->actorId) {
                        $notificationUsers[$activeUserId] = true;
                    }
                } else {
                    $this->addBranchMembersToNotifications((int)$activeRecipient['id'], $notificationUsers);
                }
            }
            unset($notificationUsers[$this->actorId]);

            if ($isReminder && $dueAt !== null) {
                // مخاطبان تازه‌اضافه‌شده هم باید در زمان یادآوری، اعلان و پاپ‌آپ بگیرند
                foreach (array_keys($addedUsers) as $addedUserId) {
                    $this->execute(
                        "INSERT INTO task_notifications
                            (recipient_user_id, task_id, notification_type, title, message, scheduled_at, status)
                         VALUES (?, ?, 'task_assigned', ?, ?, ?, 'pending')",
                        'iisss',
                        [(int)$addedUserId, $taskId, $title, 'زمان یادآوری شما فرا رسیده است.', $dueAt]
                    );
                }
            }

            foreach (array_keys($notificationUsers) as $userId) {
                $this->execute(
                    "INSERT INTO task_notifications
                        (recipient_user_id, task_id, notification_type, title, message, scheduled_at, status)
                     VALUES (?, ?, 'task_updated', ?, 'یک تسک برای شما به‌روزرسانی شده است.', NOW(), 'pending')",
                    'iis',
                    [$userId, $taskId, $title]
                );
            }

            $observerService = new TaskObserverService($this->db, $this->actorId);
            $newObserverIds = [];
            if (is_array($input['observers'] ?? null)) {
                $newObserverIds = $observerService->syncForTask(
                    $taskId,
                    (bool)$hierarchyVisibility,
                    $input['observers']
                );
            }
            $observerService->notifyTaskObservers(
                $taskId,
                'task_observer_updated',
                $title,
                'تغییر مهمی در مشخصات این تسک ثبت شد.',
                array_values(array_unique(array_merge($newObserverIds, [$this->actorId])))
            );

            $pending = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM task_recipients
                 WHERE task_id = ? AND is_active = 1 AND response_status = 'pending'",
                [$taskId]
            );
            $newStatus = ($task['delivery_type'] === 'report' && (int)$pending['total'] === 0)
                ? 'awaiting_review'
                : 'active';
            $this->execute("UPDATE tasks SET status = ? WHERE id = ?", 'si', [$newStatus, $taskId]);

            $after = [
                'title' => $title,
                'description' => $description,
                'priority' => $priority,
                'due_at' => $dueAt,
                'hierarchy_visibility' => $hierarchyVisibility,
                'branch_response_policy' => $branchPolicy,
                'active_recipients' => array_keys($desiredKeys),
            ];
            $this->execute(
                "INSERT INTO task_history (task_id, actor_user_id, action, before_data, after_data)
                 VALUES (?, ?, 'updated', ?, ?)",
                'iiss',
                [
                    $taskId,
                    $this->actorId,
                    json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]
            );

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    private function recipientHistory(int $recipientId, string $action, ?array $before, array $after): void
    {
        $this->execute(
            "INSERT INTO task_recipient_history
                (task_recipient_id, actor_user_id, action, before_data, after_data)
             VALUES (?, ?, ?, ?, ?)",
            'iisss',
            [
                $recipientId,
                $this->actorId,
                $action,
                $before ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
                json_encode($after, JSON_UNESCAPED_UNICODE),
            ]
        );
    }

    private function branchNames(int $userId): string
    {
        $ids = $this->scope->branchIdsForUser($userId);
        if (!$ids) return '';
        $rows = $this->fetchAll(
            "SELECT branch_name FROM branches WHERE is_active = 1 AND id IN (" .
            implode(',', array_fill(0, count($ids), '?')) . ") ORDER BY branch_name",
            $ids
        );
        return implode('، ', array_column($rows, 'branch_name'));
    }

    private function addBranchMembersToNotifications(int $recipientId, array &$users): void
    {
        foreach ((new TaskScopeService($this->db, $this->actorId))->branchRecipientMemberIds($recipientId) as $memberId) {
            $users[$memberId] = true;
        }
    }

    private function normalizeDateTime($value): ?string
    {
        if ($value === null || trim((string)$value) === '') return null;
        $raw = str_replace('T', ' ', trim((string)$value));
        if (preg_match('/^\\d{4}-\\d{2}-\\d{2} \\d{2}:\\d{2}$/', $raw)) $raw .= ':00';
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $raw);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m-d H:i:s') !== $raw) {
            throw new InvalidArgumentException('مهلت تسک معتبر نیست.');
        }
        return $raw;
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
