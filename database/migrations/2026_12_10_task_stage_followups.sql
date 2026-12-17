-- Stage-based follow-ups: at close time the snapshot also records every active recipient with
-- the response/execution status they had, so the creator can create different next tasks
-- for different status groups (e.g. next stage for "done", follow-up for "not done").
-- Legacy snapshot items (unanswered only) keep NULL statuses and in_unanswered_list = 1.
ALTER TABLE task_unanswered_snapshot_items
    ADD COLUMN IF NOT EXISTS response_status ENUM('not_required','pending','responded') DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS execution_status ENUM('new','tracking','in_progress','done') DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS status_captured_at DATETIME DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS in_unanswered_list TINYINT(1) NOT NULL DEFAULT 1;

ALTER TABLE task_followups
    ADD COLUMN IF NOT EXISTS purpose ENUM('followup','next_stage') NOT NULL DEFAULT 'followup' AFTER snapshot_id;
