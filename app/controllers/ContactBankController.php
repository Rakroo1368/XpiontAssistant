<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsPhoneNormalizer.php';
require_once BASE_PATH . '/app/sms/SmsFactory.php';

final class ContactBankController
{
    private mysqli $db;

    public function __construct(mysqli $mysqli) { $this->db = $mysqli; }

    public function index(): void
    {
        require_login();
        abort_if_cannot('view_contact_bank');
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $user_info = current_user();
        $loggedBranchId = (int)($user_info['user_branch_id'] ?? 0);
        $loggedBranch = $loggedBranchId > 0
            ? fetch_one("SELECT id, region_id FROM branches WHERE id=? AND is_active=1 LIMIT 1", [$loggedBranchId])
            : null;

        $smsStores = [];
        $smsAccounts = [];
        $contactBankTemplates = [];
        if ($loggedBranch) {
            $smsStores = fetch_all(
                "SELECT b.id, b.branch_name, b.region_id, b.city_id, c.name AS city_name
                 FROM branches b
                 LEFT JOIN cities c ON c.id=b.city_id
                 WHERE b.is_active=1 AND b.region_id=?
                 ORDER BY b.branch_name",
                [(int)$loggedBranch['region_id']]
            ) ?: [];

            $smsAccounts = fetch_all(
                "SELECT spa.id, spa.account_name, spa.balance, sp.panel_name
                 FROM branch_sms_accounts bsa
                 INNER JOIN sms_panel_accounts spa ON spa.id=bsa.sms_account_id
                 INNER JOIN sms_panels sp ON sp.id=spa.panel_id
                 WHERE bsa.branch_id=? AND bsa.is_active=1
                   AND spa.is_active=1 AND sp.is_active=1
                   AND EXISTS (SELECT 1 FROM sms_numbers sn WHERE sn.panel_id=sp.id AND sn.is_active=1)
                 ORDER BY sp.panel_name, spa.account_name",
                [$loggedBranchId]
            ) ?: [];

            $contactBankTemplates = fetch_all(
                "SELECT st.id, st.template_name, st.template_text
                 FROM sms_templates st
                 INNER JOIN template_categories tc ON tc.id=st.category_id
                 WHERE st.is_active=1 AND tc.is_active=1
                   AND tc.category_key='contact-bank'
                   AND (
                       NOT EXISTS (
                           SELECT 1 FROM template_category_branches tcb
                           WHERE tcb.category_id=tc.id
                       )
                       OR EXISTS (
                           SELECT 1 FROM template_category_branches tcb
                           WHERE tcb.category_id=tc.id AND tcb.branch_id=?
                       )
                   )
                 ORDER BY st.id DESC",
                [$loggedBranchId]
            ) ?: [];
        }

        $branchesRows = fetch_all(
            "SELECT b.id,b.branch_name,b.region_id,b.city_id,r.name AS region_name,c.name AS city_name
             FROM branches b
             INNER JOIN user_branches ub ON ub.branch_id=b.id AND ub.user_id=?
             INNER JOIN user_regions ur ON ur.region_id=b.region_id AND ur.user_id=ub.user_id
             INNER JOIN regions r ON r.id=b.region_id AND r.is_active=1
             LEFT JOIN cities c ON c.id=b.city_id
             WHERE b.is_active=1 ORDER BY b.branch_name",
            [$userId]
        ) ?: [];

        $allowedBranchIds = array_map('intval', array_column($branchesRows, 'id'));
        $requestedBranchId = (int)($_GET['branch_id'] ?? 0);
        $defaultBranchId = (int)($user_info['user_branch_id'] ?? 0);
        $branchId = in_array($requestedBranchId, $allowedBranchIds, true) ? $requestedBranchId
            : (in_array($defaultBranchId, $allowedBranchIds, true) ? $defaultBranchId : (int)($allowedBranchIds[0] ?? 0));
        $branch = $branchId ? $this->branchForUser($branchId, $userId) : null;

        $groups = $branch ? $this->groupsForBranch($branch, $userId) : [];
        $groupIds = array_map('intval', array_column($groups, 'id'));
        $groupId = (int)($_GET['group_id'] ?? 0);
        if (!in_array($groupId, $groupIds, true)) $groupId = (int)($groupIds[0] ?? 0);

        $status = (string)($_GET['status'] ?? '');
        if (!in_array($status, ['unchecked','in_club','no_data'], true)) $status = '';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $totalNumbers = 0;
        $numbers = [];
        $totalPages = 1;

        if ($branch && $groupId) {
            $countSql = "SELECT COUNT(*) AS total
                         FROM sms_bulk_numbers n
                         INNER JOIN sms_bulk_organizations o ON o.id=n.organization_id
                         INNER JOIN user_regions ur ON ur.region_id=o.region_id AND ur.user_id=?
                         WHERE o.id=? AND o.region_id=? AND (o.city_id IS NULL OR o.city_id=?)
                           AND o.is_active=1 AND n.is_active=1";
            $countParams = [$userId, $groupId, (int)$branch['region_id'], (int)($branch['city_id'] ?? 0)];
            if ($status !== '') { $countSql .= " AND n.contact_status=?"; $countParams[] = $status; }
            $countRow = fetch_one($countSql, $countParams);
            $totalNumbers = (int)($countRow['total'] ?? 0);
            $totalPages = max(1, (int)ceil($totalNumbers / $perPage));
            $page = min($page, $totalPages);
            $offset = ($page - 1) * $perPage;

            $sql = "SELECT n.id,n.phone_number,n.normalized_phone,n.fullname,n.gender,n.age_group,
                           n.contact_status,n.description,n.customer_id,
                           COALESCE(cu.region_id,n.region_id) AS display_region_id,
                           COALESCE(cu.city_id,n.city_id) AS display_city_id,
                           COALESCE(cu.organization_id,n.master_organization_id,o.master_organization_id) AS master_organization_id,
                           m.organization_name AS master_organization_name,
                           COALESCE(cu.customer_name,n.fullname) AS display_name,
                           COALESCE(cu.gender,n.gender) AS display_gender,
                           COALESCE(cu.age_group,n.age_group) AS display_age_group,
                           r.name AS region_name,ci.name AS city_name
                    FROM sms_bulk_numbers n
                    INNER JOIN sms_bulk_organizations o ON o.id=n.organization_id
                    INNER JOIN user_regions ur ON ur.region_id=o.region_id AND ur.user_id=?
                    LEFT JOIN customers_tb cu ON cu.id=n.customer_id
                    INNER JOIN regions r ON r.id=COALESCE(cu.region_id,n.region_id)
                    LEFT JOIN cities ci ON ci.id=COALESCE(cu.city_id,n.city_id)
                    LEFT JOIN organizations m ON m.id=COALESCE(cu.organization_id,n.master_organization_id,o.master_organization_id)
                    WHERE o.id=? AND o.region_id=? AND (o.city_id IS NULL OR o.city_id=?)
                      AND o.is_active=1 AND n.is_active=1";
            $params = [$userId, $groupId, (int)$branch['region_id'], (int)($branch['city_id'] ?? 0)];
            if ($status !== '') { $sql .= " AND n.contact_status=?"; $params[] = $status; }
            $sql .= " ORDER BY n.id DESC LIMIT ? OFFSET ?";
            $params[] = $perPage;
            $params[] = $offset;
            $numbers = fetch_all($sql, $params) ?: [];
        }

        $regions = fetch_all(
            "SELECT r.id,r.name FROM regions r
             INNER JOIN user_regions ur ON ur.region_id=r.id AND ur.user_id=?
             WHERE r.is_active=1 ORDER BY r.name",
            [$userId]
        ) ?: [];
        $cities = fetch_all(
            "SELECT c.id,c.name,c.region_id FROM cities c
             INNER JOIN user_regions ur ON ur.region_id=c.region_id AND ur.user_id=?
             WHERE c.is_active=1 ORDER BY c.name",
            [$userId]
        ) ?: [];
        $masterOrganizations = fetch_all(
            "SELECT id,organization_name FROM organizations WHERE is_active=1 ORDER BY organization_name"
        ) ?: [];

        $canManage = can('manage_contact_bank');
        $csrf = csrf_token();
        $NAV = 'بانک اطلاعات مخاطبان';
        include BASE_PATH . '/app/views/contact-bank/index.php';
    }

    public function ajaxHandler(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        try {
            require_login();
            abort_if_cannot('view_contact_bank');
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_response(['success'=>false,'message'=>'روش درخواست معتبر نیست.'],405);
            verify_csrf();
            abort_if_cannot('manage_contact_bank');
            $operation = (string)($_POST['operation'] ?? '');
            if ($operation === 'check_number') { $this->checkNumber(); return; }
            if ($operation === 'save_contact') { $this->saveContact(); return; }
            if ($operation === 'update_customer_store') { $this->updateCustomerStore(); return; }
            if ($operation === 'send_contact_sms') { $this->sendContactSms(); return; }
            json_response(['success'=>false,'message'=>'عملیات نامعتبر است.'],400);
        } catch (InvalidArgumentException $e) {
            json_response(['success'=>false,'message'=>$e->getMessage()],422);
        } catch (Throwable $e) {
            error_log('[ContactBankController] '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine());
            json_response(['success'=>false,'message'=>'خطایی در پردازش درخواست رخ داد.'],500);
        }
    }

    private function branchForUser(int $branchId, int $userId): ?array
    {
        return fetch_one(
            "SELECT b.id,b.branch_name,b.region_id,b.city_id,r.name AS region_name,c.name AS city_name
             FROM branches b
             INNER JOIN user_branches ub ON ub.branch_id=b.id AND ub.user_id=?
             INNER JOIN user_regions ur ON ur.region_id=b.region_id AND ur.user_id=ub.user_id
             INNER JOIN regions r ON r.id=b.region_id AND r.is_active=1
             LEFT JOIN cities c ON c.id=b.city_id
             WHERE b.id=? AND b.is_active=1 LIMIT 1",
            [$userId,$branchId]
        ) ?: null;
    }

    private function groupsForBranch(array $branch, int $userId): array
    {
        return fetch_all(
            "SELECT o.id,o.organization_name,o.region_id,o.city_id,r.name AS region_name,
                    ci.name AS city_name,o.master_organization_id,m.organization_name AS master_organization_name,
                    COUNT(n.id) AS number_count
             FROM sms_bulk_organizations o
             INNER JOIN regions r ON r.id=o.region_id AND r.is_active=1
             INNER JOIN user_regions ur ON ur.region_id=o.region_id AND ur.user_id=?
             LEFT JOIN cities ci ON ci.id=o.city_id
             LEFT JOIN organizations m ON m.id=o.master_organization_id
             LEFT JOIN sms_bulk_numbers n ON n.organization_id=o.id AND n.is_active=1
             WHERE o.is_active=1 AND o.region_id=? AND (o.city_id IS NULL OR o.city_id=?)
             GROUP BY o.id,o.organization_name,o.region_id,o.city_id,r.name,ci.name,
                      o.master_organization_id,m.organization_name
             ORDER BY o.organization_name",
            [$userId,(int)$branch['region_id'],(int)($branch['city_id'] ?? 0)]
        ) ?: [];
    }

    private function numberForBranch(int $numberId, array $branch, int $userId): ?array
    {
        return fetch_one(
            "SELECT n.*,o.master_organization_id AS group_master_organization_id
             FROM sms_bulk_numbers n
             INNER JOIN sms_bulk_organizations o ON o.id=n.organization_id AND o.is_active=1
             INNER JOIN user_regions ur ON ur.region_id=o.region_id AND ur.user_id=?
             WHERE n.id=? AND n.is_active=1 AND o.region_id=?
               AND (o.city_id IS NULL OR o.city_id=?) LIMIT 1",
            [$userId,$numberId,(int)$branch['region_id'],(int)($branch['city_id'] ?? 0)]
        ) ?: null;
    }

    private function phoneVariants(string $phone): array
    {
        $normalized = BulkSmsPhoneNormalizer::normalize($phone);
        if (empty($normalized['valid'])) throw new InvalidArgumentException('شماره موبایل مخاطب معتبر نیست.');
        $local = $normalized['phone'];
        $national = substr($local,1);
        return array_values(array_unique([$local,'+98'.$national,'98'.$national,'0098'.$national]));
    }

    private function findCustomerByPhone(string $phone): ?array
    {
        return fetch_one(
            "SELECT * FROM customers_tb
             WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,' ',''),'-',''),'+',''),'(',''),')',''),'.','')
                   IN (?,?,?,?)
             ORDER BY deleted_at IS NULL DESC,id DESC LIMIT 1",
            $this->phoneVariants($phone)
        ) ?: null;
    }

    private function checkNumber(): void
    {
        $numberId=(int)($_POST['number_id'] ?? 0);
        $branchId=(int)($_POST['branch_id'] ?? 0);
        $userId=(int)($_SESSION['user_id'] ?? 0);
        $branch=$this->branchForUser($branchId,$userId);
        if(!$branch) throw new InvalidArgumentException('شعبه انتخاب‌شده در دسترس شما نیست.');
        $number=$this->numberForBranch($numberId,$branch,$userId);
        if(!$number) throw new InvalidArgumentException('شماره پیدا نشد یا به محدوده شعبه شما تعلق ندارد.');

        $customer=$this->findCustomerByPhone((string)$number['normalized_phone']);
        if($customer){
            $stmt=$this->db->prepare("UPDATE sms_bulk_numbers
                SET customer_id=?,fullname=?,gender=?,age_group=?,master_organization_id=?,
                    contact_status='in_club',contact_checked_at=NOW() WHERE id=?");
            if(!$stmt) throw new RuntimeException('آماده‌سازی بررسی شماره ناموفق بود.');
            $customerId=(int)$customer['id'];
            $name=(string)$customer['customer_name'];
            $gender=(string)($customer['gender'] ?? 'نامشخص');
            $age=(string)($customer['age_group'] ?? 'نامشخص');
            $orgId=$customer['organization_id']!==null?(int)$customer['organization_id']:null;
            $stmt->bind_param('isssii',$customerId,$name,$gender,$age,$orgId,$numberId);
            if(!$stmt->execute()){ $err=$stmt->error; $stmt->close(); throw new RuntimeException($err); }
            $stmt->close();
            json_response(['success'=>true,'found'=>true,'message'=>'این شماره در باشگاه مشتریان وجود دارد.']);
        }

        $stmt=$this->db->prepare("UPDATE sms_bulk_numbers SET customer_id=NULL,contact_status='no_data',contact_checked_at=NOW() WHERE id=?");
        if(!$stmt) throw new RuntimeException('آماده‌سازی ثبت نتیجه بررسی ناموفق بود.');
        $stmt->bind_param('i',$numberId);
        if(!$stmt->execute()){ $err=$stmt->error; $stmt->close(); throw new RuntimeException($err); }
        $stmt->close();
        json_response(['success'=>true,'found'=>false,'message'=>'برای این شماره اطلاعاتی در باشگاه مشتریان پیدا نشد.']);
    }

    private function loggedBranchRegionId(): int
    {
        $user_info = current_user();
        $branchId = (int)($user_info['user_branch_id'] ?? 0);
        if ($branchId <= 0) {
            throw new InvalidArgumentException('شعبه اصلی کاربر مشخص نیست.');
        }

        $branch = fetch_one(
            "SELECT region_id FROM branches WHERE id=? AND is_active=1 LIMIT 1",
            [$branchId]
        );
        if (!$branch || (int)$branch['region_id'] <= 0) {
            throw new InvalidArgumentException('استان شعبه اصلی کاربر مشخص نیست.');
        }
        return (int)$branch['region_id'];
    }

    private function validateContactBankStore(int $storeId): array
    {
        if ($storeId <= 0) {
            throw new InvalidArgumentException('لطفاً فروشگاه را انتخاب کنید.');
        }

        $regionId = $this->loggedBranchRegionId();
        $store = fetch_one(
            "SELECT id, branch_name, region_id, city_id
             FROM branches
             WHERE id=? AND region_id=? AND is_active=1
             LIMIT 1",
            [$storeId, $regionId]
        );
        if (!$store) {
            throw new InvalidArgumentException('فروشگاه انتخاب‌شده فعال نیست یا در استان شعبه شما قرار ندارد.');
        }
        return $store;
    }

    private function updateCustomerStore(): void
    {
        $customerId = (int)($_POST['customer_id'] ?? 0);
        $storeId = (int)($_POST['store_id'] ?? 0);
        $this->validateContactBankStore($storeId);

        $userId = (int)($_SESSION['user_id'] ?? 0);
        $customer = fetch_one(
            "SELECT c.id
             FROM customers_tb c
             INNER JOIN sms_bulk_numbers n ON n.customer_id=c.id AND n.is_active=1
             INNER JOIN sms_bulk_organizations o ON o.id=n.organization_id AND o.is_active=1
             INNER JOIN user_regions ur ON ur.region_id=o.region_id AND ur.user_id=?
             WHERE c.id=? AND c.information_source_id=8
             LIMIT 1",
            [$userId, $customerId]
        );
        if (!$customer) {
            throw new InvalidArgumentException('مخاطب بانک اطلاعاتی معتبر نیست.');
        }

        $result = execute_query(
            "UPDATE customers_tb SET customer_branch_id=? WHERE id=?",
            [$storeId, $customerId]
        );
        if (!$result) {
            throw new RuntimeException('ثبت فروشگاه مخاطب ناموفق بود.');
        }

        json_response(['success' => true, 'message' => 'فروشگاه مخاطب ذخیره شد.']);
    }

    private function sendContactSms(): void
    {
        $customerId = (int)($_POST['customer_id'] ?? 0);
        $storeId = (int)($_POST['store_id'] ?? 0);
        $templateId = (int)($_POST['template_id'] ?? 0);
        $smsAccountId = (int)($_POST['sms_account_id'] ?? 0);
        $user_info = current_user();
        $loggedBranchId = (int)($user_info['user_branch_id'] ?? 0);

        $this->validateContactBankStore($storeId);

        $userId = (int)($_SESSION['user_id'] ?? 0);
        $customer = fetch_one(
            "SELECT c.id
             FROM customers_tb c
             INNER JOIN sms_bulk_numbers n ON n.customer_id=c.id AND n.is_active=1
             INNER JOIN sms_bulk_organizations o ON o.id=n.organization_id AND o.is_active=1
             INNER JOIN user_regions ur ON ur.region_id=o.region_id AND ur.user_id=?
             WHERE c.id=? AND c.information_source_id=8 AND c.deleted_at IS NULL
             LIMIT 1",
            [$userId, $customerId]
        );
        if (!$customer) {
            throw new InvalidArgumentException('مخاطب بانک اطلاعاتی معتبر نیست.');
        }

        $account = fetch_one(
            "SELECT spa.id
             FROM branch_sms_accounts bsa
             INNER JOIN sms_panel_accounts spa ON spa.id=bsa.sms_account_id
             INNER JOIN sms_panels sp ON sp.id=spa.panel_id
             WHERE spa.id=? AND bsa.branch_id=? AND bsa.is_active=1
               AND spa.is_active=1 AND sp.is_active=1
               AND EXISTS (SELECT 1 FROM sms_numbers sn WHERE sn.panel_id=sp.id AND sn.is_active=1)
             LIMIT 1",
            [$smsAccountId, $loggedBranchId]
        );
        if (!$account) {
            throw new InvalidArgumentException('پنل پیامکی انتخاب‌شده برای شعبه شما فعال یا مجاز نیست.');
        }

        $template = fetch_one(
            "SELECT st.id
             FROM sms_templates st
             INNER JOIN template_categories tc ON tc.id=st.category_id
             WHERE st.id=? AND st.is_active=1 AND tc.is_active=1
               AND tc.category_key='contact-bank'
               AND (
                   NOT EXISTS (
                       SELECT 1 FROM template_category_branches tcb
                       WHERE tcb.category_id=tc.id
                   )
                   OR EXISTS (
                       SELECT 1 FROM template_category_branches tcb
                       WHERE tcb.category_id=tc.id AND tcb.branch_id=?
                   )
               )
             LIMIT 1",
            [$templateId, $loggedBranchId]
        );
        if (!$template) {
            throw new InvalidArgumentException('الگوی پیامک معتبر نیست یا به شعبه شما دسترسی ندارد.');
        }

        $storeUpdate = execute_query(
            "UPDATE customers_tb SET customer_branch_id=? WHERE id=?",
            [$storeId, $customerId]
        );
        if ($storeUpdate === false || (is_array($storeUpdate) && empty($storeUpdate['success']))) {
            throw new RuntimeException('ذخیره فروشگاه انتخاب‌شده روی پرونده مشتری ناموفق بود.');
        }

        $result = sendSmsByTemplate(
            $customerId,
            $templateId,
            $smsAccountId,
            'contact-bank',
            $storeId
        );

        if (empty($result['status'])) {
            throw new RuntimeException($result['error'] ?? 'ارسال پیامک ناموفق بود.');
        }

        json_response([
            'success' => true,
            'message' => 'پیامک با موفقیت ارسال شد.',
            'message_id' => $result['message_id'] ?? null
        ]);
    }

    private function saveContact(): void
    {
        $numberId = (int)($_POST['number_id'] ?? 0);
        $branchId = (int)($_POST['branch_id'] ?? 0);
        $name = trim((string)($_POST['customer_name'] ?? ''));
        $gender = (string)($_POST['gender'] ?? '');
        $age = (string)($_POST['age_group'] ?? '');
        $regionId = (int)($_POST['region_id'] ?? 0);
        $cityId = (int)($_POST['city_id'] ?? 0);
        $orgId = (int)($_POST['master_organization_id'] ?? 0);
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $informationSourceId = 8;

        if ($name === '') {
            throw new InvalidArgumentException('نام و نام خانوادگی مخاطب الزامی است.');
        }
        if (!in_array($gender, ['آقا', 'خانم'], true)) {
            throw new InvalidArgumentException('لطفاً جنسیت مخاطب را انتخاب کنید.');
        }
        if (!in_array($age, ['جوان', 'میانسال', 'کهنسال'], true)) {
            throw new InvalidArgumentException('لطفاً رده سنی مخاطب را انتخاب کنید.');
        }
        if ($regionId <= 0) {
            throw new InvalidArgumentException('انتخاب استان الزامی است.');
        }
        if ($orgId <= 0) {
            throw new InvalidArgumentException('انتخاب سازمان الزامی است.');
        }

        $branch = $this->branchForUser($branchId, $userId);
        if (!$branch) {
            throw new InvalidArgumentException('شعبه انتخاب‌شده در دسترس شما نیست.');
        }
        $number = $this->numberForBranch($numberId, $branch, $userId);
        if (!$number) {
            throw new InvalidArgumentException('شماره پیدا نشد یا به محدوده شعبه شما تعلق ندارد.');
        }

        if (!fetch_one("SELECT 1 FROM user_regions WHERE user_id=? AND region_id=? LIMIT 1", [$userId, $regionId])) {
            throw new InvalidArgumentException('به استان انتخاب‌شده دسترسی ندارید.');
        }

        $cityId = $cityId > 0 ? $cityId : null;
        if ($cityId !== null && !fetch_one(
            "SELECT id FROM cities WHERE id=? AND region_id=? AND is_active=1 LIMIT 1",
            [$cityId, $regionId]
        )) {
            throw new InvalidArgumentException('شهر انتخاب‌شده متعلق به استان انتخابی نیست.');
        }

        if (!fetch_one("SELECT id FROM organizations WHERE id=? AND is_active=1 LIMIT 1", [$orgId])) {
            throw new InvalidArgumentException('سازمان انتخاب‌شده معتبر نیست.');
        }

        if (!fetch_one(
            "SELECT id FROM information_sources WHERE id=? AND is_active=1 LIMIT 1",
            [$informationSourceId]
        )) {
            throw new RuntimeException('گزینه «بانک مخاطبین» با شناسه ۸ در جدول نحوه آشنایی پیدا نشد یا غیرفعال است.');
        }

        $cityStore = null;
        if ($cityId !== null) {
            $storeRegionId = $this->loggedBranchRegionId();
            $cityStore = fetch_one(
                "SELECT id FROM branches
                 WHERE is_active=1 AND region_id=? AND city_id=?
                 ORDER BY id ASC LIMIT 1",
                [$storeRegionId, $cityId]
            );
        }
        $customerBranchId = $cityStore ? (int)$cityStore['id'] : null;

        $phone = (string)$number['normalized_phone'];
        $customer = null;
        if (!empty($number['customer_id'])) {
            $linkedCustomer = fetch_one(
                "SELECT * FROM customers_tb WHERE id=? LIMIT 1",
                [(int)$number['customer_id']]
            );
            if ($linkedCustomer) {
                $linkedPhone = BulkSmsPhoneNormalizer::normalize((string)($linkedCustomer['customer_phone_number'] ?? ''));
                if (!empty($linkedPhone['valid']) && $linkedPhone['phone'] === $phone) {
                    $customer = $linkedCustomer;
                }
            }
        }
        if (!$customer) {
            $customer = $this->findCustomerByPhone($phone);
        }

        try {
            if (!$this->db->begin_transaction()) {
                throw new RuntimeException('شروع تراکنش ذخیره مخاطب ناموفق بود.');
            }

            if ($customer) {
                $customerId = (int)$customer['id'];
                $stmt = $this->db->prepare(
                    "UPDATE customers_tb
                     SET customer_name=?, gender=?, age_group=?, organization_id=?,
                         information_source_id=?, region_id=?, city_id=?, customer_branch_id=?, deleted_at=NULL
                     WHERE id=?"
                );
                if (!$stmt) {
                    throw new RuntimeException('آماده‌سازی ویرایش مشتری ناموفق بود.');
                }
                $stmt->bind_param(
                    'sssiiiiii',
                    $name,
                    $gender,
                    $age,
                    $orgId,
                    $informationSourceId,
                    $regionId,
                    $cityId,
                    $customerBranchId,
                    $customerId
                );
            } else {
                $stmt = $this->db->prepare(
                    "INSERT INTO customers_tb
                     (customer_name, customer_phone_number, gender, age_group, organization_id,
                      information_source_id, customer_branch_id, region_id, city_id, created_by, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
                );
                if (!$stmt) {
                    throw new RuntimeException('آماده‌سازی ثبت مشتری ناموفق بود.');
                }
                $stmt->bind_param(
                    'ssssiiiiii',
                    $name,
                    $phone,
                    $gender,
                    $age,
                    $orgId,
                    $informationSourceId,
                    $customerBranchId,
                    $regionId,
                    $cityId,
                    $userId
                );
            }

            if (!$stmt->execute()) {
                $error = $stmt->error;
                $stmt->close();
                throw new RuntimeException('ذخیره مشتری انجام نشد: ' . $error);
            }
            if (!$customer) {
                $customerId = (int)$stmt->insert_id;
            }
            $stmt->close();

            $stmt = $this->db->prepare(
                "UPDATE sms_bulk_numbers
                 SET customer_id=?, fullname=?, gender=?, age_group=?, region_id=?, city_id=?,
                     master_organization_id=?, contact_status='in_club', contact_checked_at=NOW()
                 WHERE id=?"
            );
            if (!$stmt) {
                throw new RuntimeException('آماده‌سازی اتصال مخاطب ناموفق بود.');
            }
            $stmt->bind_param(
                'isssiiii',
                $customerId,
                $name,
                $gender,
                $age,
                $regionId,
                $cityId,
                $orgId,
                $numberId
            );
            if (!$stmt->execute()) {
                $error = $stmt->error;
                $stmt->close();
                throw new RuntimeException('اتصال به باشگاه مشتریان انجام نشد: ' . $error);
            }
            $stmt->close();

            if (!$this->db->commit()) {
                throw new RuntimeException('ثبت نهایی اطلاعات مخاطب ناموفق بود.');
            }

            json_response([
                'success' => true,
                'message' => 'اطلاعات مخاطب با نحوه آشنایی «بانک مخاطبین» ذخیره و به باشگاه مشتریان متصل شد.',
                'customer_id' => $customerId,
                'sms_store_id' => $customerBranchId
            ]);
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}
