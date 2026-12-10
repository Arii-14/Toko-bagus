<?php require_once __DIR__ . '/../layout.php'; need('admin');

/* ---------- Edit nama kategori lama ---------- */
if(isset($_POST['lama'])){
    $baru=trim($_POST['baru']??'');$lama=trim($_POST['lama']??'');
    if($baru!==''&&$baru!==$lama){
        if(q("SELECT 1 FROM kategori WHERE nama=? AND nama<>?",[$baru,$lama])->fetch()){
            flash('err','Kategori "'.e($baru).'" sudah ada.');
        }else{
            q("UPDATE kategori SET nama=? WHERE nama=?",[$baru,$lama]);
            q("UPDATE produk SET kategori=? WHERE kategori=?",[$baru,$lama]);
            flash('ok','Kategori "'.e($lama).'" diubah menjadi "'.e($baru).'".');
        }
    }
    header('Location: kategori.php');exit;
}

/* ---------- Hapus kategori ---------- */
if(isset($_POST['hapus_kat'])){
    $kat=trim($_POST['hapus_kat']??'');
    // Lepaskan kategori dari semua produk yang memakainya
    q("UPDATE produk SET kategori=NULL WHERE kategori=?",[$kat]);
    q("DELETE FROM kategori WHERE nama=?",[$kat]);
    flash('ok','Kategori "'.e($kat).'" berhasil dihapus dari semua produk.');
    header('Location: kategori.php');exit;
}

/* ---------- Tambah kategori baru ---------- */
$errKat='';
if(isset($_POST['tambah_kat'])){
    $kat=trim($_POST['kategori_nama']??'');
    if($kat==='')$errKat='Nama kategori wajib diisi.';
    elseif(q("SELECT 1 FROM kategori WHERE nama=? LIMIT 1",[$kat])->fetch())$errKat='Kategori "'.e($kat).'" sudah ada.';
    else{
        q("INSERT INTO kategori(nama) VALUES(?)",[$kat]);
        flash('ok','Kategori "'.e($kat).'" berhasil ditambahkan.');
        header('Location: kategori.php');exit;
    }
}

head('Kategori');?>
<h4>Kategori Produk</h4>
<p class="text-secondary">Ganti nama kategori akan memperbarui semua produk di dalamnya. Tambah atau hapus kategori di bawah ini.</p>

<?php if($errKat):?><div class="alert alert-danger py-2 d-flex gap-2"><i class="bi bi-exclamation-circle"></i><div><?=e($errKat)?></div></div><?php endif;?>

<!-- Form Tambah Kategori -->
<div class="card p-0 mb-4 border-0 shadow-sm" style="border-radius:16px;overflow:hidden;border-left:4px solid var(--pr);background:#fff">
    <div class="p-4">
        <h5 class="mb-3 fw-bold" style="font-size:18px;color:#1f2937"><i class="bi bi-plus-square me-2" style="color:var(--pr)"></i>Tambah Kategori Baru</h5>
        <form method="post" class="d-flex gap-2 align-items-center flex-wrap"><?= csrf_field() ?>
            <input type="text" name="kategori_nama" class="form-control" placeholder="Nama kategori baru" maxlength="40" required value="<?=e($_POST['kategori_nama']??'')?>" style="width:230px;padding:8px 12px;font-size:14px;border-radius:8px;border:1.5px solid #e5e7eb">
            <button name="tambah_kat" class="btn btn-m" style="border-radius:8px;padding:8px 16px;font-weight:600;font-size:14px;box-shadow:0 3px 8px rgba(47,61,160,.2)">
                <i class="bi bi-plus-lg me-1"></i>Tambah
            </button>
        </form>
    </div>
</div>

<table class="table bg-white align-middle">
    <tr><th>Kategori</th><th>Jumlah Produk</th><th>Ubah Nama</th><th>Aksi</th></tr>
    <?php foreach(q("SELECT k.nama kategori,COUNT(p.id) n FROM kategori k LEFT JOIN produk p ON p.kategori=k.nama GROUP BY k.nama ORDER BY k.nama") as $c): ?>
    <tr>
        <td><?=e($c['kategori'])?></td>
        <td><?= $c['n'] ?></td>
        <td>
            <form method="post" class="d-flex gap-2"><?= csrf_field() ?>
                <input type="hidden" name="lama" value="<?=e($c['kategori'])?>">
                <input name="baru" class="form-control form-control-sm" value="<?=e($c['kategori'])?>" required>
                <button class="btn btn-sm btn-m">Simpan</button>
            </form>
        </td>
        <td>
            <form method="post" class="d-flex gap-1" onsubmit="return confirm('Yakin hapus kategori &quot;<?= e(addslashes($c['kategori'])) ?>&quot;? Semua produk di kategori ini akan dilepas kategorinya.')"><?= csrf_field() ?>
                <input type="hidden" name="hapus_kat" value="<?=e($c['kategori'])?>">
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php foot();