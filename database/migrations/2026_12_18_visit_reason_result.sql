-- دلیل مراجعه و نتیجه مراجعه‌ی مشتری (جدول‌های پایه + دو ستون روی customers_tb)
-- قابل اجرا روی MySQL 5.7+/8 و MariaDB (افزودن ستون فقط در صورت نبودن آن).

CREATE TABLE IF NOT EXISTS visit_reasons (
    id INT(11) NOT NULL AUTO_INCREMENT,
    reason_name VARCHAR(150) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 100,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_visit_reasons_name (reason_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS visit_results (
    id INT(11) NOT NULL AUTO_INCREMENT,
    result_name VARCHAR(150) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 100,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_visit_results_name (result_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO visit_reasons (reason_name, sort_order)
SELECT v.name, v.ord FROM (
    SELECT 'اطلاعات محصول' AS name, 10 AS ord UNION ALL
    SELECT 'استعلام قیمت', 20 UNION ALL
    SELECT 'استعلام شرایط فروش', 30 UNION ALL
    SELECT 'تبلیغات', 40
) v WHERE NOT EXISTS (SELECT 1 FROM visit_reasons r WHERE r.reason_name = v.name);

INSERT INTO visit_results (result_name, sort_order)
SELECT v.name, v.ord FROM (
    SELECT 'خرید شد' AS name, 10 AS ord UNION ALL
    SELECT 'قیمت بالاست', 20 UNION ALL
    SELECT 'شرایط نامناسب است', 30 UNION ALL
    SELECT 'کالا ناموجود است', 40
) v WHERE NOT EXISTS (SELECT 1 FROM visit_results r WHERE r.result_name = v.name);

-- ستون دلیل مراجعه
SET @has_col := (SELECT COUNT(*) FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND table_name = 'customers_tb' AND column_name = 'visit_reason_id');
SET @ddl := IF(@has_col = 0,
    'ALTER TABLE customers_tb ADD COLUMN visit_reason_id INT(11) NULL DEFAULT NULL, ADD KEY idx_customers_visit_reason (visit_reason_id), ADD CONSTRAINT fk_customers_visit_reason FOREIGN KEY (visit_reason_id) REFERENCES visit_reasons (id) ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ستون نتیجه مراجعه
SET @has_col := (SELECT COUNT(*) FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND table_name = 'customers_tb' AND column_name = 'visit_result_id');
SET @ddl := IF(@has_col = 0,
    'ALTER TABLE customers_tb ADD COLUMN visit_result_id INT(11) NULL DEFAULT NULL, ADD KEY idx_customers_visit_result (visit_result_id), ADD CONSTRAINT fk_customers_visit_result FOREIGN KEY (visit_result_id) REFERENCES visit_results (id) ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
