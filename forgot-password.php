<?php
require_once 'includes/auth.php';
require_once 'includes/validators.php';

$page_title = 'Quên mật khẩu - Doof Food';
$msg_ok = '';
$msg_err = '';
$username = '';
$email = '';
$reason = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u_check = validate_username($_POST['username'] ?? '');
    $username = $u_check['value'];
    $e_check = validate_gmail($_POST['email'] ?? '', true);
    $email = $e_check['value'];
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $reason = normalize_whitespace($_POST['reason'] ?? '');

    if (!$u_check['valid']) {
        $msg_err = $u_check['error'];
    } elseif (!$e_check['valid']) {
        $msg_err = $e_check['error'];
    } else {
        $pw_check = validate_strong_password($new_password);
        if (!$pw_check['valid']) {
            $msg_err = $pw_check['error'];
        } elseif ($new_password !== $confirm_password) {
            $msg_err = 'Mật khẩu xác nhận không khớp.';
        } else {
            $req_err = '';
            $res = create_password_request($username, $email, $new_password, 'forgot', $reason, $req_err);
            if ($res && $res['ok']) {
                $msg_ok = 'Yêu cầu cấp lại mật khẩu #' . $res['request_id'] . ' cho tài khoản "' . htmlspecialchars($username) . '" đã được gửi tới Gmail Admin (qanh7c3@gmail.com). Vui lòng chờ Admin xác nhận phê duyệt!';
            } else {
                $msg_err = $req_err ?: 'Không thể gửi yêu cầu khôi phục mật khẩu.';
            }
        }
    }
    disconnect_db();
}

ob_start();
?>
<main>
    <section class="booking-section">
        <h2>Yêu cầu khôi phục mật khẩu</h2>
        <p style="margin-bottom:14px;color:#475569;font-size:14px;">
            Để đảm bảo an toàn tài khoản, yêu cầu đặt lại mật khẩu sẽ được gửi về Gmail Admin (<code>qanh7c3@gmail.com</code>) để xác nhận trước khi áp dụng.
        </p>

        <?php if ($msg_ok): ?>
            <div class="alert alert-success"><?= $msg_ok ?></div>
        <?php endif; ?>
        <?php if ($msg_err): ?>
            <div class="alert alert-error"><?= htmlspecialchars($msg_err) ?></div>
        <?php endif; ?>

        <form method="post" action="forgot-password.php">
            <label for="username">Tên đăng nhập:</label>
            <input type="text" id="username" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="Nhập tên đăng nhập cần đổi mật khẩu" required>

            <label for="email">Gmail liên hệ / đã đăng ký:</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="VD: tenban@gmail.com" required>

            <label for="new_password">Mật khẩu mới mong muốn:</label>
            <input type="password" id="new_password" name="new_password" placeholder="Tối thiểu 8 ký tự (HOA, thường, số, ký tự đặc biệt)" required>

            <label for="confirm_password">Nhập lại mật khẩu mới:</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Xác nhận mật khẩu mới" required>

            <label for="reason">Lý do (tùy chọn):</label>
            <input type="text" id="reason" name="reason" value="<?= htmlspecialchars($reason) ?>" placeholder="VD: Quên mật khẩu cũ">

            <button type="submit">Gửi yêu cầu tới Admin</button>
        </form>
        <p style="margin-top:14px;"><a href="login.php">Quay lại Đăng nhập</a></p>
    </section>
</main>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
