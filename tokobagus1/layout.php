<?php
require_once 'config.php';

/* Menu sidebar pelanggan (sesuai desain L1) */
function menu_pelanggan(){
    return [
        'beranda'   => ['dashboard.php',                 'bi-house-door',     'Beranda'],
        'kategori'  => ['katalog.php?hal=kategori',  'bi-grid',           'Kategori'],
        'produk'    => ['katalog.php',               'bi-box-seam',       'Produk'],
        'keranjang' => ['kasir.php',                 'bi-cart3',          'Keranjang'],
        'pesanan'   => ['transaksi.php',             'bi-receipt',        'Pesanan'],
        'ulasan'    => ['ulasan.php',                'bi-chat-square-text', 'Ulasan'],
        'refund'    => ['refund.php',                'bi-arrow-counterclockwise', 'Refund'],
        'akun'      => ['akun.php',                  'bi-person',         'Akun'],
    ];
}

function head($t, $active = '')
{
    $u   = $_SESSION['u'] ?? null;
    $adm = ($u['role'] ?? '') === 'admin';
    $toko = e(cfg('nama_toko'));

    echo '<!doctype html><html lang="id"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">';
    echo '<title>' . e($t) . ' - ' . $toko . '</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">';
    echo '<link href="' . asset_url('style.css') . '" rel="stylesheet">';

    /* ================= ADMIN (desain L2) ================= */
    if ($adm) {
        $cur = basename($_SERVER['SCRIPT_NAME'], '.php');
        if ($cur === 'struk') $cur = 'transaksi';
        $st = status_toko();

        // lencana angka di sidebar
        $bd = q("SELECT
            (SELECT COUNT(*) FROM transaksi WHERE status='Menunggu') pesan,
            (SELECT COUNT(*) FROM refund WHERE status='Diajukan') rf,
            (SELECT COUNT(*) FROM produk WHERE stok<=10) low")->fetch();
        $nav = [
            ['index',      'bi-grid-1x2-fill',          'Dashboard', 0],
            ['produk',     'bi-box-seam',               'Produk',    0],
            ['kategori',   'bi-tags',                   'Kategori',  0],
            ['stok',       'bi-boxes',                  'Stok',      (int)$bd['low']],
            ['transaksi',  'bi-receipt',                'Pesanan',   (int)$bd['pesan']],
            ['user',       'bi-people',                 'Pelanggan', 0],
            ['refund',     'bi-arrow-counterclockwise', 'Refund',    (int)$bd['rf']],
            ['ulasan',     'bi-chat-square-text',       'Ulasan',    0],
            ['laporan',    'bi-bar-chart-line',         'Laporan',   0],
            ['pengaturan', 'bi-gear',                   'Pengaturan',0],
        ];

        echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">';
        echo '<link href="' . asset_url('customer.css?v=21') . '" rel="stylesheet">';

        echo '<meta name="theme-color" content="#0e7d64">'; /* bilah status hijau di HP saat admin */
        echo '<link href="' . asset_url('admin.css?v=20') . '" rel="stylesheet">';
        echo '</head><body class="ad-body">';

        echo '<header class="ad-top"><div class="ad-top-in">';
        echo '<a class="ad-brand" href="index.php"><i class="bi bi-cart4"></i><span>' . $toko . '</span></a>';
        echo '<span class="ad-div"></span>';
        echo '<div class="ad-ttl"><b>Dashboard Admin / Pemilik</b><small>Kelola toko dengan lebih mudah dan efisien</small></div>';
        echo '<div class="ad-sp"></div>';
        echo '<a class="ad-status s-' . $st['efektif'] . '" href="index.php" title="' . e($st['pesan']) . '"><i class="bi bi-circle-fill"></i>' . e($st['label']) . '</a>';
        echo '<nav class="ad-acts">';
        $dd = function ($ikon, $teks, $items, $kls = '') {
            $label = trim(str_replace('<br>', ' ', $teks));
            $h = '<div class="dropdown"><button type="button" class="ad-act ' . $kls . '" data-bs-toggle="dropdown" aria-expanded="false" title="' . e($label) . '" aria-label="' . e($label) . '"><span class="ic"><i class="bi ' . $ikon . '"></i></span><i class="bi bi-chevron-down chev"></i></button>';
            $h .= '<ul class="dropdown-menu dropdown-menu-end ad-dd">';
            foreach ($items as $it) $h .= '<li><a class="dropdown-item" href="' . $it[0] . '">' . $it[1] . '</a></li>';
            return $h . '</ul></div>';
        };
        echo $dd('bi-box-seam', 'Kelola Produk & Stok', [['produk.php', 'Produk'], ['kategori.php', 'Kategori'], ['stok.php', 'Stok']]);
        echo $dd('bi-cart3', 'Kelola Pesanan', [['transaksi.php', 'Semua Pesanan'], ['refund.php', 'Refund'], ['ulasan.php', 'Ulasan']]);
        echo '<a class="ad-act has-nb keep" href="transaksi.php" id="adBell" title="Notifikasi pesanan" aria-label="Notifikasi pesanan"><span class="ic"><i class="bi bi-bell"></i></span><b class="ad-bell-nb" id="adBellNb" style="display:none">0</b></a>';
        echo '<a class="ad-act" href="user.php" title="Kelola Pelanggan" aria-label="Kelola Pelanggan"><span class="ic"><i class="bi bi-people"></i></span></a>';
        echo '<a class="ad-act" href="laporan.php" title="Laporan Lengkap" aria-label="Laporan Lengkap"><span class="ic"><i class="bi bi-file-earmark-bar-graph"></i></span></a>';
        echo $dd('bi-person-circle', ($u['nama'] ?? 'Admin') . ' - Pemilik', [['pengaturan.php', 'Pengaturan'], ['logout.php', '<i class="bi bi-box-arrow-left me-2"></i>Logout']], 'keep');
        echo '</nav></div></header>';

        echo '<div class="ad-layout"><aside class="ad-side"><nav class="ad-nav">';
        foreach ($nav as $n) {
            $cnt = (int)$n[3];
            echo '<a href="' . $n[0] . '.php" class="' . ($cur === $n[0] ? 'active' : '') . '"><i class="bi ' . $n[1] . '"></i><span>' . $n[2] . '</span>' .
                 '<b class="ad-nb" id="adNb-' . $n[0] . '"' . ($cnt ? '' : ' style="display:none"') . '>' . $cnt . '</b></a>';
        }
        echo '</nav><div class="ad-user"><b>' . e($u['nama'] ?? '') . '</b>Pemilik toko</div></aside>';

        echo '<main class="ad-content">';
        $f = flash_html();
        if ($f) echo strtr($f, ['gh-note n-ok' => 'alert alert-success py-2 d-flex gap-2', 'gh-note n-err' => 'alert alert-danger py-2 d-flex gap-2', 'gh-note n-info' => 'alert alert-info py-2 d-flex gap-2']);
        return;
    }

    /* ================= PELANGGAN (desain L1) ================= */
    echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">';
    echo '<link href="' . asset_url('customer.css?v=21') . '" rel="stylesheet">';
    echo '<meta name="theme-color" content="#2f3da0">'; /* bilah status biru di HP saat pelanggan */
    echo '</head><body class="gh-body">';

    $nCart = array_sum($_SESSION['cart'] ?? []);
    $st = status_toko();
    $foto = !empty($u['foto']) ? foto_url($u['foto']) : '';

    echo '<header class="gh-top"><div class="gh-top-in">';
    echo '<a class="gh-brand" href="dashboard.php"><i class="bi bi-cart4 gh-brand-ic"></i><span class="gh-logo">' . $toko . '</span></a>';
    echo '<span class="gh-divider"></span>';
    echo '<div class="gh-ttl"><div class="gh-title">Dashboard Pelanggan</div><div class="gh-subtitle">Mudah Belanja, Stok Selalu Ada</div></div>';
    echo '<div class="gh-spacer"></div>';
    echo '<span class="gh-status s-' . $st['efektif'] . '" title="' . e($st['pesan']) . '"><i class="bi bi-circle-fill"></i> ' . e($st['label']) . '</span>';

    echo '<nav class="gh-actions">';
    // Keranjang (kiri) — klik langsung buka fitur keranjang; kalau belum login ke login.php
    $cartHref = sudah_login() ? 'kasir.php' : 'login.php';
    echo '<a href="' . $cartHref . '" class="gh-act"><i class="bi bi-cart3"></i><span class="gh-act-t">Keranjang</span>';
    echo $nCart ? '<b class="gh-cnt">' . $nCart . '</b>' : '';
    echo '</a>';
    // Akun Saya (kanan) — kalau belum login ke login.php
    $akunHref = sudah_login() ? 'akun.php' : 'login.php';
    echo '<a href="' . $akunHref . '" class="gh-act">';
    echo $foto ? '<img class="gh-ava" src="' . e($foto) . '" alt="" onerror="this.style.display=\'none\'">' : '<i class="bi bi-person-circle"></i>';
    echo '<span class="gh-act-t">Akun Saya</span>';
    echo '</a>';
    // Logout (hanya tampil saat sudah login)
    if (sudah_login()) {
        echo '<a href="logout.php" class="gh-act"><i class="bi bi-box-arrow-right"></i><span class="gh-act-t">Keluar</span></a>';
    }
    echo '</nav></div></header>';

    echo '<div class="gh-page"><div class="gh-main"><aside class="gh-sidebar"><nav class="gh-nav">';
    // Hitung unread chat refund untuk pelanggan
    $unreadRefundChat = 0;
    if (isset($_SESSION['u']['id'])) {
        $uid = $_SESSION['u']['id'];
        $unreadRefundChat = q("SELECT COUNT(*) c FROM refund_chat rc
            JOIN refund r ON r.id = rc.refund_id
            WHERE r.user_id = ? AND rc.role = 'admin'
            AND rc.tgl > COALESCE((SELECT MAX(tgl) FROM refund_chat WHERE refund_id = r.id AND role = 'pelanggan'), '1970-01-01')", [$uid])->fetch()['c'];
    }
    foreach (menu_pelanggan() as $key => $m) {
        $badge = '';
        if ($key === 'keranjang' && $nCart) $badge = '<b class="gh-nb">' . $nCart . '</b>';
        if ($key === 'refund' && $unreadRefundChat) $badge = '<b class="gh-nb" style="background:var(--danger)">' . $unreadRefundChat . '</b>';
        echo '<a href="' . $m[0] . '" class="' . ($active === $key ? 'active' : '') . '"><i class="bi ' . $m[1] . '"></i><span>' . $m[2] . '</span>' . $badge . '</a>';
    }
    echo '</nav></aside><main class="gh-content">';
    echo flash_html();
}

function foot()
{
    $adm = ($_SESSION['u']['role'] ?? '') === 'admin';
    echo $adm ? '</main></div>' : '</main></div></div>';
    $cust = ($_SESSION['u']['role'] ?? '') === 'pelanggan';
    echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
    if ($cust) echo modal_keranjang();
    /* tabel panjang dibungkus agar bisa digeser rapi di HP; di cetak tetap penuh lebar */
    echo '<style>.twrap{overflow-x:auto;-webkit-overflow-scrolling:touch}.twrap>.table{display:table!important;width:100%!important}@media print{.twrap{overflow:visible!important}}</style>';
    echo '<script>(function(){var r=document.querySelectorAll(".ad-content table.table, .gh-content table.table, main .table-responsive");for(var i=0;i<r.length;i++){var t=r[i];if(t.tagName==="TABLE"&&!t.parentElement.classList.contains("twrap")){var w=document.createElement("div");w.className="twrap";t.parentNode.insertBefore(w,t);w.appendChild(t);}}})();</script>';
    /* Foto bukti yang hilang di disk tidak menampilkan ikon gambar rusak,
       tetapi kotak "Foto tidak ditemukan" yang rapi. */
    echo '<script>function fotoGagal(img){var a=img.closest?img.closest("a"):null;var host=(a&&a.children.length===1)?a:img;var box=document.createElement("span");box.className="foto-missing";box.innerHTML=\'<i class="bi bi-image"></i>Foto tidak ditemukan\';if(host.parentNode)host.parentNode.replaceChild(box,host);}</script>';
    /* Notifikasi admin real-time: pesanan baru, bukti bayar, refund, stok.
       Dicek tiap 10 detik + saat tab kembali aktif, tanpa perlu refresh. */
    if ($adm) echo '<script>(function(){
  var bell=document.getElementById("adBellNb");
  var baseTitle=document.title.replace(/^\(\d+\)\s*/,"");
  var seen=false,maxPesanan=0,maxBayar=0;
  function setNb(id,n){var el=document.getElementById(id);if(!el)return;el.textContent=n;el.style.display=n>0?"":"none";}
  function toast(msg,ic){
    var box=document.getElementById("adNotifToast");
    if(!box){box=document.createElement("div");box.id="adNotifToast";box.className="ad-notif-toast";document.body.appendChild(box);}
    var a=document.createElement("a");
    a.className="ad-notif-item";a.href="transaksi.php";
    a.innerHTML=\'<i class="bi \'+ic+\'"></i><span>\'+msg+"</span>";
    box.appendChild(a);
    setTimeout(function(){a.classList.add("out");setTimeout(function(){if(a.parentNode)a.parentNode.removeChild(a);},400);},15000);
  }
  function beep(){
    try{
      var C=window.AudioContext||window.webkitAudioContext;if(!C)return;
      var c=new C(),o=c.createOscillator(),g=c.createGain();
      o.type="sine";o.frequency.value=880;g.gain.value=0.07;
      o.connect(g);g.connect(c.destination);o.start();
      o.frequency.setValueAtTime(1180,c.currentTime+0.12);
      o.stop(c.currentTime+0.30);
      setTimeout(function(){c.close();},700);
    }catch(e){}
  }
  function maxId(list){var m=0;for(var i=0;i<list.length;i++){if(list[i].id>m)m=list[i].id;}return m;}
  function muat(){
    fetch("notif_isi.php?t="+Date.now(),{cache:"no-store",headers:{"X-Requested-With":"xmlhttprequest"}})
    .then(function(r){return r.json();})
    .then(function(d){
      if(!d||!d.ok)return;
      setNb("adNb-transaksi",d.pesanan);setNb("adNb-refund",d.refund);setNb("adNb-stok",d.stok);
      var total=(d.pesanan|0)+(d.refund|0)+(d.bayar|0);
      if(bell){bell.textContent=total>0?total:"";bell.style.display=total>0?"":"none";}
      document.title=total>0?"("+total+") "+baseTitle:baseTitle;
      var p=d.baru||[],b=d.bayar_baru||[],mp=maxId(p),mb=maxId(b);
      if(seen){
        if(mp>maxPesanan){for(var i=0;i<p.length;i++){if(p[i].id>maxPesanan)toast("Pesanan baru "+p[i].no+" \\u2014 "+p[i].nama+" \\u00b7 "+p[i].total,"bi-bag-check");}beep();}
        if(mb>maxBayar){for(var j=0;j<b.length;j++){if(b[j].id>maxBayar)toast("Bukti bayar baru "+b[j].no+" \\u2014 "+b[j].nama,"bi-receipt");}beep();}
      }
      if(mp>maxPesanan)maxPesanan=mp;
      if(mb>maxBayar)maxBayar=mb;
      seen=true;
    }).catch(function(){});
  }
  muat();setInterval(muat,10000);
  window.addEventListener("focus",muat);
  document.addEventListener("visibilitychange",function(){if(!document.hidden)muat();});
})();</script>';
    echo '</body></html>';
}

/* Banner status toko (dipakai di halaman pelanggan) */
function banner_toko(){
    $st = status_toko();
    if ($st['efektif'] === 'buka') return '';
    $ic = $st['efektif'] === 'tutup' ? 'bi-door-closed' : 'bi-bag-check';
    return '<div class="gh-note n-' . $st['efektif'] . '"><i class="bi ' . $ic . '"></i><div><b>' . e($st['label']) . '</b> — ' . e($st['pesan']) . '</div></div>';
}


/* ---------- Kartu produk (dipakai Beranda & Katalog) ---------- */
function ulasan_map(){
    return array_column(q("SELECT produk_id,COUNT(*) c FROM ulasan GROUP BY produk_id")->fetchAll(),'c','produk_id');
}
function kartu_produk($p,$um,$back){
    $id=(int)$p['id'];$n=(int)($um[$id]??0);
    $inc=(int)($_SESSION['cart'][$id]??0);
    $sat=sat($p);
    /* Jika file gambar asli hilang di disk, pakai placeholder SVG langsung (tanpa 404) */
    $g=(string)($p['gambar']??'');
    if($g&&strpos($g,'foto-produk/')!==0&&!preg_match('/^img\.php\?/',$g))$g='foto-produk/'.$g;
    $src=($g&&is_file(__DIR__.'/assets/'.$g))?img($p):asset_url('img.php?n='.urlencode($p['nama']));
    $fb=asset_url('img.php?n='.urlencode($p['nama']));
    $h='<div class="gh-prod"><a class="gh-prod-img" href="detail.php?id='.$id.'"><img src="'.$src.'" alt="'.e($p['nama']).'" loading="lazy" decoding="async" width="240" height="180" onerror="this.onerror=null;this.src=this.dataset.fb" data-fb="'.$fb.'"></a><div class="gh-prod-b">';
    $h.='<a class="gh-prod-n" href="detail.php?id='.$id.'">'.e($p['nama']).'</a>';
    $h.='<div class="gh-prod-p">'.rp($p['harga_jual']).'<small>/ '.e($sat).'</small></div><div class="gh-prod-s">Stok: '.(int)$p['stok'].' '.e($sat).'</div>';
    $h.='<a class="gh-prod-u" href="detail.php?id='.$id.'#ulasan"><i class="bi bi-chat-square-text"></i> Ulasan ('.$n.')</a>';
    $h.='<div class="gh-prod-a"><button type="button" class="gh-btn" data-add'
        .' data-id="'.$id.'" data-nama="'.e($p['nama']).'" data-harga="'.(int)$p['harga_jual'].'"'
        .' data-stok="'.(int)$p['stok'].'" data-incart="'.$inc.'" data-dus="'.(int)$p['isi_per_dus'].'"'
        .' data-sat="'.e($sat).'"'
        .' data-img="'.img($p).'" data-back="'.e($back).'"><i class="bi bi-plus-lg"></i> Keranjang</button></div>';
    return $h.'</div></div>';
}

/* ---------- Popup pilih jumlah sebelum masuk keranjang ---------- */
function modal_keranjang(){
    ob_start(); ?>
<div class="modal fade" id="ghAddModal" tabindex="-1" aria-labelledby="pmTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width:360px">
    <form method="post" action="aksi.php" class="modal-content gh-pm"><?= csrf_field() ?>
      <input type="hidden" name="act" value="add"><input type="hidden" name="id" id="pmId"><input type="hidden" name="back" id="pmBack">
      <div class="modal-header">
        <h5 class="modal-title" id="pmTitle"><i class="bi bi-cart-plus me-2"></i>Tambah ke Keranjang</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="gh-pm-prod"><img id="pmImg" alt="">
          <div><b id="pmNama"></b><div class="gh-pm-hrg" id="pmHarga"></div><small id="pmStok"></small></div></div>
        <label class="gh-pm-lbl" for="pmQty">Jumlah <span id="pmSatLbl">(pcs)</span></label>
        <div class="gh-qty gh-qty-lg">
          <button type="button" id="pmMin" aria-label="Kurangi">−</button>
          <input type="number" name="qty" id="pmQty" value="1" min="1" inputmode="numeric">
          <button type="button" id="pmPlus" aria-label="Tambah">+</button>
        </div>
        <div class="gh-pm-chips" id="pmChips"></div>
        <div class="gh-pm-info" id="pmInfo"></div>
        <div class="gh-pm-total"><span>Subtotal</span><b id="pmTotal">Rp 0</b></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="gh-btn ghost" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="gh-btn" id="pmSubmit"><i class="bi bi-cart3"></i> Tambah ke Keranjang</button>
      </div>
    </form>
  </div>
</div>
<script>
(function(){
  var m=document.getElementById('ghAddModal'); if(!m) return;
  var $=function(i){return document.getElementById(i)}, MINANTAR=<?= (int)min_antar() ?>;
  var rp=function(n){return 'Rp '+Math.round(n).toLocaleString('id-ID')};
  var st={harga:0,max:0};var sat='pcs';
  function fix(){
    var v=parseInt($('pmQty').value,10);
    if(st.max<1){ $('pmQty').value=0; $('pmTotal').textContent=rp(0); return; }
    if(isNaN(v)||v<1) v=1; if(v>st.max) v=st.max;
    $('pmQty').value=v; $('pmTotal').textContent=rp(v*st.harga);
  }
  function chips(){
    var box=$('pmChips'); box.innerHTML='';
    var list=[{v:5,l:'5'},{v:10,l:'10'},{v:MINANTAR,l:MINANTAR+' (min. antar)'}];
    var seen={};
    list.forEach(function(c){
      if(seen[c.v]||c.v>st.max||c.v<1) return; seen[c.v]=1;
      var b=document.createElement('button'); b.type='button'; b.className='gh-pm-chip'; b.textContent=c.l;
      b.onclick=function(){ $('pmQty').value=c.v; fix(); };
      box.appendChild(b);
    });
  }
  document.addEventListener('click',function(ev){
    var b=ev.target.closest('[data-add]'); if(!b) return;
    var d=b.dataset, stok=parseInt(d.stok,10)||0, inc=parseInt(d.incart,10)||0;
    st.harga=parseInt(d.harga,10)||0; st.max=Math.max(0,stok-inc);
    $('pmId').value=d.id; $('pmBack').value=d.back;
    $('pmImg').src=d.img; $('pmNama').textContent=d.nama;
    sat=(d.sat||'pcs').trim()||'pcs';
    $('pmSatLbl').textContent='('+sat+')';
    $('pmHarga').textContent=rp(st.harga)+' / '+sat;
    $('pmStok').textContent='Stok tersedia: '+stok+' '+sat;
    $('pmQty').max=st.max; $('pmQty').value=st.max>0?1:0;
    var info=$('pmInfo');
    if(inc>0 && st.max>0){ info.textContent='Sudah ada '+inc+' '+sat+' di keranjang. Maksimal tambahan '+st.max+' '+sat+'.'; info.style.display='block'; }
    else if(st.max<1){ info.textContent='Jumlah di keranjang sudah mencapai stok yang tersedia.'; info.style.display='block'; }
    else { info.style.display='none'; }
    $('pmSubmit').disabled=st.max<1;
    chips(); fix();
    bootstrap.Modal.getOrCreateInstance(m).show();
  });
  $('pmMin').onclick=function(){ $('pmQty').value=(parseInt($('pmQty').value,10)||1)-1; fix(); };
  $('pmPlus').onclick=function(){ $('pmQty').value=(parseInt($('pmQty').value,10)||0)+1; fix(); };
  $('pmQty').addEventListener('input',function(){ if(this.value!=='') fix(); });
  $('pmQty').addEventListener('blur',fix);
  m.addEventListener('shown.bs.modal',function(){ $('pmQty').focus(); $('pmQty').select(); });
})();
</script>
<?php return ob_get_clean(); }
