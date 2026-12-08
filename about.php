<?php include 'includes/session.php'; ?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">
	<?php include 'includes/navbar.php'; ?>
	<div class="content-wrapper">
		<div class="container">
			<section class="content">
				<div class="row">
					<div class="col-sm-9">
						<div class="box box-solid"><div class="box-body">
							<p class="text-uppercase text-muted">About the project</p>
							<h1 class="page-header">A simple, secure way to shop online</h1>
							<p>This AcademiaHub storefront is a PHP and MySQL e-commerce demo built to showcase product discovery, customer accounts, shopping carts, order history, and a protected administration area.</p>
							<div class="row">
								<div class="col-sm-4"><h3><i class="fa fa-search text-aqua"></i> Discover</h3><p>Browse the catalog by category or search for a product.</p></div>
								<div class="col-sm-4"><h3><i class="fa fa-shopping-cart text-aqua"></i> Shop</h3><p>Keep a cart while browsing and review totals before checkout.</p></div>
								<div class="col-sm-4"><h3><i class="fa fa-lock text-aqua"></i> Protected</h3><p>Checkout is designed for Razorpay test mode and verifies payments on the server.</p></div>
							</div>
							<p class="text-muted">This is a learning and portfolio project. Product listings and prices are sample data.</p>
							<a class="btn btn-primary" href="index.php">Browse products</a>
						</div></div>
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
