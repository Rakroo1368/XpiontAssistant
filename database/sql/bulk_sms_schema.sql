-- Bulk SMS foundation schema
-- Safe, additive migration. Does not alter sms_messages or sms_reports.
-- Run once against the application's database after reviewing the target schema.

CREATE TABLE IF NOT EXISTS sms_bulk_organizations (
    id INT NOT NULL AUTO_INCREMENT,
    organization_name VARCHAR(190) NOT NULL,
    description VARCHAR(500) NULL,
    created_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sms_bulk_organizations_name (organization_name),
    KEY idx_sms_bulk_organizations_created_by (created_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sms_bulk_numbers (
    id INT NOT NULL AUTO_INCREMENT,
    organization_id INT NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    normalized_phone VARCHAR(20) NOT NULL,
    source ENUM('manual', 'excel', 'import') NOT NULL DEFAULT 'manual',
    description VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sms_bulk_numbers_org_phone (organization_id, normalized_phone),
    KEY idx_sms_bulk_numbers_phone (normalized_phone),
    KEY idx_sms_bulk_numbers_org_active (organization_id, is_active),
    CONSTRAINT fk_sms_bulk_numbers_organization
        FOREIGN KEY (organization_id) REFERENCES sms_bulk_organizations (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sms_bulk_dispatches (
    id BIGINT NOT NULL AUTO_INCREMENT,
    organization_id INT NULL,
    panel_id INT NOT NULL,
    sms_account_id INT NOT NULL,
    sender_number_id INT NULL,
    sender_number VARCHAR(32) NOT NULL,
    send_method ENUM('file', 'webservice', 'group') NOT NULL,
    message_text TEXT NOT NULL,
    status ENUM('draft', 'queued', 'processing', 'submitted', 'checking', 'completed', 'partial', 'failed', 'cancelled', 'unknown') NOT NULL DEFAULT 'draft',
    provider_bulk_ids JSON NULL,
    recipient_count INT UNSIGNED NOT NULL DEFAULT 0,
    valid_count INT UNSIGNED NOT NULL DEFAULT 0,
    invalid_count INT UNSIGNED NOT NULL DEFAULT 0,
    duplicate_count INT UNSIGNED NOT NULL DEFAULT 0,
    submitted_count INT UNSIGNED NOT NULL DEFAULT 0,
    delivered_count INT UNSIGNED NOT NULL DEFAULT 0,
    failed_count INT UNSIGNED NOT NULL DEFAULT 0,
    blacklisted_count INT UNSIGNED NOT NULL DEFAULT 0,
    unknown_count INT UNSIGNED NOT NULL DEFAULT 0,
    scheduled_at DATETIME NULL,
    started_at DATETIME NULL,
    completed_at DATETIME NULL,
    retry_of_dispatch_id BIGINT NULL,
    last_report_sync_at DATETIME NULL,
    last_error TEXT NULL,
    created_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_sms_bulk_dispatch_status_created (status, created_at),
    KEY idx_sms_bulk_dispatch_org_created (organization_id, created_at),
    KEY idx_sms_bulk_dispatch_account (sms_account_id),
    KEY idx_sms_bulk_dispatch_retry (retry_of_dispatch_id),
    CONSTRAINT fk_sms_bulk_dispatch_organization
        FOREIGN KEY (organization_id) REFERENCES sms_bulk_organizations (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_sms_bulk_dispatch_panel
        FOREIGN KEY (panel_id) REFERENCES sms_panels (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_sms_bulk_dispatch_account
        FOREIGN KEY (sms_account_id) REFERENCES sms_panel_accounts (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_sms_bulk_dispatch_sender_number
        FOREIGN KEY (sender_number_id) REFERENCES sms_numbers (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_sms_bulk_dispatch_retry
        FOREIGN KEY (retry_of_dispatch_id) REFERENCES sms_bulk_dispatches (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sms_bulk_message_reports (
    id BIGINT NOT NULL AUTO_INCREMENT,
    dispatch_id BIGINT NOT NULL,
    bulk_number_id INT NULL,
    recipient_number VARCHAR(20) NOT NULL,
    message_text TEXT NOT NULL,
    provider_bulk_id VARCHAR(190) NULL,
    provider_reference VARCHAR(190) NULL,
    status ENUM('pending', 'processing', 'submitted', 'sent', 'delivered', 'failed', 'blacklisted', 'not_sent', 'unknown', 'cancelled') NOT NULL DEFAULT 'pending',
    provider_status_code VARCHAR(64) NULL,
    error_code VARCHAR(100) NULL,
    error_message TEXT NULL,
    segments SMALLINT UNSIGNED NULL,
    cost DECIMAL(14,4) NULL,
    attempt_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    provider_response JSON NULL,
    last_checked_at DATETIME NULL,
    sent_at DATETIME NULL,
    delivered_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sms_bulk_report_dispatch_recipient (dispatch_id, recipient_number),
    KEY idx_sms_bulk_report_dispatch_status (dispatch_id, status),
    KEY idx_sms_bulk_report_provider_bulk (provider_bulk_id),
    KEY idx_sms_bulk_report_provider_reference (provider_reference),
    KEY idx_sms_bulk_report_recipient (recipient_number),
    CONSTRAINT fk_sms_bulk_report_dispatch
        FOREIGN KEY (dispatch_id) REFERENCES sms_bulk_dispatches (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_sms_bulk_report_number
        FOREIGN KEY (bulk_number_id) REFERENCES sms_bulk_numbers (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
