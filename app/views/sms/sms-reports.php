<?php
require_once BASE_PATH . '/app/views/includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/pages/sms-reports.css" />

<div class="box box-info" style="margin-bottom:10px;">
    <div class="box-header with-border">
        <i class="fa fa-bullhorn"></i>
        <h1 class="box-title">گزارشات پیامکی</h1>
    </div>





    <div class="card mt-4">

        <div class="card-header">
            <i class="fa fa-sms"></i>
            <h5 class="box-title">گزارشات پیامک‌های ارسالی</h5>

        </div>
        <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
        <div class="card-body table-responsive">
            <table id="smsTable" class="table table-bordered table-hover text-center">

                <thead>

                    <tr>

                        <th></th>

                        <th>
                            <input class="form-control filter-input" data-col="receiver_number"
                                placeholder="شماره گیرنده">
                        </th>

                        <th>

                            <select class="form-control filter-select" data-col="template_id">

                                <option value="">همه قالب ها</option>

                                <?php foreach ($templates as $template): ?>

                                    <option value="<?= $template['id'] ?>">
                                        <?= $template['template_name'] ?>
                                    </option>

                                <?php endforeach ?>

                            </select>

                        </th>

                        <th>

                            <select class="form-control filter-select" data-col="panel_id">

                                <option value="">همه پنل ها</option>

                                <?php foreach ($panels as $panel): ?>

                                    <option value="<?= $panel['id'] ?>">
                                        <?= $panel['panel_name'] ?>
                                    </option>

                                <?php endforeach ?>

                            </select>

                            <select class="form-control filter-select mt-1" data-col="branch_id">
                                <option value="">همه شعبه‌ها</option>
                                <?php foreach ($smsBranches as $branch): ?>
                                    <option value="<?= (int) $branch['id'] ?>"><?= htmlspecialchars($branch['branch_name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach ?>
                            </select>

                        </th>

                        <th>

                            <select class="form-control filter-select" data-col="status">

                                <option value="">همه وضعیت ها</option>
                                <option value="pending">در انتظار</option>
                                <option value="sent">تحویل به پنل</option>
                                <option value="failed">ناموفق</option>
                                <option value="delivered">تحویل به گوشی</option>
                                <option value="expired">منقضی شده</option>
                                <option value="blacklist">بلک لیست</option>
                            </select>

                        </th>

                        <th></th>
                        <th></th>
                        <th></th>

                    </tr>

                    <tr>

                        <th>ID</th>
                        <th>گیرنده</th>
                        <th>قالب</th>
                        <th>پنل</th>
                        <th>وضعیت</th>
                        <th>هزینه</th>
                        <th>تاریخ</th>
                        <th>عملیات</th>

                    </tr>

                </thead>

                <tbody></tbody>

            </table>

            <div id="pagination"></div>

        </div>

    </div>

    <div class="modal fade" id="smsReportModal" tabindex="-1" aria-labelledby="smsReportModalLabel" aria-hidden="true">

        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable custom-modal-mobile">

            <div class="modal-content shadow-lg border-0" style="border-radius: 15px;">

                <!-- Header -->
                <div
                    class="modal-header bg-primary text-white d-flex justify-content-between align-items-center flex-row-reverse">

                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>

                    <h5 class="modal-title" id="smsReportModalLabel">
                        <i class="fas fa-chart-bar me-2"></i>
                        گزارش ارسال پیامک
                    </h5>

                </div>

                <!-- Body -->
                <div class="modal-body p-3 p-md-4" id="smsReportBody">

                </div>

                <!-- Footer -->
                <div class="modal-footer bg-light d-flex justify-content-end">

                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        بستن
                    </button>

                </div>

            </div>

        </div>

    </div>


    </section>
    <!-- /.content -->
</div>
<!-- /.content-wrapper -->


<?php
require_once BASE_PATH . '/app/views/includes/footer.php';
?>

<script src="<?= BASE_URL ?>build/js/pages/sms-reports.js?ver=2"></script>