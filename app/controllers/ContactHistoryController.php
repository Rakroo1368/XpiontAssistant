<?php

require_once BASE_PATH . '/app/services/ContactHistoryService.php';
require_once BASE_PATH . '/app/services/InterestService.php';
require_once BASE_PATH . '/app/services/ContactLookupService.php';

class ContactHistoryController
{
    public function __construct(private mysqli $db)
    {
    }

    /** تاریخچه عضو باشگاه بر اساس شماره تماس (JSON). */
    public function byPhone(): void
    {
        require_login();
        if (!can(['View_Calls_List', 'view_customers', 'handle_scenario_calls'])) {
            json_response(['success' => false, 'message' => 'شما مجوز مشاهده تاریخچه را ندارید.'], 403);
        }
        $phone = ContactLookupService::normalize((string) ($_GET['phone'] ?? ''));
        $memberId = $phone ? (new InterestService($this->db))->memberIdByPhone($phone) : null;
        if (!$memberId) {
            json_response(['success' => false, 'message' => 'این شماره عضو باشگاه نیست.'], 404);
        }
        $timeline = (new ContactHistoryService($this->db))->timeline($memberId);
        foreach ($timeline as &$item) {
            $item['event_time'] = $item['event_time'] ? jdate('Y/m/d H:i', strtotime($item['event_time'])) : '';
            unset($item['log_json']);
        }
        unset($item);
        json_response(['success' => true, 'data' => $timeline]);
    }
}
