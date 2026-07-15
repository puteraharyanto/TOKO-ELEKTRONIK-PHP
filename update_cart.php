<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $action = $_POST['action'] ?? '';

    if ($action === 'increase') {
        updateCartQty($id, 1);
    } elseif ($action === 'decrease') {
        updateCartQty($id, -1);
    }
}

header('Location: cart.php');
exit;
