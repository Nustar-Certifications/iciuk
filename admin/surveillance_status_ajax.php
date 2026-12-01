<?php
require_once __DIR__ . '/includes/cert_bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Invalid request method.']);
    exit;
}

$certId = isset($_POST['cert_id']) ? (int) $_POST['cert_id'] : 0;
$status = isset($_POST['status']) ? trim((string) $_POST['status']) : '';
$doneDate = isset($_POST['done_date']) ? trim((string) $_POST['done_date']) : null;

$result = cert_update_surveillance_status($link, $certId, $status, $doneDate);
if (empty($result['ok'])) {
    http_response_code(400);
}

echo json_encode($result);
