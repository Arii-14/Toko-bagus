<?php
require_once __DIR__ . '/../layout.php';
need('admin');

/* =========================================================
   ADMIN: moderasi ulasan
   ========================================================= */
if (isset($_POST['hapus'])) {
    $r = q("SELECT foto FROM ulasan WHERE id=?", [(int)$_POST['hapus']])->fetch();
    if ($r) {
        foreach (foto_list($r['foto']) as $f) {
            $path = __DIR__ . '/../assets/' . $f;
            if (strpos($f, 'uploads/') === 0 && is_file($path)) @unlink($path);
        }
        q("DELETE FROM ulasan WHERE id=?", [(int)$_POST['hapus']]);
        flash('ok', 'Ulasan dihapus.');
    }
    header('Location: ulasan.php');
    exit;
}

head('Ulasan');
echo '<h4>Ulasan Pelanggan</h4><p class="text-secondary">Setiap ulasan wajib disertai foto dokumentasi dari pembeli sebagai bukti kondisi barang.</p>';
$rows = q("SELECT l.*,u.nama,p.nama pnama FROM ulasan l JOIN users u ON u.id=l.user_id LEFT JOIN produk p ON p.id=l.produk_id ORDER BY l.id DESC")->fetchAll();
if (!$rows) echo '<div class="card p-4 text-center text-secondary"><i class="bi bi-chat-square-text fs-2 d-block mb-2"></i>Belum ada ulasan.</div>';
foreach ($rows as $r) {
    $layak = $r['kondisi'] === 'Layak digunakan';
    echo '<div class="ulv-card' . ($layak ? '' : ' ulv-bad') . '">';
    echo '<div class="ulv-top"><div class="ulv-who"><span class="ulv-av">' . e(mb_strtoupper(mb_substr((string)$r['nama'], 0, 1))) . '</span>';
    echo '<div><b>' . e($r['pnama'] ?? 'Produk dihapus') . '</b><small>' . e($r['nama']) . ' &middot; ' . tgl_id($r['tgl']) . ' &middot; pesanan ' . noTrx($r['transaksi_id']) . '</small></div></div>';
    echo '<div class="ulv-side"><span class="badge bg-' . ($layak ? 'success' : 'danger') . '"><i class="bi ' . ($layak ? 'bi-patch-check' : 'bi-exclamation-triangle') . '"></i> ' . e($r['kondisi']) . '</span>';
    echo '<form method="post" onsubmit="return confirm(\'Hapus ulasan ini?\')">'.csrf_field().'<button name="hapus" value="' . $r['id'] . '" class="ulv-del" title="Hapus ulasan"><i class="bi bi-trash3"></i></button></form></div></div>';
    if (trim($r['isi']) !== '') echo '<div class="ulv-isi"><i class="bi bi-quote"></i>' . nl2br(e($r['isi'])) . '</div>';
    $fs = foto_list($r['foto']);
    if ($fs) { echo '<div class="ulv-fotos">';
        foreach ($fs as $f) { $fu = e(foto_url($f)); echo '<a href="' . $fu . '" target="_blank" rel="noopener"><img src="' . $fu . '" alt="Foto ulasan" loading="lazy" onerror="fotoGagal(this)"></a>'; }
        echo '</div>'; }
    echo '</div>';
}
foot();
