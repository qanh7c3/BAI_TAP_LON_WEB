<?php
require_once __DIR__ . '/../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
refresh_session_user();
$current_user = isset($_SESSION['user']) ? $_SESSION['user']['fullname'] : '';
$current_rank = isset($_SESSION['user']) ? $_SESSION['user']['member_rank'] : '';
$current_is_admin = is_admin();
$page_title = isset($page_title) ? $page_title : 'Doof Food - Website đặt đồ ăn';
$cart_count = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $c) {
        $cart_count += $c['quantity'];
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>
<body>
    <header>
        <div class="logo">
            <a href="index.php">
                <img width="300px" src="anh html/images/1793013929461_8924446136831943708_g6147288263816683401_651cab4cb875ba927a2cfc3bd7e672c3.jpg" alt="Doof Food">
            </a>
        </div>
        <nav>
            <ul>
                <li><a href="index.php">Trang chủ</a></li>
                <li><a href="thucdon.php">Thực đơn</a></li>
                <li><a href="khuyenmai.php">Khuyến mãi</a></li>
                <li><a href="cuahang.php">Hệ thống cửa hàng</a></li>
                <li><a href="thanhvien.php">Ưu đãi thành viên</a></li>
                <li><a href="dattiec.php">Đặt tiệc</a></li>
                <li><a href="donhang.php"><i class="fa-solid fa-receipt"></i> Đơn hàng</a></li>
                <li>
                    <a href="giohang.php">
                        <i class="fa-solid fa-cart-shopping"></i>
                        Giỏ hàng
                        <span id="cart-count"><?= $cart_count ?></span>
                    </a>
                </li>
                <?php if ($current_is_admin): ?>
                    <li><a href="admin-dashboard.php" class="nav-admin-link"><i class="fa-solid fa-shield-halved"></i> Quản trị Admin</a></li>
                <?php endif; ?>
            </ul>
        </nav>
        <div class="user-action" style="margin-top:8px;">
            <?php if ($current_user): ?>
                <span>Xin chào: <a href="profile.php"><strong><?= htmlspecialchars($current_user) ?></strong></a> (<?= htmlspecialchars($current_rank) ?>)</span> |
                <a href="profile.php"><i class="fa-solid fa-user"></i> Trang cá nhân</a> |
                <a href="doi-mat-khau.php">Đổi mật khẩu</a> |
                <a href="logout.php">Đăng xuất</a>
            <?php else: ?>
                <a href="login.php">Đăng nhập</a> |
                <a href="dangky.php">Đăng ký</a>
            <?php endif; ?>
        </div>
    </header>

    <?php if (isset($_GET['error']) && $_GET['error'] === 'forbidden'): ?>
        <div class="container" style="margin-top:16px;">
            <div class="alert alert-error">Bạn không có quyền truy cập khu vực quản trị. Chỉ tài khoản Admin mới được phép thực hiện thao tác này.</div>
        </div>
    <?php endif; ?>

    <?php echo $content; ?>

    <footer class="footer">
        <div class="footer-container">
            <div class="footer-section">
                <h3>Thông tin liên hệ</h3>
                <p>Hotline: 0123 456 789</p>
                <p>Email: dooffood@gmail.com</p>
                <p>Địa chỉ: Hải Phòng, Việt Nam</p>
            </div>
            <div class="footer-section">
                <h3>Về chúng tôi</h3>
                <p>Mang đến những món ăn đặc trưng của Hải Phòng, giúp khách hàng dễ dàng khám phá ẩm thực địa phương.</p>
                <a href="cuahang.php">Hệ thống cửa hàng</a>
            </div>
            <div class="footer-section">
                <h3>Hỗ trợ khách hàng</h3>
                <a href="thucdon.php">Thực đơn</a> |
                <a href="khuyenmai.php">Khuyến mãi</a> |
                <a href="dattiec.php">Đặt tiệc</a> |
                <a href="thanhvien.php">Thành viên</a>
            </div>
            <div class="footer-section">
                <h3>Kết nối với chúng tôi</h3>
                <a href="#">Facebook</a>
                <a href="#">Instagram</a>
                <a href="#">TikTok</a>
            </div>
        </div>
        <div class="footer-bottom">
            <?php if ($current_user): ?>
                <p>Đăng nhập bởi: <strong><?= htmlspecialchars($current_user) ?></strong></p>
            <?php endif; ?>
            <p>&copy; 2026 Doof Food. Bản quyền thuộc về website.</p>
        </div>
    </footer>

    <div id="app-global-modal" class="app-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="app-modal-title" onclick="if(event.target===this) closeAppAlert();">
        <div class="app-modal-box">
            <button type="button" class="app-modal-close" aria-label="Đóng thông báo" onclick="closeAppAlert()">&times;</button>
            <div id="app-modal-icon" class="app-modal-icon success"><i class="fa-solid fa-circle-check"></i></div>
            <h3 id="app-modal-title" class="app-modal-title">Thông báo</h3>
            <div id="app-modal-body" class="app-modal-body"></div>
            <button type="button" id="app-modal-ok" class="app-modal-btn success" onclick="closeAppAlert()">Đã hiểu</button>
        </div>
    </div>

    <script>
    (function() {
        var iconMap = {
            success: '<i class="fa-solid fa-circle-check"></i>',
            error: '<i class="fa-solid fa-triangle-exclamation"></i>',
            warning: '<i class="fa-solid fa-circle-exclamation"></i>'
        };
        var titleMap = {
            success: 'Thông báo thành công',
            error: 'Cảnh báo / Lỗi xác thực',
            warning: 'Cảnh báo hệ thống'
        };

        window.showAppAlert = function(type, title, messageHtml) {
            var t = (type === 'error' || type === 'warning' || type === 'success') ? type : 'success';
            var modal = document.getElementById('app-global-modal');
            var iconEl = document.getElementById('app-modal-icon');
            var titleEl = document.getElementById('app-modal-title');
            var bodyEl = document.getElementById('app-modal-body');
            var okBtn = document.getElementById('app-modal-ok');
            if (!modal || !bodyEl) return;

            iconEl.className = 'app-modal-icon ' + t;
            iconEl.innerHTML = iconMap[t];
            titleEl.textContent = title || titleMap[t];
            bodyEl.innerHTML = messageHtml || '';
            okBtn.className = 'app-modal-btn ' + t;
            modal.classList.add('active');
        };

        window.closeAppAlert = function() {
            var modal = document.getElementById('app-global-modal');
            if (modal) modal.classList.remove('active');
        };

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                window.closeAppAlert();
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            var alerts = document.querySelectorAll('.alert-success, .alert-error, .alert-warning');
            if (!alerts || alerts.length === 0) return;
            var pickedType = 'success';
            var chunks = [];
            alerts.forEach(function(el) {
                if (el.getAttribute('data-inline-keep') === '1') return;
                var html = (el.innerHTML || '').trim();
                if (!html) return;
                if (el.classList.contains('alert-error')) {
                    pickedType = 'error';
                } else if (el.classList.contains('alert-warning') && pickedType !== 'error') {
                    pickedType = 'warning';
                }
                chunks.push('<div style="margin-bottom:8px;">' + html + '</div>');
                el.style.display = 'none';
            });
            if (chunks.length > 0) {
                window.showAppAlert(pickedType, titleMap[pickedType], chunks.join(''));
            }
        });

        function resolveLiveScheduleStep(el, nowSec, baseIdx) {
            var rawSched = el.getAttribute('data-schedule') || '';
            if (!rawSched) return { idx: baseIdx, schedule: null };
            try {
                var sched = JSON.parse(rawSched);
                if (!Array.isArray(sched) || sched.length === 0) return { idx: baseIdx, schedule: null };
                var effIdx = baseIdx;
                for (var i = 0; i < sched.length; i++) {
                    if (nowSec >= sched[i].ts && sched[i].idx > effIdx) {
                        effIdx = sched[i].idx;
                    }
                }
                return { idx: effIdx, schedule: sched };
            } catch (e) {
                return { idx: baseIdx, schedule: null };
            }
        }

        function formatMmSs(sec) {
            sec = Math.max(0, sec);
            var m = Math.floor(sec / 60);
            var s = sec % 60;
            return (m < 10 ? '0' : '') + m + 'p ' + (s < 10 ? '0' : '') + s + 's';
        }

        function refreshLiveOrderEtas() {
            var nowSec = Math.floor(Date.now() / 1000);
            var stepIcons = [
                'fa-hourglass-half',
                'fa-fire-burner',
                'fa-box-open',
                'fa-motorcycle',
                'fa-location-arrow',
                'fa-bell',
                'fa-circle-check'
            ];

            var steppers = document.querySelectorAll('.order-stepper');
            if (steppers && steppers.length > 0) {
                steppers.forEach(function(box) {
                    var curStatus = box.getAttribute('data-status') || '';
                    if (curStatus === 'Chờ xác nhận QR' || curStatus === 'Đã hủy') return;

                    var baseIdx = parseInt(box.getAttribute('data-step-idx') || '0', 10);
                    var resolved = resolveLiveScheduleStep(box, nowSec, baseIdx);
                    var sched = resolved.schedule;
                    if (!sched) return;

                    var effIdx = resolved.idx;
                    var curStepObj = sched[effIdx] || sched[0];
                    var totalSteps = sched.length;
                    var stepNum = effIdx + 1;
                    var pct = Math.round((stepNum / totalSteps) * 100);

                    box.classList.remove('is-active', 'is-shipping', 'is-done');
                    if (effIdx >= totalSteps - 1) {
                        box.classList.add('is-done');
                    } else if (effIdx >= 3) {
                        box.classList.add('is-shipping');
                    } else {
                        box.classList.add('is-active');
                    }

                    var txtEl = box.querySelector('.single-step-text');
                    var numEl = box.querySelector('.single-step-num');
                    var fillEl = box.querySelector('.order-progress-fill');
                    var iconEl = box.querySelector('.single-step-icon');
                    var nextEl = box.querySelector('.order-single-next');

                    if (txtEl) txtEl.textContent = curStepObj.status;
                    if (numEl) numEl.textContent = String(stepNum);
                    if (fillEl) fillEl.style.width = pct + '%';
                    if (iconEl) iconEl.className = 'fa-solid ' + (stepIcons[effIdx] || 'fa-receipt') + ' single-step-icon';

                    if (nextEl) {
                        if (effIdx >= totalSteps - 1) {
                            nextEl.textContent = 'Đơn hàng đã được giao thành công';
                        } else {
                            var nextObj = sched[effIdx + 1];
                            var rem = Math.max(0, nextObj.ts - nowSec);
                            nextEl.innerHTML = 'Tự động cập nhật sang <strong>' + nextObj.status + '</strong> sau <span class="next-step-countdown">' + formatMmSs(rem) + '</span>';
                        }
                    }

                    var card = box.closest('.order-card, .order-lookup-card');
                    if (card) {
                        var badge = card.querySelector('.badge');
                        if (badge) {
                            badge.textContent = curStepObj.status;
                            badge.className = 'badge ' + curStepObj.badge;
                        }
                        if (effIdx > 0) {
                            var cancelForm = card.querySelector('.btn-cancel-order-form');
                            if (cancelForm) cancelForm.style.display = 'none';
                        }
                    }
                });
            }

            var nodes = document.querySelectorAll('.live-order-eta');
            if (!nodes || nodes.length === 0) return;
            nodes.forEach(function(el) {
                var span = el.querySelector('.eta-live-text');
                if (!span) return;
                var st = el.getAttribute('data-status') || '';
                var prep = parseInt(el.getAttribute('data-prep') || '15', 10);
                var deliv = parseInt(el.getAttribute('data-deliv') || '20', 10);
                var total = parseInt(el.getAttribute('data-total') || String(prep + deliv), 10);
                var etaTs = parseInt(el.getAttribute('data-eta-ts') || '0', 10);
                var etaHm = el.getAttribute('data-eta-hm') || '';

                if (st !== 'Đã hủy' && st !== 'Chờ xác nhận QR' && st !== 'Đã giao' && st !== 'Hoàn thành') {
                    var schedRes = resolveLiveScheduleStep(el, nowSec, 0);
                    if (schedRes.schedule) {
                        var liveIdx = schedRes.idx;
                        for (var k = 0; k < schedRes.schedule.length; k++) {
                            if (schedRes.schedule[k].status === st && schedRes.schedule[k].idx > liveIdx) {
                                liveIdx = schedRes.schedule[k].idx;
                            }
                        }
                        st = schedRes.schedule[liveIdx].status;
                        var etaCard = el.closest('.order-card, .order-lookup-card');
                        if (etaCard) {
                            var b = etaCard.querySelector('.badge');
                            if (b) {
                                b.textContent = st;
                                b.className = 'badge ' + schedRes.schedule[liveIdx].badge;
                            }
                        }
                    }
                }

                if (st === 'Đã giao' || st === 'Hoàn thành') {
                    span.textContent = 'Đã giao thành công (dự tính tổng: ' + total + ' phút = ' + prep + 'p làm + ' + deliv + 'p giao)';
                    return;
                }
                if (st === 'Đã hủy') {
                    span.textContent = 'Đơn hàng đã hủy';
                    return;
                }
                if (st === 'Đã đến') {
                    span.textContent = 'Tài xế đã đến điểm giao! Vui lòng ra nhận hàng (dự tính tổng: ' + total + ' phút)';
                    return;
                }

                var diff = etaTs - nowSec;
                var remainText = '';
                if (diff > 0) {
                    remainText = 'Còn ' + formatMmSs(diff) + ' (dự kiến lúc ' + etaHm + ')';
                } else {
                    remainText = (st === 'Sắp đến') ? 'Sắp giao tới nơi (chỉ còn ít phút)' : 'Đang hoàn tất giao hàng (dự kiến lúc ' + etaHm + ')';
                }

                if (st === 'Sắp đến') {
                    span.textContent = 'Dự tính tổng: ' + total + ' phút • Tài xế sắp đến — ' + remainText;
                } else {
                    span.textContent = 'Dự tính tổng: ' + total + ' phút (chuẩn bị ' + prep + 'p + giao ' + deliv + 'p) • ' + remainText;
                }
            });
        }
        document.addEventListener('DOMContentLoaded', function() {
            refreshLiveOrderEtas();
            setInterval(refreshLiveOrderEtas, 1000);
        });
    })();
    </script>
</body>
</html>
