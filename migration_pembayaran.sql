-- ============================================================
-- Migrasi: jalankan file ini HANYA jika kamu sudah pernah
-- import database.sql versi lama (sebelum ada fitur pembayaran).
-- Kalau baru install dari awal, tidak perlu — cukup database.sql.
-- ============================================================

USE toko_elektronik;

ALTER TABLE orders
  ADD COLUMN payment_method ENUM('qris','tunai') NOT NULL DEFAULT 'tunai' AFTER total,
  ADD COLUMN status ENUM('menunggu_pembayaran','lunas','diproses') NOT NULL DEFAULT 'menunggu_pembayaran' AFTER payment_method;
