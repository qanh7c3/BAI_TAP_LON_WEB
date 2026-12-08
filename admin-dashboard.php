<?php
require_once 'includes/auth.php';
require_once 'includes/foods.php';
require_once 'includes/stores.php';
require_once 'includes/orders.php';

redirect_if_not_admin();

$page_title = 'Bảng điều khiển Admin - Doof Food';
$foods = get_all_foods();
$stores = get_all_stores(false);
$orders = get_all_orders('all', '');
$users = get_all_users('');
$caterings = get_all_catering();
$pending_qr = get_qr_requests('pending');
$pending_pw = get_password_requests('pending');

$order_qr_wait = 0;
$order_placed = 0;
$order_shipping = 0;
$total_revenue = 0;
foreach ($orders as $o) {
    if ($o['order_status'] === 'Chờ xác nhận QR') {
        $order_qr_wait++;
    } elseif (in_array($o['order_status'], ['Đã đặt', 'Đang chuẩn bị'], true)) {
        $order_placed++;
    } elseif ($o['order_status'] === 'Đang giao') {
        $order_shipping++;
    }
    if ($o['order_status'] !== 'Đã hủy') {
        $total_revenue += (int)$o['total_amount'];
    }
}
disconnect_db();

ob_start();
?>
<main>
    <div class="container">
        <div class="page-banner">
            <h1><i class="fa-solid fa-shield-halved"></i> Trung tâm Quản trị Doof Food</h1>
            <p>Quản lý toàn bộ món ăn, cửa hàng, đơn hàng, tài khoản và phê duyệt QR / đổi mật khẩu từ <code>qanh7c3@gmail.com</code>.</p>
        </div>

        <?php include 'includes/admin_nav.php'; ?>

        <div class="admin-stats-grid">
            <div class="admin-stat-card">
                <h3>Tổng số món ăn</h3>
                <div class="stat-num"><?= count($foods) ?></div>
            </div>
            <div class="admin-stat-card">
                <h3>Hệ thống cửa hàng</h3>
                <div class="stat-num"><?= count($stores) ?></div>
            </div>
            <div class="admin-stat-card">
                <h3>Tài khoản người dùng</h3>
                <div class="stat-num"><?= count($users) ?></div>
            </div>
            <div class="admin-stat-card">
                <h3>Tổng đơn hàng</h3>
                <div class="stat-num"><?= count($orders) ?></div>
                <small>Chờ QR: <?= $order_qr_wait ?> | Đã đặt: <?= $order_placed ?> | Đang giao: <?= $order_shipping ?></small>
            </div>
            <div class="admin-stat-card">
                <h3>Doanh thu tạm tính</h3>
                <div class="stat-num"><?= number_format($total_revenue, 0, ',', '.') ?>đ</div>
            </div>
            <div class="admin-stat-card">
                <h3>Yêu cầu chờ Admin duyệt</h3>
                <div class="stat-num" style="color:#ea580c;"><?= count($pending_qr) + count($pending_pw) ?></div>
                <small>QR: <?= count($pending_qr) ?> | Đổi mật khẩu: <?= count($pending_pw) ?></small>
            </div>
            <div class="admin-stat-card">
                <h3>Yêu cầu đặt tiệc</h3>
                <div class="stat-num"><?= count($caterings) ?></div>
            </div>
        </div>

        <div class="order-column-box">
            <h3>Thao tác nhanh cho Quản trị viên</h3>
            <div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:12px;">
                <a href="food-add.php" class="continue-shopping"><i class="fa-solid fa-plus"></i> Thêm món ăn mới (Kéo thả ảnh)</a>
                <a href="admin-stores.php" class="continue-shopping"><i class="fa-solid fa-store"></i> Thêm / Sửa cửa hàng</a>
                <a href="admin-orders.php" class="continue-shopping"><i class="fa-solid fa-truck-fast"></i> Cập nhật đơn Đã đặt / Đang giao</a>
                <a href="admin-users.php" class="continue-shopping"><i class="fa-solid fa-user-gear"></i> Phân quyền & Hạng tài khoản</a>
                <a href="admin-requests.php" class="continue-shopping"><i class="fa-solid fa-envelope-circle-check"></i> Duyệt QR & Đổi mật khẩu</a>
            </div>
        </div>
    </div>
</main>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
