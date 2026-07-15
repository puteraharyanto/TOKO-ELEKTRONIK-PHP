<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
require_once __DIR__ . '/includes/midtrans.php';

$method = $_POST['payment_method'] ?? '';
if (!in_array($method, ['qris', 'tunai'], true)) {
    header('Location: checkout.php');
    exit;
}

$orderCode = createOrder($method);

if (!$orderCode) {
    $_SESSION['flash'] = 'Checkout gagal, silakan coba lagi.';
    header('Location: cart.php');
    exit;
}

if ($method === 'qris') {
    // Kalau Midtrans sudah dikonfigurasi (MIDTRANS_SERVER_KEY diisi di config.php),
    // minta kode QR sungguhan dari API. Kalau belum, qris_payment.php otomatis
    // jatuh ke mode demo (QR simulasi).
    if (midtransConfigured()) {
        $order = getOrderByCode($orderCode);
        $charge = midtransChargeQris($orderCode, (int)$order['total']);

        if ($charge) {
            $qrUrl = midtransExtractQrUrl($charge);
            updateOrderQr($orderCode, $qrUrl, $charge['transaction_id'] ?? null);
        }
    }

    header('Location: qris_payment.php?order=' . urlencode($orderCode));
} else {
    header('Location: payment_success.php?order=' . urlencode($orderCode));
}
exit;
