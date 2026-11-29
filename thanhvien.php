<?php
require_once 'includes/auth.php';
$page_title = 'Ưu đãi thành viên - Doof Food';

$rank_levels = array(
    'Bạc' => 1,
    'Vàng' => 2,
    'Kim Cương' => 3
);

$rank_prices = array(
    'Bạc' => '49.000đ / tháng',
    'Vàng' => '99.000đ / tháng',
    'Kim Cương' => '199.000đ / tháng'
);

$is_logged_in = isset($_SESSION['user']);
$current_rank = $is_logged_in ? $_SESSION['user']['member_rank'] : '';
$current_level = isset($rank_levels[$current_rank]) ? $rank_levels[$current_rank] : 0;

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['confirm_upgrade'])) {
    if (!$is_logged_in) {
        header('Location: login.php');
        exit;
    }

    $target_rank = $_POST['target_rank'] ?? '';
    $pay_method = $_POST['pay_method'] ?? 'Tiền mặt';

    if (!isset($rank_levels[$target_rank])) {
        $error = 'Gói thành viên không hợp lệ.';
    } elseif ($rank_levels[$target_rank] <= $current_level) {
        $error = 'Không thể nâng cấp gói bé hơn hoặc bằng hạng hiện tại.';
    } else {
        if (upgrade_member_rank($_SESSION['user']['user_id'], $target_rank)) {
            $current_rank = $target_rank;
            $current_level = $rank_levels[$target_rank];
            $message = 'Nâng cấp lên Thành viên ' . $target_rank . ' (' . $pay_method . ') thành công!';
        } else {
            $error = 'Có lỗi xảy ra, vui lòng thử lại.';
        }
        disconnect_db();
    }
}

ob_start();
?>
<main>
    <section class="member-banner">
        <h1>HẠNG THÀNH VIÊN DOOF FOOD</h1>
        <p>Đồng hành cùng Doof Food và tận hưởng những đặc quyền dành riêng cho từng hạng thành viên.</p>
    </section>

    <?php if ($message): ?>
        <p style="color:green; font-weight:bold; text-align:center;"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p style="color:red; font-weight:bold; text-align:center;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <section class="member-section">
        <h2>CÁC HẠNG THÀNH VIÊN</h2>
        <div class="member-list">
            <article class="member-card silver <?= $current_rank === 'Bạc' ? 'current-rank' : '' ?>">
                <div class="member-icon">🥈</div>
                <h3>THÀNH VIÊN BẠC</h3>
                <?php if ($current_rank === 'Bạc'): ?>
                    <p style="color:#ee4d2d; font-weight:bold;">★ Hạng hiện tại của bạn</p>
                <?php endif; ?>
                <p class="member-desc">Hạng thành viên cơ bản</p>
                <p style="font-size:20px; font-weight:bold; color:#ee4d2d;"><?= $rank_prices['Bạc'] ?></p>
                <div class="member-benefits">
                    <p>✓ Giảm giá 5% cho đơn hàng</p>
                    <p>✓ Tích lũy điểm thưởng</p>
                    <p>✓ Nhận thông tin khuyến mãi</p>
                </div>
                <?php if (!$is_logged_in): ?>
                    <button class="member-register" type="button" onclick="window.location.href='dangky.php?rank=Bạc'">Nâng cấp</button>
                <?php elseif ($current_level == 1): ?>
                    <button class="member-register" type="button" disabled style="background:#4caf50; cursor:default;">Đang sử dụng</button>
                <?php elseif ($current_level > 1): ?>
                    <button class="member-register" type="button" disabled style="background:#ccc; color:#666; cursor:not-allowed;">Không thể hạ gói</button>
                <?php else: ?>
                    <button class="member-register" type="button" onclick="moBangNangCap('Bạc', '<?= $rank_prices['Bạc'] ?>')">Nâng cấp</button>
                <?php endif; ?>
            </article>

            <article class="member-card gold <?= $current_rank === 'Vàng' ? 'current-rank' : '' ?>">
                <div class="member-icon">🥇</div>
                <h3>THÀNH VIÊN VÀNG</h3>
                <?php if ($current_rank === 'Vàng'): ?>
                    <p style="color:#ee4d2d; font-weight:bold;">★ Hạng hiện tại của bạn</p>
                <?php endif; ?>
                <p class="member-desc">Hạng thành viên cao cấp</p>
                <p style="font-size:20px; font-weight:bold; color:#ee4d2d;"><?= $rank_prices['Vàng'] ?></p>
                <div class="member-benefits">
                    <p>✓ Giảm giá 10% cho đơn hàng</p>
                    <p>✓ Tích lũy điểm thưởng</p>
                    <p>✓ Nhận voucher sinh nhật</p>
                    <p>✓ Ưu tiên nhận khuyến mãi</p>
                </div>
                <?php if (!$is_logged_in): ?>
                    <button class="member-register" type="button" onclick="window.location.href='dangky.php?rank=Vàng'">Nâng cấp</button>
                <?php elseif ($current_level == 2): ?>
                    <button class="member-register" type="button" disabled style="background:#4caf50; cursor:default;">Đang sử dụng</button>
                <?php elseif ($current_level > 2): ?>
                    <button class="member-register" type="button" disabled style="background:#ccc; color:#666; cursor:not-allowed;">Không thể hạ gói</button>
                <?php else: ?>
                    <button class="member-register" type="button" onclick="moBangNangCap('Vàng', '<?= $rank_prices['Vàng'] ?>')">Nâng cấp</button>
                <?php endif; ?>
            </article>

            <article class="member-card diamond <?= $current_rank === 'Kim Cương' ? 'current-rank' : '' ?>">
                <div class="member-icon">💎</div>
                <h3>THÀNH VIÊN KIM CƯƠNG</h3>
                <?php if ($current_rank === 'Kim Cương'): ?>
                    <p style="color:#ee4d2d; font-weight:bold;">★ Hạng hiện tại của bạn</p>
                <?php endif; ?>
                <p class="member-desc">Hạng thành viên đặc biệt</p>
                <p style="font-size:20px; font-weight:bold; color:#ee4d2d;"><?= $rank_prices['Kim Cương'] ?></p>
                <div class="member-benefits">
                    <p>✓ Giảm giá 15% cho đơn hàng</p>
                    <p>✓ Tích lũy điểm thưởng</p>
                    <p>✓ Nhận voucher đặc biệt</p>
                    <p>✓ Ưu tiên hỗ trợ khách hàng</p>
                    <p>✓ Nhận ưu đãi độc quyền</p>
                </div>
                <?php if (!$is_logged_in): ?>
                    <button class="member-register" type="button" onclick="window.location.href='dangky.php?rank=Kim Cương'">Nâng cấp</button>
                <?php elseif ($current_level == 3): ?>
                    <button class="member-register" type="button" disabled style="background:#4caf50; cursor:default;">Đang sử dụng</button>
                <?php else: ?>
                    <button class="member-register" type="button" onclick="moBangNangCap('Kim Cương', '<?= $rank_prices['Kim Cương'] ?>')">Nâng cấp</button>
                <?php endif; ?>
            </article>
        </div>
    </section>
</main>

<div class="popup-overlay" id="popup-nangcap">
    <div class="popup-container">
        <div class="popup-header">
            <div>
                <h2>Nâng cấp gói thành viên</h2>
                <p>Chọn hình thức đóng tiền để nâng cấp</p>
            </div>
            <button type="button" class="popup-close" onclick="document.getElementById('popup-nangcap').classList.remove('active')">×</button>
        </div>
        <form method="post" action="thanhvien.php" class="popup-content">
            <input type="hidden" id="target_rank" name="target_rank" value="">
            <div class="order-summary">
                <p style="margin:0;"><strong>Gói nâng cấp:</strong> Thành viên <span id="ten-goi"></span></p>
                <p style="margin:6px 0 0;"><strong>Giá gói:</strong> <span id="gia-goi" style="color:#ee4d2d; font-weight:bold;"></span></p>
            </div>

            <div class="form-group">
                <label>Hình thức đóng tiền</label>
                <div class="payment-method">
                    <label class="payment-option">
                        <input type="radio" id="pay-cash" name="pay_method" value="Tiền mặt" checked onchange="document.getElementById('qr-member-box').style.display='none'">
                        <div>
                            <strong>Đóng bằng tiền mặt</strong>
                            <p>Thanh toán trực tiếp tại cửa hàng hoặc nhân viên giao hàng</p>
                        </div>
                    </label>
                    <label class="payment-option">
                        <input type="radio" id="pay-qr" name="pay_method" value="Chuyển khoản QR" onchange="document.getElementById('qr-member-box').style.display='block'">
                        <div>
                            <strong>Chuyển khoản QR</strong>
                            <p>Quét mã VietQR để thanh toán ngay</p>
                        </div>
                    </label>
                </div>
                <div id="qr-member-box" style="display:none; text-align:center; margin-top:12px;">
                    <p style="margin:0 0 8px; font-weight:600;">Quét mã QR để thanh toán:</p>
                    <img src="anh html/images/qr-thanhtoan.jpg" alt="Mã QR thanh toán" style="max-width:260px; border-radius:8px; border:1px solid #ddd;">
                </div>
            </div>

            <div class="popup-actions">
                <button type="button" class="btn-back" onclick="document.getElementById('popup-nangcap').classList.remove('active')">Quay lại</button>
                <button type="submit" name="confirm_upgrade" value="1" class="btn-confirm">Xác nhận nâng cấp</button>
            </div>
        </form>
    </div>
</div>

<script>
function moBangNangCap(rank, price) {
    document.getElementById('target_rank').value = rank;
    document.getElementById('ten-goi').innerText = rank;
    document.getElementById('gia-goi').innerText = price;
    document.getElementById('pay-cash').checked = true;
    document.getElementById('qr-member-box').style.display = 'none';
    document.getElementById('popup-nangcap').classList.add('active');
}
</script>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
