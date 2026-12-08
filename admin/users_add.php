<?php
	include 'includes/session.php';

	if(isset($_POST['add'])){
		$firstname = is_string($_POST['firstname'] ?? null) ? trim($_POST['firstname']) : '';
		$lastname = is_string($_POST['lastname'] ?? null) ? trim($_POST['lastname']) : '';
		$email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
		$password = $_POST['password'] ?? '';
		$address = is_string($_POST['address'] ?? null) ? trim($_POST['address']) : '';
		$contact = is_string($_POST['contact'] ?? null) ? trim($_POST['contact']) : '';
		if ($firstname === '' || strlen($firstname) > 50 || strlen($lastname) > 50 || $email === false || strlen($email) > 200 || !is_string($password) || strlen($password) < 10 || strlen($password) > 128 || strlen($address) > 5000 || strlen($contact) > 100) {
			$_SESSION['error'] = 'Enter valid account details and use a password of at least 10 characters.';
			header('Location: users.php');
			exit();
		}

		$conn = $pdo->open();

		$stmt = $conn->prepare("SELECT *, COUNT(*) AS numrows FROM users WHERE email=:email");
		$stmt->execute(['email'=>$email]);
		$row = $stmt->fetch();

		if($row['numrows'] > 0){
			$_SESSION['error'] = 'Email already taken';
		}
		else{
			$password = password_hash($password, PASSWORD_DEFAULT);
			$filename = store_uploaded_image($_FILES['photo'] ?? [], __DIR__ . '/../images');
			if ($filename === false) {
				$_SESSION['error'] = 'Image must be a valid JPG, PNG, or WEBP file no larger than 5 MB.';
				header('location: users.php');
				exit();
			}
			$now = date('Y-m-d');
			$filename = $filename ?: '';
			try{
				$stmt = $conn->prepare("INSERT INTO users (email, password, firstname, lastname, address, contact_info, photo, status, created_on) VALUES (:email, :password, :firstname, :lastname, :address, :contact, :photo, :status, :created_on)");
				$stmt->execute(['email'=>$email, 'password'=>$password, 'firstname'=>$firstname, 'lastname'=>$lastname, 'address'=>$address, 'contact'=>$contact, 'photo'=>$filename, 'status'=>1, 'created_on'=>$now]);
				$_SESSION['success'] = 'User added successfully';

			}
			catch(PDOException $e){
				error_log('Admin action failed: ' . $e->getMessage());
$_SESSION['error'] = 'The operation could not be completed. Please try again.';
			}
		}

		$pdo->close();
	}
	else{
		$_SESSION['error'] = 'Fill up user form first';
	}

	header('location: users.php');

?>
