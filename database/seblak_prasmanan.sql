-- =====================================================
-- DATABASE: SEBLAK PRASMANAN
-- Untuk MySQL 8 / MariaDB 10.4+ (XAMPP, Laragon, dll.)
-- Cara pakai: import file ini lewat phpMyAdmin (tab Import)
-- atau jalankan:  mysql -u root -p < seblak_prasmanan.sql
-- =====================================================

DROP DATABASE IF EXISTS seblak_prasmanan;
CREATE DATABASE seblak_prasmanan
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE seblak_prasmanan;

-- =====================================================
-- 1. PENGGUNA (pembeli & admin)
-- =====================================================
CREATE TABLE users (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama        VARCHAR(100) NOT NULL,
  no_hp       VARCHAR(20)  NOT NULL,
  email       VARCHAR(100) NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,            -- simpan hasil password_hash(), bukan teks asli
  role        ENUM('pembeli','admin') NOT NULL DEFAULT 'pembeli',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- 2. MENU: kategori, topping, kuah, level pedas
-- =====================================================
CREATE TABLE kategori (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama          VARCHAR(50) NOT NULL,           -- Dasar, Protein, Sayur, dst.
  tipe_pilihan  ENUM('satu','banyak') NOT NULL DEFAULT 'banyak',  -- Dasar = pilih satu
  urutan        TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE toppings (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kategori_id  INT UNSIGNED NOT NULL,
  nama         VARCHAR(100) NOT NULL,
  harga        INT UNSIGNED NOT NULL DEFAULT 0,
  stok         INT NOT NULL DEFAULT 0,
  gambar       VARCHAR(255) NULL,
  aktif        TINYINT(1) NOT NULL DEFAULT 1,   -- 0 = disembunyikan dari menu
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_topping_kategori FOREIGN KEY (kategori_id)
    REFERENCES kategori(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_topping_kategori (kategori_id)
) ENGINE=InnoDB;

CREATE TABLE kuah (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama             VARCHAR(50) NOT NULL,        -- Kencur, Cikur, Nyemek, Kering
  harga_tambahan   INT UNSIGNED NOT NULL DEFAULT 0,
  aktif            TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE level_pedas (
  level            TINYINT UNSIGNED PRIMARY KEY, -- 0 sampai 5
  nama             VARCHAR(50) NOT NULL,
  harga_tambahan   INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- =====================================================
-- 3. PAKET SIAP PESAN
-- =====================================================
CREATE TABLE paket (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama         VARCHAR(100) NOT NULL,
  deskripsi    VARCHAR(255) NULL,
  level_pedas  TINYINT UNSIGNED NOT NULL DEFAULT 1,
  kuah_id      INT UNSIGNED NOT NULL,
  harga        INT UNSIGNED NOT NULL,
  aktif        TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_paket_level FOREIGN KEY (level_pedas) REFERENCES level_pedas(level),
  CONSTRAINT fk_paket_kuah  FOREIGN KEY (kuah_id)     REFERENCES kuah(id)
) ENGINE=InnoDB;

CREATE TABLE paket_items (
  paket_id    INT UNSIGNED NOT NULL,
  topping_id  INT UNSIGNED NOT NULL,
  jumlah      TINYINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (paket_id, topping_id),
  CONSTRAINT fk_pi_paket   FOREIGN KEY (paket_id)   REFERENCES paket(id)    ON DELETE CASCADE,
  CONSTRAINT fk_pi_topping FOREIGN KEY (topping_id) REFERENCES toppings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 4. PESANAN
-- Satu pesanan (orders) bisa berisi beberapa mangkuk seblak (order_seblak).
-- Tiap mangkuk punya banyak topping (order_items).
-- Nama dan harga topping disalin ke order_items agar riwayat tidak
-- berubah walau harga menu diubah di kemudian hari.
-- =====================================================
CREATE TABLE orders (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode_pesanan   VARCHAR(20) NOT NULL UNIQUE,   -- contoh: SB-0042
  user_id        INT UNSIGNED NULL,             -- NULL = pembeli tanpa akun
  nama_pembeli   VARCHAR(100) NOT NULL,
  no_hp          VARCHAR(20)  NOT NULL,
  metode_ambil   ENUM('ambil','antar') NOT NULL DEFAULT 'ambil',
  alamat         TEXT NULL,
  metode_bayar   ENUM('qris','transfer','cod') NOT NULL DEFAULT 'cod',   -- yang dipakai: transfer dan cod
  status_bayar   ENUM('belum_bayar','lunas') NOT NULL DEFAULT 'belum_bayar',
  bukti_bayar    VARCHAR(255) NULL,             -- nama file bukti transfer (folder assets/bukti)
  status         ENUM('diterima','dimasak','siap','selesai','dibatalkan') NOT NULL DEFAULT 'diterima',
  subtotal       INT UNSIGNED NOT NULL DEFAULT 0,
  ongkir         INT UNSIGNED NOT NULL DEFAULT 0,
  total          INT UNSIGNED NOT NULL DEFAULT 0,
  catatan        VARCHAR(255) NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_orders_status (status),
  INDEX idx_orders_tanggal (created_at)
) ENGINE=InnoDB;

CREATE TABLE order_seblak (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id      INT UNSIGNED NOT NULL,
  level_pedas   TINYINT UNSIGNED NOT NULL,
  kuah_id       INT UNSIGNED NOT NULL,
  harga_level   INT UNSIGNED NOT NULL DEFAULT 0,
  harga_kuah    INT UNSIGNED NOT NULL DEFAULT 0,
  subtotal      INT UNSIGNED NOT NULL DEFAULT 0,
  catatan       VARCHAR(255) NULL,
  CONSTRAINT fk_os_order FOREIGN KEY (order_id)    REFERENCES orders(id)       ON DELETE CASCADE,
  CONSTRAINT fk_os_level FOREIGN KEY (level_pedas) REFERENCES level_pedas(level),
  CONSTRAINT fk_os_kuah  FOREIGN KEY (kuah_id)     REFERENCES kuah(id)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_seblak_id  INT UNSIGNED NOT NULL,
  topping_id       INT UNSIGNED NOT NULL,
  nama_topping     VARCHAR(100) NOT NULL,       -- salinan nama saat dipesan
  harga_satuan     INT UNSIGNED NOT NULL,       -- salinan harga saat dipesan
  jumlah           TINYINT UNSIGNED NOT NULL DEFAULT 1,
  CONSTRAINT fk_oi_seblak  FOREIGN KEY (order_seblak_id) REFERENCES order_seblak(id) ON DELETE CASCADE,
  CONSTRAINT fk_oi_topping FOREIGN KEY (topping_id)      REFERENCES toppings(id),
  INDEX idx_oi_topping (topping_id)
) ENGINE=InnoDB;

-- Riwayat perubahan status (untuk fitur "Lacak Pesanan")
CREATE TABLE riwayat_status (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id  INT UNSIGNED NOT NULL,
  status    VARCHAR(20) NOT NULL,
  waktu     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rs_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  INDEX idx_rs_order (order_id)
) ENGINE=InnoDB;

-- =====================================================
-- 5. RESEP FAVORIT
-- =====================================================
CREATE TABLE favorit (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  nama_resep   VARCHAR(100) NOT NULL,
  level_pedas  TINYINT UNSIGNED NOT NULL,
  kuah_id      INT UNSIGNED NOT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_fav_user  FOREIGN KEY (user_id)     REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_fav_level FOREIGN KEY (level_pedas) REFERENCES level_pedas(level),
  CONSTRAINT fk_fav_kuah  FOREIGN KEY (kuah_id)     REFERENCES kuah(id)
) ENGINE=InnoDB;

CREATE TABLE favorit_items (
  favorit_id  INT UNSIGNED NOT NULL,
  topping_id  INT UNSIGNED NOT NULL,
  jumlah      TINYINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (favorit_id, topping_id),
  CONSTRAINT fk_fi_fav     FOREIGN KEY (favorit_id) REFERENCES favorit(id)   ON DELETE CASCADE,
  CONSTRAINT fk_fi_topping FOREIGN KEY (topping_id) REFERENCES toppings(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 6. PENGATURAN KEDAI (jam buka, ongkir, dll.)
-- =====================================================
CREATE TABLE pengaturan (
  kunci  VARCHAR(50) PRIMARY KEY,
  nilai  VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- =====================================================
-- 7. TRIGGER
-- =====================================================
DELIMITER $$

-- Stok topping berkurang otomatis saat dipesan
CREATE TRIGGER trg_order_items_ai
AFTER INSERT ON order_items
FOR EACH ROW
BEGIN
  UPDATE toppings SET stok = stok - NEW.jumlah WHERE id = NEW.topping_id;
END$$

-- Catat status awal pesanan
CREATE TRIGGER trg_orders_ai
AFTER INSERT ON orders
FOR EACH ROW
BEGIN
  INSERT INTO riwayat_status (order_id, status) VALUES (NEW.id, NEW.status);
END$$

-- Catat setiap perubahan status pesanan
CREATE TRIGGER trg_orders_au
AFTER UPDATE ON orders
FOR EACH ROW
BEGIN
  IF NEW.status <> OLD.status THEN
    INSERT INTO riwayat_status (order_id, status) VALUES (NEW.id, NEW.status);
  END IF;
END$$

DELIMITER ;

-- =====================================================
-- 8. VIEW UNTUK LAPORAN ADMIN
-- =====================================================
CREATE VIEW v_laporan_harian AS
SELECT
  DATE(created_at)  AS tanggal,
  COUNT(*)          AS jumlah_pesanan,
  SUM(total)        AS total_penjualan
FROM orders
WHERE status <> 'dibatalkan'
GROUP BY DATE(created_at);

CREATE VIEW v_topping_terlaris AS
SELECT
  oi.topping_id,
  oi.nama_topping,
  SUM(oi.jumlah)                  AS total_terjual,
  SUM(oi.jumlah * oi.harga_satuan) AS total_pendapatan
FROM order_items oi
JOIN order_seblak os ON os.id = oi.order_seblak_id
JOIN orders o        ON o.id  = os.order_id
WHERE o.status <> 'dibatalkan'
GROUP BY oi.topping_id, oi.nama_topping
ORDER BY total_terjual DESC;

-- =====================================================
-- 9. DATA AWAL (CONTOH, silakan ubah nama dan harga)
-- =====================================================
INSERT INTO kategori (nama, tipe_pilihan, urutan) VALUES
  ('Dasar',  'satu',   1),
  ('Protein','banyak', 2),
  ('Sayur',  'banyak', 3),
  ('Lainnya','banyak', 4);

INSERT INTO toppings (kategori_id, nama, harga, stok) VALUES
  (1, 'Kerupuk',   4000, 100),
  (1, 'Makaroni',  4000, 100),
  (1, 'Mie',       5000, 100),
  (1, 'Bihun',     5000, 100),
  (2, 'Sosis',     2000, 80),
  (2, 'Bakso',     2000, 80),
  (2, 'Ceker',     3000, 50),
  (2, 'Telur',     3000, 60),
  (2, 'Dumpling',  3000, 50),
  (3, 'Sawi',      1000, 60),
  (3, 'Jamur',     2000, 40),
  (4, 'Tahu',      1000, 60);

INSERT INTO kuah (nama, harga_tambahan) VALUES
  ('Kencur', 0),
  ('Cikur',  0),
  ('Nyemek', 0),
  ('Kering', 0);

INSERT INTO level_pedas (level, nama, harga_tambahan) VALUES
  (0, 'Tidak pedas', 0),
  (1, 'Level 1',     0),
  (2, 'Level 2',     0),
  (3, 'Level 3',     0),
  (4, 'Level 4',     0),
  (5, 'Level 5',     0);

INSERT INTO paket (nama, deskripsi, level_pedas, kuah_id, harga) VALUES
  ('Paket Hemat',  'Kerupuk, telur, sosis',          2, 1, 12000),
  ('Paket Komplit','Mie, bakso, ceker, telur',       3, 1, 22000);

INSERT INTO paket_items (paket_id, topping_id, jumlah) VALUES
  (1, 1, 1), (1, 8, 1), (1, 5, 1),
  (2, 3, 1), (2, 6, 1), (2, 7, 1), (2, 8, 1);

INSERT INTO pengaturan (kunci, nilai) VALUES
  ('nama_kedai',   'Seblak Prasmanan'),
  ('jam_buka',     '10:00'),
  ('jam_tutup',    '21:00'),
  ('ongkir_flat',  '5000'),
  ('nama_bank',    'BCA'),
  ('no_rekening',  '1234567890'),
  ('atas_nama',    'Seblak Prasmanan'),
  ('maks_pesanan_per_jam', '15');

-- Akun admin awal. Ganti nilai password dengan hasil PHP:
--   echo password_hash('PasswordKuat123', PASSWORD_DEFAULT);
INSERT INTO users (nama, no_hp, email, password, role) VALUES
  ('Admin', '08xxxxxxxxxx', 'admin@seblak.test', 'GANTI_DENGAN_HASH', 'admin');

-- =====================================================
-- 10. CONTOH QUERY YANG AKAN DIPAKAI APLIKASI
-- =====================================================
-- Daftar menu aktif untuk Seblak Builder:
--   SELECT t.id, k.nama AS kategori, t.nama, t.harga
--   FROM toppings t JOIN kategori k ON k.id = t.kategori_id
--   WHERE t.aktif = 1 AND t.stok > 0 ORDER BY k.urutan, t.nama;
--
-- Lacak pesanan:
--   SELECT status, waktu FROM riwayat_status
--   WHERE order_id = (SELECT id FROM orders WHERE kode_pesanan = 'SB-0042')
--   ORDER BY waktu;
--
-- Laporan: SELECT * FROM v_laporan_harian ORDER BY tanggal DESC;
-- Topping terlaris: SELECT * FROM v_topping_terlaris LIMIT 5;
