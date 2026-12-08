<?php
	include 'includes/session.php';

	$conn = $pdo->open();

	$output = array('error'=>false);

	$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
	$qty = filter_var($_POST['qty'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
	if ($id === false || $qty === false) {
		json_response(['error' => true, 'message' => 'Choose a quantity from 1 to 99.'], 422);
	}

	if(isset($_SESSION['user'])){
		try{
			$stmt = $conn->prepare("UPDATE cart SET quantity=:quantity WHERE id=:id AND user_id=:user_id");
			$stmt->execute(['quantity'=>$qty, 'id'=>$id, 'user_id'=>$user['id']]);
			if ($stmt->rowCount() === 0) {
				$exists = $conn->prepare('SELECT id FROM cart WHERE id = :id AND user_id = :user_id');
				$exists->execute(['id' => $id, 'user_id' => $user['id']]);
				$output['error'] = !$exists->fetch(PDO::FETCH_ASSOC);
			}
			$output['message'] = $output['error'] ? 'Cart item not found.' : 'Updated';
		}
		catch(PDOException $e){
			error_log('Unable to update cart item: ' . $e->getMessage());
			$output['error'] = true;
			$output['message'] = 'Unable to update this item. Please try again.';
		}
	}
	else{
		$output['error'] = true;
		$output['message'] = 'Cart item not found.';
		foreach(($_SESSION['cart'] ?? []) as $key => $row){
			if((int) ($row['productid'] ?? 0) === $id){
				$_SESSION['cart'][$key]['quantity'] = $qty;
				$output['error'] = false;
				$output['message'] = 'Updated';
				break;
			}
		}
	}

	$pdo->close();
	json_response($output, $output['error'] ? 404 : 200);

?>
