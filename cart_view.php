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
	        		<h1 class="page-header">YOUR CART</h1>
	        		<div class="box box-solid">
	        			<div class="box-body">
		        		<table class="table table-bordered">
		        			<thead>
		        				<th></th>
		        				<th>Photo</th>
		        				<th>Name</th>
		        				<th>Price</th>
		        				<th width="20%">Quantity</th>
		        				<th>Subtotal</th>
		        			</thead>
		        			<tbody id="tbody">
		        			</tbody>
		        		</table>
	        			</div>
	        		</div>
	        		<?php
	        			if(isset($_SESSION['user'])){
	        				if (app_env('RAZORPAY_KEY_ID') && app_env('RAZORPAY_KEY_SECRET')) {
	        					echo "<button type='button' id='razorpay-button' class='btn btn-success btn-lg'><i class='fa fa-lock'></i> Pay securely with Razorpay</button><p id='checkout-message' role='status' aria-live='polite'></p>";
	        				} else {
	        					echo "<div class='alert alert-info' role='status'><b>Demo checkout:</b> Add Razorpay test keys to the local configuration to enable payment. Your cart is saved.</div><button type='button' id='razorpay-button' class='btn btn-success btn-lg' disabled aria-disabled='true'><i class='fa fa-lock'></i> Razorpay setup required</button>";
	        				}
	        			}
	        			else{
	        				echo "
	        					<h4>You need to <a href='login.php'>Login</a> to checkout.</h4>
	        				";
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
  	<?php $pdo->close(); ?>
  	<?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
var total = 0;
$(function(){
	$(document).on('click', '.cart_delete', function(e){
		e.preventDefault();
		var id = $(this).data('id');
		$.ajax({
			type: 'POST',
			url: 'cart_delete.php',
			data: {id:id},
			dataType: 'json',
			success: function(response){
				if(!response.error){
					getDetails();
					getTotal();
				}
			}
		});
	});

	$(document).on('click', '.minus', function(e){
		e.preventDefault();
		var id = $(this).data('id');
		var qty = $('#qty_'+id).val();
		if(qty>1){
			qty--;
		}
		$('#qty_'+id).val(qty);
		$.ajax({
			type: 'POST',
			url: 'cart_update.php',
			data: {
				id: id,
				qty: qty,
			},
			dataType: 'json',
			success: function(response){
				if(!response.error){
					getDetails();
					getTotal();
				}
			}
		});
	});

	$(document).on('click', '.add', function(e){
		e.preventDefault();
		var id = $(this).data('id');
		var qty = $('#qty_'+id).val();
		qty++;
		$('#qty_'+id).val(qty);
		$.ajax({
			type: 'POST',
			url: 'cart_update.php',
			data: {
				id: id,
				qty: qty,
			},
			dataType: 'json',
			success: function(response){
				if(!response.error){
					getDetails();
					getTotal();
				}
			}
		});
	});

	getDetails();
	getTotal();

});

function getDetails(){
	$.ajax({
		type: 'POST',
		url: 'cart_details.php',
		dataType: 'json',
		success: function(response){
			$('#tbody').html(response);
			getCart();
		}
	});
}

function getTotal(){
	$.ajax({
		type: 'POST',
		url: 'cart_total.php',
		dataType: 'json',
		success:function(response){
			total = response;
		}
	});
}
</script>
<!-- Razorpay Checkout -->
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
var checkoutCsrf = <?php echo json_encode(csrf_token()); ?>;
$('#razorpay-button').on('click', function () {
	var button = $(this);
	button.prop('disabled', true);
	$('#checkout-message').text('Preparing secure checkout…');
	$.post('create_razorpay_order.php', {csrf_token: checkoutCsrf}, function (order) {
		if (order.error) {
			$('#checkout-message').text(order.message);
			button.prop('disabled', false);
			return;
		}
		var checkout = new Razorpay({
			key: order.key_id,
			amount: order.amount,
			currency: order.currency,
			name: order.name,
			description: order.description,
			order_id: order.order_id,
			handler: function (response) {
				$('#checkout-message').text('Verifying payment…');
				$.post('verify_razorpay_payment.php', {
					csrf_token: checkoutCsrf,
					razorpay_payment_id: response.razorpay_payment_id,
					razorpay_order_id: response.razorpay_order_id,
					razorpay_signature: response.razorpay_signature
				}, function (result) {
					if (result.error) {
						$('#checkout-message').text(result.message);
						button.prop('disabled', false);
						return;
					}
					window.location.href = 'profile.php';
				}, 'json').fail(function () {
					$('#checkout-message').text('We could not confirm the payment. If you were charged, contact support.');
					button.prop('disabled', false);
				});
			},
			modal: { ondismiss: function () { button.prop('disabled', false); $('#checkout-message').text('Checkout was closed.'); } },
			prefill: { name: <?php echo json_encode(trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? '')), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>, email: <?php echo json_encode($user['email'] ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?> }
		});
		checkout.on('payment.failed', function () {
			$('#checkout-message').text('Payment failed. Your cart is still saved; please try again.');
			button.prop('disabled', false);
		});
		checkout.open();
	}, 'json').fail(function (xhr) {
		var response = xhr.responseJSON || {};
		$('#checkout-message').text(response.message || 'Unable to start checkout. Please try again.');
		button.prop('disabled', false);
	});
});
</script>
</body>
</html>
