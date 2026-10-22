<?php

require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';

class LinkAnalyticsController
{
    private mysqli $mysqli;

    private const CLICKS_TABLE      = 'clicks';
    private const CAMPAIGNS_TABLE   = 'campaigns';
    private const TARGETS_TABLE     = 'publish_targets';
    private const LINKS_TABLE       = 'social_links';
    private const BRANCHES_TABLE    = 'branches';

    public function __construct(mysqli $mysqli)
    {
        $this->mysqli = $mysqli;
    }



    /**
     * --------------------------------------------------------------------------
     * صفحه اصلی تحلیل لینک
     * --------------------------------------------------------------------------
     *
     * تمام فیلترها اختیاری هستند و می‌توانند به صورت ترکیبی استفاده شوند.
     *
     * مثال:
     *
     * ?campaign_id=1
     *
     * ?campaign_id=1&publish_target_id=2
     *
     * ?campaign_id=1&publish_target_id=2&social_link_id=5
     *
     * ?campaign_id=1&start_date=2026-08-01&end_date=2026-08-31
     */
    // public function index(): void
    // {
    //     require_login();
    //     $userId = (int)($_SESSION['user_id'] ?? 0);
    //     $user_info = current_user();
    //     $campaignId      = $this->getNullableInt('campaign_id');
    //     $publishTargetId = $this->getNullableInt('publish_target_id');
    //     $socialLinkId    = $this->getNullableInt('social_link_id');
    //     $startDate       = $this->getDateFilter('start_date');
    //     $endDate         = $this->getDateFilter('end_date');

    //     // شناسایی موجودیت اصلی جهت نمایش در هدر
    //     $activeEntity = [
    //         'type'  => 'all',
    //         'title' => 'گزارش تجمیعی کل لینک‌ها',
    //         'sub'   => 'مشاهده آمار کلی سیستم'
    //     ];

    //     if ($campaignId !== null) {
    //         $campaign = fetch_one(
    //             "SELECT id, name, tracking_code FROM " . self::CAMPAIGNS_TABLE . " WHERE id = ? LIMIT 1",
    //             [$campaignId]
    //         );
    //         if ($campaign) {
    //             $activeEntity = [
    //                 'type'  => 'campaign',
    //                 'title' => 'کمپین: ' . $campaign['name'],
    //                 'sub'   => 'کد رهگیری: ' . ($campaign['tracking_code'] ?: 'ندارد')
    //             ];
    //         }
    //     } elseif ($publishTargetId !== null) {
    //         $publishTarget = fetch_one(
    //             "SELECT id, name, tracking_code FROM " . self::TARGETS_TABLE . " WHERE id = ? LIMIT 1",
    //             [$publishTargetId]
    //         );
    //         if ($publishTarget) {
    //             $activeEntity = [
    //                 'type'  => 'target',
    //                 'title' => 'محل انتشار: ' . $publishTarget['name'],
    //                 'sub'   => 'کد رهگیری: ' . ($publishTarget['tracking_code'] ?: 'ندارد')
    //             ];
    //         }
    //     } elseif ($socialLinkId !== null) {
    //         $socialLink = fetch_one(
    //             "SELECT id, link_value, short_code FROM " . self::LINKS_TABLE . " WHERE id = ? LIMIT 1",
    //             [$socialLinkId]
    //         );
    //         if ($socialLink) {
    //             $activeEntity = [
    //                 'type'  => 'link',
    //                 'title' => 'لینک: ' . $socialLink['short_code'],
    //                 'sub'   => $socialLink['link_value']
    //             ];
    //         }
    //     }


    //     $summary       = $this->getSummary($campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);
    //     $clicksByDate  = $this->getClicksByDate($campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);

    //     // تفکیک بر اساس محل‌های انتشار
    //     $targetsBreakdown = $this->getPublishTargetsBreakdown($campaignId, $socialLinkId, $startDate, $endDate);

    //     // نمودارهای دونات و پای
    //     $deviceStats   = $this->getGroupedStats('device_type', $campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);
    //     $osStats       = $this->getGroupedStats('os', $campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);
    //     $browserStats  = $this->getGroupedStats('browser', $campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);
    //     $countryStats  = $this->getGroupedStats('country', $campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);

    //     $clicks        = $this->getClicks($campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);

    //     $data = [
    //         'activeEntity'     => $activeEntity,
    //         'summary'          => $summary,
    //         'clicks'           => $clicks,
    //         'clicksByDate'     => $clicksByDate,
    //         'targetsBreakdown' => $targetsBreakdown,
    //         'deviceStats'      => $deviceStats,
    //         'osStats'          => $osStats,
    //         'browserStats'     => $browserStats,
    //         'countryStats'     => $countryStats,
    //     ];

    //     extract($data);

    //     $NAV = 'تحلیل کلیک';
    //     require_once BASE_PATH . '/app/views/users/Link_Analytics.php';
    // }


    public function index(): void
    {
        require_login();
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $user_info = current_user();
        $campaignId      = $this->getNullableInt('campaign_id');
        $publishTargetId = $this->getNullableInt('publish_target_id');
        $socialLinkId    = $this->getNullableInt('social_link_id');
        $startDate       = $this->getDateFilter('start_date');
        $endDate         = $this->getDateFilter('end_date');

        // شناسایی موجودیت اصلی جهت نمایش در هدر و تعیین نوع تفکیک
        $activeEntity = [
            'type'  => 'all',
            'title' => 'گزارش تجمیعی کل لینک‌ها',
            'sub'   => 'مشاهده آمار کلی سیستم',
            'breakdown_title' => 'تفکیک کلیک‌ها بر اساس کمپین‌ها'
        ];

        if ($campaignId !== null) {
            $campaign = fetch_one(
                "SELECT id, name, tracking_code FROM " . self::CAMPAIGNS_TABLE . " WHERE id = ? LIMIT 1",
                [$campaignId]
            );
            if ($campaign) {
                $activeEntity = [
                    'type'  => 'campaign',
                    'title' => 'کمپین: ' . $campaign['name'],
                    'sub'   => 'کد رهگیری: ' . ($campaign['tracking_code'] ?: 'ندارد'),
                    'breakdown_title' => 'تفکیک کلیک‌ها در محل‌های انتشار'
                ];
            }
        } elseif ($publishTargetId !== null) {
            $publishTarget = fetch_one(
                "SELECT id, name, tracking_code FROM " . self::TARGETS_TABLE . " WHERE id = ? LIMIT 1",
                [$publishTargetId]
            );
            if ($publishTarget) {
                $activeEntity = [
                    'type'  => 'target',
                    'title' => 'محل انتشار: ' . $publishTarget['name'],
                    'sub'   => 'کد رهگیری: ' . ($publishTarget['tracking_code'] ?: 'ندارد'),
                    'breakdown_title' => 'تفکیک کلیک‌ها بر اساس کمپین‌ها'
                ];
            }
        } elseif ($socialLinkId !== null) {
            $socialLink = fetch_one(
                "SELECT id, link_value, short_code FROM " . self::LINKS_TABLE . " WHERE id = ? LIMIT 1",
                [$socialLinkId]
            );
            if ($socialLink) {
                $activeEntity = [
                    'type'  => 'link',
                    'title' => 'لینک: ' . $socialLink['short_code'],
                    'sub'   => $socialLink['link_value'],
                    'breakdown_title' => 'تفکیک کلیک‌ها در محل‌های انتشار'
                ];
            }
        }

        $summary       = $this->getSummary($campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);
        $clicksByDate  = $this->getClicksByDate($campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);

        // تفکیک پویا بر اساس موجودیت انتخاب شده
        $breakdownData = $this->getDynamicBreakdown($activeEntity['type'], $campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);

        // نمودارهای دونات و پای
        $deviceStats   = $this->getGroupedStats('device_type', $campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);
        $osStats       = $this->getGroupedStats('os', $campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);
        $browserStats  = $this->getGroupedStats('browser', $campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);
        $countryStats  = $this->getGroupedStats('country', $campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);

        $clicks        = $this->getClicks($campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);

        $data = [
            'activeEntity'     => $activeEntity,
            'summary'          => $summary,
            'clicks'           => $clicks,
            'clicksByDate'     => $clicksByDate,
            'targetsBreakdown' => $breakdownData, // ارسال دیتای پویا شده
            'deviceStats'      => $deviceStats,
            'osStats'          => $osStats,
            'browserStats'     => $browserStats,
            'countryStats'     => $countryStats,
        ];

        extract($data);

        $NAV = 'تحلیل کلیک';
        require_once BASE_PATH . '/app/views/users/Link_Analytics.php';
    }

    /**
     * تفکیک هوشمند بر اساس نوع موجودیت فعال
     */
    private function getDynamicBreakdown(
        string $entityType,
        ?int $campaignId,
        ?int $publishTargetId,
        ?int $socialLinkId,
        ?string $startDate,
        ?string $endDate
    ): array {
        [$whereSql, $params] = $this->buildFilters($campaignId, $publishTargetId, $socialLinkId, $startDate, $endDate);

        if ($entityType === 'target') {
            // اگر در محل انتشار هستیم، بر اساس کمپین تفکیک کن
            $sql = "
                SELECT 
                    COALESCE(cp.name, 'بدون کمپین') AS label,
                    COUNT(c.id) AS click_count
                FROM " . self::CLICKS_TABLE . " c
                LEFT JOIN " . self::CAMPAIGNS_TABLE . " cp ON cp.id = c.campaign_id
                $whereSql
                GROUP BY c.campaign_id, cp.name
                ORDER BY click_count DESC
            ";
        } else {
            // در غیر این صورت (کمپین، لینک یا گزارش کلی)، بر اساس محل انتشار تفکیک کن
            $sql = "
                SELECT 
                    COALESCE(pt.name, 'نامشخص / مستقیم') AS label,
                    COUNT(c.id) AS click_count
                FROM " . self::CLICKS_TABLE . " c
                LEFT JOIN " . self::TARGETS_TABLE . " pt ON pt.id = c.publish_target_id
                $whereSql
                GROUP BY c.publish_target_id, pt.name
                ORDER BY click_count DESC
            ";
        }

        return fetch_all($sql, $params);
    }

    private function getPublishTargetsBreakdown(
        ?int $campaignId,
        ?int $socialLinkId,
        ?string $startDate,
        ?string $endDate
    ): array {
        // محل انتشار را فیلتر نمی‌کنیم تا تمام محل‌های این کمپین/لینک مشخص شوند
        [$whereSql, $params] = $this->buildFilters(
            $campaignId,
            null, // publishTargetId عمداً null است
            $socialLinkId,
            $startDate,
            $endDate
        );

        $sql = "
        SELECT 
            COALESCE(pt.name, 'نامشخص') AS label,
            COUNT(c.id) AS click_count
        FROM " . self::CLICKS_TABLE . " c
        LEFT JOIN " . self::TARGETS_TABLE . " pt ON pt.id = c.publish_target_id
        $whereSql
        GROUP BY c.publish_target_id, pt.name
        ORDER BY click_count DESC
    ";

        return fetch_all($sql, $params);
    }

    /**
     * --------------------------------------------------------------------------
     * Summary
     * --------------------------------------------------------------------------
     */
    private function getSummary(
        ?int $campaignId,
        ?int $publishTargetId,
        ?int $socialLinkId,
        ?string $startDate,
        ?string $endDate
    ): array {

        [$whereSql, $params] = $this->buildFilters(
            $campaignId,
            $publishTargetId,
            $socialLinkId,
            $startDate,
            $endDate
        );


        /*
        |--------------------------------------------------------------------------
        | کل کلیک‌ها
        |--------------------------------------------------------------------------
        */

        $totalRow = fetch_one(
            "
            SELECT
                COUNT(*) AS total
            FROM " . self::CLICKS_TABLE . "
            $whereSql
            ",
            $params
        );


        /*
        |--------------------------------------------------------------------------
        | کلیک امروز
        |--------------------------------------------------------------------------
        */

        $todayCondition = $this->appendCondition(
            $whereSql,
            'DATE(click_time) = CURDATE()'
        );

        $todayRow = fetch_one(
            "
            SELECT
                COUNT(*) AS total
            FROM " . self::CLICKS_TABLE . "
            $todayCondition
            ",
            $params
        );


        /*
        |--------------------------------------------------------------------------
        | کلیک هفت روز اخیر
        |--------------------------------------------------------------------------
        */

        $weekCondition = $this->appendCondition(
            $whereSql,
            'click_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)'
        );

        $weekRow = fetch_one(
            "
            SELECT
                COUNT(*) AS total
            FROM " . self::CLICKS_TABLE . "
            $weekCondition
            ",
            $params
        );


        /*
        |--------------------------------------------------------------------------
        | بازدیدکنندگان یکتا
        |--------------------------------------------------------------------------
        |
        | فعلاً بر اساس IP محاسبه می‌شود.
        |
        */

        $uniqueIpRow = fetch_one(
            "
            SELECT
                COUNT(
                    DISTINCT NULLIF(
                        TRIM(ip_address),
                        ''
                    )
                ) AS total
            FROM " . self::CLICKS_TABLE . "
            $whereSql
            ",
            $params
        );


        return [

            'total_clicks' => (int)(
                $totalRow['total'] ?? 0
            ),

            'unique_visitors' => (int)(
                $uniqueIpRow['total'] ?? 0
            ),

            'today_clicks' => (int)(
                $todayRow['total'] ?? 0
            ),

            'week_clicks' => (int)(
                $weekRow['total'] ?? 0
            ),
        ];
    }


    /**
     * --------------------------------------------------------------------------
     * کلیک‌ها بر اساس تاریخ
     * --------------------------------------------------------------------------
     */
    private function getClicksByDate(
        ?int $campaignId,
        ?int $publishTargetId,
        ?int $socialLinkId,
        ?string $startDate,
        ?string $endDate
    ): array {

        [$whereSql, $params] = $this->buildFilters(
            $campaignId,
            $publishTargetId,
            $socialLinkId,
            $startDate,
            $endDate
        );


        return fetch_all(
            "
            SELECT
                DATE(click_time) AS click_date,
                COUNT(*) AS click_count
            FROM " . self::CLICKS_TABLE . "
            $whereSql
            GROUP BY DATE(click_time)
            ORDER BY click_date ASC
            ",
            $params
        );
    }


    /**
     * --------------------------------------------------------------------------
     * آمار گروه‌بندی شده
     * --------------------------------------------------------------------------
     */
    private function getGroupedStats(
        string $column,
        ?int $campaignId,
        ?int $publishTargetId,
        ?int $socialLinkId,
        ?string $startDate,
        ?string $endDate
    ): array {

        /*
        |--------------------------------------------------------------------------
        | ستون‌های مجاز
        |--------------------------------------------------------------------------
        */

        $allowedColumns = [

            'device_type',
            'os',
            'browser',
            'country',

        ];


        /*
        |--------------------------------------------------------------------------
        | جلوگیری از SQL Injection
        |--------------------------------------------------------------------------
        */

        if (!in_array(
            $column,
            $allowedColumns,
            true
        )) {
            return [];
        }


        [$whereSql, $params] = $this->buildFilters(
            $campaignId,
            $publishTargetId,
            $socialLinkId,
            $startDate,
            $endDate
        );


        $condition = $this->appendCondition(
            $whereSql,
            "
            $column IS NOT NULL
            AND TRIM($column) <> ''
            "
        );


        return fetch_all(
            "
            SELECT
                NULLIF(
                    TRIM($column),
                    ''
                ) AS label,

                COUNT(*) AS click_count

            FROM " . self::CLICKS_TABLE . "

            $condition

            GROUP BY $column

            ORDER BY click_count DESC
            ",
            $params
        );
    }

    public function getCountries(): void
    {
        $rows = fetch_all("
        SELECT 
            country,
            COUNT(*) AS clicks
        FROM clicks
        WHERE country IS NOT NULL
          AND country <> ''
        GROUP BY country
        ORDER BY clicks DESC
    ");

        sendJsonResponse([
            'success' => true,
            'countries' => $rows
        ]);
    }
    /**
     * --------------------------------------------------------------------------
     * دریافت جزئیات کلیک‌ها
     * --------------------------------------------------------------------------
     *
     * حداکثر 500 رکورد آخر نمایش داده می‌شود.
     */
    private function getClicks(
        ?int $campaignId,
        ?int $publishTargetId,
        ?int $socialLinkId,
        ?string $startDate,
        ?string $endDate
    ): array {

        [$whereSql, $params] = $this->buildFilters(
            $campaignId,
            $publishTargetId,
            $socialLinkId,
            $startDate,
            $endDate
        );


        return fetch_all(
            "
            SELECT

                c.id,

                c.click_time,

                c.ip_address,

                c.user_agent,

                c.device_type,

                c.os,

                c.browser,

                c.country,

                c.branch_id,


                /* کمپین */

                cp.name AS campaign_name,

                cp.tracking_code AS campaign_tracking_code,


                /* محل انتشار */

                pt.name AS publish_target_name,

                pt.tracking_code AS publish_target_tracking_code,


                /* لینک */

                sl.short_code,

                sl.link_value,

                sl.description AS social_link_description,


                /* شعبه */

                b.branch_name,

                b.branch_number

            FROM " . self::CLICKS_TABLE . " c


            LEFT JOIN " . self::CAMPAIGNS_TABLE . " cp
                ON cp.id = c.campaign_id


            LEFT JOIN " . self::TARGETS_TABLE . " pt
                ON pt.id = c.publish_target_id


            LEFT JOIN " . self::LINKS_TABLE . " sl
                ON sl.id = c.social_link_id


            LEFT JOIN " . self::BRANCHES_TABLE . " b
                ON b.id = c.branch_id


            $whereSql


            ORDER BY
                c.click_time DESC


            LIMIT 500
            ",
            $params
        );
    }


    /**
     * --------------------------------------------------------------------------
     * ساخت WHERE داینامیک
     * --------------------------------------------------------------------------
     *
     * تمام فیلترها اختیاری هستند.
     */
    private function buildFilters(
        ?int $campaignId,
        ?int $publishTargetId,
        ?int $socialLinkId,
        ?string $startDate = null,
        ?string $endDate = null
    ): array {

        $where = [];

        $params = [];


        /*
        |--------------------------------------------------------------------------
        | کمپین
        |--------------------------------------------------------------------------
        */

        if ($campaignId !== null) {

            $where[] = 'campaign_id = ?';

            $params[] = $campaignId;
        }


        /*
        |--------------------------------------------------------------------------
        | محل انتشار
        |--------------------------------------------------------------------------
        */

        if ($publishTargetId !== null) {

            $where[] = 'publish_target_id = ?';

            $params[] = $publishTargetId;
        }


        /*
        |--------------------------------------------------------------------------
        | لینک
        |--------------------------------------------------------------------------
        */

        if ($socialLinkId !== null) {

            $where[] = 'social_link_id = ?';

            $params[] = $socialLinkId;
        }


        /*
        |--------------------------------------------------------------------------
        | تاریخ شروع
        |--------------------------------------------------------------------------
        |
        | از ابتدای روز شروع
        |
        */

        if ($startDate !== null) {

            $where[] = 'click_time >= ?';

            $params[] = $startDate . ' 00:00:00';
        }


        /*
        |--------------------------------------------------------------------------
        | تاریخ پایان
        |--------------------------------------------------------------------------
        |
        | تا انتهای روز پایان
        |
        | به جای 23:59:59 از روز بعد استفاده شده تا میلی‌ثانیه/ثانیه
        | از دست نرود.
        |
        */

        if ($endDate !== null) {

            $nextDay = date(
                'Y-m-d',
                strtotime($endDate . ' +1 day')
            );

            $where[] = 'click_time < ?';

            $params[] = $nextDay . ' 00:00:00';
        }


        /*
        |--------------------------------------------------------------------------
        | بدون فیلتر
        |--------------------------------------------------------------------------
        */

        if (empty($where)) {

            return [
                '',
                []
            ];
        }


        /*
        |--------------------------------------------------------------------------
        | خروجی
        |--------------------------------------------------------------------------
        */

        return [

            'WHERE ' . implode(
                ' AND ',
                $where
            ),

            $params

        ];
    }


    /**
     * --------------------------------------------------------------------------
     * اضافه کردن شرط به WHERE موجود
     * --------------------------------------------------------------------------
     */
    private function appendCondition(
        string $whereSql,
        string $condition
    ): string {

        $condition = trim($condition);


        if ($whereSql === '') {

            return 'WHERE ' . $condition;
        }


        return $whereSql .
            ' AND ' .
            $condition;
    }


    /**
     * --------------------------------------------------------------------------
     * دریافت ID اختیاری از GET
     * --------------------------------------------------------------------------
     */
    private function getNullableInt(string $key): ?int
    {

        if (!isset($_GET[$key])) {

            return null;
        }


        $value = filter_var(
            $_GET[$key],
            FILTER_VALIDATE_INT
        );


        if (
            $value === false ||
            $value < 1
        ) {

            return null;
        }


        return (int)$value;
    }


    /**
     * --------------------------------------------------------------------------
     * دریافت تاریخ معتبر از GET
     * --------------------------------------------------------------------------
     *
     * فرمت مورد انتظار:
     *
     * YYYY-MM-DD
     */
    private function getDateFilter(
        string $key
    ): ?string {

        if (!isset($_GET[$key])) {

            return null;
        }


        $value = trim(
            (string)$_GET[$key]
        );


        if ($value === '') {

            return null;
        }


        $date = DateTime::createFromFormat(
            'Y-m-d',
            $value
        );


        if (
            !$date ||
            $date->format('Y-m-d') !== $value
        ) {

            return null;
        }


        return $value;
    }
}
