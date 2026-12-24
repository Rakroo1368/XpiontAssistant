<?php

require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/services/EventService.php';

final class EventController
{
    private mysqli $db;

    public function __construct(mysqli $mysqli)
    {
        $this->db = $mysqli;
    }

    public function index(): void
    {
        require_login();
        abort_if_cannot('view_events');

        $service = new EventService($this->db);
        $events = $service->visibleEvents();
        $canCreate = can('create_events');
        $participants = $canCreate ? $service->eligibleParticipants() : [];
        $contracts = $canCreate ? $service->eligibleContracts() : [];
        $eligibleTasks = $canCreate ? $service->eligibleTasks() : [];
        $locations = $canCreate ? $service->eligibleLocations() : ['regions' => [], 'branches' => [], 'units' => []];
        $csrf = csrf_token();
        $user_info = current_user();
        $NAV = 'ایونت‌های کاری';
        include BASE_PATH . '/app/views/events/index.php';
    }

    public function detail(): void
    {
        require_login();
        abort_if_cannot('view_events');

        $eventId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$eventId || $eventId <= 0) {
            http_response_code(400);
            echo 'شناسه ایونت معتبر نیست.';
            return;
        }

        try {
            $service = new EventService($this->db);
            $detail = $service->eventDetail((int)$eventId);
            require_once BASE_PATH . '/app/services/WorkAttachmentService.php';
            $attachmentService = new WorkAttachmentService($this->db);
            $eventAttachments = ($detail['is_creator'] || $detail['is_participant'] || !empty($detail['is_superior']))
                ? $attachmentService->listForOwner('event', (int)$eventId)
                : [];
            $participants = $detail['is_creator'] ? $service->eligibleParticipants() : [];
            $contracts = $detail['is_creator'] ? $service->eligibleContracts() : [];
            $eligibleTasks = $detail['is_creator'] ? $service->eligibleTasks() : [];
            $locations = $detail['is_creator'] ? $service->eligibleLocations() : ['regions' => [], 'branches' => [], 'units' => []];
            $csrf = csrf_token();
            $user_info = current_user();
            $NAV = 'جزئیات ایونت';
            include BASE_PATH . '/app/views/events/detail.php';
        } catch (Throwable $e) {
            error_log('[EventController detail] ' . $e->getMessage());
            http_response_code(403);
            echo 'ایونت پیدا نشد یا دسترسی لازم برای مشاهده آن را ندارید.';
        }
    }

    public function ajaxHandler(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        try {
            require_login();
            abort_if_cannot('view_events');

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

            $operation = trim((string)($_POST['operation'] ?? ''));
            $service = new EventService($this->db);

            if ($operation === 'create_event') {
                abort_if_cannot('create_events');
                $eventId = $service->createEvent($this->eventInput());
                json_response(['success' => true, 'event_id' => $eventId, 'message' => 'ایونت ثبت شد.']);
            }

            $eventId = filter_var($_POST['event_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$eventId || $eventId <= 0) {
                throw new InvalidArgumentException('شناسه ایونت معتبر نیست.');
            }

            if ($operation === 'update_event') {
                $service->updateEvent((int)$eventId, $this->eventInput());
                json_response(['success' => true, 'message' => 'تغییرات ایونت ذخیره شد.']);
            }
            if ($operation === 'delete_event') {
                $service->softDeleteEvent((int)$eventId, (string)($_POST['reason'] ?? ''));
                json_response(['success' => true, 'message' => 'ایونت حذف نرم شد.']);
            }

            json_response(['success' => false, 'message' => 'عملیات درخواستی معتبر نیست.'], 400);
        } catch (InvalidArgumentException $e) {
            json_response(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log('[EventController] ' . $e->getMessage());
            json_response(['success' => false, 'message' => 'در انجام عملیات خطایی رخ داد. گزارش خطا ثبت شد.'], 500);
        }
    }

    private function eventInput(): array
    {
        return [
            'title' => $_POST['title'] ?? '',
            'event_type' => $_POST['event_type'] ?? '',
            'occurred_at' => $_POST['occurred_at'] ?? '',
            'description' => $_POST['description'] ?? '',
            'location_text' => $_POST['location_text'] ?? '',
            'region_id' => $_POST['region_id'] ?? null,
            'branch_id' => $_POST['branch_id'] ?? null,
            'contract_id' => $_POST['contract_id'] ?? null,
            'participant_user_ids' => $_POST['participant_user_ids'] ?? [],
            'task_ids' => $_POST['task_ids'] ?? [],
        ];
    }
}
