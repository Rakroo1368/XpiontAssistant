<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';

class MasterDataManagementController
{

    public function index()
    {

        require_login();
        abort_if_cannot([
            'data_managment',
        ]);


        $user_id = $_SESSION['user_id'];

        $user_info = current_user();


        $regionsRows = fetch_all("
SELECT *
FROM regions
ORDER BY name
");

        $categoriesRows = fetch_all("
SELECT *
FROM categories
ORDER BY category_name
");

        $productsRows = fetch_all("
SELECT
    p.*,
    c.category_name
FROM products p
LEFT JOIN categories c
    ON c.id = p.category_id
ORDER BY p.product_name
");

        $informationSourcesRows = fetch_all("
SELECT *
FROM information_sources
ORDER BY source_name
");

        $orderStatusesRows = fetch_all("
SELECT *
FROM order_statuses
ORDER BY status_name
");

        $organizationsRows = fetch_all("
SELECT *
FROM organizations
ORDER BY organization_name
");
        /* ======================
           متغیرهای View
        ====================== */

        $visitReasonsRows = fetch_all("SELECT * FROM visit_reasons ORDER BY sort_order, id");
        $visitResultsRows = fetch_all("SELECT * FROM visit_results ORDER BY sort_order, id");

        $NAV = "مدیریت اطلاعات  پایه";
        include BASE_PATH . '/app/views/users/MasterDataManagement.php';
    }

    private const ACTIONS = [
        /*
==========================================
Organizations
==========================================
*/

        'organization_store' => [
            'method' => 'createOrganization',
            'permission' => 'data_managment',
        ],

        'organization_update' => [
            'method' => 'updateOrganization',
            'permission' => 'data_managment',
        ],

        'organization_delete' => [
            'method' => 'deleteOrganization',
            'permission' => 'data_managment',
        ],

        /*
    ==========================================
    Information Sources
    ==========================================
    */

        'information_sources_store' => [
            'method' => 'createInformationSource',
            'permission' => 'data_managment',
        ],

        'information_sources_update' => [
            'method' => 'updateInformationSource',
            'permission' => 'data_managment',
        ],

        'information_sources_delete' => [
            'method' => 'deleteInformationSource',
            'permission' => 'data_managment',
        ],


        /*
    ==========================================
    Order Statuses
    ==========================================
    */

        'order_statuses_store' => [
            'method' => 'createOrderStatus',
            'permission' => 'data_managment',
        ],

        'order_statuses_update' => [
            'method' => 'updateOrderStatus',
            'permission' => 'data_managment',
        ],

        'order_statuses_delete' => [
            'method' => 'deleteOrderStatus',
            'permission' => 'data_managment',
        ],

        /*
    ==========================================
    Visit reasons / results (دلیل و نتیجه مراجعه)
    ==========================================
    */
        'visit_lookup_store' => [
            'method' => 'storeVisitLookup',
            'permission' => 'data_managment',
        ],

        'visit_lookup_update' => [
            'method' => 'updateVisitLookup',
            'permission' => 'data_managment',
        ],

        'visit_lookup_delete' => [
            'method' => 'deleteVisitLookup',
            'permission' => 'data_managment',
        ],

        'customer_form_fields_save' => [
            'method' => 'saveCustomerFormFields',
            'permission' => 'data_managment',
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

            json_response([
                'success' => false,
                'message' => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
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




    private function createOrganization(): void
    {

        $name = $this->postString('organization_name', true);

        $isActive = $this->postStatus('is_active');


        $exists = fetch_one("
SELECT id
FROM organizations
WHERE organization_name=?
LIMIT 1
", [$name]);


        if ($exists) {

            json_response([
                'success' => false,
                'message' => 'این سازمان قبلا ثبت شده است.'
            ], 409);
        }



        $result = execute_query(
            "
INSERT INTO organizations
(
organization_name,
is_active
)
VALUES(?,?)
",
            [
                $name,
                $isActive
            ],
            true
        );



        if (!$result || empty($result['success'])) {

            json_response([
                'success' => false,
                'message' => 'خطا در ایجاد سازمان'
            ], 500);
        }



        LogService::create(
            'organizations',
            $result['last_id'],
            'ایجاد سازمان',
            [
                'organization_name' => $name,
                'is_active' => $isActive
            ]
        );



        json_response([
            'success' => true,
            'message' => 'سازمان ایجاد شد'
        ]);
    }

    private function updateOrganization(): void
    {
        $id = $this->postInt('id');

        $organizationName = $this->postString('organization_name', true);

        $isActive = $this->postStatus('is_active');



        $oldData = fetch_one("
        SELECT *
        FROM organizations
        WHERE id = ?
        LIMIT 1
    ", [
            $id
        ]);



        if (!$oldData) {


            LogService::update(
                'organizations',
                $id,
                'خطا در ویرایش سازمان (یافت نشد)',
                null,
                [
                    'organization_name' => $organizationName,
                    'is_active' => $isActive
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'سازمان موردنظر یافت نشد.',
            ], 404);
        }




        $duplicate = fetch_one("
        SELECT id
        FROM organizations
        WHERE organization_name = ?
        AND id <> ?
        LIMIT 1
    ", [
            $organizationName,
            $id
        ]);




        if ($duplicate) {


            LogService::update(
                'organizations',
                $id,
                'خطا در ویرایش سازمان (نام تکراری)',
                $oldData,
                [
                    'organization_name' => $organizationName,
                    'is_active' => $isActive
                ],
                'fail'
            );



            json_response([
                'success' => false,
                'message' => 'سازمانی با این نام قبلاً ثبت شده است.',
            ], 409);
        }




        $newData = [
            'organization_name' => $organizationName,
            'is_active' => $isActive
        ];




        $result = execute_query("
        UPDATE organizations
        SET
            organization_name = ?,
            is_active = ?
        WHERE id = ?
    ", [
            $organizationName,
            $isActive,
            $id
        ]);




        if (!$result) {


            LogService::update(
                'organizations',
                $id,
                'خطا در ویرایش سازمان',
                $oldData,
                $newData,
                'fail'
            );



            json_response([
                'success' => false,
                'message' => 'خطا در ویرایش سازمان.',
            ], 500);
        }




        LogService::update(
            'organizations',
            $id,
            'ویرایش سازمان',
            $oldData,
            $newData
        );




        json_response([
            'success' => true,
            'message' => 'سازمان با موفقیت ویرایش شد.',
        ]);
    }

    private function deleteOrganization(): void
    {
        $id = $this->postInt('id');



        $oldData = fetch_one("
        SELECT *
        FROM organizations
        WHERE id = ?
        LIMIT 1
    ", [
            $id
        ]);




        if (!$oldData) {


            LogService::delete(
                'organizations',
                $id,
                'خطا در حذف سازمان (یافت نشد)',
                null,
                'fail'
            );



            json_response([
                'success' => false,
                'message' => 'سازمان موردنظر یافت نشد.',
            ], 404);
        }





        $result = execute_query("
        DELETE FROM organizations
        WHERE id = ?
    ", [
            $id
        ]);





        if (!$result) {


            LogService::delete(
                'organizations',
                $id,
                'خطا در حذف سازمان',
                $oldData,
                'fail'
            );



            json_response([
                'success' => false,
                'message' => 'خطا در حذف سازمان.',
            ], 500);
        }





        LogService::delete(
            'organizations',
            $id,
            'حذف سازمان',
            $oldData
        );





        json_response([
            'success' => true,
            'message' => 'سازمان با موفقیت حذف شد.',
        ]);
    }
    private function createInformationSource(): void
    {
        $sourceName = $this->postString('source_name', true);
        $isActive   = $this->postStatus('is_active');


        $exists = fetch_one("
        SELECT id
        FROM information_sources
        WHERE source_name = ?
        LIMIT 1
    ", [
            $sourceName
        ]);


        if ($exists) {

            LogService::create(
                'information_sources',
                0,
                'خطا در ایجاد منبع اطلاعات (نام تکراری)',
                [
                    'source_name' => $sourceName
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'این منبع اطلاعات قبلاً ثبت شده است.',
            ], 409);
        }



        $result = execute_query("
        INSERT INTO information_sources
        (
            source_name,
            is_active
        )
        VALUES (?, ?)
    ", [
            $sourceName,
            $isActive
        ], true);



        if (!$result || empty($result['success'])) {


            LogService::create(
                'information_sources',
                0,
                'خطا در ایجاد منبع اطلاعات',
                [
                    'source_name' => $sourceName,
                    'is_active'   => $isActive
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'خطا در ایجاد منبع اطلاعات.',
            ], 500);
        }



        LogService::create(
            'information_sources',
            $result['last_id'],
            'ایجاد منبع اطلاعات',
            [
                'source_name' => $sourceName,
                'is_active'   => $isActive
            ]
        );


        json_response([
            'success' => true,
            'message' => 'منبع اطلاعات با موفقیت ایجاد شد.',
        ]);
    }


    private function updateInformationSource(): void
    {
        $id         = $this->postInt('id');
        $sourceName = $this->postString('source_name', true);
        $isActive   = $this->postStatus('is_active');



        $oldData = fetch_one("
        SELECT *
        FROM information_sources
        WHERE id = ?
        LIMIT 1
    ", [
            $id
        ]);



        if (!$oldData) {


            LogService::update(
                'information_sources',
                $id,
                'خطا در ویرایش منبع اطلاعات (یافت نشد)',
                null,
                [
                    'source_name' => $sourceName,
                    'is_active'   => $isActive
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'منبع اطلاعات موردنظر یافت نشد.',
            ], 404);
        }




        $duplicate = fetch_one("
        SELECT id
        FROM information_sources
        WHERE source_name = ?
        AND id <> ?
        LIMIT 1
    ", [
            $sourceName,
            $id
        ]);



        if ($duplicate) {


            LogService::update(
                'information_sources',
                $id,
                'خطا در ویرایش منبع اطلاعات (نام تکراری)',
                $oldData,
                [
                    'source_name' => $sourceName,
                    'is_active'   => $isActive
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'منبع اطلاعاتی با این نام قبلاً ثبت شده است.',
            ], 409);
        }




        $newData = [
            'source_name' => $sourceName,
            'is_active'   => $isActive
        ];



        $result = execute_query("
        UPDATE information_sources
        SET
            source_name = ?,
            is_active = ?
        WHERE id = ?
    ", [
            $sourceName,
            $isActive,
            $id
        ]);




        if (!$result) {


            LogService::update(
                'information_sources',
                $id,
                'خطا در ویرایش منبع اطلاعات',
                $oldData,
                $newData,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'خطا در ویرایش منبع اطلاعات.',
            ], 500);
        }




        LogService::update(
            'information_sources',
            $id,
            'ویرایش منبع اطلاعات',
            $oldData,
            $newData
        );



        json_response([
            'success' => true,
            'message' => 'منبع اطلاعات با موفقیت ویرایش شد.',
        ]);
    }



    private function deleteInformationSource(): void
    {
        $id = $this->postInt('id');



        $oldData = fetch_one("
        SELECT *
        FROM information_sources
        WHERE id = ?
        LIMIT 1
    ", [
            $id
        ]);



        if (!$oldData) {


            LogService::delete(
                'information_sources',
                $id,
                'خطا در حذف منبع اطلاعات (یافت نشد)',
                null,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'منبع اطلاعات موردنظر یافت نشد.',
            ], 404);
        }




        $result = execute_query("
        DELETE FROM information_sources
        WHERE id = ?
    ", [
            $id
        ]);




        if (!$result) {


            LogService::delete(
                'information_sources',
                $id,
                'خطا در حذف منبع اطلاعات',
                $oldData,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'خطا در حذف منبع اطلاعات.',
            ], 500);
        }




        LogService::delete(
            'information_sources',
            $id,
            'حذف منبع اطلاعات',
            $oldData
        );



        json_response([
            'success' => true,
            'message' => 'منبع اطلاعات با موفقیت حذف شد.',
        ]);
    }

    private function createOrderStatus(): void
    {
        $statusName = $this->postString('status_name', true);
        $isActive   = $this->postStatus('is_active');


        $exists = fetch_one("
        SELECT id
        FROM order_statuses
        WHERE status_name = ?
        LIMIT 1
    ", [
            $statusName
        ]);


        if ($exists) {

            LogService::create(
                'order_statuses',
                0,
                'خطا در ایجاد وضعیت سفارش (نام تکراری)',
                [
                    'status_name' => $statusName
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'این وضعیت سفارش قبلاً ثبت شده است.',
            ], 409);
        }



        $result = execute_query("
        INSERT INTO order_statuses
        (
            status_name,
            is_active
        )
        VALUES (?, ?)
    ", [
            $statusName,
            $isActive
        ], true);



        if (!$result || empty($result['success'])) {


            LogService::create(
                'order_statuses',
                0,
                'خطا در ایجاد وضعیت سفارش',
                [
                    'status_name' => $statusName,
                    'is_active'   => $isActive
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'خطا در ایجاد وضعیت سفارش.',
            ], 500);
        }




        LogService::create(
            'order_statuses',
            $result['last_id'],
            'ایجاد وضعیت سفارش',
            [
                'status_name' => $statusName,
                'is_active'   => $isActive
            ]
        );



        json_response([
            'success' => true,
            'message' => 'وضعیت سفارش با موفقیت ایجاد شد.',
        ]);
    }




    private function updateOrderStatus(): void
    {
        $id         = $this->postInt('id');
        $statusName = $this->postString('status_name', true);
        $isActive   = $this->postStatus('is_active');



        $oldData = fetch_one("
        SELECT *
        FROM order_statuses
        WHERE id = ?
        LIMIT 1
    ", [
            $id
        ]);



        if (!$oldData) {


            LogService::update(
                'order_statuses',
                $id,
                'خطا در ویرایش وضعیت سفارش (یافت نشد)',
                null,
                [
                    'status_name' => $statusName,
                    'is_active'   => $isActive
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'وضعیت سفارش موردنظر یافت نشد.',
            ], 404);
        }




        $duplicate = fetch_one("
        SELECT id
        FROM order_statuses
        WHERE status_name = ?
        AND id <> ?
        LIMIT 1
    ", [
            $statusName,
            $id
        ]);



        if ($duplicate) {


            LogService::update(
                'order_statuses',
                $id,
                'خطا در ویرایش وضعیت سفارش (نام تکراری)',
                $oldData,
                [
                    'status_name' => $statusName,
                    'is_active'   => $isActive
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'وضعیت سفارشی با این نام قبلاً ثبت شده است.',
            ], 409);
        }




        $newData = [
            'status_name' => $statusName,
            'is_active'   => $isActive
        ];



        $result = execute_query("
        UPDATE order_statuses
        SET
            status_name = ?,
            is_active = ?
        WHERE id = ?
    ", [
            $statusName,
            $isActive,
            $id
        ]);




        if (!$result) {


            LogService::update(
                'order_statuses',
                $id,
                'خطا در ویرایش وضعیت سفارش',
                $oldData,
                $newData,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'خطا در ویرایش وضعیت سفارش.',
            ], 500);
        }




        LogService::update(
            'order_statuses',
            $id,
            'ویرایش وضعیت سفارش',
            $oldData,
            $newData
        );



        json_response([
            'success' => true,
            'message' => 'وضعیت سفارش با موفقیت ویرایش شد.',
        ]);
    }




    private function deleteOrderStatus(): void
    {
        $id = $this->postInt('id');



        $oldData = fetch_one("
        SELECT *
        FROM order_statuses
        WHERE id = ?
        LIMIT 1
    ", [
            $id
        ]);



        if (!$oldData) {


            LogService::delete(
                'order_statuses',
                $id,
                'خطا در حذف وضعیت سفارش (یافت نشد)',
                null,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'وضعیت سفارش موردنظر یافت نشد.',
            ], 404);
        }




        $used = fetch_one("
        SELECT id
        FROM orders_tb
        WHERE order_status_id = ?
        LIMIT 1
    ", [
            $id
        ]);



        if ($used) {


            LogService::delete(
                'order_statuses',
                $id,
                'خطا در حذف وضعیت سفارش (استفاده شده در سفارشات)',
                $oldData,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'این وضعیت سفارش در سفارشات استفاده شده و قابل حذف نیست.',
            ], 409);
        }




        $result = execute_query("
        DELETE FROM order_statuses
        WHERE id = ?
    ", [
            $id
        ]);




        if (!$result) {


            LogService::delete(
                'order_statuses',
                $id,
                'خطا در حذف وضعیت سفارش',
                $oldData,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'خطا در حذف وضعیت سفارش.',
            ], 500);
        }




        LogService::delete(
            'order_statuses',
            $id,
            'حذف وضعیت سفارش',
            $oldData
        );



        json_response([
            'success' => true,
            'message' => 'وضعیت سفارش با موفقیت حذف شد.',
        ]);
    }

    // private function createRegion(): void
    // {
    //     $name = $this->postString('name', true);
    //     $isActive = $this->postStatus('is_active');


    //     $exists = fetch_one("
    //     SELECT id
    //     FROM regions
    //     WHERE name = ?
    //     LIMIT 1
    // ", [$name]);


    //     if ($exists) {

    //         LogService::create(
    //             'regions',
    //             0,
    //             'خطا در ایجاد منطقه (نام تکراری)',
    //             [
    //                 'name' => $name
    //             ],
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'این منطقه قبلاً ثبت شده است.',
    //         ], 409);
    //     }


    //     $result = execute_query("
    //     INSERT INTO regions
    //     (
    //         name,
    //         is_active
    //     )
    //     VALUES (?, ?)
    // ", [
    //         $name,
    //         $isActive
    //     ], true);



    //     if (!$result || empty($result['success'])) {


    //         LogService::create(
    //             'regions',
    //             0,
    //             'خطا در ایجاد منطقه',
    //             [
    //                 'name' => $name,
    //                 'is_active' => $isActive
    //             ],
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'خطا در ایجاد منطقه.',
    //         ], 500);
    //     }



    //     LogService::create(
    //         'regions',
    //         $result['last_id'],
    //         'ایجاد منطقه',
    //         [
    //             'name' => $name,
    //             'is_active' => $isActive
    //         ]
    //     );



    //     json_response([
    //         'success' => true,
    //         'message' => 'منطقه با موفقیت ایجاد شد.',
    //     ]);
    // }
    // private function updateRegion(): void
    // {
    //     $id = $this->postInt('id');

    //     $name = $this->postString('name', true);

    //     $isActive = $this->postStatus('is_active');



    //     $oldData = fetch_one("
    //     SELECT *
    //     FROM regions
    //     WHERE id = ?
    //     LIMIT 1
    // ", [$id]);



    //     if (!$oldData) {


    //         LogService::update(
    //             'regions',
    //             $id,
    //             'خطا در ویرایش منطقه (یافت نشد)',
    //             null,
    //             null,
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'منطقه موردنظر یافت نشد.',
    //         ], 404);
    //     }



    //     $duplicate = fetch_one("
    //     SELECT id
    //     FROM regions
    //     WHERE name = ?
    //     AND id <> ?
    //     LIMIT 1
    // ", [
    //         $name,
    //         $id
    //     ]);



    //     if ($duplicate) {


    //         LogService::update(
    //             'regions',
    //             $id,
    //             'خطا در ویرایش منطقه (نام تکراری)',
    //             $oldData,
    //             [
    //                 'name' => $name,
    //                 'is_active' => $isActive
    //             ],
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'منطقه‌ای با این نام قبلاً ثبت شده است.',
    //         ], 409);
    //     }




    //     $newData = [

    //         'name' => $name,

    //         'is_active' => $isActive

    //     ];



    //     $result = execute_query("
    //     UPDATE regions
    //     SET
    //         name = ?,
    //         is_active = ?
    //     WHERE id = ?
    // ", [
    //         $name,
    //         $isActive,
    //         $id
    //     ]);




    //     if (!$result) {


    //         LogService::update(
    //             'regions',
    //             $id,
    //             'خطا در ویرایش منطقه',
    //             $oldData,
    //             $newData,
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'خطا در ویرایش منطقه.',
    //         ], 500);
    //     }




    //     LogService::update(
    //         'regions',
    //         $id,
    //         'ویرایش منطقه',
    //         $oldData,
    //         $newData
    //     );



    //     json_response([
    //         'success' => true,
    //         'message' => 'منطقه با موفقیت بروزرسانی شد.',
    //     ]);
    // }
    // private function deleteRegion(): void
    // {
    //     $id = $this->postInt('id');



    //     $oldData = fetch_one("
    //     SELECT *
    //     FROM regions
    //     WHERE id = ?
    //     LIMIT 1
    // ", [$id]);



    //     if (!$oldData) {


    //         LogService::delete(
    //             'regions',
    //             $id,
    //             'خطا در حذف منطقه (یافت نشد)',
    //             null,
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'منطقه موردنظر یافت نشد.',
    //         ], 404);
    //     }



    //     /*
    //     بررسی وجود شعب وابسته
    // */

    //     $hasBranch = fetch_one("
    //     SELECT id
    //     FROM branches
    //     WHERE region_id = ?
    //     LIMIT 1
    // ", [
    //         $id
    //     ]);



    //     if ($hasBranch) {


    //         LogService::delete(
    //             'regions',
    //             $id,
    //             'خطا در حذف منطقه (دارای شعبه)',
    //             $oldData,
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'این منطقه دارای شعبه است و قابل حذف نیست.',
    //         ], 409);
    //     }




    //     $result = execute_query("
    //     DELETE FROM regions
    //     WHERE id = ?
    // ", [
    //         $id
    //     ]);



    //     if (!$result) {


    //         LogService::delete(
    //             'regions',
    //             $id,
    //             'خطا در حذف منطقه',
    //             $oldData,
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'خطا در حذف منطقه.',
    //         ], 500);
    //     }




    //     LogService::delete(
    //         'regions',
    //         $id,
    //         'حذف منطقه',
    //         $oldData
    //     );



    //     json_response([
    //         'success' => true,
    //         'message' => 'منطقه با موفقیت حذف شد.',
    //     ]);
    // }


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

    private const VISIT_LOOKUPS = [
        'reason' => ['table' => 'visit_reasons', 'column' => 'reason_name', 'fk' => 'visit_reason_id', 'label' => 'دلیل مراجعه'],
        'result' => ['table' => 'visit_results', 'column' => 'result_name', 'fk' => 'visit_result_id', 'label' => 'نتیجه مراجعه'],
    ];

    private function visitLookup(): array
    {
        $key = $this->postString('lookup', true);
        if (!isset(self::VISIT_LOOKUPS[$key])) {
            json_response(['success' => false, 'message' => 'نوع فهرست نامعتبر است.'], 422);
        }
        return self::VISIT_LOOKUPS[$key];
    }

    private function visitLookupName(): string
    {
        $name = trim($this->postString('name', true));
        if ($name === '' || mb_strlen($name) > 150) {
            json_response(['success' => false, 'message' => 'عنوان الزامی است (حداکثر ۱۵۰ کاراکتر).'], 422);
        }
        return $name;
    }

    /** تنظیم فعال/ضروری بودن فیلدهای اختیاری فرم مشتری */
    private function saveCustomerFormFields(): void
    {
        require_once BASE_PATH . '/app/services/CustomerFormFields.php';
        $fields = $_POST['fields'] ?? [];
        CustomerFormFields::save(is_array($fields) ? $fields : [], (int)($_SESSION['user_id'] ?? 0));
        json_response(['success' => true, 'message' => 'تنظیمات فیلدهای فرم مشتری ذخیره شد.']);
    }

    private function storeVisitLookup(): void
    {
        $lookup = $this->visitLookup();
        $name = $this->visitLookupName();
        $isActive = $this->postStatus('is_active');
        $sortOrder = $this->postInt('sort_order') ?: 100;

        if (fetch_one("SELECT id FROM {$lookup['table']} WHERE {$lookup['column']} = ? LIMIT 1", [$name])) {
            json_response(['success' => false, 'message' => $lookup['label'] . ' با این عنوان قبلاً ثبت شده است.'], 409);
        }

        $result = execute_query(
            "INSERT INTO {$lookup['table']} ({$lookup['column']}, is_active, sort_order) VALUES (?, ?, ?)",
            [$name, $isActive, $sortOrder],
            true
        );
        if (!$result || empty($result['success'])) {
            json_response(['success' => false, 'message' => 'خطا در ثبت ' . $lookup['label'] . '.'], 500);
        }

        LogService::create($lookup['table'], (int)$result['last_id'], 'ایجاد ' . $lookup['label'], [
            'name' => $name, 'is_active' => $isActive, 'sort_order' => $sortOrder,
        ]);
        json_response(['success' => true, 'message' => $lookup['label'] . ' ثبت شد.']);
    }

    private function updateVisitLookup(): void
    {
        $lookup = $this->visitLookup();
        $id = $this->postInt('id');
        $name = $this->visitLookupName();
        $isActive = $this->postStatus('is_active');
        $sortOrder = $this->postInt('sort_order') ?: 100;

        $old = fetch_one("SELECT * FROM {$lookup['table']} WHERE id = ? LIMIT 1", [$id]);
        if (!$old) {
            json_response(['success' => false, 'message' => 'مورد موردنظر یافت نشد.'], 404);
        }
        if (fetch_one("SELECT id FROM {$lookup['table']} WHERE {$lookup['column']} = ? AND id <> ? LIMIT 1", [$name, $id])) {
            json_response(['success' => false, 'message' => $lookup['label'] . ' با این عنوان قبلاً ثبت شده است.'], 409);
        }

        $result = execute_query(
            "UPDATE {$lookup['table']} SET {$lookup['column']} = ?, is_active = ?, sort_order = ? WHERE id = ?",
            [$name, $isActive, $sortOrder, $id]
        );
        if (!$result) {
            json_response(['success' => false, 'message' => 'خطا در ویرایش ' . $lookup['label'] . '.'], 500);
        }

        LogService::update($lookup['table'], $id, 'ویرایش ' . $lookup['label'], $old, [
            $lookup['column'] => $name, 'is_active' => $isActive, 'sort_order' => $sortOrder,
        ]);
        json_response(['success' => true, 'message' => $lookup['label'] . ' ویرایش شد.']);
    }

    private function deleteVisitLookup(): void
    {
        $lookup = $this->visitLookup();
        $id = $this->postInt('id');

        $old = fetch_one("SELECT * FROM {$lookup['table']} WHERE id = ? LIMIT 1", [$id]);
        if (!$old) {
            json_response(['success' => false, 'message' => 'مورد موردنظر یافت نشد.'], 404);
        }

        $used = fetch_one("SELECT COUNT(*) AS n FROM customers_tb WHERE {$lookup['fk']} = ?", [$id]);
        if ((int)($used['n'] ?? 0) > 0) {
            json_response([
                'success' => false,
                'message' => 'این مورد برای ' . (int)$used['n'] . ' مشتری ثبت شده است؛ به‌جای حذف، آن را غیرفعال کنید.',
            ], 409);
        }

        $result = execute_query("DELETE FROM {$lookup['table']} WHERE id = ?", [$id]);
        if (!$result) {
            json_response(['success' => false, 'message' => 'خطا در حذف ' . $lookup['label'] . '.'], 500);
        }

        LogService::delete($lookup['table'], $id, 'حذف ' . $lookup['label'], $old);
        json_response(['success' => true, 'message' => $lookup['label'] . ' حذف شد.']);
    }
}
