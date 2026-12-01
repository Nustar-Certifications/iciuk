<?php
require_once dirname(__DIR__) . '/system/db.php';
require_once dirname(__DIR__) . '/includes/trash_helpers.php';
require_once dirname(__DIR__) . '/includes/certification_helpers.php';

$aw = trash_where_active();
$result = mysqli_query($con, "SELECT id, validTill, issueDate, validityYears FROM r_certification WHERE $aw");

$ok = 0;
$bad = 0;
$skipped = 0;

while ($row = mysqli_fetch_assoc($result)) {
    if (!cert_is_valid_expiry_date($row['validTill'])) {
        $skipped++;
        continue;
    }
    $vy = cert_resolve_validity_years_for_row($row);
    $dates = cert_derive_dates_from_expiry($row['validTill'], $vy);
    if ($dates === null) {
        $skipped++;
        continue;
    }
    if ($dates['issueDate'] === $row['issueDate']) {
        $ok++;
    } else {
        $bad++;
        if ($bad <= 5) {
            echo "Mismatch id={$row['id']} expiry={$row['validTill']} issue={$row['issueDate']} expected={$dates['issueDate']} vy=$vy\n";
        }
    }
}

echo "Verify active certs: ok=$ok bad=$bad skipped=$skipped\n";