<?php

/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
require_once __DIR__ . '/env.php';

$iciukSessionSecure = iciuk_is_https();
if (PHP_VERSION_ID >= 70300) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $iciukSessionSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
} else {
    session_set_cookie_params(0, '/', '', $iciukSessionSecure, true);
}

session_start();
date_default_timezone_set("Asia/Kolkata");

//set cookies
function createToken($length = 12) {
    $characters = 'qwertyuioplkjhgfdsazxcvbnmMNBVCXZASDFGHJKLPOIUYTREWQ0987654321';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[random_int(0, $charactersLength - 1)];
    }
    return $randomString;
}

//include files
define('base_url', iciuk_resolve_app_url());
require_once 'db.php';
$current_url = @$_SERVER['PHP_SELF'];
$current_page = basename($current_url);
if ($current_page === 'login.php' && empty($_COOKIE['adminLogin'])) {
    setcookie('adminLogin', createToken(16), [
        'expires' => time() + 86400 * 30,
        'path' => '/',
        'secure' => $iciukSessionSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
if (!in_array($current_page, ['login.php', 'logout.php'], true)) {
    require_once 'session_check.php';
}





