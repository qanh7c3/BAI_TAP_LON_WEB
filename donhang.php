<?php
require_once 'includes/auth.php';
require_once 'includes/orders.php';
require_once 'includes/validators.php';

$page_title = 'Theo dõi Đơn hàng & Đặt tiệc - Doof Food';
if (is_logged_in()) {
    refresh_session_user();
}

$service_labels = get_catering_service_labels();
$search_code = trim((string)($_GET['order_code'] ?? ''));
$searched_order = null;
$searched_catering = null;
$search_error = '';

if ($search_code !== '') {
    $searched_order = get_order_by_code($search_code);
    if (!$searched_order) {
        $searched_catering = get_catering_by_code($search_code);
    }
    if (!$searched_order && !$searched_catering) {
        $search_error = 'Không tìm thấy đơn đồ ăn hoặc đơn đặt tiệc với mã: ' . $search_code;
    }
}

$orders = [];
$caterings = [];
if (is_logged_in()) {
    $uid = (int)$_SESSION['user']['user_id'];
    $orders = get_orders_by_user($uid);
    $caterings = get_caterings_by_user($uid);
} else {
    if (!empty($_SESSION['recent_order_codes'])) {
        $orders = get_orders_by_codes($_SESSION['recent_order_codes']);
    }
    if (!empty($_SESSION['recent_catering_codes'])) {
        $caterings = get_caterings_by_codes($_SESSION['recent_catering_codes']);
    }
}

$placed_orders = [];
$shipping_orders = [];
$history_orders = [];

foreach ($orders as $o) {
    $o['items'] = get_order_items((int)$o['order_id']);
    if (in_array($o['order_status'], ['Chờ xác nhận QR', 'Đã đặt', 'Đang chuẩn bị'], true)) {
        $placed_orders[] = $o;
    } elseif ($o['order_status'] === 'Đang giao') {
        $shipping_orders[] = $o;
    } else {
        $history_orders[] = $o;
    }
}
if ($searched_order) {
    $searched_order['items'] = get_order_items((int)$searched_order['order_id']);
}
disconnect_db();

ob_start();
?>
<main>
    <div class="container" style="margin-top:20px;margin-bottom:40px;">
        <section class="store-banner">
            <h1><i class="fa-solid fa-receipt"></i> THEO DÕI ĐƠN HÀNG & ĐẶT TIỆC</h1>
            <p>Theo dõi đơn đồ ăn đã đặt, đơn đang giao và tiến trình đơn đặt tiệc đã đặt cọc.</p>
        </section>

        <section class="booking-section" style="margin-bottom:24px;">
            <h3>Tra cứu nhanh bằng mã đơn đồ ăn (DF...) hoặc mã đặt tiệc (TC...)</h3>
            <form method="get" action="donhang.php" style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px;">
                <input type="text" name="order_code" value="<?= htmlspecialchars($search_code) ?>" placeholder="VD: DF123456 hoặc TC000001" style="flex:1;min-width:220px;margin:0;">
                <button type="submit" style="width:auto;margin:0;">Tra cứu</button>
            </form>
            <?php if ($search_error): ?>
                <div class="alert alert-error" style="margin-top:12px;"><?= htmlspecialchars($search_error) ?></div>
            <?php endif; ?>

            <?php if ($searched_order): ?>
                <div class="order-card" style="margin-top:14px;">
                    <div class="order-card-head">
                        <strong>Đơn đồ ăn: #<?= htmlspecialchars($searched_order['order_code']) ?></strong>
                        <span class="badge <?= get_order_badge_class($searched_order['order_status']) ?>"><?= htmlspecialchars($searched_order['order_status']) ?></span>
                    </div>
                    <p><strong>Người nhận:</strong> <?= htmlspecialchars($searched_order['customer_name']) ?> - <?= htmlspecialchars($searched_order['customer_phone']) ?></p>
                    <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($searched_order['customer_address']) ?></p>
                    <p><strong>Thanh toán:</strong> <?= htmlspecialchars($searched_order['payment_method']) ?> | <strong>Tổng:</strong> <?= number_format((int)$searched_order['total_amount'], 0, ',', '.') ?>đ</p>
                    <?php if (!empty($searched_order['items'])): ?>
                        <ul style="margin:6px 0 0 18px;font-size:14px;">
                            <?php foreach ($searched_order['items'] as $it): ?>
                                <li><?= htmlspecialchars($it['food_name']) ?> (<?= htmlspecialchars($it['food_option']) ?>) x <?= (int)$it['quantity'] ?> - <?= number_format((int)$it['price'] * (int)$it['quantity'], 0, ',', '.') ?>đ</li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($searched_catering): ?>
                <div class="order-card" style="margin-top:14px;">
                    <div class="order-card-head">
                        <strong>Đơn đặt tiệc: #<?= htmlspecialchars($searched_catering['catering_code']) ?></strong>
                        <span class="badge <?= get_catering_badge_class($searched_catering['catering_status']) ?>"><?= htmlspecialchars($searched_catering['catering_status']) ?></span>
                    </div>
                    <p><strong>Khách đặt:</strong> <?= htmlspecialchars($searched_catering['fullname']) ?> - <?= htmlspecialchars($searched_catering['phone']) ?></p>
                    <p><strong>Dịch vụ:</strong> <?= htmlspecialchars($service_labels[$searched_catering['service_type']] ?? $searched_catering['service_type']) ?> (<?= (int)$searched_catering['meal_quantity'] ?> suất)</p>
                    <p><strong>Ngày phục vụ:</strong> <?= htmlspecialchars($searched_catering['serve_date']) ?> | <strong>Địa điểm:</strong> <?= htmlspecialchars($searched_catering['location']) ?></p>
                    <p><strong>Tổng dự kiến:</strong> <?= number_format((int)$searched_catering['estimated_total'], 0, ',', '.') ?>đ | <strong>Đã đặt cọc (30%):</strong> <span style="color:#16a34a;font-weight:700;"><?= number_format((int)$searched_catering['deposit_amount'], 0, ',', '.') ?>đ</span> (<?= htmlspecialchars($searched_catering['payment_method']) ?>)</p>
                </div>
            <?php endif; ?>
        </section>

        <?php if (!is_logged_in() && empty($orders) && empty($caterings)): ?>
            <div class="payment-alert-box">
                Bạn chưa đăng nhập. Hãy <a href="login.php"><strong>đăng nhập</strong></a> để xem toàn bộ đơn đồ ăn & đơn đặt tiệc của tài khoản, hoặc đặt đơn mới ngay trên trình duyệt để theo dõi trực tiếp.
            </div>
        <?php endif; ?>

        <div class="orders-split-grid">
            <div class="order-column-box">
                <h3><i class="fa-solid fa-clipboard-check"></i> Đơn hàng đã đặt (<?= count($placed_orders) ?>)</h3>
                <?php if (empty($placed_orders)): ?>
                    <p style="color:#64748b;">Không có đơn hàng nào ở trạng thái đã đặt.</p>
                <?php else: ?>
                    <?php foreach ($placed_orders as $po): ?>
                        <div class="order-card">
                            <div class="order-card-head">
                                <strong>#<?= htmlspecialchars($po['order_code']) ?></strong>
                                <span class="badge <?= get_order_badge_class($po['order_status']) ?>"><?= htmlspecialchars($po['order_status']) ?></span>
                            </div>
                            <p><strong>Khách nhận:</strong> <?= htmlspecialchars($po['customer_name']) ?> (<?= htmlspecialchars($po['customer_phone']) ?>)</p>
                            <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($po['customer_address']) ?></p>
                            <p><strong>Thanh toán:</strong> <?= htmlspecialchars($po['payment_method']) ?> | <strong>Tổng:</strong> <?= number_format((int)$po['total_amount'], 0, ',', '.') ?>đ</p>
                            <?php if (!empty($po['items'])): ?>
                                <ul style="margin:6px 0 0 18px;font-size:13px;color:#475569;">
                                    <?php foreach ($po['items'] as $it): ?>
                                        <li><?= htmlspecialchars($it['food_name']) ?> (<?= htmlspecialchars($it['food_option']) ?>) x <?= (int)$it['quantity'] ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <p><small>Đặt lúc: <?= htmlspecialchars($po['created_at']) ?></small></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="order-column-box">
                <h3><i class="fa-solid fa-motorcycle"></i> Đơn hàng đang giao (<?= count($shipping_orders) ?>)</h3>
                <?php if (empty($shipping_orders)): ?>
                    <p style="color:#64748b;">Hiện không có đơn hàng nào đang giao.</p>
                <?php else: ?>
                    <?php foreach ($shipping_orders as $so): ?>
                        <div class="order-card">
                            <div class="order-card-head">
                                <strong>#<?= htmlspecialchars($so['order_code']) ?></strong>
                                <span class="badge <?= get_order_badge_class($so['order_status']) ?>"><?= htmlspecialchars($so['order_status']) ?></span>
                            </div>
                            <p><strong>Khách nhận:</strong> <?= htmlspecialchars($so['customer_name']) ?> (<?= htmlspecialchars($so['customer_phone']) ?>)</p>
                            <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($so['customer_address']) ?></p>
                            <p><strong>Thanh toán:</strong> <?= htmlspecialchars($so['payment_method']) ?> | <strong>Tổng:</strong> <?= number_format((int)$so['total_amount'], 0, ',', '.') ?>đ</p>
                            <?php if (!empty($so['items'])): ?>
                                <ul style="margin:6px 0 0 18px;font-size:13px;color:#475569;">
                                    <?php foreach ($so['items'] as $it): ?>
                                        <li><?= htmlspecialchars($it['food_name']) ?> (<?= htmlspecialchars($it['food_option']) ?>) x <?= (int)$it['quantity'] ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <p><small>Đặt lúc: <?= htmlspecialchars($so['created_at']) ?></small></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="order-column-box" style="margin-top:22px;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <h3 style="margin:0;border:none;padding:0;"><i class="fa-solid fa-champagne-glasses"></i> Theo dõi Đơn đặt tiệc & Suất ăn văn phòng (<?= count($caterings) ?>)</h3>
                <a href="dattiec.php" class="continue-shopping"><i class="fa-solid fa-plus"></i> Đặt tiệc mới</a>
            </div>
            <hr style="margin:12px 0;">
            <?php if (empty($caterings)): ?>
                <p style="color:#64748b;">Chưa có đơn đặt tiệc nào được ghi nhận.</p>
            <?php else: ?>
                <div class="orders-split-grid" style="margin-top:10px;">
                    <?php foreach ($caterings as $cat): ?>
                        <div class="order-card">
                            <div class="order-card-head">
                                <strong>#<?= htmlspecialchars($cat['catering_code'] ?: ('TC' . str_pad((string)$cat['catering_id'], 6, '0', STR_PAD_LEFT))) ?></strong>
                                <span class="badge <?= get_catering_badge_class($cat['catering_status']) ?>"><?= htmlspecialchars($cat['catering_status']) ?></span>
                            </div>
                            <p><strong>Khách đặt:</strong> <?= htmlspecialchars($cat['fullname']) ?> (<?= htmlspecialchars($cat['phone']) ?>)</p>
                            <p><strong>Dịch vụ:</strong> <?= htmlspecialchars($service_labels[$cat['service_type']] ?? $cat['service_type']) ?> — <strong><?= (int)$cat['meal_quantity'] ?> suất</strong></p>
                            <p><strong>Ngày phục vụ:</strong> <?= htmlspecialchars($cat['serve_date']) ?></p>
                            <p><strong>Địa điểm:</strong> <?= htmlspecialchars($cat['location']) ?></p>
                            <p><strong>Tổng dự kiến:</strong> <?= number_format((int)$cat['estimated_total'], 0, ',', '.') ?>đ | <strong>Đã đặt cọc (30%):</strong> <span style="color:#16a34a;font-weight:700;"><?= number_format((int)$cat['deposit_amount'], 0, ',', '.') ?>đ</span> (<?= htmlspecialchars($cat['payment_method']) ?>)</p>
                            <?php if (!empty($cat['note'])): ?>
                                <p><small>Ghi chú: <?= htmlspecialchars($cat['note']) ?></small></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($history_orders)): ?>
            <div class="order-column-box" style="margin-top:20px;">
                <h3><i class="fa-solid fa-clock-rotate-left"></i> Lịch sử đơn đồ ăn (Hoàn thành / Đã hủy)</h3>
                <?php foreach ($history_orders as $ho): ?>
                    <div class="order-card">
                        <div class="order-card-head">
                            <strong>#<?= htmlspecialchars($ho['order_code']) ?></strong>
                            <span class="badge <?= get_order_badge_class($ho['order_status']) ?>"><?= htmlspecialchars($ho['order_status']) ?></span>
                        </div>
                        <p><strong>Tổng:</strong> <?= number_format((int)$ho['total_amount'], 0, ',', '.') ?>đ | <strong>Thanh toán:</strong> <?= htmlspecialchars($ho['payment_method']) ?> | <strong>Địa chỉ:</strong> <?= htmlspecialchars($ho['customer_address']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
