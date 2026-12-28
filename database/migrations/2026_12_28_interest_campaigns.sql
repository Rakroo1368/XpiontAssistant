-- SMS to members by interest. Run after 2026_12_27_interests.sql.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS interest_campaigns (
  id INT NOT NULL AUTO_INCREMENT,
  target_type ENUM('topic','category') NOT NULL,
  target_id INT NOT NULL,
  template_id INT NOT NULL,
  sms_account_id INT NOT NULL,
  branch_id INT NOT NULL,
  created_by INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_campaign_target (target_type, target_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS interest_campaign_recipients (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  campaign_id INT NOT NULL,
  contact_id INT NOT NULL,
  phone VARCHAR(20) NOT NULL,
  status ENUM('pending','processing','sent','failed','skipped') NOT NULL DEFAULT 'pending',
  sms_message_id INT NULL,
  error VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_campaign_contact (campaign_id, contact_id),
  KEY idx_recipient_status (status, id),
  CONSTRAINT fk_recipient_campaign FOREIGN KEY (campaign_id) REFERENCES interest_campaigns(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO template_categories (name, category_key, is_active, is_deletable)
VALUES ('علاقه‌مندی‌ها', 'interests', 1, 0);

INSERT IGNORE INTO permissions (permissions_name, permissions_slug, permissions_module) VALUES
('ارسال پیامک به علاقه‌مندان', 'send_interest_sms', 'customers');
