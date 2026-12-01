<?php

require_once '../admin/system/main.php';
require_once '../admin/system/db_stmt.php';

header('Content-Type: application/json; charset=UTF-8');

if (
    empty($_POST['certificationNumber'])
    || empty($_POST['companyName'])
) {
    exit();
}

$certificationNumber = trim((string) $_POST['certificationNumber']);
$companyName = trim((string) $_POST['companyName']);
$address = isset($_POST['address']) ? trim((string) $_POST['address']) : '';
$scheme = isset($_POST['scheme']) ? trim((string) $_POST['scheme']) : '';
$validTill = '';

if (!empty($_POST['validTill'])) {
    $parts = explode('/', (string) $_POST['validTill']);
    if (count($parts) === 3) {
        $validTill = $parts[2] . '-' . $parts[1] . '-' . $parts[0];
    }
}

$createdOn = date('Y-m-d H:i:s');
$ok = iciuk_stmt_execute(
    $con,
    'INSERT INTO r_certification (certificationNumber, companyName, address, scheme, validTill, createdOn) VALUES (?, ?, ?, ?, ?, ?)',
    'ssssss',
    [$certificationNumber, $companyName, $address, $scheme, $validTill, $createdOn]
);

if ($ok) {
    echo json_encode([
        'status' => true,
        'message' => 'Certification added sucessfully',
        'dialogMsg' => 'Certification added sucessfully',
        'redirect' => base_url . 'admin/certified-client-add.php',
    ]);
} else {
    echo json_encode(['status' => false, 'message' => 'Fail to add certification please try later']);
}