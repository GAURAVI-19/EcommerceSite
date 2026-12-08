<?php
	include 'includes/session.php';
	if (empty($_SESSION['user']) || empty($user['id'])) {
		header('Location: login.php');
		exit();
	}

	$conn = $pdo->open();

	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['edit'])) {
		$curr_password = $_POST['curr_password'] ?? '';
		$email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
		$password = $_POST['password'] ?? '';
		$firstname = trim((string) ($_POST['firstname'] ?? ''));
		$lastname = trim((string) ($_POST['lastname'] ?? ''));
		$contact = trim((string) ($_POST['contact'] ?? ''));
		$address = trim((string) ($_POST['address'] ?? ''));
		if (!is_string($curr_password) || $email === false || strlen($email) > 200 || $firstname === '' || strlen($firstname) > 50 || strlen($lastname) > 50 || strlen($contact) > 100 || strlen($address) > 5000 || !is_string($password) || ($password !== '' && (strlen($password) < 10 || strlen($password) > 128))) {
			$_SESSION['error'] = 'Check the profile fields and use a password of at least 10 characters.';
			$pdo->close();
			header('Location: profile.php');
			exit();
		}
		if(password_verify($curr_password, $user['password'])){
			$photo = store_uploaded_image($_FILES['photo'] ?? [], __DIR__ . '/images');
			if ($photo === false) {
				$_SESSION['error'] = 'Image must be a valid JPG, PNG, or WEBP file no larger than 5 MB.';
				$pdo->close();
				header('location: profile.php');
				exit();
			}
			if($photo !== null){
				$filename = $photo;	
			}
			else{
				$filename = $user['photo'];
			}

			if($password === ''){
				$password = $user['password'];
			}
			else{
				$password = password_hash($password, PASSWORD_DEFAULT);
			}

			try{
				$stmt = $conn->prepare("UPDATE users SET email=:email, password=:password, firstname=:firstname, lastname=:lastname, contact_info=:contact, address=:address, photo=:photo WHERE id=:id");
				$stmt->execute(['email'=>$email, 'password'=>$password, 'firstname'=>$firstname, 'lastname'=>$lastname, 'contact'=>$contact, 'address'=>$address, 'photo'=>$filename, 'id'=>$user['id']]);

				$_SESSION['success'] = 'Account updated successfully';
			}
			catch(PDOException $e){
				error_log('Profile update failed: ' . $e->getMessage());
				$_SESSION['error'] = 'We could not update your profile. Check that the email is not already in use.';
			}
			if ($_POST['password'] !== '') session_regenerate_id(true);
			
		}
		else{
			$_SESSION['error'] = 'Incorrect password';
		}
	}
	else{
		$_SESSION['error'] = 'Fill up edit form first';
	}

	$pdo->close();

	header('location: profile.php');

?>
