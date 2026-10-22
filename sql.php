<?php -- جدول دسته بندی محصولات
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE -- نام دسته بندی
);

-- جدول محصولات
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(100) NOT NULL,
    description TEXT,
    category_id INT NULL, -- لینک به جدول categories
    
    CONSTRAINT fk_product_category
        FOREIGN KEY (category_id)
        REFERENCES categories(id)
        ON DELETE SET NULL -- اگر دسته بندی حذف شد، category_id در محصول NULL می شود
);

-- جدول وضعیت سفارشات
CREATE TABLE order_statuses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    status_name VARCHAR(50) NOT NULL UNIQUE -- نام وضعیت سفارش (مثلا: در انتظار، ارسال شده، تحویل شده)
);

-- جدول سازمان ها (بدون تغییر)
CREATE TABLE organizations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_name VARCHAR(100) NOT NULL UNIQUE 
);

-- جدول منابع آشنایی (بدون تغییر)
CREATE TABLE information_sources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    source_name VARCHAR(100) NOT NULL UNIQUE 
);

-- جدول شعبه ها (بدون تغییر)
CREATE TABLE branches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    branch_name VARCHAR(100) NOT NULL UNIQUE
);

-- جدول استان ها (بدون تغییر)
CREATE TABLE states (
    id INT AUTO_INCREMENT PRIMARY KEY,
    state_name VARCHAR(100) NOT NULL UNIQUE
);

-- جدول اصلی مشتریان (بدون تغییر نسبت به مرحله قبل)
CREATE TABLE customers_tb (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone_number VARCHAR(20) UNIQUE, 
    gender ENUM('اقا', 'خانم', 'نامشخص') DEFAULT 'نامشخص', 
    age_group ENUM('جوان', 'میانسال', 'کهنسال', 'نامشخص') DEFAULT 'نامشخص',
    organization_id INT NULL, 
    Address VARCHAR(250) NULL,
    nation_id INT NULL,
    official_position VARCHAR(100)  NULL,
    branch_id INT NULL, 
    state_id INT NULL,  
    information_source_id INT NULL, 
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    
    CONSTRAINT fk_customer_organization
        FOREIGN KEY (organization_id)
        REFERENCES organizations(id)
        ON DELETE SET NULL,
        
    CONSTRAINT fk_customer_branch
        FOREIGN KEY (branch_id)
        REFERENCES branches(id)
        ON DELETE SET NULL,
        
    CONSTRAINT fk_customer_state
        FOREIGN KEY (state_id)
        REFERENCES states(id)
        ON DELETE SET NULL,
        
    CONSTRAINT fk_customer_info_source
        FOREIGN KEY (information_source_id)
        REFERENCES information_sources(id)
        ON DELETE SET NULL 
);

-- جدول سفارشات (اصلاح شده برای استفاده از product_id و order_status_id)
CREATE TABLE orders_tb (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    product_id INT NULL, -- لینک به جدول products
    order_status_id INT NULL, -- لینک به جدول order_statuses
    description TEXT, -- توضیحات سفارش (اگر لازم باشد)
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    
    CONSTRAINT fk_order_customer
        FOREIGN KEY (customer_id)
        REFERENCES customers_tb(id)
        ON DELETE CASCADE,
        
    CONSTRAINT fk_order_product
        FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE SET NULL, -- اگر محصول حذف شد، product_id در سفارش NULL می شود
        
    CONSTRAINT fk_order_status
        FOREIGN KEY (order_status_id)
        REFERENCES order_statuses(id)
        ON DELETE SET NULL -- اگر وضعیت سفارش حذف شد، order_status_id در سفارش NULL می شود
);





CREATE TABLE logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT NULL,
    old_data JSON NULL,
    new_data JSON NULL,
    ip_address VARCHAR(45) NULL,
    browser_info VARCHAR(255) NULL,
    section VARCHAR(100) NULL,
    status ENUM('success', 'fail') DEFAULT 'success',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id)
);



-- ایجاد جدول برای پنل‌های پیامکی
CREATE TABLE IF NOT EXISTS sms_panels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    panel_name VARCHAR(150) NOT NULL,
    api_url VARCHAR(255) NOT NULL,
    username VARCHAR(100) NOT NULL,
    password VARCHAR(100) NOT NULL,
    sender_number VARCHAR(20) NOT NULL,
    api_type VARCHAR(50) DEFAULT 'json',
    balance DECIMAL(10, 2) DEFAULT 0.00,
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ایجاد جدول برای الگوهای پیامک
CREATE TABLE IF NOT EXISTS sms_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    template_name VARCHAR(100) NOT NULL,
    template_text TEXT NOT NULL,
    category_id INT UNSIGNED,
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ایجاد جدول برای ثبت پیامک‌های ارسالی
CREATE TABLE IF NOT EXISTS sms_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_user_id INT,
    receiver_number VARCHAR(15) NOT NULL,
    panel_id INT NOT NULL,
    template_id INT NULL,
    message_text TEXT NOT NULL,
    send_datetime DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('queued', 'sent', 'failed', 'delivered') DEFAULT 'queued',
    api_response TEXT NULL,
    cost DECIMAL(10, 2) DEFAULT 0.00,
    sender_ip VARCHAR(45),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (panel_id) REFERENCES sms_panels(id) ON DELETE CASCADE,
    FOREIGN KEY (template_id) REFERENCES sms_templates(id) ON DELETE SET NULL
);

-- ایجاد جدول برای گزارشات دقیق تحویل (اختیاری)
CREATE TABLE IF NOT EXISTS sms_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sms_id INT NOT NULL,
    delivery_status ENUM('delivered', 'failed', 'pending') NOT NULL,
    delivery_datetime DATETIME NULL,
    error_code VARCHAR(50) NULL,
    operator_name VARCHAR(50) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sms_id) REFERENCES sms_messages(id) ON DELETE CASCADE
);


CREATE TABLE `sms_numbers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `panel_id` INT NOT NULL,           -- آیدی پنل از جدول sms_panels
    `number` VARCHAR(50) NOT NULL,      -- شماره خط (مثلا 50001234)
    `is_active` TINYINT(1) DEFAULT 0,  -- 1 برای فعال، 0 برای غیرفعال
    `description` VARCHAR(255) NULL,    -- یادداشت (مثلا: خط خدماتی)
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- برقراری ارتباط با جدول پنل‌ها
    -- اگر پنلی حذف شود، شماره‌های مربوط به آن هم حذف می‌شوند (CASCADE)
    CONSTRAINT `fk_panel_relation` 
        FOREIGN KEY (`panel_id`) 
        REFERENCES `sms_panels`(`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1. جدول پلتفرم‌ها (اینستاگرام، تلگرام، ایتا و...)
CREATE TABLE `social_platforms` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name_en` VARCHAR(50) NOT NULL UNIQUE, -- کلید انگلیسی/فنی، مثلا: instagram
    `name_fa` VARCHAR(50) NOT NULL,       -- نام نمایشی فارسی، مثلا: اینستاگرام
    `icon` VARCHAR(100) NULL              -- مسیر یا نام آیکون (اختیاری)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- 2. جدول لینک‌ها (ذخیره مقدار کامل لینک‌های کوتاه شده یا مستقیم)
CREATE TABLE `social_links` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `platform_id` INT NOT NULL,
    `link_value` VARCHAR(255) NOT NULL, -- مانند: https://short.url/sh1 یا https://t.me/branch1
    FOREIGN KEY (`platform_id`) REFERENCES `social_platforms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. جدول واسط برای اتصال شعب به لینک‌های اجتماعی
CREATE TABLE `branch_socials` (
    `branch_id` INT NOT NULL,
    `social_link_id` INT NOT NULL,
    PRIMARY KEY (`branch_id`, `social_link_id`),
    FOREIGN KEY (`branch_id`) REFERENCES `branches`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`social_link_id`) REFERENCES `social_links`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `template_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_template_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--ALTER TABLE customers_tb
ADD COLUMN branch_id INT NULL,
ADD COLUMN state_id INT NULL;



-- مرحله 1: اضافه کردن ستون جدید به جدول orders_tb
ALTER TABLE orders_tb
ADD COLUMN category_id INT NULL; -- یا NOT NULL اگر همیشه باید مقدار داشته باشد

-- مرحله 2: ایجاد قید کلید خارجی (Foreign Key)
ALTER TABLE orders_tb
ADD CONSTRAINT fk_order_category
FOREIGN KEY (category_id)
REFERENCES categories(id)
ON DELETE SET NULL; -- یا هر اکشن دیگری که مد نظر



ایجاد محدودیت در دیتابیس
ALTER TABLE sms_numbers
ADD CONSTRAINT unique_active_number_per_panel
UNIQUE (panel_id, (CASE WHEN is_active=1 THEN 1 ELSE NULL END));




1- تابع دریافت اطلاعات کامل کاربر برای داشبورد

مثلا:

function get_user_dashboard_data($userId)
{
    $sql = "
        SELECT
            u.id,
            u.full_name,
            u.username,
            u.status,

            r.id AS role_id,
            r.role_name,
            r.role_slug,

            r.unit_id,

            unit.name AS unit_name,

            parent_role.id AS parent_role_id,
            parent_role.role_name AS parent_role_name

        FROM users u

        LEFT JOIN roles r
            ON r.id = u.role_id

        LEFT JOIN units unit
            ON unit.id = r.unit_id

        LEFT JOIN roles parent_role
            ON parent_role.id = r.parent_id

        WHERE u.id = ?
        LIMIT 1
    ";

    return fetch_one($sql, [$userId]);
}
خروجی
Array
(
    [id] => 5
    [full_name] => روح الله احمدنیا

    [role_id] => 3
    [role_name] => مدیر شعبه
    [role_slug] => branch_manager

    [unit_id] => 2
    [unit_name] => شعب

    [parent_role_id] => 1
    [parent_role_name] => مدیر کل
)
2- تابع دریافت دسترسی های کاربر

این تابع فقط Permission ها را برمیگرداند.

function get_user_permissions($userId)
{
    $sql = "
        SELECT
            p.permissions_slug

        FROM users u

        INNER JOIN role_permissions rp
            ON rp.role_id = u.role_id

        INNER JOIN permissions p
            ON p.id = rp.permission_id

        WHERE u.id = ?
    ";

    $rows = fetch_all($sql, [$userId]);

    return array_column($rows, 'permissions_slug');
}
خروجی
Array
(
    [0] => users.view
    [1] => users.create
    [2] => users.edit
    [3] => roles.view
)
3- ذخیره در Session هنگام لاگین

بعد از اینکه نام کاربری و رمز عبور تایید شد:

$userData = get_user_dashboard_data($user['id']);

$userPermissions = get_user_permissions($user['id']);

$_SESSION['user'] = $userData;

$_SESSION['permissions'] = $userPermissions;
4- دسترسی سریع در کل پروژه

مثلا:

$_SESSION['user']['full_name'];

$_SESSION['user']['role_name'];

$_SESSION['user']['unit_name'];

$_SESSION['user']['parent_role_name'];
5- تابع بررسی دسترسی
function has_permission($permission)
{
    return in_array(
        $permission,
        $_SESSION['permissions'] ?? []
    );
}

استفاده:

if (!has_permission('users.create')) {
    die('Access Denied');
}

یا:

if (has_permission('users.delete')) {

    echo '<button>حذف</button>';
}
6- تابع کمکی برای اطلاعات کاربر جاری
function current_user()
{
    return $_SESSION['user'] ?? null;
}

استفاده:

$user = current_user();

echo $user['full_name'];

echo $user['role_name'];

echo $user['unit_name'];


//000000000000000000000000000000000000000000000000000000000000000000000000000000000


<?php
$rolesTree = fetch_all("
    SELECT
        r.id,
        r.role_name,
        r.role_slug,
        r.parent_role_id,

        COUNT(u.id) AS users_count

    FROM roles r

    LEFT JOIN users u
        ON u.role_id = r.id
        AND u.deleted_at IS NULL

    GROUP BY r.id

    ORDER BY r.id
");


$usersRows = fetch_all("
    SELECT
        id,
        full_name,
        role_id
    FROM users
    WHERE deleted_at IS NULL
");

//ساخت آرایه درختی
$roles = [];

foreach ($rolesTree as $row) {

    $row['children'] = [];
    $row['users'] = [];

    $roles[$row['id']] = $row;
}

foreach ($usersRows as $user) {

    if (isset($roles[$user['role_id']])) {

        $roles[$user['role_id']]['users'][] = $user;
    }
}

$tree = [];

foreach ($roles as $id => &$role) {

    if (!empty($role['parent_role_id'])) {

        $roles[$role['parent_role_id']]['children'][] = &$role;
    } else {

        $tree[] = &$role;
    }
}
// print_r($roles);
?>

<style>
.org-tree {
    direction: rtl;
    text-align: center;
}

.org-tree ul {
    padding-top: 20px;
    position: relative;
    display: flex;
    justify-content: center;
    padding-right: 0;
}

.org-tree li {
    list-style: none;
    text-align: center;
    position: relative;
    padding: 20px 10px 0 10px;
}

.org-tree li::before,
.org-tree li::after {
    content: '';
    position: absolute;
    top: 0;
    right: 50%;
    border-top: 2px solid #dee2e6;
    width: 50%;
    height: 20px;
}

.org-tree li::after {
    right: auto;
    left: 50%;
    border-right: 2px solid #dee2e6;
}

.org-tree li:only-child::before,
.org-tree li:only-child::after {
    display: none;
}

.org-tree li:first-child::before {
    border: 0;
}

.org-tree li:last-child::after {
    border: 0;
}

.org-tree li:last-child::before {
    border-right: 2px solid #dee2e6;
}

.org-tree ul ul::before {
    content: '';
    position: absolute;
    top: 0;
    right: 50%;
    border-right: 2px solid #dee2e6;
    width: 0;
    height: 20px;
}

.role-card {
    min-width: 260px;
}

.role-card .card {
    transition: .2s;
}

.role-card .card:hover {
    transform: translateY(-3px);
}
</style>

<?php

function renderRoleTree($roles)
{
    echo '<ul>';

    foreach ($roles as $role) {

?>
<li>

    <div class="role-card">

        <div class="card shadow-sm border-primary">

            <div class="card-header bg-primary text-white">

                <strong>
                    <?= htmlspecialchars($role['role_name']) ?>
                </strong>

            </div>

            <div class="card-body">

                <span class="badge bg-success">

                    <?= count($role['users']) ?>
                    کاربر

                </span>

                <?php if (!empty($role['users'])): ?>

                <hr>

                <div class="small text-end">

                    <?php foreach ($role['users'] as $user): ?>

                    <div class="mb-1">

                        <i class="fas fa-user"></i>

                        <?= htmlspecialchars($user['full_name']) ?>

                    </div>

                    <?php endforeach; ?>

                </div>

                <?php endif; ?>

            </div>

            <div class="card-footer">

                <button class="btn btn-sm btn-outline-primary" data-role-id="<?= $role['id'] ?>">

                    جزئیات

                </button>

            </div>

        </div>

    </div>

    <?php

            if (!empty($role['children'])) {

                renderRoleTree($role['children']);
            }

            ?>

</li>

<?php
    }

    echo '</ul>';
}
?>




<div class="card">

    <div class="card-header">

        <h5 class="mb-0">

            چارت سازمانی نقش‌ها

        </h5>

    </div>

    <div class="card-body">

        <div class="org-tree">

            <?php renderRoleTree($tree); ?>

        </div>

    </div>

</div>



<script>
// نمایش اطلاعات برای دیباگ 
function getFilterValue(id) {
    const el = document.getElementById(id);

    if (!el) {
        console.warn('Element not found:', id);
        return '';
    }

    console.log(id, '=>', el.value);
    return el.value || '';
}

function collectCustomerFilters() {
    const filters = {
        branch_id: getFilterValue('branch_id'),
        start_date: getFilterValue('start_date'),
        end_date: getFilterValue('end_date'),
        customer_name: getFilterValue('customer_name_Filter'),
        gender: getFilterValue('gender_Filter'),
        customer_phone_number: getFilterValue('phone_number_Filter'),
        age_group: getFilterValue('age_group_Filter'),
        organizationId: getFilterValue('organization_Filter'),
        information_source: getFilterValue('information_source_Filter'),
        date_filter: document.querySelector('[data-col="date_filter"]')?.value || ''
    };

    console.table(filters);
    return filters;
}
</script>