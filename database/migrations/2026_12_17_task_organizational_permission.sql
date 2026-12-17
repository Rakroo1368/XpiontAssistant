-- مجوز مستقل برای ایجاد «تسک سازمانی» (یادآوری‌ها همچنان با create_tasks ثبت می‌شوند).
-- بعد از اجرا، این مجوز را از صفحه‌ی نقش‌ها و دسترسی‌ها (Permissions) به نقش‌های موردنظر بدهید.
INSERT INTO permissions (permissions_name, permissions_slug, permissions_module)
SELECT 'ایجاد تسک سازمانی', 'create_organizational_tasks', 'tasks'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE permissions_slug = 'create_organizational_tasks');

-- اختیاری: برای حفظ رفتار فعلی، مجوز را به همه‌ی نقش‌هایی بدهید که الان می‌توانند تسک ثبت کنند (در صورت نیاز، خط‌های زیر را از حالت کامنت خارج کنید):
-- INSERT IGNORE INTO role_permissions (role_id, permission_id)
-- SELECT rp.role_id, (SELECT id FROM permissions WHERE permissions_slug = 'create_organizational_tasks')
-- FROM role_permissions rp INNER JOIN permissions p ON p.id = rp.permission_id
-- WHERE p.permissions_slug = 'create_tasks';
