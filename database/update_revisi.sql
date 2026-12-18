-- Pembaruan database untuk revisi pembayaran (jalankan SATU KALI saja
-- pada database yang sudah ada). Data pesanan yang sudah ada tidak berubah.
USE seblak_prasmanan;

-- 1. Kolom untuk menyimpan nama file bukti transfer
ALTER TABLE orders ADD COLUMN bukti_bayar VARCHAR(255) NULL AFTER status_bayar;

-- 2. Metode bayar bawaan menjadi "bayar di tempat"
ALTER TABLE orders MODIFY metode_bayar ENUM('qris','transfer','cod') NOT NULL DEFAULT 'cod';

-- 3. Data rekening kedai (ubah di menu Pengaturan admin atau langsung di sini)
INSERT INTO pengaturan (kunci, nilai) VALUES
  ('nama_bank',   'BCA'),
  ('no_rekening', '1234567890'),
  ('atas_nama',   'Seblak Prasmanan')
ON DUPLICATE KEY UPDATE nilai = nilai;

-- 4. Nomor WhatsApp tidak dipakai lagi
DELETE FROM pengaturan WHERE kunci = 'no_whatsapp';
