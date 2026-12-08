<?php
include 'includes/session.php';
include 'includes/slugify.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !isset($_POST['add'])) {
	$_SESSION['error'] = 'Submit the product form to continue.';
	header('Location: products.php');
	exit();
}

$name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
$categoryId = filter_var($_POST['category'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
$description = is_string($_POST['description'] ?? '') ? sanitize_rich_html($_POST['description']) : '';
if ($name === '' || strlen($name) > 200 || $categoryId === false || $price === false || $price <= 0 || $price > 1000000000) {
	$_SESSION['error'] = 'Enter a product name, valid category, and positive price.';
	header('Location: products.php');
	exit();
}
$slug = slugify($name);
if ($slug === '' || strlen($slug) > 200) {
	$_SESSION['error'] = 'Use a product name containing letters or numbers.';
	header('Location: products.php');
	exit();
}

$conn = $pdo->open();
$category = $conn->prepare('SELECT id FROM category WHERE id = :id');
$category->execute(['id' => $categoryId]);
$exists = $conn->prepare('SELECT id FROM products WHERE slug = :slug LIMIT 1');
$exists->execute(['slug' => $slug]);
if (!$category->fetch(PDO::FETCH_ASSOC) || $exists->fetch(PDO::FETCH_ASSOC)) {
	$pdo->close();
	$_SESSION['error'] = 'Choose an existing category and a product name that is not already in use.';
	header('Location: products.php');
	exit();
}

$filename = store_uploaded_image($_FILES['photo'] ?? [], __DIR__ . '/../images');
if ($filename === false) {
	$pdo->close();
	$_SESSION['error'] = 'Image must be a valid JPG, PNG, or WEBP file no larger than 5 MB.';
	header('Location: products.php');
	exit();
}

try {
	$stmt = $conn->prepare('INSERT INTO products (category_id, name, description, slug, price, photo) VALUES (:category, :name, :description, :slug, :price, :photo)');
	$stmt->execute(['category' => $categoryId, 'name' => $name, 'description' => $description, 'slug' => $slug, 'price' => $price, 'photo' => $filename ?: '']);
	$_SESSION['success'] = 'Product added successfully.';
} catch (PDOException $e) {
	if ($filename) @unlink(__DIR__ . '/../images/' . basename($filename));
	error_log('Product creation failed: ' . $e->getMessage());
	$_SESSION['error'] = 'We could not add this product. Please try again.';
}
$pdo->close();
header('Location: products.php');
exit();
