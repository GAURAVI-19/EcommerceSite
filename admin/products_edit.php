<?php
include 'includes/session.php';
include 'includes/slugify.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !isset($_POST['edit'])) {
	$_SESSION['error'] = 'Submit the product edit form to continue.';
	header('Location: products.php');
	exit();
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
$categoryId = filter_var($_POST['category'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
$description = is_string($_POST['description'] ?? '') ? sanitize_rich_html($_POST['description']) : '';
$slug = slugify($name);
if ($id === false || $name === '' || strlen($name) > 200 || $slug === '' || strlen($slug) > 200 || $categoryId === false || $price === false || $price <= 0 || $price > 1000000000) {
	$_SESSION['error'] = 'Enter a valid product name, category, and positive price.';
	header('Location: products.php');
	exit();
}

$conn = $pdo->open();
$category = $conn->prepare('SELECT id FROM category WHERE id = :id');
$category->execute(['id' => $categoryId]);
$duplicate = $conn->prepare('SELECT id FROM products WHERE slug = :slug AND id <> :id LIMIT 1');
$duplicate->execute(['slug' => $slug, 'id' => $id]);
if (!$category->fetch(PDO::FETCH_ASSOC) || $duplicate->fetch(PDO::FETCH_ASSOC)) {
	$pdo->close();
	$_SESSION['error'] = 'Choose an existing category and a product name that is not already in use.';
	header('Location: products.php');
	exit();
}

try {
	$stmt = $conn->prepare('UPDATE products SET name = :name, slug = :slug, category_id = :category, price = :price, description = :description WHERE id = :id');
	$stmt->execute(['name' => $name, 'slug' => $slug, 'category' => $categoryId, 'price' => $price, 'description' => $description, 'id' => $id]);
	$_SESSION['success'] = 'Product updated successfully.';
} catch (PDOException $e) {
	error_log('Product update failed: ' . $e->getMessage());
	$_SESSION['error'] = 'We could not update this product. Please try again.';
}
$pdo->close();
header('Location: products.php');
exit();
