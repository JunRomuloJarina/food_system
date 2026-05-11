<?php
// /admin/partials/sidebar.php
$current = basename($_SERVER['PHP_SELF']);
?>
<aside class="admin-sidebar">
    <div class="sidebar-brand">
        🍽️ FoodHub
    </div>

    <nav class="sidebar-nav">
        <div class="sidebar-section-label">Main</div>

        <a href="dashboard.php"
           class="sidebar-link <?= $current === 'dashboard.php' ? 'active' : '' ?>">
            <span class="sidebar-icon">📊</span> Dashboard
        </a>

        <a href="orders.php"
           class="sidebar-link <?= $current === 'orders.php' ? 'active' : '' ?>">
            <span class="sidebar-icon">📋</span> Orders
        </a>

        <div class="sidebar-section-label" style="margin-top:.5rem">Menu</div>

        <a href="manage_food.php"
           class="sidebar-link <?= $current === 'manage_food.php' ? 'active' : '' ?>">
            <span class="sidebar-icon">🍽️</span> Food Items
        </a>

        <a href="categories.php"
           class="sidebar-link <?= $current === 'categories.php' ? 'active' : '' ?>">
            <span class="sidebar-icon">🏷️</span> Categories
        </a>

        <div class="sidebar-section-label" style="margin-top:.5rem">Accounts</div>

        <a href="users.php"
           class="sidebar-link <?= $current === 'users.php' ? 'active' : '' ?>">
            <span class="sidebar-icon">👥</span> Users
        </a>

        <div class="sidebar-section-label" style="margin-top:.5rem">System</div>

        <a href="../index.php" class="sidebar-link">
            <span class="sidebar-icon">👁️</span> Student View
        </a>
        <a href="../logout.php" class="sidebar-link">
            <span class="sidebar-icon">🚪</span> Sign Out
        </a>
    </nav>

    <div class="sidebar-footer">
        FoodHub v1.0 · Admin Panel
    </div>
</aside>
