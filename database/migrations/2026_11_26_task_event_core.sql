-- XPoint Assistant: Task and Event foundation
-- Target database baseline: main/total_sql.sql (2026-11-26)
-- Compatible with MariaDB 10.4+.
-- Run this migration once. It intentionally does not grant these permissions
-- to any role; access must be assigned explicitly by an authorized administrator.

CREATE TABLE IF NOT EXISTS task_unit_permissions (
    id INT(11) NOT NULL AUTO_INCREMENT,
    source_unit_id INT(11) NOT NULL,
    target_unit_id INT(11) NOT NULL,
    granted_by INT(11) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_task_unit_direction (source_unit_id, target_unit_id),
    KEY idx_task_unit_target (target_unit_id, is_active),
    KEY idx_task_unit_granted_by (granted_by),
    CONSTRAINT fk_task_unit_source FOREIGN KEY (source_unit_id) REFERENCES units(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_unit_target FOREIGN KEY (target_unit_id) REFERENCES units(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_unit_grantor FOREIGN KEY (granted_by) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS tasks (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    creator_user_id INT(11) NOT NULL,
    creator_unit_id INT(11) DEFAULT NULL,
    target_unit_id INT(11) DEFAULT NULL,
    popup_enabled TINYINT(1) NOT NULL DEFAULT 0,
    task_kind ENUM('organizational','personal_reminder','branch_reminder') NOT NULL DEFAULT 'organizational',
    delivery_type ENUM('notice','report') NOT NULL DEFAULT 'report',
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    priority ENUM('normal','important','urgent') NOT NULL DEFAULT 'normal',
    due_at DATETIME DEFAULT NULL,
    hierarchy_visibility TINYINT(1) NOT NULL DEFAULT 0,
    branch_response_policy ENUM('any_member') NOT NULL DEFAULT 'any_member',
    status ENUM('draft','active','awaiting_review','closed','cancelled') NOT NULL DEFAULT 'active',
    closed_by INT(11) DEFAULT NULL,
    closed_at DATETIME DEFAULT NULL,
    closed_reason TEXT DEFAULT NULL,
    deleted_by INT(11) DEFAULT NULL,
    deleted_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tasks_creator_status (creator_user_id, status, created_at),
    KEY idx_tasks_due_status (due_at, status),
    KEY idx_tasks_unit_status (creator_unit_id, status),
    KEY idx_tasks_kind_status (task_kind, status),
    CONSTRAINT fk_tasks_creator FOREIGN KEY (creator_user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_tasks_creator_unit FOREIGN KEY (creator_unit_id) REFERENCES units(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_tasks_target_unit FOREIGN KEY (target_unit_id) REFERENCES units(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_tasks_closed_by FOREIGN KEY (closed_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_tasks_deleted_by FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS task_recipients (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    task_id BIGINT(20) UNSIGNED NOT NULL,
    recipient_type ENUM('individual','branch') NOT NULL,
    recipient_user_id INT(11) DEFAULT NULL,
    recipient_branch_id INT(11) DEFAULT NULL,
    recipient_name_snapshot VARCHAR(150) DEFAULT NULL,
    recipient_role_snapshot VARCHAR(100) DEFAULT NULL,
    recipient_branch_snapshot VARCHAR(100) DEFAULT NULL,
    response_status ENUM('not_required','pending','responded') NOT NULL DEFAULT 'pending',
    execution_status ENUM('new','tracking','in_progress','done') NOT NULL DEFAULT 'new',
    response_user_id INT(11) DEFAULT NULL,
    first_responded_at DATETIME DEFAULT NULL,
    completed_at DATETIME DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    removed_at DATETIME DEFAULT NULL,
    removed_by INT(11) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_task_recipient_user (task_id, recipient_user_id),
    UNIQUE KEY uq_task_recipient_branch (task_id, recipient_branch_id),
    KEY idx_task_recipient_user_status (recipient_user_id, response_status, execution_status),
    KEY idx_task_recipient_branch_status (recipient_branch_id, response_status, execution_status),
    KEY idx_task_recipient_task_status (task_id, response_status, execution_status),
    KEY idx_task_recipient_active_status (task_id, is_active, response_status),
    CONSTRAINT chk_task_recipient_target CHECK (
        (recipient_type = 'individual' AND recipient_user_id IS NOT NULL AND recipient_branch_id IS NULL)
        OR
        (recipient_type = 'branch' AND recipient_branch_id IS NOT NULL AND recipient_user_id IS NULL)
    ),
    CONSTRAINT fk_task_recipients_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_recipients_user FOREIGN KEY (recipient_user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_recipients_branch FOREIGN KEY (recipient_branch_id) REFERENCES branches(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_recipients_responder FOREIGN KEY (response_user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_task_recipients_removed_by FOREIGN KEY (removed_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS events (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    creator_user_id INT(11) NOT NULL,
    title VARCHAR(200) NOT NULL,
    event_type VARCHAR(80) DEFAULT NULL,
    occurred_at DATETIME NOT NULL,
    description MEDIUMTEXT DEFAULT NULL,
    location_text VARCHAR(255) DEFAULT NULL,
    region_id INT(11) DEFAULT NULL,
    branch_id INT(11) DEFAULT NULL,
    unit_id INT(11) DEFAULT NULL,
    deleted_by INT(11) DEFAULT NULL,
    deleted_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_events_creator_date (creator_user_id, occurred_at),
    KEY idx_events_branch_date (branch_id, occurred_at),
    KEY idx_events_region_date (region_id, occurred_at),
    KEY idx_events_unit_date (unit_id, occurred_at),
    CONSTRAINT fk_events_creator FOREIGN KEY (creator_user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_events_region FOREIGN KEY (region_id) REFERENCES regions(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_events_branch FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_events_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_events_deleted_by FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS event_tasks (
    event_id BIGINT(20) UNSIGNED NOT NULL,
    task_id BIGINT(20) UNSIGNED NOT NULL,
    linked_by INT(11) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (event_id, task_id),
    KEY idx_event_tasks_task (task_id),
    CONSTRAINT fk_event_tasks_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_event_tasks_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_event_tasks_linked_by FOREIGN KEY (linked_by) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS event_participants (
    event_id BIGINT(20) UNSIGNED NOT NULL,
    user_id INT(11) NOT NULL,
    added_by INT(11) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (event_id, user_id),
    KEY idx_event_participants_user (user_id, event_id),
    CONSTRAINT fk_event_participants_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_event_participants_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_event_participants_added_by FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS task_responses (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    task_recipient_id BIGINT(20) UNSIGNED NOT NULL,
    submitted_by INT(11) NOT NULL,
    response_type ENUM('text','event','mixed') NOT NULL DEFAULT 'text',
    response_kind ENUM('report','question') NOT NULL DEFAULT 'report',
    response_text MEDIUMTEXT DEFAULT NULL,
    supersedes_response_id BIGINT(20) UNSIGNED DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_task_responses_recipient_date (task_recipient_id, created_at),
    KEY idx_task_responses_submitter (submitted_by, created_at),
    KEY idx_task_responses_supersedes (supersedes_response_id),
    CONSTRAINT fk_task_responses_recipient FOREIGN KEY (task_recipient_id) REFERENCES task_recipients(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_responses_submitter FOREIGN KEY (submitted_by) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_responses_supersedes FOREIGN KEY (supersedes_response_id) REFERENCES task_responses(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS work_attachments (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    owner_type ENUM('task','task_response','event') NOT NULL,
    owner_id BIGINT(20) UNSIGNED NOT NULL,
    uploaded_by INT(11) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    storage_path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(150) NOT NULL,
    file_size BIGINT(20) UNSIGNED NOT NULL,
    sha256 CHAR(64) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_by INT(11) DEFAULT NULL,
    deleted_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_work_attachments_owner (owner_type, owner_id, deleted_at),
    KEY idx_work_attachments_uploader (uploaded_by, created_at),
    CONSTRAINT fk_work_attachments_uploader FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_work_attachments_deleted_by FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS task_history (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    task_id BIGINT(20) UNSIGNED NOT NULL,
    actor_user_id INT(11) NOT NULL,
    action VARCHAR(80) NOT NULL,
    before_data LONGTEXT DEFAULT NULL,
    after_data LONGTEXT DEFAULT NULL,
    reason TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_task_history_task_date (task_id, created_at),
    KEY idx_task_history_actor (actor_user_id, created_at),
    CONSTRAINT fk_task_history_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_history_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE IF NOT EXISTS task_recipient_history (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    task_recipient_id BIGINT(20) UNSIGNED NOT NULL,
    actor_user_id INT(11) NOT NULL,
    action VARCHAR(80) NOT NULL,
    before_data LONGTEXT DEFAULT NULL,
    after_data LONGTEXT DEFAULT NULL,
    reason TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_task_recipient_history_recipient (task_recipient_id, created_at),
    KEY idx_task_recipient_history_actor (actor_user_id, created_at),
    CONSTRAINT fk_task_recipient_history_recipient FOREIGN KEY (task_recipient_id) REFERENCES task_recipients(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_recipient_history_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS event_history (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    event_id BIGINT(20) UNSIGNED NOT NULL,
    actor_user_id INT(11) NOT NULL,
    action VARCHAR(80) NOT NULL,
    before_data LONGTEXT DEFAULT NULL,
    after_data LONGTEXT DEFAULT NULL,
    reason TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_event_history_event_date (event_id, created_at),
    KEY idx_event_history_actor (actor_user_id, created_at),
    CONSTRAINT fk_event_history_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_event_history_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS task_unanswered_snapshots (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    task_id BIGINT(20) UNSIGNED NOT NULL,
    generated_by INT(11) NOT NULL,
    snapshot_reason ENUM('deadline','creator_closed') NOT NULL,
    snapshot_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_task_unanswered_snapshot (task_id),
    CONSTRAINT fk_task_unanswered_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_unanswered_generator FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS task_unanswered_snapshot_items (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    snapshot_id BIGINT(20) UNSIGNED NOT NULL,
    recipient_type ENUM('individual','branch') NOT NULL,
    recipient_user_id INT(11) DEFAULT NULL,
    recipient_branch_id INT(11) DEFAULT NULL,
    recipient_name_snapshot VARCHAR(150) DEFAULT NULL,
    recipient_role_snapshot VARCHAR(100) DEFAULT NULL,
    recipient_branch_snapshot VARCHAR(100) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_task_unanswered_items_snapshot (snapshot_id),
    UNIQUE KEY uq_task_unanswered_item_user (snapshot_id, recipient_user_id),
    UNIQUE KEY uq_task_unanswered_item_branch (snapshot_id, recipient_branch_id),
    CONSTRAINT chk_task_unanswered_item_target CHECK (
        (recipient_type = 'individual' AND recipient_user_id IS NOT NULL AND recipient_branch_id IS NULL)
        OR
        (recipient_type = 'branch' AND recipient_branch_id IS NOT NULL AND recipient_user_id IS NULL)
    ),
    CONSTRAINT fk_task_unanswered_items_snapshot FOREIGN KEY (snapshot_id) REFERENCES task_unanswered_snapshots(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_unanswered_items_user FOREIGN KEY (recipient_user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_unanswered_items_branch FOREIGN KEY (recipient_branch_id) REFERENCES branches(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS task_notifications (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    recipient_user_id INT(11) NOT NULL,
    task_id BIGINT(20) UNSIGNED DEFAULT NULL,
    event_id BIGINT(20) UNSIGNED DEFAULT NULL,
    notification_type VARCHAR(80) NOT NULL,
    title VARCHAR(200) NOT NULL,
    message VARCHAR(500) DEFAULT NULL,
    scheduled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at DATETIME DEFAULT NULL,
    read_at DATETIME DEFAULT NULL,
    status ENUM('pending','sent','failed','cancelled') NOT NULL DEFAULT 'pending',
    attempts TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
    last_error VARCHAR(500) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_task_notifications_due (status, scheduled_at),
    KEY idx_task_notifications_user_read (recipient_user_id, read_at, created_at),
    KEY idx_task_notifications_task (task_id),
    KEY idx_task_notifications_event (event_id),
    CONSTRAINT chk_task_notification_parent CHECK (task_id IS NOT NULL OR event_id IS NOT NULL),
    CONSTRAINT fk_task_notifications_user FOREIGN KEY (recipient_user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_notifications_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_notifications_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO permissions (permissions_name, permissions_slug, permissions_module)
SELECT 'مشاهده تسک‌ها', 'view_tasks', 'tasks'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE permissions_slug = 'view_tasks');

INSERT INTO permissions (permissions_name, permissions_slug, permissions_module)
SELECT 'ایجاد تسک', 'create_tasks', 'tasks'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE permissions_slug = 'create_tasks');

INSERT INTO permissions (permissions_name, permissions_slug, permissions_module)
SELECT 'مدیریت تسک‌ها', 'manage_tasks', 'tasks'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE permissions_slug = 'manage_tasks');

INSERT INTO permissions (permissions_name, permissions_slug, permissions_module)
SELECT 'مشاهده گزارش تسک‌ها', 'view_task_reports', 'tasks'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE permissions_slug = 'view_task_reports');

INSERT INTO permissions (permissions_name, permissions_slug, permissions_module)
SELECT 'مدیریت ارجاع بین واحدی تسک‌ها', 'manage_task_unit_permissions', 'tasks'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE permissions_slug = 'manage_task_unit_permissions');

INSERT INTO permissions (permissions_name, permissions_slug, permissions_module)
SELECT 'مشاهده ایونت‌ها', 'view_events', 'events'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE permissions_slug = 'view_events');

INSERT INTO permissions (permissions_name, permissions_slug, permissions_module)
SELECT 'ایجاد ایونت', 'create_events', 'events'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE permissions_slug = 'create_events');

INSERT INTO permissions (permissions_name, permissions_slug, permissions_module)
SELECT 'مدیریت ایونت‌ها', 'manage_events', 'events'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE permissions_slug = 'manage_events');

-- Immutable link between a finalized unanswered snapshot and its follow-up task.
CREATE TABLE IF NOT EXISTS task_followups (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    original_task_id BIGINT(20) UNSIGNED NOT NULL,
    followup_task_id BIGINT(20) UNSIGNED NOT NULL,
    snapshot_id BIGINT(20) UNSIGNED NOT NULL,
    created_by INT(11) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_task_followups_followup (followup_task_id),
    KEY idx_task_followups_original (original_task_id, created_at),
    KEY idx_task_followups_snapshot (snapshot_id),
    CONSTRAINT fk_task_followups_original FOREIGN KEY (original_task_id) REFERENCES tasks(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_followups_followup FOREIGN KEY (followup_task_id) REFERENCES tasks(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_followups_snapshot FOREIGN KEY (snapshot_id) REFERENCES task_unanswered_snapshots(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_followups_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS task_unit_permission_history (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    task_unit_permission_id INT(11) NOT NULL,
    actor_user_id INT(11) NOT NULL,
    action ENUM('granted','reactivated','revoked') NOT NULL,
    before_data LONGTEXT DEFAULT NULL,
    after_data LONGTEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_task_unit_permission_history_permission (task_unit_permission_id, created_at),
    KEY idx_task_unit_permission_history_actor (actor_user_id, created_at),
    CONSTRAINT fk_task_unit_permission_history_permission FOREIGN KEY (task_unit_permission_id) REFERENCES task_unit_permissions(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_unit_permission_history_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Conversation and event linkage for task responses.
CREATE TABLE IF NOT EXISTS task_response_comments (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    response_id BIGINT(20) UNSIGNED NOT NULL,
    author_user_id INT(11) NOT NULL,
    comment_text TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_task_response_comments_response (response_id, created_at),
    CONSTRAINT fk_task_response_comments_response FOREIGN KEY (response_id) REFERENCES task_responses(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_response_comments_author FOREIGN KEY (author_user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS task_response_events (
    response_id BIGINT(20) UNSIGNED NOT NULL,
    event_id BIGINT(20) UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (response_id, event_id),
    KEY idx_task_response_events_event (event_id),
    CONSTRAINT fk_task_response_events_response FOREIGN KEY (response_id) REFERENCES task_responses(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_response_events_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
