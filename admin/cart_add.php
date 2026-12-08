<?php
	include 'includes/session.php';

	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['add'])) {
		$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$product = filter_var($_POST['product'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
		if ($id === false || $product === false || $quantity === false) {
			$_SESSION['error'] = 'Select a valid product and quantity between 1 and 99.';
			header('location: ' . ($id !== false ? 'cart.php?user=' . $id : 'users.php'));
			exit();
		}

		$conn = $pdo->open();

		$stmt = $conn->prepare("SELECT COUNT(*) AS numrows FROM cart WHERE user_id=:user AND product_id=:id");
		$stmt->execute(['user'=>$id, 'id'=>$product]);
		$row = $stmt->fetch();

		if($row['numrows'] > 0){
			$_SESSION['error'] = 'Product already exists in cart';
		}
		else{
			try{
				$stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (:user, :product, :quantity)");
				$stmt->execute(['user'=>$id, 'product'=>$product, 'quantity'=>$quantity]);

				$_SESSION['success'] = 'Product added to cart';
			}
			catch(PDOException $e){
				error_log('Admin action failed: ' . $e->getMessage());
				$_SESSION['error'] = 'The operation could not be completed. Please try again.';
			}
		}

		$pdo->close();

		header('location: cart.php?user='.$id);
		exit();
	}

	header('location: users.php');
	exit();
