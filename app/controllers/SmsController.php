<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
class SmsController
{

    private $db;

    public function __construct($mysqli)
    {
        $this->db = $mysqli;
    }

    public function index()
    {

        require_login();
        $user_info = current_user();


        $tables = [
            'branches',
            'categories',
            'information_sources',
            'order_statuses',
            'organizations',
            'products',
            'order_statuses'
        ];

        $all_data = [];
        foreach ($tables as $table) {
            $query = "SELECT * FROM `$table`";
            $result = fetch_all($query);  // استفاده از تابع فعلی‌ات
            $all_data[$table] = $result;
        }




        $sql = "SELECT * From categories";
        $stmt = $this->db->prepare($sql);
        ##$stmt->bind_param();
        $stmt->execute();
        $category = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);






        $sql = "SELECT * From products";
        $stmt = $this->db->prepare($sql);
        ##$stmt->bind_param();
        $stmt->execute();
        $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        //echo "<pre>";
        //print_r($products);


        $sql = "SELECT * From organizations";
        $stmt = $this->db->prepare($sql);
        ##$stmt->bind_param();
        $stmt->execute();
        $organizations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        //echo "<pre>";
        //print_r($organizations);


        $sql = "SELECT * From information_sources";
        $stmt = $this->db->prepare($sql);
        ##$stmt->bind_param();
        $stmt->execute();
        $information_sources = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        //echo "<pre>";
        //print_r($information_sources);

        $NAV = "مدیریت پیامک";
        include BASE_PATH . '/app/views/sms/sms-templates.php';
    }

    public function template_index()
    {
        require_login();
        $user_info = current_user();
        abort_if_cannot('manage_sms_templates');

        $query = "SELECT
                    c.id   AS category_id,
                    c.name AS category_name,
                    t.id   AS template_id,
                    t.template_name,
                    t.template_text,
                    t.call_variant,
                    t.is_active AS template_is_active
                    FROM template_categories c
                    LEFT JOIN sms_templates t
                    ON t.category_id = c.id
                    WHERE c.is_active = 1
                    ORDER BY c.id ASC, t.id DESC;";



        $rows = fetch_all($query); // خروجی flat

        $grouped = []; // خروجی دو لایه

        foreach ($rows as $r) {
            $catId = (int)$r['category_id'];

            if (!isset($grouped[$catId])) {
                $grouped[$catId] = [
                    'category_id'   => $catId,
                    'category_name' => $r['category_name'],
                    'templates'     => []
                ];
            }

            // اگر دسته template نداشت، template_id نال می‌شود، پس اضافه نکن
            if (!empty($r['template_id'])) {
                $grouped[$catId]['templates'][] = [
                    'template_id'        => (int)$r['template_id'],
                    'template_name'      => $r['template_name'],
                    'template_text'      => $r['template_text'],
                    'template_is_active' => (int)$r['template_is_active'],
                    'call_variant'       => $r['call_variant'] ?? 'any',
                ];
            }
        }


        $query = "SELECT
                    c.id   AS category_id,
                    c.name AS category_name,
                    t.id   AS template_id,
                    t.template_name,
                    t.template_text,
                    t.is_active AS template_is_active
                    FROM template_categories c
                    LEFT JOIN sms_templates t
                    ON t.category_id = c.id
                    WHERE c.is_active = 1
                    ORDER BY c.id ASC, t.id DESC;";



        $rows = fetch_all($query); // خروجی flat

        $categoriesRows = fetch_all(
            "SELECT * FROM `template_categories`
     ORDER BY `id` ASC"
        );

        $categories = array_map(function ($row) {
            return [
                'id'   => (int)$row['id'],
                'name' => $row['name'],
                'key'  => (string)($row['category_key'] ?? ''),
            ];
        }, $categoriesRows);

        // Default account used by the automatic SMS for inbound calls
        $inboundSmsAccounts = fetch_all(
            "SELECT a.id, a.account_name, p.panel_name
             FROM sms_panel_accounts a
             INNER JOIN sms_panels p ON p.id = a.panel_id
             WHERE a.is_active = 1 AND p.is_active = 1
             ORDER BY p.panel_name ASC, a.account_name ASC"
        );
        $inboundSmsSettings = fetch_one("SELECT default_sms_account_id FROM inbound_call_sms_settings WHERE id = 1 LIMIT 1");
        $inboundSmsDefaultAccountId = (int)($inboundSmsSettings['default_sms_account_id'] ?? 0);

        // 2) Template variables (active only)
        $variablesRows = fetch_all(
            "SELECT `id`, `variable_title_fa`, `variable_key`, `is_active`, `created_at`
     FROM `template_variables`
     ORDER BY `id` ASC"
        );
        // echo "<pre>";
        // print_r($categoriesRows);
        $templateVariables = array_values(array_map(function ($row) {
            return [
                'key'   => $row['variable_key'],
                'label' => $row['variable_title_fa'],
            ];
        }, array_filter($variablesRows, fn($r) => (int)$r['is_active'] === 1)));

        // 3) Social platforms -> add to template variables
        $platformRows = fetch_all(
            "SELECT `id`, `name_en`, `name_fa`, `icon`
     FROM `social_platforms`
     ORDER BY `id` ASC"
        );

        $platformVariables = array_map(function ($p) {
            return [
                'key'   => strtolower(trim($p['name_en'])),
                'label' => $p['name_fa'],
                // 'icon' => $p['icon'], // اگر UI خواست
            ];
        }, $platformRows);

        $templateVariables = array_merge($templateVariables, $platformVariables);

        // استفاده از تابع کمکی
        $smsData = get_active_sms_panel();

        // مقداردهی متغیرها برای ویو
        $panelName    = $smsData['panel_name'] ?? '---';
        $panelBalance = $smsData['formatted_balance'] ?? '---';

        $NAV = "مدیریت الگوها";
        include BASE_PATH . '/app/views/sms/sms-templates.php';
    }
    private const ACTIONS = [

        'get_sms_accounts' => [
            'method' => 'get_sms_accounts',
            'permission' => 'send_single_sms',
        ],


        /*
    |--------------------------------------------------------------------------
    | SMS Panels
    |--------------------------------------------------------------------------
    */

        'sms_panels_store' => [
            'method' => 'sms_panels_store',
            'permission' => 'edite_sms_panel_details',
        ],

        'sms_panels_update' => [
            'method' => 'sms_panels_update',
            'permission' => 'edite_sms_panel_details',
        ],

        'sms_panels_delete' => [
            'method' => 'sms_panels_delete',
            'permission' => 'edite_sms_panel_details',
        ],


        /*
    |--------------------------------------------------------------------------
    | SMS Numbers
    |--------------------------------------------------------------------------
    */

        'sms_numbers_store' => [
            'method' => 'sms_numbers_store',
            'permission' => 'edite_sms_panel_details',
        ],

        'sms_numbers_update' => [
            'method' => 'sms_numbers_update',
            'permission' => 'edite_sms_panel_details',
        ],

        'sms_numbers_delete' => [
            'method' => 'sms_numbers_delete',
            'permission' => 'edite_sms_panel_details',
        ],

        'sms_numbers_set_default' => [
            'method' => 'sms_numbers_set_default',
            'permission' => 'edite_sms_panel_details',
        ],
        /*
    |--------------------------------------------------------------------------
    | َAccounte Panels
    |--------------------------------------------------------------------------
    */

        'sms_accounts_store' => [
            'method' => 'sms_accounts_store',
            'permission' => 'edite_sms_panel_details',
        ],

        'sms_accounts_update' => [
            'method' => 'sms_accounts_update',
            'permission' => 'edite_sms_panel_details',
        ],

        'sms_accounts_delete' => [
            'method' => 'sms_accounts_delete',
            'permission' => 'edite_sms_panel_details',
        ],

        'get_branch_sms_accounts' => [
            'method' => 'get_branch_sms_accounts',
            'permission' => 'edite_sms_panel_details',
        ],

        'add_branch_sms_accounts' => [
            'method' => 'add_branch_sms_accounts',
            'permission' => 'edite_sms_panel_details',
        ],

        /*
    |--------------------------------------------------------------------------
    | Categories
    |--------------------------------------------------------------------------
    */

        'template_categories_store' => [
            'method' => 'template_categories_store',
            'permission' => 'manage_sms_templates',
        ],

        'template_categories_update' => [
            'method' => 'template_categories_update',
            'permission' => 'manage_sms_templates',
        ],

        'template_categories_delete' => [
            'method' => 'template_categories_delete',
            'permission' => 'manage_sms_templates',
        ],

        'template_categories_toggle_status' => [
            'method' => 'template_categories_toggle_status',
            'permission' => 'manage_sms_templates',
        ],

        /*
    |--------------------------------------------------------------------------
    | Templates
    |--------------------------------------------------------------------------
    */

        'templates_store' => [
            'method' => 'templates_store',
            'permission' => 'manage_sms_templates',
        ],

        'templates_update' => [
            'method' => 'templates_update',
            'permission' => 'manage_sms_templates',
        ],

        'templates_delete' => [
            'method' => 'templates_delete',
            'permission' => 'manage_sms_templates',
        ],

        'templates_toggle_status' => [
            'method' => 'templates_toggle_status',
            'permission' => 'manage_sms_templates',
        ],




        /*
    |--------------------------------------------------------------------------
    | Access_Templates
    |--------------------------------------------------------------------------
    */

        'save_inbound_call_sms_settings' => [
            'method' => 'save_inbound_call_sms_settings',
            'permission' => 'manage_sms_templates'
        ],
        'get_category_branches' => [
            'method' => 'get_category_branches',
            'permission' => 'manage_sms_templates'
        ],
        'save_category_branches' => [
            'method' => 'save_category_branches',
            'permission' => 'manage_sms_templates'
        ],
        /*
|--------------------------------------------------------------------------
| SMS Logs
|--------------------------------------------------------------------------
*/

        'get_sms_list' => [
            'method' => 'get_sms_list',
            'permission' => 'view_sms_log',
        ],
        'check_sms_status' => [
            'method' => 'check_sms_status',
            'permission' => 'view_sms_log',
        ],
        /*
|--------------------------------------------------------------------------
| SMS Logs
|--------------------------------------------------------------------------
*/
        'get_sms_templates' => [
            'method' => 'get_sms_templates',
            'permission' => 'send_single_sms',
        ],

        'send_sms_by_template' => [
            'method' => 'send_sms_by_template',
            'permission' => 'send_single_sms',
        ],

        'get_sms_panel_credit' => [
            'method' => 'get_sms_panel_credit',
            'permission' => 'send_single_sms',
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

            json_response([
                'success' => false,
                'message' => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
            ], 500);
        }
    }

    private function dispatch(string $operation): void
    {
        $action = self::ACTIONS[$operation] ?? null;

        if ($action === null) {
            throw new RuntimeException('Invalid operation.');
        }

        $this->requireAjaxPermission($action['permission']);

        $method = $action['method'];

        $this->$method();
    }

    /**
     * دریافت لیست اکانت‌های پیامک قابل استفاده
     */
    private function get_sms_accounts(): void
    {
        // یا هر روشی که شعبه کاربر را بدست می‌آوری
        $branchId = current_user()['user_branch_id'];

        $accounts = fetch_all("
        SELECT
            spa.id,
            spa.account_name,
            sp.panel_name,
            spa.balance,
            sp.class_name
        FROM branch_sms_accounts bsa
        INNER JOIN sms_panel_accounts spa
            ON spa.id = bsa.sms_account_id
        INNER JOIN sms_panels sp
            ON sp.id = spa.panel_id
        WHERE
            bsa.branch_id = ?
            AND bsa.is_active = 1
            AND spa.is_active = 1
            AND sp.is_active = 1
        ORDER BY
            sp.panel_name,
            spa.account_name
    ", [$branchId]);

        json_response([
            'success'  => true,
            'accounts' => $accounts
        ]);
    }
    /*
    |--------------------------------------------------------------------------
    | SMS Panels
    |--------------------------------------------------------------------------
    */

    public function  sms_panels_index()
    {

        abort_if_cannot('edite_sms_panel_details');

        $user_info = current_user();

        $accounts = fetch_all("
SELECT
    a.*,
    p.panel_name
FROM sms_panel_accounts a
JOIN sms_panels p
    ON p.id=a.panel_id
ORDER BY a.id DESC
");

        function sms_panels_all()
        {
            $sql = "
    SELECT 
        p.*,
        n.number as active_number
    FROM sms_panels p
    LEFT JOIN sms_numbers n
        ON n.panel_id = p.id
        AND n.is_active = 1
    ORDER BY p.id DESC
    ";

            $res = fetch_all($sql);

            return $res;
        }
        function sms_numbers_all()
        {
            $sql = "
    SELECT 
        n.*,
        p.panel_name
    FROM sms_numbers n
    LEFT JOIN sms_panels p
        ON p.id = n.panel_id
    ORDER BY n.id DESC
    ";

            $res = fetch_all($sql);

            return $res;
        }
        $branches = fetch_all("
                                SELECT *
                                FROM branches
                                ORDER BY branch_name
                                ");
        $panels = sms_panels_all();
        $numbers = sms_numbers_all();

        // استفاده از تابع کمکی
        $smsData = get_active_sms_panel();

        // مقداردهی متغیرها برای ویو
        $panelName    = $smsData['panel_name'] ?? '---';
        $panelBalance = $smsData['formatted_balance'] ?? '---';

        $NAV = "مدیریت پنل‌های پیامکی";
        include BASE_PATH . '/app/views/sms/sms-panels.php';
    }

    public function sms_panels_store(): void
    {
        $panelName = $this->postString('panel_name', true);
        $className = $this->postString('class_name', true);
        $setting   = $this->postString('setting');
        $isActive  = $this->postStatus('is_active');

        if (mb_strlen($panelName, 'UTF-8') > 255) {
            json_response([
                'success' => false,
                'message' => 'نام پنل نباید بیشتر از ۲۵۵ کاراکتر باشد.',
            ], 422);
        }

        if (mb_strlen($className, 'UTF-8') > 255) {
            json_response([
                'success' => false,
                'message' => 'نام کلاس نباید بیشتر از ۲۵۵ کاراکتر باشد.',
            ], 422);
        }

        $duplicate = fetch_one(
            "SELECT id
         FROM sms_panels
         WHERE LOWER(TRIM(panel_name)) = LOWER(TRIM(?))
         LIMIT 1",
            [$panelName]
        );

        $newData = [
            'panel_name' => $panelName,
            'class_name' => $className,
            'setting'    => $setting,
            'is_active'  => $isActive,
        ];

        if ($duplicate) {

            LogService::create(
                'sms_panels',
                0,
                'خطا در ایجاد پنل پیامکی (نام تکراری)',
                $newData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'پنلی با این نام قبلاً ثبت شده است.',
            ], 409);
        }

        // if ($isActive) {
        //     execute_query("UPDATE sms_panels SET is_active = 0");
        // }

        $result = execute_query(
            "INSERT INTO sms_panels
        (
            panel_name,
            class_name,
            setting,
            is_active,
            created_at
        )
        VALUES
        (
            ?, ?, ?, ? , NOW()
        )",
            [
                $panelName,
                $className,
                $setting,
                $isActive
            ],
            true
        );

        if ($result && $result['success']) {

            LogService::create(
                'sms_panels',
                $result['last_id'],
                'ایجاد پنل پیامکی',
                $newData
            );

            json_response([
                'success' => true,
                'message' => 'پنل با موفقیت ایجاد شد.',
                'id' => $result['last_id'] ?? null,
            ]);
        }

        LogService::create(
            'sms_panels',
            0,
            'خطا در ایجاد پنل پیامکی',
            $newData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در ایجاد پنل پیامکی.',
        ], 500);
    }

    public function sms_panels_update(): void
    {
        $id        = $this->postInt('id');
        $panelName = $this->postString('panel_name', true);
        $className = $this->postString('class_name', true);
        $setting   = $this->postString('setting');
        $isActive  = $this->postStatus('is_active');

        if (mb_strlen($panelName, 'UTF-8') > 255) {
            json_response([
                'success' => false,
                'message' => 'نام پنل نباید بیشتر از ۲۵۵ کاراکتر باشد.',
            ], 422);
        }

        if (mb_strlen($className, 'UTF-8') > 255) {
            json_response([
                'success' => false,
                'message' => 'نام کلاس نباید بیشتر از ۲۵۵ کاراکتر باشد.',
            ], 422);
        }

        $oldData = fetch_one(
            "SELECT *
         FROM sms_panels
         WHERE id = ?
         LIMIT 1",
            [$id]
        );

        if (!$oldData) {

            LogService::update(
                'sms_panels',
                $id,
                'خطا در ویرایش پنل پیامکی (یافت نشد)',
                null,
                ['id' => $id],
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'پنل موردنظر یافت نشد.',
            ], 404);
        }

        $duplicate = fetch_one(
            "SELECT id
         FROM sms_panels
         WHERE LOWER(TRIM(panel_name)) = LOWER(TRIM(?))
           AND id <> ?
         LIMIT 1",
            [$panelName, $id]
        );

        $newData = [
            'panel_name' => $panelName,
            'class_name' => $className,
            'setting'    => $setting,
            'is_active'  => $isActive,
        ];

        if ($duplicate) {

            LogService::update(
                'sms_panels',
                $id,
                'خطا در ویرایش پنل پیامکی (نام تکراری)',
                $oldData,
                $newData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'پنلی با این نام قبلاً ثبت شده است.',
            ], 409);
        }

        // if ($isActive) {
        //     execute_query(
        //         "UPDATE sms_panels
        //      SET is_active = 0
        //      WHERE id <> ?",
        //         [$id]
        //     );
        // }

        $result = execute_query(
            "UPDATE sms_panels
         SET
            panel_name = ?,
            class_name = ?,
            setting = ?,
            is_active = ?
         WHERE id = ?",
            [
                $panelName,
                $className,
                $setting,
                $isActive,
                $id
            ]
        );

        if ($result) {

            LogService::update(
                'sms_panels',
                $id,
                'ویرایش پنل پیامکی',
                $oldData,
                $newData
            );

            json_response([
                'success' => true,
                'message' => 'پنل با موفقیت ویرایش شد.',
            ]);
        }

        LogService::update(
            'sms_panels',
            $id,
            'خطا در ویرایش پنل پیامکی',
            $oldData,
            $newData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در ویرایش پنل پیامکی.',
        ], 500);
    }

    public function sms_panels_delete(): void
    {
        $id = $this->postInt('id');

        $oldData = fetch_one(
            "SELECT *
         FROM sms_panels
         WHERE id = ?
         LIMIT 1",
            [$id]
        );

        if (!$oldData) {

            LogService::delete(
                'sms_panels',
                $id,
                'خطا در حذف پنل پیامکی (یافت نشد)',
                null,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'پنل موردنظر یافت نشد.',
            ], 404);
        }

        $result = execute_query(
            "DELETE FROM sms_panels
         WHERE id = ?",
            [$id]
        );

        if ($result) {

            LogService::delete(
                'sms_panels',
                $id,
                'حذف پنل پیامکی',
                $oldData
            );

            json_response([
                'success' => true,
                'message' => 'پنل با موفقیت حذف شد.',
            ]);
        }

        LogService::delete(
            'sms_panels',
            $id,
            'خطا در حذف پنل پیامکی',
            $oldData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در حذف پنل پیامکی.',
        ], 500);
    }


    /*
    |--------------------------------------------------------------------------
    | SMS Numbers
    |--------------------------------------------------------------------------
    */
    public function sms_numbers_store(): void
    {
        $panelId    = $this->postInt('panel_id');
        $number     = $this->postString('number', true);
        $description = $this->postString('description');
        $isActive   = $this->postStatus('is_active');

        if (mb_strlen($number, 'UTF-8') > 50) {
            json_response([
                'success' => false,
                'message' => 'شماره پیامکی نباید بیشتر از ۵۰ کاراکتر باشد.',
            ], 422);
        }

        if (mb_strlen($description, 'UTF-8') > 255) {
            json_response([
                'success' => false,
                'message' => 'توضیحات نباید بیشتر از ۲۵۵ کاراکتر باشد.',
            ], 422);
        }

        $panel = fetch_one(
            "SELECT id
         FROM sms_panels
         WHERE id = ?
         LIMIT 1",
            [$panelId]
        );

        if (!$panel) {

            LogService::create(
                'sms_numbers',
                0,
                'خطا در ایجاد شماره پیامکی (پنل یافت نشد)',
                [
                    'panel_id' => $panelId,
                    'number' => $number,
                ],
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'پنل انتخاب شده یافت نشد.',
            ], 404);
        }

        $duplicate = fetch_one(
            "SELECT id
         FROM sms_numbers
         WHERE panel_id = ?
           AND number = ?
         LIMIT 1",
            [$panelId, $number]
        );

        $newData = [
            'panel_id'   => $panelId,
            'number'     => $number,
            'description' => $description,
            'is_active'  => $isActive,
        ];

        if ($duplicate) {

            LogService::create(
                'sms_numbers',
                0,
                'خطا در ایجاد شماره پیامکی (شماره تکراری)',
                $newData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'این شماره قبلاً برای این پنل ثبت شده است.',
            ], 409);
        }

        if ($isActive) {
            execute_query(
                "UPDATE sms_numbers
             SET is_active = 0
             WHERE panel_id = ?",
                [$panelId]
            );
        }

        $result = execute_query(
            "INSERT INTO sms_numbers
        (
            panel_id,
            number,
            description,
            is_active,
            created_at
        )
        VALUES
        (
            ?, ?, ?, ?, NOW()
        )",
            [
                $panelId,
                $number,
                $description,
                $isActive
            ],
            true
        );

        if ($result && $result['success']) {

            LogService::create(
                'sms_numbers',
                $result['last_id'],
                'ایجاد شماره پیامکی',
                $newData
            );

            json_response([
                'success' => true,
                'message' => 'شماره با موفقیت ثبت شد.',
                'id' => $result['last_id'] ?? null,
            ]);
        }

        LogService::create(
            'sms_numbers',
            0,
            'خطا در ایجاد شماره پیامکی',
            $newData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در ثبت شماره پیامکی.',
        ], 500);
    }

    public function sms_numbers_update(): void
    {

        $id = $this->postInt('id');
        $panelId = $this->postInt('panel_id');
        $number = $this->postString('number', true);
        $description = $this->postString('description');
        $isActive = $this->postStatus('is_active');

        $oldData = fetch_one(
            "SELECT *
        FROM sms_numbers
        WHERE id = ?
        LIMIT 1",
            [$id]
        );

        if (!$oldData) {

            LogService::update(
                'sms_numbers',
                $id,
                'خطا در ویرایش شماره پیامکی (شماره یافت نشد)',
                null,
                ['id' => $id],
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'شماره موردنظر یافت نشد.',
            ], 404);
        }

        if ($isActive) {
            execute_query(
                "UPDATE sms_numbers
            SET is_active = 0
            WHERE panel_id = ?",
                [$panelId]
            );
        }

        $newData = [
            'panel_id' => $panelId,
            'number' => $number,
            'description' => $description,
            'is_active' => $isActive,
        ];

        $result = execute_query(
            "UPDATE sms_numbers
        SET
            panel_id = ?,
            number = ?,
            description = ?,
            is_active = ?
        WHERE id = ?",
            [
                $panelId,
                $number,
                $description,
                $isActive,
                $id
            ]
        );

        if ($result) {

            LogService::update(
                'sms_numbers',
                $id,
                'ویرایش شماره پیامکی',
                $oldData,
                $newData
            );

            json_response([
                'success' => true,
                'message' => 'شماره با موفقیت ویرایش شد.',
            ]);
        }

        LogService::update(
            'sms_numbers',
            $id,
            'خطا در ویرایش شماره پیامکی',
            $oldData,
            $newData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در ویرایش شماره.',
        ], 500);
    }
    public function sms_numbers_delete(): void
    {

        $id = $this->postInt('id');

        $oldData = fetch_one(
            "SELECT *
        FROM sms_numbers
        WHERE id = ?
        LIMIT 1",
            [$id]
        );

        if (!$oldData) {

            LogService::delete(
                'sms_numbers',
                $id,
                'خطا در حذف شماره پیامکی (شماره یافت نشد)',
                null,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'شماره موردنظر یافت نشد.',
            ], 404);
        }

        $result = execute_query(
            "DELETE FROM sms_numbers
        WHERE id = ?",
            [$id]
        );

        if ($result) {

            LogService::delete(
                'sms_numbers',
                $id,
                'حذف شماره پیامکی',
                $oldData
            );

            json_response([
                'success' => true,
                'message' => 'شماره با موفقیت حذف شد.',
            ]);
        }

        LogService::delete(
            'sms_numbers',
            $id,
            'خطا در حذف شماره پیامکی',
            $oldData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در حذف شماره.',
        ], 500);
    }
    public function sms_numbers_set_default(): void
    {

        $panelId = $this->postInt('panel_id');
        $numberId = $this->postInt('number_id');

        $oldData = fetch_one(
            "SELECT *
        FROM sms_numbers
        WHERE id = ?
        LIMIT 1",
            [$numberId]
        );

        if (!$oldData) {

            LogService::update(
                'sms_numbers',
                $numberId,
                'خطا در تغییر شماره پیش‌فرض (شماره یافت نشد)',
                null,
                ['id' => $numberId],
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'شماره موردنظر یافت نشد.',
            ], 404);
        }

        execute_query(
            "UPDATE sms_numbers
        SET is_active = 0
        WHERE panel_id = ?",
            [$panelId]
        );

        $result = execute_query(
            "UPDATE sms_numbers
        SET is_active = 1
        WHERE id = ?",
            [$numberId]
        );

        if ($result) {

            $newData = fetch_one(
                "SELECT *
            FROM sms_numbers
            WHERE id = ?
            LIMIT 1",
                [$numberId]
            );

            LogService::update(
                'sms_numbers',
                $numberId,
                'تغییر شماره پیش‌فرض پنل پیامکی',
                $oldData,
                $newData
            );

            json_response([
                'success' => true,
                'message' => 'شماره پیش‌فرض با موفقیت تغییر کرد.',
            ]);
        }

        LogService::update(
            'sms_numbers',
            $numberId,
            'خطا در تغییر شماره پیش‌فرض پنل پیامکی',
            $oldData,
            null,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در تغییر شماره پیش‌فرض.',
        ], 500);
    }
    /*
    |--------------------------------------------------------------------------
    | Accounts  Panels
    |--------------------------------------------------------------------------
    */

    public function sms_accounts_store(): void
    {
        $panelId     = $this->postInt('panel_id');
        $accountName = $this->postString('account_name', true);
        $username    = $this->postString('username');
        $password    = $this->postString('password');
        $apiKey      = $this->postString('api_key');
        $isActive    = $this->postStatus('is_active');

        if (!$panelId) {
            json_response([
                'success' => false,
                'message' => 'پنل انتخاب نشده است.',
            ], 422);
        }

        $duplicate = fetch_one(
            "SELECT id
         FROM sms_panel_accounts
         WHERE LOWER(TRIM(account_name)) = LOWER(TRIM(?))
         LIMIT 1",
            [$accountName]
        );

        $newData = [
            'panel_id'     => $panelId,
            'account_name' => $accountName,
            'username'     => $username,
            'api_key'      => $apiKey,
            'is_active'    => $isActive,
        ];

        if ($duplicate) {

            LogService::create(
                'sms_panel_accounts',
                0,
                'خطا در ایجاد اکانت پیامکی (نام تکراری)',
                $newData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'اکانتی با این نام قبلاً ثبت شده است.',
            ], 409);
        }

        $result = execute_query(
            "INSERT INTO sms_panel_accounts
        (
            panel_id,
            account_name,
            username,
            password,
            api_key,
            is_active,
            created_at
        )
        VALUES
        (
            ?, ?, ?, ?, ?, ?, NOW()
        )",
            [
                $panelId,
                $accountName,
                $username,
                $password,
                $apiKey,
                $isActive
            ],
            true
        );

        if ($result && $result['success']) {

            LogService::create(
                'sms_panel_accounts',
                $result['last_id'],
                'ایجاد اکانت پیامکی',
                $newData
            );

            json_response([
                'success' => true,
                'message' => 'اکانت با موفقیت ایجاد شد.',
            ]);
        }

        LogService::create(
            'sms_panel_accounts',
            0,
            'خطا در ایجاد اکانت پیامکی',
            $newData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در ایجاد اکانت پیامکی.',
        ], 500);
    }
    public function sms_accounts_update(): void
    {
        $id          = $this->postInt('id');
        $panelId     = $this->postInt('panel_id');
        $accountName = $this->postString('account_name', true);
        $username    = $this->postString('username');
        $password    = $this->postString('password');
        $apiKey      = $this->postString('api_key');
        $isActive    = $this->postStatus('is_active');

        $oldData = fetch_one(
            "SELECT *
         FROM sms_panel_accounts
         WHERE id = ?
         LIMIT 1",
            [$id]
        );

        if (!$oldData) {

            LogService::update(
                'sms_panel_accounts',
                $id,
                'خطا در ویرایش اکانت پیامکی (یافت نشد)',
                null,
                ['id' => $id],
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'اکانت موردنظر یافت نشد.',
            ], 404);
        }

        $duplicate = fetch_one(
            "SELECT id
         FROM sms_panel_accounts
         WHERE LOWER(TRIM(account_name)) = LOWER(TRIM(?))
           AND id <> ?
         LIMIT 1",
            [$accountName, $id]
        );

        $newData = [
            'panel_id'     => $panelId,
            'account_name' => $accountName,
            'username'     => $username,
            'api_key'      => $apiKey,
            'is_active'    => $isActive,
        ];

        if ($duplicate) {

            LogService::update(
                'sms_panel_accounts',
                $id,
                'خطا در ویرایش اکانت پیامکی (نام تکراری)',
                $oldData,
                $newData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'اکانتی با این نام قبلاً ثبت شده است.',
            ], 409);
        }

        $result = execute_query(
            "UPDATE sms_panel_accounts
         SET
            panel_id = ?,
            account_name = ?,
            username = ?,
            password = ?,
            api_key = ?,
            is_active = ?
         WHERE id = ?",
            [
                $panelId,
                $accountName,
                $username,
                $password,
                $apiKey,
                $isActive,
                $id
            ]
        );

        if ($result) {

            LogService::update(
                'sms_panel_accounts',
                $id,
                'ویرایش اکانت پیامکی',
                $oldData,
                $newData
            );

            json_response([
                'success' => true,
                'message' => 'اکانت با موفقیت ویرایش شد.',
            ]);
        }

        LogService::update(
            'sms_panel_accounts',
            $id,
            'خطا در ویرایش اکانت پیامکی',
            $oldData,
            $newData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در ویرایش اکانت پیامکی.',
        ], 500);
    }

    public function sms_accounts_delete(): void
    {
        $id = $this->postInt('id');

        $oldData = fetch_one(
            "SELECT *
         FROM sms_panel_accounts
         WHERE id = ?
         LIMIT 1",
            [$id]
        );

        if (!$oldData) {

            LogService::delete(
                'sms_panel_accounts',
                $id,
                'خطا در حذف اکانت پیامکی (یافت نشد)',
                null,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'اکانت موردنظر یافت نشد.',
            ], 404);
        }

        $result = execute_query(
            "DELETE
         FROM sms_panel_accounts
         WHERE id = ?",
            [$id]
        );

        if ($result) {

            LogService::delete(
                'sms_panel_accounts',
                $id,
                'حذف اکانت پیامکی',
                $oldData
            );

            json_response([
                'success' => true,
                'message' => 'اکانت با موفقیت حذف شد.',
            ]);
        }

        LogService::delete(
            'sms_panel_accounts',
            $id,
            'خطا در حذف اکانت پیامکی',
            $oldData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در حذف اکانت پیامکی.',
        ], 500);
    }

    private function get_branch_sms_accounts(): void
    {
        $accountId = $this->postInt('account_id');

        $rows = fetch_all(
            "SELECT branch_id
         FROM branch_sms_accounts
         WHERE sms_account_id = ?",
            [$accountId]
        );

        $branchIds = array_map(
            static fn(array $row): string => (string)$row['branch_id'],
            $rows
        );

        json_response([
            'success' => true,
            'message' => 'شعب اکانت دریافت شد.',
            'branch_ids' => $branchIds,
        ]);
    }

    private function add_branch_sms_accounts(): void
    {
        $accountId = $this->postInt('account_id');
        $branchIds = $this->postArray('branch_ids');

        if (!is_array($branchIds)) {
            $branchIds = [];
        }

        $oldData = fetch_all(
            "SELECT branch_id
         FROM branch_sms_accounts
         WHERE sms_account_id = ?",
            [$accountId]
        );

        execute_query(
            "DELETE
         FROM branch_sms_accounts
         WHERE sms_account_id = ?",
            [$accountId]
        );

        $newData = [];

        $branchIds = array_unique(
            array_filter(
                array_map('intval', $branchIds),
                static fn(int $id): bool => $id > 0
            )
        );

        foreach ($branchIds as $branchId) {

            execute_query(
                "INSERT INTO branch_sms_accounts
            (
                branch_id,
                sms_account_id
            )
            VALUES
            (
                ?,
                ?
            )",
                [
                    $branchId,
                    $accountId
                ]
            );

            $newData[] = [
                'branch_id' => $branchId
            ];
        }

        LogService::update(
            'sms_panel_accounts',
            $accountId,
            'بروزرسانی شعب مجاز اکانت پیامکی',
            $oldData,
            $newData
        );

        json_response([
            'success' => true,
            'message' => 'شعب مجاز اکانت با موفقیت بروزرسانی شد.'
        ]);
    }
    /*
    |--------------------------------------------------------------------------
    | Categories
    |--------------------------------------------------------------------------
    */


    public function template_categories_store(): void
    {
        $name = $this->postString('name', true);
        $categoryKey = $this->postString('category_key', true);
        $isActive = $this->postStatus('is_active');

        $allowedCategoryKeys = ['customers', 'orders', 'contact-bank', 'others', 'inbound-call'];

        if ($name === '') {
            json_response([
                'success' => false,
                'message' => 'نام دسته الزامی است.',
            ], 422);
        }

        if (mb_strlen($name, 'UTF-8') > 255) {
            json_response([
                'success' => false,
                'message' => 'نام دسته نباید بیشتر از ۲۵۵ کاراکتر باشد.',
            ], 422);
        }

        if ($categoryKey === '') {
            json_response([
                'success' => false,
                'message' => 'محل استفاده دسته الزامی است.',
            ], 422);
        }

        if (!in_array($categoryKey, $allowedCategoryKeys, true)) {
            json_response([
                'success' => false,
                'message' => 'محل استفاده دسته نامعتبر است.',
            ], 422);
        }

        $newData = [
            'name' => $name,
            'category_key' => $categoryKey,
            'is_active' => $isActive,
        ];

        $dup = fetch_one(
            "SELECT id
         FROM template_categories
         WHERE LOWER(TRIM(name)) = LOWER(TRIM(?))
         LIMIT 1",
            [$name]
        );

        if ($dup) {
            LogService::create(
                'template_categories',
                0,
                'خطا در ایجاد دسته الگو (نام تکراری)',
                $newData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'این نام دسته قبلاً ثبت شده است.',
            ], 409);
        }

        $result = execute_query(
            "INSERT INTO template_categories
         (name, category_key, is_active, created_at)
         VALUES (?, ?, ?, NOW())",
            [$name, $categoryKey, $isActive],
            true
        );

        if ($result && $result['success']) {
            LogService::create(
                'template_categories',
                $result['last_id'],
                'ایجاد دسته الگو',
                $newData
            );

            json_response([
                'success' => true,
                'message' => 'دسته با موفقیت ایجاد شد.',
                'id' => $result['last_id'] ?? null,
            ]);
        }

        LogService::create(
            'template_categories',
            0,
            'خطا در ایجاد دسته الگو',
            $newData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در ایجاد دسته.',
        ], 500);
    }


    public function template_categories_update(): void
    {
        $id = $this->postInt('id');
        $name = $this->postString('name', true);
        $categoryKey = $this->postString('category_key', true);
        $isActive = $this->postStatus('is_active');

        $allowedCategoryKeys = ['customers', 'orders', 'contact-bank', 'others', 'inbound-call'];

        if (mb_strlen($name, 'UTF-8') > 255) {
            json_response([
                'success' => false,
                'message' => 'نام دسته نباید بیشتر از ۲۵۵ کاراکتر باشد.',
            ], 422);
        }

        if (!in_array($categoryKey, $allowedCategoryKeys, true)) {
            json_response([
                'success' => false,
                'message' => 'محل استفاده دسته نامعتبر است.',
            ], 422);
        }

        $oldData = fetch_one(
            "SELECT *
         FROM template_categories
         WHERE id = ?
         LIMIT 1",
            [$id]
        );

        if (!$oldData) {

            LogService::update(
                'template_categories',
                $id,
                'خطا در ویرایش دسته الگو (یافت نشد)',
                null,
                ['id' => $id],
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'دسته موردنظر یافت نشد.',
            ], 404);
        }

        $dup = fetch_one(
            "SELECT id
         FROM template_categories
         WHERE LOWER(TRIM(name)) = LOWER(TRIM(?))
           AND id <> ?
         LIMIT 1",
            [$name, $id]
        );

        $newData = [
            'name' => $name,
            'category_key' => $categoryKey,
            'is_active' => $isActive,
        ];

        if ($dup) {

            LogService::update(
                'template_categories',
                $id,
                'خطا در ویرایش دسته الگو (نام تکراری)',
                $oldData,
                $newData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'این نام دسته قبلاً ثبت شده است.',
            ], 409);
        }

        $result = execute_query(
            "UPDATE template_categories
         SET
            name = ?,
            category_key = ?,
            is_active = ?
         WHERE id = ?",
            [$name, $categoryKey, $isActive, $id]
        );

        if ($result) {

            LogService::update(
                'template_categories',
                $id,
                'ویرایش دسته الگو',
                $oldData,
                $newData
            );

            json_response([
                'success' => true,
                'message' => 'دسته با موفقیت ویرایش شد.',
            ]);
        }

        LogService::update(
            'template_categories',
            $id,
            'خطا در ویرایش دسته الگو',
            $oldData,
            $newData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در ویرایش دسته.',
        ], 500);
    }
    public function template_categories_delete(): void
    {
        $id = $this->postInt('id');

        $oldData = fetch_one(
            "SELECT *
         FROM template_categories
         WHERE id = ?
         LIMIT 1",
            [$id]
        );

        if (!$oldData) {

            LogService::delete(
                'template_categories',
                $id,
                'خطا در حذف دسته الگو (یافت نشد)',
                null,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'دسته موردنظر یافت نشد.',
            ], 404);
        }

        if ((int)$oldData['is_deletable'] === 0) {

            LogService::delete(
                'template_categories',
                $id,
                'تلاش برای حذف دسته سیستمی',
                $oldData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'این دسته سیستمی است و قابل حذف نیست.',
            ], 403);
        }

        $usage = fetch_one(
            "SELECT COUNT(*) AS total
         FROM sms_templates
         WHERE category_id = ?",
            [$id]
        );

        if ($usage && (int)$usage['total'] > 0) {

            LogService::delete(
                'template_categories',
                $id,
                'خطا در حذف دسته الگو (دارای الگو)',
                array_merge($oldData, [
                    'templates_count' => $usage['total']
                ]),
                'fail'
            );

            json_response([
                'success' => false,
                'message' => "این دسته قابل حذف نیست زیرا {$usage['total']} الگو در آن ثبت شده است. ابتدا الگوها را حذف یا منتقل کنید.",
            ], 409);
        }

        $result = execute_query(
            "DELETE FROM template_categories
         WHERE id = ?",
            [$id]
        );

        if ($result) {

            LogService::delete(
                'template_categories',
                $id,
                'حذف دسته الگو',
                $oldData
            );

            json_response([
                'success' => true,
                'message' => 'دسته با موفقیت حذف شد.',
            ]);
        }

        LogService::delete(
            'template_categories',
            $id,
            'خطا در حذف دسته الگو',
            $oldData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در حذف دسته.',
        ], 500);
    }


    public function template_categories_toggle_status(): void
    {
        $id = $this->postInt('id');

        $oldData = fetch_one(
            "SELECT *
         FROM template_categories
         WHERE id = ?
         LIMIT 1",
            [$id]
        );

        if (!$oldData) {

            LogService::statusChanged(
                'template_categories',
                $id,
                'تغییر وضعیت دسته الگو ناموفق (دسته یافت نشد)',
                null,
                null,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'دسته موردنظر یافت نشد.',
            ], 404);
        }

        $oldStatus = (int)$oldData['is_active'];
        $newStatus = $oldStatus ? 0 : 1;

        $result = execute_query(
            "UPDATE template_categories
         SET is_active = ?
         WHERE id = ?",
            [$newStatus, $id]
        );

        if ($result) {

            LogService::statusChanged(
                'template_categories',
                $id,
                $newStatus
                    ? 'دسته الگو فعال شد.'
                    : 'دسته الگو غیرفعال شد.',
                $oldStatus,
                $newStatus
            );

            json_response([
                'success' => true,
                'message' => $newStatus
                    ? 'دسته فعال شد.'
                    : 'دسته غیرفعال شد.',
                'status' => $newStatus,
            ]);
        }

        LogService::statusChanged(
            'template_categories',
            $id,
            'خطا در تغییر وضعیت دسته الگو',
            $oldStatus,
            $newStatus,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در تغییر وضعیت دسته.',
        ], 500);
    }

    /*
    |--------------------------------------------------------------------------
    | Templates
    |--------------------------------------------------------------------------
    */
    public function templates_delete(): void
    {
        $id = $this->postInt('id');

        $oldData = fetch_one(
            "SELECT *
        FROM sms_templates
        WHERE id = ?
        LIMIT 1",
            [$id]
        );

        if (!$oldData) {

            LogService::delete(
                'sms_templates',
                $id,
                'خطا در حذف الگوی پیامک (الگو یافت نشد)',
                null,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'الگوی موردنظر یافت نشد.',
            ], 404);
        }

        $result = execute_query(
            "DELETE FROM sms_templates
        WHERE id = ?",
            [$id]
        );

        if ($result) {

            LogService::delete(
                'sms_templates',
                $id,
                'حذف الگوی پیامک',
                $oldData
            );

            json_response([
                'success' => true,
                'message' => 'الگوی پیامک با موفقیت حذف شد.',
            ]);
        }

        LogService::delete(
            'sms_templates',
            $id,
            'خطا در حذف الگوی پیامک',
            $oldData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در حذف الگو.',
        ], 500);
    }
    public function templates_toggle_status(): void
    {
        $id = $this->postInt('id');

        $template = fetch_one(
            "SELECT *
        FROM sms_templates
        WHERE id = ?
        LIMIT 1",
            [$id]
        );

        if (!$template) {

            LogService::statusChanged(
                'sms_templates',
                $id,
                'خطا در تغییر وضعیت الگوی پیامک (الگو یافت نشد)',
                null,
                null,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'الگوی موردنظر یافت نشد.',
            ], 404);
        }

        $oldStatus = (int)$template['is_active'];
        $newStatus = $oldStatus ? 0 : 1;

        $result = execute_query(
            "UPDATE sms_templates
        SET is_active = ?
        WHERE id = ?",
            [$newStatus, $id]
        );

        if ($result) {

            LogService::statusChanged(
                'sms_templates',
                $id,
                $newStatus
                    ? 'الگوی پیامک فعال شد.'
                    : 'الگوی پیامک غیرفعال شد.',
                $oldStatus,
                $newStatus
            );

            json_response([
                'success' => true,
                'message' => $newStatus
                    ? 'الگو با موفقیت فعال شد.'
                    : 'الگو با موفقیت غیرفعال شد.',
            ]);
        }

        LogService::statusChanged(
            'sms_templates',
            $id,
            'خطا در تغییر وضعیت الگوی پیامک',
            $oldStatus,
            $newStatus,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در تغییر وضعیت الگو.',
        ], 500);
    }

    public function templates_store(): void
    {
        $title = $this->postString('title', true);
        $content = $this->postString('content', true);
        $categoryId = $this->postInt('category_id');
        $isActive = $this->postStatus('status');
        $callVariant = $this->resolveCallVariant($categoryId);

        $newData = [
            'template_name' => $title,
            'template_text' => $content,
            'category_id' => $categoryId,
            'call_variant' => $callVariant,
            'is_active' => $isActive,
        ];

        $duplicate = fetch_one(
            "SELECT id
         FROM sms_templates
         WHERE LOWER(TRIM(template_name)) = LOWER(TRIM(?))
         LIMIT 1",
            [$title]
        );

        if ($duplicate) {

            LogService::create(
                'sms_templates',
                0,
                'خطا در ثبت الگوی پیامک (عنوان تکراری)',
                $newData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'الگویی با این عنوان قبلاً ثبت شده است.'
            ], 409);
        }

        $result = execute_query(
            "INSERT INTO sms_templates
        (
            template_name,
            template_text,
            category_id,
            call_variant,
            is_active
        )
        VALUES
        (
            ?, ?, ?, ?, ?
        )",
            [
                $title,
                $content,
                $categoryId,
                $callVariant,
                $isActive
            ],
            true
        );

        if ($result && $result['success']) {

            LogService::create(
                'sms_templates',
                $result['last_id'],
                'ثبت الگوی پیامک',
                $newData
            );

            json_response([
                'success' => true,
                'message' => 'الگوی جدید با موفقیت ثبت شد.',
                'id' => $result['last_id']
            ]);
        }

        LogService::create(
            'sms_templates',
            0,
            'خطا در ثبت الگوی پیامک',
            $newData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در ثبت الگوی پیامک.'
        ], 500);
    }

    public function templates_update(): void
    {
        $id = $this->postInt('id');
        $title = $this->postString('title', true);
        $content = $this->postString('content', true);
        $categoryId = $this->postInt('category_id');
        $isActive = $this->postStatus('status');
        $callVariant = $this->resolveCallVariant($categoryId);

        $oldData = fetch_one(
            "SELECT *
         FROM sms_templates
         WHERE id = ?
         LIMIT 1",
            [$id]
        );

        if (!$oldData) {

            LogService::update(
                'sms_templates',
                $id,
                'خطا در ویرایش الگوی پیامک (یافت نشد)',
                null,
                ['id' => $id],
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'الگوی موردنظر یافت نشد.'
            ], 404);
        }

        $duplicate = fetch_one(
            "SELECT id
         FROM sms_templates
         WHERE LOWER(TRIM(template_name)) = LOWER(TRIM(?))
         AND id <> ?
         LIMIT 1",
            [$title, $id]
        );

        $newData = [
            'template_name' => $title,
            'template_text' => $content,
            'category_id' => $categoryId,
            'call_variant' => $callVariant,
            'is_active' => $isActive,
        ];

        if ($duplicate) {

            LogService::update(
                'sms_templates',
                $id,
                'خطا در ویرایش الگوی پیامک (عنوان تکراری)',
                $oldData,
                $newData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'الگویی با این عنوان قبلاً ثبت شده است.'
            ], 409);
        }

        $result = execute_query(
            "UPDATE sms_templates
         SET
            template_name = ?,
            template_text = ?,
            category_id = ?,
            call_variant = ?,
            is_active = ?
         WHERE id = ?",
            [
                $title,
                $content,
                $categoryId,
                $callVariant,
                $isActive,
                $id
            ]
        );

        if ($result) {

            LogService::update(
                'sms_templates',
                $id,
                'ویرایش الگوی پیامک',
                $oldData,
                $newData
            );

            json_response([
                'success' => true,
                'message' => 'تغییرات با موفقیت ذخیره شد.'
            ]);
        }

        LogService::update(
            'sms_templates',
            $id,
            'خطا در ویرایش الگوی پیامک',
            $oldData,
            $newData,
            'fail'
        );

        json_response([
            'success' => false,
            'message' => 'خطا در بروزرسانی اطلاعات.'
        ], 500);
    }


    /*
    |--------------------------------------------------------------------------
    | Access_Templates
    |--------------------------------------------------------------------------
    */

    /** "known customer / unknown number / any" only matters for templates of the inbound-call category. */
    private function resolveCallVariant(int $categoryId): string
    {
        $category = fetch_one("SELECT category_key FROM template_categories WHERE id = ? LIMIT 1", [$categoryId]);
        if (($category['category_key'] ?? '') !== 'inbound-call') {
            return 'any';
        }
        $variant = $this->postString('call_variant');
        return in_array($variant, ['known_customer', 'unknown_customer'], true) ? $variant : 'any';
    }

    private function save_inbound_call_sms_settings(): void
    {
        $accountId = (int)($_POST['default_sms_account_id'] ?? 0);
        if ($accountId > 0) {
            $account = fetch_one(
                "SELECT a.id FROM sms_panel_accounts a INNER JOIN sms_panels p ON p.id = a.panel_id
                 WHERE a.id = ? AND a.is_active = 1 AND p.is_active = 1 LIMIT 1",
                [$accountId]
            );
            if (!$account) {
                json_response(['success' => false, 'message' => 'اکانت پیامک انتخاب‌شده فعال نیست.'], 422);
            }
        }
        $result = execute_query(
            "INSERT INTO inbound_call_sms_settings (id, default_sms_account_id, updated_by)
             VALUES (1, ?, ?)
             ON DUPLICATE KEY UPDATE default_sms_account_id = VALUES(default_sms_account_id), updated_by = VALUES(updated_by)",
            [$accountId > 0 ? $accountId : null, (int)(current_user()['id'] ?? 0)]
        );
        if (empty($result['success'])) {
            json_response(['success' => false, 'message' => 'ذخیره تنظیمات انجام نشد.'], 500);
        }
        json_response(['success' => true, 'message' => $accountId > 0 ? 'اکانت پیش‌فرض ذخیره شد.' : 'اکانت پیش‌فرض برداشته شد؛ تا انتخاب مجدد پیامکی ارسال نمی‌شود.']);
    }

    public function get_category_branches(): void
    {
        $categoryId = $this->postInt('category_id');

        $category = fetch_one(
            "SELECT id
         FROM template_categories
         WHERE id = ?
         LIMIT 1",
            [$categoryId]
        );

        if (!$category) {
            json_response([
                'success' => false,
                'message' => 'دسته موردنظر یافت نشد.'
            ], 404);
        }

        $rows = fetch_all(
            "SELECT branch_id
         FROM template_category_branches
         WHERE category_id = ?",
            [$categoryId]
        );

        json_response([
            'success' => true,
            'branch_ids' => array_map('intval', array_column($rows, 'branch_id'))
        ]);
    }

    public function save_category_branches(): void
    {
        $categoryId = $this->postInt('category_id');

        $branchIds = $_POST['branch_ids'] ?? [];

        if (!is_array($branchIds)) {
            json_response([
                'success' => false,
                'message' => 'اطلاعات شعب نامعتبر است.'
            ], 422);
        }

        $category = fetch_one(
            "SELECT id
         FROM template_categories
         WHERE id = ?
         LIMIT 1",
            [$categoryId]
        );

        if (!$category) {

            LogService::update(
                'template_categories',
                $categoryId,
                'خطا در بروزرسانی دسترسی دسته‌الگو به شعب (دسته یافت نشد)',
                null,
                ['category_id' => $categoryId],
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'دسته موردنظر یافت نشد.'
            ], 404);
        }

        $oldData = fetch_all(
            "SELECT branch_id
         FROM template_category_branches
         WHERE category_id = ?",
            [$categoryId]
        );

        execute_query(
            "DELETE
         FROM template_category_branches
         WHERE category_id = ?",
            [$categoryId]
        );

        $newData = [];

        foreach ($branchIds as $branchId) {

            $branchId = (int)$branchId;

            if ($branchId <= 0) {
                continue;
            }

            execute_query(
                "INSERT INTO template_category_branches
            (
                category_id,
                branch_id
            )
            VALUES
            (
                ?, ?
            )",
                [
                    $categoryId,
                    $branchId
                ]
            );

            $newData[] = [
                'branch_id' => $branchId
            ];
        }

        LogService::update(
            'template_categories',
            $categoryId,
            'بروزرسانی دسترسی دسته‌الگو به شعب',
            $oldData,
            $newData
        );

        json_response([
            'success' => true,
            'message' => 'دسترسی دسته‌الگو به شعب با موفقیت ذخیره شد.'
        ]);
    }
    public function  sms_reports_index()
    {

        require_login();

        $user_info = current_user();
        abort_if_cannot('view_sms_log');

        $templates = fetch_all("
        SELECT id, template_name
        FROM sms_templates
        WHERE is_active = 1
        ORDER BY template_name
    ");

        $panels = fetch_all("
        SELECT id, panel_name
        FROM sms_panels
        ORDER BY panel_name
    ");

        // شعبه‌هایی که پنل پیامک دارند و کاربر به آن‌ها دسترسی دارد.
        [$branchSql, $branchParams] = $this->reportBranchFilter('b.branch_id');
        $smsBranches = fetch_all(
            "SELECT DISTINCT br.id, br.branch_name FROM branch_sms_accounts b
             JOIN branches br ON br.id = b.branch_id WHERE $branchSql ORDER BY br.branch_name",
            $branchParams
        ) ?: [];

        $NAV = "گزارشات پیامکی";
        include BASE_PATH . '/app/views/sms/sms-reports.php';
    }
    /** شعبه‌های کاربر؛ دسترسی کامل محدودیتی ندارد. */
    private function reportBranchFilter(string $column): array
    {
        if (has_full_system_access()) {
            return ['1 = 1', []];
        }
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        return [
            "$column IN (SELECT branch_id FROM user_branches WHERE user_id = ?
                         UNION SELECT user_branch_id FROM users WHERE id = ? AND user_branch_id IS NOT NULL)",
            [$userId, $userId],
        ];
    }

    /** محدودیت پیامک‌ها به حساب‌های پنل شعبه‌های مجاز و شعبه انتخاب‌شده. */
    private function reportAccountScope(string $column, ?int $branchId): array
    {
        if (has_full_system_access() && !$branchId) {
            return ['1 = 1', []];
        }
        [$sql, $params] = $this->reportBranchFilter('b.branch_id');
        if ($branchId) {
            $sql .= ' AND b.branch_id = ?';
            $params[] = $branchId;
        }

        return ["$column IN (SELECT b.sms_account_id FROM branch_sms_accounts b WHERE $sql)", $params];
    }

    /** استعلام دستی وضعیت یک پیامک از پنل. */
    private function check_sms_status(): void
    {
        $messageId = $this->postInt('sms_id', true);
        [$accountSql, $params] = $this->reportAccountScope('sm.sms_account_id', null);
        if (!fetch_one("SELECT 1 FROM sms_messages sm WHERE sm.id = ? AND $accountSql", array_merge([$messageId], $params))) {
            json_response(['success' => false, 'message' => 'این پیامک در دسترس شما نیست.'], 403);
        }

        require_once BASE_PATH . '/app/sms/SmsFactory.php';
        $result = refreshSmsDeliveryStatus($messageId);
        $names = [
            'pending' => 'در انتظار', 'sent' => 'ارسال شده', 'delivered' => 'تحویل شده', 'failed' => 'ناموفق',
            'expired' => 'منقضی', 'blacklist' => 'لیست سیاه', 'not_found' => 'یافت نشد',
        ];
        if (empty($result['status'])) {
            json_response(['success' => false, 'message' => $result['error'] ?? 'استعلام انجام نشد.'], 422);
        }
        $current = $names[$result['current_status'] ?? ''] ?? (string) ($result['current_status'] ?? '');

        json_response([
            'success' => true,
            'message' => 'وضعیت فعلی: ' . $current . (empty($result['changed']) ? ' (بدون تغییر)' : ''),
            'changed' => !empty($result['changed']),
        ]);
    }

    private function get_sms_list(): void
    {
        $receiver_number = $this->postString('receiver_number', false);
        $template_id     = $this->postInt('template_id', false);
        $panel_id        = $this->postInt('panel_id', false);
        $status          = $this->postString('status', false);

        $limit  = max(1, $this->postInt('limit', false));
        $offset = max(0, $this->postInt('offset', false));

        if ($limit <= 0) {
            $limit = 20;
        }

        $baseSql = "
        FROM sms_messages sm
        LEFT JOIN sms_templates st
            ON st.id = sm.template_id
        LEFT JOIN sms_panels sp
            ON sp.id = sm.panel_id
        LEFT JOIN users u
            ON u.id = sm.sender_user_id
        WHERE 1
    ";

        $where = '';
        $params = [];
        // هر کاربر فقط پیامک‌های پنل‌های شعبه خودش را می‌بیند.
        [$accountSql, $accountParams] = $this->reportAccountScope('sm.sms_account_id', $this->postInt('branch_id', false));
        $where .= " AND $accountSql ";
        $params = array_merge($params, $accountParams);

        if ($receiver_number !== '') {

            $where .= " AND sm.receiver_number LIKE ? ";
            $params[] = "%{$receiver_number}%";
        }

        if ($template_id > 0) {

            $where .= " AND sm.template_id = ? ";
            $params[] = $template_id;
        }

        if ($panel_id > 0) {

            $where .= " AND sm.panel_id = ? ";
            $params[] = $panel_id;
        }

        if ($status !== '') {

            $where .= " AND sm.status = ? ";
            $params[] = $status;
        }

        /*
    |--------------------------------------------------------------------------
    | Total Count
    |--------------------------------------------------------------------------
    */

        $count = fetch_one(
            "SELECT COUNT(*) AS cnt
         {$baseSql}
         {$where}",
            $params
        );

        $totalRows = (int)($count['cnt'] ?? 0);

        /*
    |--------------------------------------------------------------------------
    | Data
    |--------------------------------------------------------------------------
    */

        $dataParams = $params;
        $dataParams[] = $limit;
        $dataParams[] = $offset;

        $smsLogs = fetch_all(
            "
        SELECT
            sm.*,
            st.template_name,
            sp.panel_name,
            u.full_name AS sender_name
        {$baseSql}
        {$where}
        ORDER BY sm.created_at DESC
        LIMIT ?
        OFFSET ?
        ",
            $dataParams
        );

        foreach ($smsLogs as &$row) {

            $row['send_datetime'] = !empty($row['created_at'])
                ? jdate('Y/m/d H:i', strtotime($row['created_at']))
                : '';
        }

        unset($row);

        json_response([
            'success'      => true,
            'sms_logs'     => $smsLogs,
            'total_rows'   => $totalRows,
            'total_pages'  => (int)ceil($totalRows / $limit),
            'current_page' => (int)floor($offset / $limit) + 1,
        ]);
    }

    public function ajax_sms_logs()
    {
        require_login();

        $user_info = current_user();

        $limit  = max(1, intval($_POST['limit'] ?? 20));
        $offset = max(0, intval($_POST['offset'] ?? 0));

        $where = [];
        $params = [];

        if (!empty($_POST['receiver_number'])) {
            $where[] = "sm.receiver_number LIKE ?";
            $params[] = '%' . trim($_POST['receiver_number']) . '%';
        }

        if (!empty($_POST['template_id'])) {
            $where[] = "sm.template_id = ?";
            $params[] = intval($_POST['template_id']);
        }

        if (!empty($_POST['panel_id'])) {
            $where[] = "sm.panel_id = ?";
            $params[] = intval($_POST['panel_id']);
        }

        if (!empty($_POST['status'])) {
            $where[] = "sm.status = ?";
            $params[] = trim($_POST['status']);
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countSql = "
        SELECT COUNT(*) total
        FROM sms_messages sm
        {$whereSql}
    ";

        $total_rows = fetch_one($countSql, $params)['total'];

        $sql = "
        SELECT
            sm.id,
            sm.receiver_number,
            sm.message_text,
            sm.status,
            sm.cost,
            sm.send_datetime,

            st.template_name,

            sp.panel_name

        FROM sms_messages sm

        LEFT JOIN sms_templates st
            ON st.id = sm.template_id

        LEFT JOIN sms_panels sp
            ON sp.id = sm.panel_id

        {$whereSql}

        ORDER BY sm.id DESC

        LIMIT ? OFFSET ?
    ";

        $params[] = $limit;
        $params[] = $offset;

        $rows = fetch_all($sql, $params);

        echo json_encode([
            'success'     => true,
            'rows'        => $rows,
            'total_rows'  => $total_rows,
            'total_pages' => ceil($total_rows / $limit)
        ]);

        exit;
    }
    public function ajax_sms_report_details()
    {
        require_login();

        $smsId = intval($_POST['sms_id'] ?? 0);

        $sql = "
        SELECT

            sm.id,
            sm.receiver_number,
            sm.message_text,
            sm.status,
            sm.cost,
            sm.send_datetime,
            sm.api_response,

            sr.provider_sms_id,
            sr.delivery_status,
            sr.delivery_datetime,
            sr.error_code,
            sr.operator_name

        FROM sms_messages sm

        LEFT JOIN sms_reports sr
            ON sr.sms_id = sm.id

        WHERE sm.id = ?

        LIMIT 1
    ";

        $row = fetch_one($sql, [$smsId]);

        echo json_encode([
            'success' => true,
            'data'    => $row
        ]);

        exit;
    }
    private function get_sms_templates(): void
    {
        $category_key = $this->postString('category_key', true);
        $currentBranchId = current_user()['user_branch_id'] ?? null;
        if ($category_key === '') {
            json_response([
                'success' => false,
                'message' => 'نوع دسته مشخص نشده است'
            ], 422);
        }

        $allowedCategoryKeys = ['customers', 'orders', 'contact-bank', 'others'];

        if (!in_array($category_key, $allowedCategoryKeys, true)) {
            json_response([
                'success' => false,
                'message' => 'نوع دسته نامعتبر است'
            ], 422);
        }

        $templates = fetch_all("
        SELECT 
            st.id,
            st.template_name,
            st.template_text,
            tc.name AS category_name,
            tc.category_key
        FROM sms_templates st
        INNER JOIN template_categories tc 
            ON tc.id = st.category_id
        WHERE 
            st.is_active = 1
            AND tc.is_active = 1

            -- ابتدا فقط دسته‌های مربوط به محل استفاده ارسالی
            AND tc.category_key = ?

            -- سپس شرط دسترسی شعبه
            AND (
                -- دسته عمومی است، یعنی هیچ شعبه‌ای برای آن ثبت نشده
                NOT EXISTS (
                    SELECT 1
                    FROM template_category_branches tcb
                    WHERE tcb.category_id = tc.id
                )

                OR

                -- دسته عمومی نیست، ولی شعبه فعلی به آن دسترسی دارد
                EXISTS (
                    SELECT 1
                    FROM template_category_branches tcb
                    WHERE tcb.category_id = tc.id
                      AND tcb.branch_id = ?
                )
            )
        ORDER BY st.id DESC
    ", [
            $category_key,
            $currentBranchId
        ]);

        json_response([
            'success' => true,
            'templates' => $templates
        ]);
    }
    private function send_sms_by_template(): void
    {

        $source = $this->postString('source', true);
        $templateId = $this->postInt('template_id');
        $selectedIds = $this->postArray('selected_ids');
        $smsAccountId = $this->postInt('sms_account_id');


        // فقط آیدی‌های معتبر
        $selectedIds = array_values(array_filter(
            array_map('intval', $selectedIds),
            static fn($id) => $id > 0
        ));

        if ($templateId <= 0 || empty($selectedIds)) {

            json_response([
                'success' => false,
                'message' => 'اطلاعات ارسال ناقص است'
            ], 422);
        }

        $successCount = 0;
        $failedCount  = 0;
        $errors       = [];

        foreach ($selectedIds as $id) {

            $result = sendSmsByTemplate(
                $id,
                $templateId,
                $smsAccountId,
                $source
            );

            if (!empty($result['status'])) {

                $successCount++;
            } else {

                $failedCount++;

                $errors[] = [
                    'id'    => $id,
                    'error' => $result['error'] ?? 'خطای نامشخص'
                ];
            }
        }

        /*
    |--------------------------------------------
    | ثبت خلاصه عملیات
    |--------------------------------------------
    */

        LogService::sms(
            0,
            'ارسال گروهی پیامک',
            [
                'source'       => $source,
                'template_id'  => $templateId,
                'selected'     => count($selectedIds),
                'sent'         => $successCount,
                'failed'       => $failedCount,
                'errors'       => $errors
            ],
            $failedCount === 0 ? 'success' : ($successCount > 0 ? 'warning' : 'failed')
        );

        if ($successCount > 0 && $failedCount === 0) {

            json_response([
                'success' => true,
                'message' => "{$successCount} پیامک با موفقیت ارسال شد",
                'sent'    => $successCount,
                'failed'  => $failedCount
            ]);
        }

        if ($successCount > 0 && $failedCount > 0) {

            json_response([
                'success' => true,
                'message' => "{$successCount} پیامک ارسال شد، {$failedCount} مورد ناموفق بود",
                'sent'    => $successCount,
                'failed'  => $failedCount,
                'errors'  => $errors
            ]);
        }

        json_response([
            'success' => false,
            'message' => 'ارسال پیامک ناموفق بود',
            'sent'    => $successCount,
            'failed'  => $failedCount,
            'errors'  => $errors
        ], 500);
    }
    // public function get_sms_panel_credit()
    // {

    //     $result = getSmsPanelCredit();

    //     if (!empty($result['success']) && isset($result['panel_id'], $result['credit'])) {

    //         $oldPanel = fetch_one(
    //             "SELECT balance
    //          FROM sms_panels
    //          WHERE id = ?",
    //             [$result['panel_id']]
    //         );

    //         $ok = execute_query(
    //             "UPDATE sms_panels
    //          SET balance = ?
    //          WHERE id = ?",
    //             [
    //                 $result['credit'],
    //                 $result['panel_id']
    //             ]
    //         );

    //         if ($ok) {

    //             LogService::update(
    //                 'sms_panels',
    //                 (int)$result['panel_id'],
    //                 'بروزرسانی موجودی پنل پیامک',
    //                 $oldPanel,
    //                 [
    //                     'balance' => $result['credit']
    //                 ]
    //             );
    //         } else {

    //             LogService::update(
    //                 'sms_panels',
    //                 (int)$result['panel_id'],
    //                 'بروزرسانی موجودی پنل پیامک ناموفق بود',
    //                 $oldPanel,
    //                 [
    //                     'balance' => $result['credit']
    //                 ],
    //                 'failed'
    //             );
    //         }
    //     }

    //     json_response($result);
    // }

    public function get_sms_panel_credit()
    {
        $smsAccountId = $this->postInt('sms_account_id');

        $result = getSmsPanelCredit($smsAccountId);

        if (
            !empty($result['success'])
            &&
            isset($result['credit'])
        ) {

            $old = fetch_one(
                "SELECT balance
             FROM sms_panel_accounts
             WHERE id=?",
                [$smsAccountId]
            );

            execute_query(
                "UPDATE sms_panel_accounts
             SET balance=?
             WHERE id=?",
                [
                    $result['credit'],
                    $smsAccountId
                ]
            );

            LogService::update(

                'sms_panel_accounts',

                $smsAccountId,

                'بروزرسانی اعتبار اکانت پیامکی',

                $old,

                [
                    'balance' => $result['credit']
                ]
            );
        }

        json_response($result);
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

    private function postInt(string $key, bool $required = true): int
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
    protected function postArray(string $key): array
    {
        $value = $_POST[$key] ?? [];

        return is_array($value) ? $value : [];
    }
    private function requireAjaxLogin(): void
    {
        require_login();
    }

    private function requireAjaxPermission(string $permission): void
    {
        abort_if_cannot($permission);
    }

    private function verifyAjaxCsrf(): void
    {
        if (function_exists('verify_csrf')) {
            verify_csrf();
            return;
        }

        if (function_exists('csrf_verify')) {
            csrf_verify();
            return;
        }
    }
}
