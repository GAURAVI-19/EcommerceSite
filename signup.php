<?php include 'includes/session.php'; ?>
<?php
  if(isset($_SESSION['user'])){
    header('location: cart_view.php');
    exit();
  }

?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition register-page">
<div class="register-box">
  	<?php
      if(isset($_SESSION['error'])){
        echo "
          <div class='callout callout-danger text-center'>
            <p>".htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8')."</p> 
          </div>
        ";
        unset($_SESSION['error']);
      }

      if(isset($_SESSION['success'])){
        echo "
          <div class='callout callout-success text-center'>
            <p>".htmlspecialchars($_SESSION['success'], ENT_QUOTES, 'UTF-8')."</p> 
          </div>
        ";
        unset($_SESSION['success']);
      }
    ?>
  	<div class="register-box-body">
    	<p class="login-box-msg">Register a new membership</p>

    	<form action="register.php" method="POST">
          <?php echo csrf_field(); ?>
          <div class="form-group has-feedback">
            <input type="text" class="form-control" name="firstname" placeholder="Firstname" maxlength="50" value="<?php echo htmlspecialchars($_SESSION['firstname'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
            <span class="glyphicon glyphicon-user form-control-feedback"></span>
          </div>
          <div class="form-group has-feedback">
            <input type="text" class="form-control" name="lastname" placeholder="Lastname" maxlength="50" value="<?php echo htmlspecialchars($_SESSION['lastname'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
            <span class="glyphicon glyphicon-user form-control-feedback"></span>
          </div>
      		<div class="form-group has-feedback">
        		<input type="email" class="form-control" name="email" placeholder="Email" maxlength="200" value="<?php echo htmlspecialchars($_SESSION['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
        		<span class="glyphicon glyphicon-envelope form-control-feedback"></span>
      		</div>
          <div class="form-group has-feedback">
            <input type="password" class="form-control" name="password" placeholder="Password (at least 10 characters)" minlength="10" maxlength="128" required>
            <span class="glyphicon glyphicon-lock form-control-feedback"></span>
          </div>
          <div class="form-group has-feedback">
            <input type="password" class="form-control" name="repassword" placeholder="Retype password" minlength="10" maxlength="128" required>
            <span class="glyphicon glyphicon-log-in form-control-feedback"></span>
          </div>
          <?php
            $captchaSiteKey = htmlspecialchars(app_env('RECAPTCHA_SITE_KEY'), ENT_QUOTES, 'UTF-8');
            if ($captchaSiteKey !== '' && app_env('RECAPTCHA_SECRET_KEY') !== '') {
              echo '<script src="https://www.google.com/recaptcha/api.js" async defer></script><div class="form-group"><div class="g-recaptcha" data-sitekey="'.$captchaSiteKey.'"></div></div>';
            } else {
              echo '<div class="alert alert-info" role="status">Registration is unavailable until the site owner configures reCAPTCHA.</div>';
            }
          ?>
          <hr>
      		<div class="row">
    			<div class="col-xs-4">
          			<button type="submit" class="btn btn-primary btn-block btn-flat" name="signup" <?php echo (app_env('RECAPTCHA_SITE_KEY') === '' || app_env('RECAPTCHA_SECRET_KEY') === '') ? 'disabled' : ''; ?>><i class="fa fa-pencil"></i> Sign Up</button>
        		</div>
      		</div>
    	</form>
      <br>
      <a href="login.php">I already have a membership</a><br>
      <a href="index.php"><i class="fa fa-home"></i> Home</a>
  	</div>
</div>
	
<?php include 'includes/scripts.php' ?>
</body>
</html>
