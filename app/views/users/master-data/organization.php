<?php if (can('data_managment')): ?>

    <div class="card mt-4">

        <div class="card-header d-flex justify-content-between align-items-center">

            <div class="fw-bold">
                مدیریت سازمان ها
            </div>

            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#organizationModal"
                data-mode="create">

                افزودن سازمان

            </button>

        </div>


        <div class="card-body p-0">

            <div class="mb-3">

                <input type="text" id="organizationsSearch" class="form-control" placeholder="جستجوی سازمان ...">

            </div>


            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0" id="organizationsTable">

                    <thead class="table-light">

                        <tr>

                            <th style="width:70px">#</th>

                            <th>
                                نام سازمان
                            </th>

                            <th style="width:120px">
                                وضعیت
                            </th>

                            <th style="width:220px" class="text-end">
                                عملیات
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                        <?php foreach ($organizationsRows as $index => $row): ?>


                            <?php

                            $json = htmlspecialchars(
                                json_encode([
                                    'id' => (int)$row['id'],
                                    'organization_name' => $row['organization_name'],
                                    'is_active' => (int)$row['is_active'],
                                ], JSON_UNESCAPED_UNICODE),
                                ENT_QUOTES,
                                'UTF-8'
                            );

                            ?>


                            <tr>


                                <td>
                                    <?= $index + 1 ?>
                                </td>


                                <td>
                                    <?= htmlspecialchars($row['organization_name']) ?>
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
                                            data-bs-target="#organizationModal" data-mode="edit"
                                            data-organization='<?= $json ?>'>

                                            ویرایش

                                        </button>


                                        <button class="btn btn-outline-danger" type="button" data-action="delete-organization"
                                            data-id="<?= $row['id'] ?>"
                                            data-name="<?= htmlspecialchars($row['organization_name']) ?>">

                                            حذف

                                        </button>


                                    </div>

                                </td>


                            </tr>


                        <?php endforeach; ?>


                    </tbody>

                </table>

            </div>


            <div id="organizationsPagination" class="mt-3"></div>


        </div>

    </div>



    <div class="modal fade" id="organizationModal">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">


                <form id="organizationForm">


                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES) ?>">



                    <div class="modal-header">


                        <h5 id="organizationModalTitle">

                            ایجاد سازمان

                        </h5>


                        <button type="button" class="btn-close" data-bs-dismiss="modal">

                        </button>


                    </div>



                    <div class="modal-body">


                        <input type="hidden" id="organizationId" name="id">



                        <div class="mb-3">


                            <label class="form-label">

                                نام سازمان

                            </label>


                            <input type="text" class="form-control" id="organizationName" name="organization_name" required>


                        </div>



                        <div class="form-check form-switch">


                            <input class="form-check-input" type="checkbox" id="organizationStatus" name="is_active"
                                value="1" checked>


                            <label class="form-check-label">

                                فعال

                            </label>


                        </div>



                    </div>



                    <div class="modal-footer">


                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">

                            انصراف

                        </button>



                        <button type="submit" class="btn btn-primary" id="organizationSubmitBtn">

                            ایجاد

                        </button>


                    </div>



                </form>


            </div>

        </div>

    </div>


<?php endif; ?>