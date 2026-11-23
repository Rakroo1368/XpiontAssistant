<?php

declare(strict_types=1);

require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';

class SocialMediaController
{
    private const PLATFORMS_TABLE = 'social_platforms';
    private const LINKS_TABLE = 'social_links';
    private const ASSIGNMENTS_TABLE = 'branch_socials';
    private const BRANCHES_TABLE = 'branches';
    private const USER_BRANCHES_TABLE = 'user_branches';
    private const PERMISSION = 'ManageSocialMedia';

    public function index(): void
    {
        require_login();


        $user_info = current_user();
        abort_if_cannot(self::PERMISSION);

        // Fetch Platforms
        $platformsRows = fetch_all("SELECT * FROM " . self::PLATFORMS_TABLE . " ORDER BY id DESC");

        // Fetch Links with Platform info
        $linksRows = fetch_all("
            SELECT sl.*, sp.icon , sp.name_fa AS platform_name_fa , sp.name_en AS platform_name_en 
            FROM " . self::LINKS_TABLE . " sl
            INNER JOIN " . self::PLATFORMS_TABLE . " sp ON sp.id = sl.platform_id
            ORDER BY sl.id DESC
        ");

        // Fetch Branches
        $branches = $this->getAccessibleBranches();

        // Fetch Assignments (Branch + Links)
        $assignmentsRows = fetch_all("
            SELECT bs.*, b.branch_name, sl.link_value, sl.platform_id, sl.description,sp.icon ,sp.name_fa AS platform_name_fa
            FROM " . self::ASSIGNMENTS_TABLE . " bs
            INNER JOIN " . self::BRANCHES_TABLE . " b ON b.id = bs.branch_id
            INNER JOIN " . self::LINKS_TABLE . " sl ON sl.id = bs.social_link_id
            INNER JOIN " . self::PLATFORMS_TABLE . " sp ON sp.id = sl.platform_id
            ORDER BY b.branch_name ASC
        ");

        $NAV = 'مدیریت شبکه‌های اجتماعی';
        include BASE_PATH . '/app/views/users/social-platforms.php';
    }
    private const ACTIONS = [

        /*
    |--------------------------------------------------------------------------
    | Platforms
    |--------------------------------------------------------------------------
    */

        'get_platforms_for_branch' => [
            'method'     => 'getPlatformsForBranch',
            'permission' => self::PERMISSION, //'social.platform.view',
        ],

        'create_platform' => [
            'method'     => 'createPlatform',
            'permission' => self::PERMISSION, //'social.platform.create',
        ],

        'update_platform' => [
            'method'     => 'updatePlatform',
            'permission' => self::PERMISSION, //'social.platform.edit',
        ],

        'delete_platform' => [
            'method'     => 'deletePlatform',
            'permission' => self::PERMISSION, //'social.platform.delete',
        ],

        /*
    |--------------------------------------------------------------------------
    | Links
    |--------------------------------------------------------------------------
    */

        'get_links_by_platform' => [
            'method'     => 'getLinksByPlatform',
            'permission' => self::PERMISSION, //'social.link.view',
        ],

        'get_branches_without_platform_link' => [
            'method'     => 'getBranchesWithoutPlatformLink',
            'permission' => self::PERMISSION,
        ],

        'create_link' => [
            'method'     => 'createLink',
            'permission' => self::PERMISSION, //'social.link.create',
        ],

        'update_link' => [
            'method'     => 'updateLink',
            'permission' => self::PERMISSION, //'social.link.edit',
        ],

        'delete_link' => [
            'method'     => 'deleteLink',
            'permission' => self::PERMISSION, //'social.link.delete',
        ],

        /*
    |--------------------------------------------------------------------------
    | Branch Assignment
    |--------------------------------------------------------------------------
    */

        'assign_link_to_branch' => [
            'method'     => 'assignLinkToBranch',
            'permission' => self::PERMISSION, //'social.assignment.create',
        ],

        'update_branch_assignment' => [
            'method'     => 'updateBranchAssignment',
            'permission' => self::PERMISSION, //'social.assignment.edit',
        ],

        'delete_assign' => [
            'method'     => 'deleteAssign',
            'permission' => self::PERMISSION, //'social.assignment.delete',
        ],
    ];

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
                '[SocialMediaController] %s in %s:%d',
                $e->getMessage(),
                $e->getFile(),
                $e->getLine()
            ));

            json_response([
                'success' => false,
                'message' => 'خطایی در پردازش درخواست رخ داد.',
            ], 500);
        }
    }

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
            throw new RuntimeException("Undefined action method: {$method}");
        }

        $this->requireAjaxPermission($permission);

        $this->{$method}();
    }

    private function getPlatformsForBranch(): void
    {
        $branchId = $this->postInt('branch_id');
        $this->assertAccessibleBranch($branchId);

        $platforms = fetch_all("
            SELECT 
                id,
                name_fa,
                name_en,
                icon,
                is_active
            FROM " . self::PLATFORMS_TABLE . "
            WHERE is_active = 1
            ORDER BY name_fa ASC, id ASC
        ");

        json_response([
            'success' => true,
            'data' => $platforms,
        ]);
    }

    private function getLinksByPlatform(): void
    {
        $platformId = $this->postInt('platform_id');
        $platform = fetch_one("
            SELECT id, is_active FROM " . self::PLATFORMS_TABLE . "
            WHERE id = ? LIMIT 1
        ", [$platformId]);

        if (!$platform || (int)$platform['is_active'] !== 1) {
            json_response(['success' => false, 'message' => 'پلتفرم انتخاب شده نامعتبر یا غیرفعال است.'], 404);
        }

        $links = fetch_all("
            SELECT sl.id, sl.platform_id, sl.link_value, sl.is_active
            FROM " . self::LINKS_TABLE . " sl
            WHERE sl.platform_id = ? AND sl.is_active = 1
            ORDER BY sl.id DESC
        ", [$platformId]);

        json_response(['success' => true, 'data' => $links]);
    }

    private function getBranchesWithoutPlatformLink(): void
    {
        $platformId = $this->postInt('platform_id');
        $platform = fetch_one("
            SELECT id, is_active FROM " . self::PLATFORMS_TABLE . "
            WHERE id = ? LIMIT 1
        ", [$platformId]);

        if (!$platform || (int)$platform['is_active'] !== 1) {
            json_response(['success' => false, 'message' => 'پلتفرم انتخاب شده نامعتبر یا غیرفعال است.'], 404);
        }

        $accessibleBranches = $this->getAccessibleBranches();
        if (!$accessibleBranches) {
            json_response(['success' => true, 'data' => []]);
        }

        $branchIds = array_values(array_unique(array_map(
            static fn($branch) => (int)$branch['id'],
            $accessibleBranches
        )));
        $placeholders = implode(',', array_fill(0, count($branchIds), '?'));

        $branches = fetch_all("
            SELECT b.id, b.branch_name
            FROM " . self::BRANCHES_TABLE . " b
            WHERE b.id IN ($placeholders)
              AND NOT EXISTS (
                    SELECT 1
                    FROM " . self::ASSIGNMENTS_TABLE . " bs
                    INNER JOIN " . self::LINKS_TABLE . " sl ON sl.id = bs.social_link_id
                    WHERE bs.branch_id = b.id AND sl.platform_id = ?
              )
            ORDER BY b.branch_name ASC
        ", array_merge($branchIds, [$platformId]));

        json_response(['success' => true, 'data' => $branches]);
    }

    private function createPlatform(): void
    {
        $nameFa = $this->postString('name_fa', true);
        $nameEn = $this->postString('name_en');
        $icon = $this->postString('icon');
        $isActive = $this->postStatus('is_active');

        $duplicate = fetch_one("
            SELECT id
            FROM " . self::PLATFORMS_TABLE . "
            WHERE name_fa = ?
               OR (? <> '' AND name_en = ?)
            LIMIT 1
        ", [$nameFa, $nameEn, $nameEn]);

        if ($duplicate) {
            json_response([
                'success' => false,
                'message' => 'این پلتفرم قبلاً ثبت شده است.',
            ], 409);
        }

        $result = execute_query("
            INSERT INTO " . self::PLATFORMS_TABLE . " 
                (name_fa, name_en, icon, is_active)
            VALUES (?, ?, ?, ?)
        ", [$nameFa, $nameEn, $icon, $isActive], true);

        if (empty($result['success'])) {
            throw new RuntimeException('ثبت پلتفرم انجام نشد.');
        }

        LogService::create(
            'social_platforms',
            (int)$result['last_id'],
            'ایجاد پلتفرم شبکه اجتماعی',
            [
                'name_fa'   => $nameFa,
                'name_en'   => $nameEn,
                'icon'      => $icon,
                'is_active' => $isActive
            ]
        );

        json_response([
            'success' => true,
            'message' => 'پلتفرم با موفقیت ایجاد شد.',
            'data' => [
                'id' => (int)($result['last_id'] ?? 0),
            ],
        ], 201);
    }

    private function updatePlatform(): void
    {
        $platformId = $this->postInt('id');
        $nameFa = $this->postString('name_fa', true);
        $nameEn = $this->postString('name_en');
        $icon = $this->postString('icon');
        $isActive = $this->postStatus('is_active');

        $existing = fetch_one("
            SELECT *
            FROM " . self::PLATFORMS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$platformId]);

        if (!$existing) {
            json_response([
                'success' => false,
                'message' => 'پلتفرم مورد نظر یافت نشد.',
            ], 404);
        }

        $duplicate = fetch_one("
            SELECT id
            FROM " . self::PLATFORMS_TABLE . "
            WHERE id != ?
              AND (
                    name_fa = ?
                    OR (? <> '' AND name_en = ?)
                  )
            LIMIT 1
        ", [$platformId, $nameFa, $nameEn, $nameEn]);

        if ($duplicate) {
            json_response([
                'success' => false,
                'message' => 'این پلتفرم قبلاً ثبت شده است.',
            ], 409);
        }

        $result = execute_query("
            UPDATE " . self::PLATFORMS_TABLE . "
            SET name_fa = ?, name_en = ?, icon = ?, is_active = ?
            WHERE id = ?
        ", [$nameFa, $nameEn, $icon, $isActive, $platformId]);

        if (empty($result['success'])) {
            throw new RuntimeException('ویرایش پلتفرم انجام نشد.');
        }
        LogService::update(
            'social_platforms',
            $platformId,
            'ویرایش پلتفرم شبکه اجتماعی',
            $existing,
            [
                'name_fa'   => $nameFa,
                'name_en'   => $nameEn,
                'icon'      => $icon,
                'is_active' => $isActive
            ]
        );

        json_response([
            'success' => true,
            'message' => 'پلتفرم با موفقیت ویرایش شد.',
        ]);
    }

    private function deletePlatform(): void
    {
        $platformId = $this->postInt('id');

        $platform = fetch_one("
            SELECT *
            FROM " . self::PLATFORMS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$platformId]);

        if (!$platform) {
            json_response([
                'success' => false,
                'message' => 'پلتفرم مورد نظر یافت نشد.',
            ], 404);
        }

        $hasLinks = fetch_one("
            SELECT id
            FROM " . self::LINKS_TABLE . "
            WHERE platform_id = ?
            LIMIT 1
        ", [$platformId]);

        if ($hasLinks) {
            json_response([
                'success' => false,
                'message' => 'این پلتفرم دارای لینک است و امکان حذف آن وجود ندارد.',
            ], 409);
        }

        $result = execute_query("
            DELETE FROM " . self::PLATFORMS_TABLE . "
            WHERE id = ?
        ", [$platformId]);

        if (empty($result['success'])) {
            throw new RuntimeException('حذف پلتفرم انجام نشد.');
        }

        LogService::delete(
            'social_platforms',
            $platformId,
            'حذف پلتفرم شبکه اجتماعی',
            $platform
        );
        json_response([
            'success' => true,
            'message' => 'پلتفرم با موفقیت حذف شد.',
        ]);
    }

    private function createLink(): void
    {
        $platformId = $this->postInt('platform_id');

        $linkValue = $this->postString(
            'link_value',
            true
        );

        $shortCode = strtolower(
            trim(
                $this->postString(
                    'short_code',
                    true
                )
            )
        );

        $isActive = $this->postStatus('is_active');

        $description = $this->postString(
            'description',
            true
        );


        /*
    |--------------------------------------------------------------------------
    | اعتبارسنجی کد کوتاه
    |--------------------------------------------------------------------------
    */

        if ($shortCode === '') {

            json_response([
                'success' => false,
                'message' => 'کد کوتاه لینک الزامی است.'
            ], 422);
        }


        /*
    | فقط حروف انگلیسی، عدد، - و _
    */

        if (!preg_match('/^[a-z0-9_-]+$/', $shortCode)) {

            json_response([
                'success' => false,
                'message' =>
                'کد کوتاه فقط می‌تواند شامل حروف انگلیسی، عدد، خط تیره و زیرخط باشد.'
            ], 422);
        }


        /*
    |--------------------------------------------------------------------------
    | بررسی پلتفرم
    |--------------------------------------------------------------------------
    */

        $platform = fetch_one(
            "
        SELECT id
        FROM " . self::PLATFORMS_TABLE . "
        WHERE id = ?
        LIMIT 1
        ",
            [$platformId]
        );

        if (!$platform) {

            json_response([
                'success' => false,
                'message' => 'پلتفرم انتخاب شده نامعتبر است.',
            ], 404);
        }


        /*
    |--------------------------------------------------------------------------
    | بررسی تکراری بودن لینک
    |--------------------------------------------------------------------------
    */

        $duplicate = fetch_one(
            "
        SELECT id
        FROM " . self::LINKS_TABLE . "
        WHERE platform_id = ?
          AND link_value = ?
        LIMIT 1
        ",
            [
                $platformId,
                $linkValue
            ]
        );

        if ($duplicate) {

            json_response([
                'success' => false,
                'message' =>
                'این لینک قبلاً برای این پلتفرم ثبت شده است.',
            ], 409);
        }


        /*
    |--------------------------------------------------------------------------
    | بررسی تکراری بودن short_code
    |--------------------------------------------------------------------------
    */

        $duplicateShortCode = fetch_one(
            "
        SELECT id
        FROM " . self::LINKS_TABLE . "
        WHERE short_code = ?
        LIMIT 1
        ",
            [
                $shortCode
            ]
        );

        if ($duplicateShortCode) {

            json_response([
                'success' => false,
                'message' =>
                'این کد کوتاه قبلاً استفاده شده است. لطفاً کد دیگری انتخاب کنید.',
            ], 409);
        }


        /*
    |--------------------------------------------------------------------------
    | ثبت لینک
    |--------------------------------------------------------------------------
    */

        $result = execute_query(
            "
        INSERT INTO " . self::LINKS_TABLE . "
        (
            platform_id,
            link_value,
            short_code,
            is_active,
            description
        )
        VALUES (?, ?, ?, ?, ?)
        ",
            [
                $platformId,
                $linkValue,
                $shortCode,
                $isActive,
                $description
            ],
            true
        );


        if (empty($result['success'])) {

            throw new RuntimeException(
                'ثبت لینک انجام نشد.'
            );
        }


        /*
    |--------------------------------------------------------------------------
    | Log
    |--------------------------------------------------------------------------
    */

        LogService::create(
            'social_links',
            (int)$result['last_id'],
            'ایجاد لینک شبکه اجتماعی',
            [
                'platform_id' => $platformId,
                'link_value'  => $linkValue,
                'short_code'  => $shortCode,
                'is_active'   => $isActive,
                'description' => $description
            ]
        );


        json_response([
            'success' => true,
            'message' => 'لینک با موفقیت ایجاد شد.',
            'data' => [
                'id' => (int)($result['last_id'] ?? 0),
            ],
        ], 201);
    }

    private function updateLink(): void
    {
        $linkId = $this->postInt('id');

        $platformId = $this->postInt(
            'platform_id'
        );

        $linkValue = $this->postString(
            'link_value',
            true
        );

        $shortCode = strtolower(
            trim(
                $this->postString(
                    'short_code',
                    true
                )
            )
        );

        $isActive = $this->postStatus(
            'is_active'
        );

        $description = $this->postString(
            'description',
            true
        );


        /*
    |--------------------------------------------------------------------------
    | لینک فعلی
    |--------------------------------------------------------------------------
    */

        $existing = fetch_one(
            "
        SELECT *
        FROM " . self::LINKS_TABLE . "
        WHERE id = ?
        LIMIT 1
        ",
            [$linkId]
        );

        if (!$existing) {

            json_response([
                'success' => false,
                'message' => 'لینک مورد نظر یافت نشد.',
            ], 404);
        }


        /*
    |--------------------------------------------------------------------------
    | اعتبارسنجی short_code
    |--------------------------------------------------------------------------
    */

        if ($shortCode === '') {

            json_response([
                'success' => false,
                'message' => 'کد کوتاه لینک الزامی است.'
            ], 422);
        }


        if (!preg_match(
            '/^[a-z0-9_-]+$/',
            $shortCode
        )) {

            json_response([
                'success' => false,
                'message' =>
                'کد کوتاه فقط می‌تواند شامل حروف انگلیسی، عدد، خط تیره و زیرخط باشد.'
            ], 422);
        }


        /*
    |--------------------------------------------------------------------------
    | بررسی پلتفرم
    |--------------------------------------------------------------------------
    */

        $platform = fetch_one(
            "
        SELECT id
        FROM " . self::PLATFORMS_TABLE . "
        WHERE id = ?
        LIMIT 1
        ",
            [$platformId]
        );

        if (!$platform) {

            json_response([
                'success' => false,
                'message' => 'پلتفرم انتخاب شده نامعتبر است.',
            ], 404);
        }


        /*
    |--------------------------------------------------------------------------
    | بررسی تکراری بودن URL
    |--------------------------------------------------------------------------
    */

        $duplicate = fetch_one(
            "
        SELECT id
        FROM " . self::LINKS_TABLE . "
        WHERE platform_id = ?
          AND link_value = ?
          AND id != ?
        LIMIT 1
        ",
            [
                $platformId,
                $linkValue,
                $linkId
            ]
        );

        if ($duplicate) {

            json_response([
                'success' => false,
                'message' =>
                'این لینک قبلاً برای این پلتفرم ثبت شده است.',
            ], 409);
        }


        /*
    |--------------------------------------------------------------------------
    | بررسی یکتا بودن short_code
    |--------------------------------------------------------------------------
    */

        $duplicateShortCode = fetch_one(
            "
        SELECT id
        FROM " . self::LINKS_TABLE . "
        WHERE short_code = ?
          AND id != ?
        LIMIT 1
        ",
            [
                $shortCode,
                $linkId
            ]
        );

        if ($duplicateShortCode) {

            json_response([
                'success' => false,
                'message' =>
                'این کد کوتاه قبلاً استفاده شده است. لطفاً کد دیگری انتخاب کنید.',
            ], 409);
        }


        /*
    |--------------------------------------------------------------------------
    | بروزرسانی
    |--------------------------------------------------------------------------
    */

        $result = execute_query(
            "
        UPDATE " . self::LINKS_TABLE . "
        SET
            platform_id = ?,
            link_value = ?,
            short_code = ?,
            is_active = ?,
            description = ?
        WHERE id = ?
        ",
            [
                $platformId,
                $linkValue,
                $shortCode,
                $isActive,
                $description,
                $linkId
            ]
        );


        if (empty($result['success'])) {

            throw new RuntimeException(
                'ویرایش لینک انجام نشد.'
            );
        }


        /*
    |--------------------------------------------------------------------------
    | Log
    |--------------------------------------------------------------------------
    */

        LogService::update(
            'social_links',
            $linkId,
            'ویرایش لینک شبکه اجتماعی',
            $existing,
            [
                'platform_id' => $platformId,
                'link_value'  => $linkValue,
                'short_code'  => $shortCode,
                'is_active'   => $isActive,
                'description' => $description
            ]
        );


        json_response([
            'success' => true,
            'message' => 'لینک با موفقیت ویرایش شد.',
        ]);
    }

    private function deleteLink(): void
    {
        $linkId = $this->postInt('id');

        $link = fetch_one("
            SELECT *
            FROM " . self::LINKS_TABLE . "
            WHERE id = ?
            LIMIT 1
        ", [$linkId]);

        if (!$link) {
            json_response([
                'success' => false,
                'message' => 'لینک مورد نظر یافت نشد.',
            ], 404);
        }

        $assigned = fetch_one("
            SELECT 1
            FROM " . self::ASSIGNMENTS_TABLE . "
            WHERE social_link_id = ?
            LIMIT 1
        ", [$linkId]);

        if ($assigned) {
            json_response([
                'success' => false,
                'message' => 'این لینک به شعبه تخصیص داده شده و قابل حذف نیست.',
            ], 409);
        }

        $result = execute_query("
            DELETE FROM " . self::LINKS_TABLE . "
            WHERE id = ?
        ", [$linkId]);

        if (empty($result['success'])) {
            throw new RuntimeException('حذف لینک انجام نشد.');
        }

        LogService::delete(
            'social_links',
            $linkId,
            'حذف لینک شبکه اجتماعی',
            $link
        );
        json_response([
            'success' => true,
            'message' => 'لینک با موفقیت حذف شد.',
        ]);
    }


    private function assignLinkToBranch(): void
    {
        global $mysqli;

        $socialLinkId = $this->postInt('social_link_id');
        $rawBranchIds = $_POST['branch_ids'] ?? [];

        if ((!is_array($rawBranchIds) || !$rawBranchIds) && isset($_POST['branch_id'])) {
            $rawBranchIds = [$_POST['branch_id']];
        }
        if (!is_array($rawBranchIds) || !$rawBranchIds) {
            json_response(['success' => false, 'message' => 'حداقل یک شعبه را انتخاب کنید.'], 422);
        }

        $branchIds = [];
        foreach ($rawBranchIds as $rawBranchId) {
            if (!is_scalar($rawBranchId) || !preg_match('/^\d+$/', (string)$rawBranchId) || (int)$rawBranchId <= 0) {
                json_response(['success' => false, 'message' => 'فهرست شعب انتخاب‌شده نامعتبر است.'], 422);
            }
            $branchIds[] = (int)$rawBranchId;
        }
        $branchIds = array_values(array_unique($branchIds));

        $link = fetch_one("
            SELECT sl.id, sl.platform_id, sl.is_active, sp.is_active AS platform_is_active
            FROM " . self::LINKS_TABLE . " sl
            INNER JOIN " . self::PLATFORMS_TABLE . " sp ON sp.id = sl.platform_id
            WHERE sl.id = ? LIMIT 1
        ", [$socialLinkId]);

        if (!$link) {
            json_response(['success' => false, 'message' => 'لینک انتخاب شده یافت نشد.'], 404);
        }
        if ((int)$link['is_active'] !== 1 || (int)$link['platform_is_active'] !== 1) {
            json_response(['success' => false, 'message' => 'فقط لینک‌ها و پلتفرم‌های فعال قابل تخصیص هستند.'], 409);
        }

        foreach ($branchIds as $branchId) {
            $this->assertAccessibleBranch($branchId);
            $exists = fetch_one("
                SELECT bs.social_link_id
                FROM " . self::ASSIGNMENTS_TABLE . " bs
                INNER JOIN " . self::LINKS_TABLE . " sl ON sl.id = bs.social_link_id
                WHERE bs.branch_id = ? AND sl.platform_id = ?
                LIMIT 1
            ", [$branchId, (int)$link['platform_id']]);

            if ($exists) {
                json_response([
                    'success' => false,
                    'message' => 'حداقل یکی از شعب انتخاب‌شده قبلاً برای این پلتفرم لینک دارد. فهرست شعب را به‌روزرسانی و دوباره تلاش کنید.',
                ], 409);
            }
        }

        $mysqli->begin_transaction();
        try {
            foreach ($branchIds as $branchId) {
                fetch_one("SELECT id FROM " . self::BRANCHES_TABLE . " WHERE id = ? FOR UPDATE", [$branchId]);

                $exists = fetch_one("
                    SELECT bs.social_link_id
                    FROM " . self::ASSIGNMENTS_TABLE . " bs
                    INNER JOIN " . self::LINKS_TABLE . " sl ON sl.id = bs.social_link_id
                    WHERE bs.branch_id = ? AND sl.platform_id = ?
                    LIMIT 1
                ", [$branchId, (int)$link['platform_id']]);

                if ($exists) {
                    throw new DomainException('یکی از شعب در همین فاصله برای این پلتفرم لینک دریافت کرده است. فهرست را به‌روزرسانی کنید.');
                }

                $result = execute_query("
                    INSERT INTO " . self::ASSIGNMENTS_TABLE . " (branch_id, social_link_id)
                    VALUES (?, ?)
                ", [$branchId, $socialLinkId]);

                if (empty($result['success'])) {
                    throw new RuntimeException('ثبت تخصیص برای یکی از شعب انجام نشد.');
                }
            }
            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            if ($e instanceof DomainException) {
                json_response(['success' => false, 'message' => $e->getMessage()], 409);
            }
            throw $e;
        }

        foreach ($branchIds as $branchId) {
            LogService::create('branch_social_links', $branchId, 'تخصیص لینک به شعبه', [
                'branch_id' => $branchId,
                'social_link_id' => $socialLinkId,
            ]);
        }

        json_response([
            'success' => true,
            'message' => 'لینک با موفقیت به ' . count($branchIds) . ' شعبه تخصیص داده شد.',
            'data' => ['assigned_count' => count($branchIds)],
        ], 201);
    }

    private function updateBranchAssignment(): void
    {
        global $mysqli;

        $oldBranchId = $this->postInt('old_branch_id');
        $oldSocialLinkId = $this->postInt('old_social_link_id');
        $newBranchId = $this->postInt('id');
        $newSocialLinkId = $this->postInt('social_link_id');

        $this->assertAccessibleBranch($oldBranchId);
        $this->assertAccessibleBranch($newBranchId);

        $oldAssignment = fetch_one("
            SELECT 1
            FROM " . self::ASSIGNMENTS_TABLE . "
            WHERE branch_id = ? AND social_link_id = ?
            LIMIT 1
        ", [$oldBranchId, $oldSocialLinkId]);

        if (!$oldAssignment) {
            json_response([
                'success' => false,
                'message' => 'رکورد تخصیص قبلی یافت نشد.',
            ], 404);
        }

        $duplicate = fetch_one("
            SELECT 1
            FROM " . self::ASSIGNMENTS_TABLE . "
            WHERE branch_id = ? AND social_link_id = ?
            LIMIT 1
        ", [$newBranchId, $newSocialLinkId]);

        if ($duplicate && !($oldBranchId === $newBranchId && $oldSocialLinkId === $newSocialLinkId)) {
            json_response([
                'success' => false,
                'message' => 'این تخصیص قبلاً ثبت شده است.',
            ], 409);
        }

        $newLink = fetch_one("
            SELECT 
                sl.id,
                sl.is_active,
                sp.is_active AS platform_is_active
            FROM " . self::LINKS_TABLE . " sl
            INNER JOIN " . self::PLATFORMS_TABLE . " sp ON sp.id = sl.platform_id
            WHERE sl.id = ?
            LIMIT 1
        ", [$newSocialLinkId]);

        if (!$newLink) {
            json_response([
                'success' => false,
                'message' => 'لینک جدید یافت نشد.',
            ], 404);
        }

        if ((int)$newLink['is_active'] !== 1 || (int)$newLink['platform_is_active'] !== 1) {
            json_response([
                'success' => false,
                'message' => 'فقط لینک‌ها و پلتفرم‌های فعال قابل تخصیص هستند.',
            ], 409);
        }

        $mysqli->begin_transaction();

        try {
            $deleteResult = execute_query("
                DELETE FROM " . self::ASSIGNMENTS_TABLE . "
                WHERE branch_id = ? AND social_link_id = ?
            ", [$oldBranchId, $oldSocialLinkId]);

            if (empty($deleteResult['success'])) {
                throw new RuntimeException('حذف رکورد قبلی تخصیص انجام نشد.');
            }

            $insertResult = execute_query("
                INSERT INTO " . self::ASSIGNMENTS_TABLE . "
                    (branch_id, social_link_id)
                VALUES (?, ?)
            ", [$newBranchId, $newSocialLinkId]);

            if (empty($insertResult['success'])) {
                throw new RuntimeException('ثبت رکورد جدید تخصیص انجام نشد.');
            }

            $mysqli->commit();

            LogService::update(
                'branch_social_links',
                $newBranchId,
                'ویرایش تخصیص لینک شعبه',
                [
                    'branch_id'      => $oldBranchId,
                    'social_link_id' => $oldSocialLinkId
                ],
                [
                    'branch_id'      => $newBranchId,
                    'social_link_id' => $newSocialLinkId
                ]
            );
        } catch (Throwable $e) {
            $mysqli->rollback();
            throw $e;
        }

        // addLog('ویرایش تخصیص لینک شعبه', json_encode([
        //     'before' => [
        //         'branch_id' => $oldBranchId,
        //         'social_link_id' => $oldSocialLinkId,
        //     ],
        //     'after' => [
        //         'branch_id' => $newBranchId,
        //         'social_link_id' => $newSocialLinkId,
        //     ],
        // ], JSON_UNESCAPED_UNICODE));

        json_response([
            'success' => true,
            'message' => 'تخصیص با موفقیت ویرایش شد.',
        ]);
    }

    private function deleteAssign(): void
    {
        $branchId = $this->postInt('branch_id');
        $socialLinkId = $this->postInt('social_link_id');

        $this->assertAccessibleBranch($branchId);

        $exists = fetch_one("
            SELECT 1
            FROM " . self::ASSIGNMENTS_TABLE . "
            WHERE branch_id = ? AND social_link_id = ?
            LIMIT 1
        ", [$branchId, $socialLinkId]);

        if (!$exists) {
            json_response([
                'success' => false,
                'message' => 'تخصیص مورد نظر یافت نشد.',
            ], 404);
        }

        $result = execute_query("
            DELETE FROM " . self::ASSIGNMENTS_TABLE . "
            WHERE branch_id = ? AND social_link_id = ?
        ", [$branchId, $socialLinkId]);

        if (empty($result['success'])) {
            throw new RuntimeException('حذف تخصیص انجام نشد.');
        }

        LogService::delete(
            'branch_social_links',
            $branchId,
            'حذف تخصیص لینک شعبه',
            [
                'branch_id'      => $branchId,
                'social_link_id' => $socialLinkId
            ]
        );
        json_response([
            'success' => true,
            'message' => 'تخصیص با موفقیت حذف شد.',
        ]);
    }

    private function getAccessibleBranches(): array
    {
        if (function_exists('has_permission') && has_permission('SuperAdmin')) {
            return fetch_all("
                SELECT id, branch_name
                FROM " . self::BRANCHES_TABLE . "
                ORDER BY branch_name ASC
            ");
        }

        $userId = (int)($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            return [];
        }

        return fetch_all("
            SELECT b.id, b.branch_name
            FROM " . self::BRANCHES_TABLE . " b
            INNER JOIN " . self::USER_BRANCHES_TABLE . " ub ON ub.branch_id = b.id
            WHERE ub.user_id = ?
            ORDER BY b.branch_name ASC
        ", [$userId]);
    }

    private function assertAccessibleBranch(int $branchId): void
    {
        if ($branchId <= 0) {
            json_response([
                'success' => false,
                'message' => 'شعبه انتخاب شده نامعتبر است.',
            ], 422);
        }

        $branches = $this->getAccessibleBranches();

        foreach ($branches as $branch) {
            if ((int)$branch['id'] === $branchId) {
                return;
            }
        }

        json_response([
            'success' => false,
            'message' => 'شما به این شعبه دسترسی ندارید.',
        ], 403);
    }

    private function ensurePostRequest(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            json_response([
                'success' => false,
                'message' => 'Method Not Allowed',
            ], 405);
        }
    }

    private function postInt(string $key, bool $required = true): int
    {
        $value = $_POST[$key] ?? null;

        if ($value === null || $value === '') {
            if ($required) {
                json_response([
                    'success' => false,
                    'message' => "فیلد {$key} الزامی است.",
                ], 422);
            }
            return 0;
        }

        if (!is_scalar($value) || !preg_match('/^-?\d+$/', (string)$value)) {
            json_response([
                'success' => false,
                'message' => "مقدار {$key} نامعتبر است.",
            ], 422);
        }

        return (int)$value;
    }

    private function postString(string $key, bool $required = false): string
    {
        $value = $_POST[$key] ?? null;

        if ($value === null) {
            if ($required) {
                json_response([
                    'success' => false,
                    'message' => "فیلد {$key} الزامی است.",
                ], 422);
            }
            return '';
        }

        if (is_array($value)) {
            json_response([
                'success' => false,
                'message' => "مقدار {$key} نامعتبر است.",
            ], 422);
        }

        $value = trim((string)$value);

        if ($required && $value === '') {
            json_response([
                'success' => false,
                'message' => "فیلد {$key} الزامی است.",
            ], 422);
        }

        return $value;
    }

    private function postStatus(string $key): int
    {
        $value = $_POST[$key] ?? null;

        if ($value === null) {
            return 0;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            if (in_array($normalized, ['1', 'true', 'on', 'yes'], true)) {
                return 1;
            }

            if (in_array($normalized, ['0', 'false', 'off', 'no', ''], true)) {
                return 0;
            }
        }

        return (int)((bool)$value);
    }

    private function requireAjaxLogin(): void
    {
        require_login();
    }

    private function requireAjaxPermission(string $permission): void
    {
        abort_if_cannot($permission);
    }

    private function verifyAjaxCsrf(): void
    {
        $token = $_POST['_csrf_token'] ?? '';

        if (
            empty($_SESSION['_csrf_token']) ||
            empty($token) ||
            !hash_equals($_SESSION['_csrf_token'], $token)
        ) {
            json_response([
                'success' => false,
                'message' => 'نشست شما منقضی شده است. لطفاً صفحه را دوباره بارگذاری کنید.'
            ], 419);
        }
    }
}
