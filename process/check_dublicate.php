<?php

require_once '../admin/system/main.php';
require_once '../admin/system/db_stmt.php';

header('Content-Type: application/json; charset=UTF-8');

if (isset($_GET['certificationNumber'])) {
    $certificationNumber = trim((string) $_GET['certificationNumber']);
    if (strlen($certificationNumber) > 120) {
        $certificationNumber = substr($certificationNumber, 0, 120);
    }
    $row = iciuk_stmt_fetch_assoc(
        $con,
        'SELECT certificationNumber FROM r_certification WHERE certificationNumber = ? LIMIT 1',
        's',
        [$certificationNumber]
    );
    if ($row !== null) {
        echo json_encode($certificationNumber . ' is already in assinged !!');
    } else {
        echo json_encode(true);
    }
    exit();
}

if (isset($_GET['companyName'])) {
    $companyName = trim((string) $_GET['companyName']);
    if (strlen($companyName) > 200) {
        $companyName = substr($companyName, 0, 200);
    }
    $row = iciuk_stmt_fetch_assoc(
        $con,
        'SELECT companyName FROM r_certification WHERE companyName = ? LIMIT 1',
        's',
        [$companyName]
    );
    if ($row !== null) {
        echo json_encode($companyName . ' is already in added !!');
    } else {
        echo json_encode(true);
    }
}