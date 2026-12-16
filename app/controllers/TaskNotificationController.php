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
        $unreadPage = $service->listPage(0, '', 'unread', 20);
        $readPage = $service->listPage(0, '', 'read', 20);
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
            if ($operation === 'list') {
                $state = (string)($_POST['state'] ?? 'all');
                if (!in_array($state, ['all', 'unread', 'read'], true)) $state = 'all';
                $offset = max(0, (int)filter_var($_POST['offset'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]));
                $page = $service->listPage($offset, (string)($_POST['search'] ?? ''), $state, 20);
                foreach ($page['items'] as &$item) {
                    $item['url'] = $item['task_id']
                        ? BASE_URL . (in_array($item['notification_type'] ?? '', ['task_question', 'task_response'], true) ? 'tasks/recipient-status?id=' : 'tasks/detail?id=') . (int)$item['task_id']
                        : ($item['event_id'] ? BASE_URL . 'events/detail?id=' . (int)$item['event_id'] : '#');
                    $item['related_title'] = $item['task_title'] ?: ($item['event_title'] ?: '');
                    $item['date_text'] = function_exists('jdate') ? jdate('Y/m/d H:i', strtotime((string)$item['scheduled_at'])) : (string)$item['scheduled_at'];
                }
                unset($item);
                json_response(['success' => true] + $page);
            }
            if ($operation === 'mark_read') {
                $id = filter_var($_POST['notification_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$id || $id <= 0) throw new InvalidArgumentException('شناسه اعلان معتبر نیست.');
                $service->markRead((int)$id);
                json_response(['success' => true, 'unread_count' => $service->unreadCount()]);
            }
            if ($operation === 'dismiss_popup') {
                $id = filter_var($_POST['notification_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$id || $id <= 0) throw new InvalidArgumentException('شناسه اعلان معتبر نیست.');
                $service->dismissPopup((int)$id);
                json_response(['success' => true]);
            }
            if ($operation === 'due_popups') {
                // یادآوری‌هایی که زمانشان رسیده و در این نشست هنوز نمایش داده نشده‌اند
                $seen = array_map('intval', (array)($_SESSION['task_popup_seen'] ?? []));
                $popups = [];
                foreach ($service->dueReminderPopups($seen, 5) as $row) {
                    $seen[] = (int)$row['notification_id'];
                    $popups[] = [
                        'notification_id' => (int)$row['notification_id'],
                        'task_id' => (int)$row['task_id'],
                        'title' => (string)$row['title'],
                        'description' => (string)($row['description'] ?? ''),
                        'kind' => (string)$row['task_kind'],
                        'url' => BASE_URL . 'tasks/detail?id=' . (int)$row['task_id'],
                    ];
                }
                $_SESSION['task_popup_seen'] = array_slice(array_values(array_unique($seen)), -200);
                json_response(['success' => true, 'popups' => $popups, 'unread_count' => $service->unreadCount()]);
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
