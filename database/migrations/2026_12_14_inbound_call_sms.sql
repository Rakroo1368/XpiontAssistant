-- Automatic SMS for inbound calls.
-- 1) A template can target "known customer" (name is inserted) or "unknown number" callers.
ALTER TABLE sms_templates
    ADD COLUMN IF NOT EXISTS call_variant ENUM('any','known_customer','unknown_customer') NOT NULL DEFAULT 'any' AFTER category_id;

-- 2) Per source server switch.
ALTER TABLE source_servers
    ADD COLUMN IF NOT EXISTS inbound_sms_enabled TINYINT(1) NOT NULL DEFAULT 0;

-- 3) Default SMS account used by this feature (single row, id = 1).
CREATE TABLE IF NOT EXISTS inbound_call_sms_settings (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    default_sms_account_id INT NULL,
    updated_by INT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO inbound_call_sms_settings (id, default_sms_account_id) VALUES (1, NULL);

-- 4) Queue + dedup log. UNIQUE(template_id, phone): a number receives each template once;
--    a newly created template is sent to the same number again on its next call.
CREATE TABLE IF NOT EXISTS inbound_call_sms_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    central_call_id BIGINT UNSIGNED NOT NULL,
    source_server_id INT UNSIGNED NOT NULL,
    branch_id INT NOT NULL,
    template_id INT NOT NULL,
    customer_id INT NULL,
    phone VARCHAR(15) NOT NULL,
    status ENUM('pending','processing','sent','failed') NOT NULL DEFAULT 'pending',
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    sms_message_id INT NULL,
    error VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    claimed_at DATETIME NULL,
    processed_at DATETIME NULL,
    UNIQUE KEY uq_inbound_sms_template_phone (template_id, phone),
    KEY idx_inbound_sms_status (status, id),
    KEY idx_inbound_sms_call (central_call_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
