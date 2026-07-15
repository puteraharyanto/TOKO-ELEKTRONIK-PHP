<?php
// ============================================================
// Konfigurasi koneksi database
// Sesuaikan DB_USER dan DB_PASS dengan MySQL di komputer/hosting-mu.
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'toko_elektronik');
define('DB_USER', 'root');
define('DB_PASS', '');

define('SSO_GOOGLE_CLIENT_ID', '');
define('SSO_GOOGLE_CLIENT_SECRET', '');
define('SSO_GOOGLE_REDIRECT_URI', 'http://localhost/toko-elektronik-php/oauth_callback.php?provider=google&action=callback');

// ============================================================
// Konfigurasi Midtrans (payment gateway untuk QRIS sungguhan)
// Daftar & ambil Server Key sandbox gratis di https://dashboard.midtrans.com
// Kosongkan MIDTRANS_SERVER_KEY untuk tetap pakai mode demo (tanpa API).
// ============================================================
define('MIDTRANS_SERVER_KEY', '');   // contoh: 'SB-Mid-server-xxxxxxxxxxxxxxxx'
define('MIDTRANS_IS_PRODUCTION', false);
define('MIDTRANS_BASE_URL', MIDTRANS_IS_PRODUCTION
    ? 'https://api.midtrans.com'
    : 'https://api.sandbox.midtrans.com');

function getConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage()));
        }
    }

    return $pdo;
}
