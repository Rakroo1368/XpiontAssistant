<?php

final class BulkSmsQueueRepository
{
    public function __construct(private mysqli $db) {}

    public function enqueue(int $dispatchId, array $batches, string $jobType, string $availableAt): void
    {
        if (!in_array($jobType, ['webservice_chunk', 'file_upload'], true)) {
            throw new InvalidArgumentException('نوع کار صف نامعتبر است');
        }
        $this->db->begin_transaction();
        try {
            $job = $this->db->prepare("INSERT INTO sms_bulk_queue
                (dispatch_id, sequence_no, job_type, recipient_count, status, available_at)
                VALUES (?, ?, ?, ?, 'pending', ?)");
            $link = $this->db->prepare("UPDATE sms_bulk_message_reports
                SET queue_id = ? WHERE dispatch_id = ? AND recipient_number = ?");
            if (!$job || !$link) {
                throw new RuntimeException('آماده‌سازی صف ارسال ناموفق بود: ' . $this->db->error);
            }
            $sequence = 0;
            foreach ($batches as $phones) {
                $sequence++;
                $count = count($phones);
                $job->bind_param('iisis', $dispatchId, $sequence, $jobType, $count, $availableAt);
                if (!$job->execute()) {
                    throw new RuntimeException('ثبت کار در صف ناموفق بود: ' . $job->error);
                }
                $queueId = (int)$job->insert_id;
                foreach ($phones as $phone) {
                    $phone = (string)$phone;
                    $link->bind_param('iis', $queueId, $dispatchId, $phone);

                    if (!$link->execute()) {
                        throw new RuntimeException('اتصال گیرنده به صف ناموفق بود: ' . $link->error);
                    }

                    if ($link->affected_rows !== 1) {
                        throw new RuntimeException(
                            'گزارش گیرنده به صف متصل نشد یا بیش از یک گزارش پیدا شد: ' . $phone
                        );
                    }
                }
            }
            $job->close();
            $link->close();
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}