<?php
// ============================================================
//  /api/add_to_cart.php
//  POST: food_id, quantity (optional, default 1)
//  Returns JSON response.
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

require_login();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
    exit;
}

$food_id  = (int)($_POST['food_id']  ?? 0);
$quantity = max(1, (int)($_POST['quantity'] ?? 1));

if ($food_id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid food item']);
    exit;
}

try {
    $pdo  = get_pdo();
    $stmt = $pdo->prepare('SELECT id, name, price, is_available FROM food_items WHERE id = ? LIMIT 1');
    $stmt->execute([$food_id]);
    $item = $stmt->fetch();

    if (!$item) {
        echo json_encode(['ok' => false, 'message' => 'Food item not found']);
        exit;
    }

    if (!(bool)$item['is_available']) {
        echo json_encode(['ok' => false, 'message' => 'Sorry, this item is currently unavailable.']);
        exit;
    }

    // Initialise cart in session
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if (isset($_SESSION['cart'][$food_id])) {
        // Increment quantity — don't duplicate
        $_SESSION['cart'][$food_id]['quantity'] += $quantity;
    } else {
        $_SESSION['cart'][$food_id] = [
            'food_id'    => $item['id'],
            'name'       => $item['name'],
            'unit_price' => (float)$item['price'],
            'quantity'   => $quantity,
        ];
    }

    $cart_count = array_sum(array_column($_SESSION['cart'], 'quantity'));

    echo json_encode([
        'ok'         => true,
        'message'    => htmlspecialchars($item['name']) . ' added to cart!',
        'cart_count' => $cart_count,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Database error']);
}
