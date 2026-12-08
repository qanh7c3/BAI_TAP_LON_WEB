<?php
require_once 'includes/auth.php';
require_once 'includes/validators.php';

redirect_if_not_admin();

$page_title = 'Quản lý tài khoản - Admin Doof Food';
$msg_ok = '';
$msg_err = '';
$edit_user = null;

if (isset($_GET['edit_id'])) {
    $edit_user = get_user_by_id((int)$_GET['edit_id']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $uid = (int)($_POST['user_id'] ?? 0);

    if ($action === 'update_user' && $uid > 0) {
        $n_check = validate_fullname($_POST['fullname'] ?? '');
        $raw_phone = trim((string)($_POST['phone'] ?? ''));
        $p_check = ($raw_phone === '') ? ['valid' => true, 'value' => '', 'error' => ''] : validate_vn_phone($raw_phone, true);
        $e_check = validate_gmail($_POST['email'] ?? '', false);
        $member_rank = $_POST['member_rank'] ?? 'Không hạng';
        $role = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
        $status = ($_POST['status'] ?? 'active') === 'locked' ? 'locked' : 'active';

        if ($uid === (int)$_SESSION['user']['user_id']) {
            $role = 'admin';
            $status = 'active';
        }

        if (!$n_check['valid']) {
            $msg_err = $n_check['error'];
        } elseif (!$p_check['valid']) {
            $msg_err = $p_check['error'];
        } elseif (!$e_check['valid']) {
            $msg_err = $e_check['error'];
        } elseif (admin_update_user($uid, $n_check['value'], $p_check['value'], $e_check['value'], $member_rank, $role, $status)) {
            $msg_ok = 'Đã cập nhật tài khoản #' . $uid . ' thành công!';
            $edit_user = null;
        } else {
            $msg_err = 'Không thể cập nhật tài khoản.';
        }
    } elseif ($action === 'reset_password' && $uid > 0) {
        $new_pw = $_POST['new_password'] ?? '';
        $pw_check = validate_strong_password($new_pw);
        if (!$pw_check['valid']) {
            $msg_err = $pw_check['error'];
        } elseif (admin_reset_user_password($uid, $new_pw)) {
            $msg_ok = 'Đã đặt lại mật khẩu mạnh mới cho tài khoản #' . $uid . '.';
        } else {
            $msg_err = 'Không thể đặt lại mật khẩu.';
        }
    } elseif ($action === 'delete_user' && $uid > 0) {
        $del_err = '';
        if (admin_delete_user($uid, $del_err)) {
            $msg_ok = 'Đã xóa tài khoản #' . $uid . '.';
        } else {
            $msg_err = $del_err ?: 'Không thể xóa tài khoản.';
        }
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$users = get_all_users($q);
$ranks = get_allowed_ranks();
disconnect_db();

ob_start();
?>
<main>
    <div class="container">
        <?php include 'includes/admin_nav.php'; ?>

        <h2>Quản lý Tài khoản Người dùng (Admin)</h2>
        <?php if ($msg_ok): ?><div class="alert alert-success"><?= htmlspecialchars($msg_ok) ?></div><?php endif; ?>
        <?php if ($msg_err): ?><div class="alert alert-error"><?= htmlspecialchars($msg_err) ?></div><?php endif; ?>

        <?php if ($edit_user): ?>
            <section class="booking-section" style="margin-bottom:24px;">
                <h3>Chỉnh sửa tài khoản: <?= htmlspecialchars($edit_user['username']) ?> (#<?= (int)$edit_user['user_id'] ?>)</h3>
                <form method="post" action="admin-users.php">
                    <input type="hidden" name="action" value="update_user">
                    <input type="hidden" name="user_id" value="<?= (int)$edit_user['user_id'] ?>">

                    <label>Họ và tên (*):</label>
                    <input type="text" name="fullname" value="<?= htmlspecialchars($edit_user['fullname']) ?>" required>

                    <label>Số điện thoại:</label>
                    <input type="text" name="phone" value="<?= htmlspecialchars($edit_user['phone']) ?>" placeholder="0987654321">

                    <label>Gmail:</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($edit_user['email']) ?>" placeholder="tenban@gmail.com">

                    <label>Hạng thành viên:</label>
                    <select name="member_rank">
                        <?php foreach ($ranks as $r): ?>
                            <option value="<?= htmlspecialchars($r) ?>" <?= ($edit_user['member_rank'] ?: 'Không hạng') === $r ? 'selected' : '' ?>><?= htmlspecialchars($r) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label>Vai trò:</label>
                    <select name="role">
                        <option value="user" <?= $edit_user['role'] !== 'admin' ? 'selected' : '' ?>>Khách hàng (user)</option>
                        <option value="admin" <?= $edit_user['role'] === 'admin' ? 'selected' : '' ?>>Quản trị viên (admin)</option>
                    </select>

                    <label>Trạng thái:</label>
                    <select name="status">
                        <option value="active" <?= ($edit_user['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang hoạt động (active)</option>
                        <option value="locked" <?= ($edit_user['status'] ?? '') === 'locked' ? 'selected' : '' ?>>Đã khóa (locked)</option>
                    </select>

                    <div style="display:flex;gap:10px;margin-top:12px;">
                        <button type="submit">Lưu thay đổi</button>
                        <a href="admin-users.php" class="btn-back" style="padding:10px 16px;text-decoration:none;">Hủy</a>
                    </div>
                </form>

                <hr style="margin:20px 0;">
                <h4>Đặt lại mật khẩu trực tiếp (Admin)</h4>
                <form method="post" action="admin-users.php" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="user_id" value="<?= (int)$edit_user['user_id'] ?>">
                    <input type="password" name="new_password" placeholder="Mật khẩu mạnh mới (>=8 ký tự, HOA, thường, số, @)" style="flex:1;min-width:250px;margin:0;" required>
                    <button type="submit">Đổi mật khẩu ngay</button>
                </form>
            </section>
        <?php endif; ?>

        <form method="get" action="admin-users.php" style="display:flex;gap:10px;margin:14px 0;flex-wrap:wrap;">
            <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Tìm username, họ tên, SĐT, Gmail..." style="max-width:300px;margin:0;">
            <button type="submit">Tìm kiếm</button>
            <?php if ($q !== ''): ?><a href="admin-users.php" class="btn-back" style="padding:8px 14px;text-decoration:none;">Xóa lọc</a><?php endif; ?>
        </form>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Họ và tên</th>
                        <th>Liên hệ</th>
                        <th>Hạng TV</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>#<?= (int)$u['user_id'] ?></td>
                            <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                            <td><?= htmlspecialchars($u['fullname']) ?></td>
                            <td>
                                <small>SĐT: <?= htmlspecialchars($u['phone'] ?: '-') ?></small><br>
                                <small>Mail: <?= htmlspecialchars($u['email'] ?: '-') ?></small>
                            </td>
                            <td><strong><?= htmlspecialchars($u['member_rank'] ?: 'Không hạng') ?></strong></td>
                            <td>
                                <span class="badge <?= $u['role'] === 'admin' ? 'badge-admin' : 'badge-user' ?>">
                                    <?= htmlspecialchars($u['role']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= ($u['status'] ?? 'active') === 'locked' ? 'badge-locked' : 'badge-active' ?>">
                                    <?= ($u['status'] ?? 'active') === 'locked' ? 'Đã khóa' : 'Hoạt động' ?>
                                </span>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <a href="admin-users.php?edit_id=<?= (int)$u['user_id'] ?>" class="btn-edit" style="padding:6px 10px;text-decoration:none;border-radius:5px;">Sửa</a>
                                    <?php if ((int)$u['user_id'] !== (int)$_SESSION['user']['user_id']): ?>
                                        <form method="post" action="admin-users.php" style="margin:0;">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                                            <button type="submit" onclick="return confirm('Xóa tài khoản này?');" style="background:#dc2626;color:#fff;border:none;padding:6px 10px;border-radius:5px;cursor:pointer;">Xóa</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
