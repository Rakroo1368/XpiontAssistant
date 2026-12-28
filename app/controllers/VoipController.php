<?php

class VoipController
{
    private const JOURNEYS_TABLE = 'call_journeys';
    private const JOURNEY_ITEMS_TABLE = 'call_journey_items';
    private const CALLS_TABLE = 'central_calls';
    private const BRANCHES_TABLE = 'branches';
    private const USER_BRANCHES_TABLE = 'user_branches';
    private const PERMISSION = 'View_Calls_List';

    public function index(): void
    {
        require_login();

        $user_info = current_user();

        abort_if_cannot(self::PERMISSION);

        $userId = (int)$user_info['id'];

        /*
        |--------------------------------------------------------------------------
        | Accessible Branches
        |--------------------------------------------------------------------------
        */

        $branches = $this->getAccessibleBranches();

        /*
        |--------------------------------------------------------------------------
        | Fetch Active Call Journeys
        |--------------------------------------------------------------------------
        |
        | فقط مسیرهایی که:
        |
        | 1. متعلق به شعب تحت دسترسی کاربر هستند
        | 2. وضعیت آنها OPEN است
        | 3. هنوز منقضی نشده‌اند
        |
        */

        $journeysRows = fetch_all("

    SELECT

        cj.id,

        cj.source_server_id,

        cj.customer_number,

        cj.branch_id,

        b.branch_name,

        cj.journey_type,

        cj.status,

        cj.started_at,

        cj.last_activity_at,

        cj.expires_at,

        cj.incoming_count,

        cj.answered_count,

        cj.unanswered_count,

        cj.outbound_count,

        cj.first_call_id,

        cj.last_call_id,

        cj.created_at,

        cj.updated_at,

        CASE
            WHEN EXISTS (
                SELECT 1
                FROM " . self::JOURNEY_ITEMS_TABLE . " cji_missed
                WHERE cji_missed.journey_id = cj.id
                  AND cji_missed.relation_type = 'UNANSWERED_INBOUND'
                  AND NOT EXISTS (
                      SELECT 1
                      FROM " . self::JOURNEY_ITEMS_TABLE . " cji_after
                      WHERE cji_after.journey_id = cj.id
                        AND (
                            cji_after.sequence_no > cji_missed.sequence_no
                            OR (
                                cji_after.sequence_no = cji_missed.sequence_no
                                AND cji_after.id > cji_missed.id
                            )
                        )
                  )
            )
            THEN 1
            ELSE 0
        END AS is_missed

    FROM " . self::JOURNEYS_TABLE . " cj

    INNER JOIN " . self::BRANCHES_TABLE . " b
        ON b.id = cj.branch_id

    INNER JOIN " . self::USER_BRANCHES_TABLE . " ub
        ON ub.branch_id = cj.branch_id
       AND ub.user_id = {$userId}

    WHERE cj.status = 'OPEN'
      AND cj.expires_at > NOW()

    ORDER BY
        cj.last_activity_at DESC

");

        /*
        |--------------------------------------------------------------------------
        | Fetch Journey Items + Call Information
        |--------------------------------------------------------------------------
        |
        | فقط Itemهای مربوط به Journeyهای فعال.
        |
        */

        $journeyItemsRows = fetch_all("
            SELECT
                cji.id,
                cji.journey_id,
                cji.central_call_id,
                cji.sequence_no,
                cji.relation_type,
                cji.handled_by,
                cji.created_at AS item_created_at,

                cc.source_server_id,
                cc.linkedid,
                cc.disposition,
                cc.calldate,
                cc.src,
                cc.dst,
                cc.did,
                cc.queue,
                cc.call_type,
                cc.duration,
                cc.billsec,
                cc.version

            FROM " . self::JOURNEY_ITEMS_TABLE . " cji

            INNER JOIN " . self::CALLS_TABLE . " cc
                ON cc.id = cji.central_call_id

            INNER JOIN " . self::JOURNEYS_TABLE . " cj
                ON cj.id = cji.journey_id

            INNER JOIN " . self::USER_BRANCHES_TABLE . " ub
                ON ub.branch_id = cj.branch_id
               AND ub.user_id = {$userId}

            WHERE cj.status = 'OPEN'
              AND cj.expires_at > NOW()

            ORDER BY
                cji.journey_id ASC,
                cji.sequence_no ASC,
                cc.calldate ASC
        ");

        /*
        |--------------------------------------------------------------------------
        | Group Journey Items
        |--------------------------------------------------------------------------
        */

        $journeyItems = [];

        foreach ($journeyItemsRows as $item) {

            $journeyId = (int)$item['journey_id'];

            if (!isset($journeyItems[$journeyId])) {
                $journeyItems[$journeyId] = [];
            }

            $journeyItems[$journeyId][] = $item;
        }

        /*
        |--------------------------------------------------------------------------
        | Attach Items To Journeys
        |--------------------------------------------------------------------------
        */

        foreach ($journeysRows as &$journey) {

            $journeyId = (int)$journey['id'];

            $journey['items'] = $journeyItems[$journeyId] ?? [];
        }

        unset($journey);

        // نام مخاطب و عضویت باشگاه؛ خطا در آن نباید لیست تماس را از کار بیندازد.
        try {
            require_once BASE_PATH . '/app/services/ContactLookupService.php';
            global $mysqli;
            $contacts = (new ContactLookupService($mysqli))
                ->byNumbers(array_column($journeysRows, 'customer_number'));
            foreach ($journeysRows as &$journey) {
                $journey['contact'] = $contacts[(string) $journey['customer_number']] ?? null;
            }
            unset($journey);
        } catch (Throwable $e) {
            error_log('[contacts] ' . $e->getMessage());
        }

        /*
        |--------------------------------------------------------------------------
        | Navigation
        |--------------------------------------------------------------------------
        */

        $NAV = 'نمایش لیست تماس';

        /*
        |--------------------------------------------------------------------------
        | View
        |--------------------------------------------------------------------------
        */

        include BASE_PATH . '/app/views/users/View_Calls_List.php';
    }

    /**
     * دریافت شعب قابل دسترسی کاربر
     */
    private function getAccessibleBranches(): array
    {
        $user_info = current_user();

        $userId = (int)$user_info['id'];

        return fetch_all("
            SELECT
                b.id,
                b.branch_name

            FROM " . self::BRANCHES_TABLE . " b

            INNER JOIN " . self::USER_BRANCHES_TABLE . " ub
                ON ub.branch_id = b.id

            WHERE ub.user_id = {$userId}

            ORDER BY
                b.branch_name ASC
        ");
    }
}
