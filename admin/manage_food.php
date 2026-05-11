<?php
// ============================================================
//  /admin/manage_food.php — Full CRUD for food items
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

require_admin();

try {
    $pdo = get_pdo();

    $food_items = $pdo->query(
        'SELECT fi.*, c.name AS cat_name
         FROM   food_items fi
         JOIN   categories c ON c.id = fi.category_id
         ORDER  BY c.name, fi.name'
    )->fetchAll();

    $categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

} catch (PDOException $e) {
    die('DB Error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodHub Admin — Food Items</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/partials/sidebar.php'; ?>

<div class="admin-main">
    <header class="admin-topbar">
        <h1 class="topbar-title">Food Items</h1>
        <div class="topbar-spacer"></div>
        <button class="btn-sm btn-primary" onclick="openFoodModal()">＋ Add Food Item</button>
        <a href="../logout.php" class="btn-sm btn-secondary" style="margin-left:.75rem">Sign Out</a>
    </header>

    <div class="admin-content">
        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="admin-card-title">All Food Items (<?= count($food_items) ?>)</h2>
                <button class="btn-sm btn-primary" onclick="openFoodModal()">＋ Add New</button>
            </div>

            <div style="overflow-x:auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Available</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($food_items)): ?>
                        <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--text-2)">
                            No food items yet. <button class="btn-sm btn-primary" onclick="openFoodModal()">Add one</button>
                        </td></tr>
                        <?php else: ?>
                        <?php foreach ($food_items as $item): ?>
                        <tr data-food-id="<?= $item['id'] ?>">
                            <td>
                                <div class="food-thumb">
                                    <?php if ($item['image_path']): ?>
                                        <!-- Added ../ because admin files are in a subfolder -->
                                        <img src="../<?= htmlspecialchars($item['image_path']) ?>"
                                             alt="<?= htmlspecialchars($item['name']) ?>">
                                    <?php else: ?>
                                        🍴
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($item['name']) ?></strong>
                                <div style="font-size:.78rem;color:var(--text-2);margin-top:.15rem">
                                    <?= htmlspecialchars(mb_strimwidth($item['description'] ?? '', 0, 50, '…')) ?>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($item['cat_name']) ?></td>
                            <td><strong>₱<?= number_format($item['price'], 2) ?></strong></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:.5rem">
                                    <label class="toggle-switch">
                                        <input type="checkbox"
                                            <?= $item['is_available'] ? 'checked' : '' ?>
                                            onchange="toggleAvailability(<?= $item['id'] ?>, this)">
                                        <span class="toggle-slider"></span>
                                    </label>
                                    <span class="avail-label status-badge <?= $item['is_available'] ? 'completed' : 'pending' ?>">
                                        <?= $item['is_available'] ? 'Available' : 'Unavailable' ?>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                                    <button class="btn-sm btn-secondary"
                                        onclick='openFoodModal(<?= htmlspecialchars(json_encode($item), ENT_QUOTES, "UTF-8") ?>)'>
                                        ✏️ Edit
                                    </button>
                                    <button class="btn-sm btn-danger"
                                        onclick="deleteFood(<?= $item['id'] ?>, <?= htmlspecialchars(json_encode($item['name']), ENT_QUOTES, 'UTF-8') ?>)">
                                        🗑️ Delete
                                    </button>
                                </div>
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

<!-- ── Food Add/Edit Modal ────────────────────────────── -->
<div class="modal-overlay" id="food-modal">
    <div class="modal">
        <div class="modal-header">
            <h2 class="modal-title" id="modal-food-title">Add Food Item</h2>
            <button class="modal-close" onclick="closeFoodModal()">✕</button>
        </div>
        <div class="modal-body">
            <form id="food-form" enctype="multipart/form-data">
                <input type="hidden" name="id">
                <input type="hidden" name="existing_image">

                <div class="form-row">
                    <div class="form-group-admin">
                        <label class="form-label">Food Name *</label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g. Adobo Rice">
                    </div>
                    <div class="form-group-admin">
                        <label class="form-label">Category *</label>
                        <select name="category_id" class="form-control" required>
                            <option value="">Select category…</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group-admin">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2"
                        placeholder="Short description of the dish…"></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group-admin">
                        <label class="form-label">Price (₱) *</label>
                        <input type="number" name="price" class="form-control" min="0" step="0.01" required placeholder="0.00">
                    </div>
                    <div class="form-group-admin" style="display:flex;align-items:flex-end;padding-bottom:.25rem">
                        <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer">
                            <input type="checkbox" name="is_available" value="1" checked>
                            <span class="form-label" style="margin:0">Available now</span>
                        </label>
                    </div>
                </div>

                <div class="form-group-admin">
                    <label class="form-label">Food Image</label>
                    <div class="upload-zone" onclick="document.getElementById('img-upload').click()">
                        <input type="file" id="img-upload" name="image" accept="image/*"
                               onchange="previewImage(this)">
                        <img id="img-preview" style="display:none;max-height:140px;margin:0 auto .5rem;border-radius:8px">
                        <p style="color:var(--text-2);font-size:.85rem">
                            Click to upload (JPG/PNG/WEBP · max 2 MB)
                        </p>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-sm btn-secondary" onclick="closeFoodModal()">Cancel</button>
            <button class="btn-sm btn-primary" type="submit" form="food-form">Save Item</button>
        </div>
    </div>
</div>

<div class="toast-container" id="toast-container"></div>
<script src="../assets/js/utils.js"></script>
<script src="../assets/js/admin.js"></script>
</body>
</html>
