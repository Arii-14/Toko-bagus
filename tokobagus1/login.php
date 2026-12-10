<?php
require_once __DIR__.'/config.php';

if (sudah_login()) {
    header('Location: ' . url_dashboard($_SESSION['u']['role']));
    exit;
}

$err = '';
$isOwner = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'pemilik.php'
        || basename($_SERVER['PHP_SELF'] ?? '') === 'pemilik.php';
$roles = $isOwner ? ['admin'] : ['pelanggan']; // login.php khusus pelanggan, pemilik.php khusus admin
$mode   = $isOwner ? 'admin' : 'pelanggan'; // hanya untuk tema & teks halaman
$daftar = !$isOwner && (isset($_GET['daftar']) || isset($_POST['daftar_pelanggan']));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* ---------- REGISTRASI PELANGGAN ---------- */
    if (isset($_POST['daftar_pelanggan'])) {
        $nama  = trim($_POST['nama'] ?? '');
        $uname = strtolower(trim($_POST['username'] ?? ''));
        $telp  = preg_replace('/[^0-9+]/', '', $_POST['telp'] ?? '');
        $pw    = $_POST['password'] ?? '';
        $pw2   = $_POST['password2'] ?? '';

        if ($nama === '' || $uname === '' || $telp === '' || $pw === '') {
            $err = 'Semua data wajib diisi.';
        } elseif (!preg_match('/^[a-z0-9._]{3,30}$/', $uname)) {
            $err = 'Username 3-30 karakter, hanya huruf, angka, titik, atau underscore.';
        } elseif (strlen($telp) < 9) {
            $err = 'Nomor telepon tidak valid.';
        } elseif (strlen($pw) < 6) {
            $err = 'Password minimal 6 karakter.';
        } elseif ($pw !== $pw2) {
            $err = 'Konfirmasi password tidak sama.';
        } elseif (q("SELECT 1 FROM users WHERE username=? OR username=? OR telp=? OR telp=?", [$uname, $telp, $uname, $telp])->fetch()) {
            $err = 'Username atau nomor telepon sudah terdaftar.';
        } else {
            q("INSERT INTO users(nama,username,password,pw_plain,telp,alamat,role) VALUES(?,?,?,?,?,'','pelanggan')",
              [$nama, $uname, password_hash($pw, PASSWORD_DEFAULT), $pw, $telp]);
            header('Location: login.php?ok=1');
            exit;
        }
    }

    /* ---------- LOGIN ---------- */
    else {
        $id = trim($_POST['username'] ?? '');
        $pw = $_POST['password'] ?? '';
        $idTelp = preg_replace('/[^0-9+]/', '', $id); // 0812-3456 / 0812 3456 -> 08123456
        $u = null;
        foreach ($roles as $rl) {
            $u = q("SELECT * FROM users WHERE (username=? OR telp=? OR telp=?) AND role=? LIMIT 1",
                   [$id, $id, $idTelp !== '' ? $idTelp : $id, $rl])->fetch();
            if ($u) break;
        }
        if ($u && password_verify($pw, $u['password'])) {
            // Auto-isi pw_plain untuk akun lama agar bisa ditampilkan admin di user.php
            if (($u['pw_plain'] ?? null) !== $pw) {
                try { q("UPDATE users SET pw_plain=? WHERE id=?", [$pw, $u['id']]); } catch (Exception $_e) {}
                $u['pw_plain'] = $pw;
            }
            unset($u['password'], $u['pw_plain']);
            session_regenerate_id(true);
            $_SESSION['u'] = $u;
            if (!empty($_POST['ingat'])) {
                setcookie(session_name(), session_id(), time() + 30 * 86400, '/');
            }
            // Kembalikan ke halaman asal hanya jika tujuannya aman dan sesuai role.
            $target = aman_tujuan($_SESSION['kembali'] ?? '', $u['role']);
            unset($_SESSION['kembali']);
            if ($target === '') $target = url_dashboard($u['role']);
            header('Location: ' . $target);
            exit;
        }
        $err = 'Akun atau password salah.';
    }
}
$old = fn($k) => e($_POST[$k] ?? '');
$st   = status_toko();
$isAd = $mode === 'admin';
/* Notifikasi saat pengguna belum login lalu mengklik produk/kategori.
   Berlaku baik untuk redirect dari beranda maupun dari halaman pelanggan. */
$perluLogin = isset($_GET['perlu_login']) || (!empty($_SESSION['kembali']) && !isset($_GET['ok']));
$judul = $daftar ? 'Buat akun baru' : ($isAd ? 'Masukkan akun sebagai admin' : 'Selamat datang kembali');
$subjudul = $daftar ? 'Isi data di bawah untuk mulai berbelanja.'
          : ($isAd ? 'Kelola pesanan, stok, dan laporan toko.' : 'Masuk untuk melanjutkan belanja.');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= $daftar ? 'Daftar' : 'Login' ?> - <?= e(cfg('nama_toko')) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="assets/auth.css?v=13" rel="stylesheet">
<meta name="theme-color" content="#2f3da0">
<style>
/* Tampilan form login/daftar: perubahan dibatasi pada area form. */
.au-form .au-role-nav {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6px;
    margin: 0 0 18px;
    padding: 5px;
    border: 1px solid #e1e7f0;
    border-radius: 12px;
    background: #f5f7fb;
}
.au-form .au-role-nav a {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 9px;
    border-radius: 8px;
    color: #536174;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: background .2s, color .2s, box-shadow .2s;
}
.au-form .au-role-nav a.active {
    color: #315fc4;
    background: #fff;
    box-shadow: 0 2px 8px rgba(28, 48, 85, .10);
}
.au-form .au-role-nav a:hover { color: #315fc4; }
@media (max-width: 380px) {
    .au-form .au-role-nav a { font-size: 12px; gap: 5px; }
}
.au-form .au-form-fields {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.au-form .au-form-fields > label {
    margin-top: 3px;
    font-size: 13px;
    font-weight: 600;
}
.au-form .au-input-group {
    display: flex;
    align-items: center;
    width: 100%;
    min-height: 46px;
    overflow: hidden;
    border: 1px solid #d9dee8;
    border-radius: 10px;
    background: #fff;
    transition: border-color .2s, box-shadow .2s;
}
.au-form .au-input-group:focus-within {
    border-color: #4776e6;
    box-shadow: 0 0 0 3px rgba(71,118,230,.12);
}
.au-form .au-input-group > span {
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 42px;
    color: #667085;
    font-size: 16px;
}
.au-form .au-input-group input {
    width: 100%;
    min-width: 0;
    min-height: 44px;
    padding: 10px 11px 10px 0;
    border: 0;
    outline: 0;
    background: transparent;
    color: #202939;
    font: inherit;
    font-size: 14px;
    box-shadow: none;
}
.au-form .au-input-group input:focus {
    outline: 0;
    box-shadow: none;
}
.au-form .au-input-eye {
    display: flex;
    align-items: center;
    justify-content: center;
    align-self: stretch;
    flex: 0 0 42px;
    border: 0;
    background: transparent;
    color: #667085;
    cursor: pointer;
}
.au-form .au-input-eye:hover { color: #315fc4; }
.au-form .au-form-fields .au-btn { margin-top: 8px; }
</style>
</head>
<body class="au-body">
<div class="au" data-mode="<?= e($mode) ?>">
<div class="au-shell">

    <aside class="au-side">
        <div class="au-wm" aria-hidden="true"><svg viewBox="0 0 240 240" fill="none" stroke="#fff" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"><circle cx="95" cy="200" r="12"/><circle cx="185" cy="200" r="12"/><path d="M25 35h25l30 110h105l30-80H70"/></svg></div>
        <div class="au-brand"><i class="bi bi-cart4"></i><span><?= e(cfg('nama_toko')) ?></span></div>
        <img class="au-ill" src="<?= asset_url('keranjang.png?v=3') ?>" alt="Keranjang belanja" onerror="this.classList.add('au-ill-missing')">
        <div class="au-head">
            <?php if ($isAd): ?>
                <h1>Kelola toko dengan lebih mudah dan efisien</h1>
                <p>Pantau penjualan, pesanan, stok, dan pembayaran dalam satu dashboard.</p>
            <?php else: ?>
                <h1>Belanja mudah, harga terbaik</h1>
                <p>Ambil sendiri di toko, atau diantar becak untuk pesanan banyak.</p>
            <?php endif; ?>
        </div>
        <div class="au-info">
            <div><i class="bi bi-clock"></i><span><span class="au-dot s-<?= e($st['efektif']) ?>"></span><b><?= e($st['label']) ?></b> &middot; <?= e(jam_fmt(cfg('jam_buka', '06:30'))) ?> – <?= e(jam_fmt(cfg('jam_tutup', '22:00'))) ?> WIB</span></div>
            <div><i class="bi bi-geo-alt"></i><span><?= e(cfg('alamat')) ?></span></div>
        </div>
    </aside>

    <main class="au-form">
        <h2><?= e($judul) ?></h2>
        <p class="au-sub"><?= e($subjudul) ?></p>

        <?php if (!$daftar): ?>
            <nav class="au-role-nav" aria-label="Pilih jenis login">
                <a href="login.php" class="<?= !$isAd ? 'active' : '' ?>" <?= !$isAd ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-person-circle"></i> Pelanggan
                </a>
                <a href="pemilik.php" class="<?= $isAd ? 'active' : '' ?>" <?= $isAd ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-shield-lock"></i> Pemilik Toko
                </a>
            </nav>
        <?php endif; ?>

        <?php if ($perluLogin): ?><div class="au-alert info" role="status"><i class="bi bi-info-circle"></i><div>Silahkan login terlebih dahulu</div></div><?php endif; ?>
        <?php if ($err): ?><div class="au-alert err" role="alert"><i class="bi bi-exclamation-circle"></i><div><?= e($err) ?></div></div><?php endif; ?>
        <?php if (isset($_GET['ok'])): ?><div class="au-alert ok" role="status"><i class="bi bi-check-circle"></i><div>Pendaftaran berhasil. Silakan login.</div></div><?php endif; ?>

        <form method="post" autocomplete="on" class="au-form-fields"><?= csrf_field() ?>

            <?php if ($daftar): ?>
                <label for="nama">Nama lengkap</label>
                <div class="au-input-group">
                    <span><i class="bi bi-person"></i></span>
                    <input id="nama" name="nama" placeholder="Masukkan nama lengkap" required value="<?= $old('nama') ?>" autocomplete="name">
                </div>

                <label for="uname">Username</label>
                <div class="au-input-group">
                    <span><i class="bi bi-at"></i></span>
                    <input id="uname" name="username" placeholder="Masukkan username" required minlength="3" maxlength="30" pattern="[A-Za-z0-9._]{3,30}" title="3-30 karakter: huruf, angka, titik, atau underscore" value="<?= $old('username') ?>" autocomplete="username">
                </div>

                <label for="telp">No. telepon / WhatsApp</label>
                <div class="au-input-group">
                    <span><i class="bi bi-whatsapp"></i></span>
                    <input id="telp" name="telp" inputmode="tel" placeholder="08xxxxxxxxxx" required value="<?= $old('telp') ?>" autocomplete="tel">
                </div>

                <label for="pw">Password</label>
                <div class="au-input-group">
                    <span><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" id="pw" placeholder="Minimal 6 karakter" required minlength="6" autocomplete="new-password">
                    <button type="button" class="au-input-eye" onclick="tg('pw',this)" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
                </div>

                <label for="pw2">Ulangi password</label>
                <div class="au-input-group">
                    <span><i class="bi bi-lock"></i></span>
                    <input type="password" name="password2" id="pw2" placeholder="Ketik ulang password" required minlength="6" autocomplete="new-password">
                    <button type="button" class="au-input-eye" onclick="tg('pw2',this)" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
                </div>

                <button name="daftar_pelanggan" value="1" class="au-btn">Daftar</button>
            <?php else: ?>
                <label for="username"><?= $isAd ? 'Username' : 'No. HP atau username' ?></label>
                <div class="au-input-group">
                    <span><i class="bi bi-person-fill"></i></span>
                    <input id="username" name="username" placeholder="<?= $isAd ? 'Masukkan akun sebagai admin' : 'Masukkan akun sebagai pelanggan' ?>" required value="<?= $old('username') ?>" autocomplete="username" autofocus>
                </div>

                <label for="pw">Password</label>
                <div class="au-input-group">
                    <span><i class="bi bi-lock-fill"></i></span>
                    <input type="password" name="password" id="pw" placeholder="Masukkan password" required autocomplete="current-password">
                    <button type="button" class="au-input-eye" onclick="tg('pw',this)" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
                </div>

                <div class="au-row">
                    <label><input type="checkbox" name="ingat" value="1"> Ingat saya</label>
                    <a href="https://wa.me/<?= e(cfg('wa')) ?>?text=<?= urlencode('Halo admin, saya lupa password akun ' . cfg('nama_toko')) ?>">Lupa password?</a>
                </div>
                <button class="au-btn">Login</button>
            <?php endif; ?>
        </form>

        <div class="au-foot">
        <?php if ($daftar): ?>
            Sudah punya akun? <a href="login.php">Login</a>
        <?php elseif (!$isAd): ?>
            Belum punya akun? <a href="login.php?daftar=1">Daftar sekarang</a>
        <?php else: ?>
            Akun admin hanya dikelola oleh pemilik toko.
        <?php endif; ?>
        </div>
    </main>

</div>
</div>
<script>
function tg(id,b){var i=document.getElementById(id),s=i.type==='password';i.type=s?'text':'password';b.innerHTML='<i class="bi '+(s?'bi-eye-slash':'bi-eye')+'"></i>';b.setAttribute('aria-label',s?'Sembunyikan password':'Tampilkan password');}
/* Notifikasi "Silahkan login terlebih dahulu" hilang otomatis setelah 4 detik. */
(function(){
  var n=document.querySelector('.au-alert.info');
  if(!n)return;
  setTimeout(function(){
    n.classList.add('out');
    setTimeout(function(){if(n.parentNode)n.parentNode.removeChild(n);},250);
  },4000);
})();
</script>
</body>
</html>
