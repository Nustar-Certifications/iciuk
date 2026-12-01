<?php
$pageTitle = 'ICI-UK | Trash Bin';
require_once __DIR__ . '/includes/cert_bootstrap.php';

$msg = '';
if (isset($_POST['restore_id'])) {
    $id = (int) $_POST['restore_id'];
    if (trash_restore($link, 'certification', $id)) {
        $msg = "<p style='color:green;'>Certificate restored.</p>";
    }
}
if (isset($_POST['force_del_id'])) {
    $id = (int) $_POST['force_del_id'];
    if (trash_force_delete($link, 'certification', $id)) {
        $msg = "<p style='color:red;'>Certificate permanently deleted.</p>";
    }
}

$items = trash_list_items($link, 'certification', 200, 0);
$count = trash_count($link, 'certification');
require_once __DIR__ . '/parts/cert_layout_start.php';
?>

<section id="page-title" class="row">
  <div class="col-md-8">
    <h1>Trash Bin</h1>
    <p class="lead"><?php echo (int) $count; ?> deleted ISO certificate(s).</p>
  </div>
  <div class="col-md-4">
    <ol class="breadcrumb pull-right no-margin-bottom">
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="show-product.php">Certificates</a></li>
      <li class="active">Trash</li>
    </ol>
  </div>
</section>

<div class="iciuk-cert-form">
  <?php echo $msg; ?>
  <table class="table table-bordered table-striped">
    <thead>
      <tr>
        <th>Company</th>
        <th>Certificate Number</th>
        <th>Deleted At</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($items)): ?>
        <tr><td colspan="4" class="text-center">Trash is empty.</td></tr>
      <?php else: ?>
        <?php foreach ($items as $row): ?>
          <tr>
            <td><?php echo htmlspecialchars(trash_item_title('certification', $row)); ?></td>
            <td><?php echo htmlspecialchars(trash_item_subtitle('certification', $row)); ?></td>
            <td><?php echo htmlspecialchars(trash_format_deleted_at($row['deleted_at'] ?? '')); ?></td>
            <td>
              <form method="post" style="display:inline;">
                <input type="hidden" name="restore_id" value="<?php echo (int) $row['id']; ?>">
                <button type="submit" class="btn btn-success btn-sm">Restore</button>
              </form>
              <form method="post" style="display:inline;" onsubmit="return confirm('Permanently delete this item? This cannot be undone.');">
                <input type="hidden" name="force_del_id" value="<?php echo (int) $row['id']; ?>">
                <button type="submit" class="btn btn-danger btn-sm">Delete forever</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/parts/cert_layout_end.php'; ?>
