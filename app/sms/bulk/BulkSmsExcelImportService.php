<?php

require_once BASE_PATH . '/app/Libraries/SimpleXLSX.php';
require_once __DIR__ . '/BulkSmsPhoneNormalizer.php';

/**
 * Reads XLSX files with the bundled Shuchkin SimpleXLSX library.
 * The first row is treated as the header row.
 */
final class BulkSmsExcelImportService
{
    private const PHONE_HEADERS = [
        'phone_number', 'phone', 'mobile', 'mobile_number', 'cellphone',
        'شماره', 'شماره موبایل', 'شماره همراه', 'تلفن', 'موبایل'
    ];

    private const NAME_HEADERS = [
        'fullname', 'full_name', 'name', 'contact_name',
        'نام', 'نام مخاطب', 'نام و نام خانوادگی', 'نام کامل'
    ];

    public function preview(string $path, ?string $phoneColumn = null, int $maxRows = 100000): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new InvalidArgumentException('فایل اکسل قابل خواندن نیست');
        }

        $xlsx = \\Shuchkin\\SimpleXLSX::parse($path);
        if (!$xlsx) {
            $detail = method_exists('\\Shuchkin\\SimpleXLSX', 'parseError')
                ? \\Shuchkin\\SimpleXLSX::parseError()
                : '';
            throw new InvalidArgumentException('خواندن فایل XLSX ناموفق بود' . ($detail ? ': ' . $detail : ''));
        }

        $rows = $xlsx->rows(0, $maxRows + 1);
        if (!is_array($rows) || count($rows) < 2) {
            throw new InvalidArgumentException('فایل اکسل خالی است یا ردیف اطلاعات ندارد');
        }

        $header = array_map([$this, 'cleanHeader'], $rows[0]);
        $phoneIndex = null;

        if ($phoneColumn !== null && trim($phoneColumn) !== '') {
            $wanted = $this->normalizeHeader($phoneColumn);
            foreach ($header as $i => $column) {
                if ($this->normalizeHeader($column) === $wanted) {
                    $phoneIndex = $i;
                    break;
                }
            }
        }

        if ($phoneIndex === null) {
            foreach ($header as $i => $column) {
                if (in_array($this->normalizeHeader($column), array_map([$this, 'normalizeHeader'], self::PHONE_HEADERS), true)) {
                    $phoneIndex = $i;
                    break;
                }
            }
        }

        if ($phoneIndex === null && count(array_filter($header, static fn($v) => $v !== '')) === 1) {
            foreach ($header as $i => $column) {
                if ($column !== '') {
                    $phoneIndex = $i;
                    break;
                }
            }
        }

        if ($phoneIndex === null) {
            throw new InvalidArgumentException('ستون شماره پیدا نشد؛ عنوان ستون باید مشخص باشد (مثلاً شماره موبایل یا mobile)');
        }

        $fullnameIndex = null;
        foreach ($header as $i => $column) {
            if (in_array($this->normalizeHeader($column), array_map([$this, 'normalizeHeader'], self::NAME_HEADERS), true)) {
                $fullnameIndex = $i;
                break;
            }
        }

        $seen = [];
        $valid = [];
        $invalid = [];
        $duplicates = [];
        $processed = 0;

        foreach (array_slice($rows, 1, $maxRows) as $offset => $row) {
            $processed++;
            $rowNumber = $offset + 2;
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
            $fullname = $fullnameIndex !== null ? trim((string)($row[$fullnameIndex] ?? '')) : '';
            $valid[] = ['row' => $rowNumber, 'phone' => $phone, 'fullname' => $fullname];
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
    }

    private function cleanHeader($value): string
    {
        $value = trim((string)$value);
        return preg_replace('/^\\xEF\\xBB\\xBF/', '', $value);
    }

    private function normalizeHeader(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        $value = str_replace(['ي', 'ك', '‌', ' '], ['ی', 'ک', '', ''], $value);
        return preg_replace('/[\\-_]+/u', '', $value);
    }
}
