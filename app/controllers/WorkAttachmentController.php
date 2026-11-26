<?php

require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/services/WorkAttachmentService.php';

final class WorkAttachmentController
{
    private mysqli $db;

    public function __construct(mysqli $mysqli)
    {
        $this->db = $mysqli;
    }

    public function download(): void
    {
        require_login();
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            http_response_code(400);
            exit('شناسه فایل معتبر نیست.');
        }
        try {
            (new WorkAttachmentService($this->db))->download((int)$id);
        } catch (Throwable $e) {
            error_log('[WorkAttachmentController] ' . $e->getMessage());
            http_response_code(403);
            exit('شما اجازه دریافت این فایل را ندارید.');
        }
    }

    public function upload(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        try {
            require_login();
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
                json_response(['success' => false, 'message' => 'روش درخواست معتبر نیست.'], 405);
            }
            if (
                empty($_POST['_csrf_token']) ||
                empty($_SESSION['_csrf_token']) ||
                !hash_equals((string)$_SESSION['_csrf_token'], (string)$_POST['_csrf_token'])
            ) {
                json_response(['success' => false, 'message' => 'درخواست نامعتبر است؛ صفحه را تازه‌سازی کنید.'], 419);
            }

            $ownerType = (string)($_POST['owner_type'] ?? '');
            $ownerId = filter_var($_POST['owner_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$ownerId || $ownerId <= 0) {
                throw new InvalidArgumentException('شناسه مالک فایل معتبر نیست.');
            }
            $service = new WorkAttachmentService($this->db);
            $ids = $service->uploadMany($ownerType, (int)$ownerId, $_FILES['attachments'] ?? []);
            json_response(['success' => true, 'attachment_ids' => $ids, 'message' => 'فایل‌ها بارگذاری شدند.']);
        } catch (InvalidArgumentException $e) {
            json_response(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log('[WorkAttachmentController] ' . $e->getMessage());
            json_response(['success' => false, 'message' => 'در انجام عملیات خطایی رخ داد. گزارش خطا ثبت شد.'], 500);
        }
    }
}
