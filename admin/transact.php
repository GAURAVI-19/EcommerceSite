<?php
	include 'includes/session.php';

	$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
	if ($id === false) {
		json_response(['error' => true, 'message' => 'Invalid transaction.'], 422);
	}

	$conn = $pdo->open();

	$output = array('list'=>'', 'transaction'=>'', 'date'=>'');

	$stmt = $conn->prepare("SELECT sales.pay_id, sales.sales_date, COALESCE(details.product_name, products.name) AS line_name, COALESCE(details.unit_price, products.price) AS line_price, details.quantity FROM details LEFT JOIN products ON products.id=details.product_id LEFT JOIN sales ON sales.id=details.sales_id WHERE details.sales_id=:id");
	$stmt->execute(['id'=>$id]);

	$total = 0;
	foreach($stmt as $row){
		$output['transaction'] = htmlspecialchars($row['pay_id'] ?? '', ENT_QUOTES, 'UTF-8');
		$output['date'] = !empty($row['sales_date']) ? date('M d, Y', strtotime($row['sales_date'])) : '';
		$subtotal = (float) $row['line_price'] * (int) $row['quantity'];
		$total += $subtotal;
		$output['list'] .= "
			<tr class='prepend_items'>
				<td>".htmlspecialchars($row['line_name'] ?? 'Product', ENT_QUOTES, 'UTF-8')."</td>
				<td>&#8377; ".number_format((float) $row['line_price'], 2)."</td>
				<td>".(int) $row['quantity']."</td>
				<td>&#8377; ".number_format($subtotal, 2)."</td>
			</tr>
		";
	}

	$output['total'] = '<b>&#8377; '.number_format($total, 2).'</b>';
	$pdo->close();
	json_response($output);
