<?php
include 'includes/session.php';

$slug = $_GET['category'] ?? '';
$slug = is_string($slug) ? $slug : '';
$conn = $pdo->open();
$stmt = $conn->prepare('SELECT id, name FROM category WHERE cat_slug = :slug');
$stmt->execute(['slug' => $slug]);
$category = $stmt->fetch(PDO::FETCH_ASSOC);
$products = [];
if ($category) {
	$stmt = $conn->prepare('SELECT id, slug, name, photo, price FROM products WHERE category_id = :category_id ORDER BY counter DESC, id DESC');
	$stmt->execute(['category_id' => $category['id']]);
	$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
	http_response_code(404);
}
$pdo->close();
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">
	<?php include 'includes/navbar.php'; ?>
	<div class="content-wrapper">
		<div class="container">
			<section class="content">
				<div class="row">
					<div class="col-sm-9">
						<?php if (!$category): ?>
							<h1 class="page-header">Category not found</h1>
							<p>This category may have been removed. <a href="index.php">Browse all products</a>.</p>
						<?php else: ?>
							<h1 class="page-header"><?php echo htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?></h1>
							<?php if (!$products): ?>
								<div class="alert alert-info">No products are listed in this category yet.</div>
							<?php else: ?>
								<div class="row">
									<?php foreach ($products as $row): ?>
										<?php
											$name = htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8');
											$image = 'images/' . rawurlencode(!empty($row['photo']) ? basename($row['photo']) : 'noimage.jpg');
										?>
										<div class="col-sm-4">
											<div class="box box-solid">
												<div class="box-body prod-body">
													<img src="<?php echo htmlspecialchars($image, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo $name; ?>" width="100%" height="230" class="thumbnail">
													<h5><a href="product.php?product=<?php echo rawurlencode($row['slug']); ?>"><?php echo $name; ?></a></h5>
												</div>
												<div class="box-footer"><b>&#8377; <?php echo number_format((float) $row['price'], 2); ?></b></div>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						<?php endif; ?>
					</div>
					<div class="col-sm-3"><?php include 'includes/sidebar.php'; ?></div>
				</div>
			</section>
		</div>
	</div>
	<?php include 'includes/footer.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
</body>
</html>
