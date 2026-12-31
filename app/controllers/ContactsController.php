<?php

require_once BASE_PATH . '/app/services/ContactRegistry.php';
require_once BASE_PATH . '/app/services/ContactGroupService.php';

/** همه اشخاص (اعضای باشگاه و شماره‌های واردشده) در یک فهرست. */
class ContactsController
{
    public function __construct(private mysqli $db)
    {
    }

    public function index(): void
    {
        require_login();
        abort_if_cannot('view_contacts');
        $registry = new ContactRegistry($this->db);
        [$scope, $params] = $this->scope((int) ($_SESSION['user_id'] ?? 0));
        $canManage = can('manage_contacts');

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            verify_csrf();
            abort_if_cannot('manage_contacts');
            try {
                $this->apply($registry, (string) ($_POST['action'] ?? ''), (int) ($_POST['id'] ?? 0), $scope, $params);
                set_flash('success', 'انجام شد.');
            } catch (InvalidArgumentException $e) {
                set_flash('error', $e->getMessage());
            } catch (mysqli_sql_exception $e) {
                error_log('[ContactsController] ' . $e->getMessage());
                set_flash('error', $e->getCode() === 1062 ? 'با این شماره مخاطب فعال دیگری ثبت شده است.' : 'خطا در ذخیره اطلاعات.');
            }
            redirect(BASE_URL . 'contacts?' . http_build_query(array_intersect_key($_GET, ['q' => 1, 'type' => 1, 'status' => 1, 'page' => 1])));
            exit;
        }

        $registry->syncNumbers();
        $q = trim((string) ($_GET['q'] ?? ''));
        $type = in_array($_GET['type'] ?? '', ['member', 'other'], true) ? $_GET['type'] : '';
        $status = in_array($_GET['status'] ?? '', ['allowed', 'opted_out', 'invalid', 'deleted'], true) ? $_GET['status'] : '';

        $where = "WHERE $scope";
        $where .= $status === 'deleted' ? ' AND c.deleted_at IS NOT NULL' : ' AND c.deleted_at IS NULL';
        if ($status !== '' && $status !== 'deleted') {
            $where .= ' AND c.comm_status = ?';
            $params[] = $status;
        }
        if ($type !== '') {
            $where .= ' AND c.is_member = ' . ($type === 'member' ? '1' : '0');
        }
        if ($q !== '') {
            $where .= ' AND (c.customer_name LIKE ? OR c.customer_phone_number LIKE ?)';
            array_push($params, "%$q%", "%$q%");
        }

        $perPage = 50;
        $total = (int) fetch_one("SELECT COUNT(*) AS n FROM contacts_tb c $where", $params)['n'];
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
        $contacts = fetch_all(
            "SELECT c.id, c.customer_name, c.customer_phone_number, c.gender, c.age_group, c.is_member,
                    c.comm_status, c.created_at, c.deleted_at, k.organization_name, r.name AS region_name,
                    (SELECT GROUP_CONCAT(o.organization_name SEPARATOR '، ')
                       FROM sms_bulk_numbers b JOIN sms_bulk_organizations o ON o.id = b.organization_id
                      WHERE b.normalized_phone = CONVERT(c.phone_normalized USING utf8mb4) COLLATE utf8mb4_unicode_ci) AS group_names
             FROM contacts_tb c
             LEFT JOIN contracts k ON k.id = c.contract_id
             LEFT JOIN regions r ON r.id = c.region_id
             $where ORDER BY c.id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, ($page - 1) * $perPage])
        ) ?: [];

        $user_info = current_user();
        $NAV = 'همه مخاطبین';
        include BASE_PATH . '/app/views/contacts/index.php';
    }

    private function apply(ContactRegistry $registry, string $action, int $id, string $scope, array $params): void
    {
        $contact = fetch_one(
            "SELECT c.id, c.phone_normalized, c.deleted_at FROM contacts_tb c WHERE c.id = ? AND $scope",
            array_merge([$id], $params)
        );
        if (!$contact) {
            throw new InvalidArgumentException('مخاطب یافت نشد یا دسترسی ندارید.');
        }
        $phone = (string) $contact['phone_normalized'];

        if ($action === 'delete') {
            execute_query('UPDATE contacts_tb SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL', [$id]);
            $registry->syncNumbers();
        } elseif ($action === 'restore') {
            execute_query('UPDATE contacts_tb SET deleted_at = NULL WHERE id = ?', [$id]);
            $registry->reactivateNumbers($phone);
            $registry->syncNumbers();
        } elseif (($action === 'block' || $action === 'unblock') && $phone !== '') {
            $registry->setStatus($phone, $action === 'block' ? 'opted_out' : 'allowed');
        } else {
            throw new InvalidArgumentException('عملیات نامعتبر است.');
        }
        LogService::update('customers', $id, 'تغییر وضعیت مخاطب', [], ['عملیات' => ['old' => null, 'new' => $action]]);
    }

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
        foreach (['c.region_id' => $regions, 'c.customer_branch_id' => $branches] as $column => $ids) {
            if ($ids) {
                $parts[] = "$column IN (" . implode(',', array_fill(0, count($ids), '?')) . ')';
                $params = array_merge($params, array_map('intval', $ids));
            }
        }

        return $parts ? ['(' . implode(' OR ', $parts) . ')', $params] : ['1 = 0', []];
    }
}
