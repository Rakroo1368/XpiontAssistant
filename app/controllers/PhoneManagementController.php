<?php

declare(strict_types=1);

require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';

/**
 * مدیریت سرورها، داخلی‌ها، صف‌ها و تخصیص داخلی به صف
 */
class PhoneManagementController
{
    private const SERVERS_TABLE = 'source_servers';
    private const EXTENSIONS_TABLE = 'phone_extensions';
    private const QUEUES_TABLE = 'phone_queues';
    private const QUEUE_EXTENSIONS_TABLE = 'phone_queue_extensions';
    private const BRANCHES_TABLE = 'branches';
    private const USERS_TABLE = 'users';
    private const USER_BRANCHES_TABLE = 'user_branches';

    private const PERMISSION = 'voip_management';

    private const ACTIONS = [

        // Servers
        'create_server' => [
            'method' => 'createServer',
            'permission' => self::PERMISSION,
        ],

        'update_server' => [
            'method' => 'updateServer',
            'permission' => self::PERMISSION,
        ],

        'delete_server' => [
            'method' => 'deleteServer',
            'permission' => self::PERMISSION,
        ],

        // Extensions
        'get_extensions_for_server' => [
            'method' => 'getExtensionsForServer',
            'permission' => self::PERMISSION,
        ],
        'create_extension' => [
            'method' => 'createExtension',
            'permission' => self::PERMISSION,
        ],

        'update_extension' => [
            'method' => 'updateExtension',
            'permission' => self::PERMISSION,
        ],

        'delete_extension' => [
            'method' => 'deleteExtension',
            'permission' => self::PERMISSION,
        ],

        // Queues
        'create_queue' => [
            'method' => 'createQueue',
            'permission' => self::PERMISSION,
        ],

        'update_queue' => [
            'method' => 'updateQueue',
            'permission' => self::PERMISSION,
        ],

        'delete_queue' => [
            'method' => 'deleteQueue',
            'permission' => self::PERMISSION,
        ],

        // Queue assignments
        'get_extensions_for_queue' => [
            'method' => 'getExtensionsForQueue',
            'permission' => self::PERMISSION,
        ],

        'create_queue_extension' => [
            'method' => 'createQueueExtension',
            'permission' => self::PERMISSION,
        ],

        'update_queue_extension' => [
            'method' => 'updateQueueExtension',
            'permission' => self::PERMISSION,
        ],

        'delete_queue_extension' => [
            'method' => 'deleteQueueExtension',
            'permission' => self::PERMISSION,
        ],
        'get_branches_for_server' => [
            'method' => 'getBranchesForServer',
            'permission' => self::PERMISSION,
        ],
        'get_users_for_branch' => [
            'method' => 'getUsersForBranch',
            'permission' => self::PERMISSION,
        ],

    ];

    /**
     * صفحه اصلی مدیریت VoIP
     */
    public function index(): void
    {
        require_login();

        abort_if_cannot(self::PERMISSION);

        $user_info = current_user();

        $servers = fetch_all("
            SELECT
                ss.*
            FROM " . self::SERVERS_TABLE . " ss
            ORDER BY ss.name ASC, ss.id ASC
        ");

        $branches = $this->getAccessibleBranches();

        $users = $this->getAccessibleUsers();

        $extensions = $this->getExtensions();

        $queues = $this->getQueues();

        $queueExtensions = $this->getQueueExtensions();
        $NAV = 'مدیریت مراکز تماس';
        include BASE_PATH . '/app/views/users/phone_management.php';
    }

    /**
     * AJAX Handler
     */

    public function ajaxHandler(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $this->requireAjaxLogin();
            $this->ensurePostRequest();
            $this->verifyAjaxCsrf();

            $operation = $this->postString('operation', true);

            $this->dispatch($operation);
        } catch (Throwable $e) {

            error_log(sprintf(
                '[PhoneManagementController] %s in %s:%d',
                $e->getMessage(),
                $e->getFile(),
                $e->getLine()
            ));

            json_response([
                'success' => false,
                'message' => $e->getMessage(),

                // موقتاً برای دیباگ
                'debug' => [
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ],
            ], 500);
        }
    }


    /**
     * Dispatch AJAX operation
     */
    private function dispatch(string $operation): void
    {
        $action = self::ACTIONS[$operation] ?? null;

        if ($action === null) {
            json_response([
                'success' => false,
                'message' => 'عملیات نامعتبر است.',
            ], 400);
        }

        $method = $action['method'];
        $permission = $action['permission'];

        if (!method_exists($this, $method)) {
            throw new RuntimeException(
                "Undefined action method: {$method}"
            );
        }

        $this->requireAjaxPermission($permission);

        $this->{$method}();
    }




    private function getBranchesForServer(): void
    {
        $serverId = $this->postInt('source_server_id');

        $server = fetch_one("
        SELECT
            id,
            code,
            name,
            is_active
        FROM " . self::SERVERS_TABLE . "
        WHERE id = ?
        LIMIT 1
    ", [$serverId]);

        if (!$server) {
            json_response([
                'success' => false,
                'message' => 'مرکز تماس مورد نظر یافت نشد.',
            ], 404);
        }

        if ((int)$server['is_active'] !== 1) {
            json_response([
                'success' => false,
                'message' => 'مرکز تماس انتخاب شده غیرفعال است.',
            ], 409);
        }

        $branches = fetch_all("
        SELECT
            b.id,
            b.branch_name,
            b.branch_number,
            b.address,
            b.location,
            b.Full_Name,
            b.region_id,
            b.source_server_id,
            b.is_active
        FROM branches b
        WHERE b.source_server_id = ?
          AND b.is_active = 1
        ORDER BY b.branch_name ASC
    ", [
            $serverId,
        ]);

        /*
     * اعمال ACL شعب برای کاربران غیر SuperAdmin
     */
        if (!$this->isSuperAdmin()) {

            $branches = fetch_all("
            SELECT
                b.id,
                b.branch_name,
                b.branch_number,
                b.address,
                b.location,
                b.Full_Name,
                b.region_id,
                b.source_server_id,
                b.is_active
            FROM branches b
            WHERE b.source_server_id = ?
              AND b.is_active = 1
            ORDER BY b.branch_name ASC
        ", [
                $serverId,
            ]);
        }

        json_response([
            'success' => true,
            'data' => $branches,
        ]);
    }


    private function getUsersForBranch(): void
    {
        $branchId = $this->postInt('branch_id');

        $branch = fetch_one("
        SELECT
            id,
            branch_name,
            branch_number,
            source_server_id,
            is_active
        FROM branches
        WHERE id = ?
        LIMIT 1
    ", [$branchId]);

        if (!$branch) {
            json_response([
                'success' => false,
                'message' => 'شعبه مورد نظر یافت نشد.',
            ], 404);
        }

        $this->assertAccessibleBranch(
            (int)$branch['id']
        );

        if ((int)$branch['is_active'] !== 1) {
            json_response([
                'success' => false,
                'message' => 'شعبه انتخاب شده غیرفعال است.',
            ], 409);
        }

        $users = fetch_all("
        SELECT
            u.id,
            u.full_name,
            u.username,
            u.status,
            u.role_id,
            u.user_branch_id
        FROM users u
        WHERE u.user_branch_id = ?
          AND u.status = 1
          AND u.deleted_at IS NULL
        ORDER BY u.full_name ASC
    ", [
            $branchId,
        ]);

        json_response([
            'success' => true,
            'data' => $users,
        ]);
    }


    // -------------------------------------------------------------------------
    // Servers
    // -------------------------------------------------------------------------

    /**
     * ایجاد سرور
     */
    private function createServer(): void
    {
        $code = $this->postString('code', true);
        $name = $this->postString('name', true);
        $host = $this->postString('host');
        $description = $this->postString('description');
        $isActive = $this->postStatus('is_active');
        $inboundSms = !empty($_POST['inbound_sms_enabled']) ? 1 : 0;

        $existing = fetch_one("
            SELECT id
            FROM " . self::SERVERS_TABLE . "
            WHERE code = ?
            LIMIT 1
        ", [$code]);

        if ($existing) {
            json_response([
                'success' => false,
                'message' => 'کد سرور قبلاً ثبت شده است.',
            ], 409);
        }

        $result = execute_query("
            INSERT INTO " . self::SERVERS_TABLE . "
                (
                    code,
                    name,
                    host,
                    description,
                    is_active,
                    inbound_sms_enabled
                )
            VALUES (?, ?, ?, ?, ?, ?)
        ", [
            $code,
            $name,
            $host !== '' ? $host : null,
            $description !== '' ? $description : null,
            $isActive,
            $inboundSms,
        ], true);

        if (empty($result['success'])) {
            throw new RuntimeException(
                'ایجاد سرور انجام نشد.'
            );
        }

        $serverId = (int)$result['last_id'];

        LogService::create(
            self::SERVERS_TABLE,
            $serverId,
            'ایجاد سرور VoIP',
            [
                'code' => $code,
                'name' => $name,
                'host' => $host,
                'description' => $description,
                'is_active' => $isActive,
            ]
        );

        json_response([
            'success' => true,
            'message' => 'سرور با موفقیت ایجاد شد.',
            'id' => $serverId,
        ], 201);
    }

    /**
     * ویرایش سرور
     */
    private function updateServer(): void
    {
        $id = $this->postInt('id');

        $code = $this->postString('code', true);
        $name = $this->postString('name', true);
        $host = $this->postString('host');
        $description = $this->postString('description');
        $isActive = $this->postStatus('is_active');
        $inboundSms = !empty($_POST['inbound_sms_enabled']) ? 1 : 0;

        $existing = fetch_one("
            SELECT *
            FROM " . self::SERVERS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$id]);

        if (!$existing) {
            json_response([
                'success' => false,
                'message' => 'سرور مورد نظر یافت نشد.',
            ], 404);
        }

        $duplicate = fetch_one("
            SELECT id
            FROM " . self::SERVERS_TABLE . "
            WHERE code = ?
              AND id <> ?
            LIMIT 1
        ", [
            $code,
            $id,
        ]);

        if ($duplicate) {
            json_response([
                'success' => false,
                'message' => 'کد سرور قبلاً برای سرور دیگری ثبت شده است.',
            ], 409);
        }

        $result = execute_query("
            UPDATE " . self::SERVERS_TABLE . "
            SET
                code = ?,
                name = ?,
                host = ?,
                description = ?,
                is_active = ?,
                inbound_sms_enabled = ?
            WHERE id = ?
            LIMIT 1
        ", [
            $code,
            $name,
            $host !== '' ? $host : null,
            $description !== '' ? $description : null,
            $isActive,
            $inboundSms,
            $id,
        ], true);

        if (empty($result['success'])) {
            throw new RuntimeException(
                'ویرایش سرور انجام نشد.'
            );
        }

        LogService::update(
            self::SERVERS_TABLE,
            $id,
            'ویرایش سرور VoIP',
            $existing,
            [
                'code' => $code,
                'name' => $name,
                'host' => $host,
                'description' => $description,
                'is_active' => $isActive,
            ]
        );

        json_response([
            'success' => true,
            'message' => 'سرور با موفقیت ویرایش شد.',
        ]);
    }

    /**
     * حذف سرور
     */
    private function deleteServer(): void
    {
        $id = $this->postInt('id');

        $server = fetch_one("
            SELECT *
            FROM " . self::SERVERS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$id]);

        if (!$server) {
            json_response([
                'success' => false,
                'message' => 'سرور مورد نظر یافت نشد.',
            ], 404);
        }

        $extensionCount = fetch_one("
            SELECT COUNT(*) AS total
            FROM " . self::EXTENSIONS_TABLE . "
            WHERE source_server_id = ?
        ", [$id]);

        if ((int)$extensionCount['total'] > 0) {
            json_response([
                'success' => false,
                'message' =>
                'این سرور دارای داخلی است و امکان حذف آن وجود ندارد.',
            ], 409);
        }

        $queueCount = fetch_one("
            SELECT COUNT(*) AS total
            FROM " . self::QUEUES_TABLE . "
            WHERE source_server_id = ?
        ", [$id]);

        if ((int)$queueCount['total'] > 0) {
            json_response([
                'success' => false,
                'message' =>
                'این سرور دارای صف است و امکان حذف آن وجود ندارد.',
            ], 409);
        }

        $result = execute_query("
            DELETE FROM " . self::SERVERS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$id], true);

        if (empty($result['success'])) {
            throw new RuntimeException(
                'حذف سرور انجام نشد.'
            );
        }

        LogService::delete(
            self::SERVERS_TABLE,
            $id,
            'حذف سرور VoIP',
            $server
        );

        json_response([
            'success' => true,
            'message' => 'سرور با موفقیت حذف شد.',
        ]);
    }

    // -------------------------------------------------------------------------
    // Extensions
    // -------------------------------------------------------------------------

    /**
     * ایجاد داخلی
     */
    private function createExtension(): void
    {
        $sourceServerId = $this->postInt('source_server_id');
        $branchId = $this->postInt('branch_id');
        $extension = $this->postString('extension', true);
        $userId = $this->postInt('user_id', false);
        $extensionType = $this->postExtensionType();
        $isActive = $this->postStatus('is_active');

        $this->assertAccessibleBranch($branchId);

        $server = fetch_one("
            SELECT *
            FROM " . self::SERVERS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$sourceServerId]);

        if (!$server) {
            json_response([
                'success' => false,
                'message' => 'سرور مورد نظر یافت نشد.',
            ], 404);
        }

        if ((int)$server['is_active'] !== 1) {
            json_response([
                'success' => false,
                'message' => 'سرور انتخاب شده غیرفعال است.',
            ], 409);
        }

        $this->validateUserForBranch(
            $userId,
            $branchId
        );

        $duplicate = fetch_one("
            SELECT id
            FROM " . self::EXTENSIONS_TABLE . "
            WHERE source_server_id = ?
              AND extension = ?
            LIMIT 1
        ", [
            $sourceServerId,
            $extension,
        ]);

        if ($duplicate) {
            json_response([
                'success' => false,
                'message' =>
                'این شماره داخلی قبلاً برای این سرور ثبت شده است.',
            ], 409);
        }

        $result = execute_query("
            INSERT INTO " . self::EXTENSIONS_TABLE . "
                (
                    source_server_id,
                    branch_id,
                    extension,
                    user_id,
                    extension_type,
                    is_active
                )
            VALUES (?, ?, ?, ?, ?, ?)
        ", [
            $sourceServerId,
            $branchId,
            $extension,
            $userId > 0 ? $userId : null,
            $extensionType,
            $isActive,
        ], true);

        if (empty($result['success'])) {
            throw new RuntimeException(
                'ایجاد داخلی انجام نشد.'
            );
        }

        $extensionId = (int)$result['last_id'];

        LogService::create(
            self::EXTENSIONS_TABLE,
            $extensionId,
            'ایجاد داخلی VoIP',
            [
                'source_server_id' => $sourceServerId,
                'branch_id' => $branchId,
                'extension' => $extension,
                'user_id' => $userId > 0 ? $userId : null,
                'extension_type' => $extensionType,
                'is_active' => $isActive,
            ]
        );

        json_response([
            'success' => true,
            'message' => 'داخلی با موفقیت ایجاد شد.',
            'id' => $extensionId,
        ], 201);
    }

    /**
     * ویرایش داخلی
     */
    private function updateExtension(): void
    {
        $id = $this->postInt('id');

        $sourceServerId = $this->postInt('source_server_id');
        $branchId = $this->postInt('branch_id');
        $extension = $this->postString('extension', true);
        $userId = $this->postInt('user_id', false);
        $extensionType = $this->postExtensionType();
        $isActive = $this->postStatus('is_active');

        $existing = fetch_one("
            SELECT *
            FROM " . self::EXTENSIONS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$id]);

        if (!$existing) {
            json_response([
                'success' => false,
                'message' => 'داخلی مورد نظر یافت نشد.',
            ], 404);
        }

        // دسترسی به شعبه قبلی
        $this->assertAccessibleBranch(
            (int)$existing['branch_id']
        );

        // دسترسی به شعبه جدید
        $this->assertAccessibleBranch($branchId);

        $server = fetch_one("
            SELECT *
            FROM " . self::SERVERS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$sourceServerId]);

        if (!$server) {
            json_response([
                'success' => false,
                'message' => 'سرور مورد نظر یافت نشد.',
            ], 404);
        }

        if ((int)$server['is_active'] !== 1) {
            json_response([
                'success' => false,
                'message' => 'سرور انتخاب شده غیرفعال است.',
            ], 409);
        }

        $this->validateUserForBranch(
            $userId,
            $branchId
        );

        /*
         * اگر داخلی در یک صف استفاده شده باشد،
         * تغییر سرور یا شعبه آن مجاز نیست.
         */
        $queueAssignment = fetch_one("
            SELECT
                pqe.id,
                pqe.queue_id
            FROM " . self::QUEUE_EXTENSIONS_TABLE . " pqe
            WHERE pqe.extension_id = ?
            LIMIT 1
        ", [$id]);

        if ($queueAssignment) {
            if (
                (int)$existing['source_server_id'] !==
                $sourceServerId
                ||
                (int)$existing['branch_id'] !==
                $branchId
            ) {
                json_response([
                    'success' => false,
                    'message' =>
                    'این داخلی به صف تخصیص داده شده است و امکان تغییر سرور یا شعبه آن وجود ندارد.',
                ], 409);
            }
        }

        $duplicate = fetch_one("
            SELECT id
            FROM " . self::EXTENSIONS_TABLE . "
            WHERE source_server_id = ?
              AND extension = ?
              AND id <> ?
            LIMIT 1
        ", [
            $sourceServerId,
            $extension,
            $id,
        ]);

        if ($duplicate) {
            json_response([
                'success' => false,
                'message' =>
                'این شماره داخلی قبلاً برای این سرور ثبت شده است.',
            ], 409);
        }

        $result = execute_query("
            UPDATE " . self::EXTENSIONS_TABLE . "
            SET
                source_server_id = ?,
                branch_id = ?,
                extension = ?,
                user_id = ?,
                extension_type = ?,
                is_active = ?
            WHERE id = ?
            LIMIT 1
        ", [
            $sourceServerId,
            $branchId,
            $extension,
            $userId > 0 ? $userId : null,
            $extensionType,
            $isActive,
            $id,
        ], true);

        if (empty($result['success'])) {
            throw new RuntimeException(
                'ویرایش داخلی انجام نشد.'
            );
        }

        LogService::update(
            self::EXTENSIONS_TABLE,
            $id,
            'ویرایش داخلی VoIP',
            $existing,
            [
                'source_server_id' => $sourceServerId,
                'branch_id' => $branchId,
                'extension' => $extension,
                'user_id' => $userId > 0 ? $userId : null,
                'extension_type' => $extensionType,
                'is_active' => $isActive,
            ]
        );

        json_response([
            'success' => true,
            'message' => 'داخلی با موفقیت ویرایش شد.',
        ]);
    }

    /**
     * حذف داخلی
     */
    private function deleteExtension(): void
    {
        $id = $this->postInt('id');

        $extension = fetch_one("
            SELECT *
            FROM " . self::EXTENSIONS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$id]);

        if (!$extension) {
            json_response([
                'success' => false,
                'message' => 'داخلی مورد نظر یافت نشد.',
            ], 404);
        }

        // مهم: جلوگیری از حذف داخلی شعبه‌ای که کاربر به آن دسترسی ندارد
        $this->assertAccessibleBranch(
            (int)$extension['branch_id']
        );

        $assignment = fetch_one("
            SELECT
                pqe.id,
                pq.queue_number,
                pq.queue_name
            FROM " . self::QUEUE_EXTENSIONS_TABLE . " pqe
            INNER JOIN " . self::QUEUES_TABLE . " pq
                ON pq.id = pqe.queue_id
            WHERE pqe.extension_id = ?
            LIMIT 1
        ", [$id]);

        if ($assignment) {
            json_response([
                'success' => false,
                'message' =>
                'این داخلی به صف تخصیص داده شده است و ابتدا باید تخصیص آن حذف شود.',
            ], 409);
        }

        $result = execute_query("
            DELETE FROM " . self::EXTENSIONS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$id], true);

        if (empty($result['success'])) {
            throw new RuntimeException(
                'حذف داخلی انجام نشد.'
            );
        }

        LogService::delete(
            self::EXTENSIONS_TABLE,
            $id,
            'حذف داخلی VoIP',
            $extension
        );

        json_response([
            'success' => true,
            'message' => 'داخلی با موفقیت حذف شد.',
        ]);
    }

    // -------------------------------------------------------------------------
    // Queues
    // -------------------------------------------------------------------------

    /**
     * ایجاد صف
     */
    private function createQueue(): void
    {
        $sourceServerId = $this->postInt('source_server_id');
        $branchId = $this->postInt('branch_id');
        $queueNumber = $this->postString('queue_number', true);
        $queueName = $this->postString('queue_name');
        $queueType = $this->postQueueType();
        $isActive = $this->postStatus('is_active');

        $this->assertAccessibleBranch($branchId);

        $server = fetch_one("
            SELECT *
            FROM " . self::SERVERS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$sourceServerId]);

        if (!$server) {
            json_response([
                'success' => false,
                'message' => 'سرور مورد نظر یافت نشد.',
            ], 404);
        }

        if ((int)$server['is_active'] !== 1) {
            json_response([
                'success' => false,
                'message' => 'سرور انتخاب شده غیرفعال است.',
            ], 409);
        }

        $duplicate = fetch_one("
            SELECT id
            FROM " . self::QUEUES_TABLE . "
            WHERE source_server_id = ?
              AND queue_number = ?
            LIMIT 1
        ", [
            $sourceServerId,
            $queueNumber,
        ]);

        if ($duplicate) {
            json_response([
                'success' => false,
                'message' =>
                'این شماره صف قبلاً برای این سرور ثبت شده است.',
            ], 409);
        }

        $result = execute_query("
            INSERT INTO " . self::QUEUES_TABLE . "
                (
                    source_server_id,
                    branch_id,
                    queue_number,
                    queue_name,
                    queue_type,
                    is_active
                )
            VALUES (?, ?, ?, ?, ?, ?)
        ", [
            $sourceServerId,
            $branchId,
            $queueNumber,
            $queueName !== '' ? $queueName : null,
            $queueType,
            $isActive,
        ], true);

        if (empty($result['success'])) {
            throw new RuntimeException(
                'ایجاد صف انجام نشد.'
            );
        }

        $queueId = (int)$result['last_id'];

        LogService::create(
            self::QUEUES_TABLE,
            $queueId,
            'ایجاد صف VoIP',
            [
                'source_server_id' => $sourceServerId,
                'branch_id' => $branchId,
                'queue_number' => $queueNumber,
                'queue_name' => $queueName,
                'queue_type' => $queueType,
                'is_active' => $isActive,
            ]
        );

        json_response([
            'success' => true,
            'message' => 'صف با موفقیت ایجاد شد.',
            'id' => $queueId,
        ], 201);
    }

    /**
     * ویرایش صف
     */
    private function updateQueue(): void
    {
        $id = $this->postInt('id');

        $sourceServerId = $this->postInt('source_server_id');
        $branchId = $this->postInt('branch_id');
        $queueNumber = $this->postString('queue_number', true);
        $queueName = $this->postString('queue_name');
        $queueType = $this->postQueueType();
        $isActive = $this->postStatus('is_active');

        $existing = fetch_one("
            SELECT *
            FROM " . self::QUEUES_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$id]);

        if (!$existing) {
            json_response([
                'success' => false,
                'message' => 'صف مورد نظر یافت نشد.',
            ], 404);
        }

        // شعبه قبلی
        $this->assertAccessibleBranch(
            (int)$existing['branch_id']
        );

        // شعبه جدید
        $this->assertAccessibleBranch($branchId);

        $server = fetch_one("
            SELECT *
            FROM " . self::SERVERS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$sourceServerId]);

        if (!$server) {
            json_response([
                'success' => false,
                'message' => 'سرور مورد نظر یافت نشد.',
            ], 404);
        }

        if ((int)$server['is_active'] !== 1) {
            json_response([
                'success' => false,
                'message' => 'سرور انتخاب شده غیرفعال است.',
            ], 409);
        }

        /*
         * اگر صف دارای داخلی باشد،
         * تغییر سرور یا شعبه باعث شکستن ارتباط‌ها می‌شود.
         */
        $assignment = fetch_one("
            SELECT id
            FROM " . self::QUEUE_EXTENSIONS_TABLE . "
            WHERE queue_id = ?
            LIMIT 1
        ", [$id]);

        if ($assignment) {
            if (
                (int)$existing['source_server_id'] !==
                $sourceServerId
                ||
                (int)$existing['branch_id'] !==
                $branchId
            ) {
                json_response([
                    'success' => false,
                    'message' =>
                    'این صف دارای داخلی است و امکان تغییر سرور یا شعبه آن وجود ندارد.',
                ], 409);
            }
        }

        $duplicate = fetch_one("
            SELECT id
            FROM " . self::QUEUES_TABLE . "
            WHERE source_server_id = ?
              AND queue_number = ?
              AND id <> ?
            LIMIT 1
        ", [
            $sourceServerId,
            $queueNumber,
            $id,
        ]);

        if ($duplicate) {
            json_response([
                'success' => false,
                'message' =>
                'این شماره صف قبلاً برای این سرور ثبت شده است.',
            ], 409);
        }

        $result = execute_query("
            UPDATE " . self::QUEUES_TABLE . "
            SET
                source_server_id = ?,
                branch_id = ?,
                queue_number = ?,
                queue_name = ?,
                queue_type = ?,
                is_active = ?
            WHERE id = ?
            LIMIT 1
        ", [
            $sourceServerId,
            $branchId,
            $queueNumber,
            $queueName !== '' ? $queueName : null,
            $queueType,
            $isActive,
            $id,
        ], true);

        if (empty($result['success'])) {
            throw new RuntimeException(
                'ویرایش صف انجام نشد.'
            );
        }

        LogService::update(
            self::QUEUES_TABLE,
            $id,
            'ویرایش صف VoIP',
            $existing,
            [
                'source_server_id' => $sourceServerId,
                'branch_id' => $branchId,
                'queue_number' => $queueNumber,
                'queue_name' => $queueName,
                'queue_type' => $queueType,
                'is_active' => $isActive,
            ]
        );

        json_response([
            'success' => true,
            'message' => 'صف با موفقیت ویرایش شد.',
        ]);
    }

    /**
     * حذف صف
     */
    private function deleteQueue(): void
    {
        $id = $this->postInt('id');

        $queue = fetch_one("
            SELECT *
            FROM " . self::QUEUES_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$id]);

        if (!$queue) {
            json_response([
                'success' => false,
                'message' => 'صف مورد نظر یافت نشد.',
            ], 404);
        }

        // مهم: جلوگیری از حذف صف شعبه‌ای که کاربر به آن دسترسی ندارد
        $this->assertAccessibleBranch(
            (int)$queue['branch_id']
        );

        $assignment = fetch_one("
            SELECT id
            FROM " . self::QUEUE_EXTENSIONS_TABLE . "
            WHERE queue_id = ?
            LIMIT 1
        ", [$id]);

        if ($assignment) {
            json_response([
                'success' => false,
                'message' =>
                'این صف دارای داخلی تخصیص داده شده است و ابتدا باید تخصیص‌ها حذف شوند.',
            ], 409);
        }

        $result = execute_query("
            DELETE FROM " . self::QUEUES_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$id], true);

        if (empty($result['success'])) {
            throw new RuntimeException(
                'حذف صف انجام نشد.'
            );
        }

        LogService::delete(
            self::QUEUES_TABLE,
            $id,
            'حذف صف VoIP',
            $queue
        );

        json_response([
            'success' => true,
            'message' => 'صف با موفقیت حذف شد.',
        ]);
    }

    // -------------------------------------------------------------------------
    // Queue / Extension Assignment
    // -------------------------------------------------------------------------

    /**
     * دریافت داخلی‌های قابل تخصیص به یک صف
     */
    private function getExtensionsForQueue(): void
    {
        $queueId = $this->postInt('queue_id');

        $queue = fetch_one("
            SELECT *
            FROM " . self::QUEUES_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$queueId]);

        if (!$queue) {
            json_response([
                'success' => false,
                'message' => 'صف مورد نظر یافت نشد.',
            ], 404);
        }

        $this->assertAccessibleBranch(
            (int)$queue['branch_id']
        );

        if ((int)$queue['is_active'] !== 1) {
            json_response([
                'success' => false,
                'message' => 'صف انتخاب شده غیرفعال است.',
            ], 409);
        }

        $extensions = fetch_all("
            SELECT
                pe.id,
                pe.extension,
                pe.user_id,
                pe.extension_type,
                pe.is_active
            FROM " . self::EXTENSIONS_TABLE . " pe
            WHERE pe.source_server_id = ?
              AND pe.branch_id = ?
              AND pe.is_active = 1
              AND NOT EXISTS (
                    SELECT 1
                    FROM " . self::QUEUE_EXTENSIONS_TABLE . " pqe
                    WHERE pqe.queue_id = ?
                      AND pqe.extension_id = pe.id
              )
            ORDER BY pe.extension ASC
        ", [
            (int)$queue['source_server_id'],
            (int)$queue['branch_id'],
            $queueId,
        ]);

        json_response([
            'success' => true,
            'data' => $extensions,
        ]);
    }

    /**
     * دریافت داخلی‌های یک سرور و شعبه
     */
    private function getExtensionsForServer(): void
    {
        $sourceServerId = $this->postInt('source_server_id');
        $branchId = $this->postInt('branch_id');

        $this->assertAccessibleBranch($branchId);

        $server = fetch_one("
            SELECT id, is_active
            FROM " . self::SERVERS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$sourceServerId]);

        if (!$server) {
            json_response([
                'success' => false,
                'message' => 'سرور مورد نظر یافت نشد.',
            ], 404);
        }

        if ((int)$server['is_active'] !== 1) {
            json_response([
                'success' => false,
                'message' => 'سرور انتخاب شده غیرفعال است.',
            ], 409);
        }

        $extensions = fetch_all("
            SELECT
                pe.id,
                pe.extension,
                pe.user_id,
                pe.extension_type,
                pe.is_active
            FROM " . self::EXTENSIONS_TABLE . " pe
            WHERE pe.source_server_id = ?
              AND pe.branch_id = ?
            ORDER BY pe.extension ASC
        ", [
            $sourceServerId,
            $branchId,
        ]);

        json_response([
            'success' => true,
            'data' => $extensions,
        ]);
    }

    /**
     * ایجاد تخصیص داخلی به صف
     */
    private function createQueueExtension(): void
    {
        $queueId = $this->postInt('queue_id');
        $extensionId = $this->postInt('extension_id');
        $priority = $this->postInt('priority', false);
        $isActive = $this->postStatus('is_active');

        $queue = fetch_one("
            SELECT *
            FROM " . self::QUEUES_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$queueId]);

        if (!$queue) {
            json_response([
                'success' => false,
                'message' => 'صف مورد نظر یافت نشد.',
            ], 404);
        }

        $this->assertAccessibleBranch(
            (int)$queue['branch_id']
        );

        if ((int)$queue['is_active'] !== 1) {
            json_response([
                'success' => false,
                'message' => 'صف انتخاب شده غیرفعال است.',
            ], 409);
        }

        $extension = fetch_one("
            SELECT *
            FROM " . self::EXTENSIONS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$extensionId]);

        if (!$extension) {
            json_response([
                'success' => false,
                'message' => 'داخلی مورد نظر یافت نشد.',
            ], 404);
        }

        $this->assertAccessibleBranch(
            (int)$extension['branch_id']
        );

        if ((int)$extension['is_active'] !== 1) {
            json_response([
                'success' => false,
                'message' => 'داخلی انتخاب شده غیرفعال است.',
            ], 409);
        }

        if (
            (int)$extension['source_server_id'] !==
            (int)$queue['source_server_id']
        ) {
            json_response([
                'success' => false,
                'message' =>
                'داخلی و صف باید متعلق به یک سرور باشند.',
            ], 409);
        }

        if (
            (int)$extension['branch_id'] !==
            (int)$queue['branch_id']
        ) {
            json_response([
                'success' => false,
                'message' =>
                'داخلی و صف باید متعلق به یک شعبه باشند.',
            ], 409);
        }

        $duplicate = fetch_one("
            SELECT id
            FROM " . self::QUEUE_EXTENSIONS_TABLE . "
            WHERE queue_id = ?
              AND extension_id = ?
            LIMIT 1
        ", [
            $queueId,
            $extensionId,
        ]);

        if ($duplicate) {
            json_response([
                'success' => false,
                'message' =>
                'این داخلی قبلاً به این صف تخصیص داده شده است.',
            ], 409);
        }

        $result = execute_query("
            INSERT INTO " . self::QUEUE_EXTENSIONS_TABLE . "
                (
                    queue_id,
                    extension_id,
                    priority,
                    is_active
                )
            VALUES (?, ?, ?, ?)
        ", [
            $queueId,
            $extensionId,
            $priority,
            $isActive,
        ], true);

        if (empty($result['success'])) {
            throw new RuntimeException(
                'تخصیص داخلی به صف انجام نشد.'
            );
        }

        $assignmentId = (int)$result['last_id'];

        LogService::create(
            self::QUEUE_EXTENSIONS_TABLE,
            $assignmentId,
            'تخصیص داخلی به صف',
            [
                'queue_id' => $queueId,
                'extension_id' => $extensionId,
                'priority' => $priority,
                'is_active' => $isActive,
            ]
        );

        json_response([
            'success' => true,
            'message' => 'داخلی با موفقیت به صف تخصیص داده شد.',
            'id' => $assignmentId,
        ], 201);
    }

    /**
     * ویرایش تخصیص داخلی به صف
     */
    private function updateQueueExtension(): void
    {
        $id = $this->postInt('id');

        $queueId = $this->postInt('queue_id');
        $extensionId = $this->postInt('extension_id');
        $priority = $this->postInt('priority', false);
        $isActive = $this->postStatus('is_active');

        $existing = fetch_one("
            SELECT *
            FROM " . self::QUEUE_EXTENSIONS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$id]);

        if (!$existing) {
            json_response([
                'success' => false,
                'message' => 'تخصیص مورد نظر یافت نشد.',
            ], 404);
        }

        /*
         * ابتدا دسترسی به ارتباط قبلی را بررسی می‌کنیم.
         * این موضوع جلوی دستکاری یک رکورد متعلق به شعبه دیگر
         * از طریق ارسال queue_id جدید را می‌گیرد.
         */
        $oldQueue = fetch_one("
            SELECT *
            FROM " . self::QUEUES_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [
            (int)$existing['queue_id'],
        ]);

        if (!$oldQueue) {
            json_response([
                'success' => false,
                'message' => 'صف قبلی این تخصیص یافت نشد.',
            ], 404);
        }

        $this->assertAccessibleBranch(
            (int)$oldQueue['branch_id']
        );

        $queue = fetch_one("
            SELECT *
            FROM " . self::QUEUES_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$queueId]);

        if (!$queue) {
            json_response([
                'success' => false,
                'message' => 'صف جدید مورد نظر یافت نشد.',
            ], 404);
        }

        $this->assertAccessibleBranch(
            (int)$queue['branch_id']
        );

        if ((int)$queue['is_active'] !== 1) {
            json_response([
                'success' => false,
                'message' => 'صف انتخاب شده غیرفعال است.',
            ], 409);
        }

        $extension = fetch_one("
            SELECT *
            FROM " . self::EXTENSIONS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$extensionId]);

        if (!$extension) {
            json_response([
                'success' => false,
                'message' => 'داخلی مورد نظر یافت نشد.',
            ], 404);
        }

        $this->assertAccessibleBranch(
            (int)$extension['branch_id']
        );

        if ((int)$extension['is_active'] !== 1) {
            json_response([
                'success' => false,
                'message' => 'داخلی انتخاب شده غیرفعال است.',
            ], 409);
        }

        if (
            (int)$extension['source_server_id'] !==
            (int)$queue['source_server_id']
        ) {
            json_response([
                'success' => false,
                'message' =>
                'داخلی و صف باید متعلق به یک سرور باشند.',
            ], 409);
        }

        if (
            (int)$extension['branch_id'] !==
            (int)$queue['branch_id']
        ) {
            json_response([
                'success' => false,
                'message' =>
                'داخلی و صف باید متعلق به یک شعبه باشند.',
            ], 409);
        }

        $duplicate = fetch_one("
            SELECT id
            FROM " . self::QUEUE_EXTENSIONS_TABLE . "
            WHERE queue_id = ?
              AND extension_id = ?
              AND id <> ?
            LIMIT 1
        ", [
            $queueId,
            $extensionId,
            $id,
        ]);

        if ($duplicate) {
            json_response([
                'success' => false,
                'message' =>
                'این داخلی قبلاً به این صف تخصیص داده شده است.',
            ], 409);
        }

        $result = execute_query("
            UPDATE " . self::QUEUE_EXTENSIONS_TABLE . "
            SET
                queue_id = ?,
                extension_id = ?,
                priority = ?,
                is_active = ?
            WHERE id = ?
            LIMIT 1
        ", [
            $queueId,
            $extensionId,
            $priority,
            $isActive,
            $id,
        ], true);

        if (empty($result['success'])) {
            throw new RuntimeException(
                'ویرایش تخصیص داخلی انجام نشد.'
            );
        }

        LogService::update(
            self::QUEUE_EXTENSIONS_TABLE,
            $id,
            'ویرایش تخصیص داخلی به صف',
            $existing,
            [
                'queue_id' => $queueId,
                'extension_id' => $extensionId,
                'priority' => $priority,
                'is_active' => $isActive,
            ]
        );

        json_response([
            'success' => true,
            'message' => 'تخصیص داخلی با موفقیت ویرایش شد.',
        ]);
    }

    /**
     * حذف تخصیص داخلی از صف
     */
    private function deleteQueueExtension(): void
    {
        $id = $this->postInt('id');

        $assignment = fetch_one("
            SELECT
                pqe.*,
                pq.branch_id,
                pq.queue_number,
                pq.queue_name
            FROM " . self::QUEUE_EXTENSIONS_TABLE . " pqe
            INNER JOIN " . self::QUEUES_TABLE . " pq
                ON pq.id = pqe.queue_id
            WHERE pqe.id = ?
            LIMIT 1
        ", [$id]);

        if (!$assignment) {
            json_response([
                'success' => false,
                'message' => 'تخصیص مورد نظر یافت نشد.',
            ], 404);
        }

        $this->assertAccessibleBranch(
            (int)$assignment['branch_id']
        );

        $result = execute_query("
            DELETE FROM " . self::QUEUE_EXTENSIONS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$id], true);

        if (empty($result['success'])) {
            throw new RuntimeException(
                'حذف تخصیص داخلی انجام نشد.'
            );
        }

        LogService::delete(
            self::QUEUE_EXTENSIONS_TABLE,
            $id,
            'حذف تخصیص داخلی از صف',
            $assignment
        );

        json_response([
            'success' => true,
            'message' => 'تخصیص داخلی با موفقیت حذف شد.',
        ]);
    }

    // -------------------------------------------------------------------------
    // Data loaders
    // -------------------------------------------------------------------------

    /**
     * لیست داخلی‌ها برای index
     */
    private function getExtensions(): array
    {
        $user = current_user();

        $sql = "
            SELECT
                pe.*,
                ss.code AS server_code,
                ss.name AS server_name,
                b.branch_name AS branch_name,
                u.full_name AS user_name
            FROM " . self::EXTENSIONS_TABLE . " pe
            INNER JOIN " . self::SERVERS_TABLE . " ss
                ON ss.id = pe.source_server_id
            INNER JOIN " . self::BRANCHES_TABLE . " b
                ON b.id = pe.branch_id
            LEFT JOIN " . self::USERS_TABLE . " u
                ON u.id = pe.user_id
        ";

        $params = [];

        if (!$this->isSuperAdmin()) {
            $sql .= "
                INNER JOIN " . self::USER_BRANCHES_TABLE . " ub
                    ON ub.branch_id = pe.branch_id
                   AND ub.user_id = ?
            ";

            $params[] = (int)($_SESSION['user_id'] ?? 0);
        }

        $sql .= "
            ORDER BY
                b.branch_name ASC,
                ss.name ASC,
                pe.extension ASC
        ";

        return fetch_all($sql, $params);
    }

    /**
     * لیست صف‌ها برای index
     */
    private function getQueues(): array
    {
        $sql = "
            SELECT
                pq.*,
                ss.code AS server_code,
                ss.name AS server_name,
                b.branch_name AS branch_name
            FROM " . self::QUEUES_TABLE . " pq
            INNER JOIN " . self::SERVERS_TABLE . " ss
                ON ss.id = pq.source_server_id
            INNER JOIN " . self::BRANCHES_TABLE . " b
                ON b.id = pq.branch_id
        ";

        $params = [];

        if (!$this->isSuperAdmin()) {
            $sql .= "
                INNER JOIN " . self::USER_BRANCHES_TABLE . " ub
                    ON ub.branch_id = pq.branch_id
                   AND ub.user_id = ?
            ";

            $params[] = (int)($_SESSION['user_id'] ?? 0);
        }

        $sql .= "
            ORDER BY
                b.branch_name ASC,
                ss.name ASC,
                pq.queue_number ASC
        ";

        return fetch_all($sql, $params);
    }

    /**
     * لیست تخصیص‌های داخلی به صف
     */
    private function getQueueExtensions(): array
    {
        $sql = "
            SELECT
                pqe.*,

                pq.queue_number,
                pq.queue_name,
                pq.source_server_id,
                pq.branch_id,

                pe.extension,
                pe.extension_type,

                ss.name AS server_name,
                ss.code AS server_code,

                b.branch_name AS branch_name,

                u.full_name AS user_name

            FROM " . self::QUEUE_EXTENSIONS_TABLE . " pqe

            INNER JOIN " . self::QUEUES_TABLE . " pq
                ON pq.id = pqe.queue_id

            INNER JOIN " . self::EXTENSIONS_TABLE . " pe
                ON pe.id = pqe.extension_id

            INNER JOIN " . self::SERVERS_TABLE . " ss
                ON ss.id = pq.source_server_id

            INNER JOIN " . self::BRANCHES_TABLE . " b
                ON b.id = pq.branch_id

            LEFT JOIN " . self::USERS_TABLE . " u
                ON u.id = pe.user_id
        ";

        $params = [];

        if (!$this->isSuperAdmin()) {
            $sql .= "
                INNER JOIN " . self::USER_BRANCHES_TABLE . " ub
                    ON ub.branch_id = pq.branch_id
                   AND ub.user_id = ?
            ";

            $params[] = (int)($_SESSION['user_id'] ?? 0);
        }

        $sql .= "
            ORDER BY
                b.branch_name ASC,
                ss.name ASC,
                pq.queue_number ASC,
                pqe.priority ASC,
                pe.extension ASC
        ";

        return fetch_all($sql, $params);
    }

    // -------------------------------------------------------------------------
    // Access control
    // -------------------------------------------------------------------------

    /**
     * شعب قابل دسترسی کاربر
     */
    private function getAccessibleBranches(): array
    {
        if ($this->isSuperAdmin()) {
            return fetch_all("
                SELECT
                    id,
                    name
                FROM " . self::BRANCHES_TABLE . "
                ORDER BY name ASC
            ");
        }

        $userId = (int)($_SESSION['user_id'] ?? 0);

        return fetch_all("
            SELECT DISTINCT
                b.id,
                b.branch_name
            FROM " . self::BRANCHES_TABLE . " b
            INNER JOIN " . self::USER_BRANCHES_TABLE . " ub
                ON ub.branch_id = b.id
            WHERE ub.user_id = ?
            ORDER BY b.branch_name ASC
        ", [$userId]);
    }

    /**
     * کاربران قابل انتخاب
     */
    private function getAccessibleUsers(): array
    {
        if ($this->isSuperAdmin()) {
            return fetch_all("
                SELECT
                    id,
                    name
                FROM " . self::USERS_TABLE . "
                ORDER BY name ASC
            ");
        }

        $userId = (int)($_SESSION['user_id'] ?? 0);

        return fetch_all("
            SELECT DISTINCT
                u.id,
                u.full_name
            FROM " . self::USERS_TABLE . " u
            INNER JOIN " . self::USER_BRANCHES_TABLE . " ub
                ON ub.user_id = u.id
            WHERE ub.branch_id IN (
                SELECT ub2.branch_id
                FROM " . self::USER_BRANCHES_TABLE . " ub2
                WHERE ub2.user_id = ?
            )
            ORDER BY u.full_name ASC
        ", [$userId]);
    }

    /**
     * بررسی دسترسی کاربر به شعبه
     */
    private function assertAccessibleBranch(int $branchId): void
    {
        if ($branchId <= 0) {
            json_response([
                'success' => false,
                'message' => 'شعبه نامعتبر است.',
            ], 422);
        }

        if ($this->isSuperAdmin()) {
            return;
        }

        $userId = (int)($_SESSION['user_id'] ?? 0);

        $access = fetch_one("
            SELECT 1
            FROM " . self::USER_BRANCHES_TABLE . "
            WHERE user_id = ?
              AND branch_id = ?
            LIMIT 1
        ", [
            $userId,
            $branchId,
        ]);

        if (!$access) {
            json_response([
                'success' => false,
                'message' =>
                'شما به این شعبه دسترسی ندارید.',
            ], 403);
        }
    }

    /**
     * بررسی کاربر انتخاب‌شده برای شعبه
     *
     * user_id = null نیز مجاز است.
     */
    private function validateUserForBranch(
        int $userId,
        int $branchId
    ): void {
        if ($userId <= 0) {
            return;
        }

        $user = fetch_one("
            SELECT u.id
            FROM " . self::USERS_TABLE . " u
            INNER JOIN " . self::USER_BRANCHES_TABLE . " ub
                ON ub.user_id = u.id
            WHERE u.id = ?
              AND ub.branch_id = ?
            LIMIT 1
        ", [
            $userId,
            $branchId,
        ]);

        if (!$user) {
            json_response([
                'success' => false,
                'message' =>
                'کاربر انتخاب‌شده به شعبه انتخابی متصل نیست.',
            ], 422);
        }
    }

    /**
     * SuperAdmin
     */
    private function isSuperAdmin(): bool
    {
        $user = current_user();

        if (!is_array($user)) {
            return false;
        }

        if (
            isset($user['role']) &&
            $user['role'] === 'SuperAdmin'
        ) {
            return true;
        }

        if (
            isset($user['role_name']) &&
            $user['role_name'] === 'SuperAdmin'
        ) {
            return true;
        }

        return false;
    }

    // -------------------------------------------------------------------------
    // Validation / Request helpers
    // -------------------------------------------------------------------------

    /**
     * نوع داخلی
     *
     * DB:
     * SALES
     * CallCenter
     * OTHER
     */
    private function postExtensionType(): string
    {
        $value = strtoupper(
            $this->postString('extension_type', true)
        );

        switch ($value) {
            case 'SALES':
                return 'SALES';

            case 'CALLCENTER':
            case 'CALL_CENTER':
                return 'CallCenter';

            case 'OTHER':
                return 'OTHER';

            default:
                json_response([
                    'success' => false,
                    'message' =>
                    'نوع داخلی نامعتبر است.',
                ], 422);
        }

        return 'OTHER';
    }

    /**
     * نوع صف
     *
     * DB:
     * SALES
     * CallCenter
     * OTHER
     */
    private function postQueueType(): string
    {
        $value = strtoupper(
            $this->postString('queue_type', true)
        );

        switch ($value) {
            case 'SALES':
                return 'SALES';

            case 'CALLCENTER':
            case 'CALL_CENTER':
                return 'CallCenter';

            case 'OTHER':
                return 'OTHER';

            default:
                json_response([
                    'success' => false,
                    'message' =>
                    'نوع صف نامعتبر است.',
                ], 422);
        }

        return 'OTHER';
    }

    /**
     * وضعیت فعال / غیرفعال
     */
    private function postStatus(
        string $key = 'is_active'
    ): int {
        if (!isset($_POST[$key])) {
            return 1;
        }

        $value = $_POST[$key];

        if (
            $value === '1' ||
            $value === 1 ||
            $value === true ||
            $value === 'true'
        ) {
            return 1;
        }

        if (
            $value === '0' ||
            $value === 0 ||
            $value === false ||
            $value === 'false'
        ) {
            return 0;
        }

        json_response([
            'success' => false,
            'message' =>
            'مقدار وضعیت نامعتبر است.',
        ], 422);

        return 0;
    }

    /**
     * بررسی POST
     */
    private function ensurePostRequest(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            json_response([
                'success' => false,
                'message' => 'Method Not Allowed.',
            ], 405);
        }
    }

    /**
     * دریافت integer از POST
     *
     * required = true:
     * مقدار باید وجود داشته باشد و بزرگ‌تر از صفر باشد.
     *
     * required = false:
     * مقدار خالی => 0
     */
    private function postInt(
        string $key,
        bool $required = true
    ): int {
        $value = $_POST[$key] ?? null;

        if (
            $value === null ||
            $value === ''
        ) {
            if ($required) {
                json_response([
                    'success' => false,
                    'message' =>
                    "پارامتر {$key} الزامی است.",
                ], 422);
            }

            return 0;
        }

        if (
            is_array($value) ||
            !is_numeric($value)
        ) {
            json_response([
                'success' => false,
                'message' =>
                "مقدار {$key} نامعتبر است.",
            ], 422);
        }

        $intValue = (int)$value;

        if ($required && $intValue <= 0) {
            json_response([
                'success' => false,
                'message' =>
                "مقدار {$key} نامعتبر است.",
            ], 422);
        }

        return $intValue;
    }

    /**
     * دریافت string از POST
     */
    private function postString(
        string $key,
        bool $required = false
    ): string {
        $value = $_POST[$key] ?? '';

        if (is_array($value)) {
            json_response([
                'success' => false,
                'message' =>
                "مقدار {$key} نامعتبر است.",
            ], 422);
        }

        $value = trim((string)$value);

        if ($required && $value === '') {
            json_response([
                'success' => false,
                'message' =>
                "فیلد {$key} الزامی است.",
            ], 422);
        }

        return $value;
    }

    /**
     * بررسی ورود کاربر برای AJAX
     */
    private function requireAjaxLogin(): void
    {
        if (
            empty($_SESSION['user_id']) ||
            !is_numeric($_SESSION['user_id'])
        ) {
            json_response([
                'success' => false,
                'message' =>
                'لطفاً ابتدا وارد حساب کاربری خود شوید.',
            ], 401);
        }
    }

    /**
     * بررسی permission
     */
    private function requireAjaxPermission(string $permission): void
    {
        abort_if_cannot($permission);
    }

    /**
     * بررسی CSRF
     */
    private function verifyAjaxCsrf(): void
    {
        $postToken = $_POST['_csrf_token'] ?? '';
        $sessionToken = $_SESSION['_csrf_token'] ?? '';

        if (
            empty($sessionToken) ||
            empty($postToken) ||
            !hash_equals(
                (string)$sessionToken,
                (string)$postToken
            )
        ) {
            json_response([
                'success' => false,
                'message' =>
                'نشست شما منقضی شده است. لطفاً صفحه را دوباره بارگذاری کنید.',
            ], 419);
        }
    }
}
