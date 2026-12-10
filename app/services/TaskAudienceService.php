<?php

declare(strict_types=1);

require_once __DIR__ . '/TaskScopeService.php';

/**
 * Resolves and validates task audiences on the server.
 *
 * Organizational tasks follow role ancestry, directional cross-unit grants,
 * and the actor's geographic scope. Reminders deliberately use separate
 * eligibility rules: self-only or colleagues sharing at least one branch.
 */
final class TaskAudienceService
{
    private mysqli $db;
    private TaskScopeService $scope;
    private int $actorId;

    public function __construct(mysqli $db, ?int $actorId = null)
    {
        $this->db = $db;
        $this->scope = new TaskScopeService($db, $actorId);
        $this->actorId = $this->scope->actorId();
    }

    /**
     * Active users who may be selected for the requested audience.
     *
     * $filters: role_ids, branch_ids, search.
     */

    /**
     * Units the actor may target: their own unit plus explicit outgoing grants.
     */
    public function eligibleUnits(): array
    {
        $actor = $this->scope->userRow($this->actorId);
        if (!$actor) return [];
        $sourceUnitId = $this->scope->organizationalUnitId($this->actorId);
        if ($sourceUnitId <= 0) return [];
        return fetch_all(
            "SELECT DISTINCT u.id, u.name, CASE WHEN u.id = ? THEN 0 ELSE 1 END AS own_order
             FROM units u
             WHERE u.is_active = 1 AND u.deleted_at IS NULL
               AND (
                    u.id = ?
                    OR EXISTS (
                        SELECT 1 FROM task_unit_permissions p
                        WHERE p.source_unit_id = ? AND p.target_unit_id = u.id AND p.is_active = 1
                    )
               )
             ORDER BY own_order, u.name",
            [$sourceUnitId, $sourceUnitId, $sourceUnitId]
        ) ?: [];
    }

    public function eligibleUsers(string $taskKind = 'organizational', array $filters = []): array
    {
        $this->assertTaskKind($taskKind);

        $roleIds = $this->normalizeIds($filters['role_ids'] ?? []);
        $branchIds = $this->normalizeIds($filters['branch_ids'] ?? []);
        $search = trim((string)($filters['search'] ?? ''));
        $targetUnitId = (int)($filters['unit_id'] ?? 0);

        $rows = fetch_all(
            "SELECT u.id, u.full_name, u.role_id,
                    r.unit_id, r.parent_role_id,
                    COALESCE(NULLIF(branch_list.branch_names, ''), 'بدون شعبه') AS branch_name,
                    COALESCE(r.role_name, 'بدون سمت') AS role_name,
                    COALESCE(r.role_slug, '') AS role_slug
             FROM users u
             LEFT JOIN roles r ON r.id = u.role_id AND r.is_active = 1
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
             ) branch_list ON branch_list.user_id = u.id
             WHERE u.status = 1 AND u.deleted_at IS NULL
             ORDER BY u.full_name, u.id"
        ) ?: [];

        $actor = $this->scope->userRow($this->actorId);
        if (!$actor) {
            return [];
        }

        $allowedUnitIds = array_map('intval', array_column($this->eligibleUnits(), 'id'));
        $sourceUnitId = $this->scope->organizationalUnitId($this->actorId);
        if ($targetUnitId <= 0) $targetUnitId = $sourceUnitId;
        if ($taskKind === 'organizational' && !in_array($targetUnitId, $allowedUnitIds, true)) {
            throw new InvalidArgumentException('واحد مقصد خارج از مجوزهای ارجاع شماست.');
        }

        $eligible = [];
        foreach ($rows as $row) {
            $userId = (int)$row['id'];
            $candidateRoleId = (int)$row['role_id'];

            if ($taskKind === 'organizational' && (int)($row['unit_id'] ?? 0) !== $targetUnitId) continue;
            if (!$this->isUserEligibleForKind($userId, $taskKind, $actor, $row, $targetUnitId)) {
                continue;
            }
            if ($roleIds && !in_array($candidateRoleId, $roleIds, true)) {
                continue;
            }

            if ($branchIds) {
                $userBranchIds = $this->scope->branchIdsForUser($userId);
                if (!array_intersect($branchIds, $userBranchIds)) {
                    continue;
                }
            }

            if ($search !== '') {
                $haystack = mb_strtolower(
                    (string)$row['full_name'] . ' ' .
                    (string)$row['role_name'] . ' ' .
                    (string)$row['branch_name'],
                    'UTF-8'
                );
                if (mb_strpos($haystack, mb_strtolower($search, 'UTF-8')) === false) {
                    continue;
                }
            }

            $eligible[] = [
                'id' => $userId,
                'full_name' => (string)$row['full_name'],
                'role_id' => $candidateRoleId,
                'role_name' => (string)$row['role_name'],
                'role_slug' => (string)$row['role_slug'],
                'unit_id' => $row['unit_id'] === null ? null : (int)$row['unit_id'],
                'branch_name' => (string)$row['branch_name'],
                'branch_ids' => $this->scope->branchIdsForUser($userId),
            ];
        }

        return $eligible;
    }

    /**
     * Roles represented by at least one currently eligible person.
     */
    public function eligibleRoles(string $taskKind = 'organizational', int $unitId = 0, string $search = ''): array
    {
        $users = $this->eligibleUsers($taskKind, ['unit_id' => $unitId, 'search' => $search]);
        $roleIds = $this->normalizeIds(array_column($users, 'role_id'));
        if (!$roleIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($roleIds), '?'));
        return fetch_all(
            "SELECT id, role_name, role_slug, unit_id, parent_role_id
             FROM roles
             WHERE is_active = 1 AND id IN ({$placeholders})
             ORDER BY role_name",
            $roleIds
        ) ?: [];
    }

    /**
     * Branches that contain at least one eligible organizational recipient.
     * Branch recipients remain one shared recipient row per branch.
     */
    public function eligibleBranches(int $unitId = 0, string $search = ''): array
    {
        $users = $this->eligibleUsers('organizational', ['unit_id' => $unitId, 'search' => $search]);
        $branchIds = [];
        foreach ($users as $user) {
            $branchIds = array_merge($branchIds, $user['branch_ids']);
        }
        $branchIds = $this->normalizeIds($branchIds);
        if (!$branchIds) {
            return [];
        }

        // A user may be assigned to several branches. Do not let a colleague's
        // additional branch assignment expand the creator's own geographic scope.
        if (!$this->scope->hasFullSystemScope()) {
            if ($this->scope->isBranchScopedUser($this->actorId)) {
                $allowedBranchIds = $this->scope->branchIdsForUser($this->actorId);
            } else {
                $regionIds = $this->scope->regionIdsForUser($this->actorId);
                if (!$regionIds) {
                    return [];
                }
                $regionPlaceholders = implode(',', array_fill(0, count($regionIds), '?'));
                $allowedRows = fetch_all(
                    "SELECT id FROM branches
                     WHERE is_active = 1 AND region_id IN ({$regionPlaceholders})",
                    $regionIds
                ) ?: [];
                $allowedBranchIds = array_map('intval', array_column($allowedRows, 'id'));
            }
            $branchIds = array_values(array_intersect($branchIds, $allowedBranchIds));
        }
        if (!$branchIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($branchIds), '?'));
        return fetch_all(
            "SELECT b.id, b.branch_name, b.region_id, r.name AS region_name
             FROM branches b
             LEFT JOIN regions r ON r.id = b.region_id
             WHERE b.is_active = 1 AND b.id IN ({$placeholders})
             ORDER BY r.name, b.branch_name",
            $branchIds
        ) ?: [];
    }

    /**
     * Active users in units the actor is explicitly allowed to target as CC observers.
     * Unlike actionable recipients, observers need not be descendants in the role tree.
     */
    public function eligibleObserverUsers(array $filters = []): array
    {
        $unitId = (int)($filters['unit_id'] ?? 0);
        $roleIds = $this->normalizeIds($filters['role_ids'] ?? []);
        $search = trim((string)($filters['search'] ?? ''));
        $allowedUnitIds = array_map('intval', array_column($this->eligibleUnits(), 'id'));
        if ($unitId <= 0 || !in_array($unitId, $allowedUnitIds, true)) {
            throw new InvalidArgumentException('واحد انتخابی برای مطلعین خارج از محدوده مجاز شماست.');
        }

        $conditions = ['u.status = 1', 'u.deleted_at IS NULL', 'r.is_active = 1', 'r.unit_id = ?'];
        $params = [$unitId];
        if ($roleIds) {
            $marks = implode(',', array_fill(0, count($roleIds), '?'));
            $conditions[] = "r.id IN ({$marks})";
            $params = array_merge($params, $roleIds);
        }
        if ($search !== '') {
            $conditions[] = '(u.full_name LIKE ? OR r.role_name LIKE ?)';
            $needle = '%' . $search . '%';
            $params[] = $needle;
            $params[] = $needle;
        }

        return fetch_all(
            "SELECT u.id, u.full_name, u.role_id, r.role_name, r.role_slug, r.unit_id
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE " . implode(' AND ', $conditions) . "
             ORDER BY r.role_name, u.full_name, u.id",
            $params
        ) ?: [];
    }

    public function eligibleObserverRoles(int $unitId, string $search = ''): array
    {
        $users = $this->eligibleObserverUsers(['unit_id' => $unitId, 'search' => $search]);
        $roles = [];
        foreach ($users as $user) {
            $id = (int)$user['role_id'];
            $roles[$id] = [
                'id' => $id,
                'role_name' => (string)$user['role_name'],
                'role_slug' => (string)$user['role_slug'],
                'unit_id' => (int)$user['unit_id'],
            ];
        }
        return array_values($roles);
    }

    /**
     * Validate and expand a submitted audience.
     *
     * Supported selection modes:
     * - all_people: all eligible individuals (optionally narrowed by role_ids)
     * - individuals: explicitly selected user_ids
     * - roles: all eligible people in role_ids when user_ids is empty;
     *          otherwise only the selected user_ids in those roles
     * - branches: explicitly selected branch_ids
     * - reminders: self-only or colleagues sharing the primary users.user_branch_id
     *
     * Returns normalized individual_user_ids and branch_ids.
     */
    /** Roles (سمت) of eligible people inside the selected branches; used to limit who answers for a branch. */
    public function eligibleBranchRoles(array $branchIds, int $unitId = 0): array
    {
        $branchIds = $this->normalizeIds($branchIds);
        if (!$branchIds) return [];
        $roles = [];
        foreach ($this->eligibleUsers('organizational', ['unit_id' => $unitId]) as $user) {
            if (!array_intersect($branchIds, array_map('intval', $user['branch_ids']))) continue;
            $roleId = (int)$user['role_id'];
            if ($roleId <= 0) continue;
            $roles[$roleId] = ['id' => $roleId, 'role_name' => (string)$user['role_name']];
        }
        usort($roles, static fn($a, $b) => strcmp($a['role_name'], $b['role_name']));
        return array_values($roles);
    }

    public function validateAudience(string $taskKind, array $selection, string $deliveryType = 'report', bool $requireBranchRoles = true): array
    {
        $this->assertTaskKind($taskKind);

        $mode = (string)($selection['mode'] ?? '');
        $roleIds = $this->normalizeIds($selection['role_ids'] ?? []);
        $userIds = $this->normalizeIds($selection['user_ids'] ?? []);
        $branchIds = $this->normalizeIds($selection['branch_ids'] ?? []);
        $targetUnitId = (int)($selection['unit_id'] ?? 0);

        if ($taskKind === 'personal_reminder') {
            if ($branchIds || ($userIds && $userIds !== [$this->actorId]) || $roleIds) {
                throw new InvalidArgumentException('یادآوری شخصی فقط برای خودتان قابل ثبت است.');
            }
            return [
                'individual_user_ids' => [$this->actorId],
                'branch_ids' => [],
            ];
        }

        if ($taskKind === 'branch_reminder') {
            if ($branchIds || $roleIds || !in_array($mode, ['reminders', 'individuals', 'all_people'], true)) {
                throw new InvalidArgumentException('مخاطبان یادآوری هم‌شعبه‌ای باید از میان افراد همان شعبه انتخاب شوند.');
            }

            $eligible = $this->eligibleUsers('branch_reminder');
            $eligibleIds = array_column($eligible, 'id');
            if ($mode === 'all_people') {
                $userIds = $eligibleIds;
            } elseif (!$userIds) {
                throw new InvalidArgumentException('حداقل یک هم‌شعبه‌ای را انتخاب کنید یا گزینه انتخاب همه را بزنید.');
            }
            $this->assertIdsAllowed($userIds, $eligibleIds, 'یک یا چند نفر از مخاطبان انتخاب‌شده هم‌شعبه‌ای شما نیستند.');

            return [
                'individual_user_ids' => $userIds,
                'branch_ids' => [],
            ];
        }

        if ($mode === 'branches') {
            if ($userIds || $roleIds) {
                throw new InvalidArgumentException('در حالت انتخاب شعبه، انتخاب هم‌زمان افراد یا سمت‌ها مجاز نیست.');
            }
            $eligibleBranches = $this->eligibleBranches($targetUnitId);
            $eligibleBranchIds = array_map('intval', array_column($eligibleBranches, 'id'));
            if (!$branchIds) {
                throw new InvalidArgumentException('حداقل یک شعبه را انتخاب کنید.');
            }
            $this->assertIdsAllowed($branchIds, $eligibleBranchIds, 'یک یا چند شعبه خارج از محدوده مجاز شماست.');
            // Who answers for the branch: only people holding the chosen roles inside it (a branch stays ONE recipient).
            $branchRoleIds = $this->normalizeIds($selection['branch_role_ids'] ?? []);
            if ($requireBranchRoles && !$branchRoleIds) {
                throw new InvalidArgumentException('برای مخاطب‌کردن شعبه، حداقل یک سمت را انتخاب کنید.');
            }
            if ($branchRoleIds) {
                $roleMembers = [];
                foreach ($this->eligibleUsers('organizational', ['unit_id' => $targetUnitId]) as $user) {
                    if (!in_array((int)$user['role_id'], $branchRoleIds, true)) continue;
                    foreach (array_intersect($branchIds, array_map('intval', $user['branch_ids'])) as $bid) {
                        $roleMembers[$bid] = true;
                    }
                }
                foreach ($branchIds as $bid) {
                    if (!isset($roleMembers[$bid])) {
                        $branchRow = fetch_one("SELECT branch_name FROM branches WHERE id = ?", [$bid]);
                        throw new InvalidArgumentException('در شعبه «' . ($branchRow['branch_name'] ?? $bid) . '» فردی با سمت‌های انتخاب‌شده وجود ندارد.');
                    }
                }
            }
            return [
                'individual_user_ids' => [],
                'branch_ids' => $branchIds,
                'branch_role_ids' => $branchRoleIds,
                'target_unit_id' => $targetUnitId > 0 ? $targetUnitId : $this->scope->organizationalUnitId($this->actorId),
            ];
        }

        if (!in_array($mode, ['all_people', 'individuals', 'roles'], true)) {
            throw new InvalidArgumentException('روش انتخاب مخاطبان معتبر نیست.');
        }
        if ($mode === 'all_people') {
            // "All eligible people" (every subordinate of the creator) is only meaningful for
            // information-only tasks inside the creator's own unit.
            if ($deliveryType !== 'notice') {
                throw new InvalidArgumentException('گزینه «تمام افراد واجد شرایط» فقط برای تسک‌های صرفاً اطلاع‌رسانی قابل استفاده است.');
            }
            $ownUnitId = $this->scope->organizationalUnitId($this->actorId);
            if ($targetUnitId > 0 && $ownUnitId > 0 && $targetUnitId !== $ownUnitId) {
                throw new InvalidArgumentException('گزینه «تمام افراد واجد شرایط» فقط برای واحد خود تسک‌گذار قابل استفاده است.');
            }
        }
        if ($mode === 'roles' && !$roleIds) {
            throw new InvalidArgumentException('برای انتخاب بر اساس سمت، حداقل یک سمت را انتخاب کنید.');
        }
        if ($branchIds) {
            throw new InvalidArgumentException('برای تسک فردی، شناسه شعبه را در بخش مخاطبان شعبه‌ای ارسال کنید.');
        }

        $eligibleUsers = $this->eligibleUsers('organizational', [
            'role_ids' => $roleIds,
            'unit_id' => $targetUnitId,
        ]);
        $eligibleUserIds = array_map('intval', array_column($eligibleUsers, 'id'));

        if ($mode === 'all_people') {
            $userIds = $eligibleUserIds;
        } elseif ($mode === 'roles' && !$userIds) {
            if (!$roleIds) {
                throw new InvalidArgumentException('برای انتخاب بر اساس سمت، حداقل یک سمت را انتخاب کنید.');
            }
            $userIds = $eligibleUserIds;
        } else {
            if (!$userIds) {
                throw new InvalidArgumentException('حداقل یک مخاطب را انتخاب کنید.');
            }
            $this->assertIdsAllowed($userIds, $eligibleUserIds, 'یک یا چند مخاطب خارج از محدوده مجاز شماست.');
        }

        if (!$userIds) {
            throw new InvalidArgumentException('برای این انتخاب، مخاطب واجد شرایطی پیدا نشد.');
        }

        return [
            'individual_user_ids' => $userIds,
            'branch_ids' => [],
            'target_unit_id' => $targetUnitId > 0 ? $targetUnitId : (int)($this->scope->userRow($this->actorId)['unit_id'] ?? 0),
        ];
    }

    private function isUserEligibleForKind(int $userId, string $taskKind, array $actor, array $candidate, int $targetUnitId = 0): bool
    {
        if ($taskKind === 'personal_reminder') {
            return $userId === $this->actorId;
        }

        if ($taskKind === 'branch_reminder') {
            return $userId === $this->actorId || $this->scope->sharePrimaryBranch($this->actorId, $userId);
        }

        if ($userId === $this->actorId) {
            return false;
        }
        if ((int)($candidate['role_id'] ?? 0) <= 0) {
            return false;
        }

        // Cross-unit access is limited to the explicitly selected target unit.
        // A grant does not expose other units or unrelated task records.
        $sourceUnitId = $this->scope->organizationalUnitId($this->actorId);
        $candidateUnitId = (int)($candidate['unit_id'] ?? 0);
        $selectedUnitId = $targetUnitId > 0 ? $targetUnitId : $sourceUnitId;
        if ($candidateUnitId !== $sourceUnitId) {
            if ($candidateUnitId !== $selectedUnitId || $sourceUnitId <= 0 ||
                !$this->scope->hasDirectedUnitGrant($sourceUnitId, $candidateUnitId)) return false;
            // The grant is scoped to this selected unit's active users only.
            return true;
        }
        if ($selectedUnitId !== $sourceUnitId) return false;
        if (!$this->scope->isRoleAncestorOfUser($this->actorId, $userId)) return false;

        if ($this->scope->hasFullSystemScope()) {
            return true;
        }

        if ($this->scope->isBranchScopedUser($this->actorId)) {
            return $this->scope->shareBranch($this->actorId, $userId);
        }

        return $this->scope->shareRegion($this->actorId, $userId);
    }

    private function assertIdsAllowed(array $requested, array $allowed, string $message): void
    {
        $allowed = $this->normalizeIds($allowed);
        $invalid = array_diff($requested, $allowed);
        if ($invalid) {
            throw new InvalidArgumentException($message);
        }
    }

    private function normalizeIds($values): array
    {
        if (!is_array($values)) {
            return [];
        }

        $ids = [];
        foreach ($values as $value) {
            if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                continue;
            }
            $id = (int)$value;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    private function assertTaskKind(string $taskKind): void
    {
        if (!in_array($taskKind, ['organizational', 'personal_reminder', 'branch_reminder'], true)) {
            throw new InvalidArgumentException('نوع تسک معتبر نیست.');
        }
    }
}
