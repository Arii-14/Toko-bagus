<?php
require_once __DIR__ . '/../layout.php';
need('pelanggan');

/* =========================================================
   PELANGGAN: ajukan & lihat refund
   ========================================================= */
$uid = $_SESSION['u']['id'];
$trx = (int)($_GET['trx'] ?? $_POST['trx'] ?? 0);
$o = $items = null;
$err = '';

if ($trx) {
    $o = q("SELECT * FROM transaksi WHERE id=? AND user_id=?", [$trx, $uid])->fetch();
    if (!$o) { header('Location: refund.php'); exit; }
    [$boleh, $alasanTolak] = refund_status_order($o);
    $items = q("SELECT * FROM transaksi_item WHERE transaksi_id=?", [$trx])->fetchAll();
    $batal = $o['status'] === 'Dibatalkan';

    if ($boleh && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $alasan = trim($_POST['alasan'] ?? '');
        $detail = mb_substr(trim($_POST['detail'] ?? ''), 0, 1000);
        $pilih = [];
        $jumlah = 0;

        if ($batal) {
            $alasan = 'Pesanan dibatalkan';
            $jumlah = (int)$o['total'];
        } else {
            foreach ($items as $i) {
                $n = (int)($_POST['qty'][$i['id']] ?? 0);
                $n = max(0, min($n, (int)$i['qty']));
                if ($n > 0) { $pilih[] = [$i, $n]; $jumlah += $n * $i['harga']; }
            }
        }

        $foto = simpan_foto('foto', 'refund', $err, 3);
        if (!$err) {
            if ($alasan === '') $err = 'Pilih alasan refund.';
            elseif (!$batal && !$pilih) $err = 'Pilih minimal satu barang yang ingin direfund.';
            elseif (!$batal && !$foto) $err = 'Foto bukti barang wajib dilampirkan.';
        }
        if (!$err) {
            try {
                $pdo->beginTransaction();
                q("INSERT INTO refund(transaksi_id,user_id,alasan,detail,foto,jumlah) VALUES(?,?,?,?,?,?)",
                  [$trx, $uid, $alasan, $detail, implode(',', $foto), $jumlah]);
                $rid = $pdo->lastInsertId();
                foreach ($pilih as [$i, $n]) {
                    q("INSERT INTO refund_item(refund_id,item_id,nama,harga,qty) VALUES(?,?,?,?,?)", [$rid, $i['id'], $i['nama'], $i['harga'], $n]);
                }
                $pdo->commit();
            } catch (Exception $_ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                // duplikat: batasan UNIQUE(transaksi_id) menolak pengajuan kedua
                $err = ($_ex->getCode()==='23000' || str_contains((string)$_ex->getMessage(),'1062'))
                    ? 'Pengajuan refund untuk pesanan ini sudah ada.'
                    : 'Gagal menyimpan pengajuan, silakan coba lagi.';
            }
        }
        if (!$err) {
            flash('ok', 'Pengajuan refund terkirim. Admin akan memeriksa bukti Anda.');
            header('Location: refund.php');
            exit;
        }
    }
}

head('Pengembalian Dana', 'refund');

/* ---------- Form pengajuan ---------- */
if ($o):
?>
<p class="mb-2"><a class="gh-see" href="struk.php?id=<?= $trx ?>"><i class="bi bi-arrow-left"></i> Detail pesanan</a></p>
<h2 class="gh-h"><i class="bi bi-arrow-counterclockwise"></i> Ajukan Refund · <?= noTrx($trx) ?></h2>
<?php if ($err) echo '<div class="gh-note n-err"><i class="bi bi-exclamation-circle"></i><div>' . e($err) . '</div></div>'; ?>

<?php if (!$boleh): ?>
    <div class="gh-card gh-empty"><i class="bi bi-info-circle"></i><?= e($alasanTolak) ?></div>
<?php else: ?>
<form method="post" enctype="multipart/form-data" class="gh-card" style="max-width:720px"><?= csrf_field() ?>
    <input type="hidden" name="trx" value="<?= $trx ?>">

    <?php if ($batal): ?>
        <div class="gh-note n-info"><i class="bi bi-info-circle"></i><div>Pesanan ini dibatalkan dan sudah dibayar. Dana sebesar <b><?= rp($o['total']) ?></b> akan dikembalikan.</div></div>
    <?php else: ?>
        <label class="gh-lbl" style="margin-top:0">Barang yang direfund</label>
        <table class="gh-table">
            <tr><th>Produk</th><th class="t-r">Harga</th><th class="t-c">Jumlah refund</th></tr>
            <?php foreach ($items as $i): ?>
            <tr>
                <td><?= e($i['nama']) ?> <small class="text-secondary">(dibeli <?= $i['qty'] ?> <?= e(sat($i)) ?>)</small></td>
                <td class="t-r"><?= rp($i['harga']) ?></td>
                <td class="t-c"><input type="number" name="qty[<?= $i['id'] ?>]" class="gh-input" style="width:80px;text-align:center;display:inline-block" min="0" max="<?= (int)$i['qty'] ?>" value="<?= (int)($_POST['qty'][$i['id']] ?? 0) ?>"></td>
            </tr>
            <?php endforeach; ?>
        </table>

        <label class="gh-lbl">Alasan</label>
        <select name="alasan" class="gh-select" required>
            <option value="">— pilih alasan —</option>
            <?php foreach (['Barang rusak / cacat', 'Barang kadaluarsa', 'Barang tidak sesuai pesanan', 'Jumlah barang kurang', 'Lainnya'] as $a): ?>
                <option <?= ($_POST['alasan'] ?? '') === $a ? 'selected' : '' ?>><?= $a ?></option>
            <?php endforeach; ?>
        </select>

        <label class="gh-lbl">Keterangan</label>
        <textarea name="detail" class="gh-ta" rows="3" placeholder="Jelaskan kondisi barang"><?= e($_POST['detail'] ?? '') ?></textarea>

        <label class="gh-lbl">Foto bukti barang (maks. 3 foto, wajib)</label>
        <input type="file" name="foto[]" class="gh-input" accept="image/*" multiple required>
    <?php endif; ?>

    <p class="small text-secondary mt-3 mb-2">Dana dikembalikan ke metode bayar awal: <b><?= $o['metode_bayar'] === 'Tunai' ? 'tunai di toko' : 'transfer / e-wallet (admin akan menghubungi Anda)' ?></b>.</p>
    <button class="gh-btn"><i class="bi bi-send"></i> Kirim Pengajuan</button>
</form>
<?php endif; ?>

<?php
/* ---------- Daftar refund ---------- */
else:
    $list = q("SELECT * FROM refund WHERE user_id=? ORDER BY id DESC", [$uid])->fetchAll();
?>
<h2 class="gh-h"><i class="bi bi-arrow-counterclockwise"></i> Pengembalian Dana</h2>
<div class="gh-note n-info"><i class="bi bi-info-circle"></i><div>Refund diajukan dari halaman <a href="transaksi.php" class="fw-bold">detail pesanan</a> yang sudah <b>Selesai</b> (maksimal <?= max(1, (int)cfg('refund_hari', 3)) ?> hari setelah selesai), dengan foto bukti barang.</div></div>

<?php if (!$list): ?>
    <div class="gh-card gh-empty"><i class="bi bi-arrow-counterclockwise"></i>Belum ada pengajuan refund.</div>
<?php else: ?>
<div class="gh-card" style="padding:8px 14px"><div class="gh-scroll"><table class="gh-table">
    <tr><th>No</th><th>Pesanan</th><th>Alasan</th><th class="t-r">Jumlah</th><th>Status</th><th>Catatan admin</th><th>Aksi</th></tr>
    <?php foreach ($list as $r): ?>
    <tr>
        <td>#R<?= $r['id'] ?><br><small class="text-secondary"><?= tgl_id($r['tgl']) ?></small></td>
        <td><a href="struk.php?id=<?= $r['transaksi_id'] ?>" class="gh-see"><?= noTrx($r['transaksi_id']) ?></a></td>
        <td><?= e($r['alasan']) ?></td>
        <td class="t-r"><?= rp($r['jumlah']) ?></td>
        <td><?= badge_refund($r['status']) ?></td>
        <td><small><?= e($r['catatan_admin'] ?: '-') ?></small></td>
        <td>
            <a class="gh-btn sm" href="refund_pesan.php?id=<?= $r['id'] ?>"><i class="bi bi-chat-dots"></i> Pesan</a>
        </td>
    </tr>
    <?php endforeach; ?>
</table></div></div>
<?php endif; ?>
<?php endif; ?>

<?php foot(); ?>
