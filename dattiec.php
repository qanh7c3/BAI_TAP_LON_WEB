<?php
require_once 'includes/auth.php';
require_once 'includes/orders.php';
require_once 'includes/validators.php';

$page_title = 'Trang đặt tiệc - Doof Food';
$errors = [];
$message = '';
$data = [
    'fullname' => isset($_SESSION['user']) ? $_SESSION['user']['fullname'] : '',
    'phone' => isset($_SESSION['user']) ? $_SESSION['user']['phone'] : '',
    'service' => '',
    'meal_quantity' => 10,
    'date' => '',
    'location' => '',
    'note' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $n_check = validate_fullname($_POST['fullname'] ?? '');
    $p_check = validate_vn_phone($_POST['phone'] ?? '');
    $q_check = validate_catering_quantity($_POST['meal-quanity'] ?? 10, 10, 5000);
    $d_check = validate_serve_date($_POST['date'] ?? '');

    $data['fullname'] = $n_check['value'];
    $data['phone'] = $p_check['value'];
    $data['service'] = trim((string)($_POST['service'] ?? ''));
    $data['meal_quantity'] = $q_check['value'];
    $data['date'] = $d_check['value'];
    $data['location'] = normalize_whitespace($_POST['location'] ?? '');
    $data['note'] = normalize_whitespace($_POST['note'] ?? '');

    if (!$n_check['valid']) {
        $errors['fullname'] = $n_check['error'];
    }
    if (!$p_check['valid']) {
        $errors['phone'] = $p_check['error'];
    }
    $allowed_services = ['sinh-nhat', 'su-kien', 'van-phong'];
    if (!in_array($data['service'], $allowed_services, true)) {
        $errors['service'] = 'Vui lòng chọn loại dịch vụ hợp lệ.';
    }
    if (!$q_check['valid']) {
        $errors['meal_quantity'] = $q_check['error'];
    }
    if (!$d_check['valid']) {
        $errors['date'] = $d_check['error'];
    }
    if (strlen($data['location']) < 5) {
        $errors['location'] = 'Vui lòng nhập địa điểm tổ chức cụ thể (ít nhất 5 ký tự).';
    }

    if (empty($errors)) {
        if (add_catering($data['fullname'], $data['phone'], $data['service'], $data['meal_quantity'], $data['date'], $data['location'], $data['note'])) {
            $message = 'Gửi yêu cầu đặt tiệc thành công! Chúng tôi sẽ sớm liên hệ với bạn.';
            $data = ['fullname' => '', 'phone' => '', 'service' => '', 'meal_quantity' => 10, 'date' => '', 'location' => '', 'note' => ''];
        } else {
            $errors['db'] = 'Có lỗi xảy ra, vui lòng thử lại.';
        }
        disconnect_db();
    }
}

ob_start();
?>
<main>
    <section class="booking-section">
        <h2>Đặt tiệc & Suất ăn văn phòng</h2>
        <p>
            Đặt món đặc sản Hải Phòng cho tiệc gia đình, sinh nhật, sự kiện hoặc bữa ăn văn phòng.<br>
            <b>Vui lòng điền thông tin đã chuẩn hóa để gửi yêu cầu (từ 10 đến 5.000 suất).</b>
        </p>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <?php if (!empty($errors['db'])): ?>
            <div class="alert alert-error"><?= htmlspecialchars($errors['db']) ?></div>
        <?php endif; ?>

        <form action="dattiec.php" method="post">
            <label for="fullname">Họ và tên:</label>
            <input type="text" id="fullname" name="fullname" value="<?= htmlspecialchars($data['fullname']) ?>" placeholder="Nhập họ và tên">
            <?php if (!empty($errors['fullname'])): ?>
                <span style="color:red"><?= htmlspecialchars($errors['fullname']) ?></span>
            <?php endif; ?>

            <label for="phone">Số điện thoại (chuẩn VN 10 số):</label>
            <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($data['phone']) ?>" placeholder="VD: 0987654321">
            <?php if (!empty($errors['phone'])): ?>
                <span style="color:red"><?= htmlspecialchars($errors['phone']) ?></span>
            <?php endif; ?>

            <label for="service">Chọn loại dịch vụ:</label>
            <select id="service" name="service">
                <option value="">-- Chọn dịch vụ --</option>
                <option value="sinh-nhat" <?= $data['service'] === 'sinh-nhat' ? 'selected' : '' ?>>Sinh nhật</option>
                <option value="su-kien" <?= $data['service'] === 'su-kien' ? 'selected' : '' ?>>Sự kiện, hội nghị</option>
                <option value="van-phong" <?= $data['service'] === 'van-phong' ? 'selected' : '' ?>>Suất ăn văn phòng</option>
            </select>
            <?php if (!empty($errors['service'])): ?>
                <span style="color:red"><?= htmlspecialchars($errors['service']) ?></span>
            <?php endif; ?>

            <label for="meal-quanity">Số lượng suất ăn (từ 10 - 5000):</label>
            <input type="number" id="meal-quanity" name="meal-quanity" min="10" max="5000" value="<?= (int)$data['meal_quantity'] ?>" placeholder="Nhập số suất ăn">
            <?php if (!empty($errors['meal_quantity'])): ?>
                <span style="color:red"><?= htmlspecialchars($errors['meal_quantity']) ?></span>
            <?php endif; ?>

            <label for="date">Ngày cần phục vụ:</label>
            <input type="date" id="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($data['date']) ?>">
            <?php if (!empty($errors['date'])): ?>
                <span style="color:red"><?= htmlspecialchars($errors['date']) ?></span>
            <?php endif; ?>

            <label for="location">Địa điểm tổ chức:</label>
            <input type="text" id="location" name="location" value="<?= htmlspecialchars($data['location']) ?>" placeholder="Nhập địa chỉ tổ chức">
            <?php if (!empty($errors['location'])): ?>
                <span style="color:red"><?= htmlspecialchars($errors['location']) ?></span>
            <?php endif; ?>

            <label for="note">Ghi chú thêm:</label>
            <textarea id="note" name="note" rows="3" placeholder="Yêu cầu món ăn, thời gian giao..."><?= htmlspecialchars($data['note']) ?></textarea>

            <button type="submit">Gửi yêu cầu đặt tiệc</button>
        </form>
    </section>
</main>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
