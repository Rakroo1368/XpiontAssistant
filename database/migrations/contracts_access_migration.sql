-- Contract classification and per-user contract management grants.
-- Existing records become national contracts by default.

ALTER TABLE `contracts`
    ADD COLUMN `contract_type` VARCHAR(20) NOT NULL DEFAULT 'national'
        AFTER `organization_name`,
    ADD COLUMN `region_id` INT(11) DEFAULT NULL
        AFTER `contract_type`,
    ADD KEY `idx_contracts_type_region` (`contract_type`, `region_id`);

ALTER TABLE `contracts`
    ADD CONSTRAINT `fk_contracts_region`
    FOREIGN KEY (`region_id`)
    REFERENCES `regions` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE;

CREATE TABLE `user_contracts` (
    `contract_id` BIGINT(20) UNSIGNED NOT NULL,
    `user_id` INT(11) NOT NULL,
    `granted_by` INT(11) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`contract_id`, `user_id`),
    KEY `idx_user_contracts_user` (`user_id`),
    KEY `idx_user_contracts_granted_by` (`granted_by`),
    CONSTRAINT `fk_user_contracts_contract`
        FOREIGN KEY (`contract_id`) REFERENCES `contracts` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_user_contracts_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_user_contracts_granted_by`
        FOREIGN KEY (`granted_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;
