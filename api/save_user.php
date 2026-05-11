<?php
// ============================================================
//  /api/save_user.php  [Admin only]
//  POST: id (optional), username, password (optional on edit),
//        role (admin|student)
//  Returns JSON.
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

$id       = (int)trim($_POST['id']       ?? 0);
$username = trim($_POST['username']      ?? '');
$password = trim($_POST['password']      ?? '');
$role     = trim($_POST['role']          ?? 'student');

// ── Validate ─────────────────────────────────────────────
$errors = [];

if ($username === '') {
    $errors[] = 'Username is required.';
} elseif (strlen($username) < 3) {
    $errors[] = 'Username must be at least 3 characters.';
} elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    $errors[] = 'Username: only letters, numbers, and underscores.';
}

if ($id === 0 && $password === '') {
    $errors[] = 'Password is required for new accounts.';
} elseif ($password !== '' && strlen($password) < 6) {
    $errors[] = 'Password must be at least 6 characters.';
}

if (!in_array($role, ['admin', 'student'])) {
    $errors[] = 'Invalid role selected.';
}

if (!empty($errors)) {
    echo json_encode(['ok' => false, 'message' => implode(' ', $errors)]);
    exit;
}

try {
    $pdo = get_pdo();

    // Check duplicate username (exclude self on edit)
    $dupStmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1');
    $dupStmt->execute([$username, $id]);
    if ($dupStmt->fetch()) {
        echo json_encode(['ok' => false, 'message' => 'Username already taken.']);
        exit;
    }

    if ($id > 0) {
        // ── UPDATE ───────────────────────────────────────
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $pdo->prepare('UPDATE users SET username=?, password=?, role=? WHERE id=?')
                ->execute([$username, $hash, $role, $id]);
        } else {
            $pdo->prepare('UPDATE users SET username=?, role=? WHERE id=?')
                ->execute([$username, $role, $id]);
        }
        echo json_encode(['ok' => true, 'message' => 'User updated successfully.', 'id' => $id]);
    } else {
        // ── INSERT ───────────────────────────────────────
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)')
            ->execute([$username, $hash, $role]);
        echo json_encode(['ok' => true, 'message' => 'User created successfully.', 'id' => (int)$pdo->lastInsertId()]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
