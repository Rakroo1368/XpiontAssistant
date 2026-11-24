-- XPoint Assistant: exclusive full_system_access assignment
-- This migration grants the permission only to users.id = 1.
-- It deliberately does not grant create_super_admin.

START TRANSACTION;

INSERT INTO permissions (permissions_name, permissions_slug, permissions_module)
VALUES ('دسترسی کامل سیستم', 'full_system_access', 'system')
ON DUPLICATE KEY UPDATE
    permissions_name = VALUES(permissions_name),
    permissions_module = VALUES(permissions_module);

SET @full_system_access_permission_id := (
    SELECT id FROM permissions WHERE permissions_slug = 'full_system_access' LIMIT 1
);

-- A role must never inherit this permission.
DELETE FROM role_permissions
WHERE permission_id = @full_system_access_permission_id;

-- Remove any previous accidental assignment from every account except user 1.
DELETE FROM user_permissions
WHERE permission_id = @full_system_access_permission_id
  AND user_id <> 1;

-- Preserve the exclusive direct assignment for the confirmed system designer account.
INSERT INTO user_permissions (user_id, permission_id)
SELECT 1, @full_system_access_permission_id
FROM users
WHERE id = 1 AND deleted_at IS NULL
ON DUPLICATE KEY UPDATE permission_id = VALUES(permission_id);

COMMIT;

-- Verification: this query must return exactly one row (user_id = 1).
SELECT up.user_id, p.permissions_slug
FROM user_permissions up
INNER JOIN permissions p ON p.id = up.permission_id
WHERE p.permissions_slug = 'full_system_access';
