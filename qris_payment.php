<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/midtrans.php';

$orderCode = $_GET['order'] ?? '';
$order = getOrderByCode($orderCode);

if (!$order || $order['payment_method'] !== 'qris') {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Bayar QRIS — VOLTNODE';

// Pakai QR sungguhan dari Midtrans kalau API dikonfigurasi & tersedia.
// Kalau tidak, jatuh ke QR simulasi (mode demo) seperti sebelumnya.
$usingRealApi = midtransConfigured() && !empty($order['qr_url']);

$localQris = 'assets/qris.jpeg';
if ($usingRealApi) {
    $qrImageUrl = $order['qr_url'];
} elseif (file_exists(__DIR__ . '/' . $localQris)) {
    $qrImageUrl = $localQris;
} else {
    $qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=260x260&data=' . urlencode('VOLTNODE|' . $order['order_code'] . '|' . $order['total']);
}

require __DIR__ . '/includes/header.php';
?>

<div class="wrap cart-page">
  <div class="qris-box">
    <h1>Scan &amp; Bayar</h1>
    <p class="muted">Kode pesanan: <strong style="color:var(--amber)"><?= htmlspecialchars($order['order_code']) ?></strong></p>

    <?php if ($order['status'] === 'lunas'): ?>
      <div class="empty-state">
        ✅ <strong style="color:var(--text)">Pembayaran diterima.</strong><br><br>
        <a href="payment_success.php?order=<?= urlencode($order['order_code']) ?>" class="filter-chip active" style="display:inline-block;">Lihat Detail Pesanan</a>
      </div>
    <?php else: ?>
      <?php if ($usingRealApi): ?>
        <meta http-equiv="refresh" content="6;url=check_status.php?order=<?= urlencode($order['order_code']) ?>">
      <?php endif; ?>

      <div class="qr-frame">
        <img src="<?= htmlspecialchars($qrImageUrl) ?>" alt="Kode QRIS pembayaran" width="260" height="260">
      </div>
      <div class="qr-total"><?= rupiah((int)$order['total']) ?></div>
      <p class="qr-note">Buka aplikasi e-wallet atau m-banking, pilih <strong>Scan QRIS</strong>, lalu arahkan kamera ke kode di atas.</p>

      <?php if ($usingRealApi): ?>
        <a href="check_status.php?order=<?= urlencode($order['order_code']) ?>" class="btn-checkout" style="display:block; text-align:center;">Cek Status Pembayaran</a>
        <p class="qr-note">Status akan diperbarui otomatis. Halaman ini menyegarkan diri tiap beberapa detik.</p>
      <?php else: ?>
        <form method="post" action="confirm_payment.php">
          <input type="hidden" name="order" value="<?= htmlspecialchars($order['order_code']) ?>">
          <button type="submit" class="btn-checkout">Saya Sudah Bayar</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
