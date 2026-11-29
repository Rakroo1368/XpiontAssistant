-- Task observers: manually selected CC recipients and hierarchy-derived read-only observers.
-- Apply once after reviewing against the current database. This migration does not alter existing recipients.
CREATE TABLE IF NOT EXISTS task_observers (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    task_id BIGINT(20) UNSIGNED NOT NULL,
    observer_user_id INT(11) NOT NULL,
    observer_type ENUM('selected','hierarchical','both') NOT NULL,
    observer_name_snapshot VARCHAR(150) DEFAULT NULL,
    observer_role_snapshot VARCHAR(100) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_task_observer_user (task_id, observer_user_id),
    KEY idx_task_observers_user (observer_user_id, task_id),
    KEY idx_task_observers_task_type (task_id, observer_type),
    CONSTRAINT fk_task_observers_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_task_observers_user FOREIGN KEY (observer_user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
