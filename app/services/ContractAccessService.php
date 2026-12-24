<?php
/**
 * Customer-facing contract visibility and selection rules.
 * National contracts are available to authorized customer-club users;
 * provincial contracts are limited to the user's assigned regions.
 */
final class ContractAccessService
{
    private static function hasFullSystemAccess(int $userId): bool
    {
        if ($userId !== 1) {
            return false;
        }

        return fetch_one(
            "SELECT 1 AS allowed
             FROM user_permissions up
             INNER JOIN permissions p ON p.id = up.permission_id
             WHERE up.user_id = ?
               AND p.permissions_slug = 'full_system_access'
             LIMIT 1",
            [$userId]
        ) !== null;
    }

    private static function accessibleRegionIds(int $userId): array
    {
        $rows = fetch_all(
            "SELECT DISTINCT scope.region_id
             FROM (
                 SELECT b.region_id
                 FROM user_branches ub
                 INNER JOIN branches b ON b.id = ub.branch_id
                 WHERE ub.user_id = ? AND b.region_id IS NOT NULL
                 UNION
                 SELECT b.region_id
                 FROM users u
                 INNER JOIN branches b ON b.id = u.user_branch_id
                 WHERE u.id = ? AND b.region_id IS NOT NULL
                 UNION
                 SELECT ur.region_id
                 FROM user_regions ur
                 WHERE ur.user_id = ?
             ) scope",
            [$userId, $userId, $userId]
        );

        return array_values(array_unique(array_map(
            'intval',
            array_column($rows ?: [], 'region_id')
        )));
    }

    public static function selectableContracts(int $userId, string $search = ''): array
    {
        if ($userId <= 0) {
            return [];
        }

        $where = ["c.status IN ('active', 'renewing', 'inactive')", "c.contract_type IN ('national', 'provincial')"];
        $params = [];

        if (!self::hasFullSystemAccess($userId)) {
            $regionIds = self::accessibleRegionIds($userId);
            if ($regionIds) {
                $where[] = "(c.contract_type = 'national' OR
                    (c.contract_type = 'provincial' AND c.region_id IN (" .
                    implode(',', array_fill(0, count($regionIds), '?')) . ")))";
                array_push($params, ...$regionIds);
            } else {
                $where[] = "c.contract_type = 'national'";
            }
        }

        if ($search !== '') {
            $where[] = "c.organization_name LIKE ?";
            $params[] = '%' . $search . '%';
        }

        return fetch_all(
            "SELECT c.id, c.organization_name, c.contract_type, c.region_id,
                    c.status, r.name AS region_name
             FROM contracts c
             LEFT JOIN regions r ON r.id = c.region_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY c.organization_name",
            $params
        ) ?: [];
    }

    public static function canSelectContract(int $userId, int $contractId): bool
    {
        if ($userId <= 0 || $contractId <= 0) {
            return false;
        }

        $where = [
            "c.id = ?",
            "c.status IN ('active', 'renewing', 'inactive')",
            "c.contract_type IN ('national', 'provincial')"
        ];
        $params = [$contractId];

        if (!self::hasFullSystemAccess($userId)) {
            $regionIds = self::accessibleRegionIds($userId);
            if ($regionIds) {
                $where[] = "(c.contract_type = 'national' OR
                    (c.contract_type = 'provincial' AND c.region_id IN (" .
                    implode(',', array_fill(0, count($regionIds), '?')) . ")))";
                array_push($params, ...$regionIds);
            } else {
                $where[] = "c.contract_type = 'national'";
            }
        }

        return fetch_one(
            "SELECT c.id FROM contracts c
             WHERE " . implode(' AND ', $where) . "
             LIMIT 1",
            $params
        ) !== null;
    }

    public static function contractName(int $contractId): ?string
    {
        if ($contractId <= 0) {
            return null;
        }

        $row = fetch_one(
            "SELECT organization_name FROM contracts WHERE id = ? LIMIT 1",
            [$contractId]
        );

        return $row['organization_name'] ?? null;
    }
}
