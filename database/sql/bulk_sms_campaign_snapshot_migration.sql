-- Bulk SMS queue v2: campaign description, recipient range and immutable price snapshot.
-- Run once after confirming the existing columns with SHOW COLUMNS.
-- This migration does not alter sms_messages or sms_reports.

ALTER TABLE sms_bulk_dispatches
    ADD COLUMN description VARCHAR(500) NULL AFTER organization_id,
    ADD COLUMN recipient_start INT UNSIGNED NULL AFTER recipient_count,
    ADD COLUMN recipient_end INT UNSIGNED NULL AFTER recipient_start,
    ADD COLUMN message_segments SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER recipient_end,
    ADD COLUMN unit_segment_price DECIMAL(18,4) NOT NULL DEFAULT 0.0000 AFTER message_segments,
    ADD COLUMN estimated_cost DECIMAL(18,4) NOT NULL DEFAULT 0.0000 AFTER unit_segment_price;
