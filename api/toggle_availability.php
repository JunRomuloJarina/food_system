<?php
// ============================================================
//  /api/toggle_availability.php  [Admin only]
//  POST: food_id → toggles is_available
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

require_admin();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}

$food_id = (int)($_POST['food_id'] ?? 0);

if ($food_id <= 0) {
    echo json_encode(['ok' => false, 'message' => 'Invalid ID']);
    exit;
}

try {
    $pdo = get_pdo();
    $pdo->prepare('UPDATE food_items SET is_available = NOT is_available WHERE id = ?')
        ->execute([$food_id]);

    $new = $pdo->prepare('SELECT is_available FROM food_items WHERE id = ?');
    $new->execute([$food_id]);
    $row = $new->fetch();

    echo json_encode(['ok' => true, 'is_available' => (bool)$row['is_available']]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'DB error']);
}
