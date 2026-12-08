<div class="row">
	<div class="box box-solid">
	  	<div class="box-header with-border">
	    	<h3 class="box-title"><b>Most Viewed Today</b></h3>
	  	</div>
	  	<div class="box-body">
		  		<ul id="trending">
	  		<?php
		  			$conn = $pdo->open();
		  			try {
		  				$stmt = $conn->prepare('SELECT slug, name FROM products WHERE date_view = :today ORDER BY counter DESC LIMIT 5');
		  				$stmt->execute(['today' => date('Y-m-d')]);
		  				$trendingProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
		  				if (!$trendingProducts) {
		  					$stmt = $conn->prepare('SELECT slug, name FROM products ORDER BY counter DESC, id DESC LIMIT 5');
		  					$stmt->execute();
		  					$trendingProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
		  				}
		  				foreach ($trendingProducts as $row) {
		  					$slug = htmlspecialchars($row['slug'], ENT_QUOTES, 'UTF-8');
		  					$name = htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8');
		  					echo "<li><a href='product.php?product=" . $slug . "'>" . $name . "</a></li>";
		  				}
		  			} catch (PDOException $e) {
		  				error_log('Storefront sidebar query failed: ' . $e->getMessage());
		  			} finally {
		  				$pdo->close();
		  			}
	  		?>
	    		</ul>
	  	</div>
	</div>
</div>

<div class="row">
	<div class="box box-solid">
	  	<div class="box-header with-border">
	    	<h3 class="box-title"><b>Become a Subscriber</b></h3>
	  	</div>
	  	<div class="box-body">
	    	<p>Get free updates on the latest products and discounts, straight to your inbox.</p>
	    	<form id="newsletter-form" onsubmit="event.preventDefault(); var el=document.getElementById('newsletter-email'); var msg=document.getElementById('newsletter-msg'); if(el && el.value.trim()){ msg.textContent='Subscribed in demo mode for '+el.value.trim()+'.'; msg.style.display='block'; el.value=''; }">
		    	<div class="input-group">
	                <input type="email" id="newsletter-email" class="form-control" placeholder="Email address" aria-label="Email address" required>
	                <span class="input-group-btn">
	                    <button type="submit" class="btn btn-info btn-flat" aria-label="Subscribe"><i class="fa fa-envelope"></i> </button>
	                </span>
	            </div>
	            <p id="newsletter-msg" class="text-success small" style="display:none;margin-top:8px;"></p>
		    </form>
	  	</div>
	</div>
</div>

<div class="row">
	<div class='box box-solid'>
	  	<div class='box-header with-border'>
	    	<h3 class='box-title'><b>Follow us on Social Media</b></h3>
	  	</div>
	  	<div class='box-body'>
	    	<a href="#social-facebook" class="btn btn-social-icon btn-facebook" aria-label="Facebook"><i class="fa fa-facebook"></i></a>
	    	<a href="#social-twitter" class="btn btn-social-icon btn-twitter" aria-label="Twitter"><i class="fa fa-twitter"></i></a>
	    	<a href="#social-instagram" class="btn btn-social-icon btn-instagram" aria-label="Instagram"><i class="fa fa-instagram"></i></a>
	    	<a href="#social-google" class="btn btn-social-icon btn-google" aria-label="Google"><i class="fa fa-google-plus"></i></a>
	    	<a href="#social-linkedin" class="btn btn-social-icon btn-linkedin" aria-label="LinkedIn"><i class="fa fa-linkedin"></i></a>
	  	</div>
	</div>
</div>
