<?php
require_once 'includes/auth.php';
require_once 'includes/stores.php';
require_once 'includes/validators.php';

redirect_if_not_admin();

$page_title = 'Quản lý cửa hàng - Admin Doof Food';
$msg_ok = '';
$msg_err = '';
$edit_store = null;

if (isset($_GET['edit_id'])) {
    $edit_store = get_store((int)$_GET['edit_id']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $sid = (int)($_POST['store_id'] ?? 0);
        if ($sid > 0 && delete_store($sid)) {
            $msg_ok = 'Đã xóa cửa hàng #' . $sid . ' thành công.';
        } else {
            $msg_err = 'Không thể xóa cửa hàng.';
        }
    } elseif ($action === 'add' || $action === 'edit') {
        $sid = (int)($_POST['store_id'] ?? 0);
        $store_name = normalize_whitespace($_POST['store_name'] ?? '');
        $address = normalize_whitespace($_POST['address'] ?? '');
        $open_hours = normalize_whitespace($_POST['open_hours'] ?? '08:00 - 22:00');
        $p_check = validate_vn_phone($_POST['phone'] ?? '', true);
        $e_check = validate_gmail($_POST['email'] ?? '', false);
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if (strlen($store_name) < 3) {
            $msg_err = 'Tên cửa hàng phải có ít nhất 3 ký tự.';
        } elseif (strlen($address) < 5) {
            $msg_err = 'Địa chỉ cửa hàng phải chi tiết (ít nhất 5 ký tự).';
        } elseif ($open_hours === '') {
            $msg_err = 'Vui lòng nhập giờ hoạt động.';
        } elseif (!$p_check['valid']) {
            $msg_err = $p_check['error'];
        } elseif (!$e_check['valid']) {
            $msg_err = $e_check['error'];
        } else {
            if ($action === 'add') {
                if (add_store($store_name, $address, $open_hours, $p_check['value'], $e_check['value'], $status)) {
                    $msg_ok = 'Đã thêm cửa hàng "' . $store_name . '" thành công!';
                } else {
                    $msg_err = 'Không thể thêm cửa hàng mới.';
                }
            } else {
                if (edit_store($sid, $store_name, $address, $open_hours, $p_check['value'], $e_check['value'], $status)) {
                    $msg_ok = 'Đã cập nhật cửa hàng #' . $sid . ' thành công!';
                    $edit_store = null;
                } else {
                    $msg_err = 'Không thể cập nhật thông tin cửa hàng.';
                }
            }
        }
        if ($action === 'edit' && $msg_err !== '') {
            $edit_store = [
                'store_id' => $sid,
                'store_name' => $store_name,
                'address' => $address,
                'open_hours' => $open_hours,
                'phone' => $_POST['phone'] ?? '',
                'email' => $_POST['email'] ?? '',
                'status' => $status
            ];
        }
    }
}

$stores = get_all_stores(false);
disconnect_db();

ob_start();
?>
<main>
    <div class="container">
        <?php include 'includes/admin_nav.php'; ?>

        <h2>Quản lý hệ thống cửa hàng (Admin)</h2>
        <?php if ($msg_ok): ?><div class="alert alert-success"><?= htmlspecialchars($msg_ok) ?></div><?php endif; ?>
        <?php if ($msg_err): ?><div class="alert alert-error"><?= htmlspecialchars($msg_err) ?></div><?php endif; ?>

        <section class="booking-section" style="margin-top:16px;">
            <h3><?= $edit_store ? 'Cập nhật cửa hàng #' . (int)$edit_store['store_id'] : 'Thêm cửa hàng mới' ?></h3>
            <form method="post" action="admin-stores.php">
                <input type="hidden" name="action" value="<?= $edit_store ? 'edit' : 'add' ?>">
                <?php if ($edit_store): ?>
                    <input type="hidden" name="store_id" value="<?= (int)$edit_store['store_id'] ?>">
                <?php endif; ?>

                <label for="store_name">Tên cửa hàng (*):</label>
                <input type="text" id="store_name" name="store_name" value="<?= htmlspecialchars($edit_store['store_name'] ?? '') ?>" placeholder="VD: Cửa hàng 3 - Doof Food Cầu Đất" required>

                <label for="address">Địa chỉ (*):</label>
                <input type="text" id="address" name="address" value="<?= htmlspecialchars($edit_store['address'] ?? '') ?>" placeholder="VD: 120 Cầu Đất, Ngô Quyền, Hải Phòng" required>

                <label for="open_hours">Giờ mở cửa (*):</label>
                <input type="text" id="open_hours" name="open_hours" value="<?= htmlspecialchars($edit_store['open_hours'] ?? '08:00 - 22:00') ?>" required>

                <label for="phone">Số điện thoại / Hotline (*):</label>
                <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($edit_store['phone'] ?? '') ?>" placeholder="VD: 0987654321" required>

                <label for="email">Gmail liên hệ (tùy chọn):</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($edit_store['email'] ?? '') ?>" placeholder="cuahang@gmail.com">

                <label for="status">Trạng thái hoạt động:</label>
                <select id="status" name="status">
                    <option value="active" <?= ($edit_store['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                    <option value="inactive" <?= ($edit_store['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Tạm ngưng</option>
                </select>

                <div style="display:flex;gap:10px;margin-top:12px;">
                    <button type="submit"><?= $edit_store ? 'Lưu thay đổi' : 'Thêm cửa hàng' ?></button>
                    <?php if ($edit_store): ?>
                        <a href="admin-stores.php" class="btn-back" style="padding:10px 16px;text-decoration:none;">Hủy sửa</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <div class="table-responsive" style="margin-top:24px;">
            <h3>Danh sách tất cả cửa hàng (<?= count($stores) ?>)</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên cửa hàng</th>
                        <th>Địa chỉ</th>
                        <th>Giờ mở cửa</th>
                        <th>Hotline</th>
                        <th>Email</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stores as $st): ?>
                        <tr>
                            <td>#<?= (int)$st['store_id'] ?></td>
                            <td><strong><?= htmlspecialchars($st['store_name']) ?></strong></td>
                            <td><?= htmlspecialchars($st['address']) ?></td>
                            <td><?= htmlspecialchars($st['open_hours']) ?></td>
                            <td><?= htmlspecialchars($st['phone']) ?></td>
                            <td><?= htmlspecialchars($st['email'] ?: '-') ?></td>
                            <td>
                                <?php if ($st['status'] === 'active'): ?>
                                    <span class="badge badge-active">Hoạt động</span>
                                <?php else: ?>
                                    <span class="badge badge-locked">Tạm ngưng</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;">
                                    <a href="admin-stores.php?edit_id=<?= (int)$st['store_id'] ?>" class="btn-edit" style="padding:6px 10px;text-decoration:none;border-radius:5px;">Sửa</a>
                                    <form method="post" action="admin-stores.php" style="margin:0;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="store_id" value="<?= (int)$st['store_id'] ?>">
                                        <button type="submit" onclick="return confirm('Xác nhận xóa cửa hàng này?');" style="background:#dc2626;color:#fff;border:none;padding:6px 10px;border-radius:5px;cursor:pointer;">Xóa</button>
                                    </form>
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
