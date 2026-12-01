<?php

function cert_add_months($date, $months)
{
    $dt = new DateTime($date);
    $day = (int) $dt->format('j');
    $dt->modify('first day of this month');
    $dt->modify(sprintf('%+d months', (int) $months));
    $lastDay = (int) $dt->format('t');
    $dt->setDate((int) $dt->format('Y'), (int) $dt->format('n'), min($day, $lastDay));
    return $dt->format('Y-m-d');
}

function cert_surveillance1_offset_months()
{
    // 1st surveillance = 2 months before the 1-year anniversary (issue + 10 months).
    // Example: 08/09/2025 → 08/07/2026
    return 10;
}

function cert_surveillance2_offset_months()
{
    // 2nd surveillance = 2 months before the 2-year anniversary (issue + 22 months).
    return 22;
}

function cert_surveillance2_gap_months()
{
    return 12;
}

function cert_recertification_lead_months()
{
    // Follow-up 1 month before the 3-year (36-month) cycle ends (issue + 35 months).
    return 35;
}

function cert_calculate_recertification_followup_date($issueDate)
{
    if (empty($issueDate) || $issueDate === '0000-00-00') {
        return null;
    }

    return cert_add_months($issueDate, cert_recertification_lead_months());
}

function cert_is_recertification_due($row, $today = null)
{
    $today = $today ?: date('Y-m-d');
    if (cert_get_validity_years($row) === 1) {
        return false;
    }
    if (!cert_certificate_is_currently_valid($row, $today)) {
        return false;
    }

    $followUp = cert_calculate_recertification_followup_date($row['issueDate'] ?? '');
    if ($followUp === null) {
        return false;
    }

    return $followUp <= $today;
}

function cert_calculate_expiry_date($issueDate, $validityYears = 3)
{
    $validityYears = (int) $validityYears;
    if ($validityYears < 1) {
        $validityYears = 3;
    }

    $dt = new DateTime($issueDate);
    $dt->modify(sprintf('+%d years', $validityYears));
    $dt->modify('-1 day');
    return $dt->format('Y-m-d');
}

function cert_detect_validity_years($issueDate, $expiryDate)
{
    if (empty($issueDate) || empty($expiryDate) || $expiryDate === '0000-00-00') {
        return 3;
    }

    try {
        if (cert_calculate_expiry_date($issueDate, 1) === $expiryDate) {
            return 1;
        }
    } catch (Exception $e) {
        // fall through to default
    }

    return 3;
}

function cert_get_validity_years($row)
{
    if (isset($row['validityYears']) && (int) $row['validityYears'] === 1) {
        return 1;
    }

    if (!empty($row['issueDate']) && !empty($row['validTill'])) {
        return cert_detect_validity_years($row['issueDate'], $row['validTill']);
    }

    return 3;
}

function cert_ensure_validity_years_column($link)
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

    if (function_exists('trash_table_has_column') && trash_table_has_column($link, 'r_certification', 'validityYears')) {
        return;
    }

    if (function_exists('trash_add_column_if_missing')) {
        trash_add_column_if_missing(
            $link,
            'r_certification',
            'validityYears',
            'TINYINT(1) NOT NULL DEFAULT 3 AFTER validTill'
        );
        return;
    }

    $check = mysqli_query($link, "SHOW COLUMNS FROM `r_certification` LIKE 'validityYears'");
    if ($check && mysqli_num_rows($check) > 0) {
        return;
    }

    mysqli_query(
        $link,
        "ALTER TABLE `r_certification`
         ADD COLUMN `validityYears` TINYINT(1) NOT NULL DEFAULT 3 AFTER validTill"
    );
}

function cert_calculate_issue_from_expiry($expiryDate, $validityYears = 3)
{
    $validityYears = (int) $validityYears;
    if ($validityYears !== 1) {
        $validityYears = 3;
    }

    $dt = new DateTime($expiryDate);
    $dt->modify('+1 day');
    $dt->modify(sprintf('-%d years', $validityYears));
    return $dt->format('Y-m-d');
}

function cert_is_valid_expiry_date($date)
{
    if (empty($date) || $date === '0000-00-00') {
        return false;
    }

    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return false;
    }

    $year = (int) date('Y', $timestamp);
    return $year >= 2020 && $year <= 2035;
}

function cert_derive_dates_from_expiry($expiryDate, $validityYears = 3)
{
    if (!cert_is_valid_expiry_date($expiryDate)) {
        return null;
    }

    $validityYears = cert_normalize_validity_years($validityYears);
    $issueDate = cert_calculate_issue_from_expiry($expiryDate, $validityYears);

    $surveillance1Date = null;
    $surveillance2Date = null;
    if ($validityYears === 3) {
        $surveillance1Date = cert_calculate_surveillance1_date($issueDate);
        $surveillance2Date = cert_calculate_surveillance2_date($issueDate);
    }

    return [
        'issueDate' => $issueDate,
        'surveillance1Date' => $surveillance1Date,
        'surveillance2Date' => $surveillance2Date,
        'validityYears' => $validityYears,
    ];
}

function cert_normalize_validity_years($validityYears)
{
    return (int) $validityYears === 1 ? 1 : 3;
}

function cert_resolve_validity_years_for_row(array $row)
{
    if (isset($row['validityYears']) && (int) $row['validityYears'] === 1) {
        return 1;
    }
    if (isset($row['validityYears']) && (int) $row['validityYears'] === 3) {
        return 3;
    }

    if (!empty($row['issueDate']) && $row['issueDate'] !== '0000-00-00'
        && !empty($row['validTill']) && $row['validTill'] !== '0000-00-00') {
        return cert_detect_validity_years($row['issueDate'], $row['validTill']);
    }

    return 3;
}

function cert_sync_certificate_surveillance_dates($link, $certId, $validTill, $preserveDoneFlags = true, $validityYears = null)
{
  cert_ensure_validity_years_column($link);

  $certId = (int) $certId;
  if ($validityYears === null) {
    $rowResult = mysqli_query($link, "SELECT validityYears, issueDate, validTill FROM r_certification WHERE id=$certId LIMIT 1");
    $row = $rowResult ? mysqli_fetch_assoc($rowResult) : null;
    $validityYears = $row ? cert_resolve_validity_years_for_row($row) : 3;
  } else {
    $validityYears = cert_normalize_validity_years($validityYears);
  }

  $dates = cert_derive_dates_from_expiry($validTill, $validityYears);
  if ($dates === null) {
    return false;
  }

  $issueDate = mysqli_real_escape_string($link, $dates['issueDate']);
  $validityYearsSql = (int) $dates['validityYears'];

  if ($validityYearsSql === 1) {
    if ($preserveDoneFlags) {
      $query = "UPDATE r_certification SET
            issueDate='$issueDate',
            validityYears=$validityYearsSql,
            surveillance1Date=NULL,
            surveillance2Date=NULL
            WHERE id=$certId";
    } else {
      $query = "UPDATE r_certification SET
            issueDate='$issueDate',
            validityYears=$validityYearsSql,
            surveillance1Date=NULL,
            surveillance2Date=NULL,
            surveillance1Done=0,
            surveillance2Done=0,
            surveillance1DoneDate=NULL,
            surveillance2DoneDate=NULL
            WHERE id=$certId";
    }
  } else {
    $surveillance1Date = mysqli_real_escape_string($link, $dates['surveillance1Date']);
    $surveillance2Date = mysqli_real_escape_string($link, $dates['surveillance2Date']);

    if ($preserveDoneFlags) {
      $query = "UPDATE r_certification SET
            issueDate='$issueDate',
            validityYears=$validityYearsSql,
            surveillance1Date='$surveillance1Date',
            surveillance2Date='$surveillance2Date'
            WHERE id=$certId";
    } else {
      $query = "UPDATE r_certification SET
            issueDate='$issueDate',
            validityYears=$validityYearsSql,
            surveillance1Date='$surveillance1Date',
            surveillance2Date='$surveillance2Date',
            surveillance1Done=0,
            surveillance2Done=0,
            surveillance1DoneDate=NULL,
            surveillance2DoneDate=NULL
            WHERE id=$certId";
    }
  }

  return (bool) mysqli_query($link, $query);
}

/**
 * Set issue (and surveillance for 3-year certs) from validTill for every matching row.
 * Expiry is treated as source of truth: issue = validTill + 1 day − validity years.
 */
function cert_backfill_issue_dates_from_expiry($link, $batchSize = 500, $activeOnly = true)
{
  cert_ensure_validity_years_column($link);
  $batchSize = max(1, (int) $batchSize);
  $activeWhere = $activeOnly && function_exists('trash_where_active') ? trash_where_active() : '1=1';

  $updated = 0;
  $skipped = 0;
  $unchanged = 0;
  $lastId = 0;

  while (true) {
    $result = mysqli_query($link, "
            SELECT id, validTill, validityYears, issueDate,
                   surveillance1Date, surveillance2Date
            FROM r_certification
            WHERE id > $lastId AND $activeWhere
            ORDER BY id ASC
            LIMIT $batchSize
        ");

    if (!$result || mysqli_num_rows($result) === 0) {
      break;
    }

    while ($row = mysqli_fetch_assoc($result)) {
      $lastId = (int) $row['id'];

      if (!cert_is_valid_expiry_date($row['validTill'])) {
        $skipped++;
        continue;
      }

      $validityYears = cert_resolve_validity_years_for_row($row);
      $dates = cert_derive_dates_from_expiry($row['validTill'], $validityYears);
      if ($dates === null) {
        $skipped++;
        continue;
      }

      $expectedExpiry = cert_calculate_expiry_date($dates['issueDate'], $validityYears);
      if ($expectedExpiry !== $row['validTill']) {
        $skipped++;
        continue;
      }

      $issueSame = ($row['issueDate'] ?? '') === $dates['issueDate'];
      $surv1Same = $validityYears === 1
          || (($row['surveillance1Date'] ?? '') === $dates['surveillance1Date']
              && ($row['surveillance2Date'] ?? '') === $dates['surveillance2Date']);

      if ($issueSame && $surv1Same) {
        $unchanged++;
        continue;
      }

      if (cert_sync_certificate_surveillance_dates($link, $lastId, $row['validTill'], true, $validityYears)) {
        $updated++;
      } else {
        $skipped++;
      }
    }
  }

  return [
    'updated' => $updated,
    'unchanged' => $unchanged,
    'skipped' => $skipped,
  ];
}

function cert_ensure_surveillance_dates($link, $batchSize = 500)
{
    cert_ensure_validity_years_column($link);
    $batchSize = max(1, (int) $batchSize);
    $result = mysqli_query($link, "
        SELECT id, validTill
        FROM r_certification
        WHERE (issueDate IS NULL OR issueDate = '0000-00-00'
            OR surveillance1Date IS NULL OR surveillance1Date = '0000-00-00'
            OR surveillance2Date IS NULL OR surveillance2Date = '0000-00-00')
          AND validTill IS NOT NULL
          AND validTill <> '0000-00-00'
          AND validTill >= '2020-01-01'
          AND validTill < '2036-01-01'
          AND IFNULL(validityYears, 3) <> 1
        LIMIT $batchSize
    ");

    if (!$result) {
        return ['updated' => 0, 'remaining' => 0];
    }

    $updated = 0;
    while ($row = mysqli_fetch_assoc($result)) {
        if (cert_sync_certificate_surveillance_dates($link, $row['id'], $row['validTill'])) {
            $updated++;
        }
    }

    $remainingResult = mysqli_query($link, "
        SELECT COUNT(*) AS cnt
        FROM r_certification
        WHERE (issueDate IS NULL OR issueDate = '0000-00-00'
            OR surveillance1Date IS NULL OR surveillance1Date = '0000-00-00'
            OR surveillance2Date IS NULL OR surveillance2Date = '0000-00-00')
          AND validTill IS NOT NULL
          AND validTill <> '0000-00-00'
          AND validTill >= '2020-01-01'
          AND validTill < '2036-01-01'
          AND IFNULL(validityYears, 3) <> 1
    ");
    $remaining = $remainingResult ? (int) mysqli_fetch_assoc($remainingResult)['cnt'] : 0;

    return ['updated' => $updated, 'remaining' => $remaining];
}

function cert_backfill_all_surveillance_dates($link, $batchSize = 1000)
{
    $batchSize = max(1, (int) $batchSize);
    $updated = 0;
    $skipped = 0;
    $lastId = 0;

    while (true) {
        $result = mysqli_query($link, "
            SELECT id, validTill, issueDate
            FROM r_certification
            WHERE id > $lastId
            ORDER BY id ASC
            LIMIT $batchSize
        ");

        if (!$result || mysqli_num_rows($result) === 0) {
            break;
        }

        while ($row = mysqli_fetch_assoc($result)) {
            $lastId = (int) $row['id'];
            if (!empty($row['issueDate']) && $row['issueDate'] !== '0000-00-00') {
                if (cert_sync_certificate_surveillance_from_issue($link, $row['id'], $row['issueDate'])) {
                    $updated++;
                } else {
                    $skipped++;
                }
                continue;
            }
            if (cert_sync_certificate_surveillance_dates($link, $row['id'], $row['validTill'])) {
                $updated++;
            } else {
                $skipped++;
            }
        }
    }

    return ['updated' => $updated, 'skipped' => $skipped];
}

function cert_calculate_surveillance1_date($issueDate)
{
    return cert_add_months($issueDate, cert_surveillance1_offset_months());
}

function cert_calculate_surveillance2_date($issueDate)
{
    return cert_add_months($issueDate, cert_surveillance2_offset_months());
}

function cert_sql_current_certificate($today)
{
    $today = preg_replace('/[^0-9\-]/', '', (string) $today);
    return "issueDate IS NOT NULL AND issueDate <> '0000-00-00' AND issueDate >= '2020-01-01'"
        . " AND validTill IS NOT NULL AND validTill <> '0000-00-00' AND validTill >= '$today'"
        . " AND IFNULL(surveillanceNotConducted,0)=0";
}

function cert_sync_certificate_surveillance_from_issue($link, $certId, $issueDate)
{
    if (empty($issueDate) || $issueDate === '0000-00-00') {
        return false;
    }

    try {
        $surveillance1Date = cert_calculate_surveillance1_date($issueDate);
        $surveillance2Date = cert_calculate_surveillance2_date($issueDate);
    } catch (Exception $e) {
        return false;
    }

    $certId = (int) $certId;
    $surveillance1Date = mysqli_real_escape_string($link, $surveillance1Date);
    $surveillance2Date = mysqli_real_escape_string($link, $surveillance2Date);

    $query = "UPDATE r_certification SET
        surveillance1Date='$surveillance1Date',
        surveillance2Date='$surveillance2Date'
        WHERE id=$certId";

    return (bool) mysqli_query($link, $query);
}

function cert_realign_surveillance_dates($link, $batchSize = 500)
{
    cert_ensure_validity_years_column($link);
    $batchSize = max(1, (int) $batchSize);
    $offset1 = (int) cert_surveillance1_offset_months();
    $offset2 = (int) cert_surveillance2_offset_months();

    $result = mysqli_query($link, "
        SELECT id, issueDate, surveillance1Date, surveillance2Date
        FROM r_certification
        WHERE issueDate IS NOT NULL
          AND issueDate <> '0000-00-00'
          AND issueDate >= '2020-01-01'
          AND IFNULL(validityYears, 3) <> 1
          AND (
            surveillance1Date IS NULL OR surveillance1Date = '0000-00-00'
            OR surveillance2Date IS NULL OR surveillance2Date = '0000-00-00'
            OR surveillance1Date <> DATE_ADD(issueDate, INTERVAL $offset1 MONTH)
            OR surveillance2Date <> DATE_ADD(issueDate, INTERVAL $offset2 MONTH)
          )
        LIMIT $batchSize
    ");

    if (!$result) {
        return 0;
    }

    $updated = 0;
    while ($row = mysqli_fetch_assoc($result)) {
        try {
            $surv1 = cert_calculate_surveillance1_date($row['issueDate']);
            $surv2 = cert_calculate_surveillance2_date($row['issueDate']);
        } catch (Exception $e) {
            continue;
        }
        if ($row['surveillance1Date'] === $surv1 && $row['surveillance2Date'] === $surv2) {
            continue;
        }
        if (cert_sync_certificate_surveillance_from_issue($link, $row['id'], $row['issueDate'])) {
            $updated++;
        }
    }

    return $updated;
}

function cert_format_date($date)
{
    if (!function_exists('icv_format_date')) {
        $dateHelpers = __DIR__ . '/date_helpers.php';
        if (is_file($dateHelpers)) {
            require_once $dateHelpers;
        }
    }

    return function_exists('icv_format_date') ? icv_format_date($date, '-') : '-';
}

function cert_ensure_surveillance_done_date_columns($link)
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
        'surveillance1DoneDate' => 'DATE NULL AFTER surveillance2Done',
        'surveillance2DoneDate' => 'DATE NULL AFTER surveillance1DoneDate',
    ];

    foreach ($columns as $column => $definition) {
        if (function_exists('trash_table_has_column') && trash_table_has_column($link, 'r_certification', $column)) {
            continue;
        }

        if (function_exists('trash_add_column_if_missing')) {
            trash_add_column_if_missing($link, 'r_certification', $column, $definition);
            continue;
        }

        $check = mysqli_query($link, "SHOW COLUMNS FROM `r_certification` LIKE '$column'");
        if ($check && mysqli_num_rows($check) > 0) {
            continue;
        }

        mysqli_query(
            $link,
            "ALTER TABLE `r_certification` ADD COLUMN `$column` $definition"
        );
    }
}

function cert_backfill_surveillance_done_dates($link, $batchSize = 200)
{
    cert_ensure_surveillance_done_date_columns($link);
    $batchSize = max(1, (int) $batchSize);

    $queries = [
        "UPDATE r_certification
            SET surveillance1DoneDate = IFNULL(NULLIF(surveillance1DoneDate, '0000-00-00'), DATE(updatedOn))
            WHERE surveillance1Done = 1
              AND (surveillance1DoneDate IS NULL OR surveillance1DoneDate = '0000-00-00')
            LIMIT $batchSize",
        "UPDATE r_certification
            SET surveillance2DoneDate = IFNULL(NULLIF(surveillance2DoneDate, '0000-00-00'), DATE(updatedOn))
            WHERE surveillance2Done = 1
              AND (surveillance2DoneDate IS NULL OR surveillance2DoneDate = '0000-00-00')
            LIMIT $batchSize",
    ];

    foreach ($queries as $query) {
        mysqli_query($link, $query);
    }
}

function cert_ensure_surveillance_not_conducted_column($link)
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
        'surveillanceNotConducted' => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER surveillance2DoneDate',
        'surveillanceNotConductedDate' => 'DATE NULL AFTER surveillanceNotConducted',
    ];

    foreach ($columns as $column => $definition) {
        if (function_exists('trash_table_has_column') && trash_table_has_column($link, 'r_certification', $column)) {
            continue;
        }

        if (function_exists('trash_add_column_if_missing')) {
            trash_add_column_if_missing($link, 'r_certification', $column, $definition);
            continue;
        }

        $check = mysqli_query($link, "SHOW COLUMNS FROM `r_certification` LIKE '$column'");
        if ($check && mysqli_num_rows($check) > 0) {
            continue;
        }

        mysqli_query(
            $link,
            "ALTER TABLE `r_certification` ADD COLUMN `$column` $definition"
        );
    }
}

function cert_backfill_surveillance_not_conducted_dates($link, $batchSize = 200)
{
    cert_ensure_surveillance_not_conducted_column($link);
    $batchSize = max(1, (int) $batchSize);

    mysqli_query(
        $link,
        "UPDATE r_certification
            SET surveillanceNotConductedDate = IFNULL(NULLIF(surveillanceNotConductedDate, '0000-00-00'), DATE(updatedOn))
            WHERE IFNULL(surveillanceNotConducted, 0) = 1
              AND (surveillanceNotConductedDate IS NULL OR surveillanceNotConductedDate = '0000-00-00')
            LIMIT $batchSize"
    );
}

function cert_not_conducted_trash_grace_months()
{
    return 3;
}

function cert_sql_not_conducted_effective_date_expr()
{
    return "IFNULL(NULLIF(surveillanceNotConductedDate, '0000-00-00'), DATE(updatedOn))";
}

function cert_sql_not_conducted_trash_due($today = null)
{
    $today = $today ?: date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $today)) {
        $today = date('Y-m-d');
    }

    $months = (int) cert_not_conducted_trash_grace_months();
    $effective = cert_sql_not_conducted_effective_date_expr();

    return "($effective IS NOT NULL AND $effective <> '0000-00-00'"
        . " AND DATE_ADD($effective, INTERVAL $months MONTH) <= '$today')";
}

/**
 * Soft-delete Not Conducted certificates after the grace period from surveillanceNotConductedDate.
 */
function cert_auto_trash_not_conducted_certificates($link, $batchSize = 200)
{
    cert_ensure_surveillance_not_conducted_column($link);
    $batchSize = max(1, (int) $batchSize);
    $activeWhere = function_exists('trash_where_active') ? trash_where_active() : 'deleted_at IS NULL';
    $dueCondition = cert_sql_not_conducted_trash_due();

    $query = "UPDATE r_certification
        SET deleted_at = NOW(), deleted_by = 0
        WHERE $activeWhere
          AND IFNULL(surveillanceNotConducted, 0) = 1
          AND $dueCondition
        LIMIT $batchSize";

    if (!mysqli_query($link, $query)) {
        return 0;
    }

    return (int) mysqli_affected_rows($link);
}

/**
 * After restoring an ISO certificate from Trash Bin: if it is still Not Conducted
 * and past the auto-trash grace period, reset the not-conducted date so it returns
 * to the Not Conducted list instead of being immediately soft-deleted again on the
 * next admin page load (cert_auto_trash_not_conducted_certificates).
 */
function cert_after_restore_from_trash($link, $certId)
{
    cert_ensure_surveillance_not_conducted_column($link);
    $certId = (int) $certId;
    if ($certId <= 0) {
        return;
    }

    $dueCondition = cert_sql_not_conducted_trash_due();
    $query = "UPDATE r_certification
        SET surveillanceNotConductedDate = CURDATE(), updatedOn = NOW()
        WHERE id = $certId
          AND deleted_at IS NULL
          AND IFNULL(surveillanceNotConducted, 0) = 1
          AND $dueCondition";

    mysqli_query($link, $query);
}

function cert_public_cancelled_message()
{
    return 'This certificate is cancelled due to non compliance. Please contact info@icvassessments.com';
}

function cert_is_surveillance_not_conducted($row)
{
    return !empty($row['surveillanceNotConducted']);
}

function cert_get_surveillance_select_value($row)
{
    if (cert_is_surveillance_not_conducted($row)) {
        return 'not_conducted';
    }
    if (!empty($row['surveillance2Done'])) {
        return 'surv2_done';
    }
    if (!empty($row['surveillance1Done'])) {
        return 'surv1_done';
    }
    return 'active';
}

function cert_certificate_is_currently_valid($row, $today = null)
{
    $today = $today ?: date('Y-m-d');
    if (empty($row['issueDate']) || $row['issueDate'] === '0000-00-00' || $row['issueDate'] < '2020-01-01') {
        return false;
    }
    if (empty($row['validTill']) || $row['validTill'] === '0000-00-00' || $row['validTill'] < $today) {
        return false;
    }
    return true;
}

function cert_is_surveillance1_due($row, $today = null)
{
    $today = $today ?: date('Y-m-d');
    if (cert_is_surveillance_not_conducted($row) || !empty($row['surveillance1Done'])) {
        return false;
    }
    if (!cert_certificate_is_currently_valid($row, $today)) {
        return false;
    }
    if (empty($row['surveillance1Date']) || $row['surveillance1Date'] === '0000-00-00' || $row['surveillance1Date'] > $today) {
        return false;
    }
    return true;
}

function cert_is_surveillance2_due($row, $today = null)
{
    $today = $today ?: date('Y-m-d');
    if (cert_is_surveillance_not_conducted($row) || empty($row['surveillance1Done']) || !empty($row['surveillance2Done'])) {
        return false;
    }
    if (!cert_certificate_is_currently_valid($row, $today)) {
        return false;
    }
    return !empty($row['surveillance2Date']) && $row['surveillance2Date'] !== '0000-00-00' && $row['surveillance2Date'] <= $today;
}

function cert_get_surveillance_status($row)
{
    if (cert_is_surveillance_not_conducted($row)) {
        return 'Not Conducted';
    }

    $today = date('Y-m-d');

    if (!empty($row['surveillance2Done'])) {
        return '2nd Surveillance Done';
    }

    if (!empty($row['surveillance1Done'])) {
        if (cert_is_surveillance2_due($row, $today)) {
            return '2nd Surveillance Due';
        }
        return 'Surveillance 1st Done';
    }

    if (cert_is_surveillance1_due($row, $today)) {
        return 'Due Surveillance 1st';
    }

    return 'Active';
}

function cert_surveillance_badge_class($status)
{
    switch ($status) {
        case 'Due Surveillance 1st':
            return 'label-warning';
        case '2nd Surveillance Due':
            return 'label-danger';
        case 'Surveillance 1st Done':
            return 'label-info';
        case '2nd Surveillance Done':
            return 'label-success';
        case 'Not Conducted':
            return 'label-danger';
        default:
            return 'label-default';
    }
}

function cert_has_surveillance_done_date($date)
{
    return !empty($date) && $date !== '0000-00-00';
}

function cert_format_surveillance_done_date($date)
{
    if (!cert_has_surveillance_done_date($date)) {
        return '';
    }

    $formatted = cert_format_date($date);
    return $formatted === '-' ? '' : $formatted;
}

function cert_render_surveillance_done_dates($row)
{
    $lines = [];

    if (!empty($row['surveillance1Done'])) {
        $date = cert_format_surveillance_done_date(isset($row['surveillance1DoneDate']) ? $row['surveillance1DoneDate'] : '');
        if ($date !== '') {
            $lines[] = '<span class="cert-surv-done-date cert-surv-done-date--1st" title="Surveillance 1st done on this date">Surveillance 1st Done: '
                . htmlspecialchars($date, ENT_QUOTES, 'UTF-8') . '</span>';
        }
    }

    if (!empty($row['surveillance2Done'])) {
        $date = cert_format_surveillance_done_date(isset($row['surveillance2DoneDate']) ? $row['surveillance2DoneDate'] : '');
        if ($date !== '') {
            $lines[] = '<span class="cert-surv-done-date cert-surv-done-date--2nd" title="2nd Surveillance done on this date">2nd Done: '
                . htmlspecialchars($date, ENT_QUOTES, 'UTF-8') . '</span>';
        }
    }

    if (cert_is_surveillance_not_conducted($row)) {
        $date = cert_format_surveillance_done_date(isset($row['surveillanceNotConductedDate']) ? $row['surveillanceNotConductedDate'] : '');
        if ($date !== '') {
            $lines[] = '<span class="cert-surv-done-date cert-surv-done-date--not-conducted" title="Marked Not Conducted on this date">Not Conducted: '
                . htmlspecialchars($date, ENT_QUOTES, 'UTF-8') . '</span>';
        }
    }

    if (empty($lines)) {
        return '';
    }

    return '<div class="cert-surv-done-dates">' . implode('', $lines) . '</div>';
}

function cert_render_surveillance_select($row)
{
    $certId = (int) $row['id'];
    $current = cert_get_surveillance_select_value($row);
    $statusLabel = cert_get_surveillance_status($row);
    $activeLabel = 'Active';
    if ($current === 'active' && ($statusLabel === 'Due Surveillance 1st' || $statusLabel === '2nd Surveillance Due')) {
        $activeLabel = $statusLabel;
    }

    $options = [
        'active' => $activeLabel,
        'surv1_done' => 'Surveillance 1st Done',
        'surv2_done' => '2nd Done',
        'not_conducted' => 'Not Conducted',
    ];

    $html = '<div class="cert-surv-wrap">';
    $html .= '<select class="form-control input-sm cert-surv-select" data-cert-id="' . $certId . '" data-prev="' . htmlspecialchars($current, ENT_QUOTES, 'UTF-8') . '" title="Update surveillance status">';
    foreach ($options as $value => $label) {
        $selected = ($value === $current) ? ' selected' : '';
        $html .= '<option value="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"' . $selected . '>'
            . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</option>';
    }
    $html .= '</select>';
    $html .= cert_render_surveillance_done_dates($row);
    $html .= '</div>';

    return $html;
}

function cert_update_surveillance_status($link, $certId, $status, $doneDate = null)
{
    $certId = (int) $certId;
    if ($certId <= 0) {
        return ['ok' => false, 'message' => 'Invalid certificate.'];
    }

    cert_ensure_surveillance_done_date_columns($link);
    cert_ensure_surveillance_not_conducted_column($link);
    $today = date('Y-m-d');
    $status = trim((string) $status);
    $doneDateSql = '';

    if ($doneDate !== null && trim((string) $doneDate) !== '') {
        $doneDateSql = cert_sanitize_date($doneDate);
        if ($doneDateSql === '') {
            return ['ok' => false, 'message' => 'Invalid done date. Please use DD/MM/YYYY format.'];
        }
    }

    switch ($status) {
        case 'not_conducted':
            $notConductedDate = $doneDateSql !== ''
                ? "'" . mysqli_real_escape_string($link, $doneDateSql) . "'"
                : "IFNULL(NULLIF(surveillanceNotConductedDate, '0000-00-00'), '$today')";
            $sql = "UPDATE r_certification SET
                surveillanceNotConducted=1,
                surveillanceNotConductedDate=$notConductedDate,
                updatedOn=NOW()
                WHERE id=$certId AND deleted_at IS NULL";
            break;
        case 'surv1_done':
            $surv1DoneDate = $doneDateSql !== ''
                ? "'" . mysqli_real_escape_string($link, $doneDateSql) . "'"
                : "IFNULL(NULLIF(surveillance1DoneDate, '0000-00-00'), '$today')";
            $sql = "UPDATE r_certification SET
                surveillanceNotConducted=0,
                surveillanceNotConductedDate=NULL,
                surveillance1Done=1,
                surveillance1DoneDate=$surv1DoneDate,
                surveillance2Done=0,
                surveillance2DoneDate=NULL,
                updatedOn=NOW()
                WHERE id=$certId AND deleted_at IS NULL";
            break;
        case 'surv2_done':
            $surv1DoneDate = "IFNULL(NULLIF(surveillance1DoneDate, '0000-00-00'), '$today')";
            $surv2DoneDate = $doneDateSql !== ''
                ? "'" . mysqli_real_escape_string($link, $doneDateSql) . "'"
                : "IFNULL(NULLIF(surveillance2DoneDate, '0000-00-00'), '$today')";
            $sql = "UPDATE r_certification SET
                surveillanceNotConducted=0,
                surveillanceNotConductedDate=NULL,
                surveillance1Done=1,
                surveillance1DoneDate=$surv1DoneDate,
                surveillance2Done=1,
                surveillance2DoneDate=$surv2DoneDate,
                updatedOn=NOW()
                WHERE id=$certId AND deleted_at IS NULL";
            break;
        case 'restore_surv1':
            $sql = "UPDATE r_certification SET
                surveillance1Done=0,
                surveillance2Done=0,
                surveillance1DoneDate=NULL,
                surveillance2DoneDate=NULL,
                updatedOn=NOW()
                WHERE id=$certId AND deleted_at IS NULL";
            break;
        case 'restore_surv2':
            $sql = "UPDATE r_certification SET
                surveillance2Done=0,
                surveillance2DoneDate=NULL,
                updatedOn=NOW()
                WHERE id=$certId AND deleted_at IS NULL AND surveillance1Done=1";
            break;
        case 'active':
            $sql = "UPDATE r_certification SET
                surveillanceNotConducted=0,
                surveillanceNotConductedDate=NULL,
                surveillance1Done=0,
                surveillance2Done=0,
                surveillance1DoneDate=NULL,
                surveillance2DoneDate=NULL,
                updatedOn=NOW()
                WHERE id=$certId AND deleted_at IS NULL";
            break;
        default:
            return ['ok' => false, 'message' => 'Invalid surveillance status.'];
    }

    if (!mysqli_query($link, $sql)) {
        return ['ok' => false, 'message' => 'Could not update surveillance status.'];
    }

    $result = mysqli_query($link, "SELECT * FROM r_certification WHERE id=$certId AND deleted_at IS NULL LIMIT 1");
    $row = $result ? mysqli_fetch_assoc($result) : null;
    if (!$row) {
        return ['ok' => false, 'message' => 'Certificate not found.'];
    }

    $message = 'Surveillance status updated.';
    if ($status === 'restore_surv1') {
        $message = 'Surveillance 1st restored. Certificate is back in the Due Surveillance 1st list.';
    } elseif ($status === 'restore_surv2') {
        $message = '2nd Surveillance restored. Certificate is back in the due list.';
    } elseif ($status === 'surv1_done') {
        $doneDate = cert_format_surveillance_done_date($row['surveillance1DoneDate'] ?? '');
        $message = 'Moved to Surveillance 1st Done.';
        if ($doneDate !== '') {
            $message .= ' Done on ' . $doneDate . '.';
        }
    } elseif ($status === 'surv2_done') {
        $doneDate = cert_format_surveillance_done_date($row['surveillance2DoneDate'] ?? '');
        $message = 'Moved to 2nd Surveillance Done.';
        if ($doneDate !== '') {
            $message .= ' Done on ' . $doneDate . '.';
        }
    } elseif ($status === 'not_conducted') {
        $doneDate = cert_format_surveillance_done_date($row['surveillanceNotConductedDate'] ?? '');
        $message = 'Marked as Not Conducted.';
        if ($doneDate !== '') {
            $message .= ' Date: ' . $doneDate . '.';
        }
    }

    return [
        'ok' => true,
        'message' => $message,
        'status' => cert_get_surveillance_status($row),
        'select_value' => cert_get_surveillance_select_value($row),
        'select_html' => cert_render_surveillance_select($row),
        'surveillance1_done_date' => cert_format_surveillance_done_date($row['surveillance1DoneDate'] ?? ''),
        'surveillance2_done_date' => cert_format_surveillance_done_date($row['surveillance2DoneDate'] ?? ''),
        'surveillance_not_conducted_date' => cert_format_surveillance_done_date($row['surveillanceNotConductedDate'] ?? ''),
    ];
}

function cert_normalize_surveillance_filter($surveillanceFilter)
{
    $allowed = [
        'surveillance1',
        'surveillance2',
        'surveillance1_done',
        'surveillance2_done',
        'not_conducted',
        'recertification',
    ];
    $surveillanceFilter = trim((string) $surveillanceFilter);
    return in_array($surveillanceFilter, $allowed, true) ? $surveillanceFilter : '';
}

function cert_is_surveillance_done_filter($surveillanceFilter)
{
    return $surveillanceFilter === 'surveillance1_done' || $surveillanceFilter === 'surveillance2_done';
}

function cert_surveillance_filter_title($surveillanceFilter)
{
    switch ($surveillanceFilter) {
        case 'surveillance1':
            return 'Due Surveillance 1st';
        case 'surveillance1_done':
            return 'Surveillance 1st Done';
        case 'surveillance2':
            return 'Due Surveillance 2nd';
        case 'surveillance2_done':
            return 'Surveillance 2nd Done';
        case 'not_conducted':
            return 'Not Conducted';
        case 'recertification':
            return 'Due Recertification';
        default:
            return 'Existing ISO Certificates';
    }
}

function cert_surveillance_status_condition($surveillanceFilter, $today = null)
{
    $today = $today ?: date('Y-m-d');
    $current = cert_sql_current_certificate($today);
    switch ($surveillanceFilter) {
        case 'surveillance2':
            return "$current AND surveillance1Done=1 AND surveillance2Done=0"
                . " AND surveillance2Date IS NOT NULL AND surveillance2Date <> '0000-00-00'"
                . " AND surveillance2Date <= '$today'";
        case 'surveillance1_done':
            return 'surveillance1Done=1';
        case 'surveillance2_done':
            return 'surveillance2Done=1';
        case 'surveillance1':
            return "$current AND surveillance1Done=0"
                . " AND surveillance1Date IS NOT NULL AND surveillance1Date <> '0000-00-00'"
                . " AND surveillance1Date <= '$today'";
        case 'not_conducted':
            return 'IFNULL(surveillanceNotConducted,0)=1';
        case 'recertification':
            $months = (int) cert_recertification_lead_months();
            return "$current AND IFNULL(validityYears, 3) <> 1"
                . " AND issueDate IS NOT NULL AND issueDate <> '0000-00-00'"
                . " AND DATE_ADD(issueDate, INTERVAL $months MONTH) <= '$today'";
        default:
            return '';
    }
}

function cert_surveillance_order_by($surveillanceFilter)
{
    switch ($surveillanceFilter) {
        case 'surveillance1':
            return 'surveillance1Date ASC, id DESC';
        case 'surveillance2':
            return 'surveillance2Date ASC, id DESC';
        case 'surveillance1_done':
            return 'IFNULL(surveillance1DoneDate, updatedOn) DESC, id DESC';
        case 'surveillance2_done':
            return 'IFNULL(surveillance2DoneDate, updatedOn) DESC, id DESC';
        case 'not_conducted':
            return 'IFNULL(surveillanceNotConductedDate, updatedOn) DESC, id DESC';
        case 'recertification':
            $months = (int) cert_recertification_lead_months();
            return "DATE_ADD(issueDate, INTERVAL $months MONTH) ASC, id DESC";
        default:
            return 'id DESC';
    }
}

function cert_normalize_sort_params($sortCol, $sortDir)
{
    $col = in_array($sortCol, ['issue', 'expiry'], true) ? $sortCol : '';
    $dir = strtolower((string) $sortDir) === 'asc' ? 'ASC' : (strtolower((string) $sortDir) === 'desc' ? 'DESC' : '');

    if ($col === '' || $dir === '') {
        return ['col' => '', 'dir' => ''];
    }

    return ['col' => $col, 'dir' => $dir];
}

function cert_build_order_by($surveillanceFilter, $sortCol = '', $sortDir = '')
{
    $sort = cert_normalize_sort_params($sortCol, $sortDir);
    if ($sort['col'] !== '') {
        $column = $sort['col'] === 'issue' ? 'issueDate' : 'validTill';
        return "(($column IS NULL OR $column = '0000-00-00')) ASC, $column {$sort['dir']}, id DESC";
    }

    $normalizedSurv = cert_normalize_surveillance_filter($surveillanceFilter);
    if ($normalizedSurv !== '') {
        return cert_surveillance_order_by($normalizedSurv);
    }

    return 'id DESC';
}

function cert_render_restore_button($row, $surveillanceFilter)
{
    $certId = (int) $row['id'];
    if ($surveillanceFilter === 'surveillance1_done' && !empty($row['surveillance1Done'])) {
        $alsoSecond = !empty($row['surveillance2Done']) ? '1' : '0';
        return '<button type="button" class="btn btn-warning btn-sm cert-surv-restore" data-cert-id="'
            . $certId . '" data-restore="restore_surv1" data-also-2nd="' . $alsoSecond
            . '" title="Undo Surveillance 1st Done and send back to due list">Restore</button> ';
    }
    if ($surveillanceFilter === 'surveillance2_done' && !empty($row['surveillance2Done'])) {
        return '<button type="button" class="btn btn-warning btn-sm cert-surv-restore" data-cert-id="'
            . $certId . '" data-restore="restore_surv2"'
            . ' title="Undo 2nd Done and send back to due list">Restore</button> ';
    }
    return '';
}

function cert_load_status_names($link)
{
    return ['suspended' => [], 'withdrawn' => []];
}

function cert_get_display_status($companyName, $statusNames = null)
{
    return 'Active';
}

function cert_status_badge_class($status)
{
    return 'label-success';
}

function cert_sanitize_date($date)
{
    if (!function_exists('icv_parse_date_input')) {
        $dateHelpers = __DIR__ . '/date_helpers.php';
        if (is_file($dateHelpers)) {
            require_once $dateHelpers;
        }
    }

    return function_exists('icv_parse_date_input') ? icv_parse_date_input($date) : '';
}

function cert_resolve_date_column($dateField)
{
    if ($dateField === 'expiry') {
        return 'validTill';
    }

    if ($dateField === 'surveillance1') {
        return 'surveillance1Date';
    }

    if ($dateField === 'surveillance2') {
        return 'surveillance2Date';
    }

    return 'issueDate';
}

function cert_resolve_surveillance_date_field($dateField, $surveillanceFilter)
{
    if ($dateField === 'surveillance') {
        if ($surveillanceFilter === 'surveillance2_done') {
            return 'surveillance2DoneDate';
        }
        if ($surveillanceFilter === 'surveillance1_done') {
            return 'surveillance1DoneDate';
        }
        if ($surveillanceFilter === 'surveillance2') {
            return 'surveillance2Date';
        }
        if ($surveillanceFilter === 'not_conducted') {
            return 'surveillanceNotConductedDate';
        }
        return 'surveillance1Date';
    }

    return cert_resolve_date_column($dateField);
}

function cert_build_surveillance_where($surveillanceFilter, $dateFrom = '', $dateTo = '', $dateField = 'surveillance')
{
    $today = date('Y-m-d');
    $conditions = [trash_where_active()];
    $normalized = cert_normalize_surveillance_filter($surveillanceFilter);
    if ($normalized === '') {
        $normalized = 'surveillance1';
    }

    $statusCondition = cert_surveillance_status_condition($normalized, $today);
    if ($statusCondition !== '') {
        $conditions[] = $statusCondition;
    }
    $surveillanceFilter = $normalized;

    $dateFrom = cert_sanitize_date($dateFrom);
    $dateTo = cert_sanitize_date($dateTo);
    $column = cert_resolve_surveillance_date_field($dateField, $surveillanceFilter);

    if ($dateFrom !== '' && $dateTo !== '') {
        $conditions[] = "$column BETWEEN '$dateFrom' AND '$dateTo'";
    } elseif ($dateFrom !== '') {
        $conditions[] = "$column >= '$dateFrom'";
    } elseif ($dateTo !== '') {
        $conditions[] = "$column <= '$dateTo'";
    }

    return implode(' AND ', $conditions);
}

function cert_fetch_surveillance_rows($link, $surveillanceFilter, $dateFrom = '', $dateTo = '', $dateField = 'surveillance', $ids = null)
{
    if (!empty($ids)) {
        return cert_fetch_rows_by_ids($link, $ids);
    }

    $where = cert_build_surveillance_where($surveillanceFilter, $dateFrom, $dateTo, $dateField);
    $orderBy = cert_surveillance_order_by(cert_normalize_surveillance_filter($surveillanceFilter) ?: 'surveillance1');
    $result = mysqli_query($link, "SELECT * FROM r_certification WHERE $where ORDER BY $orderBy");

    if (!$result) {
        return [];
    }

    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }

    return $rows;
}

function cert_row_to_surveillance_export_array($row, $statusNames, $surveillanceFilter = 'surveillance1')
{
    if ($surveillanceFilter === 'surveillance2_done') {
        $surveillanceDate = $row['surveillance2DoneDate'];
    } elseif ($surveillanceFilter === 'surveillance1_done') {
        $surveillanceDate = $row['surveillance1DoneDate'];
    } elseif ($surveillanceFilter === 'not_conducted') {
        $surveillanceDate = $row['surveillanceNotConductedDate'];
    } elseif ($surveillanceFilter === 'surveillance2') {
        $surveillanceDate = $row['surveillance2Date'];
    } else {
        $surveillanceDate = $row['surveillance1Date'];
    }

    return [
        'companyName' => $row['companyName'],
        'certificationNumber' => $row['certificationNumber'],
        'scheme' => $row['scheme'],
        'issueDate' => cert_format_date($row['issueDate']),
        'expiryDate' => cert_format_date($row['validTill']),
        'surveillanceDate' => cert_format_date($surveillanceDate),
        'surveillance' => cert_get_surveillance_status($row),
        'status' => cert_get_display_status($row['companyName'], $statusNames),
    ];
}

function cert_parse_search_terms($searchVal)
{
    $searchVal = trim((string) $searchVal);
    if ($searchVal === '') {
        return [];
    }

    if (strpos($searchVal, ',') === false) {
        return [$searchVal];
    }

    $terms = array_map('trim', explode(',', $searchVal));
    return array_values(array_filter($terms, function ($term) {
        return $term !== '';
    }));
}

function cert_is_multi_cert_search($searchVal)
{
    return strpos((string) $searchVal, ',') !== false && count(cert_parse_search_terms($searchVal)) > 0;
}

function cert_detect_row_filters($row, $statusNames)
{
    $surveillanceFilter = '';
    if (cert_is_recertification_due($row)) {
        $surveillanceFilter = 'recertification';
    }

    return [
        'status_filter' => 'active',
        'surveillance_filter' => $surveillanceFilter,
    ];
}

function cert_filter_location_label($statusFilter, $surveillanceFilter)
{
    if ($surveillanceFilter !== '') {
        $title = cert_surveillance_filter_title($surveillanceFilter);
        if ($title !== 'Existing ISO Certificates') {
            return $title;
        }
    }

    if ($statusFilter === 'active' || $statusFilter === 'all') {
        return 'Certificates';
    }

    return 'Certificates';
}

function cert_locate_search_filters($link, $searchValEscaped, $searchValRaw, $statusNames)
{
    $result = [
        'located' => false,
        'status_filter' => 'all',
        'surveillance_filter' => '',
        'location_label' => '',
        'exact' => false,
        'mixed' => false,
    ];

    $searchValRaw = trim((string) $searchValRaw);
    if ($searchValRaw === '' || !$link) {
        return $result;
    }

    $rows = [];
    $activeWhere = function_exists('trash_where_active') ? trash_where_active() : '1=1';

    if (!cert_is_multi_cert_search($searchValRaw)) {
        $exactEsc = mysqli_real_escape_string($link, $searchValRaw);
        $exactQuery = mysqli_query(
            $link,
            "SELECT * FROM r_certification
             WHERE $activeWhere
               AND LOWER(TRIM(certificationNumber)) = LOWER(TRIM('$exactEsc'))
             LIMIT 5"
        );
        if ($exactQuery) {
            while ($row = mysqli_fetch_assoc($exactQuery)) {
                $rows[] = $row;
            }
        }
        if (count($rows) === 1) {
            $filters = cert_detect_row_filters($rows[0], $statusNames);
            $result['located'] = true;
            $result['exact'] = true;
            $result['status_filter'] = $filters['status_filter'];
            $result['surveillance_filter'] = $filters['surveillance_filter'];
            $result['location_label'] = cert_filter_location_label(
                $result['status_filter'],
                $result['surveillance_filter']
            );
            return $result;
        }
        $rows = [];
    }

    $where = cert_build_filter_where($searchValEscaped, 'all', '', '', '', 'issue');
    $query = mysqli_query($link, "SELECT * FROM r_certification WHERE $where ORDER BY id DESC LIMIT 80");
    if (!$query) {
        return $result;
    }
    while ($row = mysqli_fetch_assoc($query)) {
        $rows[] = $row;
    }

    if (empty($rows)) {
        return $result;
    }

    $statusValues = [];
    $survValues = [];
    foreach ($rows as $row) {
        $filters = cert_detect_row_filters($row, $statusNames);
        $statusValues[$filters['status_filter']] = true;
        $survValues[$filters['surveillance_filter']] = true;
    }

    $uniqueStatus = array_keys($statusValues);
    $uniqueSurv = array_keys($survValues);
    $statusIsUnique = count($uniqueStatus) === 1;
    $survIsUnique = count($uniqueSurv) === 1;

    if ($statusIsUnique) {
        $result['status_filter'] = $uniqueStatus[0];
    }
    if ($survIsUnique) {
        $result['surveillance_filter'] = $uniqueSurv[0];
    }

    $result['located'] = $statusIsUnique || $survIsUnique;
    $result['mixed'] = !$statusIsUnique || !$survIsUnique;
    $result['location_label'] = $result['located']
        ? cert_filter_location_label($result['status_filter'], $result['surveillance_filter'])
        : 'Multiple lists';

    return $result;
}

function cert_build_filter_where($searchVal, $statusFilter, $surveillanceFilter, $dateFrom = '', $dateTo = '', $dateField = 'issue')
{
    $today = date('Y-m-d');
    $conditions = ['1=1', trash_where_active()];

    if ($searchVal !== '') {
        if (cert_is_multi_cert_search($searchVal)) {
            // Comma-separated certificate numbers: match any of them
            $ors = [];
            foreach (cert_parse_search_terms($searchVal) as $term) {
                $like = "'%" . $term . "%'";
                $ors[] = "certificationNumber LIKE $like";
            }
            if (!empty($ors)) {
                $conditions[] = '(' . implode(' OR ', $ors) . ')';
            }
        } else {
            $like = "'%" . $searchVal . "%'";
            if (preg_match('/^\d+$/', $searchVal)) {
                $conditions[] = "(certificationNumber LIKE $like OR CAST(id AS CHAR) LIKE $like OR issueDate LIKE $like OR validTill LIKE $like)";
            } else {
                $conditions[] = "(certificationNumber LIKE $like OR companyName LIKE $like OR scheme LIKE $like OR address LIKE $like OR issueDate LIKE $like OR validTill LIKE $like)";
            }
        }
    }

    $dateFrom = cert_sanitize_date($dateFrom);
    $dateTo = cert_sanitize_date($dateTo);
    $column = cert_resolve_date_column($dateField);

    if ($dateFrom !== '' && $dateTo !== '') {
        $conditions[] = "$column BETWEEN '$dateFrom' AND '$dateTo'";
    } elseif ($dateFrom !== '') {
        $conditions[] = "$column >= '$dateFrom'";
    } elseif ($dateTo !== '') {
        $conditions[] = "$column <= '$dateTo'";
    }

    $normalizedSurv = cert_normalize_surveillance_filter($surveillanceFilter);
    if ($normalizedSurv !== '') {
        $survCondition = cert_surveillance_status_condition($normalizedSurv, $today);
        if ($survCondition !== '') {
            $conditions[] = $survCondition;
        }
    }

    return implode(' AND ', $conditions);
}

function cert_fetch_rows_by_ids($link, $ids)
{
    $ids = array_values(array_filter(array_map('intval', (array) $ids)));
    if (empty($ids)) {
        return [];
    }

    $idList = implode(',', $ids);
    $activeWhere = trash_where_active();
    $result = mysqli_query($link, "SELECT * FROM r_certification WHERE id IN ($idList) AND $activeWhere ORDER BY id DESC");
    if (!$result) {
        return [];
    }

    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }

    return $rows;
}

function cert_row_to_export_array($row, $statusNames)
{
    return [
        'companyName' => $row['companyName'],
        'certificationNumber' => $row['certificationNumber'],
        'address' => $row['address'],
        'scheme' => $row['scheme'],
        'issueDate' => cert_format_date($row['issueDate']),
        'expiryDate' => cert_format_date($row['validTill']),
        'status' => cert_get_display_status($row['companyName'], $statusNames),
    ];
}

function cert_highlight_text($value, $term)
{
    $value = (string) $value;
    $terms = cert_parse_search_terms($term);

    if (empty($terms)) {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    // Longer terms first so nested partials do not split matches incorrectly
    usort($terms, function ($a, $b) {
        return strlen($b) - strlen($a);
    });

    $pattern = implode('|', array_map(function ($t) {
        return preg_quote($t, '/');
    }, $terms));

    $parts = preg_split('/(' . $pattern . ')/i', $value, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false) {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    $html = '';
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }

        $isMatch = false;
        foreach ($terms as $t) {
            if (strcasecmp($part, $t) === 0) {
                $isMatch = true;
                break;
            }
        }

        if ($isMatch) {
            $html .= '<span class="cert-match-highlight">' . htmlspecialchars($part, ENT_QUOTES, 'UTF-8') . '</span>';
        } else {
            $html .= htmlspecialchars($part, ENT_QUOTES, 'UTF-8');
        }
    }

    return $html;
}

function cert_render_table_rows($result, $statusNames, $startSn = 1, $searchTerm = '', $showCheckboxes = true, $surveillanceFilter = '')
{
    $html = '';
    $sn = $startSn;
    $colspan = $showCheckboxes ? 10 : 9;

    if (!$result || mysqli_num_rows($result) === 0) {
        return "<tr><td colspan='$colspan'><p class='text-center text-muted' style='margin:20px 0;'>No certificates found.</p></td></tr>";
    }

    while ($arr = mysqli_fetch_assoc($result)) {
        $displayStatus = cert_get_display_status($arr['companyName'], $statusNames);
        $html .= '<tr>';
        if ($showCheckboxes) {
            $html .= '<td class="cert-select-cell"><input type="checkbox" class="cert-row-check" value="' . (int) $arr['id'] . '"></td>';
        }
        $html .= '<td>' . $sn++ . '</td>';
        $html .= '<td data-col="company">' . cert_highlight_text($arr['companyName'], $searchTerm) . '</td>';
        $html .= '<td>' . cert_highlight_text($arr['certificationNumber'], $searchTerm) . '</td>';
        $html .= '<td data-col="address">' . cert_highlight_text($arr['address'], $searchTerm) . '</td>';
        $html .= '<td data-col="scheme">' . cert_highlight_text($arr['scheme'], $searchTerm) . '</td>';
        $html .= '<td>' . cert_highlight_text(cert_format_date($arr['issueDate']), $searchTerm) . '</td>';
        $html .= '<td>' . cert_highlight_text(cert_format_date($arr['validTill']), $searchTerm) . '</td>';
        $html .= '<td><span class="label ' . cert_status_badge_class($displayStatus) . '">' . htmlspecialchars($displayStatus) . '</span></td>';
        $html .= '<td>';
        $html .= '<a class="btn btn-success btn-sm" href="add-products.php?edit=' . (int) $arr['id'] . '">Edit</a> ';
        $html .= '<form method="post" style="display:inline;">';
        $html .= '<input type="hidden" name="id" value="' . (int) $arr['id'] . '">';
        $html .= '<input type="submit" name="del" value="Trash" class="btn btn-danger btn-sm" onclick="return confirm(\'Are you sure? This will move the item to Trash Bin.\');">';
        $html .= '</form>';
        $html .= '</td>';
        $html .= '</tr>';
    }

    return $html;
}

function cert_build_pagination_html($currentPage, $totalPages)
{
    $currentPage = max(1, (int) $currentPage);
    $totalPages = max(0, (int) $totalPages);

    if ($totalPages <= 1) {
        return '';
    }

    $renderPageLink = function ($page, $label = null, $isActive = false, $isDisabled = false) {
        $page = (int) $page;
        $label = $label === null ? (string) $page : $label;
        $classes = [];

        if ($isActive) {
            $classes[] = 'active';
        }

        if ($isDisabled) {
            $classes[] = 'disabled';
        }

        $classAttr = empty($classes) ? '' : ' class="' . implode(' ', $classes) . '"';

        if ($isDisabled) {
            return '<li' . $classAttr . '><span>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span></li>';
        }

        if ($isActive) {
            return '<li' . $classAttr . '><span>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span></li>';
        }

        return '<li' . $classAttr . '><a href="#" class="cert-search-page-link" data-page="' . $page . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</a></li>';
    };

    $pages = [];

    if ($totalPages <= 7) {
        for ($i = 1; $i <= $totalPages; $i++) {
            $pages[] = $i;
        }
    } elseif ($currentPage <= 4) {
        for ($i = 1; $i <= 6; $i++) {
            $pages[] = $i;
        }
        $pages[] = $totalPages;
    } elseif ($currentPage >= ($totalPages - 3)) {
        $pages[] = 1;
        for ($i = max(1, $totalPages - 5); $i <= $totalPages; $i++) {
            $pages[] = $i;
        }
    } else {
        $pages[] = 1;
        for ($i = $currentPage - 2; $i <= $currentPage + 2; $i++) {
            $pages[] = $i;
        }
        $pages[] = $totalPages;
    }

    $pages = array_values(array_unique(array_filter($pages, function ($page) use ($totalPages) {
        return $page >= 1 && $page <= $totalPages;
    })));

    sort($pages);

    $html = '<ul class="pagination cert-search-pagination">';
    $html .= $renderPageLink($currentPage - 1, '<< Prev', false, $currentPage <= 1);

    $lastPage = 0;
    foreach ($pages as $page) {
        if ($lastPage !== 0 && $page > $lastPage + 1) {
            $html .= '<li class="disabled"><span>...</span></li>';
        }

        $html .= $renderPageLink($page, (string) $page, $page === $currentPage, false);
        $lastPage = $page;
    }

    $html .= $renderPageLink($currentPage + 1, 'Next >>', false, $currentPage >= $totalPages);
    $html .= '</ul>';

    return $html;
}

function cert_normalize_header_key($value)
{
    $value = strtolower(trim((string) $value));
    $value = preg_replace('/[\x{00A0}\x{200B}-\x{200D}\x{FEFF}]/u', ' ', $value);
    $value = preg_replace('/[^a-z0-9]+/', ' ', $value);
    $value = trim(preg_replace('/\s+/', ' ', $value));
    return $value;
}

function cert_upload_column_aliases()
{
    return [
        'companyName' => [
            'company name', 'company', 'companyname', 'organisation', 'organization',
            'organisation name', 'organization name', 'client name', 'firm name',
            'client', 'name of company', 'company nm',
        ],
        'certificationNumber' => [
            'certificate number', 'certification number', 'cert number', 'cert no',
            'certificate no', 'certificate id', 'cert id', 'certification no',
            'certificate', 'certification', 'certificate nm', 'cert no.',
        ],
        'address' => [
            'address', 'company address', 'location', 'full address', 'registered address',
            'office address', 'addr',
        ],
        'scheme' => [
            'scheme', 'scope', 'standard', 'iso', 'iso standard', 'certification scheme',
            'scheme scope', 'scope of certification', 'iso scheme', 'standards',
        ],
        'issueDate' => [
            'issue date', 'issued date', 'date of issue', 'issued on', 'issue',
            'date issued', 'cert issue date', 'issuance date',
        ],
    ];
}

function cert_detect_upload_column_map(array $headers)
{
    $aliases = cert_upload_column_aliases();
    $map = [
        'companyName' => null,
        'certificationNumber' => null,
        'address' => null,
        'scheme' => null,
        'issueDate' => null,
    ];

    foreach ($headers as $index => $header) {
        $normalized = cert_normalize_header_key($header);
        if ($normalized === '') {
            continue;
        }

        foreach ($aliases as $field => $aliasList) {
            if ($map[$field] !== null) {
                continue;
            }

            foreach ($aliasList as $alias) {
                $aliasNorm = cert_normalize_header_key($alias);
                if ($normalized === $aliasNorm || strpos($normalized, $aliasNorm) !== false || strpos($aliasNorm, $normalized) !== false) {
                    // Prefer exact / closer matches: if both contain each other, accept
                    if ($normalized === $aliasNorm || $normalized === str_replace(' ', '', $aliasNorm) || preg_match('/\b' . preg_quote($aliasNorm, '/') . '\b/', $normalized)) {
                        $map[$field] = (int) $index;
                        break 2;
                    }
                }
            }
        }
    }

    // Second pass for looser contains matching on unmapped fields
    foreach ($headers as $index => $header) {
        $normalized = cert_normalize_header_key($header);
        if ($normalized === '') {
            continue;
        }

        foreach ($aliases as $field => $aliasList) {
            if ($map[$field] !== null) {
                continue;
            }
            foreach ($aliasList as $alias) {
                $aliasNorm = cert_normalize_header_key($alias);
                if ($aliasNorm !== '' && (strpos($normalized, $aliasNorm) !== false || strpos($aliasNorm, $normalized) !== false)) {
                    $map[$field] = (int) $index;
                    break;
                }
            }
        }
    }

    return $map;
}

function cert_parse_flexible_date($value)
{
    if ($value === null) {
        return null;
    }

    if (is_numeric($value)) {
        $serial = (float) $value;
        // Excel serial date (days since 1899-12-30)
        if ($serial > 20000 && $serial < 80000) {
            $unix = (int) round(($serial - 25569) * 86400);
            if ($unix > 0) {
                return gmdate('Y-m-d', $unix);
            }
        }
    }

    $raw = trim((string) $value);
    if ($raw === '' || strtolower($raw) === 'null' || $raw === '-') {
        return null;
    }

    if (!function_exists('icv_parse_date_input')) {
        $dateHelpers = __DIR__ . '/date_helpers.php';
        if (is_file($dateHelpers)) {
            require_once $dateHelpers;
        }
    }

    if (function_exists('icv_parse_date_input')) {
        $parsed = icv_parse_date_input($raw);
        if ($parsed !== '') {
            return $parsed;
        }
    }

    // Normalize separators
    $raw = str_replace(['.', '\\'], ['/', '/'], $raw);

    $formats = [
        'Y-m-d', 'Y/m/d', 'd-m-Y', 'd/m/Y', 'd-m-y', 'd/m/y',
        'm-d-Y', 'm/d/Y', 'Y-m-d H:i:s', 'd M Y', 'd-M-Y', 'd/M/Y',
        'j/n/Y', 'j-n-Y', 'j/n/y', 'j-n-y',
    ];

    foreach ($formats as $format) {
        $dt = DateTime::createFromFormat('!' . $format, $raw);
        if ($dt instanceof DateTime) {
            $errors = DateTime::getLastErrors();
            if (empty($errors['warning_count']) && empty($errors['error_count'])) {
                $year = (int) $dt->format('Y');
                if ($year >= 1990 && $year <= 2100) {
                    return $dt->format('Y-m-d');
                }
            }
        }
    }

    $timestamp = strtotime($raw);
    if ($timestamp !== false) {
        $year = (int) date('Y', $timestamp);
        if ($year >= 1990 && $year <= 2100) {
            return date('Y-m-d', $timestamp);
        }
    }

    return null;
}

function cert_upload_required_fields_mapped(array $map)
{
    return $map['companyName'] !== null
        && $map['certificationNumber'] !== null
        && $map['address'] !== null
        && $map['scheme'] !== null
        && $map['issueDate'] !== null;
}

function cert_find_existing_cert_numbers($link, array $certNumbers)
{
    $existing = [];
    $certNumbers = array_values(array_unique(array_filter(array_map(function ($n) {
        return trim((string) $n);
    }, $certNumbers), function ($n) {
        return $n !== '';
    })));

    if (empty($certNumbers)) {
        return $existing;
    }

    $activeWhere = function_exists('trash_where_active') ? trash_where_active() : '1=1';
    $chunks = array_chunk($certNumbers, 200);

    foreach ($chunks as $chunk) {
        $escaped = [];
        foreach ($chunk as $number) {
            $escaped[] = "'" . mysqli_real_escape_string($link, $number) . "'";
        }
        $inList = implode(',', $escaped);
        $result = mysqli_query(
            $link,
            "SELECT certificationNumber FROM r_certification
             WHERE certificationNumber IN ($inList) AND $activeWhere"
        );
        if (!$result) {
            continue;
        }
        while ($row = mysqli_fetch_assoc($result)) {
            $existing[strtolower(trim($row['certificationNumber']))] = $row['certificationNumber'];
        }
    }

    return $existing;
}

function cert_process_certificate_upload($link, array $sheetRows)
{
    $result = [
        'success' => false,
        'message' => '',
        'mappedColumns' => [],
        'inserted' => 0,
        'duplicates' => [],
        'sheetDuplicates' => [],
        'invalid' => [],
        'skippedEmpty' => 0,
        'totalRows' => 0,
    ];

    if (empty($sheetRows) || !is_array($sheetRows)) {
        $result['message'] = 'Sheet is empty.';
        return $result;
    }

    $headers = array_shift($sheetRows);
    if (!is_array($headers)) {
        $result['message'] = 'Header row not found.';
        return $result;
    }

    $map = cert_detect_upload_column_map($headers);
    $result['mappedColumns'] = [
        'Company Name' => $map['companyName'] !== null ? (string) $headers[$map['companyName']] : null,
        'Certificate Number' => $map['certificationNumber'] !== null ? (string) $headers[$map['certificationNumber']] : null,
        'Address' => $map['address'] !== null ? (string) $headers[$map['address']] : null,
        'Scheme' => $map['scheme'] !== null ? (string) $headers[$map['scheme']] : null,
        'Issue Date' => $map['issueDate'] !== null ? (string) $headers[$map['issueDate']] : null,
    ];

    if (!cert_upload_required_fields_mapped($map)) {
        $missing = [];
        foreach ($result['mappedColumns'] as $label => $found) {
            if ($found === null || $found === '') {
                $missing[] = $label;
            }
        }
        $result['message'] = 'Could not detect required columns: ' . implode(', ', $missing)
            . '. Please use headers like Company Name, Certificate Number, Address, Scheme/Scope, Issue Date.';
        return $result;
    }

    $parsedRows = [];
    $seenInSheet = [];
    $rowNumber = 1; // header is row 1

    foreach ($sheetRows as $row) {
        $rowNumber++;
        if (!is_array($row)) {
            continue;
        }

        $companyName = trim((string) ($row[$map['companyName']] ?? ''));
        $certNumber = trim((string) ($row[$map['certificationNumber']] ?? ''));
        $address = trim((string) ($row[$map['address']] ?? ''));
        $scheme = trim((string) ($row[$map['scheme']] ?? ''));
        $issueRaw = $row[$map['issueDate']] ?? '';

        if ($companyName === '' && $certNumber === '' && $address === '' && $scheme === '' && trim((string) $issueRaw) === '') {
            $result['skippedEmpty']++;
            continue;
        }

        $result['totalRows']++;
        $issueDate = cert_parse_flexible_date($issueRaw);

        if ($companyName === '' || $certNumber === '' || $address === '' || $scheme === '' || $issueDate === null) {
            $result['invalid'][] = [
                'row' => $rowNumber,
                'certificationNumber' => $certNumber,
                'companyName' => $companyName,
                'reason' => $issueDate === null && trim((string) $issueRaw) !== ''
                    ? 'Invalid issue date'
                    : 'Missing required fields',
            ];
            continue;
        }

        $certKey = strtolower($certNumber);
        if (isset($seenInSheet[$certKey])) {
            $result['sheetDuplicates'][] = [
                'row' => $rowNumber,
                'certificationNumber' => $certNumber,
                'companyName' => $companyName,
                'firstRow' => $seenInSheet[$certKey],
            ];
            continue;
        }
        $seenInSheet[$certKey] = $rowNumber;

        $parsedRows[] = [
            'row' => $rowNumber,
            'companyName' => $companyName,
            'certificationNumber' => $certNumber,
            'address' => $address,
            'scheme' => $scheme,
            'issueDate' => $issueDate,
        ];
    }

    if (empty($parsedRows) && empty($result['duplicates']) && empty($result['invalid']) && empty($result['sheetDuplicates'])) {
        $result['message'] = 'No valid data rows found in the sheet.';
        return $result;
    }

    $existing = cert_find_existing_cert_numbers(
        $link,
        array_column($parsedRows, 'certificationNumber')
    );

    $toInsert = [];
    foreach ($parsedRows as $row) {
        $key = strtolower($row['certificationNumber']);
        if (isset($existing[$key])) {
            $result['duplicates'][] = [
                'row' => $row['row'],
                'certificationNumber' => $row['certificationNumber'],
                'companyName' => $row['companyName'],
            ];
            continue;
        }
        $toInsert[] = $row;
    }

    date_default_timezone_set('Asia/Kolkata');
    $createdOn = date('Y-m-d H:i:s');
    $inserted = 0;

    foreach ($toInsert as $row) {
        $issueDate = $row['issueDate'];
        $expiryDate = cert_calculate_expiry_date($issueDate);
        $surveillance1Date = cert_calculate_surveillance1_date($issueDate);
        $surveillance2Date = cert_calculate_surveillance2_date($issueDate);

        $que = "INSERT INTO `r_certification`
            (`certificationNumber`, `companyName`, `address`, `scheme`, `issueDate`, `validTill`,
             `surveillance1Date`, `surveillance2Date`, `createdOn`)
            VALUES (
                '" . mysqli_real_escape_string($link, $row['certificationNumber']) . "',
                '" . mysqli_real_escape_string($link, $row['companyName']) . "',
                '" . mysqli_real_escape_string($link, $row['address']) . "',
                '" . mysqli_real_escape_string($link, $row['scheme']) . "',
                '" . mysqli_real_escape_string($link, $issueDate) . "',
                '" . mysqli_real_escape_string($link, $expiryDate) . "',
                '" . mysqli_real_escape_string($link, $surveillance1Date) . "',
                '" . mysqli_real_escape_string($link, $surveillance2Date) . "',
                '" . mysqli_real_escape_string($link, $createdOn) . "'
            )";

        if (mysqli_query($link, $que)) {
            $inserted++;
        } else {
            $result['invalid'][] = [
                'row' => $row['row'],
                'certificationNumber' => $row['certificationNumber'],
                'companyName' => $row['companyName'],
                'reason' => 'Database insert failed',
            ];
        }
    }

    $result['inserted'] = $inserted;
    $result['success'] = true;

    $parts = [];
    $parts[] = $inserted . ' certificate(s) uploaded successfully';
    if (!empty($result['duplicates'])) {
        $parts[] = count($result['duplicates']) . ' already exist (skipped)';
    }
    if (!empty($result['sheetDuplicates'])) {
        $parts[] = count($result['sheetDuplicates']) . ' duplicate in sheet (skipped)';
    }
    if (!empty($result['invalid'])) {
        $parts[] = count($result['invalid']) . ' invalid row(s) skipped';
    }
    $result['message'] = implode('. ', $parts) . '.';

    return $result;
}
