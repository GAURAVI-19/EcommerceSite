<?php
	include 'includes/session.php';

	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['upload'])) {
		$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		if ($id === false) {
			$_SESSION['error'] = 'Select a valid user.';
			header('location: users.php');
			exit();
		}
		$filename = store_uploaded_image($_FILES['photo'] ?? [], __DIR__ . '/../images');
		if ($filename === false || $filename === null) {
			$_SESSION['error'] = 'Choose a valid JPG, PNG, or WEBP image no larger than 5 MB.';
			header('location: users.php');
			exit();
		}

		$conn = $pdo->open();

		try{
			$stmt = $conn->prepare("UPDATE users SET photo=:photo WHERE id=:id");
			$stmt->execute(['photo'=>$filename, 'id'=>$id]);
			$_SESSION['success'] = 'User photo updated successfully';
		}
		catch(PDOException $e){
			@unlink(__DIR__ . '/../images/' . basename($filename));
			error_log('Admin action failed: ' . $e->getMessage());
			$_SESSION['error'] = 'The operation could not be completed. Please try again.';
		}

		$pdo->close();
	}
	else{
		$_SESSION['error'] = 'Select user to update photo first';
	}

	header('location: users.php');
	exit();
