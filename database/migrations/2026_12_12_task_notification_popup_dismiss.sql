-- A popup that the user closes with the X must not appear again; the notification itself stays in the list.
ALTER TABLE task_notifications
    ADD COLUMN IF NOT EXISTS popup_dismissed_at DATETIME DEFAULT NULL AFTER read_at;
