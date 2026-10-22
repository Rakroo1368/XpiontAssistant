<?php if (can('data_managment')): ?>

    <div class="card mt-4">

        <div class="card-header d-flex justify-content-between align-items-center">

            <div class="fw-bold">
                مدیریت وضعیت سفارش‌ها
            </div>

            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#orderStatusModal"
                data-mode="create">

                افزودن وضعیت سفارش

            </button>

        </div>

        <div class="card-body p-0">
            <div class="mb-3">

                <input type="text" id="orderStatusesSearch" class="form-control" placeholder="جستجوی وضعیت سفارش ...">

            </div>
            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0" id="orderStatusesTable">

                    <thead class="table-light">

                        <tr>

                            <th style="width:70px">#</th>

                            <th>عنوان وضعیت سفارش</th>

                            <th style="width:120px">وضعیت</th>

                            <th style="width:220px" class="text-end">عملیات</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($orderStatusesRows as $index => $row): ?>

                            <?php

                            $json = htmlspecialchars(
                                json_encode([
                                    'id'          => (int)$row['id'],
                                    'status_name' => $row['status_name'],
                                    'is_active'   => (int)$row['is_active'],
                                ], JSON_UNESCAPED_UNICODE),
                                ENT_QUOTES,
                                'UTF-8'
                            );

                            ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>

                                    <?= htmlspecialchars($row['status_name']) ?>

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
                                            data-bs-target="#orderStatusModal" data-mode="edit"
                                            data-order-status='<?= $json ?>'>

                                            ویرایش

                                        </button>

                                        <button type="button" class="btn btn-outline-danger" data-action="delete-order-status"
                                            data-id="<?= $row['id'] ?>"
                                            data-name="<?= htmlspecialchars($row['status_name']) ?>">

                                            حذف

                                        </button>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>
            <div id="orderStatusesPagination" class="mt-3"></div>
        </div>

    </div>


    <form id="orderStatusActionForm" method="post">

        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">

        <input type="hidden" id="actionOrderStatusId" name="id">

    </form>


    <div class="modal fade" id="orderStatusModal">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form id="orderStatusForm">

                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">

                    <div class="modal-header">

                        <h5 id="orderStatusModalTitle">

                            ایجاد وضعیت سفارش

                        </h5>

                        <button type="button" class="btn-close" data-bs-dismiss="modal">
                        </button>

                    </div>

                    <div class="modal-body">

                        <input type="hidden" id="orderStatusId" name="id">

                        <div class="mb-3">

                            <label class="form-label">

                                عنوان وضعیت سفارش

                            </label>

                            <input type="text" class="form-control" id="orderStatusName" name="status_name" required>

                        </div>

                        <div class="form-check form-switch">

                            <input class="form-check-input" type="checkbox" id="orderStatusActive" name="is_active"
                                value="1" checked>

                            <label class="form-check-label" for="orderStatusActive">

                                فعال

                            </label>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">

                            انصراف

                        </button>

                        <button type="submit" class="btn btn-primary" id="orderStatusSubmitBtn">

                            ذخیره

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php endif; ?>