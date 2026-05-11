<?php
// ============================================================
//  /api/delete_food.php  [Admin only]
//  POST: food_id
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

    // Fetch image path for cleanup
    $stmt = $pdo->prepare('SELECT image_path FROM food_items WHERE id = ?');
    $stmt->execute([$food_id]);
    $row = $stmt->fetch();

    if (!$row) {
        echo json_encode(['ok' => false, 'message' => 'Item not found.']);
        exit;
    }

    $pdo->prepare('DELETE FROM food_items WHERE id = ?')->execute([$food_id]);

    // Remove image file if it exists
    if ($row['image_path']) {
        $full_path = __DIR__ . '/..' . $row['image_path'];
        if (file_exists($full_path)) {
            unlink($full_path);
        }
    }

    echo json_encode(['ok' => true, 'message' => 'Food item deleted.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Cannot delete — item may be in existing orders.']);
}
