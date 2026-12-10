<?php
require_once __DIR__ . '/../layout.php';
need('admin');

/* =========================================================
   ADMIN: ubah status pesanan / status bayar
   ========================================================= */
if (isset($_POST['id'])) {
    $id  = (int)$_POST['id'];
    $o   = q("SELECT * FROM transaksi WHERE id=?", [$id])->fetch();
    $sts = ['Menunggu', 'Diproses', 'Siap Diambil', 'Dikirim', 'Selesai', 'Dibatalkan'];
    $new = in_array($_POST['status'] ?? '', $sts) ? $_POST['status'] : ($o['status'] ?? 'Menunggu');
    $byr = ($_POST['status_bayar'] ?? '') === 'Lunas' ? 'Lunas' : 'Belum Dibayar';

    if ($o) {
        if ($o['status'] === 'Dibatalkan') {
            flash('err', 'Pesanan yang sudah dibatalkan tidak bisa dibuka kembali.');
        } elseif ($o['status'] === 'Selesai' && $new === 'Dibatalkan') {
            flash('err', 'Pesanan yang sudah selesai tidak bisa dibatalkan (barang sudah diterima pelanggan).');
        } else {
            if ($new === 'Selesai') $byr = 'Lunas'; // tunai dibayar saat ambil / QRIS sudah dicek
            q("UPDATE transaksi SET status=?,status_bayar=? WHERE id=?", [$new, $byr, $id]);
            if ($new === 'Selesai' && $o['status'] !== 'Selesai') {
                q("UPDATE transaksi SET tgl_selesai=NOW() WHERE id=?", [$id]);
            }
            if ($new === 'Dibatalkan') { // kembalikan stok
                // hindari stok dobel: lewati jika refund pesanan ini sudah di-restock oleh admin
                $restockSudah = (int)q("SELECT COUNT(*) c FROM refund WHERE transaksi_id=? AND status IN ('Disetujui','Dana Dikembalikan')",[$id])->fetch()['c'];
                if (!$restockSudah) {
                    q("UPDATE produk p JOIN transaksi_item i ON i.produk_id=p.id SET p.stok=p.stok+i.qty WHERE i.transaksi_id=?", [$id]);
                }
            }
            flash('ok', 'Pesanan ' . noTrx($id) . ' diperbarui.');
        }
    }
    header('Location: ' . aman_back($_POST['back'] ?? '', 'transaksi.php'));
    exit;
}

/* =========================================================
   ADMIN: daftar transaksi
   ========================================================= */
head('Transaksi');
echo '<h4>Daftar Transaksi</h4><div class="table-responsive"><table class="table bg-white align-middle table-sm">';
echo '<tr><th>No</th><th>Pelanggan</th><th>Item</th><th>Total</th><th>Ambil / Bayar</th><th>Status</th><th></th></tr>';

foreach (q("SELECT t.*,COALESCE(u.nama,'(pelanggan dihapus)') nama,u.telp FROM transaksi t LEFT JOIN users u ON u.id=t.user_id ORDER BY t.id DESC") as $o) {
    $it = q("SELECT nama,qty,satuan FROM transaksi_item WHERE transaksi_id=?", [$o['id']])->fetchAll();
    $perluCek = $o['metode_bayar'] === 'QRIS' && $o['status_bayar'] !== 'Lunas' && $o['bukti_bayar'] && $o['status'] !== 'Dibatalkan';
    echo '<tr' . ($perluCek ? ' class="table-warning"' : '') . '><td>' . noTrx($o['id']) . '<br><small>' . tgl_id($o['tgl']) . '</small></td>';
    echo '<td>' . e($o['nama']) . '<br><small>' . e($o['telp']) . '<br>' . e($o['alamat']) . '</small></td>';
    echo '<td><small>' . implode('<br>', array_map(fn($i) => e($i['nama']) . ' x' . $i['qty'] . ' ' . e(sat($i)), $it)) . '</small>' . ($o['catatan'] ? '<br><small class="text-primary">Catatan: ' . e($o['catatan']) . '</small>' : '') . '</td>';
    echo '<td>' . rp($o['total']) . '</td>';
    echo '<td><small><b>' . e($o['metode_ambil']) . '</b>' . ($o['metode_ambil'] === 'Diantar' ? ' (becak)' : '') . '<br>' . e($o['metode_bayar']) . ' — ' . e($o['status_bayar']) . '</small>';
    if ($o['bukti_bayar']) echo '<br><a href="' . e(foto_url($o['bukti_bayar'])) . '" target="_blank" rel="noopener" class="small">Lihat bukti bayar</a>';
    echo '</td><td>';
    if ($o['status'] === 'Dibatalkan') {
        echo '<span class="badge bg-danger">Dibatalkan</span>';
    } else {
        echo '<form method="post" class="d-flex flex-column gap-1" style="min-width:150px"><input type="hidden" name="id" value="' . $o['id'] . '">'.csrf_field();
        echo '<select name="status" class="form-select form-select-sm">';
        foreach (['Menunggu', 'Diproses', 'Siap Diambil', 'Dikirim', 'Selesai', 'Dibatalkan'] as $s) {
            echo '<option' . ($s == $o['status'] ? ' selected' : '') . '>' . $s . '</option>';
        }
        echo '</select><select name="status_bayar" class="form-select form-select-sm">';
        foreach (['Belum Dibayar', 'Lunas'] as $s) {
            echo '<option' . ($s == $o['status_bayar'] ? ' selected' : '') . '>' . $s . '</option>';
        }
        echo '</select><button class="btn btn-sm btn-m">Simpan</button></form>';
    }
    echo '</td><td><a class="btn btn-sm btn-outline-secondary" href="struk.php?id=' . $o['id'] . '">Struk</a></td></tr>';
}
echo '</table></div><small class="text-secondary">Baris kuning = pelanggan sudah unggah bukti QRIS, mohon dicek lalu set "Lunas". Status "Selesai" otomatis menandai Lunas. Pembatalan mengembalikan stok.</small>';
foot();
