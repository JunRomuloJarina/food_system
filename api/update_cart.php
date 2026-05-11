<?php
// ============================================================
//  /api/update_cart.php
//  POST: food_id, action (increment|decrement|remove)
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

require_login();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}

$food_id = (int)($_POST['food_id'] ?? 0);
$action  = $_POST['action'] ?? '';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (!isset($_SESSION['cart'][$food_id])) {
    echo json_encode(['ok' => false, 'message' => 'Item not in cart']);
    exit;
}

switch ($action) {
    case 'increment':
        $_SESSION['cart'][$food_id]['quantity']++;
        break;
    case 'decrement':
        $_SESSION['cart'][$food_id]['quantity']--;
        if ($_SESSION['cart'][$food_id]['quantity'] <= 0) {
            unset($_SESSION['cart'][$food_id]);
        }
        break;
    case 'remove':
        unset($_SESSION['cart'][$food_id]);
        break;
    default:
        echo json_encode(['ok' => false, 'message' => 'Unknown action']);
        exit;
}

$total = 0;
foreach ($_SESSION['cart'] as $row) {
    $total += $row['unit_price'] * $row['quantity'];
}

$cart_count = array_sum(array_column($_SESSION['cart'], 'quantity'));

echo json_encode([
    'ok'         => true,
    'cart'       => array_values($_SESSION['cart']),
    'total'      => number_format($total, 2),
    'cart_count' => $cart_count,
]);
