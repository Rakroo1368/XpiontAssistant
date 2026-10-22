<?php if (can('data_managment')): ?>

    <div class="card mt-4">

        <div class="card-header d-flex justify-content-between align-items-center">

            <div class="fw-bold">
                مدیریت منابع آشنایی
            </div>

            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#informationSourceModal"
                data-mode="create">

                افزودن منبع آشنایی

            </button>

        </div>

        <div class="card-body p-0">
            <div class="mb-3">

                <input type="text" id="informationSourcesSearch" class="form-control" placeholder="جستجوی منابع آشتایی ...">

            </div>
            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0" id="informationSourcesTable">

                    <thead class="table-light">

                        <tr>

                            <th style="width:70px">#</th>

                            <th>عنوان منبع آشنایی</th>

                            <th style="width:120px">وضعیت</th>

                            <th style="width:220px" class="text-end">عملیات</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($informationSourcesRows as $index => $row): ?>

                            <?php

                            $json = htmlspecialchars(
                                json_encode([
                                    'id' => (int)$row['id'],
                                    'source_name' => $row['source_name'],
                                    'is_active' => (int)$row['is_active'],
                                ], JSON_UNESCAPED_UNICODE),
                                ENT_QUOTES,
                                'UTF-8'
                            );

                            ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>

                                    <?= htmlspecialchars($row['source_name']) ?>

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

                                        <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal"
                                            data-bs-target="#informationSourceModal" data-mode="edit"
                                            data-information-source='<?= $json ?>'>

                                            ویرایش

                                        </button>

                                        <button class="btn btn-outline-danger" type="button"
                                            data-action="delete-information-source" data-id="<?= $row['id'] ?>"
                                            data-name="<?= htmlspecialchars($row['source_name']) ?>">

                                            حذف

                                        </button>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>
            <div id="informationSourcesPagination" class="mt-3"></div>
        </div>

    </div>


    <form id="informationSourceActionForm" method="post">

        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">

        <input type="hidden" id="actionInformationSourceId" name="id">

    </form>


    <div class="modal fade" id="informationSourceModal">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form id="informationSourceForm">

                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">

                    <div class="modal-header">

                        <h5 id="informationSourceModalTitle">

                            ایجاد منبع آشنایی

                        </h5>

                        <button type="button" class="btn-close" data-bs-dismiss="modal">
                        </button>

                    </div>

                    <div class="modal-body">

                        <input type="hidden" id="informationSourceId" name="id">

                        <div class="mb-3">

                            <label class="form-label">

                                عنوان منبع آشنایی

                            </label>

                            <input type="text" class="form-control" id="informationSourceName" name="source_name" required>

                        </div>

                        <div class="form-check form-switch">

                            <input class="form-check-input" type="checkbox" id="informationSourceStatus" name="is_active"
                                value="1" checked>

                            <label class="form-check-label" for="informationSourceStatus">

                                فعال

                            </label>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">

                            انصراف

                        </button>

                        <button type="submit" class="btn btn-primary" id="informationSourceSubmitBtn">

                            ذخیره

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php endif; ?>