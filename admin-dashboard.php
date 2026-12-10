<?php
require_once 'includes/auth.php';
require_once 'includes/foods.php';
require_once 'includes/stores.php';
require_once 'includes/orders.php';

redirect_if_not_admin();

$page_title = 'Quản trị Doof Food - Tổng quan';
$foods = get_all_foods(true);
$stores = get_all_stores(true);
$orders = get_all_orders('all', '');
$users = get_all_users('');
$caterings = get_all_catering();
$pending_qr = get_qr_requests('pending');
$approved_qr = get_qr_requests('approved');

$customer_count = 0;
foreach ($users as $u) {
    if (($u['role'] ?? 'user') === 'user') {
        $customer_count++;
    }
}

$order_placed = 0;
$order_shipping = 0;
$order_completed = 0;
$completed_revenue = 0;
foreach ($orders as $o) {
    if (in_array($o['order_status'], ['Chờ quán xác nhận', 'Đang làm', 'Đã lấy đơn', 'Chờ xác nhận', 'Chờ xác nhận QR', 'Đã đặt', 'Đang chuẩn bị'], true)) {
        $order_placed++;
    } elseif (in_array($o['order_status'], ['Đang giao', 'Sắp đến', 'Đã đến'], true)) {
        $order_shipping++;
    } elseif (in_array($o['order_status'], ['Đã giao', 'Hoàn thành'], true)) {
        $order_completed++;
        $completed_revenue += (int)$o['total_amount'];
    }
}

$catering_deposit_total = 0;
$catering_active_count = 0;
foreach ($caterings as $c) {
    if (($c['catering_status'] ?? '') !== 'Đã hủy') {
        $catering_deposit_total += (int)$c['deposit_amount'];
        $catering_active_count++;
    }
}

$membership_fee_total = 0;
$membership_paid_count = 0;
foreach ($approved_qr as $aq) {
    if (in_array($aq['request_type'], ['register_membership', 'upgrade_membership'], true)) {
        $membership_fee_total += (int)$aq['amount'];
        $membership_paid_count++;
    }
}

$recent_orders = array_slice($orders, 0, 5);
$recent_codes = array_slice($pending_qr, 0, 6);
disconnect_db();

$req_type_labels = [
    'order' => 'Đơn đồ ăn',
    'register_membership' => 'Đăng ký hạng',
    'upgrade_membership' => 'Nâng cấp hạng',
    'catering_deposit' => 'Đặt cọc tiệc 30%'
];

ob_start();
?>
<main class="admin-shell">
    <section class="admin-banner">
        <div>
            <h1><i class="fa-solid fa-shield-halved"></i> Trung tâm Quản trị Doof Food</h1>
            <p>Theo dõi doanh thu, cấp mã xác nhận thanh toán 6 số và quản lý vận hành hệ thống.</p>
        </div>
        <div class="admin-banner-actions">
            <a href="food-add.php" class="btn-white-outline"><i class="fa-solid fa-plus"></i> Thêm món ăn</a>
            <a href="admin-requests.php" class="btn-white-outline"><i class="fa-solid fa-key"></i> Quản lý mã xác thực</a>
        </div>
    </section>

    <?php include 'includes/admin_nav.php'; ?>

    <section class="admin-stats-grid">
        <div class="admin-stat-card">
            <div class="stat-icon"><i class="fa-solid fa-utensils"></i></div>
            <div class="stat-meta">
                <h3>Món ăn thực đơn</h3>
                <div class="stat-num"><?= count($foods) ?></div>
                <small><a href="food-list.php">Quản lý danh sách →</a></small>
            </div>
        </div>
        <div class="admin-stat-card">
            <div class="stat-icon"><i class="fa-solid fa-store"></i></div>
            <div class="stat-meta">
                <h3>Chi nhánh cửa hàng</h3>
                <div class="stat-num"><?= count($stores) ?></div>
                <small><a href="admin-stores.php">Thêm / Sửa cửa hàng →</a></small>
            </div>
        </div>
        <div class="admin-stat-card">
            <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
            <div class="stat-meta">
                <h3>Tài khoản khách hàng</h3>
                <div class="stat-num"><?= $customer_count ?></div>
                <small><a href="admin-users.php">Phân quyền & Hạng →</a></small>
            </div>
        </div>
        <div class="admin-stat-card">
            <div class="stat-icon"><i class="fa-solid fa-box"></i></div>
            <div class="stat-meta">
                <h3>Đơn đồ ăn</h3>
                <div class="stat-num"><?= count($orders) ?></div>
                <small>Chờ/XL: <?= $order_placed ?> | Đang giao: <?= $order_shipping ?> | Xong: <?= $order_completed ?></small>
            </div>
        </div>
        <div class="admin-stat-card">
            <div class="stat-icon"><i class="fa-solid fa-champagne-glasses"></i></div>
            <div class="stat-meta">
                <h3>Tổng tiền cọc đặt tiệc</h3>
                <div class="stat-num" style="color:#0284c7;"><?= number_format($catering_deposit_total, 0, ',', '.') ?>đ</div>
                <small><?= $catering_active_count ?>/<?= count($caterings) ?> đơn tiệc — <a href="admin-orders.php#catering-sec">Xem →</a></small>
            </div>
        </div>
        <div class="admin-stat-card">
            <div class="stat-icon"><i class="fa-solid fa-crown"></i></div>
            <div class="stat-meta">
                <h3>Doanh thu phí thành viên</h3>
                <div class="stat-num" style="color:#7c3aed;"><?= number_format($membership_fee_total, 0, ',', '.') ?>đ</div>
                <small><?= $membership_paid_count ?> lượt kích hoạt / nâng cấp</small>
            </div>
        </div>
        <div class="admin-stat-card">
            <div class="stat-icon"><i class="fa-solid fa-sack-dollar"></i></div>
            <div class="stat-meta">
                <h3>Doanh thu đơn hoàn thành</h3>
                <div class="stat-num" style="color:#ee4d2d;"><?= number_format($completed_revenue, 0, ',', '.') ?>đ</div>
                <small>Đơn hoàn thành: <?= $order_completed ?> | Chờ duyệt QR: <?= count($pending_qr) ?></small>
            </div>
        </div>
    </section>

    <div class="admin-two-col">
        <section class="admin-card">
            <div class="admin-card-header">
                <h3><i class="fa-solid fa-key"></i> Mã xác thực thanh toán đang chờ cấp (<?= count($pending_qr) ?>)</h3>
                <a href="admin-requests.php" class="btn-outline-sm">Xem tất cả</a>
            </div>
            <?php if (empty($recent_codes)): ?>
                <p style="color:#64748b;margin:0;">Hiện không có giao dịch nào đang chờ mã xác nhận 6 số.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Mã 6 số</th>
                                <th>Giao dịch</th>
                                <th>Khách hàng</th>
                                <th>Số tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_codes as $rc): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($rc['verify_code'])): ?>
                                            <span class="otp-code-pill"><?= htmlspecialchars($rc['verify_code']) ?></span>
                                            <button type="button" class="btn-copy-code" onclick="copyCode('<?= htmlspecialchars($rc['verify_code']) ?>', this)">Copy</button>
                                        <?php else: ?>
                                            <span style="color:#94a3b8;">Link duyệt</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($req_type_labels[$rc['request_type']] ?? $rc['request_type']) ?></strong><br>
                                        <small><?= htmlspecialchars(format_payment_method($rc['payment_method'] ?: 'QR')) ?></small>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($rc['customer_name']) ?><br>
                                        <small><?= htmlspecialchars($rc['customer_phone'] ?: '-') ?></small>
                                    </td>
                                    <td><strong style="color:#ee4d2d;"><?= number_format((int)$rc['amount'], 0, ',', '.') ?>đ</strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="admin-card">
            <div class="admin-card-header">
                <h3><i class="fa-solid fa-receipt"></i> Đơn hàng mới nhất</h3>
                <a href="admin-orders.php" class="btn-outline-sm">Quản lý đơn hàng</a>
            </div>
            <?php if (empty($recent_orders)): ?>
                <p style="color:#64748b;margin:0;">Chưa có đơn hàng nào trong hệ thống.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Mã đơn</th>
                                <th>Khách nhận</th>
                                <th>Tổng tiền</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_orders as $ro): ?>
                                <tr>
                                    <td><strong>#<?= htmlspecialchars($ro['order_code']) ?></strong></td>
                                    <td><?= htmlspecialchars($ro['customer_name']) ?><br><small><?= htmlspecialchars($ro['customer_phone']) ?></small></td>
                                    <td><strong><?= number_format((int)$ro['total_amount'], 0, ',', '.') ?>đ</strong></td>
                                    <td><span class="badge <?= get_order_badge_class($ro['order_status']) ?>"><?= htmlspecialchars($ro['order_status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<script>
function copyCode(code, btn) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(code);
    }
    var old = btn.innerText;
    btn.innerText = 'Đã chép';
    setTimeout(function() { btn.innerText = old; }, 1200);
}
</script>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
