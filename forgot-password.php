<?php
require_once 'includes/auth.php';
require_once 'includes/validators.php';

$page_title = 'Quên mật khẩu - Doof Food';
$msg_ok = '';
$msg_err = '';
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u_check = validate_username($_POST['username'] ?? '');
    $username = $u_check['value'];
    $e_check = validate_gmail($_POST['email'] ?? '', true);
    $email = $e_check['value'];
    $otp_code = trim((string)($_POST['otp_code'] ?? ''));
    $new_password = (string)($_POST['new_password'] ?? '');
    $confirm_password = (string)($_POST['confirm_password'] ?? '');

    if (!$u_check['valid']) {
        $msg_err = $u_check['error'];
    } elseif (!$e_check['valid']) {
        $msg_err = $e_check['error'];
    } else {
        $user_row = get_user_by_username($username);
        if (!$user_row || in_array(($user_row['status'] ?? 'active'), ['locked', 'inactive'], true)) {
            $msg_err = 'Tài khoản không tồn tại hoặc đang bị khóa.';
        } else {
            $reg_email = normalize_gmail($user_row['email'] ?? '');
            if ($reg_email === '') {
                $msg_err = 'Tài khoản này chưa cập nhật Gmail trong hệ thống nên không thể tự đặt lại mật khẩu.';
            } elseif ($email !== $reg_email) {
                $msg_err = 'Gmail bạn nhập không khớp với Gmail đã đăng ký của tài khoản này.';
            } else {
                $pw_check = validate_strong_password($new_password);
                if (!$pw_check['valid']) {
                    $msg_err = $pw_check['error'];
                } elseif ($new_password !== $confirm_password) {
                    $msg_err = 'Mật khẩu xác nhận không khớp.';
                } else {
                    $otp_err = '';
                    $uid = (int)$user_row['user_id'];
                    if (!verify_and_consume_user_otp($uid, 'forgot_password', $otp_code, $otp_err)) {
                        $msg_err = $otp_err;
                    } elseif (change_user_password_direct($uid, $new_password)) {
                        unset($_SESSION['forgot_otp_uid']);
                        $msg_ok = 'Đặt lại mật khẩu thành công cho tài khoản "' . htmlspecialchars($username) . '"! Bạn có thể <a href="login.php"><strong>đăng nhập ngay</strong></a>.';
                    } else {
                        $msg_err = 'Không thể cập nhật mật khẩu lúc này.';
                    }
                }
            }
        }
    }
    disconnect_db();
}

ob_start();
?>
<main>
    <section class="booking-section">
        <h2>Khôi phục mật khẩu</h2>
        <p style="margin-bottom:14px;color:#475569;font-size:14px;">
            Nhập đúng Tên đăng nhập và Gmail đã đăng ký để nhận mã xác nhận 6 số trực tiếp qua Gmail của bạn và đặt lại mật khẩu mới.
        </p>

        <?php if ($msg_ok): ?>
            <div class="alert alert-success"><?= $msg_ok ?></div>
        <?php endif; ?>
        <?php if ($msg_err): ?>
            <div class="alert alert-error"><?= htmlspecialchars($msg_err) ?></div>
        <?php endif; ?>

        <form method="post" action="forgot-password.php">
            <label for="username">Tên đăng nhập:</label>
            <input type="text" id="username" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="Nhập tên đăng nhập cần khôi phục" required>

            <label for="email">Gmail đã đăng ký của tài khoản:</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="VD: tenban@gmail.com" required>

            <div class="code-request-row" style="margin:8px 0;">
                <button type="button" class="btn-send-code" onclick="requestForgotOtp(this)">
                    <i class="fa-solid fa-paper-plane"></i> Gửi mã xác nhận về Gmail đã đăng ký
                </button>
            </div>
            <div id="fg-otp-status" class="code-status-msg"></div>

            <label for="otp_code">Mã code 6 số nhận từ Gmail:</label>
            <input type="text" id="fg_otp_code" name="otp_code" maxlength="6" pattern="\d{6}" placeholder="••••••" required>

            <label for="new_password">Mật khẩu mới:</label>
            <input type="password" id="new_password" name="new_password" placeholder="Tối thiểu 8 ký tự (HOA, thường, số, ký tự đặc biệt)" required>

            <label for="confirm_password">Nhập lại mật khẩu mới:</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Xác nhận mật khẩu mới" required>

            <button type="submit">Xác nhận đặt lại mật khẩu</button>
        </form>
        <p style="margin-top:14px;"><a href="login.php">Quay lại Đăng nhập</a></p>
    </section>
</main>
<script>
function startForgotCooldown(btn, seconds, defaultHtml) {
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

function requestForgotOtp(btn) {
    var defaultHtml = '<i class="fa-solid fa-paper-plane"></i> Gửi mã xác nhận về Gmail đã đăng ký';
    var st = document.getElementById('fg-otp-status');
    var fd = new FormData();
    fd.append('purpose', 'forgot_password');
    fd.append('username', document.getElementById('username').value || '');
    fd.append('email', document.getElementById('email').value || '');

    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang gửi mã...';

    fetch('api-user-otp.php', { method: 'POST', body: fd })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (st) st.innerText = '';
            if (res.ok) {
                if (window.showAppAlert) showAppAlert('success', 'Đã gửi mã OTP về Gmail', res.message);
                startForgotCooldown(btn, res.cooldown || 10, defaultHtml);
            } else if (res.cooldown_remaining) {
                if (window.showAppAlert) showAppAlert('warning', 'Vui lòng chờ gửi lại', res.error);
                startForgotCooldown(btn, res.cooldown_remaining, defaultHtml);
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
