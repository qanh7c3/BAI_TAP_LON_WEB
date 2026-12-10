<?php
require_once 'includes/auth.php';
require_once 'includes/orders.php';
require_once 'includes/mailer.php';
require_once 'includes/validators.php';

redirect_if_not_admin();

$page_title = 'Mã xác thực & Mật khẩu - Admin Doof Food';
$msg_ok = '';
$msg_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $req_type = $_POST['req_type'] ?? '';
    $action = $_POST['action'] ?? '';
    $token = trim((string)($_POST['token'] ?? ''));
    $note = normalize_whitespace($_POST['admin_note'] ?? '');

    if ($req_type === 'qr') {
        $err = '';
        if ($action === 'approve') {
            $res = approve_qr_request($token, $note, $err);
            $msg_ok = $res ? 'Đã xác nhận hoàn tất giao dịch #' . (int)$res['request_id'] . '!' : '';
            $msg_err = $res ? '' : $err;
        } elseif ($action === 'reject') {
            $res = reject_qr_request($token, $note, $err);
            $msg_ok = $res ? 'Đã hủy yêu cầu thanh toán #' . (int)$res['request_id'] . '.' : '';
            $msg_err = $res ? '' : $err;
        }
    } elseif ($req_type === 'password') {
        $err = '';
        if ($action === 'approve') {
            $res = approve_password_request($token, $note, $err);
            $msg_ok = $res ? 'Đã phê duyệt đổi mật khẩu cho tài khoản "' . $res['username'] . '"!' : '';
            $msg_err = $res ? '' : $err;
        } elseif ($action === 'reject') {
            $res = reject_password_request($token, $note, $err);
            $msg_ok = $res ? 'Đã từ chối yêu cầu đổi mật khẩu cho tài khoản "' . $res['username'] . '".' : '';
            $msg_err = $res ? '' : $err;
        }
    }
}

$qr_requests = get_qr_requests('all');
$pw_requests = get_password_requests('all');
$mail_logs = get_email_logs(30);
disconnect_db();

$qr_type_labels = [
    'order' => 'Thanh toán đơn đồ ăn',
    'register_membership' => 'Đăng ký hạng thành viên',
    'upgrade_membership' => 'Nâng cấp hạng thành viên',
    'catering_deposit' => 'Đặt cọc tiệc (30%)'
];

ob_start();
?>
<main class="admin-shell">
    <section class="admin-banner">
        <div>
            <h1><i class="fa-solid fa-key"></i> Quản lý Mã xác thực Thanh toán & Mật khẩu</h1>
            <p>Mọi mã OTP thanh toán 6 số (Tiền mặt & QR) và yêu cầu đổi mật khẩu gửi về <code><?= htmlspecialchars(ADMIN_GMAIL) ?></code> hiển thị trực tiếp tại đây.</p>
        </div>
        <div class="admin-banner-actions">
            <a href="admin-dashboard.php" class="btn-white-outline"><i class="fa-solid fa-arrow-left"></i> Về Tổng quan</a>
        </div>
    </section>

    <?php include 'includes/admin_nav.php'; ?>

    <div class="payment-alert-box">
        <strong>Trạng thái gửi Gmail:</strong> <code><?= SMTP_ENABLED ? 'SMTP Gmail đang BẬT' : 'Đang lưu trực tiếp vào bảng bên dưới & nhật ký tb_email_logs (SMTP_ENABLED = false)' ?></code>. Admin có thể đọc ngay <strong>Mã 6 số</strong> ở cột bên trái để cấp cho khách nhập xác thực thanh toán.
    </div>

    <?php if ($msg_ok): ?><div class="alert alert-success"><?= htmlspecialchars($msg_ok) ?></div><?php endif; ?>
    <?php if ($msg_err): ?><div class="alert alert-error"><?= htmlspecialchars($msg_err) ?></div><?php endif; ?>

    <section class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fa-solid fa-shield-halved"></i> 1. Yêu cầu Mã xác thực Thanh toán (<?= count($qr_requests) ?>)</h3>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Mã xác thực 6 số</th>
                        <th>Loại giao dịch & PT</th>
                        <th>Tham chiếu / Hạng</th>
                        <th>Khách hàng</th>
                        <th>Số tiền</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($qr_requests)): ?>
                        <tr><td colspan="8" style="text-align:center;">Chưa có yêu cầu thanh toán nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($qr_requests as $qr): ?>
                            <tr>
                                <td>#<?= (int)$qr['request_id'] ?></td>
                                <td>
                                    <?php if (!empty($qr['verify_code'])): ?>
                                        <span class="otp-code-pill"><?= htmlspecialchars($qr['verify_code']) ?></span>
                                        <button type="button" class="btn-copy-code" onclick="copyCode('<?= htmlspecialchars($qr['verify_code']) ?>', this)">Copy</button>
                                        <?php if (!empty($qr['expires_at'])): ?>
                                            <br><small style="color:#64748b;">HSD: <?= htmlspecialchars($qr['expires_at']) ?></small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($qr_type_labels[$qr['request_type']] ?? $qr['request_type']) ?></strong><br>
                                    <span class="badge badge-placed"><?= htmlspecialchars(format_payment_method($qr['payment_method'] ?: 'QR')) ?></span>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($qr['reference_code'] ?: '-') ?></strong>
                                    <?php if (!empty($qr['target_rank'])): ?>
                                        <br><small>Hạng: <strong style="color:#ee4d2d;"><?= htmlspecialchars($qr['target_rank']) ?></strong></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($qr['customer_name']) ?><br>
                                    <small><?= htmlspecialchars($qr['customer_phone'] ?: '-') ?> | <?= htmlspecialchars($qr['customer_email'] ?: '-') ?></small>
                                </td>
                                <td><strong style="color:#ee4d2d;"><?= number_format((int)$qr['amount'], 0, ',', '.') ?>đ</strong></td>
                                <td>
                                    <?php if ($qr['status'] === 'pending'): ?>
                                        <span class="badge badge-qr">Chờ khách nhập mã</span>
                                    <?php elseif ($qr['status'] === 'approved'): ?>
                                        <span class="badge badge-done">Đã xác thực</span>
                                    <?php elseif ($qr['status'] === 'expired'): ?>
                                        <span class="badge badge-locked">Hết hạn</span>
                                    <?php else: ?>
                                        <span class="badge badge-cancel">Đã hủy</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($qr['status'] === 'pending'): ?>
                                        <form method="post" action="admin-requests.php" style="display:flex;gap:6px;flex-wrap:wrap;margin:0;">
                                            <input type="hidden" name="req_type" value="qr">
                                            <input type="hidden" name="token" value="<?= htmlspecialchars($qr['token']) ?>">
                                            <button type="submit" name="action" value="approve" class="btn-success-sm">Duyệt</button>
                                            <button type="submit" name="action" value="reject" class="btn-danger-sm">Hủy</button>
                                        </form>
                                    <?php else: ?>
                                        <small><?= htmlspecialchars($qr['processed_at'] ?: '-') ?></small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fa-solid fa-unlock-keyhole"></i> 2. Yêu cầu Đổi mật khẩu / Quên mật khẩu (<?= count($pw_requests) ?>)</h3>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tài khoản</th>
                        <th>Gmail liên hệ</th>
                        <th>Loại</th>
                        <th>Lý do</th>
                        <th>Trạng thái</th>
                        <th>Thao tác Admin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pw_requests)): ?>
                        <tr><td colspan="7" style="text-align:center;">Chưa có yêu cầu đổi mật khẩu nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pw_requests as $pw): ?>
                            <tr>
                                <td>#<?= (int)$pw['request_id'] ?></td>
                                <td><strong><?= htmlspecialchars($pw['username']) ?></strong><br><small><?= htmlspecialchars($pw['fullname'] ?? '') ?></small></td>
                                <td><?= htmlspecialchars($pw['user_email'] ?: '-') ?></td>
                                <td><?= $pw['request_source'] === 'forgot' ? 'Quên mật khẩu' : 'Đổi mật khẩu' ?></td>
                                <td><?= htmlspecialchars($pw['reason'] ?: '-') ?></td>
                                <td>
                                    <?php if ($pw['status'] === 'pending'): ?>
                                        <span class="badge badge-qr">Chờ duyệt</span>
                                    <?php elseif ($pw['status'] === 'approved'): ?>
                                        <span class="badge badge-done">Đã duyệt</span>
                                    <?php else: ?>
                                        <span class="badge badge-cancel">Từ chối</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($pw['status'] === 'pending'): ?>
                                        <form method="post" action="admin-requests.php" style="display:flex;gap:6px;flex-wrap:wrap;margin:0;">
                                            <input type="hidden" name="req_type" value="password">
                                            <input type="hidden" name="token" value="<?= htmlspecialchars($pw['token']) ?>">
                                            <button type="submit" name="action" value="approve" class="btn-success-sm">Duyệt đổi MK</button>
                                            <button type="submit" name="action" value="reject" class="btn-danger-sm">Từ chối</button>
                                        </form>
                                    <?php else: ?>
                                        <small><?= htmlspecialchars($pw['processed_at'] ?: '-') ?></small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fa-solid fa-envelope-open-text"></i> 3. Nhật ký Email gửi Admin (<?= count($mail_logs) ?>)</h3>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Người nhận</th>
                        <th>Tiêu đề</th>
                        <th>Trạng thái</th>
                        <th>Thời gian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($mail_logs)): ?>
                        <tr><td colspan="5" style="text-align:center;">Chưa có email nào được ghi nhận.</td></tr>
                    <?php else: ?>
                        <?php foreach ($mail_logs as $ml): ?>
                            <tr>
                                <td>#<?= (int)$ml['log_id'] ?></td>
                                <td><?= htmlspecialchars($ml['to_email']) ?></td>
                                <td><?= htmlspecialchars($ml['subject']) ?></td>
                                <td><span class="badge badge-placed"><?= htmlspecialchars($ml['send_status']) ?></span></td>
                                <td><?= htmlspecialchars($ml['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<script>
function copyCode(code, btn) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(code);
    }
    var old = btn.innerText;
    btn.innerText = 'Đã chép';
    setTimeout(function() { btn.innerText = old; }, 1200);
}
</script>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
