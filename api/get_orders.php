<?php
// ============================================================
//  /api/get_orders.php  [Admin only]
//  GET: returns paginated orders with items as JSON
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

require_admin();
header('Content-Type: application/json');

$status = $_GET['status'] ?? '';   // '' | 'pending' | 'completed'
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;

try {
    $pdo = get_pdo();

    $where = $status ? 'WHERE o.status = ?' : '';
    $params = $status ? [$status, $limit, $offset] : [$limit, $offset];

    $stmt = $pdo->prepare(
        "SELECT o.id, o.total_amount, o.status, o.order_date,
                u.username
         FROM   orders o
         JOIN   users  u ON u.id = o.user_id
         $where
         ORDER  BY o.order_date DESC
         LIMIT  ? OFFSET ?"
    );
    $stmt->execute($params);
    $orders = $stmt->fetchAll();

    // Attach items to each order
    foreach ($orders as &$order) {
        $si = $pdo->prepare(
            'SELECT fi.name, oi.quantity, oi.unit_price
             FROM   order_items oi
             JOIN   food_items  fi ON fi.id = oi.food_id
             WHERE  oi.order_id = ?'
        );
        $si->execute([$order['id']]);
        $order['items'] = $si->fetchAll();
    }
    unset($order);

    echo json_encode(['ok' => true, 'orders' => $orders]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'DB error']);
}
