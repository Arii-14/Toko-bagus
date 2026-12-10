<?php
/* Aksi cepat pelanggan: tambah ke keranjang */
require_once __DIR__ . '/../layout.php';
need('pelanggan');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: dashboard.php'); exit; }

$back = aman_back($_POST['back'] ?? '', 'dashboard.php');
$id   = (int)($_POST['id'] ?? 0);
$act  = $_POST['act'] ?? '';

/* ---------- Pesan lagi: isi keranjang dari riwayat pesanan ---------- */
if ($act === 'ulang') {
    $trx = (int)($_POST['trx'] ?? 0);
    $masuk = 0;
    $lewat = [];
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) $_SESSION['cart'] = [];
    $o = q("SELECT * FROM transaksi WHERE id=? AND user_id=?", [$trx, $_SESSION['u']['id']])->fetch();
    if (!$o) {
        flash('err', 'Pesanan tidak ditemukan.');
    } elseif ($o['status'] !== 'Selesai') {
        flash('err', 'Pesan lagi hanya bisa dilakukan untuk pesanan berstatus Selesai.');
    } else {
        $items = q("SELECT i.produk_id,i.nama,i.qty,p.stok FROM transaksi_item i LEFT JOIN produk p ON p.id=i.produk_id WHERE i.transaksi_id=? ORDER BY i.id", [$trx])->fetchAll();
        foreach ($items as $it) {
            $pid = (int)($it['produk_id'] ?? 0);
            if ($pid < 1 || $it['stok'] === null || (int)$it['stok'] < 1) {
                $lewat[] = $it['nama'];
                continue;
            }
            $sdh = (int)($_SESSION['cart'][$pid] ?? 0);
            $_SESSION['cart'][$pid] = min((int)$it['stok'], $sdh + max(1, (int)$it['qty']));
            $masuk++;
        }
        if ($masuk > 0) {
            flash('ok', 'Item dari pesanan <b>' . noTrx($trx) . '</b> dimasukkan ke keranjang.');
        }
        if ($lewat) {
            flash('info', 'Stok habis / produk tidak tersedia: <b>' . e(implode(', ', $lewat)) . '</b>.');
        }
        if ($masuk < 1) {
            flash('err', 'Tidak ada item yang bisa dipesan ulang saat ini.');
            header('Location: ' . $back);
            exit;
        }
    }
    header('Location: ' . ($masuk > 0 ? 'kasir.php' : $back));
    exit;
}

$p    = q("SELECT * FROM produk WHERE id=?", [$id])->fetch();

if (!$p) {
    flash('err', 'Produk tidak ditemukan.');
}
elseif ($act === 'add') {
    $qty = max(1, (int)($_POST['qty'] ?? 1));
    $sdh = (int)($_SESSION['cart'][$id] ?? 0);
    if ($p['stok'] < 1) {
        flash('err', e($p['nama']) . ' sedang habis.');
    } else {
        $baru = min($p['stok'], $sdh + $qty);
        $_SESSION['cart'][$id] = $baru;
        if ($sdh + $qty > $p['stok']) {
            flash('info', 'Jumlah <b>' . e($p['nama']) . '</b> di keranjang disesuaikan dengan stok tersedia (' . $p['stok'] . ' ' . e(sat($p)) . ').');
        } else {
            flash('ok', '<b>' . e($p['nama']) . '</b> (' . $qty . ' ' . e(sat($p)) . ') masuk keranjang.');
        }
    }
    header('Location: kasir.php');
    exit;
}

header('Location: ' . $back);
exit;
