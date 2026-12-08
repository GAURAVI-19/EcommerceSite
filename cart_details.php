<?php
	include 'includes/session.php';
	$conn = $pdo->open();

	$output = '';

	if(isset($_SESSION['user'])){
		if(!empty($_SESSION['cart']) && is_array($_SESSION['cart'])){
			foreach($_SESSION['cart'] as $row){
				$productId = filter_var($row['productid'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
				$quantity = filter_var($row['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
				if ($productId === false || $quantity === false) continue;
				$stmt = $conn->prepare("SELECT *, COUNT(*) AS numrows FROM cart WHERE user_id=:user_id AND product_id=:product_id");
				$stmt->execute(['user_id'=>$user['id'], 'product_id'=>$productId]);
				$crow = $stmt->fetch();
				if($crow['numrows'] < 1){
					$stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (:user_id, :product_id, :quantity)");
					$stmt->execute(['user_id'=>$user['id'], 'product_id'=>$productId, 'quantity'=>$quantity]);
				}
				else{
					$stmt = $conn->prepare("UPDATE cart SET quantity=:quantity WHERE user_id=:user_id AND product_id=:product_id");
					$stmt->execute(['quantity'=>$quantity, 'user_id'=>$user['id'], 'product_id'=>$productId]);
				}
			}
			unset($_SESSION['cart']);
		}

		try{
			$total = 0;
			$stmt = $conn->prepare("SELECT cart.id AS cartid, cart.quantity, products.name, products.price, products.photo FROM cart LEFT JOIN products ON products.id=cart.product_id WHERE user_id=:user");
			$stmt->execute(['user'=>$user['id']]);
			$cartRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
			foreach($cartRows as $row){
				$image = 'images/' . rawurlencode(!empty($row['photo']) ? basename($row['photo']) : 'noimage.jpg');
				$name = htmlspecialchars($row['name'] ?? 'Product', ENT_QUOTES, 'UTF-8');
				$cartId = (int) $row['cartid'];
				$quantity = (int) $row['quantity'];
				$price = (float) $row['price'];
				$subtotal = $price * $quantity;
				$total += $subtotal;
				$output .= "
					<tr>
						<td><button type='button' data-id='".$cartId."' class='btn btn-danger btn-flat cart_delete' aria-label='Remove ".$name."'><i class='fa fa-remove'></i></button></td>
						<td><img src='".$image."' width='30' height='30' alt='".$name."'></td>
						<td>".$name."</td>
						<td>&#8377; ".number_format($price, 2)."</td>
						<td class='input-group'>
							<span class='input-group-btn'>
            					<button type='button' class='btn btn-default btn-flat minus' data-id='".$cartId."' aria-label='Decrease quantity'><i class='fa fa-minus'></i></button>
            				</span>
            				<input type='number' min='1' max='99' class='form-control' value='".$quantity."' id='qty_".$cartId."' aria-label='Quantity'>
				            <span class='input-group-btn'>
				                <button type='button' class='btn btn-default btn-flat add' data-id='".$cartId."' aria-label='Increase quantity'><i class='fa fa-plus'></i>
				                </button>
				            </span>
						</td>
						<td>&#8377; ".number_format($subtotal, 2)."</td>
					</tr>
				";
			}
			if (!$cartRows) {
				$output = "<tr><td colspan='6' align='center'>Shopping cart empty</td></tr>";
			} else {
			$output .= "
				<tr>
					<td colspan='5' align='right'><b>Total</b></td>
					<td><b>&#8377; ".number_format($total, 2)."</b></td>
				</tr>
			";
			}

		}
		catch(PDOException $e){
			error_log('Unable to load cart details: ' . $e->getMessage());
			$output .= "<tr><td colspan='6'>Your cart could not be loaded. Please try again.</td></tr>";
		}

	}
	else{
		if(!empty($_SESSION['cart']) && count($_SESSION['cart']) != 0){
			$total = 0;
			foreach($_SESSION['cart'] as $row){
				$productId = filter_var($row['productid'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
				$quantity = filter_var($row['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
				if ($productId === false || $quantity === false) continue;
				$stmt = $conn->prepare("SELECT products.id, products.name AS prodname, products.price, products.photo FROM products WHERE products.id=:id");
				$stmt->execute(['id'=>$productId]);
				$product = $stmt->fetch();
				if (!$product) continue;
				$image = 'images/' . rawurlencode(!empty($product['photo']) ? basename($product['photo']) : 'noimage.jpg');
				$name = htmlspecialchars($product['prodname'], ENT_QUOTES, 'UTF-8');
				$subtotal = $product['price']*$quantity;
				$total += $subtotal;
				$output .= "
					<tr>
						<td><button type='button' data-id='".$productId."' class='btn btn-danger btn-flat cart_delete' aria-label='Remove ".$name."'><i class='fa fa-remove'></i></button></td>
						<td><img src='".$image."' width='30' height='30' alt='".$name."'></td>
						<td>".$name."</td>
						<td>&#8377; ".number_format($product['price'], 2)."</td>
						<td class='input-group'>
							<span class='input-group-btn'>
            					<button type='button' class='btn btn-default btn-flat minus' data-id='".$productId."' aria-label='Decrease quantity'><i class='fa fa-minus'></i></button>
            				</span>
			            				<input type='number' min='1' max='99' class='form-control' value='".$quantity."' id='qty_".$productId."' aria-label='Quantity'>
				            <span class='input-group-btn'>
				                <button type='button' class='btn btn-default btn-flat add' data-id='".$productId."' aria-label='Increase quantity'><i class='fa fa-plus'></i>
				                </button>
				            </span>
						</td>
						<td>&#8377; ".number_format($subtotal, 2)."</td>
					</tr>
				";
				
			}

			$output .= "
				<tr>
					<td colspan='5' align='right'><b>Total</b></td>
					<td><b>&#8377; ".number_format($total, 2)."</b></td>
				</tr>
			";
		}

		else{
			$output .= "
				<tr>
					<td colspan='6' align='center'>Shopping cart empty</td>
				</tr>
			";
		}
		
	}

	$pdo->close();
	json_response($output);

?>

