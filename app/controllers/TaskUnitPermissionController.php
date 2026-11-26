<?php

require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
require_once BASE_PATH . '/app/services/TaskUnitPermissionService.php';

final class TaskUnitPermissionController
{
    private mysqli $db;

    public function __construct(mysqli $mysqli)
    {
        $this->db = $mysqli;
    }

    public function index(): void
    {
        require_login();
        abort_if_cannot('manage_task_unit_permissions');

        $service = new TaskUnitPermissionService($this->db);
        $units = $service->units();
        $grants = $service->grants();
        $csrf = csrf_token();
        $user_info = current_user();
        $NAV = 'مجوزهای ارجاع بین واحدی تسک';
        include BASE_PATH . '/app/views/tasks/unit-permissions.php';
    }

    public function ajaxHandler(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        try {
            require_login();
            abort_if_cannot('manage_task_unit_permissions');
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

            $service = new TaskUnitPermissionService($this->db);
            $operation = (string)($_POST['operation'] ?? '');
            if ($operation === 'grant') {
                $source = filter_var($_POST['source_unit_id'] ?? null, FILTER_VALIDATE_INT);
                $target = filter_var($_POST['target_unit_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$source || !$target) throw new InvalidArgumentException('واحد مبدأ و مقصد را انتخاب کنید.');
                $service->grant((int)$source, (int)$target);
                json_response(['success' => true, 'message' => 'مجوز ارجاع یک‌طرفه ثبت شد.']);
            }
            if ($operation === 'revoke') {
                $id = filter_var($_POST['permission_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$id || $id <= 0) throw new InvalidArgumentException('شناسه مجوز معتبر نیست.');
                $service->revoke((int)$id);
                json_response(['success' => true, 'message' => 'مجوز ارجاع غیرفعال شد.']);
            }
            json_response(['success' => false, 'message' => 'عملیات معتبر نیست.'], 400);
        } catch (InvalidArgumentException $e) {
            json_response(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log('[TaskUnitPermissionController] ' . $e->getMessage());
            json_response(['success' => false, 'message' => 'در انجام عملیات خطایی رخ داد. گزارش خطا ثبت شد.'], 500);
        }
    }
}
