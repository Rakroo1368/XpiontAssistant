<?php
if (!defined('APP_INIT')) {
    die('No direct script access');
}

function redirect(string $path)
{
    if (str_starts_with($path, 'http')) {
        header("Location: $path");
    } else {
        header("Location: " . $path);
    }
    exit;
}



function set_flash($type, $message)
{
    $_SESSION['flash'] = [
        'type' => $type, // success | error | warning | info
        'message' => $message
    ];
}

function get_flash()
{
    if (!isset($_SESSION['flash'])) return null;

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}
function json_response(array $data, int $statusCode = 200)
{
    http_response_code($statusCode);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

/**
 * بررسی دسترسی کاربر
 * 
 * @param string $slug اسلاگ دسترسی مورد نظر
 * @return bool
 */


function get_active_sms_panel(): array
{
    $activePanel = fetch_one("SELECT panel_name, balance FROM sms_panels WHERE is_active = 1 LIMIT 1");

    return [
        'panel_name'        => $activePanel['panel_name'] ?? '---',
        'formatted_balance' => isset($activePanel['balance'])
            ? number_format((int) ($activePanel['balance'] / 10))
            : '---',
    ];
}
