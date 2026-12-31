-- One physical table for every person: contacts_tb.
--   club member = is_member 1. customers_tb is a VIEW of members, so club and order pages keep working.
--   contacts / contact_* are read-only views. Bulk groups link to people by phone.
-- BACK UP FIRST. Safe to run again. Replaces the earlier single_source and sync scripts.
SET NAMES utf8mb4;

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

-- Earlier mirror tables: keep opt-outs, then remove them.
CREATE TABLE IF NOT EXISTS contact_flags (
  phone_normalized VARCHAR(20) NOT NULL,
  comm_status ENUM('allowed','opted_out','invalid') NOT NULL DEFAULT 'allowed',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (phone_normalized)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET @mirror := (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'contacts' AND table_type = 'BASE TABLE');
SET @q := IF((SELECT @mirror) > 0, 'INSERT IGNORE INTO contact_flags (phone_normalized, comm_status) SELECT phone_normalized, comm_status FROM contacts WHERE comm_status <> ''allowed'' AND phone_normalized IS NOT NULL', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET FOREIGN_KEY_CHECKS = 0;
SET @q := IF((SELECT @mirror) > 0, 'DROP TABLE IF EXISTS contact_import_rows, contact_import_batches, contact_club_profiles, contact_group_members, contact_groups, contact_profiles, contacts, contact_sync_issues, contact_migration_state', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET FOREIGN_KEY_CHECKS = 1;

-- customers_tb becomes contacts_tb (foreign keys of orders and messages follow the rename).
SET @q := IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'customers_tb' AND table_type = 'BASE TABLE') > 0, 'RENAME TABLE customers_tb TO contacts_tb', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

ALTER TABLE contacts_tb
  ADD COLUMN IF NOT EXISTS is_member TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS comm_status ENUM('allowed','opted_out','invalid') NOT NULL DEFAULT 'allowed',
  ADD COLUMN IF NOT EXISTS phone_normalized VARCHAR(20)
    AS (NULLIF(CASE
      WHEN REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')','') LIKE '+98%' THEN CONCAT('0', SUBSTR(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')',''), 4))
      WHEN REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')','') LIKE '0098%' THEN CONCAT('0', SUBSTR(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')',''), 5))
      WHEN REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')','') LIKE '98%' AND CHAR_LENGTH(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')','')) = 12 THEN CONCAT('0', SUBSTR(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')',''), 3))
      WHEN REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')','') LIKE '9%' AND CHAR_LENGTH(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')','')) = 10 THEN CONCAT('0', REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')',''))
      ELSE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'),' ',''),'-',''),'(',''),')','')
    END, '')) PERSISTENT;
ALTER TABLE contacts_tb
  ADD COLUMN IF NOT EXISTS active_norm VARCHAR(20)
    AS (IF(deleted_at IS NULL, phone_normalized, NULL)) PERSISTENT;
-- Fails here if two active people share a phone; fix those rows and run again.
ALTER TABLE contacts_tb
  ADD UNIQUE KEY IF NOT EXISTS uq_contacts_active_norm (active_norm),
  ADD KEY IF NOT EXISTS idx_customers_phone (customer_phone_number),
  ADD KEY IF NOT EXISTS idx_customers_phone_normalized (phone_normalized),
  ADD KEY IF NOT EXISTS idx_contacts_member (is_member, deleted_at);
ALTER TABLE contacts_tb DROP INDEX IF EXISTS phone_number;
ALTER TABLE contacts_tb DROP INDEX IF EXISTS uq_customers_active_phone;
ALTER TABLE contacts_tb DROP COLUMN IF EXISTS active_phone;

UPDATE contacts_tb c JOIN contact_flags f
  ON c.phone_normalized = CONVERT(f.phone_normalized USING utf8mb4) COLLATE utf8mb4_general_ci
SET c.comm_status = f.comm_status;

CREATE OR REPLACE VIEW customers_tb AS SELECT * FROM contacts_tb WHERE is_member = 1;

-- Every number of the bulk groups becomes a (non-member) person.
INSERT INTO contacts_tb
  (customer_name, customer_phone_number, gender, age_group, customer_description,
   region_id, city_id, created_by, created_at, is_member, comm_status)
SELECT COALESCE(MAX(NULLIF(b.fullname, '')), ''), b.normalized_phone,
       COALESCE(MAX(NULLIF(b.gender, 'نامشخص')), 'نامشخص'),
       COALESCE(MAX(NULLIF(b.age_group, 'نامشخص')), 'نامشخص'),
       MAX(NULLIF(b.description, '')), MIN(b.region_id), MIN(b.city_id),
       MIN(b.created_by), MIN(b.created_at), 0, COALESCE(MAX(f.comm_status), 'allowed')
FROM sms_bulk_numbers b
LEFT JOIN contact_flags f ON f.phone_normalized = b.normalized_phone
WHERE b.normalized_phone <> ''
  AND NOT EXISTS (SELECT 1 FROM contacts_tb c
                  WHERE c.phone_normalized = CONVERT(b.normalized_phone USING utf8mb4) COLLATE utf8mb4_general_ci)
GROUP BY b.normalized_phone;
DROP TABLE contact_flags;

CREATE OR REPLACE VIEW contacts AS
SELECT c.id,
       CONVERT(c.customer_phone_number USING utf8mb4) COLLATE utf8mb4_unicode_ci AS mobile,
       CONVERT(c.phone_normalized USING utf8mb4) COLLATE utf8mb4_unicode_ci AS phone_normalized,
       CONVERT(NULLIF(c.customer_name, '') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS full_name,
       CONVERT(COALESCE(c.gender, 'نامشخص') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS gender,
       CONVERT(COALESCE(c.age_group, 'نامشخص') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS age_group,
       CONVERT(c.customer_description USING utf8mb4) COLLATE utf8mb4_unicode_ci AS description,
       CONVERT(c.comm_status USING utf8mb4) COLLATE utf8mb4_unicode_ci AS comm_status,
       c.region_id, c.city_id, c.customer_branch_id AS home_branch_id,
       c.information_source_id AS source_id, c.created_by, c.created_at,
       c.deleted_at AS archived_at, c.is_member
FROM contacts_tb c
WHERE c.deleted_at IS NULL;

CREATE OR REPLACE VIEW contact_club_profiles AS
SELECT c.id AS contact_id, 1000000 AS group_id, c.contract_id,
       CONVERT(COALESCE(c.organization_name_snapshot, k.organization_name) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS contract_name_snapshot,
       c.customer_branch_id AS joined_branch_id, c.created_by AS joined_by, c.created_at AS joined_at
FROM contacts_tb c
LEFT JOIN contracts k ON k.id = c.contract_id
WHERE c.is_member = 1 AND c.deleted_at IS NULL;

CREATE OR REPLACE VIEW contact_groups AS
SELECT id, CONVERT(organization_name USING utf8mb4) COLLATE utf8mb4_unicode_ci AS group_name, CONVERT(NULL USING utf8mb4) COLLATE utf8mb4_unicode_ci AS system_key, region_id, city_id, contract_id,
       CONVERT(description USING utf8mb4) COLLATE utf8mb4_unicode_ci AS description, is_active, created_by, created_at, updated_at
FROM sms_bulk_organizations
UNION ALL
SELECT 1000000, CONVERT('باشگاه مشتریان' USING utf8mb4) COLLATE utf8mb4_unicode_ci, CONVERT('club' USING utf8mb4) COLLATE utf8mb4_unicode_ci, NULL, NULL, NULL, NULL, 1, NULL, NULL, NULL;

CREATE OR REPLACE VIEW contact_group_members AS
SELECT b.organization_id AS group_id, c.id AS contact_id, b.created_at AS joined_at,
       b.created_by AS added_by, IF(b.is_active = 1, NULL, b.updated_at) AS removed_at
FROM sms_bulk_numbers b
JOIN contacts_tb c ON c.phone_normalized = CONVERT(b.normalized_phone USING utf8mb4) COLLATE utf8mb4_general_ci
  AND c.deleted_at IS NULL
UNION ALL
SELECT 1000000, id, created_at, created_by, NULL FROM contacts_tb WHERE is_member = 1 AND deleted_at IS NULL;

SELECT (SELECT COUNT(*) FROM contacts_tb WHERE deleted_at IS NULL) AS people,
       (SELECT COUNT(*) FROM customers_tb WHERE deleted_at IS NULL) AS club_members,
       (SELECT COUNT(*) FROM contacts_tb WHERE deleted_at IS NOT NULL) AS deleted;
