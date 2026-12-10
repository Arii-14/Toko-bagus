<?php
require_once __DIR__ . '/../layout.php';
need('pelanggan');

$cart = &$_SESSION['cart'];
$cart = $cart ?? [];
if (!is_array($cart)) $cart = [];

/* Bersihkan entri yatim (produk dihapus) & jepit qty ke stok */
if ($cart) {
    $ids = implode(',', array_map('intval', array_keys($cart)));
    $stokMap = [];
    foreach (q("SELECT id,stok FROM produk WHERE id IN($ids)") as $sp) $stokMap[$sp['id']] = (int)$sp['stok'];
    foreach ($cart as $cid => $cq) {
        if (!isset($stokMap[$cid]) || $stokMap[$cid] < 1) unset($cart[$cid]);
        else $cart[$cid] = max(1, min((int)$cq, $stokMap[$cid]));
    }
}

/* =========================
   Ubah isi keranjang (+ / - / hapus / ketik jumlah)
========================= */
if (isset($_POST['upd'])) {
    foreach (($_POST['qty'] ?? []) as $i => $n) {
        $i = (int)$i;
        if (!isset($cart[$i])) continue;
        if ((int)$n < 1) unset($cart[$i]); else $cart[$i] = (int)$n;
    }
    if (preg_match('/^(inc|dec|del):(\d+)$/', $_POST['act'] ?? '', $m) && isset($cart[(int)$m[2]])) {
        $i = (int)$m[2];
        if ($m[1] === 'inc') $cart[$i]++;
        if ($m[1] === 'dec') { $cart[$i]--; if ($cart[$i] < 1) unset($cart[$i]); }
        if ($m[1] === 'del') unset($cart[$i]);
    }
    header('Location: kasir.php');
    exit;
}

/* =========================
   Ambil data keranjang
========================= */
$rows = [];
$tot  = 0;
$totQty = 0;
$adaDus = false; /* produk pakai dus/papan (telur papan, Aqua besar/sedang 1 dus, dst.) */
if ($cart) {
    $in = implode(',', array_map('intval', array_keys($cart)));
    foreach (q("SELECT * FROM produk WHERE id IN($in) ORDER BY nama") as $p) {
        $sat = strtolower(trim((string)($p['satuan']??'')));
        if ($sat === 'dus' || $sat === 'papan') $adaDus = true;
        $p['qty'] = min($cart[$p['id']], $p['stok']);
        if ($p['qty'] < 1) { unset($cart[$p['id']]); continue; }
        $p['sub'] = $p['qty'] * $p['harga_jual'];
        $tot += $p['sub'];
        $totQty += $p['qty'];
        $rows[] = $p;
    }
}

/* =========================
   Aturan pengambilan & pembayaran
   Produk pakai dus/papan (1 dus Aqua, 1 papan telur, dst.) dianggap cukup banyak
   untuk diantar, meskipun total item masih di bawah min_antar.
========================= */
$st         = status_toko();
$minA       = min_antar();
$bolehAntar = ($st['efektif'] === 'buka' && ($totQty >= $minA || $adaDus));
$tutup      = ($st['efektif'] === 'tutup');
$err        = '';

/* =========================
   Checkout
========================= */
if (isset($_POST['checkout']) && $rows) {
    $ambil  = $_POST['ambil'] ?? 'Take Away';
    $bayar  = $_POST['bayar'] ?? 'Tunai';
    $alamat = trim($_POST['alamat'] ?? '');
    $cat    = mb_substr(trim($_POST['catatan'] ?? ''), 0, 250);

    if ($tutup) {
        $err = 'Toko sedang tutup, checkout belum bisa dilakukan. ' . $st['pesan'];
    } elseif (!in_array($ambil, ['Take Away', 'Diantar']) || !in_array($bayar, ['Tunai', 'QRIS'])) {
        $err = 'Pilihan pengambilan / pembayaran tidak valid.';
    } elseif ($ambil === 'Diantar' && !$bolehAntar) {
        $err = $st['efektif'] !== 'buka'
            ? 'Hari ini toko hanya melayani take away.'
            : 'Pengantaran hanya untuk pesanan banyak (minimal ' . $minA . ' item). Silakan pilih take away.';
    } elseif ($ambil === 'Diantar' && mb_strlen($alamat) < 8) {
        $err = 'Alamat pengantaran wajib diisi lengkap.';
    } else {
        try {
            $pdo->beginTransaction();

            // kunci stok & pastikan masih cukup
            foreach ($rows as $p) {
                $s = q("SELECT stok,nama FROM produk WHERE id=? FOR UPDATE", [$p['id']])->fetch();
                if (!$s || $s['stok'] < $p['qty']) {
                    throw new Exception('Stok ' . ($s['nama'] ?? 'produk') . ' tidak mencukupi, silakan periksa keranjang.');
                }
            }

            q("INSERT INTO transaksi(user_id,total,alamat,metode_ambil,metode_bayar,status_bayar,ongkir,catatan)
               VALUES(?,?,?,?,?,'Belum Dibayar',0,?)",
              [$_SESSION['u']['id'], $tot, $ambil === 'Diantar' ? $alamat : 'Ambil di toko', $ambil, $bayar, $cat ?: null]);
            $tid = $pdo->lastInsertId();

            foreach ($rows as $p) {
                q("INSERT INTO transaksi_item(transaksi_id,produk_id,nama,harga,qty,satuan) VALUES(?,?,?,?,?,?)",
                  [$tid, $p['id'], $p['nama'], $p['harga_jual'], $p['qty'], sat($p)]);
                q("UPDATE produk SET stok = stok - ? WHERE id = ?", [$p['qty'], $p['id']]);
            }
            $pdo->commit();
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = $ex->getMessage();
        }

        if ($err === '') {
            $cart = [];
            if ($bayar === 'QRIS') {
                flash('ok', 'Pesanan <b>' . noTrx($tid) . '</b> dibuat. Silakan selesaikan pembayaran QRIS.');
                header("Location: bayar.php?id=$tid");
            } else {
                $pesan = $ambil === 'Diantar' 
                    ? 'Pesanan <b>' . noTrx($tid) . '</b> dibuat. Barang akan diantar via becak, bayar tunai saat barang sampai di lokasi.'
                    : 'Pesanan <b>' . noTrx($tid) . '</b> dibuat. Silakan datang ke toko dan bayar tunai saat mengambil pesanan.';
                flash('ok', $pesan);
                header("Location: struk.php?id=$tid");
            }
            exit;
        }
    }
}

$vAmbil = $_POST['ambil'] ?? 'Take Away';
$vBayar = $_POST['bayar'] ?? 'Tunai';
if ($vAmbil === 'Diantar' && !$bolehAntar) $vAmbil = 'Take Away';
// Tunai diizinkan untuk Diantar (COD), default tetap Tunai
$vAlamat = $_POST['alamat'] ?? ($_SESSION['u']['alamat'] ?? '');

head('Keranjang', 'keranjang');
echo banner_toko();
if ($err) echo '<div class="gh-note n-err"><i class="bi bi-exclamation-circle"></i><div>' . e($err) . '</div></div>';
?>

<h2 class="gh-h"><i class="bi bi-cart3"></i> Keranjang &amp; Checkout</h2>

<?php if (!$rows): ?>
    <div class="gh-card gh-empty"><i class="bi bi-cart-x"></i>Keranjang masih kosong.<br>
        <a class="gh-btn sm mt-3" href="katalog.php">Belanja sekarang</a></div>
<?php else: ?>

<div class="gh-cartgrid">

    <!-- ===== Daftar produk ===== -->
    <form method="post" id="fcart" class="gh-card" style="padding:8px 14px"><?= csrf_field() ?>
        <input type="hidden" name="upd" value="1">
        <!-- tombol bawaan (agar Enter tidak menekan tombol hapus/kurang) -->
        <button type="submit" name="act" value="upd" style="position:absolute;left:-9999px" tabindex="-1" aria-hidden="true"></button>
        <div class="gh-scroll">
        <table class="gh-table">
            <tr><th>Produk</th><th class="t-r">Harga</th><th class="t-c">Qty</th><th class="t-r">Subtotal</th><th></th></tr>
            <?php foreach ($rows as $p): ?>
            <tr>
                <td><div class="gh-cp"><img src="<?= img($p) ?>" alt=""><div><b><?= e($p['nama']) ?></b><br><small class="text-secondary">Stok <?= (int)$p['stok'] ?> <?= e(sat($p)) ?></small></div></div></td>
                <td class="t-r"><?= rp($p['harga_jual']) ?></td>
                <td class="t-c">
                    <div class="gh-qty">
                        <button name="act" value="dec:<?= $p['id'] ?>">−</button>
                        <input type="number" name="qty[<?= $p['id'] ?>]" value="<?= $p['qty'] ?>" min="0" max="<?= (int)$p['stok'] ?>" onchange="this.form.submit()">
                        <button name="act" value="inc:<?= $p['id'] ?>" <?= $p['qty'] >= $p['stok'] ? 'disabled' : '' ?>>+</button>
                    </div>
                </td>
                <td class="t-r"><b><?= rp($p['sub']) ?></b></td>
                <td class="t-r"><button class="gh-trash" name="act" value="del:<?= $p['id'] ?>" title="Hapus" onclick="return confirm('Hapus produk ini dari keranjang?')"><i class="bi bi-trash3"></i></button></td>
            </tr>
            <?php endforeach; ?>
        </table>
        </div>
    </form>

    <!-- ===== Ringkasan & checkout ===== -->
    <form method="post" id="fco" class="gh-card"><?= csrf_field() ?>
        <h3 class="gh-h" style="font-size:16px">Ringkasan Pesanan</h3>
        <div class="gh-sum"><span>Total Belanja (<?= $totQty ?> item)</span><span><?= rp($tot) ?></span></div>
        <div class="gh-sum"><span>Ongkos Kirim</span><span id="ongkir">–</span></div>
        <div class="gh-sum tot"><span>Total Pembayaran</span><b><?= rp($tot) ?></b></div>

        <label class="gh-lbl">Pengambilan Pesanan</label>
        <div class="gh-opts">
            <label class="gh-opt">
                <input type="radio" name="ambil" value="Take Away" <?= $vAmbil === 'Take Away' ? 'checked' : '' ?>>
                <i class="bi bi-bag-check ic"></i>
                <div><b>Take Away</b><small>Ambil sendiri di toko — <?= e(cfg('alamat')) ?></small></div>
            </label>
            <label class="gh-opt <?= $bolehAntar ? '' : 'dis' ?>">
                <input type="radio" name="ambil" value="Diantar" <?= $vAmbil === 'Diantar' ? 'checked' : '' ?> <?= $bolehAntar ? '' : 'disabled' ?>>
                <i class="bi bi-bicycle ic"></i>
                <div><b>Diantar (Becak) · Gratis Ongkir</b>
                <small><?php
                    if ($st['efektif'] !== 'buka') echo 'Tidak tersedia saat ini (' . e($st['label']) . ').';
                    elseif ($totQty < $minA && !$adaDus) echo 'Khusus pesanan banyak, minimal ' . $minA . ' item. Tambah ' . ($minA - $totQty) . ' item lagi agar bisa diantar.';
                    elseif ($adaDus) echo 'Produk dalam dus/papan boleh diantar. Bayar tunai saat barang sampai di lokasi.';
                    else echo 'Pesanan Anda memenuhi syarat diantar. Bayar tunai saat barang sampai di lokasi.';
                ?></small></div>
            </label>
        </div>

        <div id="boxAlamat" style="display:none">
            <label class="gh-lbl" for="alamat">Alamat Pengantaran</label>
            <textarea id="alamat" name="alamat" class="gh-ta" rows="2" placeholder="Alamat lengkap (jalan, no. rumah, patokan)"><?= e($vAlamat) ?></textarea>
        </div>

        <label class="gh-lbl">Metode Pembayaran</label>
        <div class="gh-opts">
            <label class="gh-opt" id="optTunai">
                <input type="radio" name="bayar" value="Tunai" <?= $vBayar === 'Tunai' ? 'checked' : '' ?>>
                <i class="bi bi-cash-coin ic"></i>
                <div><b>Tunai</b><small>Bayar di toko (take away) atau saat barang sampai (diantar becak).</small></div>
            </label>
            <label class="gh-opt">
                <input type="radio" name="bayar" value="QRIS" <?= $vBayar === 'QRIS' ? 'checked' : '' ?>>
                <i class="bi bi-qr-code ic"></i>
                <div><b>QRIS</b><small>Scan QR setelah checkout (semua e-wallet &amp; m-banking).</small></div>
            </label>
        </div>

        <label class="gh-lbl" for="catatan">Catatan (opsional)</label>
        <input id="catatan" name="catatan" class="gh-input" maxlength="250" placeholder="Contoh: jam ambil sekitar 10.00" value="<?= e($_POST['catatan'] ?? '') ?>">

        <button name="checkout" value="1" class="gh-btn block mt-3" <?= $tutup ? 'disabled' : '' ?>>
            <?= $tutup ? 'Toko Tutup' : 'Proses Checkout <i class="bi bi-arrow-right"></i>' ?>
        </button>
        <?php if ($tutup): ?><p class="small text-secondary mt-2 mb-0"><?= e($st['pesan']) ?></p><?php endif; ?>
    </form>
</div>

<script>
(function(){
  var f=document.getElementById('fco');
  var ambil=f.querySelectorAll('input[name=ambil]'), bayar=f.querySelectorAll('input[name=bayar]');
  var tunai=f.querySelector('input[name=bayar][value=Tunai]'), qris=f.querySelector('input[name=bayar][value=QRIS]');
  function sync(){
    var antar=f.querySelector('input[name=ambil]:checked').value==='Diantar';
    document.getElementById('boxAlamat').style.display=antar?'block':'none';
    document.getElementById('alamat').required=antar;
    document.getElementById('ongkir').textContent=antar?'Gratis (becak)':'–';
    // Tunai sekarang diizinkan untuk Diantar (COD), jadi tidak disable
    document.getElementById('optTunai').classList.remove('dis');
  }
  ambil.forEach(function(r){r.addEventListener('change',sync)});
  sync();
})();
</script>

<?php endif; ?>

<?php foot(); ?>
