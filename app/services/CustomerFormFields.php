<?php

declare(strict_types=1);

/**
 * تنظیمات فیلدهای اختیاری فرم مشتری: هر فیلد می‌تواند فعال/غیرفعال و ضروری/اختیاری باشد.
 * اگر جدول هنوز ساخته نشده باشد، مقادیر پیش‌فرض برگردانده می‌شود.
 */
final class CustomerFormFields
{
    /** کلید فیلد => [برچسب، نام ستون مشتری، پیش‌فرض ضروری بودن] */
    public const FIELDS = [
        'information_source' => ['label' => 'نحوه آشنایی', 'column' => 'information_source_id', 'default_required' => true],
        'visit_reason' => ['label' => 'دلیل مراجعه', 'column' => 'visit_reason_id', 'default_required' => false],
        'visit_result' => ['label' => 'نتیجه مراجعه', 'column' => 'visit_result_id', 'default_required' => false],
    ];

    /** @return array<string, array{label:string,column:string,enabled:bool,required:bool}> */
    public static function all(): array
    {
        $stored = [];
        foreach (fetch_all('SELECT field_key, is_enabled, is_required FROM customer_form_fields') as $row) {
            $stored[$row['field_key']] = $row;
        }

        $settings = [];
        foreach (self::FIELDS as $key => $meta) {
            $enabled = isset($stored[$key]) ? (int)$stored[$key]['is_enabled'] === 1 : true;
            $required = isset($stored[$key]) ? (int)$stored[$key]['is_required'] === 1 : $meta['default_required'];
            $settings[$key] = [
                'label' => $meta['label'],
                'column' => $meta['column'],
                'enabled' => $enabled,
                // فیلد غیرفعال هیچ‌وقت ضروری نیست
                'required' => $enabled && $required,
            ];
        }
        return $settings;
    }

    /** @param array<string, array{enabled?:mixed,required?:mixed}> $input */
    public static function save(array $input, int $userId): void
    {
        foreach (array_keys(self::FIELDS) as $key) {
            $enabled = !empty($input[$key]['enabled']) ? 1 : 0;
            $required = $enabled && !empty($input[$key]['required']) ? 1 : 0;
            execute_query(
                'INSERT INTO customer_form_fields (field_key, is_enabled, is_required, updated_by) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE is_enabled = VALUES(is_enabled), is_required = VALUES(is_required), updated_by = VALUES(updated_by)',
                [$key, $enabled, $required, $userId]
            );
        }
    }
}
