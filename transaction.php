<?php
include 'includes/session.php';

if (empty($_SESSION['user']) || empty($user['id'])) {
	json_response(['error' => true, 'message' => 'Please sign in to view this transaction.'], 401);
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
	json_response(['error' => true, 'message' => 'Invalid transaction.'], 422);
}

try {
	$conn = $pdo->open();
	$owner = $conn->prepare('SELECT pay_id, sales_date FROM sales WHERE id = :id AND user_id = :user_id');
	$owner->execute(['id' => $id, 'user_id' => $user['id']]);
	$sale = $owner->fetch(PDO::FETCH_ASSOC);
	if (!$sale) {
		$pdo->close();
		json_response(['error' => true, 'message' => 'Transaction not found.'], 404);
	}

	$output = [
		'list' => '',
		'transaction' => htmlspecialchars($sale['pay_id'], ENT_QUOTES, 'UTF-8'),
		'date' => date('M d, Y', strtotime($sale['sales_date'])),
	];
	$stmt = $conn->prepare('SELECT COALESCE(details.product_name, products.name) AS line_name, COALESCE(details.unit_price, products.price) AS line_price, details.quantity FROM details LEFT JOIN products ON products.id = details.product_id WHERE details.sales_id = :id');
	$stmt->execute(['id' => $id]);
	$total = 0;
	foreach ($stmt as $row) {
		$quantity = (int) $row['quantity'];
		$subtotal = (float) $row['line_price'] * $quantity;
		$total += $subtotal;
		$output['list'] .= '<tr class="prepend_items"><td>' . htmlspecialchars($row['line_name'] ?? 'Product', ENT_QUOTES, 'UTF-8') . '</td><td>&#8377; ' . number_format((float) $row['line_price'], 2) . '</td><td>' . $quantity . '</td><td>&#8377; ' . number_format($subtotal, 2) . '</td></tr>';
	}
	$output['total'] = '<b>&#8377; ' . number_format($total, 2) . '</b>';
	$pdo->close();
	json_response($output);
} catch (Throwable $e) {
	if (isset($conn) && $conn instanceof PDO) {
		$pdo->close();
	}
	error_log('Transaction detail lookup failed: ' . $e->getMessage());
	json_response(['error' => true, 'message' => 'Unable to load this transaction.'], 500);
}
