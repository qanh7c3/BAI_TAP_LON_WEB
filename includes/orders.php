<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validators.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/auth.php';

function get_order_badge_class($status) {
    $map = [
        'Chờ xác nhận QR' => 'badge-qr',
        'Đã đặt' => 'badge-placed',
        'Đang chuẩn bị' => 'badge-preparing',
        'Đang giao' => 'badge-shipping',
        'Hoàn thành' => 'badge-done',
        'Đã hủy' => 'badge-cancel'
    ];
    return $map[$status] ?? 'badge-user';
}

function create_order($user_id, $customer_name, $customer_phone, $customer_address, $order_note, $payment_method, $voucher_code, $discount_amount, $total_amount, $cart_items, $initial_status = 'Đã đặt', &$out_order_id = null) {
    global $conn;
    connect_db();

    if (!in_array($initial_status, get_allowed_order_statuses(), true)) {
        $initial_status = 'Đã đặt';
    }
    $order_code = 'DF' . random_int(100000, 999999);
    $discount_int = (int)$discount_amount;
    $total_int = (int)$total_amount;

    mysqli_begin_transaction($conn);
    try {
        if ($user_id === null) {
            $stmt = mysqli_prepare($conn, 'INSERT INTO tb_orders (order_code, user_id, customer_name, customer_phone, customer_address, order_note, payment_method, voucher_code, discount_amount, total_amount, order_status) VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sssssssiis', $order_code, $customer_name, $customer_phone, $customer_address, $order_note, $payment_method, $voucher_code, $discount_int, $total_int, $initial_status);
        } else {
            $uid = (int)$user_id;
            $stmt = mysqli_prepare($conn, 'INSERT INTO tb_orders (order_code, user_id, customer_name, customer_phone, customer_address, order_note, payment_method, voucher_code, discount_amount, total_amount, order_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sissssssiis', $order_code, $uid, $customer_name, $customer_phone, $customer_address, $order_note, $payment_method, $voucher_code, $discount_int, $total_int, $initial_status);
        }
        if (!$stmt || !mysqli_stmt_execute($stmt)) {
            throw new Exception('Không thể tạo đơn hàng.');
        }
        $order_id = (int)mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        $item_stmt = mysqli_prepare($conn, 'INSERT INTO tb_order_items (order_id, food_id, food_name, food_option, price, quantity) VALUES (?, ?, ?, ?, ?, ?)');
        if (!$item_stmt) {
            throw new Exception('Không thể lưu chi tiết đơn hàng.');
        }
        foreach ($cart_items as $item) {
            $fid = (int)($item['food_id'] ?? ($item['id'] ?? 0));
            $fname = (string)($item['food_name'] ?? ($item['name'] ?? ''));
            $fopt = (string)($item['food_option'] ?? ($item['option'] ?? ''));
            $fprice = (int)$item['price'];
            $fqty = (int)$item['quantity'];
            mysqli_stmt_bind_param($item_stmt, 'iissii', $order_id, $fid, $fname, $fopt, $fprice, $fqty);
            if (!mysqli_stmt_execute($item_stmt)) {
                mysqli_stmt_close($item_stmt);
                throw new Exception('Không thể lưu món trong đơn hàng.');
            }
        }
        mysqli_stmt_close($item_stmt);
        mysqli_commit($conn);
        $out_order_id = $order_id;
        return $order_code;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return false;
    }
}

function get_order_by_code($order_code) {
    global $conn;
    connect_db();
    $code = trim((string)$order_code);
    $stmt = mysqli_prepare($conn, 'SELECT * FROM tb_orders WHERE order_code = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 's', $code);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row;
}

function get_order_by_id($order_id) {
    global $conn;
    connect_db();
    $oid = (int)$order_id;
    $stmt = mysqli_prepare($conn, 'SELECT * FROM tb_orders WHERE order_id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 'i', $oid);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row;
}

function get_order_items($order_id) {
    global $conn;
    connect_db();
    $oid = (int)$order_id;
    $stmt = mysqli_prepare($conn, 'SELECT * FROM tb_order_items WHERE order_id = ? ORDER BY item_id ASC');
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, 'i', $oid);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $items = [];
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $items[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $items;
}

function get_orders_by_user($user_id) {
    global $conn;
    connect_db();
    $uid = (int)$user_id;
    $stmt = mysqli_prepare($conn, 'SELECT * FROM tb_orders WHERE user_id = ? ORDER BY created_at DESC, order_id DESC');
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

function get_orders_by_codes($codes) {
    global $conn;
    connect_db();
    $clean = [];
    foreach ((array)$codes as $c) {
        $c = trim((string)$c);
        if ($c !== '') {
            $clean[] = $c;
        }
    }
    $clean = array_values(array_unique($clean));
    if (empty($clean)) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($clean), '?'));
    $types = str_repeat('s', count($clean));
    $sql = "SELECT * FROM tb_orders WHERE order_code IN ($placeholders) ORDER BY created_at DESC, order_id DESC";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, $types, ...$clean);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function get_all_orders($status_filter = 'all', $search = '') {
    global $conn;
    connect_db();
    $conditions = [];
    $types = '';
    $params = [];

    if ($status_filter !== '' && $status_filter !== 'all') {
        $conditions[] = 'order_status = ?';
        $types .= 's';
        $params[] = $status_filter;
    }
    $search = trim((string)$search);
    if ($search !== '') {
        $like = '%' . $search . '%';
        $conditions[] = '(order_code LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ?)';
        $types .= 'sss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $sql = 'SELECT * FROM tb_orders';
    if (!empty($conditions)) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= ' ORDER BY created_at DESC, order_id DESC';

    if ($types === '') {
        $res = mysqli_query($conn, $sql);
        $rows = [];
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $rows[] = $row;
            }
        }
        return $rows;
    }
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function update_order_status($order_id, $new_status) {
    global $conn;
    connect_db();
    if (!in_array($new_status, get_allowed_order_statuses(), true)) {
        return false;
    }
    $oid = (int)$order_id;
    $stmt = mysqli_prepare($conn, 'UPDATE tb_orders SET order_status = ? WHERE order_id = ?');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'si', $new_status, $oid);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function get_catering_badge_class($status) {
    $map = [
        'Đã đặt cọc' => 'badge-placed',
        'Đã xác nhận' => 'badge-preparing',
        'Đang chuẩn bị' => 'badge-preparing',
        'Đang phục vụ' => 'badge-shipping',
        'Hoàn thành' => 'badge-done',
        'Đã hủy' => 'badge-cancel'
    ];
    return $map[$status] ?? 'badge-user';
}

function calculate_cart_totals() {
    $cart = $_SESSION['cart'] ?? [];
    $subtotal = 0;
    foreach ($cart as $item) {
        $subtotal += (int)$item['price'] * (int)$item['quantity'];
    }

    $member_discount = 0;
    if (isset($_SESSION['user'])) {
        $rank = $_SESSION['user']['member_rank'] ?? 'Không hạng';
        if ($rank === 'Bạc') {
            $member_discount = (int)($subtotal * 0.05);
        } elseif ($rank === 'Vàng') {
            $member_discount = (int)($subtotal * 0.10);
        } elseif ($rank === 'Kim Cương') {
            $member_discount = (int)($subtotal * 0.15);
        }
    }

    $voucher_code = $_SESSION['voucher'] ?? '';
    $voucher_discount = 0;
    $voucher_msg = '';
    if ($voucher_code !== '' && $subtotal > 0) {
        if ($voucher_code === 'DOOF10' && $subtotal >= 100000) {
            $voucher_discount = (int)($subtotal * 0.10);
            $voucher_msg = 'Áp dụng mã DOOF10 giảm 10% thành công!';
        } elseif ($voucher_code === 'DOOF20' && $subtotal >= 150000) {
            $voucher_discount = 20000;
            $voucher_msg = 'Áp dụng mã DOOF20 giảm 20.000đ thành công!';
        } elseif ($voucher_code === 'DOOF30' && $subtotal >= 250000) {
            $voucher_discount = (int)($subtotal * 0.30);
            $voucher_msg = 'Áp dụng mã DOOF30 giảm 30% thành công!';
        } else {
            $voucher_msg = 'Mã không hợp lệ hoặc đơn hàng chưa đủ điều kiện.';
        }
    }

    $total_discount = $member_discount + $voucher_discount;
    $total = max(0, $subtotal - $total_discount);

    return [
        'subtotal' => $subtotal,
        'member_discount' => $member_discount,
        'voucher_code' => $voucher_code,
        'voucher_discount' => $voucher_discount,
        'voucher_msg' => $voucher_msg,
        'total_discount' => $total_discount,
        'total' => $total
    ];
}

function add_catering($fullname, $phone, $service_type, $meal_quantity, $serve_date, $location, $note, $user_id = null, $payment_method = 'Chuyển khoản QR', &$out_catering_id = null) {
    global $conn;
    connect_db();
    $qty = (int)$meal_quantity;
    $pricing = calculate_catering_pricing($service_type, $qty);
    $unit_price = (int)$pricing['unit_price'];
    $estimated_total = (int)$pricing['estimated_total'];
    $deposit_amount = (int)$pricing['deposit_amount'];
    $catering_code = 'TC' . random_int(100000, 999999);
    $status = 'Đã đặt cọc';

    if ($user_id === null) {
        $stmt = mysqli_prepare($conn, 'INSERT INTO tb_catering (catering_code, user_id, fullname, phone, service_type, meal_quantity, unit_price, estimated_total, deposit_amount, payment_method, catering_status, serve_date, location, note) VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, 'ssssiiiisssss', $catering_code, $fullname, $phone, $service_type, $qty, $unit_price, $estimated_total, $deposit_amount, $payment_method, $status, $serve_date, $location, $note);
    } else {
        $uid = (int)$user_id;
        $stmt = mysqli_prepare($conn, 'INSERT INTO tb_catering (catering_code, user_id, fullname, phone, service_type, meal_quantity, unit_price, estimated_total, deposit_amount, payment_method, catering_status, serve_date, location, note) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, 'sisssiiiisssss', $catering_code, $uid, $fullname, $phone, $service_type, $qty, $unit_price, $estimated_total, $deposit_amount, $payment_method, $status, $serve_date, $location, $note);
    }

    $ok = mysqli_stmt_execute($stmt);
    if ($ok) {
        $out_catering_id = (int)mysqli_insert_id($conn);
    }
    mysqli_stmt_close($stmt);
    return $ok ? $catering_code : false;
}

function get_catering_by_code($catering_code) {
    global $conn;
    connect_db();
    $code = trim((string)$catering_code);
    $stmt = mysqli_prepare($conn, 'SELECT * FROM tb_catering WHERE catering_code = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 's', $code);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row;
}

function get_caterings_by_user($user_id) {
    global $conn;
    connect_db();
    $uid = (int)$user_id;
    $stmt = mysqli_prepare($conn, 'SELECT * FROM tb_catering WHERE user_id = ? ORDER BY created_at DESC, catering_id DESC');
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

function get_caterings_by_codes($codes) {
    global $conn;
    connect_db();
    $clean = [];
    foreach ((array)$codes as $c) {
        $c = trim((string)$c);
        if ($c !== '') {
            $clean[] = $c;
        }
    }
    $clean = array_values(array_unique($clean));
    if (empty($clean)) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($clean), '?'));
    $types = str_repeat('s', count($clean));
    $sql = "SELECT * FROM tb_catering WHERE catering_code IN ($placeholders) ORDER BY created_at DESC, catering_id DESC";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return [];
    }
    mysqli_stmt_bind_param($stmt, $types, ...$clean);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

function update_catering_status($catering_id, $new_status) {
    global $conn;
    connect_db();
    if (!in_array($new_status, get_allowed_catering_statuses(), true)) {
        return false;
    }
    $cid = (int)$catering_id;
    $stmt = mysqli_prepare($conn, 'UPDATE tb_catering SET catering_status = ? WHERE catering_id = ?');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'si', $new_status, $cid);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function get_all_catering() {
    global $conn;
    connect_db();
    $res = mysqli_query($conn, 'SELECT * FROM tb_catering ORDER BY created_at DESC, catering_id DESC');
    $rows = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function create_payment_code_request($request_type, $payment_method, $user_id, $customer_name, $customer_phone, $customer_email, $target_rank, $amount, $reference_code = '') {
    global $conn;
    connect_db();
    $token = bin2hex(random_bytes(16));
    $verify_code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $amt = (int)$amount;
    if ($reference_code === '') {
        $reference_code = 'PAY-' . strtoupper(substr($token, 0, 8));
    }

    $uid_val = $user_id !== null ? (int)$user_id : null;
    $stmt = mysqli_prepare($conn, "INSERT INTO tb_qr_requests (token, verify_code, request_type, payment_method, user_id, order_id, catering_id, reference_code, customer_name, customer_phone, customer_email, target_rank, amount, status, expires_at) VALUES (?, ?, ?, ?, ?, NULL, NULL, ?, ?, ?, ?, ?, ?, 'pending', DATE_ADD(NOW(), INTERVAL 15 MINUTE))");
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'ssssisssssi', $token, $verify_code, $request_type, $payment_method, $uid_val, $reference_code, $customer_name, $customer_phone, $customer_email, $target_rank, $amt);
    $ok = mysqli_stmt_execute($stmt);
    $req_id = $ok ? (int)mysqli_insert_id($conn) : 0;
    mysqli_stmt_close($stmt);
    if (!$ok) {
        return false;
    }

    $type_labels = [
        'order' => 'Thanh toán đơn đồ ăn',
        'register_membership' => 'Thanh toán đăng ký hạng thành viên',
        'upgrade_membership' => 'Thanh toán nâng cấp hạng thành viên',
        'catering_deposit' => 'Thanh toán đặt cọc tiệc (30%)'
    ];
    $type_label = $type_labels[$request_type] ?? 'Thanh toán Doof Food';

    $base_url = get_app_base_url();
    $panel_url = $base_url . '/admin-requests.php';

    $subject = "[Doof Food] Mã xác nhận thanh toán: $verify_code - $type_label";
    $body = '<h3>Yêu cầu mã xác thực thanh toán Doof Food</h3>'
        . '<p style="font-size:16px;">Mã xác nhận 6 chữ số cấp cho khách hàng:</p>'
        . '<div style="font-size:28px;font-weight:700;letter-spacing:6px;background:#fff1ee;color:#ee4d2d;border:2px dashed #ee4d2d;display:inline-block;padding:12px 22px;border-radius:8px;">' . htmlspecialchars($verify_code) . '</div>'
        . '<ul>'
        . '<li><strong>Loại giao dịch:</strong> ' . htmlspecialchars($type_label) . '</li>'
        . '<li><strong>Phương thức:</strong> ' . htmlspecialchars($payment_method) . '</li>'
        . '<li><strong>Mã tham chiếu:</strong> ' . htmlspecialchars($reference_code) . '</li>'
        . '<li><strong>Khách hàng:</strong> ' . htmlspecialchars($customer_name ?: 'Khách hàng') . '</li>'
        . '<li><strong>Số điện thoại:</strong> ' . htmlspecialchars($customer_phone ?: 'Không có') . '</li>'
        . '<li><strong>Gmail:</strong> ' . htmlspecialchars($customer_email ?: 'Không có') . '</li>'
        . ($target_rank !== '' ? '<li><strong>Hạng đăng ký:</strong> ' . htmlspecialchars($target_rank) . '</li>' : '')
        . '<li><strong>Số tiền thanh toán:</strong> ' . number_format($amt, 0, ',', '.') . 'đ</li>'
        . '<li><strong>Hiệu lực:</strong> 15 phút kể từ lúc yêu cầu</li>'
        . '</ul>'
        . '<p>Xem và quản lý toàn bộ mã tại trang Admin: <a href="' . htmlspecialchars($panel_url) . '">' . htmlspecialchars($panel_url) . '</a></p>';

    $mail_res = send_admin_notification($subject, $body);
    return [
        'ok' => true,
        'request_id' => $req_id,
        'token' => $token,
        'verify_code' => $verify_code,
        'reference_code' => $reference_code,
        'amount' => $amt,
        'payment_method' => $payment_method,
        'mail' => $mail_res
    ];
}

function verify_and_consume_payment_code($request_type, $verify_code, $expected_amount, $expected_rank = '', $preferred_req_id = 0, $link_order_id = null, $link_catering_id = null, $link_user_id = null, $final_ref_code = '', &$err = '') {
    global $conn;
    connect_db();

    $code_check = validate_payment_code($verify_code);
    if (!$code_check['valid']) {
        $err = $code_check['error'];
        return false;
    }
    $clean_code = $code_check['value'];

    mysqli_begin_transaction($conn);
    try {
        if ((int)$preferred_req_id > 0) {
            $pid = (int)$preferred_req_id;
            $stmt = mysqli_prepare($conn, "SELECT * FROM tb_qr_requests WHERE request_id = ? AND request_type = ? AND verify_code = ? AND status = 'pending' LIMIT 1 FOR UPDATE");
            mysqli_stmt_bind_param($stmt, 'iss', $pid, $request_type, $clean_code);
        } else {
            $stmt = mysqli_prepare($conn, "SELECT * FROM tb_qr_requests WHERE request_type = ? AND verify_code = ? AND status = 'pending' ORDER BY request_id DESC LIMIT 1 FOR UPDATE");
            mysqli_stmt_bind_param($stmt, 'ss', $request_type, $clean_code);
        }
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $req = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if (!$req) {
            throw new Exception('Mã xác nhận thanh toán không đúng, không khớp loại giao dịch hoặc đã được sử dụng.');
        }
        if (!empty($req['expires_at']) && strtotime($req['expires_at']) < time()) {
            throw new Exception('Mã xác nhận đã hết hạn (quá 15 phút). Vui lòng bấm gửi lại mã mới.');
        }
        if ((int)$req['amount'] !== (int)$expected_amount) {
            throw new Exception('Số tiền thanh toán đã thay đổi so với lúc tạo mã (' . number_format((int)$req['amount'], 0, ',', '.') . 'đ). Vui lòng bấm gửi lại mã mới.');
        }
        if ($expected_rank !== '' && $req['target_rank'] !== $expected_rank) {
            throw new Exception('Hạng thành viên không khớp với mã xác nhận đã tạo.');
        }

        $oid = $link_order_id !== null ? (int)$link_order_id : ($req['order_id'] !== null ? (int)$req['order_id'] : null);
        $cid = $link_catering_id !== null ? (int)$link_catering_id : ($req['catering_id'] !== null ? (int)$req['catering_id'] : null);
        $uid = $link_user_id !== null ? (int)$link_user_id : ($req['user_id'] !== null ? (int)$req['user_id'] : null);
        $ref = $final_ref_code !== '' ? $final_ref_code : $req['reference_code'];
        $note = 'Khách hàng xác thực thành công bằng mã 6 số';

        $upd = mysqli_prepare($conn, "UPDATE tb_qr_requests SET status = 'approved', order_id = ?, catering_id = ?, user_id = ?, reference_code = ?, admin_note = ?, processed_at = NOW() WHERE request_id = ?");
        mysqli_stmt_bind_param($upd, 'iiissi', $oid, $cid, $uid, $ref, $note, $req['request_id']);
        if (!mysqli_stmt_execute($upd)) {
            mysqli_stmt_close($upd);
            throw new Exception('Không thể hoàn tất xác thực mã thanh toán.');
        }
        mysqli_stmt_close($upd);

        mysqli_commit($conn);
        $req['order_id'] = $oid;
        $req['catering_id'] = $cid;
        $req['user_id'] = $uid;
        $req['reference_code'] = $ref;
        $req['status'] = 'approved';
        return $req;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $err = $e->getMessage();
        return false;
    }
}

function create_qr_request($request_type, $user_id, $order_id, $reference_code, $customer_name, $customer_phone, $customer_email, $target_rank, $amount) {
    global $conn;
    connect_db();
    $token = bin2hex(random_bytes(16));
    $amt = (int)$amount;

    $uid_val = $user_id !== null ? (int)$user_id : null;
    $oid_val = $order_id !== null ? (int)$order_id : null;
    $stmt = mysqli_prepare($conn, "INSERT INTO tb_qr_requests (token, request_type, user_id, order_id, reference_code, customer_name, customer_phone, customer_email, target_rank, amount, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'ssiisssssi', $token, $request_type, $uid_val, $oid_val, $reference_code, $customer_name, $customer_phone, $customer_email, $target_rank, $amt);
    $ok = mysqli_stmt_execute($stmt);
    $req_id = $ok ? (int)mysqli_insert_id($conn) : 0;
    mysqli_stmt_close($stmt);
    if (!$ok) {
        return false;
    }

    $type_labels = [
        'order' => 'Thanh toán QR đơn hàng',
        'register_membership' => 'Thanh toán QR hạng thành viên khi đăng ký',
        'upgrade_membership' => 'Thanh toán QR nâng cấp hạng thành viên'
    ];
    $type_label = $type_labels[$request_type] ?? 'Thanh toán QR';

    $base_url = get_app_base_url();
    $approve_url = $base_url . '/admin-confirm.php?type=qr&action=approve&token=' . urlencode($token);
    $reject_url = $base_url . '/admin-confirm.php?type=qr&action=reject&token=' . urlencode($token);
    $panel_url = $base_url . '/admin-requests.php';

    $subject = "[Doof Food] Xác nhận $type_label - " . ($reference_code ?: '#' . $req_id);
    $body = '<h3>Yêu cầu xác nhận thanh toán chuyển khoản QR</h3>'
        . '<ul>'
        . '<li><strong>Loại giao dịch:</strong> ' . htmlspecialchars($type_label) . '</li>'
        . '<li><strong>Mã tham chiếu:</strong> ' . htmlspecialchars($reference_code ?: 'REQ-' . $req_id) . '</li>'
        . '<li><strong>Khách hàng:</strong> ' . htmlspecialchars($customer_name) . '</li>'
        . '<li><strong>Số điện thoại:</strong> ' . htmlspecialchars($customer_phone ?: 'Không có') . '</li>'
        . '<li><strong>Gmail:</strong> ' . htmlspecialchars($customer_email ?: 'Không có') . '</li>'
        . ($target_rank !== '' ? '<li><strong>Hạng đăng ký:</strong> ' . htmlspecialchars($target_rank) . '</li>' : '')
        . '<li><strong>Số tiền:</strong> ' . number_format($amt, 0, ',', '.') . 'đ</li>'
        . '</ul>'
        . '<p>Vui lòng kiểm tra giao dịch ngân hàng và bấm xác nhận:</p>'
        . '<p><a href="' . htmlspecialchars($approve_url) . '" style="background:#28a745;color:#fff;padding:10px 16px;text-decoration:none;border-radius:4px;">Xác nhận đã nhận tiền QR</a> '
        . '<a href="' . htmlspecialchars($reject_url) . '" style="background:#dc3545;color:#fff;padding:10px 16px;text-decoration:none;border-radius:4px;margin-left:8px;">Từ chối giao dịch</a></p>'
        . '<p>Hoặc quản lý tại: <a href="' . htmlspecialchars($panel_url) . '">' . htmlspecialchars($panel_url) . '</a></p>';

    $mail_res = send_admin_notification($subject, $body);
    return [
        'ok' => true,
        'request_id' => $req_id,
        'token' => $token,
        'mail' => $mail_res
    ];
}

function get_qr_requests($status_filter = 'all') {
    global $conn;
    connect_db();
    if ($status_filter !== 'all') {
        $stmt = mysqli_prepare($conn, 'SELECT * FROM tb_qr_requests WHERE status = ? ORDER BY created_at DESC, request_id DESC');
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
    $res = mysqli_query($conn, 'SELECT * FROM tb_qr_requests ORDER BY created_at DESC, request_id DESC');
    $rows = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function get_pending_qr_membership($user_id) {
    global $conn;
    connect_db();
    $uid = (int)$user_id;
    $stmt = mysqli_prepare($conn, "SELECT * FROM tb_qr_requests WHERE user_id = ? AND request_type IN ('register_membership', 'upgrade_membership') AND status = 'pending' ORDER BY request_id DESC LIMIT 1");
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

function approve_qr_request($token, $admin_note = '', &$err = '') {
    global $conn;
    connect_db();
    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, 'SELECT * FROM tb_qr_requests WHERE token = ? LIMIT 1 FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 's', $token);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $req = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if (!$req) {
            throw new Exception('Không tìm thấy yêu cầu thanh toán QR.');
        }
        if ($req['status'] !== 'pending') {
            throw new Exception('Yêu cầu QR này đã được xử lý trước đó (' . $req['status'] . ').');
        }

        if ($req['request_type'] === 'order' && !empty($req['order_id'])) {
            $oid = (int)$req['order_id'];
            $upd_order = mysqli_prepare($conn, "UPDATE tb_orders SET order_status = 'Đã đặt' WHERE order_id = ? AND order_status = 'Chờ xác nhận QR'");
            mysqli_stmt_bind_param($upd_order, 'i', $oid);
            mysqli_stmt_execute($upd_order);
            mysqli_stmt_close($upd_order);
        } elseif (in_array($req['request_type'], ['register_membership', 'upgrade_membership'], true) && !empty($req['user_id']) && !empty($req['target_rank'])) {
            $uid = (int)$req['user_id'];
            $rank = $req['target_rank'];
            if (in_array($rank, get_allowed_ranks(), true)) {
                $upd_rank = mysqli_prepare($conn, 'UPDATE users SET member_rank = ? WHERE user_id = ?');
                mysqli_stmt_bind_param($upd_rank, 'si', $rank, $uid);
                mysqli_stmt_execute($upd_rank);
                mysqli_stmt_close($upd_rank);
                if (isset($_SESSION['user']) && (int)$_SESSION['user']['user_id'] === $uid) {
                    $_SESSION['user']['member_rank'] = $rank;
                }
            }
        }

        $upd_req = mysqli_prepare($conn, "UPDATE tb_qr_requests SET status = 'approved', admin_note = ?, processed_at = NOW() WHERE request_id = ?");
        mysqli_stmt_bind_param($upd_req, 'si', $admin_note, $req['request_id']);
        mysqli_stmt_execute($upd_req);
        mysqli_stmt_close($upd_req);

        mysqli_commit($conn);
        return $req;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $err = $e->getMessage();
        return false;
    }
}

function reject_qr_request($token, $admin_note = '', &$err = '') {
    global $conn;
    connect_db();
    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, 'SELECT * FROM tb_qr_requests WHERE token = ? LIMIT 1 FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 's', $token);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $req = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if (!$req) {
            throw new Exception('Không tìm thấy yêu cầu thanh toán QR.');
        }
        if ($req['status'] !== 'pending') {
            throw new Exception('Yêu cầu QR này đã được xử lý trước đó (' . $req['status'] . ').');
        }

        if ($req['request_type'] === 'order' && !empty($req['order_id'])) {
            $oid = (int)$req['order_id'];
            $upd_order = mysqli_prepare($conn, "UPDATE tb_orders SET order_status = 'Đã hủy' WHERE order_id = ? AND order_status = 'Chờ xác nhận QR'");
            mysqli_stmt_bind_param($upd_order, 'i', $oid);
            mysqli_stmt_execute($upd_order);
            mysqli_stmt_close($upd_order);
        }

        $upd_req = mysqli_prepare($conn, "UPDATE tb_qr_requests SET status = 'rejected', admin_note = ?, processed_at = NOW() WHERE request_id = ?");
        mysqli_stmt_bind_param($upd_req, 'si', $admin_note, $req['request_id']);
        mysqli_stmt_execute($upd_req);
        mysqli_stmt_close($upd_req);

        mysqli_commit($conn);
        return $req;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $err = $e->getMessage();
        return false;
    }
}
