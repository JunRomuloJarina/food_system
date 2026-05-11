<?php
// ============================================================
//  /api/place_order.php
//  POST: converts session cart into an order record.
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

$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    echo json_encode(['ok' => false, 'message' => 'Your cart is empty.']);
    exit;
}

try {
    $pdo = get_pdo();
    $pdo->beginTransaction();

    // Re-validate availability for every item
    $food_ids    = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($food_ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT id, price, is_available FROM food_items WHERE id IN ($placeholders)"
    );
    $stmt->execute($food_ids);
    $db_items = $stmt->fetchAll(PDO::FETCH_UNIQUE);

    $total = 0;
    foreach ($cart as $food_id => $row) {
        if (!isset($db_items[$food_id]) || !$db_items[$food_id]['is_available']) {
            $pdo->rollBack();
            echo json_encode([
                'ok'      => false,
                'message' => '"' . htmlspecialchars($row['name']) . '" is no longer available.',
            ]);
            exit;
        }
        $total += $db_items[$food_id]['price'] * $row['quantity'];
    }

    // Insert order header
    $stmt = $pdo->prepare(
        'INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, "pending")'
    );
    $stmt->execute([current_user_id(), $total]);
    $order_id = (int)$pdo->lastInsertId();

    // Insert order items
    $insert_item = $pdo->prepare(
        'INSERT INTO order_items (order_id, food_id, quantity, unit_price) VALUES (?, ?, ?, ?)'
    );
    foreach ($cart as $food_id => $row) {
        $insert_item->execute([
            $order_id,
            $food_id,
            $row['quantity'],
            $db_items[$food_id]['price'],
        ]);
    }

    $pdo->commit();

    // Clear cart
    $_SESSION['cart'] = [];

    echo json_encode([
        'ok'       => true,
        'message'  => 'Order placed successfully! Order #' . $order_id,
        'order_id' => $order_id,
    ]);
} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Order failed. Please try again.']);
}
