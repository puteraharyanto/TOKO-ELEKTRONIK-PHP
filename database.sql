-- ============================================================
-- Database: toko_elektronik
-- Import file ini lewat phpMyAdmin, atau lewat terminal:
--   mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS toko_elektronik
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

USE toko_elektronik;

-- ------------------------------------------------------------
-- Tabel produk
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
  id VARCHAR(20) PRIMARY KEY,        -- SKU, mis. SKU-1001
  name VARCHAR(150) NOT NULL,
  category VARCHAR(50) NOT NULL,
  price INT UNSIGNED NOT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  rating DECIMAL(2,1) NOT NULL DEFAULT 0,
  spec VARCHAR(200) NOT NULL,
  description VARCHAR(255) NULL,
  icon VARCHAR(10) NOT NULL DEFAULT '📦',
  image VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE products ADD COLUMN IF NOT EXISTS description VARCHAR(255) NULL;
ALTER TABLE products ADD COLUMN IF NOT EXISTS image VARCHAR(255) NULL;

-- ------------------------------------------------------------
-- Tabel pengguna
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NULL,
  role ENUM('admin','customer') NOT NULL DEFAULT 'customer',
  provider ENUM('local','google') NOT NULL DEFAULT 'local',
  provider_id VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel pesanan (dibuat saat checkout)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_code VARCHAR(30) NOT NULL UNIQUE,
  total INT UNSIGNED NOT NULL,
  payment_method ENUM('qris','tunai') NOT NULL DEFAULT 'tunai',
  status ENUM('menunggu_pembayaran','lunas','diproses') NOT NULL DEFAULT 'menunggu_pembayaran',
  qr_url TEXT NULL,
  payment_ref VARCHAR(100) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id VARCHAR(20) NOT NULL,
  product_name VARCHAR(150) NOT NULL,
  price INT UNSIGNED NOT NULL,
  qty INT UNSIGNED NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Data produk awal
-- ------------------------------------------------------------
INSERT INTO products (id, name, category, price, stock, rating, spec, description, icon, image) VALUES
('SKU-1001', 'Nova X12 Smartphone',   'Smartphone', 4299000, 14, 4.6, '6.5" AMOLED · 128GB · 8GB RAM',   'Flagship mid-range dengan kamera 50MP dan baterai tahan lama.', '📱', 'assets/products/placeholder.svg'),
('SKU-1002', 'Nova X12 Pro',         'Smartphone', 6799000, 6,  4.8, '6.7" AMOLED · 256GB · 12GB RAM',  'Performa tinggi untuk multimedia dan multitasking tanpa lag.', '📱', 'assets/products/placeholder.svg'),
('SKU-1003', 'Pixelite S5',          'Smartphone', 3199000, 0,  4.3, '6.1" IPS · 128GB · 6GB RAM',      'Alternatif ekonomis dengan daya tahan baterai sepanjang hari.', '📱', 'assets/products/placeholder.svg'),
('SKU-2001', 'AeroBook 14',          'Laptop',     8999000, 9,  4.7, 'i5 · 16GB RAM · 512GB SSD',       'Laptop serbaguna untuk pekerjaan dan presentasi profesional.', '💻', 'assets/products/placeholder.svg'),
('SKU-2002', 'AeroBook 14 Ultra',    'Laptop',     14499000,4,  4.9, 'i7 · 32GB RAM · 1TB SSD',         'Mesin kelas atas untuk desain grafis, editing video, dan gaming ringan.', '💻', 'assets/products/placeholder.svg'),
('SKU-2003', 'SlateBook Air',        'Laptop',     6499000, 11, 4.4, 'Ryzen 5 · 8GB RAM · 512GB SSD',   'Ringan dan hemat energi, cocok untuk kerja remote dan pelajar.', '💻', 'assets/products/placeholder.svg'),
('SKU-3001', 'VisionTV 55" 4K',     'TV & Audio', 5799000, 7,  4.5, '55" UHD · Smart OS · HDR10',      'TV 4K dengan gambar tajam dan fitur smart streaming lengkap.', '📺', 'assets/products/placeholder.svg'),
('SKU-3002', 'VisionTV 65" 4K',     'TV & Audio', 8299000, 3,  4.6, '65" UHD · Smart OS · HDR10+',     'Layar besar dengan warna cerah dan dukungan Dolby Vision.', '📺', 'assets/products/placeholder.svg'),
('SKU-3003', 'PulseBar Soundbar',    'TV & Audio', 1899000, 20, 4.4, '2.1ch · Bluetooth 5.3 · 120W',     'Sistem suara bass kuat untuk film dan musik tanpa distorsi.', '🔊', 'assets/products/placeholder.svg'),
('SKU-4001', 'EchoBuds Pro',         'Audio',      1299000, 25, 4.5, 'ANC · 30 jam baterai · IPX4',     'Earbud premium dengan noise cancelling dan suara jernih.', '🎧', 'assets/products/EchoBuds Pro.jpeg'),
('SKU-4002', 'EchoBuds Lite',        'Audio',      549000,  0,  4.1, '20 jam baterai · IPX4',           'Earbud ringan yang nyaman untuk penggunaan sehari-hari.', '🎧', 'assets/products/EchoBuds Lite.jpeg'),
('SKU-4003', 'DriftSound Headset',   'Audio',      899000,  16, 4.3, 'Over-ear · Kabel 3.5mm · Mic',    'Headset gaming dengan mikrofon jernih dan bantalan lembut.', '🎧', 'assets/products/DriftSound Headset.jpeg'),
('SKU-5001', 'LumeCam Mirrorless',   'Kamera',     11999000,5,  4.8, '24MP · 4K30 · Dual-lens kit',      'Kamera mirrorless compact untuk foto perjalanan dan vlogging.', '📷', 'assets/products/placeholder.svg'),
('SKU-5002', 'LumeCam Action Cam',   'Kamera',     2199000, 12, 4.4, '4K60 · Waterproof 10m',           'Action cam tangguh untuk merekam aksi outdoor dan olahraga.', '📷', 'assets/products/placeholder.svg'),
('SKU-6001', 'PulseWatch Fit 3',     'Wearable',   999000,  18, 4.2, 'AMOLED · GPS · 7 hari baterai',   'Smartwatch fitnes dengan pelacakan kesehatan yang lengkap.', '⌚', 'assets/products/placeholder.svg'),
('SKU-6002', 'PulseWatch Fit 3 Pro', 'Wearable',   1799000, 8,  4.6, 'AMOLED · GPS · Cellular',         'Wearable premium dengan konektivitas seluler dan mode olahraga canggih.', '⌚', 'assets/products/placeholder.svg');
