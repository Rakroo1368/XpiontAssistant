<?php

require_once __DIR__ . '/BulkSmsPhoneNormalizer.php';

/**
 * XLSX preview parser. Uses PhpSpreadsheet when it is installed by the host app.
 * It only previews and validates; it never inserts rows before user confirmation.
 */
final class BulkSmsExcelImportService
{
    public function preview(string $path, ?string $phoneColumn = null, int $maxRows = 100000): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new InvalidArgumentException('فایل اکسل قابل خواندن نیست');
        }
        if (!class_exists('PhpOffice\\PhpSpreadsheet\\IOFactory')) {
            throw new RuntimeException('برای خواندن XLSX باید PhpSpreadsheet در پروژه نصب و autoload آن بارگذاری شده باشد؛ فعلاً از CSV استفاده کنید');
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        try {
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);
            if (!$rows || !isset($rows[0])) {
                throw new InvalidArgumentException('فایل اکسل خالی است');
            }
            $header = array_map(static fn($v) => trim((string)$v), $rows[0]);
            $phoneIndex = null;
            if ($phoneColumn !== null && $phoneColumn !== '') {
                $index = array_search($phoneColumn, $header, true);
                if ($index !== false) {
                    $phoneIndex = $index;
                }
            }
            if ($phoneIndex === null) {
                foreach ($header as $i => $name) {
                    if (in_array(mb_strtolower($name), ['phone_number', 'phone', 'mobile', 'mobile_number', 'شماره', 'شماره موبایل', 'تلفن'], true)) {
                        $phoneIndex = $i;
                        break;
                    }
                }
            }
            if ($phoneIndex === null && count($header) === 1) {
                $phoneIndex = 0;
            }
            if ($phoneIndex === null) {
                throw new InvalidArgumentException('ستون شماره پیدا نشد؛ نام ستون شماره را مشخص کنید');
            }

            $fullnameIndex = null;
            foreach ($header as $i => $column) {
                if (in_array(mb_strtolower(trim($column)), ['fullname', 'full_name', 'name', 'نام', 'نام مخاطب', 'نام و نام خانوادگی'], true)) { $fullnameIndex = $i; break; }
            }
            $seen = [];
            $valid = [];
            $invalid = [];
            $duplicates = [];
            $max = min(count($rows), $maxRows + 1);
            for ($i = 1; $i < $max; $i++) {
                $raw = trim((string)($rows[$i][$phoneIndex] ?? ''));
                if ($raw === '') {
                    continue;
                }
                $normalized = BulkSmsPhoneNormalizer::normalize($raw);
                $rowNumber = $i + 1;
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
                $valid[] = ['row' => $rowNumber, 'phone' => $phone, 'fullname' => $fullnameIndex !== null ? trim((string)($rows[$i][$fullnameIndex] ?? '')) : null];
            }

            return [
                'success' => true,
                'header' => $header,
                'phone_column' => $header[$phoneIndex],
                'fullname_column' => $fullnameIndex !== null ? $header[$fullnameIndex] : null,
                'processed_rows' => max(0, $max - 1),
                'valid_count' => count($valid),
                'invalid_count' => count($invalid),
                'duplicate_count' => count($duplicates),
                'valid' => $valid,
                'invalid' => $invalid,
                'duplicates' => $duplicates,
            ];
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }
}
