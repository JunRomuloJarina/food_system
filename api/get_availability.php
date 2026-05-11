<?php
// ============================================================
//  /api/get_availability.php
//  Returns JSON: array of food items with current availability.
//  Polled every ~5 s by the student frontend.
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

require_login();

header('Content-Type: application/json');

try {
    $pdo  = get_pdo();
    $stmt = $pdo->query(
        'SELECT fi.id, fi.name, fi.price, fi.is_available, fi.image_path,
                fi.description, c.name AS category
         FROM   food_items fi
         JOIN   categories c ON c.id = fi.category_id
         ORDER  BY c.name, fi.name'
    );

    echo json_encode(['ok' => true, 'items' => $stmt->fetchAll()]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'DB error']);
}
