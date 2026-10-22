<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';

class LogService
{
    protected static function write(
        string $action,
        string $section,
        int $sectionId,
        string $description,
        $oldData = null,
        $newData = null,
        string $status = 'success',
        ?int $userId = null
    ) {

        addLog(
            $userId ?? ($_SESSION['user_id'] ?? null),
            $action,
            $description,
            $oldData,
            $newData,
            $status,
            $section,
            $sectionId
        );
    }

    /*-------------------------
    | CRUD
    --------------------------*/

    public static function create(
        string $section,
        int $id,
        string $description,
        $newData = null,
        string $status = 'success'
    ) {
        self::write(
            'create',
            $section,
            $id,
            $description,
            null,
            $newData,
            $status
        );
    }

    public static function update(
        string $section,
        int $id,
        string $description,
        $oldData = null,
        $newData = null,
        string $status = 'success'
    ) {
        self::write(
            'update',
            $section,
            $id,
            $description,
            $oldData,
            $newData,
            $status
        );
    }

    public static function delete(
        string $section,
        int $id,
        string $description,
        $oldData = null,
        string $status = 'success'
    ) {
        self::write(
            'delete',
            $section,
            $id,
            $description,
            $oldData,
            null,
            $status
        );
    }

    public static function restore(
        string $section,
        int $id,
        string $description,
        $oldData = null,
        $newData = null,
        string $status = 'success'
    ) {
        self::write(
            'restore',
            $section,
            $id,
            $description,
            $oldData,
            $newData,
            $status
        );
    }

    /*-------------------------
    | Status
    --------------------------*/

    public static function statusChanged(
        string $section,
        int $id,
        string $description,
        $oldStatus,
        $newStatus,
        string $status = 'success'
    ) {

        self::write(
            'status_change',
            $section,
            $id,
            $description,
            ['status' => $oldStatus],
            ['status' => $newStatus],
            $status
        );
    }

    /*-------------------------
    | Auth
    --------------------------*/

    public static function login(
        ?int $userId,
        string $description = 'ورود به سیستم',
        string $status = 'success'
    ) {
        self::write(
            'login',
            'users',
            $userId ?? 0,   // section_id
            $description,
            null,
            null,
            $status,
            $userId         // user_id
        );
    }
    public static function logout(
        int $userId,
        string $description = 'خروج از سیستم',
        string $status = 'success'
    ) {
        if ($userId <= 0) {
            return;
        }

        self::write(
            'logout',
            'users',
            $userId,
            $description,
            null,
            null,
            $status
        );
    }
    /*-------------------------
    | SMS
    --------------------------*/
    public static function sms(
        int $messageId,
        string $description,
        $data = null,
        string $status = 'success'
    ) {
        self::write(
            'sms',
            'sms',
            $messageId,
            $description,
            null,
            $data,
            $status
        );
    }
    /*-------------------------
    | Exception
    --------------------------*/

    public static function exception(
        string $action,
        string $section,
        int $id,
        Throwable $e,
        array $context = []
    ) {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                'Log section ID must be greater than zero.'
            );
        }

        self::write(
            $action,
            $section,
            $id,
            $e->getMessage(),
            null,
            array_merge($context, [
                'exception_file' => $e->getFile(),
                'exception_line' => $e->getLine(),
                'exception_trace' => $e->getTraceAsString()
            ]),
            'error'
        );
    }

    public static function export(
        string $section,
        string $description,
        $data = null,
        string $status = 'success'
    ) {
        self::write(
            'export',
            $section,
            0,
            $description,
            null,
            $data,
            $status
        );
    }
    public static function event(
        string $action,
        string $section,
        int $id,
        string $description,
        $data = null,
        string $status = 'success',
        ?int $userId = null
    ) {
        if ($id <= 0) {
            throw new InvalidArgumentException(
                'Log section ID must be greater than zero.'
            );
        }

        self::write(
            $action,
            $section,
            $id,
            $description,
            null,
            $data,
            $status,
            $userId
        );
    }
}
