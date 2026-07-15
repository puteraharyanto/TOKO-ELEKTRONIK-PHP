<?php
// ============================================================
// Fungsi-fungsi bantu: produk (dari database) & keranjang (session)
// ============================================================

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = []; // format: [ 'SKU-1001' => qty, ... ]
}

function rupiah(int $angka): string
{
    return 'Rp' . number_format($angka, 0, ',', '.');
}

// ---------------- PRODUK ----------------

function getCategories(): array
{
    $pdo = getConnection();
    $stmt = $pdo->query('SELECT DISTINCT category FROM products ORDER BY category ASC');
    return array_column($stmt->fetchAll(), 'category');
}

function getAllProducts(?string $category = null, ?string $search = null): array
{
    $pdo = getConnection();
    $sql = 'SELECT * FROM products WHERE 1=1';
    $params = [];

    if (!empty($category) && $category !== 'Semua') {
        $sql .= ' AND category = :category';
        $params['category'] = $category;
    }
    if (!empty($search)) {
        $sql .= ' AND name LIKE :search';
        $params['search'] = '%' . $search . '%';
    }

    $sql .= ' ORDER BY category ASC, name ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getProductById(string $id): ?array
{
    $pdo = getConnection();
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $product = $stmt->fetch();
    return $product ?: null;
}

function normalizeProductName(string $name): string
{
    return str_replace('"', '', $name);
}

function getProductImageUrl(array $product): string
{
    if (!empty($product['image'])) {
        $imageValue = trim((string)$product['image']);
        if ($imageValue !== '') {
            if (preg_match('#^(https?:)?//#i', $imageValue)) {
                return $imageValue;
            }

            if (file_exists(__DIR__ . '/../' . $imageValue)) {
                return $imageValue;
            }

            if (file_exists($imageValue)) {
                return $imageValue;
            }

            return $imageValue;
        }
    }

    $baseDir = __DIR__ . '/../assets/products/';
    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
    $normalizedName = normalizeProductName($product['name']);
    $searchTerms = array_values(array_filter(preg_split('/[^a-z0-9]+/i', strtolower($normalizedName)), static function ($term): bool {
        return $term !== '';
    }));

    $candidateNames = [
        $product['id'],
        $product['name'],
        $normalizedName,
        strtolower($product['name']),
        strtolower($normalizedName),
        preg_replace('/[^a-z0-9]+/i', '-', strtolower($normalizedName)),
        preg_replace('/[^a-z0-9]+/i', '_', strtolower($normalizedName)),
    ];

    foreach ($allowedExt as $ext) {
        foreach ($candidateNames as $name) {
            $candidate = $baseDir . $name . '.' . $ext;
            if (file_exists($candidate)) {
                return 'assets/products/' . basename($candidate);
            }
        }
    }

    $files = [];
    foreach (glob($baseDir . '*', GLOB_NOSORT) as $file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (in_array($ext, $allowedExt, true)) {
            $files[] = $file;
        }
    }

    if (!empty($files)) {
        $bestMatch = null;
        $bestScore = -1;

        foreach ($files as $file) {
            $basename = strtolower(pathinfo($file, PATHINFO_FILENAME));
            $score = 0;
            foreach ($searchTerms as $term) {
                if ($term !== '' && strpos($basename, $term) !== false) {
                    $score++;
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $file;
            }
        }

        if ($bestMatch !== null && $bestScore > 0) {
            return 'assets/products/' . basename($bestMatch);
        }

        $fallback = $files[0] ?? null;
        if ($fallback !== null) {
            return 'assets/products/' . basename($fallback);
        }
    }

    return 'assets/products/placeholder.svg';
}

function generateNewProductId(): string
{
    $pdo = getConnection();
    do {
        $id = 'SKU-' . random_int(1000, 9999);
        $stmt = $pdo->prepare('SELECT 1 FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
    } while ($stmt->fetchColumn());

    return $id;
}

function ensureProductColumns(): void
{
    $pdo = getConnection();

    $stmt = $pdo->query("SHOW COLUMNS FROM products LIKE 'description'");
    if ($stmt->fetch() === false) {
        $pdo->exec("ALTER TABLE products ADD COLUMN description VARCHAR(255) NULL");
    }

    $stmt = $pdo->query("SHOW COLUMNS FROM products LIKE 'image'");
    if ($stmt->fetch() === false) {
        $pdo->exec("ALTER TABLE products ADD COLUMN image VARCHAR(255) NULL");
    }
}

function insertProduct(array $product): bool
{
    ensureProductColumns();

    $pdo = getConnection();
    $stmt = $pdo->prepare(
        'INSERT INTO products (id, name, category, price, stock, rating, spec, description, icon, image)
         VALUES (:id, :name, :category, :price, :stock, :rating, :spec, :description, :icon, :image)'
    );

    return $stmt->execute([
        'id' => $product['id'],
        'name' => $product['name'],
        'category' => $product['category'],
        'price' => $product['price'],
        'stock' => $product['stock'],
        'rating' => $product['rating'],
        'spec' => $product['spec'],
        'description' => $product['description'] ?? null,
        'icon' => $product['icon'],
        'image' => $product['image'] ?? null,
    ]);
}

function updateProductStock(string $productId, int $delta): bool
{
    $pdo = getConnection();
    $stmt = $pdo->prepare('SELECT stock FROM products WHERE id = :id');
    $stmt->execute(['id' => $productId]);
    $currentStock = $stmt->fetchColumn();

    if ($currentStock === false) {
        return false;
    }

    $newStock = (int)$currentStock + $delta;
    if ($newStock < 0) {
        return false;
    }

    $stmt = $pdo->prepare('UPDATE products SET stock = :stock WHERE id = :id');
    return $stmt->execute(['stock' => $newStock, 'id' => $productId]);
}

function deleteProduct(string $productId): bool
{
    $pdo = getConnection();
    $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
    return $stmt->execute(['id' => $productId]);
}

// ---------------- KERANJANG (session) ----------------

function addToCart(string $productId, int $qty = 1): void
{
    $product = getProductById($productId);
    if (!$product || $product['stock'] <= 0) {
        return;
    }
    $current = $_SESSION['cart'][$productId] ?? 0;
    $newQty = min($product['stock'], $current + $qty);
    $_SESSION['cart'][$productId] = $newQty;
}

function updateCartQty(string $productId, int $delta): void
{
    if (!isset($_SESSION['cart'][$productId])) {
        return;
    }
    $product = getProductById($productId);
    $maxStock = $product ? (int)$product['stock'] : 0;

    $newQty = $_SESSION['cart'][$productId] + $delta;
    $newQty = max(0, min($maxStock, $newQty));

    if ($newQty <= 0) {
        unset($_SESSION['cart'][$productId]);
    } else {
        $_SESSION['cart'][$productId] = $newQty;
    }
}

function removeFromCart(string $productId): void
{
    unset($_SESSION['cart'][$productId]);
}

function clearCart(): void
{
    $_SESSION['cart'] = [];
}

function getCartItems(): array
{
    $items = [];
    foreach ($_SESSION['cart'] as $productId => $qty) {
        $product = getProductById($productId);
        if ($product) {
            $product['qty'] = $qty;
            $product['line_total'] = $product['price'] * $qty;
            $items[] = $product;
        }
    }
    return $items;
}

function getCartCount(): int
{
    return array_sum($_SESSION['cart']);
}

function getCartSubtotal(): int
{
    $subtotal = 0;
    foreach (getCartItems() as $item) {
        $subtotal += $item['line_total'];
    }
    return $subtotal;
}

// ---------------- PESANAN & PEMBAYARAN ----------------

/**
 * Membuat pesanan baru dari isi keranjang, mengurangi stok,
 * lalu mengosongkan keranjang. Mengembalikan kode pesanan.
 */
function createOrder(string $paymentMethod): ?string
{
    $items = getCartItems();
    if (empty($items)) {
        return null;
    }

    $pdo = getConnection();
    $total = getCartSubtotal();
    $orderCode = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

    // QRIS: menunggu scan & bayar. Tunai: langsung diproses (bayar di tempat/COD).
    $status = $paymentMethod === 'qris' ? 'menunggu_pembayaran' : 'diproses';

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'INSERT INTO orders (order_code, total, payment_method, status) VALUES (:code, :total, :method, :status)'
        );
        $stmt->execute([
            'code' => $orderCode,
            'total' => $total,
            'method' => $paymentMethod,
            'status' => $status,
        ]);
        $orderId = $pdo->lastInsertId();

        foreach ($items as $item) {
            $stmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, price, qty)
                 VALUES (:order_id, :product_id, :product_name, :price, :qty)'
            );
            $stmt->execute([
                'order_id' => $orderId,
                'product_id' => $item['id'],
                'product_name' => $item['name'],
                'price' => $item['price'],
                'qty' => $item['qty'],
            ]);

            $stmt = $pdo->prepare('UPDATE products SET stock = stock - :qty WHERE id = :id AND stock >= :qty2');
            $stmt->execute(['qty' => $item['qty'], 'id' => $item['id'], 'qty2' => $item['qty']]);
        }

        $pdo->commit();
        clearCart();

        return $orderCode;
    } catch (Exception $e) {
        $pdo->rollBack();
        return null;
    }
}

function getOrderByCode(string $orderCode): ?array
{
    $pdo = getConnection();

    $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_code = :code');
    $stmt->execute(['code' => $orderCode]);
    $order = $stmt->fetch();

    if (!$order) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT oi.*, COALESCE(p.stock, 0) AS stock
         FROM order_items oi
         LEFT JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id = :id'
    );
    $stmt->execute(['id' => $order['id']]);
    $order['items'] = $stmt->fetchAll();

    return $order;
}

function markOrderPaid(string $orderCode): void
{
    $pdo = getConnection();
    $stmt = $pdo->prepare("UPDATE orders SET status = 'lunas' WHERE order_code = :code AND payment_method = 'qris'");
    $stmt->execute(['code' => $orderCode]);
}

function updateOrderQr(string $orderCode, ?string $qrUrl, ?string $paymentRef = null): void
{
    $pdo = getConnection();
    $stmt = $pdo->prepare('UPDATE orders SET qr_url = :qr_url, payment_ref = :ref WHERE order_code = :code');
    $stmt->execute(['qr_url' => $qrUrl, 'ref' => $paymentRef, 'code' => $orderCode]);
}
