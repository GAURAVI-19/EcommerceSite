<?php
	include 'includes/session.php';

	$output = '';

	$conn = $pdo->open();

	$stmt = $conn->prepare("SELECT * FROM category");
	$stmt->execute();

	foreach($stmt as $row){
		$output .= "
			<option value='".(int)$row['id']."' class='append_items'>".htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8')."</option>
		";
	}

	$pdo->close();
	echo json_encode($output);

?>