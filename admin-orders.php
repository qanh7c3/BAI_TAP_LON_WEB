<?php
require_once 'includes/auth.php';
require_once 'includes/orders.php';
require_once 'includes/validators.php';

redirect_if_not_admin();

$page_title = 'Quản lý Đơn hàng & Đặt tiệc - Admin Doof Food';
$msg_ok = '';
$msg_err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $oid = (int)($_POST['order_id'] ?? 0);
        $new_status = trim((string)($_POST['new_status'] ?? ''));
        $upd_err = '';
        if ($oid > 0 && update_order_status($oid, $new_status, $upd_err)) {
            $msg_ok = 'Đã cập nhật trạng thái đơn đồ ăn #' . $oid . ' thành "' . $new_status . '".';
        } else {
            $msg_err = $upd_err ?: 'Không thể cập nhật trạng thái đơn đồ ăn.';
        }
    } elseif (isset($_POST['update_catering_status'])) {
        $cid = (int)($_POST['catering_id'] ?? 0);
        $new_c_status = trim((string)($_POST['new_catering_status'] ?? ''));
        $upd_err = '';
        if ($cid > 0 && update_catering_status($cid, $new_c_status, $upd_err)) {
            $msg_ok = 'Đã cập nhật trạng thái đơn đặt tiệc #' . $cid . ' thành "' . $new_c_status . '".';
        } else {
            $msg_err = $upd_err ?: 'Không thể cập nhật trạng thái đơn đặt tiệc.';
        }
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
$cat_statuses = get_allowed_catering_statuses();
$service_labels = get_catering_service_labels();
disconnect_db();

ob_start();
?>
<main class="admin-shell">
    <section class="admin-banner">
        <div>
            <h1><i class="fa-solid fa-box-open"></i> Quản lý Đơn hàng & Đặt tiệc</h1>
            <p>Cập nhật tiến trình giao hàng (Đã đặt → Đang chuẩn bị → Đang giao → Hoàn thành) và theo dõi tiền đặt cọc 30% của đơn đặt tiệc.</p>
        </div>
        <div class="admin-banner-actions">
            <a href="admin-dashboard.php" class="btn-white-outline"><i class="fa-solid fa-arrow-left"></i> Về Tổng quan</a>
        </div>
    </section>

    <?php include 'includes/admin_nav.php'; ?>

    <?php if ($msg_ok): ?><div class="alert alert-success"><?= htmlspecialchars($msg_ok) ?></div><?php endif; ?>
    <?php if ($msg_err): ?><div class="alert alert-error"><?= htmlspecialchars($msg_err) ?></div><?php endif; ?>

    <section class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fa-solid fa-motorcycle"></i> Đơn hàng đồ ăn (<?= count($orders) ?>)</h3>
        </div>

        <form method="get" action="admin-orders.php" class="admin-filter-bar">
            <select name="status">
                <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>-- Tất cả trạng thái --</option>
                <?php foreach ($statuses as $st): ?>
                    <option value="<?= htmlspecialchars($st) ?>" <?= $status_filter === $st ? 'selected' : '' ?>><?= htmlspecialchars($st) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Tìm mã đơn, tên khách, SĐT...">
            <button type="submit" class="btn-primary-sm" style="padding:9px 16px;">Lọc đơn hàng</button>
            <a href="admin-orders.php" class="btn-outline-sm" style="padding:9px 14px;">Đặt lại</a>
        </form>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Chi tiết món</th>
                        <th>Thanh toán / Tổng</th>
                        <th>Trạng thái</th>
                        <th>Cập nhật</th>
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
                                    <small style="color:#64748b;"><?= htmlspecialchars($o['created_at']) ?></small>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($o['customer_name']) ?></strong><br>
                                    <small><?= htmlspecialchars($o['customer_phone']) ?></small><br>
                                    <small style="color:#64748b;"><?= htmlspecialchars($o['customer_address']) ?></small>
                                    <?php if (!empty($o['order_note'])): ?>
                                        <br><small style="color:#b45309;">Ghi chú: <?= htmlspecialchars($o['order_note']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php foreach ($o['items'] as $it): ?>
                                        <div style="font-size:13px;">
                                            • <?= htmlspecialchars($it['food_name']) ?> (<?= htmlspecialchars($it['food_option']) ?>) × <?= (int)$it['quantity'] ?>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <strong style="color:#ee4d2d;"><?= number_format((int)$o['total_amount'], 0, ',', '.') ?>đ</strong><br>
                                    <small>PT: <?= htmlspecialchars(format_payment_method($o['payment_method'])) ?></small>
                                    <br><small>Ship: <?= ((int)($o['shipping_fee'] ?? 0) === 0) ? 'Miễn phí' : number_format((int)$o['shipping_fee'], 0, ',', '.') . 'đ' ?></small>
                                    <?php if ((int)$o['discount_amount'] > 0): ?>
                                        <br><small style="color:#16a34a;">Giảm: -<?= number_format((int)$o['discount_amount'], 0, ',', '.') ?>đ</small>
                                    <?php endif; ?>
                                    <br><small style="color:#0284c7;"><?= htmlspecialchars(format_order_eta_text($o)) ?></small>
                                </td>
                                <td>
                                    <span class="badge <?= get_order_badge_class($o['order_status']) ?>"><?= htmlspecialchars($o['order_status']) ?></span>
                                </td>
                                <td>
                                    <?php $next_opts = get_next_order_statuses($o['order_status']); ?>
                                    <?php if (count($next_opts) <= 1): ?>
                                        <span class="badge badge-user" style="background:#f1f5f9;color:#64748b;">Đã khóa (trạng thái cuối)</span>
                                    <?php else: ?>
                                        <form method="post" action="admin-orders.php" style="display:flex;gap:6px;align-items:center;margin:0;">
                                            <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
                                            <select name="new_status" style="padding:6px 8px;font-size:13px;">
                                                <?php foreach ($next_opts as $st): ?>
                                                    <option value="<?= htmlspecialchars($st) ?>" <?= $o['order_status'] === $st ? 'selected' : '' ?>><?= htmlspecialchars($st) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" name="update_status" value="1" class="btn-primary-sm">Lưu</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-card" id="catering-sec">
        <div class="admin-card-header">
            <h3><i class="fa-solid fa-champagne-glasses"></i> Quản lý Đơn đặt tiệc & Đặt cọc (<?= count($caterings) ?>)</h3>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Mã tiệc</th>
                        <th>Khách đặt</th>
                        <th>Dịch vụ & Suất</th>
                        <th>Ngày & Địa điểm</th>
                        <th>Tổng dự kiến / Đã cọc</th>
                        <th>Trạng thái</th>
                        <th>Cập nhật</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($caterings)): ?>
                        <tr><td colspan="7" style="text-align:center;">Chưa có đơn đặt tiệc nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($caterings as $c): ?>
                            <tr>
                                <td><strong>#<?= htmlspecialchars($c['catering_code'] ?: ('TC' . str_pad((string)$c['catering_id'], 6, '0', STR_PAD_LEFT))) ?></strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($c['fullname']) ?></strong><br>
                                    <small><?= htmlspecialchars($c['phone']) ?></small>
                                </td>
                                <td>
                                    <?= htmlspecialchars($service_labels[$c['service_type']] ?? $c['service_type']) ?><br>
                                    <strong><?= (int)$c['meal_quantity'] ?> phần/suất</strong>
                                    <?php $c_items = get_catering_selected_items($c); if (!empty($c_items)): ?>
                                        <ul style="margin:4px 0 0 16px;font-size:12px;color:#475569;padding:0;">
                                            <?php foreach ($c_items as $ci): ?>
                                                <li><?= htmlspecialchars($ci['food_name']) ?> × <?= (int)$ci['quantity'] ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($c['serve_date']) ?> <?= htmlspecialchars($c['serve_time'] ?? '') ?></strong><br>
                                    <small><?= htmlspecialchars($c['location']) ?></small>
                                    <?php if (!empty($c['note'])): ?>
                                        <br><small style="color:#64748b;">Ghi chú: <?= htmlspecialchars($c['note']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    Tổng: <?= number_format((int)$c['estimated_total'], 0, ',', '.') ?>đ
                                    <?php if ((int)($c['discount_amount'] ?? 0) > 0): ?>
                                        <br><small style="color:#16a34a;">Giảm TV: -<?= number_format((int)$c['discount_amount'], 0, ',', '.') ?>đ</small>
                                    <?php endif; ?>
                                    <br>Cọc 30%: <strong style="color:#16a34a;"><?= number_format((int)$c['deposit_amount'], 0, ',', '.') ?>đ</strong>
                                    <br><small><?= htmlspecialchars(format_payment_method($c['payment_method'] ?: 'QR')) ?></small>
                                </td>
                                <td>
                                    <span class="badge <?= get_catering_badge_class($c['catering_status']) ?>"><?= htmlspecialchars($c['catering_status']) ?></span>
                                </td>
                                <td>
                                    <?php $next_c_opts = get_next_catering_statuses($c['catering_status']); ?>
                                    <?php if (count($next_c_opts) <= 1): ?>
                                        <span class="badge badge-user" style="background:#f1f5f9;color:#64748b;">Đã khóa (trạng thái cuối)</span>
                                    <?php else: ?>
                                        <form method="post" action="admin-orders.php#catering-sec" style="display:flex;gap:6px;align-items:center;margin:0;">
                                            <input type="hidden" name="catering_id" value="<?= (int)$c['catering_id'] ?>">
                                            <select name="new_catering_status" style="padding:6px 8px;font-size:13px;">
                                                <?php foreach ($next_c_opts as $cst): ?>
                                                    <option value="<?= htmlspecialchars($cst) ?>" <?= $c['catering_status'] === $cst ? 'selected' : '' ?>><?= htmlspecialchars($cst) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" name="update_catering_status" value="1" class="btn-primary-sm">Lưu</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
