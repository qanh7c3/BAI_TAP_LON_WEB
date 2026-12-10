<?php
require_once 'includes/auth.php';
require_once 'includes/orders.php';
require_once 'includes/validators.php';

$page_title = 'Theo dõi Đơn hàng & Đặt tiệc - Doof Food';
if (is_logged_in()) {
    refresh_session_user();
}

$service_labels = get_catering_service_labels();
$cancel_msg_ok = '';
$cancel_msg_err = '';
if (!empty($_GET['cancelled'])) {
    $cancel_msg_ok = 'Đã hủy đơn hàng #' . htmlspecialchars(trim((string)$_GET['cancelled'])) . ' thành công.';
}
if (!empty($_GET['cancel_err'])) {
    $cancel_msg_err = trim((string)$_GET['cancel_err']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['cancel_order_id'])) {
    $cancel_id = (int)$_POST['cancel_order_id'];
    $uid_actor = is_logged_in() ? (int)$_SESSION['user']['user_id'] : null;
    $guest_codes = $_SESSION['recent_order_codes'] ?? [];
    $cancel_err = '';
    if (cancel_order_by_customer($cancel_id, $uid_actor, $guest_codes, $cancel_err)) {
        $ord_cancelled = get_order_by_id($cancel_id);
        $ocode = $ord_cancelled ? $ord_cancelled['order_code'] : ('#' . $cancel_id);
        disconnect_db();
        header('Location: donhang.php?cancelled=' . urlencode($ocode));
        exit;
    } else {
        disconnect_db();
        header('Location: donhang.php?cancel_err=' . urlencode($cancel_err ?: 'Không thể hủy đơn hàng.'));
        exit;
    }
}

$search_code = trim((string)($_GET['order_code'] ?? ''));
$search_phone = trim((string)($_GET['order_phone'] ?? ''));
$searched_order = null;
$searched_catering = null;
$search_error = '';

if ($search_code !== '') {
    $cand_order = get_order_by_code($search_code);
    if ($cand_order) {
        if (can_access_lookup_record($cand_order, 'customer_phone', 'order_code', $search_phone, $_SESSION['recent_order_codes'] ?? [])) {
            $searched_order = $cand_order;
        } else {
            $search_error = ($search_phone === '')
                ? 'Vui lòng nhập kèm Số điện thoại đặt hàng để bảo mật thông tin đơn hàng.'
                : 'Không tìm thấy đơn đồ ăn hoặc đơn đặt tiệc khớp với mã đơn và số điện thoại đã nhập.';
        }
    } else {
        $cand_catering = get_catering_by_code($search_code);
        if ($cand_catering) {
            if (can_access_lookup_record($cand_catering, 'phone', 'catering_code', $search_phone, $_SESSION['recent_catering_codes'] ?? [])) {
                $searched_catering = $cand_catering;
            } else {
                $search_error = ($search_phone === '')
                    ? 'Vui lòng nhập kèm Số điện thoại đặt hàng để bảo mật thông tin đơn hàng.'
                    : 'Không tìm thấy đơn đồ ăn hoặc đơn đặt tiệc khớp với mã đơn và số điện thoại đã nhập.';
            }
        } else {
            $search_error = ($search_phone === '')
                ? 'Vui lòng nhập kèm Số điện thoại đặt hàng để bảo mật thông tin đơn hàng.'
                : 'Không tìm thấy đơn đồ ăn hoặc đơn đặt tiệc khớp với mã đơn và số điện thoại đã nhập.';
        }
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
    if (in_array($o['order_status'], ['Chờ quán xác nhận', 'Đang làm', 'Đã lấy đơn', 'Chờ xác nhận', 'Chờ xác nhận QR', 'Đã đặt', 'Đang chuẩn bị'], true)) {
        $placed_orders[] = $o;
    } elseif (in_array($o['order_status'], ['Đang giao', 'Sắp đến', 'Đã đến'], true)) {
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
            <?php if ($cancel_msg_ok): ?>
                <div class="alert alert-success" style="margin-top:10px;"><?= $cancel_msg_ok ?></div>
            <?php endif; ?>
            <?php if ($cancel_msg_err): ?>
                <div class="alert alert-error" style="margin-top:10px;"><?= htmlspecialchars($cancel_msg_err) ?></div>
            <?php endif; ?>
            <form method="get" action="donhang.php" style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px;">
                <input type="text" name="order_code" value="<?= htmlspecialchars($search_code) ?>" placeholder="Mã đơn (VD: DF123456 hoặc TC000001)" style="flex:1;min-width:200px;margin:0;" required>
                <input type="tel" name="order_phone" value="<?= htmlspecialchars($search_phone) ?>" placeholder="Số điện thoại đặt đơn (VD: 0987654321)" style="flex:1;min-width:200px;margin:0;">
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
                    <?= render_order_stepper($searched_order['order_status']) ?>
                    <?= render_order_eta_live($searched_order) ?>
                    <p><strong>Thanh toán:</strong> <?= htmlspecialchars(format_payment_method($searched_order['payment_method'])) ?> | <strong>Phí ship:</strong> <?= ((int)($searched_order['shipping_fee'] ?? 0) === 0) ? 'Miễn phí' : number_format((int)$searched_order['shipping_fee'], 0, ',', '.') . 'đ' ?> | <strong>Tổng:</strong> <?= number_format((int)$searched_order['total_amount'], 0, ',', '.') ?>đ</p>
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
                    <p><strong>Ngày phục vụ:</strong> <?= htmlspecialchars($searched_catering['serve_date']) ?> <?= htmlspecialchars($searched_catering['serve_time'] ?? '') ?> | <strong>Địa điểm:</strong> <?= htmlspecialchars($searched_catering['location']) ?></p>
                    <p><strong>Tổng dự kiến:</strong> <?= number_format((int)$searched_catering['estimated_total'], 0, ',', '.') ?>đ<?= (int)($searched_catering['discount_amount'] ?? 0) > 0 ? ' (đã giảm ' . number_format((int)$searched_catering['discount_amount'], 0, ',', '.') . 'đ hạng TV)' : '' ?> | <strong>Đã đặt cọc (30%):</strong> <span style="color:#16a34a;font-weight:700;"><?= number_format((int)$searched_catering['deposit_amount'], 0, ',', '.') ?>đ</span> (<?= htmlspecialchars(format_payment_method($searched_catering['payment_method'])) ?>)</p>
                    <?php $sc_items = get_catering_selected_items($searched_catering); if (!empty($sc_items)): ?>
                        <ul style="margin:6px 0 0 18px;font-size:13px;color:#475569;">
                            <?php foreach ($sc_items as $sci): ?>
                                <li><?= htmlspecialchars($sci['food_name']) ?> x <?= (int)$sci['quantity'] ?> (<?= number_format((int)$sci['price'] * (int)$sci['quantity'], 0, ',', '.') ?>đ)</li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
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
                <h3><i class="fa-solid fa-clipboard-check"></i> Chờ quán xác nhận / Đang chuẩn bị (<?= count($placed_orders) ?>)</h3>
                <?php if (empty($placed_orders)): ?>
                    <p style="color:#64748b;">Không có đơn hàng nào đang chờ xử lý.</p>
                <?php else: ?>
                    <?php foreach ($placed_orders as $po): ?>
                        <div class="order-card">
                            <div class="order-card-head">
                                <strong>#<?= htmlspecialchars($po['order_code']) ?></strong>
                                <span class="badge <?= get_order_badge_class($po['order_status']) ?>"><?= htmlspecialchars($po['order_status']) ?></span>
                            </div>
                            <p><strong>Khách nhận:</strong> <?= htmlspecialchars($po['customer_name']) ?> (<?= htmlspecialchars($po['customer_phone']) ?>)</p>
                            <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($po['customer_address']) ?></p>
                            <?= render_order_stepper($po['order_status']) ?>
                            <?= render_order_eta_live($po) ?>
                            <p><strong>Thanh toán:</strong> <?= htmlspecialchars(format_payment_method($po['payment_method'])) ?> | <strong>Phí ship:</strong> <?= ((int)($po['shipping_fee'] ?? 0) === 0) ? 'Miễn phí' : number_format((int)$po['shipping_fee'], 0, ',', '.') . 'đ' ?> | <strong>Tổng:</strong> <?= number_format((int)$po['total_amount'], 0, ',', '.') ?>đ</p>
                            <?php if (!empty($po['items'])): ?>
                                <ul style="margin:6px 0 0 18px;font-size:13px;color:#475569;">
                                    <?php foreach ($po['items'] as $it): ?>
                                        <li><?= htmlspecialchars($it['food_name']) ?> (<?= htmlspecialchars($it['food_option']) ?>) x <?= (int)$it['quantity'] ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:8px;flex-wrap:wrap;">
                                <small>Đặt lúc: <?= htmlspecialchars($po['created_at']) ?></small>
                                <?php if (in_array($po['order_status'], ['Chờ quán xác nhận', 'Chờ xác nhận', 'Đã đặt', 'Chờ xác nhận QR'], true)): ?>
                                    <form method="post" action="donhang.php" style="margin:0;">
                                        <input type="hidden" name="cancel_order_id" value="<?= (int)$po['order_id'] ?>">
                                        <button type="submit" class="btn-delete" style="padding:5px 12px;font-size:12px;cursor:pointer;" onclick="return confirm('Bạn chắc chắn muốn hủy đơn hàng #<?= htmlspecialchars($po['order_code'], ENT_QUOTES) ?>?');">Hủy đơn</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="order-column-box">
                <h3><i class="fa-solid fa-motorcycle"></i> Đang giao / Sắp đến / Đã đến (<?= count($shipping_orders) ?>)</h3>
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
                            <?= render_order_stepper($so['order_status']) ?>
                            <?= render_order_eta_live($so) ?>
                            <p><strong>Thanh toán:</strong> <?= htmlspecialchars(format_payment_method($so['payment_method'])) ?> | <strong>Phí ship:</strong> <?= ((int)($so['shipping_fee'] ?? 0) === 0) ? 'Miễn phí' : number_format((int)$so['shipping_fee'], 0, ',', '.') . 'đ' ?> | <strong>Tổng:</strong> <?= number_format((int)$so['total_amount'], 0, ',', '.') ?>đ</p>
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
                            <p><strong>Ngày phục vụ:</strong> <?= htmlspecialchars($cat['serve_date']) ?> <?= htmlspecialchars($cat['serve_time'] ?? '') ?></p>
                            <p><strong>Địa điểm:</strong> <?= htmlspecialchars($cat['location']) ?></p>
                            <p><strong>Tổng dự kiến:</strong> <?= number_format((int)$cat['estimated_total'], 0, ',', '.') ?>đ<?= (int)($cat['discount_amount'] ?? 0) > 0 ? ' (giảm ' . number_format((int)$cat['discount_amount'], 0, ',', '.') . 'đ hạng TV)' : '' ?> | <strong>Đã đặt cọc (30%):</strong> <span style="color:#16a34a;font-weight:700;"><?= number_format((int)$cat['deposit_amount'], 0, ',', '.') ?>đ</span> (<?= htmlspecialchars(format_payment_method($cat['payment_method'])) ?>)</p>
                            <?php $cat_items = get_catering_selected_items($cat); if (!empty($cat_items)): ?>
                                <ul style="margin:6px 0 0 18px;font-size:13px;color:#475569;">
                                    <?php foreach ($cat_items as $ci): ?>
                                        <li><?= htmlspecialchars($ci['food_name']) ?> x <?= (int)$ci['quantity'] ?> (<?= number_format((int)$ci['price'] * (int)$ci['quantity'], 0, ',', '.') ?>đ)</li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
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
                <h3><i class="fa-solid fa-clock-rotate-left"></i> Lịch sử đơn đồ ăn (Đã giao / Đã hủy)</h3>
                <?php foreach ($history_orders as $ho): ?>
                    <div class="order-card">
                        <div class="order-card-head">
                            <strong>#<?= htmlspecialchars($ho['order_code']) ?></strong>
                            <span class="badge <?= get_order_badge_class($ho['order_status']) ?>"><?= htmlspecialchars($ho['order_status']) ?></span>
                        </div>
                        <p><strong>Tổng:</strong> <?= number_format((int)$ho['total_amount'], 0, ',', '.') ?>đ | <strong>Phí ship:</strong> <?= ((int)($ho['shipping_fee'] ?? 0) === 0) ? 'Miễn phí' : number_format((int)$ho['shipping_fee'], 0, ',', '.') . 'đ' ?> | <strong>Thanh toán:</strong> <?= htmlspecialchars(format_payment_method($ho['payment_method'])) ?> | <strong>Địa chỉ:</strong> <?= htmlspecialchars($ho['customer_address']) ?></p>
                        <?php if (!empty($ho['items'])): ?>
                            <ul style="margin:6px 0 0 18px;font-size:13px;color:#475569;">
                                <?php foreach ($ho['items'] as $it): ?>
                                    <li><?= htmlspecialchars($it['food_name']) ?> (<?= htmlspecialchars($it['food_option']) ?>) x <?= (int)$it['quantity'] ?> - <?= number_format((int)$it['price'] * (int)$it['quantity'], 0, ',', '.') ?>đ</li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <p><small>Đặt lúc: <?= htmlspecialchars($ho['created_at']) ?></small></p>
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
