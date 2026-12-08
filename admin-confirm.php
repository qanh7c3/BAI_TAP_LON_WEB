<?php
require_once 'includes/auth.php';
require_once 'includes/orders.php';

redirect_if_not_admin();

$page_title = 'Xác nhận liên kết từ Gmail Admin - Doof Food';
$type = $_GET['type'] ?? '';
$action = $_GET['action'] ?? '';
$token = trim((string)($_GET['token'] ?? ''));

$msg_ok = '';
$msg_err = '';
$err = '';

if ($token === '' || !in_array($type, ['qr', 'password'], true) || !in_array($action, ['approve', 'reject'], true)) {
    $msg_err = 'Liên kết xác nhận không hợp lệ hoặc thiếu tham số.';
} elseif ($type === 'qr') {
    if ($action === 'approve') {
        $res = approve_qr_request($token, 'Xác nhận qua liên kết Gmail Admin', $err);
        if ($res) {
            $msg_ok = 'Đã xác nhận thanh toán QR #' . (int)$res['request_id'] . ' (' . htmlspecialchars($res['reference_code']) . ') thành công!';
        } else {
            $msg_err = $err;
        }
    } else {
        $res = reject_qr_request($token, 'Từ chối qua liên kết Gmail Admin', $err);
        if ($res) {
            $msg_ok = 'Đã từ chối giao dịch QR #' . (int)$res['request_id'] . '.';
        } else {
            $msg_err = $err;
        }
    }
} elseif ($type === 'password') {
    if ($action === 'approve') {
        $res = approve_password_request($token, 'Phê duyệt qua liên kết Gmail Admin', $err);
        if ($res) {
            $msg_ok = 'Đã phê duyệt đổi mật khẩu cho tài khoản "' . htmlspecialchars($res['username']) . '".';
        } else {
            $msg_err = $err;
        }
    } else {
        $res = reject_password_request($token, 'Từ chối qua liên kết Gmail Admin', $err);
        if ($res) {
            $msg_ok = 'Đã từ chối yêu cầu đổi mật khẩu cho tài khoản "' . htmlspecialchars($res['username']) . '".';
        } else {
            $msg_err = $err;
        }
    }
}
disconnect_db();

ob_start();
?>
<main class="admin-shell">
    <section class="admin-banner">
        <div>
            <h1><i class="fa-solid fa-envelope-circle-check"></i> Xác nhận Liên kết Admin</h1>
            <p>Xử lý phê duyệt yêu cầu thanh toán hoặc đổi mật khẩu gửi qua Gmail Admin.</p>
        </div>
        <div class="admin-banner-actions">
            <a href="admin-requests.php" class="btn-white-outline"><i class="fa-solid fa-arrow-left"></i> Về Mã & Mật khẩu</a>
        </div>
    </section>

    <?php include 'includes/admin_nav.php'; ?>

    <section class="admin-card">
        <div class="admin-card-header">
            <h3>Kết quả xác nhận từ Gmail Admin</h3>
        </div>
        <?php if ($msg_ok): ?>
            <div class="alert alert-success"><?= $msg_ok ?></div>
        <?php endif; ?>
        <?php if ($msg_err): ?>
            <div class="alert alert-error"><?= htmlspecialchars($msg_err) ?></div>
        <?php endif; ?>
        <p style="margin-top:16px;">
            <a href="admin-requests.php" class="btn-primary-sm" style="padding:10px 18px;">Quay lại trang Mã xác thực & Mật khẩu</a>
        </p>
    </section>
</main>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
