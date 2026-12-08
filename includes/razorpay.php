<?php

function razorpay_credentials()
{
	require_once __DIR__ . '/config.php';
	$keyId = app_env('RAZORPAY_KEY_ID');
	$keySecret = app_env('RAZORPAY_KEY_SECRET');
	if (!$keyId || !$keySecret) {
		throw new RuntimeException('Razorpay is not configured. Set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET.');
	}
	return [$keyId, $keySecret];
}

function razorpay_request($method, $path, $payload = null)
{
	[$keyId, $keySecret] = razorpay_credentials();
	$curl = curl_init('https://api.razorpay.com/v1' . $path);
	$options = [
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_CUSTOMREQUEST => $method,
		CURLOPT_USERPWD => $keyId . ':' . $keySecret,
		CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
		CURLOPT_CONNECTTIMEOUT => 10,
		CURLOPT_TIMEOUT => 25,
		CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
	];
	if ($payload !== null) {
		$options[CURLOPT_POSTFIELDS] = json_encode($payload);
	}
	curl_setopt_array($curl, $options);
	$response = curl_exec($curl);
	$httpStatus = curl_getinfo($curl, CURLINFO_HTTP_CODE);
	$curlError = curl_error($curl);
	curl_close($curl);
	if ($response === false || $httpStatus < 200 || $httpStatus >= 300) {
		error_log('Razorpay API request failed: ' . $curlError . ' (HTTP ' . $httpStatus . ')');
		throw new RuntimeException('Unable to complete the payment request. Please try again.');
	}
	$data = json_decode($response, true);
	if (!is_array($data)) {
		throw new RuntimeException('The payment provider returned an invalid response.');
	}
	return $data;
}

function current_cart_items(PDO $conn, $userId)
{
	$stmt = $conn->prepare('SELECT cart.product_id, cart.quantity, products.name, products.price, products.photo FROM cart INNER JOIN products ON products.id = cart.product_id WHERE cart.user_id = :user_id ORDER BY cart.id');
	$stmt->execute(['user_id' => $userId]);
	return $stmt->fetchAll();
}

function amount_in_paise(array $items)
{
	$totalPaise = 0;
	foreach ($items as $item) {
		$quantity = filter_var($item['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
		$price = filter_var($item['price'], FILTER_VALIDATE_FLOAT);
		if ($quantity === false || $price === false || $price <= 0) {
			throw new RuntimeException('The cart contains an invalid item. Please review your cart.');
		}
		$totalPaise += (int) round($price * 100) * $quantity;
	}
	return $totalPaise;
}
