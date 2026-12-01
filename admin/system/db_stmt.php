<?php

function iciuk_stmt_bind(mysqli_stmt $stmt, string $types, array $params): void
{
    if ($types === '') {
        return;
    }
    $bind = [$types];
    foreach ($params as $key => $value) {
        $bind[] = &$params[$key];
    }
    mysqli_stmt_bind_param($stmt, ...$bind);
}

function iciuk_stmt_fetch_assoc(mysqli $con, string $sql, string $types, array $params): ?array
{
    $stmt = mysqli_prepare($con, $sql);
    if ($stmt === false) {
        return null;
    }
    iciuk_stmt_bind($stmt, $types, $params);
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return null;
    }
    $result = mysqli_stmt_get_result($stmt);
    $row = ($result instanceof mysqli_result) ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    return $row ?: null;
}

function iciuk_stmt_execute(mysqli $con, string $sql, string $types, array $params): bool
{
    $stmt = mysqli_prepare($con, $sql);
    if ($stmt === false) {
        return false;
    }
    iciuk_stmt_bind($stmt, $types, $params);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}

function iciuk_stmt_count(mysqli $con, string $sql, string $types, array $params): int
{
    $stmt = mysqli_prepare($con, $sql);
    if ($stmt === false) {
        return 0;
    }
    iciuk_stmt_bind($stmt, $types, $params);
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return 0;
    }
    $result = mysqli_stmt_get_result($stmt);
    $row = ($result instanceof mysqli_result) ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    return isset($row['cnt']) ? (int) $row['cnt'] : 0;
}