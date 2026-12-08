<?php
include 'includes/session.php';

$code = $_GET['code'] ?? '';
$userId = filter_var($_GET['user'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$valid = is_string($code) && preg_match('/^[a-f0-9]{48}$/i', $code) && $userId !== false;
if ($valid) {
	$conn = $pdo->open();
	$stmt = $conn->prepare('SELECT id FROM users WHERE id = :id AND reset_code = :code AND reset_expires_at > UTC_TIMESTAMP() LIMIT 1');
	$stmt->execute(['id' => $userId, 'code' => $code]);
	$valid = (bool) $stmt->fetch(PDO::FETCH_ASSOC);
	$pdo->close();
}
if (!$valid) http_response_code(410);
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition login-page">
<div class="login-box">
	<div class="login-box-body">
		<?php if (!$valid): ?>
			<p class="login-box-msg">This password reset link is invalid or has expired.</p>
			<a href="password_forgot.php">Request another reset link</a>
		<?php else: ?>
			<?php if (!empty($_SESSION['error'])): ?>
				<div class="callout callout-danger text-center"><p><?php echo htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); ?></p></div>
				<?php unset($_SESSION['error']); ?>
			<?php endif; ?>
			<p class="login-box-msg">Choose a new password (at least 10 characters)</p>
			<form action="password_new.php?code=<?php echo rawurlencode($code); ?>&amp;user=<?php echo (int) $userId; ?>" method="POST">
				<?php echo csrf_field(); ?>
				<div class="form-group has-feedback"><input type="password" class="form-control" name="password" placeholder="New password" minlength="10" maxlength="128" required></div>
				<div class="form-group has-feedback"><input type="password" class="form-control" name="repassword" placeholder="Confirm password" minlength="10" maxlength="128" required></div>
				<button type="submit" class="btn btn-primary btn-block btn-flat" name="reset">Update password</button>
			</form>
		<?php endif; ?>
	</div>
</div>
<?php include 'includes/scripts.php'; ?>
</body>
</html>
