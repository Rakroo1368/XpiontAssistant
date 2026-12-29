<?php

declare(strict_types=1);

/**
 * فهرست ویجت‌های قابل استفاده در داشبوردها.
 * افزودن ویجت جدید: یک ردیف اینجا + یک متد در DashboardService (widget_<key>).
 */
final class DashboardRegistry
{
    public const WIDTHS = [3 => 'یک‌چهارم', 4 => 'یک‌سوم', 6 => 'نصف صفحه', 12 => 'تمام‌عرض'];

    public const TYPE_LABELS = [
        'calendar' => 'تقویم',
        'card' => 'کارت',
        'chart' => 'نمودار',
        'list' => 'لیست',
        'action' => 'دکمه‌های میان‌بر',
    ];

    public static function all(): array
    {
        return [
            'calendar' => ['title' => 'تقویم شمسی (ایونت، تسک، یادآوری و قرارداد)', 'type' => 'calendar', 'w' => 12, 'branch' => false],

            'action_add_customer' => ['title' => 'دکمه‌ی افزودن مشتری', 'type' => 'action', 'w' => 3, 'branch' => false],

            'card_calls' => ['title' => 'کل تماس‌ها، در صف پیگیری و از دست رفته', 'type' => 'card', 'w' => 3, 'branch' => true],
            'card_sales' => ['title' => 'فروش کل ماه (سیستم فروش)', 'type' => 'card', 'w' => 3, 'branch' => true],
            'card_customers_orders' => ['title' => 'مشتریان و سفارشات ماه', 'type' => 'card', 'w' => 3, 'branch' => true],
            'card_contracts' => ['title' => 'قراردادهای فعال استانی', 'type' => 'card', 'w' => 3, 'branch' => true],

            'chart_customers_orders' => ['title' => 'ثبت مشتریان و سفارشات (روزانه)', 'type' => 'chart', 'w' => 6, 'branch' => true],
            'chart_inbound_calls' => ['title' => 'تماس‌های مشتریان با شعبه (روزانه)', 'type' => 'chart', 'w' => 6, 'branch' => true],
            'chart_events' => ['title' => 'ایونت‌ها (روزانه)', 'type' => 'chart', 'w' => 6, 'branch' => true],
            'chart_club_additions' => ['title' => 'افزوده‌شدن مخاطبان به باشگاه (روزانه)', 'type' => 'chart', 'w' => 6, 'branch' => true],
            'chart_bulk_sms' => ['title' => 'پیامک‌های انبوه ارسال‌شده (روزانه)', 'type' => 'chart', 'w' => 6, 'branch' => true],
            'chart_sales' => ['title' => 'فروش روزانه (سیستم فروش)', 'type' => 'chart', 'w' => 6, 'branch' => true],
            'chart_orders_by_status' => ['title' => 'وضعیت سفارشات ماه', 'type' => 'chart', 'w' => 4, 'branch' => true],
            'chart_customer_sources' => ['title' => 'منبع آشنایی مشتریان جدید', 'type' => 'chart', 'w' => 4, 'branch' => true],

            'chart_visit_reasons' => ['title' => 'دلیل مراجعه مشتریان جدید ماه', 'type' => 'chart', 'w' => 4, 'branch' => true],
            'chart_visit_results' => ['title' => 'نتیجه مراجعه مشتریان جدید ماه', 'type' => 'chart', 'w' => 4, 'branch' => true],
            'chart_interest_topics' => ['title' => 'علاقه‌مندی‌ها (دسته کلی)', 'type' => 'chart', 'w' => 4, 'branch' => true],
            'list_interest_categories' => ['title' => '۱۰ دسته کالای پرعلاقه‌مند', 'type' => 'list', 'w' => 6, 'branch' => true],

            'list_sales_by_org' => ['title' => 'فروش بر حسب سازمان', 'type' => 'list', 'w' => 6, 'branch' => true],
            'list_missed_calls' => ['title' => 'مشتریان منتظر تماس (در صف پیگیری)', 'type' => 'list', 'w' => 6, 'branch' => true],
            'list_events' => ['title' => 'ایونت‌های ثبت‌شده در ماه', 'type' => 'list', 'w' => 6, 'branch' => true],
            'list_campaigns' => ['title' => 'کمپین‌های پیامکی جاری ماه', 'type' => 'list', 'w' => 6, 'branch' => true],
            'list_branch_ranking' => ['title' => 'مقایسه‌ی شعب در ماه', 'type' => 'list', 'w' => 12, 'branch' => true],
            'list_my_deadlines' => ['title' => 'تسک‌ها و یادآوری‌های پیش‌رو من', 'type' => 'list', 'w' => 6, 'branch' => false],
        ];
    }

    public static function has(string $key): bool
    {
        return isset(self::all()[$key]);
    }

    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }
}
