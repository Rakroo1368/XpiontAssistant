<?php

require_once __DIR__ . '/../sms/bulk/BulkSmsPhoneNormalizer.php';

/** قواعد عضویت باشگاه: حداقل اطلاعات اجباری و یکتایی شماره. */
final class ClubMembershipRules
{
    private const GENDERS = ['آقا', 'خانم'];
    private const AGES = ['جوان', 'میانسال', 'کهنسال'];

    public static function errors(array $data): array
    {
        $errors = [];

        if (!BulkSmsPhoneNormalizer::normalize((string) ($data['customer_phone_number'] ?? ''))['valid']) {
            $errors['customer_phone_number'] = ['شماره موبایل معتبر وارد کنید.'];
        }
        if (trim((string) ($data['customer_name'] ?? '')) === '') {
            $errors['customer_name'] = ['نام مخاطب الزامی است.'];
        }
        if (!in_array($data['gender'] ?? '', self::GENDERS, true)) {
            $errors['gender'] = ['جنسیت را انتخاب کنید.'];
        }
        if (!in_array($data['age_group'] ?? '', self::AGES, true)) {
            $errors['age_group'] = ['رده سنی را انتخاب کنید.'];
        }
        if ((int) ($data['contract_id'] ?? 0) <= 0) {
            $errors['organizationId'] = ['سازمان (قرارداد) را انتخاب کنید.'];
        }

        return $errors;
    }

    /** قالب‌هایی که یک شماره ممکن است با آن‌ها قبلاً ذخیره شده باشد. */
    public static function phoneVariants(string $phone): array
    {
        $result = BulkSmsPhoneNormalizer::normalize($phone);
        if (!$result['valid']) {
            return array_fill(0, 4, trim($phone));
        }
        $national = substr($result['phone'], 1);

        return [$result['phone'], '+98' . $national, '98' . $national, '0098' . $national];
    }

    /** شرط SQL با چهار پارامتر؛ فاصله و خط تیره ذخیره‌شده نادیده گرفته می‌شود. */
    public static function phoneSql(string $column): string
    {
        return "REPLACE(REPLACE($column, ' ', ''), '-', '') IN (?, ?, ?, ?)";
    }
}
