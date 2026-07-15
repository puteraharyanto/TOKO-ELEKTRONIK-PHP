<?php
require_once __DIR__ . '/includes/functions.php';

if (!isGoogleSsoEnabled()) {
    $_SESSION['flash'] = 'SSO Google belum dikonfigurasi. Hubungi administrator.';
    header('Location: login.php');
    exit;
}

if (isset($_GET['code'], $_GET['state'])) {
    $user = handleGoogleCallback();
    if ($user) {
        $redirect = $_SESSION['login_redirect'] ?? 'index.php';
        unset($_SESSION['login_redirect'], $_SESSION['oauth_state']);
        header('Location: ' . $redirect);
        exit;
    }

    $_SESSION['flash'] = 'Gagal login dengan Google. Silakan coba lagi.';
    header('Location: login.php');
    exit;
}

$googleUrl = getGoogleSsoUrl();
if ($googleUrl) {
    header('Location: ' . $googleUrl);
    exit;
}

$_SESSION['flash'] = 'SSO Google tidak tersedia saat ini.';
header('Location: login.php');
exit;
