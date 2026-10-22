<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/app/bootstrap.php';
class ProfileController
{

    private $db;

    public function __construct($mysqli)
    {
        $this->db = $mysqli;
    }

    public function show_profile()
    {
        $id = $_SESSION['user_id'];
        require_login();
        $user_info = current_user();
        // print_r($user_info);
        $NAV = "پروفایل شخصی";
        include BASE_PATH . '/app/views/users/profile.php';
    }
}
