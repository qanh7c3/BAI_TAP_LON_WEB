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
        $raw_status = $_POST['status'] ?? 'active';
        $status = in_array($raw_status, ['active', 'locked', 'inactive'], true) ? $raw_status : 'active';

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
        } elseif (($dup_err = user_find_duplicate('', $p_check['value'], $e_check['value'], $uid)) !== '') {
            $msg_err = $dup_err;
        } elseif (admin_update_user($uid, $n_check['value'], $p_check['value'], $e_check['value'], $member_rank, $role, $status)) {
            $msg_ok = 'Đã cập nhật tài khoản #' . $uid . ' thành công!';
            $edit_user = null;
        } else {
            $msg_err = 'Không thể cập nhật tài khoản.';
        }
        if ($msg_err !== '') {
            $edit_user = get_user_by_id($uid);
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
            $msg_ok = 'Đã vô hiệu hóa tài khoản #' . $uid . ' (xóa mềm)!';
        } else {
            $msg_err = $del_err ?: 'Không thể vô hiệu hóa tài khoản.';
        }
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$users = get_all_users($q);
$ranks = get_allowed_ranks();
disconnect_db();

ob_start();
?>
<main class="admin-shell">
    <section class="admin-banner">
        <div>
            <h1><i class="fa-solid fa-users-gear"></i> Quản lý Tài khoản Người dùng</h1>
            <p>Phân quyền Admin/Khách hàng, chỉnh hạng thành viên, khóa/mở khóa tài khoản và đặt lại mật khẩu.</p>
        </div>
        <div class="admin-banner-actions">
            <a href="admin-dashboard.php" class="btn-white-outline"><i class="fa-solid fa-arrow-left"></i> Về Tổng quan</a>
        </div>
    </section>

    <?php include 'includes/admin_nav.php'; ?>

    <?php if ($msg_ok): ?><div class="alert alert-success"><?= htmlspecialchars($msg_ok) ?></div><?php endif; ?>
    <?php if ($msg_err): ?><div class="alert alert-error"><?= htmlspecialchars($msg_err) ?></div><?php endif; ?>

    <?php if ($edit_user): ?>
        <section class="admin-card">
            <div class="admin-card-header">
                <h3><i class="fa-solid fa-user-pen"></i> Chỉnh sửa tài khoản: <?= htmlspecialchars($edit_user['username']) ?> (#<?= (int)$edit_user['user_id'] ?>)</h3>
                <a href="admin-users.php" class="btn-outline-sm">Đóng</a>
            </div>
            <form method="post" action="admin-users.php" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="user_id" value="<?= (int)$edit_user['user_id'] ?>">

                <div>
                    <label style="font-weight:600;display:block;margin-bottom:4px;">Họ và tên (*):</label>
                    <input type="text" name="fullname" style="width:100%;" value="<?= htmlspecialchars($edit_user['fullname']) ?>" required>
                </div>
                <div>
                    <label style="font-weight:600;display:block;margin-bottom:4px;">Số điện thoại:</label>
                    <input type="text" name="phone" style="width:100%;" value="<?= htmlspecialchars($edit_user['phone']) ?>" placeholder="0987654321">
                </div>
                <div>
                    <label style="font-weight:600;display:block;margin-bottom:4px;">Gmail:</label>
                    <input type="email" name="email" style="width:100%;" value="<?= htmlspecialchars($edit_user['email']) ?>" placeholder="tenban@gmail.com">
                </div>
                <div>
                    <label style="font-weight:600;display:block;margin-bottom:4px;">Hạng thành viên:</label>
                    <select name="member_rank" style="width:100%;">
                        <?php foreach ($ranks as $r): ?>
                            <option value="<?= htmlspecialchars($r) ?>" <?= ($edit_user['member_rank'] ?: 'Không hạng') === $r ? 'selected' : '' ?>><?= htmlspecialchars($r) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label style="font-weight:600;display:block;margin-bottom:4px;">Vai trò:</label>
                    <select name="role" style="width:100%;">
                        <option value="user" <?= $edit_user['role'] !== 'admin' ? 'selected' : '' ?>>Khách hàng (user)</option>
                        <option value="admin" <?= $edit_user['role'] === 'admin' ? 'selected' : '' ?>>Quản trị viên (admin)</option>
                    </select>
                </div>
                <div>
                    <label style="font-weight:600;display:block;margin-bottom:4px;">Trạng thái:</label>
                    <select name="status" style="width:100%;">
                        <option value="active" <?= ($edit_user['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang hoạt động (active)</option>
                        <option value="locked" <?= ($edit_user['status'] ?? '') === 'locked' ? 'selected' : '' ?>>Đã khóa (locked)</option>
                        <option value="inactive" <?= ($edit_user['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Ngừng hoạt động (inactive)</option>
                    </select>
                </div>
                <div style="grid-column:1 / -1;display:flex;gap:10px;">
                    <button type="submit">Lưu thay đổi</button>
                    <a href="admin-users.php" class="btn-back">Hủy</a>
                </div>
            </form>

            <hr style="margin:18px 0;">
            <h4 style="margin-bottom:8px;">Đặt lại mật khẩu trực tiếp (Admin)</h4>
            <form method="post" action="admin-users.php" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" value="<?= (int)$edit_user['user_id'] ?>">
                <input type="password" name="new_password" placeholder="Mật khẩu mạnh mới (>=8 ký tự, HOA, thường, số, @)" style="flex:1;min-width:250px;" required>
                <button type="submit">Đổi mật khẩu ngay</button>
            </form>
        </section>
    <?php endif; ?>

    <section class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fa-solid fa-users"></i> Danh sách tài khoản (<?= count($users) ?>)</h3>
        </div>

        <form method="get" action="admin-users.php" class="admin-filter-bar">
            <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Tìm username, họ tên, SĐT, Gmail...">
            <button type="submit" class="btn-primary-sm" style="padding:9px 16px;">Tìm kiếm</button>
            <?php if ($q !== ''): ?><a href="admin-users.php" class="btn-outline-sm" style="padding:9px 14px;">Xóa lọc</a><?php endif; ?>
        </form>

        <div class="table-responsive">
            <table class="admin-table">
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
                            <td><strong>#<?= (int)$u['user_id'] ?></strong></td>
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
                                <?php $ust = $u['status'] ?? 'active'; ?>
                                <span class="badge <?= $ust === 'locked' ? 'badge-locked' : ($ust === 'inactive' ? 'badge-cancel' : 'badge-active') ?>">
                                    <?= $ust === 'locked' ? 'Đã khóa' : ($ust === 'inactive' ? 'Ngừng hoạt động' : 'Hoạt động') ?>
                                </span>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <a href="admin-users.php?edit_id=<?= (int)$u['user_id'] ?>" class="btn-edit-sm"><i class="fa-solid fa-pen"></i> Sửa</a>
                                    <?php if ((int)$u['user_id'] !== (int)$_SESSION['user']['user_id'] && ($u['status'] ?? 'active') !== 'inactive'): ?>
                                        <form method="post" action="admin-users.php" style="margin:0;">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                                            <button type="submit" class="btn-danger-sm" onclick="return confirm('Vô hiệu hóa (xóa mềm) tài khoản này?');"><i class="fa-solid fa-user-slash"></i> Vô hiệu hóa</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
