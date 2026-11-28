-- Assign the structural system-root role to the Management System unit.
-- The root role remains a structural parent: child roles may still select
-- their own organizational unit when created beneath it.
UPDATE roles AS root_role
INNER JOIN units AS management_unit
    ON management_unit.id = 1
   AND management_unit.name = 'مدیریت سیستم'
   AND management_unit.is_active = 1
   AND management_unit.deleted_at IS NULL
SET root_role.unit_id = management_unit.id
WHERE root_role.role_slug = 'super-admin'
  AND root_role.unit_id IS NULL;
