<?php
include 'includes/session.php';
require_once 'includes/razorpay.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_is_valid()) {
	json_response(['error' => true, 'message' => 'Your session expired. Refresh the page and try again.'], 403);
}
if (empty($_SESSION['user']) || empty($user['id'])) {
	json_response(['error' => true, 'message' => 'Please sign in again.'], 401);
}

$orderId = $_POST['razorpay_order_id'] ?? '';
$paymentId = $_POST['razorpay_payment_id'] ?? '';
$signature = $_POST['razorpay_signature'] ?? '';
if (!is_string($orderId) || !is_string($paymentId) || !is_string($signature) || !preg_match('/^order_[A-Za-z0-9]+$/', $orderId) || !preg_match('/^pay_[A-Za-z0-9]+$/', $paymentId) || !preg_match('/^[a-f0-9]{64}$/i', $signature)) {
	json_response(['error' => true, 'message' => 'The payment response is invalid.'], 422);
}

try {
	$conn = $pdo->open();
	$stmt = $conn->prepare('SELECT * FROM payment_orders WHERE provider_order_id = :order_id AND user_id = :user_id');
	$stmt->execute(['order_id' => $orderId, 'user_id' => $user['id']]);
	$localOrder = $stmt->fetch();
	if (!$localOrder) {
		json_response(['error' => true, 'message' => 'The payment order could not be found.'], 404);
	}
	if ($localOrder['status'] === 'paid') {
		json_response(['error' => false, 'message' => 'Payment was already recorded.']);
	}
	[$keyId, $keySecret] = razorpay_credentials();
	$expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $keySecret);
	if (!hash_equals($expectedSignature, $signature)) {
		json_response(['error' => true, 'message' => 'Payment signature verification failed.'], 400);
	}
	$payment = razorpay_request('GET', '/payments/' . rawurlencode($paymentId));
	if (($payment['order_id'] ?? '') !== $orderId || (int) ($payment['amount'] ?? -1) !== (int) $localOrder['amount_paise'] || ($payment['currency'] ?? '') !== 'INR' || ($payment['status'] ?? '') !== 'captured') {
		json_response(['error' => true, 'message' => 'Payment is not captured yet. Please wait a moment and contact support if the amount was deducted.'], 409);
	}

	$conn->beginTransaction();
	$lock = $conn->prepare('SELECT * FROM payment_orders WHERE id = :id AND user_id = :user_id FOR UPDATE');
	$lock->execute(['id' => $localOrder['id'], 'user_id' => $user['id']]);
	$lockedOrder = $lock->fetch();
	if ($lockedOrder['status'] === 'paid') {
		$conn->commit();
		json_response(['error' => false, 'message' => 'Payment was already recorded.']);
	}
	$details = $conn->prepare('SELECT product_id, product_name, unit_price, quantity FROM payment_order_items WHERE payment_order_id = :id');
	$details->execute(['id' => $lockedOrder['id']]);
	$orderItems = $details->fetchAll();
	if (!$orderItems) {
		throw new RuntimeException('The order has no saved items.');
	}
	$sale = $conn->prepare('INSERT INTO sales (user_id, pay_id, sales_date) VALUES (:user_id, :pay_id, :sales_date)');
	$sale->execute(['user_id' => $user['id'], 'pay_id' => $paymentId, 'sales_date' => date('Y-m-d')]);
	$saleId = $conn->lastInsertId();
	$insertDetail = $conn->prepare('INSERT INTO details (sales_id, product_id, quantity, product_name, unit_price) VALUES (:sales_id, :product_id, :quantity, :product_name, :unit_price)');
	$removeCartItem = $conn->prepare('DELETE FROM cart WHERE user_id = :user_id AND product_id = :product_id');
	foreach ($orderItems as $item) {
		$insertDetail->execute(['sales_id' => $saleId, 'product_id' => $item['product_id'], 'quantity' => $item['quantity'], 'product_name' => $item['product_name'], 'unit_price' => $item['unit_price']]);
		$removeCartItem->execute(['user_id' => $user['id'], 'product_id' => $item['product_id']]);
	}
	$markPaid = $conn->prepare("UPDATE payment_orders SET status = 'paid', payment_id = :payment_id, sales_id = :sales_id, paid_at = NOW() WHERE id = :id");
	$markPaid->execute(['payment_id' => $paymentId, 'sales_id' => $saleId, 'id' => $lockedOrder['id']]);
	$conn->commit();
	json_response(['error' => false, 'message' => 'Payment verified. Thank you for your order.']);
} catch (Throwable $e) {
	if (isset($conn) && $conn instanceof PDO && $conn->inTransaction()) {
		$conn->rollBack();
	}
	error_log('Unable to verify payment: ' . $e->getMessage());
	json_response(['error' => true, 'message' => 'We could not verify the payment. If your account was charged, please contact support.'], 500);
}
