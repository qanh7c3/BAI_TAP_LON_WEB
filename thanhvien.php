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

$rank_prices_text = [
    'Bạc' => '49.000đ / tháng',
    'Vàng' => '99.000đ / tháng',
    'Kim Cương' => '199.000đ / tháng'
];

$is_logged_in = is_logged_in();
$current_user_id = $is_logged_in ? (int)$_SESSION['user']['user_id'] : 0;
$current_rank = $is_logged_in ? ($_SESSION['user']['member_rank'] ?: 'Không hạng') : 'Không hạng';
$current_level = $rank_levels[$current_rank] ?? 0;

$message = '';
$error = '';
$open_popup = false;
$popup_rank = '';
$popup_method = 'COD';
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
            $current_level = 0;
            $message = 'Đã hủy hạng thành viên đang đăng ký. Tài khoản đã trở về mức Không hạng.';
        } else {
            $error = 'Không thể hủy hạng vào lúc này.';
        }
    } elseif ($action === 'upgrade' || !empty($_POST['confirm_upgrade'])) {
        $target_rank = trim((string)($_POST['target_rank'] ?? ''));
        $pay_method = normalize_payment_method($_POST['pay_method'] ?? 'COD');
        $verify_code = trim((string)($_POST['payment_verify_code'] ?? ''));
        $popup_rank = $target_rank;
        $popup_method = $pay_method;
        $popup_verify_code = $verify_code;

        if (!in_array($target_rank, ['Bạc', 'Vàng', 'Kim Cương'], true)) {
            $error = 'Gói thành viên không hợp lệ.';
            $open_popup = true;
        } elseif (($rank_levels[$target_rank] ?? 0) <= $current_level) {
            $error = 'Không thể nâng cấp gói thấp hơn hoặc bằng hạng hiện tại.';
        } else {
            $pref_id = (int)($_SESSION['pending_payment_req']['upgrade_membership'] ?? 0);
            $verify_err = '';
            $verified = validate_payment_code_only(
                'upgrade_membership',
                $verify_code,
                get_membership_price($target_rank),
                $target_rank,
                $pref_id,
                $current_user_id,
                $verify_err
            );
            if (!$verified) {
                $error = $verify_err;
                $open_popup = true;
            } elseif (upgrade_member_rank($current_user_id, $target_rank)) {
                $consume_err = '';
                consume_payment_code_by_id((int)$verified['request_id'], null, null, $current_user_id, 'UPG-' . $current_user_id, $consume_err);
                $current_rank = $target_rank;
                $current_level = $rank_levels[$target_rank];
                unset($_SESSION['pending_payment_req']['upgrade_membership']);
                $message = 'Xác thực thành công! Tài khoản đã được nâng cấp lên Thành viên ' . $target_rank . ' (' . format_payment_method($popup_method) . ').';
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
                </p>
            </div>
            <?php if ($current_rank !== 'Không hạng'): ?>
                <form method="post" action="thanhvien.php" style="margin:0;" onsubmit="return confirm('Bạn có chắc muốn hủy hạng <?= htmlspecialchars($current_rank) ?> và quay về Không hạng?');">
                    <input type="hidden" name="action" value="cancel_rank">
                    <button type="submit" class="btn-cancel-rank"><i class="fa-solid fa-ban"></i> Hủy hạng đang đăng ký</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <section class="member-section">
        <h2 style="text-align:center;margin-bottom:20px;">CÁC HẠNG THÀNH VIÊN</h2>
        <div class="member-list">
            <article class="member-card silver <?= $current_rank === 'Bạc' ? 'current-rank' : '' ?>">
                <div class="member-icon">🥈</div>
                <h3>THÀNH VIÊN BẠC</h3>
                <?php if ($current_rank === 'Bạc'): ?>
                    <p style="color:#ee4d2d; font-weight:bold; margin:4px 0;">★ Hạng hiện tại của bạn</p>
                <?php endif; ?>
                <p class="member-desc">Hạng thành viên cơ bản</p>
                <p style="font-size:20px; font-weight:bold; color:#ee4d2d; margin:8px 0;"><?= $rank_prices_text['Bạc'] ?></p>
                <div class="member-benefits">
                    <p>✓ Giảm giá 5% cho đơn hàng</p>
                    <p>✓ Tích lũy điểm thưởng</p>
                    <p>✓ Nhận thông tin khuyến mãi</p>
                </div>
                <?php if (!$is_logged_in): ?>
                    <button class="member-register" type="button" onclick="window.location.href='dangky.php?rank=Bạc'">Đăng ký gói Bạc</button>
                <?php elseif ($current_level == 1): ?>
                    <button class="member-register" type="button" disabled style="background:#16a34a; cursor:default;">Đang sử dụng</button>
                <?php elseif ($current_level > 1): ?>
                    <button class="member-register" type="button" disabled style="background:#cbd5e1; color:#475569; cursor:not-allowed;">Đang dùng hạng cao hơn</button>
                <?php else: ?>
                    <button class="member-register" type="button" onclick="moBangNangCap('Bạc', 49000)">Nâng cấp lên Bạc</button>
                <?php endif; ?>
            </article>

            <article class="member-card gold <?= $current_rank === 'Vàng' ? 'current-rank' : '' ?>">
                <div class="member-icon">🥇</div>
                <h3>THÀNH VIÊN VÀNG</h3>
                <?php if ($current_rank === 'Vàng'): ?>
                    <p style="color:#ee4d2d; font-weight:bold; margin:4px 0;">★ Hạng hiện tại của bạn</p>
                <?php endif; ?>
                <p class="member-desc">Hạng thành viên cao cấp</p>
                <p style="font-size:20px; font-weight:bold; color:#ee4d2d; margin:8px 0;"><?= $rank_prices_text['Vàng'] ?></p>
                <div class="member-benefits">
                    <p>✓ Giảm giá 10% cho đơn hàng</p>
                    <p>✓ Tích lũy điểm thưởng</p>
                    <p>✓ Nhận voucher sinh nhật</p>
                    <p>✓ Ưu tiên nhận khuyến mãi</p>
                </div>
                <?php if (!$is_logged_in): ?>
                    <button class="member-register" type="button" onclick="window.location.href='dangky.php?rank=Vàng'">Đăng ký gói Vàng</button>
                <?php elseif ($current_level == 2): ?>
                    <button class="member-register" type="button" disabled style="background:#16a34a; cursor:default;">Đang sử dụng</button>
                <?php elseif ($current_level > 2): ?>
                    <button class="member-register" type="button" disabled style="background:#cbd5e1; color:#475569; cursor:not-allowed;">Đang dùng hạng cao hơn</button>
                <?php else: ?>
                    <button class="member-register" type="button" onclick="moBangNangCap('Vàng', 99000)">Nâng cấp lên Vàng</button>
                <?php endif; ?>
            </article>

            <article class="member-card diamond <?= $current_rank === 'Kim Cương' ? 'current-rank' : '' ?>">
                <div class="member-icon">💎</div>
                <h3>THÀNH VIÊN KIM CƯƠNG</h3>
                <?php if ($current_rank === 'Kim Cương'): ?>
                    <p style="color:#ee4d2d; font-weight:bold; margin:4px 0;">★ Hạng hiện tại của bạn</p>
                <?php endif; ?>
                <p class="member-desc">Hạng thành viên đặc biệt</p>
                <p style="font-size:20px; font-weight:bold; color:#ee4d2d; margin:8px 0;"><?= $rank_prices_text['Kim Cương'] ?></p>
                <div class="member-benefits">
                    <p>✓ Giảm giá 15% cho đơn hàng</p>
                    <p>✓ Tích lũy điểm thưởng</p>
                    <p>✓ Nhận voucher đặc biệt</p>
                    <p>✓ Ưu tiên hỗ trợ khách hàng</p>
                    <p>✓ Nhận ưu đãi độc quyền</p>
                </div>
                <?php if (!$is_logged_in): ?>
                    <button class="member-register" type="button" onclick="window.location.href='dangky.php?rank=Kim Cương'">Đăng ký gói Kim Cương</button>
                <?php elseif ($current_level == 3): ?>
                    <button class="member-register" type="button" disabled style="background:#16a34a; cursor:default;">Đang sử dụng</button>
                <?php else: ?>
                    <button class="member-register" type="button" onclick="moBangNangCap('Kim Cương', 199000)">Nâng cấp lên Kim Cương</button>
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

            <div class="order-summary">
                <p style="margin:0;"><strong>Gói nâng cấp:</strong> Thành viên <span id="ten-goi"><?= htmlspecialchars($popup_rank) ?></span></p>
                <p style="margin:6px 0 0;"><strong>Giá gói:</strong> <span id="gia-goi" style="color:#ee4d2d; font-weight:bold;"><?= $popup_rank ? number_format(get_membership_price($popup_rank), 0, ',', '.') . 'đ' : '' ?></span></p>
            </div>

            <div class="form-group">
                <label for="upgrade_pay_method">Hình thức đóng tiền:</label>
                <select id="upgrade_pay_method" name="pay_method" style="width:100%;" onchange="toggleUpgradeQR()">
                    <option value="COD" <?= $popup_method === 'COD' ? 'selected' : '' ?>>Đóng tiền mặt trực tiếp tại quầy</option>
                    <option value="QR" <?= $popup_method === 'QR' ? 'selected' : '' ?>>Chuyển khoản QR (VietQR Doof Food)</option>
                </select>
            </div>

            <div id="qr-member-box" class="payment-qr-box" style="display:<?= $popup_method === 'QR' ? 'block' : 'none' ?>;">
                <p style="margin:0;font-weight:600;">Quét mã QR để thanh toán đúng số tiền:</p>
                <img src="anh html/images/qr-thanhtoan.jpg" alt="Mã QR thanh toán">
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
function moBangNangCap(rank, price) {
    document.getElementById('target_rank').value = rank;
    document.getElementById('ten-goi').innerText = rank;
    document.getElementById('gia-goi').innerText = Number(price).toLocaleString('vi-VN') + 'đ / tháng';
    document.getElementById('upgrade_pay_method').value = 'COD';
    document.getElementById('upg_verify_code').value = '';
    var st = document.getElementById('upg-code-status');
    st.className = 'code-status-msg';
    st.innerText = '';
    toggleUpgradeQR();
    document.getElementById('popup-nangcap').classList.add('active');
}

function toggleUpgradeQR() {
    var m = document.getElementById('upgrade_pay_method').value;
    document.getElementById('qr-member-box').style.display = (m === 'QR') ? 'block' : 'none';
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
    fd.append('payment_method', document.getElementById('upgrade_pay_method').value);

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
                st.innerText = res.error || 'Không thể gửi mã xác nhận.';
            }
        })
        .catch(function() {
            btn.disabled = false;
            btn.innerHTML = defaultHtml;
            st.className = 'code-status-msg err';
            st.innerText = 'Lỗi kết nối khi gửi mã.';
        });
}
</script>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
