<?php
	include 'includes/session.php';

	if(isset($_GET['return'])){
		$candidate = basename((string) $_GET['return']);
		$return = preg_match('/^[A-Za-z0-9_-]+\.php$/', $candidate) ? $candidate : 'home.php';
		
	}
	else{
		$return = 'home.php';
	}

	if(isset($_POST['save'])){
		$curr_password = $_POST['curr_password'] ?? '';
		$email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
		$password = $_POST['password'] ?? '';
		$firstname = is_string($_POST['firstname'] ?? null) ? trim($_POST['firstname']) : '';
		$lastname = is_string($_POST['lastname'] ?? null) ? trim($_POST['lastname']) : '';
		if (!is_string($curr_password) || $email === false || strlen($email) > 200 || $firstname === '' || strlen($firstname) > 50 || strlen($lastname) > 50 || !is_string($password) || ($password !== '' && (strlen($password) < 10 || strlen($password) > 128))) {
			$_SESSION['error'] = 'Check the account details and password length.';
			header('Location: ' . $return);
			exit();
		}
		if(password_verify($curr_password, $admin['password'])){
			$photo = store_uploaded_image($_FILES['photo'] ?? [], __DIR__ . '/../images');
			if ($photo === false) {
				$_SESSION['error'] = 'Image must be a valid JPG, PNG, or WEBP file no larger than 5 MB.';
				header('location:' . $return);
				exit();
			}
			if($photo !== null){
				$filename = $photo;	
			}
			else{
				$filename = $admin['photo'];
			}

			if($password === ''){
				$password = $admin['password'];
			}
			else{
				$password = password_hash($password, PASSWORD_DEFAULT);
			}

			$conn = $pdo->open();

			try{
				$stmt = $conn->prepare("UPDATE users SET email=:email, password=:password, firstname=:firstname, lastname=:lastname, photo=:photo WHERE id=:id");
				$stmt->execute(['email'=>$email, 'password'=>$password, 'firstname'=>$firstname, 'lastname'=>$lastname, 'photo'=>$filename, 'id'=>$admin['id']]);

				$_SESSION['success'] = 'Account updated successfully';
			}
			catch(PDOException $e){
				error_log('Admin action failed: ' . $e->getMessage());
				$_SESSION['error'] = 'We could not update the account. Check that the email is not already in use.';
			}
			if (is_string($_POST['password'] ?? null) && $_POST['password'] !== '') session_regenerate_id(true);

			$pdo->close();
			
		}
		else{
			$_SESSION['error'] = 'Incorrect password';
		}
	}
	else{
		$_SESSION['error'] = 'Fill up required details first';
	}

	header('location:'.$return);

?>
