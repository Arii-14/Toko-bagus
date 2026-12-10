<?php
/* ============================================================
   koneksi.php — SATU TEMPAT mengisi kredensial database
   (dirancang untuk InfinityFree, juga cocok untuk cPanel lain)

   Cara mendapat datanya di InfinityFree:
   1. Login https://dash.infinityfree.com → pilih akun hosting.
   2. Menu "MySQL Databases" → buat database baru.
   3. Di daftar database tekan "Admin" (phpMyAdmin) — atau salin:
      - Host MySQL      : contoh  sql123.infinityfree.com
        (PENTING: InfinityFree memang BUKAN "localhost"!)
      - Nama database   : contoh  if0_12345678_tokobagus
      - Nama user MySQL : contoh  if0_12345678
        (user & database punya prefix akun yang sama)
      - Password        : password yang Anda buat saat buat database
   4. Import database.sql lewat phpMyAdmin InfinityFree.
   5. Isi 4 baris di bawah ini → simpan → buka situs.
   ============================================================ */

$db_host = 'sql204.infinityfree.com';   // ganti: host MySQL dari dash InfinityFree
$db_name = 'if0_43291953_db_toko';     // ganti: nama database (harus diimport dulu dari database.sql)
$db_user = 'if0_43291953';               // ganti: username MySQL
$db_pass = 'Ari14042006';             // ganti: password MySQL

/* ---- Jangan berubah di bawah sini ---- */
/* Jika masih placeholder, pakai XAMPP lokal supaya situs tetap bisa dijalankan
   di komputer sendiri sampai Anda mengisi data InfinityFree di atas. */
if ($db_host==='sqlXXX.infinityfree.com') { $db_host='localhost'; $db_name='tokobagus'; $db_user='root'; $db_pass=''; }

