<?php
require_once __DIR__ . '/includes/auth.php';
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

$purpose = trim((string)($_POST['purpose'] ?? ''));
$allowed = ['change_password', 'change_email', 'change_phone', 'forgot_password'];
if (!in_array($purpose, $allowed, true)) {
    echo json_encode(['ok' => false, 'error' => 'Loại yêu cầu OTP không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$target_uid = 0;

if (in_array($purpose, ['change_password', 'change_email', 'change_phone'], true)) {
    if (!is_logged_in()) {
        echo json_encode(['ok' => false, 'error' => 'Vui lòng đăng nhập để thực hiện thao tác này.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $target_uid = (int)$_SESSION['user']['user_id'];
    $user_row = get_user_by_id($target_uid);
    if (!$user_row) {
        echo json_encode(['ok' => false, 'error' => 'Không tìm thấy tài khoản.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $reg_email = normalize_gmail($user_row['email'] ?? '');
    if ($reg_email === '') {
        echo json_encode(['ok' => false, 'error' => 'Tài khoản chưa có Gmail đăng ký để nhận mã xác thực.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($purpose === 'change_password') {
        $cur_pw = (string)($_POST['current_password'] ?? '');
        $e_check = validate_gmail($_POST['current_email'] ?? '', true);
        if ($cur_pw === '' || !verify_user_password($target_uid, $cur_pw)) {
            echo json_encode(['ok' => false, 'error' => 'Mật khẩu hiện tại không đúng.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (!$e_check['valid'] || $e_check['value'] !== $reg_email) {
            echo json_encode(['ok' => false, 'error' => 'Gmail xác nhận không khớp với Gmail đã đăng ký của tài khoản.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } elseif ($purpose === 'change_email') {
        $e_check = validate_gmail($_POST['new_email'] ?? '', true);
        if (!$e_check['valid']) {
            echo json_encode(['ok' => false, 'error' => $e_check['error']], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($e_check['value'] === $reg_email) {
            echo json_encode(['ok' => false, 'error' => 'Gmail mới phải khác Gmail hiện tại.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $dup = user_find_duplicate('', '', $e_check['value'], $target_uid);
        if ($dup !== '') {
            echo json_encode(['ok' => false, 'error' => $dup], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } elseif ($purpose === 'change_phone') {
        $p_check = validate_vn_phone($_POST['new_phone'] ?? '', true);
        if (!$p_check['valid']) {
            echo json_encode(['ok' => false, 'error' => $p_check['error']], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($p_check['value'] === trim((string)($user_row['phone'] ?? ''))) {
            echo json_encode(['ok' => false, 'error' => 'Số điện thoại mới phải khác số điện thoại hiện tại.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $dup = user_find_duplicate('', $p_check['value'], '', $target_uid);
        if ($dup !== '') {
            echo json_encode(['ok' => false, 'error' => $dup], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
} else {
    // forgot_password (public, no current password required)
    $u_check = validate_username($_POST['username'] ?? '');
    $e_check = validate_gmail($_POST['email'] ?? '', true);
    if (!$u_check['valid']) {
        echo json_encode(['ok' => false, 'error' => $u_check['error']], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!$e_check['valid']) {
        echo json_encode(['ok' => false, 'error' => $e_check['error']], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $user_row = get_user_by_username($u_check['value']);
    if (!$user_row || in_array(($user_row['status'] ?? 'active'), ['locked', 'inactive'], true)) {
        echo json_encode(['ok' => false, 'error' => 'Tài khoản không tồn tại hoặc đang bị khóa.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $reg_email = normalize_gmail($user_row['email'] ?? '');
    if ($reg_email === '') {
        echo json_encode(['ok' => false, 'error' => 'Tài khoản này chưa đăng ký Gmail trong hệ thống nên không thể gửi mã khôi phục.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($e_check['value'] !== $reg_email) {
        echo json_encode(['ok' => false, 'error' => 'Gmail bạn nhập không khớp với Gmail đã đăng ký của tài khoản này.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $target_uid = (int)$user_row['user_id'];
}

$now_ts = time();
$cooldown_sec = 10;
$last_sent = (int)($_SESSION['last_user_otp_sent'][$purpose] ?? 0);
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

$otp_err = '';
$res = create_user_otp($target_uid, $purpose, $otp_err);
disconnect_db();

if (!$res || !$res['ok']) {
    echo json_encode(['ok' => false, 'error' => $otp_err ?: 'Không thể gửi mã xác nhận lúc này.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['last_user_otp_sent'])) {
    $_SESSION['last_user_otp_sent'] = [];
}
$_SESSION['last_user_otp_sent'][$purpose] = $now_ts;
if ($purpose === 'forgot_password') {
    $_SESSION['forgot_otp_uid'] = $target_uid;
}

echo json_encode([
    'ok' => true,
    'cooldown' => $cooldown_sec,
    'masked_email' => $res['masked_email'],
    'message' => 'Đã gửi mã xác nhận 6 số về Gmail đã đăng ký (' . $res['masked_email'] . '). Vui lòng kiểm tra hộp thư (có hiệu lực 15 phút)!'
], JSON_UNESCAPED_UNICODE);
