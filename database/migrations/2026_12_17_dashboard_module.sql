-- ماژول مدیریت داشبورد: داشبوردهای قابل تنظیم، تخصیص به نقش‌ها و جدول فروش شعب (برای اتصال سیستم فروش در مرحله بعد)

CREATE TABLE IF NOT EXISTS dashboards (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(80) NOT NULL,
    title VARCHAR(150) NOT NULL,
    description VARCHAR(500) DEFAULT NULL,
    widgets_json LONGTEXT NOT NULL,
    sort_order INT NOT NULL DEFAULT 100,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT(11) DEFAULT NULL,
    updated_by INT(11) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_dashboards_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dashboard_roles (
    dashboard_id INT UNSIGNED NOT NULL,
    role_id INT(11) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (dashboard_id, role_id),
    KEY idx_dashboard_roles_role (role_id),
    CONSTRAINT fk_dashboard_roles_dashboard FOREIGN KEY (dashboard_id) REFERENCES dashboards(id) ON DELETE CASCADE,
    CONSTRAINT fk_dashboard_roles_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- فروش روزانه هر شعبه به تفکیک سازمان؛ مرحله بعد از سیستم فروش وارد می‌شود (REPLACE بر اساس کلید یکتا)
CREATE TABLE IF NOT EXISTS branch_sales (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    branch_id INT(11) NOT NULL,
    sale_date DATE NOT NULL,
    organization_name VARCHAR(190) NOT NULL DEFAULT '',
    amount DECIMAL(18,0) NOT NULL DEFAULT 0,
    invoice_count INT UNSIGNED NOT NULL DEFAULT 0,
    external_ref VARCHAR(100) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_branch_sales (branch_id, sale_date, organization_name),
    KEY idx_branch_sales_date (sale_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions (permissions_name, permissions_slug, permissions_module)
SELECT 'مدیریت داشبوردها', 'manage_dashboards', 'dashboards'
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE permissions_slug = 'manage_dashboards');

-- دو داشبورد نمونه (بدون نقش؛ از صفحه مدیریت داشبوردها به نقش‌ها اختصاص دهید)
INSERT INTO dashboards (slug, title, description, widgets_json, sort_order)
SELECT 'branch-status', 'وضعیت شعب', 'کارت‌ها، نمودارها و لیست‌های عملکرد ماهانه شعبه',
       '[{"key":"card_calls","w":3},{"key":"card_sales","w":3},{"key":"card_customers_orders","w":3},{"key":"card_contracts","w":3},{"key":"chart_customers_orders","w":6},{"key":"chart_inbound_calls","w":6},{"key":"chart_events","w":6},{"key":"chart_club_additions","w":6},{"key":"chart_bulk_sms","w":6},{"key":"chart_sales","w":6},{"key":"list_sales_by_org","w":6},{"key":"list_missed_calls","w":6},{"key":"list_events","w":6},{"key":"list_campaigns","w":6}]',
       10
WHERE NOT EXISTS (SELECT 1 FROM dashboards WHERE slug = 'branch-status');

INSERT INTO dashboards (slug, title, description, widgets_json, sort_order)
SELECT 'calendar', 'تقویم من', 'تقویم شمسی ایونت‌ها، تسک‌ها، یادآوری‌ها و رویدادهای زمان‌دار',
       '[{"key":"calendar","w":12}]',
       20
WHERE NOT EXISTS (SELECT 1 FROM dashboards WHERE slug = 'calendar');
