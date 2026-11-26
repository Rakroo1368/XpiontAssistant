<?php

require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/services/TaskService.php';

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
                WHERE tr.task_id = t.id
                  AND tr.recipient_type = 'individual'
                  AND tr.recipient_user_id = ?
            )",
        ];
        $params = [$userId, $userId];

        if ($branchIds) {
            $placeholders = implode(',', array_fill(0, count($branchIds), '?'));
            $conditions[] = "EXISTS (
                SELECT 1 FROM task_recipients tr
                WHERE tr.task_id = t.id
                  AND tr.recipient_type = 'branch'
                  AND tr.recipient_branch_id IN ({$placeholders})
            )";
            $params = array_merge($params, $branchIds);
        }

        $tasks = fetch_all(
            "SELECT t.id, t.task_kind, t.delivery_type, t.title, t.priority,
                    t.due_at, t.status, t.created_at, t.creator_user_id,
                    creator.full_name AS creator_name,
                    (SELECT COUNT(*) FROM task_recipients trc WHERE trc.task_id=t.id) AS recipient_count
             FROM tasks t
             INNER JOIN users creator ON creator.id=t.creator_user_id
             WHERE t.deleted_at IS NULL
               AND (" . implode(' OR ', $conditions) . ")
             ORDER BY
               CASE WHEN t.status IN ('active','awaiting_review') THEN 0 ELSE 1 END,
               COALESCE(t.due_at, t.created_at) ASC,
               t.id DESC
             LIMIT 200",
            $params
        ) ?: [];

        $canCreate = can('create_tasks');
        $csrf = csrf_token();
        $NAV = 'مدیریت تسک‌ها';
        include BASE_PATH . '/app/views/tasks/index.php';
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

            if ($operation === 'eligible_users') {
                abort_if_cannot('create_tasks');
                $service = new TaskAudienceService($this->db);
                $taskKind = (string)($_POST['task_kind'] ?? 'organizational');
                $filters = [
                    'role_ids' => $_POST['role_ids'] ?? [],
                    'branch_ids' => $_POST['branch_ids'] ?? [],
                    'search' => (string)($_POST['search'] ?? ''),
                ];
                json_response(['success' => true, 'users' => $service->eligibleUsers($taskKind, $filters)]);
            }

            if ($operation === 'eligible_roles') {
                abort_if_cannot('create_tasks');
                $service = new TaskAudienceService($this->db);
                json_response([
                    'success' => true,
                    'roles' => $service->eligibleRoles((string)($_POST['task_kind'] ?? 'organizational')),
                ]);
            }

            if ($operation === 'eligible_branches') {
                abort_if_cannot('create_tasks');
                $service = new TaskAudienceService($this->db);
                json_response(['success' => true, 'branches' => $service->eligibleBranches()]);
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
                    'hierarchy_visibility' => $_POST['hierarchy_visibility'] ?? 0,
                    'branch_response_policy' => $_POST['branch_response_policy'] ?? 'any_member',
                    'audience' => is_array($_POST['audience'] ?? null) ? $_POST['audience'] : [],
                ]);
                json_response(['success' => true, 'task_id' => $taskId, 'message' => 'تسک با موفقیت ثبت شد.']);
            }

            json_response(['success' => false, 'message' => 'عملیات درخواستی معتبر نیست.'], 400);
        } catch (InvalidArgumentException $e) {
            json_response(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log('[TaskController] ' . $e->getMessage());
            json_response(['success' => false, 'message' => 'در انجام عملیات خطایی رخ داد. گزارش خطا ثبت شد.'], 500);
        }
    }
}
