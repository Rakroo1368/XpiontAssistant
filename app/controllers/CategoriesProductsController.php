<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';




class CategoriesProductsController
{

    public function index()
    {

        require_login();
        abort_if_cannot([
            'data_managment',
        ]);


        $user_id = $_SESSION['user_id'];

        $user_info = current_user();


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



        /* ======================
           متغیرهای View
        ====================== */

        $NAV = "مدیریت دسته‌بندی‌ها و محصولات";
        include BASE_PATH . '/app/views/users/CategoriesProducts.php';
    }

    private const ACTIONS = [

        /*
    ==========================================
    Import from exel
    ==========================================
    */
        'products_import_excel' => [
            'method' => 'importProductsExcel',
            'permission' => 'data_managment',
        ],



        /*
    ==========================================
    Categories
    ==========================================
    */

        'categories_store' => [
            'method' => 'createCategory',
            'permission' => 'data_managment',
        ],

        'categories_update' => [
            'method' => 'updateCategory',
            'permission' => 'data_managment',
        ],

        'categories_delete' => [
            'method' => 'deleteCategory',
            'permission' => 'data_managment',
        ],


        /*
    ==========================================
    Products
    ==========================================
    */

        'products_store' => [
            'method' => 'createProduct',
            'permission' => 'data_managment',
        ],

        'products_update' => [
            'method' => 'updateProduct',
            'permission' => 'data_managment',
        ],

        'products_delete' => [
            'method' => 'deleteProduct',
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

    private function importProductsExcel(): void
    {

        require_once BASE_PATH . '/app/Libraries/SimpleXLSX.php';

        if (empty($_FILES['excel_file']['tmp_name'])) {
            json_response([
                'success' => false,
                'message' => 'فایل اکسل انتخاب نشده است.'
            ], 422);
        }

        $xlsx = \Shuchkin\SimpleXLSX::parse($_FILES['excel_file']['tmp_name']);
        if (!$xlsx) {
            json_response([
                'success' => false,
                'message' => 'خطا در خواندن فایل اکسل.'
            ], 422);
        }

        $rows = $xlsx->rows();

        if (count($rows) < 2) {
            json_response([
                'success' => false,
                'message' => 'فایل اکسل فاقد اطلاعات است.'
            ], 422);
        }

        $headers = array_map(
            static fn($v) => strtolower(trim($v)),
            $rows[0]
        );

        $categoryKeyIndex = array_search('category_key', $headers, true);
        $productNameIndex = array_search('product_name', $headers, true);
        $descriptionIndex = array_search('product_description', $headers, true);

        if (
            $categoryKeyIndex === false ||
            $productNameIndex === false ||
            $descriptionIndex === false
        ) {
            json_response([
                'success' => false,
                'message' => 'ساختار فایل اکسل صحیح نیست.'
            ], 422);
        }

        $createdCategories = 0;
        $createdProducts   = 0;
        $duplicateProducts = 0;
        $errors            = [];

        foreach (array_slice($rows, 1) as $rowNumber => $row) {

            $categoryKey = trim($row[$categoryKeyIndex] ?? '');
            $productName = trim($row[$productNameIndex] ?? '');
            $description = trim($row[$descriptionIndex] ?? '');

            if ($categoryKey === '' || $productName === '') {

                $errors[] = "ردیف " . ($rowNumber + 2) . " : اطلاعات ناقص است.";

                continue;
            }

            $category = fetch_one(
                "
            SELECT id
            FROM categories
            WHERE category_key = ?
            ",
                [$categoryKey]
            );

            if ($category) {

                $categoryId = (int)$category['id'];
            } else {

                $insertCategory = execute_query(
                    "
                INSERT INTO categories
                (
                    category_name,
                    category_key,
                    is_active
                )
                VALUES
                (
                    ?,
                    ?,
                    0
                )
                ",
                    [
                        $categoryKey,
                        $categoryKey
                    ],
                    true
                );

                if (!$insertCategory['success']) {

                    $errors[] = "ردیف " . ($rowNumber + 2) . " : خطا در ایجاد دسته.";

                    continue;
                }

                $categoryId = (int)$insertCategory['last_id'];

                $createdCategories++;
            }

            $duplicate = fetch_one(
                "
            SELECT id
            FROM products
            WHERE product_name = ?
            ",
                [$productName]
            );

            if ($duplicate) {

                $duplicateProducts++;

                continue;
            }

            $insertProduct = execute_query(
                "
            INSERT INTO products
            (
                product_name,
                product_description,
                category_id,
                is_active
            )
            VALUES
            (
                ?,
                ?,
                ?,
                1
            )
            ",
                [
                    $productName,
                    $description,
                    $categoryId
                ]
            );

            if (!$insertProduct['success']) {

                $errors[] = "ردیف " . ($rowNumber + 2) . " : خطا در ثبت محصول.";

                continue;
            }

            $createdProducts++;
        }
        $status = empty($errors)
            ? 'success'
            : (
                $createdProducts > 0 || $createdCategories > 0
                ? 'warning'
                : 'failed'
            );

        LogService::create(
            'products',
            0,
            'ایمپورت محصولات از فایل اکسل',
            [
                'created_categories' => $createdCategories,
                'created_products'   => $createdProducts,
                'duplicate_products' => $duplicateProducts,
                'error_count'        => count($errors),
                'errors'             => $errors
            ],
            $status
        );
        json_response([
            'success' => true,
            'message' => 'عملیات با موفقیت انجام شد.',
            'data' => [
                'created_categories' => $createdCategories,
                'created_products'   => $createdProducts,
                'duplicate_products' => $duplicateProducts,
                'errors'             => $errors
            ]
        ]);

        // تمام کد تابع


    }
    private function createCategory(): void
    {
        $categoryName = $this->postString('category_name', true);
        $categoryKey  = $this->postString('category_key', true);
        $isActive     = $this->postStatus('is_active');


        /*
    =====================================
    بررسی تکراری بودن نام
    =====================================
    */

        $exists = fetch_one("
        SELECT id
        FROM categories
        WHERE category_name = ?
        LIMIT 1
    ", [
            $categoryName
        ]);


        if ($exists) {

            LogService::create(
                'categories',
                0,
                'خطا در ایجاد دسته محصول (نام تکراری)',
                [
                    'category_name' => $categoryName
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'دسته‌ای با این نام قبلاً ثبت شده است.',
            ], 409);
        }



        /*
    =====================================
    بررسی تکراری بودن کلید
    =====================================
    */

        $keyExists = fetch_one("
        SELECT id
        FROM categories
        WHERE category_key = ?
        LIMIT 1
    ", [
            $categoryKey
        ]);


        if ($keyExists) {

            json_response([
                'success' => false,
                'message' => 'کلید دسته محصول قبلاً استفاده شده است.',
            ], 409);
        }



        $result = execute_query("
        INSERT INTO categories
        (
            category_name,
            category_key,
            is_active
        )
        VALUES (?, ?, ?)
    ", [
            $categoryName,
            $categoryKey,
            $isActive
        ], true);



        if (!$result || empty($result['success'])) {


            LogService::create(
                'categories',
                0,
                'خطا در ایجاد دسته محصول',
                [
                    'category_name' => $categoryName,
                    'category_key'  => $categoryKey,
                    'is_active'     => $isActive
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'خطا در ایجاد دسته محصول.',
            ], 500);
        }



        LogService::create(
            'categories',
            $result['last_id'],
            'ایجاد دسته محصول',
            [
                'category_name' => $categoryName,
                'category_key'  => $categoryKey,
                'is_active'     => $isActive
            ]
        );



        json_response([
            'success' => true,
            'message' => 'دسته محصول با موفقیت ایجاد شد.',
        ]);
    }




    private function updateCategory(): void
    {
        $id           = $this->postInt('id');
        $categoryName = $this->postString('category_name', true);
        $categoryKey  = $this->postString('category_key', true);
        $isActive     = $this->postStatus('is_active');



        /*
    =====================================
    دریافت اطلاعات قبلی
    =====================================
    */

        $oldData = fetch_one("
        SELECT *
        FROM categories
        WHERE id = ?
        LIMIT 1
    ", [
            $id
        ]);



        if (!$oldData) {

            json_response([
                'success' => false,
                'message' => 'دسته محصول موردنظر یافت نشد.',
            ], 404);
        }



        /*
    =====================================
    بررسی نام تکراری
    =====================================
    */

        $duplicateName = fetch_one("
        SELECT id
        FROM categories
        WHERE category_name = ?
        AND id <> ?
        LIMIT 1
    ", [
            $categoryName,
            $id
        ]);



        if ($duplicateName) {


            LogService::update(
                'categories',
                $id,
                'خطا در ویرایش دسته محصول (نام تکراری)',
                $oldData,
                [
                    'category_name' => $categoryName
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'دسته‌ای با این نام وجود دارد.',
            ], 409);
        }




        /*
    =====================================
    بررسی کلید تکراری
    =====================================
    */

        $duplicateKey = fetch_one("
        SELECT id
        FROM categories
        WHERE category_key = ?
        AND id <> ?
        LIMIT 1
    ", [
            $categoryKey,
            $id
        ]);



        if ($duplicateKey) {


            json_response([
                'success' => false,
                'message' => 'کلید دسته محصول قبلاً استفاده شده است.',
            ], 409);
        }




        $newData = [

            'category_name' => $categoryName,
            'category_key'  => $categoryKey,
            'is_active'     => $isActive

        ];



        $result = execute_query("
        UPDATE categories
        SET

            category_name = ?,
            category_key  = ?,
            is_active     = ?

        WHERE id = ?

    ", [

            $categoryName,
            $categoryKey,
            $isActive,
            $id

        ]);




        if (!$result) {


            LogService::update(
                'categories',
                $id,
                'خطا در ویرایش دسته محصول',
                $oldData,
                $newData,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'خطا در ویرایش دسته محصول.',
            ], 500);
        }




        LogService::update(
            'categories',
            $id,
            'ویرایش دسته محصول',
            $oldData,
            $newData
        );



        json_response([
            'success' => true,
            'message' => 'دسته محصول با موفقیت بروزرسانی شد.',
        ]);
    }





    private function deleteCategory(): void
    {
        $id = $this->postInt('id');



        /*
    =====================================
    اطلاعات قبلی
    =====================================
    */

        $oldData = fetch_one("
        SELECT *
        FROM categories
        WHERE id = ?
        LIMIT 1
    ", [
            $id
        ]);



        if (!$oldData) {


            json_response([
                'success' => false,
                'message' => 'دسته محصول یافت نشد.',
            ], 404);
        }



        /*
    =====================================
    بررسی وابستگی محصول
    =====================================
    */

        $hasProducts = fetch_one("
        SELECT id
        FROM products
        WHERE category_id = ?
        LIMIT 1
    ", [
            $id
        ]);



        if ($hasProducts) {


            LogService::delete(
                'categories',
                $id,
                'خطا در حذف دسته محصول (دارای محصول)',
                $oldData,
                'fail'
            );



            json_response([
                'success' => false,
                'message' => 'این دسته دارای محصول است و قابل حذف نیست.',
            ], 409);
        }




        $result = execute_query("
        DELETE FROM categories
        WHERE id = ?
    ", [
            $id
        ]);



        if (!$result) {


            LogService::delete(
                'categories',
                $id,
                'خطا در حذف دسته محصول',
                $oldData,
                'fail'
            );



            json_response([
                'success' => false,
                'message' => 'خطا در حذف دسته محصول.',
            ], 500);
        }




        LogService::delete(
            'categories',
            $id,
            'حذف دسته محصول',
            $oldData
        );



        json_response([
            'success' => true,
            'message' => 'دسته محصول با موفقیت حذف شد.',
        ]);
    }

    private function createProduct(): void
    {
        $productName        = $this->postString('product_name', true);
        $productDescription = $this->postString('product_description');
        $categoryId         = $this->postInt('category_id', false) ?: null;
        $isActive           = $this->postStatus('is_active');


        /*
    =====================================
    بررسی تکراری بودن نام محصول
    =====================================
    */

        $exists = fetch_one("
        SELECT id
        FROM products
        WHERE product_name = ?
        LIMIT 1
    ", [
            $productName
        ]);


        if ($exists) {

            LogService::create(
                'products',
                0,
                'خطا در ایجاد محصول (نام تکراری)',
                [
                    'product_name' => $productName
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'محصولی با این نام قبلاً ثبت شده است.',
            ], 409);
        }



        /*
    =====================================
    بررسی دسته محصول
    =====================================
    */

        if ($categoryId) {

            $category = fetch_one("
            SELECT id
            FROM categories
            WHERE id = ?
            LIMIT 1
        ", [
                $categoryId
            ]);


            if (!$category) {

                json_response([
                    'success' => false,
                    'message' => 'دسته محصول انتخاب شده معتبر نیست.',
                ], 422);
            }
        }



        $result = execute_query("
        INSERT INTO products
        (
            product_name,
            product_description,
            category_id,
            is_active
        )
        VALUES (?, ?, ?, ?)
    ", [
            $productName,
            $productDescription,
            $categoryId,
            $isActive
        ], true);



        if (!$result || empty($result['success'])) {


            LogService::create(
                'products',
                0,
                'خطا در ایجاد محصول',
                [
                    'product_name' => $productName,
                    'category_id'  => $categoryId,
                    'is_active'    => $isActive
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'خطا در ایجاد محصول.',
            ], 500);
        }



        LogService::create(
            'products',
            $result['last_id'],
            'ایجاد محصول',
            [
                'product_name'        => $productName,
                'product_description' => $productDescription,
                'category_id'         => $categoryId,
                'is_active'           => $isActive
            ]
        );


        json_response([
            'success' => true,
            'message' => 'محصول با موفقیت ایجاد شد.',
        ]);
    }





    private function updateProduct(): void
    {
        $id                 = $this->postInt('id');
        $productName        = $this->postString('product_name', true);
        $productDescription = $this->postString('product_description');
        $categoryId         = $this->postInt('category_id', false) ?: null;
        $isActive           = $this->postStatus('is_active');



        $oldData = fetch_one("
        SELECT *
        FROM products
        WHERE id = ?
        LIMIT 1
    ", [
            $id
        ]);



        if (!$oldData) {

            json_response([
                'success' => false,
                'message' => 'محصول موردنظر یافت نشد.',
            ], 404);
        }



        /*
    =====================================
    بررسی نام تکراری
    =====================================
    */

        $duplicate = fetch_one("
        SELECT id
        FROM products
        WHERE product_name = ?
        AND id <> ?
        LIMIT 1
    ", [
            $productName,
            $id
        ]);



        if ($duplicate) {


            LogService::update(
                'products',
                $id,
                'خطا در ویرایش محصول (نام تکراری)',
                $oldData,
                [
                    'product_name' => $productName
                ],
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'محصولی با این نام وجود دارد.',
            ], 409);
        }



        if ($categoryId) {

            $category = fetch_one("
            SELECT id
            FROM categories
            WHERE id = ?
            LIMIT 1
        ", [
                $categoryId
            ]);


            if (!$category) {

                json_response([
                    'success' => false,
                    'message' => 'دسته محصول معتبر نیست.',
                ], 422);
            }
        }



        $newData = [

            'product_name'        => $productName,
            'product_description' => $productDescription,
            'category_id'         => $categoryId,
            'is_active'           => $isActive

        ];



        $result = execute_query("
        UPDATE products
        SET

            product_name = ?,
            product_description = ?,
            category_id = ?,
            is_active = ?

        WHERE id = ?

    ", [

            $productName,
            $productDescription,
            $categoryId,
            $isActive,
            $id

        ]);



        if (!$result) {


            LogService::update(
                'products',
                $id,
                'خطا در ویرایش محصول',
                $oldData,
                $newData,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'خطا در ویرایش محصول.',
            ], 500);
        }



        LogService::update(
            'products',
            $id,
            'ویرایش محصول',
            $oldData,
            $newData
        );



        json_response([
            'success' => true,
            'message' => 'محصول با موفقیت ویرایش شد.',
        ]);
    }





    private function deleteProduct(): void
    {
        $id = $this->postInt('id');


        $oldData = fetch_one("
        SELECT *
        FROM products
        WHERE id = ?
        LIMIT 1
    ", [
            $id
        ]);


        if (!$oldData) {

            json_response([
                'success' => false,
                'message' => 'محصول موردنظر یافت نشد.',
            ], 404);
        }



        /*
    =====================================
    بررسی استفاده در سفارشات
    =====================================
    */

        $hasOrders = fetch_one("
        SELECT id
        FROM orders_tb
        WHERE product_ids LIKE ?
        LIMIT 1
    ", [
            "%|{$id}|%"
        ]);



        if ($hasOrders) {


            LogService::delete(
                'products',
                $id,
                'خطا در حذف محصول (دارای سفارش)',
                $oldData,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'این محصول در سفارشات استفاده شده و قابل حذف نیست.',
            ], 409);
        }



        /*
    =====================================
    حذف محصول
    =====================================
    */

        $result = execute_query("
        DELETE FROM products
        WHERE id = ?
    ", [
            $id
        ]);



        if (!$result) {


            LogService::delete(
                'products',
                $id,
                'خطا در حذف محصول',
                $oldData,
                'fail'
            );


            json_response([
                'success' => false,
                'message' => 'خطا در حذف محصول.',
            ], 500);
        }



        LogService::delete(
            'products',
            $id,
            'حذف محصول',
            $oldData
        );



        json_response([
            'success' => true,
            'message' => 'محصول با موفقیت حذف شد.',
        ]);
    }

    // private function createInformationSource(): void
    // {
    //     $sourceName = $this->postString('source_name', true);
    //     $isActive   = $this->postStatus('is_active');


    //     $exists = fetch_one("
    //     SELECT id
    //     FROM information_sources
    //     WHERE source_name = ?
    //     LIMIT 1
    // ", [
    //         $sourceName
    //     ]);


    //     if ($exists) {

    //         LogService::create(
    //             'information_sources',
    //             0,
    //             'خطا در ایجاد منبع اطلاعات (نام تکراری)',
    //             [
    //                 'source_name' => $sourceName
    //             ],
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'این منبع اطلاعات قبلاً ثبت شده است.',
    //         ], 409);
    //     }



    //     $result = execute_query("
    //     INSERT INTO information_sources
    //     (
    //         source_name,
    //         is_active
    //     )
    //     VALUES (?, ?)
    // ", [
    //         $sourceName,
    //         $isActive
    //     ], true);



    //     if (!$result || empty($result['success'])) {


    //         LogService::create(
    //             'information_sources',
    //             0,
    //             'خطا در ایجاد منبع اطلاعات',
    //             [
    //                 'source_name' => $sourceName,
    //                 'is_active'   => $isActive
    //             ],
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'خطا در ایجاد منبع اطلاعات.',
    //         ], 500);
    //     }



    //     LogService::create(
    //         'information_sources',
    //         $result['last_id'],
    //         'ایجاد منبع اطلاعات',
    //         [
    //             'source_name' => $sourceName,
    //             'is_active'   => $isActive
    //         ]
    //     );


    //     json_response([
    //         'success' => true,
    //         'message' => 'منبع اطلاعات با موفقیت ایجاد شد.',
    //     ]);
    // }
    // private function updateInformationSource(): void
    // {
    //     $id         = $this->postInt('id');
    //     $sourceName = $this->postString('source_name', true);
    //     $isActive   = $this->postStatus('is_active');



    //     $oldData = fetch_one("
    //     SELECT *
    //     FROM information_sources
    //     WHERE id = ?
    //     LIMIT 1
    // ", [
    //         $id
    //     ]);



    //     if (!$oldData) {


    //         LogService::update(
    //             'information_sources',
    //             $id,
    //             'خطا در ویرایش منبع اطلاعات (یافت نشد)',
    //             null,
    //             [
    //                 'source_name' => $sourceName,
    //                 'is_active'   => $isActive
    //             ],
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'منبع اطلاعات موردنظر یافت نشد.',
    //         ], 404);
    //     }




    //     $duplicate = fetch_one("
    //     SELECT id
    //     FROM information_sources
    //     WHERE source_name = ?
    //     AND id <> ?
    //     LIMIT 1
    // ", [
    //         $sourceName,
    //         $id
    //     ]);



    //     if ($duplicate) {


    //         LogService::update(
    //             'information_sources',
    //             $id,
    //             'خطا در ویرایش منبع اطلاعات (نام تکراری)',
    //             $oldData,
    //             [
    //                 'source_name' => $sourceName,
    //                 'is_active'   => $isActive
    //             ],
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'منبع اطلاعاتی با این نام قبلاً ثبت شده است.',
    //         ], 409);
    //     }




    //     $newData = [
    //         'source_name' => $sourceName,
    //         'is_active'   => $isActive
    //     ];



    //     $result = execute_query("
    //     UPDATE information_sources
    //     SET
    //         source_name = ?,
    //         is_active = ?
    //     WHERE id = ?
    // ", [
    //         $sourceName,
    //         $isActive,
    //         $id
    //     ]);




    //     if (!$result) {


    //         LogService::update(
    //             'information_sources',
    //             $id,
    //             'خطا در ویرایش منبع اطلاعات',
    //             $oldData,
    //             $newData,
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'خطا در ویرایش منبع اطلاعات.',
    //         ], 500);
    //     }




    //     LogService::update(
    //         'information_sources',
    //         $id,
    //         'ویرایش منبع اطلاعات',
    //         $oldData,
    //         $newData
    //     );



    //     json_response([
    //         'success' => true,
    //         'message' => 'منبع اطلاعات با موفقیت ویرایش شد.',
    //     ]);
    // }
    // private function deleteInformationSource(): void
    // {
    //     $id = $this->postInt('id');



    //     $oldData = fetch_one("
    //     SELECT *
    //     FROM information_sources
    //     WHERE id = ?
    //     LIMIT 1
    // ", [
    //         $id
    //     ]);



    //     if (!$oldData) {


    //         LogService::delete(
    //             'information_sources',
    //             $id,
    //             'خطا در حذف منبع اطلاعات (یافت نشد)',
    //             null,
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'منبع اطلاعات موردنظر یافت نشد.',
    //         ], 404);
    //     }




    //     $result = execute_query("
    //     DELETE FROM information_sources
    //     WHERE id = ?
    // ", [
    //         $id
    //     ]);




    //     if (!$result) {


    //         LogService::delete(
    //             'information_sources',
    //             $id,
    //             'خطا در حذف منبع اطلاعات',
    //             $oldData,
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'خطا در حذف منبع اطلاعات.',
    //         ], 500);
    //     }




    //     LogService::delete(
    //         'information_sources',
    //         $id,
    //         'حذف منبع اطلاعات',
    //         $oldData
    //     );



    //     json_response([
    //         'success' => true,
    //         'message' => 'منبع اطلاعات با موفقیت حذف شد.',
    //     ]);
    // }
    // private function createOrderStatus(): void
    // {
    //     $statusName = $this->postString('status_name', true);
    //     $isActive   = $this->postStatus('is_active');


    //     $exists = fetch_one("
    //     SELECT id
    //     FROM order_statuses
    //     WHERE status_name = ?
    //     LIMIT 1
    // ", [
    //         $statusName
    //     ]);


    //     if ($exists) {

    //         LogService::create(
    //             'order_statuses',
    //             0,
    //             'خطا در ایجاد وضعیت سفارش (نام تکراری)',
    //             [
    //                 'status_name' => $statusName
    //             ],
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'این وضعیت سفارش قبلاً ثبت شده است.',
    //         ], 409);
    //     }



    //     $result = execute_query("
    //     INSERT INTO order_statuses
    //     (
    //         status_name,
    //         is_active
    //     )
    //     VALUES (?, ?)
    // ", [
    //         $statusName,
    //         $isActive
    //     ], true);



    //     if (!$result || empty($result['success'])) {


    //         LogService::create(
    //             'order_statuses',
    //             0,
    //             'خطا در ایجاد وضعیت سفارش',
    //             [
    //                 'status_name' => $statusName,
    //                 'is_active'   => $isActive
    //             ],
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'خطا در ایجاد وضعیت سفارش.',
    //         ], 500);
    //     }




    //     LogService::create(
    //         'order_statuses',
    //         $result['last_id'],
    //         'ایجاد وضعیت سفارش',
    //         [
    //             'status_name' => $statusName,
    //             'is_active'   => $isActive
    //         ]
    //     );



    //     json_response([
    //         'success' => true,
    //         'message' => 'وضعیت سفارش با موفقیت ایجاد شد.',
    //     ]);
    // }
    // private function updateOrderStatus(): void
    // {
    //     $id         = $this->postInt('id');
    //     $statusName = $this->postString('status_name', true);
    //     $isActive   = $this->postStatus('is_active');



    //     $oldData = fetch_one("
    //     SELECT *
    //     FROM order_statuses
    //     WHERE id = ?
    //     LIMIT 1
    // ", [
    //         $id
    //     ]);



    //     if (!$oldData) {


    //         LogService::update(
    //             'order_statuses',
    //             $id,
    //             'خطا در ویرایش وضعیت سفارش (یافت نشد)',
    //             null,
    //             [
    //                 'status_name' => $statusName,
    //                 'is_active'   => $isActive
    //             ],
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'وضعیت سفارش موردنظر یافت نشد.',
    //         ], 404);
    //     }




    //     $duplicate = fetch_one("
    //     SELECT id
    //     FROM order_statuses
    //     WHERE status_name = ?
    //     AND id <> ?
    //     LIMIT 1
    // ", [
    //         $statusName,
    //         $id
    //     ]);



    //     if ($duplicate) {


    //         LogService::update(
    //             'order_statuses',
    //             $id,
    //             'خطا در ویرایش وضعیت سفارش (نام تکراری)',
    //             $oldData,
    //             [
    //                 'status_name' => $statusName,
    //                 'is_active'   => $isActive
    //             ],
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'وضعیت سفارشی با این نام قبلاً ثبت شده است.',
    //         ], 409);
    //     }




    //     $newData = [
    //         'status_name' => $statusName,
    //         'is_active'   => $isActive
    //     ];



    //     $result = execute_query("
    //     UPDATE order_statuses
    //     SET
    //         status_name = ?,
    //         is_active = ?
    //     WHERE id = ?
    // ", [
    //         $statusName,
    //         $isActive,
    //         $id
    //     ]);




    //     if (!$result) {


    //         LogService::update(
    //             'order_statuses',
    //             $id,
    //             'خطا در ویرایش وضعیت سفارش',
    //             $oldData,
    //             $newData,
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'خطا در ویرایش وضعیت سفارش.',
    //         ], 500);
    //     }




    //     LogService::update(
    //         'order_statuses',
    //         $id,
    //         'ویرایش وضعیت سفارش',
    //         $oldData,
    //         $newData
    //     );



    //     json_response([
    //         'success' => true,
    //         'message' => 'وضعیت سفارش با موفقیت ویرایش شد.',
    //     ]);
    // }
    // private function deleteOrderStatus(): void
    // {
    //     $id = $this->postInt('id');



    //     $oldData = fetch_one("
    //     SELECT *
    //     FROM order_statuses
    //     WHERE id = ?
    //     LIMIT 1
    // ", [
    //         $id
    //     ]);



    //     if (!$oldData) {


    //         LogService::delete(
    //             'order_statuses',
    //             $id,
    //             'خطا در حذف وضعیت سفارش (یافت نشد)',
    //             null,
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'وضعیت سفارش موردنظر یافت نشد.',
    //         ], 404);
    //     }




    //     $used = fetch_one("
    //     SELECT id
    //     FROM orders_tb
    //     WHERE order_status_id = ?
    //     LIMIT 1
    // ", [
    //         $id
    //     ]);



    //     if ($used) {


    //         LogService::delete(
    //             'order_statuses',
    //             $id,
    //             'خطا در حذف وضعیت سفارش (استفاده شده در سفارشات)',
    //             $oldData,
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'این وضعیت سفارش در سفارشات استفاده شده و قابل حذف نیست.',
    //         ], 409);
    //     }




    //     $result = execute_query("
    //     DELETE FROM order_statuses
    //     WHERE id = ?
    // ", [
    //         $id
    //     ]);




    //     if (!$result) {


    //         LogService::delete(
    //             'order_statuses',
    //             $id,
    //             'خطا در حذف وضعیت سفارش',
    //             $oldData,
    //             'fail'
    //         );


    //         json_response([
    //             'success' => false,
    //             'message' => 'خطا در حذف وضعیت سفارش.',
    //         ], 500);
    //     }




    //     LogService::delete(
    //         'order_statuses',
    //         $id,
    //         'حذف وضعیت سفارش',
    //         $oldData
    //     );



    //     json_response([
    //         'success' => true,
    //         'message' => 'وضعیت سفارش با موفقیت حذف شد.',
    //     ]);
    // }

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
}
