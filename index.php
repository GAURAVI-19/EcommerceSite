<?php include 'includes/session.php'; ?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">

	<?php include 'includes/navbar.php'; ?>
	 
	  <div class="content-wrapper">
	    <div class="container">

	      <!-- Main content -->
	      <section class="content">
	        <div class="row">
	        	<div class="col-sm-9">
	        		<?php
	        			if(isset($_SESSION['error'])){
	        				echo "
	        					<div class='alert alert-danger'>
	        						".htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8')."
	        					</div>
	        				";
	        				unset($_SESSION['error']);
	        			}
	        		?>
	        		<div id="carousel-example-generic" class="carousel slide" data-ride="carousel">
		                <ol class="carousel-indicators">
		                  <li data-target="#carousel-example-generic" data-slide-to="0" class="active"></li>
		                  <li data-target="#carousel-example-generic" data-slide-to="1" class=""></li>
		                  <li data-target="#carousel-example-generic" data-slide-to="2" class=""></li>
		                </ol>
		                <div class="carousel-inner">
		                  <div class="item active">
		                    <img src="images/banner1.png" alt="First slide">
		                  </div>
		                  <div class="item">
		                    <img src="images/banner2.png" alt="Second slide">
		                  </div>
		                  <div class="item">
		                    <img src="images/banner3.png" alt="Third slide">
		                  </div>
		                </div>
		                <a class="left carousel-control" href="#carousel-example-generic" data-slide="prev">
		                  <span class="fa fa-angle-left"></span>
		                </a>
		                <a class="right carousel-control" href="#carousel-example-generic" data-slide="next">
		                  <span class="fa fa-angle-right"></span>
		                </a>
		            </div>
				    <?php
						$conn = $pdo->open();
						$month = date('m');
						$year = date('Y');
						$sectionTitle = 'Monthly Top Sellers';

						try {
							$stmt = $conn->prepare("SELECT products.id, products.slug, products.name, products.photo, products.price, SUM(details.quantity) AS total_qty
								FROM details
								INNER JOIN sales ON sales.id = details.sales_id
								INNER JOIN products ON products.id = details.product_id
								WHERE MONTH(sales.sales_date) = :month AND YEAR(sales.sales_date) = :year
								GROUP BY products.id
								ORDER BY total_qty DESC
								LIMIT 6");
							$stmt->execute(['month' => $month, 'year' => $year]);
							$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

							if (!$products) {
								$sectionTitle = 'Featured Products';
								$stmt = $conn->prepare('SELECT id, slug, name, photo, price FROM products ORDER BY counter DESC, id DESC LIMIT 6');
								$stmt->execute();
								$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
							}

							echo '<h2>' . htmlspecialchars($sectionTitle, ENT_QUOTES, 'UTF-8') . '</h2>';
							if (!$products) {
								echo '<div class="alert alert-info">Products will appear here once they are added to the catalog.</div>';
							}

							foreach ($products as $index => $row) {
								if ($index % 3 === 0) echo "<div class='row'>";
								$imageName = !empty($row['photo']) ? basename($row['photo']) : 'noimage.jpg';
								$image = 'images/' . rawurlencode($imageName);
								$slug = htmlspecialchars($row['slug'], ENT_QUOTES, 'UTF-8');
								$name = htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8');
								echo "<div class='col-sm-4'>
									<div class='box box-solid'>
										<div class='box-body prod-body'>
											<img src='" . htmlspecialchars($image, ENT_QUOTES, 'UTF-8') . "' alt='" . $name . "' width='100%' height='230' class='thumbnail'>
											<h5><a href='product.php?product=" . $slug . "'>" . $name . "</a></h5>
										</div>
										<div class='box-footer'><b>&#8377; " . number_format((float) $row['price'], 2) . "</b></div>
									</div>
								</div>";
								if ($index % 3 === 2 || $index === count($products) - 1) echo '</div>';
							}
						} catch (PDOException $e) {
							error_log('Storefront catalog query failed: ' . $e->getMessage());
							echo '<div class="alert alert-warning">The catalog is temporarily unavailable. Please try again later.</div>';
						} finally {
							$pdo->close();
						}
					?>
	        	</div>
	        	<div class="col-sm-3">
	        		<?php include 'includes/sidebar.php'; ?>
	        	</div>
	        </div>
	      </section>
	     
	    </div>
	  </div>
  
  	<?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
</body>
</html>
