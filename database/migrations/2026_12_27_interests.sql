-- Stage 8: two-level interests. Only club members (contact_id = customers_tb.id).
-- No FK to contacts on purpose, so rebuilding the mirror never deletes interests.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS interest_topics (
  id INT NOT NULL AUTO_INCREMENT,
  title VARCHAR(120) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 100,
  PRIMARY KEY (id),
  UNIQUE KEY uq_topic_title (title)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO interest_topics (title, sort_order) VALUES
('کالای دیجیتال', 10), ('صوتی و تصویری', 20), ('گجت‌ها', 30), ('موبایل', 40);

CREATE TABLE IF NOT EXISTS contact_interests (
  contact_id INT NOT NULL,
  topic_id INT NOT NULL,
  source VARCHAR(20) NOT NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (contact_id, topic_id),
  KEY idx_interest_topic (topic_id),
  CONSTRAINT fk_ci_topic FOREIGN KEY (topic_id) REFERENCES interest_topics(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_category_interests (
  contact_id INT NOT NULL,
  category_id INT NOT NULL,
  source VARCHAR(20) NOT NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (contact_id, category_id),
  KEY idx_interest_category (category_id),
  CONSTRAINT fk_cci_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO permissions (permissions_name, permissions_slug, permissions_module) VALUES
('مدیریت دسته‌های علاقه‌مندی', 'manage_interest_topics', 'customers');
