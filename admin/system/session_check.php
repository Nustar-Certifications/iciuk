<?php

require_once __DIR__ . '/db_stmt.php';

$adminId = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : 0;
$username = isset($_SESSION['username']) ? (string) $_SESSION['username'] : '';

if ($adminId < 1 || $username === '') {
    header('Location:' . base_url . 'admin/login.php');
    exit();
}

$row = iciuk_stmt_fetch_assoc(
    $con,
    'SELECT id FROM r_control WHERE id = ? AND username = ? LIMIT 1',
    'is',
    [$adminId, $username]
);

if ($row === null) {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    header('Location:' . base_url . 'admin/login.php');
    exit();
}