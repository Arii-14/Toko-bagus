<?php
require_once __DIR__ . '/../layout.php';
need('pelanggan');

/* =========================================================
   PELANGGAN: Riwayat Pesanan (desain L1)
   ========================================================= */
$rs = q("SELECT * FROM transaksi WHERE user_id=? ORDER BY id DESC", [$_SESSION['u']['id']])->fetchAll();
head('Pesanan Saya', 'pesanan');
?>
<h2 class="gh-h"><i class="bi bi-receipt"></i> Riwayat Pesanan</h2>

<?php if (!$rs): ?>
    <div class="gh-card gh-empty"><i class="bi bi-receipt"></i>Belum ada pesanan.<br><a class="gh-btn sm mt-3" href="katalog.php">Mulai belanja</a></div>
<?php else: ?>
<div class="gh-card" style="padding:8px 14px">
<div class="gh-scroll">
<table class="gh-table">
    <tr><th>No</th><th>Tanggal</th><th>Item</th><th class="t-r" style="width:140px">Total</th><th>Pengambilan</th><th>Status</th><th class="t-c" style="width:250px;padding-right:12px">Aksi</th></tr>
    <?php foreach ($rs as $o):
        $it = q("SELECT nama,qty,satuan FROM transaksi_item WHERE transaksi_id=?", [$o['id']])->fetchAll();
        $n = array_sum(array_column($it, 'qty'));
    ?>
    <tr>
        <td><b><?= noTrx($o['id']) ?></b></td>
        <td><?= tgl_id($o['tgl']) ?></td>
        <td><small class="text-secondary"><?= e($it ? $it[0]['nama'] : '-') ?><?= count($it) > 1 ? ' +' . (count($it) - 1) . ' lainnya' : '' ?> · <?= $n ?> <?= count($it) === 1 ? e($it[0]['satuan'] ?: 'pcs') : 'item' ?></small></td>
        <td class="t-r" style="white-space:nowrap"><?= rp($o['total']) ?></td>
        <td><small><b><?= e($o['metode_ambil']) ?></b><br><?= e($o['metode_bayar']) ?> · <?= e($o['status_bayar']) ?></small></td>
        <td><?= badge_status($o['status']) ?></td>
        <td class="t-c" style="white-space:nowrap;padding-right:12px">
            <div style="display:flex;gap:6px;justify-content:center;flex-wrap:wrap">
                <?php if ($o['status'] === 'Selesai'): ?>
                    <form method="post" action="aksi.php" style="display:inline"><?= csrf_field() ?>
                        <input type="hidden" name="act" value="ulang">
                        <input type="hidden" name="trx" value="<?= $o['id'] ?>">
                        <input type="hidden" name="back" value="transaksi.php">
                        <button class="gh-btn sm" title="Masukkan item pesanan ini ke keranjang"><i class="bi bi-arrow-repeat"></i> Pesan Lagi</button>
                    </form>
                <?php endif; ?>
                <a class="gh-btn ghost sm" href="struk.php?id=<?= $o['id'] ?>">Detail</a>
            </div>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</div>
</div>
<?php endif; ?>

<?php foot(); ?>
