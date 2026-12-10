<?php
/* Endpoint ringan untuk polling percakapan refund.
   Mengembalikan JSON agar halaman pelanggan & admin bisa memperbarui
   pesan tanpa reload penuh. Nama file sengaja tanpa kata "chat". */
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$role = (string)($_SESSION['u']['role'] ?? '');
$uid  = (int)($_SESSION['u']['id'] ?? 0);
$rid  = (int)($_GET['id'] ?? 0);

if ($uid <= 0 || !in_array($role, ['pelanggan', 'admin'], true) || $rid <= 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'unauthorized']);
    exit;
}

/* Pelanggan hanya boleh membaca refund miliknya; admin boleh semua. */
if ($role === 'pelanggan') {
    $refund = q("SELECT id FROM refund WHERE id=? AND user_id=?", [$rid, $uid])->fetch();
} else {
    $refund = q("SELECT id FROM refund WHERE id=?", [$rid])->fetch();
}
if (!$refund) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'forbidden']);
    exit;
}

$rows = refund_pesan_ambil($rid);
$out  = [];
foreach ($rows as $c) {
    $out[] = [
        'role'  => (string)$c['role'],
        'pesan' => (string)$c['pesan'],
        'tgl'   => tgl_id($c['tgl']) . ' WIB',
    ];
}

echo json_encode(['ok' => true, 'messages' => $out], JSON_UNESCAPED_UNICODE);
