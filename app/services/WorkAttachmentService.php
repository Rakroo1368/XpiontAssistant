<?php

declare(strict_types=1);

require_once __DIR__ . '/TaskWorkflowService.php';
require_once __DIR__ . '/EventService.php';

final class WorkAttachmentService
{
    private mysqli $db;
    private int $actorId;
    private string $storageRoot;
    private TaskWorkflowService $tasks;
    private EventService $events;

    private const MAX_FILE_SIZE = 52428800; // 50 MiB

    private const ALLOWED_MIME = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'ppt' => ['application/vnd.ms-powerpoint', 'application/x-ole-storage'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
        'mp3' => ['audio/mpeg', 'audio/mp3'],
        'wav' => ['audio/wav', 'audio/x-wav'],
        'm4a' => ['audio/mp4', 'audio/x-m4a'],
        'ogg' => ['audio/ogg', 'application/ogg'],
        'mp4' => ['video/mp4', 'application/mp4'],
        'mov' => ['video/quicktime'],
        'avi' => ['video/x-msvideo', 'video/avi'],
        'webm' => ['video/webm'],
        'zip' => ['application/zip', 'application/x-zip-compressed'],
        'rar' => ['application/vnd.rar', 'application/x-rar-compressed'],
        '7z' => ['application/x-7z-compressed'],
        'msg' => ['application/vnd.ms-outlook', 'application/x-ole-storage'],
        'eml' => ['message/rfc822', 'text/plain'],
        'txt' => ['text/plain'],
        'csv' => ['text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel'],
    ];

    public function __construct(mysqli $db, ?int $actorId = null)
    {
        $this->db = $db;
        $this->actorId = $actorId ?? (int)($_SESSION['user_id'] ?? 0);
        if ($this->actorId <= 0) throw new RuntimeException('کاربر واردشده معتبر نیست.');
        $this->tasks = new TaskWorkflowService($db, $this->actorId);
        $this->events = new EventService($db, $this->actorId);
        $this->storageRoot = dirname(BASE_PATH) . DIRECTORY_SEPARATOR . 'xpoint_private' . DIRECTORY_SEPARATOR . 'work-attachments';
    }

    public function uploadMany(string $ownerType, int $ownerId, array $files): array
    {
        $normalized = $this->normalizeFiles($files);
        if (!$normalized) return [];

        $this->assertUploadAccess($ownerType, $ownerId);
        $uploaded = [];
        foreach ($normalized as $file) {
            $uploaded[] = $this->uploadOne($ownerType, $ownerId, $file);
        }
        return $uploaded;
    }

    public function listForOwner(string $ownerType, int $ownerId): array
    {
        $this->assertViewAccess($ownerType, $ownerId);
        return $this->fetchAll(
            "SELECT id, owner_type, owner_id, uploaded_by, original_name,
                    mime_type, file_size, created_at
             FROM work_attachments
             WHERE owner_type = ? AND owner_id = ? AND deleted_at IS NULL
             ORDER BY created_at, id",
            [$ownerType, $ownerId]
        );
    }

    public function download(int $attachmentId): never
    {
        $attachment = $this->fetchOne(
            "SELECT * FROM work_attachments WHERE id = ? AND deleted_at IS NULL LIMIT 1",
            [$attachmentId]
        );
        if (!$attachment) {
            http_response_code(404);
            exit('فایل پیدا نشد.');
        }
        $this->assertViewAccess((string)$attachment['owner_type'], (int)$attachment['owner_id']);

        $root = realpath($this->storageRoot);
        $path = $root ? realpath($root . DIRECTORY_SEPARATOR . basename((string)$attachment['stored_name'])) : false;
        if (!$root || !$path || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
            error_log('[WorkAttachmentService] Missing or invalid attachment path for ID ' . $attachmentId);
            http_response_code(404);
            exit('فایل در دسترس نیست.');
        }

        $name = str_replace(["\r", "\n", '"'], '', (string)$attachment['original_name']);
        header('Content-Type: ' . $attachment['mime_type']);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="attachment"; filename*=UTF-8\'\'' . rawurlencode($name));
        readfile($path);
        exit;
    }

    private function uploadOne(string $ownerType, int $ownerId, array $file): int
    {
        if (!isset(self::ALLOWED_MIME[$file['extension']])) {
            throw new InvalidArgumentException('پسوند فایل مجاز نیست.');
        }
        if ($file['size'] <= 0 || $file['size'] > self::MAX_FILE_SIZE) {
            throw new InvalidArgumentException('حجم هر فایل باید بیشتر از صفر و حداکثر ۵۰ مگابایت باشد.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($file['tmp_name']);
        if (!in_array($mime, self::ALLOWED_MIME[$file['extension']], true)) {
            throw new InvalidArgumentException('نوع واقعی فایل با پسوند آن مطابقت ندارد.');
        }

        if (!is_dir($this->storageRoot) && !mkdir($this->storageRoot, 0700, true) && !is_dir($this->storageRoot)) {
            throw new RuntimeException('ساخت مسیر امن ذخیره‌سازی فایل ناموفق بود.');
        }
        if (!is_writable($this->storageRoot)) {
            throw new RuntimeException('مسیر امن ذخیره‌سازی فایل قابل نوشتن نیست.');
        }

        $storedName = bin2hex(random_bytes(24)) . '.' . $file['extension'];
        $destination = $this->storageRoot . DIRECTORY_SEPARATOR . $storedName;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('انتقال فایل بارگذاری‌شده ناموفق بود.');
        }
        @chmod($destination, 0600);

        $originalName = preg_replace('/[\x00-\x1F\x7F]/u', '', basename((string)$file['name']));
        $originalName = mb_substr($originalName ?: ('attachment.' . $file['extension']), 0, 255, 'UTF-8');
        $relativePath = 'work-attachments/' . $storedName;
        $sha256 = hash_file('sha256', $destination);

        try {
            $this->execute(
                "INSERT INTO work_attachments
                    (owner_type, owner_id, uploaded_by, original_name, stored_name,
                     storage_path, mime_type, file_size, sha256)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                'siissssis',
                [
                    $ownerType,
                    $ownerId,
                    $this->actorId,
                    $originalName,
                    $storedName,
                    $relativePath,
                    $mime,
                    $file['size'],
                    $sha256,
                ]
            );
            $attachmentId = (int)$this->db->insert_id;
            if ($ownerType === 'task_response') {
                $this->execute(
                    "UPDATE task_responses SET response_type = 'mixed' WHERE id = ?",
                    'i',
                    [$ownerId]
                );
            }
            return $attachmentId;
        } catch (Throwable $e) {
            @unlink($destination);
            throw $e;
        }
    }

    private function normalizeFiles(array $files): array
    {
        if (!isset($files['name'])) return [];
        $normalized = [];
        $names = is_array($files['name']) ? $files['name'] : [$files['name']];
        $tmpNames = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
        $errors = is_array($files['error']) ? $files['error'] : [$files['error']];
        $sizes = is_array($files['size']) ? $files['size'] : [$files['size']];

        foreach ($names as $index => $name) {
            if ($name === '') continue;
            $error = (int)($errors[$index] ?? UPLOAD_ERR_NO_FILE);
            if ($error !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException('بارگذاری یکی از فایل‌ها ناموفق بود. کد خطا: ' . $error);
            }
            $tmp = (string)($tmpNames[$index] ?? '');
            if ($tmp === '' || !is_uploaded_file($tmp)) {
                throw new InvalidArgumentException('فایل بارگذاری‌شده معتبر نیست.');
            }
            $extension = strtolower(pathinfo((string)$name, PATHINFO_EXTENSION));
            $normalized[] = [
                'name' => (string)$name,
                'tmp_name' => $tmp,
                'size' => (int)($sizes[$index] ?? 0),
                'extension' => $extension,
            ];
        }
        if (count($normalized) > 10) {
            throw new InvalidArgumentException('در هر بار حداکثر ۱۰ فایل می‌توانید بارگذاری کنید.');
        }
        $totalSize = array_sum(array_column($normalized, 'size'));
        if ($totalSize > 104857600) {
            throw new InvalidArgumentException('حجم مجموع فایل‌ها در هر بار بارگذاری نباید بیشتر از ۱۰۰ مگابایت باشد.');
        }
        return $normalized;
    }

    private function assertUploadAccess(string $ownerType, int $ownerId): void
    {
        $this->assertOwnerPermission($ownerType);
        if ($ownerId <= 0) throw new InvalidArgumentException('شناسه مالک فایل معتبر نیست.');
        if ($ownerType === 'task') {
            $task = $this->tasks->taskForActor($ownerId);
            if ((int)$task['creator_user_id'] !== $this->actorId) {
                throw new RuntimeException('فقط ثبت‌کننده تسک می‌تواند فایل عمومی به تسک پیوست کند؛ مخاطبان باید فایل را به پاسخ خود پیوست کنند.');
            }
            return;
        }
        if ($ownerType === 'event') {
            $detail = $this->events->eventDetail($ownerId);
            if (!$detail['is_creator']) throw new RuntimeException('فقط ثبت‌کننده ایونت می‌تواند فایل به آن پیوست کند.');
            return;
        }
        if ($ownerType === 'task_response') {
            $row = $this->fetchOne(
                "SELECT r.submitted_by, tr.task_id, tr.recipient_user_id, tr.recipient_branch_id,
                        t.creator_user_id
                 FROM task_responses r
                 INNER JOIN task_recipients tr ON tr.id = r.task_recipient_id
                 INNER JOIN tasks t ON t.id = tr.task_id
                 WHERE r.id = ? AND t.deleted_at IS NULL LIMIT 1",
                [$ownerId]
            );
            if (!$row || (int)$row['submitted_by'] !== $this->actorId) {
                throw new RuntimeException('فقط ثبت‌کننده پاسخ می‌تواند فایل به آن پیوست کند.');
            }
            $this->tasks->taskForActor((int)$row['task_id']);
            return;
        }
        throw new InvalidArgumentException('نوع مالک فایل معتبر نیست.');
    }

    private function assertViewAccess(string $ownerType, int $ownerId): void
    {
        $this->assertOwnerPermission($ownerType);
        if ($ownerType === 'task') {
            // taskDetail enforces task visibility, including read-only observers.
            $this->tasks->taskDetail($ownerId);
            return;
        }
        if ($ownerType === 'event') {
            $detail = $this->events->eventDetail($ownerId);
            if (empty($detail['is_creator']) && empty($detail['is_participant']) && empty($detail['is_superior'])) {
                throw new RuntimeException('ناظر فقط‌خواندنی اجازه مشاهده پیوست‌های ایونت را ندارد.');
            }
            return;
        }
        if ($ownerType === 'task_response') {
            $row = $this->fetchOne(
                "SELECT r.submitted_by, tr.task_id, tr.recipient_user_id, tr.recipient_branch_id,
                        t.creator_user_id
                 FROM task_responses r
                 INNER JOIN task_recipients tr ON tr.id = r.task_recipient_id
                 INNER JOIN tasks t ON t.id = tr.task_id
                 WHERE r.id = ? AND t.deleted_at IS NULL LIMIT 1",
                [$ownerId]
            );
            if (!$row) throw new RuntimeException('پاسخ موردنظر پیدا نشد.');
            $task = $this->tasks->taskForActor((int)$row['task_id']);
            // Observers may read response attachments, but upload access remains restricted.
            $taskDetail = $this->tasks->taskDetail((int)$row['task_id']);
            if (!empty($taskDetail['read_only_observer'])) return;
            if ((int)$task['creator_user_id'] === $this->actorId || (int)$row['submitted_by'] === $this->actorId) return;

            $recipient = $this->fetchOne(
                "SELECT recipient_type, recipient_user_id, recipient_branch_id
                 FROM task_recipients
                 WHERE task_id = ? AND is_active = 1 AND id = (
                    SELECT task_recipient_id FROM task_responses WHERE id = ? LIMIT 1
                 ) LIMIT 1",
                [(int)$row['task_id'], $ownerId]
            );
            if ($recipient && $recipient['recipient_type'] === 'individual'
                && (int)$recipient['recipient_user_id'] === $this->actorId) return;
            if ($recipient && $recipient['recipient_type'] === 'branch'
                && in_array((int)$recipient['recipient_branch_id'], (new TaskScopeService($this->db, $this->actorId))->branchIdsForUser($this->actorId), true)) return;

            throw new RuntimeException('شما اجازه مشاهده پیوست این پاسخ را ندارید.');
        }
        throw new InvalidArgumentException('نوع مالک فایل معتبر نیست.');
    }

    private function assertOwnerPermission(string $ownerType): void
    {
        if (in_array($ownerType, ['task', 'task_response'], true)) {
            if (!function_exists('can') || !can('view_tasks')) {
                throw new RuntimeException('مجوز مشاهده تسک‌ها برای دسترسی به پیوست لازم است.');
            }
            return;
        }
        if ($ownerType === 'event') {
            if (!function_exists('can') || !can('view_events')) {
                throw new RuntimeException('مجوز مشاهده ایونت‌ها برای دسترسی به پیوست لازم است.');
            }
            return;
        }
        throw new InvalidArgumentException('نوع مالک فایل معتبر نیست.');
    }

    private function execute(string $sql, string $types, array $params): void
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) throw new RuntimeException('آماده‌سازی دستور دیتابیس ناموفق بود: ' . $this->db->error);
        if ($params) {
            $refs = [];
            foreach ($params as $key => $value) $refs[$key] = &$params[$key];
            if (!$stmt->bind_param($types, ...$refs)) {
                $error = $stmt->error;
                $stmt->close();
                throw new RuntimeException('اتصال پارامترها ناموفق بود: ' . $error);
            }
        }
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException('ثبت فایل ناموفق بود: ' . $error);
        }
        $stmt->close();
    }

    private function fetchOne(string $sql, array $params): ?array
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) throw new RuntimeException('آماده‌سازی پرس‌وجو ناموفق بود: ' . $this->db->error);
        if ($params) {
            $types = '';
            foreach ($params as $value) $types .= is_int($value) ? 'i' : 's';
            $refs = [];
            foreach ($params as $key => $value) $refs[$key] = &$params[$key];
            $stmt->bind_param($types, ...$refs);
        }
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException('اجرای پرس‌وجو ناموفق بود: ' . $error);
        }
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return $row ?: null;
    }

    private function fetchAll(string $sql, array $params): array
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) throw new RuntimeException('آماده‌سازی پرس‌وجو ناموفق بود: ' . $this->db->error);
        if ($params) {
            $types = '';
            foreach ($params as $value) $types .= is_int($value) ? 'i' : 's';
            $refs = [];
            foreach ($params as $key => $value) $refs[$key] = &$params[$key];
            $stmt->bind_param($types, ...$refs);
        }
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException('اجرای پرس‌وجو ناموفق بود: ' . $error);
        }
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }
}
