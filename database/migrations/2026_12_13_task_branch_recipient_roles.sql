-- Branch recipients can be limited to specific roles (سمت) inside the chosen branch, so e.g. the
-- CEO who is "stationed" in a branch does not become a recipient. A branch is still ONE recipient;
-- a response by any eligible member counts for the whole branch.
-- No rows for a branch recipient = legacy behaviour (every branch member).
CREATE TABLE IF NOT EXISTS task_recipient_roles (
    task_recipient_id BIGINT UNSIGNED NOT NULL,
    role_id INT NOT NULL,
    PRIMARY KEY (task_recipient_id, role_id),
    KEY idx_task_recipient_roles_role (role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
