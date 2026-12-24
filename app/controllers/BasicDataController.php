<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
class BasicDataController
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

        // دریافت اطلاعات پایه برای Search Select ها
        'get_categories' => [
            'method' => 'getCategories',
            'permission' => 'view_customers'
        ],

        'get_products' => [
            'method' => 'getProducts',
            'permission' => 'view_customers'
        ],

        'get_organizations' => [
            'method' => 'getOrganizations',
            'permission' => 'view_customers'
        ],

        'get_customer_contracts' => [
            'method' => 'getCustomerContracts',
            'permission' => 'view_customers'
        ],

        'get_information_sources' => [
            'method' => 'getInformationSources',
            'permission' => 'view_customers'
        ],

        'get_order_statuses' => [
            'method' => 'getOrderStatuses',
            'permission' => 'view_customers'
        ],

        'get_branches' => [
            'method' => 'getBranches',
            'permission' => 'view_customers'
        ],

        'get_states' => [
            'method' => 'getStates',
            'permission' => 'view_customers'
        ],
    ];
    public function ajaxHandler(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {

            $this->requireAjaxLogin();
            $this->ensurePostRequest();
            // $this->verifyAjaxCsrf();

            $operation = $this->postString('operation', true);

            $this->dispatch($operation);
        } catch (Throwable $e) {

            json_response([
                'success' => false,
                'message' => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
                'trace'   => $e->getTraceAsString(),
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


    private function getCategories(): void
    {
        $search = $this->postString('search');

        if ($search !== '') {

            $categories = fetch_all(
                "
        SELECT *
        FROM categories
        WHERE is_active = 1
          AND category_name LIKE ?
        ORDER BY category_name
        ",
                [
                    "%{$search}%"
                ]
            );
        } else {

            $categories = fetch_all(
                "
        SELECT *
        FROM categories
        WHERE is_active = 1
        ORDER BY category_name
        "
            );
        }


        json_response([
            'success' => true,
            'items' => $categories
        ]);
    }
    private function getProducts(): void
    {

        $categoryId =
            $this->postInt('categoryId');


        $search =
            $this->postString('search');



        if (!$categoryId) {

            json_response([
                'success' => true,
                'items' => []
            ]);

            return;
        }



        $params = [
            $categoryId
        ];



        $sql = "
    SELECT p.*
    FROM products p

    INNER JOIN categories c 
    ON c.id = p.category_id

    WHERE p.category_id = ?

    AND p.is_active = 1

    AND c.is_active = 1
    ";



        if ($search !== '') {


            $searchQuery =
                $this->buildProductSearchQuery(
                    $search,
                    $params
                );


            if ($searchQuery) {

                $sql .= "
            AND {$searchQuery}
            ";
            }
        }



        $sql .= "
    ORDER BY p.product_name
    ";



        $products = fetch_all(
            $sql,
            $params
        );



        json_response([
            'success' => true,
            'items' => $products
        ]);
    }
    private function getCustomerContracts(): void
    {
        require_once BASE_PATH . '/app/services/ContractAccessService.php';

        $search = $this->postString('search');
        $userId = (int)($_SESSION['user_id'] ?? 0);

        json_response([
            'success' => true,
            'items' => ContractAccessService::selectableContracts($userId, $search)
        ]);
    }

    private function getOrganizations(): void
    {

        $search = $this->postString('search');


        if ($search !== '') {

            $organizations = fetch_all(
                "
        SELECT *
        FROM organizations
        WHERE is_active = 1
          AND organization_name LIKE ?
        ORDER BY organization_name
        ",
                [
                    "%{$search}%"
                ]
            );
        } else {

            $organizations = fetch_all(
                "
        SELECT *
        FROM organizations
        WHERE is_active = 1
        ORDER BY organization_name
        "
            );
        }



        json_response([
            'success' => true,
            'items' => $organizations
        ]);
    }
    private function buildProductSearchQuery(string $text, array &$params): string
    {
        $words = preg_split('/\s+/', trim($text));

        $conditions = [];


        foreach ($words as $word) {

            $word = trim($word);

            if ($word === '') {
                continue;
            }

            $conditions[] = "product_name LIKE ?";

            $params[] = "%{$word}%";
        }


        return implode(' AND ', $conditions);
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
