<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pageTitle = 'Detail Produk — VOLTNODE';
$flashMessage = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$id = $_GET['id'] ?? '';
$product = $id ? getProductById($id) : null;

if (!$product) {
    header('Location: index.php');
    exit;
}

$inCartQty = $_SESSION['cart'][$product['id']] ?? 0;

require __DIR__ . '/includes/header.php';
?>

<div class="wrap detail-page">
  <div class="detail-grid">
    <div class="detail-card">
      <img
        class="detail-image"
        src="<?= htmlspecialchars(getProductImageUrl($product)) ?>"
        alt="<?= htmlspecialchars(normalizeProductName($product['name'])) ?>"
        onerror="this.onerror=null;this.src='assets/products/placeholder.svg';"
      >
    </div>

    <div class="detail-content">
      <div class="product-sku"><?= htmlspecialchars($product['id']) ?></div>
      <h1><?= htmlspecialchars(normalizeProductName($product['name'])) ?></h1>
      <?php if (!empty($product['description'])): ?>
        <p class="product-description"><?= htmlspecialchars($product['description']) ?></p>
      <?php endif; ?>
      <p class="product-spec"><strong>Spesifikasi:</strong> <?= htmlspecialchars($product['spec']) ?></p>

      <div class="detail-tags">
        <span class="detail-tag">Kategori: <?= htmlspecialchars($product['category']) ?></span>
        <span class="detail-tag">Rating: <?= number_format($product['rating'], 1) ?></span>
        <span class="detail-tag">Stok: <?= (int)$product['stock'] ?></span>
      </div>

      <div class="detail-actions">
        <form method="post" action="add_to_cart.php" style="margin:0;">
          <input type="hidden" name="id" value="<?= htmlspecialchars($product['id']) ?>">
          <input type="hidden" name="redirect" value="product.php?id=<?= urlencode($product['id']) ?>">
          <button type="submit" class="btn-add" <?= $product['stock'] <= 0 ? 'disabled' : '' ?>>
            <?= $product['stock'] <= 0 ? 'Stok Habis' : ($inCartQty > 0 ? 'Tambah Lagi' : 'Tambah ke Keranjang') ?>
          </button>
        </form>
        <a href="cart.php">Lihat Keranjang</a>
      </div>

      <div class="detail-price" style="margin-top: 24px; font-family: 'JetBrains Mono', monospace; font-size: 1.6rem; font-weight: 700;"><?= rupiah((int)$product['price']) ?></div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
