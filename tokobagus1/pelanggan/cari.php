<?php
/* Pencarian produk (JSON) untuk kolom cari otomatis */
require_once __DIR__ . '/../layout.php';
need('pelanggan');
header('Content-Type: application/json; charset=utf-8');
$qs = trim($_GET['q'] ?? '');
if ($qs === '') { echo '[]'; exit; }
$like = '%' . str_replace(['%', '_'], ['\%', '\_'], $qs) . '%';
$rows = q("SELECT id,nama,kategori,harga_jual,stok,gambar FROM produk
           WHERE stok>0 AND (nama LIKE ? OR kategori LIKE ?)
           ORDER BY (nama LIKE ?) DESC, nama LIMIT 20", [$like, $like, $qs . '%'])->fetchAll();
$out = [];
foreach ($rows as $p) {
    $out[] = [
        'id'       => (int)$p['id'],
        'nama'     => $p['nama'],
        'kategori' => $p['kategori'],
        'harga'    => rp($p['harga_jual']),
        'stok'     => (int)$p['stok'],
        'img'      => img($p),
    ];
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
