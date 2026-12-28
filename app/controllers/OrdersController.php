<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
class OrdersController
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

        abort_if_cannot('view_orders');

        $user_info = current_user();
        //      echo "<pre>";
        //  print_r($user_info);
        $tables = [
            'branches',
            'categories',
            'information_sources',
            'order_statuses',
            'contracts',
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
        require_once BASE_PATH . '/app/services/ContractAccessService.php';
        $all_data['contracts'] = ContractAccessService::selectableContracts((int)$userId);

        $smsData = get_active_sms_panel();

        // مقداردهی متغیرها برای ویو
        $panelName    = $smsData['panel_name'] ?? '---';
        $panelBalance = $smsData['formatted_balance'] ?? '---';

        $allowedBranches = fetch_all(
            "SELECT b.id, b.branch_name FROM branches b 
             INNER JOIN user_branches ub ON b.id = ub.branch_id WHERE ub.user_id = ?",
            [$userId]
        );

        $NAV = "جدول سفارشات";
        include BASE_PATH . '/app/views/order-table.php';
    }

    private const ACTIONS = [

        'get_order_by_id' => [
            'method' => 'get_order_by_id',
            'permission' => 'view_orders',
        ],

        'get_order_list' => [
            'method' => 'get_order_list',
            'permission' => 'view_orders',
        ],

        'get_deleted_order_list' => [
            'method' => 'get_deleted_order_list',
            'permission' => 'view_deleted_orders',
        ],
        'get_order_history' => [
            'method' => 'get_order_history',
            'permission' => 'view_orders',
        ],

        'add_order' => [
            'method' => 'add_order',
            'permission' => 'create_order',
        ],

        'update_order' => [
            'method' => 'update_order',
            'permission' => 'edit_order',
        ],

        'soft_order_delete' => [
            'method' => 'soft_order_delete',
            'permission' => 'delete_order',
        ],

        'undo_delete_order' => [
            'method' => 'undo_delete_order',
            'permission' => 'restore_order',
        ],

        'update_order_status' => [
            'method' => 'update_order_status',
            'permission' => 'edit_order_status',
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

    private function get_order_by_id(): void
    {
        $id = $this->postInt('id', true);

        $query = "
SELECT

    orders_tb.*,

    customers_tb.customer_name AS customer_name,
    customers_tb.customer_phone_number AS customer_phone,
    customers_tb.gender AS customer_gender,
    customers_tb.age_group AS customer_age_group,
    customers_tb.created_at AS customer_created_at,

    branches.branch_name AS customer_branch_name,

    contracts.organization_name AS organization_name,

    categories.category_name AS category_name,

    order_statuses.status_name AS order_status_name,

    orders_tb.product_search_text AS product_search_text

FROM orders_tb


LEFT JOIN customers_tb
    ON customers_tb.id = orders_tb.customer_id


LEFT JOIN contracts ON contracts.id = customers_tb.contract_id


LEFT JOIN order_statuses
    ON order_statuses.id = orders_tb.order_status_id


LEFT JOIN branches
    ON customers_tb.customer_branch_id = branches.id


LEFT JOIN categories
    ON categories.id = orders_tb.category_id


WHERE orders_tb.id = ?

LIMIT 1
";

        $order = fetch_one($query, [$id]);

        if (!$order) {
            json_response([
                'success' => false,
                'message' => 'سفارشی یافت نشد.'
            ], 404);
        }

        json_response([
            'success' => true,
            'order'   => $order
        ]);
    }
    //     private function get_order_list(): void
    //     {
    //         /**
    //          * 1) دریافت ورودی‌های فیلتر
    //          */
    //         $customerName        = $this->postString('customer_name');
    //         $customerPhone       = $this->postString('customer_phone_number');
    //         $ageGroup            = $this->postString('age_group');

    //         $organizationId      = $this->postInt('organizationId');
    //         $categoryId           = $this->postInt('categoryId');
    //         $productId            = $this->postInt('productId');
    //         $orderStatusId        = $this->postInt('order_status_id');

    //         $customerBranchId     = $this->postInt('customer_branch_id');
    //         $branchIdFilter       = $this->postInt('branch_id');

    //         $dateFilter           = $this->postString('date_filter');
    //         $startDate            = $this->postString('start_date');
    //         $endDate              = $this->postString('end_date');


    //         /**
    //          * 2) صفحه‌بندی
    //          */
    //         $limit  = max(1, $this->postInt('limit') ?: 20);
    //         $offset = max(0, $this->postInt('offset'));

    //         /**
    //          * 3) دریافت کاربر جاری و شعب مجاز
    //          */
    //         $currentUserId = $_SESSION['user_id'] ?? 0;

    //         $userBranches = fetch_all(
    //             "SELECT branch_id 
    //      FROM user_branches 
    //      WHERE user_id = ?",
    //             [$currentUserId]
    //         );

    //         $allowedBranchIds = array_map(
    //             'intval',
    //             array_column($userBranches ?: [], 'branch_id')
    //         );

    //         /**
    //          * 4) ساخت بازه تاریخ آماده
    //          * today
    //          * last_week
    //          * last_month
    //          */
    //         $startTime = null;
    //         $endTime   = null;

    //         if ($dateFilter !== '') {

    //             $timezone = new DateTimeZone('Asia/Tehran');

    //             $now = new DateTime('now', $timezone);

    //             switch ($dateFilter) {

    //                 case 'today':

    //                     $start = new DateTime('today', $timezone);

    //                     $end = clone $start;
    //                     $end->setTime(23, 59, 59);

    //                     break;


    //                 case 'last_week':

    //                     $start = clone $now;
    //                     $start->modify('-7 days');
    //                     $start->setTime(0, 0, 0);

    //                     $end = clone $now;

    //                     break;


    //                 case 'last_month':

    //                     $start = clone $now;
    //                     $start->modify('-1 month');
    //                     $start->setTime(0, 0, 0);

    //                     $end = clone $now;

    //                     break;


    //                 default:

    //                     $start = null;
    //                     $end   = null;

    //                     break;
    //             }


    //             if ($start && $end) {

    //                 $startTime = $start->format('Y-m-d H:i:s');
    //                 $endTime   = $end->format('Y-m-d H:i:s');
    //             }
    //         }




    //         /**
    //          * 6) ساخت کوئری پایه سفارشات
    //          */
    //         $baseSql = "
    //     FROM orders_tb

    //     LEFT JOIN customers_tb
    //         ON customers_tb.id = orders_tb.customer_id

    //     LEFT JOIN contracts
    //         ON customers_tb.contract_id = contracts.id

    //     LEFT JOIN products
    //         ON products.id = orders_tb.product_id

    //     LEFT JOIN categories
    //         ON categories.id = orders_tb.category_id

    //     LEFT JOIN order_statuses
    //         ON order_statuses.id = orders_tb.order_status_id

    //     LEFT JOIN branches
    //         ON customers_tb.customer_branch_id = branches.id

    //     WHERE orders_tb.deleted_at IS NULL
    // ";

    //         $where = '';
    //         $params = [];

    //         // ===============================
    //         // محدودیت اصلی شعب مجاز کاربر
    //         // ===============================

    //         if ($branchIdFilter > 0) {

    //             if (in_array($branchIdFilter, $allowedBranchIds, true)) {

    //                 $where .= "
    //             AND customers_tb.customer_branch_id = ?
    //         ";

    //                 $params[] = $branchIdFilter;
    //             } else {

    //                 $where .= " AND 1 = 0 ";
    //             }
    //         } else {


    //             if (!empty($allowedBranchIds)) {

    //                 $placeholders = implode(
    //                     ',',
    //                     array_fill(
    //                         0,
    //                         count($allowedBranchIds),
    //                         '?'
    //                     )
    //                 );


    //                 $where .= "
    //             AND customers_tb.customer_branch_id IN ($placeholders)
    //         ";


    //                 foreach ($allowedBranchIds as $branchId) {

    //                     $params[] = $branchId;
    //                 }
    //             } else {

    //                 $where .= " AND 1 = 0 ";
    //             }
    //         }
    //         if ($customerName !== '') {

    //             $where .= " AND customers_tb.customer_name LIKE ? ";
    //             $params[] = '%' . $customerName . '%';
    //         }


    //         if ($customerPhone !== '') {

    //             $where .= " AND customers_tb.customer_phone_number LIKE ? ";
    //             $params[] = '%' . $customerPhone . '%';
    //         }


    //         if ($ageGroup !== '') {

    //             $where .= " AND customers_tb.age_group = ? ";
    //             $params[] = $ageGroup;
    //         }


    //         // ===============================
    //         // فیلتر شعبه داخل جدول
    //         // (هدر جدول)
    //         // ===============================

    //         if ($customerBranchId > 0) {

    //             if (in_array($customerBranchId, $allowedBranchIds)) {

    //                 $where .= " AND customers_tb.customer_branch_id = ? ";
    //                 $params[] = $customerBranchId;
    //             } else {

    //                 // کاربر اجازه دیدن این شعبه را ندارد
    //                 $where .= " AND 1 = 0 ";
    //             }
    //         }


    //         // ===============================
    //         // فیلتر سازمان
    //         // ===============================

    //         if ($organizationId > 0) {

    //             $where .= " AND customers_tb.contract_id = ? ";
    //             $params[] = $organizationId;
    //         }


    //         // ===============================
    //         // فیلتر دسته محصول
    //         // ===============================

    //         if ($categoryId > 0) {

    //             $where .= " AND categories.id = ? ";
    //             $params[] = $categoryId;
    //         }


    //         // ===============================
    //         // فیلتر محصول
    //         // ===============================

    //         if ($productId > 0) {

    //             $where .= " AND products.id = ? ";
    //             $params[] = $productId;
    //         }


    //         // ===============================
    //         // فیلتر وضعیت سفارش
    //         // ===============================

    //         if ($orderStatusId > 0) {

    //             $where .= " AND order_statuses.id = ? ";
    //             $params[] = $orderStatusId;
    //         }


    //         // ===============================
    //         // فیلتر تاریخ آماده
    //         // today
    //         // last_week
    //         // last_month
    //         // ===============================

    //         if (
    //             $dateFilter !== '' &&
    //             $startTime !== null &&
    //             $endTime !== null
    //         ) {

    //             $where .= "
    //         AND orders_tb.created_at >= ?
    //         AND orders_tb.created_at <= ?
    //     ";

    //             $params[] = $startTime;
    //             $params[] = $endTime;
    //         }


    //         // ===============================
    //         // فیلتر بازه تاریخ دستی شمسی
    //         // ===============================

    //         if ($startDate !== '') {

    //             $parts = explode('/', $startDate);

    //             if (count($parts) === 3) {

    //                 $gregorian = jalali_to_gregorian(
    //                     (int)$parts[0],
    //                     (int)$parts[1],
    //                     (int)$parts[2],
    //                     '-'
    //                 );

    //                 $where .= " AND orders_tb.created_at >= ? ";
    //                 $params[] = $gregorian . ' 00:00:00';
    //             }
    //         }


    //         if ($endDate !== '') {

    //             $parts = explode('/', $endDate);

    //             if (count($parts) === 3) {

    //                 $gregorian = jalali_to_gregorian(
    //                     (int)$parts[0],
    //                     (int)$parts[1],
    //                     (int)$parts[2],
    //                     '-'
    //                 );

    //                 $where .= " AND orders_tb.created_at <= ? ";
    //                 $params[] = $gregorian . ' 23:59:59';
    //             }
    //         }


    //         /**
    //          * 8) گرفتن تعداد کل رکوردها
    //          *
    //          * SELECT COUNT(*)
    //          */

    //         $countSql = "
    //     SELECT COUNT(*) AS total
    //     " . $baseSql . $where;


    //         $countResult = fetch_one(
    //             $countSql,
    //             $params
    //         );


    //         $totalRows = (int)($countResult['total'] ?? 0);


    //         $totalPages = (int)ceil(
    //             $totalRows / $limit
    //         );


    //         /**
    //          * 9) گرفتن لیست سفارشات
    //          *
    //          * SELECT orders_tb.*
    //          *
    //          * LIMIT OFFSET
    //          */


    //         $dataSql = "
    //     SELECT
    //         orders_tb.*,

    //         customers_tb.customer_name AS customer_name,
    //         customers_tb.customer_phone_number AS customer_phone,
    //         customers_tb.gender AS customer_gender,
    //         customers_tb.age_group AS customer_age_group,
    //         customers_tb.created_at AS customer_created_at,

    //         branches.branch_name AS customer_branch_name,

    //         contracts.organization_name AS organization_name,

    //         products.product_name AS product_name,
    //         products.product_description AS product_description,

    //         categories.category_name AS category_name,

    //         order_statuses.status_name AS order_status_name

    //     " . $baseSql . $where . "

    //     ORDER BY orders_tb.created_at DESC

    //     LIMIT ? OFFSET ?
    // ";


    //         $dataParams = $params;

    //         $dataParams[] = $limit;
    //         $dataParams[] = $offset;


    //         $orders = fetch_all(
    //             $dataSql,
    //             $dataParams
    //         );


    //         if ($orders === false) {
    //             $orders = [];
    //         }


    //         /**
    //          * 10) تبدیل تاریخ میلادی به شمسی
    //          */

    //         if (!empty($orders)) {

    //             foreach ($orders as $key => $order) {

    //                 if (
    //                     isset($order['created_at']) &&
    //                     !empty($order['created_at'])
    //                 ) {

    //                     $timestamp = strtotime($order['created_at']);

    //                     if ($timestamp !== false) {

    //                         $orders[$key]['created_at_sh'] =
    //                             jdate(
    //                                 'Y/m/d H:i:s',
    //                                 $timestamp
    //                             );
    //                     } else {

    //                         $orders[$key]['created_at_sh'] =
    //                             'تاریخ نامعتبر';
    //                     }
    //                 } else {

    //                     $orders[$key]['created_at_sh'] =
    //                         'تاریخ موجود نیست';
    //                 }
    //             }
    //         }


    //         /**
    //          * 11) ارسال پاسخ JSON
    //          */

    //         json_response([
    //             'success' => true,

    //             'orders' => $orders,

    //             'total_rows' => $totalRows,

    //             'total_pages' => $totalPages,

    //             'current_page' => (int)(($offset / $limit) + 1)
    //         ]);
    //     }

    private function get_order_list(): void
    {
        /**
         * 1) دریافت ورودی‌های فیلتر
         */

        $customerName        = $this->postString('customer_name');
        $customerPhone       = $this->postString('customer_phone_number');
        $ageGroup            = $this->postString('age_group');

        $organizationId      = $this->postInt('organizationId');
        $categoryId           = $this->postInt('categoryId');
        $productId            = $this->postInt('productId');
        $orderStatusId        = $this->postInt('order_status_id');

        $customerBranchId     = $this->postInt('customer_branch_id');
        $branchIdFilter       = $this->postInt('branch_id');

        $dateFilter           = $this->postString('date_filter');
        $startDate            = $this->postString('start_date');
        $endDate              = $this->postString('end_date');


        /**
         * 2) صفحه‌بندی
         */

        $limit  = max(1, $this->postInt('limit') ?: 20);
        $offset = max(0, $this->postInt('offset'));


        /**
         * 3) دریافت شعب مجاز کاربر جاری
         *
         * دسترسی سفارشات بر اساس کاربر ثبت کننده سفارش است
         */

        $currentUserId = $_SESSION['user_id'] ?? 0;

        $userBranches = fetch_all(
            "
    SELECT branch_id
    FROM user_branches
    WHERE user_id = ?
    ",
            [$currentUserId]
        );

        $allowedBranchIds = array_map(
            'intval',
            array_column($userBranches ?: [], 'branch_id')
        );



        /**
         * 4) ساخت بازه تاریخ
         */

        $startTime = null;
        $endTime   = null;


        if ($dateFilter !== '') {


            $timezone = new DateTimeZone('Asia/Tehran');


            $now = new DateTime(
                'now',
                $timezone
            );


            switch ($dateFilter) {


                case 'today':

                    $start = new DateTime(
                        'today',
                        $timezone
                    );


                    $end = clone $start;

                    $end->setTime(
                        23,
                        59,
                        59
                    );

                    break;



                case 'last_week':

                    $start = clone $now;

                    $start->modify('-7 days');

                    $start->setTime(
                        0,
                        0,
                        0
                    );


                    $end = clone $now;

                    break;



                case 'last_month':

                    $start = clone $now;

                    $start->modify('-1 month');

                    $start->setTime(
                        0,
                        0,
                        0
                    );


                    $end = clone $now;

                    break;



                default:

                    $start = null;
                    $end   = null;

                    break;
            }



            if ($start && $end) {

                $startTime = $start->format(
                    'Y-m-d H:i:s'
                );


                $endTime = $end->format(
                    'Y-m-d H:i:s'
                );
            }
        }



        /**
         * 5) SQL پایه سفارشات
         *
         * نکته مهم:
         * دسترسی سفارش از created_by کنترل می‌شود
         */

        $baseSql = "

FROM orders_tb

LEFT JOIN customers_tb
    ON customers_tb.id = orders_tb.customer_id

LEFT JOIN branches AS customer_branch
    ON customer_branch.id = customers_tb.customer_branch_id

LEFT JOIN contracts
    ON contracts.id = customers_tb.contract_id

LEFT JOIN products
    ON products.id = orders_tb.product_ids

LEFT JOIN categories
    ON categories.id = orders_tb.category_id

LEFT JOIN order_statuses
    ON order_statuses.id = orders_tb.order_status_id

WHERE orders_tb.deleted_at IS NULL

";


        /**
         * 6) ساخت شرط‌ها
         */

        $where = '';
        $params = [];



        /**
         * ===============================
         * کنترل دسترسی سفارش‌ها
         *
         * بر اساس کاربر ایجاد کننده سفارش
         * ===============================
         */

        if ($branchIdFilter > 0) {

            if (in_array($branchIdFilter, $allowedBranchIds, true)) {

                $where .= "
            AND orders_tb.created_branch_id = ?
        ";

                $params[] = $branchIdFilter;
            } else {

                $where .= "
            AND 1 = 0
        ";
            }
        } else {

            if (!empty($allowedBranchIds)) {

                $placeholders = implode(
                    ',',
                    array_fill(
                        0,
                        count($allowedBranchIds),
                        '?'
                    )
                );

                $where .= "
            AND orders_tb.created_branch_id IN ($placeholders)
        ";

                foreach ($allowedBranchIds as $branchId) {

                    $params[] = $branchId;
                }
            } else {

                $where .= "
            AND 1 = 0
        ";
            }
        }




        /**
         * ===============================
         * جستجوی نام مشتری
         * ===============================
         */

        if ($customerName !== '') {


            $where .= "
        AND customers_tb.customer_name LIKE ?
    ";


            $params[] = '%' . $customerName . '%';
        }




        /**
         * ===============================
         * شماره مشتری
         * ===============================
         */

        if ($customerPhone !== '') {


            $where .= "
        AND customers_tb.customer_phone_number LIKE ?
    ";


            $params[] = '%' . $customerPhone . '%';
        }




        /**
         * ===============================
         * گروه سنی
         * ===============================
         */

        if ($ageGroup !== '') {


            $where .= "
        AND customers_tb.age_group = ?
    ";


            $params[] = $ageGroup;
        }




        /**
         * ===============================
         * فیلتر شعبه مشتری
         *
         * فقط فیلتر نمایشی جدول
         * نه سطح دسترسی
         * ===============================
         */

        if ($customerBranchId > 0) {

            $where .= "
        AND customers_tb.customer_branch_id = ?
    ";

            $params[] = $customerBranchId;
        }




        /**
         * ===============================
         * سازمان
         * ===============================
         */

        if ($organizationId > 0) {


            $where .= "
        AND customers_tb.contract_id = ?
    ";


            $params[] = $organizationId;
        }




        /**
         * ===============================
         * دسته محصول
         * ===============================
         */

        if ($categoryId > 0) {


            $where .= "
        AND categories.id = ?
    ";


            $params[] = $categoryId;
        }




        /**
         * ===============================
         * محصول
         * ===============================
         */

        if ($productId > 0) {

            $where .= "
    AND orders_tb.product_ids LIKE ?
    ";

            $params[] = "%|{$productId}|%";
        }




        /**
         * ===============================
         * وضعیت سفارش
         * ===============================
         */

        if ($orderStatusId > 0) {


            $where .= "
        AND order_statuses.id = ?
    ";


            $params[] = $orderStatusId;
        }




        /**
         * ===============================
         * فیلتر تاریخ آماده
         *
         * today
         * last_week
         * last_month
         * ===============================
         */

        if (
            $startTime !== null &&
            $endTime !== null
        ) {


            $where .= "
        AND orders_tb.created_at >= ?
        AND orders_tb.created_at <= ?
    ";


            $params[] = $startTime;
            $params[] = $endTime;
        }





        /**
         * ===============================
         * تاریخ شروع شمسی
         * ===============================
         */

        if ($startDate !== '') {


            $parts = explode(
                '/',
                $startDate
            );


            if (count($parts) === 3) {


                $gregorian = jalali_to_gregorian(
                    (int)$parts[0],
                    (int)$parts[1],
                    (int)$parts[2],
                    '-'
                );


                $where .= "
            AND orders_tb.created_at >= ?
        ";


                $params[] =
                    $gregorian . ' 00:00:00';
            }
        }





        /**
         * ===============================
         * تاریخ پایان شمسی
         * ===============================
         */

        if ($endDate !== '') {


            $parts = explode(
                '/',
                $endDate
            );


            if (count($parts) === 3) {


                $gregorian = jalali_to_gregorian(
                    (int)$parts[0],
                    (int)$parts[1],
                    (int)$parts[2],
                    '-'
                );


                $where .= "
            AND orders_tb.created_at <= ?
        ";


                $params[] =
                    $gregorian . ' 23:59:59';
            }
        }

        /**
         * 7) گرفتن تعداد کل سفارش‌ها
         */

        $countSql = "

SELECT COUNT(*) AS total

" . $baseSql . $where;



        $countResult = fetch_one(
            $countSql,
            $params
        );



        $totalRows = (int)(
            $countResult['total'] ?? 0
        );



        $totalPages = (int)ceil(
            $totalRows / $limit
        );




        /**
         * 8) دریافت لیست سفارش‌ها
         */

        $dataSql = "

SELECT

    orders_tb.*,

    customers_tb.customer_name             AS customer_name,
    customers_tb.customer_phone_number     AS customer_phone,
    customers_tb.gender                    AS customer_gender,
    customers_tb.age_group                 AS customer_age_group,
    customers_tb.created_at                AS customer_created_at,

    customer_branch.branch_name            AS customer_branch_name,

    contracts.organization_name AS organization_name,

    products.product_name                  AS product_name,
    products.product_description           AS product_description,

    categories.category_name               AS category_name,

    order_statuses.status_name             AS order_status_name

"
            . $baseSql .
            $where . "

ORDER BY orders_tb.created_at DESC

LIMIT ? OFFSET ?

";



        $dataParams = $params;


        $dataParams[] = $limit;

        $dataParams[] = $offset;



        $orders = fetch_all(
            $dataSql,
            $dataParams
        );



        if ($orders === false) {

            $orders = [];
        }





        /**
         * 9) تبدیل تاریخ میلادی به شمسی
         */

        if (!empty($orders)) {


            foreach ($orders as $key => $order) {


                if (
                    !empty($order['created_at'])
                ) {


                    $timestamp = strtotime(
                        $order['created_at']
                    );


                    if ($timestamp !== false) {


                        $orders[$key]['created_at_sh'] =

                            jdate(
                                'Y/m/d H:i:s',
                                $timestamp
                            );
                    } else {


                        $orders[$key]['created_at_sh'] =
                            'تاریخ نامعتبر';
                    }
                } else {


                    $orders[$key]['created_at_sh'] =
                        'تاریخ موجود نیست';
                }
            }
        }





        /**
         * 10) پاسخ نهایی
         */

        json_response([

            'success' => true,


            'orders' => $orders,


            'total_rows' => $totalRows,


            'total_pages' => $totalPages,


            'current_page' => (int)(
                ($offset / $limit) + 1
            )

        ]);
    }
    private function get_deleted_order_list(): void
    {
        /**
         * 1) دریافت ورودی‌های فیلتر
         */

        $customerName        = $this->postString('customer_name');
        $customerPhone       = $this->postString('customer_phone_number');
        $ageGroup            = $this->postString('age_group');

        $organizationId      = $this->postInt('organizationId');
        $categoryId           = $this->postInt('categoryId');
        $productId            = $this->postInt('productId');
        $orderStatusId        = $this->postInt('order_status_id');

        $customerBranchId     = $this->postInt('customer_branch_id');
        $branchIdFilter       = $this->postInt('branch_id');

        $dateFilter           = $this->postString('date_filter');
        $startDate            = $this->postString('start_date');
        $endDate              = $this->postString('end_date');


        /**
         * 2) صفحه‌بندی
         */

        $limit  = max(1, $this->postInt('limit') ?: 20);
        $offset = max(0, $this->postInt('offset'));


        /**
         * 3) دریافت شعب مجاز کاربر جاری
         *
         * دسترسی سفارشات بر اساس کاربر ثبت کننده سفارش است
         */

        $currentUserId = $_SESSION['user_id'] ?? 0;

        $userBranches = fetch_all(
            "
    SELECT branch_id
    FROM user_branches
    WHERE user_id = ?
    ",
            [$currentUserId]
        );

        $allowedBranchIds = array_map(
            'intval',
            array_column($userBranches ?: [], 'branch_id')
        );



        /**
         * 4) ساخت بازه تاریخ
         */

        $startTime = null;
        $endTime   = null;


        if ($dateFilter !== '') {


            $timezone = new DateTimeZone('Asia/Tehran');


            $now = new DateTime(
                'now',
                $timezone
            );


            switch ($dateFilter) {


                case 'today':

                    $start = new DateTime(
                        'today',
                        $timezone
                    );


                    $end = clone $start;

                    $end->setTime(
                        23,
                        59,
                        59
                    );

                    break;



                case 'last_week':

                    $start = clone $now;

                    $start->modify('-7 days');

                    $start->setTime(
                        0,
                        0,
                        0
                    );


                    $end = clone $now;

                    break;



                case 'last_month':

                    $start = clone $now;

                    $start->modify('-1 month');

                    $start->setTime(
                        0,
                        0,
                        0
                    );


                    $end = clone $now;

                    break;



                default:

                    $start = null;
                    $end   = null;

                    break;
            }



            if ($start && $end) {

                $startTime = $start->format(
                    'Y-m-d H:i:s'
                );


                $endTime = $end->format(
                    'Y-m-d H:i:s'
                );
            }
        }



        /**
         * 5) SQL پایه سفارشات
         *
         * نکته مهم:
         * دسترسی سفارش از created_by کنترل می‌شود
         */

        $baseSql = "

FROM orders_tb

LEFT JOIN customers_tb
    ON customers_tb.id = orders_tb.customer_id

LEFT JOIN branches AS customer_branch
    ON customer_branch.id = customers_tb.customer_branch_id

LEFT JOIN contracts
    ON contracts.id = customers_tb.contract_id

LEFT JOIN products
    ON products.id = orders_tb.product_ids

LEFT JOIN categories
    ON categories.id = orders_tb.category_id

LEFT JOIN order_statuses
    ON order_statuses.id = orders_tb.order_status_id

WHERE orders_tb.deleted_at IS NOT NULL

";


        /**
         * 6) ساخت شرط‌ها
         */

        $where = '';
        $params = [];



        /**
         * ===============================
         * کنترل دسترسی سفارش‌ها
         *
         * بر اساس کاربر ایجاد کننده سفارش
         * ===============================
         */

        if ($branchIdFilter > 0) {

            if (in_array($branchIdFilter, $allowedBranchIds, true)) {

                $where .= "
            AND orders_tb.created_branch_id = ?
        ";

                $params[] = $branchIdFilter;
            } else {

                $where .= "
            AND 1 = 0
        ";
            }
        } else {

            if (!empty($allowedBranchIds)) {

                $placeholders = implode(
                    ',',
                    array_fill(
                        0,
                        count($allowedBranchIds),
                        '?'
                    )
                );

                $where .= "
            AND orders_tb.created_branch_id IN ($placeholders)
        ";

                foreach ($allowedBranchIds as $branchId) {

                    $params[] = $branchId;
                }
            } else {

                $where .= "
            AND 1 = 0
        ";
            }
        }




        /**
         * ===============================
         * جستجوی نام مشتری
         * ===============================
         */

        if ($customerName !== '') {


            $where .= "
        AND customers_tb.customer_name LIKE ?
    ";


            $params[] = '%' . $customerName . '%';
        }




        /**
         * ===============================
         * شماره مشتری
         * ===============================
         */

        if ($customerPhone !== '') {


            $where .= "
        AND customers_tb.customer_phone_number LIKE ?
    ";


            $params[] = '%' . $customerPhone . '%';
        }




        /**
         * ===============================
         * گروه سنی
         * ===============================
         */

        if ($ageGroup !== '') {


            $where .= "
        AND customers_tb.age_group = ?
    ";


            $params[] = $ageGroup;
        }




        /**
         * ===============================
         * فیلتر شعبه مشتری
         *
         * فقط فیلتر نمایشی جدول
         * نه سطح دسترسی
         * ===============================
         */

        if ($customerBranchId > 0) {

            $where .= "
        AND customers_tb.customer_branch_id = ?
    ";

            $params[] = $customerBranchId;
        }




        /**
         * ===============================
         * سازمان
         * ===============================
         */

        if ($organizationId > 0) {


            $where .= "
        AND customers_tb.contract_id = ?
    ";


            $params[] = $organizationId;
        }




        /**
         * ===============================
         * دسته محصول
         * ===============================
         */

        if ($categoryId > 0) {


            $where .= "
        AND categories.id = ?
    ";


            $params[] = $categoryId;
        }




        /**
         * ===============================
         * محصول
         * ===============================
         */
        if ($productId > 0) {

            $where .= "
    AND orders_tb.product_ids LIKE ?
    ";

            $params[] = "%|{$productId}|%";
        }




        /**
         * ===============================
         * وضعیت سفارش
         * ===============================
         */

        if ($orderStatusId > 0) {


            $where .= "
        AND order_statuses.id = ?
    ";


            $params[] = $orderStatusId;
        }




        /**
         * ===============================
         * فیلتر تاریخ آماده
         *
         * today
         * last_week
         * last_month
         * ===============================
         */

        if (
            $startTime !== null &&
            $endTime !== null
        ) {


            $where .= "
        AND orders_tb.created_at >= ?
        AND orders_tb.created_at <= ?
    ";


            $params[] = $startTime;
            $params[] = $endTime;
        }





        /**
         * ===============================
         * تاریخ شروع شمسی
         * ===============================
         */

        if ($startDate !== '') {


            $parts = explode(
                '/',
                $startDate
            );


            if (count($parts) === 3) {


                $gregorian = jalali_to_gregorian(
                    (int)$parts[0],
                    (int)$parts[1],
                    (int)$parts[2],
                    '-'
                );


                $where .= "
            AND orders_tb.created_at >= ?
        ";


                $params[] =
                    $gregorian . ' 00:00:00';
            }
        }





        /**
         * ===============================
         * تاریخ پایان شمسی
         * ===============================
         */

        if ($endDate !== '') {


            $parts = explode(
                '/',
                $endDate
            );


            if (count($parts) === 3) {


                $gregorian = jalali_to_gregorian(
                    (int)$parts[0],
                    (int)$parts[1],
                    (int)$parts[2],
                    '-'
                );


                $where .= "
            AND orders_tb.created_at <= ?
        ";


                $params[] =
                    $gregorian . ' 23:59:59';
            }
        }

        /**
         * 7) گرفتن تعداد کل سفارش‌ها
         */

        $countSql = "

SELECT COUNT(*) AS total

" . $baseSql . $where;



        $countResult = fetch_one(
            $countSql,
            $params
        );



        $totalRows = (int)(
            $countResult['total'] ?? 0
        );



        $totalPages = (int)ceil(
            $totalRows / $limit
        );




        /**
         * 8) دریافت لیست سفارش‌ها
         */

        $dataSql = "

SELECT

    orders_tb.*,

    customers_tb.customer_name             AS customer_name,
    customers_tb.customer_phone_number     AS customer_phone,
    customers_tb.gender                    AS customer_gender,
    customers_tb.age_group                 AS customer_age_group,
    customers_tb.created_at                AS customer_created_at,

    customer_branch.branch_name            AS customer_branch_name,

    contracts.organization_name AS organization_name,

    products.product_name                  AS product_name,
    products.product_description           AS product_description,

    categories.category_name               AS category_name,

    order_statuses.status_name             AS order_status_name

"
            . $baseSql .
            $where . "

ORDER BY orders_tb.created_at DESC

LIMIT ? OFFSET ?

";



        $dataParams = $params;


        $dataParams[] = $limit;

        $dataParams[] = $offset;



        $orders = fetch_all(
            $dataSql,
            $dataParams
        );



        if ($orders === false) {

            $orders = [];
        }





        /**
         * 9) تبدیل تاریخ میلادی به شمسی
         */

        if (!empty($orders)) {


            foreach ($orders as $key => $order) {


                if (
                    !empty($order['created_at'])
                ) {


                    $timestamp = strtotime(
                        $order['created_at']
                    );


                    if ($timestamp !== false) {


                        $orders[$key]['created_at_sh'] =

                            jdate(
                                'Y/m/d H:i:s',
                                $timestamp
                            );
                    } else {


                        $orders[$key]['created_at_sh'] =
                            'تاریخ نامعتبر';
                    }
                } else {


                    $orders[$key]['created_at_sh'] =
                        'تاریخ موجود نیست';
                }
            }
        }





        /**
         * 10) پاسخ نهایی
         */

        json_response([

            'success' => true,


            'orders' => $orders,


            'total_rows' => $totalRows,


            'total_pages' => $totalPages,


            'current_page' => (int)(
                ($offset / $limit) + 1
            )

        ]);
    }

    //     private function get_deleted_order_list(): void
    //     {
    //         /**
    //          * 1) دریافت ورودی‌های فیلتر
    //          */
    //         $customerName        = $this->postString('customer_name');
    //         $customerPhone       = $this->postString('customer_phone_number');
    //         $ageGroup            = $this->postString('age_group');

    //         $organizationId      = $this->postInt('organizationId');
    //         $categoryId           = $this->postInt('categoryId');
    //         $productId            = $this->postInt('productId');
    //         $orderStatusId        = $this->postInt('order_status_id');

    //         $customerBranchId     = $this->postInt('customer_branch_id');
    //         $branchIdFilter       = $this->postInt('branch_id');

    //         $dateFilter           = $this->postString('date_filter');
    //         $startDate            = $this->postString('start_date');
    //         $endDate              = $this->postString('end_date');


    //         /**
    //          * 2) صفحه‌بندی
    //          */
    //         $limit  = max(1, $this->postInt('limit') ?: 20);
    //         $offset = max(0, $this->postInt('offset'));

    //         /**
    //          * 3) دریافت کاربر جاری و شعب مجاز
    //          */
    //         $currentUserId = $_SESSION['user_id'] ?? 0;

    //         $userBranches = fetch_all(
    //             "SELECT branch_id 
    //      FROM user_branches 
    //      WHERE user_id = ?",
    //             [$currentUserId]
    //         );

    //         $allowedBranchIds = array_map(
    //             'intval',
    //             array_column($userBranches ?: [], 'branch_id')
    //         );

    //         /**
    //          * 4) ساخت بازه تاریخ آماده
    //          * today
    //          * last_week
    //          * last_month
    //          */
    //         $startTime = null;
    //         $endTime   = null;

    //         if ($dateFilter !== '') {

    //             $timezone = new DateTimeZone('Asia/Tehran');

    //             $now = new DateTime('now', $timezone);

    //             switch ($dateFilter) {

    //                 case 'today':

    //                     $start = new DateTime('today', $timezone);

    //                     $end = clone $start;
    //                     $end->setTime(23, 59, 59);

    //                     break;


    //                 case 'last_week':

    //                     $start = clone $now;
    //                     $start->modify('-7 days');
    //                     $start->setTime(0, 0, 0);

    //                     $end = clone $now;

    //                     break;


    //                 case 'last_month':

    //                     $start = clone $now;
    //                     $start->modify('-1 month');
    //                     $start->setTime(0, 0, 0);

    //                     $end = clone $now;

    //                     break;


    //                 default:

    //                     $start = null;
    //                     $end   = null;

    //                     break;
    //             }


    //             if ($start && $end) {

    //                 $startTime = $start->format('Y-m-d H:i:s');
    //                 $endTime   = $end->format('Y-m-d H:i:s');
    //             }
    //         }




    //         /**
    //          * 6) ساخت کوئری پایه سفارشات
    //          */
    //         $baseSql = "
    // FROM orders_tb

    // LEFT JOIN customers_tb
    //     ON customers_tb.id = orders_tb.customer_id

    // LEFT JOIN contracts
    //     ON customers_tb.contract_id = contracts.id

    // LEFT JOIN products
    //     ON products.id = orders_tb.product_id

    // LEFT JOIN categories
    //     ON categories.id = orders_tb.category_id

    // LEFT JOIN order_statuses
    //     ON order_statuses.id = orders_tb.order_status_id

    // LEFT JOIN branches AS customer_branch
    //     ON customer_branch.id = customers_tb.customer_branch_id


    // LEFT JOIN users
    //     ON users.id = orders_tb.created_by


    // LEFT JOIN branches AS creator_branch
    //     ON creator_branch.id = users.user_branch_id

    // WHERE orders_tb.deleted_at IS NOT NULL
    // ";

    //         $where = '';
    //         $params = [];

    //         // ===============================
    //         // محدودیت اصلی شعب مجاز کاربر
    //         // ===============================

    //         if ($branchIdFilter > 0) {

    //             if (in_array($branchIdFilter, $allowedBranchIds, true)) {

    //                 $where .= "
    //             AND users.user_branch_id = ?
    //         ";

    //                 $params[] = $branchIdFilter;
    //             } else {

    //                 $where .= " AND 1 = 0 ";
    //             }
    //         } else {


    //             if (!empty($allowedBranchIds)) {

    //                 $placeholders = implode(
    //                     ',',
    //                     array_fill(
    //                         0,
    //                         count($allowedBranchIds),
    //                         '?'
    //                     )
    //                 );


    //                 $where .= "
    // AND users.user_branch_id IN ($placeholders)
    // ";


    //                 foreach ($allowedBranchIds as $branchId) {

    //                     $params[] = $branchId;
    //                 }
    //             } else {

    //                 $where .= " AND 1 = 0 ";
    //             }
    //         }
    //         if ($customerName !== '') {

    //             $where .= " AND customers_tb.customer_name LIKE ? ";
    //             $params[] = '%' . $customerName . '%';
    //         }


    //         if ($customerPhone !== '') {

    //             $where .= " AND customers_tb.customer_phone_number LIKE ? ";
    //             $params[] = '%' . $customerPhone . '%';
    //         }


    //         if ($ageGroup !== '') {

    //             $where .= " AND customers_tb.age_group = ? ";
    //             $params[] = $ageGroup;
    //         }


    //         // ===============================
    //         // فیلتر شعبه داخل جدول
    //         // (هدر جدول)
    //         // ===============================
    //         if ($customerBranchId > 0) {

    //             if (in_array($customerBranchId, $allowedBranchIds)) {

    //                 $where .= " AND users.user_branch_id = ? ";
    //                 $params[] = $customerBranchId;
    //             } else {

    //                 $where .= " AND 1 = 0 ";
    //             }
    //         }


    //         // ===============================
    //         // فیلتر سازمان
    //         // ===============================

    //         if ($organizationId > 0) {

    //             $where .= " AND customers_tb.contract_id = ? ";
    //             $params[] = $organizationId;
    //         }


    //         // ===============================
    //         // فیلتر دسته محصول
    //         // ===============================

    //         if ($categoryId > 0) {

    //             $where .= " AND categories.id = ? ";
    //             $params[] = $categoryId;
    //         }


    //         // ===============================
    //         // فیلتر محصول
    //         // ===============================

    //         if ($productId > 0) {

    //             $where .= " AND products.id = ? ";
    //             $params[] = $productId;
    //         }


    //         // ===============================
    //         // فیلتر وضعیت سفارش
    //         // ===============================

    //         if ($orderStatusId > 0) {

    //             $where .= " AND order_statuses.id = ? ";
    //             $params[] = $orderStatusId;
    //         }


    //         // ===============================
    //         // فیلتر تاریخ آماده
    //         // today
    //         // last_week
    //         // last_month
    //         // ===============================

    //         if (
    //             $dateFilter !== '' &&
    //             $startTime !== null &&
    //             $endTime !== null
    //         ) {

    //             $where .= "
    //         AND orders_tb.created_at >= ?
    //         AND orders_tb.created_at <= ?
    //     ";

    //             $params[] = $startTime;
    //             $params[] = $endTime;
    //         }


    //         // ===============================
    //         // فیلتر بازه تاریخ دستی شمسی
    //         // ===============================

    //         if ($startDate !== '') {

    //             $parts = explode('/', $startDate);

    //             if (count($parts) === 3) {

    //                 $gregorian = jalali_to_gregorian(
    //                     (int)$parts[0],
    //                     (int)$parts[1],
    //                     (int)$parts[2],
    //                     '-'
    //                 );

    //                 $where .= " AND orders_tb.created_at >= ? ";
    //                 $params[] = $gregorian . ' 00:00:00';
    //             }
    //         }


    //         if ($endDate !== '') {

    //             $parts = explode('/', $endDate);

    //             if (count($parts) === 3) {

    //                 $gregorian = jalali_to_gregorian(
    //                     (int)$parts[0],
    //                     (int)$parts[1],
    //                     (int)$parts[2],
    //                     '-'
    //                 );

    //                 $where .= " AND orders_tb.created_at <= ? ";
    //                 $params[] = $gregorian . ' 23:59:59';
    //             }
    //         }


    //         /**
    //          * 8) گرفتن تعداد کل رکوردها
    //          *
    //          * SELECT COUNT(*)
    //          */

    //         $countSql = "
    //     SELECT COUNT(*) AS total
    //     " . $baseSql . $where;


    //         $countResult = fetch_one(
    //             $countSql,
    //             $params
    //         );


    //         $totalRows = (int)($countResult['total'] ?? 0);


    //         $totalPages = (int)ceil(
    //             $totalRows / $limit
    //         );


    //         /**
    //          * 9) گرفتن لیست سفارشات
    //          *
    //          * SELECT orders_tb.*
    //          *
    //          * LIMIT OFFSET
    //          */


    //         //         $dataSql = "
    //         //     SELECT
    //         //         orders_tb.*,

    //         //         customers_tb.customer_name AS customer_name,
    //         //         customers_tb.customer_phone_number AS customer_phone,
    //         //         customers_tb.gender AS customer_gender,
    //         //         customers_tb.age_group AS customer_age_group,
    //         //         customers_tb.created_at AS customer_created_at,

    //         //         branches.branch_name AS customer_branch_name,

    //         //         contracts.organization_name AS organization_name,

    //         //         products.product_name AS product_name,
    //         //         products.product_description AS product_description,

    //         //         categories.category_name AS category_name,

    //         //         order_statuses.status_name AS order_status_name

    //         //     " . $baseSql . $where . "

    //         //     ORDER BY orders_tb.created_at DESC

    //         //     LIMIT ? OFFSET ?
    //         // ";
    //         $dataSql = "
    // SELECT

    // orders_tb.*,

    // customers_tb.customer_name AS customer_name,
    // customers_tb.customer_phone_number AS customer_phone,

    //         customers_tb.gender AS customer_gender,
    //         customers_tb.age_group AS customer_age_group,
    //         customers_tb.created_at AS customer_created_at,
    // customer_branch.branch_name AS customer_branch_name,


    // users.full_name AS creator_name,

    // users.username AS creator_username,

    // creator_branch.branch_name AS creator_branch_name,
    // contracts.organization_name AS organization_name,

    // products.product_name AS product_name,

    // categories.category_name AS category_name,

    // order_statuses.status_name AS order_status_name

    // " . $baseSql . $where . "

    // ORDER BY orders_tb.created_at DESC

    // LIMIT ? OFFSET ?
    // ";


    //         $dataParams = $params;

    //         $dataParams[] = $limit;
    //         $dataParams[] = $offset;


    //         $orders = fetch_all(
    //             $dataSql,
    //             $dataParams
    //         );


    //         if ($orders === false) {
    //             $orders = [];
    //         }


    //         /**
    //          * 10) تبدیل تاریخ میلادی به شمسی
    //          */

    //         if (!empty($orders)) {

    //             foreach ($orders as $key => $order) {

    //                 if (
    //                     isset($order['created_at']) &&
    //                     !empty($order['created_at'])
    //                 ) {

    //                     $timestamp = strtotime($order['created_at']);

    //                     if ($timestamp !== false) {

    //                         $orders[$key]['created_at_sh'] =
    //                             jdate(
    //                                 'Y/m/d H:i:s',
    //                                 $timestamp
    //                             );
    //                     } else {

    //                         $orders[$key]['created_at_sh'] =
    //                             'تاریخ نامعتبر';
    //                     }
    //                 } else {

    //                     $orders[$key]['created_at_sh'] =
    //                         'تاریخ موجود نیست';
    //                 }
    //             }
    //         }


    //         /**
    //          * 11) ارسال پاسخ JSON
    //          */

    //         json_response([
    //             'success' => true,

    //             'orders' => $orders,

    //             'total_rows' => $totalRows,

    //             'total_pages' => $totalPages,

    //             'current_page' => (int)(($offset / $limit) + 1)
    //         ]);
    //     }

    //     private function get_deleted_order_list(): void
    //     {
    //         /**
    //          * 1) دریافت ورودی‌های فیلتر
    //          */

    //         $customerName        = $this->postString('customer_name');
    //         $customerPhone       = $this->postString('customer_phone_number');
    //         $ageGroup            = $this->postString('age_group');

    //         $organizationId      = $this->postInt('organizationId');
    //         $categoryId           = $this->postInt('categoryId');
    //         $productId            = $this->postInt('productId');
    //         $orderStatusId        = $this->postInt('order_status_id');

    //         $customerBranchId     = $this->postInt('customer_branch_id');

    //         $dateFilter           = $this->postString('date_filter');
    //         $startDate            = $this->postString('start_date');
    //         $endDate              = $this->postString('end_date');


    //         /**
    //          * 2) صفحه‌بندی
    //          */

    //         $limit  = max(1, $this->postInt('limit') ?: 20);
    //         $offset = max(0, $this->postInt('offset'));


    //         /**
    //          * 3) دریافت کاربر جاری و شعب مجاز
    //          */

    //         $currentUserId = $_SESSION['user_id'] ?? 0;


    //         $userBranches = fetch_all(
    //             "
    //         SELECT branch_id
    //         FROM user_branches
    //         WHERE user_id = ?
    //         ",
    //             [$currentUserId]
    //         );


    //         $allowedBranchIds = array_map(
    //             'intval',
    //             array_column($userBranches ?: [], 'branch_id')
    //         );


    //         /**
    //          * 4) ساخت بازه تاریخ آماده
    //          */

    //         $startTime = null;
    //         $endTime   = null;


    //         if ($dateFilter !== '') {

    //             $timezone = new DateTimeZone('Asia/Tehran');

    //             $now = new DateTime('now', $timezone);


    //             switch ($dateFilter) {

    //                 case 'today':

    //                     $start = new DateTime('today', $timezone);

    //                     $end = clone $start;
    //                     $end->setTime(23, 59, 59);

    //                     break;


    //                 case 'last_week':

    //                     $start = clone $now;
    //                     $start->modify('-7 days');
    //                     $start->setTime(0, 0, 0);

    //                     $end = clone $now;

    //                     break;


    //                 case 'last_month':

    //                     $start = clone $now;
    //                     $start->modify('-1 month');
    //                     $start->setTime(0, 0, 0);

    //                     $end = clone $now;

    //                     break;


    //                 default:

    //                     $start = null;
    //                     $end = null;
    //             }


    //             if ($start && $end) {

    //                 $startTime = $start->format('Y-m-d H:i:s');
    //                 $endTime   = $end->format('Y-m-d H:i:s');
    //             }
    //         }



    //         /**
    //          * 5) ساخت کوئری پایه سفارشات حذف شده
    //          */


    //         $baseSql = "

    //         FROM orders_tb

    //         LEFT JOIN customers_tb
    //             ON customers_tb.id = orders_tb.customer_id

    //         LEFT JOIN contracts
    //             ON customers_tb.contract_id = contracts.id

    //         LEFT JOIN products
    //             ON products.id = orders_tb.product_id

    //         LEFT JOIN categories
    //             ON categories.id = products.category_id

    //         LEFT JOIN order_statuses
    //             ON order_statuses.id = orders_tb.order_status_id

    //         LEFT JOIN branches
    //             ON customers_tb.customer_branch_id = branches.id

    //         WHERE orders_tb.deleted_at IS NOT NULL

    //     ";



    //         /**
    //          * 6) ساخت شرط‌های WHERE
    //          */


    //         $where = '';
    //         $params = [];



    //         /**
    //          * محدودیت شعب مجاز کاربر
    //          */


    //         if (!empty($allowedBranchIds)) {


    //             $placeholders = implode(
    //                 ',',
    //                 array_fill(0, count($allowedBranchIds), '?')
    //             );


    //             $where .= "
    //             AND customers_tb.customer_branch_id
    //             IN ($placeholders)
    //         ";


    //             foreach ($allowedBranchIds as $branchId) {

    //                 $params[] = $branchId;
    //             }
    //         } else {

    //             $where .= " AND 1 = 0 ";
    //         }



    //         /**
    //          * فیلتر مشتری
    //          */


    //         if ($customerName !== '') {

    //             $where .= "
    //             AND customers_tb.customer_name LIKE ?
    //         ";

    //             $params[] = "%{$customerName}%";
    //         }



    //         if ($customerPhone !== '') {

    //             $where .= "
    //             AND customers_tb.customer_phone_number LIKE ?
    //         ";

    //             $params[] = "%{$customerPhone}%";
    //         }



    //         if ($ageGroup !== '') {

    //             $where .= "
    //             AND customers_tb.age_group = ?
    //         ";

    //             $params[] = $ageGroup;
    //         }



    //         /**
    //          * فیلتر شعبه
    //          */


    //         if ($customerBranchId > 0) {


    //             if (in_array($customerBranchId, $allowedBranchIds)) {


    //                 $where .= "
    //                 AND customers_tb.customer_branch_id = ?
    //             ";

    //                 $params[] = $customerBranchId;
    //             } else {


    //                 $where .= " AND 1 = 0 ";
    //             }
    //         }



    //         /**
    //          * سازمان
    //          */


    //         if ($organizationId > 0) {

    //             $where .= "
    //             AND customers_tb.contract_id = ?
    //         ";

    //             $params[] = $organizationId;
    //         }



    //         /**
    //          * دسته
    //          */


    //         if ($categoryId > 0) {

    //             $where .= "
    //             AND categories.id = ?
    //         ";

    //             $params[] = $categoryId;
    //         }



    //         /**
    //          * محصول
    //          */


    //         if ($productId > 0) {

    //             $where .= "
    //             AND products.id = ?
    //         ";

    //             $params[] = $productId;
    //         }



    //         /**
    //          * وضعیت سفارش
    //          */


    //         if ($orderStatusId > 0) {

    //             $where .= "
    //             AND order_statuses.id = ?
    //         ";

    //             $params[] = $orderStatusId;
    //         }



    //         /**
    //          * تاریخ آماده
    //          */


    //         if ($startTime && $endTime) {


    //             $where .= "
    //             AND orders_tb.created_at BETWEEN ? AND ?
    //         ";


    //             $params[] = $startTime;
    //             $params[] = $endTime;
    //         }



    //         /**
    //          * تاریخ دستی شمسی
    //          */


    //         if ($startDate !== '') {


    //             $parts = explode('/', $startDate);


    //             if (count($parts) === 3) {


    //                 $gregorian = jalali_to_gregorian(
    //                     $parts[0],
    //                     $parts[1],
    //                     $parts[2],
    //                     '-'
    //                 );


    //                 $where .= "
    //                 AND orders_tb.created_at >= ?
    //             ";


    //                 $params[] = $gregorian . ' 00:00:00';
    //             }
    //         }



    //         if ($endDate !== '') {


    //             $parts = explode('/', $endDate);


    //             if (count($parts) === 3) {


    //                 $gregorian = jalali_to_gregorian(
    //                     $parts[0],
    //                     $parts[1],
    //                     $parts[2],
    //                     '-'
    //                 );


    //                 $where .= "
    //                 AND orders_tb.created_at <= ?
    //             ";


    //                 $params[] = $gregorian . ' 23:59:59';
    //             }
    //         }



    //         /**
    //          * 7) تعداد کل رکوردها
    //          */


    //         $countSql = "

    //         SELECT COUNT(*) AS total

    //         $baseSql

    //         $where

    //     ";


    //         $countRow = fetch_one(
    //             $countSql,
    //             $params
    //         );


    //         $totalRows = (int)($countRow['total'] ?? 0);



    //         /**
    //          * 8) دریافت سفارشات حذف شده
    //          */


    //         $dataSql = "

    //         SELECT

    //             orders_tb.*,

    //             customers_tb.customer_name AS customer_name,
    //             customers_tb.gender AS customer_gender,
    // customers_tb.age_group AS customer_age_group,
    //             customers_tb.customer_phone_number AS customer_phone,

    //             branches.branch_name AS customer_branch_name,

    //             contracts.organization_name AS organization_name,

    //             products.product_name AS product_name,

    //             categories.category_name AS category_name,

    //             order_statuses.status_name AS order_status_name


    //         $baseSql

    //         $where


    //         ORDER BY orders_tb.created_at DESC


    //         LIMIT ? OFFSET ?

    //     ";



    //         $dataParams = $params;

    //         $dataParams[] = $limit;
    //         $dataParams[] = $offset;



    //         $orders = fetch_all(
    //             $dataSql,
    //             $dataParams
    //         );


    //         if ($orders === false) {

    //             $orders = [];
    //         }



    //         /**
    //          * 9) تبدیل تاریخ
    //          */


    //         foreach ($orders as $key => $order) {


    //             if (!empty($order['created_at'])) {


    //                 $timestamp = strtotime(
    //                     $order['created_at']
    //                 );


    //                 $orders[$key]['created_at_sh'] =
    //                     $timestamp
    //                     ?
    //                     jdate('Y/m/d H:i:s', $timestamp)
    //                     :
    //                     'تاریخ نامعتبر';
    //             } else {


    //                 $orders[$key]['created_at_sh'] =
    //                     'تاریخ موجود نیست';
    //             }
    //         }



    //         /**
    //          * 10) ارسال پاسخ
    //          */


    //         json_response([

    //             'success' => true,

    //             'orders' => $orders,

    //             'total_rows' => $totalRows,

    //             'total_pages' => (int)ceil($totalRows / $limit),

    //             'current_page' => (int)(($offset / $limit) + 1)

    //         ]);
    //     }
    private function add_order(): void
    {
        /**
         * 1) دریافت ورودی‌ها
         */
        $customerId = $this->postInt('customer_id');

        if ($customerId === 0) {
            $customerId = $this->postInt('order_customer_id');
        }
        $product_ids        = $this->postString('product_ids');
        $product_search_text  = $this->postString('product_search_text');
        $categoryId       = $this->postInt('categoryId');
        $orderDescription = $this->postString('order_description');


        /**
         * 2) اعتبارسنجی ورودی‌ها
         */

        if ($customerId <= 0) {

            json_response([
                'success' => false,
                'message' => 'مشتری انتخاب نشده است'
            ], 422);

            return;
        }


        if (empty($product_search_text)) {

            json_response([
                'success' => false,
                'message' => 'محصول انتخاب نشده است'
            ], 422);

            return;
        }


        if ($categoryId <= 0) {

            json_response([
                'success' => false,
                'message' => 'گروه محصول انتخاب نشده است'
            ], 422);

            return;
        }


        /**
         * 3) ثبت سفارش
         */

        $result = $this->create_order(
            $customerId,
            $categoryId,
            $product_search_text,
            $product_ids,
            $orderDescription
        );



        /**
         * 4) ثبت موفق سفارش
         */

        if ($result) {

            LogService::create(
                'orders',
                $result['last_id'],
                'ثبت سفارش جدید',
                [
                    'customer_id' => $customerId,
                    'product_id' => $product_ids,
                    'category_id' => $categoryId,
                    'order_description' => $orderDescription
                ],
                'success'
            );


            json_response([
                'success' => true,
                'message' => 'سفارش با موفقیت ثبت شد',
                'order_id' => $result['last_id']
            ]);

            return;
        }


        /**
         * 5) خطا در ثبت سفارش
         */

        LogService::create(
            'orders',
            0,
            'خطا در ثبت سفارش',
            [
                'customer_id' => $customerId,
                'product_ids' => $product_ids,
                'category_id' => $categoryId,
                'order_description' => $orderDescription
            ],
            'fail'
        );


        json_response([
            'success' => false,
            'message' => 'خطا در ثبت سفارش'
        ], 500);
    }
    private function update_order(): void
    {
        /**
         * 1) دریافت ورودی‌ها
         */
        $orderId          = $this->postInt('order_id');
        $product_ids        = $this->postString('product_ids');
        $product_search_text  = $this->postString('product_search_text');
        $categoryId       = $this->postInt('categoryId');
        $orderDescription = $this->postString('order_description');


        /**
         * 2) اعتبارسنجی سفارش
         */
        if ($orderId <= 0) {

            json_response([
                'success' => false,
                'message' => 'شناسه سفارش نامعتبر است'
            ], 422);

            return;
        }


        /**
         * 3) آماده‌سازی اطلاعات جدید برای لاگ
         */
        $newData = [
            'product_ids' => $product_ids,
            'category_id' => $categoryId,
            'product_search_text' => $product_search_text,
            'order_description' => $orderDescription
        ];


        /**
         * 4) دریافت اطلاعات قبلی سفارش
         */
        $oldData = fetch_one(
            "
        SELECT *
        FROM orders_tb
        WHERE id = ?
        ",
            [$orderId]
        );


        if (!$oldData) {

            json_response([
                'success' => false,
                'message' => 'سفارش مورد نظر پیدا نشد'
            ], 404);

            return;
        }


        /**
         * 5) بروزرسانی سفارش
         */
        $sql = "
        UPDATE orders_tb
        SET
            product_ids = ?,
            category_id = ?,
            product_search_text= ?,
            order_description = ?
        WHERE id = ?
    ";


        $result = execute_query(
            $sql,
            [
                $product_ids,
                $categoryId,
                $product_search_text,
                $orderDescription,
                $orderId
            ]
        );


        /**
         * 6) ثبت لاگ موفقیت
         */
        if ($result) {

            LogService::update(
                'orders',
                $orderId,
                'ویرایش سفارش',
                $oldData,
                $newData,
                'success'
            );


            json_response([
                'success' => true,
                'message' => 'سفارش با موفقیت بروزرسانی شد'
            ]);

            return;
        }


        /**
         * 7) ثبت لاگ خطا
         */
        LogService::update(
            'orders',
            $orderId,
            'خطا در ویرایش سفارش',
            $oldData,
            $newData,
            'fail'
        );


        json_response([
            'success' => false,
            'message' => 'خطا در بروزرسانی سفارش'
        ], 500);
    }
    private function soft_order_delete(): void
    {
        /**
         * 1) دریافت شناسه‌ها
         *
         * پشتیبانی:
         * id      => حذف تکی
         * ids[]   => حذف گروهی
         */

        $ids = $this->postArray('ids');

        if (empty($ids)) {

            $id = $this->postInt('id');

            if ($id > 0) {
                $ids = [$id];
            }
        }


        /**
         * 2) اعتبارسنجی
         */

        if (empty($ids)) {

            json_response([
                'success' => false,
                'message' => 'شناسه سفارش ارسال نشده است'
            ], 422);

            return;
        }


        /**
         * 3) پاکسازی شناسه‌ها
         */

        $ids = array_map(
            'intval',
            $ids
        );

        $ids = array_filter(
            $ids,
            fn($id) => $id > 0
        );


        if (empty($ids)) {

            json_response([
                'success' => false,
                'message' => 'شناسه سفارش نامعتبر است'
            ], 422);

            return;
        }



        /**
         * 4) اجرای حذف نرم
         */

        $placeholders = implode(
            ',',
            array_fill(0, count($ids), '?')
        );


        $sql = "
        UPDATE orders_tb
        SET deleted_at = NOW()
        WHERE id IN ($placeholders)
    ";


        $result = execute_query(
            $sql,
            $ids
        );


        /**
         * 5) ثبت لاگ
         */

        if ($result) {


            foreach ($ids as $orderId) {

                LogService::delete(
                    'orders',
                    $orderId,
                    'حذف نرم سفارش',
                    null,
                    'success'
                );
            }


            json_response([
                'success' => true,
                'message' => count($ids) . ' سفارش با موفقیت حذف شد.',
                'ids' => array_values($ids)
            ]);

            return;
        }



        /**
         * 6) ثبت لاگ خطا
         */

        foreach ($ids as $orderId) {

            LogService::delete(
                'orders',
                $orderId,
                'خطا در حذف نرم سفارش',
                null,
                'fail'
            );
        }


        json_response([
            'success' => false,
            'message' => 'خطا در حذف سفارش'
        ], 500);
    }
    private function undo_delete_order(): void
    {
        /**
         * 1) دریافت شناسه‌ها
         *
         * پشتیبانی:
         * id      => فعال‌سازی تکی
         * ids[]   => فعال‌سازی گروهی
         */

        $ids = $this->postArray('ids');


        if (empty($ids)) {

            $id = $this->postInt('id');

            if ($id > 0) {
                $ids = [$id];
            }
        }



        /**
         * 2) اعتبارسنجی
         */

        if (empty($ids)) {

            json_response([
                'success' => false,
                'message' => 'شناسه سفارش ارسال نشده است'
            ], 422);

            return;
        }



        /**
         * 3) پاکسازی شناسه‌ها
         */

        $ids = array_map(
            'intval',
            $ids
        );


        $ids = array_filter(
            $ids,
            fn($id) => $id > 0
        );


        if (empty($ids)) {

            json_response([
                'success' => false,
                'message' => 'شناسه سفارش نامعتبر است'
            ], 422);

            return;
        }



        /**
         * 4) فعالسازی سفارش‌ها
         */

        $placeholders = implode(
            ',',
            array_fill(0, count($ids), '?')
        );


        $sql = "
        UPDATE orders_tb
        SET deleted_at = NULL
        WHERE id IN ($placeholders)
    ";


        $result = execute_query(
            $sql,
            $ids
        );



        /**
         * 5) ثبت لاگ
         */

        if ($result) {


            foreach ($ids as $orderId) {

                LogService::restore(
                    'orders',
                    $orderId,
                    'فعال‌سازی سفارش',
                    null,
                    null,
                    'success'
                );
            }


            json_response([
                'success' => true,
                'message' => count($ids) . ' سفارش با موفقیت فعال شد.',
                'ids' => array_values($ids)
            ]);

            return;
        }



        /**
         * 6) ثبت لاگ خطا
         */

        foreach ($ids as $orderId) {

            LogService::restore(
                'orders',
                $orderId,
                'خطا در فعال‌سازی سفارش',
                null,
                null,
                'fail'
            );
        }



        json_response([
            'success' => false,
            'message' => 'خطا در فعال‌سازی سفارش'
        ], 500);
    }
    private function update_order_status(): void
    {
        /**
         * 1) دریافت ورودی‌ها
         */
        $orderId      = $this->postInt('order_id');
        $orderStatusId = $this->postInt('order_status_id');
        $statusNote   = $this->postString('status_note');


        /**
         * 2) اعتبارسنجی
         */
        if (!$orderId || !$orderStatusId) {

            json_response([
                'success' => false,
                'message' => 'شناسه سفارش یا وضعیت سفارش نامعتبر است'
            ], 422);

            return;
        }


        /**
         * 3) دریافت اطلاعات قبلی سفارش برای لاگ
         */
        $oldData = fetch_one(
            "
        SELECT *
        FROM orders_tb
        WHERE id = ?
        ",
            [$orderId]
        );


        if (!$oldData) {

            json_response([
                'success' => false,
                'message' => 'سفارش مورد نظر پیدا نشد'
            ], 404);

            return;
        }


        /**
         * 4) دریافت نام وضعیت جدید
         */
        $statusInfo = fetch_one(
            "
        SELECT status_name
        FROM order_statuses
        WHERE id = ?
        ",
            [$orderStatusId]
        );


        $statusName = $statusInfo
            ? $statusInfo['status_name']
            : "وضعیت شماره {$orderStatusId}";


        /**
         * 5) ساخت اطلاعات جدید برای لاگ
         */
        $newData = [
            'order_status_id' => $orderStatusId,
            'status_note'     => $statusNote
        ];



        /**
         * 6) بروزرسانی وضعیت سفارش
         */
        if ($statusNote !== '') {

            $sql = "
            UPDATE orders_tb
            SET
                order_status_id = ?,
                order_description =
                    CONCAT(
                        IFNULL(order_description,''),
                        '\n',
                        ?
                    )
            WHERE id = ?
        ";


            $params = [
                $orderStatusId,
                $statusNote,
                $orderId
            ];
        } else {


            $sql = "
            UPDATE orders_tb
            SET
                order_status_id = ?
            WHERE id = ?
        ";


            $params = [
                $orderStatusId,
                $orderId
            ];
        }



        $result = execute_query(
            $sql,
            $params
        );



        /**
         * 7) ثبت لاگ
         */
        if ($result) {


            LogService::update(
                'orders',
                $orderId,
                'تغییر وضعیت سفارش',
                $oldData,
                $newData,
                'success'
            );


            json_response([
                'success' => true,
                'message' => 'وضعیت سفارش با موفقیت بروزرسانی شد'
            ]);


            return;
        }



        /**
         * 8) لاگ خطا
         */
        LogService::update(
            'orders',
            $orderId,
            'خطا در تغییر وضعیت سفارش',
            $oldData,
            $newData,
            'fail'
        );


        json_response([
            'success' => false,
            'message' => 'خطا در بروزرسانی وضعیت سفارش'
        ], 500);
    }

    public function export(): void
    {
        /**
         * 1) بررسی دسترسی
         */
        abort_if_cannot('export_orders');


        /**
         * 2) دریافت ورودی‌های فیلتر
         */
        $customerName       = $this->postString('customer_name');
        $customerPhone      = $this->postString('customer_phone_number');
        $ageGroup           = $this->postString('age_group');

        $organizationId     = $this->postInt('organizationId');
        $categoryId         = $this->postInt('categoryId');
        $productId          = $this->postInt('productId');
        $orderStatusId      = $this->postInt('order_status_id');

        $customerBranchId   = $this->postInt('customer_branch_id');
        $branchIdFilter     = $this->postInt('branch_id');

        $dateFilter         = $this->postString('date_filter');

        $startDate          = $this->postString('start_date');
        $endDate            = $this->postString('end_date');
        $deleted = $this->postString('deleted', false);

        /**
         * 3) دریافت کاربر جاری
         */
        $currentUserId = $_SESSION['user_id'] ?? 0;



        /**
         * 4) دریافت شعب مجاز کاربر
         */
        $userBranches = fetch_all(
            "
        SELECT branch_id
        FROM user_branches
        WHERE user_id = ?
        ",
            [$currentUserId]
        );


        $allowedBranchIds = array_map(
            'intval',
            array_column($userBranches ?: [], 'branch_id')
        );
        $whereDeleted = match ($deleted) {
            'deleted' => 'orders_tb.deleted_at IS NOT NULL',
            default   => 'orders_tb.deleted_at IS NULL',
        };


        /**
         * 5) ساخت کوئری پایه
         */
        $baseSql = "

FROM orders_tb

LEFT JOIN customers_tb
    ON customers_tb.id = orders_tb.customer_id

LEFT JOIN branches AS customer_branch
    ON customer_branch.id = customers_tb.customer_branch_id

LEFT JOIN branches AS creator_branch
    ON creator_branch.id = orders_tb.created_branch_id

LEFT JOIN contracts
    ON contracts.id = customers_tb.contract_id

LEFT JOIN categories
    ON categories.id = orders_tb.category_id


LEFT JOIN order_statuses
    ON order_statuses.id = orders_tb.order_status_id

WHERE {$whereDeleted}

";


        $where  = '';
        $params = [];



        /**
         * 6) محدودیت شعب کاربر
         */
        if ($branchIdFilter > 0) {

            if (in_array($branchIdFilter, $allowedBranchIds, true)) {

                $where .= "
            AND orders_tb.created_branch_id = ?
        ";

                $params[] = $branchIdFilter;
            } else {

                $where .= " AND 1 = 0 ";
            }
        } else {

            if (!empty($allowedBranchIds)) {

                $placeholders = implode(
                    ',',
                    array_fill(0, count($allowedBranchIds), '?')
                );

                $where .= "
            AND orders_tb.created_branch_id
            IN ($placeholders)
        ";

                foreach ($allowedBranchIds as $id) {
                    $params[] = $id;
                }
            } else {

                $where .= " AND 1 = 0 ";
            }
        }


        /**
         * 7) فیلترهای سفارش
         */

        if ($customerBranchId > 0) {

            $where .= "
        AND customers_tb.customer_branch_id = ?
    ";

            $params[] = $customerBranchId;
        }



        if ($customerName !== '') {

            $where .= "
            AND customers_tb.customer_name LIKE ?
        ";

            $params[] = "%{$customerName}%";
        }



        if ($customerPhone !== '') {


            $where .= "
            AND customers_tb.customer_phone_number LIKE ?
        ";

            $params[] = "%{$customerPhone}%";
        }



        if ($ageGroup !== '') {


            $where .= "
            AND customers_tb.age_group = ?
        ";

            $params[] = $ageGroup;
        }



        if ($organizationId > 0) {


            $where .= "
            AND customers_tb.contract_id = ?
        ";

            $params[] = $organizationId;
        }



        if ($categoryId > 0) {


            $where .= "
            AND orders_tb.category_id = ?
        ";

            $params[] = $categoryId;
        }



        if ($productId > 0) {

            $where .= "
    AND orders_tb.product_ids LIKE ?
    ";

            $params[] = "%|{$productId}|%";
        }



        if ($orderStatusId > 0) {


            $where .= "
            AND orders_tb.order_status_id = ?
        ";

            $params[] = $orderStatusId;
        }



        /**
         * 8) بازه تاریخ دستی شمسی
         */

        if ($startDate !== '') {


            $parts = explode('/', $startDate);


            if (count($parts) === 3) {


                $gregorian = jalali_to_gregorian(
                    (int)$parts[0],
                    (int)$parts[1],
                    (int)$parts[2],
                    '-'
                );


                $where .= "
                AND orders_tb.created_at >= ?
            ";


                $params[] =
                    $gregorian . ' 00:00:00';
            }
        }



        if ($endDate !== '') {


            $parts = explode('/', $endDate);


            if (count($parts) === 3) {


                $gregorian = jalali_to_gregorian(
                    (int)$parts[0],
                    (int)$parts[1],
                    (int)$parts[2],
                    '-'
                );


                $where .= "
                AND orders_tb.created_at <= ?
            ";


                $params[] =
                    $gregorian . ' 23:59:59';
            }
        }



        /**
         * 9) فیلتر تاریخ آماده
         */


        if ($dateFilter !== '') {


            $timezone = new DateTimeZone('Asia/Tehran');

            $now = new DateTime(
                'now',
                $timezone
            );


            if ($dateFilter === 'today') {


                $start = new DateTime(
                    'today',
                    $timezone
                );


                $end = clone $start;

                $end->setTime(
                    23,
                    59,
                    59
                );


                $where .= "
                AND orders_tb.created_at BETWEEN ? AND ?
            ";


                $params[] = $start->format('Y-m-d H:i:s');
                $params[] = $end->format('Y-m-d H:i:s');
            }



            if ($dateFilter === 'last_week') {


                $start = clone $now;

                $start->modify('-7 days');

                $start->setTime(
                    0,
                    0,
                    0
                );


                $where .= "
                AND orders_tb.created_at >= ?
            ";


                $params[] =
                    $start->format('Y-m-d H:i:s');
            }



            if ($dateFilter === 'last_month') {


                $start = clone $now;

                $start->modify('-1 month');

                $start->setTime(
                    0,
                    0,
                    0
                );


                $where .= "
                AND orders_tb.created_at >= ?
            ";


                $params[] =
                    $start->format('Y-m-d H:i:s');
            }
        }



        /**
         * 10) گرفتن اطلاعات سفارشات
         */

        $sql = "
SELECT

orders_tb.id,
orders_tb.order_description,
orders_tb.product_search_text,
orders_tb.created_at,

customers_tb.customer_name,
customers_tb.customer_phone_number,
customers_tb.gender,
customers_tb.age_group,

customer_branch.branch_name AS customer_branch_name,

creator_branch.branch_name AS creator_branch_name,

contracts.organization_name AS organization_name,

categories.category_name,
order_statuses.status_name

        $baseSql
        $where

        ORDER BY orders_tb.created_at DESC
    ";



        $orders = fetch_all(
            $sql,
            $params
        );



        if ($orders === false) {


            LogService::export(
                'orders',
                'خطا در خروجی اکسل سفارشات',
                [],
                'fail'
            );


            die('خطا در دریافت اطلاعات سفارشات');
        }



        /**
         * 11) ثبت لاگ خروجی
         */

        LogService::export(
            'orders',
            'خروجی اکسل سفارشات',
            [
                'count' => count($orders)
            ],
            'success'
        );



        /**
         * 12) ساخت فایل Excel
         */

        $filename =
            'orders_export_' .
            date('Ymd_His') .
            '.xls';


        header(
            'Content-Type: application/vnd.ms-excel; charset=utf-8'
        );


        header(
            'Content-Disposition: attachment; filename="' . $filename . '"'
        );


        echo "\xEF\xBB\xBF";
?>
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
                        <th>سازمان</th>
                        <th>گروه محصول</th>
                        <th>نام محصول</th>
                        <th>توضیحات سفارش</th>
                        <th>وضعیت سفارش</th>
                        <th>شعبه ثبت سفارش</th>
                        <th>شعبه مشتری</th>
                        <th>تاریخ ثبت سفارش</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($orders)): ?>
                        <?php foreach ($orders as $index => $order): ?>
                            <?php
                            $created_at_sh = '---';
                            if (!empty($order['created_at'])) {
                                $timestamp = strtotime($order['created_at']);
                                if ($timestamp !== false) {
                                    $created_at_sh = jdate('Y/m/d H:i:s', $timestamp);
                                }
                            }

                            $gender_label = $order['gender'] ?? '---';
                            if ($gender_label === 'male' || $gender_label === 'آقا') {
                                $gender_label = 'آقا';
                            } elseif ($gender_label === 'female' || $gender_label === 'خانم') {
                                $gender_label = 'خانم';
                            }
                            ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($order['customer_name'] ?? '---', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($order['customer_phone_number'] ?? '---', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($gender_label, ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($order['age_group'] ?? '---', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($order['organization_name'] ?? '---', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($order['category_name'] ?? '---', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($order['product_search_text'] ?? '---', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($order['order_description'] ?? '---', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($order['status_name'] ?? '---', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($order['creator_branch_name'] ?? '---') ?></td>
                                <td><?= htmlspecialchars($order['customer_branch_name'] ?? '---') ?></td>
                                <td><?= htmlspecialchars($created_at_sh, ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="12" style="text-align: center;">داده‌ای برای خروجی سفارشات وجود ندارد</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </body>

        </html>
<?php
        exit;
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

    private function get_order_history(): void
    {
        /**
         * 1) دریافت شناسه سفارش
         */
        $orderId = $this->postInt('orderId');


        /**
         * 2) اعتبارسنجی
         */
        if ($orderId <= 0) {

            json_response([
                'success' => false,
                'message' => 'شناسه سفارش نامعتبر است'
            ], 422);

            return;
        }



        /**
         * 3) دریافت Timeline سفارش
         */
        $sql = "

SELECT
    'order' AS entity_type,

    o.id AS entity_id,

    CONCAT('سفارش #', o.id) AS title,

    CONCAT(
        'مشتری: ', IFNULL(c.customer_name, '-'),
        ' | محصول درخواستی: ', IFNULL(o.product_search_text, '-'),
        ' | وضعیت: ', IFNULL(os.status_name, '-'),
        ' | توضیح: ', IFNULL(o.order_description, '-')
    ) AS description,

    o.created_at AS event_time,

    NULL AS log_json

FROM orders_tb o

LEFT JOIN customers_tb c
    ON c.id = o.customer_id

LEFT JOIN order_statuses os
    ON os.id = o.order_status_id

WHERE o.id = ?



    UNION ALL



    SELECT

        'sms' AS entity_type,

        s.id AS entity_id,

        'ارسال پیامک سفارش' AS title,

        CONCAT(
            'به: ', IFNULL(s.receiver_number, '-'),
            ' | وضعیت: ', IFNULL(s.status, '-'),
            ' | متن: ',
            LEFT(IFNULL(s.message_text,''),120)
        ) AS description,

        s.created_at AS event_time,

        NULL AS log_json

    FROM sms_messages s

    WHERE s.order_id = ?



    UNION ALL



    SELECT

        l.section AS entity_type,

        l.section_id AS entity_id,

        CONCAT(
            l.action,
            ' (توسط: ',
            IFNULL(u.full_name,'سیستم'),
            ')'
        ) AS title,

        l.description AS description,

        l.created_at AS event_time,

        l.new_data AS log_json


    FROM logs l

    LEFT JOIN users u
        ON u.id = l.user_id


    WHERE

        (
            l.section = 'orders'
            AND
            l.section_id = ?
        )

        OR

        (
            l.section = 'sms'
            AND
            l.section_id IN
            (
                SELECT id
                FROM sms_messages
                WHERE order_id = ?
            )
        )


    ORDER BY event_time DESC

    ";


        $timeline = fetch_all(
            $sql,
            [
                $orderId,
                $orderId,
                $orderId,
                $orderId
            ]
        );


        if ($timeline === false) {
            $timeline = [];
        }



        /**
         * 4) تبدیل تاریخ‌ها
         */
        foreach ($timeline as &$item) {

            if (!empty($item['event_time'])) {

                $timestamp = strtotime(
                    $item['event_time']
                );

                if ($timestamp !== false) {

                    $item['event_time'] =
                        jdate(
                            'Y/m/d H:i:s',
                            $timestamp
                        );
                }
            }
        }

        unset($item);



        /**
         * 6) دریافت Map دسته‌ها
         */
        $categories = fetch_all(
            "
        SELECT id, category_name
        FROM categories
        "
        );


        $categoryMap = [];

        foreach ($categories ?: [] as $category) {

            $categoryMap[$category['id']] =
                $category['category_name'];
        }



        /**
         * 7) پاسخ JSON
         */
        // شناسه وضعیت در تغییرات ثبت‌شده به نام وضعیت تبدیل می‌شود.
        require_once BASE_PATH . '/app/services/ContactHistoryService.php';
        global $mysqli;
        $history = new ContactHistoryService($mysqli);
        foreach ($timeline as &$entry) {
            if (!empty($entry['log_json'])) {
                $entry['log_json'] = $history->readableChanges($entry['log_json']);
            }
        }
        unset($entry);

        json_response([
            'success' => true,

            'data' => [

                'timeline' => $timeline,

                'categoryMap' => $categoryMap

            ]
        ]);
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
    protected function postArray(string $key): array
    {
        $value = $_POST[$key] ?? [];

        return is_array($value) ? $value : [];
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
