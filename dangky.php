<?php
require_once 'includes/auth.php';
require_once 'includes/orders.php';
require_once 'includes/validators.php';

$page_title = 'Đăng ký - Doof Food';
$errors = [];
$username = '';
$fullname = '';
$phone = '';
$email = '';
$preselect_rank = trim((string)($_GET['rank'] ?? 'Không hạng'));
$member_rank = in_array($preselect_rank, get_allowed_ranks(), true) ? $preselect_rank : 'Không hạng';
$billing_cycle = normalize_billing_cycle($_GET['cycle'] ?? '1m');
$all_cycles = get_membership_billing_cycles();
$reg_price_matrix = [];
foreach ($all_cycles as $ck => $cv) {
    $reg_price_matrix[$ck] = [
        'Không hạng' => 0,
        'Bạc' => get_membership_price('Bạc', $ck),
        'Vàng' => get_membership_price('Vàng', $ck),
        'Kim Cương' => get_membership_price('Kim Cương', $ck)
    ];
}
$reg_payment_method = '';
$payment_verify_code = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u_check = validate_username($_POST['username'] ?? '');
    $n_check = validate_fullname($_POST['fullname'] ?? '');
    $p_check = validate_vn_phone($_POST['phone'] ?? '');
    $e_check = validate_gmail($_POST['email'] ?? '', true);
    $selected_rank = trim((string)($_POST['member_rank'] ?? 'Không hạng'));
    $billing_cycle = normalize_billing_cycle($_POST['billing_cycle'] ?? '1m');
    $reg_payment_method = trim((string)($_POST['reg_payment_method'] ?? ''));
    $payment_verify_code = trim((string)($_POST['payment_verify_code'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $username = $u_check['value'];
    $fullname = $n_check['value'];
    $phone = $p_check['value'];
    $email = $e_check['value'];

    if (!$u_check['valid']) {
        $errors[] = $u_check['error'];
    }
    if (!$n_check['valid']) {
        $errors[] = $n_check['error'];
    }
    if (!$p_check['valid']) {
        $errors[] = $p_check['error'];
    }
    if (!$e_check['valid']) {
        $errors[] = $e_check['error'];
    }

    $pw_check = validate_strong_password($password);
    if (!$pw_check['valid']) {
        $errors[] = $pw_check['error'];
    }
    if ($password !== $confirm_password) {
        $errors[] = 'Mật khẩu xác nhận không khớp.';
    }

    if (!in_array($selected_rank, get_allowed_ranks(), true)) {
        $selected_rank = 'Không hạng';
    }
    $member_rank = $selected_rank;

    if (empty($errors)) {
        $dup_err = user_find_duplicate($username, $phone, $email, 0);
        if ($dup_err !== '') {
            $errors[] = $dup_err;
        }
    }

    if (empty($errors)) {
        $is_paid_rank = ($selected_rank !== 'Không hạng');
        $final_rank = 'Không hạng';
        $reg_flag = '1';
        $verified_req = null;

        if ($is_paid_rank) {
            if ($reg_payment_method === '' && $payment_verify_code === '') {
                $final_rank = 'Không hạng';
                $reg_flag = 'no_payment';
            } elseif (normalize_payment_method($reg_payment_method) !== 'QR') {
                $errors[] = 'Đăng ký hạng thành viên chỉ hỗ trợ thanh toán Chuyển khoản QR.';
            } else {
                $reg_payment_method = 'QR';
                $pref_id = (int)($_SESSION['pending_payment_req']['register_membership'] ?? 0);
                $verify_err = '';
                $verified_req = validate_payment_code_only(
                    'register_membership',
                    $payment_verify_code,
                    get_membership_price($selected_rank, $billing_cycle),
                    $selected_rank,
                    $pref_id,
                    null,
                    $verify_err
                );
                if (!$verified_req) {
                    $errors[] = $verify_err;
                } else {
                    $final_rank = $selected_rank;
                }
            }
        }

        if (empty($errors)) {
            $new_user_id = register_user($username, $password, $fullname, $phone, $email, $final_rank, $billing_cycle);
            if ($new_user_id) {
                if ($verified_req) {
                    $consume_err = '';
                    consume_payment_code_by_id((int)$verified_req['request_id'], null, null, $new_user_id, 'REG-' . $new_user_id, $consume_err);
                    unset($_SESSION['pending_payment_req']['register_membership']);
                }
                disconnect_db();
                header('Location: login.php?registered=' . $reg_flag);
                exit;
            } else {
                $errors[] = 'Tên đăng nhập đã tồn tại trong hệ thống.';
            }
        }
        disconnect_db();
    }
}

ob_start();
?>
<main>
    <section class="booking-section">
        <h2>Đăng ký tài khoản</h2>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul style="margin:0;padding-left:18px;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="dangky.php">
            <label for="username">Tên đăng nhập:</label>
            <input type="text" id="username" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="VD: nguyenvana" required>
            <span class="hint-text">4-30 ký tự chữ thường, số, dấu chấm hoặc gạch dưới.</span>

            <label for="fullname">Họ và tên:</label>
            <input type="text" id="fullname" name="fullname" value="<?= htmlspecialchars($fullname) ?>" placeholder="VD: Nguyễn Văn An" required>

            <label for="phone">Số điện thoại:</label>
            <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($phone) ?>" placeholder="VD: 0987654321" required>
            <span class="hint-text">Chuẩn 10 số Việt Nam (03, 05, 07, 08, 09).</span>

            <label for="email">Gmail:</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="VD: tenban@gmail.com" required>

            <label for="member_rank">Hạng thành viên mong muốn:</label>
            <select id="member_rank" name="member_rank" onchange="toggleRankPaymentCard()">
                <option value="Không hạng" <?= $member_rank === 'Không hạng' ? 'selected' : '' ?>>Không hạng - Miễn phí (0đ)</option>
                <option value="Bạc" <?= $member_rank === 'Bạc' ? 'selected' : '' ?>>Thành viên Bạc - từ 49.000đ/tháng (Giảm 5%)</option>
                <option value="Vàng" <?= $member_rank === 'Vàng' ? 'selected' : '' ?>>Thành viên Vàng - từ 99.000đ/tháng (Giảm 10%)</option>
                <option value="Kim Cương" <?= $member_rank === 'Kim Cương' ? 'selected' : '' ?>>Thành viên Kim Cương - từ 199.000đ/tháng (Giảm 15%)</option>
            </select>

            <div id="rank-payment-box" class="payment-verify-card" style="display:none;">
                <h4><i class="fa-solid fa-shield-halved"></i> Xác thực thanh toán phí hạng: <span id="rank-fee-display">0đ</span></h4>
                <p style="margin:0 0 10px;font-size:13px;color:#555;">
                    Để kích hoạt hạng trả phí ngay khi đăng ký, vui lòng chọn thời hạn & Chuyển khoản QR, sau đó nhập mã 6 số từ Admin. Nếu bỏ trống thanh toán, tài khoản mặc định là <strong>Không hạng</strong>. (Lưu ý: Hạng thành viên đã đăng ký nếu hủy giữa chừng sẽ không được hoàn tiền.)
                </p>

                <label for="billing_cycle">Thời hạn đăng ký:</label>
                <select id="billing_cycle" name="billing_cycle" onchange="toggleRankPaymentCard()">
                    <?php foreach ($all_cycles as $ck => $cv):
                        $disc_pct = (int)round(((float)$cv['discount']) * 100);
                    ?>
                        <option value="<?= htmlspecialchars($ck) ?>" <?= $billing_cycle === $ck ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cv['label']) ?><?= $disc_pct > 0 ? " (Tiết kiệm {$disc_pct}%)" : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="reg_payment_method">Phương thức thanh toán:</label>
                <select id="reg_payment_method" name="reg_payment_method" onchange="toggleRegMethod()">
                    <option value="" <?= $reg_payment_method === '' ? 'selected' : '' ?>>-- Chưa thanh toán (đăng ký Không hạng) --</option>
                    <option value="QR" <?= $reg_payment_method === 'QR' ? 'selected' : '' ?>>Chuyển khoản QR (xác thực mã Admin)</option>
                </select>

                <div id="reg-qr-preview" class="payment-qr-box" style="display:none;">
                    <p style="margin:0;font-weight:600;">Quét mã QR chuyển đúng số tiền: <strong id="reg-qr-amount" style="color:#ee4d2d;">0đ</strong></p>
                    <img src="anh html/images/qr-thanhtoan.jpg" alt="QR thanh toán Doof Food">
                </div>

                <div id="reg-otp-area" style="display:none;">
                    <div class="code-request-row">
                        <button type="button" class="btn-send-code" onclick="requestRegisterPaymentCode(this)">
                            <i class="fa-solid fa-paper-plane"></i> Gửi mã xác nhận thanh toán tới Admin
                        </button>
                    </div>
                    <div id="reg-code-status" class="code-status-msg"></div>

                    <div class="otp-input-wrap">
                        <label for="payment_verify_code">Nhập mã xác nhận 6 số từ Admin:</label>
                        <input type="text" id="payment_verify_code" name="payment_verify_code" class="otp-input" maxlength="6" pattern="\d{6}" value="<?= htmlspecialchars($payment_verify_code) ?>" placeholder="••••••">
                    </div>
                </div>
            </div>

            <label for="password">Mật khẩu:</label>
            <input type="password" id="password" name="password" placeholder="Ít nhất 8 ký tự gồm HOA, thường, số, ký tự đặc biệt" required>

            <label for="confirm_password">Nhập lại mật khẩu:</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Nhập lại mật khẩu" required>

            <button type="submit">Đăng ký tài khoản</button>
        </form>
        <p style="margin-top:14px;"><a href="login.php">Đã có tài khoản? Đăng nhập</a></p>
    </section>
</main>

<script>
var regPriceMatrix = <?= json_encode($reg_price_matrix, JSON_UNESCAPED_UNICODE) ?>;

function toggleRankPaymentCard() {
    var rank = document.getElementById('member_rank').value;
    var box = document.getElementById('rank-payment-box');
    var cycleEl = document.getElementById('billing_cycle');
    var cycle = cycleEl ? cycleEl.value : '1m';
    var cycleText = cycleEl ? cycleEl.options[cycleEl.selectedIndex].text.split(' (')[0] : '1 tháng';
    var price = (regPriceMatrix[cycle] && regPriceMatrix[cycle][rank]) ? regPriceMatrix[cycle][rank] : 0;
    if (price > 0) {
        box.style.display = 'block';
        var formatted = price.toLocaleString('vi-VN') + 'đ / ' + cycleText;
        document.getElementById('rank-fee-display').innerText = formatted;
        document.getElementById('reg-qr-amount').innerText = price.toLocaleString('vi-VN') + 'đ';
    } else {
        box.style.display = 'none';
    }
    toggleRegMethod();
}

function toggleRegMethod() {
    var method = document.getElementById('reg_payment_method').value;
    var qrBox = document.getElementById('reg-qr-preview');
    var otpArea = document.getElementById('reg-otp-area');
    otpArea.style.display = (method !== '') ? 'block' : 'none';
    qrBox.style.display = (method === 'QR') ? 'block' : 'none';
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

function requestRegisterPaymentCode(btn) {
    var defaultHtml = '<i class="fa-solid fa-paper-plane"></i> Gửi mã xác nhận thanh toán tới Admin';
    var statusEl = document.getElementById('reg-code-status');
    var method = document.getElementById('reg_payment_method').value;
    var rank = document.getElementById('member_rank').value;
    if (!method) {
        if (window.showAppAlert) showAppAlert('warning', 'Thiếu phương thức thanh toán', 'Vui lòng chọn phương thức thanh toán trong danh sách trước.');
        return;
    }
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang gửi mã...';

    var fd = new FormData();
    fd.append('request_type', 'register_membership');
    fd.append('payment_method', method);
    fd.append('target_rank', rank);
    fd.append('billing_cycle', document.getElementById('billing_cycle').value || '1m');
    fd.append('customer_name', document.getElementById('fullname').value || 'Khách đăng ký mới');
    fd.append('customer_phone', document.getElementById('phone').value || '');
    fd.append('customer_email', document.getElementById('email').value || '');

    fetch('api-payment-code.php', { method: 'POST', body: fd })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (statusEl) statusEl.innerText = '';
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
            if (window.showAppAlert) showAppAlert('error', 'Lỗi kết nối', 'Lỗi kết nối máy chủ khi gửi mã.');
        });
}

toggleRankPaymentCard();
</script>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
