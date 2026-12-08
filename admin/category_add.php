<?php
include 'includes/session.php';
include 'includes/slugify.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !isset($_POST['add'])) {
	$_SESSION['error'] = 'Submit the category form to continue.';
	header('Location: category.php');
	exit();
}
$name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
$slug = slugify($name);
if ($name === '' || strlen($name) > 100 || $slug === '' || strlen($slug) > 150) {
	$_SESSION['error'] = 'Enter a category name with up to 100 characters.';
	header('Location: category.php');
	exit();
}

$conn = $pdo->open();
$stmt = $conn->prepare('SELECT id FROM category WHERE cat_slug = :slug OR name = :name LIMIT 1');
$stmt->execute(['slug' => $slug, 'name' => $name]);
if ($stmt->fetch(PDO::FETCH_ASSOC)) {
	$_SESSION['error'] = 'A category with that name already exists.';
} else {
	try {
		$stmt = $conn->prepare('INSERT INTO category (name, cat_slug) VALUES (:name, :slug)');
		$stmt->execute(['name' => $name, 'slug' => $slug]);
		$_SESSION['success'] = 'Category added successfully.';
	} catch (PDOException $e) {
		error_log('Category creation failed: ' . $e->getMessage());
		$_SESSION['error'] = 'We could not add this category. Please try again.';
	}
}
$pdo->close();
header('Location: category.php');
exit();
