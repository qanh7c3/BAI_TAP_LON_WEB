<?php
require_once 'includes/auth.php';
require_once 'includes/foods.php';

redirect_if_not_admin();

$page_title = 'Quản lý món ăn - Admin Doof Food';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fid = (int)($_POST['id'] ?? 0);
    if (!empty($_POST['toggle_avail']) && $fid > 0) {
        $target_avail = ((int)($_POST['target_avail'] ?? 0) === 1) ? 1 : 0;
        toggle_food_availability($fid, $target_avail);
        disconnect_db();
        header('Location: food-list.php?updated=1');
        exit;
    } elseif (!empty($_POST['restore_food']) && $fid > 0) {
        restore_food($fid);
        disconnect_db();
        header('Location: food-list.php?restored=1');
        exit;
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$foods = get_all_foods(false);
disconnect_db();

$cat_labels = [
    'mon-nuoc' => 'Món nước',
    'mon-chien' => 'Món chiên',
    'do-uong' => 'Đồ uống',
    'do-an-vat' => 'Đồ ăn vặt'
];

ob_start();
?>
<main class="admin-shell">
    <section class="admin-banner">
        <div>
            <h1><i class="fa-solid fa-utensils"></i> Quản lý Món ăn Thực đơn</h1>
            <p>Thêm món mới với kéo thả hình ảnh xem trước, chỉnh sửa giá và quản lý danh mục món.</p>
        </div>
        <div class="admin-banner-actions">
            <a href="food-add.php" class="btn-white-outline"><i class="fa-solid fa-plus"></i> Thêm món ăn mới</a>
        </div>
    </section>

    <?php include 'includes/admin_nav.php'; ?>

    <?php if (!empty($_GET['deleted'])): ?>
        <div class="alert alert-success">Đã chuyển món ăn sang trạng thái ngừng bán (xóa mềm)!</div>
    <?php endif; ?>
    <?php if (!empty($_GET['updated'])): ?>
        <div class="alert alert-success">Đã cập nhật trạng thái Còn món / Hết món thành công!</div>
    <?php endif; ?>
    <?php if (!empty($_GET['restored'])): ?>
        <div class="alert alert-success">Đã khôi phục món ăn trở lại thực đơn!</div>
    <?php endif; ?>

    <section class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fa-solid fa-bowl-food"></i> Danh sách món ăn (<?= count($foods) ?>)</h3>
            <a href="food-add.php" class="btn-primary-sm"><i class="fa-solid fa-plus"></i> Thêm món mới</a>
        </div>

        <form method="GET" action="food-list.php" class="admin-filter-bar">
            <input type="text" name="q" placeholder="Tìm theo ID hoặc tên món..." value="<?= htmlspecialchars($q) ?>">
            <button type="submit" class="btn-primary-sm" style="padding:9px 16px;">Tìm kiếm</button>
            <?php if ($q !== ''): ?>
                <a href="food-list.php" class="btn-outline-sm" style="padding:9px 14px;">Xóa lọc</a>
            <?php endif; ?>
        </form>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Hình ảnh</th>
                        <th>Tên món</th>
                        <th>Danh mục</th>
                        <th>Giá cơ bản</th>
                        <th>Trạng thái</th>
                        <th>Tùy chọn khẩu phần</th>
                        <th>Địa chỉ quán</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($foods as $item):
                        if ($q !== '') {
                            $ql = function_exists('mb_strtolower') ? mb_strtolower($q, 'UTF-8') : strtolower($q);
                            $nl = function_exists('mb_strtolower') ? mb_strtolower($item['food_name'], 'UTF-8') : strtolower($item['food_name']);
                            if (strpos($nl, $ql) === false && (string)$item['food_id'] !== $q) {
                                continue;
                            }
                        }
                        $is_active_food = (($item['status'] ?? 'active') === 'active');
                        $is_avail_food = ((int)($item['is_available'] ?? 1) === 1);
                    ?>
                        <tr style="<?= $is_active_food ? '' : 'opacity:0.65;background:#f8fafc;' ?>">
                            <td><strong>#<?= (int)$item['food_id'] ?></strong></td>
                            <td>
                                <?php $gal = get_food_gallery($item); ?>
                                <?php if (!empty($item['food_image'])): ?>
                                    <img src="<?= htmlspecialchars($item['food_image']) ?>" alt="" style="width:72px;height:54px;object-fit:cover;border-radius:8px;border:1px solid #e5e5e5;">
                                    <?php if (count($gal) > 1): ?>
                                        <br><small style="color:#ee4d2d;font-weight:600;"><?= count($gal) ?> ảnh</small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="color:#94a3b8;">Không ảnh</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($item['food_name']) ?></strong>
                                <?php if (!empty($item['food_tag'])): ?>
                                    <br><small style="color:#ee4d2d;font-weight:600;"><?= htmlspecialchars($item['food_tag']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge-user"><?= htmlspecialchars($cat_labels[$item['food_category']] ?? $item['food_category']) ?></span></td>
                            <td><strong style="color:#ee4d2d;"><?= number_format((int)$item['food_price'], 0, ',', '.') ?>đ</strong></td>
                            <td>
                                <?php if (!$is_active_food): ?>
                                    <span class="badge badge-locked">Ngừng bán</span>
                                <?php elseif ($is_avail_food): ?>
                                    <span class="badge badge-active">Còn món</span>
                                <?php else: ?>
                                    <span class="badge badge-cancel">Hết món</span>
                                <?php endif; ?>
                            </td>
                            <td><small><?= htmlspecialchars($item['food_options'] ?: '-') ?></small></td>
                            <td><small><?= htmlspecialchars($item['food_address']) ?></small></td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <a href="food-edit.php?id=<?= (int)$item['food_id'] ?>" class="btn-edit-sm"><i class="fa-solid fa-pen"></i> Sửa</a>
                                    <?php if ($is_active_food): ?>
                                        <form method="post" action="food-list.php" style="margin:0;">
                                            <input type="hidden" name="id" value="<?= (int)$item['food_id'] ?>">
                                            <input type="hidden" name="target_avail" value="<?= $is_avail_food ? '0' : '1' ?>">
                                            <button type="submit" name="toggle_avail" value="1" class="<?= $is_avail_food ? 'btn-outline-sm' : 'btn-success-sm' ?>"><?= $is_avail_food ? 'Đặt Hết món' : 'Đặt Còn món' ?></button>
                                        </form>
                                        <form method="post" action="food-delete.php" style="margin:0;">
                                            <input type="hidden" name="id" value="<?= (int)$item['food_id'] ?>">
                                            <button type="submit" name="delete" value="1" class="btn-danger-sm" onclick="return confirm('Xác nhận ngừng bán (xóa mềm) món này?');"><i class="fa-solid fa-ban"></i> Ngừng bán</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="food-list.php" style="margin:0;">
                                            <input type="hidden" name="id" value="<?= (int)$item['food_id'] ?>">
                                            <button type="submit" name="restore_food" value="1" class="btn-success-sm"><i class="fa-solid fa-rotate-left"></i> Khôi phục</button>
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
