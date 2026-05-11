<?php
// ============================================================
//  login.php  (updated — includes "Create Account" link)
// ============================================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

if (is_logged_in()) {
    header('Location: ' . (current_role() === 'admin' ? 'admin/dashboard.php' : 'index.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {
        try {
            $pdo  = get_pdo();
            $stmt = $pdo->prepare('SELECT id, password, role FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $username;
                $_SESSION['role']     = $user['role'];

                header('Location: ' . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php'));
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } catch (PDOException $e) {
            $error = 'Database error. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodHub - Sign In</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">

<div class="login-split">
    <div class="login-brand">
        <div class="brand-content">
            <div class="brand-icon">🍽️</div>
            <h1 class="brand-name">FoodHub</h1>
            <p class="brand-tagline">Your campus canteen,<br>reimagined digitally.</p>
            <div class="brand-dots"><span></span><span></span><span></span></div>
        </div>
    </div>

    <div class="login-form-panel">
        <div class="login-card">
            <h2 class="login-title">Welcome back</h2>
            <p class="login-sub">Sign in to your account</p>

            <?php if ($error): ?>
                <div class="alert-error"><span>⚠️</span> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" novalidate>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-input"
                           placeholder="Enter your username"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                           autocomplete="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <input type="password" id="password" name="password" class="form-input"
                               placeholder="Enter your password"
                               autocomplete="current-password" required>
                        <button type="button" class="toggle-pw" onclick="togglePw('password', this)">👁</button>
                    </div>
                </div>
                <button type="submit" class="btn-login">Sign In →</button>
            </form>

            <!-- Register link -->
            <div style="margin-top:1.25rem;padding-top:1.25rem;border-top:1px solid var(--stone);text-align:center">
                <p style="font-size:.875rem;color:var(--text-2);margin-bottom:.75rem">
                    New student? Create a free account.
                </p>
                <a href="register.php" class="btn-register-link">
                    🎓 Create Student Account
                </a>
            </div>

            <p class="login-hint">
                Demo — Admin: <strong>admin / Admin@123</strong><br>
            </p>
        </div>
    </div>
</div>

<script>
function togglePw(id, btn) {
    const input = document.getElementById(id);
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.textContent = input.type === 'password' ? '👁' : '🙈';
}
</script>
</body>
</html>
