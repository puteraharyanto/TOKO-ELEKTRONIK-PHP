<?php
require_once __DIR__ . '/includes/functions.php';

$orderCode = $_POST['order'] ?? '';

if ($orderCode) {
    markOrderPaid($orderCode);
}

header('Location: payment_success.php?order=' . urlencode($orderCode));
exit;
