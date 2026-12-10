<?php
require_once 'includes/auth.php';
require_once 'includes/orders.php';
require_once 'includes/foods.php';
require_once 'includes/validators.php';

$page_title = 'Đặt tiệc & Chọn món trước - Doof Food';
if (is_logged_in()) {
    refresh_session_user();
}
if (!isset($_SESSION['recent_catering_codes'])) {
    $_SESSION['recent_catering_codes'] = [];
}

$tiers = get_catering_tiers();
$service_labels = get_catering_service_labels();
$all_active_foods = array_values(array_filter(get_all_foods(true), function ($f) {
    return (int)($f['is_available'] ?? 1) === 1;
}));

$member_rank = isset($_SESSION['user']) ? ($_SESSION['user']['member_rank'] ?: 'Không hạng') : 'Không hạng';
$rank_rate = get_rank_discount_rate($member_rank);

$errors = [];
$message = '';
$created_code = '';
$data = [
    'fullname' => isset($_SESSION['user']) ? $_SESSION['user']['fullname'] : '',
    'phone' => isset($_SESSION['user']) ? $_SESSION['user']['phone'] : '',
    'party_tier' => 'tier_5_15',
    'custom_guests' => 20,
    'food_qty' => [],
    'date' => date('Y-m-d', strtotime('+3 days')),
    'serve_time' => '11:30',
    'location' => '',
    'note' => '',
    'verify_code' => ''
];

$calc_preview = [
    'distinct_count' => 0,
    'total_qty' => 0,
    'subtotal' => 0,
    'discount_amount' => 0,
    'estimated_total' => 0,
    'deposit_amount' => 0
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $n_check = validate_fullname($_POST['fullname'] ?? '');
    $p_check = validate_vn_phone($_POST['phone'] ?? '');
    $d_check = validate_serve_date($_POST['date'] ?? '', 1);
    $t_check = validate_serve_time($_POST['serve_time'] ?? '11:30');

    $data['fullname'] = $n_check['value'];
    $data['phone'] = $p_check['value'];
    $data['party_tier'] = trim((string)($_POST['party_tier'] ?? 'tier_5_15'));
    $data['custom_guests'] = (int)($_POST['custom_guests'] ?? 20);
    $data['food_qty'] = is_array($_POST['food_qty'] ?? null) ? $_POST['food_qty'] : [];
    $data['date'] = $d_check['value'];
    $data['serve_time'] = $t_check['value'];
    $data['location'] = normalize_whitespace($_POST['location'] ?? '');
    $data['note'] = normalize_whitespace($_POST['note'] ?? '');
    $data['verify_code'] = trim((string)($_POST['payment_verify_code'] ?? ''));

    $raw_method = $_POST['deposit_method'] ?? 'QR';
    if (normalize_payment_method($raw_method) !== 'QR') {
        $errors['verify_code'] = 'Đặt tiệc chỉ hỗ trợ thanh toán đặt cọc qua Chuyển khoản QR.';
    }

    if (!$n_check['valid']) {
        $errors['fullname'] = $n_check['error'];
    }
    if (!$p_check['valid']) {
        $errors['phone'] = $p_check['error'];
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

    $food_calc = calculate_catering_from_foods($data['party_tier'], $data['custom_guests'], $data['food_qty'], $all_active_foods, $member_rank);
    if (!$food_calc['valid']) {
        $errors['foods'] = $food_calc['error'];
    } else {
        $calc_preview = $food_calc;
    }

    if (empty($errors)) {
        $uid = isset($_SESSION['user']) ? (int)$_SESSION['user']['user_id'] : null;
        $pref_id = (int)($_SESSION['pending_payment_req']['catering_deposit'] ?? 0);
        $verify_err = '';
        $verified = validate_payment_code_only(
            'catering_deposit',
            $data['verify_code'],
            $food_calc['deposit_amount'],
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
                $data['party_tier'],
                $food_calc['total_qty'],
                $data['date'],
                $data['location'],
                $data['note'],
                $uid,
                'QR',
                $new_catering_id,
                $data['serve_time'],
                $member_rank,
                $food_calc['items'],
                $food_calc
            );
            if ($c_code) {
                $consume_err = '';
                consume_payment_code_by_id((int)$verified['request_id'], null, $new_catering_id, $uid, $c_code, $consume_err);
                $_SESSION['recent_catering_codes'][] = $c_code;
                unset($_SESSION['pending_payment_req']['catering_deposit']);
                $created_code = $c_code;
                $message = 'Xác thực đặt cọc QR (' . number_format($food_calc['deposit_amount'], 0, ',', '.') . 'đ) & Đặt tiệc thành công! Mã đơn tiệc: ' . $c_code;
                $data['location'] = '';
                $data['note'] = '';
                $data['verify_code'] = '';
                $data['food_qty'] = [];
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

ob_start();
?>
<main>
    <section class="booking-section" style="max-width:960px;">
        <h2>Đặt tiệc & Chọn món trước (Đặt cọc 30% qua QR)</h2>
        <p style="margin-bottom:14px;color:#475569;font-size:14px;">
            Chọn quy mô số lượng người tham dự, sau đó chọn trực tiếp các món ăn trong thực đơn theo giới hạn của từng gói.<br>
            <b>Quy định đặt cọc:</b> Đặt tiệc chỉ hỗ trợ <strong>Chuyển khoản QR</strong> (30% tổng giá trị các món đã chọn, tối thiểu 300.000đ cho đơn từ 300.000đ) và xác thực mã 6 số từ Admin.
        </p>

        <?php if ($message): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($message) ?> —
                <a href="donhang.php?order_code=<?= urlencode($created_code) ?>"><strong>Theo dõi đơn đặt tiệc</strong></a>
            </div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error"><?= implode('<br>', array_map('htmlspecialchars', array_values($errors))) ?></div>
        <?php endif; ?>
        <?php if (!empty($errors['db'])): ?>
            <div class="alert alert-error"><?= htmlspecialchars($errors['db']) ?></div>
        <?php endif; ?>

        <form action="dattiec.php" method="post" id="catering-form">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;">
                <div>
                    <label for="fullname">Họ và tên:</label>
                    <input type="text" id="fullname" name="fullname" value="<?= htmlspecialchars($data['fullname']) ?>" placeholder="Nhập họ và tên" required>
                    <?php if (!empty($errors['fullname'])): ?><span style="color:red"><?= htmlspecialchars($errors['fullname']) ?></span><?php endif; ?>
                </div>
                <div>
                    <label for="phone">Số điện thoại (chuẩn VN 10 số):</label>
                    <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($data['phone']) ?>" placeholder="VD: 0987654321" required>
                    <?php if (!empty($errors['phone'])): ?><span style="color:red"><?= htmlspecialchars($errors['phone']) ?></span><?php endif; ?>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;margin-top:6px;">
                <div>
                    <label for="party_tier">Chọn quy mô bữa tiệc (khoảng số người):</label>
                    <select id="party_tier" name="party_tier" onchange="onTierChange()">
                        <?php foreach ($tiers as $tk => $tv): ?>
                            <option value="<?= htmlspecialchars($tk) ?>"
                                data-max-dishes="<?= (int)$tv['max_distinct_dishes'] ?>"
                                data-min-qty="<?= (int)$tv['min_total_qty'] ?>"
                                data-max-qty="<?= (int)$tv['max_total_qty'] ?>"
                                <?= $data['party_tier'] === $tk ? 'selected' : '' ?>>
                                <?= htmlspecialchars($tv['label']) ?> (tối đa <?= (int)$tv['max_distinct_dishes'] ?> món, <?= (int)$tv['min_total_qty'] ?>–<?= (int)$tv['max_total_qty'] ?> phần)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="custom-guests-wrap" style="display:<?= $data['party_tier'] === 'custom' ? 'block' : 'none' ?>;">
                    <label for="custom_guests">Số người tham dự tùy chỉnh (5 - 500 người):</label>
                    <input type="number" id="custom_guests" name="custom_guests" min="5" max="500" value="<?= (int)$data['custom_guests'] ?>" oninput="updateCateringSummary()">
                </div>
            </div>

            <div style="margin-top:14px;padding:14px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                    <h3 style="margin:0;font-size:16px;"><i class="fa-solid fa-utensils"></i> Chọn trước món ăn cho bữa tiệc</h3>
                    <span id="tier-limit-badge" class="badge badge-placed">Đang tải giới hạn...</span>
                </div>
                <?php if (!empty($errors['foods'])): ?>
                    <div class="alert alert-error" style="margin-bottom:10px;"><?= htmlspecialchars($errors['foods']) ?></div>
                <?php endif; ?>

                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:10px;max-height:360px;overflow-y:auto;padding-right:4px;">
                    <?php foreach ($all_active_foods as $af):
                        $fid = (int)$af['food_id'];
                        $qty_val = max(0, (int)($data['food_qty'][$fid] ?? 0));
                    ?>
                        <div class="catering-food-item" style="display:flex;align-items:center;gap:10px;background:#fff;padding:10px;border-radius:8px;border:1px solid #e2e8f0;">
                            <img src="<?= htmlspecialchars($af['food_image']) ?>" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:6px;flex-shrink:0;">
                            <div style="flex:1;min-width:0;">
                                <div style="font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?= htmlspecialchars($af['food_name']) ?>"><?= htmlspecialchars($af['food_name']) ?></div>
                                <div style="color:#ee4d2d;font-weight:700;font-size:13px;"><?= number_format((int)$af['food_price'], 0, ',', '.') ?>đ / phần</div>
                                <div style="margin-top:4px;display:flex;align-items:center;gap:6px;">
                                    <label for="fq_<?= $fid ?>" style="font-size:12px;margin:0;color:#64748b;">Số lượng:</label>
                                    <input type="number" class="cat-food-qty-input" id="fq_<?= $fid ?>" name="food_qty[<?= $fid ?>]" data-price="<?= (int)$af['food_price'] ?>" min="0" max="1500" value="<?= $qty_val ?>" oninput="updateCateringSummary()" style="width:76px;padding:4px 6px;margin:0;font-size:13px;">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="catering-price-summary" id="catering-pricing-box" data-rank-rate="<?= htmlspecialchars((string)$rank_rate) ?>" style="margin-top:14px;">
                <div class="price-row">
                    <span>Số món đã chọn / Giới hạn:</span>
                    <strong id="cat-dish-count"><?= (int)$calc_preview['distinct_count'] ?> món</strong>
                </div>
                <div class="price-row">
                    <span>Tổng số phần ăn / Yêu cầu:</span>
                    <strong id="cat-total-qty"><?= (int)$calc_preview['total_qty'] ?> phần</strong>
                </div>
                <div class="price-row">
                    <span>Tạm tính tiền món:</span>
                    <strong id="cat-subtotal-price"><?= number_format($calc_preview['subtotal'], 0, ',', '.') ?>đ</strong>
                </div>
                <?php if ($rank_rate > 0): ?>
                    <div class="price-row" style="color:#16a34a;">
                        <span>Ưu đãi hạng <?= htmlspecialchars($member_rank) ?> (-<?= (int)($rank_rate * 100) ?>%):</span>
                        <strong id="cat-discount-price">-<?= number_format($calc_preview['discount_amount'], 0, ',', '.') ?>đ</strong>
                    </div>
                <?php else: ?>
                    <span id="cat-discount-price" style="display:none;">0đ</span>
                <?php endif; ?>
                <div class="price-row">
                    <span>Tổng chi phí dự kiến:</span>
                    <strong id="cat-total-price"><?= number_format($calc_preview['estimated_total'], 0, ',', '.') ?>đ</strong>
                </div>
                <div class="price-row deposit">
                    <span>Tiền đặt cọc bắt buộc (30% qua QR):</span>
                    <span id="cat-deposit-price"><?= number_format($calc_preview['deposit_amount'], 0, ',', '.') ?>đ</span>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                <div>
                    <label for="date">Ngày cần phục vụ (đặt trước ít nhất 1 ngày):</label>
                    <input type="date" id="date" name="date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= htmlspecialchars($data['date']) ?>" required>
                    <?php if (!empty($errors['date'])): ?><span style="color:red"><?= htmlspecialchars($errors['date']) ?></span><?php endif; ?>
                </div>
                <div>
                    <label for="serve_time">Giờ tổ chức / giao tiệc (06:00 - 22:00):</label>
                    <input type="time" id="serve_time" name="serve_time" min="06:00" max="22:00" value="<?= htmlspecialchars($data['serve_time']) ?>" required>
                    <?php if (!empty($errors['serve_time'])): ?><span style="color:red"><?= htmlspecialchars($errors['serve_time']) ?></span><?php endif; ?>
                </div>
            </div>

            <label for="location">Địa điểm tổ chức:</label>
            <input type="text" id="location" name="location" value="<?= htmlspecialchars($data['location']) ?>" placeholder="Nhập địa chỉ tổ chức" required>
            <?php if (!empty($errors['location'])): ?><span style="color:red"><?= htmlspecialchars($errors['location']) ?></span><?php endif; ?>

            <label for="note">Ghi chú thêm:</label>
            <textarea id="note" name="note" rows="3" placeholder="Yêu cầu bày trí, dụng cụ ăn uống..."><?= htmlspecialchars($data['note']) ?></textarea>

            <div class="payment-verify-card">
                <h4><i class="fa-solid fa-qrcode"></i> Thanh toán đặt cọc (30%) bằng Chuyển khoản QR</h4>
                <input type="hidden" id="deposit_method" name="deposit_method" value="QR">

                <div id="cat-qr-box" class="payment-qr-box" style="display:block;">
                    <p style="margin:0;font-weight:600;">Quét mã QR chuyển khoản đặt cọc: <strong id="cat-qr-amount" style="color:#ee4d2d;"><?= number_format($calc_preview['deposit_amount'], 0, ',', '.') ?>đ</strong></p>
                    <img src="anh html/images/qr-thanhtoan.jpg" alt="QR đặt cọc tiệc Doof Food">
                </div>

                <div class="code-request-row">
                    <button type="button" class="btn-send-code" onclick="requestCateringDepositCode(this)">
                        <i class="fa-solid fa-paper-plane"></i> Gửi mã xác nhận đặt cọc QR tới Admin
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

            <button type="submit">Xác nhận đặt cọc QR & Gửi đơn tiệc</button>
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
                    <?php foreach ($my_caterings as $mc):
                        $mc_items = get_catering_selected_items($mc);
                    ?>
                        <div class="order-card">
                            <div class="order-card-head">
                                <strong>#<?= htmlspecialchars($mc['catering_code'] ?: ('TC' . str_pad((string)$mc['catering_id'], 6, '0', STR_PAD_LEFT))) ?></strong>
                                <span class="badge <?= get_catering_badge_class($mc['catering_status']) ?>"><?= htmlspecialchars($mc['catering_status']) ?></span>
                            </div>
                            <p><strong>Quy mô / Gói:</strong> <?= htmlspecialchars($service_labels[$mc['service_type']] ?? $mc['service_type']) ?> (<?= (int)$mc['meal_quantity'] ?> phần)</p>
                            <p><strong>Ngày phục vụ:</strong> <?= htmlspecialchars($mc['serve_date']) ?> <?= htmlspecialchars($mc['serve_time'] ?? '') ?></p>
                            <p><strong>Địa điểm:</strong> <?= htmlspecialchars($mc['location']) ?></p>
                            <?php if (!empty($mc_items)): ?>
                                <ul style="margin:6px 0 0 18px;font-size:13px;color:#475569;">
                                    <?php foreach ($mc_items as $mci): ?>
                                        <li><?= htmlspecialchars($mci['food_name']) ?> × <?= (int)$mci['quantity'] ?> (<?= number_format((int)$mci['price'] * (int)$mci['quantity'], 0, ',', '.') ?>đ)</li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <p><strong>Tổng dự kiến:</strong> <?= number_format((int)$mc['estimated_total'], 0, ',', '.') ?>đ<?= (int)($mc['discount_amount'] ?? 0) > 0 ? ' (giảm ' . number_format((int)$mc['discount_amount'], 0, ',', '.') . 'đ hạng TV)' : '' ?> | <strong>Đã cọc:</strong> <span style="color:#16a34a;font-weight:700;"><?= number_format((int)$mc['deposit_amount'], 0, ',', '.') ?>đ</span> (<?= htmlspecialchars(format_payment_method($mc['payment_method'])) ?>)</p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
function getTierLimits() {
    var sel = document.getElementById('party_tier');
    var tier = sel.value;
    var opt = sel.options[sel.selectedIndex];
    var maxDishes = parseInt(opt.getAttribute('data-max-dishes') || '4', 10);
    var minQty = parseInt(opt.getAttribute('data-min-qty') || '5', 10);
    var maxQty = parseInt(opt.getAttribute('data-max-qty') || '30', 10);
    if (tier === 'custom') {
        var g = parseInt(document.getElementById('custom_guests').value || '20', 10);
        if (isNaN(g) || g < 5) g = 5;
        if (g > 500) g = 500;
        minQty = g;
        maxQty = Math.min(1500, g * 3);
    }
    return { tier: tier, maxDishes: maxDishes, minQty: minQty, maxQty: maxQty };
}

function onTierChange() {
    var tier = document.getElementById('party_tier').value;
    document.getElementById('custom-guests-wrap').style.display = (tier === 'custom') ? 'block' : 'none';
    updateCateringSummary();
}

function updateCateringSummary() {
    var limits = getTierLimits();
    document.getElementById('tier-limit-badge').innerText = 'Tối đa ' + limits.maxDishes + ' món • Tổng ' + limits.minQty + '–' + limits.maxQty + ' phần';

    var inputs = document.querySelectorAll('.cat-food-qty-input');
    var dishCount = 0;
    var totalQty = 0;
    var subtotal = 0;
    inputs.forEach(function(inp) {
        var q = parseInt(inp.value || '0', 10);
        var p = parseInt(inp.getAttribute('data-price') || '0', 10);
        if (!isNaN(q) && q > 0) {
            dishCount++;
            totalQty += q;
            subtotal += q * p;
        }
    });

    var box = document.getElementById('catering-pricing-box');
    var rankRate = parseFloat((box && box.getAttribute('data-rank-rate')) || '0');
    var discount = Math.round(subtotal * rankRate);
    var total = Math.max(0, subtotal - discount);
    var deposit = (total < 300000) ? Math.round(total * 0.30) : Math.min(total, Math.max(300000, Math.round(total * 0.30)));

    document.getElementById('cat-dish-count').innerText = dishCount + ' / ' + limits.maxDishes + ' món';
    document.getElementById('cat-dish-count').style.color = (dishCount > limits.maxDishes) ? '#dc2626' : '#0f172a';
    document.getElementById('cat-total-qty').innerText = totalQty + ' phần (yêu cầu ' + limits.minQty + '–' + limits.maxQty + ')';
    document.getElementById('cat-total-qty').style.color = (totalQty > 0 && (totalQty < limits.minQty || totalQty > limits.maxQty)) ? '#dc2626' : '#0f172a';
    document.getElementById('cat-subtotal-price').innerText = subtotal.toLocaleString('vi-VN') + 'đ';
    var discEl = document.getElementById('cat-discount-price');
    if (discEl) discEl.innerText = '-' + discount.toLocaleString('vi-VN') + 'đ';
    document.getElementById('cat-total-price').innerText = total.toLocaleString('vi-VN') + 'đ';
    document.getElementById('cat-deposit-price').innerText = deposit.toLocaleString('vi-VN') + 'đ';
    document.getElementById('cat-qr-amount').innerText = deposit.toLocaleString('vi-VN') + 'đ';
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
    var defaultHtml = '<i class="fa-solid fa-paper-plane"></i> Gửi mã xác nhận đặt cọc QR tới Admin';
    var st = document.getElementById('cat-code-status');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang gửi mã...';

    var fd = new FormData();
    fd.append('request_type', 'catering_deposit');
    fd.append('party_tier', document.getElementById('party_tier').value);
    fd.append('custom_guests', document.getElementById('custom_guests').value || '20');
    fd.append('payment_method', 'QR');
    fd.append('customer_name', document.getElementById('fullname').value || 'Khách đặt tiệc');
    fd.append('customer_phone', document.getElementById('phone').value || '');

    document.querySelectorAll('.cat-food-qty-input').forEach(function(inp) {
        var q = parseInt(inp.value || '0', 10);
        if (!isNaN(q) && q > 0) {
            fd.append(inp.name, String(q));
        }
    });

    fetch('api-payment-code.php', { method: 'POST', body: fd })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (st) st.innerText = '';
            if (res.ok) {
                if (window.showAppAlert) showAppAlert('success', 'Đã gửi mã xác nhận đặt cọc', res.message);
                startSendCodeCooldown(btn, res.cooldown || 10, defaultHtml);
            } else if (res.cooldown_remaining) {
                if (window.showAppAlert) showAppAlert('warning', 'Vui lòng chờ gửi lại', res.error);
                startSendCodeCooldown(btn, res.cooldown_remaining, defaultHtml);
            } else {
                btn.disabled = false;
                btn.innerHTML = defaultHtml;
                if (window.showAppAlert) showAppAlert('error', 'Không thể gửi mã đặt cọc', res.error || 'Không thể gửi mã đặt cọc.');
            }
        })
        .catch(function() {
            btn.disabled = false;
            btn.innerHTML = defaultHtml;
            if (window.showAppAlert) showAppAlert('error', 'Lỗi kết nối', 'Lỗi kết nối khi gửi mã.');
        });
}

onTierChange();
</script>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
