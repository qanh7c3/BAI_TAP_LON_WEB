<?php
require_once 'includes/auth.php';
require_once 'includes/orders.php';
require_once 'includes/mailer.php';
require_once 'includes/validators.php';

redirect_if_not_admin();

$page_title = 'Xác nhận QR & Đổi mật khẩu - Admin Doof Food';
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
            $msg_ok = $res ? 'Đã duyệt thanh toán QR #' . (int)$res['request_id'] . ' thành công!' : '';
            $msg_err = $res ? '' : $err;
        } elseif ($action === 'reject') {
            $res = reject_qr_request($token, $note, $err);
            $msg_ok = $res ? 'Đã từ chối yêu cầu QR #' . (int)$res['request_id'] . '.' : '';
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
    'order' => 'Thanh toán QR đơn hàng',
    'register_membership' => 'QR Đăng ký hạng TV',
    'upgrade_membership' => 'QR Nâng cấp hạng TV'
];

ob_start();
?>
<main>
    <div class="container">
        <?php include 'includes/admin_nav.php'; ?>

        <h2>Quản lý Yêu cầu Xác nhận QR & Đổi mật khẩu (Gmail: <code><?= htmlspecialchars(ADMIN_GMAIL) ?></code>)</h2>
        <div class="payment-alert-box">
            <strong>Cấu hình Gmail:</strong> Hiện tại <code>SMTP_ENABLED</code> đang là <code><?= SMTP_ENABLED ? 'true (Gửi SMTP trực tiếp)' : 'false (Ghi nhận vào Outbox CSDL & logs/mail_outbox.log)' ?></code> trong <code>includes/mail_config.php</code>. Khi bật <code>SMTP_ENABLED = true</code> kèm App Password Gmail, mọi yêu cầu bên dưới sẽ tự động gửi thư về <code><?= htmlspecialchars(ADMIN_GMAIL) ?></code> kèm nút duyệt nhanh.
        </div>

        <?php if ($msg_ok): ?><div class="alert alert-success"><?= htmlspecialchars($msg_ok) ?></div><?php endif; ?>
        <?php if ($msg_err): ?><div class="alert alert-error"><?= htmlspecialchars($msg_err) ?></div><?php endif; ?>

        <h3 style="margin-top:20px;">1. Yêu cầu Xác nhận Thanh toán QR (<?= count($qr_requests) ?>)</h3>
        <div class="table-responsive" style="margin-top:10px;">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Loại</th>
                        <th>Tham chiếu / Hạng</th>
                        <th>Khách hàng</th>
                        <th>Số tiền</th>
                        <th>Trạng thái</th>
                        <th>Thao tác Admin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($qr_requests)): ?>
                        <tr><td colspan="7" style="text-align:center;">Chưa có yêu cầu thanh toán QR nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($qr_requests as $qr): ?>
                            <tr>
                                <td>#<?= (int)$qr['request_id'] ?></td>
                                <td><?= htmlspecialchars($qr_type_labels[$qr['request_type']] ?? $qr['request_type']) ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($qr['reference_code'] ?: '-') ?></strong>
                                    <?php if (!empty($qr['target_rank'])): ?>
                                        <br><small>Hạng: <strong><?= htmlspecialchars($qr['target_rank']) ?></strong></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($qr['customer_name']) ?><br>
                                    <small><?= htmlspecialchars($qr['customer_phone'] ?: '-') ?> | <?= htmlspecialchars($qr['customer_email'] ?: '-') ?></small>
                                </td>
                                <td><strong><?= number_format((int)$qr['amount'], 0, ',', '.') ?>đ</strong></td>
                                <td>
                                    <?php if ($qr['status'] === 'pending'): ?>
                                        <span class="badge badge-qr">Chờ duyệt</span>
                                    <?php elseif ($qr['status'] === 'approved'): ?>
                                        <span class="badge badge-done">Đã xác nhận</span>
                                    <?php else: ?>
                                        <span class="badge badge-cancel">Từ chối</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($qr['status'] === 'pending'): ?>
                                        <form method="post" action="admin-requests.php" style="display:flex;gap:6px;flex-wrap:wrap;margin:0;">
                                            <input type="hidden" name="req_type" value="qr">
                                            <input type="hidden" name="token" value="<?= htmlspecialchars($qr['token']) ?>">
                                            <button type="submit" name="action" value="approve" style="background:#16a34a;color:#fff;border:none;padding:6px 10px;border-radius:5px;cursor:pointer;">Xác nhận tiền</button>
                                            <button type="submit" name="action" value="reject" style="background:#dc2626;color:#fff;border:none;padding:6px 10px;border-radius:5px;cursor:pointer;">Từ chối</button>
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

        <h3 style="margin-top:28px;">2. Yêu cầu Đổi mật khẩu / Quên mật khẩu (<?= count($pw_requests) ?>)</h3>
        <div class="table-responsive" style="margin-top:10px;">
            <table>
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
                                            <button type="submit" name="action" value="approve" style="background:#16a34a;color:#fff;border:none;padding:6px 10px;border-radius:5px;cursor:pointer;">Duyệt đổi MK</button>
                                            <button type="submit" name="action" value="reject" style="background:#dc2626;color:#fff;border:none;padding:6px 10px;border-radius:5px;cursor:pointer;">Từ chối</button>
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

        <h3 style="margin-top:28px;">3. Nhật ký Email gửi Admin (<code>logs/mail_outbox.log</code>)</h3>
        <div class="table-responsive" style="margin-top:10px;">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Người nhận</th>
                        <th>Tiêu đề</th>
                        <th>Trạng thái gửi</th>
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
    </div>
</main>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
