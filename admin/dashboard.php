<?php
// ============================================================
//  /admin/dashboard.php
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

require_admin();

try {
    $pdo = get_pdo();

    $total_orders     = $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $pending_orders   = $pdo->query('SELECT COUNT(*) FROM orders WHERE status="pending"')->fetchColumn();
    $available_items  = $pdo->query('SELECT COUNT(*) FROM food_items WHERE is_available=1')->fetchColumn();
    $total_items      = $pdo->query('SELECT COUNT(*) FROM food_items')->fetchColumn();
    $total_revenue    = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status='completed'")->fetchColumn();
    $total_students   = $pdo->query('SELECT COUNT(*) FROM users WHERE role="student"')->fetchColumn();

    // Recent 5 orders
    $recent_orders = $pdo->query(
        'SELECT o.id, o.total_amount, o.status, o.order_date, u.username
         FROM   orders o JOIN users u ON u.id = o.user_id
         ORDER  BY o.order_date DESC LIMIT 5'
    )->fetchAll();

} catch (PDOException $e) {
    die('DB Error: ' . $e->getMessage());
}

$admin_name = htmlspecialchars($_SESSION['username'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodHub Admin — Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-body">

<!-- Sidebar -->
<?php include __DIR__ . '/partials/sidebar.php'; ?>

<!-- Main -->
<div class="admin-main">
    <header class="admin-topbar">
        <button class="btn-sm btn-secondary" style="display:none" id="sidebar-toggle" onclick="toggleSidebar()">☰</button>
        <h1 class="topbar-title">Dashboard</h1>
        <div class="topbar-spacer"></div>
        <span class="topbar-user">👤 <?= $admin_name ?></span>
        <a href="../logout.php" class="btn-sm btn-secondary" style="margin-left:.75rem">Sign Out</a>
    </header>

    <div class="admin-content">

        <!-- Stat Cards -->
        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-label">Total Orders</div>
                <div class="stat-value"><?= number_format($total_orders) ?></div>
                <div class="stat-icon">📋</div>
            </div>
            <div class="stat-card coral">
                <div class="stat-label">Pending Orders</div>
                <div class="stat-value"><?= number_format($pending_orders) ?></div>
                <div class="stat-icon">⏳</div>
            </div>
            <div class="stat-card green">
                <div class="stat-label">Available Items</div>
                <div class="stat-value"><?= $available_items ?> / <?= $total_items ?></div>
                <div class="stat-icon">🍽️</div>
            </div>
            <div class="stat-card blue">
                <div class="stat-label">Total Revenue</div>
                <div class="stat-value">₱<?= number_format($total_revenue, 0) ?></div>
                <div class="stat-icon">💰</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Students</div>
                <div class="stat-value"><?= number_format($total_students) ?></div>
                <div class="stat-icon">🎓</div>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="admin-card-title">Recent Orders</h2>
                <a href="orders.php" class="btn-sm btn-secondary">View All</a>
            </div>
            <div style="overflow-x:auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_orders)): ?>
                        <tr><td colspan="5" style="text-align:center;color:var(--text-2);padding:2rem">No orders yet</td></tr>
                        <?php else: ?>
                        <?php foreach ($recent_orders as $order): ?>
                        <tr>
                            <td><strong>#<?= $order['id'] ?></strong></td>
                            <td><?= htmlspecialchars($order['username']) ?></td>
                            <td>₱<?= number_format($order['total_amount'], 2) ?></td>
                            <td>
                                <span class="status-badge <?= $order['status'] ?>">
                                    <?= $order['status'] ?>
                                </span>
                            </td>
                            <td style="color:var(--text-2);font-size:.85rem">
                                <?= date('M j, g:i A', strtotime($order['order_date'])) ?>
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

<div class="toast-container" id="toast-container"></div>
<script src="../assets/js/utils.js"></script>
<script src="../assets/js/admin.js"></script>
</body>
</html>
