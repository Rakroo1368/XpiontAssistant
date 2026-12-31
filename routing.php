<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($uri, '/');

// مسیر های رزرو sms  و  loc
$parts = array_values(
    array_filter(
        explode('/', $uri),
        static fn($value) => $value !== ''
    )
);
// var_dump($parts);
// exit;

// if (!empty($parts[0])) {

//     $reservedRoutes = [
//         'sms',
//         'loc',
//     ];

//     if (in_array(
//         strtolower($parts[0]),
//         $reservedRoutes,
//         true
//     )) {

//         require_once BASE_PATH .
//             '/app/controllers/LinkRedirectController.php';

//         (new LinkRedirectController($mysqli))
//             ->handle($parts);

//         exit;
//     }
// }

//------------------

// حالت به‌روزرسانی: فقط مدیر سیستم وارد سایت می‌شود.
require_once BASE_PATH . '/app/services/MaintenanceMode.php';
require_once BASE_PATH . '/app/services/UserSessionGuard.php';
UserSessionGuard::enforce($uri);

// پس از هر ثبت یا حذف، شماره‌های گروه‌ها با جدول اشخاص هماهنگ می‌شوند.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    register_shutdown_function(static function (): void {
        global $mysqli;
        try {
            require_once BASE_PATH . '/app/services/ContactRegistry.php';
            (new ContactRegistry($mysqli))->syncNumbers();
        } catch (Throwable $e) {
            error_log('[contacts] ' . $e->getMessage());
        }
    });
}
MaintenanceMode::guard($uri);

// if (str_starts_with($uri, '')) {
switch ($uri) {
    case 'contracts':
        require_once BASE_PATH . '/app/controllers/ContractsController.php';
        (new ContractsController($mysqli))->index();
        break;
    case 'contracts/store':
        require_once BASE_PATH . '/app/controllers/ContractsController.php';
        (new ContractsController($mysqli))->store();
        break;
    case 'contracts/update':
        require_once BASE_PATH . '/app/controllers/ContractsController.php';
        (new ContractsController($mysqli))->update();
        break;
    case 'contracts/renew':
        require_once BASE_PATH . '/app/controllers/ContractsController.php';
        (new ContractsController($mysqli))->renew();
        break;

    case 'contracts/grant-user':
        require_once BASE_PATH . '/app/controllers/ContractsController.php';
        (new ContractsController($mysqli))->grantUser();
        break;

    case 'contracts/revoke-user':
        require_once BASE_PATH . '/app/controllers/ContractsController.php';
        (new ContractsController($mysqli))->revokeUser();
        break;
    case 'contracts/status':
        require_once BASE_PATH . '/app/controllers/ContractsController.php';
        (new ContractsController($mysqli))->status();
        break;
    case 'contracts/followup':
        require_once BASE_PATH . '/app/controllers/ContractsController.php';
        (new ContractsController($mysqli))->followup();
        break;
    case 'contracts/purchase-process':
        require_once BASE_PATH . '/app/controllers/ContractsController.php';
        (new ContractsController($mysqli))->purchaseProcess();
        break;
    case 'contracts/comment':
        require_once BASE_PATH . '/app/controllers/ContractsController.php';
        (new ContractsController($mysqli))->comment();
        break;
    case 'contracts/photo':
        require_once BASE_PATH . '/app/controllers/ContractsController.php';
        (new ContractsController($mysqli))->photo();
        break;
    case 'contracts/photo-delete':
        require_once BASE_PATH . '/app/controllers/ContractsController.php';
        (new ContractsController($mysqli))->deletePhoto();
        break;
    case 'contracts/document':
        require_once BASE_PATH . '/app/controllers/ContractsController.php';
        (new ContractsController($mysqli))->document();
        break;
    case 'contracts/document-upload':
        require_once BASE_PATH . '/app/controllers/ContractsController.php';
        (new ContractsController($mysqli))->uploadDocument();
        break;
    case 'contracts/document-delete':
        require_once BASE_PATH . '/app/controllers/ContractsController.php';
        (new ContractsController($mysqli))->deleteDocument();
        break;
    case 'scenarios':
        require_once BASE_PATH . '/app/controllers/ScenarioController.php';
        (new ScenarioController($mysqli))->index();
        break;
    case 'scenario-run':
        require_once BASE_PATH . '/app/controllers/ScenarioController.php';
        (new ScenarioController($mysqli))->run();
        break;
    case 'scenario-contact':
        require_once BASE_PATH . '/app/controllers/ScenarioController.php';
        (new ScenarioController($mysqli))->contact();
        break;
    case 'site-settings':
        require_once BASE_PATH . '/app/controllers/SiteSettingsController.php';
        (new SiteSettingsController())->index();
        break;
    case 'contacts':
        require_once BASE_PATH . '/app/controllers/ContactsController.php';
        (new ContactsController($mysqli))->index();
        break;
    case 'contact-reports':
        require_once BASE_PATH . '/app/controllers/ContactReportController.php';
        (new ContactReportController($mysqli))->index();
        break;
    case 'contact-history':
        require_once BASE_PATH . '/app/controllers/ContactHistoryController.php';
        (new ContactHistoryController($mysqli))->byPhone();
        break;
    case 'contact-interests':
        require_once BASE_PATH . '/app/controllers/InterestController.php';
        (new InterestController($mysqli))->lookup();
        break;
    case 'interest-topics':
        require_once BASE_PATH . '/app/controllers/InterestController.php';
        (new InterestController($mysqli))->topics();
        break;
    case 'scenario-tasks-count':
        require_once BASE_PATH . '/app/controllers/ScenarioController.php';
        (new ScenarioController($mysqli))->pendingCount();
        break;
    case 'scenario-tasks':
        require_once BASE_PATH . '/app/controllers/ScenarioController.php';
        (new ScenarioController($mysqli))->tasks();
        break;
    case 'contact-bank':
        require_once BASE_PATH . '/app/controllers/ContactBankController.php';
        (new ContactBankController($mysqli))->index();
        break;
    case 'contact-bank/ajax-handler':
        require_once BASE_PATH . '/app/controllers/ContactBankController.php';
        (new ContactBankController($mysqli))->ajaxHandler();
        break;

    case 'tasks':
        require_once BASE_PATH . '/app/controllers/TaskController.php';
        (new TaskController($mysqli))->index();
        break;
    case 'tasks/detail':
        require_once BASE_PATH . '/app/controllers/TaskController.php';
        (new TaskController($mysqli))->detail();
        break;
    case 'tasks/recipient-status':
        require_once BASE_PATH . '/app/controllers/TaskController.php';
        (new TaskController($mysqli))->recipientStatus();
        break;

    case 'tasks/reports':
        require_once BASE_PATH . '/app/controllers/TaskController.php';
        (new TaskController($mysqli))->reports();
        break;
    case 'tasks/unit-permissions':
        require_once BASE_PATH . '/app/controllers/TaskUnitPermissionController.php';
        (new TaskUnitPermissionController($mysqli))->index();
        break;
    case 'tasks/unit-permissions/ajax-handler':
        require_once BASE_PATH . '/app/controllers/TaskUnitPermissionController.php';
        (new TaskUnitPermissionController($mysqli))->ajaxHandler();
        break;
    case 'tasks/ajax-handler':
        require_once BASE_PATH . '/app/controllers/TaskController.php';
        (new TaskController($mysqli))->ajaxHandler();
        break;
    case 'events':
        require_once BASE_PATH . '/app/controllers/EventController.php';
        (new EventController($mysqli))->index();
        break;
    case 'events/detail':
        require_once BASE_PATH . '/app/controllers/EventController.php';
        (new EventController($mysqli))->detail();
        break;
    case 'events/ajax-handler':
        require_once BASE_PATH . '/app/controllers/EventController.php';
        (new EventController($mysqli))->ajaxHandler();
        break;
    case 'work-attachments/upload':
        require_once BASE_PATH . '/app/controllers/WorkAttachmentController.php';
        (new WorkAttachmentController($mysqli))->upload();
        break;
    case 'work-attachments/download':
        require_once BASE_PATH . '/app/controllers/WorkAttachmentController.php';
        (new WorkAttachmentController($mysqli))->download();
        break;
    case 'notifications/tasks':
        require_once BASE_PATH . '/app/controllers/TaskNotificationController.php';
        (new TaskNotificationController($mysqli))->index();
        break;
    case 'notifications/tasks/ajax-handler':
        require_once BASE_PATH . '/app/controllers/TaskNotificationController.php';
        (new TaskNotificationController($mysqli))->ajaxHandler();
        break;
    case 'bulk-sms':
        require_once BASE_PATH . '/app/controllers/BulkSmsController.php';
        (new BulkSmsController($mysqli))->index('send');
        break;
    case 'bulk-sms/groups':
        require_once BASE_PATH . '/app/controllers/BulkSmsController.php';
        (new BulkSmsController($mysqli))->index('groups');
        break;
    case 'bulk-sms/reports':
        require_once BASE_PATH . '/app/controllers/BulkSmsController.php';
        (new BulkSmsController($mysqli))->index('reports');
        break;
    case 'bulk-sms/organizations/store':
        require_once BASE_PATH . '/app/controllers/BulkSmsController.php';
        (new BulkSmsController($mysqli))->organizationStore();
        break;
    case 'bulk-sms/organizations/update':
        require_once BASE_PATH . '/app/controllers/BulkSmsController.php';
        (new BulkSmsController($mysqli))->organizationUpdate();
        break;
    case 'bulk-sms/organizations/delete':
        require_once BASE_PATH . '/app/controllers/BulkSmsController.php';
        (new BulkSmsController($mysqli))->organizationDelete();
        break;
    case 'bulk-sms/numbers/store':
        require_once BASE_PATH . '/app/controllers/BulkSmsController.php';
        (new BulkSmsController($mysqli))->numberStore();
        break;
    case 'bulk-sms/numbers/toggle':
        require_once BASE_PATH . '/app/controllers/BulkSmsController.php';
        (new BulkSmsController($mysqli))->numberToggle();
        break;
    case 'bulk-sms/numbers/import':
        require_once BASE_PATH . '/app/controllers/BulkSmsController.php';
        (new BulkSmsController($mysqli))->importNumbers();
        break;
    case 'bulk-sms/numbers/import/confirm':
        require_once BASE_PATH . '/app/controllers/BulkSmsController.php';
        (new BulkSmsController($mysqli))->confirmImportNumbers();
        break;
    case 'bulk-sms/numbers/import/cancel':
        require_once BASE_PATH . '/app/controllers/BulkSmsController.php';
        (new BulkSmsController($mysqli))->cancelImportNumbers();
        break;
    case 'bulk-sms/send-queued':
        require_once BASE_PATH . '/app/controllers/BulkSmsQueuedSubmitController.php';
        (new BulkSmsQueuedSubmitController($mysqli))->submit();
        break;
    case 'bulk-sms/send':
        require_once BASE_PATH . '/app/controllers/BulkSmsQueuedSubmitController.php';
        (new BulkSmsQueuedSubmitController($mysqli))->submit();
        break;
    case 'bulk-sms/dispatch':
        require_once BASE_PATH . '/app/controllers/BulkSmsController.php';
        (new BulkSmsController($mysqli))->dispatchDetail();
        break;
    case 'bulk-sms/reports/sync':
        require_once BASE_PATH . '/app/controllers/BulkSmsController.php';
        (new BulkSmsController($mysqli))->syncReports();
        break;
    case 'bulk-sms/dispatch/cancel':
        require_once BASE_PATH . '/app/controllers/BulkSmsController.php';
        (new BulkSmsController($mysqli))->cancelQueuedDispatch();
        break;
    case 'bulk-sms/retry-queued':
        require_once BASE_PATH . '/app/controllers/BulkSmsQueuedRetryController.php';
        (new BulkSmsQueuedRetryController($mysqli))->retry();
        break;
    // Legacy URL kept for compatibility; retries must always enter the queue.
    case 'bulk-sms/retry':
        require_once BASE_PATH . '/app/controllers/BulkSmsQueuedRetryController.php';
        (new BulkSmsQueuedRetryController($mysqli))->retry();
        break;


    case 'errors/400':
    case 'errors/401':
    case 'errors/403':
    case 'errors/404':
    case 'errors/405':
    case 'errors/419':
    case 'errors/429':
    case 'errors/500':
    case 'errors/502':
    case 'errors/503':
        // نمایش مستقیم صفحه‌ی خطا (برای ErrorDocument سرور و پیش‌نمایش طراحی)
        render_error_page((int)substr($uri, 7));
        break;
    case 'dashboards':
    case 'dashboards/data':
    case 'dashboards/manage':
    case 'dashboards/manage/edit':
    case 'dashboards/manage/save':
    case 'dashboards/manage/delete':
        require_once BASE_PATH . '/app/controllers/DashboardsController.php';
        $dashboardsController = new DashboardsController($mysqli);
        switch ($uri) {
            case 'dashboards/data':
                $dashboardsController->data();
                break;
            case 'dashboards/manage':
                $dashboardsController->manage();
                break;
            case 'dashboards/manage/edit':
                $dashboardsController->edit();
                break;
            case 'dashboards/manage/save':
                $dashboardsController->save();
                break;
            case 'dashboards/manage/delete':
                $dashboardsController->delete();
                break;
            default:
                $dashboardsController->index();
        }
        break;
    case 'dashboard':
        require_once BASE_PATH . '/app/controllers/DashboardController.php';
        (new DashboardController($mysqli))->index();
        // require_once BASE_PATH . '/test_negar_mapping.php';
        // require_once BASE_PATH . '/test_negar_send.php';
        // require_once BASE_PATH . '/db_structure.php';
        // require_once BASE_PATH . '/database_structure.php';
        // require_once BASE_PATH . '/make_owner.php';

        break;


    case 'Link_Analytics':
        require_once BASE_PATH . '/app/controllers/LinkAnalyticsController.php';
        (new LinkAnalyticsController($mysqli))->index();
        break;

    case 'phone-management':
        require_once BASE_PATH . '/app/controllers/PhoneManagementController.php';
        (new PhoneManagementController($mysqli))->index();
        break;
    case 'phone-management/ajax-handler':
        require_once BASE_PATH . '/app/controllers/PhoneManagementController.php';
        (new PhoneManagementController($mysqli))->ajaxHandler();
        break;
    case 'voip':
        require_once BASE_PATH . '/app/controllers/VoipController.php';
        (new VoipController($mysqli))->index();
        break;
    // case 'voip/ajax_handler':
    //     require_once BASE_PATH . '/app/controllers/VoipController.php';
    //     (new VoipController($mysqli))->ajaxHandler();
    //     break;
    case 'customers':
        require_once BASE_PATH . '/app/controllers/CustomersController.php';
        (new CustomersController($mysqli))->index();
        break;
    case 'Customers/ajax_handler':
        require_once BASE_PATH . '/app/controllers/CustomersController.php';
        (new CustomersController($mysqli))->ajaxHandler();
        break;
    case 'customers/export':
        require_once BASE_PATH . '/app/controllers/CustomersController.php';
        (new CustomersController($mysqli))->export();
        break;
    case 'orders/ajax_handler':
        require_once BASE_PATH . '/app/controllers/OrdersController.php';
        (new OrdersController($mysqli))->ajaxHandler();
        break;
    case 'orders':
        require_once BASE_PATH . '/app/controllers/OrdersController.php';
        (new OrdersController($mysqli))->index();
        break;
    case 'orders/export':
        require_once BASE_PATH . '/app/controllers/OrdersController.php';
        (new OrdersController($mysqli))->export();
        break;
    case 'social-platforms':
        require_once BASE_PATH . '/app/controllers/SocialMediaController.php';
        (new SocialMediaController($mysqli))->index();
        break;
    case 'social-platforms/ajax-handler':
        require_once BASE_PATH . '/app/controllers/SocialMediaController.php';
        (new SocialMediaController($mysqli))->ajaxHandler();
        break;
    case 'campaigns_publish_target':
        require_once BASE_PATH . '/app/controllers/CampaignsPublishTargetController.php';
        (new CampaignsPublishTargetController($mysqli))->index();
        break;
    case 'campaigns_publish_target/ajax-handler':
        require_once BASE_PATH . '/app/controllers/CampaignsPublishTargetController.php';
        (new CampaignsPublishTargetController($mysqli))->ajaxHandler();
        break;
    case 'sms-templates':
        require_once BASE_PATH . '/app/controllers/SmsController.php';
        (new SmsController($mysqli))->template_index();
        break;
    case 'sms-reports':
        require_once BASE_PATH . '/app/controllers/SmsController.php';
        (new SmsController($mysqli))->sms_reports_index();
        break;

    case 'sms-panels':
        require_once BASE_PATH . '/app/controllers/SmsController.php';
        (new SmsController($mysqli))->sms_panels_index();
        break;
    case 'BasicData/ajax_handler':
        require_once BASE_PATH . '/app/controllers/BasicDataController.php';
        (new BasicDataController($mysqli))->ajaxHandler();
        break;
    case 'sms/ajax_handler':
        require_once BASE_PATH . '/app/controllers/SmsController.php';
        (new SmsController($mysqli))->ajaxHandler();
        break;

    case 'login':
        if (isset($_SESSION['user_id'])) {
            header('Location: /dashboard');
            exit;
        }
        require_once BASE_PATH . '/app/controllers/AuthController.php';
        $auth = new AuthController($mysqli);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $auth->login($_POST['username'], $_POST['password']);
        }

        include BASE_PATH . '/app/views/auth/login.php';
        break;

    case 'logout':
        require_once BASE_PATH . '/app/controllers/AuthController.php';
        $auth = new AuthController($mysqli);
        $auth->logout();
        break;
    case 'customers-orders-inactive':
        require_once BASE_PATH . '/app/controllers/Customers_orders_inactive_Controller.php';
        (new Customers_orders_inactive_Controller($mysqli))->index();
        break;
    case 'users-branches':
        require_once BASE_PATH . '/app/controllers/UserManagementController.php';
        (new UserManagementController($mysqli))->ajaxHandler();
        break;
    case 'ajax_handler':
        require_once BASE_PATH . '/ajax_handler.php';
        break;
    case 'template-branches':
        require_once BASE_PATH . '/ajax_handler.php';
        break;
    case 'profile':
        require_once BASE_PATH . '/app/controllers/ProfileController.php';
        $profile = new ProfileController($mysqli);
        $profile->show_profile();
        break;
    // case 'links/create':
    //     require_once BASE_PATH . '/app/controllers/LinkController.php';
    //     $links = new LinkController($mysqli);
    //     $links->create_link();
    //     break;
    case 'roles-management':
        require_once BASE_PATH . '/app/controllers/RolesManagementController.php';
        (new RolesManagementController($mysqli))->index();
        break;
    case 'roles-management/ajax-handler':
        require_once BASE_PATH . '/app/controllers/RolesManagementController.php';
        (new RolesManagementController($mysqli))->ajaxHandler();
        break;
    case 'Regions-Branches':
        require_once BASE_PATH . '/app/controllers/RegionsBranchesManagementController.php';
        (new RegionsBranchesManagementController($mysqli))->index();
        break;
    case 'Regions-Branches/ajax-handler':
        require_once BASE_PATH . '/app/controllers/RegionsBranchesManagementController.php';
        (new RegionsBranchesManagementController($mysqli))->ajaxHandler();
        break;

    // case 'users/change_pass':
    //     require_once BASE_PATH . '/app/controllers/UserManagementController.php';
    //     (new UserManagementController($mysqli))->user_change_pass();
    //     break;
    case 'users-management':
        require_once BASE_PATH . '/app/controllers/UserManagementController.php';
        (new UserManagementController($mysqli))->index();
        break;
    case 'users-management/ajax-handler':
        require_once BASE_PATH . '/app/controllers/UserManagementController.php';
        (new UserManagementController($mysqli))->ajaxHandler();
        break;
    case 'data-management':
        require_once BASE_PATH . '/app/controllers/MasterDataManagementController.php';
        (new MasterDataManagementController($mysqli))->index();
        break;
    case 'data-management/ajax-handler':
        require_once BASE_PATH . '/app/controllers/MasterDataManagementController.php';
        (new MasterDataManagementController($mysqli))->ajaxHandler();
        break;

    case 'categories-products':
        require_once BASE_PATH . '/app/controllers/CategoriesProductsController.php';
        (new CategoriesProductsController($mysqli))->index();
        break;
    case 'categories-products/ajax-handler':
        require_once BASE_PATH . '/app/controllers/CategoriesProductsController.php';
        (new CategoriesProductsController($mysqli))->ajaxHandler();
        break;
    default:
        http_response_code(404);
        render_error_page(404);
        break;
}

exit;
// }

/*
|--------------------------------------------------------------------------
| Tracking Links
|--------------------------------------------------------------------------
*/

// $parts = array_values(
//     array_filter(
//         explode('/', $uri),
//         static fn($value) => $value !== ''
//     )
// );
// var_dump($parts);
// exit;
$count = count($parts);

if ($count >= 1 && $count <= 3) {

    require_once BASE_PATH .
        '/app/controllers/LinkRedirectController.php';

    (new LinkRedirectController($mysqli))
        ->handle($parts);

    exit;
}

/*
|--------------------------------------------------------------------------
| سایر Routeهای عمومی سایت
|--------------------------------------------------------------------------
*/

http_response_code(404);

echo '404 - Page not found';
