<?php
require_once 'includes/auth.php';
require_once 'includes/foods.php';

redirect_if_not_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id > 0) {
        delete_food($id);
    }
    disconnect_db();
}

header('Location: food-list.php?deleted=1');
exit;
