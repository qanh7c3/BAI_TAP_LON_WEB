<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validators.php';
require_once __DIR__ . '/mailer.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in() {
    return !empty($_SESSION['user']) && !empty($_SESSION['user']['user_id']);
}

function is_admin() {
    return !empty($_SESSION['user']) && (($_SESSION['user']['role'] ?? '') === 'admin');
}

function refresh_session_user() {
    if (empty($_SESSION['user']['user_id'])) {
        return null;
    }
    global $conn;
    connect_db();
    $uid = (int)$_SESSION['user']['user_id'];
    $stmt = mysqli_prepare($conn, 'SELECT user_id, username, fullname, phone, email, member_rank, member_billing_cycle, member_expires_at, role, status FROM users WHERE user_id = ? LIMIT 1');
    if (!$stmt) {
        return $_SESSION['user'];
    }
    mysqli_stmt_bind_param($stmt, 'i', $uid);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);

    if (!$row || in_array(($row['status'] ?? 'active'), ['locked', 'inactive'], true)) {
        unset($_SESSION['user']);
        return null;
    }
    $_SESSION['user'] = [
        'user_id' => (int)$row['user_id'],
        'username' => $row['username'],
        'fullname' => $row['fullname'],
        'phone' => $row['phone'] ?? '',
        'email' => $row['email'] ?? '',
        'member_rank' => $row['member_rank'] ?: 'Không hạng',
        'member_billing_cycle' => $row['member_billing_cycle'] ?: 'monthly',
        'member_expires_at' => $row['member_expires_at'] ?? null,
        'role' => $row['role'] ?: 'user',
        'status' => $row['status'] ?: 'active'
    ];
    return $_SESSION['user'];
}

function redirect_if_not_logged_in() {
    if (!is_logged_in() || refresh_session_user() === null) {
        header('Location: login.php');
        exit();
    }
}

function redirect_if_not_admin() {
    if (!is_logged_in() || refresh_session_user() === null) {
        header('Location: login.php');
        exit();
    }
    if (!is_admin()) {
        header('Location: index.php?error=forbidden');
        exit();
    }
}

function login($username, $password, &$error_msg = '') {
    global $conn;
    connect_db();
    $norm_u = normalize_username($username);
    $stmt = mysqli_prepare($conn, 'SELECT user_id, username, password, fullname, phone, email, member_rank, member_billing_cycle, member_expires_at, role, status FROM users WHERE username = ? LIMIT 1');
    if (!$stmt) {
        $error_msg = 'Lỗi kết nối hệ thống.';
        return false;
    }
    mysqli_stmt_bind_param($stmt, 's', $norm_u);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);

    if ($row && password_verify($password, $row['password'])) {
        $st = $row['status'] ?? 'active';
        if ($st === 'locked' || $st === 'inactive') {
            $error_msg = ($st === 'inactive')
                ? 'Tài khoản này đã ngừng hoạt động. Vui lòng liên hệ quản trị viên.'
                : 'Tài khoản này đang bị Admin tạm khóa. Vui lòng liên hệ quản trị viên.';
            return false;
        }
        $_SESSION['user'] = [
            'user_id' => (int)$row['user_id'],
            'username' => $row['username'],
            'fullname' => $row['fullname'],
            'phone' => $row['phone'] ?? '',
            'email' => $row['email'] ?? '',
            'member_rank' => $row['member_rank'] ?: 'Không hạng',
            'member_billing_cycle' => $row['member_billing_cycle'] ?: 'monthly',
            'member_expires_at' => $row['member_expires_at'] ?? null,
            'role' => $row['role'] ?: 'user',
            'status' => $row['status'] ?: 'active'
        ];
        return true;
    }
    $error_msg = 'Sai tên đăng nhập hoặc mật khẩu!';
    return false;
}

function register_user($username, $password, $fullname, $phone, $email = '', $member_rank = 'Không hạng', $billing_cycle = 'monthly') {
    global $conn;
    connect_db();

    $norm_u = normalize_username($username);
    $check = mysqli_prepare($conn, 'SELECT user_id FROM users WHERE username = ? LIMIT 1');
    if (!$check) {
        return false;
    }
    mysqli_stmt_bind_param($check, 's', $norm_u);
    mysqli_stmt_execute($check);
    $res = mysqli_stmt_get_result($check);
    $exists = $res && mysqli_num_rows($res) > 0;
    mysqli_stmt_close($check);
    if ($exists) {
        return false;
    }

    if (!in_array($member_rank, get_allowed_ranks(), true)) {
        $member_rank = 'Không hạng';
    }
    $cycle = normalize_billing_cycle($billing_cycle);
    $expires_at = null;
    if ($member_rank !== 'Không hạng') {
        $expires_at = ($cycle === 'yearly')
            ? date('Y-m-d H:i:s', strtotime('+1 year'))
            : date('Y-m-d H:i:s', strtotime('+1 month'));
    } else {
        $cycle = 'monthly';
    }
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $role = 'user';
    $status = 'active';

    $stmt = mysqli_prepare($conn, 'INSERT INTO users (username, password, fullname, phone, email, member_rank, member_billing_cycle, member_expires_at, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'ssssssssss', $norm_u, $hashed_password, $fullname, $phone, $email, $member_rank, $cycle, $expires_at, $role, $status);
    $ok = mysqli_stmt_execute($stmt);
    $new_id = $ok ? (int)mysqli_insert_id($conn) : 0;
    mysqli_stmt_close($stmt);
    return $ok ? $new_id : false;
}

function user_find_duplicate($username, $phone, $email, $exclude_user_id = 0) {
    global $conn;
    connect_db();
    $ex = (int)$exclude_user_id;
    $n_user = normalize_username($username);
    $n_phone = trim((string)$phone);
    $n_mail = normalize_gmail($email);

    $stmt = mysqli_prepare($conn, 'SELECT user_id, username, phone, email FROM users WHERE user_id != ?');
    if (!$stmt) {
        return '';
    }
    mysqli_stmt_bind_param($stmt, 'i', $ex);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $err = '';
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        if ($n_user !== '' && normalize_username($row['username']) === $n_user) {
            $err = 'Tên đăng nhập "' . $n_user . '" đã tồn tại trong hệ thống.';
            break;
        }
        if ($n_phone !== '' && trim((string)$row['phone']) === $n_phone) {
            $err = 'Số điện thoại "' . $n_phone . '" đã được sử dụng bởi tài khoản khác.';
            break;
        }
        if ($n_mail !== '' && normalize_gmail($row['email'] ?? '') === $n_mail) {
            $err = 'Gmail "' . $n_mail . '" đã được sử dụng bởi tài khoản khác.';
            break;
        }
    }
    mysqli_stmt_close($stmt);
    return $err;
}

function upgrade_member_rank($user_id, $new_rank, $billing_cycle = 'monthly') {
    global $conn;
    connect_db();
    if (!in_array($new_rank, get_allowed_ranks(), true)) {
        return false;
    }
    $uid = (int)$user_id;
    $cycle = normalize_billing_cycle($billing_cycle);
    $expires_at = null;
    if ($new_rank !== 'Không hạng') {
        $expires_at = ($cycle === 'yearly')
            ? date('Y-m-d H:i:s', strtotime('+1 year'))
            : date('Y-m-d H:i:s', strtotime('+1 month'));
    } else {
        $cycle = 'monthly';
    }
    $stmt = mysqli_prepare($conn, 'UPDATE users SET member_rank = ?, member_billing_cycle = ?, member_expires_at = ? WHERE user_id = ?');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'sssi', $new_rank, $cycle, $expires_at, $uid);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    if ($ok && isset($_SESSION['user']) && (int)$_SESSION['user']['user_id'] === $uid) {
        $_SESSION['user']['member_rank'] = $new_rank;
        $_SESSION['user']['member_billing_cycle'] = $cycle;
        $_SESSION['user']['member_expires_at'] = $expires_at;
    }
    return $ok;
}

function cancel_member_rank($user_id) {
    return upgrade_member_rank($user_id, 'Không hạng', 'monthly');
}

function get_user_by_id($user_id) {
    global $conn;
    connect_db();
    $uid = (int)$user_id;
    $stmt = mysqli_prepare($conn, 'SELECT user_id, username, fullname, phone, email, member_rank, member_billing_cycle, member_expires_at, role, status FROM users WHERE user_id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 'i', $uid);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row;
}

function verify_user_password($user_id, $plain_password) {
    global $conn;
    connect_db();
    $uid = (int)$user_id;
    $stmt = mysqli_prepare($conn, 'SELECT password FROM users WHERE user_id = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'i', $uid);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return !empty($row['password']) && password_verify((string)$plain_password, $row['password']);
}

function get_user_by_username($username) {
    global $conn;
    connect_db();
    $norm_u = normalize_username($username);
    $stmt = mysqli_prepare($conn, 'SELECT user_id, username, password, fullname, phone, email, member_rank, role, status FROM users WHERE username = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 's', $norm_u);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row;
}

function get_all_users($search = '') {
    global $conn;
    connect_db();
    $search = trim((string)$search);
    if ($search !== '') {
        $like = '%' . $search . '%';
        $stmt = mysqli_prepare($conn, 'SELECT user_id, username, fullname, phone, email, member_rank, role, status FROM users WHERE username LIKE ? OR fullname LIKE ? OR phone LIKE ? OR email LIKE ? ORDER BY user_id ASC');
        mysqli_stmt_bind_param($stmt, 'ssss', $like, $like, $like, $like);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $rows = [];
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $rows[] = $row;
        }
        mysqli_stmt_close($stmt);
        return $rows;
    }
    $res = mysqli_query($conn, 'SELECT user_id, username, fullname, phone, email, member_rank, role, status FROM users ORDER BY user_id ASC');
    $rows = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function admin_update_user($user_id, $fullname, $phone, $email, $member_rank, $role, $status) {
    global $conn;
    connect_db();
    $uid = (int)$user_id;
    if (!in_array($member_rank, get_allowed_ranks(), true)) {
        $member_rank = 'Không hạng';
    }
    $role = ($role === 'admin') ? 'admin' : 'user';
    if (!in_array($status, ['active', 'locked', 'inactive'], true)) {
        $status = 'active';
    }

    $stmt = mysqli_prepare($conn, 'UPDATE users SET fullname = ?, phone = ?, email = ?, member_rank = ?, role = ?, status = ? WHERE user_id = ?');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'ssssssi', $fullname, $phone, $email, $member_rank, $role, $status, $uid);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    if ($ok && isset($_SESSION['user']) && (int)$_SESSION['user']['user_id'] === $uid) {
        refresh_session_user();
    }
    return $ok;
}

function admin_reset_user_password($user_id, $new_password_plain) {
    global $conn;
    connect_db();
    $uid = (int)$user_id;
    $hash = password_hash($new_password_plain, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conn, 'UPDATE users SET password = ? WHERE user_id = ?');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'si', $hash, $uid);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function admin_delete_user($user_id, &$err = '') {
    global $conn;
    connect_db();
    $uid = (int)$user_id;
    if (isset($_SESSION['user']) && (int)$_SESSION['user']['user_id'] === $uid) {
        $err = 'Không thể xóa tài khoản Admin đang đăng nhập.';
        return false;
    }
    $target = get_user_by_id($uid);
    if (!$target) {
        $err = 'Không tìm thấy tài khoản.';
        return false;
    }
    if ($target['role'] === 'admin') {
        $res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE role = 'admin' AND status = 'active'");
        $c = $res ? (int)mysqli_fetch_assoc($res)['c'] : 0;
        if ($c <= 1 && ($target['status'] ?? 'active') === 'active') {
            $err = 'Không thể vô hiệu hóa Admin duy nhất đang hoạt động trong hệ thống.';
            return false;
        }
    }
    $stmt = mysqli_prepare($conn, "UPDATE users SET status = 'inactive' WHERE user_id = ?");
    if (!$stmt) {
        $err = 'Lỗi vô hiệu hóa tài khoản.';
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'i', $uid);
    $ok = mysqli_stmt_execute($stmt);
    $affected = $ok ? mysqli_stmt_affected_rows($stmt) : 0;
    mysqli_stmt_close($stmt);
    if (!$ok) {
        $err = 'Lỗi vô hiệu hóa tài khoản.';
        return false;
    }
    if ($affected <= 0) {
        $err = 'Tài khoản đã ở trạng thái ngừng hoạt động trước đó.';
        return false;
    }
    return true;
}

function create_password_request($username_or_id, $email, $new_password_plain, $source = 'change', $reason = '', &$err = '') {
    global $conn;
    connect_db();

    $user = is_int($username_or_id) ? get_user_by_id($username_or_id) : get_user_by_username($username_or_id);
    if (!$user) {
        $err = 'Không tìm thấy tài khoản trong hệ thống.';
        return false;
    }
    if (in_array(($user['status'] ?? 'active'), ['locked', 'inactive'], true)) {
        $err = 'Tài khoản đang bị khóa hoặc ngừng hoạt động, không thể gửi yêu cầu đổi mật khẩu.';
        return false;
    }

    $stored_email = normalize_gmail($user['email'] ?? '');
    $submitted_email = normalize_gmail($email);
    if ($source === 'forgot') {
        if ($stored_email === '') {
            $err = 'Tài khoản này chưa cập nhật Gmail trong hệ thống nên không thể tự đặt lại mật khẩu. Vui lòng liên hệ Admin.';
            return false;
        }
        if ($submitted_email === '' || $submitted_email !== $stored_email) {
            $err = 'Gmail bạn nhập không khớp với Gmail đã đăng ký của tài khoản này.';
            return false;
        }
    }
    $contact_email = $submitted_email !== '' ? $submitted_email : $stored_email;

    $token = bin2hex(random_bytes(16));
    $hash = password_hash($new_password_plain, PASSWORD_DEFAULT);
    $uid = (int)$user['user_id'];
    $uname = $user['username'];

    $stmt = mysqli_prepare($conn, "INSERT INTO tb_password_requests (token, user_id, username, user_email, new_password_hash, request_source, reason, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
    if (!$stmt) {
        $err = 'Không thể lưu yêu cầu đổi mật khẩu.';
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'sisssss', $token, $uid, $uname, $contact_email, $hash, $source, $reason);
    $ok = mysqli_stmt_execute($stmt);
    $req_id = $ok ? (int)mysqli_insert_id($conn) : 0;
    mysqli_stmt_close($stmt);
    if (!$ok) {
        $err = 'Lỗi hệ thống khi tạo yêu cầu đổi mật khẩu.';
        return false;
    }

    $base_url = get_app_base_url();
    $approve_url = $base_url . '/admin-confirm.php?type=password&action=approve&token=' . urlencode($token);
    $reject_url = $base_url . '/admin-confirm.php?type=password&action=reject&token=' . urlencode($token);
    $panel_url = $base_url . '/admin-requests.php';

    $source_label = ($source === 'forgot') ? 'Quên mật khẩu' : 'Đổi mật khẩu tài khoản';
    $subject = "[Doof Food] Yêu cầu $source_label - tài khoản $uname";
    $body = '<h3>Yêu cầu thay đổi mật khẩu cần Admin phê duyệt</h3>'
        . '<ul>'
        . '<li><strong>Tài khoản:</strong> ' . htmlspecialchars($uname) . ' (' . htmlspecialchars($user['fullname']) . ')</li>'
        . '<li><strong>Gmail liên hệ:</strong> ' . htmlspecialchars($contact_email ?: 'Chưa cập nhật') . '</li>'
        . '<li><strong>Loại yêu cầu:</strong> ' . htmlspecialchars($source_label) . '</li>'
        . '<li><strong>Lý do:</strong> ' . htmlspecialchars($reason ?: 'Không có') . '</li>'
        . '<li><strong>Mã yêu cầu:</strong> #' . $req_id . '</li>'
        . '</ul>'
        . '<p>Vui lòng xác nhận yêu cầu:</p>'
        . '<p><a href="' . htmlspecialchars($approve_url) . '" style="background:#28a745;color:#fff;padding:10px 16px;text-decoration:none;border-radius:4px;">Phê duyệt đổi mật khẩu</a> '
        . '<a href="' . htmlspecialchars($reject_url) . '" style="background:#dc3545;color:#fff;padding:10px 16px;text-decoration:none;border-radius:4px;margin-left:8px;">Từ chối</a></p>'
        . '<p>Hoặc quản lý tại: <a href="' . htmlspecialchars($panel_url) . '">' . htmlspecialchars($panel_url) . '</a></p>';

    $mail_res = send_admin_notification($subject, $body);
    return [
        'ok' => true,
        'request_id' => $req_id,
        'token' => $token,
        'mail' => $mail_res
    ];
}

function get_password_requests($status_filter = 'all') {
    global $conn;
    connect_db();
    if ($status_filter !== 'all') {
        $stmt = mysqli_prepare($conn, 'SELECT pr.*, u.fullname FROM tb_password_requests pr LEFT JOIN users u ON pr.user_id = u.user_id WHERE pr.status = ? ORDER BY pr.created_at DESC, pr.request_id DESC');
        mysqli_stmt_bind_param($stmt, 's', $status_filter);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $rows = [];
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $rows[] = $row;
        }
        mysqli_stmt_close($stmt);
        return $rows;
    }
    $res = mysqli_query($conn, 'SELECT pr.*, u.fullname FROM tb_password_requests pr LEFT JOIN users u ON pr.user_id = u.user_id ORDER BY pr.created_at DESC, pr.request_id DESC');
    $rows = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function get_user_password_requests($user_id) {
    global $conn;
    connect_db();
    $uid = (int)$user_id;
    $stmt = mysqli_prepare($conn, 'SELECT request_id, request_source, reason, status, admin_note, created_at, processed_at FROM tb_password_requests WHERE user_id = ? ORDER BY created_at DESC LIMIT 10');
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, 'i', $uid);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function approve_password_request($token, $admin_note = '', &$err = '') {
    global $conn;
    connect_db();
    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, 'SELECT * FROM tb_password_requests WHERE token = ? LIMIT 1 FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 's', $token);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $req = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if (!$req) {
            throw new Exception('Không tìm thấy yêu cầu đổi mật khẩu.');
        }
        if ($req['status'] !== 'pending') {
            throw new Exception('Yêu cầu này đã được xử lý trước đó (' . $req['status'] . ').');
        }

        $upd_user = mysqli_prepare($conn, 'UPDATE users SET password = ? WHERE user_id = ?');
        mysqli_stmt_bind_param($upd_user, 'si', $req['new_password_hash'], $req['user_id']);
        if (!mysqli_stmt_execute($upd_user)) {
            mysqli_stmt_close($upd_user);
            throw new Exception('Không thể cập nhật mật khẩu mới cho người dùng.');
        }
        mysqli_stmt_close($upd_user);

        $upd_req = mysqli_prepare($conn, "UPDATE tb_password_requests SET status = 'approved', admin_note = ?, processed_at = NOW() WHERE request_id = ?");
        mysqli_stmt_bind_param($upd_req, 'si', $admin_note, $req['request_id']);
        mysqli_stmt_execute($upd_req);
        mysqli_stmt_close($upd_req);

        mysqli_commit($conn);

        if (!empty($req['user_email'])) {
            send_admin_notification(
                '[Doof Food] Yêu cầu đổi mật khẩu đã được phê duyệt',
                '<p>Xin chào <strong>' . htmlspecialchars($req['username']) . '</strong>,</p><p>Admin đã phê duyệt yêu cầu đổi mật khẩu của bạn. Bạn có thể đăng nhập ngay bằng mật khẩu mới.</p>',
                $req['user_email']
            );
        }
        return $req;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $err = $e->getMessage();
        return false;
    }
}

function reject_password_request($token, $admin_note = '', &$err = '') {
    global $conn;
    connect_db();
    $stmt = mysqli_prepare($conn, 'SELECT * FROM tb_password_requests WHERE token = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $token);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $req = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);

    if (!$req) {
        $err = 'Không tìm thấy yêu cầu đổi mật khẩu.';
        return false;
    }
    if ($req['status'] !== 'pending') {
        $err = 'Yêu cầu này đã được xử lý trước đó (' . $req['status'] . ').';
        return false;
    }

    $upd = mysqli_prepare($conn, "UPDATE tb_password_requests SET status = 'rejected', admin_note = ?, processed_at = NOW() WHERE request_id = ?");
    mysqli_stmt_bind_param($upd, 'si', $admin_note, $req['request_id']);
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);

    if (!empty($req['user_email'])) {
        send_admin_notification(
            '[Doof Food] Yêu cầu đổi mật khẩu bị từ chối',
            '<p>Xin chào <strong>' . htmlspecialchars($req['username']) . '</strong>,</p><p>Yêu cầu đổi mật khẩu của bạn chưa được Admin chấp thuận.' . ($admin_note !== '' ? ' Ghi chú: ' . htmlspecialchars($admin_note) : '') . '</p>',
            $req['user_email']
        );
    }
    return $req;
}

function mask_email_address($email) {
    $email = trim((string)$email);
    $parts = explode('@', $email, 2);
    if (count($parts) !== 2) {
        return $email;
    }
    $local = $parts[0];
    $domain = $parts[1];
    $len = strlen($local);
    if ($len <= 2) {
        return substr($local, 0, 1) . '*@' . $domain;
    }
    return substr($local, 0, 2) . str_repeat('*', max(2, $len - 3)) . substr($local, -1) . '@' . $domain;
}

function create_user_otp($user_id, $purpose, &$err = '') {
    global $conn;
    connect_db();
    $uid = (int)$user_id;
    $allowed_purposes = ['change_password', 'change_email', 'change_phone', 'forgot_password'];
    if (!in_array($purpose, $allowed_purposes, true)) {
        $err = 'Mục đích xác thực OTP không hợp lệ.';
        return false;
    }
    $user = get_user_by_id($uid);
    if (!$user || in_array(($user['status'] ?? 'active'), ['locked', 'inactive'], true)) {
        $err = 'Tài khoản không tồn tại hoặc đang bị khóa.';
        return false;
    }
    $target_email = normalize_gmail($user['email'] ?? '');
    if ($target_email === '' || !filter_var($target_email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Tài khoản chưa đăng ký Gmail hợp lệ nên không thể gửi mã OTP.';
        return false;
    }

    $inv = mysqli_prepare($conn, "UPDATE tb_user_otp SET status = 'superseded' WHERE user_id = ? AND purpose = ? AND status = 'pending'");
    if ($inv) {
        mysqli_stmt_bind_param($inv, 'is', $uid, $purpose);
        mysqli_stmt_execute($inv);
        mysqli_stmt_close($inv);
    }

    $otp_code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $ins = mysqli_prepare($conn, "INSERT INTO tb_user_otp (user_id, purpose, target_email, otp_code, status, expires_at) VALUES (?, ?, ?, ?, 'pending', DATE_ADD(NOW(), INTERVAL 15 MINUTE))");
    if (!$ins) {
        $err = 'Không thể khởi tạo mã OTP.';
        return false;
    }
    mysqli_stmt_bind_param($ins, 'isss', $uid, $purpose, $target_email, $otp_code);
    $ok = mysqli_stmt_execute($ins);
    $otp_id = $ok ? (int)mysqli_insert_id($conn) : 0;
    mysqli_stmt_close($ins);
    if (!$ok) {
        $err = 'Lỗi hệ thống khi tạo mã OTP.';
        return false;
    }

    $purpose_labels = [
        'change_password' => 'Đổi mật khẩu tài khoản',
        'change_email' => 'Thay đổi địa chỉ Gmail',
        'change_phone' => 'Thay đổi số điện thoại',
        'forgot_password' => 'Khôi phục / Quên mật khẩu'
    ];
    $p_label = $purpose_labels[$purpose] ?? 'Xác thực tài khoản';
    $subject = "[Doof Food] Mã xác nhận $p_label: $otp_code";
    $body = '<h3>Xác thực bảo mật tài khoản Doof Food</h3>'
        . '<p>Xin chào <strong>' . htmlspecialchars($user['fullname'] ?: $user['username']) . '</strong>,</p>'
        . '<p>Mã xác nhận 6 chữ số cho yêu cầu <strong>' . htmlspecialchars($p_label) . '</strong> của bạn là:</p>'
        . '<div style="font-size:28px;font-weight:700;letter-spacing:6px;background:#fff1ee;color:#ee4d2d;border:2px dashed #ee4d2d;display:inline-block;padding:12px 22px;border-radius:8px;">' . htmlspecialchars($otp_code) . '</div>'
        . '<p>Mã có hiệu lực trong <strong>15 phút</strong> và chỉ dùng 1 lần. Nếu bạn không thực hiện yêu cầu này, hãy bỏ qua email và đổi mật khẩu ngay.</p>';

    $mail_res = send_user_email($target_email, $subject, $body);
    return [
        'ok' => true,
        'otp_id' => $otp_id,
        'target_email' => $target_email,
        'masked_email' => mask_email_address($target_email),
        'mail' => $mail_res
    ];
}

function verify_and_consume_user_otp($user_id, $purpose, $code, &$err = '') {
    global $conn;
    connect_db();
    $code_check = validate_payment_code($code);
    if (!$code_check['valid']) {
        $err = 'Mã xác nhận phải gồm đúng 6 chữ số được gửi về Gmail đã đăng ký.';
        return false;
    }
    $clean_code = $code_check['value'];
    $uid = (int)$user_id;

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, "SELECT * FROM tb_user_otp WHERE user_id = ? AND purpose = ? AND status = 'pending' ORDER BY otp_id DESC LIMIT 1 FOR UPDATE");
        mysqli_stmt_bind_param($stmt, 'is', $uid, $purpose);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if (!$row) {
            throw new Exception('Chưa có mã xác nhận hợp lệ hoặc mã đã được sử dụng. Vui lòng bấm gửi mã mới về Gmail.');
        }
        if (!empty($row['expires_at']) && strtotime($row['expires_at']) < time()) {
            $u1 = mysqli_prepare($conn, "UPDATE tb_user_otp SET status = 'expired' WHERE otp_id = ?");
            mysqli_stmt_bind_param($u1, 'i', $row['otp_id']);
            mysqli_stmt_execute($u1);
            mysqli_stmt_close($u1);
            mysqli_commit($conn);
            $err = 'Mã xác nhận đã hết hạn (quá 15 phút). Vui lòng bấm gửi mã mới.';
            return false;
        }
        $attempts = (int)($row['attempt_count'] ?? 0);
        if ($attempts >= 5) {
            $u2 = mysqli_prepare($conn, "UPDATE tb_user_otp SET status = 'locked' WHERE otp_id = ?");
            mysqli_stmt_bind_param($u2, 'i', $row['otp_id']);
            mysqli_stmt_execute($u2);
            mysqli_stmt_close($u2);
            mysqli_commit($conn);
            $err = 'Bạn đã nhập sai mã OTP quá 5 lần. Vui lòng gửi lại mã mới.';
            return false;
        }
        if ($row['otp_code'] !== $clean_code) {
            $new_att = $attempts + 1;
            $new_st = ($new_att >= 5) ? 'locked' : 'pending';
            $u3 = mysqli_prepare($conn, 'UPDATE tb_user_otp SET attempt_count = ?, status = ? WHERE otp_id = ?');
            mysqli_stmt_bind_param($u3, 'isi', $new_att, $new_st, $row['otp_id']);
            mysqli_stmt_execute($u3);
            mysqli_stmt_close($u3);
            mysqli_commit($conn);
            $left = max(0, 5 - $new_att);
            $err = ($new_st === 'locked')
                ? 'Mã xác nhận không đúng (sai 5/5 lần). Vui lòng gửi lại mã mới.'
                : 'Mã xác nhận không đúng (còn ' . $left . ' lần thử).';
            return false;
        }

        $u4 = mysqli_prepare($conn, "UPDATE tb_user_otp SET status = 'used', used_at = NOW() WHERE otp_id = ? AND status = 'pending'");
        mysqli_stmt_bind_param($u4, 'i', $row['otp_id']);
        mysqli_stmt_execute($u4);
        $aff = mysqli_stmt_affected_rows($u4);
        mysqli_stmt_close($u4);
        if ($aff <= 0) {
            throw new Exception('Mã OTP đã được sử dụng trước đó.');
        }
        mysqli_commit($conn);
        return $row;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $err = $e->getMessage();
        return false;
    }
}

function change_user_password_direct($user_id, $new_password_plain) {
    return admin_reset_user_password($user_id, $new_password_plain);
}

function update_user_fullname_direct($user_id, $fullname, &$err = '') {
    global $conn;
    connect_db();
    $n_check = validate_fullname($fullname);
    if (!$n_check['valid']) {
        $err = $n_check['error'];
        return false;
    }
    $uid = (int)$user_id;
    $stmt = mysqli_prepare($conn, 'UPDATE users SET fullname = ? WHERE user_id = ?');
    if (!$stmt) {
        $err = 'Không thể cập nhật họ tên.';
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'si', $n_check['value'], $uid);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    if ($ok && isset($_SESSION['user']) && (int)$_SESSION['user']['user_id'] === $uid) {
        refresh_session_user();
    }
    return $ok;
}

function update_user_email_direct($user_id, $new_email, &$err = '') {
    global $conn;
    connect_db();
    $e_check = validate_gmail($new_email, true);
    if (!$e_check['valid']) {
        $err = $e_check['error'];
        return false;
    }
    $uid = (int)$user_id;
    $dup = user_find_duplicate('', '', $e_check['value'], $uid);
    if ($dup !== '') {
        $err = $dup;
        return false;
    }
    $stmt = mysqli_prepare($conn, 'UPDATE users SET email = ? WHERE user_id = ?');
    if (!$stmt) {
        $err = 'Không thể cập nhật Gmail.';
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'si', $e_check['value'], $uid);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    if ($ok && isset($_SESSION['user']) && (int)$_SESSION['user']['user_id'] === $uid) {
        refresh_session_user();
    }
    return $ok;
}

function update_user_phone_direct($user_id, $new_phone, &$err = '') {
    global $conn;
    connect_db();
    $p_check = validate_vn_phone($new_phone, true);
    if (!$p_check['valid']) {
        $err = $p_check['error'];
        return false;
    }
    $uid = (int)$user_id;
    $dup = user_find_duplicate('', $p_check['value'], '', $uid);
    if ($dup !== '') {
        $err = $dup;
        return false;
    }
    $stmt = mysqli_prepare($conn, 'UPDATE users SET phone = ? WHERE user_id = ?');
    if (!$stmt) {
        $err = 'Không thể cập nhật số điện thoại.';
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'si', $p_check['value'], $uid);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    if ($ok && isset($_SESSION['user']) && (int)$_SESSION['user']['user_id'] === $uid) {
        refresh_session_user();
    }
    return $ok;
}
