-- دسترسی‌های لازم برای ماژول پیامک انبوه
-- مطابق ستون‌های permissions_name, permissions_slug, permissions_module
-- این فایل فقط فهرست دسترسی‌ها را ارائه می‌کند؛ آن را در جدول permissions وارد کنید.
INSERT INTO permissions (permissions_name, permissions_slug, permissions_module) VALUES
('مشاهده پیامک انبوه', 'view_bulk_sms', 'bulk_sms'),
('مدیریت گروه‌های مخاطبان پیامک انبوه', 'manage_bulk_sms_organizations', 'bulk_sms'),
('مدیریت شماره‌های مخاطبان پیامک انبوه', 'manage_bulk_sms_numbers', 'bulk_sms'),
('ارسال پیامک انبوه', 'send_bulk_sms', 'bulk_sms'),
('مشاهده گزارش پیامک انبوه', 'view_bulk_sms_reports', 'bulk_sms'),
('همگام‌سازی گزارش پیامک انبوه', 'sync_bulk_sms_reports', 'bulk_sms'),
('ارسال مجدد پیامک‌های ناموفق انبوه', 'retry_bulk_sms', 'bulk_sms');
