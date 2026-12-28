<?php

require_once BASE_PATH . '/app/services/ContactGroupService.php';

/** گزارش خلاصه مخاطبین، باشگاه، علاقه‌مندی و سناریو در محدوده کاربر. */
class ContactReportController
{
    public function __construct(private mysqli $db)
    {
    }

    public function index(): void
    {
        require_login();
        abort_if_cannot('view_contact_reports');
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        [$scope, $params] = $this->scope($userId);

        $summary = fetch_one(
            "SELECT COUNT(*) AS contacts,
                    COALESCE(SUM(p.contact_id IS NOT NULL), 0) AS members,
                    COALESCE(SUM(c.comm_status = 'opted_out'), 0) AS opted_out,
                    COALESCE(SUM(c.comm_status = 'invalid'), 0) AS invalid,
                    COALESCE(SUM(p.joined_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)), 0) AS joined_30
             FROM contacts c LEFT JOIN contact_club_profiles p ON p.contact_id = c.id
             WHERE c.archived_at IS NULL AND $scope",
            $params
        );
        $byRegion = fetch_all(
            "SELECT COALESCE(r.name, 'بدون استان') AS title, COUNT(*) AS contacts,
                    COALESCE(SUM(p.contact_id IS NOT NULL), 0) AS members
             FROM contacts c
             LEFT JOIN contact_club_profiles p ON p.contact_id = c.id
             LEFT JOIN regions r ON r.id = c.region_id
             WHERE c.archived_at IS NULL AND $scope
             GROUP BY r.id, r.name ORDER BY contacts DESC",
            $params
        ) ?: [];
        $byContract = fetch_all(
            "SELECT COALESCE(k.organization_name, 'بدون قرارداد') AS title, COUNT(*) AS members
             FROM contacts c
             JOIN contact_club_profiles p ON p.contact_id = c.id
             LEFT JOIN contracts k ON k.id = p.contract_id
             WHERE c.archived_at IS NULL AND $scope
             GROUP BY k.id, k.organization_name ORDER BY members DESC LIMIT 20",
            $params
        ) ?: [];
        $scenarios = fetch_all(
            "SELECT n.title, COUNT(*) AS total,
                    SUM(e.status = 'active') AS active,
                    COALESCE(SUM(e.end_reason = 'club_joined'), 0) AS joined,
                    COALESCE(SUM(e.end_reason = 'not_interested'), 0) AS not_interested,
                    COALESCE(SUM(e.end_reason = 'wrong_number'), 0) AS wrong_number
             FROM contact_scenarios e
             JOIN scenario_runs u ON u.id = e.run_id
             JOIN scenarios n ON n.id = u.scenario_id
             JOIN contacts c ON c.phone_normalized = e.phone_normalized
             WHERE $scope
             GROUP BY n.id, n.title ORDER BY n.id DESC",
            $params
        ) ?: [];
        $syncIssues = has_full_system_access()
            ? fetch_all('SELECT source, source_id, message, created_at FROM contact_sync_issues ORDER BY id DESC LIMIT 20') ?: []
            : [];

        $user_info = current_user();
        $NAV = 'گزارش مخاطبین';
        include BASE_PATH . '/app/views/contact-reports/index.php';
    }

    /** دسترسی کامل، استان‌های مستقیم کاربر یا شعبه‌های او. */
    private function scope(int $userId): array
    {
        if (has_full_system_access()) {
            return ['1 = 1', []];
        }
        $regions = (new ContactGroupService($this->db))->scopeForUser($userId)['full_region_ids'];
        $branches = array_column(fetch_all(
            'SELECT branch_id AS id FROM user_branches WHERE user_id = ?
             UNION SELECT user_branch_id FROM users WHERE id = ? AND user_branch_id IS NOT NULL',
            [$userId, $userId]
        ) ?: [], 'id');

        $parts = [];
        $params = [];
        foreach (['c.region_id' => $regions, 'c.home_branch_id' => $branches] as $column => $ids) {
            if ($ids) {
                $parts[] = "$column IN (" . implode(',', array_fill(0, count($ids), '?')) . ')';
                $params = array_merge($params, array_map('intval', $ids));
            }
        }

        return $parts ? ['(' . implode(' OR ', $parts) . ')', $params] : ['1 = 0', []];
    }
}
