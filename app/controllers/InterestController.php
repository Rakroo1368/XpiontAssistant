<?php

require_once BASE_PATH . '/app/services/InterestService.php';

class InterestController
{
    private const READ_PERMISSIONS = ['view_customers', 'view_orders', 'view_contact_bank', 'create_customer', 'handle_scenario_calls'];

    public function __construct(private mysqli $db)
    {
    }

    /** علاقه‌مندی‌های فعلی یک شماره برای پر کردن فرم‌ها (JSON). */
    public function lookup(): void
    {
        require_login();
        if (!can(self::READ_PERMISSIONS)) {
            json_response(['success' => false], 403);
        }
        $service = new InterestService($this->db);
        $memberId = $service->memberIdByPhone((string) ($_GET['phone'] ?? ''));

        json_response([
            'success' => true,
            'data' => $memberId ? $service->forContact($memberId) : ['topics' => [], 'categories' => []],
        ]);
    }

    /** مدیریت دسته‌های کلی علاقه‌مندی. */
    public function topics(): void
    {
        require_login();
        abort_if_cannot('manage_interest_topics');

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            verify_csrf();
            $title = trim((string) ($_POST['title'] ?? ''));
            if (isset($_POST['toggle_id'])) {
                execute_query('UPDATE interest_topics SET is_active = 1 - is_active WHERE id = ?', [(int) $_POST['toggle_id']]);
            } elseif ($title !== '' && mb_strlen($title) <= 120) {
                execute_query('INSERT IGNORE INTO interest_topics (title) VALUES (?)', [$title]);
            }
            redirect(BASE_URL . 'interest-topics');
            exit;
        }

        $topics = fetch_all(
            'SELECT t.id, t.title, t.is_active,
                    (SELECT COUNT(*) FROM contact_interests i WHERE i.topic_id = t.id) AS members
             FROM interest_topics t ORDER BY t.sort_order, t.title'
        ) ?: [];
        $user_info = current_user();
        $NAV = 'دسته‌های علاقه‌مندی';
        include BASE_PATH . '/app/views/interests/topics.php';
    }
}
