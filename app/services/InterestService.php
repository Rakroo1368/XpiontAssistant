<?php

require_once __DIR__ . '/ClubMembershipRules.php';

/** علاقه‌مندی کلی (interest_topics) و جزئی (categories) اعضای باشگاه. */
final class InterestService
{
    public function __construct(private mysqli $db)
    {
    }

    public function options(): array
    {
        return [
            'topics' => $this->rows('SELECT id, title FROM interest_topics WHERE is_active = 1 ORDER BY sort_order, title'),
            'categories' => $this->rows('SELECT id, category_name AS title FROM categories WHERE is_active = 1 ORDER BY category_name'),
        ];
    }

    public function memberIdByPhone(string $phone): ?int
    {
        $rows = $this->rows(
            'SELECT id FROM customers_tb WHERE deleted_at IS NULL AND ' . ClubMembershipRules::phoneSql('customer_phone_number') . ' LIMIT 1',
            ClubMembershipRules::phoneVariants($phone)
        );

        return $rows ? (int) $rows[0]['id'] : null;
    }

    public function forContact(int $contactId): array
    {
        return [
            'topics' => array_map('intval', array_column($this->rows('SELECT topic_id FROM contact_interests WHERE contact_id = ?', [$contactId]), 'topic_id')),
            'categories' => array_map('intval', array_column($this->rows('SELECT category_id FROM contact_category_interests WHERE contact_id = ?', [$contactId]), 'category_id')),
        ];
    }

    public function save(int $contactId, array $topicIds, array $categoryIds, int $userId, string $source): void
    {
        $this->sync('contact_interests', 'topic_id', 'interest_topics', $contactId, $topicIds, $userId, $source);
        $this->sync('contact_category_interests', 'category_id', 'categories', $contactId, $categoryIds, $userId, $source);
    }

    /**
     * ذخیره از فرم‌ها. فقط وقتی انجام می‌شود که فرم، علاقه‌مندی‌های همین شماره را
     * بارگذاری کرده باشد؛ وگرنه انتخاب‌های قبلی ناخواسته پاک می‌شد.
     */
    public function saveFromForm(array $post, int $contactId, string $phone, int $userId, string $source): void
    {
        $loaded = (string) ($post['interests_phone'] ?? '');
        if ($loaded === '' || ClubMembershipRules::phoneVariants($loaded)[0] !== ClubMembershipRules::phoneVariants($phone)[0]) {
            return;
        }
        $this->save(
            $contactId,
            (array) ($post['interest_topics'] ?? []),
            (array) ($post['interest_categories'] ?? []),
            $userId,
            $source
        );
    }

    /** ردیف‌های قبلی که هنوز انتخاب‌اند، با تاریخ و منبع اولیه حفظ می‌شوند. */
    private function sync(string $table, string $column, string $master, int $contactId, array $ids, int $userId, string $source): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $keep = $ids ? " AND $column NOT IN (" . implode(',', array_fill(0, count($ids), '?')) . ')' : '';
        $this->run("DELETE FROM $table WHERE contact_id = ?$keep", array_merge([$contactId], $ids));

        foreach ($ids as $id) {
            $this->run(
                "INSERT IGNORE INTO $table (contact_id, $column, source, created_by)
                 SELECT ?, id, ?, ? FROM $master WHERE id = ?",
                [$contactId, $source, $userId, $id]
            );
        }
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
