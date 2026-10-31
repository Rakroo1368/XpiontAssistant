-- Bulk SMS scheduling, pricing, immutable recipient snapshots, and queue jobs.
-- Additive migration. Review and run once on the application database.
-- Price is interpreted as the price of ONE SMS segment for ONE recipient.
-- Existing sms_messages and sms_reports are intentionally untouched.

ALTER TABLE sms_bulk_numbers
    ADD COLUMN fullname VARCHAR(200) NULL AFTER normalized_phone;

ALTER TABLE sms_panels
    ADD COLUMN max_recipients_per_request INT UNSIGNED NOT NULL DEFAULT 499
        COMMENT 'Maximum recipients accepted in one API request';

ALTER TABLE sms_panel_accounts
    ADD COLUMN price DECIMAL(18,4) NOT NULL DEFAULT 0
        COMMENT 'Price per SMS segment per recipient for this sender account';

ALTER TABLE sms_bulk_dispatches
    ADD COLUMN send_description VARCHAR(500) NULL AFTER message_text,
    ADD COLUMN message_char_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER send_description,
    ADD COLUMN message_segments SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER message_char_count,
    ADD COLUMN unit_segment_price DECIMAL(18,4) NOT NULL DEFAULT 0 AFTER message_segments,
    ADD COLUMN estimated_cost DECIMAL(18,4) NOT NULL DEFAULT 0 AFTER unit_segment_price,
    ADD COLUMN send_mode ENUM('immediate','scheduled') NOT NULL DEFAULT 'immediate' AFTER estimated_cost,
    ADD COLUMN recipient_range_start INT UNSIGNED NULL AFTER send_mode,
    ADD COLUMN recipient_range_end INT UNSIGNED NULL AFTER recipient_range_start;

CREATE TABLE IF NOT EXISTS sms_bulk_queue (
    id BIGINT NOT NULL AUTO_INCREMENT,
    dispatch_id BIGINT NOT NULL,
    sequence_no INT UNSIGNED NOT NULL,
    job_type ENUM('webservice_chunk','file_upload') NOT NULL,
    recipient_count INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('pending','processing','submitted','failed','unknown','cancelled') NOT NULL DEFAULT 'pending',
    available_at DATETIME NOT NULL,
    locked_at DATETIME NULL,
    lock_token CHAR(36) NULL,
    started_at DATETIME NULL,
    completed_at DATETIME NULL,
    attempt_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    provider_bulk_ids JSON NULL,
    last_error TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sms_bulk_queue_dispatch_sequence (dispatch_id, sequence_no),
    KEY idx_sms_bulk_queue_ready (status, available_at, id),
    KEY idx_sms_bulk_queue_dispatch (dispatch_id, status),
    CONSTRAINT fk_sms_bulk_queue_dispatch
        FOREIGN KEY (dispatch_id) REFERENCES sms_bulk_dispatches (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE sms_bulk_message_reports
    ADD COLUMN queue_id BIGINT NULL AFTER dispatch_id,
    ADD KEY idx_sms_bulk_report_queue (queue_id),
    ADD CONSTRAINT fk_sms_bulk_report_queue
        FOREIGN KEY (queue_id) REFERENCES sms_bulk_queue (id)
        ON UPDATE CASCADE ON DELETE SET NULL;
