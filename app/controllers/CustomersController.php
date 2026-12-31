<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/services/CustomerFormFields.php';
require_once BASE_PATH . '/app/services/ContractAccessService.php';
require_once __DIR__ . '/../services/ClubMembershipRules.php';

class CustomersController
{

    private $db;

    public function __construct($mysqli)
    {
        $this->db = $mysqli;
    }

    public function index()
    {

        require_login();
        $userId = $_SESSION['user_id'];

        $user_info = current_user();
        abort_if_cannot('view_customers');

        $tables = [
            'branches',
            'categories',
            'information_sources',
            'order_statuses',
            'products',
            'regions',
            'cities'
        ];

        $all_data = [];
        $all_data['contracts'] = ContractAccessService::selectableContracts((int)$userId);
        foreach ($tables as $table) {
            $query = "SELECT * FROM `$table` WHERE is_active = 1";
            $result = fetch_all($query);  // استفاده از تابع فعلی‌ات
            $all_data[$table] = $result;
        }

        // استفاده از تابع کمکی
        $smsData = get_active_sms_panel();

        // مقداردهی متغیرها برای ویو
        $panelName    = $smsData['panel_name'] ?? '---';
        $panelBalance = $smsData['formatted_balance'] ?? '---';
        $allowedBranches = fetch_all(
            "SELECT b.id, b.branch_name FROM branches b 
             INNER JOIN user_branches ub ON b.id = ub.branch_id WHERE ub.user_id = ?",
            [$userId]
        );

        $NAV = "مدیریت مشتریان";
        include BASE_PATH . '/app/views/customer-clup.php';
    }

    private const ACTIONS = [

        /*
    |--------------------------------------------------------------------------
    | Customers
    |--------------------------------------------------------------------------
    */

        'get_customer_list' => [
            'method' => 'get_customer_list',
            'permission' => 'view_customers',
        ],

        'get_deleted_customer_list' => [
            'method' => 'get_deleted_customer_list',
            'permission' => 'view_customers',
        ],

        'get_customer_by_id' => [
            'method' => 'get_customer_by_id',
            'permission' => 'view_customers',
        ],

        'get_customer_by_number' => [
            'method' => 'get_customer_by_number',
            'permission' => 'view_customers',
        ],

        'get_customer_history' => [
            'method' => 'get_customer_history',
            'permission' => 'view_customers',
        ],

        'add_customer' => [
            'method' => 'add_customer',
            'permission' => 'create_customer',
        ],

        'update_customer' => [
            'method' => 'update_customer',
            'permission' => 'edit_customer',
        ],

        'soft_customer_delete' => [
            'method' => 'soft_customer_delete',
            'permission' => 'delete_customer',
        ],

        'undo_delete_customer' => [
            'method' => 'undo_delete_customer',
            'permission' => 'delete_customer',
        ],

        'export' => [
            'method' => 'export',
            'permission' => 'export_customers',
        ],

    ];
    public function ajaxHandler(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {

            $this->requireAjaxLogin();
            $this->ensurePostRequest();
            $this->verifyAjaxCsrf();

            $operation = $this->postString('operation', true);

            $this->dispatch($operation);
        } catch (Throwable $e) {

            error_log((string) $e);

            // فقط پیام خطاهای کنترل‌شده به کاربر نمایش داده می‌شود.
            $isSafe = in_array(get_class($e), [Exception::class, InvalidArgumentException::class], true);

            json_response([
                'success' => false,
                'message' => $isSafe ? $e->getMessage() : 'خطای داخلی سامانه رخ داده است.',
            ], 500);
        }
    }

    private function dispatch(string $operation): void
    {
        $action = self::ACTIONS[$operation] ?? null;

        if ($action === null) {
            json_response([
                'success' => false,
                'message' => 'عملیات نامعتبر است.',
            ], 400);
        }

        $method = $action['method'];
        $permission = $action['permission'];

        if (!method_exists($this, $method)) {
            throw new RuntimeException("Undefined action method: {$method}");
        }

        $this->requireAjaxPermission($permission);

        $this->{$method}();
    }

    private function get_customer_list(): void
    {
        $customerName      = $this->postString('customer_name');
        $customerPhone     = $this->postString('customer_phone_number');
        $gender            = $this->postString('gender');
        $ageGroup          = $this->postString('age_group');
        $organizationId    = $this->postInt('organizationId');
        $informationSource = $this->postInt('information_source');
        $dateFilter        = $this->postString('date_filter');
        $startDate         = $this->postString('start_date');
        $endDate           = $this->postString('end_date');
        $branchIdFilter    = $this->postInt('branch_id');

        $limit  = max(1, $this->postInt('limit') ?: 20);
        $offset = max(0, $this->postInt('offset'));

        $currentUserId = $_SESSION['user_id'] ?? 0;

        $userBranches = fetch_all(
            "SELECT branch_id
         FROM user_branches
         WHERE user_id = ?",
            [$currentUserId]
        );

        $allowedBranchIds = array_column($userBranches, 'branch_id');

        $baseSql = "
        FROM customers_tb
        LEFT JOIN information_sources
            ON information_sources.id = customers_tb.information_source_id
        LEFT JOIN branches
            ON branches.id = customers_tb.customer_branch_id
        LEFT JOIN contracts
            ON contracts.id = customers_tb.contract_id
        LEFT JOIN regions
            ON regions.id = customers_tb.region_id
        LEFT JOIN cities
            ON cities.id = customers_tb.city_id
        WHERE customers_tb.deleted_at IS NULL
    ";

        $where = '';
        $params = [];

        if ($customerName !== '') {
            $where .= " AND customers_tb.customer_name LIKE ? ";
            $params[] = "%{$customerName}%";
        }

        if ($branchIdFilter > 0) {

            if (in_array($branchIdFilter, $allowedBranchIds, true)) {

                $where .= " AND customers_tb.customer_branch_id = ? ";
                $params[] = $branchIdFilter;
            } else {

                $where .= " AND 1 = 0 ";
            }
        } else {

            if (!empty($allowedBranchIds)) {

                $placeholders = implode(',', array_fill(0, count($allowedBranchIds), '?'));

                $where .= " AND customers_tb.customer_branch_id IN ($placeholders) ";

                foreach ($allowedBranchIds as $id) {
                    $params[] = $id;
                }
            } else {

                $where .= " AND 1 = 0 ";
            }
        }

        if ($startDate !== '') {

            $dateParts = explode('/', $startDate);

            if (count($dateParts) === 3) {

                $gregorian = jalali_to_gregorian(
                    $dateParts[0],
                    $dateParts[1],
                    $dateParts[2],
                    '-'
                );

                $where .= " AND customers_tb.created_at >= ? ";
                $params[] = $gregorian . ' 00:00:00';
            }
        }

        if ($endDate !== '') {

            $dateParts = explode('/', $endDate);

            if (count($dateParts) === 3) {

                $gregorian = jalali_to_gregorian(
                    $dateParts[0],
                    $dateParts[1],
                    $dateParts[2],
                    '-'
                );

                $where .= " AND customers_tb.created_at <= ? ";
                $params[] = $gregorian . ' 23:59:59';
            }
        }

        if ($gender !== '') {
            $where .= " AND customers_tb.gender = ? ";
            $params[] = $gender;
        }

        if ($customerPhone !== '') {
            $where .= " AND customers_tb.customer_phone_number LIKE ? ";
            $params[] = "%{$customerPhone}%";
        }

        if ($ageGroup !== '') {
            $where .= " AND customers_tb.age_group = ? ";
            $params[] = $ageGroup;
        }

        if ($organizationId > 0) {
            $where .= " AND customers_tb.contract_id = ? ";
            $params[] = $organizationId;
        }

        if ($informationSource > 0) {
            $where .= " AND customers_tb.information_source_id = ? ";
            $params[] = $informationSource;
        }

        if ($dateFilter !== '') {

            $timezone = new DateTimeZone('Asia/Tehran');
            $now = new DateTime('now', $timezone);

            $start = null;
            $end = null;

            switch ($dateFilter) {

                case 'today':

                    $start = new DateTime('today', $timezone);
                    $end = clone $start;
                    $end->setTime(23, 59, 59);

                    break;

                case 'last_week':

                    $start = clone $now;
                    $start->modify('-7 days');
                    $start->setTime(0, 0, 0);

                    $end = clone $now;

                    break;

                case 'last_month':

                    $start = clone $now;
                    $start->modify('-1 month');
                    $start->setTime(0, 0, 0);

                    $end = clone $now;

                    break;
            }

            if ($start && $end) {

                $where .= " AND customers_tb.created_at BETWEEN ? AND ? ";

                $params[] = $start->format('Y-m-d H:i:s');
                $params[] = $end->format('Y-m-d H:i:s');
            }
        }

        $countSql = "
        SELECT COUNT(*) AS cnt
        {$baseSql}
        {$where}
    ";

        $countRow = fetch_one($countSql, $params);

        $totalRows = (int)($countRow['cnt'] ?? 0);

        $dataSql = "
        SELECT
            customers_tb.*,
            information_sources.source_name AS information_source_name,
            branches.branch_name AS branch_name,
            contracts.organization_name AS organization_name,
            regions.name AS region_name,
            cities.name AS city_name
        {$baseSql}
        {$where}
        ORDER BY customers_tb.created_at DESC
        LIMIT ?
        OFFSET ?
    ";

        $dataParams = $params;
        $dataParams[] = $limit;
        $dataParams[] = $offset;

        $customers = fetch_all($dataSql, $dataParams);

        foreach ($customers as &$customer) {

            if (!empty($customer['created_at'])) {

                $timestamp = strtotime($customer['created_at']);

                $customer['created_at_sh'] = $timestamp
                    ? jdate('Y-m-d ساعت: H:i:s', $timestamp)
                    : 'تاریخ نامعتبر';
            } else {

                $customer['created_at_sh'] = 'تاریخ موجود نیست';
            }
        }

        unset($customer);

        json_response([
            'success'      => true,
            'customers'    => $customers,
            'total_rows'   => $totalRows,
            'total_pages'  => (int)ceil($totalRows / $limit),
            'current_page' => (int)floor($offset / $limit) + 1,
        ]);
    }
    private function get_deleted_customer_list(): void
    {
        $customerName      = $this->postString('customer_name');
        $customerPhone     = $this->postString('customer_phone_number');
        $gender            = $this->postString('gender');
        $ageGroup          = $this->postString('age_group');
        $organizationId    = $this->postInt('organizationId');
        $informationSource = $this->postInt('information_source');
        $dateFilter        = $this->postString('date_filter');
        $startDate         = $this->postString('start_date');
        $endDate           = $this->postString('end_date');
        $branchIdFilter    = $this->postInt('branch_id');

        $limit  = max(1, $this->postInt('limit') ?: 10);
        $offset = max(0, $this->postInt('offset'));

        $currentUserId = $_SESSION['user_id'] ?? 0;

        $userBranches = fetch_all(
            "SELECT branch_id
         FROM user_branches
         WHERE user_id = ?",
            [$currentUserId]
        );

        $allowedBranchIds = array_column($userBranches, 'branch_id');

        $baseSql = "
        FROM customers_tb
        LEFT JOIN information_sources
            ON information_sources.id = customers_tb.information_source_id
        LEFT JOIN branches
            ON branches.id = customers_tb.customer_branch_id
        LEFT JOIN contracts
            ON contracts.id = customers_tb.contract_id
        LEFT JOIN regions
            ON regions.id = customers_tb.region_id
        LEFT JOIN cities
            ON cities.id = customers_tb.city_id
        WHERE customers_tb.deleted_at IS NOt NULL
    ";

        $where = '';
        $params = [];

        if ($customerName !== '') {
            $where .= " AND customers_tb.customer_name LIKE ? ";
            $params[] = "%{$customerName}%";
        }

        if ($branchIdFilter > 0) {

            if (in_array($branchIdFilter, $allowedBranchIds, true)) {

                $where .= " AND customers_tb.customer_branch_id = ? ";
                $params[] = $branchIdFilter;
            } else {

                $where .= " AND 1 = 0 ";
            }
        } else {

            if (!empty($allowedBranchIds)) {

                $placeholders = implode(',', array_fill(0, count($allowedBranchIds), '?'));

                $where .= " AND customers_tb.customer_branch_id IN ($placeholders) ";

                foreach ($allowedBranchIds as $id) {
                    $params[] = $id;
                }
            } else {

                $where .= " AND 1 = 0 ";
            }
        }

        if ($startDate !== '') {

            $dateParts = explode('/', $startDate);

            if (count($dateParts) === 3) {

                $gregorian = jalali_to_gregorian(
                    $dateParts[0],
                    $dateParts[1],
                    $dateParts[2],
                    '-'
                );

                $where .= " AND customers_tb.created_at >= ? ";
                $params[] = $gregorian . ' 00:00:00';
            }
        }

        if ($endDate !== '') {

            $dateParts = explode('/', $endDate);

            if (count($dateParts) === 3) {

                $gregorian = jalali_to_gregorian(
                    $dateParts[0],
                    $dateParts[1],
                    $dateParts[2],
                    '-'
                );

                $where .= " AND customers_tb.created_at <= ? ";
                $params[] = $gregorian . ' 23:59:59';
            }
        }

        if ($gender !== '') {
            $where .= " AND customers_tb.gender = ? ";
            $params[] = $gender;
        }

        if ($customerPhone !== '') {
            $where .= " AND customers_tb.customer_phone_number LIKE ? ";
            $params[] = "%{$customerPhone}%";
        }

        if ($ageGroup !== '') {
            $where .= " AND customers_tb.age_group = ? ";
            $params[] = $ageGroup;
        }

        if ($organizationId > 0) {
            $where .= " AND customers_tb.contract_id = ? ";
            $params[] = $organizationId;
        }

        if ($informationSource > 0) {
            $where .= " AND customers_tb.information_source_id = ? ";
            $params[] = $informationSource;
        }

        if ($dateFilter !== '') {

            $timezone = new DateTimeZone('Asia/Tehran');
            $now = new DateTime('now', $timezone);

            $start = null;
            $end = null;

            switch ($dateFilter) {

                case 'today':

                    $start = new DateTime('today', $timezone);
                    $end = clone $start;
                    $end->setTime(23, 59, 59);

                    break;

                case 'last_week':

                    $start = clone $now;
                    $start->modify('-7 days');
                    $start->setTime(0, 0, 0);

                    $end = clone $now;

                    break;

                case 'last_month':

                    $start = clone $now;
                    $start->modify('-1 month');
                    $start->setTime(0, 0, 0);

                    $end = clone $now;

                    break;
            }

            if ($start && $end) {

                $where .= " AND customers_tb.created_at BETWEEN ? AND ? ";

                $params[] = $start->format('Y-m-d H:i:s');
                $params[] = $end->format('Y-m-d H:i:s');
            }
        }

        $countSql = "
        SELECT COUNT(*) AS cnt
        {$baseSql}
        {$where}
    ";

        $countRow = fetch_one($countSql, $params);

        $totalRows = (int)($countRow['cnt'] ?? 0);

        $dataSql = "
        SELECT
            customers_tb.*,
            information_sources.source_name AS information_source_name,
            branches.branch_name AS branch_name,
            contracts.organization_name AS organization_name,
            regions.name AS region_name,
            cities.name AS city_name
        {$baseSql}
        {$where}
        ORDER BY customers_tb.created_at DESC
        LIMIT ?
        OFFSET ?
    ";

        $dataParams = $params;
        $dataParams[] = $limit;
        $dataParams[] = $offset;

        $customers = fetch_all($dataSql, $dataParams);

        foreach ($customers as &$customer) {

            if (!empty($customer['created_at'])) {

                $timestamp = strtotime($customer['created_at']);

                $customer['created_at_sh'] = $timestamp
                    ? jdate('Y-m-d ساعت: H:i:s', $timestamp)
                    : 'تاریخ نامعتبر';
            } else {

                $customer['created_at_sh'] = 'تاریخ موجود نیست';
            }
        }

        unset($customer);

        json_response([
            'success'      => true,
            'customers'    => $customers,
            'total_rows'   => $totalRows,
            'total_pages'  => (int)ceil($totalRows / $limit),
            'current_page' => (int)floor($offset / $limit) + 1,
        ]);
    }

    private function get_customer_by_id(): void
    {
        $id = $this->postInt('id');

        if ($id <= 0) {
            json_response([
                'success' => false,
                'message' => 'شناسه مشتری ارسال نشده است.'
            ]);
        }

        $customer = fetch_one("
        SELECT
            customers_tb.*,
            information_sources.source_name AS information_source_name,
            branches.branch_name AS branch_name,
            contracts.organization_name AS organization_name,
            regions.name AS region_name,
            cities.name AS city_name
        FROM customers_tb
        LEFT JOIN information_sources
            ON information_sources.id = customers_tb.information_source_id
        LEFT JOIN branches
            ON branches.id = customers_tb.customer_branch_id
        LEFT JOIN contracts
            ON contracts.id = customers_tb.contract_id
        LEFT JOIN regions
            ON regions.id = customers_tb.region_id
        LEFT JOIN cities
            ON cities.id = customers_tb.city_id
        WHERE customers_tb.id = ?
        LIMIT 1
    ", [$id]);

        if (!$customer) {
            json_response([
                'success' => false,
                'message' => 'مشتری یافت نشد.'
            ]);
        }

        json_response([
            'success' => true,
            'customer' => $customer
        ]);
    }

    private function get_customer_by_number(): void
    {
        $customerPhoneNumber = $this->postString('customer_phone_number', true);

        if ($customerPhoneNumber === '') {
            json_response([
                'success' => false,
                'message' => 'شماره موبایل ارسال نشده است.'
            ]);
        }

        $phoneSql = ClubMembershipRules::phoneSql('customers_tb.customer_phone_number');

        $customer = fetch_one("
        SELECT
            customers_tb.*,
            information_sources.source_name AS information_source_name,
            branches.branch_name AS branch_name,
            contracts.organization_name AS organization_name,
            regions.name AS region_name,
            cities.name AS city_name
        FROM customers_tb
        LEFT JOIN information_sources
            ON information_sources.id = customers_tb.information_source_id
        LEFT JOIN branches
            ON branches.id = customers_tb.customer_branch_id
        LEFT JOIN contracts
            ON contracts.id = customers_tb.contract_id
        LEFT JOIN regions
            ON regions.id = customers_tb.region_id
        LEFT JOIN cities
            ON cities.id = customers_tb.city_id
        WHERE customers_tb.deleted_at IS NULL AND {$phoneSql}
        LIMIT 1
    ", ClubMembershipRules::phoneVariants($customerPhoneNumber));

        if (!$customer) {
            json_response([
                'success' => false,
                'message' => 'مشتری یافت نشد.',
                'contact' => $this->findBankContact($customerPhoneNumber),
            ]);
        }

        json_response([
            'success' => true,
            'customer' => $customer
        ]);
    }

    private function add_customer(): void
    {

        $data = $this->getCustomerFormData();
        $this->assertMembershipData($data);
        $this->validateSelectableCustomerContract($data);

        $this->validateVisitLookups($data);


        $existingCustomer = $this->findCustomerByPhone($data['customer_phone_number']);

        if ($existingCustomer) {

            json_response([
                'success' => false,
                'message' => 'این شماره تلفن قبلاً ثبت شده است.',
                'errors' => [
                    'customer_phone_number' => [
                        'این شماره تلفن قبلاً ثبت شده است.'
                    ]
                ]
            ], 422);
        }


        $data['customer_phone_number'] = BulkSmsPhoneNormalizer::normalize($data['customer_phone_number'])['phone'];

        $this->applyFieldSettings($data, null);

        // استان و شهر در فرم نیست و از شعبه کاربر ثبت‌کننده گرفته می‌شود.
        $branchPlace = fetch_one(
            'SELECT region_id, city_id FROM branches WHERE id = ?',
            [current_user()['user_branch_id']]
        ) ?: ['region_id' => null, 'city_id' => null];

        $logData = $this->customerLogData($data);



        $result = execute_query(

            "
        INSERT INTO customers_tb
        (
            customer_phone_number,
            customer_name,
            gender,
            age_group,
            contract_id,
            organization_name_snapshot,
            customer_description,
            information_source_id,
            nationalCode,
            customer_address,
            customer_official_position,
            visit_reason_id,
            visit_result_id,
            customer_branch_id,
            region_id,
            city_id,
            created_by
        )

        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), customer_name = VALUES(customer_name), gender = VALUES(gender), age_group = VALUES(age_group), contract_id = VALUES(contract_id), organization_name_snapshot = VALUES(organization_name_snapshot), customer_description = VALUES(customer_description), information_source_id = VALUES(information_source_id), nationalCode = VALUES(nationalCode), customer_address = VALUES(customer_address), customer_official_position = VALUES(customer_official_position), visit_reason_id = VALUES(visit_reason_id), visit_result_id = VALUES(visit_result_id), customer_branch_id = VALUES(customer_branch_id), region_id = VALUES(region_id), city_id = VALUES(city_id), created_by = VALUES(created_by), created_at = NOW(), deleted_at = NULL, is_member = 1
        ",

            [

                $data['customer_phone_number'],
                $data['customer_name'],
                $data['gender'],
                $data['age_group'],
                $data['contract_id'],
                $data['organization_name_snapshot'],
                $data['customer_description'],
                $data['information_source_id'] ?: null,
                $data['nationalCode'],
                $data['customer_address'],
                $data['customer_official_position'],
                $data['visit_reason_id'] ?: null,
                $data['visit_result_id'] ?: null,
                current_user()['user_branch_id'],
                $branchPlace['region_id'],
                $branchPlace['city_id'],
                current_user()['id']
            ],

            true
        );


        if (!$result) {

            LogService::create(
                'customers',
                0,
                'خطا در ثبت مشتری',
                $logData,
                'fail'
            );

            throw new Exception(
                'خطا در ثبت مشتری.'
            );
        }



        $customerId = $result['last_id'];


        $response = [
            'success' => true,
            'message' => 'مشتری جدید ثبت شد.',
            'customer_id' => (int)$customerId
        ];


        $this->saveInterests((int) $customerId, (string) $data['customer_phone_number']);

        $this->createCustomerOrder(
            $customerId,
            $data,
            $response
        );


        LogService::create(
            'customers',
            $customerId,
            'ثبت مشتری جدید',
            $logData,
            'success'
        );


        json_response($response);
    }

    private function update_customer(): void
    {

        $data = $this->getCustomerFormData();

        $this->validateVisitLookups($data);



        $existingCustomer = $this->findCustomerByPhone($data['customer_phone_number']);

        if (!$existingCustomer) {

            json_response([
                'success' => false,
                'message' => 'مشتری یافت نشد.'
            ], 404);
        }

        $this->validateSelectableCustomerContract($data, false, $existingCustomer);
        $this->assertMembershipData($data);

        $customerId =
            $existingCustomer['id'];



        $this->applyFieldSettings($data, $existingCustomer);

        $logData =
            $this->customerLogData($data);

        $this->saveInterests((int) $customerId, (string) $data['customer_phone_number']);

        // اطلاعات مشتری تغییری نکرده (مثلاً فقط سفارش جدید ثبت می‌شود): بدون UPDATE و بدون لاگ ویرایش
        if (!$this->customerHasChanges($existingCustomer, $data)) {
            $response = [
                'success' => true,
                'message' => 'اطلاعات مشتری تغییری نکرده است.',
                'customer_id' => (int)$customerId,
            ];
            $this->createCustomerOrder($customerId, $data, $response);
            json_response($response);
        }

        $result = execute_query(

            "
        UPDATE customers_tb SET

            customer_name=?,
            gender=?,
            age_group=?,
            contract_id=?,
            organization_name_snapshot=?,
            information_source_id=?,
            nationalCode=?,
            customer_description=?,
            customer_address=?,
            customer_official_position=?,
            visit_reason_id=?,
            visit_result_id=?

        WHERE id=?
        ",

            [

                $data['customer_name'],
                $data['gender'],
                $data['age_group'],
                $data['contract_id'],
                $data['organization_name_snapshot'],
                $data['information_source_id'] ?: null,
                $data['nationalCode'],
                $data['customer_description'],
                $data['customer_address'],
                $data['customer_official_position'],
                $data['visit_reason_id'] ?: null,
                $data['visit_result_id'] ?: null,
                $customerId
            ]
        );



        if (!$result) {

            LogService::update(
                'customers',
                $customerId,
                'خطا در ویرایش مشتری',
                $existingCustomer,
                $logData,
                'fail'
            );

            throw new Exception(
                'خطا در بروزرسانی مشتری.'
            );
        }



        $response = [
            'success' => true,
            'message' => 'اطلاعات مشتری بروزرسانی شد.',
            'customer_id' => (int)$customerId
        ];



        $this->createCustomerOrder(
            $customerId,
            $data,
            $response
        );



        LogService::update(
            'customers',
            $customerId,
            'ویرایش مشتری',
            $existingCustomer,
            $logData,
            'success'
        );


        json_response($response);
    }

    private function soft_customer_delete(): void
    {
        $id = $this->postInt('id');
        $ids = $_POST['ids'] ?? [];

        if ($id > 0 && empty($ids)) {
            $ids = [$id];
        }

        if (empty($ids) || !is_array($ids)) {
            throw new Exception('شناسه مشتری ارسال نشده است.');
        }

        $this->assertCustomersInScope($ids);

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $result = execute_query(
            "UPDATE customers_tb SET deleted_at = NOW() WHERE id IN ($placeholders)",
            $ids
        );

        if (!$result) {

            foreach ($ids as $customerId) {
                LogService::delete(
                    'customers',
                    $customerId,
                    'خطا در حذف نرم مشتری',
                    null,
                    'fail'
                );
            }

            throw new Exception('خطا در حذف مشتری.');
        }

        foreach ($ids as $customerId) {
            LogService::delete(
                'customers',
                $customerId,
                'حذف نرم مشتری',
                null,
                'success'
            );
        }

        json_response([
            'success' => true,
            'message' => count($ids) === 1
                ? 'مشتری با موفقیت حذف شد.'
                : count($ids) . ' مشتری با موفقیت حذف شدند.',
            'ids' => $ids
        ]);
    }


    private function undo_delete_customer(): void
    {
        $id = $this->postInt('id');
        $ids = $_POST['ids'] ?? [];

        if ($id > 0 && empty($ids)) {
            $ids = [$id];
        }

        if (empty($ids) || !is_array($ids)) {
            throw new Exception('شناسه مشتری ارسال نشده است.');
        }

        $this->assertCustomersInScope($ids);
        $this->assertPhonesFreeForRestore($ids);

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $result = execute_query(
            "UPDATE customers_tb SET deleted_at = NULL WHERE id IN ($placeholders)",
            $ids
        );

        if (!$result) {

            foreach ($ids as $customerId) {
                LogService::restore(
                    'customers',
                    $customerId,
                    'خطا در فعالسازی مشتری',
                    null,
                    null,
                    'fail'
                );
            }

            throw new Exception('خطا در فعالسازی مشتری.');
        }

        foreach ($ids as $customerId) {
            LogService::restore(
                'customers',
                $customerId,
                'فعالسازی مشتری',
                null,
                null,
                'success'
            );
        }

        json_response([
            'success' => true,
            'message' => count($ids) === 1
                ? 'مشتری با موفقیت فعال شد.'
                : count($ids) . ' مشتری با موفقیت فعال شدند.',
            'ids' => $ids
        ]);
    }


    private function get_customer_history(): void
    {
        require_once BASE_PATH . '/app/services/ContactHistoryService.php';
        global $mysqli;
        $customerId = $this->postInt('customer_id', true);

        $timeline = (new ContactHistoryService($mysqli))->timeline($customerId);
        foreach ($timeline as &$item) {
            if (!empty($item['event_time'])) {
                $item['event_time'] = jdate('Y/m/d H:i:s', strtotime($item['event_time']));
            }
        }
        unset($item);

        $categories = fetch_all('SELECT id, category_name FROM categories') ?: [];

        json_response([
            'success' => true,
            'data' => [
                'timeline'    => $timeline,
                'categoryMap' => array_column($categories, 'category_name', 'id'),
            ],
        ]);
    }

    public function export()
    {
        $current_user_id = $_SESSION['user_id'] ?? 0;
        abort_if_cannot('export_customers');

        $customer_name         = $this->postString('customer_name');
        $customer_phone_number = $this->postString('customer_phone_number');
        $gender                = $this->postString('gender');
        $age_group             = $this->postString('age_group');
        $organizationId        = $this->postInt('organizationId');
        $information_source    = $this->postInt('information_source');
        $branch_id_filter      = $this->postInt('branch_id');
        $start_date            = $this->postString('start_date');
        $end_date              = $this->postString('end_date');
        $date_filter           = $this->postString('date_filter');
        $deleted = $this->postString('deleted', false);

        // لیست شعب مجاز کاربر از جدول واسط
        $user_branches_res = fetch_all(
            "SELECT branch_id FROM user_branches WHERE user_id = ?",
            [$current_user_id]
        );
        $whereDeleted = match ($deleted) {
            'deleted' => 'customers_tb.deleted_at IS NOT NULL',
            default   => 'customers_tb.deleted_at IS NULL',
        };
        $allowed_branch_ids = array_map('intval', array_column($user_branches_res ?: [], 'branch_id'));

        $customer_name = trim($_POST['customer_name'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $customer_phone_number = trim($_POST['customer_phone_number'] ?? '');
        $age_group = trim($_POST['age_group'] ?? '');
        $organizationId = trim($_POST['organizationId'] ?? '');
        $information_source = trim($_POST['information_source'] ?? '');

        $branch_id_filter = isset($_POST['branch_id']) && $_POST['branch_id'] !== ''
            ? (int) $_POST['branch_id']
            : null;

        $base_sql = "
        FROM customers_tb
        LEFT JOIN information_sources
            ON information_sources.id = customers_tb.information_source_id
        LEFT JOIN branches
            ON branches.id = customers_tb.customer_branch_id
        LEFT JOIN contracts
            ON contracts.id = customers_tb.contract_id
        LEFT JOIN regions
            ON regions.id = customers_tb.region_id
        LEFT JOIN cities
            ON cities.id = customers_tb.city_id
        WHERE {$whereDeleted}
        ";

        $where = '';
        $params = [];

        if ($customer_name !== '') {
            $where .= " AND customers_tb.customer_name LIKE ? ";
            $params[] = '%' . $customer_name . '%';
        }

        // محدودیت اصلی دسترسی شعب
        if ($branch_id_filter !== null) {
            if (in_array($branch_id_filter, $allowed_branch_ids, true)) {
                $where .= " AND customers_tb.customer_branch_id = ? ";
                $params[] = $branch_id_filter;
            } else {
                $where .= " AND 1 = 0 ";
            }
        } else {
            if (!empty($allowed_branch_ids)) {
                $placeholders = implode(',', array_fill(0, count($allowed_branch_ids), '?'));
                $where .= " AND customers_tb.customer_branch_id IN ($placeholders) ";

                foreach ($allowed_branch_ids as $id) {
                    $params[] = $id;
                }
            } else {
                $where .= " AND 1 = 0 ";
            }
        }

        // بازه تاریخ شمسی از فرم
        if (!empty($_POST['start_date'])) {
            $date_parts = explode('/', $_POST['start_date']);

            if (count($date_parts) === 3) {
                $gregorian = jalali_to_gregorian(
                    (int) $date_parts[0],
                    (int) $date_parts[1],
                    (int) $date_parts[2],
                    '-'
                );

                $where .= " AND customers_tb.created_at >= ? ";
                $params[] = $gregorian . ' 00:00:00';
            }
        }

        if (!empty($_POST['end_date'])) {
            $date_parts = explode('/', $_POST['end_date']);

            if (count($date_parts) === 3) {
                $gregorian = jalali_to_gregorian(
                    (int) $date_parts[0],
                    (int) $date_parts[1],
                    (int) $date_parts[2],
                    '-'
                );

                $where .= " AND customers_tb.created_at <= ? ";
                $params[] = $gregorian . ' 23:59:59';
            }
        }

        if ($gender !== '') {
            $where .= " AND customers_tb.gender = ? ";
            $params[] = $gender;
        }

        if ($customer_phone_number !== '') {
            $where .= " AND customers_tb.customer_phone_number LIKE ? ";
            $params[] = '%' . $customer_phone_number . '%';
        }

        if ($age_group !== '') {
            $where .= " AND customers_tb.age_group = ? ";
            $params[] = $age_group;
        }

        if ($organizationId !== '') {
            $where .= " AND customers_tb.contract_id = ? ";
            $params[] = $organizationId;
        }

        if ($information_source !== '') {
            $where .= " AND customers_tb.information_source_id = ? ";
            $params[] = $information_source;
        }

        // اگر فیلترهای آماده تاریخ هم داری، همان منطق قبلی خودت


        $sql = "
        SELECT
            customers_tb.id,
            customers_tb.customer_name,
            customers_tb.customer_phone_number,
            customers_tb.gender,
            customers_tb.age_group,
            customers_tb.created_at,

            branches.branch_name AS branch_name,
            contracts.organization_name AS organization_name,
            regions.name AS region_name,
            cities.name AS city_name,
            information_sources.source_name AS information_source_name

        " . $base_sql . $where . "
        ORDER BY customers_tb.created_at DESC
        ";

        $customers = fetch_all($sql, $params);

        if ($customers === false) {
            if ($customers === false) {

                LogService::export(
                    'customers',
                    'خطا در خروجی اکسل مشتریان',
                    [
                        'filters' => $_POST
                    ],
                    'fail'
                );

                die('خطا در دریافت اطلاعات خروجی');
            }
            die('خطا در دریافت اطلاعات خروجی');
        }
        LogService::export(
            'customers',
            'خروجی اکسل مشتریان',
            [
                'filters' => [
                    'customer_name'         => $customer_name,
                    'customer_phone_number' => $customer_phone_number,
                    'gender'                => $gender,
                    'age_group'             => $age_group,
                    'contract_id'           => $organizationId,
                    'information_source'    => $information_source,
                    'branch_id'             => $branch_id_filter,
                    'start_date'            => $_POST['start_date'] ?? null,
                    'end_date'              => $_POST['end_date'] ?? null,
                ],
                'export_count' => count($customers),
                'file_name'    => 'customers_export_' . date('Ymd_His') . '.xls'
            ]
        );
        $filename = 'customers_export_' . date('Ymd_His') . '.xls';

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo "\xEF\xBB\xBF"; ?>

        <html>

        <head>
            <meta charset="UTF-8">
            <style>
                table {
                    border-collapse: collapse;
                    direction: rtl;
                    font-family: Tahoma, Arial, sans-serif;
                    font-size: 12px;
                }

                th,
                td {
                    border: 1px solid #999;
                    padding: 6px 10px;
                    text-align: right;
                    mso-number-format: "\@";
                }

                th {
                    background-color: #e9ecef;
                    font-weight: bold;
                }
            </style>
        </head>

        <body dir="rtl">
            <table>
                <thead>
                    <tr>
                        <th>ردیف</th>
                        <th>نام مشتری</th>
                        <th>شماره تماس</th>
                        <th>جنسیت</th>
                        <th>گروه سنی</th>
                        <th>شعبه</th>
                        <th>سازمان</th>
                        <th>استان / شهر</th>
                        <th>نحوه آشنایی</th>
                        <th>تاریخ ثبت</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($customers)): ?>
                        <?php foreach ($customers as $index => $customer): ?>
                            <?php
                            $created_at_sh = '---';

                            if (!empty($customer['created_at'])) {
                                $timestamp = strtotime($customer['created_at']);

                                if ($timestamp !== false) {
                                    $created_at_sh = jdate('Y/m/d H:i:s', $timestamp);
                                }
                            }

                            $gender_label = $customer['gender'] ?? '---';

                            if ($gender_label === 'male') {
                                $gender_label = 'مرد';
                            } elseif ($gender_label === 'female') {
                                $gender_label = 'زن';
                            }
                            ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($customer['customer_name'] ?? '---', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($customer['customer_phone_number'] ?? '---', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($gender_label ?: '---', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($customer['age_group'] ?? '---', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($customer['branch_name'] ?? '---', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($customer['organization_name'] ?? '---', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars(($customer['region_name'] ?? '---') . (!empty($customer['city_name']) ? ' / ' . $customer['city_name'] : ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($customer['information_source_name'] ?? '---', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($created_at_sh, ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10">داده‌ای برای خروجی وجود ندارد</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </body>

        </html>
<?php
        exit;
    }


    private function validateSelectableCustomerContract(array &$data, bool $required = true, ?array $existing = null): void
    {
        $contractId = (int)($data['contract_id'] ?? 0);
        $userId = (int)($_SESSION['user_id'] ?? 0);

        if ($contractId <= 0 && !$required) {
            $data['contract_id'] = !empty($existing['contract_id']) ? (int)$existing['contract_id'] : null;
            $data['organization_name_snapshot'] = $existing['organization_name_snapshot'] ?? null;
            return;
        }

        if (!ContractAccessService::canSelectContract($userId, $contractId)) {
            json_response([
                'success' => false,
                'message' => 'سازمان انتخاب‌شده معتبر نیست یا به آن دسترسی ندارید.',
                'errors' => ['organizationId' => ['سازمان را از فهرست مجاز انتخاب کنید.']],
            ], 422);
        }

        $name = ContractAccessService::contractName($contractId);
        if ($name === null) {
            json_response([
                'success' => false,
                'message' => 'پرونده قرارداد انتخاب‌شده یافت نشد.',
            ], 422);
        }

        $sameExistingContract = $existing !== null
            && (int)($existing['contract_id'] ?? 0) === $contractId;

        $data['organization_name_snapshot'] = $sameExistingContract
            ? ($existing['organization_name_snapshot'] ?? $name)
            : $name;
    }

    private function assertMembershipData(array $data): void
    {
        $errors = ClubMembershipRules::errors($data);

        if ($errors) {
            json_response([
                'success' => false,
                'message' => reset($errors)[0],
                'errors' => $errors,
            ], 422);
        }
    }

    /** برگشت از بایگانی فقط وقتی مجاز است که با همان شماره مشتری فعالی ثبت نشده باشد. */
    private function assertPhonesFreeForRestore(array $ids): void
    {
        $restoring = [];

        foreach (array_unique(array_map('intval', $ids)) as $id) {
            $customer = fetch_one('SELECT customer_name, customer_phone_number FROM customers_tb WHERE id = ?', [$id]);
            $phone = trim((string) ($customer['customer_phone_number'] ?? ''));

            if ($phone === '') {
                continue;
            }

            $key = ClubMembershipRules::phoneVariants($phone)[0];
            if (isset($restoring[$key]) || $this->findCustomerByPhone($phone)) {
                json_response([
                    'success' => false,
                    'message' => "مشتری «{$customer['customer_name']}» قابل برگشت نیست؛ با شماره {$phone} مشتری دیگری ثبت شده است.",
                ], 422);
            }
            $restoring[$key] = true;
        }
    }

    /** فقط مشتریان فعال؛ حذف‌شده‌ها در استعلام دیده نمی‌شوند. */
    private function findCustomerByPhone(string $phone): ?array
    {
        $sql = 'SELECT * FROM customers_tb WHERE deleted_at IS NULL AND '
            . ClubMembershipRules::phoneSql('customer_phone_number')
            . ' LIMIT 1';

        return fetch_one($sql, ClubMembershipRules::phoneVariants($phone)) ?: null;
    }

    /** خطای علاقه‌مندی نباید ثبت مشتری را ناموفق کند. */
    private function saveInterests(int $customerId, string $phone): void
    {
        try {
            require_once BASE_PATH . '/app/services/InterestService.php';
            global $mysqli;
            (new InterestService($mysqli))->saveFromForm($_POST, $customerId, $phone, (int) current_user()['id'], 'club');
        } catch (Throwable $e) {
            error_log('[interests] ' . $e->getMessage());
        }
    }

    /** مخاطبی که هنوز عضو باشگاه نیست، برای پیش‌پر کردن فرم عضویت. */
    private function findBankContact(string $phone): ?array
    {
        $normalized = BulkSmsPhoneNormalizer::normalize($phone);
        if (!$normalized['valid']) {
            return null;
        }

        try {
            return fetch_one(
                'SELECT full_name, gender, age_group FROM contacts WHERE phone_normalized = ? LIMIT 1',
                [$normalized['phone']]
            ) ?: null;
        } catch (Throwable $e) {
            // جدول‌های جدید هنوز نصب نشده‌اند.
            error_log('[contacts] ' . $e->getMessage());
            return null;
        }
    }

    private function getCustomerFormData(): array
    {
        return [

            'customer_phone_number' =>
            $this->postString('customer_phone_number', true),

            'customer_name' =>
            $this->postString('customer_name', true),

            'gender' =>
            $this->postString('gender'),

            'age_group' =>
            $this->postString('age_group'),

            'contract_id' =>
            $this->postInt('organizationId'),

            'information_source_id' =>
            $this->postInt('information_source'),

            'nationalCode' =>
            $this->postString('nationalCode'),

            'customer_description' =>
            $this->postString('customer_description'),

            'customer_address' =>
            $this->postString('customer_address'),

            'customer_official_position' =>
            $this->postString('customer_official_position'),

            'visit_reason_id' =>
            $this->postInt('visit_reason_id'),

            'visit_result_id' =>
            $this->postInt('visit_result_id'),

            'category_id' =>
            $this->postInt('categoryId'),

            'product_ids' =>
            $this->postString('productIds'),

            'order_description' =>
            $this->postString('order_description'),

            'product_search_text' =>
            $this->postString('product_search_text')

        ];
    }
    private function prepareSearchWords(string $text): array
    {
        $text = mb_strtolower(trim($text));

        $words = preg_split('/\s+/', $text);

        $result = [];

        foreach ($words as $word) {

            if ($word === '') {
                continue;
            }


            // فقط عدد
            if (preg_match('/^\d+$/', $word)) {

                $result[] = [
                    'value' => $word,
                    'isNumber' => true
                ];
            } else {

                $result[] = [
                    'value' => $word,
                    'isNumber' => false
                ];
            }
        }


        return $result;
    }
    private function findProductIds(
        string $text,
        int $categoryId
    ): string {


        $words = $this->prepareSearchWords($text);



        $where = [];
        $params = [
            $categoryId
        ];



        foreach ($words as $word) {


            if ($word['isNumber']) {


                // عدد باید جدا باشد
                $where[] = "CONCAT(' ', product_name, ' ') LIKE ?";

                $params[] = "% {$word['value']} %";
            } else {


                // کلمات عادی
                $where[] = "product_name LIKE ?";

                $params[] = "%{$word['value']}%";
            }
        }



        if (!$where) {
            return '';
        }



        $rows = fetch_all(

            "
        SELECT id
        FROM products
        WHERE category_id=?
        AND is_active=1
        AND " . implode(" AND ", $where),

            $params

        );



        if (!$rows) {
            return '';
        }



        return '|' .
            implode(
                '|',
                array_column($rows, 'id')
            ) .
            '|';
    }

    private function customerLogData(array $data): array
    {
        return [

            'customer_name' =>
            $data['customer_name'],

            'gender' =>
            $data['gender'],

            'age_group' =>
            $data['age_group'],

            'contract_id' =>
            $data['contract_id'],

            'information_source_id' =>
            $data['information_source_id'],

            'nationalCode' =>
            $data['nationalCode'],

            'customer_description' =>
            $data['customer_description'],

            'customer_address' =>
            $data['customer_address'],

            'customer_official_position' =>
            $data['customer_official_position'],

            'visit_reason_id' =>
            $data['visit_reason_id'],

            'visit_result_id' =>
            $data['visit_result_id']
        ];
    }

    /**
     * فیلدهای غیرفعال نادیده گرفته می‌شوند (در ویرایش مقدار قبلی حفظ می‌شود)
     * و فیلدهای فعالِ ضروری باید مقدار داشته باشند.
     */
    private function applyFieldSettings(array &$data, ?array $existing): void
    {
        foreach (CustomerFormFields::all() as $setting) {
            $column = $setting['column'];

            if (!$setting['enabled']) {
                $data[$column] = $existing !== null ? (int)($existing[$column] ?? 0) : 0;
                continue;
            }

            if ($setting['required'] && (int)($data[$column] ?? 0) <= 0) {
                $message = $setting['label'] . ' را انتخاب کنید.';
                json_response([
                    'success' => false,
                    'message' => $message,
                    'errors' => [$column => [$message]],
                ], 422);
            }
        }
    }

    /** دلیل/نتیجه مراجعه باید در جدول‌های پایه وجود داشته باشد (۰ = انتخاب‌نشده). */
    private function validateVisitLookups(array $data): void
    {
        $checks = [
            'visit_reason_id' => ['visit_reasons', 'دلیل مراجعه'],
            'visit_result_id' => ['visit_results', 'نتیجه مراجعه'],
        ];

        foreach ($checks as $field => [$table, $label]) {
            $id = (int)($data[$field] ?? 0);
            if ($id > 0 && !fetch_one("SELECT id FROM {$table} WHERE id = ? LIMIT 1", [$id])) {
                json_response([
                    'success' => false,
                    'message' => $label . ' نامعتبر است.',
                    'errors' => [$field => [$label . ' نامعتبر است.']],
                ], 422);
            }
        }
    }

    /** آیا اطلاعات ارسالی با اطلاعات ذخیره‌شده‌ی مشتری تفاوت دارد؟ */
    private function customerHasChanges(array $existing, array $data): bool
    {
        $stringFields = ['customer_name', 'gender', 'age_group', 'organization_name_snapshot', 'nationalCode', 'customer_description', 'customer_address', 'customer_official_position'];
        foreach ($stringFields as $field) {
            if (trim((string)($existing[$field] ?? '')) !== trim((string)($data[$field] ?? ''))) {
                return true;
            }
        }

        foreach (['contract_id', 'information_source_id', 'visit_reason_id', 'visit_result_id'] as $field) {
            if ((int)($existing[$field] ?? 0) !== (int)($data[$field] ?? 0)) {
                return true;
            }
        }

        return false;
    }
private function createCustomerOrder(
        int $customerId,
        array $data,
        array &$response
    ): void {


        if (
            empty($data['category_id']) ||
            empty($data['product_search_text'])
        ) {

            return;
        }



        /*
        ایجاد سفارش
    */

        $result = $this->create_order(

            $customerId,

            $data['category_id'],

            $data['product_search_text'],

            $data['product_ids'],

            $data['order_description']

        );



        if ($result['success'] ?? false) {


            $response['order_message'] =
                'سفارش جدید با موفقیت ثبت شد.';
            $response['order_created'] = true;
        } else {


            $response['order_message'] =
                'خطا در ثبت سفارش.';
        }
    }
    function create_order(
        int $customerId,
        int $categoryId,
        string $productText,
        string $productIds = '',
        ?string $description = null
    ): array {


        // کاربر ثبت‌کننده سفارش
        $createdBy = $_SESSION['user_id'] ?? null;


        if (!$createdBy) {

            return [
                'success' => false,
                'message' => 'کاربر وارد سیستم نشده است.'
            ];
        }



        // دریافت شعبه کاربر
        $user = fetch_one(
            "
        SELECT user_branch_id
        FROM users
        WHERE id = ?
        LIMIT 1
        ",
            [
                $createdBy
            ]
        );


        if (!$user) {

            return [
                'success' => false,
                'message' => 'کاربر یافت نشد.'
            ];
        }



        $createdBranchId =
            !empty($user['user_branch_id'])
            ? (int)$user['user_branch_id']
            : null;



        if (!$createdBranchId) {

            return [
                'success' => false,
                'message' => 'برای کاربر شعبه‌ای ثبت نشده است.'
            ];
        }



        $newData = [

            'customer_id' =>
            $customerId,


            'created_by' =>
            $createdBy,


            'created_branch_id' =>
            $createdBranchId,


            'category_id' =>
            $categoryId,


            'product_search_text' =>
            $productText,


            'product_ids' =>
            $productIds,


            'order_description' =>
            $description,


            'order_status_id' =>
            1

        ];



        $result = execute_query(

            "
        INSERT INTO orders_tb
        (
            customer_id,
            created_by,
            created_branch_id,
            category_id,
            product_search_text,
            product_ids,
            order_description,
            order_status_id
        )

        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ",

            [

                $customerId,

                $createdBy,

                $createdBranchId,

                $categoryId,

                $productText,

                $productIds,

                $description,

                1

            ],

            true

        );



        if ($result['success'] ?? false) {


            LogService::create(
                'orders',
                $result['last_id'],
                'ثبت سفارش',
                $newData,
                'success'
            );
        } else {


            LogService::create(
                'orders',
                0,
                'خطا در ثبت سفارش',
                $newData,
                'fail'
            );
        }



        return $result;
    }

    private function ensurePostRequest(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            json_response([
                'success' => false,
                'message' => 'Method Not Allowed',
            ], 405);
        }
    }

    private function postInt(string $key, bool $required = false): int
    {
        $value = $_POST[$key] ?? null;

        if ($value === null || $value === '') {
            if ($required) {
                json_response([
                    'success' => false,
                    'message' => "فیلد {$key} الزامی است.",
                ], 422);
            }
            return 0;
        }

        if (!is_scalar($value) || !preg_match('/^-?\d+$/', (string)$value)) {
            json_response([
                'success' => false,
                'message' => "مقدار {$key} نامعتبر است.",
            ], 422);
        }

        return (int)$value;
    }

    private function postString(string $key, bool $required = false): string
    {
        $value = $_POST[$key] ?? null;

        if ($value === null) {
            if ($required) {
                json_response([
                    'success' => false,
                    'message' => "فیلد {$key} الزامی است.",
                ], 422);
            }
            return '';
        }

        if (is_array($value)) {
            json_response([
                'success' => false,
                'message' => "مقدار {$key} نامعتبر است.",
            ], 422);
        }

        $value = trim((string)$value);

        if ($required && $value === '') {
            json_response([
                'success' => false,
                'message' => "فیلد {$key} الزامی است.",
            ], 422);
        }

        return $value;
    }

    private function postStatus(string $key): int
    {
        $value = $_POST[$key] ?? null;

        if ($value === null) {
            return 0;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            if (in_array($normalized, ['1', 'true', 'on', 'yes'], true)) {
                return 1;
            }

            if (in_array($normalized, ['0', 'false', 'off', 'no', ''], true)) {
                return 0;
            }
        }

        return (int)((bool)$value);
    }

    /**
     * جلوگیری از تغییر مشتریان خارج از محدوده دسترسی کاربر.
     * مخاطب بدون شعبه متعلق به کل استان است و مجوز view_region_contacts می‌خواهد.
     */
    private function assertCustomersInScope(array $ids): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if (!$ids) {
            throw new Exception('شناسه مشتری معتبر نیست.');
        }

        if (has_full_system_access()) {
            return;
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $regionAllowed = can('view_region_contacts') ? 1 : 0;
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total
             FROM customers_tb c
             WHERE c.id IN ($placeholders)
               AND (
                    c.customer_branch_id IN (
                        SELECT branch_id FROM user_branches WHERE user_id = ?
                        UNION
                        SELECT user_branch_id FROM users
                        WHERE id = ? AND user_branch_id IS NOT NULL
                    )
                    OR (
                        ? = 1
                        AND c.customer_branch_id IS NULL
                        AND c.region_id IN (SELECT region_id FROM user_regions WHERE user_id = ?)
                    )
               )"
        );

        $params = array_merge($ids, [$userId, $userId, $regionAllowed, $userId]);
        $stmt->bind_param(str_repeat('i', count($params)), ...$params);
        $stmt->execute();
        $allowed = (int) $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();

        if ($allowed !== count($ids)) {
            json_response([
                'success' => false,
                'message' => 'دسترسی به یک یا چند مشتری انتخاب‌شده مجاز نیست.',
            ], 403);
        }
    }

    private function requireAjaxLogin(): void
    {
        require_login();
    }

    private function requireAjaxPermission(string $permission): void
    {
        if (!can($permission)) {
            json_response([
                'success' => false,
                'message' => 'شما مجوز انجام این عملیات را ندارید.',
            ], 403);
        }
    }

    private function verifyAjaxCsrf(): void
    {
        $token = $_POST['_csrf_token'] ?? '';

        if (
            empty($_SESSION['_csrf_token']) ||
            empty($token) ||
            !hash_equals($_SESSION['_csrf_token'], $token)
        ) {
            json_response([
                'success' => false,
                'message' => 'نشست شما منقضی شده است. لطفاً صفحه را دوباره بارگذاری کنید.'
            ], 419);
        }
    }
}
