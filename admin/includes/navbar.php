<header class="main-header">
  <!-- Logo -->
  <a href="#" class="logo">
    <!-- mini logo for sidebar mini 50x50 pixels -->
    <span class="logo-mini"><b>C</b>P</span>
    <!-- logo for regular state and mobile devices -->
    <span class="logo-lg"><b>Ecommerce</b>Site</span>
  </a>
  <!-- Header Navbar: style can be found in header.less -->
  <nav class="navbar navbar-static-top">
    <!-- Sidebar toggle button-->
    <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
      <span class="sr-only">Toggle navigation</span>
    </a>

    <div class="navbar-custom-menu">
      <ul class="nav navbar-nav">
        <!-- User Account: style can be found in dropdown.less -->
        <li class="dropdown user user-menu">
          <a href="#" class="dropdown-toggle" data-toggle="dropdown">
            <img src="<?php echo '../images/' . rawurlencode(!empty($admin['photo']) ? basename($admin['photo']) : 'profile.jpg'); ?>" class="user-image" alt="Profile photo">
            <span class="hidden-xs"><?php echo htmlspecialchars($admin['firstname'].' '.$admin['lastname'], ENT_QUOTES, 'UTF-8'); ?></span>
          </a>
          <ul class="dropdown-menu">
            <!-- User image -->
            <li class="user-header">
              <img src="<?php echo '../images/' . rawurlencode(!empty($admin['photo']) ? basename($admin['photo']) : 'profile.jpg'); ?>" class="img-circle" alt="Profile photo">

              <p>
                <?php echo htmlspecialchars($admin['firstname'].' '.$admin['lastname'], ENT_QUOTES, 'UTF-8'); ?>
                <small>Member since <?php echo date('M. Y', strtotime($admin['created_on'])); ?></small>
              </p>
            </li>
            <li class="user-footer">
              <div class="pull-left">
                <a href="#profile" data-toggle="modal" class="btn btn-default btn-flat" id="admin_profile">Update</a>
              </div>
              <div class="pull-right">
                <form action="../logout.php" method="post" class="logout-form"><?php echo csrf_field(); ?><button type="submit" class="btn btn-default btn-flat">Sign out</button></form>
              </div>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </nav>
</header>
<?php include 'includes/profile_modal.php'; ?>
