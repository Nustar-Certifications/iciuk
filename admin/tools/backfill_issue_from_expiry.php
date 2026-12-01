<?php
/**
 * One-time / maintenance: derive issueDate (+ surveillance) from validTill.
 * CLI: php admin/tools/backfill_issue_from_expiry.php
 * Web: admin login required.
 */

declare(strict_types=1);

$isCli = (PHP_SAPI === 'cli');

if ($isCli) {
    require_once dirname(__DIR__) . '/system/db.php';
    require_once dirname(__DIR__) . '/includes/trash_helpers.php';
    require_once dirname(__DIR__) . '/includes/certification_helpers.php';
    $link = $con;
    $includeTrash = in_array('--include-trash', $argv ?? [], true);
} else {
    require_once dirname(__DIR__) . '/includes/cert_bootstrap.php';
    if (empty($_COOKIE['adminLogin'])) {
        http_response_code(403);
        echo 'Admin login required.';
        exit;
    }
    $includeTrash = !empty($_GET['include_trash']);
}

cert_ensure_validity_years_column($link);

$stats = cert_backfill_issue_dates_from_expiry($link, 500, !$includeTrash);

$line = sprintf(
    "Issue dates from expiry: updated=%d, already correct=%d, skipped=%d%s\n",
    $stats['updated'],
    $stats['unchanged'],
    $stats['skipped'],
    $includeTrash ? ' (including trashed)' : ''
);

if ($isCli) {
    echo $line;
    exit($stats['skipped'] > 0 && $stats['updated'] === 0 ? 1 : 0);
}

header('Content-Type: text/plain; charset=utf-8');
echo $line;