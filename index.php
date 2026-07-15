<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pageTitle = 'VOLTNODE — Toko Elektronik';

// Ambil flash message (misalnya setelah tambah ke keranjang)
$flashMessage = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$search = trim($_GET['q'] ?? '');
$category = $_GET['category'] ?? 'Semua';

$categories = array_merge(['Semua'], getCategories());
$products = getAllProducts($category, $search);

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="wrap hero-inner">
    <div class="hero-eyebrow"><span class="dot"></span> KATALOG · DATA LANGSUNG DARI DATABASE</div>
    <h1>Elektronik pilihan,<br><span class="accent">harga transparan.</span></h1>
  </div>
</section>

<div class="wrap filters">
  <?php foreach ($categories as $cat): ?>
    <a
      class="filter-chip <?= $cat === $category ? 'active' : '' ?>"
      href="index.php?category=<?= urlencode($cat) ?><?= $search ? '&q=' . urlencode($search) : '' ?>"
    ><?= htmlspecialchars($cat) ?></a>
  <?php endforeach; ?>
</div>

<?php if (empty($products)): ?>
  <div class="empty-state">Tidak ada produk yang cocok dengan pencarianmu.</div>
<?php else: ?>
  <div class="product-grid">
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
            ⭐ <?= number_format($p['rating'], 1) ?>
            &middot;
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
            <input type="hidden" name="redirect" value="index.php?category=<?= urlencode($category) ?><?= $search ? '&q=' . urlencode($search) : '' ?>">
            <button
              type="submit"
              class="btn-add <?= $inCartQty > 0 ? 'in-cart' : '' ?>"
              <?= ($outOfStock || $inCartQty >= $p['stock']) ? 'disabled' : '' ?>
            >
              <?php if ($outOfStock): ?>
                Tidak tersedia
              <?php elseif ($inCartQty > 0): ?>
                ✓ Di keranjang (<?= $inCartQty ?>)
              <?php else: ?>
                + Tambah
              <?php endif; ?>
            </button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
