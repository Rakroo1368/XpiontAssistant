<?php

declare(strict_types=1);

final class TaskUnitPermissionService
{
    private mysqli $db;
    private int $actorId;

    public function __construct(mysqli $db, ?int $actorId = null)
    {
        $this->db = $db;
        $this->actorId = $actorId ?? (int)($_SESSION['user_id'] ?? 0);
        if ($this->actorId <= 0) throw new RuntimeException('کاربر واردشده معتبر نیست.');
    }

    public function units(): array
    {
        return $this->fetchAll(
            "SELECT id, name FROM units
             WHERE is_active = 1 AND deleted_at IS NULL
             ORDER BY name",
            []
        );
    }

    public function grants(): array
    {
        return $this->fetchAll(
            "SELECT p.id, p.source_unit_id, p.target_unit_id, p.is_active,
                    p.created_at, p.updated_at,
                    source_unit.name AS source_unit_name,
                    target_unit.name AS target_unit_name,
                    grantor.full_name AS grantor_name
             FROM task_unit_permissions p
             INNER JOIN units source_unit ON source_unit.id = p.source_unit_id
             INNER JOIN units target_unit ON target_unit.id = p.target_unit_id
             INNER JOIN users grantor ON grantor.id = p.granted_by
             ORDER BY source_unit.name, target_unit.name",
            []
        );
    }

    public function grant(int $sourceUnitId, int $targetUnitId): void
    {
        if ($sourceUnitId <= 0 || $targetUnitId <= 0 || $sourceUnitId === $targetUnitId) {
            throw new InvalidArgumentException('واحد مبدأ و مقصد باید معتبر و متفاوت باشند.');
        }

        $this->db->begin_transaction();
        try {
            $source = $this->fetchOne(
                "SELECT id FROM units WHERE id = ? AND is_active = 1 AND deleted_at IS NULL",
                [$sourceUnitId]
            );
            $target = $this->fetchOne(
                "SELECT id FROM units WHERE id = ? AND is_active = 1 AND deleted_at IS NULL",
                [$targetUnitId]
            );
            if (!$source || !$target) throw new InvalidArgumentException('یکی از واحدهای انتخاب‌شده فعال نیست.');

            $existing = $this->fetchOne(
                "SELECT * FROM task_unit_permissions
                 WHERE source_unit_id = ? AND target_unit_id = ? FOR UPDATE",
                [$sourceUnitId, $targetUnitId]
            );
            if ($existing && (int)$existing['is_active'] === 1) {
                $this->db->commit();
                return;
            }

            if ($existing) {
                $this->execute(
                    "UPDATE task_unit_permissions
                     SET is_active = 1, granted_by = ?, updated_at = NOW()
                     WHERE id = ?",
                    'ii',
                    [$this->actorId, (int)$existing['id']]
                );
                $permissionId = (int)$existing['id'];
                $action = 'reactivated';
                $before = ['is_active' => 0, 'granted_by' => (int)$existing['granted_by']];
            } else {
                $this->execute(
                    "INSERT INTO task_unit_permissions
                        (source_unit_id, target_unit_id, granted_by, is_active)
                     VALUES (?, ?, ?, 1)",
                    'iii',
                    [$sourceUnitId, $targetUnitId, $this->actorId]
                );
                $permissionId = (int)$this->db->insert_id;
                $action = 'granted';
                $before = null;
            }

            $this->writeHistory($permissionId, $action, $before, [
                'source_unit_id' => $sourceUnitId,
                'target_unit_id' => $targetUnitId,
                'is_active' => 1,
                'granted_by' => $this->actorId,
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function revoke(int $permissionId): void
    {
        if ($permissionId <= 0) throw new InvalidArgumentException('شناسه مجوز معتبر نیست.');
        $this->db->begin_transaction();
        try {
            $permission = $this->fetchOne(
                "SELECT * FROM task_unit_permissions WHERE id = ? FOR UPDATE",
                [$permissionId]
            );
            if (!$permission) throw new RuntimeException('مجوز بین‌واحدی پیدا نشد.');
            if ((int)$permission['is_active'] === 0) {
                $this->db->commit();
                return;
            }

            $this->execute(
                "UPDATE task_unit_permissions SET is_active = 0, updated_at = NOW() WHERE id = ?",
                'i',
                [$permissionId]
            );
            $this->writeHistory($permissionId, 'revoked', [
                'is_active' => 1,
                'granted_by' => (int)$permission['granted_by'],
            ], [
                'is_active' => 0,
                'revoked_by' => $this->actorId,
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    private function writeHistory(int $permissionId, string $action, ?array $before, array $after): void
    {
        $this->execute(
            "INSERT INTO task_unit_permission_history
                (task_unit_permission_id, actor_user_id, action, before_data, after_data)
             VALUES (?, ?, ?, ?, ?)",
            'iisss',
            [
                $permissionId,
                $this->actorId,
                $action,
                $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
                json_encode($after, JSON_UNESCAPED_UNICODE),
            ]
        );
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
