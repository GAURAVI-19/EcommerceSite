<?php
include 'includes/session.php';
require_once 'includes/razorpay.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_is_valid()) {
	json_response(['error' => true, 'message' => 'Your session expired. Refresh the page and try again.'], 403);
}
if (empty($_SESSION['user']) || empty($user['id'])) {
	json_response(['error' => true, 'message' => 'Please sign in before checkout.'], 401);
}

try {
	$conn = $pdo->open();
	$items = current_cart_items($conn, $user['id']);
	$amount = amount_in_paise($items);
	if (!$items || $amount < 100) {
		json_response(['error' => true, 'message' => 'Your cart is empty or below the minimum payment amount.'], 422);
	}
	$receipt = 'rcpt_' . bin2hex(random_bytes(12));
	$providerOrder = razorpay_request('POST', '/orders', [
		'amount' => $amount,
		'currency' => 'INR',
		'receipt' => $receipt,
		'notes' => ['user_id' => (string) $user['id']],
	]);
	if (empty($providerOrder['id']) || (int) ($providerOrder['amount'] ?? 0) !== $amount || ($providerOrder['currency'] ?? '') !== 'INR') {
		throw new RuntimeException('The payment provider returned an unexpected order.');
	}

	$conn->beginTransaction();
	$stmt = $conn->prepare("INSERT INTO payment_orders (user_id, provider_order_id, amount_paise, currency, status, created_at) VALUES (:user_id, :order_id, :amount, 'INR', 'created', NOW())");
	$stmt->execute(['user_id' => $user['id'], 'order_id' => $providerOrder['id'], 'amount' => $amount]);
	$localOrderId = $conn->lastInsertId();
	$itemStmt = $conn->prepare('INSERT INTO payment_order_items (payment_order_id, product_id, product_name, unit_price, quantity) VALUES (:order_id, :product_id, :name, :price, :quantity)');
	foreach ($items as $item) {
		$itemStmt->execute([
			'order_id' => $localOrderId,
			'product_id' => $item['product_id'],
			'name' => $item['name'],
			'price' => $item['price'],
			'quantity' => $item['quantity'],
		]);
	}
	$conn->commit();
	[$keyId] = razorpay_credentials();
	json_response(['error' => false, 'key_id' => $keyId, 'order_id' => $providerOrder['id'], 'amount' => $amount, 'currency' => 'INR', 'name' => 'E-Commerce Store', 'description' => 'Order payment']);
} catch (Throwable $e) {
	if (isset($conn) && $conn instanceof PDO && $conn->inTransaction()) {
		$conn->rollBack();
	}
	error_log('Unable to create payment order: ' . $e->getMessage());
	json_response(['error' => true, 'message' => $e->getMessage() === 'Razorpay is not configured. Set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET.' ? $e->getMessage() : 'Unable to start checkout. Check your cart and try again.'], 500);
}
