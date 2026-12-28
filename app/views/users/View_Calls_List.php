<?php
require_once BASE_PATH . '/app/views/includes/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>build/css/pages/social-platforms.css" />

<?php
/**
 * VoIP / Customer Call Journeys
 *
 * Data:
 * $journeysRows
 * $branches
 * $NAV
 */
?>

<div class="container-fluid px-0">

    <!-- =========================================================
         Page Header
    ========================================================== -->

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">

        <div>
            <h4 class="mb-1 fw-bold">
                مسیر تماس مشتریان
            </h4>

            <div class="text-muted small">
                مشاهده و بررسی تاریخچه ارتباط با مشتریان
            </div>
        </div>

    </div>


    <!-- =========================================================
     Search / Filters
========================================================== -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <div class="row g-3 align-items-end">


                <!-- Customer Number -->

                <div class="col-xl-3 col-lg-4 col-md-6">

                    <label class="form-label fw-semibold">
                        شماره مشتری
                    </label>

                    <div class="input-group">

                        <span class="input-group-text">
                            <i class="fa fa-phone"></i>
                        </span>

                        <input type="text" id="journeySearch" class="form-control"
                            placeholder="جستجو بر اساس شماره مشتری...">

                    </div>

                </div>


                <!-- Branch -->

                <div class="col-xl-2 col-lg-3 col-md-6">

                    <label class="form-label fw-semibold">
                        شعبه
                    </label>

                    <select id="journeyBranchFilter" class="form-select">

                        <option value="">
                            همه شعب
                        </option>

                        <?php foreach (($branches ?? []) as $branch): ?>

                        <option value="<?= (int)$branch['id'] ?>">

                            <?= htmlspecialchars(
                                    $branch['branch_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                        </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <!-- Status -->
                <!-- 
                <div class="col-xl-2 col-lg-2 col-md-6">

                    <label class="form-label fw-semibold">
                        وضعیت مسیر
                    </label>

                    <select id="journeyStatusFilter" class="form-select">

                        <option value="">
                            همه وضعیت‌ها
                        </option>

                        <option value="OPEN">
                            باز
                        </option>

                        <option value="EXPIRED">
                            منقضی
                        </option>

                        <option value="CLOSED">
                            بسته شده
                        </option>

                    </select>

                </div> -->


                <!-- Type -->

                <div class="col-xl-2 col-lg-2 col-md-6">

                    <label class="form-label fw-semibold">
                        نوع مسیر
                    </label>

                    <select id="journeyTypeFilter" class="form-select">

                        <option value="">
                            همه
                        </option>

                        <option value="INBOUND">
                            ورودی
                        </option>

                        <option value="OUTBOUND">
                            خروجی
                        </option>

                    </select>

                </div>

                <!-- Missed -->

                <div class="col-xl-2 col-lg-2 col-md-6">

                    <label class="form-label fw-semibold">
                        تماس از دست رفته
                    </label>

                    <select id="journeyMissedFilter" class="form-select">

                        <option value="">
                            همه
                        </option>

                        <option value="1">
                            فقط تماس‌های از دست رفته
                        </option>

                        <option value="0">
                            بدون تماس از دست رفته
                        </option>

                    </select>

                </div>


                <!-- Count -->

                <div class="col-xl-1 col-lg-1 col-md-6">

                    <div class="text-muted small mb-2">
                        تعداد
                    </div>

                    <div id="journeyVisibleCount" class="fw-bold fs-5">

                        <?= count($journeysRows ?? []) ?>

                    </div>

                </div>


            </div>

        </div>

    </div>



    <!-- =========================================================
         Journeys
    ========================================================== -->

    <div id="journeysContainer">

        <?php if (empty($journeysRows)): ?>

        <!-- Empty -->

        <div class="card border-0 shadow-sm">

            <div class="card-body text-center py-5">

                <div class="journey-empty-icon mb-3">

                    <i class="fa fa-phone-slash"></i>

                </div>

                <h6 class="fw-bold">
                    مسیری برای نمایش وجود ندارد
                </h6>

                <p class="text-muted mb-0">
                    تاکنون مسیر تماسی برای مشتریان ثبت نشده است.
                </p>

            </div>

        </div>

        <?php else: ?>


        <?php foreach ($journeysRows as $index => $journey): ?>

        <?php

                $journeyId = (int)($journey['id'] ?? 0);

                $customerNumber = trim(
                    (string)($journey['customer_number'] ?? '')
                );

                $status = strtoupper(
                    trim((string)($journey['status'] ?? ''))
                );

                $journeyType = strtoupper(
                    trim((string)($journey['journey_type'] ?? ''))
                );


                /*
                 * Status
                 */

                switch ($status) {

                    case 'OPEN':

                        $statusText = 'باز';
                        $statusClass = 'journey-status-open';
                        $statusIcon = 'fa-unlock';

                        break;


                    case 'EXPIRED':

                        $statusText = 'منقضی';
                        $statusClass = 'journey-status-expired';
                        $statusIcon = 'fa-clock-o';

                        break;


                    case 'CLOSED':

                        $statusText = 'بسته شده';
                        $statusClass = 'journey-status-closed';
                        $statusIcon = 'fa-lock';

                        break;


                    default:

                        $statusText = $status ?: 'نامشخص';
                        $statusClass = 'journey-status-default';
                        $statusIcon = 'fa-question';

                        break;
                }


                /*
                 * Journey Type
                 */

                if ($journeyType === 'INBOUND') {

                    $journeyTypeText = 'ورودی';
                    $journeyTypeIcon = 'fa-phone';
                    $journeyTypeClass = 'journey-type-inbound';
                } elseif ($journeyType === 'OUTBOUND') {

                    $journeyTypeText = 'خروجی';
                    $journeyTypeIcon = 'fa-phone';
                    $journeyTypeClass = 'journey-type-outbound';
                } else {

                    $journeyTypeText = $journeyType ?: 'نامشخص';
                    $journeyTypeIcon = 'fa-phone';
                    $journeyTypeClass = 'journey-type-default';
                }


                /*
                 * Items
                 */

                $items = $journey['items'] ?? [];

                $itemsCount = count($items);


                /*
                 * Counters
                 */

                $incomingCount = (int)(
                    $journey['incoming_count'] ?? 0
                );

                $answeredCount = (int)(
                    $journey['answered_count'] ?? 0
                );

                $unansweredCount = (int)(
                    $journey['unanswered_count'] ?? 0
                );

                $outboundCount = (int)(
                    $journey['outbound_count'] ?? 0
                );

                ?>



        <!-- =================================================
                     Journey Card
                ================================================== -->

        <div class="journey-card" data-customer="<?= htmlspecialchars(
                                                                $journey['customer_number'],
                                                                ENT_QUOTES,
                                                                'UTF-8'
                                                            ) ?>" data-branch="<?= (int)$journey['branch_id'] ?>"
            data-status="<?= htmlspecialchars(
                                        $journey['status'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>" data-type="<?= htmlspecialchars(
                                                            $journey['journey_type'],
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ) ?>"
            data-missed="<?= !empty($journey['is_missed']) ? '1' : '0' ?>">

            <!-- =================================================
                         Journey Header
                    ================================================== -->

            <div class="journey-header" data-bs-toggle="collapse" data-bs-target="#journey_<?= $journeyId ?>"
                aria-expanded="false" aria-controls="journey_<?= $journeyId ?>">

                <div class="row align-items-center g-3 w-100">


                    <!-- Customer -->

                    <div class="col-xl-3 col-lg-4 col-md-5">

                        <div class="customer-label">
                            شماره مشتری
                        </div>

                        <div class="customer-number">

                            <span class="customer-icon">

                                <i class="fa fa-phone"></i>

                            </span>

                            <span dir="ltr">

                                <?= htmlspecialchars(
                                            $customerNumber . ' ' . ($journey['contact']['full_name'] ?? ''),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                            </span>

                        </div>

                        <?php $contact = $journey['contact'] ?? null; ?>
                        <div class="customer-branch">
                            <?php if ($contact): ?>
                                <span><?= htmlspecialchars((string) ($contact['full_name'] ?: 'بدون نام'), ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ($contact['is_member']): ?>
                                    <span class="badge bg-success">عضو باشگاه</span>
                                    <?= htmlspecialchars((string) $contact['contract_name'], ENT_QUOTES, 'UTF-8') ?>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">عضو نیست</span>
                                <?php endif; ?>
                                <?php if ($contact['is_member']): ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary contact-history-btn"
                                        data-phone="<?= htmlspecialchars((string) $journey['customer_number'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-url="<?= BASE_URL ?>contact-history">تاریخچه مشتری</button>
                                <?php endif; ?>
                                <?php if ($contact['comm_status'] === 'opted_out'): ?>
                                    <span class="badge bg-danger">عدم تمایل</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge bg-secondary">شماره ناشناس</span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($journey['branch_name'])): ?>

                        <div class="customer-branch">

                            <i class="fa fa-building-o"></i>

                            <?= htmlspecialchars(
                                            $journey['branch_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                        </div>

                        <?php endif; ?>

                    </div>



                    <!-- Statistics -->

                    <div class="col-xl-5 col-lg-5 col-md-7">

                        <div class="journey-stats">


                            <!-- Incoming -->

                            <div class="journey-stat">

                                <span class="stat-number">
                                    <?= $incomingCount ?>
                                </span>

                                <span class="stat-label">
                                    ورودی
                                </span>

                            </div>


                            <!-- Answered -->

                            <div class="journey-stat answered">

                                <span class="stat-number">
                                    <?= $answeredCount ?>
                                </span>

                                <span class="stat-label">
                                    پاسخ داده
                                </span>

                            </div>


                            <!-- Unanswered -->

                            <div class="journey-stat unanswered">

                                <span class="stat-number">
                                    <?= $unansweredCount ?>
                                </span>

                                <span class="stat-label">
                                    بی‌پاسخ
                                </span>

                            </div>


                            <!-- Outbound -->

                            <div class="journey-stat outbound">

                                <span class="stat-number">
                                    <?= $outboundCount ?>
                                </span>

                                <span class="stat-label">
                                    خروجی
                                </span>

                            </div>


                            <!-- Total -->

                            <div class="journey-stat total">

                                <span class="stat-number">
                                    <?= $itemsCount ?>
                                </span>

                                <span class="stat-label">
                                    کل تماس
                                </span>

                            </div>

                        </div>

                    </div>



                    <!-- Status -->

                    <div class="col-xl-3 col-lg-2 col-md-10">

                        <div class="d-flex align-items-center gap-2 flex-wrap">

                            <span class="journey-status <?= $statusClass ?>">

                                <i class="fa <?= $statusIcon ?>"></i>

                                <?= $statusText ?>

                            </span>


                            <span class="journey-type <?= $journeyTypeClass ?>">

                                <i class="fa <?= $journeyTypeIcon ?>"></i>

                                <?= $journeyTypeText ?>

                            </span>


                            <?php if (!empty($journey['is_missed'])): ?>

                            <span class="badge bg-danger">

                                <i class="fa fa-phone-slash me-1"></i>

                                تماس از دست رفته

                            </span>

                            <?php endif; ?>

                        </div>


                        <?php if (!empty($journey['last_activity_at'])): ?>

                        <div class="journey-last-date">

                            <i class="fa fa-clock-o"></i>

                            آخرین فعالیت:

                            <?= htmlspecialchars(
                                            $journey['last_activity_at'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                        </div>

                        <?php endif; ?>

                    </div>



                    <!-- Arrow -->

                    <div class="col-xl-1 col-lg-1 col-md-2 text-start">

                        <div class="journey-expand-icon">

                            <i class="fa fa-chevron-down journey-arrow"></i>

                        </div>

                    </div>


                </div>

            </div>



            <!-- =================================================
                         Accordion
                    ================================================== -->

            <div id="journey_<?= $journeyId ?>" class="collapse">

                <div class="journey-body">


                    <!-- =================================================
                                 Journey Summary
                            ================================================== -->

                    <div class="journey-summary">


                        <div class="summary-item">

                            <span>
                                <i class="fa fa-play-circle-o"></i>
                                شروع مسیر
                            </span>

                            <strong>
                                <?= htmlspecialchars(
                                            $journey['started_at'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                            </strong>

                        </div>


                        <div class="summary-item">

                            <span>
                                <i class="fa fa-clock-o"></i>
                                آخرین فعالیت
                            </span>

                            <strong>
                                <?= htmlspecialchars(
                                            $journey['last_activity_at'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                            </strong>

                        </div>


                        <div class="summary-item">

                            <span>
                                <i class="fa fa-hourglass-end"></i>
                                زمان انقضا
                            </span>

                            <strong>
                                <?= htmlspecialchars(
                                            $journey['expires_at'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                            </strong>

                        </div>


                        <div class="summary-item">

                            <span>
                                <i class="fa fa-list-ol"></i>
                                تعداد تماس
                            </span>

                            <strong>
                                <?= $itemsCount ?>
                            </strong>

                        </div>


                    </div>



                    <!-- =================================================
                                 Timeline
                            ================================================== -->

                    <?php if (empty($items)): ?>

                    <div class="journey-no-items">

                        <i class="fa fa-info-circle"></i>

                        برای این مسیر هنوز جزئیات تماسی ثبت نشده است.

                    </div>

                    <?php else: ?>


                    <div class="call-timeline">


                        <?php foreach ($items as $item): ?>

                        <?php

                                        $relationType = strtoupper(
                                            trim(
                                                (string)(
                                                    $item['relation_type'] ?? ''
                                                )
                                            )
                                        );


                                        $isOutbound =
                                            $relationType === 'OUTBOUND';

                                        $isAnswered =
                                            $relationType === 'ANSWERED_INBOUND';

                                        $isUnanswered =
                                            $relationType === 'UNANSWERED_INBOUND';


                                        /*
                                         * Call title
                                         */

                                        if ($isOutbound) {

                                            $callTitle =
                                                'تماس خروجی';

                                            $markerClass =
                                                'marker-outbound';

                                            $markerIcon =
                                                'fa-phone';

                                            $resultClass =
                                                'result-outbound';

                                            $resultText =
                                                'خروجی';
                                        } elseif ($isAnswered) {

                                            $callTitle =
                                                'تماس ورودی پاسخ داده شده';

                                            $markerClass =
                                                'marker-answered';

                                            $markerIcon =
                                                'fa-phone';

                                            $resultClass =
                                                'result-answered';

                                            $resultText =
                                                'پاسخ داده شد';
                                        } else {

                                            $callTitle =
                                                'تماس ورودی بی‌پاسخ';

                                            $markerClass =
                                                'marker-unanswered';

                                            $markerIcon =
                                                'fa-phone';

                                            $resultClass =
                                                'result-unanswered';

                                            $resultText =
                                                'بدون پاسخ';
                                        }


                                        /*
                                         * Customer / other numbers
                                         */

                                        $src = trim(
                                            (string)($item['src'] ?? '')
                                        );

                                        $dst = trim(
                                            (string)($item['dst'] ?? '')
                                        );

                                        $queue = trim(
                                            (string)($item['queue'] ?? '')
                                        );

                                        $handledBy = trim(
                                            (string)($item['handled_by'] ?? '')
                                        );

                                        $duration = $item['duration'] ?? null;

                                        $billsec = $item['billsec'] ?? null;

                                        ?>



                        <!-- =================================================
                                             Timeline Item
                                        ================================================== -->

                        <div class="timeline-item">


                            <!-- Marker -->

                            <div class="timeline-marker <?= $markerClass ?>">

                                <i class="fa <?= $markerIcon ?>"></i>

                            </div>



                            <!-- Call Card -->

                            <div class="call-card">


                                <!-- Header -->

                                <div class="call-card-header">


                                    <div>

                                        <div class="call-type-title">

                                            <?= $callTitle ?>

                                        </div>


                                        <?php if (!empty($item['calldate'])): ?>

                                        <div class="call-date">

                                            <i class="fa fa-calendar-o"></i>

                                            <?= htmlspecialchars(
                                                                    $item['calldate'],
                                                                    ENT_QUOTES,
                                                                    'UTF-8'
                                                                ) ?>

                                        </div>

                                        <?php endif; ?>

                                    </div>


                                    <span class="call-result <?= $resultClass ?>">

                                        <?= $resultText ?>

                                    </span>


                                </div>



                                <!-- Body -->

                                <div class="call-card-body">


                                    <!-- Queue -->

                                    <?php if ($queue !== ''): ?>

                                    <div class="call-info">

                                        <span class="call-info-icon">
                                            <i class="fa fa-users"></i>
                                        </span>

                                        <div>

                                            <small>
                                                صف
                                            </small>

                                            <strong>
                                                <?= htmlspecialchars(
                                                                        $queue,
                                                                        ENT_QUOTES,
                                                                        'UTF-8'
                                                                    ) ?>
                                            </strong>

                                        </div>

                                    </div>

                                    <?php endif; ?>



                                    <!-- Handled By -->

                                    <?php if ($handledBy !== ''): ?>

                                    <div class="call-info">

                                        <span class="call-info-icon">
                                            <i class="fa fa-user"></i>
                                        </span>

                                        <div>

                                            <small>
                                                کارشناس / پاسخ‌دهنده
                                            </small>

                                            <strong>
                                                <?= htmlspecialchars(
                                                                        $handledBy,
                                                                        ENT_QUOTES,
                                                                        'UTF-8'
                                                                    ) ?>
                                            </strong>

                                        </div>

                                    </div>

                                    <?php endif; ?>



                                    <!-- Duration -->

                                    <?php if (
                                                        $duration !== null &&
                                                        $duration !== ''
                                                    ): ?>

                                    <div class="call-info">

                                        <span class="call-info-icon">
                                            <i class="fa fa-clock-o"></i>
                                        </span>

                                        <div>

                                            <small>
                                                مدت تماس
                                            </small>

                                            <strong>
                                                <?= htmlspecialchars(
                                                                        (string)$duration,
                                                                        ENT_QUOTES,
                                                                        'UTF-8'
                                                                    ) ?>

                                                ثانیه
                                            </strong>

                                        </div>

                                    </div>

                                    <?php endif; ?>



                                    <!-- Talk Time -->

                                    <?php if (
                                                        $billsec !== null &&
                                                        $billsec !== ''
                                                    ): ?>

                                    <div class="call-info">

                                        <span class="call-info-icon">
                                            <i class="fa fa-comments"></i>
                                        </span>

                                        <div>

                                            <small>
                                                زمان مکالمه
                                            </small>

                                            <strong>
                                                <?= htmlspecialchars(
                                                                        (string)$billsec,
                                                                        ENT_QUOTES,
                                                                        'UTF-8'
                                                                    ) ?>

                                                ثانیه
                                            </strong>

                                        </div>

                                    </div>

                                    <?php endif; ?>



                                    <!-- DID -->

                                    <?php if (
                                                        !empty($item['did'])
                                                    ): ?>

                                    <div class="call-info">

                                        <span class="call-info-icon">
                                            <i class="fa fa-phone-square"></i>
                                        </span>

                                        <div>

                                            <small>
                                                شماره ورودی
                                            </small>

                                            <strong dir="ltr">

                                                <?= htmlspecialchars(
                                                                        $item['did'],
                                                                        ENT_QUOTES,
                                                                        'UTF-8'
                                                                    ) ?>

                                            </strong>

                                        </div>

                                    </div>

                                    <?php endif; ?>



                                    <!-- Call Type -->

                                    <div class="call-info">

                                        <span class="call-info-icon">
                                            <i class="fa fa-exchange"></i>
                                        </span>

                                        <div>

                                            <small>
                                                نوع تماس
                                            </small>

                                            <strong>

                                                <?= $isOutbound
                                                                    ? 'خروجی'
                                                                    : 'ورودی'
                                                                ?>

                                            </strong>

                                        </div>

                                    </div>



                                    <!-- Customer Number -->

                                    <div class="call-info">

                                        <span class="call-info-icon">
                                            <i class="fa fa-mobile"></i>
                                        </span>

                                        <div>

                                            <small>
                                                شماره مشتری
                                            </small>

                                            <strong dir="ltr">

                                                <?= htmlspecialchars(
                                                                    $customerNumber,
                                                                    ENT_QUOTES,
                                                                    'UTF-8'
                                                                ) ?>

                                            </strong>

                                        </div>

                                    </div>


                                </div>


                                <!-- Footer -->

                                <?php if (
                                                    $src !== '' ||
                                                    $dst !== ''
                                                ): ?>

                                <div class="call-card-footer">

                                    <div class="call-route">

                                        <span>
                                            <?= htmlspecialchars(
                                                                    $src,
                                                                    ENT_QUOTES,
                                                                    'UTF-8'
                                                                ) ?>
                                        </span>

                                        <i class="fa fa-long-arrow-left"></i>

                                        <span>
                                            <?= htmlspecialchars(
                                                                    $dst,
                                                                    ENT_QUOTES,
                                                                    'UTF-8'
                                                                ) ?>
                                        </span>

                                    </div>

                                </div>

                                <?php endif; ?>


                            </div>

                        </div>


                        <?php endforeach; ?>


                    </div>

                    <?php endif; ?>


                </div>

            </div>

        </div>


        <?php endforeach; ?>

        <?php endif; ?>


        <!-- Search Empty -->

        <div id="journeySearchEmpty" class="card border-0 shadow-sm d-none">

            <div class="card-body text-center py-5">

                <div class="journey-empty-icon mb-3">

                    <i class="fa fa-search"></i>

                </div>

                <h6 class="fw-bold">
                    نتیجه‌ای پیدا نشد
                </h6>

                <p class="text-muted mb-0">
                    با فیلترهای انتخاب شده مسیری پیدا نشد.
                </p>

            </div>

        </div>

    </div>

</div>



<!-- =============================================================
     CSS
============================================================= -->

<style>
/* =========================================================
       Journey Card
    ========================================================== */

.journey-card {
    background: #fff;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    overflow: hidden;
    transition: all .2s ease;
}

.journey-card:hover {
    box-shadow: 0 4px 18px rgba(0, 0, 0, .07);
}


/* =========================================================
       Header
    ========================================================== */

.journey-header {
    padding: 18px 20px;
    cursor: pointer;
    background: #fff;
    transition: background .2s ease;
}

.journey-header:hover {
    background: #f8f9fa;
}


/* =========================================================
       Customer
    ========================================================== */

.customer-label {
    font-size: 12px;
    color: #8993a4;
    margin-bottom: 5px;
}

.customer-number {
    font-size: 17px;
    font-weight: 700;
    color: #202938;
    display: flex;
    align-items: center;
    gap: 8px;
}

.customer-icon {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #eef4ff;
    color: #0d6efd;
    font-size: 14px;
    flex-shrink: 0;
}

.customer-branch {
    margin-top: 6px;
    margin-right: 44px;
    font-size: 11px;
    color: #8c95a3;
}

.customer-branch i {
    margin-left: 3px;
}


/* =========================================================
       Statistics
    ========================================================== */

.journey-stats {
    display: flex;
    align-items: center;
    gap: 7px;
    flex-wrap: wrap;
}

.journey-stat {
    min-width: 58px;
    padding: 7px 10px;
    border-radius: 7px;
    background: #f5f6f8;
    text-align: center;
}

.journey-stat .stat-number {
    display: block;
    font-size: 17px;
    font-weight: 700;
    color: #343a40;
    line-height: 1.2;
}

.journey-stat .stat-label {
    display: block;
    font-size: 10px;
    color: #8a93a2;
    margin-top: 2px;
}

.journey-stat.answered {
    background: #eaf8f0;
}

.journey-stat.answered .stat-number {
    color: #198754;
}

.journey-stat.unanswered {
    background: #fff1f1;
}

.journey-stat.unanswered .stat-number {
    color: #dc3545;
}

.journey-stat.outbound {
    background: #eef4ff;
}

.journey-stat.outbound .stat-number {
    color: #0d6efd;
}

.journey-stat.total {
    background: #f0f1f3;
}


/* =========================================================
       Status
    ========================================================== */

.journey-status {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 10px;
    border-radius: 5px;
    font-size: 11px;
    font-weight: 600;
}

.journey-status-open {
    background: #dff5e8;
    color: #16834d;
}

.journey-status-expired {
    background: #fff1d6;
    color: #a66a00;
}

.journey-status-closed {
    background: #eceef1;
    color: #606873;
}

.journey-status-default {
    background: #eef0f3;
    color: #59636f;
}


/* =========================================================
       Journey Type
    ========================================================== */

.journey-type {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 11px;
    padding: 5px 8px;
    border-radius: 5px;
}

.journey-type-inbound {
    color: #198754;
    background: #edf9f2;
}

.journey-type-outbound {
    color: #0d6efd;
    background: #eef4ff;
}

.journey-type-default {
    color: #687384;
    background: #f1f3f5;
}


.journey-last-date {
    font-size: 10px;
    color: #98a0ad;
    margin-top: 8px;
}


/* =========================================================
       Arrow
    ========================================================== */

.journey-expand-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #f4f5f7;
    color: #7d8795;
}

.journey-arrow {
    transition: transform .25s ease;
    font-size: 13px;
}

.journey-header[aria-expanded="true"] .journey-arrow {
    transform: rotate(180deg);
}


/* =========================================================
       Journey Body
    ========================================================== */

.journey-body {
    border-top: 1px solid #e7e9ed;
    background: #f7f8fa;
    padding: 22px;
}


/* =========================================================
       Summary
    ========================================================== */

.journey-summary {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 25px;
}

.summary-item {
    background: #fff;
    border: 1px solid #e3e6ea;
    border-radius: 7px;
    padding: 12px 15px;
}

.summary-item span {
    display: block;
    font-size: 11px;
    color: #8993a4;
    margin-bottom: 6px;
}

.summary-item span i {
    margin-left: 4px;
}

.summary-item strong {
    display: block;
    font-size: 12px;
    color: #303846;
}


/* =========================================================
       Timeline
    ========================================================== */

.call-timeline {
    position: relative;
    padding-right: 42px;
}

.call-timeline::before {
    content: "";
    position: absolute;
    right: 16px;
    top: 10px;
    bottom: 10px;
    width: 2px;
    background: #dfe3e8;
}


.timeline-item {
    position: relative;
    margin-bottom: 18px;
}

.timeline-item:last-child {
    margin-bottom: 0;
}


/* =========================================================
       Marker
    ========================================================== */

.timeline-marker {
    position: absolute;
    right: -42px;
    top: 20px;

    width: 34px;
    height: 34px;

    border-radius: 50%;

    display: flex;
    align-items: center;
    justify-content: center;

    background: #fff;

    border: 2px solid #dfe3e8;

    z-index: 2;

    font-size: 12px;
}

.marker-answered {
    color: #198754;
    border-color: #b7e3ca;
    background: #effaf4;
}

.marker-unanswered {
    color: #dc3545;
    border-color: #f1b8bd;
    background: #fff5f5;
}

.marker-outbound {
    color: #0d6efd;
    border-color: #b8d2ff;
    background: #f1f6ff;
}


/* =========================================================
       Call Card
    ========================================================== */

.call-card {
    background: #fff;
    border: 1px solid #e0e3e7;
    border-radius: 9px;
    overflow: hidden;
    transition: all .2s ease;
}

.call-card:hover {
    box-shadow: 0 3px 12px rgba(0, 0, 0, .06);
}


/* =========================================================
       Call Header
    ========================================================== */

.call-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;

    padding: 13px 16px;

    border-bottom: 1px solid #edf0f2;
}

.call-type-title {
    font-size: 14px;
    font-weight: 700;
    color: #303846;
}

.call-date {
    font-size: 10px;
    color: #929aa7;
    margin-top: 4px;
}

.call-date i {
    margin-left: 3px;
}


/* =========================================================
       Result
    ========================================================== */

.call-result {
    flex-shrink: 0;

    font-size: 10px;
    font-weight: 600;

    padding: 5px 9px;

    border-radius: 5px;
}

.result-answered {
    color: #16834d;
    background: #eaf8f0;
}

.result-unanswered {
    color: #c62d39;
    background: #fff0f1;
}

.result-outbound {
    color: #0d6efd;
    background: #edf4ff;
}


/* =========================================================
       Call Body
    ========================================================== */

.call-card-body {
    display: flex;
    align-items: center;
    flex-wrap: wrap;

    gap: 18px;

    padding: 14px 16px;
}


.call-info {
    display: flex;
    align-items: center;
    gap: 8px;
}

.call-info-icon {
    width: 31px;
    height: 31px;

    border-radius: 6px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: #f1f3f5;
    color: #687384;

    font-size: 12px;
    flex-shrink: 0;
}

.call-info small {
    display: block;
    font-size: 9px;
    color: #929aa7;
    margin-bottom: 2px;
}

.call-info strong {
    display: block;
    font-size: 11px;
    color: #303846;
}


/* =========================================================
       Call Footer
    ========================================================== */

.call-card-footer {
    padding: 9px 16px;
    background: #fafbfc;
    border-top: 1px solid #edf0f2;
}

.call-route {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 10px;

    font-size: 11px;
    color: #687384;
}

.call-route i {
    color: #a0a7b1;
}


/* =========================================================
       Empty
    ========================================================== */

.journey-empty-icon {
    width: 55px;
    height: 55px;
    margin: 0 auto;

    border-radius: 50%;

    display: flex;
    align-items: center;
    justify-content: center;

    background: #f1f3f5;
    color: #8993a4;

    font-size: 21px;
}

.journey-no-items {
    text-align: center;
    padding: 30px;
    color: #8b94a1;
    font-size: 12px;
}

.journey-no-items i {
    margin-left: 5px;
}


/* =========================================================
       Responsive
    ========================================================== */

@media (max-width: 1200px) {

    .journey-summary {
        grid-template-columns: repeat(2, 1fr);
    }

}


@media (max-width: 768px) {

    .journey-header {
        padding: 14px;
    }

    .journey-body {
        padding: 14px;
    }

    .journey-stats {
        margin-top: 5px;
    }

    .journey-expand-icon {
        margin-top: 5px;
    }

    .journey-summary {
        grid-template-columns: 1fr 1fr;
    }

    .call-card-body {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }

}


@media (max-width: 576px) {

    .journey-summary {
        grid-template-columns: 1fr;
    }

    .journey-stat {
        min-width: 52px;
        padding: 5px 7px;
    }

    .journey-stat .stat-number {
        font-size: 15px;
    }

    .journey-stat .stat-label {
        font-size: 9px;
    }

    .call-card-body {
        grid-template-columns: 1fr;
    }

    .call-card-header {
        align-items: flex-start;
    }

}
</style>



<!-- =============================================================
     JavaScript
============================================================= -->
<script>
document.addEventListener('DOMContentLoaded', function() {

    const searchInput =
        document.getElementById('journeySearch');
    const missedFilter =
        document.getElementById('journeyMissedFilter');
    const branchFilter =
        document.getElementById('journeyBranchFilter');

    // const statusFilter =
    //     document.getElementById('journeyStatusFilter');

    const typeFilter =
        document.getElementById('journeyTypeFilter');

    const journeyCards =
        document.querySelectorAll('.journey-card');

    const searchEmpty =
        document.getElementById('journeySearchEmpty');
    const visibleCountEl = // ← اضافه شد
        document.getElementById('journeyVisibleCount'); // ← اضافه شد

    function filterJourneys() {

        const searchValue =
            (searchInput?.value || '').trim().toLowerCase();

        const branchValue =
            (branchFilter?.value || '').trim();

        // const statusValue =
        //     (statusFilter?.value || '').trim().toUpperCase();

        const typeValue =
            (typeFilter?.value || '').trim().toUpperCase();
        const missedValue =
            (missedFilter?.value || '').trim();

        let visibleCount = 0;


        journeyCards.forEach(function(card) {

            const customer =
                (card.dataset.customer || '').toLowerCase();

            const branch =
                (card.dataset.branch || '').trim();

            const status =
                (card.dataset.status || '').toUpperCase();

            const type =
                (card.dataset.type || '').toUpperCase();
            const missed =
                (card.dataset.missed || '0').trim();

            const matchesCustomer = !searchValue ||
                customer.includes(searchValue);


            const matchesBranch = !branchValue ||
                branch === branchValue;


            // const matchesStatus = !statusValue ||
            //     status === statusValue;


            const matchesType = !typeValue ||
                type === typeValue;
            const matchesMissed = !missedValue ||
                missed === missedValue;


            const visible =
                matchesCustomer &&
                matchesBranch &&
                // matchesStatus &&
                matchesType &&
                matchesMissed;


            if (visible) {

                card.classList.remove('d-none');

                visibleCount++;

            } else {

                card.classList.add('d-none');

            }

        });


        if (searchEmpty) {

            if (
                journeyCards.length > 0 &&
                visibleCount === 0
            ) {

                searchEmpty.classList.remove('d-none');

            } else {

                searchEmpty.classList.add('d-none');

            }

        }
        if (visibleCountEl) {

            visibleCountEl.textContent = visibleCount;

        }

    }


    // جستجوی شماره مشتری

    if (searchInput) {

        searchInput.addEventListener(
            'input',
            filterJourneys
        );

    }


    // فیلتر شعبه

    if (branchFilter) {

        branchFilter.addEventListener(
            'change',
            filterJourneys
        );

    }


    // فیلتر وضعیت

    // if (statusFilter) {

    //     statusFilter.addEventListener(
    //         'change',
    //         filterJourneys
    //     );

    // }


    // فیلتر نوع مسیر

    if (typeFilter) {

        typeFilter.addEventListener(
            'change',
            filterJourneys
        );

    }
    if (missedFilter) {

        missedFilter.addEventListener(
            'change',
            filterJourneys
        );

    }

    /*
     * Bootstrap Collapse
     * تغییر جهت فلش را با event خود Bootstrap هماهنگ می‌کنیم.
     */

    document.querySelectorAll('.journey-card .collapse')
        .forEach(function(collapseElement) {

            collapseElement.addEventListener(
                'shown.bs.collapse',
                function() {

                    const header =
                        document.querySelector(
                            '[data-bs-target="#' +
                            this.id +
                            '"]'
                        );

                    if (header) {

                        header.setAttribute(
                            'aria-expanded',
                            'true'
                        );

                    }

                }
            );


            collapseElement.addEventListener(
                'hidden.bs.collapse',
                function() {

                    const header =
                        document.querySelector(
                            '[data-bs-target="#' +
                            this.id +
                            '"]'
                        );

                    if (header) {

                        header.setAttribute(
                            'aria-expanded',
                            'false'
                        );

                    }

                }
            );

        });

});
</script>

<div class="modal fade" id="callHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">تاریخچه مشتری</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body"></div>
        </div>
    </div>
</div>
<script src="<?= BASE_URL ?>build/js/call-history.js?ver=1"></script>
<?php
require_once BASE_PATH . '/app/views/includes/footer.php';

?>
<!-- اسکریپت مربوط به انتخاب شعب کاربر  -->

<script src="<?= BASE_URL ?>build/js/tom-select.complete.min.js"></script>

<script src="<?= BASE_URL ?>build/js/pages/social-platforms.js"></script>