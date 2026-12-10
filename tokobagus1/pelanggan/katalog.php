<?php
require_once __DIR__ . '/../layout.php';
need('pelanggan');

$hal = $_GET['hal'] ?? 'produk';
$qs  = trim($_GET['q'] ?? '');
$k   = $_GET['k'] ?? '';

/* ---------------- KATEGORI ---------------- */
if ($hal === 'kategori') {
    $kats = q("SELECT kategori,COUNT(*) n FROM produk GROUP BY kategori ORDER BY kategori")->fetchAll();
    head('Kategori', 'kategori');
    echo banner_toko();
    ?>
    <h2 class="gh-h"><i class="bi bi-grid"></i> Kategori Produk</h2>
    <div class="gh-cats">
        <?php foreach ($kats as $c): ?>
            <a class="gh-cat" href="katalog.php?k=<?= urlencode($c['kategori']) ?>">
                <div class="gh-cat-ic"><i class="bi <?= ikon_kategori($c['kategori']) ?>"></i></div>
                <b><?= e($c['kategori']) ?></b><small><?= $c['n'] ?> produk</small>
            </a>
        <?php endforeach; ?>
    </div>
    <?php
    foot();
    exit;
}

/* ---------------- PRODUK ---------------- */
$w = '';
$a = [];
if ($qs !== '') { $w .= ' AND nama LIKE ?'; $a[] = "%$qs%"; }
if ($k !== '')  { $w .= ' AND kategori=?';  $a[] = $k; }

$ps   = q("SELECT * FROM produk WHERE stok>0$w ORDER BY nama", $a)->fetchAll();
$kats = q("SELECT DISTINCT kategori FROM produk WHERE stok>0 ORDER BY 1")->fetchAll();
$um = ulasan_map();
$back = 'katalog.php' . ($_GET ? '?' . http_build_query(array_intersect_key($_GET, ['q' => 1, 'k' => 1])) : '');
if (substr($back, -1) === '?') $back = 'katalog.php';

head('Produk', 'produk');
echo banner_toko();
?>
<h2 class="gh-h"><i class="bi bi-box-seam"></i> Katalog &amp; Detail Produk</h2>

<form method="get" class="gh-search" id="cariForm" autocomplete="off">
    <i class="bi bi-search"></i>
    <input class="gh-input" id="cariInput" name="q" value="<?= e($qs) ?>" placeholder="Ketik nama produk..." role="combobox" aria-expanded="false" aria-controls="cariList">
    <div class="gh-sug" id="cariList" role="listbox" hidden></div>
    <?php if ($k !== ''): ?><input type="hidden" name="k" value="<?= e($k) ?>"><?php endif; ?>
</form>

<div class="gh-chips">
    <a class="gh-chip <?= $k === '' ? 'on' : '' ?>" href="katalog.php<?= $qs !== '' ? '?q=' . urlencode($qs) : '' ?>">Semua</a>
    <?php foreach ($kats as $c): ?>
        <a class="gh-chip <?= $k === $c['kategori'] ? 'on' : '' ?>"
           href="katalog.php?k=<?= urlencode($c['kategori']) ?><?= $qs !== '' ? '&q=' . urlencode($qs) : '' ?>"><?= e($c['kategori']) ?></a>
    <?php endforeach; ?>
</div>

<div class="gh-card gh-empty" id="cariKosong" style="<?= $ps ? 'display:none' : '' ?>"><i class="bi bi-search"></i>Produk tidak ditemukan.</div>
<?php if ($ps): ?>
    <div class="gh-grid">
        <?php foreach ($ps as $p) echo kartu_produk($p, $um, $back); ?>
    </div>
<?php endif; ?>

<script>
(function(){
  var inp=document.getElementById('cariInput'), box=document.getElementById('cariList'),
      form=document.getElementById('cariForm'), kosong=document.getElementById('cariKosong'),
      cards=[].slice.call(document.querySelectorAll('.gh-grid .gh-prod')), tm=null, items=[], idx=-1, seq=0;
  function esc(t){var d=document.createElement('div');d.textContent=t;return d.innerHTML}
  function hl(t,q){var i=t.toLowerCase().indexOf(q.toLowerCase());if(i<0||!q)return esc(t);
    return esc(t.slice(0,i))+'<mark>'+esc(t.slice(i,i+q.length))+'</mark>'+esc(t.slice(i+q.length))}
  function tutup(){box.hidden=true;inp.setAttribute('aria-expanded','false');idx=-1}
  function sorot(n){var el=box.querySelectorAll('.gh-sug-i');if(!el.length)return;
    idx=(n+el.length)%el.length;el.forEach(function(x,i){x.classList.toggle('on',i===idx)});
    el[idx].scrollIntoView({block:'nearest'})}
  function render(list,q){
    items=list;idx=-1;
    if(!list.length){box.innerHTML='<div class="gh-sug-0"><i class="bi bi-search"></i> Tidak ada produk "'+esc(q)+'"</div>'}
    else box.innerHTML=list.map(function(p,i){
      return '<a class="gh-sug-i" role="option" href="detail.php?id='+p.id+'"><img src="'+esc(p.img)+'" alt="">'+
        '<span class="t"><b>'+hl(p.nama,q)+'</b><small>'+esc(p.kategori)+' · stok '+p.stok+'</small></span>'+
        '<span class="h">'+esc(p.harga)+'</span></a>'}).join('');
    box.hidden=false;inp.setAttribute('aria-expanded','true');box.scrollTop=0;
  }
  function saring(q){ /* filter kartu produk di halaman secara langsung */
    q=q.toLowerCase();var n=0;
    cards.forEach(function(c){var t=(c.querySelector('.gh-prod-n')||c).textContent.toLowerCase();
      var ok=!q||t.indexOf(q)>-1;c.style.display=ok?'':'none';if(ok)n++});
    if(kosong&&cards.length)kosong.style.display=n?'none':'';
  }
  inp.addEventListener('input',function(){
    var q=inp.value.trim();saring(q);clearTimeout(tm);
    if(!q){tutup();return}
    tm=setTimeout(function(){var my=++seq;
      fetch('cari.php?q='+encodeURIComponent(q),{credentials:'same-origin'}).then(function(r){return r.json()})
        .then(function(d){if(my===seq)render(d,q)}).catch(function(){})},150);
  });
  inp.addEventListener('keydown',function(e){
    if(box.hidden)return;
    if(e.key==='ArrowDown'){e.preventDefault();sorot(idx+1)}
    else if(e.key==='ArrowUp'){e.preventDefault();sorot(idx-1)}
    else if(e.key==='Enter'&&idx>-1){e.preventDefault();location.href='detail.php?id='+items[idx].id}
    else if(e.key==='Escape'){tutup()}
  });
  document.addEventListener('click',function(e){if(!form.contains(e.target))tutup()});
  inp.addEventListener('focus',function(){if(inp.value.trim()&&box.innerHTML)box.hidden=false});
  if(inp.value.trim())saring(inp.value.trim());
})();
</script>
<?php foot(); ?>
