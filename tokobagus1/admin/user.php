<?php require_once __DIR__ . '/../layout.php'; need('admin');
if(isset($_POST['hapus'])){
  $hid=(int)$_POST['hapus'];
  if(q("SELECT COUNT(*) c FROM transaksi WHERE user_id=?",[$hid])->fetch()['c']>0){
    header('Location: user.php?terkait=1');exit;
  }
  q("DELETE FROM users WHERE id=? AND role='pelanggan'",[$hid]);
  q("DELETE FROM ulasan WHERE user_id=?",[$hid]); /* ulasan ikut terhapus agar hitungan konsisten */
  header('Location: user.php');exit;
}
head('User');
if(isset($_GET['terkait']))echo '<div class="alert alert-warning py-2">Pelanggan tidak bisa dihapus karena masih memiliki riwayat pesanan.</div>';
?><h4>Data Pelanggan</h4><table class="table bg-white align-middle"><tr><th>Nama</th><th>Username</th><th>Password</th><th>Telp</th><th>Alamat</th><th class="text-center">Aksi</th></tr>
<?php foreach(q("SELECT * FROM users WHERE role='pelanggan' ORDER BY id DESC") as $u){
if(!empty($u['pw_plain'])){
  $pid='pw-'.$u['id'];
  $pwl=max(4,strlen($u['pw_plain']));
  $pw='<div class="d-flex align-items-center gap-1"><input type="password" id="'.$pid.'" value="'.e($u['pw_plain']).'" readonly class="form-control form-control-sm border-0 p-0" style="width:'.$pwl.'ch;background:transparent">'
     .'<button type="button" class="btn btn-sm btn-outline-secondary border-0 p-0 px-1" onclick="tp(\''.$pid.'\',this)" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button></div>';
} else {
  $pw='<span class="text-secondary">-</span>';
}
echo '<tr><td>'.e($u['nama']).'</td><td>'.e($u['username']).'</td><td>'.$pw.'</td>'
 .'<td>'.e($u['telp']).'</td><td>'.e($u['alamat']).'</td>'
 .'<td class="text-center"><form method="post" class="d-inline" onsubmit="return confirm(\'Hapus pelanggan?\')">'.csrf_field().'<button name="hapus" value="'.$u['id'].'" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>';
}?></table>
<script>
function tp(id,b){var i=document.getElementById(id);if(!i)return;var show=i.type==='password';i.type=show?'text':'password';b.innerHTML='<i class="bi '+(show?'bi-eye-slash':'bi-eye')+'"></i>';b.setAttribute('aria-label',show?'Sembunyikan password':'Tampilkan password');}
</script>
<?php foot();
