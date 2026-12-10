<?php
require_once 'includes/auth.php';
require_once 'includes/orders.php';
require_once 'includes/validators.php';

$page_title = 'Giỏ hàng - Doof Food';
if (is_logged_in()) {
    refresh_session_user();
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (!isset($_SESSION['recent_order_codes'])) {
    $_SESSION['recent_order_codes'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['remove_key'])) {
    $rk = $_POST['remove_key'];
    unset($_SESSION['cart'][$rk]);
    header('Location: giohang.php');
    exit;
}

$cart_err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['update_cart'])) {
    $qty_errors = [];
    if (!empty($_POST['qty']) && is_array($_POST['qty'])) {
        foreach ($_POST['qty'] as $k => $v) {
            if (is_numeric($v) && (int)$v === 0) {
                unset($_SESSION['cart'][$k]);
                continue;
            }
            $q_check = validate_food_quantity($v, 1, 99);
            if (!$q_check['valid']) {
                $qty_errors[] = $q_check['error'];
            } elseif (isset($_SESSION['cart'][$k])) {
                $_SESSION['cart'][$k]['quantity'] = $q_check['value'];
            }
        }
    }
    if (empty($qty_errors)) {
        header('Location: giohang.php');
        exit;
    }
    $cart_err = implode(' ', array_unique($qty_errors));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_voucher'])) {
    $_SESSION['voucher'] = strtoupper(trim((string)($_POST['voucher_code'] ?? '')));
}

$sync_notices = [];
$totals = calculate_cart_totals($sync_notices);
$subtotal = $totals['subtotal'];
$member_discount = $totals['member_discount'];
$voucher_code = $totals['voucher_code'];
$voucher_discount = $totals['voucher_discount'];
$voucher_msg = $totals['voucher_msg'];
$discount_note = $totals['discount_note'] ?? '';
$total_discount = $totals['total_discount'];
$shipping_fee = $totals['shipping_fee'] ?? 0;
$free_ship_threshold = $totals['free_ship_threshold'] ?? 150000;
$total = $totals['total'];

$errors = [];
$open_popup = false;
$order_success = '';
$order_payment_type = '';
if (!empty($_GET['ordered'])) {
    $ordered_code = trim((string)$_GET['ordered']);
    $ord_check = get_order_by_code($ordered_code);
    if ($ord_check && (is_admin() || (is_logged_in() && (int)$ord_check['user_id'] === (int)$_SESSION['user']['user_id']) || in_array($ordered_code, $_SESSION['recent_order_codes'], true))) {
        $order_success = $ordered_code;
        $order_payment_type = $ord_check['payment_method'];
    }
}
$data = [
    'hoten' => isset($_SESSION['user']) ? $_SESSION['user']['fullname'] : '',
    'sdt' => isset($_SESSION['user']) ? $_SESSION['user']['phone'] : '',
    'email' => isset($_SESSION['user']) ? ($_SESSION['user']['email'] ?? '') : '',
    'diachi' => '',
    'ghichu' => '',
    'thanhtoan' => 'COD',
    'verify_code' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['place_order'])) {
    $n_check = validate_fullname($_POST['hoten'] ?? '');
    $p_check = validate_vn_phone($_POST['sdt'] ?? '');
    $e_check = validate_gmail($_POST['order_email'] ?? '', false);

    $data['hoten'] = $n_check['value'];
    $data['sdt'] = $p_check['value'];
    $data['email'] = $e_check['value'];
    $data['diachi'] = normalize_whitespace($_POST['diachi'] ?? '');
    $data['ghichu'] = normalize_whitespace($_POST['ghichu'] ?? '');
    $data['thanhtoan'] = normalize_payment_method($_POST['thanhtoan'] ?? 'COD');
    $verify_code = trim((string)($_POST['payment_verify_code'] ?? ''));
    $data['verify_code'] = $verify_code;

    if (!$n_check['valid']) {
        $errors['hoten'] = $n_check['error'];
    }
    if (!$p_check['valid']) {
        $errors['sdt'] = $p_check['error'];
    }
    if (!$e_check['valid']) {
        $errors['email'] = $e_check['error'];
    }
    if (strlen($data['diachi']) < 5) {
        $errors['diachi'] = 'Vui lòng nhập địa chỉ giao hàng chi tiết (tối thiểu 5 ký tự).';
    }
    if (empty($_SESSION['cart'])) {
        $errors['cart'] = 'Giỏ hàng đang trống hoặc các món vừa hết hàng.';
    }

    if (empty($errors)) {
        $uid = isset($_SESSION['user']) ? (int)$_SESSION['user']['user_id'] : null;
        $verified = null;

        if ($data['thanhtoan'] === 'QR') {
            $pref_id = (int)($_SESSION['pending_payment_req']['order'] ?? 0);
            $verify_err = '';
            $verified = validate_payment_code_only(
                'order',
                $verify_code,
                $total,
                '',
                $pref_id,
                $uid,
                $verify_err
            );
            if (!$verified) {
                $errors['verify_code'] = $verify_err;
                $open_popup = true;
            }
        }

        if (empty($errors)) {
            $new_order_id = null;
            $code = create_order(
                $uid,
                $data['hoten'],
                $data['sdt'],
                $data['diachi'],
                $data['ghichu'],
                $data['thanhtoan'],
                $voucher_code,
                $total_discount,
                $total,
                $_SESSION['cart'],
                'Chờ xác nhận',
                $new_order_id,
                $shipping_fee
            );

            if ($code) {
                if ($verified) {
                    $consume_err = '';
                    consume_payment_code_by_id((int)$verified['request_id'], $new_order_id, null, $uid, $code, $consume_err);
                }
                $_SESSION['recent_order_codes'][] = $code;
                $_SESSION['cart'] = [];
                unset($_SESSION['voucher'], $_SESSION['pending_payment_req']['order']);
                disconnect_db();
                header('Location: giohang.php?ordered=' . urlencode($code));
                exit;
            } else {
                $errors['cart'] = 'Đặt hàng thất bại (một số món có thể vừa hết hàng), vui lòng kiểm tra lại giỏ hàng.';
                $open_popup = true;
            }
        }
    } else {
        $open_popup = true;
    }
}

$tracked_orders = [];
if (is_logged_in()) {
    $tracked_orders = get_orders_by_user((int)$_SESSION['user']['user_id']);
} else {
    $tracked_orders = get_orders_by_codes($_SESSION['recent_order_codes']);
}
$placed_orders = [];
$shipping_orders = [];
foreach ($tracked_orders as $ord) {
    if (in_array($ord['order_status'], ['Chờ xác nhận', 'Chờ xác nhận QR', 'Đã đặt', 'Đang chuẩn bị'], true)) {
        $placed_orders[] = $ord;
    } elseif ($ord['order_status'] === 'Đang giao') {
        $shipping_orders[] = $ord;
    }
}
disconnect_db();

ob_start();
?>
<main>
    <section class="cart-banner">
        <h1>GIỎ HÀNG CỦA BẠN</h1>
        <p>Kiểm tra các món ăn bạn đã lựa chọn trước khi thanh toán.</p>
    </section>

    <div class="container">
        <?php if (!empty($sync_notices)): ?>
            <div class="alert alert-error" style="background:#fff7ed;border-color:#fdba74;color:#9a3412;">
                <strong><i class="fa-solid fa-triangle-exclamation"></i> Cập nhật giỏ hàng từ thực đơn:</strong>
                <ul style="margin:6px 0 0 18px;">
                    <?php foreach ($sync_notices as $sn): ?>
                        <li><?= htmlspecialchars($sn) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error"><?= implode('<br>', array_map('htmlspecialchars', array_values($errors))) ?></div>
        <?php endif; ?>
        <?php if ($cart_err): ?>
            <div class="alert alert-error"><?= htmlspecialchars($cart_err) ?></div>
        <?php endif; ?>

        <?php if ($order_success): ?>
            <div class="alert alert-success">
                <h3 style="margin-bottom:6px;">Đặt hàng thành công! Mã đơn: <strong><?= htmlspecialchars($order_success) ?></strong></h3>
                <p>Phương thức: <strong><?= htmlspecialchars(format_payment_method($order_payment_type)) ?></strong> — Trạng thái đơn hàng: <strong>Chờ xác nhận</strong>.</p>
                <p style="margin-top:6px;"><a href="donhang.php"><strong>Theo dõi / Hủy đơn hàng ngay</strong></a> | <a href="thucdon.php">Tiếp tục đặt món</a></p>
            </div>
        <?php endif; ?>

        <section class="cart-section">
            <div class="cart-container">
                <div class="cart-products">
                    <h2>Sản phẩm đã chọn</h2>
                    <?php if (!empty($_SESSION['cart'])): ?>
                        <form method="post" action="giohang.php">
                            <table class="cart-table">
                                <thead>
                                    <tr>
                                        <th>Món ăn</th>
                                        <th>Đơn giá</th>
                                        <th>Số lượng</th>
                                        <th>Thành tiền</th>
                                        <th>Xóa</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($_SESSION['cart'] as $key => $item): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($item['food_name']) ?></strong><br>
                                                <small><?= htmlspecialchars($item['food_option']) ?></small>
                                            </td>
                                            <td><?= number_format((int)$item['price'], 0, ',', '.') ?>đ</td>
                                            <td>
                                                <input type="number" name="qty[<?= htmlspecialchars($key) ?>]" value="<?= (int)$item['quantity'] ?>" min="1" max="99" style="width:65px;">
                                            </td>
                                            <td><?= number_format((int)$item['price'] * (int)$item['quantity'], 0, ',', '.') ?>đ</td>
                                            <td>
                                                <button type="submit" name="remove_key" value="<?= htmlspecialchars($key) ?>" onclick="return confirm('Bạn có chắc muốn xóa không?');">Xóa</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <div style="margin-top:12px;">
                                <button type="submit" name="update_cart" value="1">Cập nhật số lượng</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="empty-cart">
                            <p>Giỏ hàng của bạn đang trống!</p>
                            <a href="thucdon.php" class="continue-shopping">Tiếp tục mua hàng</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="cart-summary">
                    <h2>Tổng đơn hàng</h2>
                    <form method="post" action="giohang.php" style="margin-bottom:12px;">
                        <label for="voucher_code">Mã khuyến mãi:</label>
                        <select id="voucher_code" name="voucher_code" style="width:100%; margin:4px 0; padding:8px;">
                            <option value="" <?= $voucher_code === '' ? 'selected' : '' ?>>-- Chọn mã khuyến mãi --</option>
                            <option value="DOOF10" <?= $voucher_code === 'DOOF10' ? 'selected' : '' ?>>DOOF10 - Giảm 10% (đơn từ 100.000đ)</option>
                            <option value="DOOF20" <?= $voucher_code === 'DOOF20' ? 'selected' : '' ?>>DOOF20 - Giảm 20.000đ (đơn từ 150.000đ)</option>
                            <option value="DOOF30" <?= $voucher_code === 'DOOF30' ? 'selected' : '' ?>>DOOF30 - Giảm 30% (đơn từ 250.000đ)</option>
                        </select>
                        <button type="submit" name="apply_voucher" value="1">Áp dụng mã</button>
                        <?php if ($voucher_msg): ?>
                            <p style="font-size:13px; color:#555;"><?= htmlspecialchars($voucher_msg) ?></p>
                        <?php endif; ?>
                    </form>

                    <div class="summary-row">
                        <span>Tổng tiền hàng:</span>
                        <span><?= number_format($subtotal, 0, ',', '.') ?>đ</span>
                    </div>
                    <div class="summary-row">
                        <span>Giảm giá thành viên:</span>
                        <span>-<?= number_format($member_discount, 0, ',', '.') ?>đ</span>
                    </div>
                    <div class="summary-row">
                        <span>Giảm giá voucher:</span>
                        <span>-<?= number_format($voucher_discount, 0, ',', '.') ?>đ</span>
                    </div>
                    <div class="summary-row">
                        <span>Phí giao hàng:</span>
                        <span><?= ($subtotal > 0 && $shipping_fee === 0) ? '<strong style="color:#16a34a;">Miễn phí</strong>' : number_format($shipping_fee, 0, ',', '.') . 'đ' ?></span>
                    </div>
                    <?php if ($subtotal > 0 && $shipping_fee > 0): ?>
                        <p style="font-size:12px;color:#64748b;margin:4px 0 8px;">Mua thêm <strong><?= number_format($free_ship_threshold - $subtotal, 0, ',', '.') ?>đ</strong> để được miễn phí vận chuyển (đơn từ 150.000đ).</p>
                    <?php endif; ?>
                    <?php if ($discount_note): ?>
                        <p style="font-size:12px;color:#0f766e;margin:4px 0 8px;"><?= htmlspecialchars($discount_note) ?></p>
                    <?php endif; ?>
                    <div class="summary-row total">
                        <strong>Tổng thanh toán:</strong>
                        <strong><?= number_format($total, 0, ',', '.') ?>đ</strong>
                    </div>

                    <?php if (!empty($_SESSION['cart'])): ?>
                        <button type="button" class="checkout-button" onclick="document.getElementById('popup-dathang').classList.add('active')">Xác nhận đặt hàng</button>
                    <?php endif; ?>
                    <a href="thucdon.php" class="continue-link">Tiếp tục chọn món</a>
                </div>
            </div>
        </section>

        <section style="margin-top:30px;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <h2>Theo dõi đơn hàng: Đã đặt & Đang giao</h2>
                <a href="donhang.php" class="continue-shopping">Xem tất cả đơn đồ ăn & đặt tiệc</a>
            </div>
            <div class="orders-split-grid">
                <div class="order-column-box">
                    <h3><i class="fa-solid fa-clipboard-check"></i> Đơn hàng đã đặt (<?= count($placed_orders) ?>)</h3>
                    <?php if (empty($placed_orders)): ?>
                        <p style="color:#64748b;">Chưa có đơn hàng nào ở trạng thái đã đặt.</p>
                    <?php else: ?>
                        <?php foreach ($placed_orders as $po): ?>
                            <div class="order-card">
                                <div class="order-card-head">
                                    <strong>#<?= htmlspecialchars($po['order_code']) ?></strong>
                                    <span class="badge <?= get_order_badge_class($po['order_status']) ?>"><?= htmlspecialchars($po['order_status']) ?></span>
                                </div>
                                <p><strong>Tổng tiền:</strong> <?= number_format((int)$po['total_amount'], 0, ',', '.') ?>đ (<?= htmlspecialchars(format_payment_method($po['payment_method'])) ?>)</p>
                                <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($po['customer_address']) ?></p>
                                <p><small style="color:#0284c7;font-weight:600;"><i class="fa-solid fa-clock"></i> <?= htmlspecialchars(format_order_eta_text($po)) ?></small></p>
                                <p><small>Thời gian: <?= htmlspecialchars($po['created_at']) ?></small></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="order-column-box">
                    <h3><i class="fa-solid fa-motorcycle"></i> Đơn hàng đang giao (<?= count($shipping_orders) ?>)</h3>
                    <?php if (empty($shipping_orders)): ?>
                        <p style="color:#64748b;">Hiện chưa có đơn hàng nào đang giao.</p>
                    <?php else: ?>
                        <?php foreach ($shipping_orders as $so): ?>
                            <div class="order-card">
                                <div class="order-card-head">
                                    <strong>#<?= htmlspecialchars($so['order_code']) ?></strong>
                                    <span class="badge <?= get_order_badge_class($so['order_status']) ?>"><?= htmlspecialchars($so['order_status']) ?></span>
                                </div>
                                <p><strong>Tổng tiền:</strong> <?= number_format((int)$so['total_amount'], 0, ',', '.') ?>đ (<?= htmlspecialchars(format_payment_method($so['payment_method'])) ?>)</p>
                                <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($so['customer_address']) ?></p>
                                <p><small style="color:#0284c7;font-weight:600;"><i class="fa-solid fa-clock"></i> <?= htmlspecialchars(format_order_eta_text($so)) ?></small></p>
                                <p><small>Thời gian: <?= htmlspecialchars($so['created_at']) ?></small></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </div>
</main>

<div class="popup-overlay <?= $open_popup ? 'active' : '' ?>" id="popup-dathang">
    <div class="popup-container">
        <div class="popup-header">
            <div>
                <h2>Thanh toán & Đặt đơn hàng</h2>
                <p>Tiền mặt (COD) đặt ngay — Chuyển khoản QR cần mã xác nhận 6 số từ Admin</p>
            </div>
            <button type="button" class="popup-close" onclick="document.getElementById('popup-dathang').classList.remove('active')">×</button>
        </div>

        <form method="post" action="giohang.php" class="popup-content">
            <div class="form-group">
                <label for="hoten">Họ và tên người nhận<span>*</span></label>
                <input type="text" id="hoten" name="hoten" value="<?= htmlspecialchars($data['hoten']) ?>" placeholder="Nhập họ tên">
                <?php if (!empty($errors['hoten'])): ?><span style="color:red"><?= htmlspecialchars($errors['hoten']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="sdt">Số điện thoại liên hệ<span>*</span></label>
                <input type="tel" id="sdt" name="sdt" value="<?= htmlspecialchars($data['sdt']) ?>" placeholder="VD: 0987654321">
                <?php if (!empty($errors['sdt'])): ?><span style="color:red"><?= htmlspecialchars($errors['sdt']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="order_email">Gmail liên hệ (tùy chọn)</label>
                <input type="email" id="order_email" name="order_email" value="<?= htmlspecialchars($data['email']) ?>" placeholder="tenban@gmail.com" style="width:100%;">
                <?php if (!empty($errors['email'])): ?><span style="color:red"><?= htmlspecialchars($errors['email']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="diachi">Địa chỉ giao hàng chi tiết<span>*</span></label>
                <input type="text" id="diachi" name="diachi" value="<?= htmlspecialchars($data['diachi']) ?>" placeholder="VD: 48 Lạch Tray, Ngô Quyền, Hải Phòng" oninput="updateOrderEtaPreview()">
                <?php if (!empty($errors['diachi'])): ?><span style="color:red"><?= htmlspecialchars($errors['diachi']) ?></span><?php endif; ?>
                <?php
                    $cart_total_qty = 0;
                    foreach ($_SESSION['cart'] as $ci) { $cart_total_qty += max(1, (int)$ci['quantity']); }
                    $init_eta = estimate_order_times($data['diachi'], $cart_total_qty);
                ?>
                <div id="cart-eta-preview" data-qty="<?= (int)$cart_total_qty ?>" style="margin-top:6px;padding:8px 10px;border-radius:8px;background:#f0f9ff;border:1px solid #bae6fd;color:#0369a1;font-size:13px;font-weight:600;">
                    <i class="fa-solid fa-clock"></i> Chuẩn bị: <?= (int)$init_eta['prep_minutes'] ?> phút • Giao hàng: <?= (int)$init_eta['delivery_minutes'] ?> phút • Dự kiến <strong><?= (int)$init_eta['total_minutes'] ?> phút</strong> đến
                </div>
            </div>

            <div class="form-group">
                <label for="ghichu">Ghi chú cho tài xế (tùy chọn)</label>
                <input type="text" id="ghichu" name="ghichu" value="<?= htmlspecialchars($data['ghichu']) ?>" placeholder="Nhập ghi chú nếu có">
            </div>

            <div class="form-group">
                <label for="thanhtoan">Phương thức thanh toán<span>*</span></label>
                <select id="thanhtoan" name="thanhtoan" style="width:100%;" onchange="toggleCartQR()">
                    <option value="COD" <?= $data['thanhtoan'] === 'COD' ? 'selected' : '' ?>>Tiền mặt khi nhận hàng (COD)</option>
                    <option value="QR" <?= $data['thanhtoan'] === 'QR' ? 'selected' : '' ?>>Chuyển khoản QR</option>
                </select>
                <div id="qr-order-box" class="payment-qr-box" style="display:<?= $data['thanhtoan'] === 'QR' ? 'block' : 'none' ?>;">
                    <p style="margin:0;font-weight:600;">Quét mã QR chuyển đúng số tiền: <strong style="color:#ee4d2d;"><?= number_format($total, 0, ',', '.') ?>đ</strong></p>
                    <img src="anh html/images/qr-thanhtoan.jpg" alt="Mã QR thanh toán">
                </div>
            </div>

            <div class="order-summary">
                <div class="summary-heading"><strong>Tóm tắt đơn hàng</strong></div>
                <div class="summary-item">
                    <?php foreach ($_SESSION['cart'] as $item): ?>
                        <p><?= htmlspecialchars($item['food_name']) ?> (<?= htmlspecialchars($item['food_option']) ?>) x <?= (int)$item['quantity'] ?></p>
                    <?php endforeach; ?>
                </div>
                <div class="summary-total">
                    <span>Phí giao hàng: <?= $shipping_fee === 0 ? 'Miễn phí' : number_format($shipping_fee, 0, ',', '.') . 'đ' ?></span>
                </div>
                <div class="summary-total">
                    <strong>Tổng thanh toán:</strong>
                    <strong><?= number_format($total, 0, ',', '.') ?>đ</strong>
                </div>
            </div>

            <div class="payment-verify-card" id="order-otp-card" style="display:<?= $data['thanhtoan'] === 'QR' ? 'block' : 'none' ?>;">
                <h4><i class="fa-solid fa-key"></i> Mã xác thực thanh toán chuyển khoản QR</h4>
                <div class="code-request-row">
                    <button type="button" class="btn-send-code" onclick="requestOrderCode(this)">
                        <i class="fa-solid fa-paper-plane"></i> Gửi mã xác nhận thanh toán tới Admin
                    </button>
                </div>
                <div id="cart-code-status" class="code-status-msg"></div>

                <div class="otp-input-wrap">
                    <label for="cart_verify_code">Nhập mã xác nhận 6 số từ Admin:</label>
                    <input type="text" id="cart_verify_code" name="payment_verify_code" class="otp-input" maxlength="6" pattern="\d{6}" value="<?= htmlspecialchars($data['verify_code']) ?>" placeholder="••••••" <?= $data['thanhtoan'] === 'QR' ? 'required' : '' ?>>
                </div>
                <?php if (!empty($errors['verify_code'])): ?>
                    <span style="color:#dc2626;font-size:13px;font-weight:600;display:block;margin-top:6px;"><?= htmlspecialchars($errors['verify_code']) ?></span>
                <?php endif; ?>
            </div>

            <?php if (!empty($errors['cart'])): ?>
                <p style="color:red"><?= htmlspecialchars($errors['cart']) ?></p>
            <?php endif; ?>

            <div class="popup-actions">
                <button type="button" class="btn-back" onclick="document.getElementById('popup-dathang').classList.remove('active')">Quay lại</button>
                <button type="submit" name="place_order" value="1" class="btn-confirm">Xác nhận đặt hàng</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleCartQR() {
    var val = document.getElementById('thanhtoan').value;
    var isQr = (val === 'QR');
    document.getElementById('qr-order-box').style.display = isQr ? 'block' : 'none';
    var otpCard = document.getElementById('order-otp-card');
    if (otpCard) otpCard.style.display = isQr ? 'block' : 'none';
    var otpInput = document.getElementById('cart_verify_code');
    if (otpInput) otpInput.required = isQr;
}
toggleCartQR();

function updateOrderEtaPreview() {
    var el = document.getElementById('cart-eta-preview');
    var addrEl = document.getElementById('diachi');
    if (!el || !addrEl) return;
    var qty = parseInt(el.getAttribute('data-qty') || '1', 10);
    if (isNaN(qty) || qty < 1) qty = 1;
    var prep = Math.min(30, 10 + Math.max(0, qty - 1) * 2);
    var addr = (addrEl.value || '').toLowerCase();
    var centerKws = ['ngô quyền','ngo quyen','hồng bàng','hong bang','lê chân','le chan','lạch tray','lach tray','minh khai','cầu đất','cau dat','trần phú','tran phu','tô hiệu','to hieu','hoàng văn thụ','hoang van thu','điện biên phủ','dien bien phu','trần nguyên hãn','tran nguyen han','gia viên','gia vien','hàng kênh','hang kenh','lam sơn','lam son','trần bình trọng','tran binh trong'];
    var outerKws = ['hải an','hai an','kiến an','kien an','dương kinh','duong kinh','đồ sơn','do son','lê hồng phong','le hong phong','ngô gia tự','ngo gia tu','văn cao','van cao','đình vũ','dinh vu','phủ thượng đoạn','phu thuong doan'];
    var subKws = ['thủy nguyên','thuy nguyen','an dương','an duong','an lão','an lao','kiến thụy','kien thuy','tiên lãng','tien lang','vĩnh bảo','vinh bao','cát hải','cat hai','cát bà','cat ba'];
    var deliv = 20;
    if (subKws.some(function(k){ return addr.indexOf(k) !== -1; })) {
        deliv = 40;
    } else if (outerKws.some(function(k){ return addr.indexOf(k) !== -1; })) {
        deliv = 25;
    } else if (centerKws.some(function(k){ return addr.indexOf(k) !== -1; })) {
        deliv = 15;
    }
    var total = prep + deliv;
    el.innerHTML = '<i class="fa-solid fa-clock"></i> Chuẩn bị: ' + prep + ' phút • Giao hàng: ' + deliv + ' phút • Dự kiến <strong>' + total + ' phút</strong> đến';
}
updateOrderEtaPreview();

function startSendCodeCooldown(btn, seconds, defaultHtml) {
    if (!btn) return;
    if (btn._cdTimer) clearInterval(btn._cdTimer);
    var left = parseInt(seconds || 10, 10);
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-clock"></i> Đã gửi! Chờ gửi lại (' + left + 's)';
    btn._cdTimer = setInterval(function() {
        left--;
        if (left <= 0) {
            clearInterval(btn._cdTimer);
            btn._cdTimer = null;
            btn.disabled = false;
            btn.innerHTML = defaultHtml;
        } else {
            btn.innerHTML = '<i class="fa-solid fa-clock"></i> Đã gửi! Chờ gửi lại (' + left + 's)';
        }
    }, 1000);
}

function requestOrderCode(btn) {
    var defaultHtml = '<i class="fa-solid fa-paper-plane"></i> Gửi mã xác nhận thanh toán tới Admin';
    var st = document.getElementById('cart-code-status');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang gửi mã...';

    var fd = new FormData();
    fd.append('request_type', 'order');
    fd.append('payment_method', document.getElementById('thanhtoan').value);
    fd.append('customer_name', document.getElementById('hoten').value || 'Khách đặt hàng');
    fd.append('customer_phone', document.getElementById('sdt').value || '');
    fd.append('customer_email', document.getElementById('order_email').value || '');

    fetch('api-payment-code.php', { method: 'POST', body: fd })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (st) st.innerText = '';
            if (res.ok) {
                if (window.showAppAlert) showAppAlert('success', 'Đã gửi mã xác nhận', res.message);
                startSendCodeCooldown(btn, res.cooldown || 10, defaultHtml);
            } else if (res.cooldown_remaining) {
                if (window.showAppAlert) showAppAlert('warning', 'Vui lòng chờ gửi lại', res.error);
                startSendCodeCooldown(btn, res.cooldown_remaining, defaultHtml);
            } else {
                btn.disabled = false;
                btn.innerHTML = defaultHtml;
                if (window.showAppAlert) showAppAlert('error', 'Không thể gửi mã xác nhận', res.error || 'Không thể gửi mã xác nhận.');
            }
        })
        .catch(function() {
            btn.disabled = false;
            btn.innerHTML = defaultHtml;
            if (window.showAppAlert) showAppAlert('error', 'Lỗi kết nối', 'Lỗi kết nối khi gửi mã.');
        });
}
</script>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
