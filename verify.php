<?php
	include 'includes/session.php';

	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !isset($_POST['login'])) {
		$_SESSION['error'] = 'Submit the sign-in form to continue.';
		header('Location: login.php');
		exit();
	}

	$email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
	$password = $_POST['password'] ?? '';
	if ($email === false || !is_string($password) || $password === '') {
		$_SESSION['error'] = 'Enter a valid email and password.';
		header('Location: login.php');
		exit();
	}

	$conn = $pdo->open();
	try {
		$stmt = $conn->prepare('SELECT id, password, type, status FROM users WHERE email = :email LIMIT 1');
		$stmt->execute(['email' => $email]);
		$row = $stmt->fetch(PDO::FETCH_ASSOC);

		if ($row && !empty($row['status']) && password_verify($password, $row['password'])) {
			session_regenerate_id(true);
			unset($_SESSION['user'], $_SESSION['admin']);
			if (!empty($row['type'])) {
				$_SESSION['admin'] = (int) $row['id'];
				$destination = 'admin/home.php';
			} else {
				$_SESSION['user'] = (int) $row['id'];
				$destination = 'cart_view.php';
			}
			$pdo->close();
			header('Location: ' . $destination);
			exit();
		} else {
			$_SESSION['error'] = 'Email or password is incorrect, or the account is not active.';
		}
	} catch (PDOException $e) {
		error_log('Sign-in failed: ' . $e->getMessage());
		$_SESSION['error'] = 'Sign-in is temporarily unavailable. Please try again.';
	}

	$pdo->close();
	header('Location: login.php');
	exit();

?>
