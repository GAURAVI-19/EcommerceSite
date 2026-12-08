<?php
use PHPMailer\PHPMailer\PHPMailer;

include 'includes/session.php';
$success = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
	$name = $_POST['name'] ?? '';
	$email = $_POST['email'] ?? '';
	$message = $_POST['message'] ?? '';
	$name = is_string($name) ? trim($name) : '';
	$email = is_string($email) ? filter_var(trim($email), FILTER_VALIDATE_EMAIL) : false;
	$message = is_string($message) ? trim($message) : '';
	if ($name === '' || strlen($name) > 100 || $email === false || strlen($email) > 200 || $message === '' || strlen($message) > 5000) {
		$error = 'Enter your name, a valid email, and a message of up to 5,000 characters.';
	} elseif (time() - (int) ($_SESSION['contact_last_sent'] ?? 0) < 60) {
		$error = 'Please wait a minute before sending another message.';
	} elseif (!(app_env('SUPPORT_EMAIL') ?: app_env('SMTP_FROM_EMAIL')) || !app_env('SMTP_USERNAME') || !app_env('SMTP_PASSWORD')) {
		$error = 'Contact messages are not configured yet. Please try again later.';
	} else {
		try {
			require_once 'vendor/autoload.php';
			$mail = new PHPMailer(true);
			$mail->isSMTP();
			$mail->Host = app_env('SMTP_HOST', 'smtp.gmail.com');
			$mail->SMTPAuth = true;
			$mail->Username = app_env('SMTP_USERNAME');
			$mail->Password = app_env('SMTP_PASSWORD');
			$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
			$mail->Port = (int) app_env('SMTP_PORT', '587');
			$mail->setFrom(app_env('SMTP_FROM_EMAIL') ?: $mail->Username, 'AcademiaHub Store');
			$mail->addAddress(app_env('SUPPORT_EMAIL') ?: app_env('SMTP_FROM_EMAIL'));
			$mail->addReplyTo($email, $name);
			$mail->Subject = 'Store contact request';
			$mail->Body = "From: {$name}\nEmail: {$email}\n\n{$message}";
			$mail->send();
			$_SESSION['contact_last_sent'] = time();
			$success = 'Thanks. Your message was sent.';
		} catch (Throwable $e) {
			error_log('Contact message delivery failed: ' . $e->getMessage());
			$error = 'We could not send your message. Please try again later.';
		}
	}
}
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">
	<?php include 'includes/navbar.php'; ?>
	<div class="content-wrapper"><div class="container"><section class="content">
		<div class="row">
			<div class="col-sm-9">
				<h1 class="page-header">Contact us</h1>
				<p>Have a question about an order or the demo? Send the store team a message.</p>
				<?php if ($error !== ''): ?><div class="alert alert-warning" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
				<?php if ($success !== ''): ?><div class="alert alert-success" role="status"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
				<form method="post" action="contact.php" class="box box-solid"><div class="box-body">
					<?php echo csrf_field(); ?>
					<div class="form-group"><label for="contact-name">Name</label><input id="contact-name" class="form-control" name="name" maxlength="100" required value="<?php echo htmlspecialchars(is_string($_POST['name'] ?? '') ? ($_POST['name'] ?? '') : '', ENT_QUOTES, 'UTF-8'); ?>"></div>
					<div class="form-group"><label for="contact-email">Email</label><input id="contact-email" class="form-control" type="email" name="email" maxlength="200" required value="<?php echo htmlspecialchars(is_string($_POST['email'] ?? '') ? ($_POST['email'] ?? '') : '', ENT_QUOTES, 'UTF-8'); ?>"></div>
					<div class="form-group"><label for="contact-message">Message</label><textarea id="contact-message" class="form-control" name="message" rows="6" maxlength="5000" required><?php echo htmlspecialchars(is_string($_POST['message'] ?? '') ? ($_POST['message'] ?? '') : '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
					<button type="submit" class="btn btn-primary"><i class="fa fa-paper-plane"></i> Send message</button>
				</div></form>
				<?php if (!app_env('SUPPORT_EMAIL') && !app_env('SMTP_FROM_EMAIL')): ?><p class="text-muted">The site owner has not configured a support email yet.</p><?php endif; ?>
			</div>
			<div class="col-sm-3"><?php include 'includes/sidebar.php'; ?></div>
		</div>
	</section></div></div>
	<?php include 'includes/footer.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
</body>
</html>
