<?php require_once __DIR__ . '/../layout.php'; need('admin');
if(isset($_POST['set_id'])){q("UPDATE produk SET stok=GREATEST(0,?) WHERE id=?",[(int)$_POST['set_stok'],$_POST['set_id']]);header('Location: stok.php');exit;}
if(isset($_POST['set_isi'])){q("UPDATE produk SET isi_per_dus=GREATEST(1,?) WHERE id=?",[(int)$_POST['set_isi_val'],$_POST['set_isi']]);header('Location: stok.php');exit;}
$cari = trim($_GET['cari'] ?? '');
$where = $cari !== '' ? "WHERE nama LIKE ?" : "";
$params = $cari !== '' ? ["%$cari%"] : [];
head('Stok');?><h4>Manajemen Stok</h4>
<?php
$total = (int)q("SELECT COUNT(*) n FROM produk WHERE stok<=10")->fetch()['n'];
$habis = (int)q("SELECT COUNT(*) n FROM produk WHERE stok<=0")->fetch()['n'];
$menipis = $total - $habis;
?>
<?php if($total > 0): ?>
<div class="alert <?= $habis>0 ? 'alert-danger' : 'alert-warning' ?> d-flex align-items-start gap-2 border-0 shadow-sm" style="border-radius:12px" role="alert">
    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
    <div>
        <div class="fw-bold">Peringatan Stok Menipis Otomatis</div>
        <div style="font-size:14px">
            <?php if($habis>0): ?><b><?= $habis ?></b> produk <b>stok habis</b> (0)<?php if($menipis>0): ?> &middot; <?php endif;?><?php endif;?>
            <?php if($menipis>0): ?><b><?= $menipis ?></b> produk <b>stok menipis</b> (1&ndash;10)<?php endif;?>
            &mdash; segera isi ulang stok melalui kolom di bawah.
        </div>
    </div>
</div>
<?php else: ?>
<div class="alert alert-success d-flex align-items-center gap-2 border-0 shadow-sm mb-3" style="border-radius:12px" role="status">
    <i class="bi bi-check-circle-fill"></i><div>Semua stok produk aman (di atas 10).</div>
</div>
<?php endif;?>
<p class="text-secondary">Isi angka <b>Isi/dus</b> dan <b>Stok</b> lalu tekan <b>Set</b> untuk menetapkan nilai akhir. Stok yang habis (0) dapat diisi kembali melalui kolom ini.</p>
<div class="adm-search">
    <form method="get" style="flex:1;max-width:320px">
        <div class="as-box"><i class="bi bi-search"></i>
        <input type="text" name="cari" id="cariStok" placeholder="Cari produk..." value="<?=e($cari)?>">
        <button type="submit" class="as-go" title="Cari"><i class="bi bi-arrow-right"></i></button></div>
    </form>
    <?php if($cari):?><a class="as-clear" href="stok.php"><i class="bi bi-x-lg"></i> Batal</a><?php endif;?>
</div>
<table class="table bg-white align-middle table-sm"><tr><th>Produk</th><th>Harga</th><th>Isi / Dus</th><th>Stok</th></tr>
<?php foreach(q("SELECT * FROM produk $where ORDER BY stok,nama",$params) as $p){$s=sat($p);
echo '<tr class="'.($p['stok']<=0?'table-danger':($p['stok']<=10?'table-warning':'')).'">';
echo '<td><b>'.e($p['nama']).'</b><small class="text-secondary d-block">Satuan: '.e($s).($p['isi_per_dus']>1?' &middot; 1 dus = '.(int)$p['isi_per_dus'].' '.e($s):'').'</small></td>';
echo '<td class="text-nowrap"><b>'.rp($p['harga_jual']).'</b> / '.e($s).'<br><small class="text-secondary">1 dus = '.rp($p['harga_jual']*(int)$p['isi_per_dus']).'</small></td>';
echo '<td><form method="post" class="stk-group">'.csrf_field().'<input type="hidden" name="set_isi" value="'.$p['id'].'"><input type="number" name="set_isi_val" value="'.$p['isi_per_dus'].'" min="1" title="Isi per dus ('.e($s).')"><button name="set_tombol" title="Tetapkan isi per dus"><i class="bi bi-check2"></i></button></form></td>';
echo '<td><form method="post" class="stk-group">'.csrf_field().'<input type="hidden" name="set_id" value="'.$p['id'].'"><input type="number" name="set_stok" value="'.$p['stok'].'" min="0" title="Stok akhir ('.e($s).')"><button name="set_tombol" title="Tetapkan stok akhir"><i class="bi bi-check2"></i></button></form></td>';
echo '</tr>';}?></table>
<script>(function(){
  document.addEventListener('submit',function(e){
    var f=e.target; if(!f.classList||!f.classList.contains('stk-group')||f.dataset.sending) return;
    e.preventDefault(); f.dataset.sending=1;
    var b=f.querySelector('button');
    b.style.animation='stkPop .38s ease';
    setTimeout(function(){f.submit();},300);
  });
})();</script>
<?php foot();