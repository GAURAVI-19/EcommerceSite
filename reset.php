<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

include 'includes/session.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !isset($_POST['reset'])) {
	$_SESSION['success'] = 'If the address matches an account, reset instructions will be sent.';
	header('Location: password_forgot.php');
	exit();
}

// Keep the public response the same whether or not the account exists.
$_SESSION['success'] = 'If the address matches an account, reset instructions will be sent.';
$email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
if ($email !== false) {
	try {
		$conn = $pdo->open();
		$stmt = $conn->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
		$stmt->execute(['email' => $email]);
		$account = $stmt->fetch(PDO::FETCH_ASSOC);
		if ($account) {
			$code = bin2hex(random_bytes(24));
			$expiresAt = gmdate('Y-m-d H:i:s', time() + 3600);
			$update = $conn->prepare('UPDATE users SET reset_code = :code, reset_expires_at = :expires WHERE id = :id');
			$update->execute(['code' => $code, 'expires' => $expiresAt, 'id' => $account['id']]);

			try {
				require 'vendor/autoload.php';
				$mail = new PHPMailer(true);
				$mail->isSMTP();
				$mail->Host = app_env('SMTP_HOST', 'smtp.gmail.com');
				$mail->SMTPAuth = true;
				$mail->Username = app_env('SMTP_USERNAME');
				$mail->Password = app_env('SMTP_PASSWORD');
				$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
				$mail->Port = (int) app_env('SMTP_PORT', '587');
				$mail->setFrom(app_env('SMTP_FROM_EMAIL') ?: $mail->Username);
				$mail->addAddress($email);
				$mail->isHTML(true);
				$mail->Subject = 'E-Commerce Store password reset';
				$baseUrl = rtrim(app_env('APP_URL', 'http://localhost/ecommerce'), '/');
				$mail->Body = '<h2>Password reset</h2><p>This one-time link expires in one hour.</p><p><a href="' . htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') . '/password_reset.php?code=' . rawurlencode($code) . '&amp;user=' . (int) $account['id'] . '">Reset password</a></p>';
				$mail->send();
			} catch (Throwable $e) {
				$invalidate = $conn->prepare("UPDATE users SET reset_code = '', reset_expires_at = NULL WHERE id = :id");
				$invalidate->execute(['id' => $account['id']]);
				error_log('Password reset email delivery failed: ' . $e->getMessage());
			}
		}
		$pdo->close();
	} catch (Throwable $e) {
		if (isset($conn) && $conn instanceof PDO) $pdo->close();
		error_log('Password reset request failed: ' . $e->getMessage());
	}
}

header('Location: password_forgot.php');
exit();
