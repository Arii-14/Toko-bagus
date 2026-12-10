<?php require_once __DIR__ . '/../layout.php'; need('admin');
if(isset($_POST['hapus'])){
  $hid=(int)$_POST['hapus'];
  $ref=q("SELECT (SELECT COUNT(*) FROM transaksi_item WHERE produk_id=?) + (SELECT COUNT(*) FROM ulasan WHERE produk_id=?) c",[$hid,$hid])->fetch()['c'];
  if($ref>0){header('Location: produk.php?terkait=1');exit;}
  $g=q("SELECT gambar FROM produk WHERE id=?",[$hid])->fetch();
if($g&&!empty($g['gambar'])&&!preg_match('/^img\.php\?/',(string)$g['gambar'])){@unlink(__DIR__.'/../assets/foto-produk/'.basename((string)$g['gambar']));}
  q("DELETE FROM produk WHERE id=?",[$hid]);header('Location: produk.php');exit;
}
if($_SERVER['REQUEST_METHOD']=='POST'){
 $nama=trim($_POST['nama']??'');$kat=trim($_POST['kategori']??'');
 $hb=max(0,(int)($_POST['harga_beli']??0));$hj=max(0,(int)($_POST['harga_jual']??0));
 $d=[$nama,$kat,$hb,$hj,max(1,(int)($_POST['isi_per_dus']??1)),max(0,(int)($_POST['stok']??0))];$id=(int)($_POST['id']??0);
 $sat=trim($_POST['satuan']??'')?:'pcs';
 if($nama===''||$kat===''||$hj<1){header('Location: produk.php');exit;}
 q("INSERT IGNORE INTO kategori(nama) VALUES(?)",[$kat]);
 if($id)q("UPDATE produk SET nama=?,kategori=?,harga_beli=?,harga_jual=?,isi_per_dus=?,stok=?,satuan=? WHERE id=?",[...$d,$sat,$id]);else{q("INSERT INTO produk(nama,kategori,harga_beli,harga_jual,isi_per_dus,stok,satuan) VALUES(?,?,?,?,?,?,?)",[...$d,$sat]);$id=$pdo->lastInsertId();}
 if(!empty($_FILES['gambar']['name'])&&($_FILES['gambar']['size']??0)<=4*1024*1024&&($_gi=@getimagesize($_FILES['gambar']['tmp_name']))&&in_array($_gi['mime']??'', ['image/jpeg','image/png','image/webp'], true)){$_ext=['image/jpeg'=>'webp','image/png'=>'webp','image/webp'=>'webp'][$_gi['mime']];$_lama=q("SELECT gambar FROM produk WHERE id=?",[$id])->fetch()['gambar']??null;$_fn="p$id-".time().".webp";@mkdir(__DIR__.'/../assets/foto-produk',0755,true);if(move_uploaded_file($_FILES['gambar']['tmp_name'],__DIR__."/../assets/foto-produk/$_fn")){optimasi_gambar_webp(__DIR__."/../assets/foto-produk/$_fn",900,85);q("UPDATE produk SET gambar=? WHERE id=?",[$_fn,$id]);if($_lama&&!empty($_lama)&&$_lama!==$_fn&&!preg_match('/^img\.php\?/',(string)$_lama))@unlink(__DIR__.'/../assets/foto-produk/'.basename((string)$_lama));}else{flash('err','Gagal menyimpan foto produk (cek izin folder assets/foto-produk).');}}
 header('Location: produk.php');exit;}
$ed=['id'=>0,'nama'=>'','kategori'=>'','harga_beli'=>'','harga_jual'=>'','isi_per_dus'=>1,'stok'=>0,'satuan'=>''];if(isset($_GET['edit']))$ed=q("SELECT * FROM produk WHERE id=?",[$_GET['edit']])->fetch()?:$ed;
head('Produk');?><h4>Kelola Produk</h4>
<?php if(isset($_GET['terkait']))echo '<div class="alert alert-warning py-2">Produk tidak bisa dihapus karena sudah ada di riwayat pesanan/ulasan. Kosongkan stoknya agar tidak bisa dibeli.</div>'; ?>
<form id="form" method="post" enctype="multipart/form-data" class="card pr-form"><?= csrf_field() ?>
  <input type="hidden" name="id" value="<?=$ed['id']?>">
  <input type="hidden" name="isi_per_dus" value="<?=(int)$ed['isi_per_dus']?>">
  <div class="pr-head">
    <h5><i class="bi <?=$ed['id']?'bi-pencil-square':'bi-box-seam'?>"></i> <?=$ed['id']?'Edit Produk':'Tambah Produk'?></h5>
    <?php if($ed['id']): ?><a class="pr-cancel" href="produk.php"><i class="bi bi-x-lg"></i> Batal Edit</a><?php endif; ?>
  </div>
  <div class="pr-grid">
    <div class="pr-field w4"><label>Nama Produk</label><input name="nama" class="form-control" placeholder="Contoh: Shampoo Pantene" value="<?=e($ed['nama'])?>" required></div>
    <div class="pr-field w4"><label>Kategori</label><input name="kategori" list="kt" class="form-control" placeholder="Contoh: Sembako" value="<?=e($ed['kategori'])?>" required>
      <datalist id="kt"><?php foreach(q("SELECT nama FROM kategori ORDER BY nama") as $c)echo '<option>'.e($c['nama']);?></datalist></div>
    <div class="pr-field w4"><label>Harga Beli / Dus (Rp)</label><input type="number" min="0" name="harga_beli" class="form-control" placeholder="0" value="<?=$ed['harga_beli']?>" required></div>
    <div class="pr-field w4"><label>Harga Jual / Satuan (Rp)</label><input type="number" min="1" name="harga_jual" class="form-control" placeholder="0" value="<?=$ed['harga_jual']?>" required></div>
    <div class="pr-field w2"><label>Stok</label><input type="number" min="0" name="stok" class="form-control" placeholder="0" value="<?=$ed['id']?$ed['stok']:''?>"></div>
    <div class="pr-field w2"><label>Satuan</label><input name="satuan" list="st" class="form-control" placeholder="pcs" value="<?=e($ed['satuan']??'')?>">
      <datalist id="st"><option>pcs<option>renteng<option>ball<option>pack<option>pads<option>papan<option>dus</datalist></div>
    <div class="pr-field w4"><label>Foto Produk <small>(jpg/png/webp, maks 4 MB)</small></label>
      <input type="file" id="gambar" name="gambar" accept="image/*" hidden>
      <button type="button" class="pr-pick" onclick="document.getElementById('gambar').click()"><i class="bi bi-cloud-arrow-up"></i> Pilih Foto</button>
      <small id="prNamaFile" class="pr-file-name">Belum ada foto dipilih</small></div>
    <div class="pr-submit"><button class="btn btn-m"><?=$ed['id']?'<i class="bi bi-save"></i> Simpan':'<i class="bi bi-plus-lg"></i> Tambah Produk'?></button></div>
  </div>
</form>
<script>document.getElementById('gambar').addEventListener('change',function(){var n=this.files[0]?this.files[0].name:'Belum ada foto dipilih';document.getElementById('prNamaFile').textContent=n;});</script>
<div class="adm-search" style="max-width:440px">
  <form method="get" style="flex:1">
    <div class="as-box"><i class="bi bi-search"></i>
    <input name="q" id="cariAdm" autocomplete="off" placeholder="Ketik nama atau kategori produk..." value="<?=e($_GET['q']??'')?>">
    <button type="submit" class="as-go" title="Cari"><i class="bi bi-arrow-right"></i></button></div>
  </form>
  <?php if(!empty($_GET['q'])):?><a class="as-clear" href="produk.php"><i class="bi bi-x-lg"></i> Reset</a><?php endif;?>
</div>
<table id="tbProduk" class="table bg-white align-middle table-sm"><tr><th></th><th>Nama</th><th>Kategori</th><th>Harga Jual</th><th>Stok</th><th>Status</th><th class="text-center">Aksi</th></tr>
<?php foreach(q("SELECT * FROM produk WHERE nama LIKE ? OR kategori LIKE ? ORDER BY nama",["%".trim($_GET["q"]??"")."%","%".trim($_GET["q"]??"")."%"]) as $p)echo '<tr><td><img src="'.img_thumb($p, 48).'" width="48" height="48" class="rounded prod-thumb" loading="lazy" decoding="async"></td><td>'.e($p['nama']).'</td><td>'.e($p['kategori']).'</td><td>'.rp($p['harga_jual']).' <small class="text-secondary">/ '.e(sat($p)).'</small></td><td>'.$p['stok'].' '.e(sat($p)).'</td><td><span class="badge bg-'.($p['stok']>0?'success':'danger').'">'.($p['stok']>0?'Aktif':'Habis').'</span></td><td class="text-center"><a href="?edit='.$p['id'].'" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a> <form method="post" class="d-inline" onsubmit="return confirm(\'Hapus?\')">'.csrf_field().'<button name="hapus" value="'.$p['id'].'" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>';?></table><p id="admKosong" class="text-center text-secondary py-3" style="display:none">Produk tidak ditemukan.</p>
<script>(function(){var i=document.getElementById('cariAdm'),rows=[].slice.call(document.querySelectorAll('#tbProduk tr')).slice(1),k=document.getElementById('admKosong');
function f(){var q=i.value.trim().toLowerCase(),n=0;rows.forEach(function(r){var ok=!q||r.textContent.toLowerCase().indexOf(q)>-1;r.style.display=ok?'':'none';if(ok)n++});k.style.display=n?'none':''}
i.addEventListener('input',f);f()})();</script><?php foot();
