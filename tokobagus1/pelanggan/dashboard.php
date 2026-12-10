<?php
require_once __DIR__ . '/../layout.php';
need('pelanggan');

/* =========================================================
   DASHBOARD PELANGGAN (dulu bagian pelanggan di index.php)
   ========================================================= */
$nama = $_SESSION['u']['nama'] ?? 'Pelanggan';

$terlaris = q("
    SELECT p.* FROM produk p
    LEFT JOIN (SELECT produk_id, SUM(qty) q FROM transaksi_item GROUP BY produk_id) s ON s.produk_id=p.id
    WHERE p.stok>0
    ORDER BY (s.q IS NULL), s.q DESC, p.nama
    LIMIT 8
")->fetchAll();

$kats = q("SELECT kategori,COUNT(*) n FROM produk WHERE stok>0 GROUP BY kategori ORDER BY n DESC")->fetchAll();
/* Hitung ulasan hanya untuk produk terlaris yang ditampilkan di beranda (hemat query di laptop) */
$idsT = implode(',', array_map('intval', array_column($terlaris, 'id')));
$um = [];
if ($idsT) {
    foreach (q("SELECT produk_id,COUNT(*) c FROM ulasan WHERE produk_id IN($idsT) GROUP BY produk_id")->fetchAll() as $r) {
        $um[(int)$r['produk_id']] = (int)$r['c'];
    }
}
$nUlas = array_sum($um);
$minAntar = min_antar();
$pad6 = function($a) use ($terlaris){ $a=array_values($a); if(!$a) $a=$terlaris; if(!$a) return []; $i=0; while(count($a)<6){ $a[]=$a[$i%count($a)]; $i++; } return array_slice($a,0,6); };
$col1 = $pad6(array_slice($terlaris,0,6));
$col3 = $pad6(array_slice($terlaris,2,6));
$alamatToko = cfg('alamat');
$maps = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($alamatToko);

head('Beranda', 'beranda');
echo banner_toko();
echo flash_html();
$hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$bln = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$nowLbl = $hari[(int)date('w')] . ', ' . (int)date('j') . ' ' . $bln[(int)date('n')] . ' ' . date('Y');
$nCart = array_sum($_SESSION['cart'] ?? []);
?>

<div class="gh-pgreet">
    <div class="lft">
        <h2>Halo, <?= e($nama) ?> 👋</h2>
        <p><i class="bi bi-calendar3"></i> <?= e($nowLbl) ?> · Toko <b><?= e(status_toko()['label']) ?></b></p>
    </div>
    <div class="acts">
        <a class="chip" href="kasir.php"><i class="bi bi-cart3"></i> Keranjang<?= $nCart ? ' <span class="n">'.$nCart.'</span>' : '' ?></a>
        <a class="chip ghost" href="transaksi.php"><i class="bi bi-receipt"></i> Pesanan Saya</a>
        <a class="chip ghost" href="ulasan.php"><i class="bi bi-chat-square-text"></i> Ulasan</a>
    </div>
</div>

<section class="gh-hero">
<div id="ghHero" class="carousel slide" data-bs-ride="carousel" data-bs-interval="5500">
    <div class="carousel-indicators">
        <button type="button" data-bs-target="#ghHero" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Promo belanja hemat"></button>
        <button type="button" data-bs-target="#ghHero" data-bs-slide-to="1" aria-label="Promo antar becak"></button>
        <button type="button" data-bs-target="#ghHero" data-bs-slide-to="2" aria-label="Produk terlaris"></button>
    </div>
    <div class="carousel-inner">
        <div class="carousel-item active">
            <div class="gh-banner">
                <div>
                    <span class="gh-hero-tag"><i class="bi bi-lightning-charge"></i> Promo setiap hari</span>
                    <h1>Belanja Mudah<br>Harga Terbaik</h1>
                    <p>Toko grosir terpercaya untuk kebutuhan sehari-hari Anda. Ambil sendiri di toko, atau diantar becak untuk pesanan banyak.</p>
                    <a href="katalog.php" class="gh-btn">Mulai Belanja <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="gh-collage">
                    <?php foreach ($col1 as $p): ?>
                        <div><img src="<?= img($p) ?>" alt=""></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="carousel-item">
            <div class="gh-banner s2">
                <div>
                    <span class="gh-hero-tag"><i class="bi bi-bicycle"></i> Pengantaran becak</span>
                    <h1>Diantar Becak<br>Gratis Ongkir</h1>
                    <p>Pesanan minimal <?= (int)$minAntar ?> barang diantar sampai depan rumah tanpa ongkir. Bayar mudah via QRIS.</p>
                    <a href="katalog.php" class="gh-btn">Belanja untuk Diantar <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="gh-hero-art">
                    <div class="gh-hero-big"><i class="bi bi-bicycle"></i><b>Gratis Ongkir</b><small>Min. <?= (int)$minAntar ?> barang</small></div>
                    <div class="gh-hero-mini"><i class="bi bi-qr-code-scan"></i><b>QRIS</b><small>Bayar digital</small></div>
                    <div class="gh-hero-mini"><i class="bi bi-shop"></i><b>Take Away</b><small>Ambil di toko</small></div>
                </div>
            </div>
        </div>
        <div class="carousel-item">
            <div class="gh-banner s3">
                <div>
                    <span class="gh-hero-tag"><i class="bi bi-patch-check"></i> <?= (int)$nUlas ?> ulasan asli pembeli</span>
                    <h1>Terlaris &amp;<br>Terpercaya</h1>
                    <p>Produk paling laris pilihan pelanggan, lengkap dengan ulasan berfoto dari pembeli yang sudah selesai berbelanja.</p>
                    <a href="katalog.php" class="gh-btn">Lihat Produk Terlaris <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="gh-collage">
                    <?php foreach ($col3 as $p): ?>
                        <div><img src="<?= img($p) ?>" alt=""></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <button class="gh-hero-btn prev" type="button" data-bs-target="#ghHero" data-bs-slide="prev" aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></button>
    <button class="gh-hero-btn next" type="button" data-bs-target="#ghHero" data-bs-slide="next" aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></button>
</div>
</section>

<section class="gh-sec">
    <div class="gh-sec-hd"><h2 class="gh-h">Kategori Populer</h2><a class="gh-see" href="katalog.php?hal=kategori">Lihat semua →</a></div>
    <div class="gh-cats">
        <?php foreach ($kats as $k): ?>
            <a class="gh-cat" href="katalog.php?k=<?= urlencode($k['kategori']) ?>">
                <div class="gh-cat-ic"><i class="bi <?= ikon_kategori($k['kategori']) ?>"></i></div>
                <b><?= e($k['kategori']) ?></b><small><?= $k['n'] ?> produk</small>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="gh-sec">
    <div class="gh-info">
        <div class="gh-card"><div class="ic"><i class="bi bi-clock"></i></div><div><b>Jam Buka</b>
            <span>Setiap hari <?= jam_fmt(cfg('jam_buka', '06:30')) ?> – <?= jam_fmt(cfg('jam_tutup', '22:00')) ?> WIB<br>Status sekarang: <b><?= e(status_toko()['label']) ?></b></span></div></div>
        <div class="gh-card"><div class="ic"><i class="bi bi-geo-alt"></i></div><div><b>Lokasi Toko</b>
            <span><?= e($alamatToko) ?><br><a href="<?= e($maps) ?>" target="_blank" rel="noopener" class="gh-see">Buka di Google Maps →</a></span></div></div>
        <div class="gh-card"><div class="ic"><i class="bi bi-bicycle"></i></div><div><b>Take Away &amp; Diantar</b>
            <span>Diantar pakai becak <b>gratis ongkir</b> untuk pesanan min. <?= min_antar() ?> barang. Bayar melalui QRIS atau Tunai.</span></div></div>
    </div>
</section>

<section class="gh-sec">
    <div class="gh-sec-hd"><h2 class="gh-h"><i class="bi bi-fire"></i> Produk Terlaris</h2><a class="gh-see" href="katalog.php">Lihat semua →</a></div>
    <div class="gh-grid">
        <?php foreach ($terlaris as $p) echo kartu_produk($p, $um, 'dashboard.php'); ?>
    </div>
</section>

<?php foot(); ?>
