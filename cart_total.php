<?php
include 'includes/session.php';

$total = 0.0;
try {
	$conn = $pdo->open();
	if (!empty($_SESSION['user']) && !empty($user['id'])) {
		$stmt = $conn->prepare('SELECT cart.quantity, products.price FROM cart INNER JOIN products ON products.id = cart.product_id WHERE cart.user_id = :user_id');
		$stmt->execute(['user_id' => $user['id']]);
		foreach ($stmt as $row) {
			$total += (float) $row['price'] * (int) $row['quantity'];
		}
	} elseif (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
		$stmt = $conn->prepare('SELECT price FROM products WHERE id = :id');
		foreach ($_SESSION['cart'] as $row) {
			$productId = filter_var($row['productid'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			$quantity = filter_var($row['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
			if ($productId === false || $quantity === false) {
				continue;
			}
			$stmt->execute(['id' => $productId]);
			$product = $stmt->fetch(PDO::FETCH_ASSOC);
			if ($product) {
				$total += (float) $product['price'] * $quantity;
			}
		}
	}
	$pdo->close();
	json_response(round($total, 2));
} catch (Throwable $e) {
	if (isset($conn) && $conn instanceof PDO) {
		$pdo->close();
	}
	error_log('Unable to calculate cart total: ' . $e->getMessage());
	json_response(0.0, 500);
}
