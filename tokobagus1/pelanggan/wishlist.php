<?php
/* Fitur wishlist sudah tidak dipakai (tidak ada menu & tabelnya).
   File ini dipertahankan agar bookmark/link lama tidak fatal error. */
require_once __DIR__ . '/../layout.php';
need('pelanggan');
flash('info', 'Fitur wishlist tidak tersedia. Silakan cari produk di katalog.');
header('Location: katalog.php');
exit;
