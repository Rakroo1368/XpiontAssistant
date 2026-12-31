<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/sms/bulk/BulkSmsPhoneNormalizer.php';
require_once BASE_PATH . '/app/sms/SmsFactory.php';
require_once BASE_PATH . '/app/services/ContractAccessService.php';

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

        $scope = $this->contactBankScope($userId);
        $regionIds = $scope['region_ids'];
        $cityIds = $scope['city_ids'];

        $requestedRegionId = (int)($_GET['region_id'] ?? 0);
        $regionId = in_array($requestedRegionId, $regionIds, true) ? $requestedRegionId : 0;
        $requestedCityId = (int)($_GET['city_id'] ?? 0);
        $cityId = in_array($requestedCityId, $cityIds, true) ? $requestedCityId : 0;
        if ($cityId > 0) {
            $cityRow = fetch_one("SELECT region_id FROM cities WHERE id=? AND is_active=1 LIMIT 1", [$cityId]);
            if (!$cityRow || ($regionId > 0 && (int)$cityRow['region_id'] !== $regionId)) {
                $cityId = 0;
            } elseif ($regionId === 0) {
                $regionId = (int)$cityRow['region_id'];
            }
        }

        $groups = $this->groupsForScope($scope, $regionId, $cityId);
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

        if ($groupId > 0 && $regionIds) {
            [$scopeSql, $scopeParams] = $this->organizationScopeWhere($scope, 'o');
            $filterSql = '';
            $filterParams = [];
            if ($regionId > 0) {
                $filterSql .= " AND o.region_id=?";
                $filterParams[] = $regionId;
            }
            if ($cityId > 0) {
                $filterSql .= " AND (o.city_id IS NULL OR o.city_id=?)";
                $filterParams[] = $cityId;
            }

            // عضویت، نام و وضعیت باشگاه از هسته واحد مخاطبین خوانده می‌شود.
            // ردیف sms_bulk_numbers فقط برای شناسه عملیات و وضعیت بررسی است.
            $statusSql = "CASE WHEN p.contact_id IS NOT NULL THEN 'in_club'
                               WHEN n.contact_status='in_club' THEN 'unchecked'
                               ELSE n.contact_status END";
            $fromSql = "FROM contact_group_members m
                        INNER JOIN contact_groups o ON o.id=m.group_id
                        INNER JOIN contacts c ON c.id=m.contact_id
                        INNER JOIN sms_bulk_numbers n
                                ON n.organization_id=m.group_id AND n.normalized_phone=c.phone_normalized
                        LEFT JOIN contact_club_profiles p ON p.contact_id=c.id";
            $whereSql = "WHERE o.id=? AND o.is_active=1 AND m.removed_at IS NULL AND n.is_active=1
                           AND {$scopeSql}{$filterSql}";
            $params = array_merge([$groupId], $scopeParams, $filterParams);
            if ($status !== '') { $whereSql .= " AND {$statusSql}=?"; $params[] = $status; }

            $countRow = fetch_one("SELECT COUNT(*) AS total {$fromSql} {$whereSql}", $params);
            $totalNumbers = (int)($countRow['total'] ?? 0);
            $totalPages = max(1, (int)ceil($totalNumbers / $perPage));
            $page = min($page, $totalPages);
            $offset = ($page - 1) * $perPage;

            $sql = "SELECT n.id,n.phone_number,c.phone_normalized AS normalized_phone,c.full_name AS fullname,
                           c.gender,c.age_group,{$statusSql} AS contact_status,n.description,p.contact_id AS customer_id,
                           COALESCE(c.region_id,n.region_id) AS display_region_id,
                           COALESCE(c.city_id,n.city_id) AS display_city_id,
                           COALESCE(p.contract_id,n.contract_id,o.contract_id) AS contract_id,
                           ct.organization_name AS related_contract_name,
                           c.full_name AS display_name,
                           c.gender AS display_gender,
                           c.age_group AS display_age_group,
                           r.name AS region_name,ci.name AS city_name
                    {$fromSql}
                    LEFT JOIN regions r ON r.id=COALESCE(c.region_id,n.region_id)
                    LEFT JOIN cities ci ON ci.id=COALESCE(c.city_id,n.city_id)
                    LEFT JOIN contracts ct ON ct.id=COALESCE(p.contract_id,n.contract_id,o.contract_id)
                    {$whereSql}
                    ORDER BY n.id DESC LIMIT ? OFFSET ?";
            $numbers = fetch_all($sql, array_merge($params, [$perPage, $offset])) ?: [];
        }

        $regionPlaceholders = $regionIds ? implode(',', array_fill(0, count($regionIds), '?')) : '0';
        $regions = $regionIds ? (fetch_all(
            "SELECT id,name FROM regions WHERE is_active=1 AND id IN ({$regionPlaceholders}) ORDER BY name",
            $regionIds
        ) ?: []) : [];
        $cityPlaceholders = $cityIds ? implode(',', array_fill(0, count($cityIds), '?')) : '0';
        $cities = $cityIds ? (fetch_all(
            "SELECT id,name,region_id FROM cities WHERE is_active=1 AND id IN ({$cityPlaceholders}) ORDER BY name",
            $cityIds
        ) ?: []) : [];
        $accessibleContracts = ContractAccessService::selectableContracts($userId);
        $contracts = array_values(array_filter($accessibleContracts, static function (array $contract) use ($regionIds): bool {
            $type = $contract['contract_type'] ?? '';
            return $type === 'national'
                || ($type === 'provincial'
                    && in_array((int)($contract['region_id'] ?? 0), $regionIds, true));
        }));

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

    /**
     * محدوده بانک مخاطبین از سه منبع ساخته می‌شود:
     * - user_regions: دسترسی کامل به استان و تمام شهرهای آن
     * - users.user_branch_id و user_branches: گروه کل استان و گروه شهر شعب مربوط
     * دسترسی‌های شعبه‌ای در استان‌های دارای دسترسی کامل استانی، محدودیت اضافه‌ای ایجاد نمی‌کنند.
     */
    private function contactBankScope(int $userId): array
    {
        $assignedRegions = fetch_all(
            "SELECT DISTINCT r.id
             FROM user_regions ur
             INNER JOIN regions r ON r.id=ur.region_id AND r.is_active=1
             WHERE ur.user_id=?",
            [$userId]
        ) ?: [];
        $fullRegionIds = array_values(array_unique(array_map(
            'intval',
            array_column($assignedRegions, 'id')
        )));

        $branchRows = fetch_all(
            "SELECT DISTINCT b.region_id,c.id AS city_id
             FROM branches b
             INNER JOIN regions r ON r.id=b.region_id AND r.is_active=1
             LEFT JOIN cities c ON c.id=b.city_id AND c.is_active=1
             WHERE b.is_active=1
               AND (
                    b.id=(SELECT u.user_branch_id FROM users u WHERE u.id=? LIMIT 1)
                    OR b.id IN (SELECT ub.branch_id FROM user_branches ub WHERE ub.user_id=?)
               )",
            [$userId, $userId]
        ) ?: [];

        $branchRegionIds = array_values(array_unique(array_filter(array_map(
            'intval',
            array_column($branchRows, 'region_id')
        ))));
        $branchCityIds = array_values(array_unique(array_filter(array_map(
            static fn($row) => !empty($row['city_id']) ? (int)$row['city_id'] : 0,
            $branchRows
        ))));

        $regionIds = array_values(array_unique(array_merge($fullRegionIds, $branchRegionIds)));
        $cityIds = $branchCityIds;
        if ($fullRegionIds) {
            $placeholders = implode(',', array_fill(0, count($fullRegionIds), '?'));
            $fullRegionCities = fetch_all(
                "SELECT id FROM cities WHERE is_active=1 AND region_id IN ({$placeholders})",
                $fullRegionIds
            ) ?: [];
            $cityIds = array_merge(
                $cityIds,
                array_map('intval', array_column($fullRegionCities, 'id'))
            );
        }

        return [
            'full_region_ids' => $fullRegionIds,
            'branch_region_ids' => $branchRegionIds,
            'branch_city_ids' => $branchCityIds,
            'region_ids' => $regionIds,
            'city_ids' => array_values(array_unique($cityIds)),
        ];
    }

    /**
     * استان‌های دارای دسترسی استانی: تمام گروه‌ها.
     * سایر استان‌های شعب: گروه کل استان و فقط گروه شهرهای شعب مجاز.
     */
    private function organizationScopeWhere(array $scope, string $alias = 'o'): array
    {
        $fullRegionIds = $scope['full_region_ids'] ?? [];
        $branchRegionIds = $scope['branch_region_ids'] ?? [];
        $branchCityIds = $scope['branch_city_ids'] ?? [];

        $conditions = [];
        $params = [];

        if ($fullRegionIds) {
            $placeholders = implode(',', array_fill(0, count($fullRegionIds), '?'));
            $conditions[] = "{$alias}.region_id IN ({$placeholders})";
            $params = array_merge($params, $fullRegionIds);
        }

        $branchOnlyRegionIds = array_values(array_diff($branchRegionIds, $fullRegionIds));
        if ($branchOnlyRegionIds) {
            $regionPlaceholders = implode(',', array_fill(0, count($branchOnlyRegionIds), '?'));
            $branchCondition = "{$alias}.region_id IN ({$regionPlaceholders})";
            $params = array_merge($params, $branchOnlyRegionIds);

            if ($branchCityIds) {
                $cityPlaceholders = implode(',', array_fill(0, count($branchCityIds), '?'));
                $branchCondition .= " AND ({$alias}.city_id IS NULL OR {$alias}.city_id IN ({$cityPlaceholders}))";
                $params = array_merge($params, $branchCityIds);
            } else {
                $branchCondition .= " AND {$alias}.city_id IS NULL";
            }
            $conditions[] = "({$branchCondition})";
        }

        return $conditions
            ? ['(' . implode(' OR ', $conditions) . ')', $params]
            : ['1=0', []];
    }

    private function groupsForScope(array $scope, int $regionId, int $cityId): array
    {
        [$scopeSql, $params] = $this->organizationScopeWhere($scope, 'o');
        // تعداد اعضا محاسباتی است.
        $sql = "SELECT o.id,o.group_name AS organization_name,o.region_id,o.city_id,r.name AS region_name,
                       ci.name AS city_name,o.contract_id,ct.organization_name AS related_contract_name,
                       (SELECT COUNT(*) FROM contact_group_members m
                         WHERE m.group_id=o.id AND m.removed_at IS NULL) AS number_count
                FROM contact_groups o
                INNER JOIN regions r ON r.id=o.region_id AND r.is_active=1
                LEFT JOIN cities ci ON ci.id=o.city_id
                LEFT JOIN contracts ct ON ct.id=o.contract_id
                WHERE o.is_active=1 AND o.system_key IS NULL AND {$scopeSql}";
        if ($regionId > 0) {
            $sql .= " AND o.region_id=?";
            $params[] = $regionId;
        }
        if ($cityId > 0) {
            $sql .= " AND (o.city_id IS NULL OR o.city_id=?)";
            $params[] = $cityId;
        }
        $sql .= " ORDER BY r.name,o.group_name";
        return fetch_all($sql, $params) ?: [];
    }

    private function numberInScope(int $numberId, int $userId): ?array
    {
        $scope = $this->contactBankScope($userId);
        [$scopeSql, $params] = $this->organizationScopeWhere($scope, 'o');
        return fetch_one(
            "SELECT n.*,o.contract_id AS group_contract_id
             FROM sms_bulk_numbers n
             INNER JOIN sms_bulk_organizations o ON o.id=n.organization_id AND o.is_active=1
             WHERE n.id=? AND n.is_active=1 AND {$scopeSql} LIMIT 1",
            array_merge([$numberId], $params)
        ) ?: null;
    }

    private function customerInScope(int $customerId, int $userId, bool $requireActive = true): ?array
    {
        $scope = $this->contactBankScope($userId);
        [$scopeSql, $scopeParams] = $this->organizationScopeWhere($scope, 'o');
        $sql = "SELECT c.id,n.id AS number_id
                FROM customers_tb c
                INNER JOIN sms_bulk_numbers n ON n.customer_id=c.id AND n.is_active=1
                INNER JOIN sms_bulk_organizations o ON o.id=n.organization_id AND o.is_active=1
                WHERE c.id=? AND c.information_source_id=8 AND {$scopeSql}";
        if ($requireActive) $sql .= " AND c.deleted_at IS NULL";
        $sql .= " LIMIT 1";
        return fetch_one($sql, array_merge([$customerId], $scopeParams)) ?: null;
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
            "SELECT id, customer_name, customer_phone_number, gender, age_group, contract_id, deleted_at\n             FROM customers_tb\n             WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone_number,' ',''),'-',''),'+',''),'(',''),')',''),'.','')
                   IN (?,?,?,?)
               AND deleted_at IS NULL
             ORDER BY id DESC LIMIT 1",
            $this->phoneVariants($phone)
        ) ?: null;
    }

    private function checkNumber(): void
    {
        $numberId=(int)($_POST['number_id'] ?? 0);
        $userId=(int)($_SESSION['user_id'] ?? 0);
        $number=$this->numberInScope($numberId,$userId);
        if(!$number) throw new InvalidArgumentException('شماره پیدا نشد یا به محدوده دسترسی شما تعلق ندارد.');

        $customer=$this->findCustomerByPhone((string)$number['normalized_phone']);
        if($customer){
            $stmt=$this->db->prepare("UPDATE sms_bulk_numbers
                SET customer_id=?,fullname=?,gender=?,age_group=?,contract_id=?,
                    contact_status='in_club',contact_checked_at=NOW() WHERE id=?");
            if(!$stmt) throw new RuntimeException('آماده‌سازی بررسی شماره ناموفق بود.');
            $customerId=(int)$customer['id'];
            $name=(string)$customer['customer_name'];
            $gender=(string)($customer['gender'] ?? 'نامشخص');
            $age=(string)($customer['age_group'] ?? 'نامشخص');
            $contractId = !empty($customer['contract_id'])
                ? (int)$customer['contract_id']
                : (!empty($number['contract_id'])
                    ? (int)$number['contract_id']
                    : (!empty($number['group_contract_id']) ? (int)$number['group_contract_id'] : null));
            $stmt->bind_param('isssii',$customerId,$name,$gender,$age,$contractId,$numberId);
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
        $customer = $this->customerInScope($customerId, $userId, false);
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
        $customer = $this->customerInScope($customerId, $userId, true);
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
        $name = trim((string)($_POST['customer_name'] ?? ''));
        $gender = (string)($_POST['gender'] ?? '');
        $age = (string)($_POST['age_group'] ?? '');
        $regionId = (int)($_POST['region_id'] ?? 0);
        $cityId = (int)($_POST['city_id'] ?? 0);
        $contractId = (int)($_POST['contract_id'] ?? 0);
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
        if ($contractId <= 0) {
            throw new InvalidArgumentException('انتخاب قرارداد مرتبط الزامی است.');
        }

        $scope = $this->contactBankScope($userId);
        if (!in_array($regionId, $scope['region_ids'], true)) {
            throw new InvalidArgumentException('به استان انتخاب‌شده دسترسی ندارید.');
        }
        $number = $this->numberInScope($numberId, $userId);
        if (!$number) {
            throw new InvalidArgumentException('شماره پیدا نشد یا به محدوده دسترسی شما تعلق ندارد.');
        }

        $cityId = $cityId > 0 ? $cityId : null;
        if ($cityId !== null && (
            !in_array($cityId, $scope['city_ids'], true) ||
            !fetch_one("SELECT id FROM cities WHERE id=? AND region_id=? AND is_active=1 LIMIT 1", [$cityId, $regionId])
        )) {
            throw new InvalidArgumentException('شهر انتخاب‌شده در محدوده دسترسی شما نیست یا متعلق به استان انتخابی نیست.');
        }

        if (!ContractAccessService::canSelectContract($userId, $contractId)) {
            throw new InvalidArgumentException('قرارداد انتخاب‌شده معتبر نیست یا به آن دسترسی ندارید.');
        }
        $contract = fetch_one(
            "SELECT id, organization_name, region_id, contract_type FROM contracts WHERE id=? LIMIT 1",
            [$contractId]
        );
        if (
            !$contract ||
            !in_array($contract['contract_type'], ['national', 'provincial'], true) ||
            ($contract['contract_type'] === 'provincial' && (int)$contract['region_id'] !== $regionId) ||
            ($contract['contract_type'] === 'national' && $contract['region_id'] !== null)
        ) {
            throw new InvalidArgumentException('قرارداد انتخاب‌شده باید سراسری یا متعلق به استان انتخاب‌شده باشد.');
        }
        $contractName = (string)$contract['organization_name'];

        if (!fetch_one(
            "SELECT id FROM information_sources WHERE id=? AND is_active=1 LIMIT 1",
            [$informationSourceId]
        )) {
            throw new RuntimeException('گزینه «بانک مخاطبین» با شناسه ۸ در جدول نحوه آشنایی پیدا نشد یا غیرفعال است.');
        }

        $cityStore = null;
        if ($cityId !== null) {
            $cityStore = fetch_one(
                "SELECT id FROM branches
                 WHERE is_active=1 AND region_id=? AND city_id=?
                 ORDER BY id ASC LIMIT 1",
                [$regionId, $cityId]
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
                     SET customer_name=?, gender=?, age_group=?, contract_id=?, organization_name_snapshot=?,
                         information_source_id=?, region_id=?, city_id=?, customer_branch_id=?, deleted_at=NULL
                     WHERE id=?"
                );
                if (!$stmt) {
                    throw new RuntimeException('آماده‌سازی ویرایش مشتری ناموفق بود.');
                }
                $stmt->bind_param(
                    'sssisiiiii',
                    $name,
                    $gender,
                    $age,
                    $contractId,
                    $contractName,
                    $informationSourceId,
                    $regionId,
                    $cityId,
                    $customerBranchId,
                    $customerId
                );
            } else {
                $stmt = $this->db->prepare(
                    "INSERT INTO customers_tb
                     (customer_name, customer_phone_number, gender, age_group, contract_id, organization_name_snapshot,
                      information_source_id, customer_branch_id, region_id, city_id, created_by, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), customer_name = VALUES(customer_name), gender = VALUES(gender), age_group = VALUES(age_group), contract_id = VALUES(contract_id), organization_name_snapshot = VALUES(organization_name_snapshot), information_source_id = VALUES(information_source_id), customer_branch_id = VALUES(customer_branch_id), region_id = VALUES(region_id), city_id = VALUES(city_id), created_by = VALUES(created_by), created_at = NOW(), deleted_at = NULL, is_member = 1
        "
                );
                if (!$stmt) {
                    throw new RuntimeException('آماده‌سازی ثبت مشتری ناموفق بود.');
                }
                $stmt->bind_param(
                    'ssssisiiiii',
                    $name,
                    $phone,
                    $gender,
                    $age,
                    $contractId,
                    $contractName,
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
                 SET customer_id=?, fullname=?, gender=?, age_group=?, region_id=?, city_id=?, contract_id=?,
                     contact_status='in_club', contact_checked_at=NOW()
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
                $contractId,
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

            try {
                require_once BASE_PATH . '/app/services/InterestService.php';
                (new InterestService($this->db))->saveFromForm($_POST, $customerId, $phone, $userId, 'contact_bank');
            } catch (Throwable $e) {
                error_log('[interests] ' . $e->getMessage());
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
