<?php
require_once 'includes/auth.php';
require_once 'includes/validators.php';

redirect_if_not_logged_in();

$page_title = 'Đổi mật khẩu - Doof Food';
$user_session = $_SESSION['user'];
$msg_ok = '';
$msg_err = '';
$email = $user_session['email'] ?? '';
$reason = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $e_check = validate_gmail($_POST['email'] ?? '', true);
    $email = $e_check['value'];
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $reason = normalize_whitespace($_POST['reason'] ?? '');

    $db_user = get_user_by_username($user_session['username']);
    if (!$db_user || !password_verify($current_password, $db_user['password'])) {
        $msg_err = 'Mật khẩu hiện tại không chính xác.';
    } elseif (!$e_check['valid']) {
        $msg_err = $e_check['error'];
    } else {
        $pw_check = validate_strong_password($new_password);
        if (!$pw_check['valid']) {
            $msg_err = $pw_check['error'];
        } elseif ($new_password === $current_password) {
            $msg_err = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
        } elseif ($new_password !== $confirm_password) {
            $msg_err = 'Mật khẩu xác nhận không khớp.';
        } else {
            $req_err = '';
            $res = create_password_request((int)$user_session['user_id'], $email, $new_password, 'change', $reason, $req_err);
            if ($res && $res['ok']) {
                $msg_ok = 'Yêu cầu đổi mật khẩu #' . $res['request_id'] . ' đã được gửi tới Gmail Admin (qanh7c3@gmail.com). Mật khẩu mới sẽ có hiệu lực sau khi Admin xác nhận phê duyệt!';
            } else {
                $msg_err = $req_err ?: 'Không thể gửi yêu cầu đổi mật khẩu.';
            }
        }
    }
}

$my_requests = get_user_password_requests((int)$user_session['user_id']);
disconnect_db();

ob_start();
?>
<main>
    <div class="container">
        <section class="booking-section">
            <h2>Đổi mật khẩu tài khoản</h2>
            <p style="margin-bottom:14px;color:#475569;font-size:14px;">
                Tài khoản: <strong><?= htmlspecialchars($user_session['username']) ?></strong> — Yêu cầu đổi mật khẩu sẽ được gửi về Gmail Admin (<code>qanh7c3@gmail.com</code>) để phê duyệt.
            </p>

            <?php if ($msg_ok): ?>
                <div class="alert alert-success"><?= htmlspecialchars($msg_ok) ?></div>
            <?php endif; ?>
            <?php if ($msg_err): ?>
                <div class="alert alert-error"><?= htmlspecialchars($msg_err) ?></div>
            <?php endif; ?>

            <form method="post" action="doi-mat-khau.php">
                <label for="current_password">Mật khẩu hiện tại:</label>
                <input type="password" id="current_password" name="current_password" required>

                <label for="email">Gmail nhận thông báo:</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="tenban@gmail.com" required>

                <label for="new_password">Mật khẩu mới:</label>
                <input type="password" id="new_password" name="new_password" placeholder="Ít nhất 8 ký tự gồm HOA, thường, số, ký tự đặc biệt" required>

                <label for="confirm_password">Xác nhận mật khẩu mới:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>

                <label for="reason">Lý do đổi mật khẩu:</label>
                <input type="text" id="reason" name="reason" value="<?= htmlspecialchars($reason) ?>" placeholder="VD: Đổi mật khẩu định kỳ">

                <button type="submit">Gửi yêu cầu đổi mật khẩu tới Admin</button>
            </form>
        </section>

        <?php if (!empty($my_requests)): ?>
            <div style="margin-top:24px;">
                <h3>Lịch sử yêu cầu đổi mật khẩu gần đây</h3>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Mã</th>
                                <th>Loại</th>
                                <th>Lý do</th>
                                <th>Trạng thái</th>
                                <th>Ngày gửi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($my_requests as $r): ?>
                                <tr>
                                    <td>#<?= (int)$r['request_id'] ?></td>
                                    <td><?= $r['request_source'] === 'forgot' ? 'Quên mật khẩu' : 'Đổi mật khẩu' ?></td>
                                    <td><?= htmlspecialchars($r['reason'] ?: '-') ?></td>
                                    <td>
                                        <?php if ($r['status'] === 'pending'): ?>
                                            <span class="badge badge-qr">Chờ Admin duyệt</span>
                                        <?php elseif ($r['status'] === 'approved'): ?>
                                            <span class="badge badge-done">Đã duyệt</span>
                                        <?php else: ?>
                                            <span class="badge badge-cancel">Từ chối</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($r['created_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
