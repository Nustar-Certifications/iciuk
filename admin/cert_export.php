<?php
require_once __DIR__ . '/includes/cert_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$format = isset($_POST['format']) ? trim($_POST['format']) : 'excel';
$ids = isset($_POST['ids']) ? (array) $_POST['ids'] : [];
$rows = cert_fetch_rows_by_ids($link, $ids);
$statusNames = cert_load_status_names($link);

if (empty($rows)) {
    http_response_code(400);
    exit('No records selected for export.');
}

$exportRows = [];
foreach ($rows as $row) {
    $exportRows[] = cert_row_to_export_array($row, $statusNames);
}

if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['rows' => $exportRows]);
    exit;
}

$filename = 'certifications_' . date('Y-m-d_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

fputcsv($output, [
    'Company Name',
    'Certificate Number',
    'Address',
    'Scheme',
    'Issue Date',
    'Expiry Date',
    'Status',
]);

foreach ($exportRows as $row) {
    fputcsv($output, [
        $row['companyName'],
        $row['certificationNumber'],
        $row['address'],
        $row['scheme'],
        $row['issueDate'],
        $row['expiryDate'],
        $row['status'],
    ]);
}

fclose($output);
exit;
