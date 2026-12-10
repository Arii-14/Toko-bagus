<?php
date_default_timezone_set('Asia/Jakarta'); // Medan = WIB
ini_set('session.gc_maxlifetime','2592000'); // agar "Ingat saya" 30 hari bisa bekerja
session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]);
session_start();
/* ---------- Perlindungan CSRF ----------
   Setiap form POST wajib menyertakan token dari sesi (csrf_field()).
   Tanpa ini, situs lain bisa "membuat-buat" request selaku user/admin. */
function csrf_token(){
  if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(16));
  return $_SESSION['csrf'];
}
function csrf_field(){return '<input type="hidden" name="csrf" value="'.csrf_token().'">';}
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'
   && !hash_equals(csrf_token(),(string)($_POST['csrf']??''))){
  /* Jangan pakai 403 biar ErrorDocument server tidak ganti halaman ini */
  http_response_code(200);
  echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sesi Usang - Toko Bagus</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"><style>body{font-family:system-ui,-apple-system,Segoe UI,sans-serif;background:#f8f9fa;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}</style></head><body><div class="card shadow-sm" style="max-width:520px;width:92%"><div class="card-body p-4"><div class="text-center mb-3"><i class="bi bi-clock text-warning" style="font-size:2.5rem"></i></div><h5 class="card-title text-center">Sesi halaman sudah usang</h5><p class="text-center text-muted">Token keamanan halaman ini sudah tidak valid (kemungkinan sesi login telah kadaluarsa saat Anda mengisi pesan). Silakan muat ulang halaman lalu kirim pesan kembali.</p><div class="d-grid gap-2"><button class="btn btn-primary" onclick="location.reload()"><i class="bi bi-arrow-repeat me-1"></i> Muat Ulang Halaman</button><a href="javascript:history.back()" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a></div></div></div></body></html>';
  die;
}
/* ---------- Koneksi database ----------
   Kredensial database di ambil dari file koneksi.php (satu tempat, ramah
   InfinityFree/cPanel) bila file itu ada; bila tidak, pakai XAMPP lokal.
   Panduan mengisi: buka koneksi.php — semuanya sudah berkomentar. */
if (is_file(__DIR__.'/koneksi.php')) require_once __DIR__.'/koneksi.php';
else { $db_host='localhost'; $db_name='tokobagus'; $db_user='root'; $db_pass=''; }
$_opt=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
try{
  $pdo=new PDO('mysql:host='.$db_host.';dbname='.$db_name.';charset=utf8mb4',$db_user,$db_pass,$_opt);
}catch(PDOException $_ex){
  if((int)$_ex->getCode()!==1049)die('<b>Tidak bisa terhubung ke MySQL.</b> Periksa $db_host/$db_user/$db_pass di koneksi.php. Detail: '.htmlspecialchars($_ex->getMessage()));
  // database belum ada -> buat otomatis (di XAMPP bisa; di cPanel biasanya database dibuat dulu secara manual)
  try{
    $pdo=new PDO('mysql:host='.$db_host.';charset=utf8mb4',$db_user,$db_pass,$_opt);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `'.$db_name.'` CHARACTER SET utf8mb4');
    $pdo->exec('USE `'.$db_name.'`');
  }catch(PDOException $_ex2){
    die('<b>Database "'.$db_name.'" belum dibuat.</b> Buat dulu database lewat cPanel/phpMyAdmin hosting lalu import database.sql, dan cek $db_name/$db_user/$db_pass di koneksi.php. Detail: '.htmlspecialchars($_ex2->getMessage()));
  }
}
/* ---------- Zona waktu database = WIB ----------
   Server MySQL InfinityFree umumnya memakai UTC, sehingga NOW() dan
   CURRENT_TIMESTAMP tersimpan/dibaca 7 jam di belakang WIB. Paksa sesi
   MySQL ke +07:00 supaya jam pesan, transaksi, dan refund sesuai WIB. */
try{
  $pdo->exec("SET time_zone = '+07:00'");
}catch(PDOException $_exTz){
  // Sebagian hosting melarang SET time_zone; aplikasi tetap jalan.
}

/* ---------- Auto-instalasi ----------
   Jika tabel belum ada (database masih kosong), import database.sql otomatis.
   Jika database lama sudah berisi data (tabel users ada), TIDAK ada yang dihapus. */
if(!$pdo->query("SHOW TABLES LIKE 'pengaturan'")->fetch()){
  if($pdo->query("SHOW TABLES LIKE 'users'")->fetch()){
    die('<b>Database tokobagus sudah berisi data lama tetapi belum lengkap.</b> Jalankan migrasi.sql lewat phpMyAdmin (tab SQL), lalu muat ulang halaman.');
  }
  $_sql=@file_get_contents(__DIR__.'/database.sql');
  if($_sql===false)die('<b>File database.sql tidak ditemukan</b> di folder tokobagus. Import manual lewat phpMyAdmin.');
  try{
    $_st=$pdo->query($_sql);
    do{}while($_st->nextRowset());
  }catch(PDOException $_ex){
    die('<b>Gagal membuat tabel otomatis.</b> Import database.sql manual lewat phpMyAdmin. Detail: '.htmlspecialchars($_ex->getMessage()));
  }
}
function q($sql,$a=[]){global $pdo;$s=$pdo->prepare($sql);$s->execute($a);return $s;}
function cfg($k,$def=''){static $c=null;if($c===null)$c=q("SELECT k,v FROM pengaturan")->fetchAll(PDO::FETCH_KEY_PAIR);return $c[$k]??$def;}
function rp($n){return 'Rp '.number_format($n,0,',','.');}
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES);}
function asset_url($path){
  /* Deteksi base path web agar asset benar diakses dari root,
     /admin/, atau /pelanggan/ tanpa foto hilang. */
  static $base = null;
  if ($base === null) {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = dirname($script);
    $last = basename($dir);
    /* Jika sedang di subfolder admin/ atau pelanggan/, naik satu level
       ke project root agar path assets/ benar. */
    if ($last === 'admin' || $last === 'pelanggan') {
      $dir = dirname($dir);
    }
    $base = ($dir === '.' || $dir === '/') ? '/' : rtrim($dir, '/') . '/';
  }
  return $base . 'assets/' . ltrim((string)$path, '/');
}
function img($p){
  $g=(string)($p['gambar']??'');
  if($g&&strpos($g,'foto-produk/')!==0&&!preg_match('/^img\.php\?/',$g))$g='foto-produk/'.$g;
  return $g?asset_url(e($g)):asset_url('img.php?n='.urlencode($p['nama']));
}

/* ---------- Foto produk dengan cache thumbnail (cepat di HP, tahan refresh) ---------- *
 * Mengembalikan URL ke img-cache.php yang:
 *   - menyajikan thumbnail berukuran $w px (disimpan di assets/cache/thumbs/)
 *   - diberi header Cache-Control: public, max-age=1 tahun, immutable
 *   - cache-busting otomatis lewat ?v=<mtime file asli>
 * Digunakan di halaman admin agar foto produk tidak hilang saat refresh
 * dan loadingnya ringan di HP Android. */
function img_thumb($p, $w = 60){
  $g=(string)($p['gambar']??'');
  if($g&&strpos($g,'foto-produk/')!==0&&!preg_match('/^img\.php\?/',$g))$g='foto-produk/'.$g;
  if(!$g){
    return asset_url('img.php?n='.urlencode($p['nama']??''));
  }
  $path=__DIR__.'/assets/'.$g;
  $mtime=is_file($path)?(int)filemtime($path):time();
  return asset_url('cache/img-cache.php?src=assets/'.urlencode($g).'&w='.(int)$w.'&v='.$mtime);
}
function noTrx($id){return '#TB'.str_pad($id,5,'0',STR_PAD_LEFT);}

/* ---------- Login ----------
   sudah_login(): cek status login TANPA memaksa pindah ke login.php
   (dipakai di halaman publik seperti index/beranda agar tamu bisa melihat produk).
   need(): dipakai di halaman yang WAJIB login (keranjang, checkout, riwayat, dll).
   Halaman yang sedang dibuka disimpan di session, supaya setelah login
   pengguna dikembalikan ke halaman itu, bukan ke halaman acak. */
/* Base URL proyek (mendukung root domain maupun subfolder seperti /tokobagus). */
function base_url(){
    static $base = null;
    if ($base === null) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
        if (basename($dir) === 'admin' || basename($dir) === 'pelanggan') {
            $dir = rtrim(dirname($dir), '/');
        }
        $base = ($dir === '' || $dir === '.' || $dir === '/') ? '' : $dir;
    }
    return $base;
}
function url_login(){ return base_url() . '/login.php'; }
function url_dashboard($role){
    return base_url() . ($role === 'admin' ? '/admin/index.php' : '/pelanggan/dashboard.php');
}

/* Alihkan tamu ke halaman login dengan notifikasi, lalu simpan halaman tujuan
   supaya setelah login pengguna kembali ke produk/kategori yang diklik. */
function butuh_login($tujuan){
    if (sudah_login()) return;
    $t = aman_tujuan($tujuan, 'pelanggan');
    if ($t !== '') $_SESSION['kembali'] = $t;
    header('Location: ' . url_login() . '?perlu_login=1');
    exit;
}

/* Validasi tujuan redirect setelah login.
   Hanya URL lokal proyek, tidak boleh lintas role, dan tidak boleh memakai
   kata "chat" karena hosting free (InfinityFree/iFastNet) memblokir URL tsb. */
function aman_tujuan($target, $role){
    $target = trim((string)$target);
    if ($target === '' || $target[0] !== '/') return '';
    if (str_starts_with($target, '//') || str_starts_with($target, '/\\')) return '';
    if (preg_match('/[\r\n\\\\]/', $target)) return '';

    // URL lama refund_chat.php -> endpoint baru yang tidak diblokir hosting.
    $target = str_ireplace('refund_chat.php', 'refund_pesan.php', $target);
    if (stripos($target, 'chat') !== false) return '';

    $path = (string)(parse_url($target, PHP_URL_PATH) ?? '');
    $base = base_url();
    if ($path === '') return '';
    if ($base !== '' && $path !== $base && !str_starts_with($path, $base . '/')) return '';

    $rel = $base !== '' ? substr($path, strlen($base)) : $path;
    if ($role === 'pelanggan' && str_starts_with($rel, '/admin/')) return '';
    if ($role === 'admin' && str_starts_with($rel, '/pelanggan/')) return '';

    return $target;
}

function sudah_login(){return !empty($_SESSION['u']['role']);}

/* need(): wajib login. Bisa menerima satu role atau array role.
   - Belum login          -> simpan halaman tujuan lalu ke login.
   - Login tapi salah role -> kembalikan ke dashboard role-nya (bukan 403/loop). */
function need($roles=null){
    $role = (string)($_SESSION['u']['role'] ?? '');

    if ($role === '') {
        $_SESSION['kembali'] = $_SERVER['REQUEST_URI'] ?? '/';
        header('Location: ' . url_login());
        exit;
    }

    if ($roles !== null) {
        $allowed = is_array($roles) ? $roles : [$roles];
        if (!in_array($role, $allowed, true)) {
            header('Location: ' . url_dashboard($role));
            exit;
        }
    }
}

/* ---------- Status & jam buka toko ----------
   Pilihan pemilik (Pengaturan / Dashboard admin): Buka | Hanya Take Away | Tutup
   Di luar jam buka (default 06.30 - 22.00 WIB) toko otomatis dianggap Tutup. */
function jam_fmt($h){return str_replace(':','.',$h);}
function status_toko(){
  $mode=cfg('status_toko','Buka');
  $bk=cfg('jam_buka','06:30');$tt=cfg('jam_tutup','22:00');
  $now=date('H:i');
  $dalamJam=($bk <= $tt) ? ($now>=$bk && $now<$tt) : ($now>=$bk || $now<$tt);
  if($mode==='Tutup')   return ['efektif'=>'tutup','label'=>'Tutup','pesan'=>'Toko sedang tutup. Anda tetap bisa melihat produk, tetapi belum bisa checkout.','mode'=>$mode];
  if(!$dalamJam)        return ['efektif'=>'tutup','label'=>'Tutup','pesan'=>'Toko buka pukul '.jam_fmt($bk).' - '.jam_fmt($tt).' WIB. Silakan kembali saat jam buka.','mode'=>$mode];
  if($mode==='Hanya Take Away') return ['efektif'=>'takeaway','label'=>'Hanya Take Away','pesan'=>'Hari ini hanya melayani take away (ambil di toko).','mode'=>$mode];
  return ['efektif'=>'buka','label'=>'Buka','pesan'=>'Buka sampai pukul '.jam_fmt($tt).' WIB.','mode'=>$mode];
}
function min_antar(){return max(1,(int)cfg('min_antar_qty',20));}

/* ---------- Upload foto bukti (ulasan / refund / profil / QRIS) ----------
   Mengembalikan array nama file. Error dikembalikan lewat $err. */
function simpan_foto($field,$prefix,&$err,$max=3){
  $out=[];$err='';
  if(empty($_FILES[$field]['name']))return $out;
  $n=$_FILES[$field]['name'];
  $names=is_array($n)?$n:[$n];
  $tmps=is_array($n)?$_FILES[$field]['tmp_name']:[$_FILES[$field]['tmp_name']];
  $errs=is_array($n)?$_FILES[$field]['error']:[$_FILES[$field]['error']];
  $sizes=is_array($n)?$_FILES[$field]['size']:[$_FILES[$field]['size']];
  $dir=__DIR__.'/assets/uploads';
  if(!is_dir($dir))@mkdir($dir,0777,true);
  $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
  foreach($names as $i=>$nm){
    if($nm==='')continue;
    if(count($out)>=$max){break;}
    if($errs[$i]!==UPLOAD_ERR_OK){$err='Upload foto gagal, coba lagi.';return [];}
    if($sizes[$i]>4*1024*1024){$err='Ukuran foto maksimal 4 MB.';return [];}
    $info=@getimagesize($tmps[$i]);
    if(!$info||!isset($ext[$info['mime']])){$err='File harus berupa foto JPG, PNG, atau WEBP.';return [];}
    $fn=$prefix.'-'.bin2hex(random_bytes(6)).'.'.$ext[$info['mime']];
    if(!move_uploaded_file($tmps[$i],$dir.'/'.$fn)){$err='Foto tidak dapat disimpan (cek izin folder assets/uploads).';return [];}
    optimasi_gambar($dir.'/'.$fn,900,80);
    $out[]='uploads/'.$fn;
  }
  return $out;
}
function foto_list($s){return array_values(array_filter(explode(',',(string)$s)));}

/* ---------- URL foto upload yang tahan path lama ----------
   Dulu sebagian data bisa tersimpan sebagai "uploads/xxx.jpg",
   "assets/uploads/xxx.jpg", atau hanya "xxx.jpg". Fungsi ini mencari
   file di lokasi yang wajar lalu membangun URL yang benar, supaya foto
   bukti refund/ulasan tidak 404 di halaman admin maupun pelanggan. */
function foto_resolve($f){
  $f = str_replace('\\','/',trim((string)$f));
  if ($f === '') return null;
  if (preg_match('~^https?://~i',$f)) return ['url'=>$f,'path'=>null];

  $f   = ltrim($f,'/');
  $rel = str_starts_with($f,'assets/') ? substr($f,7) : $f;

  $cand = [$rel];
  if (strpos($rel,'/') === false) $cand[] = 'uploads/'.$rel;
  $cand[] = 'uploads/'.basename($rel);
  foreach (array_unique($cand) as $c){
    $p = __DIR__.'/assets/'.$c;
    if (is_file($p)) return ['url'=>asset_url($c),'path'=>$p];
  }

  /* Format lama: folder uploads/ langsung di root proyek. */
  foreach (array_unique([$f,$rel,'uploads/'.basename($rel)]) as $c){
    $c = ltrim($c,'/');
    if ($c === '') continue;
    $p = __DIR__.'/'.$c;
    if (is_file($p)) return ['url'=>base_url().'/'.$c,'path'=>$p];
  }
  return null;
}
function foto_url($f){
  $r = foto_resolve($f);
  if ($r) return $r['url'];
  /* Fallback: tebak lokasi standar agar tetap ada URL. */
  $f = str_replace('\\','/',trim((string)$f));
  $f = ltrim($f,'/');
  if (str_starts_with($f,'assets/')) $f = substr($f,7);
  if (strpos($f,'/') === false) $f = 'uploads/'.$f;
  return asset_url($f);
}
function foto_ada($f){
  $f = trim((string)$f);
  if (preg_match('~^https?://~i',$f)) return true;
  return foto_resolve($f) !== null;
}

/* ---------- Optimasi gambar (hemat paket data & jaga lag saat hosting) ----------
   Bila ekstensi GD tersedia (umum di hosting), gambar dikecilkan s/d lebar $max
   px dan disimpan sebagai JPG berkualitas 80. Jika GD tidak ada (XAMPP default),
   file asli dipakai apa adanya. */
function optimasi_gambar($path,$max=900,$q=80){
  if(!function_exists('imagecreatetruecolor'))return false;
  $info=@getimagesize($path);if(!$info)return false;
  [$w,$h]=[$info[0],$info[1]];
  if($w<=$max&&filesize($path)<180*1024)return false; /* sudah kecil */
  $pw=$max;$ph=(int)round($h*$max/$w);
  switch($info['mime']){
    case 'image/jpeg':$im=@imagecreatefromjpeg($path);break;
    case 'image/png':$im=@imagecreatefrompng($path);break;
    case 'image/webp':$im=@imagecreatefromwebp($path);break;
    default:return false;
  }
  if(!$im)return false;
  $out=@imagecreatetruecolor($pw,$ph);
  if(!$out){imagedestroy($im);return false;}
  imagecopyresampled($out,$im,0,0,0,0,$pw,$ph,$w,$h);
  $ok=false;
  if($info['mime']==='image/png'){$ok=@imagepng($out,$path,8);}
  else{$ok=@imagejpeg($out,$path,$q);}
  imagedestroy($im);imagedestroy($out);
  return $ok;
}

/* ---------- Konversi otomatis ke WEBP (upload foto produk admin) ----------
   Buka gambar JPG/PNG/WEBP, resize ke lebar maksimal 900 px, simpan sebagai
   WEBP berkualitas 85. Mengurangi ukuran file agar loading lebih cepat di HP
   Android. Jika GD tidak tersedia, file asli dipakai apa adanya. */
function optimasi_gambar_webp($path,$max=900,$q=85){
  if(!function_exists('imagecreatetruecolor')||!function_exists('imagewebp'))return false;
  $info=@getimagesize($path);if(!$info)return false;
  [$w,$h]=[$info[0],$info[1]];
  $scale = $w > $max ? ($max / $w) : 1;
  $pw = (int)round($w * $scale);
  $ph = (int)round($h * $scale);
  switch($info['mime']){
    case 'image/jpeg': $im = @imagecreatefromjpeg($path); break;
    case 'image/png':  $im = @imagecreatefrompng($path);  break;
    case 'image/webp': $im = @imagecreatefromwebp($path); break;
    default: return false;
  }
  if(!$im) return false;
  $out = @imagecreatetruecolor($pw, $ph);
  if(!$out){ imagedestroy($im); return false; }
  imagealphablending($out, false);
  imagesavealpha($out, true);
  $bg = imagecolorallocate($out, 255, 255, 255);
  imagefill($out, 0, 0, $bg);
  imagecopyresampled($out, $im, 0, 0, 0, 0, $pw, $ph, $w, $h);
  $ok = @imagewebp($out, $path, $q);
  imagedestroy($im); imagedestroy($out);
  return $ok;
}

/* ---------- Label & badge ---------- */
function badge_status($s){
  $m=['Menunggu'=>'warn','Diproses'=>'orange','Siap Diambil'=>'info','Dikirim'=>'green','Selesai'=>'blue','Dibatalkan'=>'red'];
  return '<span class="gh-badge b-'.($m[$s]??'gray').'">'.e($s).'</span>';
}
function badge_bayar($s){return '<span class="gh-badge b-'.($s==='Lunas'?'green':'warn').'">'.e($s).'</span>';}
function badge_refund($s){
  $m=['Diajukan'=>'warn','Disetujui'=>'info','Ditolak'=>'red','Dana Dikembalikan'=>'green'];
  return '<span class="gh-badge b-'.($m[$s]??'gray').'">'.e($s).'</span>';
}
function tgl_id($t){$ts=strtotime((string)$t);return $ts?date('d M Y H:i',$ts):'-';}

/* ---------- Pesan sementara (flash) ---------- */
function flash($type,$msg){$_SESSION['flash']=[$type,$msg];}
function flash_html(){
  if(empty($_SESSION['flash']))return '';
  [$t,$m]=$_SESSION['flash'];unset($_SESSION['flash']);
  $cls=['ok'=>'n-ok','err'=>'n-err','info'=>'n-info'][$t]??'n-info';
  $ic=['ok'=>'bi-check-circle','err'=>'bi-exclamation-circle','info'=>'bi-info-circle'][$t]??'bi-info-circle';
  return '<div class="gh-note '.$cls.'"><i class="bi '.$ic.'"></i><div>'.$m.'</div></div>';
}
function ikon_kategori($k){
  $m=['Mie Instan'=>'bi-cup-hot','Sembako'=>'bi-basket','Rokok'=>'bi-fire','Bayi & Susu'=>'bi-emoji-smile','Kebersihan'=>'bi-droplet'];
  return $m[$k]??'bi-box-seam';
}
function aman_back($b,$def='index.php'){
  return preg_match('/^[a-z_]+\.php(\?[\w=&%+\-.]*)?(#\w+)?$/i',(string)$b)?$b:$def;
}

/* ---------- Aturan refund ----------
   Bisa diajukan jika: pesanan Selesai & Lunas, masih dalam batas hari (Pengaturan),
   atau pesanan Dibatalkan tetapi sudah dibayar. Satu pengajuan per pesanan. */
function refund_status_order($o){
  $r=q("SELECT status FROM refund WHERE transaksi_id=? ORDER BY id DESC LIMIT 1",[$o['id']])->fetch();
  if($r)return [false,'Pengajuan refund untuk pesanan ini sudah ada (status: '.$r['status'].').'];
  if($o['status']==='Dibatalkan')
    return $o['status_bayar']==='Lunas'?[true,'']:[false,'Pesanan dibatalkan dan belum dibayar, tidak ada dana yang perlu dikembalikan.'];
  if($o['status']!=='Selesai')return [false,'Refund dapat diajukan setelah pesanan berstatus Selesai.'];
  if($o['status_bayar']!=='Lunas')return [false,'Refund hanya untuk pesanan yang sudah dibayar.'];
  $hari=max(1,(int)cfg('refund_hari',3));
  $dasar=strtotime($o['tgl_selesai']?:$o['tgl']);
  if($dasar+$hari*86400<time())return [false,'Batas pengajuan refund ('.$hari.' hari setelah pesanan selesai) sudah lewat.'];
  return [true,''];
}

/* ---------- Pesan/percakapan refund ----------
   Dipakai bersama oleh halaman pelanggan dan admin supaya kedua sisi
   benar-benar membaca & menulis ke percakapan yang sama. */
function refund_pesan_ambil($refund_id){
  return q("SELECT c.*, u.nama FROM refund_chat c
            LEFT JOIN users u ON u.id=c.user_id
            WHERE c.refund_id=? ORDER BY c.tgl, c.id", [(int)$refund_id])->fetchAll();
}
function refund_pesan_kirim($refund_id,$user_id,$role,$pesan){
  $pesan = trim((string)$pesan);
  $pesan = function_exists('mb_substr') ? mb_substr($pesan,0,1000) : substr($pesan,0,1000);
  if ($pesan === '') return false;
  q("INSERT INTO refund_chat(refund_id,user_id,role,pesan) VALUES(?,?,?,?)",
    [(int)$refund_id,(int)$user_id,$role === 'admin' ? 'admin' : 'pelanggan',$pesan]);
  return true;
}

/* ---------- Migrasi sekali jalan: kategori "Mie Instan" digabung ke "Sembako" ---------- */
if(cfg('mig_mie_sembako')!=='1'){
  q("UPDATE produk SET kategori='Sembako' WHERE kategori='Mie Instan'");
  q("REPLACE INTO pengaturan VALUES('mig_mie_sembako','1')");
}

/* ---------- Migrasi sekali jalan: pasang foto produk (assets/foto-*.jpg) ----------
   Hanya mengisi produk yang gambarnya masih kosong, jadi upload manual admin tidak tertimpa. */
if(cfg('mig_foto_produk')!=='4'){
  $_foto=['Indomie Soto Medan'=>'foto-indomie-soto-medan.jpg','Indomie Kari Ayam'=>'foto-indomie-kari-ayam.jpg',
  'Indomie Goreng'=>'foto-indomie-goreng.jpg','Indomie Ayam Geprek'=>'foto-indomie-ayam-geprek.jpg',
  '100 Goreng'=>'foto-100-goreng.jpg','100 Soto'=>'foto-100-soto.jpg','Ekonomi Kuah'=>'foto-ekonomi-kuah.jpg',
  'Ekonomi Goreng'=>'foto-ekonomi-goreng.jpg','Indomie Kuah'=>'foto-indomie-kuah.jpg','GM 16'=>'foto-gm-16.jpg',
  'GM 12'=>'foto-gm-12.jpg','GP'=>'foto-gp.jpg','MAGNUM'=>'foto-magnum.jpg','MARLBORO 20'=>'foto-marlboro-20.jpg',
  'MARLBORO 12'=>'foto-marlboro-12.jpg','GALAN 12'=>'foto-galan-12.jpg','GALAN 10'=>'foto-galan-10.jpg',
  'GAJAH BARU'=>'foto-gajah-baru.jpg','MANSION H'=>'foto-mansion-h.jpg','MANSION K'=>'foto-mansion-k.jpg',
  'INSTA MERAH'=>'foto-insta-merah.jpg','HARMONI'=>'foto-harmoni.jpg','3VO'=>'foto-3vo.jpg',
  'Baby Happy ukuran M'=>'foto-baby-happy-ukuran-m.jpg','Baby Happy ukuran L'=>'foto-baby-happy-ukuran-l.jpg',
  'Baby Happy ukuran S'=>'foto-baby-happy-ukuran-s.jpg','Baby Happy ukuran XL'=>'foto-baby-happy-ukuran-xl.jpg',
  'Cherami'=>'foto-cherami.jpg','Cheriami'=>'foto-cherami.jpg','BOSCO'=>'foto-bosco.jpg','MANGNUM KRETEK'=>'foto-mangnum-kretek.jpg',
  'CLUB X'=>'foto-club-x.jpg','DUNHILL P'=>'foto-dunhill-p.jpg','CHIEF'=>'foto-chief.jpg','DJALU'=>'foto-djalu.jpg',
  'Gudang Garam Filter'=>'foto-gp.jpg',
  'Mie Goreng Gaga 100'=>'foto-100-goreng.jpg','Mie Kuah Soto Gaga 100'=>'foto-100-soto.jpg',
  'Gudang Garam Merah 16'=>'foto-gm-16.jpg','Gudang Garam Merah 12'=>'foto-gm-12.jpg',
  'Magnum Filter'=>'foto-magnum.jpg','Magnum Kretek'=>'foto-mangnum-kretek.jpg',
  'Dunhill Putih'=>'foto-dunhill-p.jpg','MANSION Hitam'=>'foto-mansion-h.jpg','Mansion Kuning'=>'foto-mansion-k.jpg'];
  foreach($_foto as $_n=>$_g){
    if(is_file(__DIR__.'/assets/'.$_g)) q("UPDATE produk SET gambar=? WHERE nama=? AND (gambar IS NULL OR gambar='')",[$_g,$_n]);
  }
  q("REPLACE INTO pengaturan VALUES('mig_foto_produk','4')");
}

/* ---------- Migrasi: satuan jual produk (pcs, renteng, ball, slop, dst.) ---------- */
try{$pdo->query("SELECT satuan FROM produk LIMIT 1");}catch(Exception $_ex){
  try{$pdo->exec("ALTER TABLE produk ADD COLUMN satuan VARCHAR(15) NOT NULL DEFAULT 'pcs'");}catch(Exception $_ex2){}
}
try{$pdo->query("SELECT satuan FROM transaksi_item LIMIT 1");}catch(Exception $_ex){
  try{
    $pdo->exec("ALTER TABLE transaksi_item ADD COLUMN satuan VARCHAR(15) NULL");
    q("UPDATE transaksi_item i LEFT JOIN produk p ON p.id=i.produk_id SET i.satuan=p.satuan");
  }catch(Exception $_ex2){}
}
if(cfg('mig_satuan')!=='1'){
  try{
    q("UPDATE produk SET satuan='renteng' WHERE nama IN ('Shampoo Dove','Shampoo Emeron','Shampoo Lifebuoy','Shampoo Pantene','Shampoo Sunslik','Shampoo Tresemme','Shampoo Zinc','Laurier Active Day','Daun Sirih Night','Royco','Royco 100gr','Sajiku Serba Guna','Soffel Jeruk','Soffel Bengkoang')");
    q("UPDATE produk SET satuan='pack' WHERE nama IN ('Soffel Jeruk 1 pack','Soffel Bengkoang 1 pack')");
    q("UPDATE produk SET satuan='ball' WHERE nama='Hers Protex Comfort'");
    q("UPDATE produk SET satuan='pads' WHERE nama='Comfort Night 2 in 1'");
    q("UPDATE produk SET satuan='papan' WHERE nama='Telur 1 papan'");
    q("UPDATE produk SET satuan='dus' WHERE nama IN ('Aqua Sedang 1 dus','Aqua Besar 1 dus')");
    q("UPDATE produk SET satuan='pcs' WHERE kategori='Rokok'");
    q("UPDATE transaksi_item i LEFT JOIN produk p ON p.id=i.produk_id SET i.satuan=p.satuan");
    q("REPLACE INTO pengaturan VALUES('mig_satuan','1')");
  }catch(Exception $_ex){}
}
/* Satuan tampil: fallback 'pcs' jika kosong */
function sat($p){$s=trim((string)($p['satuan']??''));return $s!==''?$s:'pcs';}

/* ---------- Migrasi: isi/dus yang sesuai isi produk asli ----------
   Satuan pcs/renteng/pads: 1 dus berisi 20.
   Rokok: 1 dus berisi 10 (slop). Produk besar (satuan dus/pack/ball/papan): tetap 1. */
if(cfg('mig_isi_dus')!=='1'){
  try{
    q("UPDATE produk SET isi_per_dus=20 WHERE isi_per_dus=1 AND satuan IN ('pcs','renteng','slop','pads')");
    q("UPDATE produk SET isi_per_dus=10 WHERE kategori='Rokok' AND isi_per_dus<>10");
    /* penyesuaian dengan isi produk asli */
    q("UPDATE produk SET isi_per_dus=24 WHERE nama IN ('Aqua Sedang','Aqua Besar') AND isi_per_dus<>24");
    q("UPDATE produk SET isi_per_dus=30 WHERE nama='Telur 1'");
    q("REPLACE INTO pengaturan VALUES('mig_isi_dus','1')");
  }catch(Exception $_ex){}
}

/* ---------- Migrasi: refund tidak boleh dobel (satu pengajuan per pesanan) ---------- */
if(cfg('mig_refund_uniq')!=='1'){
  $dup=q("SELECT COUNT(*) c FROM (SELECT transaksi_id FROM refund GROUP BY transaksi_id HAVING COUNT(*)>1) d")->fetch()['c'];
  if((int)$dup===0){
    try{ q("ALTER TABLE refund ADD UNIQUE KEY uq_refund_trx (transaksi_id);"); }catch(Exception $_ex2){}
    q("REPLACE INTO pengaturan VALUES('mig_refund_uniq','1')");
  }
  /* jika masih ada duplikat, index tidak dipasang agar tidak menggagalkan INSERT;
     data dibaca admin lewat halaman Refund untuk dibersihkan manual */
}

/* ---------- Migrasi sekali jalan: kolom pw_plain untuk tampilkan password pelanggan di admin ----------
   Password hash (password_hash) tidak bisa dikembalikan ke teks asli,
   jadi simpan juga versi plain-nya khusus agar bisa dilihat admin di user.php. */
try{
  $pdo->query("SELECT pw_plain FROM users LIMIT 1");
}catch(Exception $_ex){
  try{ q("ALTER TABLE users ADD COLUMN pw_plain VARCHAR(100) NULL"); }catch(Exception $_ex2){}
}

/* ---------- Migrasi sekali jalan: tabel refund_chat ----------
    Tabel untuk percakapan antara admin dan pelanggan terkait refund. */
try{
  $pdo->query("SELECT 1 FROM refund_chat LIMIT 1");
}catch(Exception $_ex){
  try{
    q("CREATE TABLE refund_chat(id INT AUTO_INCREMENT PRIMARY KEY, refund_id INT NOT NULL, user_id INT NOT NULL, role ENUM('pelanggan','admin') NOT NULL, pesan TEXT NOT NULL, tgl TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(refund_id), INDEX(user_id))");
  }catch(Exception $_ex2){}
}

/* ---------- Chat refund otomatis dihapus setelah 24 jam ----------
   Dijalankan maksimal sekali per 5 menit agar tidak membebani tiap request. */
$_lastChatClean = $_SESSION['chat_cleanup_at'] ?? 0;
if(time() - $_lastChatClean > 300){
  try{ q("DELETE FROM refund_chat WHERE tgl < (NOW() - INTERVAL 1 DAY)"); }catch(Exception $_ex){}
  $_SESSION['chat_cleanup_at'] = time();
}

/* ---------- Migrasi sekali jalan: tabel kategori ----------
   Sebelumnya menambah kategori membuat produk palsu "Kategori: X" (stok 0),
   sehingga ikut muncul di halaman Stok. Sekarang kategori punya tabel sendiri
   sehingga bisa ditambah/diubah/dihapus tanpa mengotori daftar produk. */
if(cfg('mig_kategori')!=='1'){
  try{
    q("CREATE TABLE IF NOT EXISTS kategori(id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(40) NOT NULL UNIQUE)");
    q("INSERT IGNORE INTO kategori(nama) SELECT DISTINCT kategori FROM produk WHERE kategori IS NOT NULL AND kategori<>''");
    q("DELETE FROM produk WHERE nama LIKE 'Kategori: %' AND stok=0 AND harga_beli=0 AND harga_jual=0");
    q("REPLACE INTO pengaturan VALUES('mig_kategori','1')");
  }catch(Exception $_ex){}
}