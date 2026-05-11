<?php
// ============================================================
//  /api/save_food.php  [Admin only]
//  POST: handles both INSERT (no id) and UPDATE (id present)
//  Handles image upload.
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

$id          = (int)($_POST['id']          ?? 0);
$category_id = (int)($_POST['category_id'] ?? 0);
$name        = trim($_POST['name']        ?? '');
$description = trim($_POST['description'] ?? '');
$price       = (float)($_POST['price']    ?? 0);
$is_available = isset($_POST['is_available']) ? 1 : 0;

// Basic validation
if ($name === '' || $category_id <= 0 || $price < 0) {
    echo json_encode(['ok' => false, 'message' => 'Invalid input data.']);
    exit;
}

// Image upload
$image_path = $_POST['existing_image'] ?? null;

if (!empty($_FILES['image']['name'])) {
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $mime    = mime_content_type($_FILES['image']['tmp_name']);

    if (!in_array($mime, $allowed)) {
        echo json_encode(['ok' => false, 'message' => 'Only JPG/PNG/WEBP/GIF allowed.']);
        exit;
    }

    if ($_FILES['image']['size'] > 2 * 1024 * 1024) {
        echo json_encode(['ok' => false, 'message' => 'Image must be under 2 MB.']);
        exit;
    }

    $ext      = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $filename = uniqid('food_', true) . '.' . strtolower($ext);
    $upload_dir = __DIR__ . '/../assets/uploads/';

    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
        echo json_encode(['ok' => false, 'message' => 'Image upload failed.']);
        exit;
    }

    // Removed leading slash to make path relative to project root
    $image_path = 'assets/uploads/' . $filename;
}

try {
    $pdo = get_pdo();

    if ($id > 0) {
        // UPDATE
        $stmt = $pdo->prepare(
            'UPDATE food_items
             SET category_id=?, name=?, description=?, price=?, is_available=?, image_path=?
             WHERE id=?'
        );
        $stmt->execute([$category_id, $name, $description, $price, $is_available, $image_path, $id]);
        echo json_encode(['ok' => true, 'message' => 'Food item updated.', 'id' => $id]);
    } else {
        // INSERT
        $stmt = $pdo->prepare(
            'INSERT INTO food_items (category_id, name, description, price, is_available, image_path)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$category_id, $name, $description, $price, $is_available, $image_path]);
        echo json_encode(['ok' => true, 'message' => 'Food item added.', 'id' => (int)$pdo->lastInsertId()]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
