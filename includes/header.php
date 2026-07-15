<?php
require_once __DIR__ . '/functions.php';
$cartCount = getCartCount();
$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? 'VOLTNODE — Toko Elektronik' ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header class="site-header">
  <div class="wrap header-inner">
    <a href="index.php" class="logo">⚡ VOLT<span>NODE</span></a>

    <form action="index.php" method="get" class="search-form">
      <input type="text" name="q" placeholder="Cari produk..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
      <button type="submit" aria-label="Cari">🔍</button>
    </form>

    <?php if ($currentUser && $currentUser['role'] === 'admin'): ?>
      <a href="pos.php" class="pos-btn">Kasir</a>
      <a href="add_product.php" class="add-product-btn">+ Tambah Barang</a>
    <?php endif; ?>

    <a href="cart.php" class="cart-btn">
      🛒 Keranjang
      <?php if ($cartCount > 0): ?>
        <span class="cart-badge"><?= $cartCount ?></span>
      <?php endif; ?>
    </a>
    <div class="header-actions">
      <?php if ($currentUser): ?>
        <span class="user-chip">👤 <?= htmlspecialchars($currentUser['name']) ?></span>
        <a href="logout.php" class="auth-btn">Logout</a>
      <?php else: ?>
        <a href="login.php" class="auth-btn">Login</a>
        <a href="register.php" class="auth-btn secondary">Daftar</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<?php if (!empty($flashMessage)): ?>
  <div class="flash-toast"><?= htmlspecialchars($flashMessage) ?></div>
<?php endif; ?>
