<?php
	include 'includes/session.php';

	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['edit'])) {
		$userid = filter_var($_POST['userid'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$cartid = filter_var($_POST['cartid'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
		if ($userid === false || $cartid === false || $quantity === false) {
			$_SESSION['error'] = 'Choose a valid quantity between 1 and 99.';
			header('location: ' . ($userid !== false ? 'cart.php?user=' . $userid : 'users.php'));
			exit();
		}

		$conn = $pdo->open();

		try{
			$stmt = $conn->prepare("UPDATE cart SET quantity=:quantity WHERE id=:id AND user_id=:user_id");
			$stmt->execute(['quantity'=>$quantity, 'id'=>$cartid, 'user_id'=>$userid]);

			$_SESSION['success'] = 'Quantity updated successfully';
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
