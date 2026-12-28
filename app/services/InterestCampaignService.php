<?php

/** آمار علاقه‌مندی‌ها و صف ارسال پیامک به علاقه‌مندان یک دسته. */
final class InterestCampaignService
{
    private const TYPES = [
        'topic' => ['contact_interests', 'topic_id'],
        'category' => ['contact_category_interests', 'category_id'],
    ];

    public function __construct(private mysqli $db)
    {
    }

    /** تعداد علاقه‌مندان قابل ارسال هر دسته در محدوده کاربر: [id => count]. */
    public function counts(string $type, array $access): array
    {
        [$table, $column] = self::TYPES[$type];
        [$where, $params] = $this->audienceWhere($access);
        $rows = $this->rows(
            "SELECT i.$column AS id, COUNT(*) AS n FROM $table i JOIN contacts c ON c.id = i.contact_id
             WHERE $where GROUP BY i.$column",
            $params
        );

        return array_column($rows, 'n', 'id');
    }

    /**
     * گیرندگان را در صف می‌گذارد. عدم تمایل، شماره نامعتبر و بایگانی‌شده‌ها حذف می‌شوند.
     * $access: ['all'=>bool, 'region_ids'=>[], 'branch_ids'=>[]]
     */
    public function queue(string $type, int $targetId, int $templateId, int $accountId, int $branchId, array $access, int $userId): int
    {
        if (!isset(self::TYPES[$type])) {
            throw new InvalidArgumentException('نوع دسته معتبر نیست.');
        }
        $template = $this->rows(
            "SELECT t.id FROM sms_templates t JOIN template_categories c ON c.id = t.category_id
             WHERE t.id = ? AND t.is_active = 1 AND c.category_key = 'interests'",
            [$templateId]
        );
        if (!$template) {
            throw new InvalidArgumentException('الگو باید از دسته الگوی «علاقه‌مندی‌ها» باشد.');
        }
        if ($this->rows(
            "SELECT 1 FROM interest_campaigns a JOIN interest_campaign_recipients r ON r.campaign_id = a.id
             WHERE a.target_type = ? AND a.target_id = ? AND a.template_id = ? AND r.status = 'pending' LIMIT 1",
            [$type, $targetId, $templateId]
        )) {
            throw new InvalidArgumentException('همین الگو برای این دسته هنوز در صف ارسال است.');
        }

        [$table, $column] = self::TYPES[$type];
        [$where, $params] = $this->audienceWhere($access);
        $this->db->begin_transaction();
        try {
            $this->run(
                'INSERT INTO interest_campaigns (target_type, target_id, template_id, sms_account_id, branch_id, created_by)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$type, $targetId, $templateId, $accountId, $branchId, $userId]
            );
            $campaignId = (int) $this->db->insert_id;
            $count = $this->run(
                "INSERT INTO interest_campaign_recipients (campaign_id, contact_id, phone)
                 SELECT ?, c.id, c.phone_normalized FROM $table i JOIN contacts c ON c.id = i.contact_id
                 WHERE i.$column = ? AND $where",
                array_merge([$campaignId, $targetId], $params)
            )->affected_rows;
            if ($count < 1) {
                throw new InvalidArgumentException('گیرنده‌ای برای این دسته وجود ندارد.');
            }
            $this->db->commit();

            return $count;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /** ارسال از صف. پیامک ناموفق خودکار تکرار نمی‌شود. */
    public function processPending(callable $send, int $limit = 50): array
    {
        $stats = ['sent' => 0, 'failed' => 0, 'skipped' => 0];
        $jobs = $this->rows(
            "SELECT r.id, r.phone, r.contact_id AS customer_id, a.template_id, a.sms_account_id, a.branch_id,
                    a.created_by AS sender_user_id, c.full_name, c.gender, c.comm_status
             FROM interest_campaign_recipients r
             JOIN interest_campaigns a ON a.id = r.campaign_id
             LEFT JOIN contacts c ON c.phone_normalized = r.phone
             WHERE r.status = 'pending' ORDER BY r.id LIMIT " . max(1, $limit)
        );

        foreach ($jobs as $job) {
            $claim = $this->run(
                "UPDATE interest_campaign_recipients SET status = 'processing' WHERE id = ? AND status = 'pending'",
                [$job['id']]
            );
            if ($claim->affected_rows !== 1) {
                continue;
            }
            $status = 'sent';
            $messageId = null;
            $error = null;
            if ($job['comm_status'] !== 'allowed') {
                $status = 'skipped';
            } else {
                try {
                    $messageId = (int) $send($job + ['source' => 'interest']) ?: null;
                } catch (Throwable $e) {
                    $status = 'failed';
                    $error = mb_substr($e->getMessage(), 0, 255);
                }
            }
            $this->run(
                'UPDATE interest_campaign_recipients SET status = ?, sms_message_id = ?, error = ? WHERE id = ?',
                [$status, $messageId, $error, $job['id']]
            );
            $stats[$status]++;
        }

        return $stats;
    }

    private function audienceWhere(array $access): array
    {
        $where = "c.comm_status = 'allowed' AND c.archived_at IS NULL AND c.phone_normalized IS NOT NULL";
        if (!empty($access['all'])) {
            return [$where, []];
        }
        $parts = [];
        $params = [];
        foreach (['region_id' => 'region_ids', 'home_branch_id' => 'branch_ids'] as $column => $key) {
            $ids = array_values($access[$key] ?? []);
            if ($ids) {
                $parts[] = "c.$column IN (" . implode(',', array_fill(0, count($ids), '?')) . ')';
                $params = array_merge($params, $ids);
            }
        }

        return [$where . ' AND ' . ($parts ? '(' . implode(' OR ', $parts) . ')' : '1 = 0'), $params];
    }

    private function run(string $sql, array $params = []): mysqli_stmt
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params ?: null);

        return $stmt;
    }

    private function rows(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
