<?php

declare(strict_types=1);

require_once __DIR__ . '/DashboardRegistry.php';

/**
 * داده‌ی داشبوردها: دسترسی شعب، تخصیص نقش، بازه‌ی ماه شمسی و منبع داده‌ی هر ویجت.
 * هر ویجت یک متد widget_<key> دارد که آرایه‌ی آماده‌ی JSON برمی‌گرداند.
 */
final class DashboardService
{
    private const MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    private const DISPATCH_STATUS = [
        'queued' => 'در صف', 'processing' => 'در حال پردازش', 'submitted' => 'ارسال‌شده',
        'checking' => 'در حال بررسی گزارش', 'completed' => 'تکمیل‌شده', 'partial' => 'ناقص', 'failed' => 'ناموفق',
    ];
    private const COLORS = ['#2563eb', '#16a34a', '#f59e0b', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#65a30d'];

    private mysqli $db;
    private int $userId;
    private ?array $branchCache = null;

    public function __construct(mysqli $db, ?int $userId = null)
    {
        $this->db = $db;
        $this->userId = $userId ?? (int)($_SESSION['user_id'] ?? 0);
    }

    /* ------------------------------------------------------------------ دسترسی */

    public function isManager(): bool
    {
        return $this->hasFullAccess() || (function_exists('can') && can('manage_dashboards'));
    }

    private function hasFullAccess(): bool
    {
        return function_exists('has_full_system_access') && has_full_system_access();
    }

    /** شعب مجاز: شعب کاربر + شعب استان‌های کاربر (دسترسی کامل: همه‌ی شعب فعال). */
    public function accessibleBranches(): array
    {
        if ($this->branchCache !== null) return $this->branchCache;
        if ($this->hasFullAccess()) {
            return $this->branchCache = $this->all('SELECT id, branch_name, region_id FROM branches WHERE is_active = 1 ORDER BY branch_name');
        }
        return $this->branchCache = $this->all(
            "SELECT b.id, b.branch_name, b.region_id
             FROM branches b
             WHERE b.is_active = 1
               AND (
                    b.id IN (SELECT branch_id FROM user_branches WHERE user_id = ?)
                 OR b.id = (SELECT user_branch_id FROM users WHERE id = ?)
                 OR b.region_id IN (SELECT region_id FROM user_regions WHERE user_id = ?)
               )
             ORDER BY b.branch_name",
            [$this->userId, $this->userId, $this->userId]
        );
    }

    /** داشبوردهای فعالِ قابل‌مشاهده؛ مدیر همه را می‌بیند، بقیه فقط آنچه به نقششان تخصیص یافته. */
    public function dashboardsForUser(): array
    {
        if ($this->isManager()) {
            return $this->all('SELECT * FROM dashboards WHERE is_active = 1 ORDER BY sort_order, id');
        }
        return $this->all(
            "SELECT d.* FROM dashboards d
             INNER JOIN dashboard_roles dr ON dr.dashboard_id = d.id
             INNER JOIN users u ON u.role_id = dr.role_id AND u.id = ?
             WHERE d.is_active = 1
             GROUP BY d.id
             ORDER BY d.sort_order, d.id",
            [$this->userId]
        );
    }

    /** ویجت‌های یک داشبورد؛ کلیدهای نامعتبر حذف می‌شوند. */
    public static function widgetsOf(array $dashboard): array
    {
        $decoded = json_decode((string)($dashboard['widgets_json'] ?? '[]'), true);
        $widgets = [];
        foreach (is_array($decoded) ? $decoded : [] as $item) {
            $key = (string)($item['key'] ?? '');
            $meta = DashboardRegistry::get($key);
            if (!$meta) continue;
            $w = (int)($item['w'] ?? $meta['w']);
            $widgets[] = ['key' => $key, 'w' => isset(DashboardRegistry::WIDTHS[$w]) ? $w : $meta['w'], 'title' => $meta['title'], 'type' => $meta['type']];
        }
        return $widgets;
    }

    /* ------------------------------------------------------------------ بازه */

    public static function currentJalaliMonth(): array
    {
        [$jy, $jm] = array_map('intval', explode('/', jdate('Y/n', time(), '', 'Asia/Tehran', 'en')));
        return [$jy, $jm];
    }

    public static function monthName(int $jm): string
    {
        return self::MONTHS[$jm - 1] ?? '';
    }

    public static function period(int $jy, int $jm): array
    {
        [$gy, $gm, $gd] = jalali_to_gregorian($jy, $jm, 1);
        $start = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $gy, $gm, $gd));
        [$ny, $nm] = $jm === 12 ? [$jy + 1, 1] : [$jy, $jm + 1];
        [$ey, $em, $ed] = jalali_to_gregorian($ny, $nm, 1);
        $end = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $ey, $em, $ed));
        $days = (int)$start->diff($end)->days;

        $dates = [];
        for ($i = 0; $i < $days; $i++) $dates[] = $start->modify("+{$i} day")->format('Y-m-d');

        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Tehran')))->format('Y-m-d');
        return [
            'jy' => $jy, 'jm' => $jm, 'month_name' => self::monthName($jm),
            'start' => $start->format('Y-m-d') . ' 00:00:00',
            'end' => $end->format('Y-m-d') . ' 00:00:00',
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'days' => $days,
            'dates' => $dates,
            'labels' => range(1, $days),
            'first_offset' => ((int)$start->format('N') + 1) % 7, // شنبه = 0
            'today' => in_array($today, $dates, true) ? $today : null,
        ];
    }

    /* ------------------------------------------------------------------ ساخت داده */

    public function build(array $widgetKeys, int $jy, int $jm, ?int $branchId): array
    {
        $period = self::period($jy, $jm);
        $branches = $this->accessibleBranches();
        if ($branchId !== null) {
            $branches = array_values(array_filter($branches, static fn(array $b): bool => (int)$b['id'] === $branchId));
        }
        $ctx = [
            'period' => $period,
            'start' => $period['start'],
            'end' => $period['end'],
            'branches' => $branches,
            'branch_ids' => array_map(static fn(array $b): int => (int)$b['id'], $branches),
            'region_ids' => array_values(array_unique(array_filter(array_map(static fn(array $b): int => (int)($b['region_id'] ?? 0), $branches)))),
        ];

        $widgets = [];
        foreach (array_unique($widgetKeys) as $key) {
            if (!DashboardRegistry::has($key)) continue;
            try {
                $widgets[$key] = $this->{'widget_' . $key}($ctx);
            } catch (Throwable $e) {
                error_log('[Dashboard ' . $key . '] ' . $e->getMessage());
                $widgets[$key] = ['kind' => 'error', 'message' => 'دریافت داده‌ی این بخش ناموفق بود.'];
            }
        }

        return [
            'period' => ['jy' => $jy, 'jm' => $jm, 'month_name' => $period['month_name'], 'days' => $period['days'], 'today' => $period['today']],
            'branch_count' => count($branches),
            'widgets' => $widgets,
        ];
    }

    /* ------------------------------------------------------------------ دکمه‌های میان‌بر */

    /** دکمه‌ی افزودن مشتری: صفحه‌ی مشتریان را با مودال «افزودن مشتری» باز می‌کند. */
    private function widget_action_add_customer(array $c): array
    {
        $allowed = !function_exists('can') || (can('view_customers') && can('create_customer'));
        return [
            'kind' => 'action',
            'buttons' => $allowed ? [['label' => 'افزودن مشتری', 'url' => '/customers?add=1', 'icon' => 'fa-user-plus', 'tone' => 'primary']] : [],
            'note' => $allowed ? '' : 'برای افزودن مشتری مجوز لازم را ندارید.',
        ];
    }

    /** ژورنی که آخرین رکوردش «تماس ورودی بی‌پاسخ» است؛ یعنی بعد از آن نه پاسخی بوده و نه تماس خروجی. */
    private const JOURNEY_LAST_MISSED_SQL = "EXISTS (
        SELECT 1 FROM call_journey_items cji
        WHERE cji.journey_id = cj.id AND cji.relation_type = 'UNANSWERED_INBOUND'
          AND NOT EXISTS (
              SELECT 1 FROM call_journey_items later
              WHERE later.journey_id = cji.journey_id
                AND (later.sequence_no > cji.sequence_no OR (later.sequence_no = cji.sequence_no AND later.id > cji.id))
          )
    )";

    /* ------------------------------------------------------------------ کارت‌ها */

    /**
     * ژورنی‌های شعبه‌ها با وضعیت:
     *  - queue: ژورنی باز که آخرین رکوردش تماس ورودی بی‌پاسخ است و مهلت ۷۲ ساعته‌اش نگذشته (باید به مشتری زنگ زد)
     *  - lost : همان حالت ولی مهلت گذشته یا ژورنی بسته/منقضی شده (از دست رفته)
     *  - done : آخرین رکورد تماس پاسخ‌داده‌شده یا تماس خروجی شعبه است (پاسخ داده/پیگیری شده)
     * «کل تماس‌ها» = همه‌ی ژورنی‌هایی که مشتری حداقل یک بار زنگ زده؛ در ماه جاری ژورنی‌های هنوز-منتظر
     * که از ماه قبل مانده‌اند هم شمرده می‌شوند.
     *
     * @return array{0:string,1:array} [SQL جدول مشتق‌شده با ستون state، پارامترها]
     */
    private function classifiedJourneys(array $c): array
    {
        $waiting = "(cj.status = 'OPEN' AND cj.expires_at > NOW() AND " . self::JOURNEY_LAST_MISSED_SQL . ")";
        $inMonth = '(cj.started_at >= ? AND cj.started_at < ?' . ($c['period']['today'] !== null ? " OR {$waiting}" : '') . ')';
        $sql = "SELECT cj.id, cj.branch_id, cj.started_at,
                       CASE WHEN " . self::JOURNEY_LAST_MISSED_SQL . "
                            THEN (CASE WHEN {$waiting} THEN 'queue' ELSE 'lost' END)
                            ELSE 'done' END AS state
                FROM call_journeys cj
                WHERE cj.branch_id IN ({$this->ph($c['branch_ids'])}) AND cj.incoming_count > 0 AND {$inMonth}";
        return [$sql, [...$c['branch_ids'], $c['start'], $c['end']]];
    }

    /** مدت باقی‌مانده تا پایان مهلت ژورنی، مثلاً «۴۲ ساعت و ۱۰ دقیقه». */
    private function remaining(?string $expiresAt): string
    {
        $seconds = $expiresAt ? strtotime($expiresAt) - time() : 0;
        if ($seconds <= 0) return 'منقضی شد';
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        return tr_num(($hours > 0 ? $hours . ' ساعت و ' : '') . $minutes . ' دقیقه', 'fa');
    }


    /** کارت تماس‌ها: کل ژورنی‌ها، در صف پیگیری، از دست رفته و پاسخ داده/پیگیری‌شده (همه از call_journeys). */
    private function widget_card_calls(array $c): array
    {
        [$journeys, $params] = $this->classifiedJourneys($c);
        $r = $this->one(
            "SELECT COUNT(*) AS total, COALESCE(SUM(state = 'queue'),0) AS queue,
                    COALESCE(SUM(state = 'lost'),0) AS lost, COALESCE(SUM(state = 'done'),0) AS done
             FROM ({$journeys}) t",
            $params
        );
        return [
            'kind' => 'card', 'value' => (int)$r['total'], 'caption' => 'کل تماس‌ها در ماه', 'tone' => 'primary',
            'hint' => 'هر ژورنی = تماس‌های یک مشتری با شعبه تا ۷۲ ساعت؛ کل ژورنی‌هایی که مشتری در این ماه با شعبه تماس گرفته است.',
            'parts' => [
                ['label' => 'در صف پیگیری', 'value' => (int)$r['queue'], 'tone' => 'warning', 'hint' => 'ژورنی باز که آخرین تماس مشتری بی‌پاسخ مانده و مهلت ۷۲ ساعته‌اش نگذشته؛ باید به مشتری زنگ زد.'],
                ['label' => 'از دست رفته', 'value' => (int)$r['lost'], 'tone' => 'danger', 'hint' => 'ژورنی بی‌پاسخ که مهلتش گذشته و پیگیری نشده است.'],
                ['label' => 'پاسخ داده/پیگیری‌شده', 'value' => (int)$r['done'], 'tone' => 'success', 'hint' => 'آخرین رکورد ژورنی تماس پاسخ‌داده‌شده یا تماس خروجی شعبه به مشتری است.'],
            ],
        ];
    }

    private function widget_card_sales(array $c): array
    {
        $r = $this->one(
            "SELECT COUNT(*) AS total_rows,
                    COALESCE(SUM(CASE WHEN sale_date >= ? AND sale_date < ? THEN amount END),0) AS amount,
                    COALESCE(SUM(CASE WHEN sale_date >= ? AND sale_date < ? THEN invoice_count END),0) AS invoices
             FROM branch_sales WHERE branch_id IN ({$this->ph($c['branch_ids'])})",
            [$c['period']['start_date'], $c['period']['end_date'], $c['period']['start_date'], $c['period']['end_date'], ...$c['branch_ids']]
        );
        if ((int)$r['total_rows'] === 0) {
            return ['kind' => 'card', 'pending' => true, 'caption' => 'فروش کل ماه', 'note' => 'پس از اتصال سیستم فروش نمایش داده می‌شود.'];
        }
        return ['kind' => 'card', 'value' => (int)$r['amount'], 'unit' => 'ریال', 'caption' => 'فروش کل ماه', 'tone' => 'success', 'parts' => [
            ['label' => 'تعداد فاکتور', 'value' => (int)$r['invoices'], 'tone' => 'muted'],
        ]];
    }

    private function widget_card_customers_orders(array $c): array
    {
        $cust = $this->one(
            "SELECT COUNT(*) AS n FROM customers_tb
             WHERE deleted_at IS NULL AND customer_branch_id IN ({$this->ph($c['branch_ids'])})
               AND created_at >= ? AND created_at < ?",
            [...$c['branch_ids'], $c['start'], $c['end']]
        );
        $orders = $this->one(
            "SELECT COUNT(*) AS n FROM orders_tb o LEFT JOIN customers_tb cu ON cu.id = o.customer_id
             WHERE o.deleted_at IS NULL AND COALESCE(o.created_branch_id, cu.customer_branch_id) IN ({$this->ph($c['branch_ids'])})
               AND o.created_at >= ? AND o.created_at < ?",
            [...$c['branch_ids'], $c['start'], $c['end']]
        );
        return ['kind' => 'card', 'value' => (int)$cust['n'], 'caption' => 'مشتری جدید در ماه', 'tone' => 'primary', 'parts' => [
            ['label' => 'سفارش ثبت‌شده', 'value' => (int)$orders['n'], 'tone' => 'success'],
        ]];
    }

    private function widget_card_contracts(array $c): array
    {
        $r = $this->one(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(end_date IS NOT NULL AND end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)),0) AS soon
             FROM contracts
             WHERE contract_type = 'provincial' AND status = 'active' AND region_id IN ({$this->ph($c['region_ids'])})
               AND (end_date IS NULL OR end_date >= CURDATE())",
            [...$c['region_ids']]
        );
        return ['kind' => 'card', 'value' => (int)$r['total'], 'caption' => 'قرارداد فعال استانی', 'tone' => 'primary', 'parts' => [
            ['label' => 'کمتر از ۳۰ روز تا پایان', 'value' => (int)$r['soon'], 'tone' => 'warning'],
        ]];
    }

    /* ------------------------------------------------------------------ نمودارها */

    private function widget_chart_customers_orders(array $c): array
    {
        $cust = $this->all(
            "SELECT DATE(created_at) AS d, COUNT(*) AS n FROM customers_tb
             WHERE deleted_at IS NULL AND customer_branch_id IN ({$this->ph($c['branch_ids'])})
               AND created_at >= ? AND created_at < ? GROUP BY d",
            [...$c['branch_ids'], $c['start'], $c['end']]
        );
        $orders = $this->all(
            "SELECT DATE(o.created_at) AS d, COUNT(*) AS n FROM orders_tb o LEFT JOIN customers_tb cu ON cu.id = o.customer_id
             WHERE o.deleted_at IS NULL AND COALESCE(o.created_branch_id, cu.customer_branch_id) IN ({$this->ph($c['branch_ids'])})
               AND o.created_at >= ? AND o.created_at < ? GROUP BY d",
            [...$c['branch_ids'], $c['start'], $c['end']]
        );
        return $this->chart('bar', $c, [
            ['label' => 'مشتریان جدید', 'data' => $this->daily($cust, $c['period']), 'color' => self::COLORS[0]],
            ['label' => 'سفارشات', 'data' => $this->daily($orders, $c['period']), 'color' => self::COLORS[1]],
        ]);
    }

    /** نمودار روزانه‌ی ژورنی‌ها (به تاریخ شروع ژورنی) به تفکیک وضعیت. */
    private function widget_chart_inbound_calls(array $c): array
    {
        [$journeys, $params] = $this->classifiedJourneys($c);
        $rows = $this->all(
            "SELECT DATE(started_at) AS d, SUM(state = 'done') AS done, SUM(state = 'queue') AS queue, SUM(state = 'lost') AS lost
             FROM ({$journeys}) t GROUP BY d",
            $params
        );
        return $this->chart('bar', $c, [
            ['label' => 'پاسخ داده/پیگیری‌شده', 'data' => $this->daily($rows, $c['period'], 'done'), 'color' => self::COLORS[1]],
            ['label' => 'در صف پیگیری', 'data' => $this->daily($rows, $c['period'], 'queue'), 'color' => self::COLORS[2]],
            ['label' => 'از دست رفته', 'data' => $this->daily($rows, $c['period'], 'lost'), 'color' => self::COLORS[3]],
        ], true);
    }

    private function widget_chart_events(array $c): array
    {
        [$scopeSql, $scopeParams] = $this->eventScope($c);
        $rows = $this->all(
            "SELECT DATE(e.occurred_at) AS d, COUNT(*) AS n FROM events e
             WHERE e.deleted_at IS NULL AND {$scopeSql} AND e.occurred_at >= ? AND e.occurred_at < ? GROUP BY d",
            [...$scopeParams, $c['start'], $c['end']]
        );
        return $this->chart('bar', $c, [['label' => 'ایونت', 'data' => $this->daily($rows, $c['period']), 'color' => self::COLORS[4]]]);
    }

    private function widget_chart_club_additions(array $c): array
    {
        // مشتریانی که در همان روز ساخته شده‌اند و به یک شماره‌ی بانک مخاطبان متصل‌اند (عضو باشگاه شده‌اند)
        $rows = $this->all(
            "SELECT DATE(cu.created_at) AS d, COUNT(*) AS n FROM customers_tb cu
             WHERE cu.deleted_at IS NULL AND cu.customer_branch_id IN ({$this->ph($c['branch_ids'])})
               AND cu.created_at >= ? AND cu.created_at < ?
               AND EXISTS (SELECT 1 FROM sms_bulk_numbers n WHERE n.customer_id = cu.id AND n.contact_status = 'in_club')
             GROUP BY d",
            [...$c['branch_ids'], $c['start'], $c['end']]
        );
        return $this->chart('line', $c, [['label' => 'افزوده‌شده به باشگاه', 'data' => $this->daily($rows, $c['period']), 'color' => self::COLORS[5]]]);
    }

    private function widget_chart_bulk_sms(array $c): array
    {
        [$scopeSql, $scopeParams] = $this->dispatchScope($c);
        $rows = $this->all(
            "SELECT DATE(COALESCE(d.started_at, d.scheduled_at, d.created_at)) AS d,
                    COALESCE(SUM(d.submitted_count),0) AS sub, COALESCE(SUM(d.delivered_count),0) AS del
             FROM sms_bulk_dispatches d LEFT JOIN sms_bulk_organizations so ON so.id = d.organization_id
             WHERE d.status NOT IN ('draft','cancelled') AND {$scopeSql}
               AND COALESCE(d.started_at, d.scheduled_at, d.created_at) >= ? AND COALESCE(d.started_at, d.scheduled_at, d.created_at) < ?
             GROUP BY d",
            [...$scopeParams, $c['start'], $c['end']]
        );
        return $this->chart('bar', $c, [
            ['label' => 'ارسال‌شده', 'data' => $this->daily($rows, $c['period'], 'sub'), 'color' => self::COLORS[0]],
            ['label' => 'تحویل‌شده', 'data' => $this->daily($rows, $c['period'], 'del'), 'color' => self::COLORS[1]],
        ]);
    }

    private function widget_chart_sales(array $c): array
    {
        $rows = $this->all(
            "SELECT sale_date AS d, SUM(amount) AS n FROM branch_sales
             WHERE branch_id IN ({$this->ph($c['branch_ids'])}) AND sale_date >= ? AND sale_date < ? GROUP BY d",
            [...$c['branch_ids'], $c['period']['start_date'], $c['period']['end_date']]
        );
        $exists = $this->one("SELECT COUNT(*) AS n FROM branch_sales WHERE branch_id IN ({$this->ph($c['branch_ids'])})", [...$c['branch_ids']]);
        if ((int)$exists['n'] === 0) {
            return ['kind' => 'chart', 'pending' => true, 'note' => 'پس از اتصال سیستم فروش نمایش داده می‌شود.'];
        }
        return $this->chart('line', $c, [['label' => 'فروش (ریال)', 'data' => $this->daily($rows, $c['period']), 'color' => self::COLORS[1]]]);
    }

    private function widget_chart_orders_by_status(array $c): array
    {
        $rows = $this->all(
            "SELECT COALESCE(os.status_name, 'نامشخص') AS label, COUNT(*) AS n
             FROM orders_tb o LEFT JOIN customers_tb cu ON cu.id = o.customer_id LEFT JOIN order_statuses os ON os.id = o.order_status_id
             WHERE o.deleted_at IS NULL AND COALESCE(o.created_branch_id, cu.customer_branch_id) IN ({$this->ph($c['branch_ids'])})
               AND o.created_at >= ? AND o.created_at < ?
             GROUP BY os.id, os.status_name ORDER BY n DESC",
            [...$c['branch_ids'], $c['start'], $c['end']]
        );
        return $this->pie($rows);
    }

    private function widget_chart_customer_sources(array $c): array
    {
        $rows = $this->all(
            "SELECT COALESCE(i.source_name, 'نامشخص') AS label, COUNT(*) AS n
             FROM customers_tb cu LEFT JOIN information_sources i ON i.id = cu.information_source_id
             WHERE cu.deleted_at IS NULL AND cu.customer_branch_id IN ({$this->ph($c['branch_ids'])})
               AND cu.created_at >= ? AND cu.created_at < ?
             GROUP BY i.id, i.source_name ORDER BY n DESC",
            [...$c['branch_ids'], $c['start'], $c['end']]
        );
        return $this->pie($rows);
    }

    private function widget_chart_visit_reasons(array $c): array
    {
        return $this->pie($this->visitBreakdown($c, 'visit_reason_id', 'visit_reasons', 'reason_name'));
    }

    private function widget_chart_visit_results(array $c): array
    {
        return $this->pie($this->visitBreakdown($c, 'visit_result_id', 'visit_results', 'result_name'));
    }

    /** نام جدول و ستون‌ها فقط از دو متد بالا می‌آیند. */
    private function visitBreakdown(array $c, string $column, string $table, string $title): array
    {
        return $this->all(
            "SELECT COALESCE(x.$title, 'ثبت نشده') AS label, COUNT(*) AS n
             FROM customers_tb cu LEFT JOIN $table x ON x.id = cu.$column
             WHERE cu.deleted_at IS NULL AND cu.customer_branch_id IN ({$this->ph($c['branch_ids'])})
               AND cu.created_at >= ? AND cu.created_at < ?
             GROUP BY x.id, x.$title ORDER BY n DESC",
            [...$c['branch_ids'], $c['start'], $c['end']]
        );
    }

    /** علاقه‌مندی‌ها وضعیت فعلی اعضا هستند و به ماه انتخابی وابسته نیستند. */
    private function widget_chart_interest_topics(array $c): array
    {
        return $this->pie($this->all(
            "SELECT t.title AS label, COUNT(*) AS n
             FROM contact_interests i
             JOIN interest_topics t ON t.id = i.topic_id
             JOIN customers_tb cu ON cu.id = i.contact_id
             WHERE cu.deleted_at IS NULL AND cu.customer_branch_id IN ({$this->ph($c['branch_ids'])})
             GROUP BY t.id, t.title ORDER BY n DESC",
            [...$c['branch_ids']]
        ));
    }

    private function widget_list_interest_categories(array $c): array
    {
        $rows = $this->all(
            "SELECT k.category_name AS title, COUNT(*) AS n
             FROM contact_category_interests i
             JOIN categories k ON k.id = i.category_id
             JOIN customers_tb cu ON cu.id = i.contact_id
             WHERE cu.deleted_at IS NULL AND cu.customer_branch_id IN ({$this->ph($c['branch_ids'])})
             GROUP BY k.id, k.category_name ORDER BY n DESC, k.category_name LIMIT 10",
            [...$c['branch_ids']]
        );

        return ['kind' => 'list', 'columns' => ['ردیف', 'دسته کالا', 'علاقه‌مندان'], 'align' => ['num', '', 'num'], 'rows' => array_map(
            static fn(array $r, int $i): array => [$i + 1, $r['title'], (int) $r['n']],
            $rows,
            array_keys($rows)
        )];
    }

    /* ------------------------------------------------------------------ لیست‌ها */

    private function widget_list_sales_by_org(array $c): array
    {
        $exists = $this->one("SELECT COUNT(*) AS n FROM branch_sales WHERE branch_id IN ({$this->ph($c['branch_ids'])})", [...$c['branch_ids']]);
        if ((int)$exists['n'] === 0) {
            return ['kind' => 'list', 'pending' => true, 'note' => 'پس از اتصال سیستم فروش نمایش داده می‌شود.'];
        }
        $rows = $this->all(
            "SELECT CASE WHEN organization_name = '' THEN 'بدون سازمان' ELSE organization_name END AS org,
                    SUM(amount) AS amount, SUM(invoice_count) AS invoices
             FROM branch_sales
             WHERE branch_id IN ({$this->ph($c['branch_ids'])}) AND sale_date >= ? AND sale_date < ?
             GROUP BY organization_name ORDER BY amount DESC LIMIT 50",
            [...$c['branch_ids'], $c['period']['start_date'], $c['period']['end_date']]
        );
        $total = array_sum(array_map(static fn(array $r): float => (float)$r['amount'], $rows));
        return ['kind' => 'list', 'columns' => ['سازمان', 'فروش (ریال)', 'فاکتور', 'سهم'], 'align' => ['', 'num', 'num', 'num'], 'rows' => array_map(
            static fn(array $r): array => [$r['org'], (int)$r['amount'], (int)$r['invoices'], $total > 0 ? round($r['amount'] / $total * 100, 1) . '٪' : '—'],
            $rows
        )];
    }

    /**
     * مشتریان منتظر تماس: ژورنی‌های باز که آخرین تماسشان بی‌پاسخ مانده و مهلت ۷۲ ساعته‌شان نگذشته.
     * این لیست «کار روز» است و به ماه انتخابی وابسته نیست؛ ردیف نزدیک‌تر به انقضا بالاتر است.
     */
    private function widget_list_missed_calls(array $c): array
    {
        $ids = $this->ph($c['branch_ids']);
        $rows = $this->all(
            "SELECT cj.customer_number, b.branch_name, cj.last_activity_at, cj.expires_at, cj.unanswered_count,
                    (SELECT cu.customer_name FROM customers_tb cu
                      WHERE cu.deleted_at IS NULL AND cu.customer_phone_number IN (cj.customer_number, CONCAT('0', RIGHT(cj.customer_number, 10)))
                      LIMIT 1) AS customer_name
             FROM call_journeys cj INNER JOIN branches b ON b.id = cj.branch_id
             WHERE cj.branch_id IN ({$ids}) AND cj.status = 'OPEN' AND cj.expires_at > NOW()
               AND " . self::JOURNEY_LAST_MISSED_SQL . "
             ORDER BY cj.expires_at ASC LIMIT 100",
            [...$c['branch_ids']]
        );

        $urgent = count(array_filter($rows, static fn(array $r): bool => strtotime((string)$r['expires_at']) - time() <= 86400));
        return [
            'kind' => 'list',
            'meta' => sprintf('%s مشتری منتظر تماس · %s مورد کمتر از ۲۴ ساعت تا انقضا', number_format(count($rows)), number_format($urgent)),
            'columns' => ['مشتری', 'شماره', 'شعبه', 'آخرین تماس بی‌پاسخ', 'تعداد بی‌پاسخ', 'مانده تا انقضا'],
            'align' => ['', 'ltr', '', '', 'num', ''],
            'rows' => array_map(fn(array $r): array => [
                $r['customer_name'] ?: '—',
                ['text' => $r['customer_number'], 'url' => 'tel:' . $r['customer_number']],
                $r['branch_name'], $this->fa($r['last_activity_at']), (int)$r['unanswered_count'], $this->remaining($r['expires_at']),
            ], $rows),
        ];
    }

    private function widget_list_events(array $c): array
    {
        [$scopeSql, $scopeParams] = $this->eventScope($c);
        $rows = $this->all(
            "SELECT e.id, e.title, e.event_type, e.occurred_at, b.branch_name
             FROM events e LEFT JOIN branches b ON b.id = e.branch_id
             WHERE e.deleted_at IS NULL AND {$scopeSql} AND e.occurred_at >= ? AND e.occurred_at < ?
             ORDER BY e.occurred_at DESC LIMIT 50",
            [...$scopeParams, $c['start'], $c['end']]
        );
        return ['kind' => 'list', 'columns' => ['عنوان', 'نوع', 'زمان', 'شعبه'], 'align' => ['', '', '', ''], 'rows' => array_map(fn(array $r): array => [
            ['text' => $r['title'], 'url' => '/events/detail?id=' . (int)$r['id']], $r['event_type'] ?: '—', $this->fa($r['occurred_at']), $r['branch_name'] ?: 'استانی',
        ], $rows)];
    }

    private function widget_list_campaigns(array $c): array
    {
        [$scopeSql, $scopeParams] = $this->dispatchScope($c);
        $rows = $this->all(
            "SELECT d.id, d.description, d.message_text, d.status, d.recipient_count, d.delivered_count,
                    COALESCE(d.started_at, d.scheduled_at, d.created_at) AS at_time,
                    (SELECT COUNT(*) FROM branch_sms_accounts x WHERE x.sms_account_id = d.sms_account_id AND x.is_active = 1) AS branch_owned
             FROM sms_bulk_dispatches d LEFT JOIN sms_bulk_organizations so ON so.id = d.organization_id
             WHERE d.status NOT IN ('draft','cancelled') AND {$scopeSql}
               AND COALESCE(d.started_at, d.scheduled_at, d.created_at) >= ? AND COALESCE(d.started_at, d.scheduled_at, d.created_at) < ?
             ORDER BY at_time DESC LIMIT 50",
            [...$scopeParams, $c['start'], $c['end']]
        );
        return ['kind' => 'list', 'columns' => ['کمپین', 'محدوده', 'وضعیت', 'گیرنده', 'تحویل', 'زمان'], 'align' => ['', '', '', 'num', 'num', ''], 'rows' => array_map(function (array $r): array {
            $title = trim((string)($r['description'] ?? '')) !== '' ? (string)$r['description'] : mb_substr((string)$r['message_text'], 0, 40) . '…';
            return [
                ['text' => $title, 'url' => '/bulk-sms/dispatch?id=' . (int)$r['id']],
                (int)$r['branch_owned'] > 0 ? 'شعبه' : 'استان',
                self::DISPATCH_STATUS[$r['status']] ?? $r['status'],
                (int)$r['recipient_count'], (int)$r['delivered_count'], $this->fa($r['at_time']),
            ];
        }, $rows)];
    }

    private function widget_list_branch_ranking(array $c): array
    {
        $ids = $c['branch_ids'];
        $rows = $this->all(
            "SELECT b.id, b.branch_name,
                (SELECT COUNT(*) FROM customers_tb cu WHERE cu.customer_branch_id = b.id AND cu.deleted_at IS NULL AND cu.created_at >= ? AND cu.created_at < ?) AS customers,
                (SELECT COUNT(*) FROM orders_tb o LEFT JOIN customers_tb cu2 ON cu2.id = o.customer_id
                   WHERE COALESCE(o.created_branch_id, cu2.customer_branch_id) = b.id AND o.deleted_at IS NULL AND o.created_at >= ? AND o.created_at < ?) AS orders
             FROM branches b WHERE b.id IN ({$this->ph($ids)}) ORDER BY customers DESC, b.branch_name",
            [$c['start'], $c['end'], $c['start'], $c['end'], ...$ids]
        );

        [$journeys, $params] = $this->classifiedJourneys($c);
        $calls = [];
        foreach ($this->all(
            "SELECT branch_id, COUNT(*) AS total, SUM(state = 'queue') AS queue, SUM(state = 'lost') AS lost FROM ({$journeys}) t GROUP BY branch_id",
            $params
        ) as $row) {
            $calls[(int)$row['branch_id']] = $row;
        }

        return ['kind' => 'list', 'columns' => ['شعبه', 'مشتری جدید', 'سفارش', 'کل تماس‌ها', 'در صف پیگیری', 'از دست رفته'], 'align' => ['', 'num', 'num', 'num', 'num', 'num'], 'rows' => array_map(
            static fn(array $r): array => [
                $r['branch_name'], (int)$r['customers'], (int)$r['orders'],
                (int)($calls[(int)$r['id']]['total'] ?? 0), (int)($calls[(int)$r['id']]['queue'] ?? 0), (int)($calls[(int)$r['id']]['lost'] ?? 0),
            ],
            $rows
        )];
    }

    private function widget_list_my_deadlines(array $c): array
    {
        $rows = $this->all(
            "SELECT DISTINCT t.id, t.title, t.task_kind, t.due_at
             FROM tasks t
             WHERE t.deleted_at IS NULL AND t.status IN ('active','awaiting_review') AND t.due_at IS NOT NULL
               AND t.due_at >= DATE_SUB(NOW(), INTERVAL 1 DAY) AND " . $this->taskVisibilitySql() . "
             ORDER BY t.due_at LIMIT 15",
            $this->taskVisibilityParams()
        );
        $labels = ['organizational' => 'تسک', 'personal_reminder' => 'یادآوری شخصی', 'branch_reminder' => 'یادآوری هم‌شعبه‌ای'];
        return ['kind' => 'list', 'columns' => ['عنوان', 'نوع', 'زمان'], 'align' => ['', '', ''], 'rows' => array_map(fn(array $r): array => [
            ['text' => $r['title'], 'url' => '/tasks/detail?id=' . (int)$r['id']], $labels[$r['task_kind']] ?? $r['task_kind'], $this->fa($r['due_at']),
        ], $rows)];
    }

    /* ------------------------------------------------------------------ تقویم */

    private function widget_calendar(array $c): array
    {
        $p = $c['period'];
        $items = [];
        $add = static function (string $dt, string $kind, string $title, string $url, bool $done = false) use (&$items): void {
            $items[] = ['date' => substr($dt, 0, 10), 'time' => substr($dt, 11, 5), 'kind' => $kind, 'title' => $title, 'url' => $url, 'done' => $done];
        };

        $eventRoleSql = '';
        $eventParams = [$this->userId, $this->userId];
        $roles = $this->descendantRoleIds();
        if ($roles) {
            $eventRoleSql = ' OR cr.role_id IN (' . $this->ph($roles) . ')';
            array_push($eventParams, ...$roles);
        }
        foreach ($this->all(
            "SELECT DISTINCT e.id, e.title, e.occurred_at FROM events e
             INNER JOIN users cr ON cr.id = e.creator_user_id
             LEFT JOIN event_participants ep ON ep.event_id = e.id
             WHERE e.deleted_at IS NULL AND e.occurred_at >= ? AND e.occurred_at < ?
               AND (e.creator_user_id = ? OR ep.user_id = ?{$eventRoleSql})",
            [$c['start'], $c['end'], ...$eventParams]
        ) as $r) {
            $add($r['occurred_at'], 'event', $r['title'], '/events/detail?id=' . (int)$r['id']);
        }

        foreach ($this->all(
            "SELECT DISTINCT t.id, t.title, t.task_kind, t.due_at, t.status FROM tasks t
             WHERE t.deleted_at IS NULL AND t.status NOT IN ('draft','cancelled')
               AND t.due_at >= ? AND t.due_at < ? AND " . $this->taskVisibilitySql(),
            [$c['start'], $c['end'], ...$this->taskVisibilityParams()]
        ) as $r) {
            $add($r['due_at'], $r['task_kind'] === 'organizational' ? 'task' : 'reminder', $r['title'], '/tasks/detail?id=' . (int)$r['id'], $r['status'] === 'closed');
        }

        $regionIds = array_values(array_unique(array_map(static fn(array $b): int => (int)$b['region_id'], $this->accessibleBranches())));
        if ($regionIds) {
            foreach ($this->all(
                "SELECT id, organization_name, end_date FROM contracts
                 WHERE status IN ('active','renewing') AND end_date >= ? AND end_date < ? AND region_id IN ({$this->ph($regionIds)})",
                [$p['start_date'], $p['end_date'], ...$regionIds]
            ) as $r) {
                $add($r['end_date'] . ' 00:00:00', 'contract', 'پایان قرارداد: ' . $r['organization_name'], '/contracts?id=' . (int)$r['id']);
            }
        }

        $scopeCtx = $c;
        $scopeCtx['branch_ids'] = array_map(static fn(array $b): int => (int)$b['id'], $this->accessibleBranches());
        $scopeCtx['region_ids'] = $regionIds;
        [$scopeSql, $scopeParams] = $this->dispatchScope($scopeCtx);
        foreach ($this->all(
            "SELECT d.id, d.description, d.message_text, d.scheduled_at
             FROM sms_bulk_dispatches d LEFT JOIN sms_bulk_organizations so ON so.id = d.organization_id
             WHERE d.status NOT IN ('draft','cancelled') AND d.scheduled_at >= ? AND d.scheduled_at < ? AND {$scopeSql}",
            [$c['start'], $c['end'], ...$scopeParams]
        ) as $r) {
            $title = trim((string)($r['description'] ?? '')) !== '' ? (string)$r['description'] : mb_substr((string)$r['message_text'], 0, 30) . '…';
            $add($r['scheduled_at'], 'campaign', 'کمپین پیامکی: ' . $title, '/bulk-sms/dispatch?id=' . (int)$r['id']);
        }

        usort($items, static fn(array $a, array $b): int => [$a['date'], $a['time']] <=> [$b['date'], $b['time']]);
        return ['kind' => 'calendar', 'first_offset' => $p['first_offset'], 'days' => $p['days'], 'dates' => $p['dates'], 'today' => $p['today'], 'items' => $items];
    }

    /* ------------------------------------------------------------------ کمک‌ها */

    private function taskVisibilitySql(): string
    {
        return "(t.creator_user_id = ? OR EXISTS (
                    SELECT 1 FROM task_recipients tr WHERE tr.task_id = t.id AND tr.is_active = 1 AND (
                        (tr.recipient_type = 'individual' AND tr.recipient_user_id = ?)
                        OR (tr.recipient_type = 'branch' AND tr.recipient_branch_id IN (
                            SELECT user_branch_id FROM users WHERE id = ? AND user_branch_id IS NOT NULL
                            UNION SELECT branch_id FROM user_branches WHERE user_id = ?
                        ))
                    )))";
    }

    private function taskVisibilityParams(): array
    {
        return [$this->userId, $this->userId, $this->userId, $this->userId];
    }

    /** نقش‌های زیردست کاربر (همان قاعده‌ی دیده‌شدن ایونت‌های زیردستان در صفحه‌ی ایونت‌ها). */
    private function descendantRoleIds(): array
    {
        try {
            require_once __DIR__ . '/TaskScopeService.php';
            return array_map('intval', (new TaskScopeService($this->db, $this->userId))->descendantRoleIdsForUser($this->userId));
        } catch (Throwable $e) {
            return [];
        }
    }

    /** ایونت‌های شعبه یا ایونت‌های استانیِ همان استان‌ها. */
    private function eventScope(array $c): array
    {
        return [
            "(e.branch_id IN ({$this->ph($c['branch_ids'])}) OR (e.branch_id IS NULL AND e.region_id IN ({$this->ph($c['region_ids'])})))",
            [...$c['branch_ids'], ...$c['region_ids']],
        ];
    }

    /**
     * کمپین پیامکی: اگر با حساب پیامک یک شعبه ارسال شده فقط برای همان شعبه،
     * وگرنه (حساب استانی) برای همه‌ی شعب همان استان.
     */
    private function dispatchScope(array $c): array
    {
        return [
            "(EXISTS (SELECT 1 FROM branch_sms_accounts bsa WHERE bsa.sms_account_id = d.sms_account_id AND bsa.is_active = 1
                       AND bsa.branch_id IN ({$this->ph($c['branch_ids'])}))
              OR (NOT EXISTS (SELECT 1 FROM branch_sms_accounts bsa2 WHERE bsa2.sms_account_id = d.sms_account_id AND bsa2.is_active = 1)
                  AND COALESCE(d.region_id, so.region_id) IN ({$this->ph($c['region_ids'])})))",
            [...$c['branch_ids'], ...$c['region_ids']],
        ];
    }

    private function chart(string $type, array $c, array $datasets, bool $stacked = false): array
    {
        return ['kind' => 'chart', 'type' => $type, 'stacked' => $stacked, 'labels' => $c['period']['labels'], 'datasets' => $datasets];
    }

    private function pie(array $rows): array
    {
        return ['kind' => 'chart', 'type' => 'doughnut', 'labels' => array_column($rows, 'label'), 'datasets' => [[
            'label' => '', 'data' => array_map(static fn(array $r): int => (int)$r['n'], $rows),
            'colors' => array_slice(array_merge(self::COLORS, self::COLORS), 0, max(1, count($rows))),
        ]]];
    }

    private function daily(array $rows, array $period, string $field = 'n'): array
    {
        $byDate = [];
        foreach ($rows as $r) $byDate[(string)$r['d']] = (float)$r[$field];
        return array_map(static fn(string $d): float|int => ($byDate[$d] ?? 0) == (int)($byDate[$d] ?? 0) ? (int)($byDate[$d] ?? 0) : $byDate[$d], $period['dates']);
    }

    private function fa(?string $datetime): string
    {
        $ts = $datetime ? strtotime($datetime) : false;
        return $ts ? jdate('Y/m/d H:i', $ts) : '—';
    }

    private function ph(array $ids): string
    {
        return $ids ? implode(',', array_fill(0, count($ids), '?')) : 'NULL';
    }

    private function all(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) throw new RuntimeException('prepare failed: ' . $this->db->error);
        if ($params) {
            $types = '';
            foreach ($params as $v) $types .= is_int($v) ? 'i' : (is_float($v) ? 'd' : 's');
            $stmt->bind_param($types, ...$params);
        }
        if (!$stmt->execute()) {
            $err = $stmt->error;
            $stmt->close();
            throw new RuntimeException('execute failed: ' . $err);
        }
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }

    private function one(string $sql, array $params = []): array
    {
        return $this->all($sql, $params)[0] ?? [];
    }
}
