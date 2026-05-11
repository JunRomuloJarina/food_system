<?php
// ============================================================
//  /api/get_cart.php
//  GET: returns current session cart as JSON
// ============================================================
require_once __DIR__ . '/../config/auth.php';

require_login();
header('Content-Type: application/json');

$cart  = $_SESSION['cart'] ?? [];
$total = 0;
foreach ($cart as $row) {
    $total += $row['unit_price'] * $row['quantity'];
}

echo json_encode([
    'ok'         => true,
    'cart'       => array_values($cart),
    'total'      => number_format($total, 2),
    'cart_count' => array_sum(array_column($cart, 'quantity')),
]);
