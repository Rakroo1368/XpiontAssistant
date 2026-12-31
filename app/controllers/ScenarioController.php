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
        (new ScenarioService($this->db))->closeJoined();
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
                                'message_text' => $_POST['step_message'][$i] ?? '',
                            ];
                        }
                    }
                    $service->createScenario(
                        (string) ($_POST['title'] ?? ''), $steps, $userId, (string) ($_POST['call_script'] ?? '')
                    );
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
                        ['branch_id' => $branchId, 'start_at' => $this->startAt()] + $_POST,
                        (array) ($_POST['contacts'] ?? []),
                        (array) ($_POST['assignees'] ?? []),
                        $userId
                    );
                    return "{$result['enrolled']} مخاطب وارد سناریو شدند؛ {$result['skipped']} مورد واجد شرایط نبود.";
                }
                if ($action === 'cancel_run' || $action === 'cancel_contact') {
                    $runId = (int) ($_POST['run_id'] ?? 0);
                    $this->assertRunInScope($groupService, $scope, $runId);
                    $count = $service->cancelByManager(
                        $runId,
                        $action === 'cancel_contact' ? (int) ($_POST['enrollment_id'] ?? 0) : null
                    );
                    return "سناریوی $count مخاطب لغو شد.";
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
            }, ($_POST['back'] ?? '') === 'run' ? 'scenario-run?id=' . (int) ($_POST['run_id'] ?? 0) : 'scenarios');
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
        $variables = fetch_all(
            'SELECT variable_title_fa, variable_key FROM template_variables WHERE is_active = 1 ORDER BY id'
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
                 ORDER BY r.id DESC LIMIT 500",
                $groupIds
            ) ?: [];
        }

        // هدر برنامه این متغیر را از کنترلر انتظار دارد.
        $user_info = current_user();
        // اجرای بدون مخاطب فعال به بایگانی می‌رود.
        $archived = array_values(array_filter($runs, static fn($r) => (int) $r['active'] === 0));
        $runs = array_values(array_filter($runs, static fn($r) => (int) $r['active'] > 0));

        $NAV = 'سناریوهای ارتباطی';
        include BASE_PATH . '/app/views/scenarios/index.php';
    }

    /** تعداد تماس‌های در صف کاربر جاری (JSON) برای به‌روزرسانی اعلان منو. */
    public function pendingCount(): void
    {
        require_login();
        header('Cache-Control: no-store');
        $count = can('handle_scenario_calls')
            ? (new ScenarioService($this->db))->pendingCalls((int) ($_SESSION['user_id'] ?? 0))
            : 0;
        json_response(['success' => true, 'count' => $count]);
    }

    /** کارتابل تماس کاربر. */
    public function tasks(): void
    {
        require_login();
        abort_if_cannot('handle_scenario_calls');
        (new ScenarioService($this->db))->closeJoined();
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
            "SELECT s.id, s.due_at, s.result, s.note, s.enrollment_id, e.phone_normalized AS phone, c.full_name,
                    n.title, n.call_script, g.group_name
             FROM scenario_step_runs s
             JOIN contact_scenarios e ON e.id = s.enrollment_id AND e.status = 'active'
             JOIN scenario_runs r ON r.id = e.run_id
             JOIN scenarios n ON n.id = r.scenario_id
             JOIN contact_groups g ON g.id = r.group_id
             LEFT JOIN contacts c ON c.phone_normalized = e.phone_normalized
             WHERE s.status = 'waiting_user' AND s.assigned_user_id = ?
             ORDER BY s.due_at",
            [$userId]
        ) ?: [];

        // هدر برنامه این متغیر را از کنترلر انتظار دارد.
        $messages = $this->sentMessages(array_column($tasks, 'enrollment_id'));

        $user_info = current_user();
        $NAV = 'کارتابل تماس سناریو';
        include BASE_PATH . '/app/views/scenarios/tasks.php';
    }

    /** ثبت اطلاعات مخاطبِ یک وظیفه تماس و عضویت او در باشگاه. */
    public function contact(): void
    {
        require_login();
        abort_if_cannot('handle_scenario_calls');
        require_once BASE_PATH . '/app/services/ClubMembershipRules.php';
        require_once BASE_PATH . '/app/services/ContractAccessService.php';
        require_once BASE_PATH . '/app/services/InterestService.php';
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $stepId = (int) ($_GET['step'] ?? 0);

        $task = fetch_one(
            "SELECT s.id, e.phone_normalized AS phone, c.full_name, c.gender, c.age_group
             FROM scenario_step_runs s
             JOIN contact_scenarios e ON e.id = s.enrollment_id AND e.status = 'active'
             LEFT JOIN contacts c ON c.phone_normalized = e.phone_normalized
             WHERE s.id = ? AND s.status = 'waiting_user' AND s.assigned_user_id = ?",
            [$stepId, $userId]
        );
        if (!$task) {
            set_flash('error', 'این وظیفه به شما محول نشده یا بسته شده است.');
            redirect(BASE_URL . 'scenario-tasks');
            exit;
        }
        $contracts = ContractAccessService::selectableContracts($userId);

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            verify_csrf();
            try {
                $this->joinClub($task['phone'], $contracts, $userId);
                set_flash('success', 'مخاطب عضو باشگاه شد و تماس بسته شد.');
                redirect(BASE_URL . 'scenario-tasks');
            } catch (InvalidArgumentException $e) {
                set_flash('error', $e->getMessage());
                redirect(BASE_URL . 'scenario-contact?step=' . $stepId);
            } catch (Throwable $e) {
                error_log('[ScenarioController] ' . $e);
                set_flash('error', 'ثبت اطلاعات انجام نشد.');
                redirect(BASE_URL . 'scenario-contact?step=' . $stepId);
            }
            exit;
        }

        $user_info = current_user();
        $NAV = 'ثبت اطلاعات مخاطب';
        include BASE_PATH . '/app/views/scenarios/contact.php';
    }

    /** تاریخ شمسی و ساعت فرم را به زمان میلادی پایگاه داده تبدیل می‌کند. */
    private function startAt(): string
    {
        $latin = static fn(string $v): string => strtr(trim($v), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
        $date = $latin((string) ($_POST['start_date'] ?? ''));
        $time = $latin((string) ($_POST['start_time'] ?? ''));

        if (!preg_match('#^(1[34]\d{2})/(\d{1,2})/(\d{1,2})$#', $date, $d)
            || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)
            || $d[2] < 1 || $d[2] > 12 || $d[3] < 1 || $d[3] > 31) {
            throw new InvalidArgumentException('تاریخ و ساعت شروع معتبر نیست.');
        }
        [$year, $month, $day] = jalali_to_gregorian((int) $d[1], (int) $d[2], (int) $d[3]);

        return sprintf('%04d-%02d-%02d %s:00', $year, $month, $day, $time);
    }

    private function joinClub(string $phone, array $contracts, int $userId): void
    {
        $data = ['customer_phone_number' => $phone] + [
            'customer_name' => trim((string) ($_POST['customer_name'] ?? '')),
            'gender' => (string) ($_POST['gender'] ?? ''),
            'age_group' => (string) ($_POST['age_group'] ?? ''),
            'contract_id' => (int) ($_POST['contract_id'] ?? 0),
        ];
        $errors = ClubMembershipRules::errors($data);
        if ($errors) {
            throw new InvalidArgumentException(reset($errors)[0]);
        }
        $contract = array_column($contracts, null, 'id')[$data['contract_id']] ?? null;
        if (!$contract) {
            throw new InvalidArgumentException('قرارداد انتخاب‌شده مجاز نیست.');
        }
        $branchId = (int) (current_user()['user_branch_id'] ?? 0);
        $branch = fetch_one('SELECT region_id, city_id FROM branches WHERE id = ?', [$branchId]);
        if (!$branch) {
            throw new InvalidArgumentException('برای کاربر شما شعبه‌ای ثبت نشده است.');
        }
        $interests = new InterestService($this->db);
        if ($interests->memberIdByPhone($phone) !== null) {
            throw new InvalidArgumentException('این شماره قبلاً در باشگاه ثبت شده است.');
        }

        // trigger ها مخاطب و عضویت را می‌سازند و تماس سناریو را می‌بندند.
        $insert = $this->db->prepare(
            'INSERT INTO customers_tb (customer_name, customer_phone_number, gender, age_group, contract_id,
                organization_name_snapshot, customer_branch_id, region_id, city_id, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), customer_name = VALUES(customer_name),
                gender = VALUES(gender), age_group = VALUES(age_group), contract_id = VALUES(contract_id),
                organization_name_snapshot = VALUES(organization_name_snapshot),
                customer_branch_id = VALUES(customer_branch_id), region_id = VALUES(region_id),
                city_id = VALUES(city_id), created_by = VALUES(created_by), created_at = NOW(), is_member = 1'
        );
        $insert->execute([
            $data['customer_name'], $phone, $data['gender'], $data['age_group'], $data['contract_id'],
            $contract['organization_name'], $branchId, $branch['region_id'], $branch['city_id'], $userId,
        ]);
        $interests->saveFromForm($_POST, (int) $this->db->insert_id, $phone, $userId, 'call');
    }

    /** جزئیات یک اجرا: عملکرد کاربران، نتیجه تماس‌ها و وضعیت هر شماره. */
    public function run(): void
    {
        require_login();
        abort_if_cannot('manage_scenarios');
        (new ScenarioService($this->db))->closeJoined();
        $groupService = new ContactGroupService($this->db);
        $scope = $groupService->scopeForUser((int) ($_SESSION['user_id'] ?? 0));
        $runId = (int) ($_GET['id'] ?? 0);

        try {
            $this->assertRunInScope($groupService, $scope, $runId);
        } catch (InvalidArgumentException $e) {
            set_flash('error', $e->getMessage());
            redirect(BASE_URL . 'scenarios');
            exit;
        }

        $run = fetch_one(
            'SELECT r.*, s.title, g.group_name FROM scenario_runs r
             JOIN scenarios s ON s.id = r.scenario_id
             JOIN contact_groups g ON g.id = r.group_id WHERE r.id = ?',
            [$runId]
        );

        $userStats = fetch_all(
            "SELECT u.id, u.full_name,
                    COUNT(x.id) AS assigned,
                    COALESCE(SUM(x.status = 'done'), 0) AS done,
                    COALESCE(SUM(x.status = 'waiting_user'), 0) AS waiting,
                    COALESCE(SUM(x.status = 'waiting_user' AND x.result = 'no_answer'), 0) AS no_answer,
                    COALESCE(SUM(x.status = 'cancelled'), 0) AS cancelled,
                    COALESCE(SUM(x.result = 'joined'), 0) AS joined
             FROM scenario_run_assignees a
             JOIN users u ON u.id = a.user_id
             LEFT JOIN (SELECT s.* FROM scenario_step_runs s
                          JOIN contact_scenarios e ON e.id = s.enrollment_id
                         WHERE e.run_id = ?) x ON x.assigned_user_id = a.user_id
             WHERE a.run_id = ?
             GROUP BY u.id, u.full_name ORDER BY u.full_name",
            [$runId, $runId]
        ) ?: [];

        // آخرین مرحله هر مخاطب، وضعیت فعلی او است.
        $from = "FROM contact_scenarios e
                 JOIN scenario_step_runs s ON s.id =
                      (SELECT MAX(id) FROM scenario_step_runs WHERE enrollment_id = e.id)
                 JOIN scenario_steps p ON p.id = s.step_id
                 LEFT JOIN contacts c ON c.phone_normalized = e.phone_normalized
                 LEFT JOIN users u ON u.id = s.assigned_user_id
                 WHERE e.run_id = ?";

        // وضعیت قابل فیلتر هر شماره
        $stateSql = "CASE
            WHEN e.status = 'completed' AND e.end_reason = 'club_joined' THEN 'joined'
            WHEN e.status = 'completed' THEN 'finished'
            WHEN e.status = 'cancelled' AND e.end_reason = 'not_interested' THEN 'not_interested'
            WHEN e.status = 'cancelled' AND e.end_reason = 'wrong_number' THEN 'wrong_number'
            WHEN e.status = 'cancelled' THEN 'cancelled'
            WHEN s.status = 'waiting_user' AND s.result = 'no_answer' THEN 'no_answer'
            WHEN s.status = 'waiting_user' THEN 'waiting_call'
            WHEN s.status = 'failed' THEN 'sms_failed'
            WHEN p.step_type = 'sms' THEN 'waiting_sms'
            ELSE 'scheduled_call' END";

        $states = [
            'waiting_sms' => 'در انتظار پیامک', 'scheduled_call' => 'تماس زمان‌بندی‌شده',
            'waiting_call' => 'در کارتابل تماس', 'no_answer' => 'پاسخ نداد',
            'joined' => 'عضو باشگاه شد', 'not_interested' => 'عدم تمایل',
            'wrong_number' => 'شماره اشتباه', 'finished' => 'پایان مراحل',
            'cancelled' => 'لغو شده', 'sms_failed' => 'ارسال ناموفق',
        ];

        $stateCounts = array_column(
            fetch_all("SELECT {$stateSql} AS state, COUNT(*) AS n {$from} GROUP BY state", [$runId]) ?: [],
            'n',
            'state'
        );

        $filterState = isset($states[$_GET['state'] ?? '']) ? $_GET['state'] : '';
        $filterUser = (int) ($_GET['user_id'] ?? 0);
        $where = '';
        $params = [$runId];
        if ($filterState !== '') {
            $where .= " AND {$stateSql} = ?";
            $params[] = $filterState;
        }
        if ($filterUser > 0) {
            $where .= ' AND s.assigned_user_id = ?';
            $params[] = $filterUser;
        }

        $perPage = 50;
        $total = (int) fetch_one("SELECT COUNT(*) AS n {$from} {$where}", $params)['n'];
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));

        $rows = fetch_all(
            "SELECT e.id AS enrollment_id, e.phone_normalized AS phone, e.batch_no, e.status,
                    c.full_name, p.step_no, p.step_type, s.due_at, s.completed_at, s.result, s.note,
                    s.attempts, s.last_error, u.full_name AS user_name, {$stateSql} AS state
             {$from} {$where}
             ORDER BY e.id LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, ($page - 1) * $perPage])
        ) ?: [];

        $messages = $this->sentMessages(array_column($rows, 'enrollment_id'));
        $stepTexts = fetch_all(
            'SELECT step_no, step_type, delay_days, message_text FROM scenario_steps WHERE scenario_id = ? ORDER BY step_no',
            [(int) $run['scenario_id']]
        ) ?: [];
        $callScript = (string) (fetch_one('SELECT call_script FROM scenarios WHERE id = ?', [(int) $run['scenario_id']])['call_script'] ?? '');

        $user_info = current_user();
        $NAV = 'جزئیات اجرای سناریو';
        include BASE_PATH . '/app/views/scenarios/run.php';
    }

    private function assertRunInScope(ContactGroupService $groups, array $scope, int $runId): void
    {
        $run = fetch_one('SELECT group_id FROM scenario_runs WHERE id = ?', [$runId]);
        $groups->findGroup($scope, (int) ($run['group_id'] ?? 0));
    }

    /** پیامک‌های ارسال‌شده هر مخاطبِ سناریو: [enrollment_id => ردیف‌ها]. */
    private function sentMessages(array $enrollmentIds): array
    {
        if (!$enrollmentIds) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($enrollmentIds), '?'));
        $rows = fetch_all(
            "SELECT s.enrollment_id, p.step_no, m.message_text, m.status, m.created_at
             FROM scenario_step_runs s
             JOIN scenario_steps p ON p.id = s.step_id
             JOIN sms_messages m ON m.id = s.sms_message_id
             WHERE s.enrollment_id IN ($marks)
             ORDER BY m.id",
            array_map('intval', $enrollmentIds)
        ) ?: [];
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['enrollment_id']][] = $row;
        }

        return $grouped;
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
