<?php
// ============================================================
//  /admin/orders.php — Order Management
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

require_admin();

$status_filter = $_GET['status'] ?? '';
$allowed = ['', 'pending', 'completed'];
if (!in_array($status_filter, $allowed)) $status_filter = '';

try {
    $pdo = get_pdo();

    $where  = $status_filter ? 'WHERE o.status = ?' : '';
    $params = $status_filter ? [$status_filter] : [];

    $stmt = $pdo->prepare(
        "SELECT o.id, o.total_amount, o.status, o.order_date,
                u.username
         FROM   orders o
         JOIN   users  u ON u.id = o.user_id
         $where
         ORDER  BY o.order_date DESC
         LIMIT  100"
    );
    $stmt->execute($params);
    $orders = $stmt->fetchAll();

    // Fetch all order items in a single query
    $order_ids = array_column($orders, 'id');
    $order_items = [];
    if (!empty($order_ids)) {
        $placeholders = implode(',', array_fill(0, count($order_ids), '?'));
        $stmt_items = $pdo->prepare(
            "SELECT oi.order_id, fi.name, oi.quantity, oi.unit_price
             FROM order_items oi
             JOIN food_items fi ON fi.id = oi.food_id
             WHERE oi.order_id IN ($placeholders)
             ORDER BY oi.order_id, fi.name"
        );
        $stmt_items->execute($order_ids);
        foreach ($stmt_items->fetchAll() as $item) {
            $order_items[$item['order_id']][] = $item;
        }
    }

    // Attach items to their respective orders
    foreach ($orders as &$order) {
        $order['items'] = $order_items[$order['id']] ?? [];
    }
    unset($order); // Unset reference to avoid issues

} catch (PDOException $e) {
    die('DB Error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoodHub Admin — Orders</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/partials/sidebar.php'; ?>

<div class="admin-main">
    <header class="admin-topbar">
        <h1 class="topbar-title">Orders</h1>
        <div class="topbar-spacer"></div>

        <!-- Status Filter Tabs -->
        <div style="display:flex;gap:.4rem">
            <?php foreach ([''=>'All','pending'=>'Pending','completed'=>'Completed'] as $val=>$label): ?>
            <a href="?status=<?= $val ?>"
               class="btn-sm <?= $status_filter===$val ? 'btn-primary' : 'btn-secondary' ?>">
                <?= $label ?>
            </a>
            <?php endforeach; ?>
        </div>
        <a href="../logout.php" class="btn-sm btn-secondary" style="margin-left:.75rem">Sign Out</a>
    </header>

    <div class="admin-content">
        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="admin-card-title">
                    <?= $status_filter ? ucfirst($status_filter) : 'All' ?> Orders
                    <span style="font-size:.8rem;font-weight:400;color:var(--text-2)">
                        (<?= count($orders) ?>)
                    </span>
                </h2>
            </div>

            <div style="overflow-x:auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Student</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                        <tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--text-2)">
                            No orders found.
                        </td></tr>
                        <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                        <!-- Order Row -->
                        <tr class="order-row" data-order-id="<?= $order['id'] ?>"
                            onclick="toggleOrderItems(<?= $order['id'] ?>)">
                            <td><strong>#<?= $order['id'] ?></strong></td>
                            <td><?= htmlspecialchars($order['username']) ?></td>
                            <td style="color:var(--text-2);font-size:.85rem">
                                <?= count($order['items']) ?> item(s) — click to expand
                            </td>
                            <td><strong>₱<?= number_format($order['total_amount'], 2) ?></strong></td>
                            <td>
                                <span class="status-badge <?= $order['status'] ?>">
                                    <?= $order['status'] ?>
                                </span>
                            </td>
                            <td style="font-size:.82rem;color:var(--text-2)">
                                <?= date('M j, Y', strtotime($order['order_date'])) ?><br>
                                <span style="opacity:.7"><?= date('g:i A', strtotime($order['order_date'])) ?></span>
                            </td>
                            <td onclick="event.stopPropagation()">
                                <select class="form-control" style="width:auto;padding:.3rem .5rem;font-size:.8rem"
                                    onchange="updateOrderStatus(<?= $order['id'] ?>, this)">
                                    <option value="pending"    <?= $order['status']==='pending'    ? 'selected':'' ?>>Pending</option>
                                    <option value="completed"  <?= $order['status']==='completed'  ? 'selected':'' ?>>Completed</option>
                                </select>
                            </td>
                        </tr>

                        <!-- Expandable Items Row -->
                        <tr class="order-items-row" id="order-items-<?= $order['id'] ?>" style="display:none">
                            <td colspan="7">
                                <div class="order-items-inner">
                                    <table class="order-items-table">
                                        <thead>
                                            <tr style="font-size:.75rem;color:var(--text-2)">
                                                <th>Item</th>
                                                <th>Qty</th>
                                                <th>Unit Price</th>
                                                <th>Subtotal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($order['items'] as $oi): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($oi['name']) ?></td>
                                                <td><?= $oi['quantity'] ?></td>
                                                <td>₱<?= number_format($oi['unit_price'], 2) ?></td>
                                                <td>₱<?= number_format($oi['unit_price'] * $oi['quantity'], 2) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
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

<div class="toast-container" id="toast-container"></div>
<script src="../assets/js/utils.js"></script>
<script src="../assets/js/admin.js"></script>
</body>
</html>
