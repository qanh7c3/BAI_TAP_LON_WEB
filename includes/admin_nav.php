<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/orders.php';

$active_admin_page = basename($_SERVER['PHP_SELF']);
$pending_qr_count = count(get_qr_requests('pending'));
$pending_pw_count = count(get_password_requests('pending'));
$total_pending_req = $pending_qr_count + $pending_pw_count;
?>
<nav class="admin-nav" aria-label="Điều hướng quản trị">
    <a href="admin-dashboard.php" class="admin-tab <?= $active_admin_page === 'admin-dashboard.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-chart-pie"></i> Tổng quan
    </a>
    <a href="food-list.php" class="admin-tab <?= in_array($active_admin_page, ['food-list.php', 'food-add.php', 'food-edit.php'], true) ? 'active' : '' ?>">
        <i class="fa-solid fa-utensils"></i> Món ăn
    </a>
    <a href="admin-stores.php" class="admin-tab <?= $active_admin_page === 'admin-stores.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-store"></i> Cửa hàng
    </a>
    <a href="admin-orders.php" class="admin-tab <?= $active_admin_page === 'admin-orders.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-box-open"></i> Đơn hàng & Đặt tiệc
    </a>
    <a href="admin-users.php" class="admin-tab <?= $active_admin_page === 'admin-users.php' ? 'active' : '' ?>">
        <i class="fa-solid fa-users-gear"></i> Tài khoản
    </a>
    <a href="admin-requests.php" class="admin-tab <?= in_array($active_admin_page, ['admin-requests.php', 'admin-confirm.php'], true) ? 'active' : '' ?>">
        <i class="fa-solid fa-key"></i> Mã xác thực & Mật khẩu
        <?php if ($total_pending_req > 0): ?>
            <span class="badge"><?= $total_pending_req ?></span>
        <?php endif; ?>
    </a>
</nav>
