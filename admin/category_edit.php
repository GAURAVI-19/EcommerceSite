<?php
include 'includes/session.php';
include 'includes/slugify.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !isset($_POST['edit'])) {
	$_SESSION['error'] = 'Submit the category edit form to continue.';
	header('Location: category.php');
	exit();
}
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
$slug = slugify($name);
if ($id === false || $name === '' || strlen($name) > 100 || $slug === '' || strlen($slug) > 150) {
	$_SESSION['error'] = 'Enter a category name with up to 100 characters.';
	header('Location: category.php');
	exit();
}

$conn = $pdo->open();
$duplicate = $conn->prepare('SELECT id FROM category WHERE cat_slug = :slug AND id <> :id LIMIT 1');
$duplicate->execute(['slug' => $slug, 'id' => $id]);
if ($duplicate->fetch(PDO::FETCH_ASSOC)) {
	$_SESSION['error'] = 'A category with that name already exists.';
} else {
	try {
		$stmt = $conn->prepare('UPDATE category SET name = :name, cat_slug = :slug WHERE id = :id');
		$stmt->execute(['name' => $name, 'slug' => $slug, 'id' => $id]);
		$_SESSION['success'] = 'Category updated successfully.';
	} catch (PDOException $e) {
		error_log('Category update failed: ' . $e->getMessage());
		$_SESSION['error'] = 'We could not update this category. Please try again.';
	}
}
$pdo->close();
header('Location: category.php');
exit();
