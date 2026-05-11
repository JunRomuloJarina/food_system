<?php
// ============================================================
//  /api/update_order_status.php  [Admin only]
//  POST: order_id, status (pending|completed)
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

require_admin();
header('Content-Type: application/json');

$order_id = (int)($_POST['order_id'] ?? 0);
$status   = $_POST['status'] ?? '';

if ($order_id <= 0 || !in_array($status, ['pending', 'completed'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid parameters']);
    exit;
}

try {
    $pdo = get_pdo();
    $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')
        ->execute([$status, $order_id]);

    echo json_encode(['ok' => true, 'message' => 'Order updated.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'DB error']);
}
