-- Chat-style conversation per task recipient.
-- Messages from the task creator are stored in task_responses too (author_side = 'creator'),
-- so attachments and linked events work for both sides without extra tables.
-- Existing rows are recipient-side responses.
ALTER TABLE task_responses
    ADD COLUMN IF NOT EXISTS author_side ENUM('recipient','creator') NOT NULL DEFAULT 'recipient' AFTER submitted_by;
