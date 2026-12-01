<?php
$pageTitle = 'ICI-UK | Add ISO Certificate';
require_once __DIR__ . '/includes/cert_bootstrap.php';
date_default_timezone_set('Asia/Kolkata');
cert_ensure_validity_years_column($link);
extract($_POST);

if (isset($sub)) {
    $datee = date('Y-m-d H:i:s');
    $issueDateParsed = icv_parse_date_input($issue_date);
    if ($issueDateParsed === '') {
        $msg = "<p style='color:red;'>Please enter a valid issue date (DD/MM/YYYY).</p>";
    } else {
    $validityYears = !empty($validity_1_year) ? 1 : 3;
    $issueDate = mysqli_real_escape_string($link, $issueDateParsed);
    $expiryDate = cert_calculate_expiry_date($issueDate, $validityYears);
    $que = "INSERT INTO `r_certification`
        (`certificationNumber`, `companyName`, `address`, `scheme`, `issueDate`, `validTill`, `validityYears`, `createdOn`)
        VALUES (
            '" . mysqli_real_escape_string($link, $cer_name) . "',
            '" . mysqli_real_escape_string($link, $com_name) . "',
            '" . mysqli_real_escape_string($link, $address) . "',
            '" . mysqli_real_escape_string($link, $scheme) . "',
            '$issueDate',
            '$expiryDate',
            $validityYears,
            '$datee'
        )";

    if (mysqli_query($link, $que)) {
        $msg = "<p style='color:green;'>Save Certification Successfully!!!</p>";
    } else {
        $msg = "Not Inserted your Certification";
    }
    }
}

$id = isset($_GET['edit']) ? mysqli_real_escape_string($link, $_GET['edit']) : '';

if (isset($upd) && $id !== '') {
    $datee = date('Y-m-d H:i:s');
    $issueDateParsed = icv_parse_date_input($issue_date);
    if ($issueDateParsed === '') {
        $msg = "<p style='color:red;'>Please enter a valid issue date (DD/MM/YYYY).</p>";
    } else {
    $validityYears = !empty($validity_1_year) ? 1 : 3;
    $issueDate = mysqli_real_escape_string($link, $issueDateParsed);
    $expiryDate = cert_calculate_expiry_date($issueDate, $validityYears);
    $que = "UPDATE r_certification SET
        certificationNumber='" . mysqli_real_escape_string($link, $cer_name) . "',
        companyName='" . mysqli_real_escape_string($link, $com_name) . "',
        address='" . mysqli_real_escape_string($link, $address) . "',
        scheme='" . mysqli_real_escape_string($link, $scheme) . "',
        issueDate='$issueDate',
        validTill='$expiryDate',
        validityYears=$validityYears,
        updatedOn='$datee'
        WHERE id=$id";

    if (mysqli_query($link, $que)) {
        $msg = "<p style='color:green;'>Update Certification Successfully!!!</p>";
    }
    }
}

$arr = [];
$validityYears = 3;
if ($id !== '') {
    $sel = mysqli_query($link, "SELECT * FROM r_certification WHERE id=$id AND deleted_at IS NULL") or die('not Allow');
    $arr = mysqli_fetch_assoc($sel);
    if (!empty($arr)) {
        $validityYears = cert_get_validity_years($arr);
    }
}
require_once __DIR__ . '/parts/cert_layout_start.php';
?>

<section id="page-title" class="row">
  <div class="col-md-8">
    <h1>Add ISO Certificate</h1>
    <p class="lead"><?php echo ($id === '') ? 'Add' : 'Update'; ?> your ISO certification below.</p>
  </div>
  <div class="col-md-4">
    <ol class="breadcrumb pull-right no-margin-bottom">
      <li><a href="dashboard.php">Dashboard</a></li>
      <li class="active"><?php echo ($id === '') ? 'Add' : 'Update'; ?> Certification</li>
    </ol>
  </div>
</section>

<section>
  <div class="container-fluid iciuk-cert-form">
    <div><label><?php echo @$msg; ?></label></div>
    <div class="row">
      <form method="post">
        <div class="col-md-12">
          <a href="show-product.php" class="btn btn-primary">Back</a>
        </div>

        <div class="col-md-12">
          <div class="form-group">
            <label>Certificate Number</label><br>
            <input class="form-control" type="text" name="cer_name" value="<?php echo htmlspecialchars($arr['certificationNumber'] ?? ''); ?>">
          </div>

          <div class="form-group">
            <label>Company Name</label><br>
            <input class="form-control" type="text" name="com_name" value="<?php echo htmlspecialchars($arr['companyName'] ?? ''); ?>">
          </div>

          <div class="form-group">
            <label>Address</label><br>
            <textarea class="form-control" name="address"><?php echo htmlspecialchars($arr['address'] ?? ''); ?></textarea>
          </div>

          <div class="form-group">
            <label>Scheme</label><br>
            <input class="form-control" type="text" name="scheme" value="<?php echo htmlspecialchars($arr['scheme'] ?? ''); ?>">
          </div>

          <div class="form-group">
            <label>Certificate Validity</label><br>
            <label class="cert-validity-option<?php echo ($validityYears === 1) ? ' is-checked' : ''; ?>" for="validity_1_year">
              <input type="checkbox" name="validity_1_year" id="validity_1_year" value="1"
                <?php echo ($validityYears === 1) ? 'checked' : ''; ?>>
              <span>Certificate for 1 Year</span>
            </label>
          </div>

          <div class="form-group">
            <label>Certificate Issue Date</label><br>
            <input class="form-control icv-date-ddmmyyyy" type="text" name="issue_date" id="issue_date"
              value="<?php echo !empty($arr['issueDate']) ? cert_format_date($arr['issueDate']) : ''; ?>"
              placeholder="DD/MM/YYYY" required autocomplete="off">
            <small class="text-muted">Certificate issue date — format DD/MM/YYYY (e.g. 28/07/2026).</small>
          </div>

          <div class="form-group">
            <label>Certificate Expiry Date</label><br>
            <input class="form-control" type="text" id="expiry_date_display" readonly
              value="<?php echo !empty($arr['validTill']) ? cert_format_date($arr['validTill']) : ''; ?>"
              placeholder="Auto-filled when issue date is selected"
              style="background:#eee; cursor:not-allowed;">
            <input type="hidden" name="expiry_date" id="expiry_date"
              value="<?php echo htmlspecialchars($arr['validTill'] ?? ''); ?>">
            <small class="text-muted" id="expiry_hint">
              <?php if ($validityYears === 1): ?>
                Automatically set from issue date (1 year - 1 day). Example: 28/07/2026 → 27/07/2027
              <?php else: ?>
                Automatically set from issue date (3 years - 1 day). Example: 28/07/2026 → 27/07/2029
              <?php endif; ?>
            </small>
          </div>

        </div>

        <div class="col-md-12">
          <div class="form-group cert-submit-row">
            <?php if ($id === ''): ?>
              <input class="btn btn-primary text-center" type="submit" name="sub" value="SUBMIT">
            <?php else: ?>
              <input class="btn btn-primary text-center" type="submit" name="upd" value="UPDATE">
            <?php endif; ?>
          </div>
        </div>
      </form>
    </div>
  </div>
</section>

<style>
.cert-validity-option {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  margin: 0;
  padding: 10px 16px;
  font-weight: 600;
  color: #004369;
  background: #eef6fb;
  border: 2px solid #007dc5;
  border-radius: 6px;
  cursor: pointer;
  user-select: none;
}
.cert-validity-option input[type="checkbox"] {
  width: 18px;
  height: 18px;
  margin: 0;
  accent-color: #007dc5;
  cursor: pointer;
}
.cert-validity-option.is-checked {
  background: #d7ecf8;
  border-color: #006aad;
  box-shadow: 0 0 0 3px rgba(0, 125, 197, 0.18);
}
.cert-submit-row {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 24px;
}
</style>

<script>
function parseDisplayDate(display) {
  var parts = display.split('/');
  if (parts.length !== 3) {
    return '';
  }
  var d = String(parts[0]).padStart(2, '0');
  var m = String(parts[1]).padStart(2, '0');
  var y = String(parts[2]).trim();
  if (!/^\d{4}$/.test(y)) {
    return '';
  }
  return y + '-' + m + '-' + d;
}

function getValidityYears() {
  var checkbox = document.getElementById('validity_1_year');
  return checkbox && checkbox.checked ? 1 : 3;
}

function calculateExpiry(issueDate, validityYears) {
  validityYears = validityYears || 3;
  var parts = issueDate.split('-');
  var date = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
  date.setFullYear(date.getFullYear() + validityYears);
  date.setDate(date.getDate() - 1);
  var y = date.getFullYear();
  var m = String(date.getMonth() + 1).padStart(2, '0');
  var d = String(date.getDate()).padStart(2, '0');
  return y + '-' + m + '-' + d;
}

function updateExpiryHint() {
  var hint = document.getElementById('expiry_hint');
  if (!hint) {
    return;
  }
  if (getValidityYears() === 1) {
    hint.textContent = 'Automatically set from issue date (1 year - 1 day). Example: 28/07/2026 → 27/07/2027';
  } else {
    hint.textContent = 'Automatically set from issue date (3 years - 1 day). Example: 28/07/2026 → 27/07/2029';
  }
}

function formatDisplayDate(isoDate) {
  var parts = isoDate.split('-');
  return parts[2] + '/' + parts[1] + '/' + parts[0];
}

function updateDatesFromIssue(issueDateDisplay) {
  var expiryInput = document.getElementById('expiry_date');
  var expiryDisplay = document.getElementById('expiry_date_display');

  var issueDate = parseDisplayDate(issueDateDisplay);
  if (!issueDate) {
    expiryInput.value = '';
    expiryDisplay.value = '';
    return;
  }

  var validityYears = getValidityYears();
  var expiryDate = calculateExpiry(issueDate, validityYears);

  expiryInput.value = expiryDate;
  expiryDisplay.value = formatDisplayDate(expiryDate);
}

var issueDateInput = document.getElementById('issue_date');
var validityCheckbox = document.getElementById('validity_1_year');

issueDateInput.addEventListener('change', function () {
  updateDatesFromIssue(this.value);
});

if (validityCheckbox) {
  validityCheckbox.addEventListener('change', function () {
    var option = this.closest('.cert-validity-option');
    if (option) {
      option.classList.toggle('is-checked', this.checked);
    }
    updateExpiryHint();
    updateDatesFromIssue(issueDateInput.value);
  });
}

updateExpiryHint();
if (issueDateInput.value) {
  updateDatesFromIssue(issueDateInput.value);
}
</script>

<?php require_once __DIR__ . '/parts/cert_layout_end.php'; ?>

