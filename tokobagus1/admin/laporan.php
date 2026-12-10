<?php
require_once __DIR__ . '/../layout.php'; need('admin');

/* ---------- Reset: hapus semua data transaksi & laporan ---------- */
if (isset($_POST['reset_laporan'])) {
    try {
        $pdo->beginTransaction();
        q("DELETE FROM refund_chat");
        q("DELETE FROM refund_item");
        q("DELETE FROM refund");
        q("DELETE FROM ulasan");
        q("DELETE FROM transaksi_item");
        q("DELETE FROM transaksi");
        $pdo->commit();
        flash('ok', 'Semua data transaksi dan laporan berhasil dihapus.');
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('err', 'Gagal menghapus data laporan: ' . e($ex->getMessage()));
    }
    header('Location: laporan.php');
    exit;
}

/* Ringkasan seluruh penjualan */
$s  = q("SELECT COUNT(*) n,COALESCE(SUM(total),0) t FROM transaksi WHERE status<>'Dibatalkan'")->fetch();
$rf = q("SELECT COALESCE(SUM(jumlah),0) r FROM refund WHERE status='Dana Dikembalikan'")->fetch()['r'];
$perHari = q("SELECT DATE(tgl) d,COUNT(*) n,COALESCE(SUM(total),0) t FROM transaksi WHERE status<>'Dibatalkan' GROUP BY d ORDER BY d DESC")->fetchAll();
$produk = q("SELECT i.nama,MAX(i.satuan) satuan,SUM(i.qty) q FROM transaksi_item i JOIN transaksi t ON t.id=i.transaksi_id WHERE t.status<>'Dibatalkan' GROUP BY i.nama ORDER BY q DESC LIMIT 10")->fetchAll();

/* Rekap bulanan & tahunan (seluruh riwayat) */
$perBulan = q("SELECT DATE_FORMAT(tgl,'%Y-%m') ym,COUNT(*) n,COALESCE(SUM(total),0) t FROM transaksi WHERE status<>'Dibatalkan' GROUP BY ym ORDER BY ym DESC")->fetchAll();
$perTahun = q("SELECT YEAR(tgl) y,COUNT(*) n,COALESCE(SUM(total),0) t FROM transaksi WHERE status<>'Dibatalkan' GROUP BY y ORDER BY y DESC")->fetchAll();

$BULAN = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
head('Laporan');?>
<style>
@page{size:A4;margin:0}
@media print{
  /* beri padding sendiri karena margin @page 0 (menghilangkan header/footer browser) */
  .ad-content{padding:12mm 14mm!important}
  .lap-kop{text-align:left;margin-bottom:12px}
  .lap-kop-top{display:flex;justify-content:space-between;align-items:flex-start;gap:24px}
  .lap-shop h2{font-size:20px;font-weight:800;margin:0;line-height:1.2}
  .lap-shop div{font-size:11.5px;color:#333;margin-top:2px}
  .lap-title{text-align:right;flex:0 0 auto}
  .lap-title h3{font-size:15px;font-weight:700;margin:0;line-height:1.2}
  .lap-title div{font-size:11.5px;color:#333;margin-top:2px}
  .lap-kop hr{margin:8px 0;border-top:2px solid #000;opacity:1}
  .lap-meta{font-size:11px;color:#333;margin-top:4px}
  /* tabel lebih jelas: garis penuh + header abu */
  .ad-content .table{width:100%;border-collapse:collapse;font-size:11.5px}
  .ad-content .table th,.ad-content .table td{border:1px solid #8a8a8a!important;padding:6px 8px!important}
  .ad-content .table th{background:#f0f0f0!important;font-weight:700;text-align:left;-webkit-print-color-adjust:exact;print-color-adjust:exact}
  .ad-content .table tr:nth-child(even) td{background:#fafafa!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
  .ad-content .table td:last-child,.ad-content .table th:last-child{text-align:right}
  .ad-content h5{font-size:13px;font-weight:700;margin:14px 0 6px;padding-bottom:4px;border-bottom:1px solid #bbb}
  .ad-content .row.g-3>[class*=col-]{width:25%}
  .ad-content .card{box-shadow:none;border:1px solid #8a8a8a}
  .ad-content .card small{font-size:10.5px}
  .ad-content .card .fs-4{font-size:18px!important}
  .lap-ttd{margin-top:40px}
  .lap-ttd div{font-size:12px;line-height:1.5}
}
</style>
<div class="print-only lap-kop">
  <div class="lap-kop-top">
    <div class="lap-shop">
      <h2><?=e(cfg('nama_toko'))?></h2>
      <div><?=e(cfg('alamat'))?></div>
    </div>
    <div class="lap-title">
      <h3>Laporan - <?=e(cfg('nama_toko'))?></h3>
      <div>Seluruh Periode</div>
    </div>
  </div>
  <hr>
  <div class="lap-meta">Dicetak: <?=date('d/m/Y H:i')?> WIB oleh <?=e($_SESSION['u']['nama']??'Admin')?></div>
</div>
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2 noprint">
    <h4 class="m-0">Laporan Penjualan</h4>
    <div class="d-flex align-items-center gap-2">
        <button type="button" onclick="window.print()" class="btn btn-m"><i class="bi bi-printer me-1"></i>Cetak Laporan</button>
        <form method="post" class="d-inline" onsubmit="return confirm('Yakin hapus SEMUA data transaksi dan laporan? Tindakan ini permanen dan tidak bisa dibatalkan.')"><?= csrf_field() ?>
            <button type="submit" name="reset_laporan" value="1" class="btn btn-outline-danger"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</button>
        </form>
    </div>
</div>
<div class="row g-3 mb-4"><?php foreach([['Jumlah Transaksi',$s['n']],['Total Penjualan',rp($s['t'])],['Refund Dikembalikan',rp($rf)],['Penjualan Bersih',rp($s['t']-$rf)]] as $x)echo '<div class="col-md-4 col-lg"><div class="card p-3"><small class="text-secondary">'.$x[0].'</small><div class="fs-4 fw-bold" style="color:#1f2a44">'.$x[1].'</div></div></div>';?></div>
<div class="row">
  <div class="col-md-6">
    <h5>Per Hari</h5>
    <table class="table bg-white">
      <tr><th>Tanggal</th><th class="text-center">Transaksi</th><th>Total</th></tr>
      <?php if(!$perHari): ?><tr><td colspan="3" class="text-secondary text-center">Belum ada data.</td></tr><?php endif; ?>
      <?php foreach($perHari as $r): ?>
      <tr><td><?=e($r['d'])?></td><td class="text-center"><?=(int)$r['n']?></td><td><?=rp($r['t'])?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
  <div class="col-md-6">
    <h5>Produk Terlaris</h5>
    <table class="table bg-white">
      <tr><th>Produk</th><th>Terjual</th></tr>
      <?php if(!$produk): ?><tr><td colspan="2" class="text-secondary text-center">Belum ada data.</td></tr><?php endif; ?>
      <?php foreach($produk as $r): ?>
      <tr><td><?=e($r['nama'])?></td><td><?=(int)$r['q']?> <?=e(sat($r))?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<div class="row mt-2">
  <div class="col-md-6">
    <h5>Per Bulan</h5>
    <table class="table bg-white">
      <tr><th>Bulan</th><th class="text-center">Transaksi</th><th>Total</th></tr>
      <?php if(!$perBulan): ?><tr><td colspan="3" class="text-secondary text-center">Belum ada data.</td></tr><?php endif; ?>
      <?php foreach($perBulan as $r): [$yy,$mm]=explode('-',$r['ym']); ?>
      <tr><td><?=($BULAN[(int)$mm]??$mm).' '.$yy?></td><td class="text-center"><?=(int)$r['n']?></td><td><?=rp($r['t'])?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
  <div class="col-md-6">
    <h5>Per Tahun</h5>
    <table class="table bg-white">
      <tr><th>Tahun</th><th class="text-center">Transaksi</th><th>Total</th></tr>
      <?php if(!$perTahun): ?><tr><td colspan="3" class="text-secondary text-center">Belum ada data.</td></tr><?php endif; ?>
      <?php foreach($perTahun as $r): ?>
      <tr><td><?=(int)$r['y']?></td><td class="text-center"><?=(int)$r['n']?></td><td><?=rp($r['t'])?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<div class="print-only lap-ttd"><div>Medan, <?=date('d/m/Y')?><br>Pemilik Toko<br><br><br><br><u><?=e($_SESSION['u']['nama']??'')?></u></div></div><?php foot();
