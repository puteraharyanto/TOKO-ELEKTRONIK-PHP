<?php
require_once __DIR__ . '/includes/functions.php';

$orderCode = $_GET['order'] ?? '';
$order = getOrderByCode($orderCode);

if (!$order) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Pesanan Berhasil — VOLTNODE';
require __DIR__ . '/includes/header.php';

$statusLabel = [
    'menunggu_pembayaran' => ['⏳ Menunggu pembayaran', 'var(--amber)'],
    'lunas' => ['✅ Lunas', 'var(--cyan)'],
    'diproses' => ['📦 Diproses (bayar tunai di tempat)', 'var(--amber)'],
][$order['status']] ?? ['-', 'var(--text)'];
?>

<div class="wrap cart-page">
  <div class="qris-box">
    <h1>Terima kasih!</h1>
    <p class="muted">
      Kode pesanan: <strong style="color:var(--amber)"><?= htmlspecialchars($order['order_code']) ?></strong><br>
      Status: <strong style="color:<?= $statusLabel[1] ?>"><?= $statusLabel[0] ?></strong>
    </p>

    <div class="order-summary-box" style="text-align:left; margin-top:20px;">
      <?php foreach ($order['items'] as $item): ?>
        <div class="order-summary-row">
          <span><?= htmlspecialchars(normalizeProductName($item['product_name'])) ?> <span class="muted">x<?= $item['qty'] ?></span></span>
          <span><?= rupiah((int)($item['price'] * $item['qty'])) ?></span>
        </div>
      <?php endforeach; ?>
      <div class="order-summary-row total">
        <span>Total (<?= $order['payment_method'] === 'qris' ? 'QRIS' : 'Tunai' ?>)</span>
        <span><?= rupiah((int)$order['total']) ?></span>
      </div>
    </div>

    <?php if ($order['payment_method'] === 'tunai'): ?>
      <p class="qr-note" style="margin-top:16px;">Siapkan uang pas sejumlah <?= rupiah((int)$order['total']) ?> saat pesanan diambil / diantar.</p>
    <?php endif; ?>

    <div class="receipt-actions" style="margin-top:20px; display:flex; flex-wrap:wrap; gap:12px;">
      <a href="receipt.php?order=<?= urlencode($order['order_code']) ?>&format=pdf" class="btn-checkout">Unduh PDF</a>
      <a href="receipt.php?order=<?= urlencode($order['order_code']) ?>&format=word" class="filter-chip active">Unduh Word</a>
      <a href="receipt.php?order=<?= urlencode($order['order_code']) ?>&format=excel" class="filter-chip active">Unduh Excel</a>
      <a href="index.php" class="filter-chip" style="background: var(--surface);">Kembali ke Katalog</a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
