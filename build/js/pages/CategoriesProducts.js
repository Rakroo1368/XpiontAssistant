/***************************************************************************
 * CategoriesProducts Data Management
 ***************************************************************************/

const targetPhpFile = '/categories-products/ajax-handler';


/***************************************************************************
 * Categories
 ***************************************************************************/

const CATEGORY_OPERATIONS = {
    CREATE: 'categories_store',
    UPDATE: 'categories_update',
    DELETE: 'categories_delete',
};

(function () {

    const categoryModal =
        new bootstrap.Modal(document.getElementById('categoryModal'));

    const categoryForm =
        document.getElementById('categoryForm');

    const categoryId =
        document.getElementById('categoryId');

    const categoryName =
        document.getElementById('categoryName');

    const categoryKey =
        document.getElementById('categoryKey');

    const categoryIsActive =
        document.getElementById('categoryStatus');

    const categoryModalTitle =
        document.getElementById('categoryModalTitle');

    const categorySubmitBtn =
        document.getElementById('categorySubmitBtn');


    /*
    ===========================================
    Helpers
    ===========================================
    */

    function resetCategoryForm() {

        categoryForm.reset();

        categoryId.value = '';

        categoryIsActive.checked = true;

    }

    function fillCategoryForm(category) {

        categoryId.value =
            category.id ?? '';

        categoryName.value =
            category.category_name ?? '';

        categoryKey.value =
            category.category_key ?? '';

        categoryIsActive.checked =
            parseInt(category.is_active, 10) === 1;

    }

    async function submitCategory(operation) {

        const formData =
            createFormData(categoryForm);

        const result =
            await Ajax.send(
                targetPhpFile,
                operation,
                formData
            );

        handleAjaxResult(
            result,
            categoryModal
        );

    }

    async function deleteCategory(id, name) {

        const confirmResult =
            await confirmAction(
                `آیا از حذف گروه محصول "${name}" مطمئن هستید؟`
            );

        if (!confirmResult.isConfirmed) {
            return;
        }

        const formData =
            createFormData({
                id
            });

        const result =
            await Ajax.send(
                targetPhpFile,
                CATEGORY_OPERATIONS.DELETE,
                formData
            );

        handleAjaxResult(result);

    }


    /*
    ===========================================
    Events
    ===========================================
    */

    document.addEventListener('click', function (e) {

        /*
        -------------------------
        Create
        -------------------------
        */

        let btn =
            e.target.closest('[data-mode="create"]');

        if (
            btn &&
            btn.dataset.bsTarget === '#categoryModal'
        ) {

            resetCategoryForm();

            categoryModalTitle.textContent =
                'ایجاد گروه محصول';

            categorySubmitBtn.textContent =
                'ایجاد';

            categoryForm.dataset.operation =
                CATEGORY_OPERATIONS.CREATE;

            categoryModal.show();

            return;

        }


        /*
        -------------------------
        Edit
        -------------------------
        */

        btn =
            e.target.closest('[data-mode="edit"]');

        if (
            btn &&
            btn.dataset.category
        ) {

            const category =
                JSON.parse(btn.dataset.category);

            fillCategoryForm(category);

            categoryModalTitle.textContent =
                'ویرایش گروه محصول';

            categorySubmitBtn.textContent =
                'ذخیره تغییرات';

            categoryForm.dataset.operation =
                CATEGORY_OPERATIONS.UPDATE;

            categoryModal.show();

            return;

        }


        /*
        -------------------------
        Delete
        -------------------------
        */

        btn =
            e.target.closest('[data-action="delete-category"]');

btn = e.target.closest('[data-action="delete-category"]');

if (btn) {

    deleteCategory(
        btn.dataset.id,
        btn.dataset.name
    );

}

    });


    categoryForm.addEventListener(
        'submit',
        async function (e) {

            e.preventDefault();

            await submitCategory(
                categoryForm.dataset.operation
            );

        }
    );

})();


/***************************************************************************
 * Products
 ***************************************************************************/

const PRODUCT_OPERATIONS = {
    CREATE: 'products_store',
    UPDATE: 'products_update',
    DELETE: 'products_delete',
};


(function () {


    const productModal =
        new bootstrap.Modal(
            document.getElementById('productModal')
        );


    const productForm =
        document.getElementById('productForm');


    const productId =
        document.getElementById('productId');


    const productName =
        document.getElementById('productName');


    const productDescription =
        document.getElementById('productDescription');


    const productCategoryId =
        document.getElementById('productCategory');


    const productStatus =
        document.getElementById('productStatus');


    const productModalTitle =
        document.getElementById('productModalTitle');


    const productSubmitBtn =
        document.getElementById('productSubmitBtn');



    /*
    ===========================================
    Helpers
    ===========================================
    */


    function resetProductForm() {

        productForm.reset();

        productId.value = '';

        productCategoryId.value = '';

        productStatus.checked = true;

    }



    function fillProductForm(product) {


        productId.value =
            product.id ?? '';


        productName.value =
            product.product_name ?? '';


        productDescription.value =
            product.product_description ?? '';


        productCategoryId.value =
            product.category_id ?? '';


        productStatus.checked =
            parseInt(product.is_active, 10) === 1;

    }



    async function submitProduct(operation) {


        const formData =
            createFormData(productForm);


        const result =
            await Ajax.send(
                targetPhpFile,
                operation,
                formData
            );


        handleAjaxResult(
            result,
            productModal
        );


    }




    async function deleteProduct(id, name) {


        const confirmResult =
            await confirmAction(
                `آیا از حذف محصول "${name}" مطمئن هستید؟`
            );


        if (!confirmResult.isConfirmed) {
            return;
        }


        const formData =
            createFormData({
                id
            });



        const result =
            await Ajax.send(
                targetPhpFile,
                PRODUCT_OPERATIONS.DELETE,
                formData
            );


        handleAjaxResult(result);


    }




    /*
    ===========================================
    Events
    ===========================================
    */


    document.addEventListener(
        'click',
        function (e) {


            /*
            -------------------------
            Create
            -------------------------
            */


            let btn =
                e.target.closest(
                    '[data-bs-target="#productModal"][data-mode="create"]'
                );


            if (btn) {


                resetProductForm();


                productModalTitle.textContent =
                    'ایجاد محصول';


                productSubmitBtn.textContent =
                    'ایجاد';


                productForm.dataset.operation =
                    PRODUCT_OPERATIONS.CREATE;


                productModal.show();


                return;

            }



            /*
            -------------------------
            Edit
            -------------------------
            */


            btn =
                e.target.closest(
                    '[data-bs-target="#productModal"][data-mode="edit"]'
                );


            if (
                btn &&
                btn.dataset.product
            ) {


                const product =
                    JSON.parse(
                        btn.dataset.product
                    );


                fillProductForm(product);



                productModalTitle.textContent =
                    'ویرایش محصول';



                productSubmitBtn.textContent =
                    'ذخیره تغییرات';



                productForm.dataset.operation =
                    PRODUCT_OPERATIONS.UPDATE;



                productModal.show();


                return;

            }




            /*
            -------------------------
            Delete
            -------------------------
            */


            btn =
                e.target.closest(
                    '[data-action="delete-product"]'
                );


            if (btn) {


                deleteProduct(
                    btn.dataset.id,
                    btn.dataset.name
                );


            }



        }
    );




productForm.addEventListener(
    'submit',
    async function(e) {

        e.preventDefault();

        const operation =
            productForm.dataset.operation;

        if (!operation) {

            console.error(
                'Product operation is not defined'
            );

            return;
        }

        await submitProduct(operation);

    }
);



})();


// مربوط به جداول

    const categoriesTable = new ClientTable({

        table: '#categoriesTable',

        pageSize: 15,

        paginationContainer: '#categoriesPagination'

    });

    categoriesTable.init();

const categoriesSearch = document.getElementById('categoriesSearch');

if (categoriesSearch) {
    categoriesSearch.addEventListener('input', function() {
        categoriesTable.filter(this.value);
    });
}


        

    const productsTable = new ClientTable({

        table: '#productsTable',

        pageSize: 15,

        paginationContainer: '#productsPagination'

    });

    productsTable.init();
    
const productsSearch = document.getElementById('productsSearch');

if (productsSearch) {
    productsSearch.addEventListener('input', function() {
        productsTable.filter(this.value);
    });
}




// مربوط به ایپورت محصولات با اکسل

const IMPORT_OPERATIONS = {
    PRODUCTS: 'products_import_excel'
};

document
.getElementById('importProductsForm')
.addEventListener('submit', async function (e) {

    e.preventDefault();

    showLoading('در حال بررسی فایل اکسل...');

    const formData =
        createFormData(this);

    const result =
        await Ajax.send(
            targetPhpFile,
            IMPORT_OPERATIONS.PRODUCTS,
            formData
        );

    closeLoading();

    if (!result.success) {

        await showError(result.message);

        return;
    }

    const data = result.data ?? {};

    let html = `
        <div class="text-start">
            <div>✅ محصولات ثبت شده : <b>${data.created_products ?? 0}</b></div>
            <div>✅ دسته‌های ایجاد شده : <b>${data.created_categories ?? 0}</b></div>
            <div>⚠️ محصولات تکراری : <b>${data.duplicate_products ?? 0}</b></div>
    `;

    if (data.errors && data.errors.length) {

        html += `
            <hr>
            <div class="fw-bold text-danger mb-2">
                خطاهای فایل
            </div>

            <div style="
                max-height:250px;
                overflow:auto;
                text-align:right;
                font-size:13px;
            ">
        `;

        data.errors.forEach(function (item) {

            html += `
                <div>
                    • ${item}
                </div>
            `;

        });

        html += `</div>`;
    }

    html += `</div>`;

    await Swal.fire({

        icon: 'success',
        title: 'عملیات با موفقیت انجام شد',
        html: html,
        width: 700

    });

    location.reload();

});