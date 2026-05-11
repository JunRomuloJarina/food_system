<?php
// ============================================================
//  /admin/categories.php — Category Management
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

require_admin();

$error = $success = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $pdo    = get_pdo();

    try {
        if ($action === 'add') {
            $name = trim($_POST['name'] ?? '');
            if ($name === '') throw new InvalidArgumentException('Name is required.');
            $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
            $success = 'Category added.';

        } elseif ($action === 'delete') {
            $id = (int)$_POST['id'];
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
            $success = 'Category deleted.';
        }
    } catch (PDOException $e) {
        $error = 'Cannot delete — category is used by existing food items.';
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    }
}

$pdo = get_pdo();
$categories = $pdo->query(
    'SELECT c.*, COUNT(fi.id) AS item_count
     FROM   categories c
     LEFT JOIN food_items fi ON fi.category_id = c.id
     GROUP  BY c.id
     ORDER  BY c.name'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodHub Admin — Categories</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/partials/sidebar.php'; ?>

<div class="admin-main">
    <header class="admin-topbar">
        <h1 class="topbar-title">Categories</h1>
        <div class="topbar-spacer"></div>
        <a href="../logout.php" class="btn-sm btn-secondary">Sign Out</a>
    </header>

    <div class="admin-content" style="max-width:680px">

        <?php if ($error): ?>
            <div class="alert-error" style="margin-bottom:1rem">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div style="background:#dcfce7;border:1px solid #86efac;color:#166534;border-radius:8px;padding:.75rem 1rem;margin-bottom:1rem">
                ✅ <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <!-- Add Category Card -->
        <div class="admin-card" style="margin-bottom:1.5rem">
            <div class="admin-card-header">
                <h2 class="admin-card-title">Add Category</h2>
            </div>
            <div style="padding:1.25rem">
                <form method="POST" style="display:flex;gap:.75rem">
                    <input type="hidden" name="action" value="add">
                    <input type="text" name="name" class="form-control"
                           placeholder="Category name (e.g. Soups)" required style="flex:1">
                    <button type="submit" class="btn-sm btn-primary" style="white-space:nowrap">
                        ＋ Add
                    </button>
                </form>
            </div>
        </div>

        <!-- Category List -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="admin-card-title">All Categories (<?= count($categories) ?>)</h2>
            </div>
            <div style="overflow-x:auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Food Items</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($categories)): ?>
                        <tr><td colspan="3" style="text-align:center;padding:1.5rem;color:var(--text-2)">
                            No categories yet.
                        </td></tr>
                        <?php else: ?>
                        <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($cat['name']) ?></strong></td>
                            <td><?= $cat['item_count'] ?> items</td>
                            <td>
                                <?php if ($cat['item_count'] == 0): ?>
                                <form method="POST" style="display:inline"
                                      onsubmit="return confirm('Delete category &quot;<?= htmlspecialchars($cat['name'], ENT_QUOTES) ?>&quot;?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                    <button type="submit" class="btn-sm btn-danger">🗑️ Delete</button>
                                </form>
                                <?php else: ?>
                                <span style="font-size:.8rem;color:var(--text-2)">Has items</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<div class="toast-container" id="toast-container"></div>
<script src="../assets/js/utils.js"></script>
<script src="../assets/js/admin.js"></script>
</body>
</html>
