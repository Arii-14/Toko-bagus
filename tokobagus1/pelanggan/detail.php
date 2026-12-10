<?php
require_once __DIR__ . '/../layout.php';
need('pelanggan');

$id = (int)($_GET['id'] ?? 0);
$p  = q("SELECT * FROM produk WHERE id=?", [$id])->fetch();
if (!$p) { flash('err', 'Produk tidak ditemukan.'); header('Location: katalog.php'); exit; }

$rev   = q("SELECT l.*,u.nama FROM ulasan l JOIN users u ON u.id=l.user_id WHERE l.produk_id=? ORDER BY l.id DESC", [$id])->fetchAll();
$nLay  = count(array_filter($rev, fn($r) => $r['kondisi'] === 'Layak digunakan'));
$back  = 'detail.php?id=' . $id;

function samarkan($n) { $x = preg_split('/\s+/', trim($n)); return e($x[0] . (isset($x[1]) ? ' ' . mb_substr($x[1], 0, 1) . '.' : '')); }

head($p['nama'], 'produk');
echo banner_toko();
?>
<p class="mb-2"><a class="gh-see" href="katalog.php"><i class="bi bi-arrow-left"></i> Kembali ke produk</a></p>

<div class="gh-detail">
    <div class="gh-detail-img"><img src="<?= img($p) ?>" alt="<?= e($p['nama']) ?>"></div>
    <div>
        <span class="gh-badge b-gray"><?= e($p['kategori']) ?></span>
        <h2 class="mt-2 mb-1" style="font-size:24px;font-weight:700"><?= e($p['nama']) ?></h2>
        <div class="pr"><?= rp($p['harga_jual']) ?> <small style="font-size:13px;color:var(--mu);font-weight:500">/ <?= e(sat($p)) ?></small></div>
        <p class="text-secondary mb-3">
            <?= $p['stok'] > 0 ? 'Stok tersedia: <b>' . $p['stok'] . ' ' . e(sat($p)) . '</b>' : '<b class="text-danger">Stok habis</b>' ?>
        </p>

        <?php if ($p['stok'] > 0): ?>
        <form method="post" action="aksi.php" class="gh-flex"><?= csrf_field() ?>
            <input type="hidden" name="act" value="add"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
            <div class="gh-qty">
                <button type="button" onclick="var i=this.nextElementSibling;i.value=Math.max(1,+i.value-1)">−</button>
                <input type="number" name="qty" value="1" min="1" max="<?= (int)$p['stok'] ?>">
                <button type="button" onclick="var i=this.previousElementSibling;i.value=Math.min(<?= (int)$p['stok'] ?>,+i.value+1)">+</button>
            </div>
            <button class="gh-btn"><i class="bi bi-cart-plus"></i> Tambah ke Keranjang</button>
        </form>
        <?php endif; ?>

    </div>
</div>

<section class="gh-card mt-4" id="ulasan">
    <h3 class="gh-h"><i class="bi bi-chat-square-text"></i> Ulasan Pembeli (<?= count($rev) ?>)</h3>
    <?php if ($rev): ?>
        <p class="text-secondary small mb-1"><?= $nLay ?> dari <?= count($rev) ?> pembeli menyatakan barang layak digunakan, dilengkapi foto dokumentasi.</p>
    <?php endif; ?>

    <?php if (!$rev): ?>
        <div class="gh-empty" style="padding:26px"><i class="bi bi-chat-square"></i>Belum ada ulasan untuk produk ini.<br><small>Ulasan hanya dari pembeli yang pesanannya sudah selesai, lengkap dengan foto bukti.</small></div>
    <?php endif; ?>

    <?php foreach ($rev as $r): ?>
        <div class="gh-rev">
            <div class="av"><?= e(mb_strtoupper(mb_substr($r['nama'], 0, 1))) ?></div>
            <div style="min-width:0">
                <b><?= samarkan($r['nama']) ?></b>
                <span class="gh-badge <?= $r['kondisi'] === 'Layak digunakan' ? 'b-green' : 'b-red' ?> ms-1">
                    <i class="bi <?= $r['kondisi'] === 'Layak digunakan' ? 'bi-patch-check' : 'bi-exclamation-triangle' ?>"></i> <?= e($r['kondisi']) ?></span>
                <small class="text-secondary ms-1"><?= tgl_id($r['tgl']) ?></small>
                <?php if (trim($r['isi']) !== ''): ?><div class="mt-1"><?= nl2br(e($r['isi'])) ?></div><?php endif; ?>
                <div class="gh-photos">
                    <?php foreach (foto_list($r['foto']) as $f): $fu = e(foto_url($f)); ?>
                        <a href="<?= $fu ?>" target="_blank" rel="noopener"><img src="<?= $fu ?>" alt="Dokumentasi ulasan" loading="lazy" onerror="fotoGagal(this)"></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<?php foot(); ?>
