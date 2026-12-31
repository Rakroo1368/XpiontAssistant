<?php

require_once __DIR__ . '/../sms/bulk/BulkSmsPhoneNormalizer.php';

/**
 * قواعد جدول واحد اشخاص (contacts_tb):
 * هر شماره بانک یک شخص دارد؛ عدم تمایل، شماره اشتباه و حذف‌شده‌ها پیامک نمی‌گیرند.
 */
final class ContactRegistry
{
    public function __construct(private mysqli $db)
    {
    }

    /** شماره‌های جدید گروه‌ها را به اشخاص (غیرعضو) تبدیل و شماره‌های مسدود را غیرفعال می‌کند. */
    public function syncNumbers(): void
    {
        $this->run(
            "INSERT IGNORE INTO contacts_tb
                (customer_name, customer_phone_number, gender, age_group, customer_description,
                 region_id, city_id, created_by, created_at, is_member)
             SELECT COALESCE(MAX(NULLIF(b.fullname, '')), ''), b.normalized_phone,
                    COALESCE(MAX(NULLIF(b.gender, 'نامشخص')), 'نامشخص'),
                    COALESCE(MAX(NULLIF(b.age_group, 'نامشخص')), 'نامشخص'),
                    MAX(NULLIF(b.description, '')), MIN(b.region_id), MIN(b.city_id),
                    MIN(b.created_by), MIN(b.created_at), 0
             FROM sms_bulk_numbers b
             WHERE b.normalized_phone <> ''
               AND NOT EXISTS (SELECT 1 FROM contacts_tb c WHERE c.phone_normalized = " . $this->bulk('b.normalized_phone') . ")
             GROUP BY b.normalized_phone"
        );
        $this->run(
            "UPDATE sms_bulk_numbers b
             JOIN contacts_tb c ON c.phone_normalized = " . $this->bulk('b.normalized_phone') . "
             SET b.is_active = 0
             WHERE b.is_active = 1
               AND (c.comm_status <> 'allowed'
                    OR (c.deleted_at IS NOT NULL AND NOT EXISTS
                        (SELECT 1 FROM contacts_tb a WHERE a.active_norm = c.phone_normalized)))"
        );
    }

    /**
     * شماره‌هایی که نباید پیامک بگیرند.
     * @param string[] $phones
     * @return array<string,true> کلید: شماره استاندارد
     */
    public function blockedPhones(array $phones): array
    {
        $normalized = [];
        foreach ($phones as $phone) {
            $result = BulkSmsPhoneNormalizer::normalize((string) $phone);
            if ($result['valid']) {
                $normalized[$result['phone']] = true;
            }
        }
        $blocked = [];
        foreach (array_chunk(array_map('strval', array_keys($normalized)), 500) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '?'));
            $rows = $this->run(
                "SELECT phone_normalized FROM contacts_tb
                 WHERE phone_normalized IN ($marks)
                 GROUP BY phone_normalized
                 HAVING SUM(deleted_at IS NULL AND comm_status = 'allowed') = 0",
                $chunk
            )->get_result()->fetch_all(MYSQLI_ASSOC);
            foreach ($rows as $row) {
                $blocked[$row['phone_normalized']] = true;
            }
        }

        return $blocked;
    }

    public function isBlocked(string $phone): bool
    {
        return $this->blockedPhones([$phone]) !== [];
    }

    /** $status: allowed | opted_out | invalid. فعال‌سازی دوباره، شماره‌های گروه‌ها را هم برمی‌گرداند. */
    public function setStatus(string $phone, string $status): void
    {
        if (!in_array($status, ['allowed', 'opted_out', 'invalid'], true)) {
            throw new InvalidArgumentException('وضعیت ارتباطی معتبر نیست.');
        }
        $this->run('UPDATE contacts_tb SET comm_status = ? WHERE phone_normalized = ?', [$status, $phone]);
        if ($status === 'allowed') {
            $this->reactivateNumbers($phone);
        } else {
            $this->syncNumbers();
        }
    }

    public function reactivateNumbers(string $phone): void
    {
        $this->run('UPDATE sms_bulk_numbers SET is_active = 1 WHERE normalized_phone = ?', [$phone]);
    }

    /** ستون عددی گروه‌ها utf8mb4_unicode_ci است؛ تبدیل سمت شماره‌ها ایندکس اشخاص را حفظ می‌کند. */
    private function bulk(string $column): string
    {
        return "CONVERT($column USING utf8mb4) COLLATE utf8mb4_general_ci";
    }

    private function run(string $sql, array $params = []): mysqli_stmt
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params ?: null);

        return $stmt;
    }
}
