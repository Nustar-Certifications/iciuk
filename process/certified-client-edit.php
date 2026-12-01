<?php

require_once '../admin/system/main.php';
require_once '../admin/system/db_stmt.php';

header('Content-Type: application/json; charset=UTF-8');

$json = ['status' => false, 'message' => 'Invalid Request'];

if (isset($_POST['method']) && $_POST['method'] === 'singleDetail') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($id) {
        $data = iciuk_stmt_fetch_assoc(
            $con,
            'SELECT * FROM r_certification WHERE id = ? LIMIT 1',
            'i',
            [$id]
        );
        if ($data !== null) {
            $json = ['status' => true, 'message' => $data];
        } else {
            $json = ['status' => false, 'message' => 'no result found'];
        }
    }
}

if (isset($_POST['method']) && $_POST['method'] === 'update') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($id) {
        $certificationNumber = trim((string) ($_POST['certificationNumber'] ?? ''));
        $companyName = trim((string) ($_POST['companyName'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));
        $scheme = trim((string) ($_POST['scheme'] ?? ''));

        $dupCert = iciuk_stmt_count(
            $con,
            'SELECT COUNT(*) AS cnt FROM r_certification WHERE certificationNumber = ? AND id <> ?',
            'si',
            [$certificationNumber, $id]
        );
        if ($dupCert > 0) {
            echo json_encode(['status' => false, 'message' => $certificationNumber . ' already assign please try other']);
            exit();
        }

        $dupCompany = iciuk_stmt_count(
            $con,
            'SELECT COUNT(*) AS cnt FROM r_certification WHERE companyName = ? AND id <> ?',
            'si',
            [$companyName, $id]
        );
        if ($dupCompany > 0) {
            echo json_encode(['status' => false, 'message' => $companyName . ' already assign please try other']);
            exit();
        }

        $validTill = '';
        if (!empty($_POST['validTill'])) {
            $parts = explode('/', (string) $_POST['validTill']);
            if (count($parts) === 3) {
                $validTill = $parts[2] . '-' . $parts[1] . '-' . $parts[0];
            }
        }

        $updatedOn = date('Y-m-d H:i:s');
        $ok = iciuk_stmt_execute(
            $con,
            'UPDATE r_certification SET certificationNumber = ?, companyName = ?, address = ?, scheme = ?, validTill = ?, updatedOn = ? WHERE id = ?',
            'ssssssi',
            [$certificationNumber, $companyName, $address, $scheme, $validTill, $updatedOn, $id]
        );
        $json = $ok
            ? ['status' => true, 'message' => 'Certification updated, Thank you for update certification']
            : ['status' => false, 'message' => 'something went wromg please try later'];
    }
}

if (isset($_POST['method']) && $_POST['method'] === 'delete') {
    $id = filter_var($_POST['cId'] ?? null, FILTER_VALIDATE_INT);
    if ($id) {
        $ok = iciuk_stmt_execute($con, 'DELETE FROM r_certification WHERE id = ?', 'i', [$id]);
        $json = $ok
            ? ['status' => true, 'message' => $id . ' has been deleted']
            : ['status' => false, 'message' => 'Something went wrong please try later'];
    } else {
        $json = ['status' => false, 'message' => 'Invalid Delete Request'];
    }
}

echo json_encode($json);