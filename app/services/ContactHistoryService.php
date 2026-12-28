<?php

/**
 * تاریخچه یکپارچه مخاطب. هر منبع جدا خوانده می‌شود تا تفاوت collation جدول‌ها
 * یا نبودن یک جدول، کل تاریخچه را از کار نیندازد.
 * خروجی HTML-escape شده است، چون صفحه آن را مستقیم نمایش می‌دهد.
 */
final class ContactHistoryService
{
    private const SMS_STATUS = [
        'pending' => 'در انتظار', 'sent' => 'ارسال شد', 'delivered' => 'تحویل شد', 'failed' => 'ناموفق',
        'expired' => 'منقضی', 'blacklist' => 'لیست سیاه', 'blacklisted' => 'لیست سیاه', 'not_found' => 'یافت نشد',
        'processing' => 'در حال ارسال', 'submitted' => 'تحویل پنل', 'not_sent' => 'ارسال نشد',
        'invalid' => 'نامعتبر', 'unknown' => 'نامشخص', 'cancelled' => 'لغو شد',
    ];

    public function __construct(private mysqli $db)
    {
    }

    /**
     * @return array<int,array{entity_type:string,entity_id:int,title:string,description:string,event_time:?string,log_json:?string}>
     *         مرتب‌شده از جدید به قدیم.
     */
    public function timeline(int $customerId, int $limit = 300): array
    {
        $customer = $this->rows(
            'SELECT c.id, c.customer_name, c.customer_phone_number, c.created_at, k.organization_name
             FROM customers_tb c LEFT JOIN contracts k ON k.id = c.contract_id WHERE c.id = ?',
            [$customerId]
        )[0] ?? null;
        if (!$customer) {
            return [];
        }
        $last10 = substr(preg_replace('/\D+/', '', (string) $customer['customer_phone_number']) ?? '', -10);
        $phone = strlen($last10) === 10 ? '0' . $last10 : '';

        $items = [$this->item('customer', $customerId, 'عضویت باشگاه مشتریان', [
            'نام' => $customer['customer_name'],
            'تلفن' => $customer['customer_phone_number'],
            'سازمان' => $customer['organization_name'],
        ], $customer['created_at'])];

        foreach (['orders', 'sms', 'calls', 'campaigns', 'scenarios', 'interests', 'groups', 'imports', 'logs'] as $source) {
            try {
                array_push($items, ...$this->$source($customerId, $phone, $last10));
            } catch (Throwable $e) {
                error_log("[history:$source] " . $e->getMessage());
            }
        }
        usort($items, static fn($a, $b) => strcmp((string) $b['event_time'], (string) $a['event_time']));

        return array_slice($items, 0, $limit);
    }

    private function orders(int $id): array
    {
        return array_map(fn($r) => $this->item('order', $r['id'], "سفارش #{$r['id']}", [
            'محصول درخواستی' => $r['product_search_text'],
            'وضعیت' => $r['status_name'],
            'توضیح' => $r['order_description'],
        ], $r['created_at']), $this->rows(
            'SELECT o.id, o.product_search_text, o.order_description, o.created_at, s.status_name
             FROM orders_tb o LEFT JOIN order_statuses s ON s.id = o.order_status_id
             WHERE o.customer_id = ? AND o.deleted_at IS NULL',
            [$id]
        ));
    }

    /** فقط عنوان الگو و وضعیت؛ متن پیامک نمایش داده نمی‌شود. */
    private function sms(int $id): array
    {
        return array_map(fn($r) => $this->item('sms', $r['id'], 'پیامک', [
            'الگو' => $r['template_name'] ?: 'بدون الگو',
            'وضعیت' => self::SMS_STATUS[$r['status']] ?? $r['status'],
        ], $r['created_at']), $this->rows(
            'SELECT s.id, s.status, s.created_at, t.template_name
             FROM sms_messages s LEFT JOIN sms_templates t ON t.id = s.template_id WHERE s.customer_id = ?',
            [$id]
        ));
    }

    private function calls(int $id, string $phone, string $last10): array
    {
        if ($phone === '') {
            return [];
        }

        return array_map(fn($r) => $this->item('call', $r['id'], $r['journey_type'] === 'OUTBOUND' ? 'تماس خروجی' : 'تماس ورودی', [
            'وضعیت' => $r['disposition'] === 'ANSWERED' ? 'پاسخ داده شد' : 'بی‌پاسخ',
            'مدت مکالمه (ثانیه)' => $r['billsec'],
            'داخلی پاسخ‌دهنده' => $r['handled_by'],
            'شعبه' => $r['branch_name'],
        ], $r['calldate']), $this->rows(
            'SELECT cc.id, cc.calldate, cc.disposition, cc.billsec, j.journey_type, i.handled_by, b.branch_name
             FROM call_journeys j
             JOIN call_journey_items i ON i.journey_id = j.id
             JOIN central_calls cc ON cc.id = i.central_call_id
             LEFT JOIN branches b ON b.id = j.branch_id
             WHERE RIGHT(j.customer_number, 10) = ?',
            [$last10]
        ));
    }

    private function campaigns(int $id, string $phone): array
    {
        if ($phone === '') {
            return [];
        }

        return array_map(fn($r) => $this->item('campaign', $r['id'], 'ارسال انبوه', [
            'شرح' => $r['description'] ?: $r['send_description'],
            'وضعیت' => self::SMS_STATUS[$r['status']] ?? $r['status'],
        ], $r['created_at']), $this->rows(
            'SELECT m.id, m.status, m.created_at, d.description, d.send_description
             FROM sms_bulk_message_reports m JOIN sms_bulk_dispatches d ON d.id = m.dispatch_id
             WHERE m.recipient_number = ?',
            [$phone]
        ));
    }

    private function scenarios(int $id, string $phone): array
    {
        if ($phone === '') {
            return [];
        }
        $results = ['sent' => 'ارسال شد', 'no_answer' => 'پاسخ نداد', 'wrong_number' => 'شماره اشتباه',
            'not_interested' => 'عدم تمایل', 'joined' => 'عضو شد'];
        $states = ['scheduled' => 'زمان‌بندی‌شده', 'processing' => 'در حال اجرا', 'waiting_user' => 'در کارتابل تماس',
            'done' => 'انجام شد', 'failed' => 'ناموفق', 'cancelled' => 'لغو شد'];

        return array_map(fn($r) => $this->item('scenario', $r['id'], 'سناریو: ' . $r['title'], [
            'مرحله' => $r['step_no'] . ($r['step_type'] === 'sms' ? ' (پیامک)' : ' (تماس)'),
            'وضعیت' => $states[$r['status']] ?? $r['status'],
            'نتیجه' => $results[$r['result']] ?? null,
            'مسئول' => $r['full_name'],
            'یادداشت' => $r['note'],
        ], $r['completed_at'] ?: $r['due_at']), $this->rows(
            'SELECT s.id, s.status, s.result, s.note, s.due_at, s.completed_at, p.step_no, p.step_type,
                    n.title, u.full_name
             FROM contact_scenarios e
             JOIN scenario_step_runs s ON s.enrollment_id = e.id
             JOIN scenario_steps p ON p.id = s.step_id
             JOIN scenarios n ON n.id = p.scenario_id
             LEFT JOIN users u ON u.id = s.assigned_user_id
             WHERE e.phone_normalized = ?',
            [$phone]
        ));
    }

    private function interests(int $id): array
    {
        $rows = $this->rows(
            'SELECT t.title, i.created_at FROM contact_interests i JOIN interest_topics t ON t.id = i.topic_id
             WHERE i.contact_id = ?',
            [$id]
        );
        array_push($rows, ...$this->rows(
            'SELECT c.category_name AS title, i.created_at
             FROM contact_category_interests i JOIN categories c ON c.id = i.category_id WHERE i.contact_id = ?',
            [$id]
        ));

        return array_map(fn($r) => $this->item('interest', $id, 'ثبت علاقه‌مندی', ['دسته' => $r['title']], $r['created_at']), $rows);
    }

    private function groups(int $id): array
    {
        return array_map(fn($r) => $this->item('group', $r['id'], 'عضویت در گروه', [
            'گروه' => $r['group_name'],
            'خروج از گروه' => $r['removed_at'] ? 'بله' : null,
        ], $r['joined_at']), $this->rows(
            'SELECT g.id, g.group_name, m.joined_at, m.removed_at
             FROM contact_group_members m JOIN contact_groups g ON g.id = m.group_id
             WHERE m.contact_id = ? AND g.system_key IS NULL',
            [$id]
        ));
    }

    private function imports(int $id): array
    {
        return array_map(fn($r) => $this->item('import', $r['batch_id'], 'ورود از اکسل', [
            'فایل' => $r['file_name'],
        ], $r['created_at']), $this->rows(
            'SELECT b.id AS batch_id, b.file_name, b.created_at
             FROM contact_import_rows r JOIN contact_import_batches b ON b.id = r.batch_id WHERE r.contact_id = ?',
            [$id]
        ));
    }

    /**
     * تغییرات ثبت‌شده را خوانا می‌کند: شناسه وضعیت سفارش به نام وضعیت تبدیل می‌شود
     * و فیلدهایی که قبل و بعدشان خالی است حذف می‌شوند.
     */
    public function readableChanges(?string $json): ?string
    {
        $changes = json_decode((string) $json, true);
        if (!is_array($changes)) {
            return $json;
        }
        $statuses = array_column($this->rows('SELECT id, status_name FROM order_statuses'), 'status_name', 'id');
        $result = [];
        foreach ($changes as $field => $value) {
            if (is_array($value) && array_key_exists('old', $value)) {
                $new = $value['new'] ?? null;
                if (in_array($value['old'], [null, ''], true) && in_array($new, [null, ''], true)) {
                    continue;
                }
                if ($field === 'order_status_id') {
                    foreach (['old', 'new'] as $side) {
                        $id = $value[$side] ?? null;
                        if (is_scalar($id) && isset($statuses[(int) $id])) {
                            $value[$side] = $this->escape($statuses[(int) $id]);
                        }
                    }
                }
            }
            $result[$field === 'status_note' ? 'توضیح وضعیت' : $field] = $value;
        }

        return $result ? json_encode($result, JSON_UNESCAPED_UNICODE) : null;
    }

    /** تغییرات ثبت‌شده مشتری و سفارش‌هایش. */
    private function logs(int $id): array
    {
        $rows = $this->rows(
            "SELECT l.section, l.section_id, l.action, l.description, l.created_at, l.new_data, u.full_name
             FROM logs l LEFT JOIN users u ON u.id = l.user_id
             WHERE (l.section = 'customers' AND l.section_id = ?)
                OR (l.section = 'orders' AND l.section_id IN (SELECT o.id FROM orders_tb o WHERE o.customer_id = ?))",
            [$id, $id]
        );

        return array_map(function ($r) {
            $changes = json_decode((string) $r['new_data'], true);
            if (is_array($changes)) {
                array_walk_recursive($changes, function (&$v) {
                    $v = is_string($v) ? $this->escape($v) : $v;
                });
            }

            return [
                'entity_type' => (string) $r['section'],
                'entity_id' => (int) $r['section_id'],
                'title' => $this->escape($r['action'] . ' (توسط: ' . ($r['full_name'] ?: 'سیستم') . ')'),
                'description' => $this->escape((string) $r['description']),
                'event_time' => $r['created_at'],
                'log_json' => is_array($changes)
                    ? $this->readableChanges(json_encode($changes, JSON_UNESCAPED_UNICODE))
                    : null,
            ];
        }, $rows);
    }

    private function item(string $type, int|string $id, string $title, array $fields, ?string $time): array
    {
        $parts = [];
        foreach ($fields as $label => $value) {
            if ($value !== null && $value !== '') {
                $parts[] = $label . ': ' . $this->escape((string) $value);
            }
        }

        return [
            'entity_type' => $type,
            'entity_id' => (int) $id,
            'title' => $this->escape($title),
            'description' => implode(' | ', $parts),
            'event_time' => $time,
            'log_json' => null,
        ];
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    private function rows(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params ?: null);

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
