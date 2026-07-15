<?php
require_once __DIR__ . '/includes/functions.php';
requireAdmin();

$pageTitle = 'Tambah Barang — VOLTNODE';
$flashMessage = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$errors = [];
$stockMessage = '';
$values = [
    'name' => '',
    'category' => '',
    'price' => '',
    'stock' => '',
    'rating' => '',
    'spec' => '',
    'description' => '',
    'icon' => '📦',
    'image' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_product_id'])) {
        $productId = trim($_POST['delete_product_id'] ?? '');
        if ($productId !== '' && deleteProduct($productId)) {
            $stockMessage = 'Produk berhasil dihapus.';
        } else {
            $errors[] = 'Gagal menghapus produk.';
        }
    } elseif (isset($_POST['stock_action']) && isset($_POST['stock_product_id'])) {
        $productId = trim($_POST['stock_product_id'] ?? '');
        $delta = (int)($_POST['stock_delta'] ?? 0);
        if ($productId !== '' && $delta !== 0) {
            if (updateProductStock($productId, $delta)) {
                $stockMessage = 'Stok berhasil diperbarui.';
            } else {
                $errors[] = 'Gagal memperbarui stok produk.';
            }
        }
    } else {
    $values = array_merge($values, [
        'name' => trim($_POST['name'] ?? ''),
        'category' => trim($_POST['category'] ?? ''),
        'price' => trim($_POST['price'] ?? ''),
        'stock' => trim($_POST['stock'] ?? ''),
        'rating' => trim($_POST['rating'] ?? ''),
        'spec' => trim($_POST['spec'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'icon' => trim($_POST['icon'] ?? '📦'),
        'image' => trim($_POST['image'] ?? ''),
    ]);

    if ($values['name'] === '') {
        $errors[] = 'Nama produk wajib diisi.';
    }
    if ($values['category'] === '') {
        $errors[] = 'Kategori produk wajib diisi.';
    }
    if (!ctype_digit($values['price']) || (int)$values['price'] <= 0) {
        $errors[] = 'Harga harus berupa angka positif.';
    }
    if (!ctype_digit($values['stock']) || (int)$values['stock'] < 0) {
        $errors[] = 'Stok harus berupa angka nol atau lebih.';
    }
    if (!is_numeric($values['rating']) || (float)$values['rating'] < 0 || (float)$values['rating'] > 5) {
        $errors[] = 'Rating harus antara 0 dan 5.';
    }
    if ($values['spec'] === '') {
        $errors[] = 'Spesifikasi produk wajib diisi.';
    }
    if ($values['image'] !== '' && strlen($values['image']) > 255) {
        $errors[] = 'URL gambar maksimal 255 karakter.';
    }

    if (empty($errors)) {
        $newProduct = [
            'id' => generateNewProductId(),
            'name' => $values['name'],
            'category' => $values['category'],
            'price' => (int)$values['price'],
            'stock' => (int)$values['stock'],
            'rating' => round((float)$values['rating'], 1),
            'spec' => $values['spec'],
            'description' => $values['description'],
            'icon' => $values['icon'] !== '' ? $values['icon'] : '📦',
            'image' => $values['image'] !== '' ? $values['image'] : 'assets/products/placeholder.svg',
        ];

        if (insertProduct($newProduct)) {
            $_SESSION['flash'] = 'Produk baru berhasil ditambahkan.';
            header('Location: index.php');
            exit;
        }

        $errors[] = 'Gagal menyimpan produk. Silakan coba lagi.';
    }
    }
}

$products = getAllProducts();

require __DIR__ . '/includes/header.php';
?>

<div class="wrap product-form-page">
  <h1>Tambah Barang</h1>

  <div class="product-form">
    <?php if (!empty($errors)): ?>
      <div class="form-errors">
        <?php foreach ($errors as $error): ?>
          <div>• <?= htmlspecialchars($error) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($stockMessage !== ''): ?>
      <div class="form-success" style="margin-bottom: 16px;"><?= htmlspecialchars($stockMessage) ?></div>
    <?php endif; ?>

    <form method="post" action="add_product.php">
      <div class="product-form-grid">
        <div>
          <label for="name">Nama Produk</label>
          <input id="name" name="name" type="text" value="<?= htmlspecialchars($values['name']) ?>" required>
        </div>

        <div>
          <label for="category">Kategori</label>
          <input id="category" name="category" type="text" value="<?= htmlspecialchars($values['category']) ?>" required>
        </div>

        <div>
          <label for="price">Harga (Rp)</label>
          <input id="price" name="price" type="number" min="1" step="1" value="<?= htmlspecialchars($values['price']) ?>" required>
        </div>

        <div>
          <label for="stock">Stok</label>
          <input id="stock" name="stock" type="number" min="0" step="1" value="<?= htmlspecialchars($values['stock']) ?>" required>
        </div>

        <div>
          <label for="rating">Rating</label>
          <input id="rating" name="rating" type="number" min="0" max="5" step="0.1" value="<?= htmlspecialchars($values['rating']) ?>" required>
          <p class="note">Nilai antara 0 dan 5.</p>
        </div>

        <div>
          <label for="icon">Ikon</label>
          <input id="icon" name="icon" type="text" maxlength="4" value="<?= htmlspecialchars($values['icon']) ?>">
          <p class="note">Emoji atau simbol singkat.</p>
        </div>

        <div>
          <label for="image">URL Gambar</label>
          <input id="image" name="image" type="text" value="<?= htmlspecialchars($values['image']) ?>" oninput="document.getElementById('image-preview').src=this.value || 'assets/products/placeholder.svg'">
          <p class="note">Isi dengan path atau URL gambar, misalnya <code>assets/products/sku-1001.jpg</code>.</p>
          <div style="margin-top: 8px; border: 1px solid #e5e7eb; border-radius: 10px; padding: 10px; background: #f9fafb; text-align:center;">
            <img id="image-preview" src="<?= htmlspecialchars(!empty($values['image']) ? $values['image'] : 'assets/products/placeholder.svg') ?>" alt="Preview gambar" style="max-width: 180px; max-height: 180px; object-fit: cover; border-radius: 8px;" onerror="this.onerror=null;this.src='assets/products/placeholder.svg';">
          </div>
        </div>

        <div class="field-full">
          <label for="description">Deskripsi Produk</label>
          <textarea id="description" name="description" rows="4"><?= htmlspecialchars($values['description']) ?></textarea>
          <p class="note">Tuliskan nilai jual singkat, misalnya keunggulan atau fitur utama.</p>
        </div>

        <div class="field-full">
          <label for="spec">Spesifikasi</label>
          <textarea id="spec" name="spec" required><?= htmlspecialchars($values['spec']) ?></textarea>
        </div>
      </div>

      <button type="submit">Simpan Barang</button>
    </form>

    <hr style="margin: 28px 0; border-color: #e5e7eb;">

    <h2 style="margin-bottom: 12px;">Kelola Stok Cepat</h2>
    <p class="note">Gunakan tombol ini saat barang masuk atau keluar dari edaran.</p>

    <div class="product-form-grid">
      <?php foreach ($products as $product): ?>
        <div style="border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px; display:flex; flex-direction:column; gap:8px;">
          <strong><?= htmlspecialchars(normalizeProductName($product['name'])) ?></strong>
          <div class="muted">Stok saat ini: <strong><?= (int)$product['stock'] ?></strong></div>
          <form method="post" action="add_product.php" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <input type="hidden" name="stock_action" value="1">
            <input type="hidden" name="stock_product_id" value="<?= htmlspecialchars($product['id']) ?>">
            <button type="submit" name="stock_delta" value="1">+ Tambah 1</button>
            <button type="submit" name="stock_delta" value="-1">− Kurangi 1</button>
            <button type="submit" name="stock_delta" value="10">+10</button>
            <button type="submit" name="stock_delta" value="-10">−10</button>
          </form>
          <form method="post" action="add_product.php" onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
            <input type="hidden" name="delete_product_id" value="<?= htmlspecialchars($product['id']) ?>">
            <button type="submit" style="background:#dc2626; color:#fff;">Hapus Produk</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
