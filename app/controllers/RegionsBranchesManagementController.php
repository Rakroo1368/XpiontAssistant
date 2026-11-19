<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';

class RegionsBranchesManagementController
{

    public function index()
    {

        require_login();
        abort_if_cannot([
            'manage_regions',
            'manage_branches'
        ]);


        $user_id = $_SESSION['user_id'];
        $unit_id = $_SESSION['unit_id'];
        // print_r($_SESSION['role_slug']);
        $isOwner = ($_SESSION['role_slug'] === 'super-admin');
        $user_info = current_user();

        $sourceServersRows = fetch_all("
SELECT
    ss.*
FROM source_servers ss
ORDER BY ss.name
");

        $branchesRows = fetch_all("
SELECT b.*, r.name AS region_name, c.name AS city_name
FROM branches b
LEFT JOIN regions r ON r.id = b.region_id
LEFT JOIN cities c ON c.id = b.city_id
LEFT JOIN source_servers ss ON ss.id = b.source_server_id
ORDER BY b.branch_name
");
        $citiesRows = fetch_all("
SELECT c.*, r.name AS region_name
FROM cities c INNER JOIN regions r ON r.id=c.region_id
ORDER BY r.name, c.name
");

        $regionsRows = fetch_all("
SELECT *
FROM regions
ORDER BY name
");



        /* ======================
           متغیرهای View
        ====================== */

        $usersRows = fetch_all("
            SELECT id, full_name, username
            FROM users
            WHERE deleted_at IS NULL
            ORDER BY full_name
        ");
        $userRegionRows = fetch_all("
            SELECT user_id, region_id FROM user_regions ORDER BY user_id, region_id
        ");
        $userRegionMap = [];
        foreach ($userRegionRows as $assignment) {
            $userRegionMap[(int)$assignment['user_id']][] = (int)$assignment['region_id'];
        }

        $NAV = "مدیریت استان‌ها و شعب";
        include BASE_PATH . '/app/views/users/Regions-Branches.php';
    }

    private const ACTIONS = [

        'regions_store' => [
            'method' => 'createRegion',
            'permission' => 'manage_regions',
        ],
        'regions_update' => [
            'method' => 'updateRegion',
            'permission' => 'manage_regions',
        ],
        'regions_delete' => [
            'method' => 'deleteRegion',
            'permission' => 'manage_regions',
        ],

        'branches_store' => [
            'method' => 'createBranch',
            'permission' => 'manage_branches',
        ],
        'branches_update' => [
            'method' => 'updateBranch',
            'permission' => 'manage_branches',
        ],
        'branches_delete' => [
            'method' => 'deleteBranch',
            'permission' => 'manage_branches',
        ],
        'update_user_regions' => [
            'method' => 'updateUserRegions',
            'permission' => 'manage_regions',
        ],
        'cities_store' => ['method' => 'createCity', 'permission' => 'manage_regions'],
        'cities_update' => ['method' => 'updateCity', 'permission' => 'manage_regions'],
        'cities_delete' => ['method' => 'deleteCity', 'permission' => 'manage_regions'],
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


    private function createRegion(): void
    {
        $name = $this->postString('name', true);
        $isActive = $this->postStatus('is_active');


        $exists = fetch_one("
        SELECT id
        FROM regions
        WHERE name = ?
        LIMIT 1
    ", [$name]);


        if ($exists) {

            LogService::create(
                'regions',
                0,
                'خطا در ایجاد استان (نام تکراری)',
                [
                    'name' => $name
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'این استان قبلاً ثبت شده است.',
            ], 409);
        }


        $result = execute_query("
        INSERT INTO regions
        (
            name,
            is_active
        )
        VALUES (?, ?)
    ", [
            $name,
            $isActive
        ], true);



        if (!$result || empty($result['success'])) {


            LogService::create(
                'regions',
                0,
                'خطا در ایجاد استان',
                [
                    'name' => $name,
                    'is_active' => $isActive
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'خطا در ایجاد استان.',
            ], 500);
        }



        LogService::create(
            'regions',
            $result['last_id'],
            'ایجاد استان',
            [
                'name' => $name,
                'is_active' => $isActive
            ]
        );



        json_response([
            'success' => true,
            'message' => 'استان با موفقیت ایجاد شد.',
        ]);
    }
    private function updateRegion(): void
    {
        $id = $this->postInt('id');

        $name = $this->postString('name', true);

        $isActive = $this->postStatus('is_active');



        $oldData = fetch_one("
        SELECT *
        FROM regions
        WHERE id = ?
        LIMIT 1
    ", [$id]);



        if (!$oldData) {


            LogService::update(
                'regions',
                $id,
                'خطا در ویرایش استان (یافت نشد)',
                null,
                null,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'استان موردنظر یافت نشد.',
            ], 404);
        }



        $duplicate = fetch_one("
        SELECT id
        FROM regions
        WHERE name = ?
        AND id <> ?
        LIMIT 1
    ", [
            $name,
            $id
        ]);



        if ($duplicate) {


            LogService::update(
                'regions',
                $id,
                'خطا در ویرایش استان (نام تکراری)',
                $oldData,
                [
                    'name' => $name,
                    'is_active' => $isActive
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'استانی با این نام قبلاً ثبت شده است.',
            ], 409);
        }




        $newData = [

            'name' => $name,

            'is_active' => $isActive

        ];



        $result = execute_query("
        UPDATE regions
        SET
            name = ?,
            is_active = ?
        WHERE id = ?
    ", [
            $name,
            $isActive,
            $id
        ]);




        if (!$result) {


            LogService::update(
                'regions',
                $id,
                'خطا در ویرایش استان',
                $oldData,
                $newData,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'خطا در ویرایش استان.',
            ], 500);
        }




        LogService::update(
            'regions',
            $id,
            'ویرایش استان',
            $oldData,
            $newData
        );



        json_response([
            'success' => true,
            'message' => 'استان با موفقیت بروزرسانی شد.',
        ]);
    }
    private function deleteRegion(): void
    {
        $id = $this->postInt('id');



        $oldData = fetch_one("
        SELECT *
        FROM regions
        WHERE id = ?
        LIMIT 1
    ", [$id]);



        if (!$oldData) {


            LogService::delete(
                'regions',
                $id,
                'خطا در حذف استان (یافت نشد)',
                null,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'استان موردنظر یافت نشد.',
            ], 404);
        }



        /*
        بررسی وجود شعب وابسته
    */

        $hasBranch = fetch_one("
        SELECT id
        FROM branches
        WHERE region_id = ?
        LIMIT 1
    ", [
            $id
        ]);



        if ($hasBranch) {


            LogService::delete(
                'regions',
                $id,
                'خطا در حذف استان (دارای شعبه)',
                $oldData,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'این استان دارای شعبه است و قابل حذف نیست.',
            ], 409);
        }




        foreach ([
            ['cities', 'استان دارای شهر است و قابل حذف نیست.'],
            ['sms_bulk_organizations', 'استان به گروه‌های پیامکی متصل است و قابل حذف نیست.'],
            ['sms_bulk_dispatches', 'استان دارای سابقه ارسال پیامک است و قابل حذف نیست.'],
        ] as [$table, $message]) {
            if (fetch_one("SELECT id FROM {$table} WHERE region_id=? LIMIT 1", [$id])) {
                json_response(['success' => false, 'message' => $message], 409);
            }
        }

        $result = execute_query("
        DELETE FROM regions
        WHERE id = ?
    ", [
            $id
        ]);



        if (!$result) {


            LogService::delete(
                'regions',
                $id,
                'خطا در حذف استان',
                $oldData,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'خطا در حذف استان.',
            ], 500);
        }




        LogService::delete(
            'regions',
            $id,
            'حذف استان',
            $oldData
        );



        json_response([
            'success' => true,
            'message' => 'استان با موفقیت حذف شد.',
        ]);
    }

    private function createCity(): void
    {
        $name = $this->postString('name', true);
        $regionId = $this->postInt('region_id');
        $isActive = $this->postStatus('is_active');
        $region = fetch_one("SELECT id FROM regions WHERE id=? AND is_active=1 LIMIT 1", [$regionId]);
        if (!$region) json_response(['success' => false, 'message' => 'استان انتخاب‌شده معتبر یا فعال نیست.'], 422);
        $duplicate = fetch_one("SELECT id FROM cities WHERE region_id=? AND name=? LIMIT 1", [$regionId, $name]);
        if ($duplicate) json_response(['success' => false, 'message' => 'این شهر قبلاً در استان انتخاب‌شده ثبت شده است.'], 409);
        $result = execute_query("INSERT INTO cities (region_id, name, is_active) VALUES (?, ?, ?)", [$regionId, $name, $isActive], true);
        if (!$result || empty($result['success'])) json_response(['success' => false, 'message' => 'ثبت شهر انجام نشد.'], 500);
        LogService::create('cities', $result['last_id'], 'ایجاد شهر', ['region_id' => $regionId, 'name' => $name, 'is_active' => $isActive]);
        json_response(['success' => true, 'message' => 'شهر با موفقیت ثبت شد.']);
    }

    private function updateCity(): void
    {
        $id = $this->postInt('id');
        $name = $this->postString('name', true);
        $regionId = $this->postInt('region_id');
        $isActive = $this->postStatus('is_active');
        $oldData = fetch_one("SELECT * FROM cities WHERE id=? LIMIT 1", [$id]);
        if (!$oldData) json_response(['success' => false, 'message' => 'شهر موردنظر پیدا نشد.'], 404);
        $region = fetch_one("SELECT id FROM regions WHERE id=? AND is_active=1 LIMIT 1", [$regionId]);
        if (!$region) json_response(['success' => false, 'message' => 'استان انتخاب‌شده معتبر یا فعال نیست.'], 422);
        $duplicate = fetch_one("SELECT id FROM cities WHERE region_id=? AND name=? AND id<>? LIMIT 1", [$regionId, $name, $id]);
        if ($duplicate) json_response(['success' => false, 'message' => 'این شهر قبلاً در استان انتخاب‌شده ثبت شده است.'], 409);
        if ((int)$oldData['region_id'] !== $regionId) {
            foreach ([
                ['branches', 'city_id', 'شعبه'],
                ['sms_bulk_organizations', 'city_id', 'گروه پیامکی'],
                ['sms_bulk_numbers', 'city_id', 'مخاطب'],
                ['customers_tb', 'city_id', 'مشتری'],
            ] as [$table, $column, $label]) {
                if (fetch_one("SELECT id FROM {$table} WHERE {$column}=? LIMIT 1", [$id])) {
                    json_response(['success' => false, 'message' => "این شهر به {$label} متصل است؛ برای حفظ سازگاری امکان انتقال آن به استان دیگر وجود ندارد."], 409);
                }
            }
        }
        $result = execute_query("UPDATE cities SET region_id=?, name=?, is_active=? WHERE id=?", [$regionId, $name, $isActive, $id]);
        if (!$result) json_response(['success' => false, 'message' => 'ویرایش شهر انجام نشد.'], 500);
        LogService::update('cities', $id, 'ویرایش شهر', $oldData, ['region_id' => $regionId, 'name' => $name, 'is_active' => $isActive]);
        json_response(['success' => true, 'message' => 'شهر با موفقیت بروزرسانی شد.']);
    }

    private function deleteCity(): void
    {
        $id = $this->postInt('id');
        $oldData = fetch_one("SELECT * FROM cities WHERE id=? LIMIT 1", [$id]);
        if (!$oldData) json_response(['success' => false, 'message' => 'شهر موردنظر پیدا نشد.'], 404);
        $references = [
            ['branches', 'city_id', 'شعبه'],
            ['sms_bulk_organizations', 'city_id', 'گروه پیامکی'],
            ['sms_bulk_numbers', 'city_id', 'مخاطب'],
            ['customers_tb', 'city_id', 'مشتری'],
        ];
        foreach ($references as [$table, $column, $label]) {
            $linked = fetch_one("SELECT id FROM {$table} WHERE {$column}=? LIMIT 1", [$id]);
            if ($linked) json_response(['success' => false, 'message' => "این شهر به اطلاعات {$label} متصل است و قابل حذف نیست؛ آن را غیرفعال کنید."], 409);
        }
        $result = execute_query("DELETE FROM cities WHERE id=?", [$id]);
        if (!$result) json_response(['success' => false, 'message' => 'حذف شهر انجام نشد.'], 500);
        LogService::delete('cities', $id, 'حذف شهر', $oldData);
        json_response(['success' => true, 'message' => 'شهر با موفقیت حذف شد.']);
    }

    private function createBranch(): void
    {
        $branchName = $this->postString('branch_name', true);
        $branchNumber = $this->postString('branch_number', true);

        // مرکز تماس اختیاری است
        $sourceServerId = $this->postInt('source_server_id', false);
        $sourceServerId = $sourceServerId > 0 ? $sourceServerId : null;

        $regionId = $this->postInt('region_id');
        $cityId = $this->postInt('city_id');
        $validCity = fetch_one("SELECT id FROM cities WHERE id=? AND region_id=? AND is_active=1 LIMIT 1", [$cityId, $regionId]);
        if ($regionId < 1 || !$validCity) {
            json_response(['success' => false, 'message' => 'انتخاب استان و شهر معتبر الزامی است.'], 422);
        }

        $fullName = $this->postString('Full_Name');
        $address = $this->postString('address');
        $location = $this->postString('location');

        /*
     * بررسی مرکز تماس فقط در صورتی که انتخاب شده باشد
     */
        if ($sourceServerId !== null) {

            $sourceServer = fetch_one("
            SELECT
                id,
                name,
                is_active
            FROM source_servers
            WHERE id = ?
            LIMIT 1
        ", [
                $sourceServerId
            ]);

            if (!$sourceServer) {

                LogService::create(
                    'branches',
                    0,
                    'خطا در ایجاد شعبه (مرکز تماس یافت نشد)',
                    [
                        'branch_name' => $branchName,
                        'source_server_id' => $sourceServerId
                    ],
                    'fail'
                );

                json_response([
                    'success' => false,
                    'message' => 'مرکز تماس موردنظر یافت نشد.',
                ], 404);
            }

            if ((int)$sourceServer['is_active'] !== 1) {

                LogService::create(
                    'branches',
                    0,
                    'خطا در ایجاد شعبه (مرکز تماس غیرفعال)',
                    [
                        'branch_name' => $branchName,
                        'source_server_id' => $sourceServerId
                    ],
                    'fail'
                );

                json_response([
                    'success' => false,
                    'message' => 'مرکز تماس انتخاب شده غیرفعال است.',
                ], 409);
            }
        }

        /*
     * بررسی تکراری بودن شماره شعبه
     */
        $exists = fetch_one("
        SELECT id
        FROM branches
        WHERE branch_number = ?
        LIMIT 1
    ", [
            $branchNumber
        ]);

        if ($exists) {

            LogService::create(
                'branches',
                0,
                'خطا در ایجاد شعبه (شماره شعبه تکراری)',
                [
                    'branch_name' => $branchName,
                    'branch_number' => $branchNumber,
                    'source_server_id' => $sourceServerId
                ],
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'این شماره شعبه قبلاً ثبت شده است.',
            ], 409);
        }

        /*
     * ایجاد شعبه
     */
        $result = execute_query("
        INSERT INTO branches
        (
            branch_name,
            branch_number,
            source_server_id,
            region_id,
            city_id,
            Full_Name,
            address,
            location
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ", [
            $branchName,
            $branchNumber,
            $sourceServerId,
            $regionId,
            $cityId,
            $fullName,
            $address,
            $location
        ], true);

        if (!$result || empty($result['success'])) {

            LogService::create(
                'branches',
                0,
                'خطا در ایجاد شعبه',
                [
                    'branch_name' => $branchName,
                    'branch_number' => $branchNumber,
                    'source_server_id' => $sourceServerId,
                    'region_id' => $regionId,
                    'Full_Name' => $fullName,
                    'address' => $address,
                    'location' => $location
                ],
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'خطا در ایجاد شعبه.',
            ], 500);
        }

        /*
     * ثبت لاگ موفق
     */
        LogService::create(
            'branches',
            $result['last_id'],
            'ایجاد شعبه',
            [
                'branch_name' => $branchName,
                'branch_number' => $branchNumber,
                'source_server_id' => $sourceServerId,
                'region_id' => $regionId,
                'Full_Name' => $fullName,
                'address' => $address,
                'location' => $location
            ]
        );

        json_response([
            'success' => true,
            'message' => 'شعبه با موفقیت ایجاد شد.',
        ]);
    }


    private function updateBranch(): void
    {
        $id = $this->postInt('id');

        $branchName = $this->postString('branch_name', true);
        $branchNumber = $this->postString('branch_number', true);

        // مرکز تماس اختیاری است
        $sourceServerId = $this->postInt('source_server_id', false);
        $sourceServerId = $sourceServerId > 0 ? $sourceServerId : null;

        $regionId = $this->postInt('region_id');
        $cityId = $this->postInt('city_id');
        $validCity = fetch_one("SELECT id FROM cities WHERE id=? AND region_id=? AND is_active=1 LIMIT 1", [$cityId, $regionId]);
        if ($regionId < 1 || !$validCity) {
            json_response(['success' => false, 'message' => 'انتخاب استان و شهر معتبر الزامی است.'], 422);
        }

        $fullName = $this->postString('Full_Name');
        $address = $this->postString('address');
        $location = $this->postString('location');

        /*
     * اطلاعات قبلی شعبه
     */
        $oldData = fetch_one("
        SELECT *
        FROM branches
        WHERE id = ?
        LIMIT 1
    ", [
            $id
        ]);

        if (!$oldData) {

            LogService::update(
                'branches',
                $id,
                'خطا در ویرایش شعبه (یافت نشد)',
                null,
                null,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'شعبه موردنظر یافت نشد.',
            ], 404);
        }

        /*
     * بررسی مرکز تماس فقط در صورتی که انتخاب شده باشد
     */
        if ($sourceServerId !== null) {

            $sourceServer = fetch_one("
            SELECT
                id,
                name,
                is_active
            FROM source_servers
            WHERE id = ?
            LIMIT 1
        ", [
                $sourceServerId
            ]);

            if (!$sourceServer) {

                LogService::update(
                    'branches',
                    $id,
                    'خطا در ویرایش شعبه (مرکز تماس یافت نشد)',
                    $oldData,
                    [
                        'source_server_id' => $sourceServerId
                    ],
                    'fail'
                );

                json_response([
                    'success' => false,
                    'message' => 'مرکز تماس موردنظر یافت نشد.',
                ], 404);
            }

            if ((int)$sourceServer['is_active'] !== 1) {

                LogService::update(
                    'branches',
                    $id,
                    'خطا در ویرایش شعبه (مرکز تماس غیرفعال)',
                    $oldData,
                    [
                        'source_server_id' => $sourceServerId
                    ],
                    'fail'
                );

                json_response([
                    'success' => false,
                    'message' => 'مرکز تماس انتخاب شده غیرفعال است.',
                ], 409);
            }
        }

        /*
     * بررسی تکراری بودن شماره شعبه
     */
        $duplicate = fetch_one("
        SELECT id
        FROM branches
        WHERE branch_number = ?
          AND id <> ?
        LIMIT 1
    ", [
            $branchNumber,
            $id
        ]);

        if ($duplicate) {

            $duplicateData = [
                'branch_name' => $branchName,
                'branch_number' => $branchNumber,
                'source_server_id' => $sourceServerId,
                'region_id' => $regionId,
                'Full_Name' => $fullName,
                'address' => $address,
                'location' => $location
            ];

            LogService::update(
                'branches',
                $id,
                'خطا در ویرایش شعبه (شماره شعبه تکراری)',
                $oldData,
                $duplicateData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'شعبه‌ای با این شماره قبلاً ثبت شده است.',
            ], 409);
        }

        /*
     * اطلاعات جدید
     */
        $newData = [
            'branch_name' => $branchName,
            'branch_number' => $branchNumber,
            'source_server_id' => $sourceServerId,
            'region_id' => $regionId,
            'Full_Name' => $fullName,
            'address' => $address,
            'location' => $location
        ];

        /*
     * بروزرسانی
     *
     * اگر مرکز تماس انتخاب نشده باشد،
     * source_server_id با NULL ذخیره می‌شود.
     */
        $result = execute_query("
        UPDATE branches
        SET
            branch_name = ?,
            branch_number = ?,
            source_server_id = ?,
            region_id = ?,
            city_id = ?,
            Full_Name = ?,
            address = ?,
            location = ?
        WHERE id = ?
    ", [
            $branchName,
            $branchNumber,
            $sourceServerId,
            $regionId,
            $cityId,
            $fullName,
            $address,
            $location,
            $id
        ]);

        if (!$result) {

            LogService::update(
                'branches',
                $id,
                'خطا در ویرایش شعبه',
                $oldData,
                $newData,
                'fail'
            );

            json_response([
                'success' => false,
                'message' => 'خطا در ویرایش شعبه.',
            ], 500);
        }

        /*
     * ثبت لاگ موفق
     */
        LogService::update(
            'branches',
            $id,
            'ویرایش شعبه',
            $oldData,
            $newData
        );

        json_response([
            'success' => true,
            'message' => 'شعبه با موفقیت بروزرسانی شد.',
        ]);
    }



    private function deleteBranch(): void
    {
        $id = $this->postInt('id');

        $oldData = fetch_one("
        SELECT *
        FROM branches
        WHERE id = ?
    ", [$id]);

        if (!$oldData) {

            json_response([
                'success' => false,
                'message' => 'شعبه موردنظر یافت نشد.',
            ]);
        }

        execute_query("
        DELETE FROM branches
        WHERE id = ?
    ", [$id]);

        LogService::delete(
            'branches',
            $id,
            'حذف شعبه',
            $oldData
        );

        json_response([
            'success' => true,
            'message' => 'شعبه با موفقیت حذف شد.',
        ]);
    }


    private function updateUserRegions(): void
    {
        $userId = $this->postInt('user_id');
        $user = fetch_one("SELECT id FROM users WHERE id = ? AND deleted_at IS NULL", [$userId]);
        if (!$user) {
            json_response(['success' => false, 'message' => 'کاربر موردنظر یافت نشد.'], 404);
        }

        $regionIds = $_POST['regions'] ?? [];
        if (!is_array($regionIds)) {
            json_response(['success' => false, 'message' => 'فهرست استان‌ها نامعتبر است.'], 422);
        }
        $regionIds = array_values(array_unique(array_filter(
            array_map('intval', $regionIds),
            static fn(int $id): bool => $id > 0
        )));

        $validRegions = [];
        if ($regionIds) {
            $placeholders = implode(',', array_fill(0, count($regionIds), '?'));
            $validRegions = fetch_all("SELECT id FROM regions WHERE id IN ({$placeholders})", $regionIds);
        }
        if (count($validRegions) !== count($regionIds)) {
            json_response(['success' => false, 'message' => 'یک یا چند استان انتخاب‌شده معتبر نیست.'], 422);
        }

        global $mysqli;
        try {
            $mysqli->begin_transaction();
            $deleted = execute_query("DELETE FROM user_regions WHERE user_id = ?", [$userId]);
            if (empty($deleted['success'])) {
                throw new RuntimeException('Could not clear user region assignments.');
            }
            foreach ($regionIds as $regionId) {
                $inserted = execute_query(
                    "INSERT INTO user_regions (user_id, region_id) VALUES (?, ?)",
                    [$userId, $regionId]
                );
                if (empty($inserted['success'])) {
                    throw new RuntimeException('Could not insert user region assignment.');
                }
            }
            $mysqli->commit();
            LogService::update('user_regions', $userId, 'بروزرسانی استان‌ها مجاز کاربر', null, [
                'user_id' => $userId, 'regions' => $regionIds
            ]);
            json_response(['success' => true, 'message' => 'استان‌ها مجاز کاربر ذخیره شد.']);
        } catch (Throwable $e) {
            $mysqli->rollback();
            LogService::exception('update', 'user_regions', $userId, $e);
            json_response(['success' => false, 'message' => 'ذخیره استان‌ها انجام نشد؛ تخصیص‌های قبلی حفظ شد.'], 500);
        }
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
