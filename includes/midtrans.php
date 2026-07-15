<?php
// ============================================================
// Integrasi Midtrans Core API — QRIS
// Dokumentasi resmi: https://docs.midtrans.com/reference/qris
// ============================================================

require_once __DIR__ . '/../config.php';

function midtransConfigured(): bool
{
    return defined('MIDTRANS_SERVER_KEY') && MIDTRANS_SERVER_KEY !== '';
}

function midtransRequest(string $method, string $url, ?array $body = null): ?array
{
    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':'),
        ],
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }

    $raw = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        error_log('Midtrans request gagal: ' . $error);
        return null;
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return null;
    }

    $data['_http_code'] = $httpCode;
    return $data;
}

/**
 * Membuat transaksi QRIS baru lewat Midtrans Core API.
 * Mengembalikan response API (berisi actions[] dengan URL gambar QR),
 * atau null kalau Midtrans belum dikonfigurasi / request gagal.
 */
function midtransChargeQris(string $orderCode, int $grossAmount): ?array
{
    if (!midtransConfigured()) {
        return null;
    }

    $response = midtransRequest('POST', MIDTRANS_BASE_URL . '/v2/charge', [
        'payment_type' => 'qris',
        'transaction_details' => [
            'order_id' => $orderCode,
            'gross_amount' => $grossAmount,
        ],
        'qris' => [
            'acquirer' => 'gopay',
        ],
    ]);

    if (!$response || ($response['_http_code'] ?? 500) >= 300) {
        error_log('Midtrans charge gagal untuk ' . $orderCode . ': ' . json_encode($response));
        return null;
    }

    return $response;
}

/** Ambil URL gambar QR dari response charge Midtrans. */
function midtransExtractQrUrl(array $chargeResponse): ?string
{
    foreach ($chargeResponse['actions'] ?? [] as $action) {
        if (($action['name'] ?? '') === 'generate-qr-code') {
            return $action['url'];
        }
    }
    return null;
}

/** Cek status transaksi terbaru langsung dari Midtrans (polling). */
function midtransGetStatus(string $orderCode): ?array
{
    if (!midtransConfigured()) {
        return null;
    }
    return midtransRequest('GET', MIDTRANS_BASE_URL . '/v2/' . urlencode($orderCode) . '/status');
}

/** Verifikasi keaslian notifikasi webhook dari Midtrans. */
function midtransVerifySignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
{
    $expected = hash('sha512', $orderId . $statusCode . $grossAmount . MIDTRANS_SERVER_KEY);
    return hash_equals($expected, $signatureKey);
}

/** Status Midtrans yang dianggap "sudah dibayar". */
function midtransIsPaidStatus(?string $transactionStatus): bool
{
    return in_array($transactionStatus, ['settlement', 'capture'], true);
}
