<?php

require_once dirname(__DIR__) . '/system/db_stmt.php';

function contact_enquiry_ensure_table($link)
{
    static $done = false;
    if ($done || !$link) {
        return;
    }
    $done = true;

    if (!function_exists('trash_table_exists')) {
        require_once __DIR__ . '/trash_helpers.php';
    }

    if (trash_table_exists($link, 'r_contact_enquiry')) {
        return;
    }

    $sql = "CREATE TABLE `r_contact_enquiry` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `name` varchar(255) NOT NULL,
        `mobile` varchar(64) NOT NULL,
        `email` varchar(255) DEFAULT NULL,
        `requirement` varchar(500) DEFAULT NULL,
        `message` text DEFAULT NULL,
        `is_read` tinyint(1) NOT NULL DEFAULT 0,
        `created_at` datetime NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_created_at` (`created_at`),
        KEY `idx_is_read` (`is_read`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    try {
        mysqli_query($link, $sql);
    } catch (Throwable $e) {
        // ignore
    }
}

function contact_enquiry_has_deleted_column($link)
{
    if (!function_exists('trash_table_has_column')) {
        require_once __DIR__ . '/trash_helpers.php';
    }

    return trash_table_has_column($link, 'r_contact_enquiry', 'deleted_at');
}

function contact_enquiry_sql_where($link, $unreadOnly = false)
{
    $parts = [];
    if (contact_enquiry_has_deleted_column($link)) {
        $parts[] = trash_where_active();
    }
    if ($unreadOnly) {
        $parts[] = 'is_read = 0';
    }
    if ($parts === []) {
        return '';
    }

    return ' WHERE ' . implode(' AND ', $parts);
}

function contact_enquiry_insert($link, array $data)
{
    if (!$link) {
        return false;
    }

    contact_enquiry_ensure_table($link);

    $name = trim((string) ($data['name'] ?? ''));
    $mobile = trim((string) ($data['mobile'] ?? ''));
    if ($name === '') {
        return false;
    }
    if ($mobile === '') {
        $mobile = 'N/A';
    }

    $email = trim((string) ($data['email'] ?? ''));
    $requirement = trim((string) ($data['requirement'] ?? ''));
    $message = trim((string) ($data['message'] ?? ''));
    $createdAt = date('Y-m-d H:i:s');

    $sql = 'INSERT INTO r_contact_enquiry (name, mobile, email, requirement, message, is_read, created_at)
            VALUES (?, ?, ?, ?, ?, 0, ?)';

    $stmt = mysqli_prepare($link, $sql);
    if ($stmt === false) {
        return false;
    }

    iciuk_stmt_bind($stmt, 'ssssss', [
        $name,
        $mobile,
        $email,
        $requirement,
        $message,
        $createdAt,
    ]);

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return false;
    }

    $id = (int) mysqli_insert_id($link);
    mysqli_stmt_close($stmt);

    return $id > 0 ? $id : false;
}

function contact_enquiry_count($link, $unreadOnly = false)
{
    if (!$link) {
        return 0;
    }
    contact_enquiry_ensure_table($link);

    if (!function_exists('trash_table_exists')) {
        require_once __DIR__ . '/trash_helpers.php';
    }
    if (!trash_table_exists($link, 'r_contact_enquiry')) {
        return 0;
    }

    $sql = 'SELECT COUNT(*) AS cnt FROM r_contact_enquiry' . contact_enquiry_sql_where($link, $unreadOnly);
    $result = mysqli_query($link, $sql);
    if (!$result) {
        return 0;
    }
    $row = mysqli_fetch_assoc($result);

    return isset($row['cnt']) ? (int) $row['cnt'] : 0;
}

function contact_enquiry_list($link, $limit = 50, $offset = 0)
{
    if (!$link) {
        return [];
    }
    contact_enquiry_ensure_table($link);

    if (!function_exists('trash_table_exists')) {
        require_once __DIR__ . '/trash_helpers.php';
    }
    if (!trash_table_exists($link, 'r_contact_enquiry')) {
        return [];
    }

    $limit = max(1, min(500, (int) $limit));
    $offset = max(0, (int) $offset);

    $sql = 'SELECT * FROM r_contact_enquiry'
        . contact_enquiry_sql_where($link, false)
        . " ORDER BY created_at DESC, id DESC LIMIT $limit OFFSET $offset";
    $result = mysqli_query($link, $sql);
    if (!$result) {
        return [];
    }

    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }

    return $rows;
}

function contact_enquiry_get($link, $id)
{
    $id = (int) $id;
    if ($id <= 0 || !$link) {
        return null;
    }
    contact_enquiry_ensure_table($link);

    $sql = 'SELECT * FROM r_contact_enquiry WHERE id = ?';
    if (contact_enquiry_has_deleted_column($link)) {
        $sql .= ' AND ' . trash_where_active();
    }
    $sql .= ' LIMIT 1';

    return iciuk_stmt_fetch_assoc($link, $sql, 'i', [$id]);
}

function contact_enquiry_mark_read($link, $id)
{
    $id = (int) $id;
    if ($id <= 0 || !$link) {
        return false;
    }

    return iciuk_stmt_execute($link, 'UPDATE r_contact_enquiry SET is_read = 1 WHERE id = ?', 'i', [$id]);
}

function contact_enquiry_format_datetime($value)
{
    $value = trim((string) $value);
    if ($value === '' || $value === '0000-00-00 00:00:00') {
        return '—';
    }
    $ts = strtotime($value);

    return $ts ? date('d M Y, h:i A', $ts) : $value;
}

function contact_enquiry_build_message($contactPerson, $employees, $query)
{
    $lines = [];
    $contactPerson = trim((string) $contactPerson);
    $employees = trim((string) $employees);
    $query = trim((string) $query);

    if ($contactPerson !== '') {
        $lines[] = 'Contact person: ' . $contactPerson;
    }
    if ($employees !== '') {
        $lines[] = 'Number of employees: ' . $employees;
    }
    if ($query !== '') {
        $lines[] = 'Query: ' . $query;
    }

    return implode("\n", $lines);
}