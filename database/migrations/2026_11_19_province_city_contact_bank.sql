-- XPoint Assistant: Province / City foundation for branches, bulk contacts and customer club
-- Target: MariaDB 10.4+ / MySQL 8+
-- Run ONCE after taking a full database backup.
-- This migration intentionally keeps the existing `regions` table and IDs:
-- `regions` becomes the canonical province table without breaking user_regions ACLs.

-- Preflight: do not start a DDL migration if legacy customer state IDs contain data.
DROP PROCEDURE IF EXISTS `xpoint_preflight_drop_unused_states`;
DELIMITER //
CREATE PROCEDURE `xpoint_preflight_drop_unused_states`()
BEGIN
    IF EXISTS (SELECT 1 FROM `customers_tb` WHERE `state_id` IS NOT NULL LIMIT 1) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Migration stopped: customers_tb.state_id contains data; map it to regions before dropping states.';
    END IF;
END//
DELIMITER ;

CALL `xpoint_preflight_drop_unused_states`();
DROP PROCEDURE `xpoint_preflight_drop_unused_states`;

CREATE TABLE `cities` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `region_id` int(11) NOT NULL,
    `name` varchar(120) NOT NULL,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cities_region_name` (`region_id`, `name`),
    KEY `idx_cities_active_region` (`is_active`, `region_id`),
    CONSTRAINT `fk_cities_region`
        FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `branches`
    ADD COLUMN `city_id` int(11) DEFAULT NULL AFTER `region_id`,
    ADD KEY `idx_branches_city` (`city_id`),
    ADD CONSTRAINT `fk_branches_city`
        FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE `sms_bulk_organizations`
    ADD COLUMN `city_id` int(11) DEFAULT NULL AFTER `region_id`,
    ADD COLUMN `master_organization_id` int(11) DEFAULT NULL AFTER `city_id`,
    ADD KEY `idx_sms_bulk_organizations_city` (`city_id`),
    ADD KEY `idx_sms_bulk_organizations_master_org` (`master_organization_id`),
    ADD CONSTRAINT `fk_sms_bulk_organizations_city`
        FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    ADD CONSTRAINT `fk_sms_bulk_organizations_master_org`
        FOREIGN KEY (`master_organization_id`) REFERENCES `organizations` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL;

ALTER TABLE `customers_tb`
    ADD COLUMN `region_id` int(11) DEFAULT NULL AFTER `customer_branch_id`,
    ADD COLUMN `city_id` int(11) DEFAULT NULL AFTER `region_id`,
    ADD KEY `idx_customers_region` (`region_id`),
    ADD KEY `idx_customers_city` (`city_id`),
    ADD CONSTRAINT `fk_customers_region`
        FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    ADD CONSTRAINT `fk_customers_city`
        FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL;

-- Preserve geographic context for existing customer records where it can be inferred safely.
UPDATE `customers_tb` c
LEFT JOIN `branches` b ON b.id = c.customer_branch_id
SET c.region_id = b.region_id,
    c.city_id = b.city_id
WHERE c.region_id IS NULL AND c.city_id IS NULL;

ALTER TABLE `sms_bulk_numbers`
    ADD COLUMN `region_id` int(11) DEFAULT NULL AFTER `organization_id`,
    ADD COLUMN `city_id` int(11) DEFAULT NULL AFTER `region_id`,
    ADD COLUMN `master_organization_id` int(11) DEFAULT NULL AFTER `city_id`,
    ADD COLUMN `gender` enum('آقا','خانم','نامشخص') DEFAULT 'نامشخص' AFTER `fullname`,
    ADD COLUMN `age_group` enum('جوان','میانسال','کهنسال','نامشخص') DEFAULT 'نامشخص' AFTER `gender`,
    ADD COLUMN `customer_id` int(11) DEFAULT NULL AFTER `master_organization_id`,
    ADD COLUMN `contact_status` enum('unchecked','in_club','no_data') NOT NULL DEFAULT 'unchecked' AFTER `customer_id`,
    ADD COLUMN `contact_checked_at` datetime DEFAULT NULL AFTER `contact_status`;

-- Existing number rows inherit their current group's province and optional city.
UPDATE `sms_bulk_numbers` n
INNER JOIN `sms_bulk_organizations` o ON o.id = n.organization_id
SET n.region_id = o.region_id,
    n.city_id = o.city_id,
    n.master_organization_id = o.master_organization_id;

ALTER TABLE `sms_bulk_numbers`
    MODIFY COLUMN `region_id` int(11) NOT NULL,
    ADD KEY `idx_sms_bulk_numbers_region_city` (`region_id`, `city_id`),
    ADD KEY `idx_sms_bulk_numbers_customer` (`customer_id`),
    ADD KEY `idx_sms_bulk_numbers_master_org` (`master_organization_id`),
    ADD KEY `idx_sms_bulk_numbers_contact_status` (`contact_status`),
    ADD CONSTRAINT `fk_sms_bulk_numbers_region`
        FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    ADD CONSTRAINT `fk_sms_bulk_numbers_city`
        FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    ADD CONSTRAINT `fk_sms_bulk_numbers_master_org`
        FOREIGN KEY (`master_organization_id`) REFERENCES `organizations` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    ADD CONSTRAINT `fk_sms_bulk_numbers_customer`
        FOREIGN KEY (`customer_id`) REFERENCES `customers_tb` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL;

-- Remove the confirmed-unused legacy states relation after the preflight check.
ALTER TABLE `customers_tb`
    DROP FOREIGN KEY `fk_customer_state`,
    DROP INDEX `fk_customer_state`,
    DROP COLUMN `state_id`;

DROP TABLE `states`;

-- Add the contact-bank permissions, but do not grant them to any user or role.
INSERT IGNORE INTO `permissions` (`permissions_name`, `permissions_slug`, `permissions_module`) VALUES
    ('مشاهده بانک اطلاعات مخاطبان', 'view_contact_bank', 'مدیریت مشتریان'),
    ('مدیریت بانک اطلاعات مخاطبان', 'manage_contact_bank', 'مدیریت مشتریان');

-- NOTE:
-- After this migration, populate cities for each province before assigning cities
-- to branches or city-specific bulk groups. Province-wide groups keep city_id NULL.
