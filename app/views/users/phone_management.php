<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/views/includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/pages/social-platforms.css" />
<style>
    .fst-normal {
        font-size: 15px;
    }
</style>


<?php


/**
 * Data preparation
 */

$extensionsByServer = [];
foreach ($extensions as $extension) {
    $serverId = (int)$extension['source_server_id'];
    $extensionsByServer[$serverId][] = $extension;
}

$queuesByServer = [];
foreach ($queues as $queue) {
    $serverId = (int)$queue['source_server_id'];
    $queuesByServer[$serverId][] = $queue;
}

$queueExtensionsByQueue = [];
foreach ($queueExtensions as $assignment) {
    $queueId = (int)$assignment['queue_id'];
    $queueExtensionsByQueue[$queueId][] = $assignment;
}

$jsonFlags =
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_AMP |
    JSON_HEX_QUOT;

$phoneManagementData = [
    'servers' => $servers,
    'branches' => $branches,
    'users' => $users,
    'extensions' => $extensions,
    'queues' => $queues,
    'queueExtensions' => $queueExtensions,
];

?>

<div class="container-fluid py-3">

    <!-- =========================================================
         PAGE HEADER
    ========================================================== -->

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">

        <div>
            <h4 class="mb-1 fw-bold">
                <i class="fas fa-phone-volume me-1"></i>
                مدیریت تلفن و مرکز تماس
            </h4>

            <div class="text-muted small">
                مدیریت مراکز تماس، داخلی‌ها و صف‌های تلفنی
            </div>
        </div>

    </div>


    <!-- =========================================================
         1. SERVERS / CALL CENTERS
    ========================================================== -->

    <div class="card shadow-sm border-0 mb-4">

        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">

            <label class="form-label fw-semibold mb-0">
                <i class="fas fa-server me-1"></i>
                لیست مراکز تماس
            </label>

            <button type="button" class="btn btn-danger btn-sm" id="btnAddServer">

                افزودن مرکز تماس
            </button>

        </div>

        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">

                        <tr>
                            <th style="width:60px;">#</th>
                            <th>نام مرکز تماس</th>
                            <th>کد</th>
                            <th>Host</th>
                            <th>توضیحات</th>
                            <th style="width:100px;">وضعیت</th>
                            <th style="width:120px;">عملیات</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (empty($servers)): ?>

                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    <i class="fas fa-server fa-2x mb-2 d-block opacity-50"></i>
                                    مرکز تماسی ثبت نشده است.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($servers as $index => $server): ?>

                                <tr>

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>

                                    <td>
                                        <div class="fst-normal">
                                            <?= htmlspecialchars(
                                                (string)$server['name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="badge bg-secondary">
                                            <?= htmlspecialchars(
                                                (string)$server['code'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php if (!empty($server['host'])): ?>

                                            <code>
                                                <?= htmlspecialchars(
                                                    (string)$server['host'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </code>

                                        <?php else: ?>

                                            <span class="text-muted">-</span>

                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?= !empty($server['description'])
                                            ? htmlspecialchars(
                                                (string)$server['description'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            )
                                            : '<span class="text-muted">-</span>'
                                        ?>
                                    </td>

                                    <td>

                                        <?php if ((int)$server['is_active'] === 1): ?>

                                            <span class="badge bg-success-subtle text-success">
                                                فعال
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-danger-subtle text-danger">
                                                غیرفعال
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <div class="btn-group btn-group-sm">

                                            <button type="button" class=" btn btn-outline-primary btn-sm btn-edit-server"
                                                data-id="<?= (int)$server['id'] ?>" title="ویرایش">
                                                ویرایش
                                            </button>

                                            <button type="button" class="btn btn-outline-danger  btn-sm btn-delete-server"
                                                data-id="<?= (int)$server['id'] ?>" title="حذف">
                                                حذف
                                            </button>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>


    <!-- =========================================================
         2. EXTENSIONS
    ========================================================== -->

    <div class="card shadow-sm border-0 mb-4">

        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">

            <label class="form-label fw-semibold mb-0">
                <i class="fas fa-phone me-1"></i>
                داخلی‌ها
            </label>

            <button type="button" class="btn btn-danger btn-sm" id="btnAddExtension">

                افزودن داخلی
            </button>

        </div>

        <div class="card-body p-0">

            <div class="accordion accordion-flush" id="extensionsAccordion">

                <?php if (empty($servers)): ?>

                    <div class="text-center text-muted py-4">
                        ابتدا یک مرکز تماس ثبت کنید.
                    </div>

                <?php else: ?>

                    <?php foreach ($servers as $serverIndex => $server): ?>

                        <?php
                        $serverId = (int)$server['id'];
                        $serverExtensions = $extensionsByServer[$serverId] ?? [];

                        $extensionCollapseId = 'extensions_' . $serverId;
                        $extensionHeadingId = 'extensions_heading_' . $serverId;
                        ?>

                        <div class="accordion-item">

                            <h2 class="accordion-header" id="<?= $extensionHeadingId ?>">

                                <button class="accordion-button <?= $serverIndex === 0 ? '' : 'collapsed' ?>" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#<?= $extensionCollapseId ?>"
                                    aria-expanded="<?= $serverIndex === 0 ? 'true' : 'false' ?>"
                                    aria-controls="<?= $extensionCollapseId ?>">

                                    <div class="w-100 d-flex align-items-center justify-content-between flex-wrap gap-2 pe-2">

                                        <div class="d-flex align-items-center gap-2">

                                            <i class="fas fa-server text-primary"></i>

                                            <span class="fst-normal">
                                                <?= htmlspecialchars(
                                                    (string)$server['name'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>



                                        </div>

                                        <div class="d-flex align-items-center gap-2">

                                            <span class="badge bg-primary-subtle text-primary">
                                                <?= count($serverExtensions) ?>
                                                داخلی
                                            </span>

                                            <?php if ((int)$server['is_active'] === 1): ?>

                                                <span class="badge bg-success-subtle text-success">
                                                    فعال
                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-danger-subtle text-danger">
                                                    غیرفعال
                                                </span>

                                            <?php endif; ?>

                                        </div>

                                    </div>

                                </button>

                            </h2>

                            <div id="<?= $extensionCollapseId ?>"
                                class="accordion-collapse collapse <?= $serverIndex === 0 ? 'show' : '' ?>"
                                aria-labelledby="<?= $extensionHeadingId ?>" data-bs-parent="#extensionsAccordion">

                                <div class="accordion-body p-0">

                                    <?php if (empty($serverExtensions)): ?>

                                        <div class="text-center text-muted py-4">
                                            داخلی‌ای برای این مرکز تماس ثبت نشده است.
                                        </div>

                                    <?php else: ?>

                                        <div class="table-responsive">

                                            <table class="table table-hover align-middle mb-0">

                                                <thead class="table-light">

                                                    <tr>
                                                        <th>داخلی</th>
                                                        <th>شعبه</th>
                                                        <th>کاربر</th>
                                                        <th>نوع داخلی</th>
                                                        <th>وضعیت</th>
                                                        <th style="width:120px;">عملیات</th>
                                                    </tr>

                                                </thead>

                                                <tbody>

                                                    <?php foreach ($serverExtensions as $extension): ?>

                                                        <tr>

                                                            <td>
                                                                <span class="fw-bold">
                                                                    <?= htmlspecialchars(
                                                                        (string)$extension['extension'],
                                                                        ENT_QUOTES,
                                                                        'UTF-8'
                                                                    ) ?>
                                                                </span>
                                                            </td>

                                                            <td>
                                                                <?= htmlspecialchars(
                                                                    (string)$extension['branch_name'],
                                                                    ENT_QUOTES,
                                                                    'UTF-8'
                                                                ) ?>
                                                            </td>

                                                            <td>
                                                                <?= !empty($extension['user_name'])
                                                                    ? htmlspecialchars(
                                                                        (string)$extension['user_name'],
                                                                        ENT_QUOTES,
                                                                        'UTF-8'
                                                                    )
                                                                    : '<span class="text-muted">بدون کاربر</span>'
                                                                ?>
                                                            </td>

                                                            <td>

                                                                <?php
                                                                $extensionType = (string)$extension['extension_type'];

                                                                $extensionTypeLabel = match ($extensionType) {
                                                                    'SALES' => 'فروش',
                                                                    'CallCenter' => 'مرکز تماس',
                                                                    default => 'سایر',
                                                                };
                                                                ?>

                                                                <span class="badge bg-info-subtle text-info">
                                                                    <?= $extensionTypeLabel ?>
                                                                </span>

                                                            </td>

                                                            <td>

                                                                <?php if ((int)$extension['is_active'] === 1): ?>

                                                                    <span class="badge bg-success-subtle text-success">
                                                                        فعال
                                                                    </span>

                                                                <?php else: ?>

                                                                    <span class="badge bg-danger-subtle text-danger">
                                                                        غیرفعال
                                                                    </span>

                                                                <?php endif; ?>

                                                            </td>

                                                            <td>

                                                                <div class="btn-group btn-group-sm">

                                                                    <button type="button"
                                                                        class=" btn btn-outline-primary btn-sm btn-edit-extension"
                                                                        data-id="<?= (int)$extension['id'] ?>" title="ویرایش">
                                                                        ویرایش
                                                                    </button>

                                                                    <button type="button"
                                                                        class="btn btn-outline-danger  btn-sm btn-delete-extension"
                                                                        data-id="<?= (int)$extension['id'] ?>" title="حذف">
                                                                        حذف
                                                                    </button>

                                                                </div>

                                                            </td>

                                                        </tr>

                                                    <?php endforeach; ?>

                                                </tbody>

                                            </table>

                                        </div>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </div>

    </div>


    <!-- =========================================================
         3. QUEUES
    ========================================================== -->

    <div class="card shadow-sm border-0 mb-4">

        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">

            <label class="form-label fw-semibold mb-0">
                <i class="fas fa-layer-group me-1"></i>
                صف‌های مرکز تماس
            </label>

            <button type="button" class="btn btn-danger btn-sm" id="btnAddQueue">

                افزودن صف
            </button>

        </div>

        <div class="card-body p-0">

            <div class="accordion accordion-flush" id="queuesAccordion">

                <?php if (empty($servers)): ?>

                    <div class="text-center text-muted py-4">
                        ابتدا یک مرکز تماس ثبت کنید.
                    </div>

                <?php else: ?>

                    <?php foreach ($servers as $serverIndex => $server): ?>

                        <?php
                        $serverId = (int)$server['id'];
                        $serverQueues = $queuesByServer[$serverId] ?? [];

                        $queueCollapseId = 'queues_' . $serverId;
                        $queueHeadingId = 'queues_heading_' . $serverId;
                        ?>

                        <div class="accordion-item">

                            <h2 class="accordion-header" id="<?= $queueHeadingId ?>">

                                <button class="accordion-button <?= $serverIndex === 0 ? '' : 'collapsed' ?>" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#<?= $queueCollapseId ?>"
                                    aria-expanded="<?= $serverIndex === 0 ? 'true' : 'false' ?>"
                                    aria-controls="<?= $queueCollapseId ?>">

                                    <div class="w-100 d-flex align-items-center justify-content-between flex-wrap gap-2 pe-2">

                                        <div class="d-flex align-items-center gap-2">

                                            <i class="fas fa-server text-primary"></i>

                                            <span class="fst-normal">
                                                <?= htmlspecialchars(
                                                    (string)$server['name'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>

                                        </div>

                                        <div class="d-flex align-items-center gap-2">

                                            <span class="badge bg-primary-subtle text-primary">
                                                <?= count($serverQueues) ?>
                                                صف
                                            </span>

                                        </div>

                                    </div>

                                </button>

                            </h2>

                            <div id="<?= $queueCollapseId ?>"
                                class="accordion-collapse collapse <?= $serverIndex === 0 ? 'show' : '' ?>"
                                aria-labelledby="<?= $queueHeadingId ?>" data-bs-parent="#queuesAccordion">

                                <div class="accordion-body p-0">

                                    <?php if (empty($serverQueues)): ?>

                                        <div class="text-center text-muted py-4">
                                            صفی برای این مرکز تماس ثبت نشده است.
                                        </div>

                                    <?php else: ?>

                                        <div class="table-responsive">

                                            <table class="table table-hover align-middle mb-0">

                                                <thead class="table-light">

                                                    <tr>
                                                        <th style="width:120px;">شماره صف</th>
                                                        <th>نام صف</th>
                                                        <th>شعبه</th>
                                                        <th>نوع صف</th>
                                                        <th>داخلی‌های صف</th>
                                                        <th>وضعیت</th>
                                                        <th style="width:120px;">عملیات</th>
                                                    </tr>

                                                </thead>

                                                <tbody>

                                                    <?php foreach ($serverQueues as $queue): ?>

                                                        <?php
                                                        $queueId = (int)$queue['id'];
                                                        $assignedExtensions =
                                                            $queueExtensionsByQueue[$queueId] ?? [];

                                                        $queueType = (string)$queue['queue_type'];

                                                        $queueTypeLabel = match ($queueType) {
                                                            'SALES' => 'فروش',
                                                            'CallCenter' => 'مرکز تماس',
                                                            default => 'سایر',
                                                        };
                                                        ?>

                                                        <tr>

                                                            <td>
                                                                <span class="badge bg-dark">
                                                                    <?= htmlspecialchars(
                                                                        (string)$queue['queue_number'],
                                                                        ENT_QUOTES,
                                                                        'UTF-8'
                                                                    ) ?>
                                                                </span>
                                                            </td>

                                                            <td>
                                                                <?= !empty($queue['queue_name'])
                                                                    ? htmlspecialchars(
                                                                        (string)$queue['queue_name'],
                                                                        ENT_QUOTES,
                                                                        'UTF-8'
                                                                    )
                                                                    : '<span class="text-muted">بدون نام</span>'
                                                                ?>
                                                            </td>

                                                            <td>
                                                                <?= htmlspecialchars(
                                                                    (string)$queue['branch_name'],
                                                                    ENT_QUOTES,
                                                                    'UTF-8'
                                                                ) ?>
                                                            </td>

                                                            <td>
                                                                <span class="badge bg-info-subtle text-info">
                                                                    <?= $queueTypeLabel ?>
                                                                </span>
                                                            </td>

                                                            <td>

                                                                <?php if (empty($assignedExtensions)): ?>

                                                                    <span class="text-muted">
                                                                        بدون داخلی
                                                                    </span>

                                                                <?php else: ?>

                                                                    <div class="d-flex flex-wrap gap-1">

                                                                        <?php foreach ($assignedExtensions as $assignment): ?>

                                                                            <span class="badge bg-primary-subtle text-primary"
                                                                                title="اولویت: <?= (int)$assignment['priority'] ?>">
                                                                                <?= htmlspecialchars(
                                                                                    (string)$assignment['extension'],
                                                                                    ENT_QUOTES,
                                                                                    'UTF-8'
                                                                                ) ?>
                                                                            </span>

                                                                        <?php endforeach; ?>

                                                                    </div>

                                                                <?php endif; ?>

                                                            </td>

                                                            <td>

                                                                <?php if ((int)$queue['is_active'] === 1): ?>

                                                                    <span class="badge bg-success-subtle text-success">
                                                                        فعال
                                                                    </span>

                                                                <?php else: ?>

                                                                    <span class="badge bg-danger-subtle text-danger">
                                                                        غیرفعال
                                                                    </span>

                                                                <?php endif; ?>

                                                            </td>

                                                            <td>


                                                                <div class="btn-group btn-group-sm">

                                                                    <button type="button"
                                                                        class=" btn btn-outline-primary btn-sm btn-edit-queue"
                                                                        data-id="<?= $queueId ?>" title="ویرایش">
                                                                        ویرایش
                                                                    </button>

                                                                    <button type="button"
                                                                        class="btn btn-outline-danger  btn-sm btn-delete-queue"
                                                                        data-id="<?= $queueId ?>" title="حذف">
                                                                        حذف
                                                                    </button>

                                                                </div>

                                                            </td>

                                                        </tr>

                                                    <?php endforeach; ?>

                                                </tbody>

                                            </table>

                                        </div>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>


<!-- =============================================================
     SERVER MODAL
============================================================== -->

<div class="modal fade" id="serverModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable custom-modal-mobile">

        <div class="modal-content shadow-lg border-0" style="border-radius:15px;">


            <div class="modal-header">
                <h5 id="" class="modal-title">
                    <i class="fas fa-server"></i>
                    <span id="serverModalTitle">
                        افزودن مرکز تماس
                    </span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>

            <form id="serverForm">

                <div class="modal-body">

                    <input type="hidden" name="id" id="server_id">

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label class="form-label">
                                نام مرکز تماس
                                <span class="text-danger">*</span>
                            </label>

                            <input type="text" class="form-control" name="name" id="server_name" required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                کد مرکز تماس
                                <span class="text-danger">*</span>
                            </label>

                            <input type="text" class="form-control" name="code" id="server_code" required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                Host
                            </label>

                            <input type="text" class="form-control" name="host" id="server_host"
                                placeholder="192.168.1.10">

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                وضعیت
                            </label>

                            <div class="form-check form-switch mt-2">

                                <input class="form-check-input" type="checkbox" name="is_active" id="server_is_active"
                                    value="1" checked>

                                <label class="form-check-label" for="server_is_active">
                                    مرکز تماس فعال است
                                </label>

                            </div>

                            <div class="form-check form-switch mt-2">

                                <input class="form-check-input" type="checkbox" name="inbound_sms_enabled"
                                    id="server_inbound_sms_enabled" value="1">

                                <label class="form-check-label" for="server_inbound_sms_enabled">
                                    ارسال خودکار پیامک برای تماس‌های ورودی
                                </label>

                            </div>

                        </div>

                        <div class="col-12">

                            <label class="form-label">
                                توضیحات
                            </label>

                            <textarea class="form-control" name="description" id="server_description"
                                rows="3"></textarea>

                        </div>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        انصراف
                    </button>

                    <button type="submit" class="btn btn-danger" id="serverSubmitBtn">
                        <i class="fas fa-check me-1"></i>
                        ذخیره
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- =============================================================
     EXTENSION MODAL
============================================================== -->

<div class="modal fade" id="extensionModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable custom-modal-mobile">

        <div class="modal-content shadow-lg border-0" style="border-radius:15px;">

            <div class="modal-header">
                <h5 id="" class="modal-title">
                    <i class="fas fa-phone"></i>
                    <span id="extensionModalTitle">
                        افزودن داخلی
                    </span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <form id="extensionForm">

                <div class="modal-body">

                    <input type="hidden" name="id" id="extension_id">

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label class="form-label">
                                مرکز تماس
                                <span class="text-danger">*</span>
                            </label>

                            <select class="form-select" name="source_server_id" id="extension_server_id" required>

                                <option value="">
                                    انتخاب مرکز تماس
                                </option>

                                <?php foreach ($servers as $server): ?>

                                    <option value="<?= (int)$server['id'] ?>" <?= (int)$server['is_active'] !== 1
                                                                                    ? 'disabled'
                                                                                    : ''
                                                                                ?>>
                                        <?= htmlspecialchars(
                                            (string)$server['name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                        -
                                        <?= htmlspecialchars(
                                            (string)$server['code'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                شعبه
                                <span class="text-danger">*</span>
                            </label>

                            <select class="form-select" name="branch_id" id="extension_branch_id" required>

                                <option value="">
                                    انتخاب شعبه
                                </option>

                                <?php foreach ($branches as $branch): ?>

                                    <option value="<?= (int)$branch['id'] ?>">
                                        <?= htmlspecialchars(
                                            (string)$branch['branch_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                شماره داخلی
                                <span class="text-danger">*</span>
                            </label>

                            <input type="text" class="form-control" name="extension" id="extension_number" required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                کاربر
                            </label>

                            <select class="form-select" name="user_id" id="extension_user_id">

                                <option value="0">
                                    بدون کاربر
                                </option>

                                <?php foreach ($users as $user): ?>

                                    <option value="<?= (int)$user['id'] ?>">
                                        <?= htmlspecialchars(
                                            (string)$user['full_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                نوع داخلی
                                <span class="text-danger">*</span>
                            </label>

                            <select class="form-select" name="extension_type" id="extension_type" required>

                                <option value="SALES">
                                    فروش
                                </option>

                                <option value="CALLCENTER">
                                    مرکز تماس
                                </option>

                                <option value="OTHER">
                                    سایر
                                </option>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                وضعیت
                            </label>

                            <div class="form-check form-switch mt-2">

                                <input class="form-check-input" type="checkbox" name="is_active"
                                    id="extension_is_active" value="1" checked>

                                <label class="form-check-label" for="extension_is_active">
                                    داخلی فعال است
                                </label>

                            </div>

                        </div>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        انصراف
                    </button>

                    <button type="submit" class="btn btn-danger" id="extensionSubmitBtn">
                        <i class="fas fa-check me-1"></i>
                        ذخیره
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- =============================================================
     QUEUE MODAL
============================================================== -->

<div class="modal fade" id="queueModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable custom-modal-mobile">

        <div class="modal-content shadow-lg border-0" style="border-radius:15px;">

            <div class="modal-header">
                <h5 id="" class="modal-title">
                    <i class="fas fa-layer-group"></i>
                    <span id="queueModalTitle">
                        افزودن صف
                    </span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <form id="queueForm">

                <div class="modal-body">

                    <input type="hidden" name="id" id="queue_id">

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label class="form-label">
                                مرکز تماس
                                <span class="text-danger">*</span>
                            </label>

                            <select class="form-select" name="source_server_id" id="queue_server_id" required>

                                <option value="">
                                    انتخاب مرکز تماس
                                </option>

                                <?php foreach ($servers as $server): ?>

                                    <option value="<?= (int)$server['id'] ?>" <?= (int)$server['is_active'] !== 1
                                                                                    ? 'disabled'
                                                                                    : ''
                                                                                ?>>
                                        <?= htmlspecialchars(
                                            (string)$server['name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                        -
                                        <?= htmlspecialchars(
                                            (string)$server['code'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                شعبه
                                <span class="text-danger">*</span>
                            </label>

                            <select class="form-select" name="branch_id" id="queue_branch_id" required>

                                <option value="">
                                    انتخاب شعبه
                                </option>

                                <?php foreach ($branches as $branch): ?>

                                    <option value="<?= (int)$branch['id'] ?>">
                                        <?= htmlspecialchars(
                                            (string)$branch['branch_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-4">

                            <label class="form-label">
                                شماره صف
                                <span class="text-danger">*</span>
                            </label>

                            <input type="text" class="form-control" name="queue_number" id="queue_number" required>

                        </div>

                        <div class="col-md-4">

                            <label class="form-label">
                                نام صف
                            </label>

                            <input type="text" class="form-control" name="queue_name" id="queue_name">

                        </div>

                        <div class="col-md-4">

                            <label class="form-label">
                                نوع صف
                                <span class="text-danger">*</span>
                            </label>

                            <select class="form-select" name="queue_type" id="queue_type" required>

                                <option value="SALES">
                                    فروش
                                </option>

                                <option value="CALLCENTER">
                                    مرکز تماس
                                </option>

                                <option value="OTHER">
                                    سایر
                                </option>

                            </select>

                        </div>

                        <div class="col-12">

                            <div class="card border">

                                <div class="card-header bg-light">

                                    <div class="d-flex align-items-center justify-content-between">

                                        <div>

                                            <div class="fw-semibold">
                                                <i class="fas fa-phone me-1"></i>
                                                داخلی‌های صف
                                            </div>

                                            <small class="text-muted">
                                                داخلی‌های فعال مرکز تماس و شعبه انتخاب‌شده را انتخاب کنید.
                                            </small>

                                        </div>

                                        <span class="badge bg-primary" id="selectedExtensionsCount">
                                            0 انتخاب
                                        </span>

                                    </div>

                                </div>

                                <div class="card-body">

                                    <div id="queueExtensionsLoading" class="text-center text-muted py-3 d-none">
                                        <span class="spinner-border spinner-border-sm me-1"></span>
                                        در حال دریافت داخلی‌ها...
                                    </div>

                                    <div id="queueExtensionsEmpty" class="text-center text-muted py-3">
                                        ابتدا مرکز تماس و شعبه را انتخاب کنید.
                                    </div>

                                    <div id="queueExtensionsContainer" class="row g-2"></div>

                                </div>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <div class="form-check form-switch mt-2">

                                <input class="form-check-input" type="checkbox" name="is_active" id="queue_is_active"
                                    value="1" checked>

                                <label class="form-check-label" for="queue_is_active">
                                    صف فعال است
                                </label>

                            </div>

                        </div>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        انصراف
                    </button>

                    <button type="submit" class="btn btn-danger" id="queueSubmitBtn">
                        <i class="fas fa-check me-1"></i>
                        ذخیره صف
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>
<?php
require_once BASE_PATH . '/app/views/includes/footer.php';
?>

<!-- =============================================================
     PHONE MANAGEMENT DATA
============================================================== -->

<input type="hidden" name="_csrf_token" id="phoneManagementCsrfToken" value="<?= htmlspecialchars(
                                                                                    csrf_token(),
                                                                                    ENT_QUOTES,
                                                                                    'UTF-8'
                                                                                ) ?>">

<script>
    window.PhoneManagementData = <?= json_encode(
                                        $phoneManagementData,
                                        $jsonFlags
                                    ) ?>;

    window.PhoneManagementCsrf = <?= json_encode(
                                        csrf_token(),
                                        $jsonFlags
                                    ) ?>;
</script>

<script src="<?= BASE_URL ?>build/js/pages/phone_management.js"></script>