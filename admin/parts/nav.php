  <header class="main-header">
    <!-- Logo -->
    <a href="dashboard.php" class="logo">
      <!-- mini logo for sidebar mini 50x50 pixels -->
      <span class="logo-mini"><b>I</b>CI</span>
      <!-- logo for regular state and mobile devices -->
      <span class="logo-lg"><b>ICI-UK</b> Admin</span>
    </a>
    <!-- Header Navbar: style can be found in header.less -->
    <nav class="navbar navbar-static-top">
      <!-- Sidebar toggle button-->
      <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
        <span class="sr-only">Toggle navigation</span>
      </a>

      <div class="navbar-custom-menu">
        <ul class="nav navbar-nav">
          <!-- User Account: style can be found in dropdown.less -->
          <li class="dropdown user user-menu">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
              <img src="<?php echo base_url;?>assets/img/admin/logo.jpg" class="user-image" alt="User Image">
              <span class="hidden-xs">Admin</span>
            </a>
            <ul class="dropdown-menu">
              <!-- User image -->
              <li class="user-header">
                <img src="<?php echo base_url;?>assets/img/admin/logo.jpg" class="img-circle">

                <p>
                  Admin
                  <small>Changes here update the website</small>
                </p>
              </li>
              <!-- Menu Body -->
              <!-- Menu Footer-->
              <li class="user-footer">
                <div class="pull-right">
                  <a href="<?php echo  base_url; ?>process/logout.php" class="btn btn-default btn-flat">Sign out</a>
                </div>
              </li>
            </ul>
          </li>
          
        </ul>
      </div>
    </nav>
  </header>
  <!-- Left side column. contains the logo and sidebar -->
  <aside class="main-sidebar">
    <!-- sidebar: style can be found in sidebar.less -->
    <section class="sidebar">
           <!-- sidebar menu: : style can be found in sidebar.less -->
      <ul class="sidebar-menu">
        <?php
          $navPage = basename(isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : '');
        ?>
        <li class="<?php echo $navPage === 'dashboard.php' ? 'active' : ''; ?>">
          <a href="<?php echo base_url; ?>admin/dashboard.php">
            <i class="fa fa-dashboard"></i>
            <span>Dashboard</span>
          </a>
        </li>
        <li class="<?php echo $navPage === 'add-products.php' ? 'active' : ''; ?>">
          <a href="<?php echo base_url; ?>admin/add-products.php">
            <i class="fa fa-plus"></i>
            <span>Add ISO Certificate</span>
          </a>
        </li>
        <li class="<?php echo $navPage === 'show-product.php' ? 'active' : ''; ?>">
          <a href="<?php echo base_url; ?>admin/show-product.php">
            <i class="fa fa-list"></i>
            <span>View ISO Certificates</span>
          </a>
        </li>
        <li class="<?php echo $navPage === 'contact-enquiries.php' ? 'active' : ''; ?>">
          <a href="<?php echo base_url; ?>admin/contact-enquiries.php">
            <i class="fa fa-envelope"></i>
            <span>Contact Enquiries</span>
          </a>
        </li>
        <li class="<?php echo $navPage === 'trash.php' ? 'active' : ''; ?>">
          <a href="<?php echo base_url; ?>admin/trash.php">
            <i class="fa fa-trash"></i>
            <span>Trash Bin</span>
          </a>
        </li>
        
        
        
        
        
      </ul>
    </section>
    <!-- /.sidebar -->
  </aside>
