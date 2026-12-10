<?php
/**
 * Bộ chuẩn hóa và kiểm tra dữ liệu đầu vào dùng chung cho toàn hệ thống Doof Food.
 */

function normalize_whitespace($str) {
    $str = trim((string)$str);
    return preg_replace('/\s+/u', ' ', $str);
}

function normalize_username($username) {
    $username = trim((string)$username);
    return function_exists('mb_strtolower') ? mb_strtolower($username, 'UTF-8') : strtolower($username);
}

function validate_username($username) {
    $norm = normalize_username($username);
    if ($norm === '') {
        return ['valid' => false, 'value' => '', 'error' => 'Tên đăng nhập không được để trống.'];
    }
    if (!preg_match('/^[a-z0-9_.]{4,30}$/', $norm)) {
        return ['valid' => false, 'value' => $norm, 'error' => 'Tên đăng nhập dài 4-30 ký tự, chỉ gồm chữ thường a-z, số 0-9, dấu chấm (.) hoặc gạch dưới (_).'];
    }
    return ['valid' => true, 'value' => $norm, 'error' => ''];
}

function normalize_fullname($fullname) {
    $norm = normalize_whitespace($fullname);
    if ($norm === '') {
        return '';
    }
    if (function_exists('mb_convert_case')) {
        return mb_convert_case($norm, MB_CASE_TITLE, 'UTF-8');
    }
    return ucwords(strtolower($norm));
}

function validate_fullname($fullname) {
    $norm = normalize_fullname($fullname);
    $len = function_exists('mb_strlen') ? mb_strlen($norm, 'UTF-8') : strlen($norm);
    if ($len < 2 || $len > 80) {
        return ['valid' => false, 'value' => $norm, 'error' => 'Họ và tên phải có độ dài từ 2 đến 80 ký tự.'];
    }
    if (preg_match('/^[0-9]+$/', str_replace(' ', '', $norm))) {
        return ['valid' => false, 'value' => $norm, 'error' => 'Họ và tên không thể chỉ chứa chữ số.'];
    }
    return ['valid' => true, 'value' => $norm, 'error' => ''];
}

function normalize_gmail($email) {
    $email = trim((string)$email);
    return function_exists('mb_strtolower') ? mb_strtolower($email, 'UTF-8') : strtolower($email);
}

function validate_gmail($email, $required = true) {
    $norm = normalize_gmail($email);
    if ($norm === '') {
        if ($required) {
            return ['valid' => false, 'value' => '', 'error' => 'Vui lòng nhập địa chỉ Gmail.'];
        }
        return ['valid' => true, 'value' => '', 'error' => ''];
    }
    if (!filter_var($norm, FILTER_VALIDATE_EMAIL) || !preg_match('/^[a-z0-9](?:[a-z0-9._%+-]{0,62}[a-z0-9])?@gmail\.com$/', $norm) || strpos($norm, '..') !== false) {
        return ['valid' => false, 'value' => $norm, 'error' => 'Email không hợp lệ. Vui lòng dùng địa chỉ Gmail hợp lệ (đuôi @gmail.com).'];
    }
    return ['valid' => true, 'value' => $norm, 'error' => ''];
}

function normalize_vn_phone($phone) {
    $clean = preg_replace('/[\s.\-()]+/', '', trim((string)$phone));
    if (strpos($clean, '+84') === 0) {
        $clean = '0' . substr($clean, 3);
    } elseif (strpos($clean, '84') === 0 && strlen($clean) === 11) {
        $clean = '0' . substr($clean, 2);
    }
    return $clean;
}

function validate_vn_phone($phone, $allow_hotline = false) {
    $norm = normalize_vn_phone($phone);
    if ($norm === '') {
        return ['valid' => false, 'value' => '', 'error' => 'Số điện thoại không được để trống.'];
    }
    $pattern = $allow_hotline ? '/^(0(3|5|7|8|9)[0-9]{8}|0[1-9][0-9]{8,9})$/' : '/^0(3|5|7|8|9)[0-9]{8}$/';
    if (!preg_match($pattern, $norm)) {
        $msg = $allow_hotline
            ? 'Số điện thoại cửa hàng phải gồm 10-11 chữ số hợp lệ bắt đầu bằng số 0.'
            : 'Số điện thoại phải chuẩn 10 số Việt Nam (bắt đầu bằng 03, 05, 07, 08 hoặc 09).';
        return ['valid' => false, 'value' => $norm, 'error' => $msg];
    }
    return ['valid' => true, 'value' => $norm, 'error' => ''];
}

function validate_strong_password($password) {
    $password = (string)$password;
    if (strlen($password) < 8 || strlen($password) > 64) {
        return ['valid' => false, 'error' => 'Mật khẩu phải có từ 8 đến 64 ký tự.'];
    }
    if (preg_match('/\s/', $password)) {
        return ['valid' => false, 'error' => 'Mật khẩu không được chứa khoảng trắng.'];
    }
    if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
        return ['valid' => false, 'error' => 'Mật khẩu phải chứa ít nhất 1 chữ hoa, 1 chữ thường, 1 chữ số và 1 ký tự đặc biệt (VD: @, #, !, $).'];
    }
    return ['valid' => true, 'error' => ''];
}

function validate_food_quantity($qty, $min = 1, $max = 99) {
    if (!is_numeric($qty) || (string)(int)$qty !== trim((string)$qty)) {
        return ['valid' => false, 'value' => (int)$min, 'error' => 'Số lượng món ăn phải là số nguyên hợp lệ.'];
    }
    $val = (int)$qty;
    if ($val < $min || $val > $max) {
        return ['valid' => false, 'value' => $val, 'error' => "Số lượng món ăn phải nằm trong khoảng từ $min đến $max."];
    }
    return ['valid' => true, 'value' => $val, 'error' => ''];
}

function validate_catering_quantity($qty, $min = 10, $max = 500) {
    if (!is_numeric($qty) || (string)(int)$qty !== trim((string)$qty)) {
        return ['valid' => false, 'value' => $min, 'error' => 'Số suất đặt tiệc phải là số nguyên hợp lệ.'];
    }
    $val = (int)$qty;
    if ($val < $min || $val > $max) {
        return ['valid' => false, 'value' => $val, 'error' => "Số suất đặt tiệc phải từ $min đến $max suất."];
    }
    return ['valid' => true, 'value' => $val, 'error' => ''];
}

function validate_food_price($price, $min = 1000, $max = 10000000) {
    if (!is_numeric($price)) {
        return ['valid' => false, 'value' => 0, 'error' => 'Giá món ăn phải là số hợp lệ.'];
    }
    $val = (int)$price;
    if ($val < $min || $val > $max) {
        return ['valid' => false, 'value' => $val, 'error' => 'Giá món ăn phải từ ' . number_format($min, 0, ',', '.') . 'đ đến ' . number_format($max, 0, ',', '.') . 'đ.'];
    }
    return ['valid' => true, 'value' => $val, 'error' => ''];
}

function normalize_and_validate_food_options($raw) {
    $raw = normalize_whitespace($raw);
    if ($raw === '') {
        return ['valid' => true, 'value' => '', 'error' => ''];
    }
    $parts = explode('|', $raw);
    $clean_parts = [];
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part === '') {
            continue;
        }
        $kv = explode(':', $part);
        if (count($kv) !== 2) {
            return ['valid' => false, 'value' => $raw, 'error' => 'Tùy chọn món ăn phải đúng định dạng "Tên tùy chọn:Giá|..." (VD: Cỡ vừa:45000|Cỡ lớn:65000).'];
        }
        $opt_name = normalize_whitespace($kv[0]);
        $opt_price = trim($kv[1]);
        if ($opt_name === '') {
            return ['valid' => false, 'value' => $raw, 'error' => 'Tên tùy chọn món ăn không được để trống.'];
        }
        $price_check = validate_food_price($opt_price);
        if (!$price_check['valid']) {
            return ['valid' => false, 'value' => $raw, 'error' => "Giá của tùy chọn \"$opt_name\" không hợp lệ: " . $price_check['error']];
        }
        $clean_parts[] = $opt_name . ':' . $price_check['value'];
    }
    return ['valid' => true, 'value' => implode('|', $clean_parts), 'error' => ''];
}

function validate_serve_date($date, $min_days_ahead = 1) {
    $date = trim((string)$date);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
        return ['valid' => false, 'value' => $date, 'error' => 'Ngày phục vụ không đúng định dạng YYYY-MM-DD.'];
    }
    if (!checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
        return ['valid' => false, 'value' => $date, 'error' => 'Ngày phục vụ không tồn tại trên lịch.'];
    }
    $min_days = max(0, (int)$min_days_ahead);
    $min_date = date('Y-m-d', strtotime('+' . $min_days . ' day'));
    if ($date < $min_date) {
        $msg = $min_days >= 1
            ? 'Ngày tổ chức tiệc phải từ ngày mai trở đi (trước ít nhất 1 ngày để Doof Food chuẩn bị).'
            : 'Ngày phục vụ không được nhỏ hơn ngày hôm nay.';
        return ['valid' => false, 'value' => $date, 'error' => $msg];
    }
    return ['valid' => true, 'value' => $date, 'error' => ''];
}

function validate_serve_time($time) {
    $time = trim((string)$time);
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $time, $m)) {
        return ['valid' => false, 'value' => '11:00', 'error' => 'Giờ tổ chức tiệc không đúng định dạng HH:MM.'];
    }
    $minutes = ((int)$m[1]) * 60 + (int)$m[2];
    if ($minutes < 360 || $minutes > 1320) {
        return ['valid' => false, 'value' => $time, 'error' => 'Giờ phục vụ tiệc phải trong khung 06:00 đến 22:00.'];
    }
    return ['valid' => true, 'value' => $time, 'error' => ''];
}

function get_allowed_ranks() {
    return ['Không hạng', 'Bạc', 'Vàng', 'Kim Cương'];
}

function get_rank_level($rank) {
    $levels = [
        'Không hạng' => 0,
        'Bạc' => 1,
        'Vàng' => 2,
        'Kim Cương' => 3
    ];
    return $levels[$rank] ?? 0;
}

function get_rank_discount_rate($rank) {
    $rates = [
        'Không hạng' => 0.0,
        'Bạc' => 0.05,
        'Vàng' => 0.10,
        'Kim Cương' => 0.15
    ];
    return $rates[$rank] ?? 0.0;
}

function get_membership_billing_cycles() {
    return [
        '1m'  => ['label' => '1 tháng',           'months' => 1,  'discount' => 0.00],
        '3m'  => ['label' => '3 tháng',           'months' => 3,  'discount' => 0.05],
        '5m'  => ['label' => '5 tháng',           'months' => 5,  'discount' => 0.08],
        '6m'  => ['label' => '6 tháng',           'months' => 6,  'discount' => 0.10],
        '7m'  => ['label' => '7 tháng',           'months' => 7,  'discount' => 0.10],
        '8m'  => ['label' => '8 tháng',           'months' => 8,  'discount' => 0.12],
        '10m' => ['label' => '10 tháng',          'months' => 10, 'discount' => 0.15],
        '1y'  => ['label' => '1 năm (12 tháng)',  'months' => 12, 'discount' => 0.17],
        '2y'  => ['label' => '2 năm (24 tháng)',  'months' => 24, 'discount' => 0.21],
        '3y'  => ['label' => '3 năm (36 tháng)',  'months' => 36, 'discount' => 0.25]
    ];
}

function normalize_billing_cycle($cycle) {
    $c = strtolower(trim((string)$cycle));
    if ($c === 'monthly' || $c === 'month' || $c === 'thang') {
        return '1m';
    }
    if ($c === 'yearly' || $c === 'year' || $c === 'nam') {
        return '1y';
    }
    $cycles = get_membership_billing_cycles();
    return isset($cycles[$c]) ? $c : '1m';
}

function format_billing_cycle($cycle) {
    $norm = normalize_billing_cycle($cycle);
    $cycles = get_membership_billing_cycles();
    return $cycles[$norm]['label'] ?? '1 tháng';
}

function calculate_membership_expiry($cycle) {
    $norm = normalize_billing_cycle($cycle);
    $cycles = get_membership_billing_cycles();
    $months = max(1, (int)($cycles[$norm]['months'] ?? 1));
    return date('Y-m-d H:i:s', strtotime('+' . $months . ' months'));
}

function get_membership_price($rank, $billing_cycle = '1m') {
    $base_monthly = [
        'Không hạng' => 0,
        'Bạc' => 49000,
        'Vàng' => 99000,
        'Kim Cương' => 199000
    ];
    $base = (int)($base_monthly[$rank] ?? 0);
    if ($base <= 0) {
        return 0;
    }
    $norm = normalize_billing_cycle($billing_cycle);
    if ($norm === '1m') {
        return $base;
    }
    if ($norm === '1y') {
        return $base * 10;
    }
    $cycles = get_membership_billing_cycles();
    $months = (int)($cycles[$norm]['months'] ?? 1);
    $discount = (float)($cycles[$norm]['discount'] ?? 0.0);
    return (int)(round(($base * $months * (1 - $discount)) / 1000) * 1000);
}

function estimate_order_times($address, $total_qty = 1) {
    $qty = max(1, (int)$total_qty);
    $prep_minutes = min(30, 10 + max(0, $qty - 1) * 2);

    $norm = trim((string)$address);
    $norm = function_exists('mb_strtolower') ? mb_strtolower($norm, 'UTF-8') : strtolower($norm);

    $center_keywords = [
        'ngô quyền', 'ngo quyen', 'hồng bàng', 'hong bang', 'lê chân', 'le chan',
        'lạch tray', 'lach tray', 'minh khai', 'cầu đất', 'cau dat', 'trần phú', 'tran phu',
        'tô hiệu', 'to hieu', 'hoàng văn thụ', 'hoang van thu', 'điện biên phủ', 'dien bien phu',
        'trần nguyên hãn', 'tran nguyen han', 'gia viên', 'gia vien', 'hàng kênh', 'hang kenh',
        'lam sơn', 'lam son', 'trần bình trọng', 'tran binh trong'
    ];
    $outer_keywords = [
        'hải an', 'hai an', 'kiến an', 'kien an', 'dương kinh', 'duong kinh',
        'đồ sơn', 'do son', 'lê hồng phong', 'le hong phong', 'ngô gia tự', 'ngo gia tu',
        'văn cao', 'van cao', 'đình vũ', 'dinh vu', 'phủ thượng đoạn', 'phu thuong doan'
    ];
    $suburban_keywords = [
        'thủy nguyên', 'thuy nguyen', 'an dương', 'an duong', 'an lão', 'an lao',
        'kiến thụy', 'kien thuy', 'tiên lãng', 'tien lang', 'vĩnh bảo', 'vinh bao',
        'cát hải', 'cat hai', 'cát bà', 'cat ba'
    ];

    $delivery_minutes = 20;
    foreach ($suburban_keywords as $kw) {
        if (strpos($norm, $kw) !== false) {
            $delivery_minutes = 40;
            break;
        }
    }
    if ($delivery_minutes === 20) {
        foreach ($outer_keywords as $kw) {
            if (strpos($norm, $kw) !== false) {
                $delivery_minutes = 25;
                break;
            }
        }
    }
    if ($delivery_minutes === 20) {
        foreach ($center_keywords as $kw) {
            if (strpos($norm, $kw) !== false) {
                $delivery_minutes = 15;
                break;
            }
        }
    }

    return [
        'prep_minutes' => $prep_minutes,
        'delivery_minutes' => $delivery_minutes,
        'total_minutes' => $prep_minutes + $delivery_minutes
    ];
}

function normalize_payment_method($raw) {
    $clean = trim((string)$raw);
    $lower = function_exists('mb_strtolower') ? mb_strtolower($clean, 'UTF-8') : strtolower($clean);
    if ($clean === 'COD' || $lower === 'cod' || $lower === 'cash' || strpos($lower, 'tiền mặt') !== false) {
        return 'COD';
    }
    return 'QR';
}

function format_payment_method($method) {
    $clean = trim((string)$method);
    if ($clean === 'COD') {
        return 'Tiền mặt (COD)';
    }
    if ($clean === 'QR') {
        return 'Chuyển khoản QR';
    }
    return $clean;
}

function get_voucher_definitions() {
    return [
        'DOOF10' => [
            'type' => 'percent',
            'value' => 10,
            'min_subtotal' => 100000,
            'expires_at' => '2026-12-31',
            'label' => 'Giảm 10% (đơn từ 100.000đ)'
        ],
        'DOOF20' => [
            'type' => 'fixed',
            'value' => 20000,
            'min_subtotal' => 150000,
            'expires_at' => '2026-12-31',
            'label' => 'Giảm 20.000đ (đơn từ 150.000đ)'
        ],
        'DOOF30' => [
            'type' => 'percent',
            'value' => 30,
            'min_subtotal' => 250000,
            'expires_at' => '2026-12-31',
            'label' => 'Giảm 30% (đơn từ 250.000đ)'
        ]
    ];
}

function get_order_progress_steps() {
    return [
        'Chờ quán xác nhận',
        'Đang làm',
        'Đã lấy đơn',
        'Đang giao',
        'Sắp đến',
        'Đã đến',
        'Đã giao'
    ];
}

function get_allowed_order_statuses() {
    return [
        'Chờ quán xác nhận',
        'Đang làm',
        'Đã lấy đơn',
        'Đang giao',
        'Sắp đến',
        'Đã đến',
        'Đã giao',
        'Đã hủy'
    ];
}

function get_catering_tiers() {
    return [
        'tier_5_15' => [
            'label' => '5 - 15 người',
            'min_guests' => 5,
            'max_guests' => 15,
            'default_guests' => 10,
            'max_distinct_dishes' => 4,
            'min_total_qty' => 5,
            'max_total_qty' => 30
        ],
        'tier_10_50' => [
            'label' => '10 - 50 người',
            'min_guests' => 10,
            'max_guests' => 50,
            'default_guests' => 30,
            'max_distinct_dishes' => 6,
            'min_total_qty' => 10,
            'max_total_qty' => 150
        ],
        'tier_25_100' => [
            'label' => '25 - 100 người',
            'min_guests' => 25,
            'max_guests' => 100,
            'default_guests' => 60,
            'max_distinct_dishes' => 8,
            'min_total_qty' => 25,
            'max_total_qty' => 300
        ],
        'custom' => [
            'label' => 'Tùy chỉnh (5 - 500 người)',
            'min_guests' => 5,
            'max_guests' => 500,
            'default_guests' => 20,
            'max_distinct_dishes' => 10,
            'min_total_qty' => 5,
            'max_total_qty' => 1500
        ]
    ];
}

function get_catering_service_labels() {
    return [
        'tier_5_15' => 'Tiệc nhóm nhỏ (5 - 15 người)',
        'tier_10_50' => 'Tiệc vừa / Văn phòng (10 - 50 người)',
        'tier_25_100' => 'Tiệc lớn / Hội nghị (25 - 100 người)',
        'custom' => 'Tùy chỉnh số lượng (5 - 500 người)',
        'sinh-nhat' => 'Tiệc sinh nhật',
        'su-kien' => 'Sự kiện, hội nghị',
        'van-phong' => 'Suất ăn văn phòng'
    ];
}

function calculate_catering_from_foods($tier_key, $custom_guests, $submitted_quantities, $available_foods, $member_rank = 'Không hạng') {
    $tiers = get_catering_tiers();
    $tier_key = trim((string)$tier_key);
    if (!isset($tiers[$tier_key])) {
        return ['valid' => false, 'error' => 'Vui lòng chọn quy mô số người tổ chức tiệc hợp lệ.'];
    }
    $tier = $tiers[$tier_key];
    $guests = (int)$tier['default_guests'];
    $min_qty = (int)$tier['min_total_qty'];
    $max_qty = (int)$tier['max_total_qty'];
    $max_dishes = (int)$tier['max_distinct_dishes'];

    if ($tier_key === 'custom') {
        if (!is_numeric($custom_guests) || (string)(int)$custom_guests !== trim((string)$custom_guests)) {
            return ['valid' => false, 'error' => 'Số người tùy chỉnh phải là số nguyên từ 5 đến 500.'];
        }
        $guests = (int)$custom_guests;
        if ($guests < 5 || $guests > 500) {
            return ['valid' => false, 'error' => 'Số người tùy chỉnh phải nằm trong khoảng từ 5 đến 500 người.'];
        }
        $min_qty = $guests;
        $max_qty = min(1500, $guests * 3);
    }

    $food_map = [];
    foreach ((array)$available_foods as $f) {
        if (($f['status'] ?? 'active') === 'active' && (int)($f['is_available'] ?? 1) === 1) {
            $food_map[(int)$f['food_id']] = $f;
        }
    }

    $selected_items = [];
    $total_qty = 0;
    $subtotal = 0;
    foreach ((array)$submitted_quantities as $fid_raw => $qty_raw) {
        $fid = (int)$fid_raw;
        $qty = (int)$qty_raw;
        if ($fid <= 0 || $qty <= 0) {
            continue;
        }
        if (!isset($food_map[$fid])) {
            return ['valid' => false, 'error' => 'Có món ăn bạn chọn hiện đã hết hoặc ngừng phục vụ.'];
        }
        if ($qty > $max_qty) {
            return ['valid' => false, 'error' => "Số lượng mỗi món không được vượt quá $max_qty phần."];
        }
        $db_food = $food_map[$fid];
        $unit_price = (int)$db_food['food_price'];
        $line_total = $unit_price * $qty;
        $selected_items[] = [
            'food_id' => $fid,
            'food_name' => (string)$db_food['food_name'],
            'price' => $unit_price,
            'quantity' => $qty
        ];
        $total_qty += $qty;
        $subtotal += $line_total;
    }

    $distinct_count = count($selected_items);
    if ($distinct_count === 0 || $total_qty === 0) {
        return ['valid' => false, 'error' => 'Vui lòng chọn ít nhất 1 món ăn trong thực đơn cho bữa tiệc.'];
    }
    if ($distinct_count > $max_dishes) {
        return ['valid' => false, 'error' => "Gói {$tier['label']} chỉ được chọn tối đa {$max_dishes} món khác nhau (hiện chọn {$distinct_count} món)."];
    }
    if ($total_qty < $min_qty || $total_qty > $max_qty) {
        return ['valid' => false, 'error' => "Gói {$tier['label']} yêu cầu tổng số phần ăn từ {$min_qty} đến {$max_qty} phần (hiện chọn {$total_qty} phần)."];
    }

    $discount_rate = get_rank_discount_rate($member_rank);
    $discount_amount = (int)round($subtotal * $discount_rate);
    $estimated_total = max(0, $subtotal - $discount_amount);
    $deposit_amount = ($estimated_total < 300000)
        ? (int)round($estimated_total * 0.30)
        : min($estimated_total, max(300000, (int)round($estimated_total * 0.30)));

    return [
        'valid' => true,
        'error' => '',
        'tier_key' => $tier_key,
        'tier_label' => $tier_key === 'custom' ? "Tùy chỉnh ({$guests} người)" : $tier['label'],
        'guests' => $guests,
        'max_distinct_dishes' => $max_dishes,
        'min_total_qty' => $min_qty,
        'max_total_qty' => $max_qty,
        'items' => $selected_items,
        'distinct_count' => $distinct_count,
        'total_qty' => $total_qty,
        'subtotal' => $subtotal,
        'discount_rate' => $discount_rate,
        'discount_amount' => $discount_amount,
        'estimated_total' => $estimated_total,
        'deposit_amount' => $deposit_amount
    ];
}

function get_catering_service_prices() {
    return [
        'sinh-nhat' => 150000,
        'su-kien' => 180000,
        'van-phong' => 80000
    ];
}

function calculate_catering_pricing($service_type, $meal_quantity, $member_rank = 'Không hạng') {
    $prices = get_catering_service_prices();
    $unit_price = $prices[$service_type] ?? 120000;
    $qty = max(1, (int)$meal_quantity);
    $subtotal = $unit_price * $qty;
    $discount_rate = get_rank_discount_rate($member_rank);
    $discount_amount = (int)round($subtotal * $discount_rate);
    $estimated_total = max(0, $subtotal - $discount_amount);
    $deposit_amount = max(300000, (int)round($estimated_total * 0.30));
    return [
        'unit_price' => $unit_price,
        'subtotal' => $subtotal,
        'discount_rate' => $discount_rate,
        'discount_amount' => $discount_amount,
        'estimated_total' => $estimated_total,
        'deposit_amount' => $deposit_amount
    ];
}

function get_allowed_catering_statuses() {
    return ['Đã đặt cọc', 'Đã xác nhận', 'Đang chuẩn bị', 'Đang phục vụ', 'Hoàn thành', 'Đã hủy'];
}

if (!defined('MAX_FOOD_IMAGES')) {
    define('MAX_FOOD_IMAGES', 5);
}

function get_food_price_presets() {
    return [5000, 10000, 15000, 20000, 25000, 30000, 35000, 45000, 50000, 60000, 65000, 75000, 85000, 100000, 120000, 150000, 200000];
}

function handle_food_gallery_uploads($files, $max_new = MAX_FOOD_IMAGES, $base_dir = null) {
    if (!isset($files) || !is_array($files) || !isset($files['name'])) {
        return ['valid' => true, 'paths' => [], 'error' => ''];
    }
    $normalized = [];
    if (is_array($files['name'])) {
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            $err = $files['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($err === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $normalized[] = [
                'name' => $files['name'][$i] ?? '',
                'type' => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error' => $err,
                'size' => $files['size'][$i] ?? 0
            ];
        }
    } elseif (($files['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $normalized[] = $files;
    }

    if (count($normalized) > (int)$max_new) {
        return ['valid' => false, 'paths' => [], 'error' => 'Mỗi món ăn chỉ được chèn tối đa ' . MAX_FOOD_IMAGES . ' ảnh.'];
    }

    $root = $base_dir ?: dirname(__DIR__);
    $saved_paths = [];
    foreach ($normalized as $single) {
        $res = handle_food_image_upload($single, $root);
        if (!$res['valid']) {
            foreach ($saved_paths as $sp) {
                $abs = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $sp);
                if (file_exists($abs)) {
                    @unlink($abs);
                }
            }
            return ['valid' => false, 'paths' => [], 'error' => $res['error']];
        }
        if ($res['uploaded'] && $res['path'] !== '') {
            $saved_paths[] = $res['path'];
        }
    }
    return ['valid' => true, 'paths' => $saved_paths, 'error' => ''];
}

function validate_payment_code($code) {
    $clean = trim((string)$code);
    if ($clean === '') {
        return ['valid' => false, 'value' => '', 'error' => 'Vui lòng nhập mã xác thực thanh toán 6 chữ số từ Admin.'];
    }
    if (!preg_match('/^\d{6}$/', $clean)) {
        return ['valid' => false, 'value' => $clean, 'error' => 'Mã xác thực thanh toán phải gồm đúng 6 chữ số.'];
    }
    return ['valid' => true, 'value' => $clean, 'error' => ''];
}

function handle_food_image_upload($file, $base_dir = null) {
    if (!isset($file) || !is_array($file) || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['uploaded' => false, 'valid' => true, 'path' => '', 'error' => ''];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['uploaded' => true, 'valid' => false, 'path' => '', 'error' => 'Tải ảnh lên thất bại (mã lỗi ' . (int)$file['error'] . ').'];
    }
    if ((int)$file['size'] <= 0 || (int)$file['size'] > 5 * 1024 * 1024) {
        return ['uploaded' => true, 'valid' => false, 'path' => '', 'error' => 'Dung lượng ảnh phải lớn hơn 0 và không vượt quá 5MB.'];
    }

    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        }
    }
    if ($mime === '' && function_exists('mime_content_type')) {
        $mime = mime_content_type($file['tmp_name']);
    }

    $allowed_mimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif'
    ];
    if (!isset($allowed_mimes[$mime])) {
        return ['uploaded' => true, 'valid' => false, 'path' => '', 'error' => 'Chỉ chấp nhận tệp ảnh định dạng JPG, PNG, WEBP hoặc GIF.'];
    }

    $root = $base_dir ?: dirname(__DIR__);
    $upload_rel_dir = 'anh html/images/uploads';
    $upload_abs_dir = $root . DIRECTORY_SEPARATOR . 'anh html' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($upload_abs_dir) && !mkdir($upload_abs_dir, 0777, true)) {
        return ['uploaded' => true, 'valid' => false, 'path' => '', 'error' => 'Không thể tạo thư mục lưu ảnh tải lên.'];
    }

    $ext = $allowed_mimes[$mime];
    $rand = bin2hex(random_bytes(4));
    $filename = 'food_' . date('Ymd_His') . '_' . $rand . '.' . $ext;
    $dest_abs = $upload_abs_dir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest_abs)) {
        return ['uploaded' => true, 'valid' => false, 'path' => '', 'error' => 'Không thể lưu tệp ảnh vào máy chủ.'];
    }

    return [
        'uploaded' => true,
        'valid' => true,
        'path' => $upload_rel_dir . '/' . $filename,
        'error' => ''
    ];
}
