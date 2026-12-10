<?php
require_once 'includes/auth.php';
require_once 'includes/validators.php';

redirect_if_not_logged_in();

$page_title = 'Trang cá nhân - Doof Food';
$user = refresh_session_user();
$uid = (int)$user['user_id'];
$msg_ok = '';
$msg_err = '';

if (!empty($_GET['updated'])) {
    $map = [
        'name' => 'Đã cập nhật họ và tên thành công!',
        'password' => 'Đã xác thực OTP và đổi mật khẩu thành công!',
        'email' => 'Đã xác thực OTP qua Gmail cũ và cập nhật Gmail mới thành công!',
        'phone' => 'Đã xác thực OTP qua Gmail và cập nhật số điện thoại mới thành công!'
    ];
    $msg_ok = $map[$_GET['updated']] ?? 'Cập nhật thông tin thành công!';
}

$pw_email_val = $user['email'] ?? '';
$new_email_val = '';
$new_phone_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_fullname') {
        $err = '';
        if (update_user_fullname_direct($uid, $_POST['fullname'] ?? '', $err)) {
            disconnect_db();
            header('Location: profile.php?updated=name');
            exit;
        }
        $msg_err = $err ?: 'Không thể cập nhật họ tên.';
    } elseif ($action === 'change_password') {
        $cur_pw = (string)($_POST['current_password'] ?? '');
        $e_check = validate_gmail($_POST['current_email'] ?? '', true);
        $pw_email_val = $e_check['value'];
        $otp_code = trim((string)($_POST['otp_code'] ?? ''));
        $new_pw = (string)($_POST['new_password'] ?? '');
        $conf_pw = (string)($_POST['confirm_password'] ?? '');
        $reg_email = normalize_gmail($user['email'] ?? '');

        if ($cur_pw === '' || !verify_user_password($uid, $cur_pw)) {
            $msg_err = 'Mật khẩu hiện tại không đúng.';
        } elseif (!$e_check['valid'] || $e_check['value'] !== $reg_email) {
            $msg_err = 'Gmail xác nhận phải khớp với Gmail đã đăng ký của tài khoản (' . ($reg_email ? mask_email_address($reg_email) : 'chưa có') . ').';
        } else {
            $pw_check = validate_strong_password($new_pw);
            if (!$pw_check['valid']) {
                $msg_err = $pw_check['error'];
            } elseif ($cur_pw === $new_pw) {
                $msg_err = 'Mật khẩu mới không được trùng với mật khẩu hiện tại.';
            } elseif ($new_pw !== $conf_pw) {
                $msg_err = 'Mật khẩu xác nhận không khớp.';
            } else {
                $otp_err = '';
                if (!verify_and_consume_user_otp($uid, 'change_password', $otp_code, $otp_err)) {
                    $msg_err = $otp_err;
                } elseif (change_user_password_direct($uid, $new_pw)) {
                    disconnect_db();
                    header('Location: profile.php?updated=password');
                    exit;
                } else {
                    $msg_err = 'Không thể cập nhật mật khẩu lúc này.';
                }
            }
        }
    } elseif ($action === 'change_email') {
        $e_check = validate_gmail($_POST['new_email'] ?? '', true);
        $new_email_val = $e_check['value'];
        $otp_code = trim((string)($_POST['otp_code'] ?? ''));
        $reg_email = normalize_gmail($user['email'] ?? '');

        if (!$e_check['valid']) {
            $msg_err = $e_check['error'];
        } elseif ($new_email_val === $reg_email) {
            $msg_err = 'Gmail mới phải khác Gmail hiện tại.';
        } elseif (($dup = user_find_duplicate('', '', $new_email_val, $uid)) !== '') {
            $msg_err = $dup;
        } else {
            $otp_err = '';
            if (!verify_and_consume_user_otp($uid, 'change_email', $otp_code, $otp_err)) {
                $msg_err = $otp_err;
            } elseif (update_user_email_direct($uid, $new_email_val, $otp_err)) {
                disconnect_db();
                header('Location: profile.php?updated=email');
                exit;
            } else {
                $msg_err = $otp_err ?: 'Không thể cập nhật Gmail mới.';
            }
        }
    } elseif ($action === 'change_phone') {
        $p_check = validate_vn_phone($_POST['new_phone'] ?? '', true);
        $new_phone_val = $p_check['value'];
        $otp_code = trim((string)($_POST['otp_code'] ?? ''));

        if (!$p_check['valid']) {
            $msg_err = $p_check['error'];
        } elseif ($new_phone_val === trim((string)($user['phone'] ?? ''))) {
            $msg_err = 'Số điện thoại mới phải khác số điện thoại hiện tại.';
        } elseif (($dup = user_find_duplicate('', $new_phone_val, '', $uid)) !== '') {
            $msg_err = $dup;
        } else {
            $otp_err = '';
            if (!verify_and_consume_user_otp($uid, 'change_phone', $otp_code, $otp_err)) {
                $msg_err = $otp_err;
            } elseif (update_user_phone_direct($uid, $new_phone_val, $otp_err)) {
                disconnect_db();
                header('Location: profile.php?updated=phone');
                exit;
            } else {
                $msg_err = $otp_err ?: 'Không thể cập nhật số điện thoại mới.';
            }
        }
    }
    $user = refresh_session_user();
}

$rank = $user['member_rank'] ?: 'Không hạng';
$cycle_label = format_billing_cycle($user['member_billing_cycle'] ?? 'monthly');
$exp_raw = $user['member_expires_at'] ?? null;
$exp_text = $exp_raw ? date('d/m/Y', strtotime($exp_raw)) : 'Không giới hạn';
disconnect_db();

ob_start();
?>
<main>
    <div class="container" style="margin-top:24px;margin-bottom:40px;max-width:980px;">
        <section class="store-banner" style="margin-bottom:22px;">
            <h1><i class="fa-solid fa-id-card"></i> TRANG CÁ NHÂN CỦA BẠN</h1>
            <p>Quản lý thông tin tài khoản và xác thực OTP trực tiếp qua Gmail đã đăng ký.</p>
        </section>

        <?php if ($msg_ok): ?>
            <div class="alert alert-success"><?= htmlspecialchars($msg_ok) ?></div>
        <?php endif; ?>
        <?php if ($msg_err): ?>
            <div class="alert alert-error"><?= htmlspecialchars($msg_err) ?></div>
        <?php endif; ?>

        <section class="admin-card" style="margin-bottom:22px;">
            <div class="admin-card-header">
                <h3><i class="fa-solid fa-user-shield"></i> Hồ sơ tài khoản</h3>
                <span class="badge <?= ($user['role'] ?? 'user') === 'admin' ? 'badge-admin' : 'badge-active' ?>">
                    <?= ($user['role'] ?? 'user') === 'admin' ? 'Quản trị viên' : 'Thành viên Doof Food' ?>
                </span>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;">
                <div style="background:#f8fafc;padding:12px 14px;border-radius:10px;border:1px solid #e2e8f0;">
                    <small style="color:#64748b;display:block;">Tên đăng nhập</small>
                    <strong><?= htmlspecialchars($user['username']) ?></strong>
                </div>
                <div style="background:#f8fafc;padding:12px 14px;border-radius:10px;border:1px solid #e2e8f0;">
                    <small style="color:#64748b;display:block;">Họ và tên</small>
                    <strong><?= htmlspecialchars($user['fullname']) ?></strong>
                </div>
                <div style="background:#f8fafc;padding:12px 14px;border-radius:10px;border:1px solid #e2e8f0;">
                    <small style="color:#64748b;display:block;">Gmail đã đăng ký</small>
                    <strong><?= htmlspecialchars($user['email'] ?: 'Chưa cập nhật') ?></strong>
                </div>
                <div style="background:#f8fafc;padding:12px 14px;border-radius:10px;border:1px solid #e2e8f0;">
                    <small style="color:#64748b;display:block;">Số điện thoại</small>
                    <strong><?= htmlspecialchars($user['phone'] ?: 'Chưa cập nhật') ?></strong>
                </div>
                <div style="background:#f8fafc;padding:12px 14px;border-radius:10px;border:1px solid #e2e8f0;">
                    <small style="color:#64748b;display:block;">Mật khẩu</small>
                    <strong style="letter-spacing:2px;">••••••••••••</strong>
                </div>
                <div style="background:#fff7ed;padding:12px 14px;border-radius:10px;border:1px solid #fed7aa;">
                    <small style="color:#9a3412;display:block;">Hạng thành viên</small>
                    <strong style="color:#ee4d2d;"><?= htmlspecialchars($rank) ?></strong>
                    <?php if ($rank !== 'Không hạng'): ?>
                        <small style="display:block;color:#475569;margin-top:2px;"><?= htmlspecialchars($cycle_label) ?> • HSD: <?= htmlspecialchars($exp_text) ?></small>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px;">
            <section class="booking-section" style="margin:0;max-width:none;">
                <h3><i class="fa-solid fa-pen"></i> Cập nhật Họ tên</h3>
                <form method="post" action="profile.php">
                    <input type="hidden" name="action" value="update_fullname">
                    <label for="prof_fullname">Họ và tên mới:</label>
                    <input type="text" id="prof_fullname" name="fullname" value="<?= htmlspecialchars($user['fullname']) ?>" required>
                    <button type="submit">Lưu họ tên</button>
                </form>
            </section>

            <section class="booking-section" style="margin:0;max-width:none;">
                <h3><i class="fa-solid fa-key"></i> Đổi mật khẩu</h3>
                <p style="font-size:13px;color:#475569;margin-bottom:10px;">
                    Yêu cầu nhập đúng mật khẩu hiện tại, Gmail đã đăng ký và mã OTP gửi về Gmail hiện tại của bạn.
                </p>
                <form method="post" action="profile.php">
                    <input type="hidden" name="action" value="change_password">
                    <label for="prof_cur_pw">Mật khẩu hiện tại:</label>
                    <input type="password" id="prof_cur_pw" name="current_password" placeholder="Nhập mật khẩu hiện tại" required>

                    <label for="prof_cur_email">Gmail đã đăng ký:</label>
                    <input type="email" id="prof_cur_email" name="current_email" value="<?= htmlspecialchars($pw_email_val) ?>" placeholder="tenban@gmail.com" required>

                    <div class="code-request-row" style="margin:8px 0;">
                        <button type="button" class="btn-send-code" onclick="sendProfileOtp('change_password', this)">
                            <i class="fa-solid fa-paper-plane"></i> Gửi mã OTP về Gmail đã đăng ký
                        </button>
                    </div>
                    <div id="otp-status-change_password" class="code-status-msg"></div>

                    <label for="prof_pw_otp">Mã xác nhận 6 số từ Gmail:</label>
                    <input type="text" id="prof_pw_otp" name="otp_code" maxlength="6" pattern="\d{6}" placeholder="••••••" required>

                    <label for="prof_new_pw">Mật khẩu mới:</label>
                    <input type="password" id="prof_new_pw" name="new_password" placeholder="Ít nhất 8 ký tự (HOA, thường, số, @#$)" required>

                    <label for="prof_conf_pw">Xác nhận mật khẩu mới:</label>
                    <input type="password" id="prof_conf_pw" name="confirm_password" placeholder="Nhập lại mật khẩu mới" required>

                    <button type="submit">Xác nhận đổi mật khẩu</button>
                </form>
            </section>

            <section class="booking-section" style="margin:0;max-width:none;">
                <h3><i class="fa-solid fa-envelope"></i> Đổi địa chỉ Gmail</h3>
                <p style="font-size:13px;color:#475569;margin-bottom:10px;">
                    Mã xác nhận bảo mật sẽ được gửi về <strong>Gmail đang đăng ký hiện tại</strong> (<?= htmlspecialchars($user['email'] ? mask_email_address($user['email']) : 'Chưa có') ?>).
                </p>
                <form method="post" action="profile.php">
                    <input type="hidden" name="action" value="change_email">
                    <label for="prof_new_email">Gmail mới:</label>
                    <input type="email" id="prof_new_email" name="new_email" value="<?= htmlspecialchars($new_email_val) ?>" placeholder="gmailmoi@gmail.com" required>

                    <div class="code-request-row" style="margin:8px 0;">
                        <button type="button" class="btn-send-code" onclick="sendProfileOtp('change_email', this)">
                            <i class="fa-solid fa-paper-plane"></i> Gửi mã OTP về Gmail hiện tại
                        </button>
                    </div>
                    <div id="otp-status-change_email" class="code-status-msg"></div>

                    <label for="prof_email_otp">Mã xác nhận 6 số từ Gmail hiện tại:</label>
                    <input type="text" id="prof_email_otp" name="otp_code" maxlength="6" pattern="\d{6}" placeholder="••••••" required>

                    <button type="submit">Xác nhận đổi Gmail</button>
                </form>
            </section>

            <section class="booking-section" style="margin:0;max-width:none;">
                <h3><i class="fa-solid fa-phone"></i> Đổi Số điện thoại</h3>
                <p style="font-size:13px;color:#475569;margin-bottom:10px;">
                    Mã xác nhận bảo mật sẽ được gửi về <strong>Gmail đang đăng ký hiện tại</strong> (<?= htmlspecialchars($user['email'] ? mask_email_address($user['email']) : 'Chưa có') ?>).
                </p>
                <form method="post" action="profile.php">
                    <input type="hidden" name="action" value="change_phone">
                    <label for="prof_new_phone">Số điện thoại mới (10 số VN):</label>
                    <input type="tel" id="prof_new_phone" name="new_phone" value="<?= htmlspecialchars($new_phone_val) ?>" placeholder="VD: 0987654321" required>

                    <div class="code-request-row" style="margin:8px 0;">
                        <button type="button" class="btn-send-code" onclick="sendProfileOtp('change_phone', this)">
                            <i class="fa-solid fa-paper-plane"></i> Gửi mã OTP về Gmail hiện tại
                        </button>
                    </div>
                    <div id="otp-status-change_phone" class="code-status-msg"></div>

                    <label for="prof_phone_otp">Mã xác nhận 6 số từ Gmail hiện tại:</label>
                    <input type="text" id="prof_phone_otp" name="otp_code" maxlength="6" pattern="\d{6}" placeholder="••••••" required>

                    <button type="submit">Xác nhận đổi số điện thoại</button>
                </form>
            </section>
        </div>
    </div>
</main>

<script>
function startOtpCooldown(btn, seconds, defaultHtml) {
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

function sendProfileOtp(purpose, btn) {
    var defaultHtml = btn.innerHTML;
    var st = document.getElementById('otp-status-' + purpose);
    var fd = new FormData();
    fd.append('purpose', purpose);

    if (purpose === 'change_password') {
        fd.append('current_password', document.getElementById('prof_cur_pw').value || '');
        fd.append('current_email', document.getElementById('prof_cur_email').value || '');
    } else if (purpose === 'change_email') {
        fd.append('new_email', document.getElementById('prof_new_email').value || '');
    } else if (purpose === 'change_phone') {
        fd.append('new_phone', document.getElementById('prof_new_phone').value || '');
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang gửi mã...';

    fetch('api-user-otp.php', { method: 'POST', body: fd })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (st) st.innerText = '';
            if (res.ok) {
                if (window.showAppAlert) showAppAlert('success', 'Đã gửi mã OTP về Gmail', res.message);
                startOtpCooldown(btn, res.cooldown || 10, defaultHtml);
            } else if (res.cooldown_remaining) {
                if (window.showAppAlert) showAppAlert('warning', 'Vui lòng chờ gửi lại', res.error);
                startOtpCooldown(btn, res.cooldown_remaining, defaultHtml);
            } else {
                btn.disabled = false;
                btn.innerHTML = defaultHtml;
                if (window.showAppAlert) showAppAlert('error', 'Không thể gửi mã OTP', res.error || 'Không thể gửi mã xác nhận.');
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
