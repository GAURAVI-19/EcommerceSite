<?php
	include 'includes/session.php';

	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['activate'])) {
		$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		if ($id === false) {
			$_SESSION['error'] = 'Select a valid user to activate.';
			header('location: users.php');
			exit();
		}

		$conn = $pdo->open();

		try{
			$stmt = $conn->prepare("UPDATE users SET status=:status WHERE id=:id");
			$stmt->execute(['status'=>1, 'id'=>$id]);
			$_SESSION['success'] = 'User activated successfully';
		}
		catch(PDOException $e){
			error_log('Admin action failed: ' . $e->getMessage());
			$_SESSION['error'] = 'The operation could not be completed. Please try again.';
		}

		$pdo->close();
	}
	else{
		$_SESSION['error'] = 'Select user to activate first';
	}

	header('location: users.php');
	exit();
