<?php
require_once __DIR__ . '/../layout.php';
need('pelanggan');

$o = q("SELECT t.*,COALESCE(u.nama,'(pelanggan dihapus)') nama,u.telp FROM transaksi t LEFT JOIN users u ON u.id=t.user_id WHERE t.id=? AND t.user_id=?", [(int)($_GET['id'] ?? 0), $_SESSION['u']['id']])->fetch();
if (!$o){ flash('err','Struk tidak ditemukan.'); header('Location: transaksi.php'); exit; }

$items   = q("SELECT * FROM transaksi_item WHERE transaksi_id=?", [$o['id']])->fetchAll();
$reviewed = array_flip(array_column(q("SELECT item_id FROM ulasan WHERE transaksi_id=?", [$o['id']])->fetchAll(), 'item_id'));
$rf      = q("SELECT * FROM refund WHERE transaksi_id=? ORDER BY id DESC LIMIT 1", [$o['id']])->fetch();
[$bolehRefund, $alasanRefund] = refund_status_order($o);

head('Detail Pesanan', 'pesanan');

/* ---------- Struk HTML ---------- */
ob_start(); ?>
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
<?php $struk = ob_get_clean();
?>
<p class="mb-2 noprint"><a class="gh-see" href="transaksi.php"><i class="bi bi-arrow-left"></i> Riwayat pesanan</a></p>
<h2 class="gh-h noprint"><i class="bi bi-receipt"></i> Detail Pesanan <?= noTrx($o['id']) ?> <?= badge_status($o['status']) ?></h2>

<div class="gh-two-s">
    <div><?= $struk ?>
        <div class="mt-3 noprint"><button onclick="window.print()" class="gh-btn sm"><i class="bi bi-printer"></i> Cetak struk</button></div>
    </div>

    <div class="noprint" style="display:grid;gap:16px;align-content:start">

        <!-- Pengambilan / pembayaran -->
        <div class="gh-card">
            <h3 class="gh-h" style="font-size:16px"><i class="bi bi-truck"></i> Pengambilan &amp; Pembayaran</h3>
            <dl class="gh-kv mb-3">
                <dt>Pengambilan</dt><dd><?= e($o['metode_ambil']) ?></dd>
                <dt>Pembayaran</dt><dd><?= e($o['metode_bayar']) ?> <?= badge_bayar($o['status_bayar']) ?></dd>
            </dl>
            <?php if ($o['metode_ambil'] === 'Take Away' && !in_array($o['status'], ['Selesai', 'Dibatalkan'])): ?>
                <div class="gh-note n-info mb-2"><i class="bi bi-shop"></i><div>Ambil pesanan di <b><?= e(cfg('alamat')) ?></b>, jam <?= jam_fmt(cfg('jam_buka', '06:30')) ?>–<?= jam_fmt(cfg('jam_tutup', '22:00')) ?> WIB.
                    <?= $o['metode_bayar'] === 'Tunai' ? 'Bayar <b>tunai</b> saat pengambilan.' : '' ?></div></div>
            <?php elseif ($o['metode_ambil'] === 'Diantar' && !in_array($o['status'], ['Selesai', 'Dibatalkan'])): ?>
                <div class="gh-note n-info mb-2"><i class="bi bi-bicycle"></i><div>Pesanan diantar dengan <b>becak</b> (gratis ongkir) ke: <?= e($o['alamat']) ?>
                <?php if ($o['metode_bayar'] === 'Tunai'): ?> — Bayar <b>tunai</b> saat barang sampai di lokasi.<?php endif; ?></div></div>
            <?php endif; ?>
            <?php if ($o['metode_bayar'] === 'QRIS' && $o['status_bayar'] !== 'Lunas' && $o['status'] !== 'Dibatalkan'): ?>
                <a class="gh-btn" href="bayar.php?id=<?= $o['id'] ?>"><i class="bi bi-qr-code"></i> <?= $o['bukti_bayar'] ? 'Lihat Status Pembayaran' : 'Bayar dengan QRIS' ?></a>
            <?php endif; ?>
        </div>

        <!-- Ulasan -->
        <div class="gh-card">
            <h3 class="gh-h" style="font-size:16px"><i class="bi bi-chat-square-text"></i> Ulasan Produk</h3>
            <?php if ($o['status'] !== 'Selesai'): ?>
                <p class="text-secondary small mb-0">Ulasan dapat ditulis setelah pesanan berstatus <b>Selesai</b>, dengan melampirkan foto dokumentasi barang.</p>
            <?php else: ?>
                <?php foreach ($items as $i): ?>
                    <div class="row2 py-2" style="display:flex;justify-content:space-between;align-items:center;gap:10px;border-bottom:1px solid #f0f1f5">
                        <span><?= e($i['nama']) ?> <small class="text-secondary">x<?= $i['qty'] ?> <?= e(sat($i)) ?></small></span>
                        <?php if (isset($reviewed[$i['id']])): ?>
                            <span class="gh-badge b-green"><i class="bi bi-check2"></i> Sudah diulas</span>
                        <?php else: ?>
                            <a class="gh-btn sm" href="ulasan.php?item=<?= $i['id'] ?>">Tulis Ulasan</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Refund -->
        <div class="gh-card">
            <h3 class="gh-h" style="font-size:16px"><i class="bi bi-arrow-counterclockwise"></i> Pengembalian Dana (Refund)</h3>
            <?php if ($rf): ?>
                <div class="row2" style="display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-bottom:1px solid #f0f1f5">
                    <span>Status</span>
                    <span><?= badge_refund($rf['status']) ?></span>
                </div>
                <div class="row2" style="display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-bottom:1px solid #f0f1f5">
                    <span>Pengembalian</span>
                    <span><?= rp($rf['jumlah']) ?></span>
                </div>
                <?php if ($rf['catatan_admin']): ?>
                <div class="row2" style="display:flex;justify-content:space-between;gap:12px;padding:8px 0">
                    <span>Catatan admin</span>
                    <span><?= e($rf['catatan_admin']) ?></span>
                </div>
                <?php endif; ?>
                <a class="gh-btn sm mt-2" href="refund.php">Lihat semua refund</a>
            <?php elseif ($bolehRefund): ?>
                <p class="text-secondary small">Barang bermasalah (rusak, kadaluarsa, tidak sesuai)? Ajukan refund dengan foto bukti.</p>
                <a class="gh-btn" href="refund.php?trx=<?= $o['id'] ?>">Ajukan Refund</a>
            <?php else: ?>
                <p class="text-secondary small mb-0"><?= e($alasanRefund) ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php foot(); ?>
