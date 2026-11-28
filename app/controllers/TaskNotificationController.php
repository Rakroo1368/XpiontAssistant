<?php

require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/services/TaskNotificationService.php';

final class TaskNotificationController
{
    private mysqli $db;

    public function __construct(mysqli $mysqli)
    {
        $this->db = $mysqli;
    }

    public function index(): void
    {
        require_login();
        $service = new TaskNotificationService($this->db);
        $notifications = $service->list(200);
        $recipientTasks = $service->recipientTasks(200);
        $unreadCount = $service->unreadCount();
        $csrf = csrf_token();
        $user_info = current_user();
        $NAV = 'اعلان‌ها';
        include BASE_PATH . '/app/views/notifications/tasks.php';
    }

    public function ajaxHandler(): void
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

            $service = new TaskNotificationService($this->db);
            $operation = (string)($_POST['operation'] ?? '');
            if ($operation === 'mark_read') {
                $id = filter_var($_POST['notification_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$id || $id <= 0) throw new InvalidArgumentException('شناسه اعلان معتبر نیست.');
                $service->markRead((int)$id);
                json_response(['success' => true, 'unread_count' => $service->unreadCount()]);
            }
            if ($operation === 'mark_all_read') {
                $changed = $service->markAllRead();
                json_response(['success' => true, 'changed' => $changed, 'unread_count' => 0]);
            }
            json_response(['success' => false, 'message' => 'عملیات معتبر نیست.'], 400);
        } catch (InvalidArgumentException $e) {
            json_response(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log('[TaskNotificationController] ' . $e->getMessage());
            json_response(['success' => false, 'message' => 'در انجام عملیات خطایی رخ داد. گزارش خطا ثبت شد.'], 500);
        }
    }
}
