<?php
/* Kompres sekali jalan: mengecilkan semua foto produk & bukti yang ada di server hosting.
   Caranya: unggah file ini ke folder utama project → buka lewat browser sekali
   (login admin) → baca hasilnya → SETELAH ITU HAPUS FILE INI dari hosting. */
require __DIR__ . '/config.php';
need('admin');

header('Content-Type: text/plain; charset=utf-8');
$folders = [__DIR__ . '/assets/foto-produk', __DIR__ . '/assets/uploads'];
$sebelum = $sesudah = 0; $n = 0;
foreach ($folders as $dir) {
    if (!is_dir($dir)) continue;
    foreach (glob("$dir/*.{jpg,jpeg,png,webp}", GLOB_BRACE) as $f) {
        $s0 = filesize($f); $n++;
        optimasi_gambar($f, 900, 80);
        clearstatcache();
        $s1 = filesize($f);
        $sebelum += $s0; $sesudah += $s1;
        echo basename($f) . "\t" . round($s0/1024) . " KB -> " . round($s1/1024) . " KB\n";
    }
}
echo "\nTotal {$n} gambar: " . round($sebelum/1048576,2) . " MB -> " . round($sesudah/1048576,2) . " MB\n";
echo "SELESAI. Sekarang hapus file _kompres-foto.php ini dari server hosting.\n";
