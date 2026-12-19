-- تنظیم فعال/غیرفعال و ضروری بودن فیلدهای «نحوه آشنایی»، «دلیل مراجعه» و «نتیجه مراجعه» در مودال مشتری
CREATE TABLE IF NOT EXISTS customer_form_fields (
    field_key VARCHAR(40) NOT NULL,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    is_required TINYINT(1) NOT NULL DEFAULT 0,
    updated_by INT(11) DEFAULT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (field_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- مقادیر پیش‌فرض: نحوه آشنایی همان‌طور که تا حالا بود (فعال و ضروری)، دلیل و نتیجه مراجعه فعال و اختیاری
INSERT IGNORE INTO customer_form_fields (field_key, is_enabled, is_required) VALUES
    ('information_source', 1, 1),
    ('visit_reason', 1, 0),
    ('visit_result', 1, 0);
