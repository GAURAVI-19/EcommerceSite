<?php include 'includes/session.php'; ?>
<?php
	$conn = $pdo->open();

	$slug = $_GET['product'] ?? '';
	$slug = is_string($slug) ? $slug : '';

	try{
		 		
	    $stmt = $conn->prepare("SELECT *, products.name AS prodname, category.name AS catname, products.id AS prodid FROM products LEFT JOIN category ON category.id=products.category_id WHERE slug = :slug");
	    $stmt->execute(['slug' => $slug]);
	    $product = $stmt->fetch();
		
	}
	catch(PDOException $e){
		error_log('Product lookup failed: ' . $e->getMessage());
		$product = false;
	}

	if (!$product) {
		$pdo->close();
		http_response_code(404);
		include 'includes/header.php';
		?>
		<body class="hold-transition skin-blue layout-top-nav">
		<div class="wrapper">
			<?php include 'includes/navbar.php'; ?>
			<div class="content-wrapper"><div class="container"><section class="content">
				<h1 class="page-header">Product not found</h1>
				<p>This product may have been removed. <a href="index.php">Browse the store</a>.</p>
			</section></div></div>
			<?php include 'includes/footer.php'; ?>
		</div>
		<?php include 'includes/scripts.php'; ?>
		</body></html>
		<?php
		exit();
	}

	//page view
	$now = date('Y-m-d');
	if($product['date_view'] == $now){
		$stmt = $conn->prepare("UPDATE products SET counter=counter+1 WHERE id=:id");
		$stmt->execute(['id'=>$product['prodid']]);
	}
	else{
		$stmt = $conn->prepare("UPDATE products SET counter=1, date_view=:now WHERE id=:id");
		$stmt->execute(['id'=>$product['prodid'], 'now'=>$now]);
	}

?>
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
	        		<div class="callout" id="callout" style="display:none">
	        			<button type="button" class="close"><span aria-hidden="true">&times;</span></button>
	        			<span class="message"></span>
	        		</div>
		            <div class="row">
		            	<div class="col-sm-6">
		            		<?php
		            			$photoName = !empty($product['photo']) ? basename($product['photo']) : 'noimage.jpg';
		            			$photoSrc = 'images/' . rawurlencode($photoName);
		            			$magnifySrc = is_file(__DIR__ . '/images/large-' . $photoName)
		            				? 'images/' . rawurlencode('large-' . $photoName)
		            				: $photoSrc;
		            		?>
		            		<img src="<?php echo $photoSrc; ?>" alt="<?php echo htmlspecialchars($product['prodname'], ENT_QUOTES, 'UTF-8'); ?>" width="100%" class="zoom" data-magnify-src="<?php echo $magnifySrc; ?>">
		            		<br><br>
			            		<form class="form-inline" id="productForm" method="POST">
			            			<?php echo csrf_field(); ?>
		            			<div class="form-group">
			            			<div class="input-group qty-input-group">
			            				
			            				<span class="input-group-btn">
			            					<button type="button" id="minus" class="btn btn-default btn-flat btn-lg"><i class="fa fa-minus"></i></button>
			            				</span>
							          	<input type="number" name="quantity" id="quantity" class="form-control input-lg" value="1" min="1" max="99" required aria-label="Quantity">
							            <span class="input-group-btn">
							                <button type="button" id="add" class="btn btn-default btn-flat btn-lg"><i class="fa fa-plus"></i>
							                </button>
							            </span>
							            <input type="hidden" value="<?php echo $product['prodid']; ?>" name="id">
							        </div>
			            			<button type="submit" class="btn btn-primary btn-lg btn-flat"><i class="fa fa-shopping-cart"></i> Add to Cart</button>
			            		</div>
		            		</form>
		            	</div>
		            	<div class="col-sm-6">
		            		<h1 class="page-header"><?php echo htmlspecialchars($product['prodname'], ENT_QUOTES, 'UTF-8'); ?></h1>
		            		<h3><b>&#8377; <?php echo number_format($product['price'], 2); ?></b></h3>
		            		<p><b>Category:</b> <a href="category.php?category=<?php echo rawurlencode($product['cat_slug'] ?? ''); ?>"><?php echo htmlspecialchars($product['catname'] ?? 'Uncategorized', ENT_QUOTES, 'UTF-8'); ?></a></p>
		            		<p><b>Description:</b></p>
			            <p><?php echo sanitize_rich_html($product['description']); ?></p>
		            	</div>
		            </div>
		            <br>
				    <p class="text-muted">Product reviews are not available yet.</p>
	        	</div>
	        	<div class="col-sm-3">
	        		<?php include 'includes/sidebar.php'; ?>
	        	</div>
	        </div>
	      </section>
	     
	    </div>
	  </div>
  	<?php $pdo->close(); ?>
  	<?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
	$('#add').click(function(e){
		e.preventDefault();
		var quantity = parseInt($('#quantity').val(), 10) || 1;
		quantity = Math.min(quantity + 1, 99);
		$('#quantity').val(quantity);
	});
	$('#minus').click(function(e){
		e.preventDefault();
		var quantity = parseInt($('#quantity').val(), 10) || 1;
		if(quantity > 1){
			quantity--;
		}
		$('#quantity').val(quantity);
	});

});
</script>
</body>
</html>
