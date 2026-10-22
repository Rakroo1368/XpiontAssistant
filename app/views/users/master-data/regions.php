<?php if (can('data_managment')): ?>

    <div class="card">

        <div class="card-header d-flex justify-content-between align-items-center">

            <div class="fw-bold">
                مدیریت مناطق
            </div>

            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#regionModal"
                data-mode="create">

                افزودن منطقه

            </button>

        </div>

        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0" id="regionsTable">

                    <thead class="table-light">

                        <tr>

                            <th style="width:70px">#</th>

                            <th>نام منطقه</th>

                            <th style="width:120px">وضعیت</th>

                            <th style="width:220px" class="text-end">

                                عملیات

                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($regionsRows as $index => $region): ?>

                            <?php

                            $regionJson = htmlspecialchars(
                                json_encode([
                                    'id' => (int)$region['id'],
                                    'name' => $region['name'],
                                    'is_active' => (int)$region['is_active']
                                ], JSON_UNESCAPED_UNICODE),
                                ENT_QUOTES,
                                'UTF-8'
                            );

                            ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>

                                    <?= htmlspecialchars($region['name']) ?>

                                </td>

                                <td>

                                    <?php if ((int)$region['is_active'] === 1): ?>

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
                                            data-bs-target="#regionModal" data-mode="edit" data-region='<?= $regionJson ?>'>

                                            ویرایش

                                        </button>

                                        <button type="button" class="btn btn-outline-danger" data-action="delete"
                                            data-id="<?= $region['id'] ?>" data-name="<?= htmlspecialchars($region['name']) ?>">

                                            حذف

                                        </button>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>


    <form id="regionActionForm" method="post">

        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">

        <input type="hidden" name="id" id="actionRegionId">

    </form>



    <div class="modal fade" id="regionModal">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form id="regionForm" method="post">

                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">

                    <div class="modal-header">

                        <h5 id="regionModalTitle">

                            ایجاد منطقه

                        </h5>

                        <button type="button" class="btn-close" data-bs-dismiss="modal">

                        </button>

                    </div>

                    <div class="modal-body">

                        <input type="hidden" id="regionId" name="id">

                        <div class="mb-3">

                            <label class="form-label">

                                نام منطقه

                            </label>

                            <input type="text" class="form-control" id="regionName" name="name" required>

                        </div>

                        <div class="form-check form-switch">

                            <input class="form-check-input" type="checkbox" id="regionStatus" name="is_active" value="1"
                                checked>

                            <label class="form-check-label" for="regionStatus">

                                فعال باشد

                            </label>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">

                            انصراف

                        </button>

                        <button type="submit" class="btn btn-primary" id="regionSubmitBtn">

                            ذخیره

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php endif; ?>