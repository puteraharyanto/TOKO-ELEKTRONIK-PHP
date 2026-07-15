-- ============================================================
-- Migrasi: jalankan file ini kalau database kamu sudah pernah
-- diimport SEBELUM fitur integrasi API Midtrans ini ditambahkan.
-- (Kalau baru saja menjalankan migration_pembayaran.sql, lanjut ke sini.)
-- ============================================================

USE toko_elektronik;

ALTER TABLE orders
  ADD COLUMN qr_url TEXT NULL AFTER status,
  ADD COLUMN payment_ref VARCHAR(100) NULL AFTER qr_url;
