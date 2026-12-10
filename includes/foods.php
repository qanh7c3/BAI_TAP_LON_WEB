<?php
require_once __DIR__ . '/db.php';

function get_all_foods($only_active = false) {
    global $conn;
    connect_db();
    $sql = $only_active
        ? "SELECT * FROM tb_foods WHERE status = 'active' ORDER BY is_available DESC, food_id DESC"
        : 'SELECT * FROM tb_foods ORDER BY food_id DESC';
    $query = mysqli_query($conn, $sql);
    $result = [];
    if ($query) {
        while ($row = mysqli_fetch_assoc($query)) {
            $result[] = $row;
        }
    }
    return $result;
}

function get_filtered_foods($category = 'all', $search = '', $only_active = true) {
    global $conn;
    connect_db();
    $conditions = [];
    $types = '';
    $params = [];

    if ($only_active) {
        $conditions[] = "status = 'active'";
    }
    if ($category !== '' && $category !== 'all') {
        $conditions[] = 'food_category = ?';
        $types .= 's';
        $params[] = $category;
    }
    if ($search !== '') {
        $like = '%' . $search . '%';
        $conditions[] = '(food_name LIKE ? OR food_tag LIKE ? OR food_desc LIKE ?)';
        $types .= 'sss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $sql = 'SELECT * FROM tb_foods';
    if (!empty($conditions)) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= $only_active ? ' ORDER BY is_available DESC, food_id DESC' : ' ORDER BY food_id DESC';

    if ($types === '') {
        return get_all_foods($only_active);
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

function get_food($food_id) {
    global $conn;
    connect_db();
    $id = (int)$food_id;
    $stmt = mysqli_prepare($conn, 'SELECT * FROM tb_foods WHERE food_id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row;
}

function parse_food_options($options_str) {
    $options = [];
    $options_str = trim((string)$options_str);
    if ($options_str === '') {
        return $options;
    }
    foreach (explode('|', $options_str) as $part) {
        $part = trim($part);
        if ($part === '') {
            continue;
        }
        $kv = explode(':', $part, 2);
        if (count($kv) === 2) {
            $name = trim($kv[0]);
            $price = (int)$kv[1];
            if ($name !== '' && $price > 0) {
                $options[] = ['name' => $name, 'price' => $price];
            }
        }
    }
    return $options;
}

function resolve_food_option_price($food, $submitted_option) {
    $options = parse_food_options($food['food_options'] ?? '');
    $base_price = (int)($food['food_price'] ?? 0);
    $submitted_option = trim((string)$submitted_option);

    if (empty($options)) {
        return ['option_name' => 'Tiêu chuẩn', 'price' => $base_price];
    }

    $opt_name_candidate = $submitted_option;
    $spice_suffixes = [' - Không cay', ' - Ít cay', ' - Cay vừa', ' - Nhiều cay'];
    foreach ($spice_suffixes as $sfx) {
        if (substr($opt_name_candidate, -strlen($sfx)) === $sfx) {
            $opt_name_candidate = trim(substr($opt_name_candidate, 0, -strlen($sfx)));
            break;
        }
    }
    if (strpos($opt_name_candidate, ':') !== false) {
        $parts = explode(':', $opt_name_candidate, 2);
        $opt_name_candidate = trim($parts[0]);
    }
    foreach ($options as $opt) {
        if ($opt['name'] === $opt_name_candidate) {
            return ['option_name' => $opt['name'], 'price' => $opt['price']];
        }
    }
    return ['option_name' => $options[0]['name'], 'price' => $options[0]['price']];
}

function get_food_gallery($food) {
    $gallery = [];
    if (!empty($food['food_gallery'])) {
        $decoded = json_decode((string)$food['food_gallery'], true);
        if (is_array($decoded)) {
            foreach ($decoded as $img) {
                $img = trim((string)$img);
                if ($img !== '' && !in_array($img, $gallery, true)) {
                    $gallery[] = $img;
                }
            }
        }
    }
    $primary = trim((string)($food['food_image'] ?? ''));
    if ($primary !== '') {
        $idx = array_search($primary, $gallery, true);
        if ($idx !== false) {
            unset($gallery[$idx]);
        }
        array_unshift($gallery, $primary);
    }
    return array_values($gallery);
}

function food_exists_by_name($food_name, $exclude_food_id = 0) {
    global $conn;
    connect_db();
    $clean = trim((string)$food_name);
    $norm = function_exists('mb_strtolower') ? mb_strtolower($clean, 'UTF-8') : strtolower($clean);
    $ex = (int)$exclude_food_id;
    $stmt = mysqli_prepare($conn, "SELECT food_id, food_name FROM tb_foods WHERE food_id != ? AND status != 'inactive'");
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'i', $ex);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $dup = false;
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $existing = trim((string)$row['food_name']);
        $existing_norm = function_exists('mb_strtolower') ? mb_strtolower($existing, 'UTF-8') : strtolower($existing);
        if ($existing_norm === $norm) {
            $dup = true;
            break;
        }
    }
    mysqli_stmt_close($stmt);
    return $dup;
}

function add_food($food_name, $food_category, $food_tag, $food_desc, $food_address, $food_price, $food_image, $food_options, $food_gallery = '', $is_available = 1, $status = 'active') {
    global $conn;
    connect_db();
    $price = (int)$food_price;
    $avail = ((int)$is_available === 1) ? 1 : 0;
    $st = ($status === 'inactive') ? 'inactive' : 'active';
    if ($food_gallery === '' && $food_image !== '') {
        $food_gallery = json_encode([$food_image], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    $stmt = mysqli_prepare($conn, 'INSERT INTO tb_foods (food_name, food_category, food_tag, food_desc, food_address, food_price, food_image, food_gallery, food_options, is_available, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'sssssisssis', $food_name, $food_category, $food_tag, $food_desc, $food_address, $price, $food_image, $food_gallery, $food_options, $avail, $st);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function edit_food($food_id, $food_name, $food_category, $food_tag, $food_desc, $food_address, $food_price, $food_image, $food_options, $food_gallery = '', $is_available = 1, $status = 'active') {
    global $conn;
    connect_db();
    $id = (int)$food_id;
    $price = (int)$food_price;
    $avail = ((int)$is_available === 1) ? 1 : 0;
    $st = ($status === 'inactive') ? 'inactive' : 'active';
    if ($food_gallery === '' && $food_image !== '') {
        $food_gallery = json_encode([$food_image], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    $stmt = mysqli_prepare($conn, 'UPDATE tb_foods SET food_name = ?, food_category = ?, food_tag = ?, food_desc = ?, food_address = ?, food_price = ?, food_image = ?, food_gallery = ?, food_options = ?, is_available = ?, status = ? WHERE food_id = ?');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'sssssisssisi', $food_name, $food_category, $food_tag, $food_desc, $food_address, $price, $food_image, $food_gallery, $food_options, $avail, $st, $id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function toggle_food_availability($food_id, $is_available) {
    global $conn;
    connect_db();
    $id = (int)$food_id;
    $avail = ((int)$is_available === 1) ? 1 : 0;
    $stmt = mysqli_prepare($conn, "UPDATE tb_foods SET is_available = ? WHERE food_id = ? AND status = 'active'");
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'ii', $avail, $id);
    $ok = mysqli_stmt_execute($stmt);
    $affected = $ok ? mysqli_stmt_affected_rows($stmt) : 0;
    mysqli_stmt_close($stmt);
    return $ok && $affected >= 0;
}

function restore_food($food_id) {
    global $conn;
    connect_db();
    $id = (int)$food_id;
    $stmt = mysqli_prepare($conn, "UPDATE tb_foods SET status = 'active', is_available = 1 WHERE food_id = ?");
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'i', $id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function delete_food($food_id) {
    global $conn;
    connect_db();
    $id = (int)$food_id;
    $stmt = mysqli_prepare($conn, "UPDATE tb_foods SET status = 'inactive', is_available = 0 WHERE food_id = ?");
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'i', $id);
    $ok = mysqli_stmt_execute($stmt);
    $affected = $ok ? mysqli_stmt_affected_rows($stmt) : 0;
    mysqli_stmt_close($stmt);
    return $ok && $affected > 0;
}
