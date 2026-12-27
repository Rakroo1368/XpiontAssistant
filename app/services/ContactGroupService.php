<?php

require_once __DIR__ . '/../sms/bulk/BulkSmsPhoneNormalizer.php';

/**
 * گروه‌ها و اعضای آن‌ها روی هسته واحد مخاطبین.
 *
 * $scope همان خروجی ContactBankController::contactBankScope است
 * (full_region_ids, branch_region_ids, branch_city_ids).
 * کنترل مجوز (manage_contact_bank و ...) بر عهده کنترلر است.
 */
final class ContactGroupService
{
    private const GENDERS = ['آقا', 'خانم', 'نامشخص'];
    private const AGES = ['جوان', 'میانسال', 'کهنسال', 'نامشخص'];

    public function __construct(private mysqli $db)
    {
    }

    /** همان محدوده ContactBankController::contactBankScope برای یک کاربر. */
    public function scopeForUser(int $userId): array
    {
        $full = array_column($this->rows(
            'SELECT r.id FROM user_regions u JOIN regions r ON r.id = u.region_id AND r.is_active = 1
             WHERE u.user_id = ?',
            [$userId]
        ), 'id');
        $branches = $this->rows(
            'SELECT DISTINCT b.region_id, b.city_id
             FROM branches b JOIN regions r ON r.id = b.region_id AND r.is_active = 1
             WHERE b.is_active = 1
               AND (b.id = (SELECT user_branch_id FROM users WHERE id = ?)
                    OR b.id IN (SELECT branch_id FROM user_branches WHERE user_id = ?))',
            [$userId, $userId]
        );

        return [
            'full_region_ids' => array_map('intval', $full),
            'branch_region_ids' => array_values(array_unique(array_map('intval', array_column($branches, 'region_id')))),
            'branch_city_ids' => array_values(array_unique(array_filter(array_map('intval', array_column($branches, 'city_id'))))),
        ];
    }

    /** فهرست گروه‌های مجاز همراه تعداد محاسباتی اعضای فعال. */
    public function listGroups(array $scope, bool $activeOnly = true): array
    {
        [$where, $params] = $this->scopeWhere($scope, 'g');
        $active = $activeOnly ? ' AND g.is_active = 1' : '';

        return $this->rows(
            "SELECT g.id, g.group_name, g.region_id, g.city_id, g.contract_id, g.description,
                    g.is_active,
                    (SELECT COUNT(*) FROM contact_group_members m
                      WHERE m.group_id = g.id AND m.removed_at IS NULL) AS member_count
             FROM contact_groups g
             WHERE g.system_key IS NULL AND {$where}{$active}
             ORDER BY g.group_name",
            $params
        );
    }

    /** ایجاد یا ویرایش گروه عادی. گروه سیستمی باشگاه قابل ویرایش نیست. */
    public function saveGroup(array $scope, array $data, int $userId, ?int $groupId = null): int
    {
        $name = trim((string) ($data['group_name'] ?? ''));
        $regionId = (int) ($data['region_id'] ?? 0);
        $cityId = (int) ($data['city_id'] ?? 0) ?: null;
        $contractId = (int) ($data['contract_id'] ?? 0) ?: null;
        $description = trim((string) ($data['description'] ?? '')) ?: null;

        if ($name === '' || mb_strlen($name) > 190) {
            throw new InvalidArgumentException('نام گروه الزامی و حداکثر ۱۹۰ نویسه است.');
        }
        if ($regionId <= 0 || !$this->placeAllowed($scope, $regionId, $cityId)) {
            throw new InvalidArgumentException('استان یا شهر انتخاب‌شده در محدوده دسترسی شما نیست.');
        }
        if ($cityId !== null && !$this->rows('SELECT 1 FROM cities WHERE id = ? AND region_id = ?', [$cityId, $regionId])) {
            throw new InvalidArgumentException('شهر متعلق به استان انتخاب‌شده نیست.');
        }

        if ($groupId === null) {
            $this->run(
                'INSERT INTO contact_groups (group_name, region_id, city_id, contract_id, description, created_by)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$name, $regionId, $cityId, $contractId, $description, $userId]
            );

            return (int) $this->db->insert_id;
        }

        $this->assertGroup($scope, $groupId);
        $this->run(
            'UPDATE contact_groups
             SET group_name = ?, region_id = ?, city_id = ?, contract_id = ?, description = ?
             WHERE id = ?',
            [$name, $regionId, $cityId, $contractId, $description, $groupId]
        );

        return $groupId;
    }

    public function setActive(array $scope, int $groupId, bool $active): void
    {
        $this->assertGroup($scope, $groupId);
        $this->run('UPDATE contact_groups SET is_active = ? WHERE id = ?', [(int) $active, $groupId]);
    }

    public function removeMember(array $scope, int $groupId, int $contactId, int $userId): void
    {
        // assertGroup گروه باشگاه را رد می‌کند؛ عضویت باشگاه حذف‌شدنی نیست.
        $this->assertGroup($scope, $groupId);
        $this->run(
            'UPDATE contact_group_members SET removed_at = NOW(), removed_by = ?
             WHERE group_id = ? AND contact_id = ? AND removed_at IS NULL',
            [$userId, $groupId, $contactId]
        );
    }

    /**
     * ورود ردیف‌های اکسل به یک گروه.
     * هر ردیف: phone, full_name, gender, age_group, description.
     * داده موجود مخاطب بازنویسی نمی‌شود؛ فقط فیلدهای خالی تکمیل می‌شوند.
     * با $dryRun=true فقط نتیجه پیش‌نمایش برمی‌گردد و چیزی ذخیره نمی‌شود.
     */
    public function import(array $scope, int $groupId, array $rows, string $fileName, int $userId, bool $dryRun = false): array
    {
        $group = $this->assertGroup($scope, $groupId);
        if (!(int) $group['is_active']) {
            throw new InvalidArgumentException('ورود اطلاعات به گروه غیرفعال ممکن نیست.');
        }

        $summary = ['total' => 0, 'new' => 0, 'matched' => 0, 'duplicate' => 0, 'invalid' => 0, 'batch_id' => null];
        $this->db->begin_transaction();

        try {
            $this->run(
                'INSERT INTO contact_import_batches (group_id, file_name, created_by) VALUES (?, ?, ?)',
                [$groupId, mb_substr($fileName, 0, 255), $userId]
            );
            $batchId = (int) $this->db->insert_id;
            $seen = [];

            foreach (array_values($rows) as $index => $row) {
                $raw = mb_substr(trim((string) ($row['phone'] ?? '')), 0, 50);
                $phone = BulkSmsPhoneNormalizer::normalize($raw);
                $contactId = null;
                $error = null;

                if (!$phone['valid']) {
                    $result = 'invalid';
                    $error = $phone['reason'];
                } elseif (isset($seen[$phone['phone']])) {
                    $result = 'duplicate';
                    $contactId = $seen[$phone['phone']];
                } else {
                    [$contactId, $result] = $this->upsertContact($phone['phone'], $row, $group, $userId);
                    $this->addMember($groupId, $contactId, $userId);
                    $seen[$phone['phone']] = $contactId;
                }

                $summary['total']++;
                $summary[$result]++;
                $this->run(
                    'INSERT INTO contact_import_rows (batch_id, row_no, phone_raw, contact_id, result, error)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [$batchId, $index + 1, $raw, $contactId, $result, $error]
                );
            }

            $this->run(
                'UPDATE contact_import_batches
                 SET total_rows = ?, new_count = ?, matched_count = ?, duplicate_count = ?, invalid_count = ?
                 WHERE id = ?',
                [$summary['total'], $summary['new'], $summary['matched'], $summary['duplicate'], $summary['invalid'], $batchId]
            );

            if ($dryRun) {
                $this->db->rollback();
            } else {
                $this->db->commit();
                $summary['batch_id'] = $batchId;
            }

            return $summary;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /** گروه عادی در محدوده کاربر؛ در غیر این صورت استثنا. */
    public function findGroup(array $scope, int $groupId): array
    {
        return $this->assertGroup($scope, $groupId);
    }

    private function upsertContact(string $phone, array $row, array $group, int $userId): array
    {
        $name = mb_substr(trim((string) ($row['full_name'] ?? '')), 0, 200) ?: null;
        $gender = in_array($row['gender'] ?? '', self::GENDERS, true) ? $row['gender'] : 'نامشخص';
        $age = in_array($row['age_group'] ?? '', self::AGES, true) ? $row['age_group'] : 'نامشخص';
        $description = mb_substr(trim((string) ($row['description'] ?? '')), 0, 500) ?: null;

        $existing = $this->rows('SELECT id FROM contacts WHERE phone_normalized = ? FOR UPDATE', [$phone]);

        if ($existing) {
            $id = (int) $existing[0]['id'];
            $this->run(
                "UPDATE contacts SET
                    full_name = COALESCE(NULLIF(full_name, ''), ?),
                    gender = IF(gender = 'نامشخص', ?, gender),
                    age_group = IF(age_group = 'نامشخص', ?, age_group),
                    description = COALESCE(NULLIF(description, ''), ?)
                 WHERE id = ?",
                [$name, $gender, $age, $description, $id]
            );

            return [$id, 'matched'];
        }

        $this->run(
            'INSERT INTO contacts
                (mobile, phone_normalized, full_name, gender, age_group, description, region_id, city_id, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$phone, $phone, $name, $gender, $age, $description, $group['region_id'], $group['city_id'], $userId]
        );

        return [(int) $this->db->insert_id, 'new'];
    }

    private function addMember(int $groupId, int $contactId, int $userId): void
    {
        $this->run(
            'INSERT INTO contact_group_members (group_id, contact_id, added_by) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE removed_at = NULL, removed_by = NULL',
            [$groupId, $contactId, $userId]
        );
    }

    private function assertGroup(array $scope, int $groupId): array
    {
        [$where, $params] = $this->scopeWhere($scope, 'g');
        $rows = $this->rows(
            "SELECT g.* FROM contact_groups g WHERE g.id = ? AND g.system_key IS NULL AND {$where}",
            array_merge([$groupId], $params)
        );
        if (!$rows) {
            throw new InvalidArgumentException('گروه یافت نشد یا دسترسی ندارید.');
        }

        return $rows[0];
    }

    /** هنگام ذخیره: استان کامل، یا در استان شعبه فقط گروه استانی یا شهر شعبه. */
    private function placeAllowed(array $scope, int $regionId, ?int $cityId): bool
    {
        if (in_array($regionId, $scope['full_region_ids'] ?? [], true)) {
            return true;
        }

        return in_array($regionId, $scope['branch_region_ids'] ?? [], true)
            && ($cityId === null || in_array($cityId, $scope['branch_city_ids'] ?? [], true));
    }

    /** همان قاعده ContactBankController::organizationScopeWhere. */
    private function scopeWhere(array $scope, string $alias): array
    {
        $full = array_values($scope['full_region_ids'] ?? []);
        $branchOnly = array_values(array_diff($scope['branch_region_ids'] ?? [], $full));
        $cities = array_values($scope['branch_city_ids'] ?? []);
        $marks = static fn(array $v): string => implode(',', array_fill(0, count($v), '?'));
        $conditions = [];
        $params = [];

        if ($full) {
            $conditions[] = "{$alias}.region_id IN ({$marks($full)})";
            $params = $full;
        }
        if ($branchOnly) {
            $city = $cities
                ? "({$alias}.city_id IS NULL OR {$alias}.city_id IN ({$marks($cities)}))"
                : "{$alias}.city_id IS NULL";
            $conditions[] = "({$alias}.region_id IN ({$marks($branchOnly)}) AND {$city})";
            $params = array_merge($params, $branchOnly, $cities);
        }

        return $conditions ? ['(' . implode(' OR ', $conditions) . ')', $params] : ['1 = 0', []];
    }

    private function run(string $sql, array $params = []): mysqli_stmt
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params ?: null);

        return $stmt;
    }

    private function rows(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
