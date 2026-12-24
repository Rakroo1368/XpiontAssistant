<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
class Customers_orders_inactive_Controller
{

    private $db;

    public function __construct($mysqli)
    {
        $this->db = $mysqli;
    }

    public function index()
    {

        abort_if_cannot(['view_customers', 'view_orders']);
        $userId = $_SESSION['user_id'];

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
        $category =  fetch_all($sql);

        $sql = "SELECT * From products";
        $products = fetch_all($sql);

        $sql = "SELECT id, organization_name FROM contracts WHERE status IN ('active', 'renewing', 'inactive') ORDER BY organization_name";
        $organizations = fetch_all($sql);


        $sql = "SELECT * From information_sources";
        $information_sources = fetch_all($sql);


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

        $NAV = "مدیریت حذف شده‌ها";
        include BASE_PATH . '/app/views/customers_orders_inactive.php';
    }
}
