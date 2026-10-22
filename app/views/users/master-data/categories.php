<?php if (can('products_managment')): ?>

    <div class="card mt-4">

        <div class="card-header d-flex justify-content-between align-items-center">

            <div class="fw-bold">
                مدیریت دسته‌بندی محصولات
            </div>

            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#categoryModal"
                data-mode="create">

                افزودن دسته‌بندی

            </button>

        </div>

        <div class="card-body p-0">
            <div class="mb-3">

                <input type="text" id="categoriesSearch" class="form-control" placeholder="جستجوی محصول ...">

            </div>
            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0" id="categoriesTable">

                    <thead class="table-light">

                        <tr>

                            <th style="width:70px">#</th>

                            <th>نام دسته</th>

                            <th>کلید دسته</th>

                            <th style="width:120px">وضعیت</th>

                            <th style="width:220px" class="text-end">

                                عملیات

                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($categoriesRows as $index => $category): ?>

                            <?php

                            $categoryJson = htmlspecialchars(
                                json_encode([
                                    'id' => (int)$category['id'],
                                    'category_name' => $category['category_name'],
                                    'category_key' => $category['category_key'],
                                    'is_active' => (int)$category['is_active']
                                ], JSON_UNESCAPED_UNICODE),
                                ENT_QUOTES,
                                'UTF-8'
                            );

                            ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars($category['category_name']) ?>
                                </td>

                                <td>
                                    <code><?= htmlspecialchars($category['category_key']) ?></code>
                                </td>

                                <td>

                                    <?php if ((int)$category['is_active']): ?>

                                        <span class="badge bg-success">

                                            فعال

                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-danger">

                                            غیرفعال

                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td class="text-end">

                                    <div class="btn-group btn-group-sm">

                                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
                                            data-bs-target="#categoryModal" data-mode="edit"
                                            data-category='<?= $categoryJson ?>'>

                                            ویرایش

                                        </button>

                                        <button type="button" class="btn btn-outline-danger" data-action="delete-category"
                                            data-id="<?= $category['id'] ?>"
                                            data-name="<?= htmlspecialchars($category['category_name']) ?>">

                                            حذف

                                        </button>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>
            <div id="categoriesPagination" class="mt-3"></div>
        </div>

    </div>

    <form id="categoryActionForm" method="post">

        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">

        <input type="hidden" name="id" id="actionCategoryId">

    </form>


    <div class="modal fade" id="categoryModal">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form id="categoryForm" method="post">

                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">

                    <div class="modal-header">

                        <h5 id="categoryModalTitle">

                            ایجاد دسته‌بندی

                        </h5>

                        <button type="button" class="btn-close" data-bs-dismiss="modal">

                        </button>

                    </div>

                    <div class="modal-body">

                        <input type="hidden" id="categoryId" name="id">

                        <div class="mb-3">

                            <label class="form-label">

                                نام دسته

                            </label>

                            <input type="text" class="form-control" id="categoryName" name="category_name" required>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">

                                کلید دسته

                            </label>

                            <input type="text" class="form-control" id="categoryKey" name="category_key" required>

                        </div>

                        <div class="form-check form-switch">

                            <input class="form-check-input" type="checkbox" id="categoryStatus" name="is_active" value="1"
                                checked>

                            <label class="form-check-label" for="categoryStatus">

                                فعال باشد

                            </label>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">

                            انصراف

                        </button>

                        <button type="submit" class="btn btn-primary" id="categorySubmitBtn">

                            ذخیره

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php endif; ?>