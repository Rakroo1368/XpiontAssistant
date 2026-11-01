<?php

require_once __DIR__ . '/BulkSmsPhoneNormalizer.php';

/**
 * CSV preview/import parser. It does not write to the database; the caller must
 * show the preview and ask for confirmation before persisting valid rows.
 */
final class BulkSmsCsvImportService
{
    public function preview(string $path, ?string $phoneColumn = null, int $maxRows = 100000): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new InvalidArgumentException('فایل CSV قابل خواندن نیست');
        }

        $handle = fopen($path, 'rb');
        if (!$handle) {
            throw new RuntimeException('باز کردن فایل CSV ناموفق بود');
        }

        try {
            $header = fgetcsv($handle);
            if (!is_array($header) || !$header) {
                throw new InvalidArgumentException('فایل CSV خالی است یا سرستون ندارد');
            }
            $header = array_map(static function ($v) {
                $v = trim((string)$v);
                return preg_replace('/^\xEF\xBB\xBF/', '', $v);
            }, $header);

            $phoneIndex = null;
            if ($phoneColumn !== null && $phoneColumn !== '') {
                $found = array_search($phoneColumn, $header, true);
                if ($found !== false) {
                    $phoneIndex = $found;
                }
            }
            if ($phoneIndex === null) {
                foreach ($header as $i => $name) {
                    $normalized = mb_strtolower(trim($name));
                    if (in_array($normalized, ['phone_number', 'phone', 'mobile', 'mobile_number', 'شماره', 'شماره موبایل', 'تلفن'], true)) {
                        $phoneIndex = $i;
                        break;
                    }
                }
            }
            if ($phoneIndex === null) {
                if (count($header) === 1) {
                    $phoneIndex = 0;
                } else {
                    throw new InvalidArgumentException('ستون شماره پیدا نشد؛ نام ستون شماره را مشخص کنید');
                }
            }

                        $fullnameIndex = null;
            foreach ($header as $i => $column) {
                if (in_array(mb_strtolower(trim($column)), ['fullname', 'full_name', 'name', 'نام', 'نام مخاطب', 'نام و نام خانوادگی'], true)) { $fullnameIndex = $i; break; }
            }
            $seen = [];
            $valid = [];
            $invalid = [];
            $duplicates = [];
            $rowNumber = 1;
            $processed = 0;

            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;
                if (++$processed > $maxRows) {
                    throw new RuntimeException('تعداد ردیف‌های فایل از حد مجاز این پیش‌نمایش بیشتر است');
                }
                $raw = trim((string)($row[$phoneIndex] ?? ''));
                if ($raw === '') {
                    continue;
                }
                $normalized = BulkSmsPhoneNormalizer::normalize($raw);
                if (!$normalized['valid']) {
                    $invalid[] = ['row' => $rowNumber, 'input' => $raw, 'reason' => $normalized['reason']];
                    continue;
                }
                $phone = $normalized['phone'];
                if (isset($seen[$phone])) {
                    $duplicates[] = ['row' => $rowNumber, 'phone' => $phone, 'first_row' => $seen[$phone]];
                    continue;
                }
                $seen[$phone] = $rowNumber;
                $valid[] = ['row' => $rowNumber, 'phone' => $phone, 'fullname' => $fullnameIndex !== null ? trim((string)($row[$fullnameIndex] ?? '')) : null];
            }

            return [
                'success' => true,
                'header' => $header,
                'phone_column' => $header[$phoneIndex],
                'fullname_column' => $fullnameIndex !== null ? $header[$fullnameIndex] : null,
                'processed_rows' => $processed,
                'valid_count' => count($valid),
                'invalid_count' => count($invalid),
                'duplicate_count' => count($duplicates),
                'valid' => $valid,
                'invalid' => $invalid,
                'duplicates' => $duplicates,
            ];
        } finally {
            fclose($handle);
        }
    }
}
