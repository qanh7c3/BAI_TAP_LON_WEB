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

$voucher_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_voucher'])) {
    $_SESSION['voucher'] = strtoupper(trim((string)($_POST['voucher_code'] ?? '')));
}

$voucher_code = $_SESSION['voucher'] ?? '';
$subtotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $subtotal += (int)$item['price'] * (int)$item['quantity'];
}

$member_discount = 0;
if (isset($_SESSION['user'])) {
    $rank = $_SESSION['user']['member_rank'] ?? 'Không hạng';
    if ($rank === 'Bạc') {
        $member_discount = (int)($subtotal * 0.05);
    } elseif ($rank === 'Vàng') {
        $member_discount = (int)($subtotal * 0.10);
    } elseif ($rank === 'Kim Cương') {
        $member_discount = (int)($subtotal * 0.15);
    }
}

$voucher_discount = 0;
if ($voucher_code !== '' && $subtotal > 0) {
    if ($voucher_code === 'DOOF10' && $subtotal >= 100000) {
        $voucher_discount = (int)($subtotal * 0.10);
        $voucher_msg = 'Áp dụng mã DOOF10 giảm 10% thành công!';
    } elseif ($voucher_code === 'DOOF20' && $subtotal >= 150000) {
        $voucher_discount = 20000;
        $voucher_msg = 'Áp dụng mã DOOF20 giảm 20.000đ thành công!';
    } elseif ($voucher_code === 'DOOF30' && $subtotal >= 250000) {
        $voucher_discount = (int)($subtotal * 0.30);
        $voucher_msg = 'Áp dụng mã DOOF30 giảm 30% thành công!';
    } else {
        $voucher_msg = 'Mã không hợp lệ hoặc đơn hàng chưa đủ điều kiện.';
    }
}

$total_discount = $member_discount + $voucher_discount;
$total = max(0, $subtotal - $total_discount);

$errors = [];
$open_popup = false;
$order_success = '';
$order_payment_type = '';
$data = [
    'hoten' => isset($_SESSION['user']) ? $_SESSION['user']['fullname'] : '',
    'sdt' => isset($_SESSION['user']) ? $_SESSION['user']['phone'] : '',
    'email' => isset($_SESSION['user']) ? ($_SESSION['user']['email'] ?? '') : '',
    'diachi' => '',
    'ghichu' => '',
    'thanhtoan' => 'COD'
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
    $data['thanhtoan'] = ($_POST['thanhtoan'] ?? 'COD') === 'QR' ? 'QR' : 'COD';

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
        $errors['cart'] = 'Giỏ hàng đang trống.';
    }

    if (empty($errors)) {
        $uid = isset($_SESSION['user']) ? (int)$_SESSION['user']['user_id'] : null;
        $initial_status = ($data['thanhtoan'] === 'QR') ? 'Chờ xác nhận QR' : 'Đã đặt';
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
            $initial_status,
            $new_order_id
        );

        if ($code) {
            $_SESSION['recent_order_codes'][] = $code;
            if ($data['thanhtoan'] === 'QR') {
                create_qr_request(
                    'order',
                    $uid,
                    $new_order_id,
                    $code,
                    $data['hoten'],
                    $data['sdt'],
                    $data['email'],
                    '',
                    $total
                );
            }
            $_SESSION['cart'] = [];
            unset($_SESSION['voucher']);
            $order_success = $code;
            $order_payment_type = $data['thanhtoan'];
            $subtotal = 0;
            $member_discount = 0;
            $voucher_discount = 0;
            $total_discount = 0;
            $total = 0;
        } else {
            $errors['cart'] = 'Đặt hàng thất bại, vui lòng thử lại.';
            $open_popup = true;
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
    if (in_array($ord['order_status'], ['Chờ xác nhận QR', 'Đã đặt', 'Đang chuẩn bị'], true)) {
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
        <?php if ($cart_err): ?>
            <div class="alert alert-error"><?= htmlspecialchars($cart_err) ?></div>
        <?php endif; ?>

        <?php if ($order_success): ?>
            <div class="alert alert-success">
                <h3 style="margin-bottom:6px;">Đặt hàng thành công! Mã đơn hàng: <strong><?= htmlspecialchars($order_success) ?></strong></h3>
                <?php if ($order_payment_type === 'QR'): ?>
                    <p>Đơn hàng đang ở trạng thái <strong>Chờ xác nhận QR</strong>. Yêu cầu kiểm tra chuyển khoản đã được gửi tới Gmail Admin (<code>qanh7c3@gmail.com</code>). Sau khi Admin xác nhận, đơn sẽ chuyển sang trạng thái <strong>Đã đặt</strong>.</p>
                <?php else: ?>
                    <p>Đơn hàng đã được ghi nhận với trạng thái <strong>Đã đặt</strong> (Thanh toán COD khi nhận hàng).</p>
                <?php endif; ?>
                <p style="margin-top:6px;"><a href="donhang.php"><strong>Xem chi tiết đơn hàng của bạn</strong></a> | <a href="thucdon.php">Tiếp tục đặt món</a></p>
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
                <a href="donhang.php" class="continue-shopping">Xem tất cả đơn hàng</a>
            </div>
            <div class="orders-split-grid">
                <div class="order-column-box">
                    <h3><i class="fa-solid fa-clipboard-check"></i> Đơn hàng đã đặt (<?= count($placed_orders) ?>)</h3>
                    <?php if (empty($placed_orders)): ?>
                        <p style="color:#64748b;">Chưa có đơn hàng nào ở trạng thái đã đặt / chờ xác nhận.</p>
                    <?php else: ?>
                        <?php foreach ($placed_orders as $po): ?>
                            <div class="order-card">
                                <div class="order-card-head">
                                    <strong>#<?= htmlspecialchars($po['order_code']) ?></strong>
                                    <span class="badge <?= get_order_badge_class($po['order_status']) ?>"><?= htmlspecialchars($po['order_status']) ?></span>
                                </div>
                                <p><strong>Tổng tiền:</strong> <?= number_format((int)$po['total_amount'], 0, ',', '.') ?>đ (<?= htmlspecialchars($po['payment_method']) ?>)</p>
                                <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($po['customer_address']) ?></p>
                                <p><small>Thời gian: <?= htmlspecialchars($po['created_at']) ?></small></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="order-column-box">
                    <h3><i class="fa-solid fa-motorcycle"></i> Đơn hàng đang giao (<?= count($shipping_orders) ?>)</h3>
                    <?php if (empty($shipping_orders)): ?>
                        <p style="color:#64748b;">Hiện chưa có đơn hàng nào đang trên đường giao.</p>
                    <?php else: ?>
                        <?php foreach ($shipping_orders as $so): ?>
                            <div class="order-card">
                                <div class="order-card-head">
                                    <strong>#<?= htmlspecialchars($so['order_code']) ?></strong>
                                    <span class="badge <?= get_order_badge_class($so['order_status']) ?>"><?= htmlspecialchars($so['order_status']) ?></span>
                                </div>
                                <p><strong>Tổng tiền:</strong> <?= number_format((int)$so['total_amount'], 0, ',', '.') ?>đ (<?= htmlspecialchars($so['payment_method']) ?>)</p>
                                <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($so['customer_address']) ?></p>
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
                <h2>Thông tin giao hàng & đặt món</h2>
                <p>Vui lòng cung cấp thông tin để hoàn tất đơn hàng</p>
            </div>
            <button type="button" class="popup-close" onclick="document.getElementById('popup-dathang').classList.remove('active')">×</button>
        </div>

        <form method="post" action="giohang.php" class="popup-content">
            <div class="form-group">
                <label for="hoten">Họ và tên người nhận<span>*</span></label>
                <input type="text" id="hoten" name="hoten" value="<?= htmlspecialchars($data['hoten']) ?>" placeholder="Nhập họ tên">
                <?php if (!empty($errors['hoten'])): ?>
                    <span style="color:red"><?= htmlspecialchars($errors['hoten']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="sdt">Số điện thoại liên hệ<span>*</span></label>
                <input type="tel" id="sdt" name="sdt" value="<?= htmlspecialchars($data['sdt']) ?>" placeholder="VD: 0987654321">
                <?php if (!empty($errors['sdt'])): ?>
                    <span style="color:red"><?= htmlspecialchars($errors['sdt']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="order_email">Gmail liên hệ (tùy chọn)</label>
                <input type="email" id="order_email" name="order_email" value="<?= htmlspecialchars($data['email']) ?>" placeholder="tenban@gmail.com">
                <?php if (!empty($errors['email'])): ?>
                    <span style="color:red"><?= htmlspecialchars($errors['email']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="diachi">Địa chỉ giao hàng chi tiết<span>*</span></label>
                <input type="text" id="diachi" name="diachi" value="<?= htmlspecialchars($data['diachi']) ?>" placeholder="Nhập địa chỉ">
                <?php if (!empty($errors['diachi'])): ?>
                    <span style="color:red"><?= htmlspecialchars($errors['diachi']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="ghichu">Ghi chú cho tài xế (tùy chọn)</label>
                <input type="text" id="ghichu" name="ghichu" value="<?= htmlspecialchars($data['ghichu']) ?>" placeholder="Nhập ghi chú nếu có">
            </div>

            <div class="form-group">
                <label>Phương thức thanh toán</label>
                <div class="payment-method">
                    <label class="payment-option">
                        <input type="radio" name="thanhtoan" value="COD" <?= $data['thanhtoan'] === 'COD' ? 'checked' : '' ?> onchange="document.getElementById('qr-order-box').style.display='none'">
                        <div>
                            <strong>Tiền mặt khi nhận</strong>
                            <p>COD - Trạng thái: Đã đặt</p>
                        </div>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="thanhtoan" value="QR" <?= $data['thanhtoan'] === 'QR' ? 'checked' : '' ?> onchange="document.getElementById('qr-order-box').style.display='block'">
                        <div>
                            <strong>Chuyển khoản QR</strong>
                            <p>Gửi xác nhận tới Gmail Admin (qanh7c3@gmail.com)</p>
                        </div>
                    </label>
                </div>
                <div id="qr-order-box" style="display:<?= $data['thanhtoan'] === 'QR' ? 'block' : 'none' ?>; text-align:center; margin-top:12px;">
                    <p style="margin:0 0 8px; font-weight:600;">Quét mã QR để thanh toán và gửi yêu cầu Admin xác nhận:</p>
                    <img src="anh html/images/qr-thanhtoan.jpg" alt="Mã QR thanh toán" style="max-width:260px; border-radius:8px; border:1px solid #ddd;">
                </div>
            </div>

            <div class="order-summary">
                <div class="summary-heading">
                    <strong>Tóm tắt đơn hàng</strong>
                </div>
                <div class="summary-item">
                    <?php foreach ($_SESSION['cart'] as $item): ?>
                        <p><?= htmlspecialchars($item['food_name']) ?> (<?= htmlspecialchars($item['food_option']) ?>) x <?= (int)$item['quantity'] ?></p>
                    <?php endforeach; ?>
                </div>
                <div class="summary-total">
                    <strong>Tổng thanh toán:</strong>
                    <strong><?= number_format($total, 0, ',', '.') ?>đ</strong>
                </div>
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
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
