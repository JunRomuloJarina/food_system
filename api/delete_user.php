<?php
// ============================================================
//  /api/delete_user.php  [Admin only]
//  POST: user_id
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

$user_id = (int)($_POST['user_id'] ?? 0);

if ($user_id <= 0) {
    echo json_encode(['ok' => false, 'message' => 'Invalid user ID.']);
    exit;
}

// Prevent self-deletion
if ($user_id === current_user_id()) {
    echo json_encode(['ok' => false, 'message' => 'You cannot delete your own account.']);
    exit;
}

try {
    $pdo = get_pdo();

    // Make sure the user exists
    $stmt = $pdo->prepare('SELECT id, role FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['ok' => false, 'message' => 'User not found.']);
        exit;
    }

    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$user_id]);
    echo json_encode(['ok' => true, 'message' => 'User deleted.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Cannot delete — user may have existing orders.']);
}
