<?php
$pageTitle = 'ICI-UK | Contact Enquiries';
require_once __DIR__ . '/includes/cert_bootstrap.php';
require_once __DIR__ . '/includes/contact_enquiry_helpers.php';

$msg = '';
$viewId = isset($_GET['view']) ? (int) $_GET['view'] : 0;

if (isset($_POST['mark_read_id'])) {
    $id = (int) $_POST['mark_read_id'];
    if (contact_enquiry_mark_read($link, $id)) {
        $msg = "<p style='color:green;'>Enquiry marked as read.</p>";
    }
}

$viewRow = $viewId > 0 ? contact_enquiry_get($link, $viewId) : null;
if ($viewRow && empty($viewRow['is_read'])) {
    contact_enquiry_mark_read($link, $viewId);
    $viewRow['is_read'] = 1;
}

$items = contact_enquiry_list($link, 200, 0);
$total = contact_enquiry_count($link, false);
$unread = contact_enquiry_count($link, true);

require_once __DIR__ . '/parts/cert_layout_start.php';
?>

<section id="page-title" class="row">
  <div class="col-md-8">
    <h1>Contact Enquiries</h1>
    <p class="lead"><?php echo (int) $total; ?> total · <?php echo (int) $unread; ?> unread</p>
  </div>
  <div class="col-md-4">
    <ol class="breadcrumb pull-right no-margin-bottom">
      <li><a href="dashboard.php">Dashboard</a></li>
      <li class="active">Contact Enquiries</li>
    </ol>
  </div>
</section>

<div class="iciuk-cert-form">
  <?php echo $msg; ?>

  <?php if ($viewRow): ?>
    <div class="panel panel-default" style="margin-bottom: 24px;">
      <div class="panel-heading"><strong>Enquiry #<?php echo (int) $viewRow['id']; ?></strong></div>
      <div class="panel-body">
        <p><strong>Company / name:</strong> <?php echo htmlspecialchars($viewRow['name']); ?></p>
        <p><strong>Mobile:</strong> <?php echo htmlspecialchars($viewRow['mobile']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars(trim((string) $viewRow['email']) !== '' ? $viewRow['email'] : '—'); ?></p>
        <p><strong>Certification / service:</strong> <?php echo htmlspecialchars(trim((string) $viewRow['requirement']) !== '' ? $viewRow['requirement'] : '—'); ?></p>
        <p><strong>Details:</strong><br><?php echo nl2br(htmlspecialchars(trim((string) $viewRow['message']) !== '' ? $viewRow['message'] : '—')); ?></p>
        <p><strong>Submitted:</strong> <?php echo htmlspecialchars(contact_enquiry_format_datetime($viewRow['created_at'])); ?></p>
        <a href="contact-enquiries.php" class="btn btn-default btn-sm">Back to list</a>
      </div>
    </div>
  <?php endif; ?>

  <table class="table table-bordered table-striped">
    <thead>
      <tr>
        <th>Date</th>
        <th>Name</th>
        <th>Mobile</th>
        <th>Email</th>
        <th>Service</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($items)): ?>
        <tr><td colspan="7" class="text-center">No enquiries yet.</td></tr>
      <?php else: ?>
        <?php foreach ($items as $row): ?>
          <tr<?php echo empty($row['is_read']) ? ' style="font-weight:600;background:#f0f8ff;"' : ''; ?>>
            <td><?php echo htmlspecialchars(contact_enquiry_format_datetime($row['created_at'])); ?></td>
            <td><?php echo htmlspecialchars($row['name']); ?></td>
            <td><?php echo htmlspecialchars($row['mobile']); ?></td>
            <td><?php echo htmlspecialchars(trim((string) $row['email']) !== '' ? $row['email'] : '—'); ?></td>
            <td><?php echo htmlspecialchars(trim((string) $row['requirement']) !== '' ? $row['requirement'] : '—'); ?></td>
            <td><?php echo !empty($row['is_read']) ? 'Read' : '<span class="label label-info">New</span>'; ?></td>
            <td>
              <a href="contact-enquiries.php?view=<?php echo (int) $row['id']; ?>" class="btn btn-primary btn-sm">View</a>
              <?php if (empty($row['is_read'])): ?>
                <form method="post" style="display:inline;">
                  <input type="hidden" name="mark_read_id" value="<?php echo (int) $row['id']; ?>">
                  <button type="submit" class="btn btn-default btn-sm">Mark read</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/parts/cert_layout_end.php'; ?>