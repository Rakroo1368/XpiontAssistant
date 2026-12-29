-- Rebuilds the new tables from the live ones. Safe to run repeatedly BEFORE cutover.
-- Old tables are only read. Run as one script; stop at the first error.
-- It also clears anything created through the new tables (test imports).
SET NAMES utf8mb4;

-- Guard: fails with a duplicate-key error once cutover_at is set.
INSERT INTO contact_migration_state (id)
SELECT 1 FROM contact_migration_state WHERE id = 1 AND cutover_at IS NOT NULL;

-- Temporary tables do not commit the transaction; ALTER TABLE would.
START TRANSACTION;

DELETE FROM contact_club_profiles;
-- Import history (stage 4) is removed by ON DELETE CASCADE with its group.
DELETE FROM contact_group_members;
DELETE FROM contact_groups;
DELETE FROM contact_profiles;
DELETE FROM contacts;

-- 1) Customers keep their ids.
INSERT INTO contacts
  (id, mobile, phone_normalized, full_name, gender, age_group, description, comm_status,
   region_id, city_id, home_branch_id, source_id, created_by, created_at, archived_at)
SELECT x.id, x.customer_phone_number, IF(x.deleted_at IS NULL, x.p, NULL), x.customer_name,
  COALESCE(x.gender,'نامشخص'), COALESCE(x.age_group,'نامشخص'), x.customer_description,
  IF(x.p IS NOT NULL AND x.p NOT REGEXP '^09[0-9]{9}$', 'invalid', 'allowed'),
  x.region_id, x.city_id, x.customer_branch_id, x.information_source_id, x.created_by,
  COALESCE(x.created_at, NOW()), x.deleted_at
FROM (
  SELECT s.*, CASE
    WHEN s.raw LIKE '+98%' THEN CONCAT('0', SUBSTR(s.raw, 4))
    WHEN s.raw LIKE '0098%' THEN CONCAT('0', SUBSTR(s.raw, 5))
    WHEN s.raw LIKE '98%' AND CHAR_LENGTH(s.raw) = 12 THEN CONCAT('0', SUBSTR(s.raw, 3))
    WHEN s.raw LIKE '9%' AND CHAR_LENGTH(s.raw) = 10 THEN CONCAT('0', s.raw)
    ELSE NULLIF(s.raw, '')
  END AS p
  FROM (SELECT c.*, REGEXP_REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(c.customer_phone_number),'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'), '[^0-9+]', '') AS raw FROM customers_tb c) s
) x;

INSERT INTO contact_profiles
  (contact_id, national_code, official_position, legacy_address, visit_reason_id, visit_result_id)
SELECT id, nationalCode, customer_official_position, customer_address, visit_reason_id, visit_result_id
FROM customers_tb;

-- 2) Bulk numbers, with normalized phones.
DROP TEMPORARY TABLE IF EXISTS tmp_bulk;
CREATE TEMPORARY TABLE tmp_bulk (
  id INT PRIMARY KEY, p VARCHAR(30) NULL, KEY (p)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tmp_bulk (id, p)
SELECT s.id, CASE
    WHEN s.raw LIKE '+98%' THEN CONCAT('0', SUBSTR(s.raw, 4))
    WHEN s.raw LIKE '0098%' THEN CONCAT('0', SUBSTR(s.raw, 5))
    WHEN s.raw LIKE '98%' AND CHAR_LENGTH(s.raw) = 12 THEN CONCAT('0', SUBSTR(s.raw, 3))
    WHEN s.raw LIKE '9%' AND CHAR_LENGTH(s.raw) = 10 THEN CONCAT('0', s.raw)
    ELSE NULLIF(s.raw, '')
  END
FROM (SELECT b.id, REGEXP_REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(b.normalized_phone),'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'), '[^0-9+]', '') AS raw FROM sms_bulk_numbers b) s;

-- Non-customer contacts get ids from 1000000, so they never collide with customer ids.
SET @next := 999999;
INSERT INTO contacts
  (id, mobile, phone_normalized, full_name, gender, age_group, description, comm_status,
   region_id, city_id, created_by, created_at)
SELECT (@next := @next + 1), g.* FROM (
SELECT MIN(b.phone_number) AS m, t.p, MAX(NULLIF(b.fullname,'')) AS n,
  COALESCE(MAX(NULLIF(b.gender,'نامشخص')),'نامشخص') AS ge,
  COALESCE(MAX(NULLIF(b.age_group,'نامشخص')),'نامشخص') AS ag,
  MAX(NULLIF(b.description,'')) AS d,
  IF(t.p NOT REGEXP '^09[0-9]{9}$', 'invalid', 'allowed') AS st,
  MIN(b.region_id) AS r, MIN(b.city_id) AS ci, MIN(b.created_by) AS u, MIN(b.created_at) AS at
FROM sms_bulk_numbers b
JOIN tmp_bulk t ON t.id = b.id
LEFT JOIN contacts c ON c.phone_normalized = t.p
WHERE c.id IS NULL AND t.p IS NOT NULL
GROUP BY t.p
) g;

-- 3) Groups keep their ids; the club is a fixed system group.
INSERT INTO contact_groups
  (id, group_name, region_id, city_id, contract_id, description, is_active, created_by, created_at, updated_at)
SELECT id, organization_name, region_id, city_id, contract_id, description, is_active, created_by, created_at, updated_at
FROM sms_bulk_organizations;

INSERT INTO contact_groups (id, group_name, system_key)
VALUES (1000000, 'باشگاه مشتریان', 'club');

INSERT INTO contact_group_members (group_id, contact_id, joined_at, added_by, removed_at)
SELECT b.organization_id, c.id, MIN(b.created_at), MIN(b.created_by),
  IF(MAX(b.is_active) = 1, NULL, MAX(b.updated_at))
FROM sms_bulk_numbers b
JOIN tmp_bulk t ON t.id = b.id
JOIN contacts c ON c.phone_normalized = t.p
GROUP BY b.organization_id, c.id;

-- 4) Every customer is a club member.
INSERT INTO contact_group_members (group_id, contact_id, joined_at, added_by)
SELECT 1000000, id, COALESCE(created_at, NOW()), created_by FROM customers_tb;

INSERT INTO contact_club_profiles
  (contact_id, group_id, contract_id, contract_name_snapshot, joined_branch_id, joined_by, joined_at, origin)
SELECT c.id, 1000000, c.contract_id,
  COALESCE(c.organization_name_snapshot, k.organization_name),
  c.customer_branch_id, c.created_by, COALESCE(c.created_at, NOW()), 'legacy'
FROM customers_tb c
LEFT JOIN contracts k ON k.id = c.contract_id;

UPDATE contact_migration_state SET loaded_at = NOW() WHERE id = 1;
COMMIT;
DROP TEMPORARY TABLE tmp_bulk;
