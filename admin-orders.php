<?php
require_once 'includes/auth.php';
require_once 'includes/orders.php';
require_once 'includes/validators.php';

redirect_if_not_admin();

$page_title = 'Quản lý đơn hàng & đặt tiệc - Admin Doof Food';
$msg_ok = '';
$msg_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $oid = (int)($_POST['order_id'] ?? 0);
    $new_status = trim((string)($_POST['new_status'] ?? ''));
    if ($oid > 0 && update_order_status($oid, $new_status)) {
        $msg_ok = 'Đã cập nhật trạng thái đơn hàng #' . $oid . ' thành "' . $new_status . '".';
    } else {
        $msg_err = 'Không thể cập nhật trạng thái đơn hàng.';
    }
}

$status_filter = trim((string)($_GET['status'] ?? 'all'));
$search = trim((string)($_GET['q'] ?? ''));
$orders = get_all_orders($status_filter, $search);
foreach ($orders as &$o) {
    $o['items'] = get_order_items((int)$o['order_id']);
}
unset($o);
$caterings = get_all_catering();
$statuses = get_allowed_order_statuses();
disconnect_db();

ob_start();
?>
<main>
    <div class="container">
        <?php include 'includes/admin_nav.php'; ?>

        <h2>Quản lý Đơn hàng & Yêu cầu Đặt tiệc (Admin)</h2>
        <?php if ($msg_ok): ?><div class="alert alert-success"><?= htmlspecialchars($msg_ok) ?></div><?php endif; ?>
        <?php if ($msg_err): ?><div class="alert alert-error"><?= htmlspecialchars($msg_err) ?></div><?php endif; ?>

        <form method="get" action="admin-orders.php" style="display:flex;gap:10px;flex-wrap:wrap;margin:14px 0;">
            <select name="status" style="max-width:220px;margin:0;">
                <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>-- Tất cả trạng thái --</option>
                <?php foreach ($statuses as $st): ?>
                    <option value="<?= htmlspecialchars($st) ?>" <?= $status_filter === $st ? 'selected' : '' ?>><?= htmlspecialchars($st) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Tìm mã đơn, tên khách, SĐT..." style="max-width:260px;margin:0;">
            <button type="submit">Lọc đơn hàng</button>
            <a href="admin-orders.php" class="btn-back" style="padding:8px 14px;text-decoration:none;">Đặt lại</a>
        </form>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Chi tiết món</th>
                        <th>Thanh toán / Tổng</th>
                        <th>Trạng thái hiện tại</th>
                        <th>Cập nhật trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="6" style="text-align:center;">Không tìm thấy đơn hàng nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td>
                                    <strong>#<?= htmlspecialchars($o['order_code']) ?></strong><br>
                                    <small><?= htmlspecialchars($o['created_at']) ?></small>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($o['customer_name']) ?></strong><br>
                                    <small><?= htmlspecialchars($o['customer_phone']) ?></small><br>
                                    <small><?= htmlspecialchars($o['customer_address']) ?></small>
                                    <?php if (!empty($o['order_note'])): ?>
                                        <br><small style="color:#64748b;">Ghi chú: <?= htmlspecialchars($o['order_note']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php foreach ($o['items'] as $it): ?>
                                        <div style="font-size:13px;">
                                            • <?= htmlspecialchars($it['food_name']) ?> (<?= htmlspecialchars($it['food_option']) ?>) x<?= (int)$it['quantity'] ?>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <strong><?= number_format((int)$o['total_amount'], 0, ',', '.') ?>đ</strong><br>
                                    <small>PT: <?= htmlspecialchars($o['payment_method']) ?></small>
                                    <?php if ((int)$o['discount_amount'] > 0): ?>
                                        <br><small style="color:#16a34a;">Giảm: -<?= number_format((int)$o['discount_amount'], 0, ',', '.') ?>đ</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= get_order_badge_class($o['order_status']) ?>"><?= htmlspecialchars($o['order_status']) ?></span>
                                </td>
                                <td>
                                    <form method="post" action="admin-orders.php" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin:0;">
                                        <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
                                        <select name="new_status" style="margin:0;padding:6px;font-size:13px;">
                                            <?php foreach ($statuses as $st): ?>
                                                <option value="<?= htmlspecialchars($st) ?>" <?= $o['order_status'] === $st ? 'selected' : '' ?>><?= htmlspecialchars($st) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" name="update_status" value="1" style="padding:6px 10px;font-size:13px;">Lưu</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h3 style="margin-top:32px;">Danh sách Yêu cầu đặt tiệc (<?= count($caterings) ?>)</h3>
        <div class="table-responsive" style="margin-top:10px;">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Khách hàng</th>
                        <th>SĐT</th>
                        <th>Loại tiệc</th>
                        <th>Số suất</th>
                        <th>Ngày phục vụ</th>
                        <th>Địa điểm</th>
                        <th>Ghi chú</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($caterings as $c): ?>
                        <tr>
                            <td>#<?= (int)$c['catering_id'] ?></td>
                            <td><?= htmlspecialchars($c['fullname']) ?></td>
                            <td><?= htmlspecialchars($c['phone']) ?></td>
                            <td><?= htmlspecialchars($c['service_type']) ?></td>
                            <td><?= (int)$c['meal_quantity'] ?></td>
                            <td><?= htmlspecialchars($c['serve_date']) ?></td>
                            <td><?= htmlspecialchars($c['location']) ?></td>
                            <td><?= htmlspecialchars($c['note'] ?: '-') ?></td>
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
