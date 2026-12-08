<?php
	include 'includes/session.php';

	if(isset($_POST['edit'])){
		$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$firstname = is_string($_POST['firstname'] ?? null) ? trim($_POST['firstname']) : '';
		$lastname = is_string($_POST['lastname'] ?? null) ? trim($_POST['lastname']) : '';
		$email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
		$password = $_POST['password'] ?? '';
		$address = is_string($_POST['address'] ?? null) ? trim($_POST['address']) : '';
		$contact = is_string($_POST['contact'] ?? null) ? trim($_POST['contact']) : '';
		if ($id === false || $firstname === '' || strlen($firstname) > 50 || strlen($lastname) > 50 || $email === false || strlen($email) > 200 || !is_string($password) || ($password !== '' && (strlen($password) < 10 || strlen($password) > 128)) || strlen($address) > 5000 || strlen($contact) > 100) {
			$_SESSION['error'] = 'Check the account details and password length.';
			header('Location: users.php');
			exit();
		}

		$conn = $pdo->open();
		$stmt = $conn->prepare("SELECT * FROM users WHERE id=:id");
		$stmt->execute(['id'=>$id]);
		$row = $stmt->fetch();
		if (!$row) {
			$pdo->close();
			$_SESSION['error'] = 'User not found.';
			header('Location: users.php');
			exit();
		}

		if($password === ''){
			$password = $row['password'];
		} else {
			$password = password_hash($password, PASSWORD_DEFAULT);
		}

		try{
			$stmt = $conn->prepare("UPDATE users SET email=:email, password=:password, firstname=:firstname, lastname=:lastname, address=:address, contact_info=:contact WHERE id=:id");
			$stmt->execute(['email'=>$email, 'password'=>$password, 'firstname'=>$firstname, 'lastname'=>$lastname, 'address'=>$address, 'contact'=>$contact, 'id'=>$id]);
			$_SESSION['success'] = 'User updated successfully';

		}
		catch(PDOException $e){
			error_log('Admin action failed: ' . $e->getMessage());
$_SESSION['error'] = 'The operation could not be completed. Please try again.';
		}
		

		$pdo->close();
	}
	else{
		$_SESSION['error'] = 'Fill up edit user form first';
	}

	header('location: users.php');

?>
