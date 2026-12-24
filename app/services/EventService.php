<?php

declare(strict_types=1);

require_once __DIR__ . '/TaskScopeService.php';
require_once __DIR__ . '/TaskWorkflowService.php';
require_once __DIR__ . '/TaskObserverService.php';
require_once __DIR__ . '/ContractAccessService.php';

final class EventService
{
    private mysqli $db;
    private int $actorId;
    private TaskScopeService $scope;
    private TaskWorkflowService $taskWorkflow;

    public function __construct(mysqli $db, ?int $actorId = null)
    {
        $this->db = $db;
        $this->scope = new TaskScopeService($db, $actorId);
        $this->actorId = $this->scope->actorId();
        $this->taskWorkflow = new TaskWorkflowService($db, $this->actorId);
    }

    public function createEvent(array $input): int
    {
        $data = $this->validateEventInput($input);
        $this->db->begin_transaction();
        try {
            $this->execute(
                "INSERT INTO events
                    (creator_user_id, title, event_type, occurred_at, description,
                     location_text, region_id, branch_id, unit_id, contract_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                'isssssiiis',
                [
                    $this->actorId,
                    $data['title'],
                    $data['event_type'],
                    $data['occurred_at'],
                    $data['description'],
                    $data['location_text'],
                    $data['region_id'],
                    $data['branch_id'],
                    $data['unit_id'],
                    $data['contract_id'],
                ]
            );
            $eventId = (int)$this->db->insert_id;

            $this->syncParticipants($eventId, $data['participant_user_ids']);
            $this->syncTasks($eventId, $data['task_ids']);
            $this->notifyLinkedTaskObservers($data['task_ids'], $data['title']);

            foreach ($data['participant_user_ids'] as $userId) {
                $this->execute(
                    "INSERT INTO task_notifications
                        (recipient_user_id, event_id, notification_type, title, message, scheduled_at, status)
                     VALUES (?, ?, 'event_created', ?, ?, NOW(), 'pending')",
                    'iiss',
                    [$userId, $eventId, $data['title'], 'یک ایونت کاری جدید برای شما ثبت شده است.']
                );
            }

            $this->writeHistory($eventId, 'created', null, $data);
            $this->db->commit();
            return $eventId;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function updateEvent(int $eventId, array $input): void
    {
        $data = $this->validateEventInput($input);
        $this->db->begin_transaction();
        try {
            $before = $this->fetchOne(
                "SELECT * FROM events WHERE id = ? AND deleted_at IS NULL FOR UPDATE",
                [$eventId]
            );
            if (!$before) {
                throw new RuntimeException('ایونت موردنظر پیدا نشد.');
            }
            if ((int)$before['creator_user_id'] !== $this->actorId) {
                throw new RuntimeException('فقط ثبت‌کننده ایونت می‌تواند آن را ویرایش کند.');
            }

            $this->execute(
                "UPDATE events
                 SET title = ?, event_type = ?, occurred_at = ?, description = ?,
                     location_text = ?, region_id = ?, branch_id = ?, unit_id = ?, contract_id = ?
                 WHERE id = ?",
                'sssssiiisi',
                [
                    $data['title'],
                    $data['event_type'],
                    $data['occurred_at'],
                    $data['description'],
                    $data['location_text'],
                    $data['region_id'],
                    $data['branch_id'],
                    $data['unit_id'],
                    $data['contract_id'],
                    $eventId,
                ]
            );
            $before['participant_user_ids'] = array_map('intval', array_column(
                $this->fetchAll("SELECT user_id FROM event_participants WHERE event_id = ?", [$eventId]),
                'user_id'
            ));
            $before['task_ids'] = array_map('intval', array_column(
                $this->fetchAll("SELECT task_id FROM event_tasks WHERE event_id = ?", [$eventId]),
                'task_id'
            ));
            $eligibleParticipantIds = array_fill_keys(
                array_map('intval', array_column($this->eligibleParticipants(), 'id')),
                true
            );
            $preservedOutOfScopeParticipants = array_values(array_filter(
                $before['participant_user_ids'],
                static fn($userId) => !isset($eligibleParticipantIds[(int)$userId])
            ));
            $data['participant_user_ids'] = array_values(array_unique(array_merge(
                $data['participant_user_ids'],
                $preservedOutOfScopeParticipants
            )));
            $removedParticipants = array_diff($before['participant_user_ids'], $data['participant_user_ids']);
            $addedParticipants = array_diff($data['participant_user_ids'], $before['participant_user_ids']);
            foreach ($removedParticipants as $removedUserId) {
                $this->execute(
                    "UPDATE task_notifications SET status = 'cancelled'
                     WHERE event_id = ? AND recipient_user_id = ? AND status = 'pending'",
                    'ii',
                    [$eventId, (int)$removedUserId]
                );
            }
            $this->syncParticipants($eventId, $data['participant_user_ids']);
            if (function_exists('can') && can('view_tasks')) {
                $preservedHiddenTaskIds = [];
                foreach ($before['task_ids'] as $oldTaskId) {
                    try {
                        $this->taskWorkflow->taskForActor((int)$oldTaskId);
                    } catch (Throwable $ignored) {
                        $preservedHiddenTaskIds[] = (int)$oldTaskId;
                    }
                }
                // Do not silently unlink old tasks whose access has since been revoked.
                $data['task_ids'] = array_values(array_unique(array_merge(
                    $data['task_ids'],
                    $preservedHiddenTaskIds
                )));
                $this->syncTasks($eventId, $data['task_ids']);
            } else {
                // Preserve hidden task links when the editor lacks task-view permission.
                $data['task_ids'] = $before['task_ids'];
            }
            foreach ($addedParticipants as $addedUserId) {
                $this->execute(
                    "INSERT INTO task_notifications
                        (recipient_user_id, event_id, notification_type, title, message, scheduled_at, status)
                     VALUES (?, ?, 'event_updated', ?, 'شما به‌عنوان فرد مرتبط با یک ایونت کاری اضافه شده‌اید.', NOW(), 'pending')",
                    'iis',
                    [(int)$addedUserId, $eventId, $data['title']]
                );
            }
            $this->writeHistory($eventId, 'updated', $before, $data);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function softDeleteEvent(int $eventId, string $reason): void
    {
        if (!$this->scope->userRow($this->actorId)) {
            throw new RuntimeException('حساب کاربری فعال برای حذف ایونت پیدا نشد.');
        }
        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('برای حذف نرم ایونت، ثبت دلیل الزامی است.');
        }

        $this->db->begin_transaction();
        try {
            $event = $this->fetchOne(
                "SELECT * FROM events WHERE id = ? AND deleted_at IS NULL FOR UPDATE",
                [$eventId]
            );
            if (!$event) {
                throw new RuntimeException('ایونت موردنظر پیدا نشد.');
            }
            if ((int)$event['creator_user_id'] !== $this->actorId) {
                throw new RuntimeException('فقط ثبت‌کننده ایونت می‌تواند آن را حذف کند.');
            }

            $this->execute(
                "UPDATE events SET deleted_by = ?, deleted_at = NOW() WHERE id = ?",
                'ii',
                [$this->actorId, $eventId]
            );
            $this->execute(
                "UPDATE task_notifications SET status = 'cancelled'
                 WHERE event_id = ? AND status = 'pending'",
                'i',
                [$eventId]
            );
            $this->writeHistory($eventId, 'soft_deleted', $event, ['deleted' => true], $reason);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function visibleEvents(): array
    {
        $rows = $this->fetchAll(
            "SELECT DISTINCT e.*, creator.full_name AS creator_name,
                    r.name AS region_name, b.branch_name, un.name AS unit_name,
                    ct.organization_name AS contract_name
             FROM events e
             INNER JOIN users creator ON creator.id = e.creator_user_id
             LEFT JOIN regions r ON r.id = e.region_id
             LEFT JOIN branches b ON b.id = e.branch_id
             LEFT JOIN units un ON un.id = e.unit_id
             LEFT JOIN contracts ct ON ct.id = e.contract_id
             LEFT JOIN event_participants ep ON ep.event_id = e.id
             LEFT JOIN event_tasks et ON et.event_id = e.id
             LEFT JOIN tasks t ON t.id = et.task_id AND t.deleted_at IS NULL
             WHERE e.deleted_at IS NULL
               AND (e.creator_user_id = ? OR ep.user_id = ?)
             ORDER BY e.occurred_at DESC, e.id DESC
             LIMIT 300",
            [$this->actorId, $this->actorId]
        );

        $seen = array_fill_keys(array_map(static fn($row) => (int)$row['id'], $rows), true);

        // Superiors see standalone events (and any other events) registered by
        // users whose role sits below theirs in the role tree.
        $subordinateRoleIds = $this->scope->descendantRoleIdsForUser($this->actorId);
        if ($subordinateRoleIds) {
            $placeholders = implode(',', array_fill(0, count($subordinateRoleIds), '?'));
            $subordinateEvents = $this->fetchAll(
                "SELECT e.*, creator.full_name AS creator_name,
                        r.name AS region_name, b.branch_name, un.name AS unit_name,
                    ct.organization_name AS contract_name
                 FROM events e
                 INNER JOIN users creator ON creator.id = e.creator_user_id
                 LEFT JOIN regions r ON r.id = e.region_id
                 LEFT JOIN branches b ON b.id = e.branch_id
                 LEFT JOIN units un ON un.id = e.unit_id
             LEFT JOIN contracts ct ON ct.id = e.contract_id
                 WHERE e.deleted_at IS NULL
                   AND creator.role_id IN ({$placeholders})
                 ORDER BY e.occurred_at DESC, e.id DESC
                 LIMIT 300",
                $subordinateRoleIds
            );
            foreach ($subordinateEvents as $row) {
                $eventId = (int)$row['id'];
                $creatorId = (int)$row['creator_user_id'];
                if (
                    !isset($seen[$eventId]) &&
                    $this->canSeeAsSameScopeSuperior($creatorId)
                ) {
                    $rows[] = $row;
                    $seen[$eventId] = true;
                }
            }
        }

        $linked = (!function_exists('can') || !can('view_tasks')) ? [] : $this->fetchAll(
            "SELECT DISTINCT e.*, creator.full_name AS creator_name,
                    r.name AS region_name, b.branch_name, un.name AS unit_name,
                    ct.organization_name AS contract_name,
                    t.id AS linked_task_id, t.creator_user_id AS linked_task_creator_id,
                    t.hierarchy_visibility, t.task_kind, t.delivery_type, t.title AS linked_task_title,
                    t.status AS linked_task_status, t.deleted_at AS linked_task_deleted_at
             FROM events e
             INNER JOIN event_tasks et ON et.event_id = e.id
             INNER JOIN tasks t ON t.id = et.task_id
             INNER JOIN users creator ON creator.id = e.creator_user_id
             LEFT JOIN regions r ON r.id = e.region_id
             LEFT JOIN branches b ON b.id = e.branch_id
             LEFT JOIN units un ON un.id = e.unit_id
             LEFT JOIN contracts ct ON ct.id = e.contract_id
             WHERE e.deleted_at IS NULL AND t.deleted_at IS NULL
               ORDER BY e.occurred_at DESC LIMIT 500",
            []
        );
        foreach ($linked as $row) {
            $task = [
                'id' => $row['linked_task_id'],
                'creator_user_id' => $row['linked_task_creator_id'],
                'hierarchy_visibility' => $row['hierarchy_visibility'],
            ];
            if (!isset($seen[(int)$row['id']]) && $this->taskWorkflow->canAccessTask($task)) {
                unset(
                    $row['linked_task_id'], $row['linked_task_creator_id'],
                    $row['hierarchy_visibility'], $row['task_kind'],
                    $row['delivery_type'], $row['linked_task_title'],
                    $row['linked_task_status'], $row['linked_task_deleted_at']
                );
                $rows[] = $row;
                $seen[(int)$row['id']] = true;
            }
        }

        usort($rows, static function ($a, $b) {
            return [$b['occurred_at'], (int)$b['id']] <=> [$a['occurred_at'], (int)$a['id']];
        });

        return $rows;
    }

    public function eventDetail(int $eventId): array
    {
        $event = $this->fetchOne(
            "SELECT e.*, creator.full_name AS creator_name,
                    r.name AS region_name, b.branch_name, un.name AS unit_name,
                    ct.organization_name AS contract_name
             FROM events e
             INNER JOIN users creator ON creator.id = e.creator_user_id
             LEFT JOIN regions r ON r.id = e.region_id
             LEFT JOIN branches b ON b.id = e.branch_id
             LEFT JOIN units un ON un.id = e.unit_id
             LEFT JOIN contracts ct ON ct.id = e.contract_id
             WHERE e.id = ? AND e.deleted_at IS NULL LIMIT 1",
            [$eventId]
        );
        if (!$event) {
            throw new RuntimeException('ایونت موردنظر پیدا نشد.');
        }

        $isCreator = (int)$event['creator_user_id'] === $this->actorId;
        $isParticipant = (bool)$this->fetchOne(
            "SELECT 1 AS found FROM event_participants WHERE event_id = ? AND user_id = ? LIMIT 1",
            [$eventId, $this->actorId]
        );

        $isSuperior = !$isCreator
            && $this->canSeeAsSameScopeSuperior((int)$event['creator_user_id']);

        $linkedTasks = (!function_exists('can') || !can('view_tasks')) ? [] : $this->fetchAll(
            "SELECT t.id, t.title, t.status, t.creator_user_id, t.hierarchy_visibility
             FROM event_tasks et
             INNER JOIN tasks t ON t.id = et.task_id
             WHERE et.event_id = ? AND t.deleted_at IS NULL",
            [$eventId]
        );

        $canSeeThroughTask = false;
        foreach ($linkedTasks as $task) {
            if ($this->taskWorkflow->canAccessTask($task)) {
                $canSeeThroughTask = true;
                break;
            }
        }
        if (!$isCreator && !$isParticipant && !$isSuperior && !$canSeeThroughTask) {
            throw new RuntimeException('شما به این ایونت دسترسی ندارید.');
        }

        $participants = [];
        $tasks = [];
        if ($isCreator || $isSuperior) {
            $participants = $this->fetchAll(
                "SELECT u.id, u.full_name
                 FROM event_participants ep
                 INNER JOIN users u ON u.id = ep.user_id
                 WHERE ep.event_id = ? ORDER BY u.full_name",
                [$eventId]
            );
        }
        // Linked task metadata is shown only when the current actor still has
        // task access; stale event links never become a task-data bypass.
        foreach ($linkedTasks as $task) {
            if ($this->taskWorkflow->canAccessTask($task)) {
                $tasks[] = $task;
            }
        }

        return [
            'event' => $event,
            'participants' => $participants,
            'tasks' => $tasks,
            'is_creator' => $isCreator,
            'is_participant' => $isParticipant,
            'is_superior' => $isSuperior,
            'can_edit' => $isCreator,
            'can_delete' => $isCreator,
        ];
    }

    public function eligibleLocations(): array
    {
        $fullScope = $this->scope->hasFullSystemScope();
        $branchIds = $this->scope->branchIdsForUser($this->actorId);
        $regionIds = $this->scope->regionIdsForUser($this->actorId);

        if ($fullScope) {
            $regions = $this->fetchAll("SELECT id, name FROM regions WHERE is_active = 1 ORDER BY name", []);
            $branches = $this->fetchAll(
                "SELECT b.id, b.branch_name, b.region_id, r.name AS region_name
                 FROM branches b LEFT JOIN regions r ON r.id=b.region_id
                 WHERE b.is_active=1 ORDER BY r.name, b.branch_name",
                []
            );
        } elseif ($this->scope->isBranchScopedUser($this->actorId)) {
            if (!$branchIds) {
                $regions = [];
                $branches = [];
            } else {
                // Branch-scoped users may select only their assigned branches.
                // Region is derived automatically from the selected branch.
                $regions = [];
                $placeholders = implode(',', array_fill(0, count($branchIds), '?'));
                $branches = $this->fetchAll(
                    "SELECT b.id, b.branch_name, b.region_id, r.name AS region_name
                     FROM branches b LEFT JOIN regions r ON r.id=b.region_id
                     WHERE b.is_active=1 AND b.id IN ({$placeholders})
                     ORDER BY r.name, b.branch_name",
                    $branchIds
                );
                $regions = $regionIds ? $this->fetchAll(
                    "SELECT id, name FROM regions WHERE is_active=1 AND id IN (" .
                    implode(',', array_fill(0, count($regionIds), '?')) . ") ORDER BY name",
                    $regionIds
                ) : [];
            }
        } else {
            if (!$regionIds) {
                $regions = [];
                $branches = [];
            } else {
                $placeholders = implode(',', array_fill(0, count($regionIds), '?'));
                $regions = $this->fetchAll(
                    "SELECT id, name FROM regions WHERE is_active=1 AND id IN ({$placeholders}) ORDER BY name",
                    $regionIds
                );
                $branches = $this->fetchAll(
                    "SELECT b.id, b.branch_name, b.region_id, r.name AS region_name
                     FROM branches b LEFT JOIN regions r ON r.id=b.region_id
                     WHERE b.is_active=1 AND b.region_id IN ({$placeholders})
                     ORDER BY r.name, b.branch_name",
                    $regionIds
                );
            }
        }

        $actor = $this->scope->userRow($this->actorId);
        $unitId = (int)($actor['unit_id'] ?? 0);
        $units = [];
        if ($unitId > 0) {
            $units = $this->fetchAll(
                "SELECT id, name FROM units WHERE id = ? AND is_active = 1 AND deleted_at IS NULL",
                [$unitId]
            );
        } elseif ($fullScope) {
            $units = $this->fetchAll(
                "SELECT id, name FROM units WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name",
                []
            );
        }

        return ['regions' => $regions, 'branches' => $branches, 'units' => $units];
    }

    /**
     * A superior may view a subordinate's event only inside the same
     * organizational unit and at least one shared province.
     * Being higher in the role tree alone does not grant global event access.
     */
    private function canSeeAsSameScopeSuperior(int $creatorUserId): bool
    {
        if (
            $creatorUserId <= 0 ||
            $creatorUserId === $this->actorId ||
            !$this->scope->isRoleAncestorOfUser($this->actorId, $creatorUserId)
        ) {
            return false;
        }

        $actor = $this->scope->userRow($this->actorId);
        $creator = $this->scope->userRow($creatorUserId);
        if (!$actor || !$creator) {
            return false;
        }

        $actorUnitId = (int)($actor['unit_id'] ?? 0);
        $creatorUnitId = (int)($creator['unit_id'] ?? 0);
        if ($actorUnitId <= 0 || $creatorUnitId !== $actorUnitId) {
            return false;
        }

        return $this->scope->shareRegion($this->actorId, $creatorUserId);
    }

    public function eligibleParticipants(): array
    {
        $actor = $this->scope->userRow($this->actorId);
        $actorUnitId = (int)($actor['unit_id'] ?? 0);
        $eligibleRoleIds = $this->scope->roleIdsAtSameOrLowerLevelForUser($this->actorId);
        if (!$actor || $actorUnitId <= 0 || !$eligibleRoleIds) {
            return [];
        }

        $rolePlaceholders = implode(',', array_fill(0, count($eligibleRoleIds), '?'));
        $rows = $this->fetchAll(
            "SELECT u.id, u.full_name, COALESCE(r.role_name, 'بدون سمت') AS role_name,
                    COALESCE(bl.branch_names, 'بدون شعبه') AS branch_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id AND r.is_active = 1
             LEFT JOIN (
                SELECT assigned.user_id,
                       GROUP_CONCAT(DISTINCT b.branch_name ORDER BY b.branch_name SEPARATOR '، ') AS branch_names
                FROM (
                    SELECT user_id, branch_id FROM user_branches
                    UNION ALL
                    SELECT id AS user_id, user_branch_id AS branch_id
                    FROM users WHERE user_branch_id IS NOT NULL
                ) assigned
                INNER JOIN branches b ON b.id = assigned.branch_id AND b.is_active = 1
                GROUP BY assigned.user_id
             ) bl ON bl.user_id = u.id
             WHERE u.status = 1 AND u.deleted_at IS NULL
               AND r.unit_id = ?
               AND u.role_id IN ({$rolePlaceholders})
             ORDER BY u.full_name LIMIT 1500",
            array_merge([$actorUnitId], $eligibleRoleIds)
        );

        $eligible = [];
        foreach ($rows as $row) {
            $userId = (int)$row['id'];
            if ($userId === $this->actorId || $this->scope->shareRegion($this->actorId, $userId)) {
                $eligible[] = $row;
            }
        }
        return $eligible;
    }

    public function eligibleContracts(): array
    {
        return ContractAccessService::selectableContracts($this->actorId);
    }

    public function eligibleTasks(): array
    {
        if (!function_exists('can') || !can('view_tasks')) return [];
        $rows = $this->fetchAll(
            "SELECT id, title, status, creator_user_id, hierarchy_visibility
             FROM tasks
             WHERE deleted_at IS NULL
             ORDER BY created_at DESC LIMIT 1000",
            []
        );
        $eligible = [];
        foreach ($rows as $row) {
            if ($this->taskWorkflow->canAccessTask($row)) {
                $eligible[] = [
                    'id' => (int)$row['id'],
                    'title' => (string)$row['title'],
                    'status' => (string)$row['status'],
                ];
            }
        }
        return $eligible;
    }

    private function isEligibleRelatedPerson(int $candidateUserId): bool
    {
        if ($candidateUserId === $this->actorId) {
            return true;
        }

        $actor = $this->scope->userRow($this->actorId);
        $candidate = $this->scope->userRow($candidateUserId);
        if (!$actor || !$candidate) {
            return false;
        }

        $actorUnitId = (int)($actor['unit_id'] ?? 0);
        $candidateUnitId = (int)($candidate['unit_id'] ?? 0);
        if ($actorUnitId <= 0 || $candidateUnitId !== $actorUnitId) {
            return false;
        }

        $eligibleRoleIds = $this->scope->roleIdsAtSameOrLowerLevelForUser($this->actorId);
        if (!in_array((int)($candidate['role_id'] ?? 0), $eligibleRoleIds, true)) {
            return false;
        }

        return $this->scope->shareRegion($this->actorId, $candidateUserId);
    }

    private function validateEventInput(array $input): array
    {
        $title = trim((string)($input['title'] ?? ''));
        $eventType = trim((string)($input['event_type'] ?? ''));
        $description = trim((string)($input['description'] ?? ''));
        $location = trim((string)($input['location_text'] ?? ''));
        $occurredAt = $this->normalizeDateTime($input['occurred_at'] ?? null);
        $regionId = $this->positiveIntOrNull($input['region_id'] ?? null);
        $branchId = $this->positiveIntOrNull($input['branch_id'] ?? null);
        $unitId = null; // Always derived from the signed-in user's unit.
        $contractId = $this->positiveIntOrNull($input['contract_id'] ?? null);
        $participantIds = $this->normalizeIds($input['participant_user_ids'] ?? []);
        $taskIds = $this->normalizeIds($input['task_ids'] ?? []);

        if ($title === '' || mb_strlen($title, 'UTF-8') > 200) {
            throw new InvalidArgumentException('عنوان ایونت الزامی است و حداکثر ۲۰۰ کاراکتر باشد.');
        }
        if ($eventType !== '' && mb_strlen($eventType, 'UTF-8') > 80) {
            throw new InvalidArgumentException('نوع ایونت بیش از حد مجاز است.');
        }
        if ($occurredAt === null) {
            throw new InvalidArgumentException('تاریخ و ساعت وقوع ایونت الزامی است.');
        }
        if (mb_strlen($location, 'UTF-8') > 255) {
            throw new InvalidArgumentException('محل وقوع بیش از حد مجاز است.');
        }

        $actor = $this->scope->userRow($this->actorId);
        if (!$actor) {
            throw new RuntimeException('کاربر فعال برای ثبت ایونت پیدا نشد.');
        }

        $unitId = $this->positiveIntOrNull($actor['unit_id'] ?? null);
        if ($unitId !== null && !$this->fetchOne(
            "SELECT id FROM units WHERE id = ? AND is_active = 1 AND deleted_at IS NULL",
            [$unitId]
        )) {
            $unitId = null;
        }

        $actorBranches = $this->scope->branchIdsForUser($this->actorId);
        $actorRegions = $this->scope->regionIdsForUser($this->actorId);
        $fullScope = $this->scope->hasFullSystemScope();
        $branchScoped = $this->scope->isBranchScopedUser($this->actorId);

        if ($branchId !== null) {
            $branch = $this->fetchOne(
                "SELECT id, region_id FROM branches WHERE id = ? AND is_active = 1 LIMIT 1",
                [$branchId]
            );
            if (!$branch) {
                throw new InvalidArgumentException('شعبه انتخاب‌شده معتبر یا فعال نیست.');
            }
            $branchRegionId = $branch['region_id'] === null ? null : (int)$branch['region_id'];
            $allowedBranch = $fullScope
                || ($branchScoped
                    ? in_array($branchId, $actorBranches, true)
                    : ($branchRegionId !== null && in_array($branchRegionId, $actorRegions, true)));
            if (!$allowedBranch) {
                throw new InvalidArgumentException('شعبه انتخاب‌شده خارج از محدوده جغرافیایی شماست.');
            }
            if ($regionId !== null && $branchRegionId !== $regionId) {
                throw new InvalidArgumentException('منطقه انتخاب‌شده با منطقه شعبه مطابقت ندارد.');
            }
            if ($regionId === null) {
                $regionId = $branchRegionId;
            }
        }

        if ($regionId !== null) {
            if ($branchScoped && !$fullScope && $branchId === null) {
                throw new InvalidArgumentException('کاربر با محدوده شعبه‌ای باید شعبه را انتخاب کند؛ انتخاب منطقه به‌تنهایی مجاز نیست.');
            }
            $region = $this->fetchOne(
                "SELECT id FROM regions WHERE id = ? AND is_active = 1 LIMIT 1",
                [$regionId]
            );
            if (!$region || (!$fullScope && !in_array($regionId, $actorRegions, true))) {
                throw new InvalidArgumentException('منطقه انتخاب‌شده خارج از محدوده مجاز شماست.');
            }
        }

        if ($contractId !== null) {
            if (!ContractAccessService::canSelectContract($this->actorId, $contractId)) {
                throw new InvalidArgumentException('قرارداد انتخاب‌شده معتبر نیست یا به آن دسترسی ندارید.');
            }
            $contract = $this->fetchOne(
                "SELECT id, contract_type, region_id
                 FROM contracts
                 WHERE id = ? AND status IN ('active', 'renewing', 'inactive')
                 LIMIT 1",
                [$contractId]
            );
            if (!$contract ||
                !in_array($contract['contract_type'], ['national', 'provincial'], true) ||
                ($contract['contract_type'] === 'national' && $contract['region_id'] !== null)
            ) {
                throw new InvalidArgumentException('قرارداد باید سراسری یا متعلق به منطقه انتخاب‌شده باشد.');
            }
        }

        $allowedParticipants = [];
        foreach ($participantIds as $participantId) {
            if ($participantId === $this->actorId) {
                $allowedParticipants[] = $participantId;
                continue;
            }
            $candidate = $this->scope->userRow($participantId);
            if (!$candidate) {
                throw new InvalidArgumentException('یکی از افراد انتخاب‌شده فعال نیست.');
            }
            if (!$this->isEligibleRelatedPerson($participantId)) {
                throw new InvalidArgumentException('افراد مرتبط باید هم‌استانی، هم‌واحد و هم‌سطح یا پایین‌تر از ثبت‌کننده باشند.');
            }
            $allowedParticipants[] = $participantId;
        }

        if ($taskIds && (!function_exists('can') || !can('view_tasks'))) {
            throw new InvalidArgumentException('برای اتصال ایونت به تسک، مجوز مشاهده تسک‌ها لازم است.');
        }
        foreach ($taskIds as $taskId) {
            $this->taskWorkflow->taskForActor($taskId);
        }

        return [
            'title' => $title,
            'event_type' => $eventType !== '' ? $eventType : null,
            'occurred_at' => $occurredAt,
            'description' => $description !== '' ? $description : null,
            'location_text' => $location !== '' ? $location : null,
            'region_id' => $regionId,
            'branch_id' => $branchId,
            'unit_id' => $unitId,
            'contract_id' => $contractId,
            'participant_user_ids' => $allowedParticipants,
            'task_ids' => $taskIds,
        ];
    }

    private function syncParticipants(int $eventId, array $participantIds): void
    {
        $this->execute("DELETE FROM event_participants WHERE event_id = ?", 'i', [$eventId]);
        foreach ($participantIds as $userId) {
            $this->execute(
                "INSERT INTO event_participants (event_id, user_id, added_by) VALUES (?, ?, ?)",
                'iii',
                [$eventId, $userId, $this->actorId]
            );
        }
    }

    private function notifyLinkedTaskObservers(array $taskIds, string $eventTitle): void
    {
        $taskIds = array_values(array_unique(array_filter(array_map('intval', $taskIds), static fn($id) => $id > 0)));
        if (!$taskIds) return;
        $observerService = new TaskObserverService($this->db, $this->actorId);
        foreach ($taskIds as $taskId) {
            $task = $this->fetchOne("SELECT title FROM tasks WHERE id = ? AND deleted_at IS NULL", [$taskId]);
            if (!$task) continue;
            $observerService->notifyTaskObservers(
                $taskId,
                'task_observer_event',
                (string)$task['title'],
                'ایونت «' . mb_substr($eventTitle, 0, 160, 'UTF-8') . '» به این تسک متصل شد.',
                [$this->actorId]
            );
        }
    }

    private function syncTasks(int $eventId, array $taskIds): void
    {
        $this->execute("DELETE FROM event_tasks WHERE event_id = ?", 'i', [$eventId]);
        foreach ($taskIds as $taskId) {
            $this->execute(
                "INSERT INTO event_tasks (event_id, task_id, linked_by) VALUES (?, ?, ?)",
                'iii',
                [$eventId, $taskId, $this->actorId]
            );
        }
    }

    private function writeHistory(int $eventId, string $action, ?array $before, array $after, ?string $reason = null): void
    {
        $this->execute(
            "INSERT INTO event_history (event_id, actor_user_id, action, before_data, after_data, reason)
             VALUES (?, ?, ?, ?, ?, ?)",
            'iissss',
            [
                $eventId,
                $this->actorId,
                $action,
                $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                $reason,
            ]
        );
    }

    private function normalizeDateTime($value): ?string
    {
        if ($value === null || trim((string)$value) === '') return null;
        $raw = str_replace('T', ' ', trim((string)$value));
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $raw)) $raw .= ':00';
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $raw);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m-d H:i:s') !== $raw) {
            throw new InvalidArgumentException('تاریخ و ساعت وقوع ایونت معتبر نیست.');
        }
        return $raw;
    }

    private function positiveIntOrNull($value): ?int
    {
        if ($value === null || $value === '') return null;
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if ($id === false || (int)$id <= 0) {
            throw new InvalidArgumentException('شناسه انتخاب‌شده معتبر نیست.');
        }
        return (int)$id;
    }

    private function normalizeIds($values): array
    {
        if (!is_array($values)) return [];
        $ids = [];
        foreach ($values as $value) {
            $id = filter_var($value, FILTER_VALIDATE_INT);
            if ($id !== false && (int)$id > 0) $ids[] = (int)$id;
        }
        return array_values(array_unique($ids));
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
