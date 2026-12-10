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

## Hak Akses Sesuai Role

Sistem membagi pengguna ke dalam **3 tingkat akses** yang dikontrol melalui sesi (`$_SESSION['u']['role']`) dan fungsi penjaga di `config.php` (`sudah_login()`, `butuh_login()`, `need($roles)`, dan `aman_tujuan()`):

| Role | Akses Halaman / Endpoint | Hak Akses & Batasan |
| --- | --- | --- |
| **Tamu / Pengunjung (Belum Login)** | `index.php`, `login.php`, `pemilik.php` | Melihat beranda publik, status buka/tutup toko, produk terlaris, dan daftar kategori. Jika mengklik aksi belanja/kategori/detail produk, `butuh_login()` mengarahkan ke `login.php?perlu_login=1` dan menyimpan tujuan di `$_SESSION['kembali']`. Tidak dapat mengakses folder `pelanggan/` maupun `admin/`. |
| **Pelanggan (`role = 'pelanggan'`)** | Seluruh halaman di `pelanggan/*`, `logout.php` | Mengakses dashboard pelanggan, katalog, pencarian, detail produk, keranjang (`$_SESSION['cart']`), checkout, upload bukti bayar QRIS, pantau pesanan, cetak struk, pesan lagi, ulasan, pengajuan refund & chat refund, serta kelola profil/password (`akun.php`). Diblokir dari `admin/*` (diarahkan kembali ke `pelanggan/dashboard.php` oleh `need('pelanggan')`). |
| **Admin / Pemilik Toko (`role = 'admin'`)** | Seluruh halaman di `admin/*`, `logout.php` | Mengakses dashboard admin, notifikasi real-time (`notif_isi.php`), CRUD produk & kategori, manajemen stok, verifikasi pembayaran & ubah status pesanan, persetujuan refund & chat refund, kelola/hapus akun pelanggan, lihat ulasan, laporan penjualan & cetak A4 / reset data, serta pengaturan toko/QRIS/akun admin. Diblokir dari `pelanggan/*` (diarahkan kembali ke `admin/index.php` oleh `need('admin')`). |

---

## Tech Stack

| Komponen | Teknologi |
| --- | --- |
| **Backend** | PHP 8.x (Native, PDO, Session Auth, CSRF Protection, GD Image Optimization/WebP) |
| **Database** | MySQL / MariaDB (`database.sql` mendukung auto-import saat tabel kosong) |
| **Frontend** | HTML5, CSS3, JavaScript Vanilla, Bootstrap 5.3 & Bootstrap Icons (CDN) |
| **Web Server** | Apache (`.htaccess` untuk batas upload & cache gambar) |

---

## Detail Teknis Arsitektur

1. **Bootstrap & Konfigurasi Terpusat (`config.php` + `koneksi.php`)**
   - Setiap halaman memuat `config.php` yang mengatur zona waktu `Asia/Jakarta` (WIB) serta menyinkronkan sesi MySQL ke `+07:00`.
   - Koneksi database menggunakan **PDO** (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `utf8mb4`). Jika database belum ada di lokal, `config.php` mencoba membuat database dan melakukan *auto-instalasi* skema dari `database.sql`.
   - Helper `base_url()` dan `asset_url()` mendeteksi path relatif secara otomatis sehingga aplikasi berjalan di root domain maupun subfolder (seperti `/tokobagus1`) dan dari dalam subfolder `admin/` atau `pelanggan/`.
2. **Keamanan & Proteksi Sesi**
   - **CSRF Protection**: Setiap permintaan `POST` divalidasi menggunakan `hash_equals(csrf_token(), $_POST['csrf'])`.
   - **Cookie Sesi**: Dikonfigurasi dengan `httponly = true`, `samesite = 'Lax'`, dan `secure` otomatis saat HTTPS aktif (`gc_maxlifetime` 30 hari).
   - **Anti Open-Redirect**: Fungsi `aman_tujuan()` memvalidasi URL redirect setelah login agar hanya mengarah ke path lokal proyek sesuai role masing-masing.
   - **Prepared Statements & Escaping**: Seluruh kueri SQL memakai `q($sql, $params)` (PDO prepared statement) dan output HTML memakai `e()` (`htmlspecialchars(..., ENT_QUOTES)`).
3. **Integritas Transaksi & Stok**
   - Proses checkout di `pelanggan/kasir.php` memeriksa status jam buka toko (`status_toko()`), aturan minimal antaran (`min_antar()`), serta menggunakan penguncian baris database (`SELECT ... FOR UPDATE` dalam transaksi PDO) untuk mencegah *race condition* stok.
   - Jika transaksi dibatalkan sebelum `Selesai`, atau saat admin menyetujui refund dengan opsi restock, stok produk dikembalikan secara otomatis.
4. **Optimasi Media & Cache Thumbnail**
   - Foto produk yang diunggah admin dioptimasi dan dikonversi ke format **WebP** melalui GD (`optimasi_gambar_webp()`).
   - Tampilan daftar produk menggunakan `img_thumb()` yang mengarah ke `assets/cache/img-cache.php` untuk menghasilkan thumbnail ter-cache di `assets/cache/thumbs/` dengan header `Cache-Control: public, max-age=1 tahun, immutable` dan *cache-busting* `?v=<mtime>`.
5. **Polling Ringan Tanpa WebSocket**
   - Notifikasi pesanan/refund baru pada panel admin diambil secara berkala melalui endpoint `admin/notif_isi.php`.
   - Percakapan refund pelanggan–admin diperbarui melalui endpoint `pelanggan/refund_pesan_isi.php`.
6. **Struktur Skema Database (`database.sql`)**
   - Terdiri dari 10 tabel relasional: `users`, `kategori`, `produk`, `transaksi`, `transaksi_item`, `ulasan`, `refund`, `refund_item`, `refund_chat`, dan `pengaturan`.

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

## Cara Penggunaan per Fitur

### Sisi Pelanggan
1. **Registrasi & Login**: Buka `index.php`, klik **Masuk** untuk belanja. Jika belum punya akun, daftar di `login.php`; jika sudah punya, masuk dengan username/password.
2. **Melihat & Mencari Produk**: Dari `pelanggan/dashboard.php`, pilih kategori (**Rokok**, **Kebersihan**, **Sembako**, **Bayi & Susu**) di `pelanggan/katalog.php` atau gunakan pencarian di `pelanggan/cari.php`. Klik produk untuk melihat detail harga satuan/dus dan stok di `pelanggan/detail.php`.
3. **Kelola Keranjang & Checkout**: Klik **Tambah ke Keranjang**, lalu buka `pelanggan/kasir.php` untuk mengatur jumlah.
   - Jika total item `< 20` produk (dan bukan syarat satuan dus/papan), metode pengambilan otomatis **Take Away**.
   - Jika `≥ 20` produk, pelanggan dapat memilih **Take Away** atau **Diantar** (wajib mengisi alamat lengkap).
   - Pilih metode pembayaran (**Tunai** atau **QRIS**), isi jam pengambilan (opsional), lalu klik **Proses Checkout**.
4. **Pembayaran QRIS**: Untuk pembayaran QRIS, buka `pelanggan/bayar.php`, pindai/unduh kode QRIS toko, lalu unggah bukti transfer agar dikonfirmasi oleh admin.
5. **Pantau Pesanan, Struk & Pesan Lagi**: Cek status pesanan di `pelanggan/transaksi.php` hingga berstatus `Selesai`. Setelah selesai, pelanggan dapat mencetak struk (`pelanggan/struk.php`) atau memesan ulang item dari pesanan tersebut.
6. **Beri Ulasan**: Pada pesanan yang telah selesai, buka `pelanggan/ulasan.php`, pilih kondisi barang (`Layak digunakan` / `Tidak layak digunakan`), unggah dokumentasi bukti, dan tulis ulasan.
7. **Ajukan Refund & Chat**: Buka detail pesanan di `pelanggan/transaksi.php`, klik **Ajukan Refund** (`pelanggan/refund.php`), pilih alasan refund, isi keterangan kondisi barang, dan unggah foto bukti. Setelah diajukan/disetujui, gunakan menu **Chat** (`pelanggan/refund_pesan.php`) untuk mengirim nomor rekening / e-wallet pengembalian dana ke admin.

### Sisi Admin (Pemilik Toko)
1. **Login Admin**: Buka `pemilik.php`, masukkan username dan password admin untuk masuk ke `admin/index.php`.
2. **Kelola Produk & Kategori**: Tambah, ubah, atau cari produk beserta harga jual satuan/dus, stok, foto, dan kategori di `admin/produk.php`. Tambah kategori baru di `admin/kategori.php`.
3. **Kelola Stok**: Pantau daftar stok dan peringatan stok menipis di `admin/stok.php`, cari produk, lalu perbarui jumlah stok.
4. **Kelola Pesanan & Konfirmasi Pembayaran**: Buka `admin/transaksi.php` untuk memeriksa bukti bayar QRIS, mengubah status pembayaran (`Lunas` / `Belum Bayar`), memperbarui status pesanan (`Menunggu` → `Diproses` → `Siap Diambil` / `Dikirim` → `Selesai`), serta mencetak struk (`admin/struk.php`).
5. **Kelola Pelanggan**: Lihat data akun pelanggan dan hapus data jika diperlukan di `admin/user.php`.
6. **Kelola Refund**: Periksa produk, alasan, dan foto bukti refund di `admin/refund.php`, lalu **Setujui** atau **Tolak** pengajuan serta komunikasikan pengembalian dana lewat chat.
7. **Lihat Ulasan**: Baca ulasan dan detail kondisi barang dari pelanggan di `admin/ulasan.php`.
8. **Laporan Penjualan**: Lihat ringkasan jumlah transaksi, total penjualan, refund, penjualan bersih (harian, bulanan, tahunan), produk terlaris, cetak laporan A4, atau reset data laporan di `admin/laporan.php`.
9. **Pengaturan Toko**: Atur informasi toko (nama, no. WA admin, alamat), operasional & layanan (status buka/tutup, jam buka/tutup, minimal pesanan antar, batas hari refund), upload foto QRIS, dan ubah data akun admin di `admin/pengaturan.php`.

---

## UML Use Case Diagram (Sistem Toko Bagus)

Diagram berikut menggambarkan interaksi dua aktor (**Pelanggan** dan **Admin (pemilik toko)**) dengan fungsi-fungsi di dalam **Sistem Toko Bagus**:

```mermaid
flowchart LR
    P(("Pelanggan"))
    A(("Admin\n(pemilik toko)"))

    subgraph STB ["Sistem Toko Bagus"]
        direction TB
        subgraph UCP ["Use Case Pelanggan"]
            direction TB
            UC1(["Daftar dan login"])
            UC2(["Lihat produk"])
            UC3(["Kelola keranjang"])
            UC4(["Checkout"])
            UC5(["Unggah bukti bayar"])
            UC6(["Pantau pesanan"])
            UC7(["Cetak struk"])
            UC8(["Beri ulasan"])
            UC9(["Ajukan refund"])
        end

        subgraph UCA ["Use Case Admin"]
            direction TB
            UA1(["Login admin"])
            UA2(["Kelola produk"])
            UA3(["Kelola kategori"])
            UA4(["Kelola stok"])
            UA5(["Kelola pesanan"])
            UA6(["Konfirmasi pembayaran"])
            UA7(["Kelola refund"])
            UA8(["Kelola pelanggan"])
            UA9(["Lihat ulasan"])
            UA10(["Laporan penjualan"])
            UA11(["Pengaturan toko"])
        end
    end

    P --- UC1
    P --- UC2
    P --- UC3
    P --- UC4
    P --- UC5
    P --- UC6
    P --- UC7
    P --- UC8
    P --- UC9

    UA1 --- A
    UA2 --- A
    UA3 --- A
    UA4 --- A
    UA5 --- A
    UA6 --- A
    UA7 --- A
    UA8 --- A
    UA9 --- A
    UA10 --- A
    UA11 --- A
```

| Aktor | Jumlah Use Case | Daftar Use Case |
| --- | --- | --- |
| **Pelanggan** | 9 | Daftar dan login, Lihat produk, Kelola keranjang, Checkout, Unggah bukti bayar, Pantau pesanan, Cetak struk, Beri ulasan, Ajukan refund |
| **Admin (pemilik toko)** | 11 | Login admin, Kelola produk, Kelola kategori, Kelola stok, Kelola pesanan, Konfirmasi pembayaran, Kelola refund, Kelola pelanggan, Lihat ulasan, Laporan penjualan, Pengaturan toko |

---

## Flowchart Sistem

### A. Flowchart Pelanggan

```mermaid
flowchart TD
    S(["Mulai"]) --> P1["Buka Website Toko Grosir"]
    P1 --> P2["Beranda<br/>(Menampilkan banyak produk yang bisa dibeli)"]
    P2 --> I1[/"Klik Masuk untuk Belanja"/]
    I1 --> P3["Menu Login"]
    P3 --> D1{"Sudah punya akun?"}
    D1 -- "Tidak" --> P4["Daftar Akun Pelanggan"]
    P4 --> P5["Login dengan Akun"]
    D1 -- "Ya" --> P5
    P5 --> P6["Dashboard Pelanggan"]
    P6 --> P7["Menu Kategori<br/>• Rokok<br/>• Kebersihan<br/>• Sembako<br/>• Bayi & Susu"]
    P7 --> I2[/"Pilih Kategori yang Dibutuhkan"/]
    I2 --> P8["Menu Produk<br/>(Pilih Produk)"]
    P8 --> I3[/"Klik Tambah ke Keranjang"/]
    I3 --> P9["Menu Keranjang<br/>(Atur Jumlah Produk)"]
    P9 --> D2{"Jumlah produk dalam keranjang?"}
    D2 -- "< 20 produk" --> P10["Otomatis Take Away"]
    D2 -- "≥ 20 produk" --> D3{"Pilih metode pengambilan?"}
    D3 -- "Diantar" --> P11["Masukkan Alamat Lengkap"]
    D3 -- "Take Away" --> P12["Pilih Pembayaran<br/>(Tunai / QRIS)"]
    P10 --> P12
    P11 --> P12
    P12 --> I4[/"Isi Jam Pengambilan (Opsional)"/]
    I4 --> P13["Klik Proses Checkout"]

    P13 --> P14["Menu Pesanan<br/>(Lihat Detail Pesanan)"]
    P14 --> P15["Klik Kirim Bukti Bayar"]
    P15 --> I5[/"Unggah Bukti Bayar<br/>(Jika Diperlukan)"/]
    I5 --> P16["Admin Konfirmasi Pembayaran"]
    P16 --> P17["Pantau Status Pesanan"]
    P17 --> D4{"Status pesanan selesai?"}
    D4 -- "Tidak" --> P17
    D4 -- "Ya" --> P18["Menu Pesanan<br/>(Pilih Fitur)"]
    P18 --> D5{"Pilih Tindakan?"}

    D5 --> C1["Klik Cetak Struk"]
    C1 --> I6[/"Struk Tercetak"/]
    I6 --> L1["Logout"]

    D5 --> U1["Beri Ulasan"]
    U1 --> U2["Klik Menu Ulasan"]
    U2 --> U3["Pilih kondisi barang<br/>• Layak digunakan<br/>• Tidak layak digunakan"]
    U3 --> U4["Masukkan dokumentasi bukti"]
    U4 --> U5["Tulis ulasan Anda"]
    U5 --> L1

    D5 --> R1["Ajukan Refund"]
    R1 --> R2["Buka Menu Pesanan, lalu klik Detail Pesanan"]
    R2 --> R3["Klik tombol Ajukan Refund"]
    R3 --> R4["Pilih Alasan Refund<br/>• Barang rusak atau cacat<br/>• Barang kedaluwarsa<br/>• Barang tidak sesuai pesanan<br/>• Jumlah barang kurang<br/>• Lainnya"]
    R4 --> R5["Isi Keterangan<br/>(jelaskan kondisi barang)"]
    R5 --> I7[/"Unggah file bukti foto barang"/]
    I7 --> R6["Klik Kirim Pengajuan"]
    R6 --> R7["Admin menyetujui pengajuan"]
    R7 --> R8["Buka Detail Refund, klik aksi Chat"]
    R8 --> R9["Pelanggan chat admin:<br/>kirim no. rekening / no. e-wallet untuk pengembalian dana"]
    R9 --> L1

    L1 --> E(["Selesai"])
```

### B. Flowchart Admin (Pemilik Toko)

#### 1. Alur Awal: Beranda Toko
```mermaid
flowchart TD
    S(["Mulai"]) --> A1["Masuk ke web toko bagus"]
    A1 --> A2["Halaman Beranda<br/>(terdapat produk, status buka/tutup, tombol Masuk)"]
    A2 --> D1{"Klik tombol Masuk?"}
    D1 -- "Ya" --> E1(["Lanjut ke Halaman Login"])
    D1 -- "Tidak" --> A3["Tetap di halaman beranda"]
```

#### 2. Alur Login
```mermaid
flowchart TD
    L1["Masuk ke halaman login"] --> L2[/"Pilih akun<br/>(pelanggan / pemilik toko)"/]
    L2 --> L3["Pilih Pemilik Toko"]
    L3 --> L4[/"Isi username dan password"/]
    L4 --> L5["Klik Login"]
    L5 --> D1{"Username & password benar?"}
    D1 -- "Ya" --> L6["Masuk ke Dashboard Admin<br/>(pemilik toko)"]
    D1 -- "Tidak" --> D2{"Lupa Password?"}
    D2 -- "Ya" --> L7["Akan diarahkan ke nomor WA pemilik toko<br/>(untuk menanyakan password)"]
    L7 --> L4
    D2 -- "Tidak" --> L4
```

#### 3. Dashboard Admin
```mermaid
flowchart TD
    DA["Dashboard Admin"] <--> M1["1. Menu Produk"]
    DA <--> M2["2. Menu Kategori"]
    DA <--> M3["3. Menu Stok"]
    DA <--> M4["4. Menu Pesanan"]
    DA <--> M5["5. Menu Pelanggan"]
    DA <--> M6["6. Menu Refund"]
    DA <--> M7["7. Menu Ulasan"]
    DA <--> M8["8. Menu Laporan"]
    DA <--> M9["9. Menu Pengaturan"]
    DA <--> LG["Logout"]
    LG --> D1{"Semua kegiatan selesai?"}
    D1 -- "Tidak" --> DA
    D1 -- "Ya" --> E(["Selesai"])
```

#### 4. 1. Menu Produk
```mermaid
flowchart TD
    P1["Klik menu Produk"] --> P2["Tampil daftar produk<br/>(nama, harga jual satuan, harga jual per dus, stok, pemasukan, foto, kategori)"]
    P2 --> D1{"Tambah produk?"}
    D1 -- "Ya" --> I1[/"Isi data produk (lengkap)"/]
    I1 --> P3["Simpan"]
    P3 --> E(["Kembali ke Dashboard Admin"])
    D1 -- "Tidak" --> P4["Pencarian produk"]
    P4 --> P5["Cari produk untuk tambah stok"]
    P5 --> E
```

#### 5. 2. Menu Kategori
```mermaid
flowchart TD
    K1["Klik menu Kategori"] --> K2["Tampil daftar kategori<br/>(berisi: Bayi & Susu, Kebersihan, Rokok, Sembako)"]
    K2 --> D1{"Tambah kategori?"}
    D1 -- "Ya" --> I1[/"Isi nama kategori"/]
    I1 --> K3["Klik Tambah"]
    K3 --> K4["Kategori otomatis bertambah"]
    K4 --> E(["Kembali ke Dashboard Admin"])
    D1 -- "Tidak" --> E
```

#### 6. 3. Menu Stok
```mermaid
flowchart TD
    ST1["Klik menu Stok"] --> ST2["Tampil daftar produk dan jumlah stok"]
    ST2 --> D1{"Stok menipis?"}
    D1 -- "Ya" --> ST3["Peringatan stok menipis"]
    ST3 --> ST4["Tambah stok (jika perlu)"]
    ST4 --> ST5["Simpan"]
    ST5 --> E(["Kembali ke Dashboard Admin"])
    D1 -- "Tidak" --> ST6["Search produk"]
    ST6 --> ST7["Cari produk"]
    ST7 --> E
```

#### 7. 4. Menu Pesanan
```mermaid
flowchart TD
    PS1["Klik menu Pesanan"] --> PS2["Tampil daftar transaksi pelanggan"]
    PS2 --> PS3["Cek status pembayaran<br/>(sudah/belum)"]
    PS3 --> PS4["Ubah status pesanan<br/>(Menunggu, Diproses, Siap Ambil, Dikirim, Selesai)"]
    PS4 --> PS5["Cetak struk"]
    PS5 --> PS6["Ubah status pembayaran<br/>(jika sudah bayar → Selesai, jika belum → Belum Bayar)"]
    PS6 --> E(["Kembali ke Dashboard Admin"])
```

#### 8. 5. Menu Pelanggan
```mermaid
flowchart TD
    PL1["Klik menu Pelanggan"] --> PL2["Tampil data pelanggan<br/>(nama, username, password, no. telepon, alamat)"]
    PL2 --> D1{"Hapus data?"}
    D1 -- "Ya" --> PL3["Klik hapus"]
    PL3 --> PL4["Data terhapus"]
    PL4 --> E(["Kembali ke Dashboard Admin"])
    D1 -- "Tidak" --> E
```

#### 9. 6. Menu Refund
```mermaid
flowchart TD
    RF1["Klik menu Refund"] --> RF2["Tampil produk yang direfund pelanggan"]
    RF2 --> RF3["Cek semua data<br/>(produk, alasan, bukti)"]
    RF3 --> D1{"Sesuai?"}
    D1 -- "Ya" --> RF4["Setujui refund"]
    D1 -- "Tidak" --> RF5["Tolak refund"]
    RF4 --> E(["Kembali ke Dashboard Admin"])
    RF5 --> E
```

#### 10. 7. Menu Ulasan
```mermaid
flowchart TD
    UL1["Klik menu Ulasan"] --> UL2["Tampil ulasan pelanggan"]
    UL2 --> UL3["Lihat detail ulasan"]
    UL3 --> E(["Kembali ke Dashboard Admin"])
```

#### 11. 8. Menu Laporan
```mermaid
flowchart TD
    LP1["Klik menu Laporan"] --> LP2["Laporan Penjualan"]
    LP1 --> LP3["Produk Terlaris"]
    LP1 --> LP4["Cetak Laporan"]
    LP1 --> LP5["Reset"]
    LP1 --> LP6["Riset"]

    LP2 --> LP2D["• Jumlah transaksi<br/>• Total penjualan<br/>• Refund<br/>• Penjualan bersih<br/>• Penjualan per hari<br/>• Penjualan per bulan<br/>• Penjualan per tahun"]
    LP3 --> LP3D["• Lihat produk terlaris<br/>• Data produk terlaris"]
    LP4 --> LP4D["• Klik cetak<br/>• File laporan dicetak"]
    LP5 --> LP5D["• Hapus semua data"]
    LP6 --> LP6D["• Menghapus semua data"]

    LP2D --> E(["Kembali ke Dashboard Admin"])
    LP3D --> E
    LP4D --> E
    LP5D --> E
    LP6D --> E
```

#### 12. 9. Menu Pengaturan
```mermaid
flowchart TD
    PG1["Klik menu Pengaturan"] --> PG2["Informasi Toko"]
    PG1 --> PG3["Operasional & Layanan"]
    PG1 --> PG4["Pembayaran QRIS"]
    PG1 --> PG5["Kelola Admin"]

    PG2 --> PG2D["• Nama toko<br/>• No. WA admin<br/>• Alamat toko"]
    PG3 --> PG3D["• Status toko (buka/tutup)<br/>• Jam buka<br/>• Jam tutup<br/>• Minimal pesanan (antar)<br/>• Batas refund (berapa hari)"]
    PG4 --> PG4D["• Pilih file<br/>• (upload foto QRIS)"]
    PG5 --> PG5D["• Edit nama pemilik<br/>• Edit username<br/>• Edit password<br/>• Klik simpan perubahan"]

    PG2D --> E(["Kembali ke Dashboard Admin"])
    PG3D --> E
    PG4D --> E
    PG5D --> E
```

---

## Menjalankan di Lokal (XAMPP)

1. Salin folder proyek ke `htdocs/tokobagus1` (atau sesuai folder web server).
2. Sesuaikan kredensial database pada `koneksi.php` (untuk lokal default XAMPP biasanya host `localhost`, user `root`, password kosong, database `tokobagus`).
3. Jalankan Apache & MySQL, lalu buka di browser — `config.php` akan otomatis membuat tabel dari `database.sql` jika database masih kosong (atau import manual `database.sql` lewat phpMyAdmin).
4. Untuk deploy ke hosting (cPanel / InfinityFree), ikuti panduan di [Panduan-hosting.md](Panduan-hosting.md).
