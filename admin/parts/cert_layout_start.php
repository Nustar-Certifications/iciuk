<?php
if (!isset($pageTitle)) {
    $pageTitle = 'ICI-UK Admin';
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <?php require_once __DIR__ . '/head.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css">
    <link rel="stylesheet" href="<?php echo base_url; ?>assets/admin/css/iciuk-cert.css">
    <script src="<?php echo base_url; ?>assets/admin/js/jQuery-2.2.0.min.js"></script>
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
<?php require_once __DIR__ . '/nav.php'; ?>
  <div class="content-wrapper iciuk-cert-content">
    <section class="content">
