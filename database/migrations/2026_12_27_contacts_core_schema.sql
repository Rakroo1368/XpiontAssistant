-- Stage 3-B: unified contacts core. Additive only; no existing table is changed.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS contacts (
  id INT NOT NULL AUTO_INCREMENT,
  mobile VARCHAR(30) NULL,
  phone_normalized VARCHAR(20) NULL,
  full_name VARCHAR(200) NULL,
  gender ENUM('آقا','خانم','نامشخص') NOT NULL DEFAULT 'نامشخص',
  age_group ENUM('جوان','میانسال','کهنسال','نامشخص') NOT NULL DEFAULT 'نامشخص',
  description VARCHAR(500) NULL,
  comm_status ENUM('allowed','opted_out','invalid') NOT NULL DEFAULT 'allowed',
  region_id INT NULL,
  city_id INT NULL,
  home_branch_id INT NULL,
  source_id INT NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  archived_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_contacts_phone (phone_normalized),
  KEY idx_contacts_name (full_name),
  KEY idx_contacts_place (region_id, city_id),
  KEY idx_contacts_branch (home_branch_id, archived_at),
  CONSTRAINT fk_contacts_region FOREIGN KEY (region_id) REFERENCES regions(id) ON DELETE SET NULL,
  CONSTRAINT fk_contacts_city FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE SET NULL,
  CONSTRAINT fk_contacts_branch FOREIGN KEY (home_branch_id) REFERENCES branches(id) ON DELETE SET NULL,
  CONSTRAINT fk_contacts_source FOREIGN KEY (source_id) REFERENCES information_sources(id) ON DELETE SET NULL,
  CONSTRAINT fk_contacts_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_profiles (
  contact_id INT NOT NULL,
  national_code VARCHAR(11) NULL,
  official_position VARCHAR(100) NULL,
  legacy_address VARCHAR(250) NULL,
  visit_reason_id INT NULL,
  visit_result_id INT NULL,
  PRIMARY KEY (contact_id),
  CONSTRAINT fk_profile_contact FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE,
  CONSTRAINT fk_profile_reason FOREIGN KEY (visit_reason_id) REFERENCES visit_reasons(id) ON DELETE SET NULL,
  CONSTRAINT fk_profile_result FOREIGN KEY (visit_result_id) REFERENCES visit_results(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_groups (
  id INT NOT NULL AUTO_INCREMENT,
  group_name VARCHAR(190) NOT NULL,
  system_key VARCHAR(30) NULL,
  region_id INT NULL,
  city_id INT NULL,
  contract_id BIGINT UNSIGNED NULL,
  description VARCHAR(500) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_contact_groups_system (system_key),
  KEY idx_contact_groups_place (region_id, city_id, is_active),
  CONSTRAINT fk_cgroups_region FOREIGN KEY (region_id) REFERENCES regions(id) ON DELETE SET NULL,
  CONSTRAINT fk_cgroups_city FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE SET NULL,
  CONSTRAINT fk_cgroups_contract FOREIGN KEY (contract_id) REFERENCES contracts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_group_members (
  group_id INT NOT NULL,
  contact_id INT NOT NULL,
  joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  added_by INT NULL,
  removed_at DATETIME NULL,
  removed_by INT NULL,
  PRIMARY KEY (group_id, contact_id),
  KEY idx_members_contact (contact_id, removed_at),
  KEY idx_members_group (group_id, removed_at),
  CONSTRAINT fk_members_group FOREIGN KEY (group_id) REFERENCES contact_groups(id),
  CONSTRAINT fk_members_contact FOREIGN KEY (contact_id) REFERENCES contacts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_club_profiles (
  contact_id INT NOT NULL,
  group_id INT NOT NULL,
  contract_id BIGINT UNSIGNED NULL,
  contract_name_snapshot VARCHAR(190) NULL,
  joined_branch_id INT NULL,
  joined_by INT NULL,
  joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  origin ENUM('app','legacy') NOT NULL DEFAULT 'app',
  PRIMARY KEY (contact_id),
  KEY idx_club_contract (contract_id),
  KEY idx_club_branch (joined_branch_id, joined_at),
  CONSTRAINT fk_club_member FOREIGN KEY (group_id, contact_id)
    REFERENCES contact_group_members(group_id, contact_id),
  CONSTRAINT fk_club_contract FOREIGN KEY (contract_id) REFERENCES contracts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- When the application switches to the new tables, set cutover_at.
-- The load script then refuses to run, so live data cannot be wiped.
CREATE TABLE IF NOT EXISTS contact_migration_state (
  id TINYINT NOT NULL,
  cutover_at DATETIME NULL,
  loaded_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO contact_migration_state (id) VALUES (1);
