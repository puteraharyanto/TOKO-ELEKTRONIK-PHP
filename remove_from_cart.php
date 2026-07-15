<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    removeFromCart($id);
    $_SESSION['flash'] = 'Produk dihapus dari keranjang.';
}

header('Location: cart.php');
exit;
