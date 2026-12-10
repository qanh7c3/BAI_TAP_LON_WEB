<?php
require_once 'includes/auth.php';
require_once 'includes/orders.php';
require_once 'includes/validators.php';

$page_title = 'Trang đặt tiệc - Doof Food';
if (is_logged_in()) {
    refresh_session_user();
}
if (!isset($_SESSION['recent_catering_codes'])) {
    $_SESSION['recent_catering_codes'] = [];
}

$service_prices = get_catering_service_prices();
$service_labels = get_catering_service_labels();
$member_rank = isset($_SESSION['user']) ? ($_SESSION['user']['member_rank'] ?: 'Không hạng') : 'Không hạng';
$rank_rate = get_rank_discount_rate($member_rank);
$errors = [];
$message = '';
$created_code = '';
$data = [
    'fullname' => isset($_SESSION['user']) ? $_SESSION['user']['fullname'] : '',
    'phone' => isset($_SESSION['user']) ? $_SESSION['user']['phone'] : '',
    'service' => 'sinh-nhat',
    'meal_quantity' => 20,
    'date' => date('Y-m-d', strtotime('+3 days')),
    'serve_time' => '11:30',
    'location' => '',
    'note' => '',
    'deposit_method' => 'QR',
    'verify_code' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $n_check = validate_fullname($_POST['fullname'] ?? '');
    $p_check = validate_vn_phone($_POST['phone'] ?? '');
    $q_check = validate_catering_quantity($_POST['meal_quantity'] ?? ($_POST['meal-quanity'] ?? 10), 10, 500);
    $d_check = validate_serve_date($_POST['date'] ?? '', 1);
    $t_check = validate_serve_time($_POST['serve_time'] ?? '11:30');

    $data['fullname'] = $n_check['value'];
    $data['phone'] = $p_check['value'];
    $data['service'] = trim((string)($_POST['service'] ?? ''));
    $data['meal_quantity'] = $q_check['value'];
    $data['date'] = $d_check['value'];
    $data['serve_time'] = $t_check['value'];
    $data['location'] = normalize_whitespace($_POST['location'] ?? '');
    $data['note'] = normalize_whitespace($_POST['note'] ?? '');
    $data['deposit_method'] = normalize_payment_method($_POST['deposit_method'] ?? 'QR');
    $data['verify_code'] = trim((string)($_POST['payment_verify_code'] ?? ''));

    if (!$n_check['valid']) {
        $errors['fullname'] = $n_check['error'];
    }
    if (!$p_check['valid']) {
        $errors['phone'] = $p_check['error'];
    }
    if (!array_key_exists($data['service'], $service_prices)) {
        $errors['service'] = 'Vui lòng chọn loại dịch vụ hợp lệ.';
    }
    if (!$q_check['valid']) {
        $errors['meal_quantity'] = $q_check['error'];
    }
    if (!$d_check['valid']) {
        $errors['date'] = $d_check['error'];
    }
    if (!$t_check['valid']) {
        $errors['serve_time'] = $t_check['error'];
    }
    if (strlen($data['location']) < 5) {
        $errors['location'] = 'Vui lòng nhập địa điểm tổ chức cụ thể (ít nhất 5 ký tự).';
    }

    if (empty($errors)) {
        $pricing = calculate_catering_pricing($data['service'], $data['meal_quantity'], $member_rank);
        $uid = isset($_SESSION['user']) ? (int)$_SESSION['user']['user_id'] : null;
        $pref_id = (int)($_SESSION['pending_payment_req']['catering_deposit'] ?? 0);
        $verify_err = '';
        $verified = validate_payment_code_only(
            'catering_deposit',
            $data['verify_code'],
            $pricing['deposit_amount'],
            '',
            $pref_id,
            $uid,
            $verify_err
        );

        if (!$verified) {
            $errors['verify_code'] = $verify_err;
        } else {
            $new_catering_id = null;
            $c_code = add_catering(
                $data['fullname'],
                $data['phone'],
                $data['service'],
                $data['meal_quantity'],
                $data['date'],
                $data['location'],
                $data['note'],
                $uid,
                $data['deposit_method'],
                $new_catering_id,
                $data['serve_time'],
                $member_rank
            );
            if ($c_code) {
                $consume_err = '';
                consume_payment_code_by_id((int)$verified['request_id'], null, $new_catering_id, $uid, $c_code, $consume_err);
                $_SESSION['recent_catering_codes'][] = $c_code;
                unset($_SESSION['pending_payment_req']['catering_deposit']);
                $created_code = $c_code;
                $message = 'Xác thực đặt cọc (' . number_format($pricing['deposit_amount'], 0, ',', '.') . 'đ) & Đặt tiệc thành công! Mã đơn tiệc: ' . $c_code;
                $data['location'] = '';
                $data['note'] = '';
                $data['verify_code'] = '';
            } else {
                $errors['db'] = 'Có lỗi xảy ra khi lưu yêu cầu đặt tiệc.';
            }
        }
    }
}

$my_caterings = [];
if (is_logged_in()) {
    $my_caterings = get_caterings_by_user((int)$_SESSION['user']['user_id']);
} elseif (!empty($_SESSION['recent_catering_codes'])) {
    $my_caterings = get_caterings_by_codes($_SESSION['recent_catering_codes']);
}
disconnect_db();

$init_pricing = calculate_catering_pricing($data['service'] ?: 'sinh-nhat', max(10, (int)$data['meal_quantity']), $member_rank);

ob_start();
?>
<main>
    <section class="booking-section">
        <h2>Đặt tiệc & Suất ăn văn phòng (Đặt cọc 30%)</h2>
        <p style="margin-bottom:12px;">
            Đặt món đặc sản Hải Phòng cho tiệc gia đình, sinh nhật, sự kiện hoặc bữa ăn văn phòng.<br>
            <b>Đơn giá tham khảo:</b> Sinh nhật 150.000đ/suất • Sự kiện/Hội nghị 180.000đ/suất • Văn phòng 80.000đ/suất.<br>
            <b>Quy định đặt cọc:</b> Yêu cầu thanh toán trước <strong>30% giá trị dự kiến</strong> (tối thiểu 300.000đ) và xác thực mã 6 số từ Admin.
        </p>

        <?php if ($message): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($message) ?> —
                <a href="donhang.php?order_code=<?= urlencode($created_code) ?>"><strong>Theo dõi đơn đặt tiệc</strong></a>
            </div>
        <?php endif; ?>
        <?php if (!empty($errors['db'])): ?>
            <div class="alert alert-error"><?= htmlspecialchars($errors['db']) ?></div>
        <?php endif; ?>

        <form action="dattiec.php" method="post">
            <label for="fullname">Họ và tên:</label>
            <input type="text" id="fullname" name="fullname" value="<?= htmlspecialchars($data['fullname']) ?>" placeholder="Nhập họ và tên" required>
            <?php if (!empty($errors['fullname'])): ?><span style="color:red"><?= htmlspecialchars($errors['fullname']) ?></span><?php endif; ?>

            <label for="phone">Số điện thoại (chuẩn VN 10 số):</label>
            <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($data['phone']) ?>" placeholder="VD: 0987654321" required>
            <?php if (!empty($errors['phone'])): ?><span style="color:red"><?= htmlspecialchars($errors['phone']) ?></span><?php endif; ?>

            <label for="service">Chọn loại dịch vụ:</label>
            <select id="service" name="service" onchange="updateCateringCost()">
                <option value="sinh-nhat" data-price="150000" <?= $data['service'] === 'sinh-nhat' ? 'selected' : '' ?>>Tiệc sinh nhật (150.000đ / suất)</option>
                <option value="su-kien" data-price="180000" <?= $data['service'] === 'su-kien' ? 'selected' : '' ?>>Sự kiện, hội nghị (180.000đ / suất)</option>
                <option value="van-phong" data-price="80000" <?= $data['service'] === 'van-phong' ? 'selected' : '' ?>>Suất ăn văn phòng (80.000đ / suất)</option>
            </select>
            <?php if (!empty($errors['service'])): ?><span style="color:red"><?= htmlspecialchars($errors['service']) ?></span><?php endif; ?>

            <label for="meal_quantity">Số lượng suất ăn (từ 10 - 500 suất):</label>
            <input type="number" id="meal_quantity" name="meal_quantity" min="10" max="500" value="<?= (int)$data['meal_quantity'] ?>" oninput="updateCateringCost()" required>
            <?php if (!empty($errors['meal_quantity'])): ?><span style="color:red"><?= htmlspecialchars($errors['meal_quantity']) ?></span><?php endif; ?>

            <div class="catering-price-summary" id="catering-pricing-box" data-rank-rate="<?= htmlspecialchars((string)$rank_rate) ?>">
                <div class="price-row">
                    <span>Đơn giá dịch vụ:</span>
                    <strong id="cat-unit-price"><?= number_format($init_pricing['unit_price'], 0, ',', '.') ?>đ / suất</strong>
                </div>
                <?php if ($rank_rate > 0): ?>
                    <div class="price-row" style="color:#16a34a;">
                        <span>Ưu đãi hạng <?= htmlspecialchars($member_rank) ?> (-<?= (int)($rank_rate * 100) ?>%):</span>
                        <strong id="cat-discount-price">-<?= number_format($init_pricing['discount_amount'], 0, ',', '.') ?>đ</strong>
                    </div>
                <?php else: ?>
                    <span id="cat-discount-price" style="display:none;">0đ</span>
                <?php endif; ?>
                <div class="price-row">
                    <span>Tổng chi phí dự kiến:</span>
                    <strong id="cat-total-price"><?= number_format($init_pricing['estimated_total'], 0, ',', '.') ?>đ</strong>
                </div>
                <div class="price-row deposit">
                    <span>Tiền đặt cọc bắt buộc (30%):</span>
                    <span id="cat-deposit-price"><?= number_format($init_pricing['deposit_amount'], 0, ',', '.') ?>đ</span>
                </div>
            </div>

            <label for="date">Ngày cần phục vụ (đặt trước ít nhất 1 ngày):</label>
            <input type="date" id="date" name="date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= htmlspecialchars($data['date']) ?>" required>
            <?php if (!empty($errors['date'])): ?><span style="color:red"><?= htmlspecialchars($errors['date']) ?></span><?php endif; ?>

            <label for="serve_time">Giờ tổ chức / giao tiệc (06:00 - 22:00):</label>
            <input type="time" id="serve_time" name="serve_time" min="06:00" max="22:00" value="<?= htmlspecialchars($data['serve_time']) ?>" required>
            <?php if (!empty($errors['serve_time'])): ?><span style="color:red"><?= htmlspecialchars($errors['serve_time']) ?></span><?php endif; ?>

            <label for="location">Địa điểm tổ chức:</label>
            <input type="text" id="location" name="location" value="<?= htmlspecialchars($data['location']) ?>" placeholder="Nhập địa chỉ tổ chức" required>
            <?php if (!empty($errors['location'])): ?><span style="color:red"><?= htmlspecialchars($errors['location']) ?></span><?php endif; ?>

            <label for="note">Ghi chú thêm:</label>
            <textarea id="note" name="note" rows="3" placeholder="Yêu cầu món ăn, thời gian giao..."><?= htmlspecialchars($data['note']) ?></textarea>

            <div class="payment-verify-card">
                <h4><i class="fa-solid fa-money-check-dollar"></i> Thanh toán tiền đặt cọc (30%) & Xác thực Admin</h4>

                <label for="deposit_method">Phương thức thanh toán đặt cọc:</label>
                <select id="deposit_method" name="deposit_method" onchange="toggleCateringQR()">
                    <option value="QR" <?= $data['deposit_method'] === 'QR' ? 'selected' : '' ?>>Chuyển khoản QR (VietQR Doof Food)</option>
                    <option value="COD" <?= $data['deposit_method'] === 'COD' ? 'selected' : '' ?>>Đặt cọc tiền mặt trực tiếp tại quầy</option>
                </select>

                <div id="cat-qr-box" class="payment-qr-box" style="display:<?= $data['deposit_method'] === 'QR' ? 'block' : 'none' ?>;">
                    <p style="margin:0;font-weight:600;">Quét mã QR đặt cọc: <strong id="cat-qr-amount" style="color:#ee4d2d;"><?= number_format($init_pricing['deposit_amount'], 0, ',', '.') ?>đ</strong></p>
                    <img src="anh html/images/qr-thanhtoan.jpg" alt="QR đặt cọc tiệc Doof Food">
                </div>

                <div class="code-request-row">
                    <button type="button" class="btn-send-code" onclick="requestCateringDepositCode(this)">
                        <i class="fa-solid fa-paper-plane"></i> Gửi mã xác nhận đặt cọc tới Admin
                    </button>
                </div>
                <div id="cat-code-status" class="code-status-msg"></div>

                <div class="otp-input-wrap">
                    <label for="cat_verify_code">Nhập mã xác nhận 6 số từ Admin:</label>
                    <input type="text" id="cat_verify_code" name="payment_verify_code" class="otp-input" maxlength="6" pattern="\d{6}" value="<?= htmlspecialchars($data['verify_code']) ?>" placeholder="••••••" required>
                </div>
                <?php if (!empty($errors['verify_code'])): ?>
                    <span style="color:#dc2626;font-size:13px;font-weight:600;display:block;margin-top:6px;"><?= htmlspecialchars($errors['verify_code']) ?></span>
                <?php endif; ?>
            </div>

            <button type="submit">Xác nhận đặt cọc & Gửi đơn tiệc</button>
        </form>
    </section>

    <div class="container" style="margin-top:24px;margin-bottom:32px;">
        <div class="order-column-box">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <h3 style="margin:0;border:none;padding:0;"><i class="fa-solid fa-champagne-glasses"></i> Theo dõi Đơn đặt tiệc của bạn (<?= count($my_caterings) ?>)</h3>
                <a href="donhang.php" class="continue-shopping">Trang Theo dõi tổng hợp</a>
            </div>
            <hr style="margin:12px 0;">
            <?php if (empty($my_caterings)): ?>
                <p style="color:#64748b;">Bạn chưa có đơn đặt tiệc nào trong tài khoản/phiên làm việc này.</p>
            <?php else: ?>
                <div class="orders-split-grid" style="margin-top:10px;">
                    <?php foreach ($my_caterings as $mc): ?>
                        <div class="order-card">
                            <div class="order-card-head">
                                <strong>#<?= htmlspecialchars($mc['catering_code'] ?: ('TC' . str_pad((string)$mc['catering_id'], 6, '0', STR_PAD_LEFT))) ?></strong>
                                <span class="badge <?= get_catering_badge_class($mc['catering_status']) ?>"><?= htmlspecialchars($mc['catering_status']) ?></span>
                            </div>
                            <p><strong>Dịch vụ:</strong> <?= htmlspecialchars($service_labels[$mc['service_type']] ?? $mc['service_type']) ?> (<?= (int)$mc['meal_quantity'] ?> suất)</p>
                            <p><strong>Ngày phục vụ:</strong> <?= htmlspecialchars($mc['serve_date']) ?> <?= htmlspecialchars($mc['serve_time'] ?? '') ?></p>
                            <p><strong>Địa điểm:</strong> <?= htmlspecialchars($mc['location']) ?></p>
                            <p><strong>Tổng dự kiến:</strong> <?= number_format((int)$mc['estimated_total'], 0, ',', '.') ?>đ<?= (int)($mc['discount_amount'] ?? 0) > 0 ? ' (giảm ' . number_format((int)$mc['discount_amount'], 0, ',', '.') . 'đ hạng TV)' : '' ?> | <strong>Đã cọc:</strong> <span style="color:#16a34a;font-weight:700;"><?= number_format((int)$mc['deposit_amount'], 0, ',', '.') ?>đ</span> (<?= htmlspecialchars(format_payment_method($mc['payment_method'])) ?>)</p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
function updateCateringCost() {
    var sel = document.getElementById('service');
    var opt = sel.options[sel.selectedIndex];
    var unitPrice = parseInt(opt.getAttribute('data-price') || '120000', 10);
    var qty = parseInt(document.getElementById('meal_quantity').value || '10', 10);
    if (isNaN(qty) || qty < 10) qty = 10;
    if (qty > 500) qty = 500;
    var box = document.getElementById('catering-pricing-box');
    var rankRate = parseFloat((box && box.getAttribute('data-rank-rate')) || '0');
    var subtotal = unitPrice * qty;
    var discount = Math.round(subtotal * rankRate);
    var total = Math.max(0, subtotal - discount);
    var deposit = Math.max(300000, Math.round(total * 0.30));

    document.getElementById('cat-unit-price').innerText = unitPrice.toLocaleString('vi-VN') + 'đ / suất';
    var discEl = document.getElementById('cat-discount-price');
    if (discEl) discEl.innerText = '-' + discount.toLocaleString('vi-VN') + 'đ';
    document.getElementById('cat-total-price').innerText = total.toLocaleString('vi-VN') + 'đ';
    document.getElementById('cat-deposit-price').innerText = deposit.toLocaleString('vi-VN') + 'đ';
    document.getElementById('cat-qr-amount').innerText = deposit.toLocaleString('vi-VN') + 'đ';
}

function toggleCateringQR() {
    var m = document.getElementById('deposit_method').value;
    document.getElementById('cat-qr-box').style.display = (m === 'QR') ? 'block' : 'none';
}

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

function requestCateringDepositCode(btn) {
    var defaultHtml = '<i class="fa-solid fa-paper-plane"></i> Gửi mã xác nhận đặt cọc tới Admin';
    var st = document.getElementById('cat-code-status');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang gửi mã...';

    var fd = new FormData();
    fd.append('request_type', 'catering_deposit');
    fd.append('service_type', document.getElementById('service').value);
    fd.append('meal_quantity', document.getElementById('meal_quantity').value);
    fd.append('payment_method', document.getElementById('deposit_method').value);
    fd.append('customer_name', document.getElementById('fullname').value || 'Khách đặt tiệc');
    fd.append('customer_phone', document.getElementById('phone').value || '');

    fetch('api-payment-code.php', { method: 'POST', body: fd })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.ok) {
                st.className = 'code-status-msg ok';
                st.innerText = res.message;
                startSendCodeCooldown(btn, res.cooldown || 10, defaultHtml);
            } else if (res.cooldown_remaining) {
                st.className = 'code-status-msg err';
                st.innerText = res.error;
                startSendCodeCooldown(btn, res.cooldown_remaining, defaultHtml);
            } else {
                btn.disabled = false;
                btn.innerHTML = defaultHtml;
                st.className = 'code-status-msg err';
                st.innerText = res.error || 'Không thể gửi mã đặt cọc.';
            }
        })
        .catch(function() {
            btn.disabled = false;
            btn.innerHTML = defaultHtml;
            st.className = 'code-status-msg err';
            st.innerText = 'Lỗi kết nối khi gửi mã.';
        });
}

updateCateringCost();
toggleCateringQR();
</script>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
