<?php
require_once 'includes/auth.php';
require_once 'includes/orders.php';
require_once 'includes/validators.php';

$page_title = 'Đăng ký - Doof Food';
$errors = [];
$username = '';
$fullname = '';
$phone = '';
$email = '';
$member_rank = 'Không hạng';
$reg_payment_method = 'cash';
$confirm_rank_payment = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw_username = $_POST['username'] ?? '';
    $raw_fullname = $_POST['fullname'] ?? '';
    $raw_phone = $_POST['phone'] ?? '';
    $raw_email = $_POST['email'] ?? '';
    $selected_rank = $_POST['member_rank'] ?? 'Không hạng';
    $reg_payment_method = ($_POST['reg_payment_method'] ?? 'cash') === 'qr' ? 'qr' : 'cash';
    $confirm_rank_payment = !empty($_POST['confirm_rank_payment']);
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $u_check = validate_username($raw_username);
    $username = $u_check['value'];
    if (!$u_check['valid']) {
        $errors[] = $u_check['error'];
    }

    $n_check = validate_fullname($raw_fullname);
    $fullname = $n_check['value'];
    if (!$n_check['valid']) {
        $errors[] = $n_check['error'];
    }

    $p_check = validate_vn_phone($raw_phone);
    $phone = $p_check['value'];
    if (!$p_check['valid']) {
        $errors[] = $p_check['error'];
    }

    $e_check = validate_gmail($raw_email, true);
    $email = $e_check['value'];
    if (!$e_check['valid']) {
        $errors[] = $e_check['error'];
    }

    $pw_check = validate_strong_password($password);
    if (!$pw_check['valid']) {
        $errors[] = $pw_check['error'];
    }
    if ($password !== $confirm_password) {
        $errors[] = 'Mật khẩu xác nhận không khớp.';
    }

    if (!in_array($selected_rank, get_allowed_ranks(), true)) {
        $selected_rank = 'Không hạng';
    }
    $member_rank = $selected_rank;

    if (empty($errors)) {
        $is_paid_rank = ($selected_rank !== 'Không hạng');
        $final_rank = 'Không hạng';
        $reg_flag = '1';

        if ($is_paid_rank && $confirm_rank_payment) {
            if ($reg_payment_method === 'cash') {
                $final_rank = $selected_rank;
            } else {
                // Thanh toán QR: tạo tài khoản Không hạng trước, chờ Admin xác nhận Gmail để lên hạng
                $final_rank = 'Không hạng';
            }
        } elseif ($is_paid_rank && !$confirm_rank_payment) {
            $reg_flag = 'no_payment';
        }

        $new_user_id = register_user($username, $password, $fullname, $phone, $email, $final_rank);
        if ($new_user_id) {
            if ($is_paid_rank && $confirm_rank_payment && $reg_payment_method === 'qr') {
                $amount = get_membership_price($selected_rank);
                create_qr_request(
                    'register_membership',
                    $new_user_id,
                    null,
                    'REG-' . $new_user_id,
                    $fullname,
                    $phone,
                    $email,
                    $selected_rank,
                    $amount
                );
                $reg_flag = 'qr_pending';
            }
            disconnect_db();
            header('Location: login.php?registered=' . $reg_flag);
            exit;
        } else {
            $errors[] = 'Tên đăng nhập đã tồn tại trong hệ thống.';
        }
        disconnect_db();
    }
}

ob_start();
?>
<main>
    <section class="booking-section">
        <h2>Đăng ký tài khoản</h2>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul style="margin:0;padding-left:18px;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="dangky.php">
            <label for="username">Tên đăng nhập:</label>
            <input type="text" id="username" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="VD: nguyenvana" required>
            <span class="hint-text">4-30 ký tự chữ thường, số, dấu chấm hoặc gạch dưới (tự động chuẩn hóa chữ thường).</span>

            <label for="fullname">Họ và tên:</label>
            <input type="text" id="fullname" name="fullname" value="<?= htmlspecialchars($fullname) ?>" placeholder="VD: Nguyễn Văn An" required>

            <label for="phone">Số điện thoại:</label>
            <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($phone) ?>" placeholder="VD: 0987654321" required>
            <span class="hint-text">Chuẩn 10 số Việt Nam (03, 05, 07, 08, 09; hỗ trợ +84 tự động chuyển về 0).</span>

            <label for="email">Gmail:</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="VD: tenban@gmail.com" required>

            <label for="member_rank">Hạng thành viên mong muốn:</label>
            <select id="member_rank" name="member_rank" onchange="toggleRankPaymentBox()">
                <option value="Không hạng" data-price="0" <?= $member_rank === 'Không hạng' ? 'selected' : '' ?>>Không hạng - Miễn phí (0đ)</option>
                <option value="Bạc" data-price="49000" <?= $member_rank === 'Bạc' ? 'selected' : '' ?>>Thành viên Bạc - 49.000đ / tháng (Giảm 5%)</option>
                <option value="Vàng" data-price="99000" <?= $member_rank === 'Vàng' ? 'selected' : '' ?>>Thành viên Vàng - 99.000đ / tháng (Giảm 10%)</option>
                <option value="Kim Cương" data-price="199000" <?= $member_rank === 'Kim Cương' ? 'selected' : '' ?>>Thành viên Kim Cương - 199.000đ / tháng (Giảm 15%)</option>
            </select>

            <div id="rank-payment-box" class="payment-alert-box" style="display:none;">
                <p><strong>Thanh toán phí kích hoạt hạng thành viên: <span id="rank-fee-display">0đ</span></strong></p>
                <p style="margin-top:6px;">Nếu chưa thanh toán phí, hệ thống sẽ tự động đặt tài khoản ở mức <strong>Không hạng</strong>.</p>
                <div style="margin:10px 0;">
                    <label style="font-weight:normal;">
                        <input type="radio" name="reg_payment_method" value="cash" <?= $reg_payment_method === 'cash' ? 'checked' : '' ?> onchange="toggleRegQR()">
                        Thanh toán tiền mặt trực tiếp tại quầy (kích hoạt ngay)
                    </label><br>
                    <label style="font-weight:normal;">
                        <input type="radio" name="reg_payment_method" value="qr" <?= $reg_payment_method === 'qr' ? 'checked' : '' ?> onchange="toggleRegQR()">
                        Chuyển khoản QR (gửi yêu cầu tới Gmail Admin qanh7c3@gmail.com để duyệt)
                    </label>
                </div>

                <div id="reg-qr-preview" style="display:none;text-align:center;margin:10px 0;">
                    <p>Quét mã QR bên dưới để chuyển đúng số tiền: <strong id="reg-qr-amount">0đ</strong></p>
                    <img src="anh html/images/qr-thanhtoan.jpg" alt="QR thanh toán Doof Food" style="max-width:210px;border-radius:8px;border:1px solid #fdba74;">
                </div>

                <label style="font-weight:600;display:flex;align-items:center;gap:8px;">
                    <input type="checkbox" name="confirm_rank_payment" value="1" <?= $confirm_rank_payment ? 'checked' : '' ?>>
                    Tôi xác nhận đã thanh toán / chuyển khoản phí nâng hạng thành viên
                </label>
            </div>

            <label for="password">Mật khẩu:</label>
            <input type="password" id="password" name="password" placeholder="Ít nhất 8 ký tự gồm HOA, thường, số, ký tự đặc biệt" required>

            <label for="confirm_password">Nhập lại mật khẩu:</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Nhập lại mật khẩu" required>

            <button type="submit">Đăng ký</button>
        </form>
        <p style="margin-top:14px;"><a href="login.php">Đã có tài khoản? Đăng nhập</a></p>
    </section>
</main>

<script>
function toggleRankPaymentBox() {
    var sel = document.getElementById('member_rank');
    var box = document.getElementById('rank-payment-box');
    var opt = sel.options[sel.selectedIndex];
    var price = parseInt(opt.getAttribute('data-price') || '0', 10);
    if (price > 0) {
        box.style.display = 'block';
        var formatted = price.toLocaleString('vi-VN') + 'đ';
        document.getElementById('rank-fee-display').innerText = formatted;
        document.getElementById('reg-qr-amount').innerText = formatted;
    } else {
        box.style.display = 'none';
    }
    toggleRegQR();
}
function toggleRegQR() {
    var checked = document.querySelector('input[name="reg_payment_method"]:checked');
    var qrBox = document.getElementById('reg-qr-preview');
    if (checked && checked.value === 'qr') {
        qrBox.style.display = 'block';
    } else {
        qrBox.style.display = 'none';
    }
}
toggleRankPaymentBox();
</script>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
