<?php
require_once __DIR__ . '/includes/functions.php';

if (getCurrentUser()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $errors[] = 'Email dan password wajib diisi.';
    } else {
        $user = authenticateUser($email, $password);
        if ($user) {
            $redirect = $_SESSION['login_redirect'] ?? 'index.php';
            unset($_SESSION['login_redirect']);
            header('Location: ' . $redirect);
            exit;
        }
        $errors[] = 'Email atau password tidak cocok.';
    }
}

$googleUrl = getGoogleSsoUrl();
$pageTitle = 'Login — VOLTNODE';
require __DIR__ . '/includes/header.php';
?>

<div class="wrap auth-page">
  <div class="auth-grid">
    <section class="auth-hero">
      <div class="hero-content">
        <span class="hero-label">Masuk untuk melanjutkan</span>
        <h2>VOLTNODE Member Area</h2>
        <p>Login terlebih dahulu untuk melihat katalog lengkap, menambahkan produk ke keranjang, dan menyelesaikan pembayaran.</p>

        <div class="feature-list">
          <div class="feature"><span class="feature-dot"></span> Akses katalog produk</div>
          <div class="feature"><span class="feature-dot"></span> Riwayat checkout aman</div>
          <div class="feature"><span class="feature-dot"></span> Login cepat dengan Google</div>
        </div>
      </div>
    </section>

    <div class="auth-panel">
      <h1>Login</h1>

      <?php if (!empty($errors)): ?>
        <div class="form-errors">
          <?php foreach ($errors as $error): ?>
            <div>• <?= htmlspecialchars($error) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" class="auth-form">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="<?= htmlspecialchars($email) ?>" required>

        <label for="password">Password</label>
        <input id="password" name="password" type="password" required>

        <button type="submit" class="btn-checkout">Login</button>
      </form>

      <?php if ($googleUrl): ?>
        <div class="sso-divider">atau</div>
        <a href="<?= htmlspecialchars($googleUrl) ?>" class="sso-btn">Login dengan Google</a>
      <?php endif; ?>

      <p class="auth-hint">Belum punya akun? <a href="register.php">Daftar sekarang</a>.</p>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>