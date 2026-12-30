-- Single source of truth. No triggers, no procedures, no copied data.
--   people (club members) : customers_tb
--   groups and numbers    : sms_bulk_organizations, sms_bulk_numbers
--   contacts / contact_*  : read-only VIEWS over the tables above
-- BACK UP FIRST. Safe to run again.
SET NAMES utf8mb4;

-- 1) Remove the parallel synchronisation (this also fixes "PROCEDURE sp_sync_member does not exist").
DROP TRIGGER IF EXISTS trg_contacts_cust_ai;
DROP TRIGGER IF EXISTS trg_contacts_cust_au;
DROP TRIGGER IF EXISTS trg_contacts_num_ai;
DROP TRIGGER IF EXISTS trg_contacts_num_au;
DROP TRIGGER IF EXISTS trg_contacts_num_ad;
DROP TRIGGER IF EXISTS trg_contacts_grp_ai;
DROP TRIGGER IF EXISTS trg_contacts_grp_au;
DROP TRIGGER IF EXISTS trg_contacts_grp_ad;
DROP TRIGGER IF EXISTS trg_scenario_club_joined;
DROP PROCEDURE IF EXISTS sp_contact_phone;
DROP PROCEDURE IF EXISTS sp_sync_customer;
DROP PROCEDURE IF EXISTS sp_sync_member;
DROP PROCEDURE IF EXISTS sp_scenario_club_joined;

-- 2) customers_tb: standard phone and "unique among active customers".
ALTER TABLE customers_tb
  ADD COLUMN IF NOT EXISTS active_phone VARCHAR(20)
    AS (IF(deleted_at IS NULL, customer_phone_number, NULL)) PERSISTENT,
  ADD COLUMN IF NOT EXISTS phone_normalized VARCHAR(20)
    AS (NULLIF(CASE
      WHEN REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')','') LIKE '+98%' THEN CONCAT('0', SUBSTR(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')',''), 4))
      WHEN REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')','') LIKE '0098%' THEN CONCAT('0', SUBSTR(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')',''), 5))
      WHEN REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')','') LIKE '98%' AND CHAR_LENGTH(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')','')) = 12 THEN CONCAT('0', SUBSTR(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')',''), 3))
      WHEN REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')','') LIKE '9%' AND CHAR_LENGTH(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')','')) = 10 THEN CONCAT('0', REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')',''))
      ELSE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')','')
    END, '')) PERSISTENT;
ALTER TABLE customers_tb
  ADD UNIQUE KEY IF NOT EXISTS uq_customers_active_phone (active_phone),
  ADD KEY IF NOT EXISTS idx_customers_phone (customer_phone_number),
  ADD KEY IF NOT EXISTS idx_customers_phone_normalized (phone_normalized);
ALTER TABLE customers_tb DROP INDEX IF EXISTS phone_number;

-- 3) The only contact data that had no place in the old tables: communication status.
CREATE TABLE IF NOT EXISTS contact_flags (
  phone_normalized VARCHAR(20) NOT NULL,
  comm_status ENUM('allowed','opted_out','invalid') NOT NULL DEFAULT 'allowed',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (phone_normalized)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Keep opt-outs from the old mirror table, if it is still a real table.
SET @mirror := (SELECT COUNT(*) FROM information_schema.tables
  WHERE table_schema = DATABASE() AND table_name = 'contacts' AND table_type = 'BASE TABLE');
SET @q := IF(@mirror > 0,
  'INSERT IGNORE INTO contact_flags (phone_normalized, comm_status) SELECT phone_normalized, comm_status FROM contacts WHERE comm_status <> ''allowed'' AND phone_normalized IS NOT NULL',
  'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- 4) Drop the mirror tables (they only held copies).
SET FOREIGN_KEY_CHECKS = 0;
SET @q := IF(@mirror > 0,
  'DROP TABLE IF EXISTS contact_import_rows, contact_import_batches, contact_club_profiles, contact_group_members, contact_groups, contact_profiles, contacts, contact_sync_issues, contact_migration_state',
  'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET FOREIGN_KEY_CHECKS = 1;

-- 5) Views. A phone that is only in bulk lists gets id = 1000000 + its first number row.
CREATE OR REPLACE VIEW contacts AS
SELECT c.id,
       CONVERT(c.customer_phone_number USING utf8mb4) COLLATE utf8mb4_unicode_ci AS mobile,
       CONVERT(c.phone_normalized USING utf8mb4) COLLATE utf8mb4_unicode_ci AS phone_normalized,
       CONVERT(c.customer_name USING utf8mb4) COLLATE utf8mb4_unicode_ci AS full_name,
       CONVERT(COALESCE(c.gender, 'نامشخص') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS gender,
       CONVERT(COALESCE(c.age_group, 'نامشخص') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS age_group,
       CONVERT(c.customer_description USING utf8mb4) COLLATE utf8mb4_unicode_ci AS description,
       CONVERT(COALESCE(f.comm_status, 'allowed') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS comm_status,
       c.region_id, c.city_id, c.customer_branch_id AS home_branch_id,
       c.information_source_id AS source_id, c.created_by, c.created_at, c.deleted_at AS archived_at
FROM customers_tb c
LEFT JOIN contact_flags f ON f.phone_normalized = CONVERT(c.phone_normalized USING utf8mb4) COLLATE utf8mb4_unicode_ci
WHERE c.deleted_at IS NULL
UNION ALL
SELECT 1000000 + MIN(b.id),
       CONVERT(MIN(b.phone_number) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
       CONVERT(b.normalized_phone USING utf8mb4) COLLATE utf8mb4_unicode_ci,
       CONVERT(MAX(NULLIF(b.fullname, '')) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
       CONVERT(COALESCE(MAX(NULLIF(b.gender, 'نامشخص')), 'نامشخص') USING utf8mb4) COLLATE utf8mb4_unicode_ci,
       CONVERT(COALESCE(MAX(NULLIF(b.age_group, 'نامشخص')), 'نامشخص') USING utf8mb4) COLLATE utf8mb4_unicode_ci,
       CONVERT(MAX(NULLIF(b.description, '')) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
       CONVERT(COALESCE(MAX(f.comm_status), 'allowed') USING utf8mb4) COLLATE utf8mb4_unicode_ci,
       MIN(b.region_id), MIN(b.city_id), NULL, NULL, MIN(b.created_by), MIN(b.created_at), NULL
FROM sms_bulk_numbers b
LEFT JOIN contact_flags f ON f.phone_normalized = b.normalized_phone
WHERE NOT EXISTS (SELECT 1 FROM customers_tb c
                  WHERE c.deleted_at IS NULL AND CONVERT(c.phone_normalized USING utf8mb4) COLLATE utf8mb4_unicode_ci = b.normalized_phone)
GROUP BY b.normalized_phone;

CREATE OR REPLACE VIEW contact_club_profiles AS
SELECT c.id AS contact_id, 1000000 AS group_id, c.contract_id,
       CONVERT(COALESCE(c.organization_name_snapshot, k.organization_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS contract_name_snapshot,
       c.customer_branch_id AS joined_branch_id, c.created_by AS joined_by, c.created_at AS joined_at
FROM customers_tb c
LEFT JOIN contracts k ON k.id = c.contract_id
WHERE c.deleted_at IS NULL;

CREATE OR REPLACE VIEW contact_groups AS
SELECT id, CONVERT(organization_name USING utf8mb4) COLLATE utf8mb4_unicode_ci AS group_name, CONVERT(NULL USING utf8mb4) COLLATE utf8mb4_unicode_ci AS system_key, region_id, city_id, contract_id,
       CONVERT(description USING utf8mb4) COLLATE utf8mb4_unicode_ci AS description, is_active, created_by, created_at, updated_at
FROM sms_bulk_organizations
UNION ALL
SELECT 1000000, CONVERT('باشگاه مشتریان' USING utf8mb4) COLLATE utf8mb4_unicode_ci, CONVERT('club' USING utf8mb4) COLLATE utf8mb4_unicode_ci, NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL;

CREATE OR REPLACE VIEW contact_group_members AS
SELECT b.organization_id AS group_id,
       COALESCE(c.id, x.contact_id) AS contact_id,
       b.created_at AS joined_at, b.created_by AS added_by,
       IF(b.is_active = 1, NULL, b.updated_at) AS removed_at
FROM sms_bulk_numbers b
LEFT JOIN customers_tb c ON CONVERT(c.phone_normalized USING utf8mb4) COLLATE utf8mb4_unicode_ci = b.normalized_phone AND c.deleted_at IS NULL
LEFT JOIN (SELECT normalized_phone, 1000000 + MIN(id) AS contact_id
           FROM sms_bulk_numbers GROUP BY normalized_phone) x ON x.normalized_phone = b.normalized_phone
UNION ALL
SELECT 1000000, id, created_at, created_by, NULL FROM customers_tb WHERE deleted_at IS NULL;

SELECT (SELECT COUNT(*) FROM contacts) AS contacts,
       (SELECT COUNT(*) FROM contact_club_profiles) AS club_members,
       (SELECT COUNT(*) FROM customers_tb WHERE deleted_at IS NULL) AS active_customers;
