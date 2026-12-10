<?php
require_once __DIR__ . '/../layout.php';
need('admin');

$o = q("SELECT t.*,COALESCE(u.nama,'(pelanggan dihapus)') nama,u.telp FROM transaksi t LEFT JOIN users u ON u.id=t.user_id WHERE t.id=?", [(int)($_GET['id'] ?? 0)])->fetch();
if (!$o) die('Struk tidak ditemukan');

$items = q("SELECT * FROM transaksi_item WHERE transaksi_id=?", [$o['id']])->fetchAll();

head('Detail Pesanan');
?>
<div class="mx-auto" style="max-width:440px">
    <div class="gh-card gh-struk">
        <div class="text-center"><h5 class="mb-0 fw-bold"><?= e(cfg('nama_toko')) ?></h5><small><?= e(cfg('alamat')) ?></small></div>
        <hr>
        <small>
            No: <?= noTrx($o['id']) ?><br>
            Tgl: <?= tgl_id($o['tgl']) ?><br>
            Pelanggan: <?= e($o['nama']) ?><br>
            Pengambilan: <b><?= e($o['metode_ambil']) ?></b><?= $o['metode_ambil'] === 'Diantar' ? ' (becak, gratis ongkir)<br>Alamat: ' . e($o['alamat']) : '' ?><br>
            Pembayaran: <b><?= e($o['metode_bayar']) ?></b> — <?= e($o['status_bayar']) ?><br>
            Status: <?= e($o['status']) ?>
            <?php if ($o['catatan']): ?><br>Catatan: <?= e($o['catatan']) ?><?php endif; ?>
        </small>
        <hr>
        <?php foreach ($items as $i): ?>
            <div class="row2"><span><?= e($i['nama']) ?><br><small><?= $i['qty'] ?> <?= e(sat($i)) ?> x <?= rp($i['harga']) ?></small></span><span><?= rp($i['qty'] * $i['harga']) ?></span></div>
        <?php endforeach; ?>
        <hr>
        <div class="row2"><span>Ongkos kirim</span><span><?= $o['metode_ambil'] === 'Diantar' ? 'Gratis' : '–' ?></span></div>
        <div class="row2 fw-bold mt-1"><span>TOTAL</span><span><?= rp($o['total']) ?></span></div>
        <p class="text-center small mt-3 mb-0">Terima kasih telah berbelanja!</p>
    </div>
</div>
<div class="text-center mt-3 noprint">
    <button onclick="window.print()" class="btn btn-m">Cetak</button>
    <a href="transaksi.php" class="btn btn-outline-secondary">Kembali</a>
</div>
<?php foot(); ?>
