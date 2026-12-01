<?php

/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
require_once __DIR__ . '/env.php';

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
$appUrl = env('APP_URL');
if (empty($appUrl)) {
    if (!empty($_SERVER['HTTP_HOST']) && stripos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
        $appUrl = 'http://localhost/iciuk/';
    } else {
        $appUrl = 'https://ici-uk.com/';
    }
}
if (substr($appUrl, -1) !== '/') {
    $appUrl .= '/';
}
define('base_url', $appUrl);
require_once 'db.php';
$current_url = @$_SERVER['PHP_SELF'];
$current_page = basename($current_url);
if ($current_page === 'login.php' && empty($_COOKIE['adminLogin'])) {
    setcookie('adminLogin', createToken(16), [
        'expires' => time() + 86400 * 30,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
if (!in_array($current_page, ['login.php', 'logout.php'], true)) {
    require_once 'session_check.php';
}





