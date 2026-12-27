<?php

require_once BASE_PATH . '/app/services/ScenarioService.php';

class ScenarioController
{
    public function __construct(private mysqli $db)
    {
    }

    /** مدیریت: تعریف سناریو، اجرا و پیگیری. */
    public function index(): void
    {
        require_login();
        abort_if_cannot('manage_scenarios');
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $branchId = (int) (current_user()['user_branch_id'] ?? 0);
        $groupService = new ContactGroupService($this->db);
        $service = new ScenarioService($this->db);
        $scope = $groupService->scopeForUser($userId);

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $this->handle(function () use ($service, $groupService, $scope, $userId, $branchId) {
                $action = (string) ($_POST['action'] ?? '');
                if ($action === 'create_scenario') {
                    $steps = [];
                    foreach ((array) ($_POST['step_type'] ?? []) as $i => $type) {
                        if ($type !== '') {
                            $steps[] = [
                                'type' => $type,
                                'delay_days' => $_POST['step_delay'][$i] ?? 0,
                                'template_id' => $_POST['step_template'][$i] ?? 0,
                            ];
                        }
                    }
                    $service->createScenario((string) ($_POST['title'] ?? ''), $steps, $userId);
                    return 'سناریو ذخیره شد.';
                }
                if ($action === 'create_run') {
                    if (!fetch_one(
                        'SELECT 1 FROM branch_sms_accounts WHERE branch_id = ? AND sms_account_id = ? AND is_active = 1',
                        [$branchId, (int) ($_POST['sms_account_id'] ?? 0)]
                    )) {
                        throw new InvalidArgumentException('حساب پیامک متعلق به شعبه شما نیست.');
                    }
                    $result = $service->createRun(
                        $scope,
                        ['branch_id' => $branchId] + $_POST,
                        (array) ($_POST['contacts'] ?? []),
                        (array) ($_POST['assignees'] ?? []),
                        $userId
                    );
                    return "{$result['enrolled']} مخاطب وارد سناریو شدند؛ {$result['skipped']} مورد واجد شرایط نبود.";
                }
                if ($action === 'stop_run' || $action === 'resume_run') {
                    $run = fetch_one('SELECT group_id FROM scenario_runs WHERE id = ?', [(int) ($_POST['run_id'] ?? 0)]);
                    $groupService->findGroup($scope, (int) ($run['group_id'] ?? 0));
                    execute_query(
                        'UPDATE scenario_runs SET status = ? WHERE id = ?',
                        [$action === 'stop_run' ? 'stopped' : 'running', (int) $_POST['run_id']]
                    );
                    return 'وضعیت اجرا تغییر کرد.';
                }
                throw new InvalidArgumentException('عملیات نامعتبر است.');
            }, 'scenarios');
        }

        $groups = $groupService->listGroups($scope);
        $groupIds = array_map('intval', array_column($groups, 'id'));
        $groupId = (int) ($_GET['group_id'] ?? 0);
        $groupId = in_array($groupId, $groupIds, true) ? $groupId : 0;
        $contacts = [];
        $users = [];
        if ($groupId) {
            $group = $groupService->findGroup($scope, $groupId);
            $contacts = fetch_all(
                "SELECT c.id, c.phone_normalized, c.full_name
                 FROM contact_group_members m JOIN contacts c ON c.id = m.contact_id
                 WHERE m.group_id = ? AND m.removed_at IS NULL AND c.comm_status = 'allowed'
                   AND c.archived_at IS NULL AND c.phone_normalized IS NOT NULL
                   AND NOT EXISTS (SELECT 1 FROM contact_club_profiles p WHERE p.contact_id = c.id)
                   AND NOT EXISTS (SELECT 1 FROM contact_scenarios e WHERE e.active_guard = c.phone_normalized)
                 ORDER BY c.id",
                [$groupId]
            ) ?: [];
            $regionId = (int) $group['region_id'];
            $users = fetch_all(
                'SELECT u.id, u.full_name FROM users u
                 WHERE u.status = 1 AND u.deleted_at IS NULL
                   AND (EXISTS (SELECT 1 FROM user_regions g WHERE g.user_id = u.id AND g.region_id = ?)
                     OR EXISTS (SELECT 1 FROM branches b WHERE b.region_id = ? AND (b.id = u.user_branch_id
                            OR b.id IN (SELECT branch_id FROM user_branches x WHERE x.user_id = u.id))))
                 ORDER BY u.full_name',
                [$regionId, $regionId]
            ) ?: [];
        }

        $scenarios = fetch_all('SELECT id, title FROM scenarios WHERE is_active = 1 ORDER BY id DESC') ?: [];
        $templates = fetch_all(
            "SELECT t.id, t.template_name FROM sms_templates t
             JOIN template_categories c ON c.id = t.category_id
             WHERE t.is_active = 1 AND c.is_active = 1 AND c.category_key = 'contact-bank'
             ORDER BY t.template_name"
        ) ?: [];
        $accounts = fetch_all(
            'SELECT a.id, a.account_name FROM branch_sms_accounts b
             JOIN sms_panel_accounts a ON a.id = b.sms_account_id AND a.is_active = 1
             WHERE b.branch_id = ? AND b.is_active = 1',
            [$branchId]
        ) ?: [];

        $runs = [];
        if ($groupIds) {
            $marks = implode(',', array_fill(0, count($groupIds), '?'));
            $runs = fetch_all(
                "SELECT r.id, r.status, r.start_at, s.title, g.group_name,
                        COUNT(e.id) AS total,
                        SUM(e.status = 'active') AS active,
                        SUM(e.status = 'completed') AS completed,
                        SUM(e.status = 'cancelled') AS cancelled,
                        (SELECT COUNT(*) FROM scenario_step_runs x JOIN contact_scenarios y ON y.id = x.enrollment_id
                          WHERE y.run_id = r.id AND x.status = 'failed') AS failed
                 FROM scenario_runs r
                 JOIN scenarios s ON s.id = r.scenario_id
                 JOIN contact_groups g ON g.id = r.group_id
                 LEFT JOIN contact_scenarios e ON e.run_id = r.id
                 WHERE r.group_id IN ($marks)
                 GROUP BY r.id, r.status, r.start_at, s.title, g.group_name
                 ORDER BY r.id DESC LIMIT 100",
                $groupIds
            ) ?: [];
        }

        // هدر برنامه این متغیر را از کنترلر انتظار دارد.
        $user_info = current_user();
        $NAV = 'سناریوهای ارتباطی';
        include BASE_PATH . '/app/views/scenarios/index.php';
    }

    /** کارتابل تماس کاربر. */
    public function tasks(): void
    {
        require_login();
        abort_if_cannot('handle_scenario_calls');
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $this->handle(function () use ($userId) {
                (new ScenarioService($this->db))->recordCall(
                    (int) ($_POST['step_run_id'] ?? 0),
                    $userId,
                    (string) ($_POST['result'] ?? ''),
                    (string) ($_POST['note'] ?? '')
                );
                return 'نتیجه تماس ثبت شد.';
            }, 'scenario-tasks');
        }

        $tasks = fetch_all(
            "SELECT s.id, s.due_at, s.result, s.note, e.phone_normalized AS phone, c.full_name,
                    n.title, g.group_name
             FROM scenario_step_runs s
             JOIN contact_scenarios e ON e.id = s.enrollment_id AND e.status = 'active'
             JOIN scenario_runs r ON r.id = e.run_id AND r.status = 'running'
             JOIN scenarios n ON n.id = r.scenario_id
             JOIN contact_groups g ON g.id = r.group_id
             LEFT JOIN contacts c ON c.phone_normalized = e.phone_normalized
             WHERE s.status = 'waiting_user' AND s.assigned_user_id = ?
             ORDER BY s.due_at LIMIT 200",
            [$userId]
        ) ?: [];

        // هدر برنامه این متغیر را از کنترلر انتظار دارد.
        $user_info = current_user();
        $NAV = 'کارتابل تماس سناریو';
        include BASE_PATH . '/app/views/scenarios/tasks.php';
    }

    private function handle(callable $action, string $back): void
    {
        verify_csrf();
        try {
            set_flash('success', $action());
        } catch (InvalidArgumentException $e) {
            set_flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('[ScenarioController] ' . $e);
            set_flash('error', 'خطایی در پردازش درخواست رخ داد.');
        }
        redirect(BASE_URL . $back);
        exit;
    }
}
