<?php
require_once 'includes/auth.php';
require_once 'includes/stores.php';

$page_title = 'Hệ thống cửa hàng - Doof Food';
$stores = get_all_stores(true);
disconnect_db();

ob_start();
?>
<main>
    <section class="store-banner">
        <h1>HỆ THỐNG CỬA HÀNG DOOF FOOD</h1>
        <p>Mang hương vị ẩm thực Hải Phòng đến gần hơn với khách hàng.</p>
    </section>

    <section class="store-intro">
        <h2>Về hệ thống cửa hàng</h2>
        <p>
            Doof Food hướng đến việc mang những món ăn đặc trưng của Hải Phòng đến với khách hàng
            thông qua hệ thống cửa hàng và dịch vụ đặt món trực tuyến.
        </p>
    </section>

    <section class="store-section">
        <h2>Thông tin cửa hàng (<?= count($stores) ?> chi nhánh đang hoạt động)</h2>
        <?php if (empty($stores)): ?>
            <p>Hiện chưa có thông tin cửa hàng nào đang hoạt động.</p>
        <?php else: ?>
            <div class="store-list">
                <?php foreach ($stores as $st): ?>
                    <article class="store-card">
                        <h3><?= htmlspecialchars($st['store_name']) ?></h3>
                        <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($st['address']) ?></p>
                        <p><strong>Giờ hoạt động:</strong> <?= htmlspecialchars($st['open_hours']) ?></p>
                        <p><strong>Hotline:</strong> <?= htmlspecialchars($st['phone']) ?></p>
                        <?php if (!empty($st['email'])): ?>
                            <p><strong>Email:</strong> <?= htmlspecialchars($st['email']) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <hr>

    <section class="store-contact">
        <h2>Liên hệ với chúng tôi</h2>
        <p>Nếu cần hỗ trợ, khách hàng có thể liên hệ với Doof Food.</p>
        <p>Email: dooffood@gmail.com | Admin: qanh7c3@gmail.com</p>
        <p>Hotline: 0123 456 789</p>
    </section>
</main>
<?php
$content = ob_get_clean();
include 'layouts/main.php';
?>
