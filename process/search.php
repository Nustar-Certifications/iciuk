<?php

require_once '../admin/system/db.php';
require_once '../admin/system/db_stmt.php';

header('Content-Type: application/json; charset=UTF-8');

$json = ['status' => false, 'message' => 'Please Fill your company name or certification number for result'];

function iciuk_search_limit(string $value, int $max = 120): string
{
    $value = trim($value);
    if (strlen($value) > $max) {
        $value = substr($value, 0, $max);
    }

    return $value;
}

$deletedSql = '';
$deletedCol = mysqli_query($con, "SHOW COLUMNS FROM r_certification LIKE 'deleted_at'");
if ($deletedCol && mysqli_num_rows($deletedCol) > 0) {
    $deletedSql = ' AND deleted_at IS NULL';
}

if (isset($_POST['certificationNumber']) && $_POST['certificationNumber'] !== '') {
    $certificationNumber = iciuk_search_limit((string) $_POST['certificationNumber']);
    $fetchData = iciuk_stmt_fetch_assoc(
        $con,
        'SELECT * FROM r_certification WHERE certificationNumber = ?' . $deletedSql . ' LIMIT 1',
        's',
        [$certificationNumber]
    );
    if ($fetchData !== null) {
        $json = ['status' => true, 'message' => $fetchData];
    } else {
        $json = ['status' => false, 'message' => 'No result found'];
    }
} elseif (isset($_POST['companyName']) && $_POST['companyName'] !== '') {
    $companyName = iciuk_search_limit((string) $_POST['companyName']);
    $fetchData = iciuk_stmt_fetch_assoc(
        $con,
        'SELECT * FROM r_certification WHERE companyName = ?' . $deletedSql . ' LIMIT 1',
        's',
        [$companyName]
    );
    if ($fetchData !== null) {
        $json = ['status' => true, 'message' => $fetchData];
    } else {
        $json = ['status' => false, 'message' => 'No result found'];
    }
}

echo json_encode($json);