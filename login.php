<?php
require_once 'includes/auth.php';

$page_title = 'Đăng nhập - Doof Food';
$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu';
    } else {
        $login_err = '';
        if (login($username, $password, $login_err)) {
            disconnect_db();
            header('Location: index.php');
            exit;
        } else {
            $error = $login_err ?: 'Sai tên đăng nhập hoặc mật khẩu';
        }
        disconnect_db();
    }
}

ob_start();
?>
<main>
    <section class="booking-section">
        <h2>Đăng nhập tài khoản</h2>
        <?php if (isset($_GET['registered']) && $_GET['registered'] === 'qr_pending'): ?>
            <div class="alert alert-success">Đăng ký thành công! Tài khoản tạm thời đang ở <strong>Không hạng</strong>. Yêu cầu xác nhận thanh toán QR đã được gửi tới Gmail Admin (<code>qanh7c3@gmail.com</code>); hạng sẽ được kích hoạt ngay sau khi Admin duyệt.</div>
        <?php elseif (isset($_GET['registered']) && $_GET['registered'] === 'no_payment'): ?>
            <div class="alert alert-success">Đăng ký thành công! Do bạn chưa thanh toán phí nâng hạng nên tài khoản được khởi tạo ở mức <strong>Không hạng</strong>. Vui lòng đăng nhập.</div>
        <?php elseif (!empty($_GET['registered'])): ?>
            <p style="color:green">Đăng ký thành công! Vui lòng đăng nhập.</p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p style="color:red"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form method="post" action="login.php">
            <label for="username">Tên đăng nhập:</label>
            <input type="text" id="username" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="Nhập tên đăng nhập">

            <label for="password">Mật khẩu:</label>
            <input type="password" id="password" name="password" placeholder="Nhập mật khẩu">

            <button type="submit">Đăng nhập</button>
        </form>
        <p style="margin-top:14px;">
            <a href="forgot-password.php">Quên mật khẩu?</a> |
            <a href="dangky.php">Chưa có tài khoản? Đăng ký ngay</a>
        </p>
    </section>
</main>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
