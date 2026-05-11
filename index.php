<?php
// ============================================================
//  index.php — Student Menu Page
// ============================================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

require_login();

if (current_role() === 'admin') {
    header('Location: admin/dashboard.php');
    exit;
}

try {
    $pdo = get_pdo();

    // Load categories
    $cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

    // Load all food items grouped by category
    $stmt = $pdo->query(
        'SELECT fi.*, c.name AS cat_name
         FROM   food_items fi
         JOIN   categories c ON c.id = fi.category_id
         ORDER  BY c.name, fi.name'
    );
    $all_items = $stmt->fetchAll();

    // Group by category
    $grouped = [];
    foreach ($all_items as $item) {
        $grouped[$item['cat_name']][] = $item;
    }

    // Cart count
    $cart_count = isset($_SESSION['cart'])
        ? array_sum(array_column($_SESSION['cart'], 'quantity'))
        : 0;

    $username = htmlspecialchars($_SESSION['username'] ?? 'Student');
    $initial  = strtoupper(substr($username, 0, 1));

} catch (PDOException $e) {
    die('Database error: ' . $e->getMessage());
}

function food_emoji(string $cat): string {
    return match (strtolower($cat)) {
        'main course' => '🍽️',
        'snacks'      => '🍟',
        'beverages'   => '🥤',
        'desserts'    => '🍮',
        'breakfast'   => '🍳',
        default       => '🍴',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodHub — Menu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Top Navigation -->
<nav class="top-nav">
    <div class="nav-brand">🍽️ FoodHub</div>
    <div class="nav-spacer"></div>
    <div class="nav-user">
        <div class="nav-avatar"><?= $initial ?></div>
        <span><?= $username ?></span>
    </div>
    <a href="logout.php" class="btn-logout">Sign Out</a>
</nav>

<!-- Category Filter Bar -->
<div class="category-bar">
    <button class="cat-pill active" onclick="filterCategory(this,'all')">🍴 All Items</button>
    <?php foreach ($cats as $cat): ?>
        <button class="cat-pill"
            onclick="filterCategory(this,<?= htmlspecialchars(json_encode($cat['name']), ENT_QUOTES, 'UTF-8') ?>)">
            <?= food_emoji($cat['name']) ?> <?= htmlspecialchars($cat['name']) ?>
        </button>
    <?php endforeach; ?>
</div>

<!-- Food Grid -->
<main class="food-grid-container">

    <?php if (empty($grouped)): ?>
        <p style="text-align:center;color:var(--text-2);padding:3rem">
            No food items available yet.
        </p>
    <?php endif; ?>

    <?php foreach ($grouped as $cat_name => $items): ?>
    <div class="section-group">
        <h2 class="section-title">
            <?= food_emoji($cat_name) ?> <?= htmlspecialchars($cat_name) ?>
        </h2>

        <div class="food-grid">
            <?php foreach ($items as $item):
                $available = (bool)$item['is_available'];
            ?>
            <article
                class="food-card <?= $available ? '' : 'unavailable' ?>"
                data-food-id="<?= $item['id'] ?>"
                data-category="<?= htmlspecialchars($item['cat_name']) ?>"
            >
                <!-- Image -->
                <div class="food-img-wrap">
                    <?php if ($item['image_path']): ?>
                        <img src="<?= htmlspecialchars($item['image_path']) ?>"
                             alt="<?= htmlspecialchars($item['name']) ?>"
                             loading="lazy">
                    <?php else: ?>
                        <div class="food-img-placeholder">
                            <?= food_emoji($item['cat_name']) ?>
                        </div>
                    <?php endif; ?>
                    <span class="avail-badge <?= $available ? 'available' : 'unavailable' ?>">
                        <?= $available ? 'Available' : 'Sold Out' ?>
                    </span>
                </div>

                <!-- Body -->
                <div class="food-body">
                    <div class="food-cat-label"><?= htmlspecialchars($item['cat_name']) ?></div>
                    <h3 class="food-name"><?= htmlspecialchars($item['name']) ?></h3>
                    <?php if ($item['description']): ?>
                        <p class="food-desc"><?= htmlspecialchars($item['description']) ?></p>
                    <?php endif; ?>

                    <div class="food-footer">
                        <span class="food-price"><?= number_format($item['price'], 2) ?></span>
                        <button
                            class="btn-add-cart"
                            <?= $available ? '' : 'disabled' ?>
                            onclick="addToCart(<?= $item['id'] ?>, this)"
                        >
                            <?= $available ? 'Add to Cart' : 'Unavailable' ?>
                        </button>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>

</main>

<!-- Floating Cart Button -->
<button class="cart-fab" id="cart-fab" aria-label="View Cart">
    🛒
    <span class="cart-badge <?= $cart_count === 0 ? 'hidden' : '' ?>" id="cart-badge">
        <?= $cart_count ?>
    </span>
</button>

<!-- Cart Drawer -->
<div class="cart-overlay" id="cart-overlay"></div>
<aside class="cart-drawer" id="cart-drawer">
    <div class="cart-header">
        <h2 class="cart-title">🛒 Your Cart</h2>
        <button class="cart-close" onclick="closeCart()">✕</button>
    </div>

    <div class="cart-items" id="cart-items">
        <div class="cart-empty">
            <div class="cart-empty-icon">🛒</div>
            <p>Your cart is empty</p>
        </div>
    </div>

    <div class="cart-footer">
        <div class="cart-total">
            <span>Total</span>
            <span id="cart-total-value">₱0.00</span>
        </div>
        <button class="btn-order" id="btn-place-order">
            Place Order →
        </button>
    </div>
</aside>

<!-- Toast Container -->
<div class="toast-container" id="toast-container"></div>

<script src="assets/js/utils.js"></script>
<script src="assets/js/main.js"></script>
</body>
</html>
