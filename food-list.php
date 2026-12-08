<?php
require_once 'includes/auth.php';
require_once 'includes/foods.php';

redirect_if_not_admin();

$page_title = 'Quản lý món ăn - Admin Doof Food';
$q = trim((string)($_GET['q'] ?? ''));
$foods = get_filtered_foods('all', '');
disconnect_db();

$cat_labels = [
    'mon-nuoc' => 'Món nước',
    'mon-chien' => 'Món chiên',
    'do-uong' => 'Đồ uống',
    'do-an-vat' => 'Đồ ăn vặt'
];

ob_start();
?>
<main>
    <div class="container">
        <?php include 'includes/admin_nav.php'; ?>

        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:16px;">
            <h2>Quản lý danh sách món ăn (Admin)</h2>
            <a href="food-add.php" class="continue-shopping"><i class="fa-solid fa-plus"></i> Thêm món ăn mới</a>
        </div>

        <?php if (!empty($_GET['deleted'])): ?>
            <div class="alert alert-success">Đã xóa món ăn thành công!</div>
        <?php endif; ?>

        <form method="GET" action="food-list.php" style="margin: 12px 0; display:flex; gap:8px; flex-wrap:wrap;">
            <input type="text" name="q" placeholder="Tìm theo ID hoặc tên món..." value="<?= htmlspecialchars($q) ?>" style="max-width:300px;margin:0;">
            <button type="submit">Tìm</button>
            <?php if ($q !== ''): ?>
                <a href="food-list.php" class="btn-back" style="padding:8px 14px;text-decoration:none;">Xóa lọc</a>
            <?php endif; ?>
        </form>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Hình ảnh</th>
                        <th>Tên món</th>
                        <th>Danh mục</th>
                        <th>Giá cơ bản</th>
                        <th>Tùy chọn</th>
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
                    ?>
                        <tr>
                            <td>#<?= (int)$item['food_id'] ?></td>
                            <td>
                                <?php if (!empty($item['food_image'])): ?>
                                    <img src="<?= htmlspecialchars($item['food_image']) ?>" alt="" style="width:68px;height:52px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;">
                                <?php else: ?>
                                    <span style="color:#94a3b8;">Không ảnh</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($item['food_name']) ?></strong>
                                <?php if (!empty($item['food_tag'])): ?>
                                    <br><small style="color:#ea580c;"><?= htmlspecialchars($item['food_tag']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($cat_labels[$item['food_category']] ?? $item['food_category']) ?></td>
                            <td><strong><?= number_format((int)$item['food_price'], 0, ',', '.') ?>đ</strong></td>
                            <td><small><?= htmlspecialchars($item['food_options'] ?: '-') ?></small></td>
                            <td><?= htmlspecialchars($item['food_address']) ?></td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <a href="food-edit.php?id=<?= (int)$item['food_id'] ?>" class="btn-edit" style="padding:6px 10px;text-decoration:none;border-radius:5px;">Sửa</a>
                                    <form method="post" action="food-delete.php" style="margin:0;">
                                        <input type="hidden" name="id" value="<?= (int)$item['food_id'] ?>">
                                        <button type="submit" name="delete" value="1" onclick="return confirm('Bạn có chắc muốn xóa món này không?');" style="background:#dc2626;color:#fff;border:none;padding:6px 10px;border-radius:5px;cursor:pointer;">Xóa</button>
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
