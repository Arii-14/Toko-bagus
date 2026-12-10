# Panduan Hosting Toko Bagus

Aplikasi ini siap di-hosting. Yang Anda perlukan: hosting PHP 8.x + MySQL
(cPanel/shared hosting seperti niagahoster, hostinger, dst, atau VPS).

## Langkah cepat (cPanel)

1. **Upload file** — buat `zip` seluruh isi folder `tokobagus` (termasuk `database.sql`
   dan folder `assets/` berikut foto-foto produk), lalu upload ke:
   - `public_html` → toko di alamat utama (`contohdomain.com`), atau
   - `public_html/tokobagus/` → toko di `contohdomain.com/tokobagus`.
   Klik kanan → Extract di File Manager cPanel.

2. **Buat database** — cPanel → *MySQL Databases*:
   - Buat database (mis. `tokosaya_db`).
   - Buat user + password (mis. `tokosaya_user`), lalu *Add user to database*,
     centang ALL PRIVILEGES.

3. **Import data** — cPanel → *phpMyAdmin* → pilih database di langkah 2 →
   tab **Import** → pilih file `database.sql` dari komputer → Import.
   (Isinya sudah lengkap: struktur tabel + data produk/kategori/pengaturan/akun.)

4. **Sambungkan aplikasi** — edit `koneksi.php` (file khusus kredensial):
   ```php
   $db_host = 'sqlXXX.infinityfree.com'; // InfinityFree: BUKAN "localhost"!
   $db_name = 'if0_XXXXXXX_tokobagus';
   $db_user = 'if0_XXXXXXX';
   $db_pass = 'PASSWORD_ANDA';
   ```
   Salin keempat nilai ini dari dash InfinityFree → *MySQL Databases*
   (buat database dulu di sana, lalu import `database.sql` lewat phpMyAdmin
   InfinityFree). Untuk cPanel lain umumnya `$db_host='localhost'`. Selesai.

5. **Uji buka** `https://contohdomain.com` (atau folder sub-foldernya).
   - Admin: `https://contohdomain.com/pemilik.php`
   - Bila halaman kosong/error 500: cek *Set File Permission* — folder
     `assets/` (dan subfolder `assets/uploads`, `assets/foto-produk`) harus
     dapat ditulis (permission 755 biasanya cukup; kalau upload gagal, coba 775).

6. **Kompres foto lama (sekali saja)** — login sebagai admin di hosting, buka
   `https://contohdomain.com/_kompres-foto.php` sekali, tunggu selesai,
   lalu **hapus file `_kompres-foto.php` dari hosting**. Ini mengecilkan
   ukuran foto produk lama agar halaman cepat di HP ( hemat kuota disk).

## Catatan penting

- **Batas upload foto**: kode menerima foto sampai 4 MB. `.htaccess` bawaan
  sudah menaikkan `upload_max_filesize` ke 6M; jika hosting Anda memakai
  LiteSpeed/FastCGI yang mengabaikannya, naikkan juga lewat cPanel →
  *MultiPHP INI Editor* (`upload_max_filesize = 6M`, `post_max_size = 12M`),
  atau pastikan foto di-upload sudah terkompresi (≤2 MB).

- **HTTPS**: minta SSL gratis dari hosting (cPanel → SSL/TLS / AutoSSL) agar
  browser modern tidak memblokir fitur (kamera, dsb).
- **Keamanan artistik**: file `.php` secara publik hanya dieksekusi, isinya tidak bisa dibaca langsung oleh pengunjung — jadi kredensial di `config.php` tidak bocor. Yang berisiko: jangan gunakan password MySQL yang sama dengan akun lain, dan tulis password DB yang kuat.
- **Password admin** tersimpan aman (hash). Kolom `pw_plain` (lihat password
  pelanggan secara polos di halaman User) hanya fitur internal — jika Anda ingin
  lebih aman, hilangkan fitur ini nanti.
- **Jangan memakai kata `chat` pada nama file/folder** di InfinityFree/iFastNet.
  Hosting memblokir URL yang mengandung kata tersebut dan menampilkan
  **403 Forbidden**. Karena itu percakapan refund memakai
  `pelanggan/refund_pesan.php` dan parameter `?pesan=`.
  Jangan hapus `pelanggan/refund_pesan_isi.php` — file itu yang membuat pesan
  baru muncul otomatis (polling) di sisi pelanggan maupun admin.
- **Foto bukti refund/ulasan/bayar**: aplikasi otomatis mencari file di
  `assets/uploads/` walau data lama tersimpan sebagai `uploads/xxx.jpg`,
  `assets/uploads/xxx.jpg`, atau hanya `xxx.jpg`. Bila file memang sudah
  terhapus di hosting, halaman menampilkan kotak "Foto tidak ditemukan"
  (bukan ikon gambar rusak). Pastikan folder `assets/uploads/` ada dan
  berisi file fotonya; `.htaccess` di folder itu hanya memblokir file PHP.
- **Zona waktu**: aplikasi memakai WIB (Asia/Jakarta). `config.php` memaksa
  sesi MySQL ke `+07:00` agar jam pesan/transaksi tidak mengikuti UTC server
  hosting. Tidak perlu diubah lagi.
- Jika pindah domain: tidak perlu mengubah apa pun — aplikasi memakai path/URL
  relatif, bukan `localhost` hardcode (kecuali kredensial DB di `config.php`).
