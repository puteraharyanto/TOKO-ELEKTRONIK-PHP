<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pageTitle = 'Keranjang — VOLTNODE';
$flashMessage = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$items = getCartItems();
$subtotal = getCartSubtotal();

require __DIR__ . '/includes/header.php';
?>

<div class="wrap cart-page">
  <h1>Keranjang Belanja</h1>

  <?php if (empty($items)): ?>
    <div class="empty-state">
      🛒 Keranjangmu masih kosong.<br><br>
      <a href="index.php" class="filter-chip active" style="display:inline-block;">Lihat Katalog</a>
    </div>
  <?php else: ?>

    <div class="cart-list">
      <?php foreach ($items as $item): ?>
        <div class="cart-item">
          <div class="cart-item-icon"><?= $item['icon'] ?></div>
          <div class="cart-item-info">
            <div class="cart-item-name"><?= htmlspecialchars(normalizeProductName($item['name'])) ?></div>
            <div class="cart-item-price"><?= rupiah((int)$item['price']) ?></div>
            <div class="muted" style="margin-top:4px;">Stok tersedia: <?= (int)$item['stock'] ?></div>

            <div class="qty-control">
              <form method="post" action="update_cart.php">
                <input type="hidden" name="id" value="<?= htmlspecialchars($item['id']) ?>">
                <input type="hidden" name="action" value="decrease">
                <button type="submit">−</button>
              </form>
              <span><?= $item['qty'] ?></span>
              <form method="post" action="update_cart.php">
                <input type="hidden" name="id" value="<?= htmlspecialchars($item['id']) ?>">
                <input type="hidden" name="action" value="increase">
                <button type="submit" <?= $item['qty'] >= $item['stock'] ? 'disabled' : '' ?>>+</button>
              </form>

              <form method="post" action="remove_from_cart.php">
                <input type="hidden" name="id" value="<?= htmlspecialchars($item['id']) ?>">
                <button type="submit" class="remove-link">🗑 Hapus</button>
              </form>
            </div>
          </div>
          <div class="cart-item-total"><?= rupiah((int)$item['line_total']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="cart-summary">
      <div class="row total">
        <span>Subtotal</span>
        <span><?= rupiah($subtotal) ?></span>
      </div>
      <a href="checkout.php" class="btn-checkout" style="display:block; text-align:center;">Lanjut ke Pembayaran →</a>
    </div>

  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
