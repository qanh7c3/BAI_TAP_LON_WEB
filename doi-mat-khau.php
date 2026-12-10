<?php
require_once 'includes/auth.php';
require_once 'includes/validators.php';

redirect_if_not_logged_in();

$page_title = 'Đổi mật khẩu - Doof Food';
$user_session = refresh_session_user();
$uid = (int)$user_session['user_id'];
$msg_ok = '';
$msg_err = '';
$email = $user_session['email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = (string)($_POST['current_password'] ?? '');
    $e_check = validate_gmail($_POST['email'] ?? '', true);
    $email = $e_check['value'];
    $otp_code = trim((string)($_POST['otp_code'] ?? ''));
    $new_password = (string)($_POST['new_password'] ?? '');
    $confirm_password = (string)($_POST['confirm_password'] ?? '');
    $reg_email = normalize_gmail($user_session['email'] ?? '');

    if ($current_password === '' || !verify_user_password($uid, $current_password)) {
        $msg_err = 'Mật khẩu hiện tại không đúng.';
    } elseif ($reg_email === '') {
        $msg_err = 'Tài khoản chưa có Gmail đăng ký để xác thực OTP.';
    } elseif (!$e_check['valid'] || $email !== $reg_email) {
        $msg_err = 'Gmail nhập vào phải khớp với Gmail đã đăng ký của tài khoản.';
    } else {
        $pw_check = validate_strong_password($new_password);
        if (!$pw_check['valid']) {
            $msg_err = $pw_check['error'];
        } elseif ($current_password === $new_password) {
            $msg_err = 'Mật khẩu mới không được trùng với mật khẩu hiện tại.';
        } elseif ($new_password !== $confirm_password) {
            $msg_err = 'Mật khẩu xác nhận không khớp.';
        } else {
            $otp_err = '';
            if (!verify_and_consume_user_otp($uid, 'change_password', $otp_code, $otp_err)) {
                $msg_err = $otp_err;
            } elseif (change_user_password_direct($uid, $new_password)) {
                $msg_ok = 'Đổi mật khẩu thành công! Bạn có thể sử dụng mật khẩu mới ngay bây giờ.';
            } else {
                $msg_err = 'Không thể cập nhật mật khẩu lúc này.';
            }
        }
    }
}
disconnect_db();

ob_start();
?>
<main>
    <div class="container">
        <section class="booking-section">
            <h2>Đổi mật khẩu tài khoản</h2>
            <p style="margin-bottom:14px;color:#475569;font-size:14px;">
                Tài khoản: <strong><?= htmlspecialchars($user_session['username']) ?></strong> — Vui lòng nhập mật khẩu hiện tại, Gmail đã đăng ký và mã OTP được gửi trực tiếp về Gmail của bạn.
            </p>

            <?php if ($msg_ok): ?>
                <div class="alert alert-success"><?= htmlspecialchars($msg_ok) ?></div>
            <?php endif; ?>
            <?php if ($msg_err): ?>
                <div class="alert alert-error"><?= htmlspecialchars($msg_err) ?></div>
            <?php endif; ?>

            <form method="post" action="doi-mat-khau.php">
                <label for="current_password">Mật khẩu hiện tại:</label>
                <input type="password" id="current_password" name="current_password" placeholder="Nhập mật khẩu đang sử dụng" required>

                <label for="email">Gmail đã đăng ký:</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="tenban@gmail.com" required>

                <div class="code-request-row" style="margin:8px 0;">
                    <button type="button" class="btn-send-code" onclick="requestChangePwOtp(this)">
                        <i class="fa-solid fa-paper-plane"></i> Gửi mã OTP về Gmail đã đăng ký
                    </button>
                </div>
                <div id="chg-otp-status" class="code-status-msg"></div>

                <label for="otp_code">Mã xác nhận 6 số từ Gmail:</label>
                <input type="text" id="otp_code" name="otp_code" maxlength="6" pattern="\d{6}" placeholder="••••••" required>

                <label for="new_password">Mật khẩu mới:</label>
                <input type="password" id="new_password" name="new_password" placeholder="Ít nhất 8 ký tự gồm HOA, thường, số, ký tự đặc biệt" required>

                <label for="confirm_password">Xác nhận mật khẩu mới:</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Nhập lại mật khẩu mới" required>

                <button type="submit">Xác nhận đổi mật khẩu</button>
            </form>
            <p style="margin-top:14px;"><a href="profile.php">Quay lại Trang cá nhân</a></p>
        </section>
    </div>
</main>
<script>
function startSendOtpCooldown(btn, seconds, defaultHtml) {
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

function requestChangePwOtp(btn) {
    var defaultHtml = '<i class="fa-solid fa-paper-plane"></i> Gửi mã OTP về Gmail đã đăng ký';
    var st = document.getElementById('chg-otp-status');
    var fd = new FormData();
    fd.append('purpose', 'change_password');
    fd.append('current_password', document.getElementById('current_password').value || '');
    fd.append('current_email', document.getElementById('email').value || '');

    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang gửi mã...';

    fetch('api-user-otp.php', { method: 'POST', body: fd })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (st) st.innerText = '';
            if (res.ok) {
                if (window.showAppAlert) showAppAlert('success', 'Đã gửi mã OTP về Gmail', res.message);
                startSendOtpCooldown(btn, res.cooldown || 10, defaultHtml);
            } else if (res.cooldown_remaining) {
                if (window.showAppAlert) showAppAlert('warning', 'Vui lòng chờ gửi lại', res.error);
                startSendOtpCooldown(btn, res.cooldown_remaining, defaultHtml);
            } else {
                btn.disabled = false;
                btn.innerHTML = defaultHtml;
                if (window.showAppAlert) showAppAlert('error', 'Không thể gửi mã OTP', res.error || 'Không thể gửi mã OTP.');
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
