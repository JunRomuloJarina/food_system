<?php
// ============================================================
//  register.php — Student Self-Registration
// ============================================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

// Already logged-in → redirect
if (is_logged_in()) {
    header('Location: ' . (current_role() === 'admin' ? 'admin/dashboard.php' : 'index.php'));
    exit;
}

$errors  = [];
$success = false;
$input   = ['username' => '', 'password' => '', 'confirm' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input['username'] = trim($_POST['username'] ?? '');
    $input['password'] = $_POST['password'] ?? '';
    $input['confirm']  = $_POST['confirm']  ?? '';

    // ── Validation ────────────────────────────────────────
    if ($input['username'] === '') {
        $errors['username'] = 'Username is required.';
    } elseif (strlen($input['username']) < 3) {
        $errors['username'] = 'Username must be at least 3 characters.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $input['username'])) {
        $errors['username'] = 'Only letters, numbers, and underscores allowed.';
    }

    if ($input['password'] === '') {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($input['password']) < 6) {
        $errors['password'] = 'Password must be at least 6 characters.';
    } elseif (!preg_match('/[0-9]/', $input['password'])) {
        $errors['password'] = 'Password must contain at least one number.';
    }

    if ($input['confirm'] === '') {
        $errors['confirm'] = 'Please confirm your password.';
    } elseif ($input['password'] !== $input['confirm']) {
        $errors['confirm'] = 'Passwords do not match.';
    }

    // ── Check duplicate username ──────────────────────────
    if (empty($errors)) {
        try {
            $pdo  = get_pdo();
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$input['username']]);

            if ($stmt->fetch()) {
                $errors['username'] = 'Username already taken. Please choose another.';
            }
        } catch (PDOException $e) {
            $errors['db'] = 'Database error. Please try again.';
        }
    }

    // ── Insert new student account ────────────────────────
    if (empty($errors)) {
        try {
            $pdo  = get_pdo();
            $hash = password_hash($input['password'], PASSWORD_BCRYPT, ['cost' => 12]);
            $pdo->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, "student")')
                ->execute([$input['username'], $hash]);

            $success = true;
            $input   = ['username' => '', 'password' => '', 'confirm' => ''];
        } catch (PDOException $e) {
            $errors['db'] = 'Registration failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodHub — Create Account</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* ── Progress bar ───────────────────────────── */
        .pw-strength { margin-top: .4rem; height: 4px; border-radius: 999px; background: var(--stone); overflow: hidden; }
        .pw-bar      { height: 100%; width: 0; border-radius: 999px; transition: width .3s, background .3s; }
        .pw-hint     { font-size: .75rem; margin-top: .3rem; }

        /* ── Field states ───────────────────────────── */
        .form-input.is-error  { border-color: var(--coral); }
        .form-input.is-ok     { border-color: var(--green); }
        .field-error          { color: var(--coral); font-size: .75rem; margin-top: .3rem; }

        /* ── Success banner ─────────────────────────── */
        .success-card {
            background: #f0fdf4;
            border: 1.5px solid #86efac;
            border-radius: var(--radius);
            padding: 2rem;
            text-align: center;
        }
        .success-icon { font-size: 3rem; margin-bottom: .75rem; }
        .success-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            color: #166534;
            margin-bottom: .5rem;
        }
        .success-sub { color: #15803d; margin-bottom: 1.5rem; font-size: .9rem; }

        /* ── Checklist ──────────────────────────────── */
        .requirements { list-style: none; margin-top: .5rem; }
        .requirements li {
            font-size: .78rem;
            color: var(--text-2);
            display: flex;
            align-items: center;
            gap: .4rem;
            margin-bottom: .2rem;
            transition: color .2s;
        }
        .requirements li.met   { color: var(--green); }
        .requirements li::before { content: '○'; font-size: .7rem; }
        .requirements li.met::before { content: '✓'; }
    </style>
</head>
<body class="login-page">

<div class="login-split">
    <!-- ── Brand Panel ─────────────────────────────────── -->
    <div class="login-brand">
        <div class="brand-content">
            <div class="brand-icon">🎓</div>
            <h1 class="brand-name">FoodHub</h1>
            <p class="brand-tagline">Join your campus canteen<br>digital experience.</p>
            <div class="brand-dots">
                <span></span><span></span><span></span>
            </div>

            <div style="margin-top:2.5rem;text-align:left;max-width:260px">
                <p style="color:rgba(255,255,255,.5);font-size:.8rem;margin-bottom:.75rem;text-transform:uppercase;letter-spacing:.06em">What you get</p>
                <?php foreach ([
                    'Browse the full digital menu',
                    'Add items to your cart',
                    'Place orders in seconds',
                    'Real-time availability updates',
                ] as $benefit): ?>
                <p style="color:rgba(255,255,255,.7);font-size:.85rem;margin-bottom:.5rem;display:flex;gap:.5rem">
                    <span style="color:var(--amber)">→</span> <?= $benefit ?>
                </p>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ── Form Panel ──────────────────────────────────── -->
    <div class="login-form-panel">
        <div class="login-card">

            <?php if ($success): ?>
            <!-- Success State -->
            <div class="success-card">
                <div class="success-icon">🎉</div>
                <h2 class="success-title">Account Created!</h2>
                <p class="success-sub">
                    Your student account is ready.<br>
                    You can now sign in and start ordering.
                </p>
                <a href="login.php" class="btn-login" style="display:block;text-align:center;text-decoration:none">
                    Sign In Now →
                </a>
            </div>

            <?php else: ?>
            <!-- Form State -->
            <h2 class="login-title">Create Account</h2>
            <p class="login-sub">Sign up as a student — it's free</p>

            <?php if (!empty($errors['db'])): ?>
                <div class="alert-error">
                    <span>⚠️</span> <?= htmlspecialchars($errors['db']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" novalidate id="reg-form">

                <!-- Username -->
                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-input <?= isset($errors['username']) ? 'is-error' : '' ?>"
                        placeholder="e.g. juan_dela_cruz"
                        value="<?= htmlspecialchars($input['username']) ?>"
                        autocomplete="username"
                        oninput="validateUsername(this)"
                        required
                    >
                    <?php if (isset($errors['username'])): ?>
                        <p class="field-error"><?= htmlspecialchars($errors['username']) ?></p>
                    <?php endif; ?>
                    <p class="field-error" id="username-err" style="display:none"></p>
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-input <?= isset($errors['password']) ? 'is-error' : '' ?>"
                            placeholder="At least 6 characters"
                            autocomplete="new-password"
                            oninput="checkStrength(this.value)"
                            required
                        >
                        <button type="button" class="toggle-pw" onclick="togglePw('password', this)">👁</button>
                    </div>
                    <?php if (isset($errors['password'])): ?>
                        <p class="field-error"><?= htmlspecialchars($errors['password']) ?></p>
                    <?php endif; ?>

                    <!-- Strength bar -->
                    <div class="pw-strength"><div class="pw-bar" id="pw-bar"></div></div>
                    <p class="pw-hint" id="pw-hint" style="color:var(--text-2)">Enter a password</p>

                    <!-- Requirements checklist -->
                    <ul class="requirements" id="req-list">
                        <li id="req-len">At least 6 characters</li>
                        <li id="req-num">Contains a number</li>
                        <li id="req-char">Uses letters</li>
                    </ul>
                </div>

                <!-- Confirm Password -->
                <div class="form-group">
                    <label for="confirm">Confirm Password</label>
                    <div class="input-wrap">
                        <input
                            type="password"
                            id="confirm"
                            name="confirm"
                            class="form-input <?= isset($errors['confirm']) ? 'is-error' : '' ?>"
                            placeholder="Re-enter your password"
                            autocomplete="new-password"
                            oninput="checkMatch()"
                            required
                        >
                        <button type="button" class="toggle-pw" onclick="togglePw('confirm', this)">👁</button>
                    </div>
                    <?php if (isset($errors['confirm'])): ?>
                        <p class="field-error"><?= htmlspecialchars($errors['confirm']) ?></p>
                    <?php endif; ?>
                    <p class="field-error" id="confirm-err" style="display:none"></p>
                </div>

                <!-- Role note -->
                <div style="background:var(--amber-pale);border:1px solid #fcd34d;border-radius:var(--radius-sm);padding:.65rem 1rem;font-size:.82rem;color:#92400e;margin-bottom:1.25rem">
                    🎓 Accounts created here are <strong>Student</strong> accounts only.
                    Contact an admin to request admin access.
                </div>

                <button type="submit" class="btn-login" id="submit-btn">
                    Create Account →
                </button>
            </form>

            <p style="text-align:center;margin-top:1.25rem;font-size:.875rem;color:var(--text-2)">
                Already have an account?
                <a href="login.php" style="color:var(--amber-dark);font-weight:600">Sign In</a>
            </p>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
/* ── Toggle password visibility ──────────────────────── */
function togglePw(id, btn) {
    const input = document.getElementById(id);
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.textContent = input.type === 'password' ? '👁' : '🙈';
}

/* ── Username live validation ─────────────────────────── */
function validateUsername(input) {
    const errEl  = document.getElementById('username-err');
    const val    = input.value.trim();
    let   msg    = '';

    if (val.length > 0 && val.length < 3)                  msg = 'Minimum 3 characters.';
    else if (val && !/^[a-zA-Z0-9_]+$/.test(val))          msg = 'Only letters, numbers, and underscores.';

    if (msg) {
        errEl.textContent = msg;
        errEl.style.display = 'block';
        input.classList.add('is-error');
        input.classList.remove('is-ok');
    } else if (val.length >= 3) {
        errEl.style.display = 'none';
        input.classList.remove('is-error');
        input.classList.add('is-ok');
    } else {
        errEl.style.display = 'none';
        input.classList.remove('is-error', 'is-ok');
    }
}

/* ── Password strength ───────────────────────────────── */
function checkStrength(val) {
    const bar  = document.getElementById('pw-bar');
    const hint = document.getElementById('pw-hint');

    const hasLen  = val.length >= 6;
    const hasNum  = /[0-9]/.test(val);
    const hasChar = /[a-zA-Z]/.test(val);
    const hasSym  = /[^a-zA-Z0-9]/.test(val);

    document.getElementById('req-len').className  = hasLen  ? 'met' : '';
    document.getElementById('req-num').className  = hasNum  ? 'met' : '';
    document.getElementById('req-char').className = hasChar ? 'met' : '';

    const score = [hasLen, hasNum, hasChar, hasSym, val.length >= 10].filter(Boolean).length;
    const levels = [
        { pct: '0%',   color: 'var(--stone)',   label: 'Enter a password' },
        { pct: '25%',  color: 'var(--coral)',    label: 'Weak' },
        { pct: '50%',  color: '#f59e0b',         label: 'Fair' },
        { pct: '75%',  color: '#84cc16',         label: 'Good' },
        { pct: '100%', color: 'var(--green)',    label: 'Strong 💪' },
    ];
    const lvl = val.length === 0 ? levels[0] : levels[Math.min(score, 4)];
    bar.style.width    = lvl.pct;
    bar.style.background = lvl.color;
    hint.textContent   = lvl.label;
    hint.style.color   = lvl.color;

    checkMatch();
}

/* ── Confirm match ───────────────────────────────────── */
function checkMatch() {
    const pw  = document.getElementById('password').value;
    const cf  = document.getElementById('confirm');
    const err = document.getElementById('confirm-err');
    if (!cf.value) return;

    if (pw !== cf.value) {
        err.textContent = 'Passwords do not match.';
        err.style.display = 'block';
        cf.classList.add('is-error'); cf.classList.remove('is-ok');
    } else {
        err.style.display = 'none';
        cf.classList.remove('is-error'); cf.classList.add('is-ok');
    }
}
</script>
</body>
</html>
