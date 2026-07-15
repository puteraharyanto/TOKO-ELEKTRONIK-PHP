<?php
require_once __DIR__ . '/includes/functions.php';
requireAdmin();

$pageTitle = 'Kasir — VOLTNODE';
$flashMessage = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$search = trim($_GET['q'] ?? '');
$category = $_GET['category'] ?? 'Semua';
$categories = array_merge(['Semua'], getCategories());
$products = getAllProducts($category, $search);
$items = getCartItems();
$subtotal = getCartSubtotal();

require __DIR__ . '/includes/header.php';
?>

<div class="wrap pos-panel">
  <div class="pos-header">
    <h1>Kasir Toko Elektronik</h1>
    <div class="pos-actions">
      <a href="add_product.php" class="add-product-btn">Tambah Barang</a>
      <a href="cart.php" class="cart-btn">Lihat Keranjang</a>
    </div>
  </div>

  <div class="pos-search">
    <form action="pos.php" method="get" style="flex:1; display:flex; gap:10px;">
      <input type="text" name="q" placeholder="Cari produk untuk transaksi..." value="<?= htmlspecialchars($search) ?>">
      <button type="submit">Cari</button>
    </form>
  </div>

  <div class="pos-filters">
    <?php foreach ($categories as $cat): ?>
      <a class="filter-chip <?= $cat === $category ? 'active' : '' ?>" href="pos.php?category=<?= urlencode($cat) ?><?= $search ? '&q=' . urlencode($search) : '' ?>"><?= htmlspecialchars($cat) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="pos-inner">
    <div>
      <div class="product-grid">
        <?php if (empty($products)): ?>
          <div class="empty-state">Tidak ada produk yang cocok.</div>
        <?php else: ?>
          <?php foreach ($products as $p): ?>
            <?php
              $outOfStock = $p['stock'] <= 0;
              $inCartQty = $_SESSION['cart'][$p['id']] ?? 0;
            ?>
            <div class="product-card <?= $outOfStock ? 'out-of-stock' : '' ?>">
              <div class="product-visual">
                <a class="product-link" href="product.php?id=<?= urlencode($p['id']) ?>">
                  <img
                    class="product-image"
                    src="<?= htmlspecialchars(getProductImageUrl($p)) ?>"
                    alt="<?= htmlspecialchars(normalizeProductName($p['name'])) ?>"
                    onerror="this.onerror=null;this.src='assets/products/placeholder.svg';"
                  >
                </a>
              </div>
              <div class="product-body">
                <div class="product-sku"><?= htmlspecialchars($p['id']) ?></div>
                <a class="product-link product-name" href="product.php?id=<?= urlencode($p['id']) ?>"><?= htmlspecialchars(normalizeProductName($p['name'])) ?></a>
                <?php if (!empty($p['description'])): ?>
                  <div class="product-description"><?= htmlspecialchars($p['description']) ?></div>
                <?php endif; ?>
                <div class="product-spec"><?= htmlspecialchars($p['spec']) ?></div>
                <div class="product-meta">
                  ⭐ <?= number_format($p['rating'], 1) ?> ·
                  <?php if ($outOfStock): ?>
                    <span class="stock-out">Stok habis</span>
                  <?php else: ?>
                    <span class="stock-ok">Stok <?= (int)$p['stock'] ?></span>
                  <?php endif; ?>
                </div>
                <div class="barcode"></div>
                <div class="product-price"><?= rupiah((int)$p['price']) ?></div>
                <form method="post" action="add_to_cart.php">
                  <input type="hidden" name="id" value="<?= htmlspecialchars($p['id']) ?>">
                  <input type="hidden" name="redirect" value="pos.php?category=<?= urlencode($category) ?><?= $search ? '&q=' . urlencode($search) : '' ?>">
                  <button type="submit" class="btn-add <?= $inCartQty > 0 ? 'in-cart' : '' ?>" <?= ($outOfStock || $inCartQty >= $p['stock']) ? 'disabled' : '' ?>>
                    <?php if ($outOfStock): ?>Tidak tersedia<?php elseif ($inCartQty > 0): ?>✓ Di keranjang (<?= $inCartQty ?>)<?php else: ?>+ Tambah<?php endif; ?>
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <aside class="pos-cart">
      <h2>Ringkasan Transaksi</h2>

      <?php if (empty($items)): ?>
        <div class="empty-state">Keranjang kosong. Tambahkan produk untuk memulai transaksi.</div>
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
          <div class="button-group">
            <a href="checkout.php">Lanjut ke Pembayaran</a>
            <a href="cart.php">Kelola Keranjang</a>
          </div>
        </div>
      <?php endif; ?>
    </aside>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
