<?php
require_once __DIR__ . '/layout.php';

/* ================= PENGATURAN ================= */
$TOKO = cfg('nama_toko', 'Toko Bagus');

/* ================= DATA PRODUK ================= */
$terlaris = q("
    SELECT p.*
    FROM produk p
    LEFT JOIN (
        SELECT produk_id, SUM(qty) AS q
        FROM transaksi_item
        GROUP BY produk_id
    ) s ON s.produk_id = p.id
    WHERE p.stok > 0
    ORDER BY (s.q IS NULL), s.q DESC, p.nama
    LIMIT 8
")->fetchAll();

/* Kategori yang dipilih dari kartu kategori */
$kategoriDipilih = trim($_GET['k'] ?? '');

/* Tamu belum login: klik kategori (Sembako, Rokok, dll.) wajib login dulu,
   bukan langsung menampilkan produk di beranda. Setelah login, kembali ke
   katalog dengan kategori yang sama. */
if ($kategoriDipilih !== '' && !sudah_login()) {
    butuh_login(base_url() . '/pelanggan/katalog.php?k=' . urlencode($kategoriDipilih));
}

$kats = q("
    SELECT kategori, COUNT(*) AS n
    FROM produk
    WHERE stok > 0
    GROUP BY kategori
    ORDER BY n DESC
")->fetchAll();

/* Produk di bagian bawah mengikuti kategori yang diklik.
   Jika tidak ada kategori dipilih, tampilkan produk terlaris seperti semula. */
if ($kategoriDipilih !== '') {
    $produkTampil = q("
        SELECT p.*
        FROM produk p
        WHERE p.stok > 0 AND p.kategori = ?
        ORDER BY p.nama ASC
    ", [$kategoriDipilih])->fetchAll();
} else {
    $produkTampil = $terlaris;
}

$um = ulasan_map();
$nUlas = array_sum($um);
$minAntar = min_antar();

$alamatToko = cfg('alamat', '');
$maps = 'https://www.google.com/maps/search/?api=1&query='
      . urlencode($alamatToko);

$col1 = array_slice($terlaris, 0, 6);
$col3 = array_slice($terlaris, 2, 6);

/* ================= HEADER PUBLIK ================= */
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

<title><?= e($TOKO) ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
      rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
      rel="stylesheet">

<link href="<?= e(asset_url('style.css')) ?>" rel="stylesheet">
<link href="<?= e(asset_url('customer.css?v=20')) ?>" rel="stylesheet">

<style>
/* Halaman publik tanpa sidebar */
.gh-public {
    min-height: 100vh;
    background: var(--gh-bg, #faf5f7);
}

.gh-public .gh-top {
    position: relative;
}

.gh-public .gh-top-in {
    gap: 16px;
}

.gh-public .gh-brand {
    text-decoration: none;
}

.gh-public .gh-public-login {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 10px;
    background: #8e1b4a;
    color: #fff;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
}

.gh-public .gh-public-login:hover {
    background: #b8326b;
    color: #fff;
}

.gh-public .gh-public-content {
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
    padding: 24px;
}

.gh-public .gh-h {
    font-family: Inter, sans-serif;
}

.gh-public .gh-public-products {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

.gh-public .gh-public-product {
    display: flex;
    flex-direction: column;
    min-width: 0;
    overflow: hidden;
    padding: 12px;
    border: 1px solid #ecdde4;
    border-radius: 16px;
    background: #fff;
}

.gh-public .gh-public-product-img {
    display: block;
    height: 160px;
    overflow: hidden;
    border-radius: 12px;
    background: #f6e6ee;
}

.gh-public .gh-public-product-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.gh-public .gh-public-product-name {
    display: block;
    margin-top: 12px;
    color: #2a1a22;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
}

.gh-public .gh-public-product-category {
    margin-top: 4px;
    color: #7a6670;
    font-size: 12px;
}

.gh-public .gh-public-product-price {
    margin-top: 8px;
    color: #8e1b4a;
    font-size: 16px;
    font-weight: 800;
}

.gh-public .gh-public-product .gh-btn {
    display: block;
    width: 100%;
    margin-top: auto;
    padding: 10px;
    text-align: center;
    text-decoration: none;
}

.gh-public .gh-public-product .gh-public-product-price + .gh-btn {
    margin-top: 12px;
}

.gh-public .gh-public-empty {
    padding: 24px;
    border: 1px solid #ecdde4;
    border-radius: 14px;
    background: #fff;
    color: #7a6670;
}

@media (max-width: 900px) {
    .gh-public .gh-public-products {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .gh-public .gh-public-content {
        padding: 16px 12px 30px;
    }

    .gh-public .gh-top-in {
        gap: 10px;
    }

    .gh-public .gh-divider,
    .gh-public .gh-ttl,
    .gh-public .gh-status {
        display: none;
    }

    .gh-public .gh-public-login {
        padding: 9px 12px;
        font-size: 13px;
    }

    .gh-public .gh-public-products {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .gh-public .gh-public-product-img {
        height: 125px;
    }
}
</style>
</head>

<body class="gh-body gh-public">

<!-- HEADER: TANPA KERANJANG DAN AKUN SAYA -->
<header class="gh-top">
    <div class="gh-top-in">

        <a class="gh-brand" href="index.php">
            <span class="gh-logo"><?= e($TOKO) ?></span>
        </a>

        <span class="gh-divider"></span>

        <div class="gh-ttl">
            <div class="gh-title">Selamat Datang</div>
            <div class="gh-subtitle">
                Mudah Belanja, Stok Selalu Ada
            </div>
        </div>

        <div class="gh-spacer"></div>

        <span class="gh-status s-<?= e(status_toko()['efektif']) ?>">
            <i class="bi bi-circle-fill"></i>
            <?= e(status_toko()['label']) ?>
        </span>

        <nav class="gh-actions">
            <a class="gh-public-login" href="login.php">
                <i class="bi bi-box-arrow-in-right"></i>
                Masuk
            </a>
        </nav>

    </div>
</header>

<main class="gh-public-content">

    <?= banner_toko() ?>

    <!-- HERO CAROUSEL -->
    <h2 class="gh-h">
        Selamat Datang di <?= e($TOKO) ?> 👋
    </h2>

    <section class="gh-hero">
        <div id="ghHero"
             class="carousel slide"
             data-bs-ride="carousel"
             data-bs-interval="5500">

            <div class="carousel-indicators">
                <button type="button"
                        data-bs-target="#ghHero"
                        data-bs-slide-to="0"
                        class="active"
                        aria-current="true"
                        aria-label="Promo belanja hemat"></button>

                <button type="button"
                        data-bs-target="#ghHero"
                        data-bs-slide-to="1"
                        aria-label="Promo pengantaran"></button>

                <button type="button"
                        data-bs-target="#ghHero"
                        data-bs-slide-to="2"
                        aria-label="Produk terlaris"></button>
            </div>

            <div class="carousel-inner">

                <!-- SLIDE 1 -->
                <div class="carousel-item active">
                    <div class="gh-banner">
                        <div>
                            <span class="gh-hero-tag">
                                <i class="bi bi-lightning-charge"></i>
                                Promo setiap hari
                            </span>

                            <h1>Belanja Mudah<br>Harga Terbaik</h1>

                            <p>
                                Toko grosir terpercaya untuk kebutuhan
                                sehari-hari Anda. Pilih produk favorit
                                dengan harga bersahabat.
                            </p>

                            <a href="login.php" class="gh-btn">
                                Mulai Belanja
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>

                        <div class="gh-collage">
                            <?php foreach ($col1 as $p): ?>
                                <div>
                                    <img src="<?= e(img($p)) ?>"
                                         alt="<?= e($p['nama']) ?>"
                                         loading="lazy">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- SLIDE 2 -->
                <div class="carousel-item">
                    <div class="gh-banner s2">
                        <div>
                            <span class="gh-hero-tag">
                                <i class="bi bi-bicycle"></i>
                                Pengantaran becak
                            </span>

                            <h1>Diantar Becak<br>Gratis Ongkir</h1>

                            <p>
                                Pesanan minimal <?= (int)$minAntar ?> barang
                                diantar sampai rumah tanpa ongkir.
                                Pembayaran tersedia melalui QRIS.
                            </p>

                            <a href="login.php" class="gh-btn">
                                Belanja Sekarang
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>

                        <div class="gh-hero-art">
                            <div class="gh-hero-big">
                                <i class="bi bi-bicycle"></i>
                                <b>Gratis Ongkir</b>
                                <small>Min. <?= (int)$minAntar ?> barang</small>
                            </div>

                            <div class="gh-hero-mini">
                                <i class="bi bi-qr-code-scan"></i>
                                <b>QRIS</b>
                                <small>Bayar digital</small>
                            </div>

                            <div class="gh-hero-mini">
                                <i class="bi bi-shop"></i>
                                <b>Take Away</b>
                                <small>Ambil di toko</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SLIDE 3 -->
                <div class="carousel-item">
                    <div class="gh-banner s3">
                        <div>
                            <span class="gh-hero-tag">
                                <i class="bi bi-patch-check"></i>
                                <?= (int)$nUlas ?> ulasan pembeli
                            </span>

                            <h1>Terlaris &amp;<br>Terpercaya</h1>

                            <p>
                                Temukan produk pilihan pelanggan
                                dan kebutuhan sehari-hari yang
                                tersedia di toko kami.
                            </p>

                           <a href="index.php#produk" class="gh-btn">
    Lihat Produk Terlaris
    <i class="bi bi-arrow-right"></i>
</a>
                        </div>

                        <div class="gh-collage">
                            <?php foreach ($col3 as $p): ?>
                                <div>
                                    <img src="<?= e(img($p)) ?>"
                                         alt="<?= e($p['nama']) ?>"
                                         loading="lazy">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

            </div>

            <button class="gh-hero-btn prev"
                    type="button"
                    data-bs-target="#ghHero"
                    data-bs-slide="prev"
                    aria-label="Sebelumnya">
                <i class="bi bi-chevron-left"></i>
            </button>

            <button class="gh-hero-btn next"
                    type="button"
                    data-bs-target="#ghHero"
                    data-bs-slide="next"
                    aria-label="Berikutnya">
                <i class="bi bi-chevron-right"></i>
            </button>

        </div>
    </section>

    <!-- KATEGORI -->
    <section class="gh-sec">
        <div class="gh-sec-hd">
            <h2 class="gh-h">Kategori Populer</h2>

            <a class="gh-see" href="pelanggan/katalog.php?hal=kategori">
                Lihat semua →
            </a>
        </div>

        <?php if ($kats): ?>
            <div class="gh-cats">
                <?php foreach ($kats as $k): ?>
                    <a class="gh-cat"
                       href="index.php?k=<?= urlencode($k['kategori']) ?>#produk">

                        <div class="gh-cat-ic">
                            <i class="bi <?= e(ikon_kategori($k['kategori'])) ?>"></i>
                        </div>

                        <b><?= e($k['kategori']) ?></b>
                        <small><?= (int)$k['n'] ?> produk</small>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="gh-public-empty">
                Belum ada kategori produk.
            </div>
        <?php endif; ?>
    </section>

    <!-- INFORMASI TOKO -->
    <section class="gh-sec">
        <div class="gh-info">

            <div class="gh-card">
                <div class="ic">
                    <i class="bi bi-clock"></i>
                </div>

                <div>
                    <b>Jam Buka</b>
                    <span>
                        Setiap hari
                        <?= e(jam_fmt(cfg('jam_buka', '06:30'))) ?>
                        –
                        <?= e(jam_fmt(cfg('jam_tutup', '22:00'))) ?> WIB
                        <br>
                        Status sekarang:
                        <b><?= e(status_toko()['label']) ?></b>
                    </span>
                </div>
            </div>

            <div class="gh-card">
                <div class="ic">
                    <i class="bi bi-geo-alt"></i>
                </div>

                <div>
                    <b>Lokasi Toko</b>
                    <span>
                        <?= e($alamatToko) ?>
                        <br>
                        <a href="<?= e($maps) ?>"
                           target="_blank"
                           rel="noopener"
                           class="gh-see">
                            Buka Google Maps →
                        </a>
                    </span>
                </div>
            </div>

            <div class="gh-card">
                <div class="ic">
                    <i class="bi bi-bicycle"></i>
                </div>

                <div>
                    <b>Take Away &amp; Diantar</b>
                    <span>
                        Diantar menggunakan becak dengan gratis ongkir
                        untuk pesanan minimal <?= (int)$minAntar ?> barang.
                        Pembayaran melalui QRIS atau tunai.
                    </span>
                </div>
            </div>

        </div>
    </section>

    <!-- PRODUK TERLARIS -->
    <section class="gh-sec" id="produk">
        <div class="gh-sec-hd">
            <h2 class="gh-h">
                <?php if ($kategoriDipilih !== ''): ?>
                    <i class="bi bi-tag"></i>
                    Produk Kategori <?= e($kategoriDipilih) ?>
                <?php else: ?>
                    <i class="bi bi-fire"></i>
                    Produk Terlaris
                <?php endif; ?>
            </h2>

            <a class="gh-see" href="pelanggan/katalog.php">
                Lihat semua →
            </a>
        </div>

        <?php if (!$produkTampil): ?>
            <div class="gh-public-empty">
                <?php if ($kategoriDipilih !== ''): ?>
                    Belum ada produk tersedia untuk kategori <?= e($kategoriDipilih) ?>.
                <?php else: ?>
                    Belum ada produk tersedia.
                <?php endif; ?>
            </div>
        <?php else: ?>

            <div class="gh-public-products">
                <?php foreach ($produkTampil as $p): ?>
                    <article class="gh-public-product">

                        <a class="gh-public-product-img"
                           href="pelanggan/detail.php?id=<?= (int)$p['id'] ?>">
                            <img src="<?= e(img($p)) ?>"
                                 alt="<?= e($p['nama']) ?>"
                                 loading="lazy">
                        </a>

                        <a class="gh-public-product-name"
                           href="pelanggan/detail.php?id=<?= (int)$p['id'] ?>">
                            <?= e($p['nama']) ?>
                        </a>

                        <div class="gh-public-product-category">
                            <?= e($p['kategori']) ?>
                        </div>

                        <div class="gh-public-product-price">
                            <?= rp($p['harga_jual']) ?>
                        </div>

                        <a href="login.php"
                           class="gh-btn">
                            <i class="bi bi-box-arrow-in-right"></i>
                            Masuk untuk Belanja
                        </a>

                    </article>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>
    </section>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
