<?php
/* =========================================================
   DASHBOARD ADMIN / PEMILIK
   Ringkasan: total transaksi, total produk, penjualan,
   produk terlaris, dan grafik penjualan harian/bulanan/tahunan.
   ========================================================= */
require_once __DIR__ . '/../layout.php';
need('admin');

/* ---------- Ringkasan ---------- */
$tot = q("SELECT COUNT(*) n, COALESCE(SUM(total),0) t FROM transaksi WHERE status<>'Dibatalkan'")->fetch();
$jmlProduk  = (int)q("SELECT COUNT(*) c FROM produk")->fetch()['c'];
$stokHabis  = (int)q("SELECT COUNT(*) c FROM produk WHERE stok=0")->fetch()['c'];
$stokTipis  = (int)q("SELECT COUNT(*) c FROM produk WHERE stok BETWEEN 1 AND 10")->fetch()['c'];
$pelanggan  = (int)q("SELECT COUNT(*) c FROM users WHERE role='pelanggan'")->fetch()['c'];

/* ---------- Produk terlaris ---------- */
$terlaris = q("SELECT i.nama, MAX(i.satuan) satuan, SUM(i.qty) q
               FROM transaksi_item i JOIN transaksi t ON t.id=i.transaksi_id
               WHERE t.status<>'Dibatalkan'
               GROUP BY i.nama ORDER BY q DESC LIMIT 5")->fetchAll();

/* ---------- Data grafik harian: 7 hari terakhir ---------- */
$harian = [];
$rows = q("SELECT DATE(tgl) d, COALESCE(SUM(total),0) t
           FROM transaksi WHERE status<>'Dibatalkan' AND tgl >= ?
           GROUP BY DATE(tgl)", [date('Y-m-d 00:00:00', strtotime('-6 day'))])->fetchAll();
foreach ($rows as $r) $harian[$r['d']] = (int)$r['t'];

$HARI_S = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$hLabels = []; $hData = [];
for ($i = 6; $i >= 0; $i--) {
    $ts = strtotime("-$i day");
    $hLabels[] = $HARI_S[(int)date('w', $ts)] . ' ' . date('d/m', $ts);
    $hData[]   = $harian[date('Y-m-d', $ts)] ?? 0;
}

/* ---------- Data grafik bulanan: 12 bulan terakhir ---------- */
$bulanan = [];
$rows = q("SELECT DATE_FORMAT(tgl,'%Y-%m') ym, COALESCE(SUM(total),0) t
           FROM transaksi WHERE status<>'Dibatalkan'
           GROUP BY ym")->fetchAll();
foreach ($rows as $r) $bulanan[$r['ym']] = (int)$r['t'];

$BULAN_S = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$mLabels = []; $mData = [];
for ($i = 11; $i >= 0; $i--) {
    $ts = strtotime("-$i month", strtotime(date('Y-m-01')));
    $ym = date('Y-m', $ts);
    $mLabels[] = $BULAN_S[(int)date('n', $ts)] . ' ' . date('y', $ts);
    $mData[]   = $bulanan[$ym] ?? 0;
}

/* ---------- Data grafik tahunan ---------- */
$tahunan = [];
$rows = q("SELECT YEAR(tgl) y, COALESCE(SUM(total),0) t
           FROM transaksi WHERE status<>'Dibatalkan'
           GROUP BY y")->fetchAll();
foreach ($rows as $r) $tahunan[(int)$r['y']] = (int)$r['t'];

$curY   = (int)date('Y');
$startY = $tahunan ? min(min(array_keys($tahunan)), $curY - 4) : $curY - 4;
$yLabels = []; $yData = [];
for ($y = $startY; $y <= $curY; $y++) {
    $yLabels[] = (string)$y;
    $yData[]   = $tahunan[$y] ?? 0;
}

$produkSub = [];
if ($stokHabis) $produkSub[] = $stokHabis . ' stok habis';
if ($stokTipis) $produkSub[] = $stokTipis . ' stok menipis';

$HARI = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$BULAN = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$now = $HARI[(int)date('w')] . ', ' . (int)date('j') . ' ' . $BULAN[(int)date('n')] . ' ' . date('Y');

head('Dashboard');
?>
<style>
  .dash-wrap{max-width:1240px}
  .dash-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:16px}
  .dash-stat{display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:10px;padding:18px 16px;margin:0}
  .dash-stat .ico{width:46px;height:46px;border-radius:13px;display:flex;align-items:center;justify-content:center;font-size:20px;background:var(--pr-l);color:var(--pr);flex:none}
  .dash-stat small{display:block;font-size:11px;color:#8a94a6;font-weight:700;letter-spacing:.4px;text-transform:uppercase;margin-bottom:2px}
  .dash-stat .v{font-size:21px;font-weight:800;color:#1f2a44;line-height:1.2;overflow-wrap:anywhere}
  .dash-stat .sub{font-size:11px;color:#b45309;margin-top:3px}
  .dash-charts{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(0,1fr);gap:16px;margin-bottom:16px}
  .dash-charts-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
  .dash-chart{padding:16px 18px;margin:0}
  .dash-head{display:flex;align-items:baseline;justify-content:space-between;gap:10px;margin-bottom:12px}
  .dash-head h6{font-size:14px;font-weight:700;margin:0;color:#1f2a44}
  .dash-head span{font-size:11.5px;color:#8a94a6;white-space:nowrap}
  .chart-box{position:relative;height:250px}
  .ad-content .tl-table{border:0;border-radius:0;background:transparent!important;font-size:12.5px;margin-bottom:0}
  .ad-content .tl-table thead th{background:transparent;border-bottom:1px solid #eef1f5!important;padding:8px 6px;font-size:11.5px;letter-spacing:.2px;color:#5b6479;font-weight:700;white-space:nowrap}
  .ad-content .tl-table tbody td{padding:10px 6px;border-bottom:1px solid #f4f6fa!important;vertical-align:middle}
  .ad-content .tl-table tbody tr:last-child td{border-bottom:0!important}
  .ad-content .tl-table .no{width:42px;text-align:center;color:#8a94a6;font-weight:600}
  .ad-content .tl-table .nm{font-weight:600;color:#243247}
  .ad-content .tl-table .qty{text-align:center;font-weight:700;color:#1f2a44;white-space:nowrap}
  @media(max-width:991px){
    .dash-stats{grid-template-columns:repeat(2,minmax(0,1fr))}
    .dash-charts,.dash-charts-2{grid-template-columns:1fr}
  }
  @media(max-width:560px){
    .dash-stats{grid-template-columns:1fr}
    .dash-stat .v{font-size:18px}
    .chart-box{height:220px}
  }
  .dash-top{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:16px}
  .dash-top h4{margin:0 0 3px;font-size:23px;font-weight:800;color:#18223f;letter-spacing:-.3px}
  .dash-top small{color:#8a94a6;font-size:13px}
  .dash-top small i{color:var(--pr);margin-right:4px}
  .dash-stat{border-radius:16px;transition:.18s}
  .dash-stat:hover{transform:translateY(-3px);box-shadow:0 10px 22px rgba(8,60,45,.1)}
  .dash-stat.b1 .ico{background:#e3f6ee;color:#0e7d64}
  .dash-stat.b2 .ico{background:#e4edfd;color:#1d4ed8}
  .dash-stat.b3 .ico{background:#faf1dc;color:#b9832a}
  .dash-stat.b4 .ico{background:#efe9fb;color:#6d28d9}
  .dash-stat .v{letter-spacing:-.5px}
</style>

<div class="dash-wrap">
<div class="dash-top">
    <div><h4>Dashboard</h4><small><i class="bi bi-calendar3"></i><?= e($now) ?> &middot; <?= e(status_toko()['label']) ?></small></div>
    <a class="btn btn-m" href="transaksi.php" style="display:inline-flex;align-items:center;gap:8px;font-size:13px"><i class="bi bi-receipt"></i> Kelola Pesanan</a>
</div>

<div class="dash-stats">
    <div class="card dash-stat b1">
        <div class="ico"><i class="bi bi-receipt"></i></div>
        <div>
            <small>Total Transaksi</small>
            <div class="v"><?= number_format((int)$tot['n'], 0, ',', '.') ?></div>
        </div>
    </div>
    <div class="card dash-stat b2">
        <div class="ico"><i class="bi bi-box-seam"></i></div>
        <div>
            <small>Total Produk</small>
            <div class="v"><?= number_format($jmlProduk, 0, ',', '.') ?></div>
            <?php if ($produkSub): ?><div class="sub"><?= e(implode(' · ', $produkSub)) ?></div><?php endif; ?>
        </div>
    </div>
    <div class="card dash-stat b3">
        <div class="ico"><i class="bi bi-cash-coin"></i></div>
        <div>
            <small>Total Penjualan</small>
            <div class="v"><?= rp($tot['t']) ?></div>
        </div>
    </div>
    <div class="card dash-stat b4">
        <div class="ico"><i class="bi bi-people"></i></div>
        <div>
            <small>Pelanggan</small>
            <div class="v"><?= number_format($pelanggan, 0, ',', '.') ?></div>
        </div>
    </div>
</div>

<div class="dash-charts">
    <div class="card dash-chart">
        <div class="dash-head"><h6>Grafik Penjualan Harian</h6><span>7 hari terakhir</span></div>
        <div class="chart-box"><canvas id="chHarian"></canvas></div>
    </div>
    <div class="card dash-chart">
        <div class="dash-head"><h6>Produk Terlaris</h6><span>Top 5</span></div>
        <div class="table-responsive">
            <table class="table tl-table">
                <thead>
                    <tr>
                        <th class="no">No</th>
                        <th>Nama Produk</th>
                        <th class="qty">Jumlah Terjual</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($terlaris): ?>
                    <?php foreach ($terlaris as $i => $p): ?>
                    <tr>
                        <td class="no"><?= $i + 1 ?></td>
                        <td class="nm"><?= e($p['nama']) ?></td>
                        <td class="qty"><?= number_format((int)$p['q'], 0, ',', '.') ?> <?= e(sat($p)) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="text-center text-secondary" style="padding:26px 0">Belum ada produk terjual.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="dash-charts-2">
    <div class="card dash-chart">
        <div class="dash-head"><h6>Grafik Penjualan Bulanan</h6><span>12 bulan terakhir</span></div>
        <div class="chart-box"><canvas id="chBulanan"></canvas></div>
    </div>
    <div class="card dash-chart">
        <div class="dash-head"><h6>Grafik Penjualan Tahunan</h6><span>5 tahun terakhir</span></div>
        <div class="chart-box"><canvas id="chTahunan"></canvas></div>
    </div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') return;
    Chart.defaults.font.family = "Inter, system-ui, sans-serif";
    Chart.defaults.color = '#8a94a6';

    var nf = new Intl.NumberFormat('id-ID');
    var rupiah = function (v) { return 'Rp ' + nf.format(v); };
    var ringkas = function (v) {
        if (v >= 1e9) return (v / 1e9).toFixed(1).replace('.', ',') + ' M';
        if (v >= 1e6) return (v / 1e6).toFixed(1).replace('.', ',') + ' jt';
        if (v >= 1e3) return (v / 1e3).toFixed(0) + ' rb';
        return String(v);
    };
    var opsi = function (extra) {
        var o = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: function (c) { return rupiah(c.parsed.y || 0); } } }
            },
            scales: {
                x: { grid: { display: false }, ticks: { font: { size: 11 } } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#eef1f5' },
                    border: { display: false },
                    ticks: { font: { size: 11 }, callback: ringkas }
                }
            }
        };
        if (extra) for (var k in extra) o[k] = extra[k];
        return o;
    };

    var bar = function (id, labels, data, color, hover) {
        new Chart(document.getElementById(id), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: color,
                    hoverBackgroundColor: hover,
                    borderRadius: 7,
                    maxBarThickness: 42
                }]
            },
            options: opsi()
        });
    };

    bar('chHarian', <?= json_encode($hLabels) ?>, <?= json_encode($hData) ?>, 'rgba(14,125,100,.85)', '#0a5c48');
    bar('chTahunan', <?= json_encode($yLabels) ?>, <?= json_encode($yData) ?>, 'rgba(185,138,46,.85)', '#9a6f1e');

    new Chart(document.getElementById('chBulanan'), {
        type: 'line',
        data: {
            labels: <?= json_encode($mLabels) ?>,
            datasets: [{
                data: <?= json_encode($mData) ?>,
                borderColor: '#0e7d64',
                backgroundColor: 'rgba(14,125,100,.10)',
                borderWidth: 2.5,
                pointRadius: 3,
                pointHoverRadius: 5,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#0e7d64',
                pointBorderWidth: 2,
                tension: .35,
                fill: true
            }]
        },
        options: opsi()
    });
})();
</script>
<?php foot(); ?>
