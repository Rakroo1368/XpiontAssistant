<?php

function csrf_token()
{
    return $_SESSION['_csrf_token'];
}

function verify_csrf()
{
    if (
        empty($_POST['_csrf_token']) ||
        !hash_equals($_SESSION['_csrf_token'], $_POST['_csrf_token'])
    ) {
        set_flash('error', 'درخواست نامعتبر (CSRF)');
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/'));
        exit;
    }
}