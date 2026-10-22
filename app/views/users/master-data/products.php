<?php if (can('products_managment')): ?>

    <div class="card mt-4">

        <div class="card-header d-flex justify-content-between align-items-center">

            <div class="fw-bold">
                افزودن محصولات با اکسل
            </div>

            <div class="d-flex align-items-center gap-2">

                <a href="/products-import-template.xlsx" download class="btn btn-outline-success">

                    دانلود فایل نمونه اکسل

                </a>

                <form id="importProductsForm" enctype="multipart/form-data" class="d-flex align-items-center gap-2 mb-0">

                    <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">

                    <input type="file" name="excel_file" accept=".xlsx" class="form-control form-control-sm"
                        style="width:260px" required>

                    <button type="submit" class="btn btn-danger">

                        بارگذاری فایل

                    </button>

                </form>

            </div>

        </div>

    </div>
    <div class="card mt-4">

        <div class="card-header d-flex justify-content-between align-items-center">

            <div class="fw-bold">
                مدیریت محصولات
            </div>

            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#productModal"
                data-mode="create">

                افزودن محصول

            </button>

        </div>

        <div class="card-body p-0">
            <div class="mb-3">

                <input type="text" id="productsSearch" class="form-control" placeholder="جستجوی محصول ...">

            </div>
            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0" id="productsTable">

                    <thead class="table-light">

                        <tr>

                            <th style="width:70px">#</th>

                            <th>نام محصول</th>

                            <th>دسته بندی</th>

                            <th>توضیحات</th>

                            <th style="width:120px">وضعیت</th>

                            <th style="width:220px" class="text-end">عملیات</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($productsRows as $index => $row): ?>

                            <?php

                            $productJson = htmlspecialchars(
                                json_encode([
                                    'id' => (int)$row['id'],
                                    'product_name' => $row['product_name'],
                                    'product_description' => $row['product_description'],
                                    'category_id' => $row['category_id'],
                                    'is_active' => (int)$row['is_active'],
                                ], JSON_UNESCAPED_UNICODE),
                                ENT_QUOTES,
                                'UTF-8'
                            );

                            ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars($row['product_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['category_name'] ?? '---') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['product_description'] ?? '') ?>
                                </td>

                                <td>

                                    <?php if ($row['is_active']): ?>

                                        <span class="badge bg-success">
                                            فعال
                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-secondary">
                                            غیرفعال
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td class="text-end">

                                    <div class="btn-group btn-group-sm">

                                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
                                            data-bs-target="#productModal" data-mode="edit" data-product='<?= $productJson ?>'>

                                            ویرایش

                                        </button>

                                        <button type="button" class="btn btn-outline-danger" data-action="delete-product"
                                            data-id="<?= $row['id'] ?>"
                                            data-name="<?= htmlspecialchars($row['product_name']) ?>">

                                            حذف

                                        </button>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>
            <div id="productsPagination" class="mt-3"></div>
        </div>

    </div>


    <form id="productActionForm" method="post">

        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">

        <input type="hidden" id="actionProductId" name="id">

    </form>


    <div class="modal fade" id="productModal">

        <div class="modal-dialog modal-lg modal-dialog-centered">

            <div class="modal-content">

                <form id="productForm">

                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">

                    <div class="modal-header">

                        <h5 id="productModalTitle">

                            ایجاد محصول

                        </h5>

                        <button type="button" class="btn-close" data-bs-dismiss="modal">
                        </button>

                    </div>

                    <div class="modal-body">

                        <input type="hidden" id="productId" name="id">

                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    نام محصول
                                </label>

                                <input type="text" class="form-control" id="productName" name="product_name" required>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    دسته بندی
                                </label>

                                <select class="form-select" id="productCategory" name="category_id">

                                    <option value="">
                                        انتخاب کنید
                                    </option>

                                    <?php foreach ($categoriesRows as $category): ?>

                                        <option value="<?= $category['id'] ?>">

                                            <?= htmlspecialchars($category['category_name']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">

                                توضیحات

                            </label>

                            <textarea class="form-control" rows="4" id="productDescription"
                                name="product_description"></textarea>

                        </div>

                        <div class="form-check form-switch">

                            <input class="form-check-input" type="checkbox" id="productStatus" name="is_active" value="1"
                                checked>

                            <label class="form-check-label" for="productStatus">

                                فعال

                            </label>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">

                            انصراف

                        </button>

                        <button type="submit" class="btn btn-primary" id="productSubmitBtn">

                            ذخیره

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php endif; ?>