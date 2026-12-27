-- Stage 6: communication scenarios. Additive. Requires the contacts sync triggers script.
-- Enrollments are keyed by phone (one person = one phone); no FK to contacts on purpose.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS scenarios (
  id INT NOT NULL AUTO_INCREMENT,
  title VARCHAR(150) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scenario_steps (
  id INT NOT NULL AUTO_INCREMENT,
  scenario_id INT NOT NULL,
  step_no INT NOT NULL,
  step_type ENUM('sms','call') NOT NULL,
  delay_days INT UNSIGNED NOT NULL DEFAULT 0,
  template_id INT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_step (scenario_id, step_no),
  CONSTRAINT fk_step_scenario FOREIGN KEY (scenario_id) REFERENCES scenarios(id),
  CONSTRAINT fk_step_template FOREIGN KEY (template_id) REFERENCES sms_templates(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scenario_runs (
  id INT NOT NULL AUTO_INCREMENT,
  scenario_id INT NOT NULL,
  group_id INT NOT NULL,
  branch_id INT NOT NULL,
  sms_account_id INT NOT NULL,
  batch_size INT UNSIGNED NOT NULL,
  batch_interval_days INT UNSIGNED NOT NULL,
  start_at DATETIME NOT NULL,
  status ENUM('running','stopped') NOT NULL DEFAULT 'running',
  created_by INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_run_scenario FOREIGN KEY (scenario_id) REFERENCES scenarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scenario_run_assignees (
  run_id INT NOT NULL,
  user_id INT NOT NULL,
  PRIMARY KEY (run_id, user_id),
  CONSTRAINT fk_assignee_run FOREIGN KEY (run_id) REFERENCES scenario_runs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_scenarios (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  run_id INT NOT NULL,
  phone_normalized VARCHAR(20) NOT NULL,
  batch_no INT UNSIGNED NOT NULL,
  status ENUM('active','completed','cancelled') NOT NULL DEFAULT 'active',
  end_reason VARCHAR(30) NULL,
  ended_at DATETIME NULL,
  active_guard VARCHAR(20) AS (IF(status = 'active', phone_normalized, NULL)) PERSISTENT,
  PRIMARY KEY (id),
  UNIQUE KEY uq_one_active (active_guard),
  KEY idx_enroll_phone (phone_normalized),
  CONSTRAINT fk_enroll_run FOREIGN KEY (run_id) REFERENCES scenario_runs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scenario_step_runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  enrollment_id BIGINT UNSIGNED NOT NULL,
  step_id INT NOT NULL,
  status ENUM('scheduled','processing','waiting_user','done','failed','cancelled') NOT NULL DEFAULT 'scheduled',
  due_at DATETIME NOT NULL,
  assigned_user_id INT NULL,
  result VARCHAR(30) NULL,
  note VARCHAR(500) NULL,
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  sms_message_id INT NULL,
  completed_by INT NULL,
  completed_at DATETIME NULL,
  last_error VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_enroll_step (enrollment_id, step_id),
  KEY idx_due (status, due_at),
  KEY idx_assignee (assigned_user_id, status),
  CONSTRAINT fk_srun_enroll FOREIGN KEY (enrollment_id) REFERENCES contact_scenarios(id),
  CONSTRAINT fk_srun_step FOREIGN KEY (step_id) REFERENCES scenario_steps(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Joining the club completes the running scenario.
DROP PROCEDURE IF EXISTS sp_scenario_club_joined;
DROP TRIGGER IF EXISTS trg_scenario_club_joined;
DELIMITER $$
CREATE PROCEDURE sp_scenario_club_joined(IN cid INT)
BEGIN
  DECLARE p VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE raw VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE msg VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE EXIT HANDLER FOR 1213, 1205 RESIGNAL;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    GET DIAGNOSTICS CONDITION 1 msg = MESSAGE_TEXT;
    INSERT INTO contact_sync_issues (source, source_id, message) VALUES ('scenario_join', cid, msg);
  END;

  SET raw = (SELECT customer_phone_number FROM customers_tb WHERE id = cid);
  CALL sp_contact_phone(raw, p);

  -- An open call task counts as done with result "joined"; later steps are cancelled.
  UPDATE scenario_step_runs s JOIN contact_scenarios e ON e.id = s.enrollment_id
  SET s.status = 'done', s.result = 'joined', s.completed_at = NOW(),
      s.completed_by = (SELECT created_by FROM customers_tb WHERE id = cid)
  WHERE e.phone_normalized = p AND e.status = 'active' AND s.status = 'waiting_user';

  UPDATE scenario_step_runs s JOIN contact_scenarios e ON e.id = s.enrollment_id
  SET s.status = 'cancelled'
  WHERE e.phone_normalized = p AND e.status = 'active' AND s.status = 'scheduled';

  UPDATE contact_scenarios SET status = 'completed', end_reason = 'club_joined', ended_at = NOW()
  WHERE phone_normalized = p AND status = 'active';
END$$
CREATE TRIGGER trg_scenario_club_joined AFTER INSERT ON customers_tb FOR EACH ROW
CALL sp_scenario_club_joined(NEW.id)$$
DELIMITER ;
