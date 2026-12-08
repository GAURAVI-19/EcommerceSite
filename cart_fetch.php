<?php
include 'includes/session.php';

$output = ['list' => '', 'count' => 0];

try {
	$conn = $pdo->open();
	if (!empty($_SESSION['user']) && !empty($user['id'])) {
		$stmt = $conn->prepare('SELECT cart.quantity, products.slug, products.photo, products.name AS product_name, category.name AS category_name FROM cart INNER JOIN products ON products.id = cart.product_id LEFT JOIN category ON category.id = products.category_id WHERE cart.user_id = :user_id ORDER BY cart.id');
		$stmt->execute(['user_id' => $user['id']]);
		$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
	} else {
		$items = [];
		foreach (($_SESSION['cart'] ?? []) as $row) {
			$productId = filter_var($row['productid'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			$quantity = filter_var($row['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
			if ($productId === false || $quantity === false) continue;
			$stmt = $conn->prepare('SELECT products.slug, products.photo, products.name AS product_name, category.name AS category_name FROM products LEFT JOIN category ON category.id = products.category_id WHERE products.id = :id');
			$stmt->execute(['id' => $productId]);
			$product = $stmt->fetch(PDO::FETCH_ASSOC);
			if ($product) {
				$product['quantity'] = $quantity;
				$items[] = $product;
			}
		}
	}

	foreach ($items as $item) {
		$output['count'] += (int) $item['quantity'];
		$image = 'images/' . rawurlencode(!empty($item['photo']) ? basename($item['photo']) : 'noimage.jpg');
		$name = htmlspecialchars($item['product_name'], ENT_QUOTES, 'UTF-8');
		$category = htmlspecialchars($item['category_name'] ?? 'Product', ENT_QUOTES, 'UTF-8');
		$shortName = (strlen($name) > 30) ? substr($name, 0, 27) . '...' : $name;
		$output['list'] .= '<li><a href="product.php?product=' . rawurlencode($item['slug']) . '"><div class="pull-left"><img src="' . $image . '" class="thumbnail" alt="' . $name . '"></div><h4><b>' . $category . '</b><small>&times; ' . (int) $item['quantity'] . '</small></h4><p>' . $shortName . '</p></a></li>';
	}
	$pdo->close();
	json_response($output);
} catch (Throwable $e) {
	if (isset($conn) && $conn instanceof PDO) $pdo->close();
	error_log('Unable to fetch cart: ' . $e->getMessage());
	json_response(['list' => '', 'count' => 0, 'error' => true, 'message' => 'Unable to load your cart.'], 500);
}
