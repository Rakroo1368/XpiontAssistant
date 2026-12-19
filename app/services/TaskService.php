<?php

declare(strict_types=1);

require_once __DIR__ . '/TaskAudienceService.php';
require_once __DIR__ . '/TaskObserverService.php';

/**
 * Transactional task creation and recipient fan-out.
 *
 * This service writes only to the task tables introduced by
 * 2026_11_26_task_event_core.sql. It does not run or modify migrations.
 */
final class TaskService
{
    private mysqli $db;
    private int $actorId;
    private TaskScopeService $scope;
    private TaskAudienceService $audiences;
    private TaskObserverService $observers;

    public function __construct(mysqli $db, ?int $actorId = null)
    {
        $this->db = $db;
        $this->scope = new TaskScopeService($db, $actorId);
        $this->actorId = $this->scope->actorId();
        $this->audiences = new TaskAudienceService($db, $this->actorId);
        $this->observers = new TaskObserverService($db, $this->actorId);
    }

    /**
     * Create one task and its recipient rows as a single transaction.
     *
     * Expected input:
     * task_kind, delivery_type, title, description, priority, due_at,
     * hierarchy_visibility, branch_response_policy, audience[]
     */
    public function createTask(array $input): int
    {
        $actor = $this->scope->userRow($this->actorId);
        if (!$actor) {
            throw new RuntimeException('حساب کاربری فعال برای ثبت تسک پیدا نشد.');
        }

        $taskKind = trim((string)($input['task_kind'] ?? 'organizational'));
        $deliveryType = trim((string)($input['delivery_type'] ?? 'report'));
        // یادآوری‌ها پاسخ‌گویی ندارند؛ همیشه «صرفاً اطلاع‌رسانی» ثبت می‌شوند.
        if ($taskKind !== 'organizational') {
            $deliveryType = 'notice';
        }
        // ثبت تسک سازمانی فقط با مجوز ایجاد تسک سازمانی (بخش Permissions) ممکن است.
        if ($taskKind === 'organizational' && function_exists('can') && !can('create_organizational_tasks')) {
            throw new InvalidArgumentException('شما مجوز ایجاد تسک سازمانی را ندارید.');
        }
        $title = trim((string)($input['title'] ?? ''));
        $description = trim((string)($input['description'] ?? ''));
        $priority = trim((string)($input['priority'] ?? 'normal'));
        $dueAt = $this->normalizeDateTime($input['due_at'] ?? null);
        $hierarchyVisibility = !empty($input['hierarchy_visibility']) ? 1 : 0;
        $branchPolicy = trim((string)($input['branch_response_policy'] ?? 'any_member'));

        if ($title === '' || mb_strlen($title, 'UTF-8') > 200) {
            throw new InvalidArgumentException('عنوان تسک الزامی است و حداکثر باید ۲۰۰ کاراکتر باشد.');
        }
        if (!in_array($taskKind, ['organizational', 'personal_reminder', 'branch_reminder'], true)) {
            throw new InvalidArgumentException('نوع تسک معتبر نیست.');
        }
        if (!in_array($deliveryType, ['notice', 'report'], true)) {
            throw new InvalidArgumentException('نوع ابلاغ تسک معتبر نیست.');
        }
        if (!in_array($priority, ['normal', 'important', 'urgent'], true)) {
            throw new InvalidArgumentException('اولویت تسک معتبر نیست.');
        }
        if ($branchPolicy !== 'any_member') {
            throw new InvalidArgumentException('سیاست پاسخ‌دهی شعبه معتبر نیست.');
        }
        if ($taskKind !== 'organizational' && $hierarchyVisibility) {
            throw new InvalidArgumentException('نمایش سلسله‌مراتبی فقط برای تسک‌های سازمانی قابل استفاده است.');
        }

        // در یادآوری‌ها، فیلد «مهلت» همان زمان یادآوری است: پاپ‌آپ و اعلان دقیقاً در همین زمان نمایش داده می‌شود.
        $isReminder = $taskKind !== 'organizational';
        if ($isReminder) {
            if ($dueAt === null) {
                throw new InvalidArgumentException('زمان یادآوری الزامی است.');
            }
            if (new DateTimeImmutable($dueAt) <= new DateTimeImmutable('now')) {
                throw new InvalidArgumentException('زمان یادآوری باید در آینده باشد.');
            }
        }

        $audience = $this->audiences->validateAudience(
            $taskKind,
            is_array($input['audience'] ?? null) ? $input['audience'] : [],
            $deliveryType
        );
        $individualIds = array_values(array_unique(array_map('intval', $audience['individual_user_ids'] ?? [])));
        $branchIds = array_values(array_unique(array_map('intval', $audience['branch_ids'] ?? [])));

        if (!$individualIds && !$branchIds) {
            throw new InvalidArgumentException('برای تسک حداقل یک مخاطب معتبر لازم است.');
        }
        if ($branchIds && $taskKind !== 'organizational') {
            throw new InvalidArgumentException('یادآوری‌ها باید به افراد اختصاص داده شوند، نه به‌صورت گیرنده مشترک شعبه.');
        }

        $creatorUnitId = (int)($actor['unit_id'] ?? 0);
        $creatorUnitId = $creatorUnitId > 0 ? $creatorUnitId : null;
        $recipientStatus = $deliveryType === 'notice' ? 'not_required' : 'pending';

        $this->db->begin_transaction();
        try {
            $this->execute(
                "INSERT INTO tasks
                    (creator_user_id, creator_unit_id, target_unit_id, task_kind, delivery_type,
                     title, description, priority, due_at, hierarchy_visibility,
                     popup_enabled, branch_response_policy, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')",
                'iiissssssiis',
                [
                    $this->actorId,
                    $creatorUnitId,
                    $taskKind === 'organizational' ? (int)($audience['target_unit_id'] ?? $creatorUnitId) : $creatorUnitId,
                    $taskKind,
                    $deliveryType,
                    $title,
                    $description !== '' ? $description : null,
                    $priority,
                    $dueAt,
                    $hierarchyVisibility,
                    ($taskKind === 'personal_reminder' || !empty($input['popup_enabled'])) ? 1 : 0,
                    $branchIds ? $branchPolicy : 'any_member',
                ]
            );
            $taskId = (int)$this->db->insert_id;
            if ($taskId <= 0) {
                throw new RuntimeException('شناسه تسک پس از ثبت دریافت نشد.');
            }

            $notificationUsers = [];
            foreach ($individualIds as $userId) {
                $recipient = $this->scope->userRow($userId);
                if (!$recipient) {
                    throw new RuntimeException('یکی از مخاطبان در زمان ثبت دیگر فعال نیست؛ فهرست مخاطبان را دوباره بررسی کنید.');
                }

                $branchIdsForRecipient = $this->scope->branchIdsForUser($userId);
                $branchNames = [];
                if ($branchIdsForRecipient) {
                    $placeholders = implode(',', array_fill(0, count($branchIdsForRecipient), '?'));
                    $branchRows = $this->fetchAll(
                        "SELECT branch_name FROM branches
                         WHERE is_active = 1 AND id IN ({$placeholders})
                         ORDER BY branch_name",
                        $branchIdsForRecipient
                    );
                    $branchNames = array_column($branchRows, 'branch_name');
                }

                $this->execute(
                    "INSERT INTO task_recipients
                        (task_id, recipient_type, recipient_user_id,
                         recipient_name_snapshot, recipient_role_snapshot,
                         recipient_branch_snapshot, response_status, execution_status)
                     VALUES (?, 'individual', ?, ?, ?, ?, ?, 'new')",
                    'iissss',
                    [
                        $taskId,
                        $userId,
                        mb_substr((string)$recipient['full_name'], 0, 150, 'UTF-8'),
                        mb_substr((string)($recipient['role_name'] ?? ''), 0, 100, 'UTF-8'),
                        mb_substr(implode('، ', $branchNames), 0, 100, 'UTF-8'),
                        $recipientStatus,
                    ]
                );
                $notificationUsers[$userId] = true;
            }

            foreach ($branchIds as $branchId) {
                $branch = $this->fetchOne(
                    "SELECT id, branch_name FROM branches WHERE id = ? AND is_active = 1 LIMIT 1",
                    [$branchId]
                );
                if (!$branch) {
                    throw new RuntimeException('یکی از شعب انتخاب‌شده دیگر فعال نیست؛ فهرست مخاطبان را دوباره بررسی کنید.');
                }

                $this->execute(
                    "INSERT INTO task_recipients
                        (task_id, recipient_type, recipient_branch_id,
                         recipient_name_snapshot, recipient_branch_snapshot,
                         response_status, execution_status)
                     VALUES (?, 'branch', ?, ?, ?, ?, 'new')",
                    'iisss',
                    [
                        $taskId,
                        $branchId,
                        (string)$branch['branch_name'],
                        (string)$branch['branch_name'],
                        $recipientStatus,
                    ]
                );

                // A branch is one shared response target, but all active users
                // assigned to that branch receive the notification.
                $branchRecipientId = (int)$this->db->insert_id;
                foreach (array_values(array_unique(array_map('intval', $audience['branch_role_ids'] ?? []))) as $branchRoleId) {
                    if ($branchRoleId > 0) {
                        $this->execute(
                            "INSERT IGNORE INTO task_recipient_roles (task_recipient_id, role_id) VALUES (?, ?)",
                            'ii',
                            [$branchRecipientId, $branchRoleId]
                        );
                    }
                }
                foreach ($this->scope->branchRecipientMemberIds($branchRecipientId) as $memberId) {
                    $notificationUsers[$memberId] = true;
                }
            }

            $this->observers->syncForTask(
                $taskId,
                (bool)$hierarchyVisibility,
                is_array($input['observers'] ?? null) ? $input['observers'] : []
            );

            foreach (array_keys($notificationUsers) as $recipientUserId) {
                $this->execute(
                    "INSERT INTO task_notifications
                        (recipient_user_id, task_id, notification_type, title, message, scheduled_at, status)
                     VALUES (?, ?, 'task_assigned', ?, ?, COALESCE(?, NOW()), 'pending')",
                    'iisss',
                    [
                        $recipientUserId,
                        $taskId,
                        $title,
                        $isReminder
                            ? 'زمان یادآوری شما فرا رسیده است.'
                            : ($dueAt ? 'مهلت انجام: ' . $dueAt : 'یک تسک جدید برای شما ثبت شده است.'),
                        $isReminder ? $dueAt : null,
                    ]
                );
            }

            $after = [
                'task_kind' => $taskKind,
                'delivery_type' => $deliveryType,
                'title' => $title,
                'priority' => $priority,
                'due_at' => $dueAt,
                'hierarchy_visibility' => $hierarchyVisibility,
                'individual_recipient_count' => count($individualIds),
                'branch_recipient_count' => count($branchIds),
            ];
            $this->execute(
                "INSERT INTO task_history (task_id, actor_user_id, action, before_data, after_data)
                 VALUES (?, ?, 'created', NULL, ?)",
                'iis',
                [
                    $taskId,
                    $this->actorId,
                    json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]
            );

            $this->db->commit();
            return $taskId;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    private function normalizeDateTime($value): ?string
    {
        if ($value === null || trim((string)$value) === '') {
            return null;
        }

        $raw = trim((string)$value);
        $raw = str_replace('T', ' ', $raw);
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $raw)) {
            $raw .= ':00';
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $raw);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) ||
            $date->format('Y-m-d H:i:s') !== $raw) {
            throw new InvalidArgumentException('تاریخ و ساعت مهلت تسک معتبر نیست.');
        }

        return $raw;
    }

    private function execute(string $sql, string $types, array $params): void
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('آماده‌سازی دستور دیتابیس ناموفق بود: ' . $this->db->error);
        }

        if ($params) {
            $refs = [];
            foreach ($params as $key => $value) {
                $refs[$key] = &$params[$key];
            }
            if (!$stmt->bind_param($types, ...$refs)) {
                $error = $stmt->error;
                $stmt->close();
                throw new RuntimeException('اتصال پارامترهای دیتابیس ناموفق بود: ' . $error);
            }
        }

        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException('اجرای دستور دیتابیس ناموفق بود: ' . $error);
        }
        $stmt->close();
    }

    private function fetchOne(string $sql, array $params): ?array
    {
        $rows = $this->fetchAll($sql, $params);
        return $rows[0] ?? null;
    }

    private function fetchAll(string $sql, array $params): array
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('آماده‌سازی پرس‌وجوی دیتابیس ناموفق بود: ' . $this->db->error);
        }

        if ($params) {
            $types = str_repeat('i', count($params));
            $refs = [];
            foreach ($params as $key => $value) {
                $refs[$key] = &$params[$key];
            }
            $stmt->bind_param($types, ...$refs);
        }

        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException('اجرای پرس‌وجوی دیتابیس ناموفق بود: ' . $error);
        }

        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }
}
