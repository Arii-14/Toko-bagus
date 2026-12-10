<?php
require_once __DIR__ . '/../layout.php';
need('pelanggan');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$o  = q("SELECT * FROM transaksi WHERE id=? AND user_id=?", [$id, $_SESSION['u']['id']])->fetch();
if (!$o || $o['metode_bayar'] !== 'QRIS') { header('Location: transaksi.php'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $o['status_bayar'] !== 'Lunas' && $o['status'] !== 'Dibatalkan') {
    $f = simpan_foto('bukti', 'bayar', $err, 1);
    if (!$err && !$f) $err = 'Lampirkan foto/screenshot bukti pembayaran.';
    if (!$err) {
        q("UPDATE transaksi SET bukti_bayar=? WHERE id=?", [$f[0], $id]);
        flash('ok', 'Bukti pembayaran terkirim. Admin akan segera mengonfirmasi pesanan Anda.');
        header("Location: struk.php?id=$id");
        exit;
    }
}

$qris = cfg('qris_gambar');
head('Pembayaran QRIS', 'pesanan');
?>
<p class="mb-2"><a class="gh-see" href="struk.php?id=<?= $id ?>"><i class="bi bi-arrow-left"></i> Detail pesanan</a></p>
<h2 class="gh-h"><i class="bi bi-qr-code"></i> Pembayaran QRIS · <?= noTrx($id) ?></h2>
<?php if ($err) echo '<div class="gh-note n-err"><i class="bi bi-exclamation-circle"></i><div>' . e($err) . '</div></div>'; ?>

<div class="gh-two">
    <div class="gh-card gh-qris">
        <div class="text-secondary">Total yang harus dibayar</div>
        <div style="font-size:30px;font-weight:800;color:var(--pr)"><?= rp($o['total']) ?></div>
        <?php if ($qris): ?>
            <img class="my-3" src="<?= e(foto_url($qris)) ?>" alt="QRIS <?= e(cfg('nama_toko')) ?>" onerror="fotoGagal(this)">
            <?php $namaFileQris = 'QRIS-' . preg_replace('/[^A-Za-z0-9]+/', '-', cfg('nama_toko')) . '.jpg'; ?>
            <div class="mx-auto mt-2" style="max-width:280px">
                <a class="gh-btn ghost block" id="unduhQris"
                   href="<?= e(foto_url($qris)) ?>"
                   download="<?= e($namaFileQris) ?>"
                   target="_blank" rel="noopener">
                    <i class="bi bi-download"></i> Download QRIS
                </a>
            </div>
            <div class="small text-secondary mt-3">Scan dengan e-wallet / m-banking apa pun, lalu masukkan nominal <b>tepat sesuai total</b>. QRIS juga bisa diunduh lalu dibuka dari galeri.</div>
        <?php else: ?>
            <div class="gh-note n-takeaway mt-3 text-start"><i class="bi bi-exclamation-triangle"></i>
                <div>Kode QRIS toko belum dipasang oleh admin. Hubungi admin via
                <a href="https://wa.me/<?= e(cfg('wa')) ?>?text=<?= urlencode('Halo, saya mau bayar QRIS untuk pesanan ' . noTrx($id)) ?>" class="fw-bold">WhatsApp</a>.</div></div>
        <?php endif; ?>
    </div>

    <div class="gh-card">
        <h3 class="gh-h" style="font-size:16px">Status Pembayaran</h3>
        <?php if ($o['status_bayar'] === 'Lunas'): ?>
            <div class="gh-note n-ok"><i class="bi bi-check-circle"></i><div><b>Lunas.</b> Pembayaran sudah dikonfirmasi admin.</div></div>
        <?php elseif ($o['status'] === 'Dibatalkan'): ?>
            <div class="gh-note n-err"><i class="bi bi-x-circle"></i><div>Pesanan ini dibatalkan.</div></div>
        <?php else: ?>
            <?php if ($o['bukti_bayar']): ?>
                <div class="gh-note n-info"><i class="bi bi-hourglass-split"></i><div>Bukti pembayaran sudah dikirim, <b>menunggu konfirmasi admin</b>. Anda bisa mengirim ulang bila salah foto.</div></div>
                <a href="<?= e(foto_url($o['bukti_bayar'])) ?>" target="_blank" rel="noopener"><img src="<?= e(foto_url($o['bukti_bayar'])) ?>" style="max-height:140px;border-radius:10px;border:1px solid var(--bd)" alt="Bukti" onerror="fotoGagal(this)"></a>
            <?php endif; ?>
            <ol class="small text-secondary ps-3 mt-3">
                <li>Scan QRIS di samping dan bayar sesuai total.</li>
                <li>Simpan screenshot bukti pembayaran.</li>
                <li>Unggah bukti di bawah ini.</li>
            </ol>
            <form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <label class="gh-lbl">Foto / screenshot bukti bayar</label>
                <input type="file" name="bukti" class="gh-input" accept="image/*" required>
                <button class="gh-btn block mt-3"><i class="bi bi-send"></i> Kirim Bukti Pembayaran</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
/* Download QRIS: pakai blob supaya tombol benar-benar mengunduh di HP (Android/iOS)
   maupun laptop. Bila gagal, fallback membuka gambar di tab baru. */
(function(){
  var a=document.getElementById('unduhQris'); if(!a) return;
  a.addEventListener('click',function(ev){
    ev.preventDefault();
    var url=this.href, nama=this.getAttribute('download')||'QRIS.jpg';
    fetch(url,{cache:'no-store'}).then(function(r){
      if(!r.ok) throw new Error('gagal mengambil gambar');
      return r.blob();
    }).then(function(b){
      var obj=URL.createObjectURL(b);
      var t=document.createElement('a');
      t.href=obj; t.download=nama;
      document.body.appendChild(t); t.click(); document.body.removeChild(t);
      setTimeout(function(){URL.revokeObjectURL(obj);},1500);
    }).catch(function(){
      window.location.href=url;
    });
  });
})();
</script>
<?php foot(); ?>
