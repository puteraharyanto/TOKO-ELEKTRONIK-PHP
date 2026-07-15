<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $product = getProductById($id);

    if ($product) {
        addToCart($id, 1);
        $_SESSION['flash'] = $product['name'] . ' ditambahkan ke keranjang.';
    }
}

$redirect = $_POST['redirect'] ?? 'index.php';
header('Location: ' . $redirect);
exit;
