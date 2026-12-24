<?php
/**
 * Shared organizational scope helpers for Tasks and Events.
 *
 * This service deliberately does not grant permissions based on the
 * super-admin role. Full-system scope is recognized only by the existing
 * has_full_system_access() guard (user #1 + direct user_permissions record).
 */
final class TaskScopeService
{
    private mysqli $db;
    private int $actorId;
    private array $userRowCache = [];
    private array $branchIdsCache = [];
    private array $regionIdsCache = [];
    private array $branchScopeCache = [];
    private array $roleAncestorCache = [];
    private ?array $roleParentCache = null;

    public function __construct(mysqli $db, ?int $actorId = null)
    {
        $this->db = $db;
        $this->actorId = $actorId ?? (int)($_SESSION['user_id'] ?? 0);
        if ($this->actorId <= 0) {
            throw new RuntimeException('برای بررسی محدوده دسترسی، کاربر واردشده لازم است.');
        }
    }

    public function actorId(): int
    {
        return $this->actorId;
    }

    public function hasFullSystemScope(): bool
    {
        if ($this->actorId !== (int)($_SESSION['user_id'] ?? 0)) {
            return false;
        }
        return function_exists('has_full_system_access') && has_full_system_access();
    }

    public function userRow(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }
        if (array_key_exists($userId, $this->userRowCache)) {
            return $this->userRowCache[$userId];
        }
        return $this->userRowCache[$userId] = (fetch_one(
            "SELECT u.id, u.full_name, u.role_id, u.user_branch_id, u.status,
                    r.role_slug, r.role_name, r.unit_id, r.parent_role_id
             FROM users u
             LEFT JOIN roles r ON r.id = u.role_id AND r.is_active = 1
             WHERE u.id = ? AND u.status = 1 AND u.deleted_at IS NULL
             LIMIT 1",
            [$userId]
        ) ?: null);
    }

    /**
     * A user's organizational unit comes only from their assigned role.
     * Unit permissions are directional target grants, not a way to infer
     * the grantor's organizational identity.
     */
    public function organizationalUnitId(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        $user = $this->userRow($userId);
        if (!$user) {
            return 0;
        }

        return max(0, (int)($user['unit_id'] ?? 0));
    }

    /**
     * Returns the union of the primary branch and extra user_branches.
     */
    public function branchIdsForUser(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        if (array_key_exists($userId, $this->branchIdsCache)) {
            return $this->branchIdsCache[$userId];
        }
        $rows = fetch_all(
            "SELECT b.id AS branch_id
             FROM users u
             INNER JOIN branches b ON b.id = u.user_branch_id AND b.is_active = 1
             WHERE u.id = ? AND u.status = 1 AND u.deleted_at IS NULL
             UNION
             SELECT b.id AS branch_id
             FROM user_branches ub
             INNER JOIN users u ON u.id = ub.user_id
             INNER JOIN branches b ON b.id = ub.branch_id AND b.is_active = 1
             WHERE ub.user_id = ? AND u.status = 1 AND u.deleted_at IS NULL",
            [$userId, $userId]
        ) ?: [];

        return $this->branchIdsCache[$userId] = array_values(array_unique(array_filter(
            array_map(static fn($row) => (int)$row['branch_id'], $rows),
            static fn($id) => $id > 0
        )));
    }

    /**
     * Returns direct user_regions plus regions containing any assigned branch.
     */
    public function regionIdsForUser(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        if (array_key_exists($userId, $this->regionIdsCache)) {
            return $this->regionIdsCache[$userId];
        }
        $rows = fetch_all(
            "SELECT ur.region_id
             FROM user_regions ur
             INNER JOIN users u ON u.id = ur.user_id
             INNER JOIN regions r ON r.id = ur.region_id AND r.is_active = 1
             WHERE ur.user_id = ? AND u.status = 1 AND u.deleted_at IS NULL
             UNION
             SELECT b.region_id
             FROM branches b
             INNER JOIN regions r ON r.id = b.region_id AND r.is_active = 1
             WHERE b.is_active = 1
               AND b.region_id IS NOT NULL
               AND b.id IN (
                    SELECT b1.id FROM users u1
                    INNER JOIN branches b1 ON b1.id = u1.user_branch_id AND b1.is_active = 1
                    WHERE u1.id = ? AND u1.status = 1 AND u1.deleted_at IS NULL
                    UNION
                    SELECT b2.id FROM user_branches ub
                    INNER JOIN users u2 ON u2.id = ub.user_id
                    INNER JOIN branches b2 ON b2.id = ub.branch_id AND b2.is_active = 1
                    WHERE ub.user_id = ? AND u2.status = 1 AND u2.deleted_at IS NULL
               )",
            [$userId, $userId, $userId]
        ) ?: [];

        return $this->regionIdsCache[$userId] = array_values(array_unique(array_filter(
            array_map(static fn($row) => (int)$row['region_id'], $rows),
            static fn($id) => $id > 0
        )));
    }

    public function isBranchScopedUser(int $userId): bool
    {
        if (array_key_exists($userId, $this->branchScopeCache)) {
            return $this->branchScopeCache[$userId];
        }
        $directRegions = fetch_one(
            "SELECT 1 AS found
             FROM user_regions ur
             INNER JOIN users u ON u.id = ur.user_id
             WHERE ur.user_id = ? AND u.status = 1 AND u.deleted_at IS NULL
             LIMIT 1",
            [$userId]
        );
        return $this->branchScopeCache[$userId] = (!$directRegions && count($this->branchIdsForUser($userId)) > 0);
    }

    public function shareBranch(int $firstUserId, int $secondUserId): bool
    {
        $first = $this->branchIdsForUser($firstUserId);
        $second = $this->branchIdsForUser($secondUserId);
        return (bool)array_intersect($first, $second);
    }

    /**
     * Reminder eligibility is based only on users.user_branch_id.
     * Extra user_branches assignments do not qualify a colleague.
     */
    public function sharePrimaryBranch(int $firstUserId, int $secondUserId): bool
    {
        if ($firstUserId <= 0 || $secondUserId <= 0) return false;
        return (bool)fetch_one(
            "SELECT 1 AS shared
             FROM users a
             INNER JOIN users b ON b.user_branch_id = a.user_branch_id
             INNER JOIN branches branch_row ON branch_row.id = a.user_branch_id AND branch_row.is_active = 1
             WHERE a.id = ? AND b.id = ?
               AND a.user_branch_id IS NOT NULL
               AND a.status = 1 AND a.deleted_at IS NULL
               AND b.status = 1 AND b.deleted_at IS NULL
             LIMIT 1",
            [$firstUserId, $secondUserId]
        );
    }

    public function shareRegion(int $firstUserId, int $secondUserId): bool
    {
        $first = $this->regionIdsForUser($firstUserId);
        $second = $this->regionIdsForUser($secondUserId);
        return (bool)array_intersect($first, $second);
    }

    public function isRoleAncestorOfUser(int $ancestorUserId, int $descendantUserId): bool
    {
        $cacheKey = $ancestorUserId . ':' . $descendantUserId;
        if (array_key_exists($cacheKey, $this->roleAncestorCache)) {
            return $this->roleAncestorCache[$cacheKey];
        }
        $ancestor = $this->userRow($ancestorUserId);
        $descendant = $this->userRow($descendantUserId);
        if (!$ancestor || !$descendant || empty($ancestor['role_id']) || empty($descendant['role_id'])) {
            return $this->roleAncestorCache[$cacheKey] = false;
        }

        $ancestorRoleId = (int)$ancestor['role_id'];
        $roleId = (int)$descendant['role_id'];
        // A user in the same role is a peer, not a role-tree ancestor.
        if ($roleId === $ancestorRoleId) {
            return $this->roleAncestorCache[$cacheKey] = false;
        }

        if ($this->roleParentCache === null) {
            $roles = fetch_all("SELECT id, parent_role_id FROM roles WHERE is_active = 1") ?: [];
            $this->roleParentCache = [];
            foreach ($roles as $role) {
                $this->roleParentCache[(int)$role['id']] = $role['parent_role_id'] === null
                    ? null
                    : (int)$role['parent_role_id'];
            }
        }
        $parentById = $this->roleParentCache;

        $visited = [];
        $roleId = (int)($parentById[$roleId] ?? 0);
        while ($roleId > 0 && !isset($visited[$roleId])) {
            $visited[$roleId] = true;
            if ($roleId === $ancestorRoleId) {
                return $this->roleAncestorCache[$cacheKey] = true;
            }
            $roleId = (int)($parentById[$roleId] ?? 0);
        }
        return $this->roleAncestorCache[$cacheKey] = false;
    }


    /**
     * Role ids strictly below the user's role in the role tree (children,
     * grandchildren, ...). The user's own role is never included, so peers
     * stay peers. Used for "superior can see subordinates' records" rules.
     */
    public function descendantRoleIdsForUser(int $userId): array
    {
        $user = $this->userRow($userId);
        if (!$user || empty($user['role_id'])) {
            return [];
        }
        if ($this->roleParentCache === null) {
            $roles = fetch_all("SELECT id, parent_role_id FROM roles WHERE is_active = 1") ?: [];
            $this->roleParentCache = [];
            foreach ($roles as $role) {
                $this->roleParentCache[(int)$role['id']] = $role['parent_role_id'] === null
                    ? null
                    : (int)$role['parent_role_id'];
            }
        }
        $childrenByParent = [];
        foreach ($this->roleParentCache as $roleId => $parentId) {
            if ($parentId !== null) {
                $childrenByParent[$parentId][] = $roleId;
            }
        }
        $rootId = (int)$user['role_id'];
        $found = [];
        $queue = $childrenByParent[$rootId] ?? [];
        while ($queue) {
            $id = array_shift($queue);
            if ($id === $rootId || isset($found[$id])) {
                continue;
            }
            $found[$id] = true;
            foreach ($childrenByParent[$id] ?? [] as $childId) {
                $queue[] = $childId;
            }
        }
        return array_keys($found);
    }

    /**
     * Role levels are measured by depth in the role-parent tree.
     * Returns roles at the same depth as the user or any deeper level.
     */
    public function roleIdsAtSameOrLowerLevelForUser(int $userId): array
    {
        $user = $this->userRow($userId);
        if (!$user || empty($user['role_id'])) {
            return [];
        }

        if ($this->roleParentCache === null) {
            $roles = fetch_all("SELECT id, parent_role_id FROM roles WHERE is_active = 1") ?: [];
            $this->roleParentCache = [];
            foreach ($roles as $role) {
                $this->roleParentCache[(int)$role['id']] = $role['parent_role_id'] === null
                    ? null
                    : (int)$role['parent_role_id'];
            }
        }

        $parentById = $this->roleParentCache;
        $depthCache = [];
        $depthOf = static function (int $roleId) use (&$depthCache, $parentById): ?int {
            if (array_key_exists($roleId, $depthCache)) {
                return $depthCache[$roleId];
            }
            if (!array_key_exists($roleId, $parentById)) {
                return null;
            }

            $depth = 0;
            $currentId = $roleId;
            $visited = [$currentId => true];
            while (true) {
                $parentId = $parentById[$currentId] ?? null;
                if ($parentId === null || $parentId <= 0 ||
                    !array_key_exists($parentId, $parentById) ||
                    isset($visited[$parentId])) {
                    break;
                }
                $depth++;
                $currentId = $parentId;
                $visited[$currentId] = true;
            }

            return $depthCache[$roleId] = $depth;
        };

        $actorDepth = $depthOf((int)$user['role_id']);
        if ($actorDepth === null) {
            return [];
        }

        $eligibleRoleIds = [];
        foreach (array_keys($parentById) as $roleId) {
            $candidateDepth = $depthOf((int)$roleId);
            if ($candidateDepth !== null && $candidateDepth >= $actorDepth) {
                $eligibleRoleIds[] = (int)$roleId;
            }
        }

        return $eligibleRoleIds;
    }

    /**
     * A cross-unit grant is directional: A -> B does not imply B -> A.
     * This check only authorizes task creation for the target unit; it does
     * not grant access to that unit's unrelated records.
     */
    public function hasDirectedUnitGrant(int $sourceUnitId, int $targetUnitId): bool
    {
        if ($sourceUnitId <= 0 || $targetUnitId <= 0 || $sourceUnitId === $targetUnitId) {
            return false;
        }
        return (bool)fetch_one(
            "SELECT 1 AS allowed
             FROM task_unit_permissions
             WHERE source_unit_id = ? AND target_unit_id = ? AND is_active = 1
             LIMIT 1",
            [$sourceUnitId, $targetUnitId]
        );
    }

    /**
     * SQL condition (no placeholders) that is true when $userExpr may act as a member of the branch
     * recipient $recipientAlias: never the task creator, and – when the recipient is limited to roles –
     * only users holding one of those roles. $userExpr must be an int literal or a trusted column expression.
     */
    public static function branchRecipientAccessSql(string $recipientAlias, string $userExpr): string
    {
        return "({$userExpr} <> (SELECT ct.creator_user_id FROM tasks ct WHERE ct.id = {$recipientAlias}.task_id)"
            . " AND (NOT EXISTS (SELECT 1 FROM task_recipient_roles rr0 WHERE rr0.task_recipient_id = {$recipientAlias}.id)"
            . " OR EXISTS (SELECT 1 FROM task_recipient_roles rr1 INNER JOIN users ru ON ru.role_id = rr1.role_id"
            . " WHERE rr1.task_recipient_id = {$recipientAlias}.id AND ru.id = {$userExpr})))";
    }

    /** PHP-side twin of branchRecipientAccessSql() for an already loaded branch recipient row (needs id, task_id, recipient_branch_id). */
    public function isBranchRecipientMember(array $recipient, int $userId): bool
    {
        if (($recipient['recipient_type'] ?? 'branch') !== 'branch') return false;
        if (!in_array((int)$recipient['recipient_branch_id'], $this->branchIdsForUser($userId), true)) return false;
        $creator = fetch_one("SELECT creator_user_id FROM tasks WHERE id = ? LIMIT 1", [(int)$recipient['task_id']]);
        if ($creator && (int)$creator['creator_user_id'] === $userId) return false;
        $restricted = fetch_one("SELECT 1 AS x FROM task_recipient_roles WHERE task_recipient_id = ? LIMIT 1", [(int)$recipient['id']]);
        if (!$restricted) return true;
        return (bool)fetch_one(
            "SELECT 1 AS x FROM task_recipient_roles rr INNER JOIN users u ON u.role_id = rr.role_id
             WHERE rr.task_recipient_id = ? AND u.id = ? LIMIT 1",
            [(int)$recipient['id'], $userId]
        );
    }

    /** Active users who count as members of a branch recipient (role-limited, never the task creator). */
    public function branchRecipientMemberIds(int $recipientId): array
    {
        $recipient = fetch_one(
            "SELECT tr.id, tr.task_id, tr.recipient_branch_id, t.creator_user_id
             FROM task_recipients tr INNER JOIN tasks t ON t.id = tr.task_id
             WHERE tr.id = ? AND tr.recipient_type = 'branch' LIMIT 1",
            [$recipientId]
        );
        if (!$recipient) return [];
        $rows = fetch_all(
            "SELECT DISTINCT u.id
             FROM users u LEFT JOIN user_branches ub ON ub.user_id = u.id
             WHERE u.status = 1 AND u.deleted_at IS NULL
               AND (u.user_branch_id = ? OR ub.branch_id = ?)
               AND u.id <> ?
               AND (NOT EXISTS (SELECT 1 FROM task_recipient_roles rr WHERE rr.task_recipient_id = ?)
                    OR u.role_id IN (SELECT role_id FROM task_recipient_roles WHERE task_recipient_id = ?))",
            [(int)$recipient['recipient_branch_id'], (int)$recipient['recipient_branch_id'], (int)$recipient['creator_user_id'], $recipientId, $recipientId]
        ) ?: [];
        return array_map('intval', array_column($rows, 'id'));
    }

    public function copyRecipientRoles(int $fromRecipientId, int $toRecipientId): void
    {
        $rows = fetch_all("SELECT role_id FROM task_recipient_roles WHERE task_recipient_id = ?", [$fromRecipientId]) ?: [];
        foreach ($rows as $row) {
            $stmt = $this->db->prepare("INSERT IGNORE INTO task_recipient_roles (task_recipient_id, role_id) VALUES (?, ?)");
            $roleId = (int)$row['role_id'];
            $stmt->bind_param('ii', $toRecipientId, $roleId);
            $stmt->execute();
            $stmt->close();
        }
    }
}
