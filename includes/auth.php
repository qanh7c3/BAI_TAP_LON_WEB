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
    $stmt = mysqli_prepare($conn, 'SELECT user_id, username, fullname, phone, email, member_rank, role, status FROM users WHERE user_id = ? LIMIT 1');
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
    $stmt = mysqli_prepare($conn, 'SELECT user_id, username, password, fullname, phone, email, member_rank, role, status FROM users WHERE username = ? LIMIT 1');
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
            'role' => $row['role'] ?: 'user',
            'status' => $row['status'] ?: 'active'
        ];
        return true;
    }
    $error_msg = 'Sai tên đăng nhập hoặc mật khẩu!';
    return false;
}

function register_user($username, $password, $fullname, $phone, $email = '', $member_rank = 'Không hạng') {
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
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $role = 'user';
    $status = 'active';

    $stmt = mysqli_prepare($conn, 'INSERT INTO users (username, password, fullname, phone, email, member_rank, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'ssssssss', $norm_u, $hashed_password, $fullname, $phone, $email, $member_rank, $role, $status);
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

function upgrade_member_rank($user_id, $new_rank) {
    global $conn;
    connect_db();
    if (!in_array($new_rank, get_allowed_ranks(), true)) {
        return false;
    }
    $uid = (int)$user_id;
    $stmt = mysqli_prepare($conn, 'UPDATE users SET member_rank = ? WHERE user_id = ?');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'si', $new_rank, $uid);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    if ($ok && isset($_SESSION['user']) && (int)$_SESSION['user']['user_id'] === $uid) {
        $_SESSION['user']['member_rank'] = $new_rank;
    }
    return $ok;
}

function cancel_member_rank($user_id) {
    return upgrade_member_rank($user_id, 'Không hạng');
}

function get_user_by_id($user_id) {
    global $conn;
    connect_db();
    $uid = (int)$user_id;
    $stmt = mysqli_prepare($conn, 'SELECT user_id, username, fullname, phone, email, member_rank, role, status FROM users WHERE user_id = ? LIMIT 1');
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
