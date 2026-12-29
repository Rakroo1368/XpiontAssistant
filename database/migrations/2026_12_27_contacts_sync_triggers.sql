-- Keeps the new contact tables in step with the old ones while pages are being moved.
-- Run AFTER the core schema and import tables, then run the load script once more.
-- A sync error never blocks the original save; it is written to contact_sync_issues.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS contact_sync_issues (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  source VARCHAR(30) NOT NULL,
  source_id INT NULL,
  message VARCHAR(500) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT IGNORE INTO contact_groups (id, group_name, system_key) VALUES (1000000, 'باشگاه مشتریان', 'club');

DROP PROCEDURE IF EXISTS sp_contact_phone;
DROP PROCEDURE IF EXISTS sp_sync_customer;
DROP PROCEDURE IF EXISTS sp_sync_member;

DELIMITER $$

CREATE PROCEDURE sp_contact_phone(IN raw VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci, OUT p VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci)
BEGIN
  DECLARE v VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  SET v = REGEXP_REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(raw),'۰','0'),'٠','0'),'۱','1'),'١','1'),'۲','2'),'٢','2'),'۳','3'),'٣','3'),'۴','4'),'٤','4'),'۵','5'),'٥','5'),'۶','6'),'٦','6'),'۷','7'),'٧','7'),'۸','8'),'٨','8'),'۹','9'),'٩','9'), '[^0-9+]', '');
  SET p = CASE     WHEN v LIKE '+98%' THEN CONCAT('0', SUBSTR(v, 4))     WHEN v LIKE '0098%' THEN CONCAT('0', SUBSTR(v, 5))     WHEN v LIKE '98%' AND CHAR_LENGTH(v) = 12 THEN CONCAT('0', SUBSTR(v, 3))     WHEN v LIKE '9%' AND CHAR_LENGTH(v) = 10 THEN CONCAT('0', v)     ELSE NULLIF(v, '')   END;
END$$

CREATE PROCEDURE sp_sync_customer(IN cid INT)
BEGIN
  DECLARE p VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE raw VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE other INT DEFAULT NULL;
  DECLARE old_p VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE msg VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE EXIT HANDLER FOR 1213, 1205 RESIGNAL;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    GET DIAGNOSTICS CONDITION 1 msg = MESSAGE_TEXT;
    INSERT INTO contact_sync_issues (source, source_id, message) VALUES ('customers_tb', cid, msg);
  END;

  SET raw = (SELECT customer_phone_number FROM customers_tb WHERE id = cid);
  CALL sp_contact_phone(raw, p);
  -- A deleted customer releases the phone, so it can be registered again.
  IF EXISTS (SELECT 1 FROM customers_tb WHERE id = cid AND deleted_at IS NOT NULL) THEN
    SET p = NULL;
  END IF;
  SET old_p = (SELECT phone_normalized FROM contacts WHERE id = cid);
  SET other = (SELECT id FROM contacts WHERE phone_normalized = p AND id <> cid LIMIT 1);

  -- Same phone already used by another customer: keep this one without a normalized phone.
  IF other IS NOT NULL AND other < 1000000 THEN
    INSERT INTO contact_sync_issues (source, source_id, message)
    VALUES ('customers_tb', cid, CONCAT('duplicate phone with customer ', other));
    SET p = NULL;
    SET other = NULL;
  END IF;
  -- A bulk-only contact with this phone is merged into the customer contact.
  IF other IS NOT NULL THEN
    UPDATE contacts SET phone_normalized = NULL WHERE id = other;
  END IF;

  INSERT INTO contacts
    (id, mobile, phone_normalized, full_name, gender, age_group, description, comm_status,
     region_id, city_id, home_branch_id, source_id, created_by, created_at, archived_at)
  SELECT id, customer_phone_number, p, customer_name,
    COALESCE(gender,'نامشخص'), COALESCE(age_group,'نامشخص'), customer_description,
    IF(p IS NOT NULL AND p NOT REGEXP '^09[0-9]{9}$', 'invalid', 'allowed'),
    region_id, city_id, customer_branch_id, information_source_id, created_by,
    COALESCE(created_at, NOW()), deleted_at
  FROM customers_tb WHERE id = cid
  ON DUPLICATE KEY UPDATE
    mobile = VALUES(mobile), phone_normalized = VALUES(phone_normalized),
    full_name = VALUES(full_name), gender = VALUES(gender), age_group = VALUES(age_group),
    description = VALUES(description),
    comm_status = IF(comm_status = 'opted_out', comm_status, VALUES(comm_status)),
    region_id = VALUES(region_id), city_id = VALUES(city_id),
    home_branch_id = VALUES(home_branch_id), source_id = VALUES(source_id),
    archived_at = VALUES(archived_at);

  INSERT INTO contact_profiles
    (contact_id, national_code, official_position, legacy_address, visit_reason_id, visit_result_id)
  SELECT id, nationalCode, customer_official_position, customer_address, visit_reason_id, visit_result_id
  FROM customers_tb WHERE id = cid
  ON DUPLICATE KEY UPDATE
    national_code = VALUES(national_code), official_position = VALUES(official_position),
    legacy_address = VALUES(legacy_address), visit_reason_id = VALUES(visit_reason_id),
    visit_result_id = VALUES(visit_result_id);

  INSERT IGNORE INTO contact_group_members (group_id, contact_id, joined_at, added_by)
  SELECT 1000000, id, COALESCE(created_at, NOW()), created_by FROM customers_tb WHERE id = cid;

  INSERT INTO contact_club_profiles
    (contact_id, group_id, contract_id, contract_name_snapshot, joined_branch_id, joined_by, joined_at, origin)
  SELECT c.id, 1000000, c.contract_id, COALESCE(c.organization_name_snapshot, k.organization_name),
    c.customer_branch_id, c.created_by, COALESCE(c.created_at, NOW()), 'legacy'
  FROM customers_tb c LEFT JOIN contracts k ON k.id = c.contract_id WHERE c.id = cid
  ON DUPLICATE KEY UPDATE
    contract_id = VALUES(contract_id), contract_name_snapshot = VALUES(contract_name_snapshot),
    joined_branch_id = VALUES(joined_branch_id);

  IF other IS NOT NULL THEN
    INSERT IGNORE INTO contact_group_members (group_id, contact_id, joined_at, added_by, removed_at, removed_by)
    SELECT group_id, cid, joined_at, added_by, removed_at, removed_by
    FROM contact_group_members WHERE contact_id = other;
    DELETE FROM contact_group_members WHERE contact_id = other;
    DELETE FROM contacts WHERE id = other;
  END IF;

  -- The phone changed: group memberships follow the numbers listed in sms_bulk_numbers.
  IF old_p IS NOT NULL AND NOT (old_p <=> p) THEN
    DELETE FROM contact_group_members WHERE contact_id = cid AND group_id <> 1000000;
    BEGIN
      DECLARE done INT DEFAULT 0;
      DECLARE gid INT;
      DECLARE num VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
      DECLARE cur CURSOR FOR
        SELECT DISTINCT organization_id, normalized_phone FROM sms_bulk_numbers
        WHERE normalized_phone IN (old_p, p);
      DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;
      OPEN cur;
      read_loop: LOOP
        FETCH cur INTO gid, num;
        IF done = 1 THEN LEAVE read_loop; END IF;
        CALL sp_sync_member(gid, num);
        SET done = 0;
      END LOOP;
      CLOSE cur;
    END;
  END IF;
END$$

-- Recomputes one (group, phone) membership from sms_bulk_numbers.
CREATE PROCEDURE sp_sync_member(IN gid INT, IN bulk_phone VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci)
BEGIN
  DECLARE p VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE cid INT DEFAULT NULL;
  DECLARE total INT DEFAULT 0;
  DECLARE msg VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE EXIT HANDLER FOR 1213, 1205 RESIGNAL;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    GET DIAGNOSTICS CONDITION 1 msg = MESSAGE_TEXT;
    INSERT INTO contact_sync_issues (source, source_id, message) VALUES ('sms_bulk_numbers', gid, msg);
  END;

  CALL sp_contact_phone(bulk_phone, p);
  IF p IS NOT NULL THEN
    SET cid = (SELECT id FROM contacts WHERE phone_normalized = p LIMIT 1);
    SET total = (SELECT COUNT(*) FROM sms_bulk_numbers
                 WHERE organization_id = gid AND normalized_phone = bulk_phone);

    IF total = 0 THEN
      DELETE FROM contact_group_members WHERE group_id = gid AND contact_id = cid;
    ELSE
      IF cid IS NULL THEN
        INSERT INTO contacts
          (mobile, phone_normalized, full_name, gender, age_group, description, comm_status,
           region_id, city_id, created_by, created_at)
        SELECT phone_number, p, NULLIF(fullname,''), COALESCE(gender,'نامشخص'),
          COALESCE(age_group,'نامشخص'), NULLIF(description,''),
          IF(p NOT REGEXP '^09[0-9]{9}$', 'invalid', 'allowed'), region_id, city_id, created_by, created_at
        FROM sms_bulk_numbers WHERE organization_id = gid AND normalized_phone = bulk_phone LIMIT 1;
        SET cid = LAST_INSERT_ID();
      ELSEIF cid >= 1000000 THEN
        -- Bulk data only completes empty fields; customer data is never overwritten.
        UPDATE contacts c JOIN sms_bulk_numbers b
          ON b.organization_id = gid AND b.normalized_phone = bulk_phone
        SET c.full_name = COALESCE(NULLIF(b.fullname,''), c.full_name),
            c.gender = IF(COALESCE(b.gender,'نامشخص') = 'نامشخص', c.gender, b.gender),
            c.age_group = IF(COALESCE(b.age_group,'نامشخص') = 'نامشخص', c.age_group, b.age_group)
        WHERE c.id = cid;
      END IF;

      INSERT INTO contact_group_members (group_id, contact_id, joined_at, added_by, removed_at)
      SELECT organization_id, cid, MIN(created_at), MIN(created_by),
        IF(MAX(is_active) = 1, NULL, MAX(updated_at))
      FROM sms_bulk_numbers WHERE organization_id = gid AND normalized_phone = bulk_phone
      GROUP BY organization_id
      ON DUPLICATE KEY UPDATE removed_at = VALUES(removed_at);
    END IF;
  END IF;
END$$

DROP TRIGGER IF EXISTS trg_contacts_cust_ai$$
CREATE TRIGGER trg_contacts_cust_ai AFTER INSERT ON customers_tb FOR EACH ROW
CALL sp_sync_customer(NEW.id)$$

DROP TRIGGER IF EXISTS trg_contacts_cust_au$$
CREATE TRIGGER trg_contacts_cust_au AFTER UPDATE ON customers_tb FOR EACH ROW
CALL sp_sync_customer(NEW.id)$$

DROP TRIGGER IF EXISTS trg_contacts_num_ai$$
CREATE TRIGGER trg_contacts_num_ai AFTER INSERT ON sms_bulk_numbers FOR EACH ROW
CALL sp_sync_member(NEW.organization_id, NEW.normalized_phone)$$

DROP TRIGGER IF EXISTS trg_contacts_num_au$$
CREATE TRIGGER trg_contacts_num_au AFTER UPDATE ON sms_bulk_numbers FOR EACH ROW
BEGIN
  IF OLD.organization_id <> NEW.organization_id OR OLD.normalized_phone <> NEW.normalized_phone THEN
    CALL sp_sync_member(OLD.organization_id, OLD.normalized_phone);
  END IF;
  CALL sp_sync_member(NEW.organization_id, NEW.normalized_phone);
END$$

DROP TRIGGER IF EXISTS trg_contacts_num_ad$$
CREATE TRIGGER trg_contacts_num_ad AFTER DELETE ON sms_bulk_numbers FOR EACH ROW
CALL sp_sync_member(OLD.organization_id, OLD.normalized_phone)$$

DROP TRIGGER IF EXISTS trg_contacts_grp_ai$$
CREATE TRIGGER trg_contacts_grp_ai AFTER INSERT ON sms_bulk_organizations FOR EACH ROW
INSERT INTO contact_groups (id, group_name, region_id, city_id, contract_id, description, is_active, created_by, created_at, updated_at)
VALUES (NEW.id, NEW.organization_name, NEW.region_id, NEW.city_id, NEW.contract_id, NEW.description, NEW.is_active, NEW.created_by, NEW.created_at, NEW.updated_at)
ON DUPLICATE KEY UPDATE group_name = VALUES(group_name), region_id = VALUES(region_id), city_id = VALUES(city_id), contract_id = VALUES(contract_id), description = VALUES(description), is_active = VALUES(is_active)$$

DROP TRIGGER IF EXISTS trg_contacts_grp_au$$
CREATE TRIGGER trg_contacts_grp_au AFTER UPDATE ON sms_bulk_organizations FOR EACH ROW
INSERT INTO contact_groups (id, group_name, region_id, city_id, contract_id, description, is_active, created_by, created_at, updated_at)
VALUES (NEW.id, NEW.organization_name, NEW.region_id, NEW.city_id, NEW.contract_id, NEW.description, NEW.is_active, NEW.created_by, NEW.created_at, NEW.updated_at)
ON DUPLICATE KEY UPDATE group_name = VALUES(group_name), region_id = VALUES(region_id), city_id = VALUES(city_id), contract_id = VALUES(contract_id), description = VALUES(description), is_active = VALUES(is_active)$$

DROP TRIGGER IF EXISTS trg_contacts_grp_ad$$
CREATE TRIGGER trg_contacts_grp_ad AFTER DELETE ON sms_bulk_organizations FOR EACH ROW
BEGIN
  DELETE FROM contact_group_members WHERE group_id = OLD.id;
  DELETE FROM contact_groups WHERE id = OLD.id AND system_key IS NULL;
END$$

DELIMITER ;

ALTER TABLE contacts AUTO_INCREMENT = 1000000;
