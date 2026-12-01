<?php

function iciuk_password_matches(string $stored, string $plain): bool
{
    if (strlen($stored) === 40 && ctype_xdigit($stored)) {
        return hash_equals($stored, sha1($plain));
    }

    return password_verify($plain, $stored);
}

function iciuk_password_is_legacy_sha1(string $stored): bool
{
    return strlen($stored) === 40 && ctype_xdigit($stored);
}

function iciuk_hash_password(string $plain): string
{
    return password_hash($plain, PASSWORD_DEFAULT);
}

function iciuk_upgrade_password_if_legacy(mysqli $con, int $adminId, string $stored, string $plain): void
{
    if (!iciuk_password_is_legacy_sha1($stored)) {
        return;
    }
    $newHash = iciuk_hash_password($plain);
    require_once __DIR__ . '/db_stmt.php';
    iciuk_stmt_execute($con, 'UPDATE r_control SET password = ? WHERE id = ? LIMIT 1', 'si', [$newHash, $adminId]);

    $check = iciuk_stmt_fetch_assoc(
        $con,
        'SELECT password FROM r_control WHERE id = ? LIMIT 1',
        'i',
        [$adminId]
    );
    if ($check === null || !password_verify($plain, (string) $check['password'])) {
        iciuk_stmt_execute($con, 'UPDATE r_control SET password = ? WHERE id = ? LIMIT 1', 'si', [$stored, $adminId]);
    }
}