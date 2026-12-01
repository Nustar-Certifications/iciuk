<?php

require_once '../admin/system/main.php';
require_once '../admin/system/db_stmt.php';
require_once '../admin/system/auth.php';

header('Content-Type: application/json; charset=UTF-8');

if (
    !isset($_POST['username'], $_POST['password'])
    || trim((string) $_POST['username']) === ''
    || (string) $_POST['password'] === ''
) {
    echo json_encode(['status' => false, 'message' => 'Unauthorise fields are required']);
    exit();
}

$username = trim((string) $_POST['username']);
if (strlen($username) > 30) {
    echo json_encode(['status' => false, 'message' => 'Invalid username or password']);
    exit();
}

iciuk_ensure_password_column($con);

$row = iciuk_stmt_fetch_assoc(
    $con,
    'SELECT id, username, password FROM r_control WHERE username = ? LIMIT 1',
    's',
    [$username]
);

$plainPassword = (string) $_POST['password'];

if ($row === null || !iciuk_password_matches($row['password'], $plainPassword)) {
    echo json_encode(['status' => false, 'message' => 'Invalid username or password']);
    exit();
}

iciuk_repair_stored_password_if_needed($con, (int) $row['id'], $row['password'], $plainPassword);

$storedForUpgrade = $row['password'];
if (iciuk_password_is_broken_bcrypt($row['password'])) {
    $storedForUpgrade = sha1($plainPassword);
}

iciuk_upgrade_password_if_legacy($con, (int) $row['id'], $storedForUpgrade, $plainPassword);

$cookiesToken = !empty($_COOKIE['adminLogin']) ? (string) $_COOKIE['adminLogin'] : '';
if (strlen($cookiesToken) > 100) {
    $cookiesToken = substr($cookiesToken, 0, 100);
}

$currentTime = date('Y-m-d H:i:s');
iciuk_stmt_execute(
    $con,
    'UPDATE r_control SET lastLogin = ?, cookiesToken = ? WHERE id = ? LIMIT 1',
    'ssi',
    [$currentTime, $cookiesToken, (int) $row['id']]
);

session_regenerate_id(true);
$_SESSION['admin_id'] = (int) $row['id'];
$_SESSION['username'] = $row['username'];
unset($_SESSION['password']);

echo json_encode([
    'status' => true,
    'message' => 'logged in',
    'dialogMsg' => 'Welcome admin please wait for dashboard',
    'redirect' => base_url . 'admin',
]);