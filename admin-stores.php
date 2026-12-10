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
            $msg_ok = 'Đã chuyển cửa hàng #' . $sid . ' sang trạng thái tạm ngưng (xóa mềm)!';
        } else {
            $msg_err = 'Không thể tạm ngưng cửa hàng.';
        }
    } elseif ($action === 'restore') {
        $sid = (int)($_POST['store_id'] ?? 0);
        if ($sid > 0 && restore_store($sid)) {
            $msg_ok = 'Đã kích hoạt lại cửa hàng #' . $sid . '!';
        } else {
            $msg_err = 'Không thể khôi phục cửa hàng.';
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
            $dup_err = store_find_duplicate($store_name, $address, $p_check['value'], $e_check['value'], $action === 'edit' ? $sid : 0);
            if ($dup_err !== '') {
                $msg_err = $dup_err;
            } elseif ($action === 'add') {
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
<main class="admin-shell">
    <section class="admin-banner">
        <div>
            <h1><i class="fa-solid fa-store"></i> Quản lý Hệ thống Cửa hàng</h1>
            <p>Thêm, chỉnh sửa, bật/tắt chi nhánh hiển thị trực tiếp trên trang Cửa hàng khách hàng.</p>
        </div>
        <div class="admin-banner-actions">
            <a href="cuahang.php" class="btn-white-outline"><i class="fa-solid fa-eye"></i> Xem trang Cửa hàng</a>
        </div>
    </section>

    <?php include 'includes/admin_nav.php'; ?>

    <?php if ($msg_ok): ?><div class="alert alert-success"><?= htmlspecialchars($msg_ok) ?></div><?php endif; ?>
    <?php if ($msg_err): ?><div class="alert alert-error"><?= htmlspecialchars($msg_err) ?></div><?php endif; ?>

    <section class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fa-solid fa-circle-plus"></i> <?= $edit_store ? 'Cập nhật cửa hàng #' . (int)$edit_store['store_id'] : 'Thêm cửa hàng mới' ?></h3>
        </div>
        <form method="post" action="admin-stores.php" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;">
            <input type="hidden" name="action" value="<?= $edit_store ? 'edit' : 'add' ?>">
            <?php if ($edit_store): ?>
                <input type="hidden" name="store_id" value="<?= (int)$edit_store['store_id'] ?>">
            <?php endif; ?>

            <div>
                <label for="store_name" style="font-weight:600;display:block;margin-bottom:4px;">Tên cửa hàng (*):</label>
                <input type="text" id="store_name" name="store_name" style="width:100%;" value="<?= htmlspecialchars($edit_store['store_name'] ?? '') ?>" placeholder="VD: Cửa hàng 3 - Cầu Đất" required>
            </div>
            <div>
                <label for="address" style="font-weight:600;display:block;margin-bottom:4px;">Địa chỉ (*):</label>
                <input type="text" id="address" name="address" style="width:100%;" value="<?= htmlspecialchars($edit_store['address'] ?? '') ?>" placeholder="VD: 120 Cầu Đất, Hải Phòng" required>
            </div>
            <div>
                <label for="open_hours" style="font-weight:600;display:block;margin-bottom:4px;">Giờ mở cửa (*):</label>
                <input type="text" id="open_hours" name="open_hours" style="width:100%;" value="<?= htmlspecialchars($edit_store['open_hours'] ?? '08:00 - 22:00') ?>" required>
            </div>
            <div>
                <label for="phone" style="font-weight:600;display:block;margin-bottom:4px;">Số điện thoại / Hotline (*):</label>
                <input type="text" id="phone" name="phone" style="width:100%;" value="<?= htmlspecialchars($edit_store['phone'] ?? '') ?>" placeholder="VD: 0987654321" required>
            </div>
            <div>
                <label for="email" style="font-weight:600;display:block;margin-bottom:4px;">Gmail liên hệ (tùy chọn):</label>
                <input type="email" id="email" name="email" style="width:100%;" value="<?= htmlspecialchars($edit_store['email'] ?? '') ?>" placeholder="cuahang@gmail.com">
            </div>
            <div>
                <label for="status" style="font-weight:600;display:block;margin-bottom:4px;">Trạng thái:</label>
                <select id="status" name="status" style="width:100%;">
                    <option value="active" <?= ($edit_store['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                    <option value="inactive" <?= ($edit_store['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Tạm ngưng</option>
                </select>
            </div>

            <div style="grid-column:1 / -1;display:flex;gap:10px;margin-top:4px;">
                <button type="submit"><?= $edit_store ? 'Lưu thay đổi' : 'Thêm cửa hàng' ?></button>
                <?php if ($edit_store): ?>
                    <a href="admin-stores.php" class="btn-back">Hủy sửa</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fa-solid fa-list"></i> Danh sách chi nhánh cửa hàng (<?= count($stores) ?>)</h3>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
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
                            <td><strong>#<?= (int)$st['store_id'] ?></strong></td>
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
                                    <a href="admin-stores.php?edit_id=<?= (int)$st['store_id'] ?>" class="btn-edit-sm"><i class="fa-solid fa-pen"></i> Sửa</a>
                                    <?php if ($st['status'] === 'active'): ?>
                                        <form method="post" action="admin-stores.php" style="margin:0;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="store_id" value="<?= (int)$st['store_id'] ?>">
                                            <button type="submit" class="btn-danger-sm" onclick="return confirm('Xác nhận tạm ngưng chi nhánh này?');"><i class="fa-solid fa-ban"></i> Tạm ngưng</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="admin-stores.php" style="margin:0;">
                                            <input type="hidden" name="action" value="restore">
                                            <input type="hidden" name="store_id" value="<?= (int)$st['store_id'] ?>">
                                            <button type="submit" class="btn-success-sm"><i class="fa-solid fa-rotate-left"></i> Kích hoạt</button>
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
