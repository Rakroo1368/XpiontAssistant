<?php

require_once BASE_PATH . '/app/services/InterestService.php';
require_once BASE_PATH . '/app/services/InterestCampaignService.php';
require_once BASE_PATH . '/app/services/ContactGroupService.php';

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

    /** مدیریت دسته‌ها، آمار علاقه‌مندان و ارسال پیامک. */
    public function topics(): void
    {
        require_login();
        $canManage = can('manage_interest_topics');
        $canSend = can('send_interest_sms');
        if (!$canManage && !$canSend) {
            abort_if_cannot('manage_interest_topics');
        }
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $branchId = (int) (current_user()['user_branch_id'] ?? 0);
        $campaigns = new InterestCampaignService($this->db);
        $access = $this->access($userId);

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            verify_csrf();
            try {
                $action = (string) ($_POST['action'] ?? '');
                if ($action === 'send' && $canSend) {
                    $accountId = (int) ($_POST['sms_account_id'] ?? 0);
                    if (!fetch_one(
                        'SELECT 1 FROM branch_sms_accounts WHERE branch_id = ? AND sms_account_id = ? AND is_active = 1',
                        [$branchId, $accountId]
                    )) {
                        throw new InvalidArgumentException('حساب پیامک متعلق به شعبه شما نیست.');
                    }
                    [$type, $target] = array_pad(explode(':', (string) ($_POST['target'] ?? '')), 2, '');
                    $count = $campaigns->queue(
                        $type, (int) $target, (int) ($_POST['template_id'] ?? 0), $accountId, $branchId, $access, $userId
                    );
                    set_flash('success', "$count گیرنده در صف ارسال قرار گرفت.");
                } elseif ($action === 'process' && $canSend) {
                    require_once BASE_PATH . '/app/sms/SmsFactory.php';
                    require_once BASE_PATH . '/app/services/TemplateSmsSender.php';
                    $stats = $campaigns->processPending([TemplateSmsSender::class, 'send'], 50);
                    set_flash('success', "ارسال شد: {$stats['sent']}، ناموفق: {$stats['failed']}، رد شده: {$stats['skipped']}");
                } elseif ($action === 'add' && $canManage) {
                    $title = trim((string) ($_POST['title'] ?? ''));
                    if ($title === '' || mb_strlen($title) > 120) {
                        throw new InvalidArgumentException('عنوان دسته معتبر نیست.');
                    }
                    execute_query('INSERT IGNORE INTO interest_topics (title) VALUES (?)', [$title]);
                } elseif ($action === 'toggle' && $canManage) {
                    execute_query('UPDATE interest_topics SET is_active = 1 - is_active WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
                }
            } catch (InvalidArgumentException $e) {
                set_flash('error', $e->getMessage());
            } catch (Throwable $e) {
                error_log('[InterestController] ' . $e);
                set_flash('error', 'خطایی در پردازش درخواست رخ داد.');
            }
            redirect(BASE_URL . 'interest-topics');
            exit;
        }

        $topics = fetch_all('SELECT id, title, is_active FROM interest_topics ORDER BY sort_order, title') ?: [];
        $categories = fetch_all('SELECT id, category_name AS title, is_active FROM categories WHERE is_active = 1 ORDER BY category_name') ?: [];
        $topicCounts = $campaigns->counts('topic', $access);
        $categoryCounts = $campaigns->counts('category', $access);
        usort($categories, static fn($a, $b) => ($categoryCounts[$b['id']] ?? 0) <=> ($categoryCounts[$a['id']] ?? 0));

        $templates = fetch_all(
            "SELECT t.id, t.template_name, t.template_text FROM sms_templates t
             JOIN template_categories c ON c.id = t.category_id
             WHERE t.is_active = 1 AND c.category_key = 'interests' ORDER BY t.template_name"
        ) ?: [];
        $accounts = fetch_all(
            'SELECT a.id, a.account_name FROM branch_sms_accounts b
             JOIN sms_panel_accounts a ON a.id = b.sms_account_id AND a.is_active = 1
             WHERE b.branch_id = ? AND b.is_active = 1',
            [$branchId]
        ) ?: [];
        $queue = fetch_all(
            "SELECT a.id, a.created_at, t.template_name,
                    COALESCE(it.title, cat.category_name) AS target,
                    COUNT(r.id) AS total,
                    SUM(r.status = 'pending') AS pending, SUM(r.status = 'sent') AS sent,
                    SUM(r.status = 'failed') AS failed, SUM(r.status = 'skipped') AS skipped
             FROM interest_campaigns a
             JOIN interest_campaign_recipients r ON r.campaign_id = a.id
             LEFT JOIN sms_templates t ON t.id = a.template_id
             LEFT JOIN interest_topics it ON a.target_type = 'topic' AND it.id = a.target_id
             LEFT JOIN categories cat ON a.target_type = 'category' AND cat.id = a.target_id
             WHERE a.created_by = ? OR ? = 1
             GROUP BY a.id, a.created_at, t.template_name, it.title, cat.category_name
             ORDER BY a.id DESC LIMIT 50",
            [$userId, $access['all'] ? 1 : 0]
        ) ?: [];

        $user_info = current_user();
        $NAV = 'دسته‌های علاقه‌مندی';
        include BASE_PATH . '/app/views/interests/topics.php';
    }

    private function access(int $userId): array
    {
        $scope = (new ContactGroupService($this->db))->scopeForUser($userId);
        $branches = fetch_all(
            'SELECT branch_id AS id FROM user_branches WHERE user_id = ?
             UNION SELECT user_branch_id FROM users WHERE id = ? AND user_branch_id IS NOT NULL',
            [$userId, $userId]
        ) ?: [];

        return [
            'all' => has_full_system_access(),
            'region_ids' => $scope['full_region_ids'],
            'branch_ids' => array_map('intval', array_column($branches, 'id')),
        ];
    }
}
