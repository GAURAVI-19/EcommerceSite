<?php
	include 'includes/session.php';

	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['upload'])) {
		$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		if ($id === false) {
			$_SESSION['error'] = 'Select a valid product.';
			header('location: products.php');
			exit();
		}
		$filename = store_uploaded_image($_FILES['photo'] ?? [], __DIR__ . '/../images');
		if ($filename === false || $filename === null) {
			$_SESSION['error'] = 'Choose a valid JPG, PNG, or WEBP image no larger than 5 MB.';
			header('location: products.php');
			exit();
		}

		$conn = $pdo->open();

		try{
			$stmt = $conn->prepare("SELECT id FROM products WHERE id=:id");
			$stmt->execute(['id'=>$id]);
			if (!$stmt->fetch()) {
				@unlink(__DIR__ . '/../images/' . basename($filename));
				$_SESSION['error'] = 'Product not found.';
			} else {
				$stmt = $conn->prepare("UPDATE products SET photo=:photo WHERE id=:id");
				$stmt->execute(['photo'=>$filename, 'id'=>$id]);
				$_SESSION['success'] = 'Product photo updated successfully';
			}
		}
		catch(PDOException $e){
			@unlink(__DIR__ . '/../images/' . basename($filename));
			error_log('Admin action failed: ' . $e->getMessage());
			$_SESSION['error'] = 'The operation could not be completed. Please try again.';
		}

		$pdo->close();
	}
	else{
		$_SESSION['error'] = 'Select product to update photo first';
	}

	header('location: products.php');
	exit();
