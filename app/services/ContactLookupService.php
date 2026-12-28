<?php

require_once __DIR__ . '/../sms/bulk/BulkSmsPhoneNormalizer.php';

/** شناسایی مخاطب و عضویت باشگاه از روی شماره تماس. */
final class ContactLookupService
{
    public function __construct(private mysqli $db)
    {
    }

    /** شماره مرکز تلفن ممکن است پیش‌شماره خط شهری داشته باشد (مثلاً 9 یا 90). */
    public static function normalize(string $number): ?string
    {
        $result = BulkSmsPhoneNormalizer::normalize($number);
        if ($result['valid']) {
            return $result['phone'];
        }
        $digits = preg_replace('/\D+/', '', $number) ?? '';

        return preg_match('/^9{1,2}0?(9\d{9})$/', $digits, $m) ? '0' . $m[1] : null;
    }

    /**
     * @param string[] $numbers
     * @return array<string,array> کلید همان شماره ورودی است؛ شماره ناشناس در خروجی نیست.
     */
    public function byNumbers(array $numbers): array
    {
        $map = [];
        foreach ($numbers as $number) {
            $phone = self::normalize((string) $number);
            if ($phone !== null) {
                $map[$phone][] = (string) $number;
            }
        }
        if (!$map) {
            return [];
        }

        $found = [];
        foreach (array_chunk(array_map('strval', array_keys($map)), 500) as $phones) {
            $marks = implode(',', array_fill(0, count($phones), '?'));
            $stmt = $this->db->prepare(
                "SELECT c.phone_normalized, c.full_name, c.comm_status,
                        p.contact_id IS NOT NULL AS is_member, p.contract_name_snapshot AS contract_name
                 FROM contacts c
                 LEFT JOIN contact_club_profiles p ON p.contact_id = c.id
                 WHERE c.phone_normalized IN ($marks)"
            );
            $stmt->execute($phones);
            foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
                foreach ($map[$row['phone_normalized']] as $number) {
                    $found[$number] = $row;
                }
            }
        }

        return $found;
    }
}
