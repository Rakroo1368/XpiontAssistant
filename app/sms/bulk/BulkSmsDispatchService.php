<?php

require_once __DIR__ . '/BulkSmsProviderFactory.php';
require_once __DIR__ . '/BulkSmsPhoneNormalizer.php';
require_once __DIR__ . '/BulkSmsDispatchRepository.php';

/**
 * First-stage dispatch orchestrator.
 *
 * It creates the internal dispatch and recipient report rows before making
 * provider calls. A transport timeout is treated as ambiguous and is never
 * automatically retried, to avoid duplicate messages.
 */
final class BulkSmsDispatchService
{
    private mysqli $db;
    private BulkSmsDispatchRepository $repository;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
        $this->repository = new BulkSmsDispatchRepository($db);
    }

    /**
     * @param array $recipients Each row: ['phone' => '09...', 'bulk_number_id' => optional int]
     * @param array $selection panel_id, sms_account_id, sender_number_id
     * @param array $options send_method=file|webservice, scheduled_at optional,
     *                       send_time provider-formatted optional, created_by optional
     */
    public function createAndSend(array $recipients, string $message, array $selection, array $options = []): array
    {
        $recipients = $this->uniqueRecipients($recipients);
        if (!$recipients) {
            throw new InvalidArgumentException('هیچ شماره معتبر و یکتایی برای ارسال وجود ندارد');
        }
        if (trim($message) === '') {
            throw new InvalidArgumentException('متن پیامک الزامی است');
        }

        if (!empty($options['scheduled_at'])) {
            throw new InvalidArgumentException('ارسال زمان‌بندی‌شده در این مرحله هنوز به Worker/صف زمان‌بندی متصل نشده است؛ برای جلوگیری از ارسال زودهنگام، عملیات زمان‌بندی‌شده پذیرفته نمی‌شود');
        }

        $method = (string)($options['send_method'] ?? 'webservice');
        if (!in_array($method, ['file', 'webservice', 'group'], true)) {
            throw new InvalidArgumentException('روش ارسال نامعتبر است');
        }

        $selected = BulkSmsProviderFactory::create(
            $this->db,
            (int)($selection['panel_id'] ?? 0),
            (int)($selection['sms_account_id'] ?? 0),
            (int)($selection['sender_number_id'] ?? 0)
        );
        $provider = $selected['provider'];
        if ($method === 'file' && $selected['class_name'] !== 'mediana') {
            throw new InvalidArgumentException('روش ارسال فایل در حال حاضر فقط برای مدیانا پیاده‌سازی شده است');
        }

        $id = $this->repository->createDispatch([
            'organization_id' => $options['organization_id'] ?? null,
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
            'scheduled_at' => $options['scheduled_at'] ?? null,
            'created_by' => $options['created_by'] ?? null,
            'retry_of_dispatch_id' => $options['retry_of_dispatch_id'] ?? null,
        ]);

        $this->repository->addRecipients($id, $recipients, $message);
        $this->repository->setDispatchStatus($id, 'processing');

        $bulkIds = [];
        $submitted = 0;
        $failed = 0;
        $unknown = 0;

        try {
            if ($method === 'file') {
                $filePath = $this->makeProviderCsv($recipients);
                try {
                    $result = $provider->send(array_column($recipients, 'phone'), $message, $selected['sender_number'], [
                        'method' => 'file',
                        'file_path' => $filePath,
                        'send_time' => $options['send_time'] ?? null,
                        'timeout' => $options['timeout'] ?? 180,
                    ]);
                } finally {
                    if (is_file($filePath)) {
                        @unlink($filePath);
                    }
                }
                $this->persistProviderResult($id, $recipients, $result, $bulkIds, $submitted, $failed, $unknown, $method);
            } else {
                $chunkSize = min($provider->maxRecipientsPerRequest(), 1000);
                foreach (array_chunk($recipients, max(1, $chunkSize)) as $chunk) {
                    $result = $provider->send(array_column($chunk, 'phone'), $message, $selected['sender_number'], [
                        'method' => $method === 'group' ? 'webservice' : $method,
                        'send_time' => $options['send_time'] ?? null,
                    ]);
                    $this->persistProviderResult($id, $chunk, $result, $bulkIds, $submitted, $failed, $unknown, $method);
                }
            }

            $status = 'submitted';
            if ($submitted === 0 && $unknown > 0) {
                $status = 'unknown';
            } elseif ($failed > 0 && $submitted > 0) {
                $status = 'partial';
            } elseif ($failed > 0 && $submitted === 0 && $unknown === 0) {
                $status = 'failed';
            }

            $this->updateDispatchSummary($id, $bulkIds, $submitted, $failed, $unknown);
            $this->repository->setDispatchStatus($id, $status);
            return [
                'success' => $submitted > 0 && $failed === 0 && $unknown === 0,
                'dispatch_id' => $id,
                'status' => $status,
                'submitted_count' => $submitted,
                'failed_count' => $failed,
                'unknown_count' => $unknown,
                'provider_bulk_ids' => $bulkIds,
            ];
        } catch (Throwable $e) {
            $this->repository->setDispatchStatus($id, 'unknown', $e->getMessage());
            throw $e;
        }
    }

    private function uniqueRecipients(array $recipients): array
    {
        $unique = [];
        foreach ($recipients as $recipient) {
            $phone = (string)($recipient['phone'] ?? '');
            $normalized = BulkSmsPhoneNormalizer::normalize($phone);
            if (!$normalized['valid']) {
                continue;
            }
            $key = $normalized['phone'];
            if (isset($unique[$key])) {
                continue;
            }
            $unique[$key] = [
                'phone' => $key,
                'bulk_number_id' => isset($recipient['bulk_number_id']) ? (int)$recipient['bulk_number_id'] : null,
                'fullname' => isset($recipient['fullname']) ? trim((string)$recipient['fullname']) : null,
            ];
        }
        return array_values($unique);
    }

    private function makeProviderCsv(array $recipients): string
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'bulk_sms_');
        if ($temporaryPath === false) {
            throw new RuntimeException('ساخت فایل موقت CSV ناموفق بود');
        }
        $path = $temporaryPath . '.csv';
        if (!rename($temporaryPath, $path)) {
            @unlink($temporaryPath);
            throw new RuntimeException('آماده‌سازی نام فایل CSV ناموفق بود');
        }
        $handle = fopen($path, 'wb');
        if (!$handle) {
            @unlink($path);
            throw new RuntimeException('نوشتن فایل موقت CSV ناموفق بود');
        }
        try {
            fputcsv($handle, ['phone_number']);
            foreach ($recipients as $recipient) {
                fputcsv($handle, [(string)$recipient['phone']]);
            }
        } finally {
            fclose($handle);
        }
        return $path;
    }

    private function persistProviderResult(
        int $dispatchId,
        array $chunk,
        array $result,
        array &$bulkIds,
        int &$submitted,
        int &$failed,
        int &$unknown,
        string $method
    ): void {
        $ids = array_values(array_map('strval', $result['bulk_ids'] ?? []));
        foreach ($ids as $id) {
            if ($id !== '' && !in_array($id, $bulkIds, true)) {
                $bulkIds[] = $id;
            }
        }
        $references = array_values(array_map('strval', $result['references'] ?? []));
        $raw = $result['raw'] ?? null;
        $success = !empty($result['success']);
        $referenceMappingIsSafe = !empty($result['reference_mapping_confirmed']) && count($references) === count($chunk);

        $stmt = $this->db->prepare("UPDATE sms_bulk_message_reports
            SET status = ?, provider_bulk_id = ?, provider_reference = ?,
                provider_status_code = ?, error_message = ?, provider_response = ?,
                attempt_count = attempt_count + 1
            WHERE dispatch_id = ? AND recipient_number = ?");
        if (!$stmt) {
            throw new RuntimeException('آماده‌سازی ثبت نتیجه پنل ناموفق بود: ' . $this->db->error);
        }

        foreach ($chunk as $index => $recipient) {
            $phone = (string)$recipient['phone'];
            $providerBulkId = count($ids) === 1 ? $ids[0] : null;
            $reference = $referenceMappingIsSafe ? ($references[$index] ?? null) : null;
            if ($success && $method !== 'file' && $reference === null && $providerBulkId === null) {
                $status = 'unknown';
                $error = 'پاسخ پنل موفق بود اما نگاشت شناسه به گیرنده قطعی نیست';
                $unknown++;
            } elseif ($success) {
                $status = 'submitted';
                $error = null;
                $submitted++;
            } elseif (array_key_exists('safe_to_retry', $result) && $result['safe_to_retry'] === true) {
                $status = 'failed';
                $error = (string)($result['message'] ?? 'ارسال ناموفق');
                $failed++;
            } else {
                $status = 'unknown';
                $error = (string)($result['message'] ?? 'نتیجه ارسال نامشخص است؛ ارسال خودکار مجدد انجام نشد');
                $unknown++;
            }

            $code = isset($result['provider_error_code']) ? (string)$result['provider_error_code'] : null;
            $responseJson = null;
            // Avoid duplicating a potentially large API response across every recipient.
            if ($index === 0 && is_string($raw)) {
                $responseJson = json_encode(['raw' => mb_substr($raw, 0, 12000)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            $stmt->bind_param('ssssssis', $status, $providerBulkId, $reference, $code, $error, $responseJson, $dispatchId, $phone);
            if (!$stmt->execute()) {
                $errorText = $stmt->error;
                $stmt->close();
                throw new RuntimeException('ثبت نتیجه گیرنده ناموفق بود: ' . $errorText);
            }
        }
        $stmt->close();
    }

    private function updateDispatchSummary(int $id, array $bulkIds, int $submitted, int $failed, int $unknown): void
    {
        $json = json_encode(array_values($bulkIds), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $stmt = $this->db->prepare("UPDATE sms_bulk_dispatches
            SET provider_bulk_ids = ?, submitted_count = ?, failed_count = ?, unknown_count = ?
            WHERE id = ?");
        if (!$stmt) {
            throw new RuntimeException('آماده‌سازی آمار عملیات ناموفق بود: ' . $this->db->error);
        }
        $stmt->bind_param('siiii', $json, $submitted, $failed, $unknown, $id);
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException('ثبت آمار عملیات ناموفق بود: ' . $error);
        }
        $stmt->close();
    }
}
