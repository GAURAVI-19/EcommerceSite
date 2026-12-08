<?php
include 'includes/session.php';

function generateSalesReportRows($from, $to, PDO $conn)
{
	$contents = '';
	$stmt = $conn->prepare('SELECT sales.id AS salesid, sales.sales_date, sales.pay_id, users.firstname, users.lastname FROM sales LEFT JOIN users ON users.id = sales.user_id WHERE sales.sales_date BETWEEN :from_date AND :to_date ORDER BY sales.sales_date DESC');
	$stmt->execute(['from_date' => $from, 'to_date' => $to]);
	$detailsQuery = $conn->prepare('SELECT COALESCE(details.unit_price, products.price) AS line_price, details.quantity FROM details LEFT JOIN products ON products.id = details.product_id WHERE details.sales_id = :id');
	$total = 0;
	foreach ($stmt as $row) {
		$detailsQuery->execute(['id' => $row['salesid']]);
		$amount = 0;
		foreach ($detailsQuery as $details) {
			$amount += (float) $details['line_price'] * (int) $details['quantity'];
		}
		$total += $amount;
		$name = htmlspecialchars(trim(($row['firstname'] ?? '') . ' ' . ($row['lastname'] ?? '')), ENT_QUOTES, 'UTF-8');
		$payment = htmlspecialchars($row['pay_id'], ENT_QUOTES, 'UTF-8');
		$contents .= '<tr><td>' . date('M d, Y', strtotime($row['sales_date'])) . '</td><td>' . $name . '</td><td>' . $payment . '</td><td align="right">&#8377; ' . number_format($amount, 2) . '</td></tr>';
	}
	return $contents . '<tr><td colspan="3" align="right"><b>Total</b></td><td align="right"><b>&#8377; ' . number_format($total, 2) . '</b></td></tr>';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !isset($_POST['print'])) {
	$_SESSION['error'] = 'Choose a date range to generate a report.';
	header('Location: sales.php');
	exit();
}

$range = $_POST['date_range'] ?? '';
$dates = is_string($range) ? explode(' - ', $range, 2) : [];
$fromDate = count($dates) === 2 ? DateTime::createFromFormat('!m/d/Y', trim($dates[0])) : false;
$toDate = count($dates) === 2 ? DateTime::createFromFormat('!m/d/Y', trim($dates[1])) : false;
$parseErrors = DateTime::getLastErrors();
if (!$fromDate || !$toDate || ($parseErrors && ($parseErrors['warning_count'] || $parseErrors['error_count'])) || $fromDate > $toDate) {
	$_SESSION['error'] = 'Choose a valid start and end date.';
	header('Location: sales.php');
	exit();
}

$from = $fromDate->format('Y-m-d');
$to = $toDate->format('Y-m-d');
$fromTitle = $fromDate->format('M d, Y');
$toTitle = $toDate->format('M d, Y');

try {
	$conn = $pdo->open();
	require_once '../tcpdf/tcpdf.php';
	$pdf = new TCPDF('P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetTitle('Sales Report: ' . $fromTitle . ' - ' . $toTitle);
	$pdf->SetHeaderData('', '', PDF_HEADER_TITLE, PDF_HEADER_STRING);
	$pdf->setHeaderFont([PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN]);
	$pdf->setFooterFont([PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA]);
	$pdf->SetDefaultMonospacedFont('helvetica');
	$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
	$pdf->SetMargins(PDF_MARGIN_LEFT, '10', PDF_MARGIN_RIGHT);
	$pdf->setPrintHeader(false);
	$pdf->setPrintFooter(false);
	$pdf->SetAutoPageBreak(true, 10);
	$pdf->SetFont('helvetica', '', 11);
	$pdf->AddPage();
	$content = '<h2 align="center">AcademiaHub Store</h2><h4 align="center">SALES REPORT</h4><h4 align="center">' . $fromTitle . ' - ' . $toTitle . '</h4><table border="1" cellspacing="0" cellpadding="3"><tr><th width="15%" align="center"><b>Date</b></th><th width="30%" align="center"><b>Buyer Name</b></th><th width="40%" align="center"><b>Transaction #</b></th><th width="15%" align="center"><b>Amount</b></th></tr>';
	$content .= generateSalesReportRows($from, $to, $conn) . '</table>';
	$pdo->close();
	$pdf->writeHTML($content);
	$pdf->Output('sales-report.pdf', 'I');
} catch (Throwable $e) {
	if (isset($conn) && $conn instanceof PDO) $pdo->close();
	error_log('Unable to generate sales report: ' . $e->getMessage());
	$_SESSION['error'] = 'The sales report could not be generated. Please try again.';
	header('Location: sales.php');
	exit();
}
