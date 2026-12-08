<?php
include 'includes/session.php';

$keyword = $_GET['keyword'] ?? ($_POST['keyword'] ?? '');
$keyword = is_string($keyword) ? trim($keyword) : '';
$keyword = mb_substr($keyword, 0, 100, 'UTF-8');
$products = [];
if ($keyword !== '') {
	$conn = $pdo->open();
	$stmt = $conn->prepare('SELECT id, slug, name, photo, price FROM products WHERE name LIKE :keyword ORDER BY counter DESC, id DESC LIMIT 30');
	$stmt->execute(['keyword' => '%' . $keyword . '%']);
	$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
	$pdo->close();
}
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
						<h1 class="page-header"><?php echo $products ? 'Search results for' : 'No results found for'; ?> <i><?php echo htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8'); ?></i></h1>
						<?php if (!$products): ?>
							<div class="alert alert-info">Try another product name or browse the product categories.</div>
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
