<?php
	include 'includes/session.php';

	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['delete'])) {
		$userid = filter_var($_POST['userid'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$cartid = filter_var($_POST['cartid'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		if ($userid === false || $cartid === false) {
			$_SESSION['error'] = 'Invalid cart item.';
			header('location: ' . ($userid !== false ? 'cart.php?user=' . $userid : 'users.php'));
			exit();
		}

		$conn = $pdo->open();

		try{
			$stmt = $conn->prepare("DELETE FROM cart WHERE id=:id AND user_id=:user_id");
			$stmt->execute(['id'=>$cartid, 'user_id'=>$userid]);

			$_SESSION['success'] = 'Product deleted from cart';
		}
		catch(PDOException $e){
			error_log('Admin action failed: ' . $e->getMessage());
			$_SESSION['error'] = 'The operation could not be completed. Please try again.';
		}

		$pdo->close();

		header('location: cart.php?user='.$userid);
		exit();
	}

	header('location: users.php');
	exit();
