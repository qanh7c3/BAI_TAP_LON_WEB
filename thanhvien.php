<?php
require_once 'includes/auth.php';
require_once 'includes/orders.php';
require_once 'includes/validators.php';

$page_title = 'Thành viên - Doof Food';
if (is_logged_in()) {
    refresh_session_user();
}

$msg_ok = '';
$msg_err = '';
$current_user_id = isset($_SESSION['user']['user_id']) ? (int)$_SESSION['user']['user_id'] : 0;
$current_rank = isset($_SESSION['user']['member_rank']) ? $_SESSION['user']['member_rank'] : 'Không hạng';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($current_user_id <= 0) {
        $msg_err = 'Vui lòng đăng nhập tài khoản để thực hiện nâng cấp hoặc hủy hạng thành viên!';
    } else {
        $action = $_POST['action'] ?? 'upgrade';
        if ($action === 'cancel_rank') {
            if ($current_rank === 'Không hạng') {
                $msg_err = 'Tài khoản của bạn hiện đang ở mức Không hạng.';
            } elseif (cancel_member_rank($current_user_id)) {
                $current_rank = 'Không hạng';
                $msg_ok = 'Đã hủy hạng thành viên đang đăng ký. Tài khoản của bạn đã trở về mức Không hạng.';
            } else {
                $msg_err = 'Không thể hủy hạng thành viên vào lúc này.';
            }
        } else {
            $selected_rank = $_POST['selected_rank'] ?? '';
            $payment_method = $_POST['payment_method'] ?? 'Tiền mặt';
            $allowed_paid = ['Bạc', 'Vàng', 'Kim Cương'];

            if (!in_array($selected_rank, $allowed_paid, true)) {
                $msg_err = 'Vui lòng chọn hạng thành viên hợp lệ!';
            } elseif ($selected_rank === $current_rank) {
                $msg_err = 'Bạn đang sử dụng hạng ' . $current_rank . ' rồi.';
            } elseif ($payment_method === 'Chuyển khoản QR') {
                $amount = get_membership_price($selected_rank);
                $user_info = $_SESSION['user'];
                $qr_res = create_qr_request(
                    'upgrade_membership',
                    $current_user_id,
                    null,
                    'UPG-' . $current_user_id . '-' . time(),
                    $user_info['fullname'],
                    $user_info['phone'] ?? '',
                    $user_info['email'] ?? '',
                    $selected_rank,
                    $amount
                );
                if ($qr_res && $qr_res['ok']) {
                    $msg_ok = 'Đã gửi yêu cầu xác nhận thanh toán QR lên hạng ' . $selected_rank . ' (' . number_format($amount, 0, ',', '.') . 'đ) tới Gmail Admin (qanh7c3@gmail.com). Hạng sẽ được cập nhật ngay khi Admin xác nhận!';
                } else {
                    $msg_err = 'Không thể tạo yêu cầu xác nhận QR. Vui lòng thử lại.';
                }
            } else {
                if (upgrade_member_rank($current_user_id, $selected_rank)) {
                    $current_rank = $selected_rank;
                    $msg_ok = 'Thanh toán tiền mặt thành công! Tài khoản đã được nâng cấp lên hạng ' . $selected_rank . '.';
                } else {
                    $msg_err = 'Nâng cấp thất bại, vui lòng thử lại sau!';
                }
            }
        }
    }
}

$pending_qr = $current_user_id > 0 ? get_pending_qr_membership($current_user_id) : null;
$rank_discounts = [
    'Không hạng' => '0%',
    'Bạc' => '5%',
    'Vàng' => '10%',
    'Kim Cương' => '15%'
];

ob_start();
?>
<main>
    <div class="container">
        <div class="page-banner">
            <h1><i class="fa-solid fa-crown"></i> Thành viên Doof Food</h1>
            <p>Tham gia chương trình thành viên để nhận ngay nhiều ưu đãi giảm giá hấp dẫn.</p>
        </div>

        <?php if ($msg_ok): ?>
            <div class="alert alert-success"><?= htmlspecialchars($msg_ok) ?></div>
        <?php endif; ?>
        <?php if ($msg_err): ?>
            <div class="alert alert-error"><?= htmlspecialchars($msg_err) ?></div>
        <?php endif; ?>

        <?php if ($current_user_id > 0): ?>
            <div class="payment-alert-box" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div>
                    <p>Hạng thành viên hiện tại của bạn: <strong><?= htmlspecialchars($current_rank) ?></strong> (Giảm <?= $rank_discounts[$current_rank] ?? '0%' ?> khi đặt món)</p>
                    <?php if ($pending_qr): ?>
                        <p style="color:#b45309;margin-top:4px;"><i class="fa-solid fa-clock"></i> Bạn đang có yêu cầu thanh toán QR nâng lên hạng <strong><?= htmlspecialchars($pending_qr['target_rank']) ?></strong> (<?= number_format((int)$pending_qr['amount'], 0, ',', '.') ?>đ) chờ Admin xác nhận.</p>
                    <?php endif; ?>
                </div>
                <?php if ($current_rank !== 'Không hạng'): ?>
                    <form method="post" action="thanhvien.php" onsubmit="return confirm('Bạn có chắc chắn muốn hủy hạng <?= htmlspecialchars($current_rank) ?> và quay về Không hạng?');">
                        <input type="hidden" name="action" value="cancel_rank">
                        <button type="submit" class="btn-danger" style="background:#dc2626;color:#fff;padding:10px 16px;border:none;border-radius:6px;cursor:pointer;font-weight:600;">
                            <i class="fa-solid fa-ban"></i> Hủy hạng đang đăng ký
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="member-grid">
            <div class="member-card bac">
                <h3><i class="fa-solid fa-medal"></i> Thành viên Bạc</h3>
                <p class="member-price">49.000đ / tháng</p>
                <div class="benefit-list">
                    <p><i class="fa-solid fa-check"></i> Giảm 5% cho mỗi đơn hàng</p>
                    <p><i class="fa-solid fa-check"></i> Tích điểm đổi quà nhanh chóng</p>
                    <p><i class="fa-solid fa-check"></i> Ưu đãi sinh nhật giảm 10%</p>
                </div>
                <button class="member-btn" onclick="chonHang('Bạc', 49000)">Đăng ký hạng Bạc</button>
            </div>

            <div class="member-card vang">
                <h3><i class="fa-solid fa-crown"></i> Thành viên Vàng</h3>
                <p class="member-price">99.000đ / tháng</p>
                <div class="benefit-list">
                    <p><i class="fa-solid fa-check"></i> Giảm 10% cho tất cả đơn hàng</p>
                    <p><i class="fa-solid fa-check"></i> Tặng 1 đồ uống mỗi tháng</p>
                    <p><i class="fa-solid fa-check"></i> Giao hàng ưu tiên nhanh chóng</p>
                </div>
                <button class="member-btn" onclick="chonHang('Vàng', 99000)">Đăng ký hạng Vàng</button>
            </div>

            <div class="member-card kimcuong">
                <h3><i class="fa-solid fa-gem"></i> Thành viên Kim Cương</h3>
                <p class="member-price">199.000đ / tháng</p>
                <div class="benefit-list">
                    <p><i class="fa-solid fa-check"></i> Giảm 15% cho mọi đơn hàng</p>
                    <p><i class="fa-solid fa-check"></i> Miễn phí giao hàng toàn khu vực</p>
                    <p><i class="fa-solid fa-check"></i> Ưu đãi VIP tiệc và đặt bàn</p>
                </div>
                <button class="member-btn" onclick="chonHang('Kim Cương', 199000)">Đăng ký hạng Kim Cương</button>
            </div>
        </div>
    </div>
</main>

<div id="popup-nangcap" class="popup-overlay">
    <div class="popup-box">
        <span class="popup-close" onclick="dongPopup()"><i class="fa-solid fa-xmark"></i></span>
        <h3>Thanh toán đăng ký hạng</h3>
        <form method="post" action="thanhvien.php">
            <input type="hidden" name="action" value="upgrade">
            <input type="hidden" name="selected_rank" id="selected_rank_input">
            <p>Gói bạn chọn: <strong id="chon-goi-text"></strong> (<strong id="chon-gia-text"></strong>)</p>

            <label>Phương thức thanh toán:</label><br>
            <input type="radio" name="payment_method" value="Tiền mặt" checked onclick="hienThiQR(false)"> Thanh toán tiền mặt tại quầy<br>
            <input type="radio" name="payment_method" value="Chuyển khoản QR" onclick="hienThiQR(true)"> Chuyển khoản QR (gửi xác nhận tới Gmail Admin)

            <div id="qr-area" style="display:none; text-align:center; margin-top:14px;">
                <p>Quét mã QR bên dưới và bấm xác nhận để gửi yêu cầu duyệt tới <code>qanh7c3@gmail.com</code>:</p>
                <img src="anh html/images/qr-thanhtoan.jpg" alt="QR Code Thanh Toán" style="max-width:220px; border-radius:8px;">
            </div>

            <button type="submit" class="btn-xacnhan">Xác nhận thanh toán</button>
        </form>
    </div>
</div>

<script>
function chonHang(rank, price) {
    document.getElementById("selected_rank_input").value = rank;
    document.getElementById("chon-goi-text").innerText = "Thành viên " + rank;
    document.getElementById("chon-gia-text").innerText = Number(price).toLocaleString("vi-VN") + "đ";
    document.getElementById("popup-nangcap").style.display = "flex";
}
function dongPopup() {
    document.getElementById("popup-nangcap").style.display = "none";
}
function hienThiQR(show) {
    document.getElementById("qr-area").style.display = show ? "block" : "none";
}
</script>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
