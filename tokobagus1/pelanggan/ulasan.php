<?php
require_once __DIR__ . '/../layout.php';
need('pelanggan');

/* =========================================================
   PELANGGAN: tulis ulasan + foto dokumentasi
   ========================================================= */
$uid = $_SESSION['u']['id'];
$iid = (int)($_GET['item'] ?? $_POST['item'] ?? 0);

/* ---------- MENU: daftar produk yang bisa diulas + riwayat ulasan saya ---------- */
if ($iid <= 0) {
    $perlu = q("SELECT i.id item_id,i.nama,i.qty,i.satuan,i.produk_id,i.transaksi_id,t.tgl,p.gambar
        FROM transaksi_item i JOIN transaksi t ON t.id=i.transaksi_id
        LEFT JOIN produk p ON p.id=i.produk_id LEFT JOIN ulasan l ON l.item_id=i.id
        WHERE t.user_id=? AND t.status='Selesai' AND l.id IS NULL
        ORDER BY t.id DESC LIMIT 20", [$uid])->fetchAll();
    $riwayat = q("SELECT l.*,p.nama pnama,p.gambar FROM ulasan l LEFT JOIN produk p ON p.id=l.produk_id
        WHERE l.user_id=? ORDER BY l.id DESC LIMIT 30", [$uid])->fetchAll();
    head('Ulasan Saya', 'ulasan');
    ?>
    <h2 class="gh-h"><i class="bi bi-chat-square-text"></i> Ulasan Saya</h2>
    <p class="text-secondary small mb-3">Bagikan pengalaman Anda terhadap produk yang dibeli. Ulasan dapat ditulis setelah pesanan berstatus <b>Selesai</b>, dengan melampirkan foto dokumentasi barang.</p>

    <div class="gh-card mb-3">
        <h3 class="gh-h" style="font-size:16px"><i class="bi bi-pencil-square"></i> Perlu Diulas (<?= count($perlu) ?>)</h3>
        <?php if (!$perlu): ?>
            <div class="gh-empty" style="padding:22px"><i class="bi bi-chat-square"></i>Tidak ada produk yang perlu diulas.<br><small>Selesaikan pesanan dulu, lalu tulis ulasan dari halaman ini atau dari detail pesanan.</small></div>
        <?php else: ?>
            <?php foreach ($perlu as $w): ?>
                <div class="d-flex align-items-center gap-3 py-2" style="border-bottom:1px solid #f0f1f5">
                    <img src="<?= img(['gambar' => $w['gambar'] ?? null, 'nama' => $w['nama']]) ?>" alt="" style="width:52px;height:52px;object-fit:cover" class="rounded border">
                    <div class="flex-grow-1" style="min-width:0"><b><?= e($w['nama']) ?></b><br>
                        <small class="text-secondary">Pesanan <?= noTrx($w['transaksi_id']) ?> · <?= (int)$w['qty'] ?> <?= e(sat($w)) ?> · <?= tgl_id($w['tgl']) ?></small></div>
                    <a class="gh-btn sm" href="ulasan.php?item=<?= (int)$w['item_id'] ?>">Tulis Ulasan</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="gh-card">
        <h3 class="gh-h" style="font-size:16px"><i class="bi bi-clock-history"></i> Riwayat Ulasan Saya (<?= count($riwayat) ?>)</h3>
        <?php if (!$riwayat): ?>
            <div class="gh-empty" style="padding:22px"><i class="bi bi-chat-square-heart"></i>Belum ada ulasan.<br><small>Ulasan yang Anda kirim akan tampil di sini dan di halaman produk.</small></div>
        <?php else: ?>
            <?php foreach ($riwayat as $r): ?>
                <div class="d-flex gap-3 py-2" style="border-bottom:1px solid #f0f1f5">
                    <img src="<?= img(['gambar' => $r['gambar'] ?? null, 'nama' => $r['pnama'] ?? $r['nama'] ?? 'Produk']) ?>" alt="" style="width:52px;height:52px;object-fit:cover" class="rounded border">
                    <div style="min-width:0">
                        <b><?= e($r['pnama'] ?? 'Produk dihapus') ?></b>
                        <span class="gh-badge <?= $r['kondisi'] === 'Layak digunakan' ? 'b-green' : 'b-red' ?> ms-1"><?= e($r['kondisi']) ?></span>
                        <small class="text-secondary ms-1"><?= tgl_id($r['tgl']) ?> · <?= noTrx($r['transaksi_id']) ?></small>
                        <?php if (trim($r['isi']) !== ''): ?><div class="mt-1"><?= nl2br(e($r['isi'])) ?></div><?php endif; ?>
                        <div class="gh-photos mt-1">
                            <?php foreach (foto_list($r['foto']) as $f): $fu = e(foto_url($f)); ?>
                                <a href="<?= $fu ?>" target="_blank" rel="noopener"><img src="<?= $fu ?>" alt="Dokumentasi ulasan" loading="lazy" onerror="fotoGagal(this)"></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php foot(); exit;
}

$it = q("SELECT i.*,t.user_id,t.status FROM transaksi_item i JOIN transaksi t ON t.id=i.transaksi_id WHERE i.id=?", [$iid])->fetch();

if (!$it || $it['user_id'] != $uid) { header('Location: transaksi.php'); exit; }
if ($it['status'] !== 'Selesai') { flash('err', 'Ulasan hanya bisa ditulis setelah pesanan berstatus Selesai.'); header('Location: struk.php?id=' . $it['transaksi_id']); exit; }
if (q("SELECT 1 FROM ulasan WHERE item_id=?", [$iid])->fetch()) { flash('info', 'Produk ini sudah Anda ulas.'); header('Location: struk.php?id=' . $it['transaksi_id']); exit; }

$p = q("SELECT * FROM produk WHERE id=?", [$it['produk_id']])->fetch();
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kond = $_POST['kondisi'] ?? '';
    $isi  = mb_substr(trim($_POST['isi'] ?? ''), 0, 1000);
    $foto = simpan_foto('foto', 'ulasan', $err, 3);
    if (!$err) {
        if (!in_array($kond, ['Layak digunakan', 'Tidak layak digunakan'])) $err = 'Pilih kondisi barang.';
        elseif (!$foto) $err = 'Foto dokumentasi barang wajib dilampirkan sebagai bukti.';
    }
    if (!$err) {
        try {
            q("INSERT INTO ulasan(user_id,produk_id,transaksi_id,item_id,kondisi,isi,foto) VALUES(?,?,?,?,?,?,?)",
              [$uid, $it['produk_id'], $it['transaksi_id'], $iid, $kond, $isi, implode(',', $foto)]);
            flash('ok', 'Terima kasih! Ulasan Anda sudah tampil di halaman produk.' . ($kond === 'Tidak layak digunakan' ? ' Jika barang bermasalah, Anda juga bisa <a href="refund.php?trx=' . $it['transaksi_id'] . '" class="fw-bold">mengajukan refund</a>.' : ''));
            header($p ? 'Location: detail.php?id=' . $it['produk_id'] . '#ulasan' : 'Location: struk.php?id=' . $it['transaksi_id']);
            exit;
        } catch (PDOException $ex) {
            $err = 'Ulasan untuk produk ini sudah ada.';
        }
    }
}

head('Tulis Ulasan', 'ulasan');
?>
<p class="mb-2"><a class="gh-see" href="struk.php?id=<?= $it['transaksi_id'] ?>"><i class="bi bi-arrow-left"></i> Detail pesanan</a></p>
<h2 class="gh-h"><i class="bi bi-chat-square-text"></i> Tulis Ulasan</h2>
<?php if ($err) echo '<div class="gh-note n-err"><i class="bi bi-exclamation-circle"></i><div>' . e($err) . '</div></div>'; ?>

<form method="post" enctype="multipart/form-data" class="gh-card" style="max-width:640px"><?= csrf_field() ?>
    <input type="hidden" name="item" value="<?= $iid ?>">
    <div class="gh-cp mb-2">
        <?php if ($p): ?><img src="<?= img($p) ?>" alt=""><?php endif; ?>
        <div><b><?= e($it['nama']) ?></b><br><small class="text-secondary">Pesanan <?= noTrx($it['transaksi_id']) ?> · <?= $it['qty'] ?> <?= e(sat($it)) ?></small></div>
    </div>

    <label class="gh-lbl">Kondisi barang</label>
    <div class="gh-opts">
        <label class="gh-opt"><input type="radio" name="kondisi" value="Layak digunakan" <?= ($_POST['kondisi'] ?? 'Layak digunakan') === 'Layak digunakan' ? 'checked' : '' ?>>
            <i class="bi bi-patch-check ic"></i><div><b>Layak digunakan</b><small>Barang dalam kondisi baik dan sudah layak dipakai / dikonsumsi.</small></div></label>
        <label class="gh-opt"><input type="radio" name="kondisi" value="Tidak layak digunakan" <?= ($_POST['kondisi'] ?? '') === 'Tidak layak digunakan' ? 'checked' : '' ?>>
            <i class="bi bi-exclamation-triangle ic"></i><div><b>Tidak layak digunakan</b><small>Barang rusak, kadaluarsa, atau bermasalah.</small></div></label>
    </div>

    <label class="gh-lbl">Foto dokumentasi sebagai bukti (maks. 3 foto, wajib)</label>
    <input type="file" name="foto[]" class="gh-input" accept="image/*" multiple required>

    <label class="gh-lbl">Ulasan Anda</label>
    <textarea name="isi" class="gh-ta" rows="4" placeholder="Ceritakan pengalaman Anda dengan produk ini"><?= e($_POST['isi'] ?? '') ?></textarea>

    <div class="mt-3" style="text-align:right">
        <button class="gh-btn"><i class="bi bi-send"></i> Kirim Ulasan</button>
    </div>
</form>
<?php foot(); ?>
