<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validators.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/foods.php';

function get_order_badge_class($status) {
    $map = [
        'Chờ quán xác nhận' => 'badge-placed',
        'Đang làm' => 'badge-preparing',
        'Đã lấy đơn' => 'badge-preparing',
        'Đang giao' => 'badge-shipping',
        'Sắp đến' => 'badge-shipping',
        'Đã đến' => 'badge-active',
        'Đã giao' => 'badge-done',
        'Đã hủy' => 'badge-cancel',
        // Legacy compatibility
        'Chờ xác nhận' => 'badge-placed',
        'Chờ xác nhận QR' => 'badge-qr',
        'Đã đặt' => 'badge-placed',
        'Đang chuẩn bị' => 'badge-preparing',
        'Hoàn thành' => 'badge-done'
    ];
    return $map[$status] ?? 'badge-user';
}

function get_next_order_statuses($current_status) {
    $current = trim((string)$current_status);
    $transitions = [
        'Chờ quán xác nhận' => ['Chờ quán xác nhận', 'Đang làm', 'Đã lấy đơn', 'Đang giao', 'Sắp đến', 'Đã đến', 'Đã giao', 'Đã hủy'],
        'Đang làm' => ['Đang làm', 'Đã lấy đơn', 'Đang giao', 'Sắp đến', 'Đã đến', 'Đã giao', 'Đã hủy'],
        'Đã lấy đơn' => ['Đã lấy đơn', 'Đang giao', 'Sắp đến', 'Đã đến', 'Đã giao', 'Đã hủy'],
        'Đang giao' => ['Đang giao', 'Sắp đến', 'Đã đến', 'Đã giao', 'Đã hủy'],
        'Sắp đến' => ['Sắp đến', 'Đã đến', 'Đã giao', 'Đã hủy'],
        'Đã đến' => ['Đã đến', 'Đã giao', 'Đã hủy'],
        'Đã giao' => ['Đã giao'],
        'Đã hủy' => ['Đã hủy'],
        // Legacy mapping
        'Chờ xác nhận' => ['Chờ xác nhận', 'Đang làm', 'Đã lấy đơn', 'Đang giao', 'Sắp đến', 'Đã đến', 'Đã giao', 'Đã hủy'],
        'Đã đặt' => ['Đã đặt', 'Đang làm', 'Đã lấy đơn', 'Đang giao', 'Sắp đến', 'Đã đến', 'Đã giao', 'Đã hủy'],
        'Chờ xác nhận QR' => ['Chờ xác nhận QR', 'Chờ quán xác nhận', 'Đang làm', 'Đã lấy đơn', 'Đang giao', 'Sắp đến', 'Đã đến', 'Đã giao', 'Đã hủy'],
        'Đang chuẩn bị' => ['Đang chuẩn bị', 'Đã lấy đơn', 'Đang giao', 'Sắp đến', 'Đã đến', 'Đã giao', 'Đã hủy'],
        'Hoàn thành' => ['Hoàn thành']
    ];
    return $transitions[$current] ?? get_allowed_order_statuses();
}

function format_order_eta_text($order) {
    $prep = max(5, (int)($order['prep_minutes'] ?? 15));
    $deliv = max(5, (int)($order['delivery_minutes'] ?? 20));
    $total = $prep + $deliv;
    $status = (string)($order['order_status'] ?? '');
    if ($status === 'Đã giao' || $status === 'Hoàn thành') {
        return "Đã giao thành công (dự tính tổng: {$total} phút = chuẩn bị {$prep}p + giao {$deliv}p)";
    }
    if ($status === 'Đã hủy') {
        return "Đơn hàng đã hủy";
    }
    if ($status === 'Đã đến') {
        return "Tài xế đã đến điểm giao! Vui lòng ra nhận hàng (dự tính tổng: {$total} phút)";
    }
    if ($status === 'Sắp đến') {
        return "Dự tính tổng: {$total} phút • Tài xế sắp đến nơi (còn vài phút)";
    }
    if ($status === 'Đang giao') {
        return "Dự tính tổng: {$total} phút (chuẩn bị {$prep}p + giao {$deliv}p) • Đang giao hàng";
    }
    if ($status === 'Đã lấy đơn') {
        return "Dự tính tổng: {$total} phút • Tài xế đã lấy đơn và chuẩn bị xuất phát";
    }
    if ($status === 'Đang làm' || $status === 'Đang chuẩn bị') {
        return "Dự tính tổng: {$total} phút (chuẩn bị {$prep}p + giao {$deliv}p) • Quán đang làm món";
    }
    return "Dự tính tổng: {$total} phút (chuẩn bị {$prep}p + giao {$deliv}p)";
}

function normalize_order_step_status($status) {
    $clean = trim((string)$status);
    $legacy_map = [
        'Chờ xác nhận' => 'Chờ quán xác nhận',
        'Đã đặt' => 'Chờ quán xác nhận',
        'Chờ xác nhận QR' => 'Chờ quán xác nhận',
        'Đang chuẩn bị' => 'Đang làm',
        'Hoàn thành' => 'Đã giao'
    ];
    return $legacy_map[$clean] ?? $clean;
}

function compute_order_auto_schedule($order) {
    $prep = max(5, (int)($order['prep_minutes'] ?? 15));
    $deliv = max(5, (int)($order['delivery_minutes'] ?? 20));
    $created_ts = !empty($order['created_at']) ? (int)strtotime((string)$order['created_at']) : time();
    if ($created_ts <= 0) {
        $created_ts = time();
    }

    $prep_sec = $prep * 60;
    $deliv_sec = $deliv * 60;
    $total_sec = $prep_sec + $deliv_sec;

    // Auto-progression milestones in seconds after order creation
    $o1 = min(120, max(60, (int)round($prep_sec * 0.15)));
    $o2 = max($o1 + 60, (int)round($prep_sec * 0.80));
    $o3 = max($o2 + 60, $prep_sec);
    $o4 = max($o3 + 60, $prep_sec + (int)round($deliv_sec * 0.70));
    $o5 = max($o4 + 60, $total_sec - 60);
    $o6 = max($o5 + 60, $total_sec + 120);

    $steps = get_order_progress_steps(); // 7 steps
    $offsets = [0, $o1, $o2, $o3, $o4, $o5, $o6];
    $schedule = [];
    foreach ($steps as $idx => $label) {
        $schedule[] = [
            'idx' => $idx,
            'status' => $label,
            'ts' => $created_ts + $offsets[$idx],
            'badge' => get_order_badge_class($label)
        ];
    }
    return $schedule;
}

function sync_single_order_auto_status($order, $persist = true) {
    global $conn;
    if (empty($order) || !is_array($order)) {
        return $order;
    }
    $cur_raw = trim((string)($order['order_status'] ?? ''));
    if (in_array($cur_raw, ['Đã hủy', 'Đã giao', 'Hoàn thành', 'Chờ xác nhận QR', ''], true)) {
        return $order;
    }

    $steps = get_order_progress_steps();
    $cur_norm = normalize_order_step_status($cur_raw);
    $cur_idx = array_search($cur_norm, $steps, true);
    if ($cur_idx === false) {
        return $order;
    }

    $schedule = compute_order_auto_schedule($order);
    $now = time();
    $target_idx = $cur_idx;
    foreach ($schedule as $item) {
        if ($now >= $item['ts'] && $item['idx'] > $target_idx) {
            $target_idx = $item['idx'];
        }
    }

    if ($target_idx > $cur_idx) {
        $new_status = $schedule[$target_idx]['status'];
        if ($persist && !empty($order['order_id'])) {
            connect_db();
            $oid = (int)$order['order_id'];
            $upd = mysqli_prepare($conn, 'UPDATE tb_orders SET order_status = ? WHERE order_id = ? AND order_status = ?');
            if ($upd) {
                mysqli_stmt_bind_param($upd, 'sis', $new_status, $oid, $cur_raw);
                mysqli_stmt_execute($upd);
                mysqli_stmt_close($upd);
            }
        }
        $order['order_status'] = $new_status;
    }
    return $order;
}

function sync_orders_auto_status(array $orders, $persist = true) {
    foreach ($orders as $k => $row) {
        $orders[$k] = sync_single_order_auto_status($row, $persist);
    }
    return $orders;
}

function sync_active_orders_batch() {
    global $conn;
    connect_db();
    $res = mysqli_query(
        $conn,
        "SELECT * FROM tb_orders WHERE order_status NOT IN ('Đã giao', 'Hoàn thành', 'Đã hủy', 'Chờ xác nhận QR')"
    );
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            sync_single_order_auto_status($row, true);
        }
    }
}

function render_order_eta_live($order) {
    $prep = max(5, (int)($order['prep_minutes'] ?? 15));
    $deliv = max(5, (int)($order['delivery_minutes'] ?? 20));
    $total = $prep + $deliv;
    $created_ts = !empty($order['created_at']) ? (int)strtotime((string)$order['created_at']) : time();
    if ($created_ts <= 0) {
        $created_ts = time();
    }
    $eta_ts = $created_ts + ($total * 60);
    $eta_hm = date('H:i', $eta_ts);
    $status = (string)($order['order_status'] ?? '');
    $fallback = format_order_eta_text($order);
    $schedule_json = htmlspecialchars(json_encode(compute_order_auto_schedule($order), JSON_UNESCAPED_UNICODE), ENT_QUOTES);

    return '<div class="live-order-eta" data-status="' . htmlspecialchars($status) . '" data-prep="' . $prep . '" data-deliv="' . $deliv . '" data-total="' . $total . '" data-eta-ts="' . $eta_ts . '" data-eta-hm="' . htmlspecialchars($eta_hm) . '" data-schedule="' . $schedule_json . '">'
        . '<i class="fa-solid fa-clock"></i> <span class="eta-live-text">' . htmlspecialchars($fallback) . '</span>'
        . '</div>';
}

function render_order_stepper($status_or_order) {
    $order = is_array($status_or_order) ? $status_or_order : ['order_status' => (string)$status_or_order];
    $raw_status = trim((string)($order['order_status'] ?? ''));

    if ($raw_status === 'Đã hủy') {
        return '<div class="order-stepper-cancelled"><i class="fa-solid fa-ban"></i> Đơn hàng đã bị hủy</div>';
    }

    $steps = get_order_progress_steps();
    $clean = normalize_order_step_status($raw_status);
    $cur_idx = array_search($clean, $steps, true);
    if ($cur_idx === false) {
        $cur_idx = 0;
        $clean = $steps[0];
    }

    $total_steps = count($steps);
    $step_num = $cur_idx + 1;
    $pct = (int)round(($step_num / $total_steps) * 100);
    $is_qr_wait = ($raw_status === 'Chờ xác nhận QR');
    $has_schedule = !empty($order['created_at']) && !$is_qr_wait;
    $schedule = $has_schedule ? compute_order_auto_schedule($order) : [];
    $schedule_json = $has_schedule ? htmlspecialchars(json_encode($schedule, JSON_UNESCAPED_UNICODE), ENT_QUOTES) : '';

    $icons = [
        0 => 'fa-hourglass-half',
        1 => 'fa-fire-burner',
        2 => 'fa-box-open',
        3 => 'fa-motorcycle',
        4 => 'fa-location-arrow',
        5 => 'fa-bell',
        6 => 'fa-circle-check'
    ];
    $icon_cls = $is_qr_wait ? 'fa-qrcode' : ($icons[$cur_idx] ?? 'fa-receipt');
    $state_cls = ($cur_idx === $total_steps - 1) ? 'is-done' : ($cur_idx >= 3 ? 'is-shipping' : 'is-active');

    $next_html = '';
    if ($is_qr_wait) {
        $next_html = 'Đang chờ Admin xác nhận thanh toán chuyển khoản QR';
    } elseif ($cur_idx >= $total_steps - 1) {
        $next_html = 'Đơn hàng đã được giao thành công';
    } elseif ($has_schedule && isset($schedule[$cur_idx + 1])) {
        $remain = max(0, $schedule[$cur_idx + 1]['ts'] - time());
        $rm = floor($remain / 60);
        $rs = $remain % 60;
        $rtxt = sprintf('%02dp %02ds', $rm, $rs);
        $next_lbl = htmlspecialchars($schedule[$cur_idx + 1]['status']);
        $next_html = 'Tự động cập nhật sang <strong>' . $next_lbl . '</strong> sau <span class="next-step-countdown">' . $rtxt . '</span>';
    } else {
        $next_html = 'Trạng thái hiện tại được cập nhật tự động theo tiến độ xử lý';
    }

    return '<div class="order-stepper ' . $state_cls . '" data-status="' . htmlspecialchars($raw_status) . '" data-step-idx="' . $cur_idx . '" data-schedule="' . $schedule_json . '">'
        . '<div class="order-single-top">'
        . '<span class="order-single-label"><i class="fa-solid ' . $icon_cls . ' single-step-icon"></i> <strong class="single-step-text">' . htmlspecialchars($raw_status) . '</strong></span>'
        . '<span class="order-single-count">Bước <span class="single-step-num">' . $step_num . '</span>/' . $total_steps . '</span>'
        . '</div>'
        . '<div class="order-progress-track"><div class="order-progress-fill" style="width:' . $pct . '%;"></div></div>'
        . '<div class="order-single-next">' . $next_html . '</div>'
        . '</div>';
}

function create_order($user_id, $customer_name, $customer_phone, $customer_address, $order_note, $payment_method, $voucher_code, $discount_amount, $total_amount, $cart_items, $initial_status = 'Chờ quán xác nhận', &$out_order_id = null, $shipping_fee = 0) {
    global $conn;
    connect_db();

    if (!in_array($initial_status, get_allowed_order_statuses(), true)) {
        $initial_status = 'Chờ quán xác nhận';
    }
    $clean_method = normalize_payment_method($payment_method);
    $discount_int = (int)$discount_amount;
    $shipping_int = max(0, (int)$shipping_fee);
    $total_int = (int)$total_amount;

    mysqli_begin_transaction($conn);
    try {
        if (empty($cart_items) || !is_array($cart_items)) {
            throw new Exception('Giỏ hàng đang trống.');
        }

        $total_qty = 0;
        foreach ($cart_items as $ci) {
            $total_qty += max(1, (int)($ci['quantity'] ?? 1));
        }
        $times = estimate_order_times($customer_address, $total_qty);
        $prep_int = (int)$times['prep_minutes'];
        $deliv_int = (int)$times['delivery_minutes'];

        $order_code = 'DF' . random_int(100000, 999999);
        for ($retry = 0; $retry < 5; $retry++) {
            $chk_stmt = mysqli_prepare($conn, 'SELECT order_id FROM tb_orders WHERE order_code = ? LIMIT 1');
            mysqli_stmt_bind_param($chk_stmt, 's', $order_code);
            mysqli_stmt_execute($chk_stmt);
            $chk_res = mysqli_stmt_get_result($chk_stmt);
            $exists = ($chk_res && mysqli_fetch_assoc($chk_res));
            mysqli_stmt_close($chk_stmt);
            if (!$exists) {
                break;
            }
            $order_code = 'DF' . random_int(100000, 999999);
        }

        if ($user_id === null) {
            $stmt = mysqli_prepare($conn, 'INSERT INTO tb_orders (order_code, user_id, customer_name, customer_phone, customer_address, order_note, payment_method, voucher_code, discount_amount, shipping_fee, prep_minutes, delivery_minutes, total_amount, order_status) VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sssssssiiiiis', $order_code, $customer_name, $customer_phone, $customer_address, $order_note, $clean_method, $voucher_code, $discount_int, $shipping_int, $prep_int, $deliv_int, $total_int, $initial_status);
        } else {
            $uid = (int)$user_id;
            $stmt = mysqli_prepare($conn, 'INSERT INTO tb_orders (order_code, user_id, customer_name, customer_phone, customer_address, order_note, payment_method, voucher_code, discount_amount, shipping_fee, prep_minutes, delivery_minutes, total_amount, order_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sissssssiiiiis', $order_code, $uid, $customer_name, $customer_phone, $customer_address, $order_note, $clean_method, $voucher_code, $discount_int, $shipping_int, $prep_int, $deliv_int, $total_int, $initial_status);
        }
        if (!$stmt || !mysqli_stmt_execute($stmt)) {
            throw new Exception('Không thể tạo đơn hàng.');
        }
        $order_id = (int)mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        $food_stmt = mysqli_prepare($conn, 'SELECT * FROM tb_foods WHERE food_id = ? LIMIT 1');
        $item_stmt = mysqli_prepare($conn, 'INSERT INTO tb_order_items (order_id, food_id, food_name, food_option, price, quantity) VALUES (?, ?, ?, ?, ?, ?)');
        if (!$food_stmt || !$item_stmt) {
            throw new Exception('Không thể lưu chi tiết đơn hàng.');
        }
        foreach ($cart_items as $item) {
            $fid = (int)($item['food_id'] ?? ($item['id'] ?? 0));
            $fopt = (string)($item['food_option'] ?? ($item['option'] ?? ''));
            $fqty = max(1, (int)($item['quantity'] ?? 1));

            mysqli_stmt_bind_param($food_stmt, 'i', $fid);
            mysqli_stmt_execute($food_stmt);
            $fres = mysqli_stmt_get_result($food_stmt);
            $db_food = $fres ? mysqli_fetch_assoc($fres) : null;
            if (!$db_food || ($db_food['status'] ?? 'active') !== 'active' || (int)($db_food['is_available'] ?? 1) !== 1) {
                mysqli_stmt_close($food_stmt);
                mysqli_stmt_close($item_stmt);
                throw new Exception('Một số món trong giỏ hiện đã hết hoặc ngừng bán.');
            }
            $resolved = resolve_food_option_price($db_food, $fopt);
            $fname = (string)$db_food['food_name'];
            $fprice = (int)$resolved['price'];

            mysqli_stmt_bind_param($item_stmt, 'iissii', $order_id, $fid, $fname, $fopt, $fprice, $fqty);
            if (!mysqli_stmt_execute($item_stmt)) {
                mysqli_stmt_close($food_stmt);
                mysqli_stmt_close($item_stmt);
                throw new Exception('Không thể lưu món trong đơn hàng.');
            }
        }
        mysqli_stmt_close($food_stmt);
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
    return $row ? sync_single_order_auto_status($row, true) : null;
}

function can_access_lookup_record($row, $phone_field, $code_field, $submitted_phone, $session_codes = []) {
    if (empty($row) || !is_array($row)) {
        return false;
    }
    if (is_admin()) {
        return true;
    }
    if (is_logged_in() && !empty($row['user_id']) && (int)$row['user_id'] === (int)$_SESSION['user']['user_id']) {
        return true;
    }
    $code = (string)($row[$code_field] ?? '');
    if ($code !== '' && in_array($code, (array)$session_codes, true)) {
        return true;
    }
    $clean_input = normalize_vn_phone((string)$submitted_phone);
    $record_phone = normalize_vn_phone((string)($row[$phone_field] ?? ''));
    return $clean_input !== '' && $record_phone !== '' && $clean_input === $record_phone;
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
    return $row ? sync_single_order_auto_status($row, true) : null;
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
    return sync_orders_auto_status($rows, true);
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
    return sync_orders_auto_status($rows, true);
}

function get_all_orders($status_filter = 'all', $search = '') {
    global $conn;
    connect_db();
    sync_active_orders_batch();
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

function update_order_status($order_id, $new_status, &$err = '') {
    global $conn;
    connect_db();
    if (!in_array($new_status, get_allowed_order_statuses(), true)) {
        $err = 'Trạng thái đơn hàng không hợp lệ.';
        return false;
    }
    $oid = (int)$order_id;
    $cur_stmt = mysqli_prepare($conn, 'SELECT * FROM tb_orders WHERE order_id = ? LIMIT 1');
    if (!$cur_stmt) {
        $err = 'Lỗi hệ thống khi kiểm tra đơn hàng.';
        return false;
    }
    mysqli_stmt_bind_param($cur_stmt, 'i', $oid);
    mysqli_stmt_execute($cur_stmt);
    $res = mysqli_stmt_get_result($cur_stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($cur_stmt);
    if (!$row) {
        $err = 'Không tìm thấy đơn hàng.';
        return false;
    }
    $row = sync_single_order_auto_status($row, true);
    $current = $row['order_status'];
    if ($current === $new_status) {
        $err = 'Đơn hàng hiện đang ở trạng thái "' . $current . '".';
        return false;
    }
    if (!in_array($new_status, get_next_order_statuses($current), true)) {
        $err = 'Không thể chuyển ngược trạng thái đơn hàng từ "' . $current . '" sang "' . $new_status . '".';
        return false;
    }

    $stmt = mysqli_prepare($conn, 'UPDATE tb_orders SET order_status = ? WHERE order_id = ? AND order_status = ?');
    if (!$stmt) {
        $err = 'Lỗi cập nhật trạng thái đơn hàng.';
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'sis', $new_status, $oid, $current);
    $ok = mysqli_stmt_execute($stmt);
    $affected = $ok ? mysqli_stmt_affected_rows($stmt) : 0;
    mysqli_stmt_close($stmt);
    if (!$ok || $affected <= 0) {
        $err = 'Trạng thái đơn hàng đã thay đổi trước đó hoặc không có bản ghi nào được cập nhật.';
        return false;
    }
    return true;
}

function cancel_order_by_customer($order_id, $user_id = null, $guest_codes = [], &$err = '') {
    global $conn;
    connect_db();
    $oid = (int)$order_id;
    if ($oid <= 0) {
        $err = 'Mã đơn hàng không hợp lệ.';
        return false;
    }
    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, 'SELECT * FROM tb_orders WHERE order_id = ? LIMIT 1 FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'i', $oid);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $order = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if (!$order) {
            throw new Exception('Không tìm thấy đơn hàng cần hủy.');
        }

        $is_owner = false;
        if ($user_id !== null && $order['user_id'] !== null && (int)$order['user_id'] === (int)$user_id) {
            $is_owner = true;
        } elseif (!empty($guest_codes) && in_array($order['order_code'], (array)$guest_codes, true)) {
            $is_owner = true;
        }
        if (!$is_owner) {
            throw new Exception('Bạn không có quyền hủy đơn hàng này.');
        }

        $order = sync_single_order_auto_status($order, true);

        $cancelable = ['Chờ quán xác nhận', 'Chờ xác nhận', 'Đã đặt', 'Chờ xác nhận QR'];
        if (!in_array($order['order_status'], $cancelable, true)) {
            throw new Exception('Chỉ có thể hủy đơn khi đơn đang ở trạng thái "Chờ quán xác nhận". Đơn hiện ở trạng thái "' . $order['order_status'] . '".');
        }

        $upd = mysqli_prepare($conn, "UPDATE tb_orders SET order_status = 'Đã hủy' WHERE order_id = ? AND order_status = ?");
        mysqli_stmt_bind_param($upd, 'is', $oid, $order['order_status']);
        mysqli_stmt_execute($upd);
        $affected = mysqli_stmt_affected_rows($upd);
        mysqli_stmt_close($upd);

        if ($affected <= 0) {
            throw new Exception('Không thể hủy đơn hàng vào lúc này.');
        }

        mysqli_commit($conn);
        return true;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $err = $e->getMessage();
        return false;
    }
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

function get_next_catering_statuses($current_status) {
    $current = trim((string)$current_status);
    $transitions = [
        'Đã đặt cọc' => ['Đã đặt cọc', 'Đã xác nhận', 'Đang chuẩn bị', 'Đang phục vụ', 'Hoàn thành', 'Đã hủy'],
        'Đã xác nhận' => ['Đã xác nhận', 'Đang chuẩn bị', 'Đang phục vụ', 'Hoàn thành', 'Đã hủy'],
        'Đang chuẩn bị' => ['Đang chuẩn bị', 'Đang phục vụ', 'Hoàn thành', 'Đã hủy'],
        'Đang phục vụ' => ['Đang phục vụ', 'Hoàn thành', 'Đã hủy'],
        'Hoàn thành' => ['Hoàn thành'],
        'Đã hủy' => ['Đã hủy']
    ];
    return $transitions[$current] ?? get_allowed_catering_statuses();
}

function sync_cart_with_db() {
    global $conn;
    $notices = [];
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return $notices;
    }
    connect_db();

    $stmt = mysqli_prepare($conn, 'SELECT * FROM tb_foods WHERE food_id = ? LIMIT 1');
    if (!$stmt) {
        return $notices;
    }

    foreach ($_SESSION['cart'] as $key => $item) {
        $fid = (int)($item['food_id'] ?? ($item['id'] ?? 0));
        if ($fid <= 0) {
            unset($_SESSION['cart'][$key]);
            continue;
        }
        mysqli_stmt_bind_param($stmt, 'i', $fid);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $db_food = $res ? mysqli_fetch_assoc($res) : null;

        if (!$db_food || ($db_food['status'] ?? 'active') !== 'active' || (int)($db_food['is_available'] ?? 1) !== 1) {
            $old_name = (string)($item['food_name'] ?? 'Món ăn');
            unset($_SESSION['cart'][$key]);
            $notices[] = 'Món "' . $old_name . '" hiện đã hết hoặc ngừng bán nên đã được tự động gỡ khỏi giỏ hàng.';
            continue;
        }

        $opt_str = (string)($item['food_option'] ?? ($item['option'] ?? ''));
        $resolved = resolve_food_option_price($db_food, $opt_str);
        $new_price = (int)$resolved['price'];
        $old_price = (int)($item['price'] ?? 0);
        if ($old_price !== $new_price) {
            $notices[] = 'Giá món "' . $db_food['food_name'] . '" đã được đồng bộ từ ' . number_format($old_price, 0, ',', '.') . 'đ thành ' . number_format($new_price, 0, ',', '.') . 'đ theo thực đơn mới nhất.';
        }

        $_SESSION['cart'][$key]['food_name'] = $db_food['food_name'];
        $_SESSION['cart'][$key]['price'] = $new_price;
        $qty = max(1, min(99, (int)($item['quantity'] ?? 1)));
        $_SESSION['cart'][$key]['quantity'] = $qty;
    }
    mysqli_stmt_close($stmt);
    return $notices;
}

function calculate_cart_totals(&$sync_notices = []) {
    $sync_notices = sync_cart_with_db();
    $cart = $_SESSION['cart'] ?? [];
    $subtotal = 0;
    foreach ($cart as $item) {
        $subtotal += (int)$item['price'] * (int)$item['quantity'];
    }

    $potential_member_discount = 0;
    $member_rank = 'Không hạng';
    if (isset($_SESSION['user'])) {
        $member_rank = $_SESSION['user']['member_rank'] ?? 'Không hạng';
        $rate = get_rank_discount_rate($member_rank);
        if ($rate > 0) {
            $potential_member_discount = (int)round($subtotal * $rate);
        }
    }

    $raw_voucher = strtoupper(trim((string)($_SESSION['voucher'] ?? '')));
    $voucher_code = '';
    $potential_voucher_discount = 0;
    $voucher_msg = '';

    if ($raw_voucher !== '') {
        if ($subtotal <= 0) {
            unset($_SESSION['voucher']);
            $voucher_msg = 'Giỏ hàng trống, mã giảm giá đã được gỡ.';
        } else {
            $vouchers = get_voucher_definitions();
            if (!isset($vouchers[$raw_voucher])) {
                unset($_SESSION['voucher']);
                $voucher_msg = 'Mã giảm giá "' . $raw_voucher . '" không hợp lệ.';
            } else {
                $v = $vouchers[$raw_voucher];
                if (!empty($v['expires_at']) && date('Y-m-d') > $v['expires_at']) {
                    unset($_SESSION['voucher']);
                    $voucher_msg = 'Mã giảm giá "' . $raw_voucher . '" đã hết hạn sử dụng.';
                } elseif ($subtotal < (int)$v['min_subtotal']) {
                    unset($_SESSION['voucher']);
                    $voucher_msg = 'Đơn hàng tối thiểu ' . number_format((int)$v['min_subtotal'], 0, ',', '.') . 'đ mới đủ điều kiện áp mã "' . $raw_voucher . '".';
                } else {
                    $voucher_code = $raw_voucher;
                    if ($v['type'] === 'percent') {
                        $potential_voucher_discount = (int)round($subtotal * ($v['value'] / 100));
                    } else {
                        $potential_voucher_discount = (int)$v['value'];
                    }
                    $voucher_msg = 'Mã ' . $raw_voucher . ' hợp lệ (' . $v['label'] . ').';
                }
            }
        }
    }

    $member_discount = 0;
    $voucher_discount = 0;
    $applied_voucher_code = '';
    $discount_note = '';

    if ($potential_member_discount > 0 && $potential_voucher_discount > 0) {
        if ($potential_voucher_discount > $potential_member_discount) {
            $voucher_discount = $potential_voucher_discount;
            $applied_voucher_code = $voucher_code;
            $discount_note = 'Không cộng dồn ưu đãi: hệ thống chọn mã ' . $voucher_code . ' (-' . number_format($voucher_discount, 0, ',', '.') . 'đ) vì cao hơn ưu đãi hạng ' . $member_rank . ' (-' . number_format($potential_member_discount, 0, ',', '.') . 'đ).';
        } else {
            $member_discount = $potential_member_discount;
            $applied_voucher_code = '';
            $voucher_msg = 'Ưu đãi hạng ' . $member_rank . ' (-' . number_format($member_discount, 0, ',', '.') . 'đ) tốt hơn hoặc bằng mã ' . $voucher_code . ', nên hệ thống giữ ưu đãi hạng thành viên.';
            $discount_note = $voucher_msg;
        }
    } elseif ($potential_voucher_discount > 0) {
        $voucher_discount = $potential_voucher_discount;
        $applied_voucher_code = $voucher_code;
    } elseif ($potential_member_discount > 0) {
        $member_discount = $potential_member_discount;
    }

    $free_ship_threshold = 150000;
    $shipping_fee = ($subtotal <= 0 || $subtotal >= $free_ship_threshold) ? 0 : 15000;

    $total_discount = min($subtotal, $member_discount + $voucher_discount);
    $total = max(0, $subtotal - $total_discount) + $shipping_fee;

    return [
        'subtotal' => $subtotal,
        'member_discount' => $member_discount,
        'voucher_code' => $applied_voucher_code,
        'voucher_discount' => $voucher_discount,
        'voucher_msg' => $voucher_msg,
        'discount_note' => $discount_note,
        'total_discount' => $total_discount,
        'shipping_fee' => $shipping_fee,
        'free_ship_threshold' => $free_ship_threshold,
        'total' => $total,
        'sync_notices' => $sync_notices
    ];
}

function get_catering_selected_items($catering_row) {
    if (empty($catering_row['selected_items_json'])) {
        return [];
    }
    $decoded = json_decode((string)$catering_row['selected_items_json'], true);
    return is_array($decoded) ? $decoded : [];
}

function add_catering($fullname, $phone, $service_type, $meal_quantity, $serve_date, $location, $note, $user_id = null, $payment_method = 'QR', &$out_catering_id = null, $serve_time = '11:00', $member_rank = 'Không hạng', $selected_items = [], $preset_pricing = null) {
    global $conn;
    connect_db();
    $qty = (int)$meal_quantity;
    if (is_array($preset_pricing) && isset($preset_pricing['estimated_total'], $preset_pricing['deposit_amount'])) {
        $unit_price = 0;
        $discount_amount = (int)($preset_pricing['discount_amount'] ?? 0);
        $estimated_total = (int)$preset_pricing['estimated_total'];
        $deposit_amount = (int)$preset_pricing['deposit_amount'];
    } else {
        $pricing = calculate_catering_pricing($service_type, $qty, $member_rank);
        $unit_price = (int)$pricing['unit_price'];
        $discount_amount = (int)$pricing['discount_amount'];
        $estimated_total = (int)$pricing['estimated_total'];
        $deposit_amount = (int)$pricing['deposit_amount'];
    }
    $clean_method = 'QR';
    $clean_time = trim((string)$serve_time) !== '' ? trim((string)$serve_time) : '11:00';
    $items_json = !empty($selected_items) ? json_encode(array_values($selected_items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
    $catering_code = 'TC' . random_int(100000, 999999);
    for ($retry = 0; $retry < 5; $retry++) {
        $chk_stmt = mysqli_prepare($conn, 'SELECT catering_id FROM tb_catering WHERE catering_code = ? LIMIT 1');
        mysqli_stmt_bind_param($chk_stmt, 's', $catering_code);
        mysqli_stmt_execute($chk_stmt);
        $chk_res = mysqli_stmt_get_result($chk_stmt);
        $exists = ($chk_res && mysqli_fetch_assoc($chk_res));
        mysqli_stmt_close($chk_stmt);
        if (!$exists) {
            break;
        }
        $catering_code = 'TC' . random_int(100000, 999999);
    }
    $status = 'Đã đặt cọc';

    if ($user_id === null) {
        $stmt = mysqli_prepare($conn, 'INSERT INTO tb_catering (catering_code, user_id, fullname, phone, service_type, meal_quantity, unit_price, discount_amount, estimated_total, deposit_amount, payment_method, catering_status, serve_date, serve_time, location, selected_items_json, note) VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, 'ssssiiiiisssssss', $catering_code, $fullname, $phone, $service_type, $qty, $unit_price, $discount_amount, $estimated_total, $deposit_amount, $clean_method, $status, $serve_date, $clean_time, $location, $items_json, $note);
    } else {
        $uid = (int)$user_id;
        $stmt = mysqli_prepare($conn, 'INSERT INTO tb_catering (catering_code, user_id, fullname, phone, service_type, meal_quantity, unit_price, discount_amount, estimated_total, deposit_amount, payment_method, catering_status, serve_date, serve_time, location, selected_items_json, note) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, 'sisssiiiiisssssss', $catering_code, $uid, $fullname, $phone, $service_type, $qty, $unit_price, $discount_amount, $estimated_total, $deposit_amount, $clean_method, $status, $serve_date, $clean_time, $location, $items_json, $note);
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

function update_catering_status($catering_id, $new_status, &$err = '') {
    global $conn;
    connect_db();
    if (!in_array($new_status, get_allowed_catering_statuses(), true)) {
        $err = 'Trạng thái đơn đặt tiệc không hợp lệ.';
        return false;
    }
    $cid = (int)$catering_id;
    $cur_stmt = mysqli_prepare($conn, 'SELECT catering_status FROM tb_catering WHERE catering_id = ? LIMIT 1');
    if (!$cur_stmt) {
        $err = 'Lỗi kiểm tra trạng thái đơn đặt tiệc.';
        return false;
    }
    mysqli_stmt_bind_param($cur_stmt, 'i', $cid);
    mysqli_stmt_execute($cur_stmt);
    $res = mysqli_stmt_get_result($cur_stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($cur_stmt);
    if (!$row) {
        $err = 'Không tìm thấy đơn đặt tiệc.';
        return false;
    }
    $current = $row['catering_status'];
    if ($current === $new_status) {
        $err = 'Đơn đặt tiệc đang ở trạng thái "' . $current . '".';
        return false;
    }
    if (!in_array($new_status, get_next_catering_statuses($current), true)) {
        $err = 'Không thể chuyển ngược trạng thái đơn tiệc từ "' . $current . '" sang "' . $new_status . '".';
        return false;
    }

    $stmt = mysqli_prepare($conn, 'UPDATE tb_catering SET catering_status = ? WHERE catering_id = ? AND catering_status = ?');
    if (!$stmt) {
        $err = 'Lỗi cập nhật trạng thái đơn đặt tiệc.';
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'sis', $new_status, $cid, $current);
    $ok = mysqli_stmt_execute($stmt);
    $affected = $ok ? mysqli_stmt_affected_rows($stmt) : 0;
    mysqli_stmt_close($stmt);
    if (!$ok || $affected <= 0) {
        $err = 'Không thể cập nhật trạng thái đơn đặt tiệc.';
        return false;
    }
    return true;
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

function create_payment_code_request($request_type, $payment_method, $user_id, $customer_name, $customer_phone, $customer_email, $target_rank, $amount, $reference_code = '', $billing_cycle = 'monthly') {
    global $conn;
    connect_db();
    $token = bin2hex(random_bytes(16));
    $verify_code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $amt = (int)$amount;
    $clean_method = normalize_payment_method($payment_method);
    $clean_cycle = normalize_billing_cycle($billing_cycle);
    if ($reference_code === '') {
        $reference_code = 'PAY-' . strtoupper(substr($token, 0, 8));
    }

    $uid_val = $user_id !== null ? (int)$user_id : null;
    $stmt = mysqli_prepare($conn, "INSERT INTO tb_qr_requests (token, verify_code, request_type, payment_method, user_id, order_id, catering_id, reference_code, customer_name, customer_phone, customer_email, target_rank, billing_cycle, amount, status, expires_at) VALUES (?, ?, ?, ?, ?, NULL, NULL, ?, ?, ?, ?, ?, ?, ?, 'pending', DATE_ADD(NOW(), INTERVAL 15 MINUTE))");
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'ssssissssssi', $token, $verify_code, $request_type, $clean_method, $uid_val, $reference_code, $customer_name, $customer_phone, $customer_email, $target_rank, $clean_cycle, $amt);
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
        . '<li><strong>Phương thức:</strong> ' . htmlspecialchars(format_payment_method($clean_method)) . '</li>'
        . '<li><strong>Mã tham chiếu:</strong> ' . htmlspecialchars($reference_code) . '</li>'
        . '<li><strong>Khách hàng:</strong> ' . htmlspecialchars($customer_name ?: 'Khách hàng') . '</li>'
        . '<li><strong>Số điện thoại:</strong> ' . htmlspecialchars($customer_phone ?: 'Không có') . '</li>'
        . '<li><strong>Gmail:</strong> ' . htmlspecialchars($customer_email ?: 'Không có') . '</li>'
        . ($target_rank !== '' ? '<li><strong>Hạng đăng ký:</strong> ' . htmlspecialchars($target_rank) . ' (' . htmlspecialchars(format_billing_cycle($clean_cycle)) . ')</li>' : '')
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
        'billing_cycle' => $clean_cycle,
        'amount' => $amt,
        'payment_method' => $clean_method,
        'mail' => $mail_res
    ];
}

function validate_payment_code_only($request_type, $verify_code, $expected_amount, $expected_rank = '', $preferred_req_id = 0, $current_user_id = null, &$err = '') {
    global $conn;
    connect_db();

    $code_check = validate_payment_code($verify_code);
    if (!$code_check['valid']) {
        $err = $code_check['error'];
        return false;
    }
    $clean_code = $code_check['value'];
    $pid = (int)$preferred_req_id;

    mysqli_begin_transaction($conn);
    try {
        if ($current_user_id !== null) {
            $uid = (int)$current_user_id;
            if ($pid > 0) {
                $stmt = mysqli_prepare($conn, "SELECT * FROM tb_qr_requests WHERE request_id = ? AND user_id = ? AND request_type = ? AND status = 'pending' LIMIT 1 FOR UPDATE");
                mysqli_stmt_bind_param($stmt, 'iis', $pid, $uid, $request_type);
            } else {
                $stmt = mysqli_prepare($conn, "SELECT * FROM tb_qr_requests WHERE user_id = ? AND request_type = ? AND status = 'pending' ORDER BY request_id DESC LIMIT 1 FOR UPDATE");
                mysqli_stmt_bind_param($stmt, 'is', $uid, $request_type);
            }
        } else {
            if ($pid <= 0) {
                throw new Exception('Vui lòng bấm nút gửi mã xác nhận trước khi nhập mã 6 số.');
            }
            $stmt = mysqli_prepare($conn, "SELECT * FROM tb_qr_requests WHERE request_id = ? AND user_id IS NULL AND request_type = ? AND status = 'pending' LIMIT 1 FOR UPDATE");
            mysqli_stmt_bind_param($stmt, 'is', $pid, $request_type);
        }

        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $req = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if (!$req) {
            throw new Exception('Không tìm thấy mã xác nhận thanh toán hợp lệ cho phiên giao dịch hiện tại. Vui lòng bấm gửi mã mới.');
        }

        if (!empty($req['expires_at']) && strtotime($req['expires_at']) < time()) {
            $exp_upd = mysqli_prepare($conn, "UPDATE tb_qr_requests SET status = 'expired', admin_note = 'Hết hạn 15 phút', processed_at = NOW() WHERE request_id = ?");
            mysqli_stmt_bind_param($exp_upd, 'i', $req['request_id']);
            mysqli_stmt_execute($exp_upd);
            mysqli_stmt_close($exp_upd);
            mysqli_commit($conn);
            $err = 'Mã xác nhận đã hết hạn (quá 15 phút). Vui lòng bấm gửi lại mã mới.';
            return false;
        }

        $attempts = (int)($req['attempt_count'] ?? 0);
        if ($attempts >= 5) {
            $lock_upd = mysqli_prepare($conn, "UPDATE tb_qr_requests SET status = 'rejected', admin_note = 'Nhập sai OTP quá 5 lần', processed_at = NOW() WHERE request_id = ?");
            mysqli_stmt_bind_param($lock_upd, 'i', $req['request_id']);
            mysqli_stmt_execute($lock_upd);
            mysqli_stmt_close($lock_upd);
            mysqli_commit($conn);
            $err = 'Bạn đã nhập sai mã OTP quá 5 lần. Vui lòng bấm gửi lại mã xác nhận mới.';
            return false;
        }

        if ($req['verify_code'] !== $clean_code) {
            $new_attempts = $attempts + 1;
            if ($new_attempts >= 5) {
                $bad_upd = mysqli_prepare($conn, "UPDATE tb_qr_requests SET attempt_count = ?, status = 'rejected', admin_note = 'Nhập sai OTP quá 5 lần', processed_at = NOW() WHERE request_id = ?");
                mysqli_stmt_bind_param($bad_upd, 'ii', $new_attempts, $req['request_id']);
                mysqli_stmt_execute($bad_upd);
                mysqli_stmt_close($bad_upd);
                mysqli_commit($conn);
                $err = 'Mã xác nhận không đúng (đã sai 5/5 lần). Vui lòng bấm gửi lại mã mới.';
            } else {
                $bad_upd = mysqli_prepare($conn, 'UPDATE tb_qr_requests SET attempt_count = ? WHERE request_id = ?');
                mysqli_stmt_bind_param($bad_upd, 'ii', $new_attempts, $req['request_id']);
                mysqli_stmt_execute($bad_upd);
                mysqli_stmt_close($bad_upd);
                mysqli_commit($conn);
                $left = 5 - $new_attempts;
                $err = 'Mã xác nhận không đúng (còn ' . $left . ' lần thử).';
            }
            return false;
        }

        if ((int)$req['amount'] !== (int)$expected_amount) {
            throw new Exception('Số tiền thanh toán đã thay đổi (' . number_format((int)$expected_amount, 0, ',', '.') . 'đ khác ' . number_format((int)$req['amount'], 0, ',', '.') . 'đ). Vui lòng bấm gửi lại mã mới.');
        }
        if ($expected_rank !== '' && $req['target_rank'] !== $expected_rank) {
            throw new Exception('Hạng thành viên không khớp với mã xác nhận đã tạo.');
        }

        mysqli_commit($conn);
        return $req;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $err = $e->getMessage();
        return false;
    }
}

function consume_payment_code_by_id($request_id, $link_order_id = null, $link_catering_id = null, $link_user_id = null, $final_ref_code = '', &$err = '') {
    global $conn;
    connect_db();
    $rid = (int)$request_id;
    if ($rid <= 0) {
        $err = 'Mã yêu cầu thanh toán không hợp lệ.';
        return false;
    }

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, "SELECT * FROM tb_qr_requests WHERE request_id = ? AND status = 'pending' LIMIT 1 FOR UPDATE");
        mysqli_stmt_bind_param($stmt, 'i', $rid);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $req = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if (!$req) {
            throw new Exception('Mã xác nhận không còn ở trạng thái chờ hoặc đã được sử dụng.');
        }

        $oid = $link_order_id !== null ? (int)$link_order_id : ($req['order_id'] !== null ? (int)$req['order_id'] : null);
        $cid = $link_catering_id !== null ? (int)$link_catering_id : ($req['catering_id'] !== null ? (int)$req['catering_id'] : null);
        $uid = $link_user_id !== null ? (int)$link_user_id : ($req['user_id'] !== null ? (int)$req['user_id'] : null);
        $ref = $final_ref_code !== '' ? $final_ref_code : $req['reference_code'];
        $note = 'Khách hàng xác thực thành công bằng mã 6 số';

        $upd = mysqli_prepare($conn, "UPDATE tb_qr_requests SET status = 'approved', order_id = ?, catering_id = ?, user_id = ?, reference_code = ?, admin_note = ?, processed_at = NOW() WHERE request_id = ? AND status = 'pending'");
        mysqli_stmt_bind_param($upd, 'iiissi', $oid, $cid, $uid, $ref, $note, $rid);
        if (!mysqli_stmt_execute($upd) || mysqli_stmt_affected_rows($upd) <= 0) {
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

function verify_and_consume_payment_code($request_type, $verify_code, $expected_amount, $expected_rank = '', $preferred_req_id = 0, $link_order_id = null, $link_catering_id = null, $link_user_id = null, $final_ref_code = '', &$err = '', $current_user_id = null) {
    $actor_uid = $current_user_id;
    if ($actor_uid === null && isset($_SESSION['user']['user_id'])) {
        $actor_uid = (int)$_SESSION['user']['user_id'];
    }
    $valid_req = validate_payment_code_only($request_type, $verify_code, $expected_amount, $expected_rank, $preferred_req_id, $actor_uid, $err);
    if (!$valid_req) {
        return false;
    }
    return consume_payment_code_by_id($valid_req['request_id'], $link_order_id, $link_catering_id, $link_user_id, $final_ref_code, $err);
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
        if (!empty($req['expires_at']) && strtotime($req['expires_at']) < time()) {
            throw new Exception('Yêu cầu thanh toán QR đã quá hạn (15 phút), không thể phê duyệt.');
        }

        if ($req['request_type'] === 'order' && !empty($req['order_id'])) {
            $oid = (int)$req['order_id'];
            $upd_order = mysqli_prepare($conn, "UPDATE tb_orders SET order_status = 'Chờ quán xác nhận' WHERE order_id = ? AND order_status = 'Chờ xác nhận QR'");
            mysqli_stmt_bind_param($upd_order, 'i', $oid);
            mysqli_stmt_execute($upd_order);
            mysqli_stmt_close($upd_order);
        } elseif (in_array($req['request_type'], ['register_membership', 'upgrade_membership'], true)) {
            if (empty($req['user_id'])) {
                throw new Exception('Yêu cầu nâng cấp/đăng ký hạng thành viên không gắn với tài khoản hợp lệ.');
            }
            $uid = (int)$req['user_id'];
            $rank = $req['target_rank'];
            if (!in_array($rank, get_allowed_ranks(), true)) {
                throw new Exception('Hạng thành viên mục tiêu không hợp lệ.');
            }
            $u_stmt = mysqli_prepare($conn, 'SELECT member_rank FROM users WHERE user_id = ? LIMIT 1 FOR UPDATE');
            mysqli_stmt_bind_param($u_stmt, 'i', $uid);
            mysqli_stmt_execute($u_stmt);
            $u_res = mysqli_stmt_get_result($u_stmt);
            $u_row = $u_res ? mysqli_fetch_assoc($u_res) : null;
            mysqli_stmt_close($u_stmt);
            if (!$u_row) {
                throw new Exception('Không tìm thấy người dùng để cập nhật hạng.');
            }
            if (get_rank_level($u_row['member_rank'] ?? 'Không hạng') >= get_rank_level($rank)) {
                throw new Exception('Tài khoản này đã đạt hạng "' . $u_row['member_rank'] . '" (cao hơn hoặc bằng "' . $rank . '"), không thể duyệt nâng cấp ngược.');
            }
            $cycle = normalize_billing_cycle($req['billing_cycle'] ?? '1m');
            $expires_at = calculate_membership_expiry($cycle);
            $upd_rank = mysqli_prepare($conn, 'UPDATE users SET member_rank = ?, member_billing_cycle = ?, member_expires_at = ? WHERE user_id = ?');
            mysqli_stmt_bind_param($upd_rank, 'sssi', $rank, $cycle, $expires_at, $uid);
            mysqli_stmt_execute($upd_rank);
            mysqli_stmt_close($upd_rank);
            if (isset($_SESSION['user']) && (int)$_SESSION['user']['user_id'] === $uid) {
                $_SESSION['user']['member_rank'] = $rank;
                $_SESSION['user']['member_billing_cycle'] = $cycle;
                $_SESSION['user']['member_expires_at'] = $expires_at;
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
