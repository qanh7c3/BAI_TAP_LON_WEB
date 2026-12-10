<?php
require_once 'includes/auth.php';
require_once 'includes/foods.php';
require_once 'includes/validators.php';

$page_title = 'Thực đơn - Doof Food';
$cart_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['add_to_cart'])) {
    $food_id = isset($_POST['food_id']) ? (int)$_POST['food_id'] : 0;
    $qty_check = validate_food_quantity($_POST['quantity'] ?? 1, 1, 99);
    $food = get_food($food_id);

    if (!$qty_check['valid']) {
        $redirect_url = 'thucdon.php?qty_err=' . urlencode($qty_check['error']);
        if (!empty($_POST['current_cat'])) {
            $redirect_url .= '&cat=' . urlencode($_POST['current_cat']);
        }
        disconnect_db();
        header('Location: ' . $redirect_url);
        exit;
    }

    if (empty($food) || ($food['status'] ?? 'active') !== 'active' || (int)($food['is_available'] ?? 1) !== 1) {
        $redirect_url = 'thucdon.php?qty_err=' . urlencode('Món ăn này hiện đã tạm hết hàng hoặc ngừng phục vụ.');
        if (!empty($_POST['current_cat'])) {
            $redirect_url .= '&cat=' . urlencode($_POST['current_cat']);
        }
        disconnect_db();
        header('Location: ' . $redirect_url);
        exit;
    }

    $resolved = resolve_food_option_price($food, $_POST['food_option'] ?? '');
        $opt_label = $resolved['option_name'];
        $price = (int)$resolved['price'];
        $quantity = $qty_check['value'];

        if (!empty($_POST['spice_level'])) {
            $allowed_spice = ['Không cay', 'Ít cay', 'Cay vừa', 'Nhiều cay'];
            $spice = trim((string)$_POST['spice_level']);
            if (in_array($spice, $allowed_spice, true)) {
                $opt_label .= ' - ' . $spice;
            }
        }

        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $key = $food_id . '_' . md5($opt_label);
        if (isset($_SESSION['cart'][$key])) {
            $new_qty = $_SESSION['cart'][$key]['quantity'] + $quantity;
            if ($new_qty > 99) {
                $new_qty = 99;
            }
            $_SESSION['cart'][$key]['quantity'] = $new_qty;
        } else {
            $_SESSION['cart'][$key] = [
                'food_id' => $food['food_id'],
                'food_name' => $food['food_name'],
                'food_option' => $opt_label,
                'price' => $price,
                'quantity' => $quantity
            ];
        }

    $redirect_url = 'thucdon.php?added=1';
    if (!empty($_POST['current_cat'])) {
        $redirect_url .= '&cat=' . urlencode($_POST['current_cat']);
    }
    disconnect_db();
    header('Location: ' . $redirect_url);
    exit;
}

$cat = isset($_GET['cat']) ? trim((string)$_GET['cat']) : 'all';
$q = normalize_whitespace($_GET['q'] ?? '');
$foods = get_filtered_foods($cat, $q);
disconnect_db();

ob_start();
?>
<section id="menu" class="food-menu">
    <h2>Thực đơn của chúng tôi</h2>
    <p>Khám phá những món ăn tươi ngon của Hải Phòng</p>

    <?php if (!empty($_GET['added'])): ?>
        <div class="alert alert-success">Đã thêm món vào giỏ hàng! <a href="giohang.php"><strong>Xem giỏ hàng</strong></a></div>
    <?php endif; ?>
    <?php if (!empty($_GET['qty_err'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_GET['qty_err']) ?></div>
    <?php endif; ?>

    <form method="get" action="thucdon.php" style="margin: 10px 0 14px;">
        <input type="hidden" name="cat" value="<?= htmlspecialchars($cat) ?>">
        <input type="text" name="q" placeholder="Tìm món ăn..." value="<?= htmlspecialchars($q) ?>">
        <button type="submit">Tìm kiếm</button>
    </form>

    <div>
        <a href="thucdon.php?cat=all" class="category-btn <?= $cat === 'all' ? 'active' : '' ?>">Tất cả</a>
        <a href="thucdon.php?cat=mon-nuoc" class="category-btn <?= $cat === 'mon-nuoc' ? 'active' : '' ?>">Món nước</a>
        <a href="thucdon.php?cat=mon-chien" class="category-btn <?= $cat === 'mon-chien' ? 'active' : '' ?>">Món chiên</a>
        <a href="thucdon.php?cat=do-uong" class="category-btn <?= $cat === 'do-uong' ? 'active' : '' ?>">Đồ uống</a>
        <a href="thucdon.php?cat=do-an-vat" class="category-btn <?= $cat === 'do-an-vat' ? 'active' : '' ?>">Đồ ăn vặt</a>
    </div>

    <div class="food-list">
        <?php foreach ($foods as $food):
            $options = parse_food_options($food['food_options'] ?? '');
            $gallery = get_food_gallery($food);
            $main_img = $gallery[0] ?? $food['food_image'];
            $card_img_id = 'food-main-img-' . (int)$food['food_id'];
            $is_avail = ((int)($food['is_available'] ?? 1) === 1);
        ?>
            <article class="food-card">
                <form method="post" action="thucdon.php" style="display:flex; flex-direction:column; height:100%;">
                    <input type="hidden" name="food_id" value="<?= (int)$food['food_id'] ?>">
                    <input type="hidden" name="current_cat" value="<?= htmlspecialchars($cat) ?>">
                    <div class="food-image">
                        <img id="<?= $card_img_id ?>" width="400px" src="<?= htmlspecialchars($main_img) ?>" alt="<?= htmlspecialchars($food['food_name']) ?>">
                    </div>
                    <?php if (count($gallery) > 1): ?>
                        <div class="food-thumbs-row">
                            <?php foreach ($gallery as $g_idx => $g_img): ?>
                                <button type="button" class="food-thumb-btn <?= $g_idx === 0 ? 'active' : '' ?>" onclick="switchCardPhoto('<?= $card_img_id ?>', '<?= htmlspecialchars($g_img, ENT_QUOTES) ?>', this)">
                                    <img src="<?= htmlspecialchars($g_img) ?>" alt="Ảnh <?= $g_idx + 1 ?>">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="food-info">
                        <?php if (!$is_avail): ?>
                            <span class="badge badge-cancel" style="margin-bottom:6px;display:inline-block;">Tạm hết món</span>
                        <?php endif; ?>
                        <?php if (!empty($food['food_tag'])): ?>
                            <span class="food-tag"><?= htmlspecialchars($food['food_tag']) ?></span>
                        <?php endif; ?>
                        <h3><?= htmlspecialchars($food['food_name']) ?></h3>
                        <p class="food-description"><?= htmlspecialchars($food['food_desc']) ?></p>
                        <p class="food-address">
                            <strong>Địa chỉ: </strong>
                            <span><?= htmlspecialchars($food['food_address']) ?></span>
                        </p>

                        <?php if (!empty($options)): ?>
                            <div class="food-option">
                                <label>Chọn phần:</label>
                                <select name="food_option">
                                    <?php foreach ($options as $opt): ?>
                                        <option value="<?= htmlspecialchars($opt['name']) ?>">
                                            <?= htmlspecialchars($opt['name']) ?> - <?= number_format($opt['price'], 0, ',', '.') ?>đ
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <?php if ($food['food_category'] === 'mon-nuoc'): ?>
                            <div class="food-option">
                                <label>Độ cay:</label>
                                <select name="spice_level">
                                    <option value="Không cay">Không cay</option>
                                    <option value="Ít cay">Ít cay</option>
                                    <option value="Cay vừa">Cay vừa</option>
                                    <option value="Nhiều cay">Nhiều cay</option>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="food-option">
                            <label>Số lượng (1-99):</label>
                            <input type="number" name="quantity" min="1" max="99" value="1">
                        </div>
                    </div>
                    <div class="food-bottom">
                        <p class="food-price"><?= number_format((int)$food['food_price'], 0, ',', '.') ?>đ</p>
                        <?php if ($is_avail): ?>
                            <button type="submit" name="add_to_cart" value="1" class="btn-add">+ Thêm vào giỏ hàng</button>
                        <?php else: ?>
                            <button type="button" class="btn-add" disabled style="background:#cbd5e1;color:#475569;cursor:not-allowed;">Hết món</button>
                        <?php endif; ?>
                    </div>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<script>
function switchCardPhoto(imgId, src, btn) {
    var img = document.getElementById(imgId);
    if (img) img.src = src;
    var row = btn.parentNode;
    if (row) {
        var btns = row.querySelectorAll('.food-thumb-btn');
        for (var i = 0; i < btns.length; i++) btns[i].classList.remove('active');
        btn.classList.add('active');
    }
}
</script>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
