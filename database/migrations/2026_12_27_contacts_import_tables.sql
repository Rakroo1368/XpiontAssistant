-- Stage 4: import history. Additive. Cleared by the load script before cutover.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS contact_import_batches (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  group_id INT NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  total_rows INT UNSIGNED NOT NULL DEFAULT 0,
  new_count INT UNSIGNED NOT NULL DEFAULT 0,
  matched_count INT UNSIGNED NOT NULL DEFAULT 0,
  duplicate_count INT UNSIGNED NOT NULL DEFAULT 0,
  invalid_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_import_group (group_id, created_at),
  CONSTRAINT fk_import_group FOREIGN KEY (group_id) REFERENCES contact_groups(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_import_rows (
  batch_id BIGINT UNSIGNED NOT NULL,
  row_no INT UNSIGNED NOT NULL,
  phone_raw VARCHAR(50) NULL,
  contact_id INT NULL,
  result ENUM('new','matched','duplicate','invalid') NOT NULL,
  error VARCHAR(255) NULL,
  PRIMARY KEY (batch_id, row_no),
  KEY idx_import_contact (contact_id),
  CONSTRAINT fk_irow_batch FOREIGN KEY (batch_id) REFERENCES contact_import_batches(id) ON DELETE CASCADE,
  CONSTRAINT fk_irow_contact FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
