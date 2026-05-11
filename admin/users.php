<?php
// ============================================================
//  /admin/users.php — User Account Management
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

require_admin();

$current_uid = current_user_id();

try {
    $pdo = get_pdo();

    $filter_role = $_GET['role'] ?? '';
    $search      = trim($_GET['q'] ?? '');

    $where  = 'WHERE 1=1';
    $params = [];

    if ($filter_role === 'admin' || $filter_role === 'student') {
        $where   .= ' AND u.role = ?';
        $params[] = $filter_role;
    }
    if ($search !== '') {
        $where   .= ' AND u.username LIKE ?';
        $params[] = '%' . $search . '%';
    }

    $stmt = $pdo->prepare(
        "SELECT u.id, u.username, u.role, u.created_at,
                COUNT(DISTINCT o.id) AS order_count
         FROM   users u
         LEFT JOIN orders o ON o.user_id = u.id
         $where
         GROUP  BY u.id
         ORDER  BY u.created_at DESC"
    );
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    // Summary counts
    $total_users   = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $total_admins  = $pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
    $total_students= $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();

} catch (PDOException $e) {
    die('DB Error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodHub Admin — Users</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* ── Role badge ───────────────────────────────── */
        .role-badge {
            display: inline-flex; align-items: center; gap: .3rem;
            padding: .2rem .65rem;
            border-radius: 999px;
            font-size: .72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
        }
        .role-badge.admin   { background: #ede9fe; color: #5b21b6; }
        .role-badge.student { background: #e0f2fe; color: #0369a1; }

        /* ── Avatar initials ──────────────────────────── */
        .user-avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: .85rem; font-weight: 700;
            flex-shrink: 0;
        }
        .user-avatar.admin   { background: #ede9fe; color: #5b21b6; }
        .user-avatar.student { background: #e0f2fe; color: #0369a1; }

        /* ── Search bar ───────────────────────────────── */
        .search-bar {
            display: flex; gap: .5rem; align-items: center;
        }
        .search-input {
            padding: .55rem .9rem;
            border: 1.5px solid var(--stone);
            border-radius: var(--radius-sm);
            font-size: .875rem;
            font-family: inherit;
            background: var(--white);
            color: var(--text);
            transition: border-color .2s, box-shadow .2s;
            width: 220px;
        }
        .search-input:focus {
            outline: none;
            border-color: var(--amber);
            box-shadow: 0 0 0 3px rgba(245,158,11,.12);
        }

        /* ── Password strength bar (modal) ────────────── */
        .pw-strength { height: 3px; border-radius: 999px; background: var(--stone); margin-top: .35rem; overflow: hidden; }
        .pw-bar      { height: 100%; width: 0; border-radius: 999px; transition: width .3s, background .3s; }
        .pw-hint     { font-size: .72rem; margin-top: .25rem; color: var(--text-2); }

        /* ── "You" tag ────────────────────────────────── */
        .you-tag {
            display: inline-block;
            background: var(--amber-pale);
            color: var(--amber-dark);
            font-size: .68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            padding: .1rem .45rem;
            border-radius: 999px;
            margin-left: .35rem;
        }
    </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/partials/sidebar.php'; ?>

<div class="admin-main">
    <header class="admin-topbar">
        <h1 class="topbar-title">User Accounts</h1>
        <div class="topbar-spacer"></div>
        <button class="btn-sm btn-primary" onclick="openUserModal()">＋ Add User</button>
        <a href="../logout.php" class="btn-sm btn-secondary" style="margin-left:.75rem">Sign Out</a>
    </header>

    <div class="admin-content">

        <!-- ── Stat cards ───────────────────────────────── -->
        <div class="stat-grid" style="margin-bottom:1.5rem">
            <div class="stat-card">
                <div class="stat-label">Total Users</div>
                <div class="stat-value"><?= number_format($total_users) ?></div>
                <div class="stat-icon">👥</div>
            </div>
            <div class="stat-card blue">
                <div class="stat-label">Students</div>
                <div class="stat-value"><?= number_format($total_students) ?></div>
                <div class="stat-icon">🎓</div>
                <div style="font-size:.75rem;color:var(--text-2);margin-top:.25rem">
                    Can order food
                </div>
            </div>
            <div class="stat-card" style="--accent:#7c3aed">
                <div class="stat-label">Admins</div>
                <div class="stat-value"><?= number_format($total_admins) ?></div>
                <div class="stat-icon">🛡️</div>
                <div style="font-size:.75rem;color:var(--text-2);margin-top:.25rem">
                    Full system access
                </div>
            </div>
        </div>

        <!-- ── Filters & search ─────────────────────────── -->
        <div class="admin-card">
            <div class="admin-card-header" style="flex-wrap:wrap;gap:.75rem">
                <h2 class="admin-card-title">
                    All Users
                    <span style="font-size:.8rem;font-weight:400;color:var(--text-2)">
                        (<?= count($users) ?> shown)
                    </span>
                </h2>

                <form method="GET" class="search-bar">
                    <!-- Role filter tabs -->
                    <div style="display:flex;gap:.35rem">
                        <?php foreach ([''=>'All','student'=>'Students','admin'=>'Admins'] as $val=>$label): ?>
                        <a href="?role=<?= $val ?>&q=<?= urlencode($search) ?>"
                           class="btn-sm <?= $filter_role===$val ? 'btn-primary' : 'btn-secondary' ?>">
                            <?= $label ?>
                        </a>
                        <?php endforeach; ?>
                    </div>

                    <!-- Search -->
                    <input type="hidden" name="role" value="<?= htmlspecialchars($filter_role) ?>">
                    <input type="text" name="q" class="search-input"
                           placeholder="🔍 Search username…"
                           value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn-sm btn-secondary">Search</button>
                    <?php if ($search || $filter_role): ?>
                        <a href="users.php" class="btn-sm btn-secondary">Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <div style="overflow-x:auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Orders</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="5" style="text-align:center;padding:2.5rem;color:var(--text-2)">
                                No users found.
                                <?php if ($search || $filter_role): ?>
                                    <a href="users.php" style="color:var(--amber-dark)">Clear filters</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($users as $user):
                            $isMe = $user['id'] == $current_uid;
                        ?>
                        <tr data-user-id="<?= $user['id'] ?>">
                            <td>
                                <div style="display:flex;align-items:center;gap:.75rem">
                                    <div class="user-avatar <?= $user['role'] ?>">
                                        <?= strtoupper(substr($user['username'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <strong><?= htmlspecialchars($user['username']) ?></strong>
                                        <?php if ($isMe): ?>
                                            <span class="you-tag">You</span>
                                        <?php endif; ?>
                                        <div style="font-size:.75rem;color:var(--text-2)">
                                            ID #<?= $user['id'] ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="role-badge <?= $user['role'] ?>">
                                    <?= $user['role'] === 'admin' ? '🛡️' : '🎓' ?>
                                    <?= ucfirst($user['role']) ?>
                                </span>
                            </td>
                            <td>
                                <span style="font-weight:600"><?= $user['order_count'] ?></span>
                                <span style="color:var(--text-2);font-size:.8rem"> order<?= $user['order_count'] != 1 ? 's' : '' ?></span>
                            </td>
                            <td style="font-size:.82rem;color:var(--text-2)">
                                <?= date('M j, Y', strtotime($user['created_at'])) ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:.5rem">
                                    <button class="btn-sm btn-secondary"
                                        onclick='openUserModal(<?= htmlspecialchars(json_encode([
                                            "id"       => $user["id"],
                                            "username" => $user["username"],
                                            "role"     => $user["role"],
                                        ]), ENT_QUOTES, "UTF-8") ?>)'>
                                        ✏️ Edit
                                    </button>
                                    <?php if (!$isMe): ?>
                                    <button class="btn-sm btn-danger"
                                        onclick="deleteUser(<?= $user['id'] ?>, <?= htmlspecialchars(json_encode($user['username']), ENT_QUOTES, 'UTF-8') ?>)">
                                        🗑️ Delete
                                    </button>
                                    <?php else: ?>
                                    <span class="btn-sm btn-secondary" style="opacity:.4;cursor:not-allowed" title="Cannot delete yourself">
                                        🗑️ Delete
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div><!-- /admin-content -->
</div><!-- /admin-main -->

<!-- ══════════════════════════════════════════════════════════
     Add / Edit User Modal
     ══════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="user-modal">
    <div class="modal">
        <div class="modal-header">
            <h2 class="modal-title" id="user-modal-title">Add User Account</h2>
            <button class="modal-close" onclick="closeUserModal()">✕</button>
        </div>

        <div class="modal-body">
            <form id="user-form">
                <input type="hidden" name="id" id="u-id">

                <!-- Username -->
                <div class="form-group-admin">
                    <label class="form-label">Username *</label>
                    <input type="text" name="username" id="u-username" class="form-control"
                           placeholder="e.g. juan_dela_cruz" required
                           oninput="liveCheckUsername(this)">
                    <p class="field-error" id="u-username-err" style="display:none;color:var(--coral);font-size:.75rem;margin-top:.3rem"></p>
                </div>

                <!-- Role -->
                <div class="form-group-admin">
                    <label class="form-label">Role *</label>
                    <select name="role" id="u-role" class="form-control">
                        <option value="student">🎓 Student — can browse and order</option>
                        <option value="admin">🛡️ Admin — full system access</option>
                    </select>
                </div>

                <!-- Password -->
                <div class="form-group-admin">
                    <label class="form-label" id="u-pw-label">Password *</label>
                    <div style="position:relative">
                        <input type="password" name="password" id="u-password" class="form-control"
                               placeholder="Min. 6 characters"
                               style="padding-right:2.5rem"
                               oninput="modalStrength(this.value)">
                        <button type="button" onclick="toggleModalPw()" style="
                            position:absolute;right:.65rem;top:50%;
                            transform:translateY(-50%);
                            background:none;border:none;cursor:pointer;
                            font-size:.95rem;opacity:.5;
                        " id="u-pw-eye">👁</button>
                    </div>
                    <div class="pw-strength"><div class="pw-bar" id="u-pw-bar"></div></div>
                    <p class="pw-hint" id="u-pw-hint">Enter a password</p>
                </div>

                <!-- Confirm Password -->
                <div class="form-group-admin">
                    <label class="form-label" id="u-cf-label">Confirm Password *</label>
                    <input type="password" name="confirm" id="u-confirm" class="form-control"
                           placeholder="Re-enter password"
                           oninput="checkModalMatch()">
                    <p style="display:none;color:var(--coral);font-size:.75rem;margin-top:.3rem"
                       id="u-confirm-err">Passwords do not match.</p>
                </div>

                <!-- Edit mode hint -->
                <div id="u-edit-hint" style="display:none;background:var(--sand-2);border-radius:var(--radius-sm);padding:.65rem 1rem;font-size:.82rem;color:var(--text-2)">
                    💡 Leave password fields blank to keep the current password unchanged.
                </div>
            </form>
        </div>

        <div class="modal-footer">
            <button class="btn-sm btn-secondary" onclick="closeUserModal()">Cancel</button>
            <button class="btn-sm btn-primary" id="u-submit-btn" onclick="submitUserForm()">
                Create Account
            </button>
        </div>
    </div>
</div>

<!-- Toast -->
<div class="toast-container" id="toast-container"></div>

<script src="../assets/js/utils.js"></script>
<script src="../assets/js/admin.js"></script>
<script>
/* ══════════════════════════════════════════════════════════
   USER MODAL LOGIC
   ══════════════════════════════════════════════════════════ */

function openUserModal(data = null) {
    const modal = document.getElementById('user-modal');
    const form  = document.getElementById('user-form');
    const editHint = document.getElementById('u-edit-hint');
    const submitBtn = document.getElementById('u-submit-btn');

    // Reset
    form.reset();
    document.getElementById('u-id').value = '';
    document.getElementById('u-username-err').style.display = 'none';
    document.getElementById('u-confirm-err').style.display  = 'none';
    document.getElementById('u-pw-bar').style.width = '0';
    document.getElementById('u-pw-hint').textContent = 'Enter a password';

    if (data) {
        document.getElementById('user-modal-title').textContent = 'Edit User Account';
        document.getElementById('u-id').value       = data.id;
        document.getElementById('u-username').value = data.username;
        document.getElementById('u-role').value     = data.role;
        document.getElementById('u-pw-label').textContent  = 'New Password';
        document.getElementById('u-cf-label').textContent  = 'Confirm New Password';
        editHint.style.display = 'block';
        submitBtn.textContent  = 'Save Changes';
    } else {
        document.getElementById('user-modal-title').textContent = 'Add User Account';
        document.getElementById('u-pw-label').textContent  = 'Password *';
        document.getElementById('u-cf-label').textContent  = 'Confirm Password *';
        editHint.style.display = 'none';
        submitBtn.textContent  = 'Create Account';
    }

    modal.classList.add('open');
    document.getElementById('u-username').focus();
}

function closeUserModal() {
    document.getElementById('user-modal').classList.remove('open');
}

document.getElementById('user-modal').addEventListener('click', e => {
    if (e.target === document.getElementById('user-modal')) closeUserModal();
});

/* ── Live username check ──────────────────────────────── */
function liveCheckUsername(input) {
    const err = document.getElementById('u-username-err');
    const val = input.value.trim();
    let msg = '';
    if (val && val.length < 3)                    msg = 'Minimum 3 characters.';
    else if (val && !/^[a-zA-Z0-9_]+$/.test(val)) msg = 'Letters, numbers, underscores only.';

    err.textContent  = msg;
    err.style.display = msg ? 'block' : 'none';
    input.classList.toggle('is-error', !!msg);
    input.classList.toggle('is-ok', !msg && val.length >= 3);
}

/* ── Password strength ────────────────────────────────── */
function modalStrength(val) {
    const bar  = document.getElementById('u-pw-bar');
    const hint = document.getElementById('u-pw-hint');
    const hasLen = val.length >= 6, hasNum = /[0-9]/.test(val),
          hasAlpha = /[a-zA-Z]/.test(val), hasSym = /[^a-zA-Z0-9]/.test(val);
    const score = [hasLen, hasNum, hasAlpha, hasSym, val.length >= 10].filter(Boolean).length;
    const lvls  = [
        { p:'0%',   c:'var(--stone)', l:'Enter a password' },
        { p:'25%',  c:'var(--coral)', l:'Weak' },
        { p:'50%',  c:'#f59e0b',      l:'Fair' },
        { p:'75%',  c:'#84cc16',      l:'Good' },
        { p:'100%', c:'var(--green)', l:'Strong' },
    ];
    const lvl = val.length === 0 ? lvls[0] : lvls[Math.min(score, 4)];
    bar.style.width      = lvl.p;
    bar.style.background = lvl.c;
    hint.textContent     = lvl.l;
    hint.style.color     = lvl.c;
    checkModalMatch();
}

function checkModalMatch() {
    const pw  = document.getElementById('u-password').value;
    const cf  = document.getElementById('u-confirm').value;
    const err = document.getElementById('u-confirm-err');
    if (!cf) { err.style.display = 'none'; return; }
    const mismatch = pw !== cf;
    err.style.display = mismatch ? 'block' : 'none';
}

function toggleModalPw() {
    const inp = document.getElementById('u-password');
    const eye = document.getElementById('u-pw-eye');
    inp.type = inp.type === 'password' ? 'text' : 'password';
    eye.textContent = inp.type === 'password' ? '👁' : '🙈';
}

/* ── Submit form via Fetch ────────────────────────────── */
async function submitUserForm() {
    const form = document.getElementById('user-form');
    const btn  = document.getElementById('u-submit-btn');
    const pw   = document.getElementById('u-password').value;
    const cf   = document.getElementById('u-confirm').value;
    const id   = document.getElementById('u-id').value;

    // Client-side guard
    if (pw && pw !== cf) {
        showToast('Passwords do not match.', 'error');
        return;
    }
    if (pw && pw.length < 6) {
        showToast('Password must be at least 6 characters.', 'error');
        return;
    }

    btn.disabled    = true;
    btn.textContent = 'Saving…';

    const fd = new FormData(form);

    try {
        const res  = await fetch('../api/save_user.php', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.ok) {
            showToast(data.message, 'success');
            closeUserModal();
            setTimeout(() => location.reload(), 700);
        } else {
            showToast(data.message, 'error');
        }
    } catch {
        showToast('Network error. Try again.', 'error');
    } finally {
        btn.disabled    = false;
        btn.textContent = id ? 'Save Changes' : 'Create Account';
    }
}

/* ── Delete user ──────────────────────────────────────── */
async function deleteUser(userId, username) {
    if (!confirm(`Delete account "${username}"?\nThis cannot be undone.`)) return;

    const fd = new FormData();
    fd.append('user_id', userId);

    try {
        const res  = await fetch('../api/delete_user.php', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.ok) {
            showToast(data.message, 'success');
            document.querySelector(`tr[data-user-id="${userId}"]`)?.remove();
        } else {
            showToast(data.message, 'error');
        }
    } catch {
        showToast('Network error.', 'error');
    }
}
</script>
</body>
</html>
