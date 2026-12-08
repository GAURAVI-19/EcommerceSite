<?php
include 'includes/session.php';

if (empty($_SESSION['user'])) {
	header('Location: login.php');
	exit();
}

// This legacy endpoint recorded sales from a caller-provided pay ID without
// verifying payment. Secure checkout now records sales only after provider verification.
http_response_code(410);
header('Content-Type: text/plain; charset=utf-8');
echo 'This payment route is retired. Use the secure checkout from your cart.';
