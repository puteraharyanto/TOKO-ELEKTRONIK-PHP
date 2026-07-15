<?php
require_once __DIR__ . '/includes/functions.php';

if (getCurrentUser()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$values = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['name'] = trim($_POST['name'] ?? '');
    $values['email'] = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $passwordConfirm = trim($_POST['password_confirm'] ?? '');

    if ($values['name'] === '' || $values['email'] === '' || $password === '' || $passwordConfirm === '') {
        $errors[] = 'Semua bidang harus diisi.';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    } elseif ($password !== $passwordConfirm) {
        $errors[] = 'Password dan konfirmasi password tidak sama.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    } else {
        $user = registerUser($values['name'], $values['email'], $password);
        if ($user) {
            $redirect = $_SESSION['login_redirect'] ?? 'index.php';
            unset($_SESSION['login_redirect']);
            header('Location: ' . $redirect);
            exit;
        }
        $errors[] = 'Email sudah digunakan. Silakan login atau gunakan email lain.';
    }
}

$googleUrl = getGoogleSsoUrl();
$pageTitle = 'Daftar — VOLTNODE';
require __DIR__ . '/includes/header.php';
?>

<div class="wrap auth-page">
  <div class="auth-grid">
    <section class="auth-hero">
      <div class="hero-content">
        <span class="hero-label">Gabung dengan VOLTNODE</span>
        <h2>Buat akun mu sekarang</h2>
        <p>Daftar untuk mendapatkan pengalaman checkout lebih cepat, menyimpan keranjang, dan mengakses fitur eksklusif.</p>

        <div class="feature-list">
          <div class="feature"><span class="feature-dot"></span> Data pembelian tersimpan</div>
          <div class="feature"><span class="feature-dot"></span> Akses riwayat checkout</div>
          <div class="feature"><span class="feature-dot"></span> Gunakan Google SSO jika tersedia</div>
        </div>
      </div>
    </section>

    <div class="auth-panel">
      <h1>Daftar</h1>

      <?php if (!empty($errors)): ?>
        <div class="form-errors">
          <?php foreach ($errors as $error): ?>
            <div>• <?= htmlspecialchars($error) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" class="auth-form">
        <label for="name">Nama</label>
        <input id="name" name="name" type="text" value="<?= htmlspecialchars($values['name']) ?>" required>

        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="<?= htmlspecialchars($values['email']) ?>" required>

        <label for="password">Password</label>
        <input id="password" name="password" type="password" required>

        <label for="password_confirm">Konfirmasi Password</label>
        <input id="password_confirm" name="password_confirm" type="password" required>

        <button type="submit" class="btn-checkout">Buat Akun</button>
      </form>

      <?php if ($googleUrl): ?>
        <div class="sso-divider">atau</div>
        <a href="<?= htmlspecialchars($googleUrl) ?>" class="sso-btn">Daftar / Login dengan Google</a>
      <?php endif; ?>

      <p class="auth-hint">Sudah punya akun? <a href="login.php">Login di sini</a>.</p>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>