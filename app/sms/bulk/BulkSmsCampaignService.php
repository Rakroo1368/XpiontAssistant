<?php

require_once __DIR__ . '/BulkSmsProviderFactory.php';
require_once __DIR__ . '/BulkSmsDispatchRepository.php';
require_once __DIR__ . '/BulkSmsQueueRepository.php';
require_once __DIR__ . '/BulkSmsPhoneNormalizer.php';

final class BulkSmsCampaignService
{
    private mysqli $db;
    private BulkSmsDispatchRepository $dispatches;
    private BulkSmsQueueRepository $queue;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
        $this->dispatches = new BulkSmsDispatchRepository($db);
        $this->queue = new BulkSmsQueueRepository($db);
    }

    public function create(array $recipients, string $message, array $selection, array $options = []): array
    {
        $message = trim($message);
        if ($message === '') {
            throw new InvalidArgumentException('متن پیامک الزامی است');
        }
        $recipients = $this->uniqueRecipients($recipients);
        // عدم تمایل، شماره اشتباه و حذف‌شده‌ها پیامک نمی‌گیرند.
        require_once __DIR__ . '/../../services/ContactRegistry.php';
        $blocked = (new ContactRegistry($this->db))->blockedPhones(array_column($recipients, 'phone'));
        $recipients = array_values(array_filter($recipients, static function (array $r) use ($blocked): bool {
            $phone = BulkSmsPhoneNormalizer::normalize((string) ($r['phone'] ?? ''));
            return !isset($blocked[$phone['phone'] ?? '']);
        }));
        if (!$recipients) {
            throw new InvalidArgumentException('هیچ شماره معتبر و یکتایی برای ارسال وجود ندارد');
        }

        $regionId = (int)($options['region_id'] ?? 0);
        if ($regionId < 1) {
            throw new InvalidArgumentException('منطقه کمپین مشخص نشده است.');
        }

        $method = (string)($options['send_method'] ?? 'webservice');
        if (!in_array($method, ['file', 'webservice'], true)) {
            throw new InvalidArgumentException('روش ارسال نامعتبر است');
        }
        $organizationId = isset($options['organization_id']) ? (int)$options['organization_id'] : 0;
        if ($organizationId > 0) {
            $organizationCheck = $this->db->prepare("SELECT 1 FROM sms_bulk_organizations
                WHERE id=? AND region_id=? AND is_active=1 LIMIT 1");
            $organizationCheck->bind_param('ii', $organizationId, $regionId);
            $organizationCheck->execute();
            $organizationMatchesRegion = (bool)$organizationCheck->get_result()->fetch_row();
            $organizationCheck->close();
            if (!$organizationMatchesRegion) {
                throw new InvalidArgumentException('گروه انتخاب‌شده با منطقه کمپین مطابقت ندارد یا غیرفعال است.');
            }
        }

        $createdBy = (int)($options['created_by'] ?? 0);
        if ($createdBy < 1) {
            throw new InvalidArgumentException('کاربر ایجادکننده کمپین معتبر نیست.');
        }

        $regionAccess = $this->db->prepare("SELECT 1
            FROM user_regions ur
            INNER JOIN regions r ON r.id=ur.region_id AND r.is_active=1
            WHERE ur.user_id=? AND ur.region_id=? LIMIT 1");
        $regionAccess->bind_param('ii', $createdBy, $regionId);
        $regionAccess->execute();
        $hasRegionAccess = (bool)$regionAccess->get_result()->fetch_row();
        $regionAccess->close();
        if (!$hasRegionAccess) {
            throw new InvalidArgumentException('کاربر ایجادکننده به منطقه این کمپین دسترسی ندارد.');
        }

        $selected = BulkSmsProviderFactory::create(
            $this->db,
            (int)($selection['panel_id'] ?? 0),
            (int)($selection['sms_account_id'] ?? 0),
            (int)($selection['sender_number_id'] ?? 0)
        );

        $accountAccess = $this->db->prepare("SELECT 1
            FROM branch_sms_accounts ba
            INNER JOIN branches b ON b.id=ba.branch_id AND b.is_active=1
            INNER JOIN user_regions ur ON ur.user_id=? AND ur.region_id=b.region_id
            INNER JOIN regions r ON r.id=b.region_id AND r.is_active=1
            WHERE ba.sms_account_id=? AND ba.is_active=1 LIMIT 1");
        $accountAccess->bind_param('ii', $createdBy, $selected['sms_account_id']);
        $accountAccess->execute();
        $hasAccountAccess = (bool)$accountAccess->get_result()->fetch_row();
        $accountAccess->close();
        if (!$hasAccountAccess) {
            throw new InvalidArgumentException('حساب پنل به شعبه فعالی در مناطق مجاز کاربر ایجادکننده متصل نیست.');
        }

        if ($method === 'file' && $selected['class_name'] !== 'mediana') {
            throw new InvalidArgumentException('ارسال فایل فقط برای پنل مدیانا فعال است');
        }

        $segments = $this->segmentCount($message);
        $unitPrice = (float)$selected['unit_segment_price'];
        $estimatedCost = count($recipients) * $segments * $unitPrice;
        $scheduledAt = $this->validateSchedule($options['scheduled_at'] ?? null);
        $availableAt = $scheduledAt ?: date('Y-m-d H:i:s');

        $id = $this->dispatches->createDispatch([
            'organization_id' => $options['organization_id'] ?? null,
            'region_id' => $regionId,
            'panel_id' => $selected['panel_id'],
            'sms_account_id' => $selected['sms_account_id'],
            'sender_number_id' => $selected['sender_number_id'],
            'sender_number' => $selected['sender_number'],
            'send_method' => $method,
            'message_text' => $message,
            'recipient_count' => count($recipients),
            'valid_count' => count($recipients),
            'invalid_count' => (int)($options['invalid_count'] ?? 0),
            'duplicate_count' => (int)($options['duplicate_count'] ?? 0),
            'scheduled_at' => $scheduledAt,
            'created_by' => $options['created_by'] ?? null,
            'description' => $options['description'] ?? null,
            'recipient_start' => $options['recipient_start'] ?? null,
            'recipient_end' => $options['recipient_end'] ?? null,
            'message_segments' => $segments,
            'unit_segment_price' => number_format($unitPrice, 4, '.', ''),
            'estimated_cost' => number_format($estimatedCost, 4, '.', ''),
            'retry_of_dispatch_id' => $options['retry_of_dispatch_id'] ?? null,
        ]);

        try {
            $this->dispatches->addRecipients($id, $recipients, $message);
            $phones = array_column($recipients, 'phone');
            if ($method === 'file') {
                $batches = [$phones];
                $jobType = 'file_upload';
            } else {
                $batches = array_chunk($phones, max(1, (int)$selected['max_recipients_per_request']));
                $jobType = 'webservice_chunk';
            }
            $this->queue->enqueue($id, $batches, $jobType, $availableAt);
            $this->dispatches->setDispatchStatus($id, 'queued');
        } catch (Throwable $e) {
            $this->dispatches->setDispatchStatus($id, 'failed', $e->getMessage());
            throw $e;
        }

        return [
            'success' => true,
            'dispatch_id' => $id,
            'status' => 'queued',
            'recipient_count' => count($recipients),
            'job_count' => count($batches),
            'message_segments' => $segments,
            'unit_segment_price' => $unitPrice,
            'estimated_cost' => $estimatedCost,
            'scheduled_at' => $scheduledAt,
        ];
    }

    private function uniqueRecipients(array $recipients): array
    {
        $unique = [];
        foreach ($recipients as $row) {
            $normalized = BulkSmsPhoneNormalizer::normalize((string)($row['phone'] ?? ''));
            if (!$normalized['valid']) {
                continue;
            }
            $phone = $normalized['phone'];
            if (isset($unique[$phone])) {
                continue;
            }
            $unique[$phone] = [
                'phone' => $phone,
                'bulk_number_id' => isset($row['bulk_number_id']) ? (int)$row['bulk_number_id'] : null,
                'fullname' => isset($row['fullname']) ? trim((string)$row['fullname']) : null,
            ];
        }
        return array_values($unique);
    }

    private function validateSchedule($value): ?string
    {
        if ($value === null || trim((string)$value) === '') {
            return null;
        }
        $timezone = new DateTimeZone('Asia/Tehran');

        $date = DateTime::createFromFormat(
            '!Y-m-d H:i:s',
            (string)$value,
            $timezone
        );

        $now = new DateTimeImmutable('now', $timezone);
        $errors = DateTime::getLastErrors();
        if (!$date || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m-d H:i:s') !== $value) {
            throw new InvalidArgumentException('تاریخ زمان‌بندی معتبر نیست');
        }

        if ($date->getTimestamp() <= $now->getTimestamp()) {
            throw new InvalidArgumentException('زمان زمان‌بندی باید در آینده باشد');
        }
        return $date->format('Y-m-d H:i:s');
    }

    private function segmentCount(string $message): int
    {
        $gsmBasic = preg_match('/^[\x00-\x7F]*$/D', $message) === 1;
        $length = strlen($gsmBasic ? $message : iconv('UTF-8', 'UTF-16LE//IGNORE', $message));
        $units = $gsmBasic ? $length : (int)($length / 2);
        $single = $gsmBasic ? 160 : 70;
        $multi = $gsmBasic ? 153 : 67;
        return max(1, $units <= $single ? 1 : (int)ceil($units / $multi));
    }
}
