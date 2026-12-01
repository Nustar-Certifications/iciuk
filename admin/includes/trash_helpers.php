<?php

function trash_get_entities()
{
    return [
        'certification' => [
            'table' => 'r_certification',
            'label' => 'ISO Certificates',
            'label_single' => 'ISO Certificate',
            'title_column' => 'companyName',
            'subtitle_column' => 'certificationNumber',
        ],
    ];
}

function trash_get_entity($key)
{
    $entities = trash_get_entities();
    return isset($entities[$key]) ? $entities[$key] : null;
}

function trash_table_has_column($link, $table, $column)
{
    $table = mysqli_real_escape_string($link, $table);
    $column = mysqli_real_escape_string($link, $column);
    try {
        $result = mysqli_query($link, "SHOW COLUMNS FROM `$table` LIKE '$column'");
        return $result && mysqli_num_rows($result) > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function trash_add_column_if_missing($link, $table, $column, $definition)
{
    if (trash_table_has_column($link, $table, $column)) {
        return true;
    }

    try {
        return (bool) mysqli_query($link, "ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    } catch (mysqli_sql_exception $e) {
        return false;
    }
}

function trash_table_exists($link, $table)
{
    $table = mysqli_real_escape_string($link, $table);
    try {
        $result = mysqli_query($link, "SHOW TABLES LIKE '$table'");
        return $result && mysqli_num_rows($result) > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function trash_ensure_columns($link)
{
    static $done = false;
    if ($done || !$link) {
        return;
    }
    $done = true;

    try {
        mysqli_query($link, "SET SESSION sql_mode = ''");
    } catch (Throwable $e) {
        // ignore
    }

    foreach (trash_get_entities() as $entity) {
        $table = $entity['table'];
        if (!trash_table_exists($link, $table)) {
            continue;
        }
        trash_add_column_if_missing($link, $table, 'deleted_at', 'DATETIME NULL DEFAULT NULL');
        trash_add_column_if_missing($link, $table, 'deleted_by', 'INT NULL DEFAULT NULL');
    }
}

function trash_where_active()
{
    return 'deleted_at IS NULL';
}

function trash_where_deleted()
{
    return 'deleted_at IS NOT NULL';
}

function trash_get_user_id()
{
    if (!empty($_SESSION['admin_id'])) {
        return (int) $_SESSION['admin_id'];
    }
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
}

function trash_soft_delete($link, $entityKey, $id)
{
    $entity = trash_get_entity($entityKey);
    if (!$entity) {
        return false;
    }

    $id = (int) $id;
    if ($id <= 0) {
        return false;
    }

    $table = $entity['table'];
    $userId = trash_get_user_id();
    $query = "UPDATE `$table` SET deleted_at=NOW(), deleted_by=$userId WHERE id=$id AND deleted_at IS NULL";

    return (bool) mysqli_query($link, $query);
}

function trash_soft_delete_bulk($link, $entityKey, $ids)
{
    $entity = trash_get_entity($entityKey);
    if (!$entity) {
        return 0;
    }

    $ids = array_values(array_filter(array_map('intval', (array) $ids)));
    if (empty($ids)) {
        return 0;
    }

    $table = $entity['table'];
    $userId = trash_get_user_id();
    $idList = implode(',', $ids);
    $query = "UPDATE `$table` SET deleted_at=NOW(), deleted_by=$userId WHERE id IN ($idList) AND deleted_at IS NULL";

    if (mysqli_query($link, $query)) {
        return mysqli_affected_rows($link);
    }

    return 0;
}

function trash_restore($link, $entityKey, $id)
{
    $entity = trash_get_entity($entityKey);
    if (!$entity) {
        return false;
    }

    $id = (int) $id;
    if ($id <= 0) {
        return false;
    }

    $table = $entity['table'];
    $query = "UPDATE `$table` SET deleted_at=NULL, deleted_by=NULL WHERE id=$id AND deleted_at IS NOT NULL";

    $ok = (bool) mysqli_query($link, $query);
    if ($ok && $entityKey === 'certification' && function_exists('cert_after_restore_from_trash')) {
        cert_after_restore_from_trash($link, $id);
    }

    return $ok;
}

function trash_force_delete($link, $entityKey, $id)
{
    $entity = trash_get_entity($entityKey);
    if (!$entity) {
        return false;
    }

    $id = (int) $id;
    if ($id <= 0) {
        return false;
    }

    $table = $entity['table'];
    $query = "DELETE FROM `$table` WHERE id=$id AND deleted_at IS NOT NULL";

    return (bool) mysqli_query($link, $query);
}

function trash_list_items($link, $entityKey, $limit = 100, $offset = 0)
{
    $entity = trash_get_entity($entityKey);
    if (!$entity || !trash_table_exists($link, $entity['table'])) {
        return [];
    }

    $table = $entity['table'];
    $limit = max(1, (int) $limit);
    $offset = max(0, (int) $offset);
    $result = mysqli_query(
        $link,
        "SELECT * FROM `$table` WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC, id DESC LIMIT $offset, $limit"
    );
    $rows = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function trash_count($link, $entityKey)
{
    $entity = trash_get_entity($entityKey);
    if (!$entity || !trash_table_exists($link, $entity['table'])) {
        return 0;
    }
    $table = $entity['table'];
    $result = mysqli_query($link, "SELECT COUNT(*) AS cnt FROM `$table` WHERE deleted_at IS NOT NULL");
    $row = $result ? mysqli_fetch_assoc($result) : null;
    return $row ? (int) $row['cnt'] : 0;
}

function trash_item_title($entityKey, $row)
{
    $entity = trash_get_entity($entityKey);
    if (!$entity || empty($entity['title_column'])) {
        return 'Item #' . (isset($row['id']) ? (int) $row['id'] : 0);
    }
    $col = $entity['title_column'];
    return isset($row[$col]) ? (string) $row[$col] : '';
}

function trash_item_subtitle($entityKey, $row)
{
    $entity = trash_get_entity($entityKey);
    if (!$entity || empty($entity['subtitle_column'])) {
        return '';
    }
    $col = $entity['subtitle_column'];
    return isset($row[$col]) ? (string) $row[$col] : '';
}

function trash_format_deleted_at($datetime)
{
    if (empty($datetime) || $datetime === '0000-00-00 00:00:00') {
        return '-';
    }
    $ts = strtotime($datetime);
    return $ts ? date('d/m/Y H:i', $ts) : '-';
}
