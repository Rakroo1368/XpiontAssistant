<?php

require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/services/TaskService.php';
require_once BASE_PATH . '/app/services/TaskWorkflowService.php';
require_once BASE_PATH . '/app/services/TaskEditService.php';

final class TaskController
{
    private mysqli $db;

    public function __construct(mysqli $mysqli)
    {
        $this->db = $mysqli;
    }

    public function index(): void
    {
        require_login();
        abort_if_cannot('view_tasks');

        $userId = (int)($_SESSION['user_id'] ?? 0);
        $user_info = current_user();
        $scope = new TaskScopeService($this->db, $userId);
        $branchIds = $scope->branchIdsForUser($userId);

        $conditions = [
            't.creator_user_id = ?',
            "EXISTS (
                SELECT 1 FROM task_recipients tr
                WHERE tr.task_id = t.id AND tr.is_active = 1
                  AND tr.recipient_type = 'individual'
                  AND tr.recipient_user_id = ?
            )",
        ];
        $params = [$userId, $userId];

        if ($branchIds) {
            $placeholders = implode(',', array_fill(0, count($branchIds), '?'));
            $conditions[] = "EXISTS (
                SELECT 1 FROM task_recipients tr
                WHERE tr.task_id = t.id AND tr.is_active = 1
                  AND tr.recipient_type = 'branch'
                  AND " . TaskScopeService::branchRecipientAccessSql('tr', (string)(int)$userId) . " AND tr.recipient_branch_id IN ({$placeholders})
            )";
            $params = array_merge($params, $branchIds);
        }

        $tasks = fetch_all(
            "SELECT t.id, t.task_kind, t.delivery_type, t.title, t.priority,
                    t.due_at, t.status, t.created_at, t.creator_user_id,
                    creator.full_name AS creator_name,
                    (SELECT COUNT(*) FROM task_recipients trc WHERE trc.task_id=t.id AND trc.is_active=1) AS recipient_count,
                    (SELECT COUNT(*) FROM task_responses rr INNER JOIN task_recipients trh ON trh.id=rr.task_recipient_id WHERE trh.task_id=t.id AND trh.is_active=1 AND rr.supersedes_response_id IS NOT NULL) AS response_change_count
             FROM tasks t
             INNER JOIN users creator ON creator.id=t.creator_user_id
             WHERE t.deleted_at IS NULL
               AND (" . implode(' OR ', $conditions) . ")
             ORDER BY
               CASE WHEN t.status IN ('active','awaiting_review') THEN 0 ELSE 1 END,
               COALESCE(t.due_at, t.created_at) ASC,
               t.id DESC
             LIMIT 300",
            $params
        ) ?: [];

        usort($tasks, static function ($a, $b) {
            $aOpen = in_array($a['status'], ['active', 'awaiting_review'], true) ? 0 : 1;
            $bOpen = in_array($b['status'], ['active', 'awaiting_review'], true) ? 0 : 1;
            if ($aOpen !== $bOpen) return $aOpen <=> $bOpen;
            return strcmp((string)($a['due_at'] ?: $a['created_at']), (string)($b['due_at'] ?: $b['created_at']));
        });
        $tasks = array_slice($tasks, 0, 300);

        foreach ($tasks as &$visibleTask) {
            if ((int)$visibleTask['creator_user_id'] !== $userId) {
                $visibleTask['recipient_count'] = null;
                $visibleTask['response_change_count'] = null;
            }
        }
        unset($visibleTask);
        $createdTasks = array_values(array_filter($tasks, static fn($row) => (int)$row['creator_user_id'] === $userId));
        $receivedTasks = array_values(array_filter($tasks, static fn($row) => (int)$row['creator_user_id'] !== $userId));
        $observerTasks = fetch_all(
            "SELECT t.id, t.task_kind, t.delivery_type, t.title, t.priority,
                    t.due_at, t.status, t.created_at, t.creator_user_id,
                    creator.full_name AS creator_name, tob.observer_type
             FROM task_observers tob
             INNER JOIN tasks t ON t.id = tob.task_id AND t.deleted_at IS NULL
             INNER JOIN users creator ON creator.id = t.creator_user_id
             WHERE tob.observer_user_id = ?
               AND t.status IN ('active','awaiting_review')
             ORDER BY CASE WHEN t.status IN ('active','awaiting_review') THEN 0 ELSE 1 END,
                      COALESCE(t.due_at, t.created_at) ASC, t.id DESC
             LIMIT 300",
            [$userId]
        ) ?: [];

        $canCreate = can('create_tasks');
        $canCreateOrg = can('create_organizational_tasks');
        $csrf = csrf_token();
        $NAV = 'مدیریت تسک‌ها';
        include BASE_PATH . '/app/views/tasks/index.php';
    }

    public function reports(): void
    {
        require_login();
        abort_if_cannot('view_task_reports');
        abort_if_cannot('view_tasks');

        $userId = (int)($_SESSION['user_id'] ?? 0);
        $summary = fetch_one(
            "SELECT COUNT(*) AS total_tasks,
                    SUM(status = 'active') AS active_tasks,
                    SUM(status = 'awaiting_review') AS awaiting_review_tasks,
                    SUM(status = 'closed') AS closed_tasks
             FROM tasks
             WHERE creator_user_id = ? AND deleted_at IS NULL",
            [$userId]
        ) ?: [];
        $tasks = fetch_all(
            "SELECT t.id, t.title, t.task_kind, t.delivery_type, t.status,
                    t.priority, t.due_at, t.created_at,
                    (SELECT COUNT(*) FROM task_recipients tr
                     WHERE tr.task_id=t.id AND tr.is_active=1) AS recipient_count,
                    (SELECT COUNT(*) FROM task_recipients tr
                     WHERE tr.task_id=t.id AND tr.is_active=1 AND tr.response_status='responded') AS responded_count,
                    (SELECT COUNT(*) FROM task_recipients tr
                     WHERE tr.task_id=t.id AND tr.is_active=1 AND tr.response_status='pending') AS pending_count,
                    (SELECT COUNT(*) FROM task_responses rr INNER JOIN task_recipients trh ON trh.id=rr.task_recipient_id WHERE trh.task_id=t.id AND trh.is_active=1 AND rr.supersedes_response_id IS NOT NULL) AS response_change_count
             FROM tasks t
             WHERE t.creator_user_id = ? AND t.deleted_at IS NULL
             ORDER BY t.created_at DESC, t.id DESC
             LIMIT 500",
            [$userId]
        ) ?: [];
        $user_info = current_user();
        $NAV = 'گزارش تسک‌ها';
        include BASE_PATH . '/app/views/tasks/reports.php';
    }

    public function recipientStatus(): void
    {
        require_login();
        abort_if_cannot('view_tasks');
        $taskId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$taskId || $taskId <= 0) { http_response_code(400); echo 'شناسه تسک معتبر نیست.'; return; }
        try {
            $workflow = new TaskWorkflowService($this->db);
            $detail = $workflow->taskDetail((int)$taskId);
            if (empty($detail['is_creator'])) { http_response_code(403); echo 'فقط ثبت‌کننده تسک می‌تواند وضعیت همه مخاطبان را مشاهده کند.'; return; }
            $eventLocationOptions = ['regions' => [], 'branches' => [], 'units' => []];
            $eventParticipants = [];
            $eventContracts = [];
            $eventBranchScoped = false;
            if (can('create_events')) {
                require_once BASE_PATH . '/app/services/EventService.php';
                $eventService = new EventService($this->db);
                $eventLocationOptions = $eventService->eligibleLocations();
                $eventParticipants = $eventService->eligibleParticipants();
                $eventContracts = $eventService->eligibleContracts();
                $eventBranchScoped = (new TaskScopeService($this->db))->isBranchScopedUser((int)($_SESSION['user_id'] ?? 0));
            }
            require_once BASE_PATH . '/app/services/WorkAttachmentService.php';
            $attachmentService = new WorkAttachmentService($this->db);
            $responseAttachments = [];
            foreach ($detail['responses'] as $responseRow) {
                $responseAttachments[(int)$responseRow['id']] = $attachmentService->listForOwner('task_response', (int)$responseRow['id']);
            }
            $eventAttachments = [];
            foreach ($detail['responses'] as $responseRow) {
                foreach (($responseRow['events'] ?? []) as $linkedEvent) {
                    $linkedEventId = (int)$linkedEvent['event_id'];
                    if (isset($eventAttachments[$linkedEventId])) continue;
                    try {
                        $eventAttachments[$linkedEventId] = $attachmentService->listForOwner('event', $linkedEventId);
                    } catch (Throwable $e) {
                        $eventAttachments[$linkedEventId] = [];
                    }
                }
            }
            $user_info = current_user();
            $csrf = csrf_token();
            $NAV = 'وضعیت پاسخ مخاطبان';
            include BASE_PATH . '/app/views/tasks/recipient-status.php';
        } catch (Throwable $e) {
            error_log('[TaskController recipientStatus] ' . $e->getMessage());
            http_response_code(403);
            echo 'تسک پیدا نشد یا دسترسی لازم برای مشاهده آن را ندارید.';
        }
    }

    public function detail(): void
    {
        require_login();
        abort_if_cannot('view_tasks');

        $taskId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$taskId || $taskId <= 0) {
            http_response_code(400);
            echo 'شناسه تسک معتبر نیست.';
            return;
        }

        try {
            $workflow = new TaskWorkflowService($this->db);
            $detail = $workflow->taskDetail((int)$taskId);
            $eventLocationOptions = ['regions' => [], 'branches' => [], 'units' => []];
            $eventParticipants = [];
            $eventContracts = [];
            $eventBranchScoped = false;
            if (can('create_events')) {
                require_once BASE_PATH . '/app/services/EventService.php';
                $eventService = new EventService($this->db);
                $eventLocationOptions = $eventService->eligibleLocations();
                $eventParticipants = $eventService->eligibleParticipants();
                $eventContracts = $eventService->eligibleContracts();
                $eventBranchScoped = (new TaskScopeService($this->db))->isBranchScopedUser((int)($_SESSION['user_id'] ?? 0));
            }
            $ownUnitId = (new TaskScopeService($this->db))->organizationalUnitId((int)($_SESSION['user_id'] ?? 0));
            $editAudienceUsers = [];
            $editAudienceBranches = [];
            $editAudienceUnits = [];
            $currentTargetUnitId = (int)($detail['task']['target_unit_id'] ?? $detail['task']['creator_unit_id'] ?? 0);
            $currentUserIds = [];
            $currentBranchIds = [];
            if (!empty($detail['can_edit'])) {
                $audienceService = new TaskAudienceService($this->db);
                $editAudienceUnits = $audienceService->eligibleUnits();
                $editAudienceUsers = $audienceService->eligibleUsers((string)$detail['task']['task_kind'], ['unit_id' => $currentTargetUnitId]);
                $editAudienceBranches = $detail['task']['task_kind'] === 'organizational'
                    ? $audienceService->eligibleBranches($currentTargetUnitId)
                    : [];
                foreach ($detail['recipients'] as $recipientRow) {
                    if (empty($recipientRow['is_active'])) continue;
                    if ($recipientRow['recipient_type'] === 'individual') {
                        $currentUserIds[] = (int)$recipientRow['recipient_user_id'];
                    } else {
                        $currentBranchIds[] = (int)$recipientRow['recipient_branch_id'];
                    }
                }
            }
            require_once BASE_PATH . '/app/services/WorkAttachmentService.php';
            $attachmentService = new WorkAttachmentService($this->db);
            $taskAttachments = $attachmentService->listForOwner('task', (int)$taskId);
            $responseAttachments = [];
            foreach ($detail['responses'] as $responseRow) {
                $responseAttachments[(int)$responseRow['id']] = $attachmentService->listForOwner('task_response', (int)$responseRow['id']);
            }
            $eventAttachments = [];
            foreach ($detail['responses'] as $responseRow) {
                foreach (($responseRow['events'] ?? []) as $linkedEvent) {
                    $linkedEventId = (int)$linkedEvent['event_id'];
                    if (isset($eventAttachments[$linkedEventId])) continue;
                    try {
                        $eventAttachments[$linkedEventId] = $attachmentService->listForOwner('event', $linkedEventId);
                    } catch (Throwable $e) {
                        $eventAttachments[$linkedEventId] = [];
                    }
                }
            }
            $user_info = current_user();
            $csrf = csrf_token();
            $NAV = 'جزئیات تسک';
            include BASE_PATH . '/app/views/tasks/detail.php';
        } catch (Throwable $e) {
            error_log('[TaskController detail] ' . $e->getMessage());
            http_response_code(403);
            echo 'تسک پیدا نشد یا دسترسی لازم برای مشاهده آن را ندارید.';
        }
    }

    public function ajaxHandler(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            require_login();
            abort_if_cannot('view_tasks');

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

            if ($operation === 'eligible_units') {
                if (!can('create_tasks') && !can('manage_tasks')) abort_if_cannot('create_tasks');
                $service = new TaskAudienceService($this->db);
                json_response([
                    'success' => true,
                    'units' => $service->eligibleUnits(),
                    'own_unit_id' => (new TaskScopeService($this->db))->organizationalUnitId((int)($_SESSION['user_id'] ?? 0)),
                ]);
            }

            if ($operation === 'eligible_users') {
                if (!can('create_tasks') && !can('manage_tasks')) abort_if_cannot('create_tasks');
                $service = new TaskAudienceService($this->db);
                $taskKind = (string)($_POST['task_kind'] ?? 'organizational');
                $filters = [
                    'role_ids' => $_POST['role_ids'] ?? [],
                    'branch_ids' => $_POST['branch_ids'] ?? [],
                    'search' => (string)($_POST['search'] ?? ''),
                    'unit_id' => (int)($_POST['unit_id'] ?? 0),
                ];
                json_response(['success' => true, 'users' => $service->eligibleUsers($taskKind, $filters)]);
            }

            if ($operation === 'eligible_roles') {
                if (!can('create_tasks') && !can('manage_tasks')) abort_if_cannot('create_tasks');
                $service = new TaskAudienceService($this->db);
                json_response([
                    'success' => true,
                    'roles' => $service->eligibleRoles((string)($_POST['task_kind'] ?? 'organizational'), (int)($_POST['unit_id'] ?? 0), (string)($_POST['search'] ?? '')),
                ]);
            }

            if ($operation === 'eligible_observer_roles') {
                if (!can('create_tasks') && !can('manage_tasks')) abort_if_cannot('create_tasks');
                $service = new TaskAudienceService($this->db);
                json_response([
                    'success' => true,
                    'roles' => $service->eligibleObserverRoles((int)($_POST['unit_id'] ?? 0), (string)($_POST['search'] ?? '')),
                ]);
            }

            if ($operation === 'eligible_observer_users') {
                if (!can('create_tasks') && !can('manage_tasks')) abort_if_cannot('create_tasks');
                $service = new TaskAudienceService($this->db);
                json_response([
                    'success' => true,
                    'users' => $service->eligibleObserverUsers([
                        'unit_id' => (int)($_POST['unit_id'] ?? 0),
                        'search' => (string)($_POST['search'] ?? ''),
                    ]),
                ]);
            }

            if ($operation === 'eligible_branches') {
                if (!can('create_tasks') && !can('manage_tasks')) abort_if_cannot('create_tasks');
                $service = new TaskAudienceService($this->db);
                json_response(['success' => true, 'branches' => $service->eligibleBranches((int)($_POST['unit_id'] ?? 0), (string)($_POST['search'] ?? ''))]);
            }

            if ($operation === 'eligible_branch_roles') {
                if (!can('create_tasks') && !can('manage_tasks')) abort_if_cannot('create_tasks');
                $service = new TaskAudienceService($this->db);
                $branchIdsPosted = is_array($_POST['branch_ids'] ?? null) ? $_POST['branch_ids'] : [];
                json_response(['success' => true, 'roles' => $service->eligibleBranchRoles($branchIdsPosted, (int)($_POST['unit_id'] ?? 0))]);
            }

            if ($operation === 'create_task') {
                abort_if_cannot('create_tasks');
                $service = new TaskService($this->db);
                $taskId = $service->createTask([
                    'task_kind' => $_POST['task_kind'] ?? 'organizational',
                    'delivery_type' => $_POST['delivery_type'] ?? 'report',
                    'title' => $_POST['title'] ?? '',
                    'description' => $_POST['description'] ?? '',
                    'priority' => $_POST['priority'] ?? 'normal',
                    'due_at' => $_POST['due_at'] ?? null,
                    'hierarchy_visibility' => array_key_exists('hierarchy_visibility', $_POST) ? $_POST['hierarchy_visibility'] : null,
                    'branch_response_policy' => 'any_member',
                    'popup_enabled' => $_POST['popup_enabled'] ?? 0,
                    'audience' => is_array($_POST['audience'] ?? null) ? $_POST['audience'] : [],
                    'observers' => is_array($_POST['observers'] ?? null) ? $_POST['observers'] : [],
                ]);
                json_response(['success' => true, 'task_id' => $taskId, 'message' => 'تسک با موفقیت ثبت شد.']);
            }

            $workflow = new TaskWorkflowService($this->db);
            $taskId = filter_var($_POST['task_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$taskId || $taskId <= 0) {
                throw new InvalidArgumentException('شناسه تسک معتبر نیست.');
            }

            if ($operation === 'update_execution_status') {
                $recipientId = filter_var($_POST['recipient_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$recipientId || $recipientId <= 0) {
                    throw new InvalidArgumentException('شناسه مخاطب معتبر نیست.');
                }
                $workflow->updateExecutionStatus(
                    (int)$taskId,
                    (int)$recipientId,
                    (string)($_POST['execution_status'] ?? '')
                );
                json_response(['success' => true, 'message' => 'وضعیت اجرای مخاطب به‌روزرسانی شد.']);
            }

            if ($operation === 'mark_recipient_read') {
                $recipientId = filter_var($_POST['recipient_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$recipientId || $recipientId <= 0) throw new InvalidArgumentException('شناسه مخاطب معتبر نیست.');
                $workflow->markRecipientRead((int)$taskId, (int)$recipientId);
                json_response(['success' => true, 'message' => 'وضعیت مشاهده ثبت شد.']);
            }

            if ($operation === 'submit_response') {
                $hasFiles = isset($_FILES['attachments']) && (
                    (is_array($_FILES['attachments']['name'] ?? null) && count(array_filter($_FILES['attachments']['name'])) > 0) ||
                    (!is_array($_FILES['attachments']['name'] ?? null) && !empty($_FILES['attachments']['name']))
                );
                $recipientId = isset($_POST['recipient_id']) && $_POST['recipient_id'] !== ''
                    ? (int)$_POST['recipient_id']
                    : null;
                $responseId = $workflow->submitResponse(
                    (int)$taskId,
                    (string)($_POST['response_text'] ?? ''),
                    $hasFiles,
                    $recipientId,
                    (string)($_POST['response_kind'] ?? 'report')
                );
                $message = 'پاسخ شما ثبت شد.';
                if ($hasFiles) {
                    require_once BASE_PATH . '/app/services/WorkAttachmentService.php';
                    try {
                        (new WorkAttachmentService($this->db))->uploadMany('task_response', $responseId, $_FILES['attachments']);
                    } catch (Throwable $uploadError) {
                        error_log('[TaskController attachment] ' . $uploadError->getMessage());
                        $message = 'پاسخ ثبت شد، اما بارگذاری یک یا چند فایل ناموفق بود. لطفاً فایل‌ها را جداگانه دوباره بارگذاری کنید.';
                    }
                }
                json_response(['success' => true, 'response_id' => $responseId, 'message' => $message]);
            }

            if ($operation === 'post_thread_message') {
                $recipientId = filter_var($_POST['recipient_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$recipientId || $recipientId <= 0) throw new InvalidArgumentException('مخاطب گفت‌وگو معتبر نیست.');
                $hasFiles = isset($_FILES['attachments']) && (
                    (is_array($_FILES['attachments']['name'] ?? null) && count(array_filter($_FILES['attachments']['name'])) > 0) ||
                    (!is_array($_FILES['attachments']['name'] ?? null) && !empty($_FILES['attachments']['name']))
                );
                $messageId = $workflow->postThreadMessage(
                    (int)$taskId,
                    (int)$recipientId,
                    (string)($_POST['message_text'] ?? ''),
                    (string)($_POST['message_kind'] ?? 'report'),
                    $hasFiles
                );
                $message = 'پیام شما ثبت شد.';
                if ($hasFiles) {
                    require_once BASE_PATH . '/app/services/WorkAttachmentService.php';
                    try {
                        (new WorkAttachmentService($this->db))->uploadMany('task_response', $messageId, $_FILES['attachments']);
                    } catch (Throwable $uploadError) {
                        error_log('[TaskController attachment] ' . $uploadError->getMessage());
                        $message = 'پیام ثبت شد، اما بارگذاری یک یا چند فایل ناموفق بود. فایل‌ها را از داخل پیام دوباره بارگذاری کنید.';
                    }
                }
                json_response(['success' => true, 'message_id' => $messageId, 'message' => $message]);
            }

            if ($operation === 'add_response_comment') {
                $responseId = filter_var($_POST['response_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$responseId || $responseId <= 0) throw new InvalidArgumentException('شناسه پاسخ معتبر نیست.');
                $workflow->addResponseComment((int)$taskId, (int)$responseId, (string)($_POST['comment_text'] ?? ''));
                json_response(['success' => true, 'message' => 'توضیح شما ثبت شد.']);
            }

            if ($operation === 'create_response_event') {
                abort_if_cannot('create_events');
                $responseId = filter_var($_POST['response_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$responseId || $responseId <= 0) throw new InvalidArgumentException('شناسه پاسخ معتبر نیست.');
                $workflow->assertCanCreateEventForResponse((int)$taskId, (int)$responseId);
                require_once BASE_PATH . '/app/services/EventService.php';
                $eventService = new EventService($this->db);
                $eventId = $eventService->createEvent([
                    'title' => $_POST['event_title'] ?? '',
                    'event_type' => 'فعالیت مرتبط با پاسخ تسک',
                    'occurred_at' => $_POST['occurred_at'] ?? '',
                    'description' => $_POST['event_description'] ?? '',
                    'location_text' => $_POST['location_text'] ?? '',
                    'region_id' => $_POST['region_id'] ?? null,
                    'branch_id' => $_POST['branch_id'] ?? null,
                    'contract_id' => $_POST['contract_id'] ?? null,
                    'participant_user_ids' => array_values(array_unique(array_merge(
                        is_array($_POST['participant_user_ids'] ?? null) ? $_POST['participant_user_ids'] : [],
                        [(int)($_SESSION['user_id'] ?? 0)]
                    ))),
                    'task_ids' => [(int)$taskId],
                ]);
                $workflow->linkEventToResponse((int)$taskId, (int)$responseId, $eventId);
                $message = 'ایونت ثبت و به پاسخ متصل شد.';
                $hasEventFiles = isset($_FILES['attachments']) && (
                    (is_array($_FILES['attachments']['name'] ?? null) && count(array_filter($_FILES['attachments']['name'])) > 0) ||
                    (!is_array($_FILES['attachments']['name'] ?? null) && !empty($_FILES['attachments']['name']))
                );
                if ($hasEventFiles) {
                    require_once BASE_PATH . '/app/services/WorkAttachmentService.php';
                    try {
                        (new WorkAttachmentService($this->db))->uploadMany('event', $eventId, $_FILES['attachments']);
                    } catch (Throwable $uploadError) {
                        error_log('[TaskController event attachment] ' . $uploadError->getMessage());
                        $message = 'ایونت ثبت شد، اما بارگذاری فایل ناموفق بود. فایل را از صفحه جزئیات ایونت دوباره بارگذاری کنید.';
                    }
                }
                json_response(['success' => true, 'event_id' => $eventId, 'message' => $message]);
            }

            if ($operation === 'update_task') {
                (new TaskEditService($this->db))->updateTask((int)$taskId, [
                    'title' => $_POST['title'] ?? '',
                    'description' => $_POST['description'] ?? '',
                    'priority' => $_POST['priority'] ?? 'normal',
                    'due_at' => $_POST['due_at'] ?? null,
                    'hierarchy_visibility' => array_key_exists('hierarchy_visibility', $_POST) ? $_POST['hierarchy_visibility'] : null,
                    'branch_response_policy' => 'any_member',
                    'popup_enabled' => $_POST['popup_enabled'] ?? 0,
                    'audience' => is_array($_POST['audience'] ?? null) ? $_POST['audience'] : [],
                    'observers' => isset($_POST['observers_present'])
                        ? (is_array($_POST['observers'] ?? null) ? $_POST['observers'] : [])
                        : null,
                ]);
                json_response(['success' => true, 'message' => 'تسک و مخاطبان آن به‌روزرسانی شدند.']);
            }

            if ($operation === 'create_follow_up') {
                $followupTaskId = $workflow->createFollowUpTask(
                    (int)$taskId,
                    is_array($_POST['snapshot_item_ids'] ?? null) ? $_POST['snapshot_item_ids'] : [],
                    [
                        'title' => $_POST['title'] ?? '',
                        'description' => $_POST['description'] ?? '',
                        'priority' => $_POST['priority'] ?? 'important',
                        'due_at' => $_POST['due_at'] ?? null,
                        'purpose' => $_POST['purpose'] ?? 'followup',
                        'original_title' => $_POST['original_title'] ?? '',
                    ]
                );
                json_response([
                    'success' => true,
                    'task_id' => $followupTaskId,
                    'message' => (($_POST['purpose'] ?? '') === 'next_stage') ? 'تسک مرحله بعد ثبت شد.' : 'تسک پیگیری ثبت شد.',
                ]);
            }

            if ($operation === 'close_task') {
                $workflow->closeTask((int)$taskId, (string)($_POST['reason'] ?? ''));
                json_response(['success' => true, 'message' => 'تسک بسته شد.']);
            }

            if ($operation === 'reopen_task') {
                $workflow->reopenTask((int)$taskId, (string)($_POST['reason'] ?? ''));
                json_response(['success' => true, 'message' => 'تسک بازگشایی شد؛ snapshot قبلی بدون تغییر باقی ماند.']);
            }

            if ($operation === 'delete_task') {
                $workflow->softDeleteTask((int)$taskId, (string)($_POST['reason'] ?? ''));
                json_response(['success' => true, 'message' => 'تسک حذف نرم شد.']);
            }

            json_response(['success' => false, 'message' => 'عملیات درخواستی معتبر نیست.'], 400);
        } catch (InvalidArgumentException $e) {
            json_response(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log('[TaskController] ' . $e->getMessage());
            json_response(['success' => false, 'message' => 'دسترسی به این عملیات ممکن نیست یا اطلاعات درخواستی معتبر نیست.'], 403);
        }
    }
}
