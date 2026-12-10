<?php
require_once __DIR__ . '/db.php';

function get_all_stores($only_active = false) {
    global $conn;
    connect_db();
    $sql = $only_active
        ? "SELECT * FROM tb_stores WHERE status = 'active' ORDER BY store_id ASC"
        : 'SELECT * FROM tb_stores ORDER BY store_id ASC';
    $res = mysqli_query($conn, $sql);
    $stores = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $stores[] = $row;
        }
    }
    return $stores;
}

function get_store($store_id) {
    global $conn;
    connect_db();
    $stmt = mysqli_prepare($conn, 'SELECT * FROM tb_stores WHERE store_id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    $id = (int)$store_id;
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $store = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $store;
}

function add_store($store_name, $address, $open_hours, $phone, $email, $status = 'active') {
    global $conn;
    connect_db();
    $stmt = mysqli_prepare($conn, 'INSERT INTO tb_stores (store_name, address, open_hours, phone, email, status) VALUES (?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'ssssss', $store_name, $address, $open_hours, $phone, $email, $status);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function edit_store($store_id, $store_name, $address, $open_hours, $phone, $email, $status = 'active') {
    global $conn;
    connect_db();
    $stmt = mysqli_prepare($conn, 'UPDATE tb_stores SET store_name = ?, address = ?, open_hours = ?, phone = ?, email = ?, status = ? WHERE store_id = ?');
    if (!$stmt) {
        return false;
    }
    $id = (int)$store_id;
    mysqli_stmt_bind_param($stmt, 'ssssssi', $store_name, $address, $open_hours, $phone, $email, $status, $id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function delete_store($store_id) {
    global $conn;
    connect_db();
    $stmt = mysqli_prepare($conn, "UPDATE tb_stores SET status = 'inactive' WHERE store_id = ?");
    if (!$stmt) {
        return false;
    }
    $id = (int)$store_id;
    mysqli_stmt_bind_param($stmt, 'i', $id);
    $ok = mysqli_stmt_execute($stmt);
    $affected = $ok ? mysqli_stmt_affected_rows($stmt) : 0;
    mysqli_stmt_close($stmt);
    return $ok && $affected > 0;
}

function restore_store($store_id) {
    global $conn;
    connect_db();
    $stmt = mysqli_prepare($conn, "UPDATE tb_stores SET status = 'active' WHERE store_id = ?");
    if (!$stmt) {
        return false;
    }
    $id = (int)$store_id;
    mysqli_stmt_bind_param($stmt, 'i', $id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function store_find_duplicate($store_name, $address, $phone, $email, $exclude_store_id = 0) {
    global $conn;
    connect_db();
    $ex = (int)$exclude_store_id;
    $lower = function($s) {
        $s = trim((string)$s);
        return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
    };
    $n_name = $lower($store_name);
    $n_addr = $lower($address);
    $n_phone = trim((string)$phone);
    $n_mail = $lower($email);

    $stmt = mysqli_prepare($conn, 'SELECT store_id, store_name, address, phone, email FROM tb_stores WHERE store_id != ?');
    if (!$stmt) {
        return '';
    }
    mysqli_stmt_bind_param($stmt, 'i', $ex);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $err = '';
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        if ($n_name !== '' && $lower($row['store_name']) === $n_name) {
            $err = 'Tên cửa hàng "' . $store_name . '" đã tồn tại trong hệ thống.';
            break;
        }
        if ($n_addr !== '' && $lower($row['address']) === $n_addr) {
            $err = 'Địa chỉ "' . $address . '" đã trùng với cửa hàng "' . $row['store_name'] . '".';
            break;
        }
        if ($n_phone !== '' && trim((string)$row['phone']) === $n_phone) {
            $err = 'Số điện thoại / Hotline "' . $n_phone . '" đã thuộc về cửa hàng "' . $row['store_name'] . '".';
            break;
        }
        if ($n_mail !== '' && $lower($row['email'] ?? '') === $n_mail) {
            $err = 'Gmail "' . $email . '" đã được đăng ký cho cửa hàng "' . $row['store_name'] . '".';
            break;
        }
    }
    mysqli_stmt_close($stmt);
    return $err;
}
