<?php

function iciuk_cert_ensure_schema($link)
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

    $columns = [
        'issueDate' => 'DATE NULL DEFAULT NULL',
        'validityYears' => 'TINYINT(1) NOT NULL DEFAULT 3',
        'surveillance1Date' => 'DATE NULL DEFAULT NULL',
        'surveillance2Date' => 'DATE NULL DEFAULT NULL',
        'surveillance1Done' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'surveillance2Done' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'surveillance1DoneDate' => 'DATE NULL DEFAULT NULL',
        'surveillance2DoneDate' => 'DATE NULL DEFAULT NULL',
        'surveillanceNotConducted' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'surveillanceNotConductedDate' => 'DATE NULL DEFAULT NULL',
        'deleted_at' => 'DATETIME NULL DEFAULT NULL',
        'deleted_by' => 'INT NULL DEFAULT NULL',
    ];

    foreach ($columns as $column => $definition) {
        trash_add_column_if_missing($link, 'r_certification', $column, $definition);
    }

}
