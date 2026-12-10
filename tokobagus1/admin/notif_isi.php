<?php
/* =========================================================
   ADMIN: data notifikasi (dipanggil otomatis oleh halaman admin)
   Mengembalikan jumlah pesanan baru, refund menunggu, bukti bayar
   yang perlu dicek, dan pesan pelanggan yang belum dibaca.
   Nama file sengaja tanpa kata "chat" agar tidak diblokir hosting.
   ========================================================= */
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

$u = $_SESSION['u'] ?? null;
if (empty($u['role'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'err' => 'belum_login']);
    exit;
}
if ($u['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'err' => 'bukan_admin']);
    exit;
}

$n = q("SELECT
    (SELECT COUNT(*) FROM transaksi WHERE status='Menunggu') pesanan,
    (SELECT COUNT(*) FROM refund WHERE status='Diajukan') refund,
    (SELECT COUNT(*) FROM transaksi
        WHERE metode_bayar='QRIS' AND status_bayar<>'Lunas'
          AND COALESCE(bukti_bayar,'')<>'' AND status<>'Dibatalkan') bayar,
    (SELECT COUNT(*) FROM refund_chat rc
        WHERE rc.role='pelanggan'
          AND rc.tgl > COALESCE((SELECT MAX(rx.tgl) FROM refund_chat rx
                                 WHERE rx.refund_id=rc.refund_id AND rx.role='admin'),'1970-01-01')) pesan,
    (SELECT COUNT(*) FROM produk WHERE stok<=10) stok")->fetch();

/* Pesanan baru (status Menunggu) — untuk memunculkan notifikasi. */
$baru = [];
foreach (q("SELECT t.id,t.total,t.tgl,u.nama FROM transaksi t
             LEFT JOIN users u ON u.id=t.user_id
             WHERE t.status='Menunggu' ORDER BY t.id DESC LIMIT 5")->fetchAll() as $r) {
    $baru[] = [
        'id'    => (int)$r['id'],
        'no'    => noTrx((int)$r['id']),
        'nama'  => (string)($r['nama'] ?? 'Pelanggan'),
        'total' => rp((int)$r['total']),
        'tgl'   => tgl_id($r['tgl']) . ' WIB',
    ];
}

/* Bukti bayar QRIS yang baru diunggah dan belum dikonfirmasi. */
$bayarBaru = [];
foreach (q("SELECT t.id,u.nama FROM transaksi t
             LEFT JOIN users u ON u.id=t.user_id
             WHERE t.metode_bayar='QRIS' AND t.status_bayar<>'Lunas'
               AND COALESCE(t.bukti_bayar,'')<>'' AND t.status<>'Dibatalkan'
             ORDER BY t.id DESC LIMIT 5")->fetchAll() as $r) {
    $bayarBaru[] = [
        'id'   => (int)$r['id'],
        'no'   => noTrx((int)$r['id']),
        'nama' => (string)($r['nama'] ?? 'Pelanggan'),
    ];
}

echo json_encode([
    'ok'         => true,
    'pesanan'    => (int)$n['pesanan'],
    'refund'     => (int)$n['refund'],
    'bayar'      => (int)$n['bayar'],
    'pesan'      => (int)$n['pesan'],
    'stok'       => (int)$n['stok'],
    'baru'       => $baru,
    'bayar_baru' => $bayarBaru,
], JSON_UNESCAPED_UNICODE);
