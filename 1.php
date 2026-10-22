```php
/**
* ثبت / بروزرسانی تماس در Journey مشتری
*
* فقط برای تماس‌های INBOUND و OUTBOUND استفاده می‌شود.
*
* منطق:
*
* INBOUND:
* customer_number = src
*
* OUTBOUND:
* customer_number = dst
*
* handled_by:
*
* OUTBOUND:
* src = داخلی کارمند
*
* INBOUND + ANSWERED:
* dst = داخلی پاسخ‌دهنده
*
* INBOUND + NO ANSWER:
* NULL
*
* Counterهای call_journeys:
*
* incoming_count
* تعداد کل تماس‌های INBOUND
*
* answered_count
* تعداد INBOUND های ANSWERED
*
* unanswered_count
* تعداد INBOUND های غیر ANSWERED
*
* outbound_count
* تعداد تماس‌های OUTBOUND
*
* اگر یک central_call قبلاً در call_journey_items وجود داشته باشد
* و نسخه جدید آن برسد، تماس دوباره شمرده نمی‌شود؛
* بلکه در صورت تغییر وضعیت، Counterها اصلاح می‌شوند.
*
* @param int $centralCallId
* @return array
* @throws Exception
*/
function registerCallJourney(int $centralCallId): array
{
/*
* ---------------------------------------------------------
* 1. دریافت تماس از central_calls
* ---------------------------------------------------------
*/

$call = fetch_one(
"
SELECT
id,
source_server_id,
linkedid,
disposition,
calldate,
src,
dst,
did,
queue,
call_type,
duration,
billsec
FROM central_calls
WHERE id = ?
LIMIT 1
",
[
$centralCallId
]
);

if (!$call) {
throw new Exception(
"Central call not found: {$centralCallId}"
);
}


/*
* ---------------------------------------------------------
* 2. نوع تماس
* ---------------------------------------------------------
*/

$callType = strtoupper(
trim((string)($call['call_type'] ?? ''))
);

/*
* فقط INBOUND / OUTBOUND
*/

if (!in_array(
$callType,
['INBOUND', 'OUTBOUND'],
true
)) {

return [
'status' => 'ignored',
'reason' => 'CALL_TYPE_NOT_SUPPORTED',
'call_type' => $callType,
'central_call_id' => $centralCallId
];
}


/*
* ---------------------------------------------------------
* 3. شماره مشتری
* ---------------------------------------------------------
*/

if ($callType === 'INBOUND') {

$customerNumber = trim(
(string)($call['src'] ?? '')
);

} else {

$customerNumber = trim(
(string)($call['dst'] ?? '')
);
}

if ($customerNumber === '') {

return [
'status' => 'ignored',
'reason' => 'CUSTOMER_NUMBER_EMPTY',
'call_type' => $callType,
'central_call_id' => $centralCallId
];
}


/*
* ---------------------------------------------------------
* 4. تعیین Disposition
* ---------------------------------------------------------
*/

$disposition = strtoupper(
trim((string)($call['disposition'] ?? ''))
);


/*
* ---------------------------------------------------------
* 5. تعیین handled_by
* ---------------------------------------------------------
*
* OUTBOUND:
* src = داخلی کارمند
*
* INBOUND + ANSWERED:
* dst = داخلی پاسخ‌دهنده
*
* INBOUND + NO ANSWER:
* NULL
*/

$handledBy = null;

if ($callType === 'OUTBOUND') {

$handledBy = trim(
(string)($call['src'] ?? '')
);

if ($handledBy === '') {
$handledBy = null;
}

} elseif ($callType === 'INBOUND') {

if ($disposition === 'ANSWERED') {

$handledBy = trim(
(string)($call['dst'] ?? '')
);

if ($handledBy === '') {
$handledBy = null;
}
}
}


/*
* ---------------------------------------------------------
* 6. تعیین relation_type
* ---------------------------------------------------------
*/

if ($callType === 'OUTBOUND') {

$relationType = 'OUTBOUND';

} elseif ($disposition === 'ANSWERED') {

$relationType = 'ANSWERED_INBOUND';

} else {

$relationType = 'UNANSWERED_INBOUND';
}


/*
* ---------------------------------------------------------
* 7. تعیین زمان واقعی تماس
* ---------------------------------------------------------
*
* برای Journey از زمان خود تماس استفاده می‌کنیم.
*
* این مهم است چون ممکن است Push با چند دقیقه / ساعت تأخیر
* به سرور مرکزی برسد.
*/

$callDate = trim(
(string)($call['calldate'] ?? '')
);

if ($callDate === '') {

$activityDateTime = date('Y-m-d H:i:s');

} else {

$activityDateTime = date(
'Y-m-d H:i:s',
strtotime($callDate)
);
}


/*
* ---------------------------------------------------------
* 8. تعیین Branch
* ---------------------------------------------------------
*
* اولویت:
*
* Queue
* سپس Extension
*/

$sourceServerId = (int)$call['source_server_id'];

$branchId = null;

$queue = trim(
(string)($call['queue'] ?? '')
);


/*
* ---------------------------------------------------------
* 8-A. اگر Queue داریم
* ---------------------------------------------------------
*/

if ($queue !== '') {

$queueInfo = fetch_one(
"
SELECT
branch_id
FROM phone_queues
WHERE source_server_id = ?
AND queue_number = ?
AND is_active = 1
LIMIT 1
",
[
$sourceServerId,
$queue
]
);

if ($queueInfo) {

$branchId = (int)$queueInfo['branch_id'];
}
}


/*
* ---------------------------------------------------------
* 8-B. اگر Queue پیدا نشد، Extension
* ---------------------------------------------------------
*
* INBOUND:
* dst
*
* OUTBOUND:
* src
*/

if ($branchId === null) {

$extension = (
$callType === 'INBOUND'
? trim((string)($call['dst'] ?? ''))
: trim((string)($call['src'] ?? ''))
);

if ($extension !== '') {

$extensionInfo = fetch_one(
"
SELECT
branch_id
FROM phone_extensions
WHERE source_server_id = ?
AND extension = ?
AND is_active = 1
LIMIT 1
",
[
$sourceServerId,
$extension
]
);

if ($extensionInfo) {

$branchId = (int)$extensionInfo['branch_id'];
}
}
}


/*
* ---------------------------------------------------------
* 9. Branch پیدا نشد
* ---------------------------------------------------------
*/

if ($branchId === null) {

return [
'status' => 'ignored',
'reason' => 'BRANCH_NOT_FOUND',
'central_call_id' => $centralCallId,
'customer_number' => $customerNumber,
'queue' => $queue,
'call_type' => $callType
];
}


/*
* ---------------------------------------------------------
* 10. ابتدا بررسی می‌کنیم آیا این تماس قبلاً Item دارد
* ---------------------------------------------------------
*
* این بررسی باید قبل از ساخت Journey انجام شود.
*
* چون ممکن است central_call دوباره با version جدید
* برای همین تماس ارسال شده باشد.
*/

$existingItem = fetch_one(
"
SELECT
id,
journey_id,
relation_type,
handled_by
FROM call_journey_items
WHERE central_call_id = ?
LIMIT 1
",
[
$centralCallId
]
);


/*
* =========================================================
* 11. اگر Item قبلاً وجود دارد
* =========================================================
*
* یعنی تماس قبلاً در Journey ثبت شده.
*
* در این حالت:
*
* - تماس را دوباره به Counter اضافه نمی‌کنیم.
* - اگر relation_type تغییر کرده باشد، Counterها را اصلاح می‌کنیم.
* - handled_by را بروزرسانی می‌کنیم.
*/

if ($existingItem) {

$journeyId = (int)$existingItem['journey_id'];

$oldRelationType = strtoupper(
trim((string)($existingItem['relation_type'] ?? ''))
);

$oldHandledBy = $existingItem['handled_by'] ?? null;


/*
* -----------------------------------------------------
* آیا نوع رابطه تغییر کرده؟
* -----------------------------------------------------
*/

$relationChanged =
($oldRelationType !== $relationType);


/*
* -----------------------------------------------------
* آیا handled_by تغییر کرده؟
* -----------------------------------------------------
*/

$handledByChanged =
((string)($oldHandledBy ?? '') !==
(string)($handledBy ?? ''));


/*
* -----------------------------------------------------
* اگر هیچ تغییری وجود ندارد
* -----------------------------------------------------
*/

if (
!$relationChanged &&
!$handledByChanged
) {

return [
'status' => 'already_registered',
'journey_id' => $journeyId,
'central_call_id' => $centralCallId,
'customer_number' => $customerNumber,
'branch_id' => $branchId,
'call_type' => $callType,
'relation_type' => $relationType,
'handled_by' => $handledBy
];
}


/*
* -----------------------------------------------------
* محاسبه تغییر Counter
* -----------------------------------------------------
*
* ابتدا اثر Item قبلی را حذف می‌کنیم.
* سپس اثر Item جدید را اضافه می‌کنیم.
*/


$incomingDelta = 0;
$answeredDelta = 0;
$unansweredDelta = 0;
$outboundDelta = 0;


/*
* اثر Relation قبلی
*/

if ($oldRelationType === 'OUTBOUND') {

$outboundDelta--;

} elseif ($oldRelationType === 'ANSWERED_INBOUND') {

$incomingDelta--;
$answeredDelta--;

} elseif ($oldRelationType === 'UNANSWERED_INBOUND') {

$incomingDelta--;
$unansweredDelta--;
}


/*
* اثر Relation جدید
*/

if ($relationType === 'OUTBOUND') {

$outboundDelta++;

} elseif ($relationType === 'ANSWERED_INBOUND') {

$incomingDelta++;
$answeredDelta++;

} elseif ($relationType === 'UNANSWERED_INBOUND') {

$incomingDelta++;
$unansweredDelta++;
}


/*
* -----------------------------------------------------
* بروزرسانی Item
* -----------------------------------------------------
*/

execute_query(
"
UPDATE call_journey_items
SET
relation_type = ?,
handled_by = ?
WHERE id = ?
",
[
$relationType,
$handledBy,
(int)$existingItem['id']
],
true
);


/*
* -----------------------------------------------------
* بروزرسانی Counterهای Journey
* -----------------------------------------------------
*/

execute_query(
"
UPDATE call_journeys
SET
incoming_count =
GREATEST(
0,
incoming_count + ?
),

answered_count =
GREATEST(
0,
answered_count + ?
),

unanswered_count =
GREATEST(
0,
unanswered_count + ?
),

outbound_count =
GREATEST(
0,
outbound_count + ?
),

updated_at = NOW()

WHERE id = ?
",
[
$incomingDelta,
$answeredDelta,
$unansweredDelta,
$outboundDelta,
$journeyId
],
true
);


/*
* -----------------------------------------------------
* تمدید Journey
* -----------------------------------------------------
*
* چون این تماس قبلاً فعالیت ثبت‌شده بوده، صرفاً در صورتی
* که زمان تماس جدیدتر از last_activity باشد، زمان Journey
* را تغییر می‌دهیم.
*/

$journeyInfo = fetch_one(
"
SELECT
last_activity_at
FROM call_journeys
WHERE id = ?
LIMIT 1
",
[
$journeyId
]
);


if ($journeyInfo) {

$lastActivityTimestamp = strtotime(
(string)$journeyInfo['last_activity_at']
);

$callTimestamp = strtotime(
$activityDateTime
);

if (
$callTimestamp !== false &&
(
$lastActivityTimestamp === false ||
$callTimestamp > $lastActivityTimestamp
)
) {

$newExpiresAt = date(
'Y-m-d H:i:s',
$callTimestamp + (72 * 60 * 60)
);

execute_query(
"
UPDATE call_journeys
SET
last_activity_at = ?,
expires_at = ?,
last_call_id = ?,
updated_at = NOW()
WHERE id = ?
",
[
$activityDateTime,
$newExpiresAt,
$centralCallId,
$journeyId
],
true
);
}
}


return [
'status' => 'updated',
'journey_id' => $journeyId,
'central_call_id' => $centralCallId,
'customer_number' => $customerNumber,
'branch_id' => $branchId,
'call_type' => $callType,
'relation_type' => $relationType,
'handled_by' => $handledBy
];
}


/*
* =========================================================
* 12. پیدا کردن Journey باز
* =========================================================
*/

$journey = fetch_one(
"
SELECT
id,
status,
started_at,
last_activity_at,
expires_at,
incoming_count,
answered_count,
unanswered_count,
outbound_count,
first_call_id,
last_call_id
FROM call_journeys
WHERE source_server_id = ?
AND branch_id = ?
AND customer_number = ?
AND status = 'OPEN'
ORDER BY last_activity_at DESC
LIMIT 1
",
[
$sourceServerId,
$branchId,
$customerNumber
]
);


$journeyId = null;

$isNewJourney = false;


/*
* =========================================================
* 13. بررسی Journey قبلی
* =========================================================
*/

if ($journey) {

$expiresTimestamp = strtotime(
(string)$journey['expires_at']
);

$callTimestamp = strtotime(
$activityDateTime
);


/*
* اگر زمان تماس قابل محاسبه نبود،
* از زمان فعلی استفاده می‌کنیم.
*/

if ($callTimestamp === false) {
$callTimestamp = time();
}


/*
* هنوز Journey معتبر است
*/

if (
$expiresTimestamp !== false &&
$callTimestamp <= $expiresTimestamp ) { $journeyId=(int)$journey['id']; } else { /* * Journey قبلی منقضی شده */
    execute_query( "
                UPDATE call_journeys
                SET
                    status = 'EXPIRED',
                    closed_at = ?,
                    closed_reason = '72_HOURS_EXPIRED',
                    updated_at = NOW()
                WHERE id = ?
                  AND status = 'OPEN'
                " , [ date( 'Y-m-d H:i:s' , $callTimestamp ), (int)$journey['id'] ], true ); } } /*
    *=========================================================* 14. ساخت Journey جدید
    *=========================================================*/ if ($journeyId===null) { $journeyType=$callType; /* *
    زمان انقضا از زمان خود تماس + 72 ساعت */ $callTimestamp=strtotime( $activityDateTime ); if ($callTimestamp===false)
    { $callTimestamp=time(); } $expiresAt=date( 'Y-m-d H:i:s' , $callTimestamp + (72 * 60 * 60) ); /* *
    ----------------------------------------------------- * Counter اولیه Journey *
    ----------------------------------------------------- */ $initialIncoming=0; $initialAnswered=0;
    $initialUnanswered=0; $initialOutbound=0; if ($callType==='OUTBOUND' ) { $initialOutbound=1; } else {
    $initialIncoming=1; if ($relationType==='ANSWERED_INBOUND' ) { $initialAnswered=1; } else { $initialUnanswered=1; }
    } /* * ----------------------------------------------------- * INSERT Journey *
    ----------------------------------------------------- */ execute_query( "
            INSERT INTO call_journeys (
                source_server_id,
                customer_number,
                branch_id,
                journey_type,
                status,
                started_at,
                last_activity_at,
                expires_at,

                incoming_count,
                answered_count,
                unanswered_count,
                outbound_count,

                first_call_id,
                last_call_id,

                created_at,
                updated_at
            )
            VALUES (
                ?,
                ?,
                ?,
                ?,
                'OPEN',
                ?,
                ?,
                ?,

                ?,
                ?,
                ?,
                ?,

                ?,
                ?,

                NOW(),
                NOW()
            )
            " , [ $sourceServerId, $customerNumber, $branchId, $journeyType, $activityDateTime, $activityDateTime,
    $expiresAt, $initialIncoming, $initialAnswered, $initialUnanswered, $initialOutbound, $centralCallId, $centralCallId
    ], true ); /* * ----------------------------------------------------- * دریافت ID Journey *
    ----------------------------------------------------- */ $newJourney=fetch_one( "
            SELECT
                id
            FROM call_journeys
            WHERE source_server_id = ?
              AND branch_id = ?
              AND customer_number = ?
              AND status = 'OPEN'
            ORDER BY id DESC
            LIMIT 1
            " , [ $sourceServerId, $branchId, $customerNumber ] ); if (!$newJourney) { throw new
    Exception( 'Journey created but could not be retrieved.' ); } $journeyId=(int)$newJourney['id']; $isNewJourney=true;
    } /* *=========================================================* 15. sequence_no
    *=========================================================*/ $lastSequence=fetch_one( "
        SELECT
            COALESCE(
                MAX(sequence_no),
                0
            ) AS max_sequence
        FROM call_journey_items
        WHERE journey_id = ?
        " , [ $journeyId ] ); $sequenceNo=((int)($lastSequence['max_sequence'] ?? 0)) + 1; /*
    *=========================================================* 16. ثبت Item
    *=========================================================*/ execute_query( "
        INSERT INTO call_journey_items (
            journey_id,
            central_call_id,
            sequence_no,
            relation_type,
            handled_by,
            created_at
        )
        VALUES (
            ?,
            ?,
            ?,
            ?,
            ?,
            NOW()
        )
        " , [ $journeyId, $centralCallId, $sequenceNo, $relationType, $handledBy ], true ); /*
    *=========================================================* 17. اگر Journey موجود بوده، Counterها را افزایش بده
    *=========================================================* * اگر Journey تازه ساخته شده باشد، Counterها قبلاً هنگام
    * INSERT مقداردهی شده‌اند. * * بنابراین در Journey جدید نباید دوباره +1 کنیم. */ if (!$isNewJourney) {
    $incomingIncrement=0; $answeredIncrement=0; $unansweredIncrement=0; $outboundIncrement=0; if ($callType==='OUTBOUND'
    ) { $outboundIncrement=1; } else { $incomingIncrement=1; if ($relationType==='ANSWERED_INBOUND' ) {
    $answeredIncrement=1; } else { $unansweredIncrement=1; } } execute_query( "
            UPDATE call_journeys
            SET
                incoming_count =
                    incoming_count + ?,

                answered_count =
                    answered_count + ?,

                unanswered_count =
                    unanswered_count + ?,

                outbound_count =
                    outbound_count + ?,

                last_call_id = ?,

                last_activity_at = ?,

                expires_at = ?,

                updated_at = NOW()

            WHERE id = ?
            " , [ $incomingIncrement, $answeredIncrement, $unansweredIncrement, $outboundIncrement, $centralCallId,
    $activityDateTime, date( 'Y-m-d H:i:s' , strtotime($activityDateTime) + (72 * 60 * 60) ), $journeyId ], true ); }
    else { /* * Journey جدید همین تماس را دارد، * اما last_call_id و زمان‌ها را صریحاً تنظیم می‌کنیم. */ execute_query( "
            UPDATE call_journeys
            SET
                last_call_id = ?,
                last_activity_at = ?,
                expires_at = ?,
                updated_at = NOW()
            WHERE id = ?
            " , [ $centralCallId, $activityDateTime, date( 'Y-m-d H:i:s' , strtotime($activityDateTime) + (72 * 60 *
    60) ), $journeyId ], true ); } /* *=========================================================* 18. نتیجه
    *=========================================================*/ return [ 'status'=> 'registered',

    'journey_id' => $journeyId,

    'central_call_id' => $centralCallId,

    'customer_number' => $customerNumber,

    'branch_id' => $branchId,

    'call_type' => $callType,

    'relation_type' => $relationType,

    'handled_by' => $handledBy,

    'sequence_no' => $sequenceNo,

    'new_journey' => $isNewJourney
    ];
    }
    ```

    ### یک نکته مهم در این نسخه

    من عمداً یک مشکل موجود در نسخه قبلی را هم اصلاح کردم.

    در نسخه قبلی، اگر مثلاً تماس `479` ابتدا با:

    ```text
    NO ANSWER
    ```

    ثبت شده باشد:

    ```text
    incoming_count +1
    unanswered_count +1
    ```

    و بعد همان `central_call` با `version` جدید برسد و تبدیل شود به:

    ```text
    ANSWERED
    ```

    کد قبلی چون `call_journey_items` را پیدا می‌کرد، فقط `already_registered` برمی‌گرداند و Journey همچنان اشتباه
    می‌ماند:

    ```text
    incoming_count +1
    unanswered_count +1
    answered_count 0
    ```

    در نسخه جدید، همان Item اصلاح می‌شود:

    ```text
    UNANSWERED_INBOUND
    ↓
    ANSWERED_INBOUND
    ```

    و Counterها هم اصلاح می‌شوند:

    ```text
    incoming_count بدون تغییر
    unanswered_count -1
    answered_count +1
    ```

    و `handled_by` هم از:

    ```text
    NULL
    ```

    به مثلاً:

    ```text
    3877
    ```

    تغییر می‌کند.

    ---

    ### نتیجه برای نمونه‌های خودت

    برای این رکورد:

    ```text
    id = 413
    src = 9337491769
    dst = 3797
    queue = 605
    call_type = INBOUND
    disposition = ANSWERED
    ```

    ثبت می‌شود:

    ```text
    call_journey_items

    relation_type = ANSWERED_INBOUND
    handled_by = 3797
    ```

    و در `call_journeys`:

    ```text
    incoming_count +1
    answered_count +1
    unanswered_count +0
    outbound_count +0
    ```

    برای:

    ```text
    id = 479
    src = 9366333109
    dst = 3877
    queue = 604
    call_type = INBOUND
    disposition = NO ANSWER
    ```

    می‌شود:

    ```text
    relation_type = UNANSWERED_INBOUND
    handled_by = NULL
    ```

    و:

    ```text
    incoming_count +1
    answered_count +0
    unanswered_count +1
    outbound_count +0
    ```

    و برای یک تماس خروجی مثلاً:

    ```text
    src = 3877
    dst = 9366333109
    call_type = OUTBOUND
    ```

    می‌شود:

    ```text
    relation_type = OUTBOUND
    handled_by = 3877
    ```

    و:

    ```text
    incoming_count +0
    answered_count +0
    unanswered_count +0
    outbound_count +1
    ```

    یک نکته هم در مورد `answered_by` و `followup_by` در `call_journeys`: **در این بازنویسی عمداً آنها را دست نزدم**، چون
    طبق ساختاری که الان تعیین کرده‌ایم اطلاعات «چه کسی این تماس را هندل کرده» باید در `call_journey_items.handled_by`
    باشد. بنابراین فعلاً نباید اطلاعات را دوباره در سطح Journey کپی کنیم.