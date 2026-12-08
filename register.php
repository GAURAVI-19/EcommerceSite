<?php
	use PHPMailer\PHPMailer\PHPMailer;
	use PHPMailer\PHPMailer\Exception;

	include 'includes/session.php';

	if(isset($_POST['signup'])){
		$firstname = trim((string) ($_POST['firstname'] ?? ''));
		$lastname = trim((string) ($_POST['lastname'] ?? ''));
		$email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
		$password = $_POST['password'] ?? '';
		$repassword = $_POST['repassword'] ?? '';
		if (strlen($firstname) > 50 || strlen($lastname) > 50 || $email === false || strlen($email) > 200 || !is_string($password) || strlen($password) < 10 || strlen($password) > 128 || !is_string($repassword) || $password !== $repassword) {
			$_SESSION['error'] = 'Enter a valid name and email, and use a matching password with at least 10 characters.';
			header('Location: signup.php');
			exit();
		}

		$_SESSION['firstname'] = $firstname;
		$_SESSION['lastname'] = $lastname;
		$_SESSION['email'] = $email;

		require_once 'recaptcha/src/autoload.php';
		$captchaSecret = app_env('RECAPTCHA_SECRET_KEY');
		$captchaResponse = $_POST['g-recaptcha-response'] ?? '';
		if (!$captchaSecret) {
			$_SESSION['error'] = 'Registration is not configured. Set the reCAPTCHA keys in the server environment.';
			header('Location: signup.php');
			exit();
		}
		if (!is_string($captchaResponse) || $captchaResponse === '') {
			$_SESSION['error'] = 'Please complete the reCAPTCHA check.';
			header('Location: signup.php');
			exit();
		}
		$recaptcha = new \ReCaptcha\ReCaptcha($captchaSecret, new \ReCaptcha\RequestMethod\CurlPost());
		$resp = $recaptcha->verify($captchaResponse, $_SERVER['REMOTE_ADDR'] ?? '');
		if (!$resp->isSuccess()) {
			$_SESSION['error'] = 'Please complete the reCAPTCHA check and try again.';
			header('Location: signup.php');
			exit();
		}

		if($password != $repassword){
			$_SESSION['error'] = 'Passwords did not match';
			header('location: signup.php');
		}
		else{
			$conn = $pdo->open();

			$stmt = $conn->prepare("SELECT COUNT(*) AS numrows FROM users WHERE email=:email");
			$stmt->execute(['email'=>$email]);
			$row = $stmt->fetch();
			if($row['numrows'] > 0){
				$_SESSION['error'] = 'Email already taken';
				header('location: signup.php');
			}
			else{
				$now = date('Y-m-d');
				$password = password_hash($password, PASSWORD_DEFAULT);

				//generate code
				$code = bin2hex(random_bytes(24));

				try{
					$stmt = $conn->prepare("INSERT INTO users (email, password, firstname, lastname, activate_code, created_on) VALUES (:email, :password, :firstname, :lastname, :code, :now)");
					$stmt->execute(['email'=>$email, 'password'=>$password, 'firstname'=>$firstname, 'lastname'=>$lastname, 'code'=>$code, 'now'=>$now]);
					$userid = $conn->lastInsertId();

					$baseUrl = rtrim(app_env('APP_URL', 'http://localhost/ecommerce'), '/');
					$message = "
						<h2>Thank you for Registering.</h2>
						<p>Your Account:</p>
						<p>Email: ".$email."</p>
						<p>Please click the link below to activate your account.</p>
						<a href='".$baseUrl."/activate.php?code=".rawurlencode($code)."&amp;user=".(int)$userid."'>Activate Account</a>
					";

					//Load phpmailer
		    		require 'vendor/autoload.php';

		    		$mail = new PHPMailer(true);                             
				    try {
				        //Server settings
				        $mail->isSMTP();                                     
				        $mail->Host = app_env('SMTP_HOST', 'smtp.gmail.com');
				        $mail->SMTPAuth = true;                               
			        $mail->Username = app_env('SMTP_USERNAME');
			        $mail->Password = app_env('SMTP_PASSWORD');
			        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
			        $mail->Port = (int) app_env('SMTP_PORT', '587');

			        $mail->setFrom(app_env('SMTP_FROM_EMAIL') ?: $mail->Username);
				        
				        //Recipients
				        $mail->addAddress($email);              
			        $mail->addReplyTo(app_env('SMTP_FROM_EMAIL') ?: $mail->Username);
				       
				        //Content
				        $mail->isHTML(true);                                  
				        $mail->Subject = 'ECommerce Site Sign Up';
				        $mail->Body    = $message;

				        $mail->send();

				        unset($_SESSION['firstname']);
				        unset($_SESSION['lastname']);
				        unset($_SESSION['email']);

				        $_SESSION['success'] = 'Account created. Check your email to activate.';
				        header('location: signup.php');

				    } 
				    catch (Exception $e) {
					error_log('Registration email delivery failed: ' . $mail->ErrorInfo);
					$_SESSION['error'] = 'We could not send the activation email. Please try again later.';
				        header('location: signup.php');
				    }


				}
				catch(PDOException $e){
					error_log('Registration insert failed: ' . $e->getMessage());
					$_SESSION['error'] = 'We could not create the account. Please try again.';
					header('location: register.php');
				}

				$pdo->close();

			}

		}

	}
	else{
		$_SESSION['error'] = 'Fill up signup form first';
		header('location: signup.php');
	}

?>
