<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/orders.php';
require_once __DIR__ . '/includes/validators.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Phương thức không được hỗ trợ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (is_logged_in()) {
    refresh_session_user();
}

$request_type = trim((string)($_POST['request_type'] ?? ''));
$raw_method = trim((string)($_POST['payment_method'] ?? 'QR'));
$payment_method = normalize_payment_method($raw_method);

$uid = isset($_SESSION['user']['user_id']) ? (int)$_SESSION['user']['user_id'] : null;
$cust_name = normalize_whitespace($_POST['customer_name'] ?? ($_SESSION['user']['fullname'] ?? 'Khách hàng'));
$cust_phone = normalize_vn_phone($_POST['customer_phone'] ?? ($_SESSION['user']['phone'] ?? ''));
$cust_email = normalize_gmail($_POST['customer_email'] ?? ($_SESSION['user']['email'] ?? ''));
$target_rank = '';
$billing_cycle = normalize_billing_cycle($_POST['billing_cycle'] ?? 'monthly');
$amount = 0;

if ($request_type === 'register_membership') {
    if ($payment_method !== 'QR') {
        echo json_encode(['ok' => false, 'error' => 'Đăng ký hạng thành viên chỉ hỗ trợ thanh toán Chuyển khoản QR.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $target_rank = trim((string)($_POST['target_rank'] ?? ''));
    if (!in_array($target_rank, ['Bạc', 'Vàng', 'Kim Cương'], true)) {
        echo json_encode(['ok' => false, 'error' => 'Vui lòng chọn hạng thành viên trả phí hợp lệ (Bạc, Vàng hoặc Kim Cương).'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $amount = get_membership_price($target_rank, $billing_cycle);
} elseif ($request_type === 'upgrade_membership') {
    if (!is_logged_in()) {
        echo json_encode(['ok' => false, 'error' => 'Vui lòng đăng nhập để nâng cấp hạng thành viên.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($payment_method !== 'QR') {
        echo json_encode(['ok' => false, 'error' => 'Nâng cấp hạng thành viên chỉ hỗ trợ thanh toán Chuyển khoản QR.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $target_rank = trim((string)($_POST['target_rank'] ?? ''));
    if (!in_array($target_rank, ['Bạc', 'Vàng', 'Kim Cương'], true)) {
        echo json_encode(['ok' => false, 'error' => 'Gói thành viên không hợp lệ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $current_rank = $_SESSION['user']['member_rank'] ?? 'Không hạng';
    if (get_rank_level($current_rank) >= get_rank_level($target_rank)) {
        echo json_encode(['ok' => false, 'error' => "Bạn đang ở hạng $current_rank. Chỉ có thể nâng cấp lên hạng cao hơn hạng hiện tại."], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $amount = get_membership_price($target_rank, $billing_cycle);
} elseif ($request_type === 'order') {
    if ($payment_method === 'COD') {
        echo json_encode(['ok' => false, 'error' => 'Thanh toán tiền mặt (COD) không cần lấy mã xác nhận Admin, bạn có thể bấm Đặt hàng ngay!'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $totals = calculate_cart_totals();
    if (empty($_SESSION['cart'])) {
        echo json_encode(['ok' => false, 'error' => 'Giỏ hàng đang trống hoặc các món đã hết, không thể tạo mã thanh toán.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $amount = (int)$totals['total'];
    if ($cust_name === '') {
        $cust_name = 'Khách đặt món';
    }
} elseif ($request_type === 'catering_deposit') {
    if ($payment_method !== 'QR') {
        echo json_encode(['ok' => false, 'error' => 'Đặt tiệc chỉ hỗ trợ thanh toán đặt cọc qua Chuyển khoản QR.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $party_tier = trim((string)($_POST['party_tier'] ?? ''));
    $custom_guests = $_POST['custom_guests'] ?? 0;
    $food_qty = $_POST['food_qty'] ?? [];
    $avail_foods = get_all_foods(true);
    $user_rank = $_SESSION['user']['member_rank'] ?? 'Không hạng';
    $calc = calculate_catering_from_foods($party_tier, $custom_guests, $food_qty, $avail_foods, $user_rank);
    if (!$calc['valid']) {
        echo json_encode(['ok' => false, 'error' => $calc['error']], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $amount = (int)$calc['deposit_amount'];
    if ($cust_name === '') {
        $cust_name = 'Khách đặt tiệc';
    }
} else {
    echo json_encode(['ok' => false, 'error' => 'Loại yêu cầu thanh toán không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$now_ts = time();
$cooldown_sec = 10;
$last_sent = (int)($_SESSION['last_payment_code_sent'][$request_type] ?? 0);
if ($last_sent > 0 && ($now_ts - $last_sent) < $cooldown_sec) {
    $remaining = $cooldown_sec - ($now_ts - $last_sent);
    disconnect_db();
    echo json_encode([
        'ok' => false,
        'cooldown_remaining' => $remaining,
        'error' => "Mã xác nhận đã được gửi! Vui lòng chờ {$remaining} giây để gửi lại."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$res = create_payment_code_request(
    $request_type,
    $payment_method,
    $uid,
    $cust_name,
    $cust_phone,
    $cust_email,
    $target_rank,
    $amount,
    '',
    $billing_cycle
);
disconnect_db();

if (!$res || !$res['ok']) {
    echo json_encode(['ok' => false, 'error' => 'Không thể tạo mã xác nhận thanh toán lúc này.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['pending_payment_req'])) {
    $_SESSION['pending_payment_req'] = [];
}
if (!isset($_SESSION['last_payment_code_sent'])) {
    $_SESSION['last_payment_code_sent'] = [];
}
$_SESSION['pending_payment_req'][$request_type] = (int)$res['request_id'];
$_SESSION['last_payment_code_sent'][$request_type] = $now_ts;

echo json_encode([
    'ok' => true,
    'request_id' => (int)$res['request_id'],
    'reference_code' => $res['reference_code'],
    'amount' => (int)$res['amount'],
    'payment_method' => $res['payment_method'],
    'cooldown' => $cooldown_sec,
    'message' => 'Đã gửi mã xác nhận thanh toán (' . format_payment_method($payment_method) . ' - ' . number_format($amount, 0, ',', '.') . 'đ) tới Gmail Admin! Vui lòng liên hệ Admin lấy mã 6 số và nhập vào ô bên dưới (có thể gửi lại sau 10 giây).'
], JSON_UNESCAPED_UNICODE);
