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
    $stmt = mysqli_prepare($conn, 'DELETE FROM tb_stores WHERE store_id = ?');
    if (!$stmt) {
        return false;
    }
    $id = (int)$store_id;
    mysqli_stmt_bind_param($stmt, 'i', $id);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}
