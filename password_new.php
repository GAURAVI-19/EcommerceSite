<?php
include 'includes/session.php';

$code = $_GET['code'] ?? '';
$userId = filter_var($_GET['user'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!is_string($code) || !preg_match('/^[a-f0-9]{48}$/i', $code) || $userId === false) {
	header('Location: password_forgot.php');
	exit();
}
$resetUrl = 'password_reset.php?code=' . rawurlencode($code) . '&user=' . (int) $userId;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !isset($_POST['reset'])) {
	header('Location: ' . $resetUrl);
	exit();
}

$password = $_POST['password'] ?? '';
$confirmation = $_POST['repassword'] ?? '';
if (!is_string($password) || strlen($password) < 10 || strlen($password) > 128 || !is_string($confirmation) || !hash_equals($password, $confirmation)) {
	$_SESSION['error'] = 'Use a matching password with at least 10 characters.';
	header('Location: ' . $resetUrl);
	exit();
}

try {
	$conn = $pdo->open();
	$stmt = $conn->prepare('SELECT id FROM users WHERE id = :id AND reset_code = :code AND reset_expires_at > UTC_TIMESTAMP() LIMIT 1');
	$stmt->execute(['id' => $userId, 'code' => $code]);
	$account = $stmt->fetch(PDO::FETCH_ASSOC);
	if (!$account) {
		$pdo->close();
		$_SESSION['error'] = 'This reset link has expired. Request a new one.';
		header('Location: password_forgot.php');
		exit();
	}

	$hash = password_hash($password, PASSWORD_DEFAULT);
	$update = $conn->prepare("UPDATE users SET password = :password, reset_code = '', reset_expires_at = NULL WHERE id = :id");
	$update->execute(['password' => $hash, 'id' => $account['id']]);
	$pdo->close();
	session_regenerate_id(true);
	$_SESSION['success'] = 'Password updated. Sign in with your new password.';
	header('Location: login.php');
	exit();
} catch (Throwable $e) {
	if (isset($conn) && $conn instanceof PDO) $pdo->close();
	error_log('Password reset completion failed: ' . $e->getMessage());
	$_SESSION['error'] = 'We could not update your password. Please request a new reset link.';
	header('Location: password_forgot.php');
	exit();
}
