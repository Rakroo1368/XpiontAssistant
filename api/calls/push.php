<?php

declare(strict_types=1);

require_once $_SERVER['DOCUMENT_ROOT'] . '/app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');


/*
|--------------------------------------------------------------------------
| Only POST
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Method Not Allowed'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| API Token
|--------------------------------------------------------------------------
*/

const PUSH_API_TOKEN = 'qwertyuiop123456789';


/*
|--------------------------------------------------------------------------
| Journey Helper
|--------------------------------------------------------------------------
|
| فقط برای INBOUND و OUTBOUND اجرا می‌شود.
|
*/

function registerCallJourney(int $centralCallId): array
{
    /*
    |--------------------------------------------------------------------------
    | 1. دریافت تماس از central_calls
    |--------------------------------------------------------------------------
    */

    $call = fetch_one(
        "SELECT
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
         LIMIT 1",
        [
            $centralCallId
        ]
    );


    if (!$call) {

        throw new RuntimeException(
            "Central call not found: {$centralCallId}"
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 2. فقط INBOUND / OUTBOUND
    |--------------------------------------------------------------------------
    */

    $callType = strtoupper(
        trim((string)($call['call_type'] ?? ''))
    );


    if (!in_array(
        $callType,
        ['INBOUND', 'OUTBOUND'],
        true
    )) {

        return [
            'status' => 'ignored',
            'reason' => 'CALL_TYPE_NOT_SUPPORTED',
            'call_type' => $callType
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | 3. تعیین شماره مشتری
    |--------------------------------------------------------------------------
    |
    | INBOUND:
    |      src = customer
    |
    | OUTBOUND:
    |      dst = customer
    |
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
            'call_id' => $centralCallId
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | 4. تعیین Branch
    |--------------------------------------------------------------------------
    |
    | اول Queue
    | سپس Extension
    |
    */

    $sourceServerId = (int)$call['source_server_id'];

    $branchId = null;


    /*
    |--------------------------------------------------------------------------
    | 4-A. اگر Queue داریم
    |--------------------------------------------------------------------------
    */

    $queue = trim(
        (string)($call['queue'] ?? '')
    );


    if ($queue !== '') {

        $queueInfo = fetch_one(
            "SELECT
                branch_id
             FROM phone_queues
             WHERE source_server_id = ?
               AND queue_number = ?
               AND is_active = 1
             LIMIT 1",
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
    |--------------------------------------------------------------------------
    | 4-B. اگر Queue پیدا نشد، Extension
    |--------------------------------------------------------------------------
    |
    | INBOUND:
    |      dst = extension
    |
    | OUTBOUND:
    |      src = extension
    |
    */

    if ($branchId === null) {

        $extension = (
            $callType === 'INBOUND'
            ? trim((string)($call['dst'] ?? ''))
            : trim((string)($call['src'] ?? ''))
        );


        if ($extension !== '') {

            $extensionInfo = fetch_one(
                "SELECT
                    branch_id
                 FROM phone_extensions
                 WHERE source_server_id = ?
                   AND extension = ?
                   AND is_active = 1
                 LIMIT 1",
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
    |--------------------------------------------------------------------------
    | اگر Branch پیدا نشد
    |--------------------------------------------------------------------------
    */

    if ($branchId === null) {

        return [
            'status' => 'ignored',
            'reason' => 'BRANCH_NOT_FOUND',
            'call_id' => $centralCallId,
            'customer_number' => $customerNumber,
            'queue' => $queue
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | 5. پیدا کردن Journey باز
    |--------------------------------------------------------------------------
    |
    | Journey بر اساس:
    |
    | source_server
    | branch
    | customer
    |
    */

    $journey = fetch_one(
        "SELECT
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
         LIMIT 1",
        [
            $sourceServerId,
            $branchId,
            $customerNumber
        ]
    );


    $now = date('Y-m-d H:i:s');

    $journeyId = null;

    $newJourney = false;


    /*
    |--------------------------------------------------------------------------
    | 6. بررسی Journey قبلی
    |--------------------------------------------------------------------------
    */

    if ($journey) {

        $expiresTimestamp = strtotime(
            (string)$journey['expires_at']
        );


        /*
        | هنوز داخل بازه 72 ساعت هستیم
        */

        if (
            $expiresTimestamp !== false &&
            time() <= $expiresTimestamp
        ) {

            $journeyId = (int)$journey['id'];

        } else {

            /*
            | Journey منقضی شده
            */

            execute_query(
                "UPDATE call_journeys
                 SET
                    status = 'EXPIRED',
                    closed_at = ?,
                    closed_reason = '72_HOURS_EXPIRED',
                    updated_at = NOW()
                 WHERE id = ?
                   AND status = 'OPEN'",
                [
                    $now,
                    (int)$journey['id']
                ],
                true
            );
        }
    }


    /*
    |--------------------------------------------------------------------------
    | 7. ساخت Journey جدید
    |--------------------------------------------------------------------------
    */

    if ($journeyId === null) {

        $expiresAt = date(
            'Y-m-d H:i:s',
            time() + (72 * 60 * 60)
        );


        execute_query(
            "INSERT INTO call_journeys (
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
                ?, ?, ?, ?, 'OPEN',
                ?, ?, ?,
                0, 0, 0, 0,
                ?, ?,
                NOW(), NOW()
            )",
            [
                $sourceServerId,
                $customerNumber,
                $branchId,
                $callType,
                $now,
                $now,
                $expiresAt,
                $centralCallId,
                $centralCallId
            ],
            true
        );


        /*
        |--------------------------------------------------------------------------
        | دریافت Journey جدید
        |--------------------------------------------------------------------------
        |
        | چون helper فعلی execute_query در اختیار ماست،
        | ID را با query برمی‌داریم.
        |
        */

        $newJourney = fetch_one(
            "SELECT
                id
             FROM call_journeys
             WHERE source_server_id = ?
               AND branch_id = ?
               AND customer_number = ?
               AND status = 'OPEN'
             ORDER BY id DESC
             LIMIT 1",
            [
                $sourceServerId,
                $branchId,
                $customerNumber
            ]
        );


        if (!$newJourney) {

            throw new RuntimeException(
                'Journey created but could not be retrieved.'
            );
        }


        $journeyId = (int)$newJourney['id'];

        $newJourneyCreated = true;

    } else {

        $newJourneyCreated = false;
    }


    /*
    |--------------------------------------------------------------------------
    | 8. جلوگیری از ثبت دوباره تماس
    |--------------------------------------------------------------------------
    */

    $existingItem = fetch_one(
        "SELECT
            id,
            journey_id
         FROM call_journey_items
         WHERE central_call_id = ?
         LIMIT 1",
        [
            $centralCallId
        ]
    );


    if ($existingItem) {

        return [
            'status' => 'already_registered',
            'journey_id' => (int)$existingItem['journey_id'],
            'central_call_id' => $centralCallId,
            'customer_number' => $customerNumber,
            'branch_id' => $branchId
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | 9. تعیین relation_type
    |--------------------------------------------------------------------------
    */

    $disposition = strtoupper(
        trim((string)($call['disposition'] ?? ''))
    );


    if ($callType === 'OUTBOUND') {

        $relationType = 'OUTBOUND';

    } elseif ($disposition === 'ANSWERED') {

        $relationType = 'ANSWERED_INBOUND';

    } else {

        $relationType = 'UNANSWERED_INBOUND';
    }


    /*
    |--------------------------------------------------------------------------
    | 10. sequence_no
    |--------------------------------------------------------------------------
    */

    $sequence = fetch_one(
        "SELECT
            COALESCE(
                MAX(sequence_no),
                0
            ) AS max_sequence
         FROM call_journey_items
         WHERE journey_id = ?",
        [
            $journeyId
        ]
    );


    $sequenceNo =
        ((int)($sequence['max_sequence'] ?? 0)) + 1;


    /*
    |--------------------------------------------------------------------------
    | 11. ثبت Item
    |--------------------------------------------------------------------------
    */

    execute_query(
        "INSERT INTO call_journey_items (
            journey_id,
            central_call_id,
            sequence_no,
            relation_type,
            created_at
        )
        VALUES (
            ?, ?, ?, ?, NOW()
        )",
        [
            $journeyId,
            $centralCallId,
            $sequenceNo,
            $relationType
        ],
        true
    );


    /*
    |--------------------------------------------------------------------------
    | 12. محاسبه Counters
    |--------------------------------------------------------------------------
    */

    $incomingIncrement = 0;

    $answeredIncrement = 0;

    $unansweredIncrement = 0;

    $outboundIncrement = 0;


    if ($callType === 'OUTBOUND') {

        $outboundIncrement = 1;

    } else {

        $incomingIncrement = 1;


        if ($relationType === 'ANSWERED_INBOUND') {

            $answeredIncrement = 1;

        } else {

            $unansweredIncrement = 1;
        }
    }


    /*
    |--------------------------------------------------------------------------
    | 13. تمدید 72 ساعت
    |--------------------------------------------------------------------------
    |
    | هر تماس جدید qualifying activity محسوب می‌شود.
    |
    */

    $newExpiresAt = date(
        'Y-m-d H:i:s',
        time() + (72 * 60 * 60)
    );


    execute_query(
        "UPDATE call_journeys
         SET
            last_activity_at = ?,
            expires_at = ?,

            incoming_count =
                incoming_count + ?,

            answered_count =
                answered_count + ?,

            unanswered_count =
                unanswered_count + ?,

            outbound_count =
                outbound_count + ?,

            last_call_id = ?,

            updated_at = NOW()

         WHERE id = ?",
        [
            $now,
            $newExpiresAt,
            $incomingIncrement,
            $answeredIncrement,
            $unansweredIncrement,
            $outboundIncrement,
            $centralCallId,
            $journeyId
        ],
        true
    );


    /*
    |--------------------------------------------------------------------------
    | 14. نتیجه
    |--------------------------------------------------------------------------
    */

    return [
        'status' => 'registered',
        'journey_id' => $journeyId,
        'central_call_id' => $centralCallId,
        'customer_number' => $customerNumber,
        'branch_id' => $branchId,
        'call_type' => $callType,
        'relation_type' => $relationType,
        'sequence_no' => $sequenceNo,
        'new_journey' => $newJourneyCreated
    ];
}


/*
|--------------------------------------------------------------------------
| Receive JSON
|--------------------------------------------------------------------------
*/

$rawInput = file_get_contents('php://input');


if (
    $rawInput === false ||
    trim($rawInput) === ''
) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Empty request body'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


$data = json_decode(
    $rawInput,
    true
);


if (!is_array($data)) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid JSON'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

$token = $data['token'] ?? '';


if (
    !is_string($token) ||
    !hash_equals(
        PUSH_API_TOKEN,
        $token
    )
) {

    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| Source Server
|--------------------------------------------------------------------------
*/

$sourceServerId =
    (int)($data['source_server_id'] ?? 0);


if ($sourceServerId <= 0) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid source_server_id'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| Validate Source Server
|--------------------------------------------------------------------------
*/

$sourceServer = fetch_one(
    "SELECT
        id,
        name,
        code,
        is_active
     FROM source_servers
     WHERE id = ?
     LIMIT 1",
    [
        $sourceServerId
    ]
);


if (!$sourceServer) {

    http_response_code(404);

    echo json_encode([
        'success' => false,
        'message' => 'Source server not found'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


if (
    (int)$sourceServer['is_active'] !== 1
) {

    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'Source server is inactive'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| Calls
|--------------------------------------------------------------------------
*/

$calls = $data['calls'] ?? [];


if (!is_array($calls)) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid calls data'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


if (count($calls) === 0) {

    echo json_encode([
        'success' => true,
        'message' => 'No calls to process',
        'source_server_id' => $sourceServerId,
        'received' => 0,
        'inserted' => 0,
        'updated' => 0,
        'skipped' => 0,
        'journeys_registered' => 0
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| Counters
|--------------------------------------------------------------------------
*/

$inserted = 0;

$updated = 0;

$skipped = 0;

$journeysRegistered = 0;

$journeysIgnored = 0;
$smsQueued = 0;


/*
|--------------------------------------------------------------------------
| Process Calls
|--------------------------------------------------------------------------
*/

try {

    foreach ($calls as $call) {

        /*
        |--------------------------------------------------------------------------
        | Validate Item
        |--------------------------------------------------------------------------
        */

        if (!is_array($call)) {

            $skipped++;

            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | Linked ID
        |--------------------------------------------------------------------------
        */

        $linkedid = trim(
            (string)($call['linkedid'] ?? '')
        );


        if ($linkedid === '') {

            $skipped++;

            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | Version
        |--------------------------------------------------------------------------
        */

        $version = max(
            1,
            (int)($call['version'] ?? 1)
        );


        /*
        |--------------------------------------------------------------------------
        | Data
        |--------------------------------------------------------------------------
        */

        $disposition =
            $call['disposition'] ?? null;


        $calldate =
            $call['calldate'] ?? null;


        $src =
            $call['src'] ?? null;


        $dst =
            $call['dst'] ?? null;


        $did =
            $call['did'] ?? null;


        $queue =
            $call['queue'] ?? null;


        $callType =
            $call['call_type'] ?? null;


        $duration = max(
            0,
            (int)($call['duration'] ?? 0)
        );


        $billsec = max(
            0,
            (int)($call['billsec'] ?? 0)
        );


        /*
        |--------------------------------------------------------------------------
        | Existing Central Call
        |--------------------------------------------------------------------------
        */

        $existing = fetch_one(
            "SELECT
                id,
                version
             FROM central_calls
             WHERE source_server_id = ?
               AND linkedid = ?
             LIMIT 1",
            [
                $sourceServerId,
                $linkedid
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | Central Call ID
        |--------------------------------------------------------------------------
        */

        $centralCallId = null;

        $shouldRegisterJourney = false;


        /*
        |--------------------------------------------------------------------------
        | INSERT
        |--------------------------------------------------------------------------
        */

        if (!$existing) {

            execute_query(
                "INSERT INTO central_calls (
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
                    billsec,
                    version
                )
                VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                )",
                [
                    $sourceServerId,
                    $linkedid,
                    $disposition,
                    $calldate,
                    $src,
                    $dst,
                    $did,
                    $queue,
                    $callType,
                    $duration,
                    $billsec,
                    $version
                ],
                true
            );


            /*
            |--------------------------------------------------------------------------
            | دریافت ID رکورد ایجاد شده
            |--------------------------------------------------------------------------
            */

            $insertedCall = fetch_one(
                "SELECT
                    id
                 FROM central_calls
                 WHERE source_server_id = ?
                   AND linkedid = ?
                 LIMIT 1",
                [
                    $sourceServerId,
                    $linkedid
                ]
            );


            if (!$insertedCall) {

                throw new RuntimeException(
                    "Central call inserted but ID not found. LinkedID: {$linkedid}"
                );
            }


            $centralCallId =
                (int)$insertedCall['id'];


            $inserted++;

            $shouldRegisterJourney = true;
        }


        /*
        |--------------------------------------------------------------------------
        | Existing Version
        |--------------------------------------------------------------------------
        */

        else {

            $centralCallId =
                (int)$existing['id'];


            $existingVersion =
                (int)$existing['version'];


            /*
            |--------------------------------------------------------------------------
            | Same / Older Version
            |--------------------------------------------------------------------------
            */

            if ($version <= $existingVersion) {

                $skipped++;

                continue;
            }


            /*
            |--------------------------------------------------------------------------
            | UPDATE Newer Version
            |--------------------------------------------------------------------------
            */

            execute_query(
                "UPDATE central_calls
                 SET
                    disposition = ?,
                    calldate = ?,
                    src = ?,
                    dst = ?,
                    did = ?,
                    queue = ?,
                    call_type = ?,
                    duration = ?,
                    billsec = ?,
                    version = ?,
                    updated_at = NOW()
                 WHERE source_server_id = ?
                   AND linkedid = ?
                   AND version < ?",
                [
                    $disposition,
                    $calldate,
                    $src,
                    $dst,
                    $did,
                    $queue,
                    $callType,
                    $duration,
                    $billsec,
                    $version,
                    $sourceServerId,
                    $linkedid,
                    $version
                ],
                true
            );


            $updated++;

            $shouldRegisterJourney = true;
        }


        /*
        |--------------------------------------------------------------------------
        | Register Journey
        |--------------------------------------------------------------------------
        |
        | فقط INBOUND / OUTBOUND
        |
        */

        if ($shouldRegisterJourney) {

            $normalizedCallType =
                strtoupper(
                    trim((string)$callType)
                );


            if (
                in_array(
                    $normalizedCallType,
                    ['INBOUND', 'OUTBOUND'],
                    true
                )
            ) {

                $journeyResult =
                    registerCallJourney(
                        $centralCallId
                    );


                // Automatic SMS for inbound calls (queued; the cron worker sends it).
                // Must never break call ingestion.
                if ($normalizedCallType === 'INBOUND') {
                    try {
                        require_once BASE_PATH . '/app/services/InboundCallSmsService.php';
                        $smsResult = (new InboundCallSmsService())->enqueueForCall($centralCallId);
                        if (($smsResult['status'] ?? '') === 'queued') {
                            $smsQueued++;
                        }
                    } catch (Throwable $smsError) {
                        error_log('[push.php inbound sms] ' . $smsError->getMessage());
                    }
                }

                if (
                    ($journeyResult['status'] ?? '')
                    === 'registered'
                ) {

                    $journeysRegistered++;

                } elseif (
                    ($journeyResult['status'] ?? '')
                    === 'ignored'
                ) {

                    $journeysIgnored++;
                }
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Response
    |--------------------------------------------------------------------------
    */

    echo json_encode([
        'success' => true,
        'source_server_id' => $sourceServerId,
        'source_server_code' => $sourceServer['code'],
        'received' => count($calls),
        'inserted' => $inserted,
        'updated' => $updated,
        'skipped' => $skipped,
        'journeys_registered' => $journeysRegistered,
        'journeys_ignored' => $journeysIgnored,
        'inbound_sms_queued' => $smsQueued
    ], JSON_UNESCAPED_UNICODE);


} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Server error',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

