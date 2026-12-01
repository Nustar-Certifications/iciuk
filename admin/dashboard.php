<?php
require_once './system/main.php';
require_once __DIR__ . '/includes/date_helpers.php';
require_once __DIR__ . '/includes/trash_helpers.php';
require_once __DIR__ . '/includes/schema.php';
require_once __DIR__ . '/includes/certification_helpers.php';

$link = $con;
iciuk_cert_ensure_schema($link);
trash_ensure_columns($link);

function dash_count($link, $sql)
{
    $result = mysqli_query($link, $sql);
    if (!$result) {
        return 0;
    }
    $row = mysqli_fetch_row($result);
    return $row ? (int) $row[0] : 0;
}

$activeWhere = trash_where_active();
$today = date('Y-m-d');
$soon = date('Y-m-d', strtotime('+90 days'));
$total = dash_count($link, "SELECT COUNT(*) FROM r_certification WHERE $activeWhere");
$trashCount = dash_count($link, "SELECT COUNT(*) FROM r_certification WHERE deleted_at IS NOT NULL");
$expiringCount = dash_count($link, "SELECT COUNT(*) FROM r_certification WHERE $activeWhere AND validTill >= '$today' AND validTill <= '$soon' AND validTill <> '0000-00-00'");
$recent = [];
$recentResult = mysqli_query($link, "SELECT * FROM r_certification WHERE $activeWhere ORDER BY id DESC LIMIT 8");
if ($recentResult) {
    while ($row = mysqli_fetch_assoc($recentResult)) {
        $recent[] = $row;
    }
}
$hour = (int) date('G');
if ($hour < 12) {
    $greeting = 'Good morning';
} elseif ($hour < 17) {
    $greeting = 'Good afternoon';
} else {
    $greeting = 'Good evening';
}
$todayLabel = date('l, d M Y');
$adminUrl = base_url . 'admin/';

function dash_count_class($count, $hot = false)
{
    if ((int) $count <= 0) {
        return '';
    }
    return $hot ? 'is-hot' : 'is-alert';
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>ICI-UK | Dashboard</title>
    <?php require_once './parts/head.php'; ?>
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

<?php require_once './parts/nav.php'; ?>

  <div class="content-wrapper">
    <section class="content iciuk-dash">
      <header class="dash-hero">
        <div>
          <p class="dash-kicker">Control panel</p>
          <h1><?php echo htmlspecialchars($greeting); ?></h1>
          <p><?php echo number_format($total); ?> certified clients on record.</p>
        </div>
        <div class="dash-hero__date">
          <i class="fa fa-calendar"></i><?php echo htmlspecialchars($todayLabel); ?>
        </div>
      </header>

      <div class="dash-stats">
        <a class="dash-stat" href="<?php echo $adminUrl; ?>show-product.php">
          <div class="dash-stat__top">
            <span class="dash-stat__icon"><i class="fa fa-users"></i></span>
          </div>
          <span class="dash-stat__value"><?php echo number_format($total); ?></span>
          <span class="dash-stat__label">Certified clients</span>
          <span class="dash-stat__more">View all <i class="fa fa-arrow-right"></i></span>
        </a>
      </div>

      <div class="dash-layout">
        <section class="dash-card">
          <div class="dash-card__head">
            <h2>Latest certificates</h2>
            <a href="<?php echo $adminUrl; ?>show-product.php">View all</a>
          </div>
          <?php if (empty($recent)) { ?>
            <div class="dash-empty">No certificates yet. Add the first ISO certificate to see it here.</div>
          <?php } else { ?>
            <div class="dash-table-wrap">
              <table class="dash-table">
                <thead>
                  <tr>
                    <th>Company</th>
                    <th>Scheme</th>
                    <th>Issue</th>
                    <th>Expiry</th>
                    <th>Status</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recent as $row) {
                      $company = trim((string) $row['companyName']);
                      $certNo = trim((string) $row['certificationNumber']);
                      ?>
                    <tr>
                      <td>
                        <span class="dash-company" title="<?php echo htmlspecialchars($company); ?>"><?php echo htmlspecialchars($company !== '' ? $company : '—'); ?></span>
                        <span class="dash-sub"><?php echo htmlspecialchars($certNo !== '' ? $certNo : 'No certificate number'); ?></span>
                      </td>
                      <td class="dash-scheme" title="<?php echo htmlspecialchars(trim((string) $row['scheme'])); ?>"><?php echo htmlspecialchars(trim((string) $row['scheme']) !== '' ? $row['scheme'] : '—'); ?></td>
                      <td><?php echo htmlspecialchars(cert_format_date($row['issueDate'])); ?></td>
                      <td><?php echo htmlspecialchars(cert_format_date($row['validTill'])); ?></td>
                      <td><span class="dash-badge dash-badge--active">Active</span></td>
                      <td><a class="dash-open" href="<?php echo $adminUrl; ?>add-products.php?edit=<?php echo (int) $row['id']; ?>">Open</a></td>
                    </tr>
                  <?php } ?>
                </tbody>
              </table>
            </div>
          <?php } ?>
        </section>

        <aside class="dash-side">
          <section class="dash-card">
            <div class="dash-card__head">
              <h2>Needs attention</h2>
            </div>
            <ul class="dash-attn">
              <li>
                <a href="<?php echo $adminUrl; ?>show-product.php?expiry_within=90">
                  <span class="dash-attn__label"><i class="fa fa-calendar-o"></i> Expiring in 90 days</span>
                  <span class="dash-attn__count <?php echo dash_count_class($expiringCount); ?>"><?php echo number_format($expiringCount); ?></span>
                </a>
              </li>
              <li>
                <a href="<?php echo $adminUrl; ?>trash.php">
                  <span class="dash-attn__label"><i class="fa fa-trash"></i> Trash bin</span>
                  <span class="dash-attn__count"><?php echo number_format($trashCount); ?></span>
                </a>
              </li>
            </ul>
          </section>

          <section class="dash-card">
            <div class="dash-card__head">
              <h2>Quick actions</h2>
            </div>
            <div class="dash-actions">
              <a class="dash-action" href="<?php echo $adminUrl; ?>add-products.php">
                <span class="dash-action__icon"><i class="fa fa-plus"></i></span>
                <span>
                  <strong>Add certificate</strong>
                  <small>Create a new ISO record</small>
                </span>
              </a>
              <a class="dash-action" href="<?php echo $adminUrl; ?>show-product.php">
                <span class="dash-action__icon"><i class="fa fa-list"></i></span>
                <span>
                  <strong>View certificates</strong>
                  <small>Search, filter, and update</small>
                </span>
              </a>
              <a class="dash-action" href="<?php echo $adminUrl; ?>trash.php">
                <span class="dash-action__icon"><i class="fa fa-trash"></i></span>
                <span>
                  <strong>Open trash</strong>
                  <small>Restore or remove deleted rows</small>
                </span>
              </a>
            </div>
          </section>
        </aside>
      </div>
    </section>
  </div>

  <?php require_once './parts/footer.php'; ?>
</div>
<?php require_once './parts/footer_script.php'; ?>
</body>
</html>
