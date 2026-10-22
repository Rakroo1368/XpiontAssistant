<?php
require_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/bootstrap.php';
$_SESSION = [];
session_destroy();
header("Location: routing.php");
exit;
