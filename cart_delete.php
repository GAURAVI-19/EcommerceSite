<?php
	include 'includes/session.php';

	$conn = $pdo->open();

	$output = array('error'=>false);
	$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
	if ($id === false) {
		json_response(['error' => true, 'message' => 'Invalid cart item.'], 422);
	}

	if(isset($_SESSION['user'])){
		try{
			$stmt = $conn->prepare("DELETE FROM cart WHERE id=:id AND user_id=:user_id");
			$stmt->execute(['id'=>$id, 'user_id'=>$user['id']]);
			$output['error'] = $stmt->rowCount() === 0;
			$output['message'] = $output['error'] ? 'Cart item not found.' : 'Deleted';
			
		}
		catch(PDOException $e){
			error_log('Unable to delete cart item: ' . $e->getMessage());
			$output['error'] = true;
			$output['message'] = 'Unable to remove this item. Please try again.';
		}
	}
	else{
		$output['error'] = true;
		$output['message'] = 'Cart item not found.';
		foreach(($_SESSION['cart'] ?? []) as $key => $row){
			if((int) ($row['productid'] ?? 0) === $id){
				unset($_SESSION['cart'][$key]);
				$output['error'] = false;
				$output['message'] = 'Deleted';
				break;
			}
		}
	}

	$pdo->close();
	json_response($output, $output['error'] ? 404 : 200);

?>
