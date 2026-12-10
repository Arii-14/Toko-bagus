# Toko Bagus

Aplikasi web toko sembako dan kebutuhan harian berbasis **PHP Native + MySQL**, lengkap dengan katalog pelanggan, checkout (Take Away / Diantar), pembayaran Tunai & QRIS, manajemen stok, ulasan, refund beserta percakapan, serta laporan penjualan.

---

## Fitur Utama

### Pelanggan
- **Beranda Publik & Katalog** — Lihat produk terlaris dan kategori; login untuk mulai berbelanja, mencari produk, dan melihat detail stok.
- **Keranjang & Checkout** — Atur jumlah item, pilih **Take Away** atau **Diantar** (tersedia saat toko buka dan memenuhi syarat jumlah minimum atau pembelian satuan `dus`/`papan`).
- **Pembayaran Tunai & QRIS** — Upload bukti transfer QRIS langsung dari aplikasi dan unduh gambar QRIS toko.
- **Riwayat, Struk & Pesan Lagi** — Pantau status pesanan, lihat struk, dan masukkan ulang item dari pesanan `Selesai` ke keranjang.
- **Ulasan & Refund** — Beri ulasan kondisi barang serta ajukan refund (dengan foto bukti + percakapan langsung dengan admin) sesuai batas hari yang ditentukan toko.

### Admin / Pemilik
- **Dashboard & Notifikasi** — Ringkasan aktivitas toko dan notifikasi pesanan/refund baru.
- **Manajemen Produk, Kategori & Stok** — Tambah/edit produk (foto otomatis dioptimasi ke WebP), kelola kategori, dan pantau peringatan stok menipis (`<= 10`) atau habis (`0`).
- **Manajemen Transaksi** — Verifikasi bukti bayar QRIS, ubah status pesanan (`Menunggu` → `Diproses` → `Siap Diambil` / `Dikirim` → `Selesai` / `Dibatalkan` dengan pengembalian stok otomatis).
- **Proses Refund & Chat** — Setujui/tolak pengajuan refund, opsi kembalikan stok, ubah status ke `Dana Dikembalikan`, dan balas pesan pelanggan.
- **Data Pelanggan, Ulasan & Laporan** — Kelola akun pelanggan, lihat ulasan, cetak struk/laporan penjualan (harian, bulanan, tahunan), serta atur jam operasional, status toko, QRIS, dan akun admin.

---

## Tech Stack

| Komponen | Teknologi |
| --- | --- |
| **Backend** | PHP 8.x (Native, PDO, Session Auth, CSRF Protection, GD Image Optimization/WebP) |
| **Database** | MySQL / MariaDB (`database.sql` mendukung auto-import saat tabel kosong) |
| **Frontend** | HTML5, CSS3, JavaScript Vanilla, Bootstrap 5.3 & Bootstrap Icons (CDN) |
| **Web Server** | Apache (`.htaccess` untuk batas upload & cache gambar) |

---

## Struktur Proyek

```text
tokobagus1/
├── index.php                 # Beranda publik (produk terlaris, kategori, info toko)
├── login.php                 # Login & registrasi pelanggan
├── pemilik.php               # Pintu masuk login admin (memuat login.php mode admin)
├── logout.php                # Logout sesi pengguna
├── config.php                # Konfigurasi sesi, CSRF, koneksi DB, helper & auto-migrasi
├── koneksi.php               # Kredensial database (lokal / hosting)
├── layout.php                # Template header, sidebar, navbar & footer bersama
├── database.sql              # Struktur tabel & data awal
├── Panduan-hosting.md        # Panduan deploy ke cPanel / InfinityFree
├── .htaccess                 # Pengaturan upload & cache aset
│
├── admin/                    # Halaman khusus role admin
│   ├── index.php             # Entry point dashboard admin
│   ├── admin_dashboard.php   # Ringkasan & statistik admin
│   ├── produk.php            # CRUD produk + upload foto WebP
│   ├── kategori.php          # CRUD kategori produk
│   ├── stok.php              # Manajemen stok & peringatan stok menipis
│   ├── transaksi.php         # Daftar pesanan, verifikasi QRIS & update status
│   ├── refund.php            # Proses pengajuan refund & chat dengan pelanggan
│   ├── ulasan.php            # Daftar ulasan pelanggan
│   ├── user.php              # Data akun pelanggan
│   ├── laporan.php           # Rekap penjualan & cetak laporan A4
│   ├── pengaturan.php        # Pengaturan toko, QRIS, batas refund & admin
│   ├── struk.php             # Struk transaksi versi admin
│   └── notif_isi.php         # Endpoint polling notifikasi admin
│
├── pelanggan/                # Halaman khusus role pelanggan
│   ├── dashboard.php         # Beranda pelanggan setelah login
│   ├── katalog.php           # Daftar produk & filter kategori
│   ├── cari.php              # Pencarian produk
│   ├── detail.php            # Detail produk & tambah ke keranjang
│   ├── aksi.php              # Aksi cepat keranjang & fitur "Pesan Lagi"
│   ├── kasir.php             # Keranjang & checkout pesanan
│   ├── bayar.php             # Halaman QRIS & upload bukti pembayaran
│   ├── transaksi.php         # Riwayat transaksi pelanggan
│   ├── struk.php             # Struk pesanan pelanggan
│   ├── ulasan.php            # Kirim ulasan barang pesanan selesai
│   ├── refund.php            # Ajukan refund pesanan
│   ├── refund_pesan.php      # Halaman percakapan refund
│   ├── refund_pesan_isi.php  # Endpoint polling pesan refund
│   └── akun.php              # Kelola profil & password pelanggan
│
├── assets/                   # CSS, gambar produk, upload bukti & cache thumbnail
└── migrations/               # Script SQL migrasi tambahan
```

---

## Alur Logika Sederhana

### 1. Akses & Autentikasi
```mermaid
flowchart LR
    A["Buka index.php"] --> B{"Sudah Login?"}
    B -- Belum --> C["Lihat Beranda Publik"]
    C -- "Klik Kategori / Belanja" --> D["login.php"]
    C -- "Masuk Pemilik" --> E["pemilik.php"]
    B -- Pelanggan --> F["pelanggan/dashboard.php"]
    B -- Admin --> G["admin/index.php"]
    D -- "Login Sukses" --> F
    E -- "Login Sukses" --> G
```

### 2. Alur Transaksi hingga Refund
```mermaid
flowchart TD
    A["Pelanggan pilih produk"] --> B["Simpan di Session Keranjang"]
    B --> C["Checkout di pelanggan/kasir.php"]
    C -- "Cek jam buka & stok FOR UPDATE" --> D["Buat Transaksi + Kurangi Stok"]
    D -- Tunai --> E["Struk Pesanan: Bayar saat ambil/sampai"]
    D -- QRIS --> F["pelanggan/bayar.php: Upload Bukti"]
    F --> G["Admin verifikasi Lunas di admin/transaksi.php"]
    E --> H["Admin proses: Diproses -> Siap Diambil / Dikirim -> Selesai"]
    G --> H
    H -- "Dibatalkan sebelum Selesai" --> I["Stok otomatis dikembalikan"]
    H -- "Status Selesai" --> J["Pelanggan bisa Ulasan / Pesan Lagi / Ajukan Refund"]
    J -- "Refund Diajukan" --> K["Diskusi via refund_pesan.php & Admin proses status/restock"]
```

---

## Menjalankan di Lokal (XAMPP)

1. Salin folder proyek ke `htdocs/tokobagus1` (atau sesuai folder web server).
2. Sesuaikan kredensial database pada `koneksi.php` (untuk lokal default XAMPP biasanya host `localhost`, user `root`, password kosong, database `tokobagus`).
3. Jalankan Apache & MySQL, lalu buka di browser — `config.php` akan otomatis membuat tabel dari `database.sql` jika database masih kosong (atau import manual `database.sql` lewat phpMyAdmin).
4. Untuk deploy ke hosting (cPanel / InfinityFree), ikuti panduan di [Panduan-hosting.md](Panduan-hosting.md).
