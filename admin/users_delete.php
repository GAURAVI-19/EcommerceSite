<?php
	include 'includes/session.php';

	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['delete'])) {
		$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		if ($id === false || $id === (int) $admin['id']) {
			$_SESSION['error'] = 'Select a valid customer account to delete.';
			header('location: users.php');
			exit();
		}

		$conn = $pdo->open();

		try{
			$stmt = $conn->prepare("DELETE FROM users WHERE id=:id AND type = 0");
			$stmt->execute(['id'=>$id]);

			$_SESSION['success'] = $stmt->rowCount() > 0 ? 'User deleted successfully' : 'User not found';
		}
		catch(PDOException $e){
			error_log('Admin action failed: ' . $e->getMessage());
			$_SESSION['error'] = 'The operation could not be completed. Please try again.';
		}

		$pdo->close();
	}
	else{
		$_SESSION['error'] = 'Select user to delete first';
	}

	header('location: users.php');
	exit();
