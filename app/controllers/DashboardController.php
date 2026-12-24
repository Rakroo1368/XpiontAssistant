<?php

require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';


class DashboardController
{
    private $db;
    private const JOURNEYS_TABLE = 'call_journeys';
    private const JOURNEY_ITEMS_TABLE = 'call_journey_items';
    private const CALLS_TABLE = 'central_calls';
    private const BRANCHES_TABLE = 'branches';
    private const USER_BRANCHES_TABLE = 'user_branches';
    private const PERMISSION = 'View_Calls_List';

    public function __construct($mysqli)
    {
        $this->db = $mysqli;
    }


    public function index()
    {
        require_login();

        // اگر برای نقش کاربر داشبورد تعریف شده باشد، همان نمایش داده می‌شود (داشبورد قبلی: /dashboard?legacy=1)
        if (empty($_GET['legacy'])) {
            require_once BASE_PATH . '/app/controllers/DashboardsController.php';
            if ((new DashboardsController($this->db))->tryRender()) {
                return;
            }
        }

        $userId = (int)($_SESSION['user_id'] ?? 0);

        $user_info = current_user();


        /*
        |--------------------------------------------------------------------------
        | 1. شعبی که کاربر به آنها دسترسی دارد
        |--------------------------------------------------------------------------
        */

        $allowedBranches = fetch_all("
            SELECT
                b.id,
                b.branch_name
            FROM branches b
            INNER JOIN user_branches ub
                ON b.id = ub.branch_id
            WHERE ub.user_id = ?
            ORDER BY b.branch_name ASC
        ", [
            $userId
        ]);


        /*
        |--------------------------------------------------------------------------
        | 2. تعیین شعبه انتخاب شده
        |--------------------------------------------------------------------------
        |
        | null = همه شعب مجاز کاربر
        |
        */

        $selectedBranchId = null;

        if (
            isset($_GET['branch_id']) &&
            $_GET['branch_id'] !== ''
        ) {
            $requestedBranchId = (int)$_GET['branch_id'];

            /*
             * بررسی اینکه کاربر به این شعبه دسترسی دارد یا نه
             */
            $hasAccessToRequestedBranch = false;

            foreach ($allowedBranches as $branch) {

                if ((int)$branch['id'] === $requestedBranchId) {

                    $hasAccessToRequestedBranch = true;

                    break;
                }
            }


            if ($hasAccessToRequestedBranch) {

                $selectedBranchId = $requestedBranchId;
            } else {

                /*
                 * اگر کاربر شعبه‌ای را انتخاب کند که دسترسی ندارد،
                 * هیچ اطلاعاتی از آن شعبه نمایش داده نمی‌شود.
                 *
                 * عدد 0 در ادامه باعث می‌شود IN (0) نتیجه‌ای نداشته باشد.
                 */
                $selectedBranchId = 0;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | 3. ساخت لیست شعب برای Query
        |--------------------------------------------------------------------------
        |
        | اگر selectedBranchId = null
        | یعنی همه شعب مجاز کاربر.
        |
        | اگر selectedBranchId عدد باشد
        | فقط همان شعبه.
        |
        */

        $branchIds = [];


        if ($selectedBranchId === null) {

            $branchIds = array_map(
                'intval',
                array_column($allowedBranches, 'id')
            );
        } else {

            $branchIds = [$selectedBranchId];
        }


        /*
        |--------------------------------------------------------------------------
        | 4. Placeholderهای SQL
        |--------------------------------------------------------------------------
        */

        if (!empty($branchIds)) {

            $branchPlaceholders = implode(
                ',',
                array_fill(
                    0,
                    count($branchIds),
                    '?'
                )
            );
        } else {

            /*
             * اگر کاربر هیچ شعبه‌ای نداشته باشد.
             */
            $branchPlaceholders = '0';
        }


        /*
        |--------------------------------------------------------------------------
        | 5. تماس‌های از دست رفته VOIP
        |--------------------------------------------------------------------------
        |
        | فقط Journeyهایی که:
        |
        | - متعلق به شعب تحت دسترسی کاربر هستند
        | - OPEN هستند
        | - هنوز منقضی نشده‌اند
        | - آخرین Item آنها UNANSWERED_INBOUND است
        |
        */

        $missedCallsByBranch = $this->getMissedCallsByBranch($userId);

        $missedCallsTotal = 0;

        foreach ($missedCallsByBranch as $row) {
            $missedCallsTotal += (int)$row['missed_count'];
        }


        /*
        |--------------------------------------------------------------------------
        | کل مشتریان
        |--------------------------------------------------------------------------
        */

        $totalCustomers = 0;

        if (!empty($branchIds)) {

            $row = fetch_one("
                SELECT
                    COUNT(id) AS total
                FROM customers_tb
                WHERE customer_branch_id IN ($branchPlaceholders)
                AND deleted_at IS NULL
            ", $branchIds);

            $totalCustomers = (int)($row['total'] ?? 0);
        }


        /*
        |--------------------------------------------------------------------------
        | کل سفارشات
        |--------------------------------------------------------------------------
        */

        $totalOrders = 0;

        if (!empty($branchIds)) {

            $row = fetch_one("
                SELECT
                    COUNT(o.id) AS total
                FROM orders_tb o
                INNER JOIN customers_tb c
                    ON o.customer_id = c.id
                WHERE c.customer_branch_id IN ($branchPlaceholders)
                AND o.deleted_at IS NULL
                AND c.deleted_at IS NULL
            ", $branchIds);

            $totalOrders = (int)($row['total'] ?? 0);
        }


        /*
        |--------------------------------------------------------------------------
        | مشتریان ثبت شده امروز
        |--------------------------------------------------------------------------
        */

        $todayCustomers = 0;

        if (!empty($branchIds)) {

            $row = fetch_one("
                SELECT
                    COUNT(id) AS total
                FROM customers_tb
                WHERE customer_branch_id IN ($branchPlaceholders)
                AND DATE(created_at) = CURDATE()
                AND deleted_at IS NULL
            ", $branchIds);

            $todayCustomers = (int)($row['total'] ?? 0);
        }


        /*
        |--------------------------------------------------------------------------
        | 6. تفکیک کل مشتریان بر اساس کاربر ثبت کننده
        |--------------------------------------------------------------------------
        */

        $customersByUser = [];

        if (!empty($branchIds)) {

            $customersByUser = fetch_all("
                SELECT
                    COALESCE(u.full_name, 'سیستم / ناشناس') AS full_name,
                    COUNT(c.id) AS count
                FROM customers_tb c
                LEFT JOIN users u
                    ON c.created_by = u.id
                WHERE c.customer_branch_id IN ($branchPlaceholders)
                AND c.deleted_at IS NULL
                GROUP BY
                    u.id,
                    u.full_name
                ORDER BY count DESC
            ", $branchIds);
        }


        /*
        |--------------------------------------------------------------------------
        | 7. تفکیک کل سفارشات بر اساس وضعیت
        |--------------------------------------------------------------------------
        */

        $ordersByStatus = [];

        if (!empty($branchIds)) {

            $ordersByStatus = fetch_all("
                SELECT
                    COALESCE(os.status_name, 'نامشخص') AS status_name,
                    COUNT(o.id) AS count
                FROM orders_tb o
                INNER JOIN customers_tb c
                    ON o.customer_id = c.id
                LEFT JOIN order_statuses os
                    ON o.order_status_id = os.id
                WHERE c.customer_branch_id IN ($branchPlaceholders)
                AND o.deleted_at IS NULL
                AND c.deleted_at IS NULL
                GROUP BY
                    os.id,
                    os.status_name
                ORDER BY count DESC
            ", $branchIds);
        }


        /*
        |--------------------------------------------------------------------------
        | 8. مشتریان روزانه - 30 روز اخیر
        |--------------------------------------------------------------------------
        */

        $customersDaily = [];

        if (!empty($branchIds)) {

            $customersDaily = fetch_all("
                SELECT
                    DATE(created_at) AS record_date,
                    COUNT(id) AS total
                FROM customers_tb
                WHERE customer_branch_id IN ($branchPlaceholders)
                AND deleted_at IS NULL
                AND created_at >= DATE_SUB(
                    CURDATE(),
                    INTERVAL 30 DAY
                )
                GROUP BY record_date
                ORDER BY record_date ASC
            ", $branchIds);
        }


        /*
        |--------------------------------------------------------------------------
        | 9. مشتریان روزانه بر اساس کاربر
        |--------------------------------------------------------------------------
        */

        $customersByUserDaily = [];

        if (!empty($branchIds)) {

            $customersByUserDaily = fetch_all("
                SELECT
                    DATE(c.created_at) AS record_date,
                    COALESCE(
                        u.full_name,
                        'سیستم'
                    ) AS label,
                    COUNT(c.id) AS total
                FROM customers_tb c
                LEFT JOIN users u
                    ON c.created_by = u.id
                WHERE c.customer_branch_id IN ($branchPlaceholders)
                AND c.deleted_at IS NULL
                AND c.created_at >= DATE_SUB(
                    CURDATE(),
                    INTERVAL 30 DAY
                )
                GROUP BY
                    record_date,
                    u.id,
                    u.full_name
                ORDER BY
                    record_date ASC
            ", $branchIds);
        }


        /*
        |--------------------------------------------------------------------------
        | 10. مشتریان روزانه بر اساس سازمان
        |--------------------------------------------------------------------------
        */

        $customersByOrgDaily = [];

        if (!empty($branchIds)) {

            $customersByOrgDaily = fetch_all("
                SELECT
                    DATE(c.created_at) AS record_date,
                    COALESCE(
                        COALESCE(c.organization_name_snapshot, ct.organization_name),
                        'بدون سازمان'
                    ) AS label,
                    COUNT(c.id) AS total
                FROM customers_tb c
                LEFT JOIN contracts ct
                    ON c.contract_id = ct.id
                WHERE c.customer_branch_id IN ($branchPlaceholders)
                AND c.deleted_at IS NULL
                AND c.created_at >= DATE_SUB(
                    CURDATE(),
                    INTERVAL 30 DAY
                )
                GROUP BY
                    record_date,
                    o.id,
                    COALESCE(c.organization_name_snapshot, ct.organization_name)
                ORDER BY
                    record_date ASC
            ", $branchIds);
        }


        /*
        |--------------------------------------------------------------------------
        | 11. مشتریان روزانه بر اساس منبع آشنایی
        |--------------------------------------------------------------------------
        */

        $customersBySourceDaily = [];

        if (!empty($branchIds)) {

            $customersBySourceDaily = fetch_all("
                SELECT
                    DATE(c.created_at) AS record_date,
                    COALESCE(
                        i.source_name,
                        'نامشخص'
                    ) AS label,
                    COUNT(c.id) AS total
                FROM customers_tb c
                LEFT JOIN information_sources i
                    ON c.information_source_id = i.id
                WHERE c.customer_branch_id IN ($branchPlaceholders)
                AND c.deleted_at IS NULL
                AND c.created_at >= DATE_SUB(
                    CURDATE(),
                    INTERVAL 30 DAY
                )
                GROUP BY
                    record_date,
                    i.id,
                    i.source_name
                ORDER BY
                    record_date ASC
            ", $branchIds);
        }


        /*
        |--------------------------------------------------------------------------
        | 12. مشتریان بر اساس منبع آشنایی
        |--------------------------------------------------------------------------
        */

        $customersBySource = [];

        if (!empty($branchIds)) {

            $customersBySource = fetch_all("
                SELECT
                    COALESCE(
                        i.source_name,
                        'نامشخص'
                    ) AS source_name,
                    COUNT(c.id) AS total
                FROM customers_tb c
                LEFT JOIN information_sources i
                    ON c.information_source_id = i.id
                WHERE c.customer_branch_id IN ($branchPlaceholders)
                AND c.deleted_at IS NULL
                GROUP BY
                    i.id,
                    i.source_name
                ORDER BY total DESC
            ", $branchIds);
        }


        /*
        |--------------------------------------------------------------------------
        | 13. مشتریان بر اساس سازمان
        |--------------------------------------------------------------------------
        */

        $customersByOrganization = [];

        if (!empty($branchIds)) {

            $customersByOrganization = fetch_all("
                SELECT
                    COALESCE(
                        COALESCE(c.organization_name_snapshot, ct.organization_name),
                        'بدون سازمان'
                    ) AS organization_name,
                    COUNT(c.id) AS total
                FROM customers_tb c
                LEFT JOIN contracts ct
                    ON c.contract_id = ct.id
                WHERE c.customer_branch_id IN ($branchPlaceholders)
                AND c.deleted_at IS NULL
                GROUP BY
                    o.id,
                    COALESCE(c.organization_name_snapshot, ct.organization_name)
                ORDER BY total DESC
            ", $branchIds);
        }


        /*
        |--------------------------------------------------------------------------
        | 14. سفارشات روزانه - 30 روز اخیر
        |--------------------------------------------------------------------------
        */

        $ordersDaily = [];

        if (!empty($branchIds)) {

            $ordersDaily = fetch_all("
                SELECT
                    DATE(o.created_at) AS record_date,
                    COUNT(o.id) AS total
                FROM orders_tb o
                INNER JOIN customers_tb c
                    ON o.customer_id = c.id
                WHERE c.customer_branch_id IN ($branchPlaceholders)
                AND o.deleted_at IS NULL
                AND c.deleted_at IS NULL
                AND o.created_at >= DATE_SUB(
                    CURDATE(),
                    INTERVAL 30 DAY
                )
                GROUP BY record_date
                ORDER BY record_date ASC
            ", $branchIds);
        }


        /*
        |--------------------------------------------------------------------------
        | 15. وضعیت سفارشات روزانه
        |--------------------------------------------------------------------------
        */

        $ordersByStatusDaily = [];

        if (!empty($branchIds)) {

            $ordersByStatusDaily = fetch_all("
                SELECT
                    DATE(o.created_at) AS record_date,
                    COALESCE(
                        os.status_name,
                        'نامشخص'
                    ) AS label,
                    COUNT(o.id) AS total
                FROM orders_tb o
                INNER JOIN customers_tb c
                    ON o.customer_id = c.id
                LEFT JOIN order_statuses os
                    ON o.order_status_id = os.id
                WHERE c.customer_branch_id IN ($branchPlaceholders)
                AND o.deleted_at IS NULL
                AND c.deleted_at IS NULL
                AND o.created_at >= DATE_SUB(
                    CURDATE(),
                    INTERVAL 30 DAY
                )
                GROUP BY
                    record_date,
                    os.id,
                    os.status_name
                ORDER BY
                    record_date ASC
            ", $branchIds);
        }


        /*
        |--------------------------------------------------------------------------
        | 16. آماده‌سازی داده‌های نمودار
        |--------------------------------------------------------------------------
        */

        $chartLabelsRaw = [];
        $chartLabelsFa = [];

        $customerMap = [];
        $orderMap = [];

        $hUser = [];
        $hOrg = [];
        $hSource = [];
        $hOrderStatus = [];


        /*
        |--------------------------------------------------------------------------
        | ساخت 30 روز
        |--------------------------------------------------------------------------
        */

        for ($i = 29; $i >= 0; $i--) {

            $d = date(
                'Y-m-d',
                strtotime("-{$i} days")
            );


            $chartLabelsRaw[] = $d;


            $chartLabelsFa[] = tr_num(
                jdate(
                    'm/d',
                    strtotime($d)
                )
            );


            $customerMap[$d] = 0;

            $orderMap[$d] = 0;

            $hUser[$d] = [];

            $hOrg[$d] = [];

            $hSource[$d] = [];

            $hOrderStatus[$d] = [];
        }


        /*
        |--------------------------------------------------------------------------
        | پر کردن نمودار مشتریان
        |--------------------------------------------------------------------------
        */

        foreach ($customersDaily as $row) {

            $date = $row['record_date'];

            if (isset($customerMap[$date])) {

                $customerMap[$date] =
                    (int)$row['total'];
            }
        }


        /*
        |--------------------------------------------------------------------------
        | پر کردن نمودار سفارشات
        |--------------------------------------------------------------------------
        */

        foreach ($ordersDaily as $row) {

            $date = $row['record_date'];

            if (isset($orderMap[$date])) {

                $orderMap[$date] =
                    (int)$row['total'];
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Tooltip کاربران
        |--------------------------------------------------------------------------
        */

        foreach ($customersByUserDaily as $row) {

            $date = $row['record_date'];

            if (isset($hUser[$date])) {

                $hUser[$date][] = $row;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Tooltip سازمان‌ها
        |--------------------------------------------------------------------------
        */

        foreach ($customersByOrgDaily as $row) {

            $date = $row['record_date'];

            if (isset($hOrg[$date])) {

                $hOrg[$date][] = $row;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Tooltip منابع آشنایی
        |--------------------------------------------------------------------------
        */

        foreach ($customersBySourceDaily as $row) {

            $date = $row['record_date'];

            if (isset($hSource[$date])) {

                $hSource[$date][] = $row;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Tooltip وضعیت سفارش
        |--------------------------------------------------------------------------
        */

        foreach ($ordersByStatusDaily as $row) {

            $date = $row['record_date'];

            if (isset($hOrderStatus[$date])) {

                $hOrderStatus[$date][] = $row;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | 17. متغیرهای View
        |--------------------------------------------------------------------------
        */

        $NAV = "داشبورد";


        include BASE_PATH . '/app/views/dashboard.php';
    }
    private function getMissedCallsByBranch(int $userId): array
    {
        return fetch_all("
        SELECT
            cj.branch_id,
            b.branch_name,
            COUNT(*) AS missed_count

        FROM " . self::JOURNEYS_TABLE . " cj

        INNER JOIN " . self::BRANCHES_TABLE . " b
            ON b.id = cj.branch_id

        INNER JOIN " . self::USER_BRANCHES_TABLE . " ub
            ON ub.branch_id = cj.branch_id
           AND ub.user_id = {$userId}

        INNER JOIN " . self::JOURNEY_ITEMS_TABLE . " cji
            ON cji.journey_id = cj.id

        WHERE cj.status = 'OPEN'
          AND cj.expires_at > NOW()

          /*
          |--------------------------------------------------------------------------
          | این Item باید آخرین Item Journey باشد
          |--------------------------------------------------------------------------
          */

          AND NOT EXISTS (
              SELECT 1

              FROM " . self::JOURNEY_ITEMS_TABLE . " cji2

              WHERE cji2.journey_id = cji.journey_id

                AND (
                    cji2.sequence_no > cji.sequence_no

                    OR (
                        cji2.sequence_no = cji.sequence_no
                        AND cji2.id > cji.id
                    )
                )
          )

          /*
          |--------------------------------------------------------------------------
          | آخرین وضعیت باید تماس ورودی بی پاسخ باشد
          |--------------------------------------------------------------------------
          */

          AND cji.relation_type = 'UNANSWERED_INBOUND'

        GROUP BY
            cj.branch_id,
            b.branch_name

        ORDER BY
            missed_count DESC,
            b.branch_name ASC
    ");
    }
}
