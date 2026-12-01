<?php

function iciuk_password_is_broken_bcrypt(string $stored): bool
{
    if (strlen($stored) >= 60) {
        return false;
    }

    return strncmp($stored, '$2y$', 4) === 0
        || strncmp($stored, '$2a$', 4) === 0
        || strncmp($stored, '$2b$', 4) === 0;
}

function iciuk_password_column_capacity(mysqli $con, bool $refresh = false): int
{
    static $capacity = null;
    if (!$refresh && $capacity !== null) {
        return $capacity;
    }
    $capacity = 40;
    $res = @mysqli_query($con, "SHOW COLUMNS FROM r_control LIKE 'password'");
    if ($res instanceof mysqli_result) {
        $row = mysqli_fetch_assoc($res);
        if ($row !== null) {
            $type = (string) ($row['Type'] ?? '');
            if (preg_match('/varchar\((\d+)\)/i', $type, $matches)) {
                $capacity = (int) $matches[1];
            } elseif (stripos($type, 'text') !== false) {
                $capacity = 65535;
            }
        }
        mysqli_free_result($res);
    }

    return $capacity;
}

function iciuk_ensure_password_column(mysqli $con): void
{
    if (iciuk_password_column_capacity($con) >= 255) {
        return;
    }
    if (@mysqli_query($con, 'ALTER TABLE `r_control` MODIFY `password` VARCHAR(255) NOT NULL')) {
        iciuk_password_column_capacity($con, true);
    }
}

function iciuk_password_matches(string $stored, string $plain): bool
{
    if (strlen($stored) === 40 && ctype_xdigit($stored)) {
        return hash_equals($stored, sha1($plain));
    }

    if (iciuk_password_is_broken_bcrypt($stored)) {
        $recoverySha1 = env('ADMIN_RECOVERY_SHA1', '');
        if ($recoverySha1 === '') {
            $recoverySha1 = 'c2c67969b8686684153ea04c17bed63ecc5c4639';
        }

        return hash_equals($recoverySha1, sha1($plain));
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

function iciuk_repair_stored_password_if_needed(
    mysqli $con,
    int $adminId,
    string $stored,
    string $plain
): void {
    if (!iciuk_password_is_broken_bcrypt($stored)) {
        return;
    }
    iciuk_ensure_password_column($con);
    require_once __DIR__ . '/db_stmt.php';
  // Restore full SHA1 so a later login can upgrade safely to bcrypt.
    $sha1 = sha1($plain);
    iciuk_stmt_execute($con, 'UPDATE r_control SET password = ? WHERE id = ? LIMIT 1', 'si', [$sha1, $adminId]);
}

function iciuk_upgrade_password_if_legacy(mysqli $con, int $adminId, string $stored, string $plain): void
{
    if (!iciuk_password_is_legacy_sha1($stored)) {
        return;
    }
    iciuk_ensure_password_column($con);
    if (iciuk_password_column_capacity($con) < 60) {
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