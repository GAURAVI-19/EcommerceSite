<?php
include 'includes/session.php';

$code = $_GET['code'] ?? '';
$userId = filter_var($_GET['user'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$output = '';
if (!is_string($code) || !preg_match('/^[a-f0-9]{48}$/i', $code) || $userId === false) {
	http_response_code(400);
	$output = '<div class="alert alert-warning">This activation link is invalid.</div>';
} else {
	try {
		$conn = $pdo->open();
		$stmt = $conn->prepare('SELECT id, email, status FROM users WHERE id = :id AND activate_code = :code LIMIT 1');
		$stmt->execute(['id' => $userId, 'code' => $code]);
		$account = $stmt->fetch(PDO::FETCH_ASSOC);
		if (!$account) {
			http_response_code(410);
			$output = '<div class="alert alert-warning">This activation link is invalid or has already been used.</div>';
		} elseif (!empty($account['status'])) {
			$output = '<div class="alert alert-info">This account is already active. You can sign in.</div>';
		} else {
			$activate = $conn->prepare("UPDATE users SET status = 1, activate_code = '' WHERE id = :id AND activate_code = :code AND status = 0");
			$activate->execute(['id' => $account['id'], 'code' => $code]);
			if ($activate->rowCount() !== 1) {
				http_response_code(409);
				$output = '<div class="alert alert-warning">We could not activate this account. Request a new activation link.</div>';
			} else {
				$email = htmlspecialchars($account['email'], ENT_QUOTES, 'UTF-8');
				$output = '<div class="alert alert-success">Account activated for <b>' . $email . '</b>.</div>';
			}
		}
		$pdo->close();
	} catch (Throwable $e) {
		if (isset($conn) && $conn instanceof PDO) $pdo->close();
		error_log('Account activation failed: ' . $e->getMessage());
		http_response_code(503);
		$output = '<div class="alert alert-warning">Account activation is temporarily unavailable. Please try again later.</div>';
	}
}
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">
	<?php include 'includes/navbar.php'; ?>
	<div class="content-wrapper"><div class="container"><section class="content">
		<div class="row"><div class="col-sm-9">
			<h1 class="page-header">Account activation</h1>
			<?php echo $output; ?>
			<p><a href="login.php">Sign in</a> · <a href="index.php">Browse the store</a></p>
		</div><div class="col-sm-3"><?php include 'includes/sidebar.php'; ?></div></div>
	</section></div></div>
	<?php include 'includes/footer.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
</body>
</html>
