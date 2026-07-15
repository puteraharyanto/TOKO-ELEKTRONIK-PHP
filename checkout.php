<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pageTitle = 'Pembayaran — VOLTNODE';

$items = getCartItems();
if (empty($items)) {
    header('Location: cart.php');
    exit;
}
$subtotal = getCartSubtotal();

require __DIR__ . '/includes/header.php';
?>

<div class="wrap cart-page">
  <h1>Pilih Metode Pembayaran</h1>

  <div class="order-summary-box">
    <?php foreach ($items as $item): ?>
      <div class="order-summary-row">
        <span><?= $item['icon'] ?> <?= htmlspecialchars(normalizeProductName($item['name'])) ?> <span class="muted">x<?= $item['qty'] ?></span></span>
        <span><?= rupiah((int)$item['line_total']) ?></span>
      </div>
    <?php endforeach; ?>
    <div class="order-summary-row total">
      <span>Total</span>
      <span><?= rupiah($subtotal) ?></span>
    </div>
  </div>

  <form method="post" action="process_checkout.php" class="payment-form">
    <label class="payment-option payment-option-highlighted">
      <input type="radio" name="payment_method" value="qris" checked>
      <div class="payment-option-body">
        <div class="payment-option-title">📱 QRIS</div>
        <div class="payment-option-desc">Scan kode QR dengan aplikasi e-wallet atau m-banking apa pun.</div>
      </div>
      <span class="payment-option-badge">Rekomendasi</span>
    </label>

    <label class="payment-option">
      <input type="radio" name="payment_method" value="tunai">
      <div class="payment-option-body">
        <div class="payment-option-title">💵 Tunai</div>
        <div class="payment-option-desc">Bayar langsung di tempat saat pesanan diambil / diantar (COD).</div>
      </div>
    </label>

    <div class="qris-preview" id="qrisPreview">
      <div class="qris-preview-card">
        <img src="assets/qris.jpeg" alt="QRIS Pembayaran VOLTNODE">
      </div>
    </div>

    <button type="submit" class="btn-checkout">Buat Pesanan →</button>
  </form>
  <script>
    (function() {
      const qrisRadio = document.querySelector('input[name="payment_method"][value="qris"]');
      const tunaiRadio = document.querySelector('input[name="payment_method"][value="tunai"]');
      const qrisPreview = document.getElementById('qrisPreview');

      function updatePreview() {
        qrisPreview.style.display = qrisRadio.checked ? 'block' : 'none';
      }

      [qrisRadio, tunaiRadio].forEach(function(input) {
        input.addEventListener('change', updatePreview);
      });

      updatePreview();
    })();
  </script>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
