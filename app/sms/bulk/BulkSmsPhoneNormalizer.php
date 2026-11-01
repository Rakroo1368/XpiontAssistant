<?php

final class BulkSmsPhoneNormalizer
{
    public static function normalize(string $input): array
    {
        $value = trim($input);
        if ($value === '') {
            return ['valid' => false, 'phone' => null, 'reason' => 'شماره خالی است'];
        }

        $value = strtr($value, [
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
        ]);
        // Excel may prefix text values with an apostrophe to preserve leading zero.
        $value = ltrim($value, "'’");
        $value = preg_replace('/[\\s\\-().]+/u', '', $value);
        $value = preg_replace('/[^0-9+]/', '', $value);

        if (str_starts_with($value, '+98')) {
            $value = '0' . substr($value, 3);
        } elseif (str_starts_with($value, '0098')) {
            $value = '0' . substr($value, 4);
        } elseif (str_starts_with($value, '98') && strlen($value) === 12) {
            $value = '0' . substr($value, 2);
        } elseif (preg_match('/^9\\d{9}$/', $value)) {
            // Numeric Excel cells often lose the leading zero.
            $value = '0' . $value;
        }

        if (!preg_match('/^09\\d{9}$/', $value)) {
            return ['valid' => false, 'phone' => null, 'reason' => 'قالب شماره موبایل ایران معتبر نیست'];
        }

        return ['valid' => true, 'phone' => $value, 'reason' => null];
    }
}
