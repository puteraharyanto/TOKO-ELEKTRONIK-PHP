<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/midtrans.php';

$orderCode = $_GET['order'] ?? '';
$order = getOrderByCode($orderCode);

if ($order && $order['payment_method'] === 'qris' && $order['status'] !== 'lunas' && midtransConfigured()) {
    $status = midtransGetStatus($orderCode);
    if ($status && midtransIsPaidStatus($status['transaction_status'] ?? null)) {
        markOrderPaid($orderCode);
    }
}

header('Location: qris_payment.php?order=' . urlencode($orderCode));
exit;
