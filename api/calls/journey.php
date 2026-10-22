<?php

/**
 * ثبت تماس در Journey مشتری
 *
 * فقط تماس‌های INBOUND و OUTBOUND وارد Journey می‌شوند.
 *
 * نکته:
 * ممکن است اطلاعات central_calls به دلیل ناقص بودن CDR اولیه
 * دارای call_type = UNKNOWN یا dst = NULL باشد.
 *
 * در این شرایط اگر:
 *
 *   - queue وجود داشته باشد
 *   - src شماره خارجی باشد
 *
 * تماس به عنوان INBOUND در نظر گرفته می‌شود.
 *
 * @param int $centralCallId
 * @return array
 * @throws Exception
 */
function registerCallJourney(int $centralCallId): array
{
    /*
     * =========================================================
     * 1. دریافت تماس از central_calls
     * =========================================================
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
     * =========================================================
     * 2. دریافت اطلاعات اولیه
     * =========================================================
     */

    $sourceServerId = (int)($call['source_server_id'] ?? 0);

    $src = trim(
        (string)($call['src'] ?? '')
    );

    $dst = trim(
        (string)($call['dst'] ?? '')
    );

    $queue = trim(
        (string)($call['queue'] ?? '')
    );

    $disposition = strtoupper(
        trim((string)($call['disposition'] ?? ''))
    );

    $callType = strtoupper(
        trim((string)($call['call_type'] ?? ''))
    );


    /*
     * =========================================================
     * 3. تشخیص Call Type
     * =========================================================
     *
     * حالت استاندارد:
     *
     * INBOUND
     * OUTBOUND
     *
     * اما ممکن است به علت ناقص بودن CDR:
     *
     * call_type = UNKNOWN
     * dst = NULL
     *
     * داشته باشیم.
     *
     * اگر Queue وجود داشته باشد و src شماره خارجی باشد،
     * این تماس را INBOUND در نظر می‌گیریم.
     */


    /*
     * تابع تشخیص داخلی بودن شماره
     *
     * طبق ساختار فعلی:
     * شماره داخلی = دقیقاً 4 رقم
     */

    $isSrcInternal =
        preg_match('/^\d{4}$/', $src) === 1;

    $isDstInternal =
        preg_match('/^\d{4}$/', $dst) === 1;


    /*
     * اگر call_type نامعتبر است، تلاش برای تشخیص مجدد
     */

    if (
        !in_array(
            $callType,
            ['INBOUND', 'OUTBOUND'],
            true
        )
    ) {

        /*
         * -----------------------------------------------------
         * UNKNOWN + Queue + شماره خارجی
         * = INBOUND
         * -----------------------------------------------------
         */

        if (
            $queue !== '' &&
            $src !== '' &&
            !$isSrcInternal
        ) {

            $callType = 'INBOUND';

        /*
         * -----------------------------------------------------
         * UNKNOWN + src داخلی + dst خارجی
         * = OUTBOUND
         * -----------------------------------------------------
         */

        } elseif (
            $src !== '' &&
            $isSrcInternal &&
            $dst !== '' &&
            !$isDstInternal
        ) {

            $callType = 'OUTBOUND';
        }
    }


    /*
     * =========================================================
     * 4. اگر همچنان قابل تشخیص نیست
     * =========================================================
     */

    if (
        !in_array(
            $callType,
            ['INBOUND', 'OUTBOUND'],
            true
        )
    ) {

        return [
            'status' => 'ignored',
            'reason' => 'CALL_TYPE_NOT_SUPPORTED',
            'original_call_type' => strtoupper(
                trim((string)($call['call_type'] ?? ''))
            ),
            'resolved_call_type' => $callType,
            'central_call_id' => $centralCallId
        ];
    }


    /*
     * =========================================================
     * 5. تعیین شماره مشتری
     * =========================================================
     */

    if ($callType === 'INBOUND') {

        /*
         * در تماس ورودی:
         *
         * src = مشتری
         */

        $customerNumber = $src;

    } else {

        /*
         * در تماس خروجی:
         *
         * dst = مشتری
         */

        $customerNumber = $dst;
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
     * =========================================================
     * 6. تعیین handled_by
     * =========================================================
     *
     * handled_by فقط وقتی قابل تعیین است که شماره داخلی
     * پاسخ‌دهنده را داشته باشیم.
     *
     * بنابراین:
     *
     * OUTBOUND:
     *      src
     *
     * INBOUND + ANSWERED:
     *      dst
     *
     * INBOUND + ANSWERED + dst NULL:
     *      NULL
     *
     * در View مقدار NULL را به «نامشخص» تبدیل می‌کنیم.
     */

    $handledBy = null;


    if ($callType === 'OUTBOUND') {

        $handledBy = $src;

        if ($handledBy === '') {
            $handledBy = null;
        }

    } elseif ($callType === 'INBOUND') {

        if ($disposition === 'ANSWERED') {

            /*
             * ممکن است dst به دلیل ناقص بودن CDR وجود نداشته باشد.
             */

            if ($dst !== '') {

                $handledBy = $dst;

            } else {

                $handledBy = null;
            }
        }
    }


    /*
     * =========================================================
     * 7. تعیین relation_type
     * =========================================================
     */

    if ($callType === 'OUTBOUND') {

        $relationType = 'OUTBOUND';

    } elseif ($disposition === 'ANSWERED') {

        $relationType = 'ANSWERED_INBOUND';

    } else {

        $relationType = 'UNANSWERED_INBOUND';
    }


    /*
     * =========================================================
     * 8. تعیین زمان فعالیت
     * =========================================================
     */

    $callDate = trim(
        (string)($call['calldate'] ?? '')
    );

    $callTimestamp = false;

    if ($callDate !== '') {
        $callTimestamp = strtotime($callDate);
    }


    /*
     * اگر تاریخ تماس نامعتبر یا خالی بود،
     * زمان فعلی استفاده می‌شود.
     */

    if ($callTimestamp === false) {

        $callTimestamp = time();

        $activityDateTime = date(
            'Y-m-d H:i:s',
            $callTimestamp
        );

    } else {

        $activityDateTime = date(
            'Y-m-d H:i:s',
            $callTimestamp
        );
    }


    /*
     * =========================================================
     * 9. تعیین Branch
     * =========================================================
     *
     * اولویت:
     *
     * 1. Queue
     * 2. Extension
     *
     * بنابراین حتی اگر dst = NULL باشد،
     * Queue می‌تواند Branch را مشخص کند.
     */


    $branchId = null;


    /*
     * ---------------------------------------------------------
     * 9-A. Queue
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
     * 9-B. Extension
     * ---------------------------------------------------------
     *
     * فقط اگر Queue نتوانست Branch را مشخص کند.
     */

    if ($branchId === null) {

        /*
         * INBOUND:
         *
         * معمولاً dst داخلی است.
         *
         * اگر dst نداریم، نمی‌توانیم از Extension استفاده کنیم.
         */

        if ($callType === 'INBOUND') {

            $extension = $dst;

        } else {

            $extension = $src;
        }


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
     * =========================================================
     * 10. Branch پیدا نشد
     * =========================================================
     */

    if ($branchId === null) {

        return [
            'status' => 'ignored',
            'reason' => 'BRANCH_NOT_FOUND',

            'central_call_id' => $centralCallId,

            'customer_number' => $customerNumber,

            'queue' => $queue,

            'call_type' => $callType,

            'handled_by' => $handledBy
        ];
    }


    /*
     * =========================================================
     * 11. بررسی Item قبلی
     * =========================================================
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
     * 12. اگر Item قبلاً وجود دارد
     * =========================================================
     */

    if ($existingItem) {

        $journeyId = (int)$existingItem['journey_id'];


        $oldRelationType = strtoupper(
            trim(
                (string)($existingItem['relation_type'] ?? '')
            )
        );


        $oldHandledBy =
            $existingItem['handled_by'] ?? null;


        /*
         * آیا Relation تغییر کرده؟
         */

        $relationChanged =
            $oldRelationType !== $relationType;


        /*
         * آیا handled_by تغییر کرده؟
         */

        $handledByChanged =
            (string)($oldHandledBy ?? '') !==
            (string)($handledBy ?? '');


        /*
         * اگر هیچ تغییری نیست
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
         * اصلاح Counterها
         * -----------------------------------------------------
         */

        $incomingDelta = 0;
        $answeredDelta = 0;
        $unansweredDelta = 0;
        $outboundDelta = 0;


        /*
         * اثر قبلی را حذف می‌کنیم
         */

        if ($oldRelationType === 'OUTBOUND') {

            $outboundDelta--;

        } elseif (
            $oldRelationType === 'ANSWERED_INBOUND'
        ) {

            $incomingDelta--;
            $answeredDelta--;

        } elseif (
            $oldRelationType === 'UNANSWERED_INBOUND'
        ) {

            $incomingDelta--;
            $unansweredDelta--;
        }


        /*
         * اثر جدید را اضافه می‌کنیم
         */

        if ($relationType === 'OUTBOUND') {

            $outboundDelta++;

        } elseif (
            $relationType === 'ANSWERED_INBOUND'
        ) {

            $incomingDelta++;
            $answeredDelta++;

        } elseif (
            $relationType === 'UNANSWERED_INBOUND'
        ) {

            $incomingDelta++;
            $unansweredDelta++;
        }


        /*
         * -----------------------------------------------------
         * Update Item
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
         * Update Counters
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
         * Update زمان Journey
         * -----------------------------------------------------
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


            if (
                $lastActivityTimestamp === false ||
                $callTimestamp > $lastActivityTimestamp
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
     * 13. پیدا کردن Journey باز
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
     * 14. بررسی اعتبار Journey قبلی
     * =========================================================
     */

    if ($journey) {

        $expiresTimestamp = strtotime(
            (string)$journey['expires_at']
        );


        /*
         * اگر تماس قبل از پایان 72 ساعت باشد،
         * همان Journey استفاده می‌شود.
         */

        if (
            $expiresTimestamp !== false &&
            $callTimestamp <= $expiresTimestamp
        ) {

            $journeyId = (int)$journey['id'];

        } else {

            /*
             * Journey قبلی منقضی شده.
             */

            execute_query(
                "
                UPDATE call_journeys
                SET
                    status = 'EXPIRED',
                    closed_at = ?,
                    closed_reason = '72_HOURS_EXPIRED',
                    updated_at = NOW()
                WHERE id = ?
                  AND status = 'OPEN'
                ",
                [
                    $activityDateTime,
                    (int)$journey['id']
                ],
                true
            );
        }
    }


    /*
     * =========================================================
     * 15. ایجاد Journey جدید
     * =========================================================
     */

    if ($journeyId === null) {

        $journeyType = $callType;


        $expiresAt = date(
            'Y-m-d H:i:s',
            $callTimestamp + (72 * 60 * 60)
        );


        /*
         * Counter اولیه
         */

        $initialIncoming = 0;
        $initialAnswered = 0;
        $initialUnanswered = 0;
        $initialOutbound = 0;


        if ($callType === 'OUTBOUND') {

            $initialOutbound = 1;

        } else {

            $initialIncoming = 1;


            if (
                $relationType === 'ANSWERED_INBOUND'
            ) {

                $initialAnswered = 1;

            } else {

                $initialUnanswered = 1;
            }
        }


        /*
         * ایجاد Journey
         */

        execute_query(
            "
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
            ",
            [
                $sourceServerId,
                $customerNumber,
                $branchId,
                $journeyType,

                $activityDateTime,
                $activityDateTime,
                $expiresAt,

                $initialIncoming,
                $initialAnswered,
                $initialUnanswered,
                $initialOutbound,

                $centralCallId,
                $centralCallId
            ],
            true
        );


        /*
         * دریافت Journey جدید
         */

        $newJourney = fetch_one(
            "
            SELECT
                id
            FROM call_journeys
            WHERE source_server_id = ?
              AND branch_id = ?
              AND customer_number = ?
              AND status = 'OPEN'
            ORDER BY id DESC
            LIMIT 1
            ",
            [
                $sourceServerId,
                $branchId,
                $customerNumber
            ]
        );


        if (!$newJourney) {

            throw new Exception(
                'Journey created but could not be retrieved.'
            );
        }


        $journeyId = (int)$newJourney['id'];

        $isNewJourney = true;
    }


    /*
     * =========================================================
     * 16. تعیین Sequence
     * =========================================================
     */

    $lastSequence = fetch_one(
        "
        SELECT
            COALESCE(
                MAX(sequence_no),
                0
            ) AS max_sequence
        FROM call_journey_items
        WHERE journey_id = ?
        ",
        [
            $journeyId
        ]
    );


    $sequenceNo =
        ((int)($lastSequence['max_sequence'] ?? 0)) + 1;


    /*
     * =========================================================
     * 17. ثبت Item
     * =========================================================
     */

    execute_query(
        "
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
        ",
        [
            $journeyId,
            $centralCallId,
            $sequenceNo,
            $relationType,
            $handledBy
        ],
        true
    );


    /*
     * =========================================================
     * 18. اگر Journey قبلی بوده Counter افزایش پیدا کند
     * =========================================================
     */

    if (!$isNewJourney) {

        $incomingIncrement = 0;
        $answeredIncrement = 0;
        $unansweredIncrement = 0;
        $outboundIncrement = 0;


        if ($callType === 'OUTBOUND') {

            $outboundIncrement = 1;

        } else {

            $incomingIncrement = 1;


            if (
                $relationType === 'ANSWERED_INBOUND'
            ) {

                $answeredIncrement = 1;

            } else {

                $unansweredIncrement = 1;
            }
        }


        $expiresAt = date(
            'Y-m-d H:i:s',
            $callTimestamp + (72 * 60 * 60)
        );


        execute_query(
            "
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
            ",
            [
                $incomingIncrement,
                $answeredIncrement,
                $unansweredIncrement,
                $outboundIncrement,

                $centralCallId,
                $activityDateTime,
                $expiresAt,

                $journeyId
            ],
            true
        );
    }


    /*
     * =========================================================
     * 19. نتیجه
     * =========================================================
     */

    return [
        'status' => 'registered',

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