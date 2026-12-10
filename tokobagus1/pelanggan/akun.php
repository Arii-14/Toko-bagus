<?php
require_once __DIR__ . '/../layout.php';
need('pelanggan');

$uid = $_SESSION['u']['id'];
$u   = q("SELECT * FROM users WHERE id=?", [$uid])->fetch();
if (!$u) { header('Location: logout.php'); exit; }
$err = '';
$msgPw = '';
$errPw = '';

function segarkan_sesi($uid) {
    $r = q("SELECT * FROM users WHERE id=?", [$uid])->fetch();
    unset($r['password'], $r['pw_plain']);
    $_SESSION['u'] = $r;
}

/* ---------- Simpan profil ---------- */
if (isset($_POST['simpan'])) {
    $nama   = trim($_POST['nama'] ?? '');
    $telp   = preg_replace('/[^0-9+]/', '', $_POST['telp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($nama === '' || $telp === '') {
        $err = 'Nama dan nomor telepon wajib diisi.';
    } elseif (strlen($telp) < 9) {
        $err = 'Nomor telepon tidak valid.';
    } elseif (q("SELECT 1 FROM users WHERE id<>? AND telp=?", [$uid, $telp])->fetch()) {
        $err = 'Nomor telepon sudah dipakai akun lain.';
    } else {
        $foto = simpan_foto('foto', 'ava', $err, 1);
        if (!$err) {
            q("UPDATE users SET nama=?,telp=?,alamat=? WHERE id=?", [$nama, $telp, $alamat, $uid]);
            if ($foto) {
                if ($u['foto'] && strpos($u['foto'], 'uploads/') === 0) @unlink(__DIR__ . '/../assets/' . $u['foto']);
                q("UPDATE users SET foto=? WHERE id=?", [$foto[0], $uid]);
            }
            segarkan_sesi($uid);
            flash('ok', 'Profil berhasil disimpan.');
            header('Location: akun.php');
            exit;
        }
    }
    $u = array_merge($u, ['nama' => $nama, 'telp' => $telp, 'alamat' => $alamat]);
}

/* ---------- Ganti password ---------- */
if (isset($_POST['ganti_pw'])) {
    $lama = $_POST['pw_lama'] ?? '';
    $baru = $_POST['pw_baru'] ?? '';
    $kon  = $_POST['pw_kon'] ?? '';
    if (!password_verify($lama, $u['password'])) $errPw = 'Password lama salah.';
    elseif (strlen($baru) < 6) $errPw = 'Password baru minimal 6 karakter.';
    elseif ($baru !== $kon) $errPw = 'Konfirmasi password baru tidak sama.';
    else {
        q("UPDATE users SET password=?,pw_plain=? WHERE id=?", [password_hash($baru, PASSWORD_DEFAULT), $baru, $uid]);
        flash('ok', 'Password berhasil diganti.');
        header('Location: akun.php');
        exit;
    }
}

head('Profil Saya', 'akun');
?>
<h2 class="gh-h"><i class="bi bi-person-fill"></i> Profil Saya</h2>
<?php if ($err) echo '<div class="gh-note n-err"><i class="bi bi-exclamation-circle"></i><div>' . e($err) . '</div></div>'; ?>

<form method="post" enctype="multipart/form-data" class="gh-prof"><?= csrf_field() ?>
    <div class="gh-card" style="text-align:center">
        <div class="gh-ava-big" id="avaBox">
            <?php if ($u['foto']): ?><img id="avaImg" src="<?= e(foto_url($u['foto'])) ?>" alt="Foto profil" onerror="this.style.display='none'"><?php else: ?><i class="bi bi-person-fill" id="avaIc"></i><?php endif; ?>
        </div>
        <label class="gh-btn" style="cursor:pointer"><i class="bi bi-camera"></i> Upload Foto
            <input type="file" name="foto" accept="image/*" hidden onchange="prev(this)"></label>
        <p class="small text-secondary mt-2 mb-0">JPG / PNG / WEBP, maks. 4 MB</p>
    </div>

    <div class="gh-card">
        <label class="gh-lbl" style="margin-top:0">Nama Lengkap</label>
        <input class="gh-input" name="nama" value="<?= e($u['nama']) ?>" required>
        <label class="gh-lbl">No. Telepon / WhatsApp</label>
        <input class="gh-input" name="telp" value="<?= e($u['telp']) ?>" required>
        <label class="gh-lbl">Alamat (dipakai untuk pengantaran becak)</label>
        <textarea class="gh-ta" name="alamat" rows="2"><?= e($u['alamat']) ?></textarea>
        <div style="text-align:center;margin-top:20px">
            <button name="simpan" value="1" class="gh-btn btn-modern mt-3">Simpan Perubahan</button>
        </div>
    </div>
</form>

<form method="post" class="gh-card mt-3"><?= csrf_field() ?>
    <h3 class="gh-h" style="font-size:16px"><i class="bi bi-lock"></i> Ganti Password</h3>
    <p class="small text-secondary mt-0 mb-3">Gunakan minimal 6 karakter agar akun tetap aman.</p>
    <?php if ($errPw) echo '<div class="gh-note n-err"><i class="bi bi-exclamation-circle"></i><div>' . e($errPw) . '</div></div>'; ?>
    <label class="gh-lbl" style="margin-top:0">Password lama</label>
    <div class="gh-ig">
        <i class="l bi bi-lock"></i>
        <input id="pw_lama" type="password" name="pw_lama" placeholder="Masukkan password lama" required autocomplete="current-password">
        <button type="button" class="eye" onclick="tg('pw_lama',this)" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
    </div>
    <label class="gh-lbl">Password baru</label>
    <div class="gh-ig">
        <i class="l bi bi-key"></i>
        <input id="pw_baru" type="password" name="pw_baru" placeholder="Minimal 6 karakter" required minlength="6" autocomplete="new-password">
        <button type="button" class="eye" onclick="tg('pw_baru',this)" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
    </div>
    <label class="gh-lbl">Konfirmasi password baru</label>
    <div class="gh-ig">
        <i class="l bi bi-key-fill"></i>
        <input id="pw_kon" type="password" name="pw_kon" placeholder="Ketik ulang password baru" required minlength="6" autocomplete="new-password">
        <button type="button" class="eye" onclick="tg('pw_kon',this)" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
    </div>
    <div style="text-align:center;margin-top:20px">
        <button name="ganti_pw" value="1" class="gh-btn btn-modern mt-3"><i class="bi bi-shield-lock"></i> Ganti Password</button>
    </div>
</form>

<script>
function tg(id,b){var i=document.getElementById(id),s=i.type==='password';i.type=s?'text':'password';b.innerHTML='<i class="bi '+(s?'bi-eye-slash':'bi-eye')+'"></i>';b.setAttribute('aria-label',s?'Sembunyikan password':'Tampilkan password');}
function prev(inp){
  if(!inp.files||!inp.files[0])return;
  var r=new FileReader();
  r.onload=function(ev){
    document.getElementById('avaBox').innerHTML='<img src="'+ev.target.result+'" alt="">';
  };
  r.readAsDataURL(inp.files[0]);
}
</script>
<?php foot(); ?>
