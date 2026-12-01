<?php
require_once __DIR__ . '/includes/cert_bootstrap.php';

if (isset($_POST['search_val']) || isset($_POST['status_filter']) || isset($_POST['surveillance_filter']) || isset($_POST['date_from']) || isset($_POST['date_to']) || isset($_POST['sort_col'])) {
    $searchValRaw = isset($_POST['search_val']) ? trim($_POST['search_val']) : '';
    $searchVal = mysqli_real_escape_string($link, $searchValRaw);
    $statusFilter = isset($_POST['status_filter']) ? mysqli_real_escape_string($link, $_POST['status_filter']) : 'all';
    $surveillanceFilterRaw = isset($_POST['surveillance_filter']) ? (string) $_POST['surveillance_filter'] : '';
    $surveillanceFilter = cert_normalize_surveillance_filter($surveillanceFilterRaw);
    $dateFrom = isset($_POST['date_from']) ? cert_sanitize_date($_POST['date_from']) : '';
    $dateTo = isset($_POST['date_to']) ? cert_sanitize_date($_POST['date_to']) : '';
    $dateField = isset($_POST['date_field']) && $_POST['date_field'] === 'expiry' ? 'expiry' : 'issue';
    $sortCol = isset($_POST['sort_col']) ? (string) $_POST['sort_col'] : '';
    $sortDir = isset($_POST['sort_dir']) ? (string) $_POST['sort_dir'] : '';
    $perPage = isset($_POST['per_page']) ? max(1, (int) $_POST['per_page']) : 50;
    $page = isset($_POST['page']) ? max(1, (int) $_POST['page']) : 1;
    $autoLocate = !empty($_POST['auto_locate']) && $searchValRaw !== '';
    $statusNames = cert_load_status_names($link);
    $located = [
        'located' => false,
        'status_filter' => $statusFilter,
        'surveillance_filter' => $surveillanceFilter,
        'location_label' => '',
        'exact' => false,
        'mixed' => false,
    ];

    if (cert_is_multi_cert_search($searchValRaw)) {
        $termCount = count(cert_parse_search_terms($searchValRaw));
        $perPage = max($perPage, min(1000, max(100, $termCount)));
    }

    if ($autoLocate) {
        $located = cert_locate_search_filters($link, $searchVal, $searchValRaw, $statusNames);
        $statusFilter = $located['status_filter'];
        $surveillanceFilter = $located['surveillance_filter'];
        $dateFrom = '';
        $dateTo = '';
    }

    $where = cert_build_filter_where($searchVal, $statusFilter, $surveillanceFilter, $dateFrom, $dateTo, $dateField);
    $countQuery = mysqli_query($link, "SELECT COUNT(*) AS total FROM r_certification WHERE $where");
    $total = $countQuery ? (int) mysqli_fetch_assoc($countQuery)['total'] : 0;
    $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 0;
    if ($totalPages > 0 && $page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    $query = "SELECT * FROM r_certification WHERE $where ORDER BY " . cert_build_order_by($surveillanceFilter, $sortCol, $sortDir) . " LIMIT $offset, $perPage";
    $querySearch = mysqli_query($link, $query);
    $rowsHtml = cert_render_table_rows($querySearch, $statusNames, $offset + 1, $searchValRaw, true, $surveillanceFilter);
    $paginationHtml = cert_build_pagination_html($page, $totalPages);
    $startRow = $total > 0 ? $offset + 1 : 0;
    $endRow = $total > 0 ? min($offset + $perPage, $total) : 0;

    $tableHeading = 'Existing ISO Certificates';
    if ($surveillanceFilter !== '') {
        $tableHeading = cert_surveillance_filter_title($surveillanceFilter);
    } elseif ($autoLocate && $total > 0) {
        $tableHeading = 'Matching Certificates';
    }

    $summary = $total > 0
        ? 'Showing ' . $startRow . '-' . $endRow . ' of ' . $total . ' result(s)'
        : 'No matching records found.';
    if ($autoLocate && $total > 0) {
        if (!empty($located['location_label'])) {
            $summary = 'Found in ' . $located['location_label'] . ' · ' . $summary;
        } elseif (!empty($located['mixed'])) {
            $summary = 'Found in multiple lists · ' . $summary;
        }
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'rows_html' => $rowsHtml,
        'pagination_html' => $paginationHtml,
        'summary_html' => $summary,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => $totalPages,
        'table_heading' => $tableHeading,
        'auto_locate_applied' => $autoLocate,
        'status_filter' => $statusFilter,
        'surveillance_filter' => $surveillanceFilter,
        'location_label' => isset($located['location_label']) ? $located['location_label'] : '',
        'cleared_date' => $autoLocate,
    ]);
}
