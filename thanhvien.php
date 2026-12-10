<?php
require_once 'includes/auth.php';
require_once 'includes/orders.php';
require_once 'includes/validators.php';

$page_title = 'Ưu đãi thành viên - Doof Food';
if (is_logged_in()) {
    refresh_session_user();
}

$rank_levels = [
    'Không hạng' => 0,
    'Bạc' => 1,
    'Vàng' => 2,
    'Kim Cương' => 3
];

$all_cycles = get_membership_billing_cycles();
$rank_price_matrix = [];
foreach ($all_cycles as $ck => $cv) {
    $rank_price_matrix[$ck] = [
        'Bạc' => get_membership_price('Bạc', $ck),
        'Vàng' => get_membership_price('Vàng', $ck),
        'Kim Cương' => get_membership_price('Kim Cương', $ck)
    ];
}

$is_logged_in = is_logged_in();
$current_user_id = $is_logged_in ? (int)$_SESSION['user']['user_id'] : 0;
$current_rank = $is_logged_in ? ($_SESSION['user']['member_rank'] ?: 'Không hạng') : 'Không hạng';
$current_cycle = $is_logged_in ? normalize_billing_cycle($_SESSION['user']['member_billing_cycle'] ?? '1m') : '1m';
$current_expires = $is_logged_in ? ($_SESSION['user']['member_expires_at'] ?? null) : null;
$current_level = $rank_levels[$current_rank] ?? 0;

$message = '';
$error = '';
$open_popup = false;
$popup_rank = '';
$popup_cycle = '1m';
$popup_verify_code = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$is_logged_in) {
        header('Location: login.php');
        exit;
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'cancel_rank') {
        if ($current_rank === 'Không hạng') {
            $error = 'Tài khoản của bạn hiện đang ở mức Không hạng.';
        } elseif (cancel_member_rank($current_user_id)) {
            $current_rank = 'Không hạng';
            $current_cycle = '1m';
            $current_expires = null;
            $current_level = 0;
            $message = 'Đã hủy hạng thành viên đang đăng ký. Tài khoản đã trở về mức Không hạng (phí đã thanh toán không được hoàn lại).';
        } else {
            $error = 'Không thể hủy hạng vào lúc này.';
        }
    } elseif ($action === 'upgrade' || !empty($_POST['confirm_upgrade'])) {
        $target_rank = trim((string)($_POST['target_rank'] ?? ''));
        $billing_cycle = normalize_billing_cycle($_POST['billing_cycle'] ?? '1m');
        $pay_method = normalize_payment_method($_POST['pay_method'] ?? 'QR');
        $verify_code = trim((string)($_POST['payment_verify_code'] ?? ''));
        $popup_rank = $target_rank;
        $popup_cycle = $billing_cycle;
        $popup_verify_code = $verify_code;

        if ($pay_method !== 'QR') {
            $error = 'Nâng cấp hạng thành viên chỉ hỗ trợ thanh toán Chuyển khoản QR.';
            $open_popup = true;
        } elseif (!in_array($target_rank, ['Bạc', 'Vàng', 'Kim Cương'], true)) {
            $error = 'Gói thành viên không hợp lệ.';
            $open_popup = true;
        } elseif (($rank_levels[$target_rank] ?? 0) <= $current_level) {
            $error = 'Không thể nâng cấp gói thấp hơn hoặc bằng hạng hiện tại.';
        } else {
            $pref_id = (int)($_SESSION['pending_payment_req']['upgrade_membership'] ?? 0);
            $verify_err = '';
            $expected_price = get_membership_price($target_rank, $billing_cycle);
            $verified = validate_payment_code_only(
                'upgrade_membership',
                $verify_code,
                $expected_price,
                $target_rank,
                $pref_id,
                $current_user_id,
                $verify_err
            );
            if (!$verified) {
                $error = $verify_err;
                $open_popup = true;
            } elseif (upgrade_member_rank($current_user_id, $target_rank, $billing_cycle)) {
                $consume_err = '';
                consume_payment_code_by_id((int)$verified['request_id'], null, null, $current_user_id, 'UPG-' . $current_user_id, $consume_err);
                $current_rank = $target_rank;
                $current_cycle = $billing_cycle;
                $current_expires = $_SESSION['user']['member_expires_at'] ?? null;
                $current_level = $rank_levels[$target_rank];
                unset($_SESSION['pending_payment_req']['upgrade_membership']);
                $message = 'Xác thực thành công! Tài khoản đã được nâng cấp lên Thành viên ' . $target_rank . ' (' . format_billing_cycle($billing_cycle) . ' - Chuyển khoản QR).';
                $popup_verify_code = '';
            } else {
                $error = 'Có lỗi xảy ra khi cập nhật hạng, vui lòng thử lại.';
            }
        }
    }
    disconnect_db();
}

$rank_discounts = [
    'Không hạng' => '0%',
    'Bạc' => '5%',
    'Vàng' => '10%',
    'Kim Cương' => '15%'
];

ob_start();
?>
<main>
    <section class="member-banner">
        <h1><i class="fa-solid fa-crown"></i> HẠNG THÀNH VIÊN DOOF FOOD</h1>
        <p>Đồng hành cùng Doof Food và tận hưởng những đặc quyền giảm giá cho từng hạng thành viên.</p>
    </section>

    <?php if ($message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($is_logged_in): ?>
        <div class="member-status-bar">
            <div>
                <p style="margin:0;font-size:15px;">
                    Hạng hiện tại của bạn: <strong style="color:#ee4d2d;font-size:17px;"><?= htmlspecialchars($current_rank) ?></strong>
                    — Ưu đãi giảm <strong><?= $rank_discounts[$current_rank] ?? '0%' ?></strong> trên mọi đơn hàng.
                    <?php if ($current_rank !== 'Không hạng'): ?>
                        <span style="color:#475569;font-size:13px;">(<?= htmlspecialchars(format_billing_cycle($current_cycle)) ?><?= $current_expires ? ' • HSD: ' . date('d/m/Y', strtotime($current_expires)) : '' ?>)</span>
                    <?php endif; ?>
                </p>
                <?php if ($current_rank !== 'Không hạng'): ?>
                    <p style="margin:4px 0 0;font-size:12px;color:#b45309;"><i class="fa-solid fa-circle-info"></i> Lưu ý nhẹ: Nếu bạn hủy hạng thành viên trước thời hạn, phí đã thanh toán sẽ không được hoàn lại.</p>
                <?php endif; ?>
            </div>
            <?php if ($current_rank !== 'Không hạng'): ?>
                <form method="post" action="thanhvien.php" style="margin:0;" onsubmit="return confirm('Lưu ý: Hủy hạng thành viên <?= htmlspecialchars($current_rank) ?> sẽ KHÔNG được hoàn lại phí đã thanh toán. Bạn có chắc muốn tiếp tục?');">
                    <input type="hidden" name="action" value="cancel_rank">
                    <button type="submit" class="btn-cancel-rank"><i class="fa-solid fa-ban"></i> Hủy hạng đang đăng ký</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <section class="member-section">
        <h2 style="text-align:center;margin-bottom:10px;">CÁC HẠNG THÀNH VIÊN</h2>
        <div style="text-align:center;margin-bottom:20px;">
            <label for="display_cycle" style="font-weight:600;margin-right:8px;">Xem giá theo thời hạn:</label>
            <select id="display_cycle" onchange="switchMembershipCycle(this.value)" style="padding:8px 14px;border-radius:8px;border:1px solid #cbd5e1;font-weight:600;">
                <?php foreach ($all_cycles as $ck => $cv):
                    $disc_pct = (int)round(((float)$cv['discount']) * 100);
                ?>
                    <option value="<?= htmlspecialchars($ck) ?>"><?= htmlspecialchars($cv['label']) ?><?= $disc_pct > 0 ? " (Tiết kiệm {$disc_pct}%)" : '' ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="member-list">
            <article class="member-card silver <?= $current_rank === 'Bạc' ? 'current-rank' : '' ?>">
                <div class="member-icon">🥈</div>
                <h3>THÀNH VIÊN BẠC</h3>
                <?php if ($current_rank === 'Bạc'): ?>
                    <p style="color:#ee4d2d; font-weight:bold; margin:4px 0;">★ Hạng hiện tại của bạn</p>
                <?php endif; ?>
                <p class="member-desc">Hạng thành viên cơ bản</p>
                <p class="rank-price-label" data-rank="Bạc" style="font-size:20px; font-weight:bold; color:#ee4d2d; margin:8px 0;">49.000đ / 1 tháng</p>
                <div class="member-benefits">
                    <p>✓ Giảm giá 5% cho đơn hàng</p>
                    <p>✓ Tích lũy điểm thưởng</p>
                    <p>✓ Nhận thông tin khuyến mãi</p>
                </div>
                <?php if (!$is_logged_in): ?>
                    <button class="member-register" type="button" onclick="goRegisterRank('Bạc')">Đăng ký gói Bạc</button>
                <?php elseif ($current_level == 1): ?>
                    <button class="member-register" type="button" disabled style="background:#16a34a; cursor:default;">Đang sử dụng</button>
                <?php elseif ($current_level > 1): ?>
                    <button class="member-register" type="button" disabled style="background:#cbd5e1; color:#475569; cursor:not-allowed;">Đang dùng hạng cao hơn</button>
                <?php else: ?>
                    <button class="member-register" type="button" onclick="moBangNangCap('Bạc')">Nâng cấp lên Bạc</button>
                <?php endif; ?>
            </article>

            <article class="member-card gold <?= $current_rank === 'Vàng' ? 'current-rank' : '' ?>">
                <div class="member-icon">🥇</div>
                <h3>THÀNH VIÊN VÀNG</h3>
                <?php if ($current_rank === 'Vàng'): ?>
                    <p style="color:#ee4d2d; font-weight:bold; margin:4px 0;">★ Hạng hiện tại của bạn</p>
                <?php endif; ?>
                <p class="member-desc">Hạng thành viên cao cấp</p>
                <p class="rank-price-label" data-rank="Vàng" style="font-size:20px; font-weight:bold; color:#ee4d2d; margin:8px 0;">99.000đ / 1 tháng</p>
                <div class="member-benefits">
                    <p>✓ Giảm giá 10% cho đơn hàng</p>
                    <p>✓ Tích lũy điểm thưởng</p>
                    <p>✓ Nhận voucher sinh nhật</p>
                    <p>✓ Ưu tiên nhận khuyến mãi</p>
                </div>
                <?php if (!$is_logged_in): ?>
                    <button class="member-register" type="button" onclick="goRegisterRank('Vàng')">Đăng ký gói Vàng</button>
                <?php elseif ($current_level == 2): ?>
                    <button class="member-register" type="button" disabled style="background:#16a34a; cursor:default;">Đang sử dụng</button>
                <?php elseif ($current_level > 2): ?>
                    <button class="member-register" type="button" disabled style="background:#cbd5e1; color:#475569; cursor:not-allowed;">Đang dùng hạng cao hơn</button>
                <?php else: ?>
                    <button class="member-register" type="button" onclick="moBangNangCap('Vàng')">Nâng cấp lên Vàng</button>
                <?php endif; ?>
            </article>

            <article class="member-card diamond <?= $current_rank === 'Kim Cương' ? 'current-rank' : '' ?>">
                <div class="member-icon">💎</div>
                <h3>THÀNH VIÊN KIM CƯƠNG</h3>
                <?php if ($current_rank === 'Kim Cương'): ?>
                    <p style="color:#ee4d2d; font-weight:bold; margin:4px 0;">★ Hạng hiện tại của bạn</p>
                <?php endif; ?>
                <p class="member-desc">Hạng thành viên đặc biệt</p>
                <p class="rank-price-label" data-rank="Kim Cương" style="font-size:20px; font-weight:bold; color:#ee4d2d; margin:8px 0;">199.000đ / 1 tháng</p>
                <div class="member-benefits">
                    <p>✓ Giảm giá 15% cho đơn hàng</p>
                    <p>✓ Tích lũy điểm thưởng</p>
                    <p>✓ Nhận voucher đặc biệt</p>
                    <p>✓ Ưu tiên hỗ trợ khách hàng</p>
                    <p>✓ Nhận ưu đãi độc quyền</p>
                </div>
                <?php if (!$is_logged_in): ?>
                    <button class="member-register" type="button" onclick="goRegisterRank('Kim Cương')">Đăng ký gói Kim Cương</button>
                <?php elseif ($current_level == 3): ?>
                    <button class="member-register" type="button" disabled style="background:#16a34a; cursor:default;">Đang sử dụng</button>
                <?php else: ?>
                    <button class="member-register" type="button" onclick="moBangNangCap('Kim Cương')">Nâng cấp lên Kim Cương</button>
                <?php endif; ?>
            </article>
        </div>
    </section>
</main>

<div class="popup-overlay <?= $open_popup ? 'active' : '' ?>" id="popup-nangcap">
    <div class="popup-container">
        <div class="popup-header">
            <div>
                <h2>Nâng cấp gói thành viên</h2>
                <p>Chọn phương thức và xác thực mã 6 số từ Admin</p>
            </div>
            <button type="button" class="popup-close" onclick="document.getElementById('popup-nangcap').classList.remove('active')">×</button>
        </div>
        <form method="post" action="thanhvien.php" class="popup-content">
            <input type="hidden" name="action" value="upgrade">
            <input type="hidden" id="target_rank" name="target_rank" value="<?= htmlspecialchars($popup_rank) ?>">
            <input type="hidden" name="pay_method" value="QR">

            <div class="order-summary">
                <p style="margin:0;"><strong>Gói nâng cấp:</strong> Thành viên <span id="ten-goi"><?= htmlspecialchars($popup_rank) ?></span></p>
                <p style="margin:6px 0 0;"><strong>Giá gói:</strong> <span id="gia-goi" style="color:#ee4d2d; font-weight:bold;"><?= $popup_rank ? number_format(get_membership_price($popup_rank, $popup_cycle), 0, ',', '.') . 'đ / ' . htmlspecialchars(format_billing_cycle($popup_cycle)) : '' ?></span></p>
            </div>

            <div class="form-group">
                <label for="upgrade_billing_cycle">Thời hạn đăng ký:</label>
                <select id="upgrade_billing_cycle" name="billing_cycle" style="width:100%;" onchange="updateUpgradePrice()">
                    <?php foreach ($all_cycles as $ck => $cv):
                        $disc_pct = (int)round(((float)$cv['discount']) * 100);
                    ?>
                        <option value="<?= htmlspecialchars($ck) ?>" <?= $popup_cycle === $ck ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cv['label']) ?><?= $disc_pct > 0 ? " (Tiết kiệm {$disc_pct}%)" : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="qr-member-box" class="payment-qr-box" style="display:block;">
                <p style="margin:0;font-weight:600;">Thanh toán Chuyển khoản QR (duy nhất):</p>
                <img src="anh html/images/qr-thanhtoan.jpg" alt="Mã QR thanh toán">
                <p style="margin:6px 0 0;font-size:12px;color:#b45309;">Lưu ý: Nếu hủy hạng sau khi đã kích hoạt, phí đã thanh toán sẽ không được hoàn lại.</p>
            </div>

            <div class="payment-verify-card">
                <h4><i class="fa-solid fa-key"></i> Xác thực thanh toán</h4>
                <div class="code-request-row">
                    <button type="button" id="btn-send-upg-code" class="btn-send-code" onclick="requestUpgradeCode(this)">
                        <i class="fa-solid fa-paper-plane"></i> Gửi mã xác nhận tới Admin
                    </button>
                </div>
                <div id="upg-code-status" class="code-status-msg"></div>

                <div class="otp-input-wrap">
                    <label for="upg_verify_code">Nhập mã xác nhận 6 số từ Admin:</label>
                    <input type="text" id="upg_verify_code" name="payment_verify_code" class="otp-input" maxlength="6" pattern="\d{6}" value="<?= htmlspecialchars($popup_verify_code) ?>" placeholder="••••••" required>
                </div>
            </div>

            <div class="popup-actions">
                <button type="button" class="btn-back" onclick="document.getElementById('popup-nangcap').classList.remove('active')">Quay lại</button>
                <button type="submit" name="confirm_upgrade" value="1" class="btn-confirm">Xác nhận nâng cấp</button>
            </div>
        </form>
    </div>
</div>

<script>
var rankPrices = <?= json_encode($rank_price_matrix, JSON_UNESCAPED_UNICODE) ?>;
var cycleLabels = <?= json_encode(array_map(function($c){ return $c['label']; }, $all_cycles), JSON_UNESCAPED_UNICODE) ?>;

function switchMembershipCycle(cycle) {
    var lbl = cycleLabels[cycle] || '1 tháng';
    document.querySelectorAll('.rank-price-label').forEach(function(el) {
        var r = el.getAttribute('data-rank');
        var p = (rankPrices[cycle] && rankPrices[cycle][r]) ? rankPrices[cycle][r] : 0;
        el.innerText = Number(p).toLocaleString('vi-VN') + 'đ / ' + lbl;
    });
}

function goRegisterRank(rank) {
    var cycle = document.getElementById('display_cycle').value || '1m';
    window.location.href = 'dangky.php?rank=' + encodeURIComponent(rank) + '&cycle=' + encodeURIComponent(cycle);
}

function updateUpgradePrice() {
    var rank = document.getElementById('target_rank').value;
    var cycle = document.getElementById('upgrade_billing_cycle').value || '1m';
    var price = (rankPrices[cycle] && rankPrices[cycle][rank]) ? rankPrices[cycle][rank] : 0;
    var lbl = cycleLabels[cycle] || '1 tháng';
    document.getElementById('gia-goi').innerText = Number(price).toLocaleString('vi-VN') + 'đ / ' + lbl;
}

function moBangNangCap(rank) {
    var cycle = document.getElementById('display_cycle').value || '1m';
    document.getElementById('target_rank').value = rank;
    document.getElementById('ten-goi').innerText = rank;
    document.getElementById('upgrade_billing_cycle').value = cycle;
    document.getElementById('upg_verify_code').value = '';
    var st = document.getElementById('upg-code-status');
    st.className = 'code-status-msg';
    st.innerText = '';
    updateUpgradePrice();
    document.getElementById('popup-nangcap').classList.add('active');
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

function requestUpgradeCode(btn) {
    var defaultHtml = '<i class="fa-solid fa-paper-plane"></i> Gửi mã xác nhận tới Admin';
    var st = document.getElementById('upg-code-status');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang gửi mã...';

    var fd = new FormData();
    fd.append('request_type', 'upgrade_membership');
    fd.append('target_rank', document.getElementById('target_rank').value);
    fd.append('billing_cycle', document.getElementById('upgrade_billing_cycle').value || '1m');
    fd.append('payment_method', 'QR');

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
