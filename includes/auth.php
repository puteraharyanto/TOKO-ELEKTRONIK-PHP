<?php
require_once __DIR__ . '/../config.php';

function ensureUsersTableExists(): void
{
    $pdo = getConnection();
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS users (
          id INT AUTO_INCREMENT PRIMARY KEY,
          name VARCHAR(150) NOT NULL,
          email VARCHAR(255) NOT NULL UNIQUE,
          password VARCHAR(255) NULL,
          role ENUM('admin','customer') NOT NULL DEFAULT 'customer',
          provider ENUM('local','google') NOT NULL DEFAULT 'local',
          provider_id VARCHAR(255) NULL,
          created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB"
    );
}

ensureUsersTableExists();

function countUsers(): int
{
    $pdo = getConnection();
    return (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
}

function getCurrentUser(): ?array
{
    if (!empty($_SESSION['current_user'])) {
        return $_SESSION['current_user'];
    }

    if (!empty($_SESSION['user_id'])) {
        $user = getUserById((int)$_SESSION['user_id']);
        if ($user) {
            $_SESSION['current_user'] = $user;
            return $user;
        }
    }

    return null;
}

function saveCurrentUser(array $user): void
{
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['current_user'] = $user;
}

function logoutCurrentUser(): void
{
    unset($_SESSION['user_id'], $_SESSION['current_user']);
}

function getUserById(int $id): ?array
{
    $pdo = getConnection();
    $stmt = $pdo->prepare('SELECT id, name, email, role, provider, provider_id FROM users WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function getUserByEmail(string $email): ?array
{
    $pdo = getConnection();
    $stmt = $pdo->prepare('SELECT id, name, email, password, role, provider, provider_id FROM users WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function getUserByProvider(string $provider, string $providerId): ?array
{
    $pdo = getConnection();
    $stmt = $pdo->prepare('SELECT id, name, email, password, role, provider, provider_id FROM users WHERE provider = :provider AND provider_id = :provider_id');
    $stmt->execute(['provider' => $provider, 'provider_id' => $providerId]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function createUser(string $name, string $email, ?string $passwordHash, string $role = 'customer', string $provider = 'local', ?string $providerId = null): ?array
{
    $pdo = getConnection();

    $stmt = $pdo->prepare(
        'INSERT INTO users (name, email, password, role, provider, provider_id)
         VALUES (:name, :email, :password, :role, :provider, :provider_id)'
    );

    $success = $stmt->execute([
        'name' => $name,
        'email' => $email,
        'password' => $passwordHash,
        'role' => $role,
        'provider' => $provider,
        'provider_id' => $providerId,
    ]);

    if (!$success) {
        return null;
    }

    return getUserById((int)$pdo->lastInsertId());
}

function authenticateUser(string $email, string $password): ?array
{
    $user = getUserByEmail($email);
    if (!$user || empty($user['password'])) {
        return null;
    }

    if (!password_verify($password, $user['password'])) {
        return null;
    }

    saveCurrentUser($user);
    return $user;
}

function registerUser(string $name, string $email, string $password): ?array
{
    $existing = getUserByEmail($email);
    if ($existing) {
        return null;
    }

    $role = countUsers() === 0 ? 'admin' : 'customer';
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $user = createUser($name, $email, $passwordHash, $role, 'local', null);
    if ($user) {
        saveCurrentUser($user);
    }

    return $user;
}

function requireLogin(): void
{
    if (getCurrentUser() === null) {
        $_SESSION['login_redirect'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit;
    }
}

function requireAdmin(): void
{
    $user = getCurrentUser();
    if ($user === null || $user['role'] !== 'admin') {
        $_SESSION['flash'] = 'Akses terbatas: silakan login sebagai admin.';
        header('Location: login.php');
        exit;
    }
}

function isGoogleSsoEnabled(): bool
{
    return defined('SSO_GOOGLE_CLIENT_ID') && SSO_GOOGLE_CLIENT_ID !== ''
        && defined('SSO_GOOGLE_CLIENT_SECRET') && SSO_GOOGLE_CLIENT_SECRET !== ''
        && defined('SSO_GOOGLE_REDIRECT_URI') && SSO_GOOGLE_REDIRECT_URI !== '';
}

function getGoogleSsoUrl(): ?string
{
    if (!isGoogleSsoEnabled()) {
        return null;
    }

    $state = bin2hex(random_bytes(16));
    $_SESSION['oauth_state'] = $state;

    $params = [
        'client_id' => SSO_GOOGLE_CLIENT_ID,
        'redirect_uri' => SSO_GOOGLE_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'access_type' => 'offline',
        'prompt' => 'select_account',
        'state' => $state,
    ];

    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
}

function fetchHttpResponse(string $url, array $options = []): ?array
{
    $headers = $options['headers'] ?? [];
    $body = $options['body'] ?? null;
    $method = $options['method'] ?? ($body === null ? 'GET' : 'POST');

    if (function_exists('curl_version')) {
        $curl = curl_init($url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        if ($body !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        }
        $responseBody = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if ($responseBody === false) {
            return null;
        }
        return ['status' => $status, 'body' => $responseBody];
    }

    $contextOptions = [
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'timeout' => 10,
        ],
    ];
    if ($body !== null) {
        $contextOptions['http']['content'] = $body;
    }

    $context = stream_context_create($contextOptions);
    $responseBody = @file_get_contents($url, false, $context);
    if ($responseBody === false) {
        return null;
    }

    $status = 200;
    if (!empty($http_response_header)) {
        foreach ($http_response_header as $headerLine) {
            if (preg_match('#HTTP/\d+\.\d+\s+(\d+)#', $headerLine, $matches)) {
                $status = (int)$matches[1];
                break;
            }
        }
    }

    return ['status' => $status, 'body' => $responseBody];
}

function exchangeGoogleCode(string $code): ?array
{
    $body = http_build_query([
        'code' => $code,
        'client_id' => SSO_GOOGLE_CLIENT_ID,
        'client_secret' => SSO_GOOGLE_CLIENT_SECRET,
        'redirect_uri' => SSO_GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code',
    ]);

    $response = fetchHttpResponse('https://oauth2.googleapis.com/token', [
        'method' => 'POST',
        'headers' => ['Content-Type: application/x-www-form-urlencoded'],
        'body' => $body,
    ]);

    if (!$response || $response['status'] !== 200) {
        return null;
    }

    $tokenData = json_decode($response['body'], true);
    return is_array($tokenData) ? $tokenData : null;
}

function fetchGoogleUserInfo(string $accessToken): ?array
{
    $response = fetchHttpResponse('https://www.googleapis.com/oauth2/v2/userinfo', [
        'method' => 'GET',
        'headers' => [
            'Authorization: Bearer ' . $accessToken,
        ],
    ]);

    if (!$response || $response['status'] !== 200) {
        return null;
    }

    $profile = json_decode($response['body'], true);
    return is_array($profile) ? $profile : null;
}

function getOrCreateGoogleUser(array $profile): ?array
{
    $email = trim((string)($profile['email'] ?? ''));
    $providerId = trim((string)($profile['id'] ?? $profile['sub'] ?? ''));
    $name = trim((string)($profile['name'] ?? $profile['email'] ?? 'Pengguna Google'));

    if ($email === '' || $providerId === '') {
        return null;
    }

    $user = getUserByProvider('google', $providerId);
    if ($user) {
        return $user;
    }

    $existingByEmail = getUserByEmail($email);
    if ($existingByEmail) {
        $pdo = getConnection();
        $stmt = $pdo->prepare('UPDATE users SET provider = :provider, provider_id = :provider_id, name = :name WHERE id = :id');
        $stmt->execute([
            'provider' => 'google',
            'provider_id' => $providerId,
            'name' => $name,
            'id' => $existingByEmail['id'],
        ]);
        return getUserById((int)$existingByEmail['id']);
    }

    $role = countUsers() === 0 ? 'admin' : 'customer';
    $randomPassword = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    return createUser($name, $email, $randomPassword, $role, 'google', $providerId);
}

function handleGoogleCallback(): ?array
{
    if (!isset($_GET['state'], $_GET['code']) || $_GET['state'] !== ($_SESSION['oauth_state'] ?? '')) {
        return null;
    }

    $tokenData = exchangeGoogleCode($_GET['code']);
    if (!$tokenData || empty($tokenData['access_token'])) {
        return null;
    }

    $profile = fetchGoogleUserInfo($tokenData['access_token']);
    if (!$profile) {
        return null;
    }

    $user = getOrCreateGoogleUser($profile);
    if ($user) {
        saveCurrentUser($user);
    }

    return $user;
}
