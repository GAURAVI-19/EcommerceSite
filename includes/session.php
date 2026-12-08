<?php
	include 'includes/conn.php';
	if (session_status() !== PHP_SESSION_ACTIVE) {
		ini_set('session.use_strict_mode', '1');
		session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Lax']);
		session_start();
	}
	require_once __DIR__ . '/security.php';
	require_csrf_for_post();

	if(!defined('SKIP_SESSION_REDIRECT') && isset($_SESSION['admin'])){
		header('location: admin/home.php');
		exit();
	}

	if(isset($_SESSION['user'])){
		$conn = $pdo->open();

		try{
			$stmt = $conn->prepare("SELECT * FROM users WHERE id=:id");
			$stmt->execute(['id'=>$_SESSION['user']]);
			$user = $stmt->fetch();
			if (!$user || empty($user['status']) || !empty($user['type'])) {
				unset($_SESSION['user']);
				session_regenerate_id(true);
				header('Location: login.php');
				exit();
			}
		}
		catch(PDOException $e){
			error_log('Unable to load signed-in user: ' . $e->getMessage());
			http_response_code(503);
			exit('Account details are temporarily unavailable. Please try again later.');
		}

		$pdo->close();
	}
?>
