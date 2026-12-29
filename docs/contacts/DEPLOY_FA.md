# انتقال به سرور اصلی

ابتدا همه مراحل روی نسخه کپی دیتابیس اجرا و آزمایش شود.

## پیش از انتقال
1. پشتیبان کامل دیتابیس و فایل‌ها، و آزمایش بازیابی آن.
2. کاربر دیتابیس مجوز `TRIGGER` و `CREATE ROUTINE` داشته باشد.
3. `database/checks/contacts_data_quality.sql` اجرا و شماره‌های تکراری رفع شوند.

## ترتیب اجرای فایل‌ها (پوشه database/migrations)
1. `2026_12_27_contacts_core_schema.sql`
2. `2026_12_27_contacts_import_tables.sql`
3. `2026_12_27_contacts_sync_triggers.sql`
3-ب. `2026_12_29_customers_soft_delete_phone.sql` (یکتایی شماره فقط بین مشتریان فعال)
4. `2026_12_27_contacts_load.sql`
5. `2026_12_27_customers_fill_region_city.sql`
6. `2026_12_27_scenarios.sql`
7. `2026_12_27_interests.sql`
8. `2026_12_28_interest_campaigns.sql`
9. `2026_12_26_view_region_contacts_permission.sql`
10. `2026_12_27_scenario_permissions.sql`
11. `2026_12_28_contact_reports_permission.sql`
12. `2026_12_30_dashboard_contact_widgets.sql`

سپس `database/checks/contacts_verify.sql` اجرا شود و همه `diff`ها صفر باشند.

فایل 4 جدول‌های آینه مخاطبین را از نو می‌سازد. پس از شروع استفاده از ورود اکسل روی جدول‌های جدید نباید دوباره اجرا شود.

## مجوزها
| مجوز | برای |
|---|---|
| `manage_scenarios` | تعریف و اجرای سناریو |
| `handle_scenario_calls` | کارتابل تماس |
| `manage_interest_topics` | دسته‌های علاقه‌مندی |
| `send_interest_sms` | پیامک به علاقه‌مندان |
| `view_contact_reports` | گزارش مخاطبین |

پیش از انتشار، نقش‌ها مجوزهای سفارش را داشته باشند: `view_orders`، `create_order`، `edit_order`، `edit_order_status`، `delete_order`، `restore_order`، `view_deleted_orders`.

## ارسال زمان‌بندی‌شده
`cron/scenario_worker.php` هر دقیقه اجرا شود. پیامک واقعی می‌فرستد.
- Linux: `* * * * * php /path/cron/scenario_worker.php`
- Windows: Task Scheduler با `C:\xampp\php\php.exe C:\xampp\htdocs\cron\scenario_worker.php`

## تست دستی
- [ ] ثبت و ویرایش مشتری با علاقه‌مندی، با کاربر مدیر و کاربر شعبه
- [ ] ثبت و تغییر وضعیت سفارش و دیدن تاریخچه
- [ ] بانک مخاطبین: تعداد اعضا و عضویت
- [ ] سناریو با دو شماره آزمایشی، تا ثبت نتیجه تماس
- [ ] پیامک علاقه‌مندی به یک دسته آزمایشی
- [ ] لیست تماس: نام، عضویت و تاریخچه
- [ ] کاربر بدون مجوز صفحه‌های جدید را نبیند

## بازگشت
کد قبلی را برگردانید. trigger ها را با `DROP TRIGGER` برای نام‌های `trg_contacts_*` و `trg_scenario_club_joined` حذف کنید. جدول‌های قدیمی تغییر ساختاری نکرده‌اند.

## موارد باز
- مشاهده و ویرایش مشتری بین شعب محدود نشده است (منتظر تصمیم).
- فهرست سفارش‌ها فیلتر شعبه ندارد.
- فهرست باشگاه مخاطب بدون شعبه را نشان نمی‌دهد.
- ثبت و ورود اکسل بانک مخاطبین و پیامک انبوه هنوز با جدول‌های قدیمی کار می‌کنند.
- حذف `customers_tb` و جدول‌های قدیمی انجام نشده و نیازمند تأیید جداگانه است.

## حالت به‌روزرسانی
- روشن: فایل خالی `storage/maintenance.flag` ساخته شود. خاموش: همان فایل حذف شود.
- فقط مدیر سیستم (کاربر 1 با مجوز `full_system_access`) وارد می‌شود.
- پیش‌نمایش صفحه: `/maintenance`
- API مرکز تماس و cron ها متوقف نمی‌شوند.

## آزمایش cron ها روی ویندوز
در ترمینال، از پوشه پروژه: `tools\run_cron_windows.bat`
همه cron ها هر 60 ثانیه اجرا می‌شوند و خروجی در `storage\logs\cron_local.log` می‌ماند. پیامک‌ها واقعی‌اند؛ فقط با دیتابیس آزمایشی و شماره‌های خودتان.
