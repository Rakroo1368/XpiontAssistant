<?php

/**
 * خواندن گروه‌های مخاطبین در محدوده کاربر.
 *
 * $scope: full_region_ids, branch_region_ids, branch_city_ids.
 * ساخت و ویرایش گروه و شماره در صفحه پیامک انبوه انجام می‌شود.
 */
final class ContactGroupService
{
    public function __construct(private mysqli $db)
    {
    }

    /** همان محدوده ContactBankController::contactBankScope برای یک کاربر. */
    public function scopeForUser(int $userId): array
    {
        $full = array_column($this->rows(
            'SELECT r.id FROM user_regions u JOIN regions r ON r.id = u.region_id AND r.is_active = 1
             WHERE u.user_id = ?',
            [$userId]
        ), 'id');
        $branches = $this->rows(
            'SELECT DISTINCT b.region_id, b.city_id
             FROM branches b JOIN regions r ON r.id = b.region_id AND r.is_active = 1
             WHERE b.is_active = 1
               AND (b.id = (SELECT user_branch_id FROM users WHERE id = ?)
                    OR b.id IN (SELECT branch_id FROM user_branches WHERE user_id = ?))',
            [$userId, $userId]
        );

        return [
            'full_region_ids' => array_map('intval', $full),
            'branch_region_ids' => array_values(array_unique(array_map('intval', array_column($branches, 'region_id')))),
            'branch_city_ids' => array_values(array_unique(array_filter(array_map('intval', array_column($branches, 'city_id'))))),
        ];
    }

    /** فهرست گروه‌های مجاز همراه تعداد محاسباتی اعضای فعال. */
    public function listGroups(array $scope, bool $activeOnly = true): array
    {
        [$where, $params] = $this->scopeWhere($scope, 'g');
        $active = $activeOnly ? ' AND g.is_active = 1' : '';

        return $this->rows(
            "SELECT g.id, g.group_name, g.region_id, g.city_id, g.contract_id, g.description,
                    g.is_active,
                    (SELECT COUNT(*) FROM contact_group_members m
                      WHERE m.group_id = g.id AND m.removed_at IS NULL) AS member_count
             FROM contact_groups g
             WHERE g.system_key IS NULL AND {$where}{$active}
             ORDER BY g.group_name",
            $params
        );
    }

    /** گروه عادی در محدوده کاربر؛ در غیر این صورت استثنا. */
    public function findGroup(array $scope, int $groupId): array
    {
        return $this->assertGroup($scope, $groupId);
    }

    private function assertGroup(array $scope, int $groupId): array
    {
        [$where, $params] = $this->scopeWhere($scope, 'g');
        $rows = $this->rows(
            "SELECT g.* FROM contact_groups g WHERE g.id = ? AND g.system_key IS NULL AND {$where}",
            array_merge([$groupId], $params)
        );
        if (!$rows) {
            throw new InvalidArgumentException('گروه یافت نشد یا دسترسی ندارید.');
        }

        return $rows[0];
    }

    /** همان قاعده ContactBankController::organizationScopeWhere. */
    private function scopeWhere(array $scope, string $alias): array
    {
        $full = array_values($scope['full_region_ids'] ?? []);
        $branchOnly = array_values(array_diff($scope['branch_region_ids'] ?? [], $full));
        $cities = array_values($scope['branch_city_ids'] ?? []);
        $marks = static fn(array $v): string => implode(',', array_fill(0, count($v), '?'));
        $conditions = [];
        $params = [];

        if ($full) {
            $conditions[] = "{$alias}.region_id IN ({$marks($full)})";
            $params = $full;
        }
        if ($branchOnly) {
            $city = $cities
                ? "({$alias}.city_id IS NULL OR {$alias}.city_id IN ({$marks($cities)}))"
                : "{$alias}.city_id IS NULL";
            $conditions[] = "({$alias}.region_id IN ({$marks($branchOnly)}) AND {$city})";
            $params = array_merge($params, $branchOnly, $cities);
        }

        return $conditions ? ['(' . implode(' OR ', $conditions) . ')', $params] : ['1 = 0', []];
    }

    private function run(string $sql, array $params = []): mysqli_stmt
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params ?: null);

        return $stmt;
    }

    private function rows(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
