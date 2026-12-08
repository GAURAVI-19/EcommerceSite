<?php
	include '../includes/conn.php';
	if (session_status() !== PHP_SESSION_ACTIVE) {
		ini_set('session.use_strict_mode', '1');
		session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Lax']);
		session_start();
	}
	require_once __DIR__ . '/../../includes/security.php';
	require_csrf_for_post();

	if(!isset($_SESSION['admin']) || trim($_SESSION['admin']) == ''){
		header('location: ../index.php');
		exit();
	}

	$conn = $pdo->open();

	$stmt = $conn->prepare('SELECT * FROM users WHERE id = :id AND type = 1 AND status = 1');
	$stmt->execute(['id' => $_SESSION['admin']]);
	$admin = $stmt->fetch();

	$pdo->close();
	if (!$admin) {
		unset($_SESSION['admin']);
		session_regenerate_id(true);
		header('Location: ../index.php');
		exit();
	}

?>
