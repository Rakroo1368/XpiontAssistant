-- XPoint Assistant: مجوز مستقل ایجاد مدیر سیستم
-- این migration ساختار جداول را تغییر نمی‌دهد؛ فقط مجوز ویژه را ثبت و نقش ریشه را تثبیت می‌کند.
-- نقش ریشه باید با slug دقیق super-admin شناسایی شود، نه با شناسه عددی ثابت.

UPDATE roles
SET role_name = 'مدیر سیستم',
    unit_id = NULL,
    parent_role_id = NULL
WHERE role_slug = 'super-admin';

INSERT INTO permissions (
    permissions_name,
    permissions_slug,
    permissions_module
)
VALUES (
    'ایجاد مدیر سیستم',
    'create_super_admin',
    'مدیریت کاربران و نقش‌ها'
)
ON DUPLICATE KEY UPDATE
    permissions_name = VALUES(permissions_name),
    permissions_module = VALUES(permissions_module);

-- اطمینان از اینکه این مجوز از هیچ نقشی به ارث نمی‌رسد.
DELETE rp
FROM role_permissions rp
INNER JOIN permissions p ON p.id = rp.permission_id
WHERE p.permissions_slug = 'create_super_admin';

-- برای اعطای اولیه این مجوز به طراح سیستم، پس از اجرای migration
-- شناسه واقعی کاربر طراح را جایگزین <DESIGNER_USER_ID> کنید و این دستور را اجرا کنید:
--
-- SET @designer_user_id = 123; -- عدد 123 را با شناسه واقعی کاربر طراح جایگزین کنید.
-- INSERT INTO user_permissions (user_id, permission_id)
-- SELECT @designer_user_id, id
-- FROM permissions
-- WHERE permissions_slug = 'create_super_admin'
-- ON DUPLICATE KEY UPDATE created_at = CURRENT_TIMESTAMP;
