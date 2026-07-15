<?php
// ============================================================
// Webhook Midtrans — daftarkan URL file ini di dashboard Midtrans:
// Settings → Configuration → Payment Notification URL
//   https://domainmu.com/toko-elektronik-php/notification.php
//
// Untuk uji coba di localhost, pakai tunnel publik seperti ngrok:
//   ngrok http 80
// lalu daftarkan URL ngrok-nya + /notification.php
// ============================================================

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/midtrans.php';

header('Content-Type: application/json');

$raw = file_get_contents('php://input');
$notif = json_decode($raw, true);

if (!is_array($notif)) {
    http_response_code(400);
    echo json_encode(['message' => 'Payload tidak valid']);
    exit;
}

$orderId = $notif['order_id'] ?? '';
$statusCode = $notif['status_code'] ?? '';
$grossAmount = $notif['gross_amount'] ?? '';
$signatureKey = $notif['signature_key'] ?? '';
$transactionStatus = $notif['transaction_status'] ?? '';

if (!midtransVerifySignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
    http_response_code(403);
    echo json_encode(['message' => 'Signature tidak valid']);
    exit;
}

if (midtransIsPaidStatus($transactionStatus)) {
    markOrderPaid($orderId);
}

http_response_code(200);
echo json_encode(['message' => 'OK']);
