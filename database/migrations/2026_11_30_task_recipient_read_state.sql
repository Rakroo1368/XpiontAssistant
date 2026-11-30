-- Track recipient-originated activity and creator read state independently per task recipient.
-- Existing activity is treated as already reviewed; future recipient activity increments activity_version.
ALTER TABLE task_recipients
    ADD COLUMN IF NOT EXISTS activity_version BIGINT(20) UNSIGNED NOT NULL DEFAULT 0 AFTER completed_at,
    ADD COLUMN IF NOT EXISTS creator_read_version BIGINT(20) UNSIGNED NOT NULL DEFAULT 0 AFTER activity_version;
