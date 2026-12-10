<?php
require_once 'includes/auth.php';
require_once 'includes/foods.php';
require_once 'includes/validators.php';
require_once 'includes/food_form_helpers.php';

redirect_if_not_admin();

$page_title = 'Cập nhật món ăn - Admin Doof Food';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$food = $id > 0 ? get_food($id) : null;
if (!$food) {
    disconnect_db();
    header('Location: food-list.php');
    exit;
}

$errors = [];
$data = $food;
$initial_gallery = get_food_gallery($food);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['food_name'] = normalize_whitespace($_POST['food_name'] ?? '');
    $data['food_category'] = trim((string)($_POST['food_category'] ?? ''));
    $data['food_tag'] = normalize_whitespace($_POST['food_tag'] ?? '');
    $data['food_desc'] = normalize_whitespace($_POST['food_desc'] ?? '');
    $data['food_address'] = normalize_whitespace($_POST['food_address'] ?? '');
    $data['is_available'] = ((int)($_POST['is_available'] ?? 1) === 1) ? 1 : 0;
    $data['status'] = (($_POST['status'] ?? 'active') === 'inactive') ? 'inactive' : 'active';

    if ($data['food_name'] === '') {
        $errors['food_name'] = 'Tên món ăn không được để trống.';
    } elseif (food_exists_by_name($data['food_name'], $id)) {
        $errors['food_name'] = 'Tên món ăn "' . $data['food_name'] . '" đã trùng với một món khác trong thực đơn.';
    }

    $allowed_cats = ['mon-nuoc', 'mon-chien', 'do-uong', 'do-an-vat'];
    if (!in_array($data['food_category'], $allowed_cats, true)) {
        $errors['food_category'] = 'Danh mục món ăn không hợp lệ.';
    }

    $price_check = validate_food_price($_POST['food_price'] ?? 0);
    $data['food_price'] = $price_check['value'];
    if (!$price_check['valid']) {
        $errors['food_price'] = $price_check['error'];
    }

    $opt_check = normalize_and_validate_food_options($_POST['food_options'] ?? '');
    $data['food_options'] = $opt_check['value'];
    if (!$opt_check['valid']) {
        $errors['food_options'] = $opt_check['error'];
    }

    $img_res = process_food_images_submission();
    if (!$img_res['valid']) {
        $errors['food_image'] = $img_res['error'];
        if (!empty($img_res['gallery_array'])) {
            $initial_gallery = $img_res['gallery_array'];
        }
    } else {
        $initial_gallery = $img_res['gallery_array'];
    }

    if (empty($errors)) {
        $ok = edit_food(
            $id,
            $data['food_name'],
            $data['food_category'],
            $data['food_tag'],
            $data['food_desc'],
            $data['food_address'],
            $data['food_price'],
            $img_res['primary'],
            $data['food_options'],
            $img_res['gallery_json'],
            $data['is_available'],
            $data['status']
        );
        disconnect_db();
        if ($ok) {
            header('Location: food-list.php');
            exit;
        }
        $errors['db'] = 'Không thể cập nhật món ăn.';
    } else {
        disconnect_db();
    }
} else {
    disconnect_db();
}

ob_start();
?>
<main class="admin-shell">
    <section class="admin-banner">
        <div>
            <h1><i class="fa-solid fa-pen-to-square"></i> Cập nhật món ăn #<?= (int)$id ?></h1>
            <p>Chọn giá cơ bản qua combobox, thêm/xóa nhiều ảnh (tối đa <?= MAX_FOOD_IMAGES ?> ảnh) và đổi ảnh chính.</p>
        </div>
        <div class="admin-banner-actions">
            <a href="food-list.php" class="btn-white-outline"><i class="fa-solid fa-arrow-left"></i> Danh sách món</a>
        </div>
    </section>

    <?php include 'includes/admin_nav.php'; ?>

    <section class="booking-section" style="max-width:780px;">
        <h2>Chỉnh sửa thông tin món</h2>
        <?php if (!empty($errors['db'])): ?>
            <div class="alert alert-error"><?= htmlspecialchars($errors['db']) ?></div>
        <?php endif; ?>

        <form method="post" action="food-edit.php?id=<?= (int)$id ?>" enctype="multipart/form-data">
            <label for="food_name">Tên món ăn (*):</label>
            <input type="text" id="food_name" name="food_name" value="<?= htmlspecialchars($data['food_name']) ?>" required>
            <?php if (!empty($errors['food_name'])): ?><span style="color:red"><?= htmlspecialchars($errors['food_name']) ?></span><?php endif; ?>

            <label for="food_category">Danh mục (*):</label>
            <select id="food_category" name="food_category">
                <option value="mon-nuoc" <?= $data['food_category'] === 'mon-nuoc' ? 'selected' : '' ?>>Món nước</option>
                <option value="mon-chien" <?= $data['food_category'] === 'mon-chien' ? 'selected' : '' ?>>Món chiên</option>
                <option value="do-uong" <?= $data['food_category'] === 'do-uong' ? 'selected' : '' ?>>Đồ uống</option>
                <option value="do-an-vat" <?= $data['food_category'] === 'do-an-vat' ? 'selected' : '' ?>>Đồ ăn vặt</option>
            </select>

            <label for="food_tag">Nhãn nổi bật:</label>
            <input type="text" id="food_tag" name="food_tag" value="<?= htmlspecialchars($data['food_tag']) ?>">

            <label for="food_desc">Mô tả món ăn:</label>
            <textarea id="food_desc" name="food_desc" rows="3"><?= htmlspecialchars($data['food_desc']) ?></textarea>

            <label for="food_address">Địa chỉ quán:</label>
            <input type="text" id="food_address" name="food_address" value="<?= htmlspecialchars($data['food_address']) ?>">

            <?php render_food_price_combobox($data['food_price'], $data['food_options']); ?>
            <?php if (!empty($errors['food_price'])): ?><span style="color:red"><?= htmlspecialchars($errors['food_price']) ?></span><?php endif; ?>

            <label for="food_options">Tùy chọn khẩu phần (Tên:Giá|Tên:Giá):</label>
            <input type="text" id="food_options" name="food_options" value="<?= htmlspecialchars($data['food_options']) ?>">
            <?php if (!empty($errors['food_options'])): ?><span style="color:red"><?= htmlspecialchars($errors['food_options']) ?></span><?php endif; ?>

            <label for="is_available">Tình trạng phục vụ:</label>
            <select id="is_available" name="is_available">
                <option value="1" <?= ((int)($data['is_available'] ?? 1) === 1) ? 'selected' : '' ?>>Còn món (hiển thị nút đặt hàng)</option>
                <option value="0" <?= ((int)($data['is_available'] ?? 1) === 0) ? 'selected' : '' ?>>Tạm hết món</option>
            </select>

            <label for="status">Trạng thái kinh doanh:</label>
            <select id="status" name="status">
                <option value="active" <?= (($data['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>Đang bán (active)</option>
                <option value="inactive" <?= (($data['status'] ?? 'active') === 'inactive') ? 'selected' : '' ?>>Ngừng bán / Ẩn khỏi thực đơn (inactive)</option>
            </select>

            <?php render_food_gallery_manager($initial_gallery); ?>
            <?php if (!empty($errors['food_image'])): ?><span style="color:red;display:block;margin-bottom:8px;"><?= htmlspecialchars($errors['food_image']) ?></span><?php endif; ?>

            <div style="margin-top:16px;display:flex;gap:10px;align-items:center;">
                <button type="submit">Cập nhật món ăn</button>
                <a href="food-list.php" class="btn-back" style="white-space:nowrap;">Quay lại</a>
            </div>
        </form>
    </section>
</main>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
