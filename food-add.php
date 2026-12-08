<?php
require_once 'includes/auth.php';
require_once 'includes/foods.php';
require_once 'includes/validators.php';

redirect_if_not_admin();

$page_title = 'Thêm món ăn - Admin Doof Food';
$errors = [];
$data = [
    'food_name' => '',
    'food_category' => 'mon-nuoc',
    'food_tag' => '',
    'food_desc' => '',
    'food_address' => '',
    'food_price' => '',
    'food_image' => '',
    'food_options' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['food_name'] = normalize_whitespace($_POST['food_name'] ?? '');
    $data['food_category'] = trim((string)($_POST['food_category'] ?? ''));
    $data['food_tag'] = normalize_whitespace($_POST['food_tag'] ?? '');
    $data['food_desc'] = normalize_whitespace($_POST['food_desc'] ?? '');
    $data['food_address'] = normalize_whitespace($_POST['food_address'] ?? '');
    $data['food_image'] = trim((string)($_POST['food_image'] ?? ''));

    if ($data['food_name'] === '') {
        $errors['food_name'] = 'Tên món ăn không được để trống.';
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

    $upload_res = handle_food_image_upload($_FILES['food_image_file'] ?? null);
    if (!$upload_res['valid']) {
        $errors['food_image'] = $upload_res['error'];
    } elseif ($upload_res['uploaded']) {
        $data['food_image'] = $upload_res['path'];
    }

    if ($data['food_image'] === '' && empty($errors['food_image'])) {
        $errors['food_image'] = 'Vui lòng kéo thả / chọn ảnh tải lên hoặc nhập đường dẫn hình ảnh.';
    }

    if (empty($errors)) {
        $ok = add_food(
            $data['food_name'],
            $data['food_category'],
            $data['food_tag'],
            $data['food_desc'],
            $data['food_address'],
            $data['food_price'],
            $data['food_image'],
            $data['food_options']
        );
        disconnect_db();
        if ($ok) {
            header('Location: food-list.php');
            exit;
        }
        $errors['db'] = 'Không thể lưu món ăn vào cơ sở dữ liệu.';
    } else {
        disconnect_db();
    }
}

ob_start();
?>
<main>
    <div class="container">
        <?php include 'includes/admin_nav.php'; ?>

        <section class="booking-section">
            <h2>Thêm món ăn mới (Admin)</h2>
            <?php if (!empty($errors['db'])): ?>
                <div class="alert alert-error"><?= htmlspecialchars($errors['db']) ?></div>
            <?php endif; ?>

            <form method="post" action="food-add.php" enctype="multipart/form-data">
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
                <?php if (!empty($errors['food_category'])): ?><span style="color:red"><?= htmlspecialchars($errors['food_category']) ?></span><?php endif; ?>

                <label for="food_tag">Nhãn nổi bật (VD: Đặc sản Hải Phòng):</label>
                <input type="text" id="food_tag" name="food_tag" value="<?= htmlspecialchars($data['food_tag']) ?>">

                <label for="food_desc">Mô tả món ăn:</label>
                <textarea id="food_desc" name="food_desc" rows="3"><?= htmlspecialchars($data['food_desc']) ?></textarea>

                <label for="food_address">Địa chỉ quán:</label>
                <input type="text" id="food_address" name="food_address" value="<?= htmlspecialchars($data['food_address']) ?>">

                <label for="food_price">Giá cơ bản (VNĐ, từ 1.000đ) (*):</label>
                <input type="number" id="food_price" name="food_price" min="1000" max="10000000" value="<?= htmlspecialchars((string)$data['food_price']) ?>" required>
                <?php if (!empty($errors['food_price'])): ?><span style="color:red"><?= htmlspecialchars($errors['food_price']) ?></span><?php endif; ?>

                <label for="food_options">Tùy chọn khẩu phần (VD: Phần thường:35000|Phần đặc biệt:55000):</label>
                <input type="text" id="food_options" name="food_options" value="<?= htmlspecialchars($data['food_options']) ?>" placeholder="Tên:Giá|Tên:Giá">
                <?php if (!empty($errors['food_options'])): ?><span style="color:red"><?= htmlspecialchars($errors['food_options']) ?></span><?php endif; ?>

                <label>Hình ảnh món ăn (Kéo thả tệp ảnh hoặc nhập đường dẫn) (*):</label>
                <div id="dropzone" class="dropzone">
                    <i class="fa-solid fa-cloud-arrow-up" style="font-size:28px;color:#f97316;"></i>
                    <p><strong>Kéo và thả ảnh vào đây</strong> hoặc bấm để chọn ảnh từ máy tính (JPG, PNG, WEBP, GIF &le; 5MB)</p>
                    <input type="file" id="food_image_file" name="food_image_file" accept="image/png,image/jpeg,image/webp,image/gif" style="display:none;">
                </div>

                <label for="food_image">Hoặc nhập đường dẫn / URL ảnh có sẵn:</label>
                <input type="text" id="food_image" name="food_image" value="<?= htmlspecialchars($data['food_image']) ?>" placeholder="anh html/images/ten-anh.jpg">
                <?php if (!empty($errors['food_image'])): ?><span style="color:red"><?= htmlspecialchars($errors['food_image']) ?></span><?php endif; ?>

                <div class="image-preview-box" id="preview-wrapper" style="<?= $data['food_image'] !== '' ? '' : 'display:none;' ?>">
                    <p style="margin-bottom:6px;font-weight:600;color:#334155;">Xem trước hình ảnh trước khi lưu:</p>
                    <img id="img-preview" src="<?= htmlspecialchars($data['food_image']) ?>" alt="Xem trước ảnh món ăn">
                </div>

                <div style="margin-top:16px;display:flex;gap:10px;">
                    <button type="submit">Lưu món ăn</button>
                    <a href="food-list.php" class="btn-back" style="padding:10px 16px;text-decoration:none;">Quay lại</a>
                </div>
            </form>
        </section>
    </div>
</main>

<script>
(function() {
    var dz = document.getElementById('dropzone');
    var fileInput = document.getElementById('food_image_file');
    var urlInput = document.getElementById('food_image');
    var previewWrap = document.getElementById('preview-wrapper');
    var previewImg = document.getElementById('img-preview');

    function showPreviewSrc(src) {
        if (src && src.trim() !== '') {
            previewImg.src = src;
            previewWrap.style.display = 'block';
        } else {
            previewImg.removeAttribute('src');
            previewWrap.style.display = 'none';
        }
    }

    function previewSelectedFile(file) {
        if (!file || !file.type.startsWith('image/')) {
            return;
        }
        var reader = new FileReader();
        reader.onload = function(e) {
            showPreviewSrc(e.target.result);
        };
        reader.readAsDataURL(file);
    }

    dz.addEventListener('click', function() {
        fileInput.click();
    });

    fileInput.addEventListener('change', function() {
        if (fileInput.files && fileInput.files[0]) {
            previewSelectedFile(fileInput.files[0]);
        }
    });

    dz.addEventListener('dragover', function(e) {
        e.preventDefault();
        dz.classList.add('dragover');
    });

    dz.addEventListener('dragleave', function() {
        dz.classList.remove('dragover');
    });

    dz.addEventListener('drop', function(e) {
        e.preventDefault();
        dz.classList.remove('dragover');
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
            var file = e.dataTransfer.files[0];
            try {
                var dt = new DataTransfer();
                dt.items.add(file);
                fileInput.files = dt.files;
            } catch (err) {
                fileInput.files = e.dataTransfer.files;
            }
            previewSelectedFile(file);
        }
    });

    urlInput.addEventListener('input', function() {
        if (!fileInput.files || fileInput.files.length === 0) {
            showPreviewSrc(urlInput.value);
        }
    });
})();
</script>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
