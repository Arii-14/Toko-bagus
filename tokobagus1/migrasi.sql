-- ============================================================
-- MIGRASI untuk database tokobagus YANG SUDAH ADA (data tidak dihapus)
-- Jalankan di phpMyAdmin > pilih database tokobagus > tab SQL > tempel > Go
-- Butuh MariaDB (bawaan XAMPP). Aman dijalankan berulang kali.
-- ============================================================
USE tokobagus;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS email VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS foto VARCHAR(150) NULL,
  ADD COLUMN IF NOT EXISTS pw_plain VARCHAR(100) NULL;

ALTER TABLE transaksi
  MODIFY status ENUM('Menunggu','Diproses','Siap Diambil','Dikirim','Selesai','Dibatalkan') DEFAULT 'Menunggu',
  ADD COLUMN IF NOT EXISTS metode_ambil ENUM('Take Away','Diantar') NOT NULL DEFAULT 'Take Away',
  ADD COLUMN IF NOT EXISTS metode_bayar ENUM('Tunai','QRIS') NOT NULL DEFAULT 'Tunai',
  ADD COLUMN IF NOT EXISTS status_bayar ENUM('Belum Dibayar','Lunas') NOT NULL DEFAULT 'Belum Dibayar',
  ADD COLUMN IF NOT EXISTS ongkir INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS catatan VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS bukti_bayar VARCHAR(150) NULL,
  ADD COLUMN IF NOT EXISTS tgl_selesai TIMESTAMP NULL DEFAULT NULL;

CREATE TABLE IF NOT EXISTS ulasan(
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, produk_id INT NOT NULL,
  transaksi_id INT NOT NULL, item_id INT NOT NULL UNIQUE,
  kondisi ENUM('Layak digunakan','Tidak layak digunakan') NOT NULL DEFAULT 'Layak digunakan',
  isi TEXT, foto TEXT NOT NULL, tgl TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(produk_id));

CREATE TABLE IF NOT EXISTS refund(
  id INT AUTO_INCREMENT PRIMARY KEY, transaksi_id INT NOT NULL, user_id INT NOT NULL,
  alasan VARCHAR(255) NOT NULL, detail TEXT, foto TEXT NOT NULL, jumlah INT NOT NULL DEFAULT 0,
  status ENUM('Diajukan','Disetujui','Ditolak','Dana Dikembalikan') NOT NULL DEFAULT 'Diajukan',
  catatan_admin VARCHAR(255) NULL, tgl TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  tgl_proses TIMESTAMP NULL DEFAULT NULL, INDEX(transaksi_id));

CREATE TABLE IF NOT EXISTS refund_item(
  id INT AUTO_INCREMENT PRIMARY KEY, refund_id INT NOT NULL, item_id INT NOT NULL,
  nama VARCHAR(120), harga INT, qty INT, INDEX(refund_id));

INSERT IGNORE INTO pengaturan VALUES
 ('status_toko','Buka'),('jam_buka','06:30'),('jam_tutup','22:00'),
 ('min_antar_qty','20'),('refund_hari','3'),('qris_gambar','');
UPDATE pengaturan SET v='Medan Percut, Kec. Percut Sei Tuan, Sumatera Utara'
 WHERE k='alamat' AND v='Medan, Sumatera Utara';

-- Foto produk (file sudah disalin ke assets/foto-*.jpg). Aman dijalankan ulang.
UPDATE produk SET gambar='foto-indomie-soto-medan.jpg' WHERE nama='Indomie Soto Medan' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-indomie-kari-ayam.jpg' WHERE nama='Indomie Kari Ayam' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-indomie-goreng.jpg' WHERE nama='Indomie Goreng' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-indomie-ayam-geprek.jpg' WHERE nama='Indomie Ayam Geprek' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-100-goreng.jpg' WHERE nama='100 Goreng' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-100-soto.jpg' WHERE nama='100 Soto' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-ekonomi-kuah.jpg' WHERE nama='Ekonomi Kuah' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-ekonomi-goreng.jpg' WHERE nama='Ekonomi Goreng' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-indomie-kuah.jpg' WHERE nama='Indomie Kuah' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-gm-16.jpg' WHERE nama='GM 16' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-gm-12.jpg' WHERE nama='GM 12' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-gp.jpg' WHERE nama='GP' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-magnum.jpg' WHERE nama='MAGNUM' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-marlboro-20.jpg' WHERE nama='MARLBORO 20' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-marlboro-12.jpg' WHERE nama='MARLBORO 12' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-galan-12.jpg' WHERE nama='GALAN 12' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-galan-10.jpg' WHERE nama='GALAN 10' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-gajah-baru.jpg' WHERE nama='GAJAH BARU' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-mansion-h.jpg' WHERE nama='MANSION H' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-mansion-k.jpg' WHERE nama='MANSION K' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-insta-merah.jpg' WHERE nama='INSTA MERAH' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-harmoni.jpg' WHERE nama='HARMONI' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-3vo.jpg' WHERE nama='3VO' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-baby-happy-ukuran-m.jpg' WHERE nama='Baby Happy ukuran M' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-baby-happy-ukuran-l.jpg' WHERE nama='Baby Happy ukuran L' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-baby-happy-ukuran-s.jpg' WHERE nama='Baby Happy ukuran S' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-baby-happy-ukuran-xl.jpg' WHERE nama='Baby Happy ukuran XL' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-cherami.jpg' WHERE nama='Cherami' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-bosco.jpg' WHERE nama='BOSCO' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-mangnum-kretek.jpg' WHERE nama='MANGNUM KRETEK' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-club-x.jpg' WHERE nama='CLUB X' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-dunhill-p.jpg' WHERE nama='DUNHILL P' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-chief.jpg' WHERE nama='CHIEF' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-djalu.jpg' WHERE nama='DJALU' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-cherami.jpg' WHERE nama='Cheriami' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-gm-16.jpg' WHERE nama='Gudang Garam Merah 16' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-gm-12.jpg' WHERE nama='Gudang Garam Merah 12' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-magnum.jpg' WHERE nama='Magnum Filter' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-mangnum-kretek.jpg' WHERE nama='Magnum Kretek' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-dunhill-p.jpg' WHERE nama='Dunhill Putih' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-mansion-h.jpg' WHERE nama='MANSION Hitam' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-mansion-k.jpg' WHERE nama='Mansion Kuning' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-gp.jpg' WHERE nama='Gudang Garam Filter' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-100-goreng.jpg' WHERE nama='Mie Goreng Gaga 100' AND (gambar IS NULL OR gambar='');
UPDATE produk SET gambar='foto-100-soto.jpg' WHERE nama='Mie Kuah Soto Gaga 100' AND (gambar IS NULL OR gambar='');
