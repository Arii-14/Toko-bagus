<?php
require_once __DIR__ . '/../layout.php';
need('admin');

$err = '';
$errA = '';

/* ---------- Tambah / edit admin ---------- */
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$edA = $editId ? q("SELECT id,nama,username FROM users WHERE id=? AND role='admin'", [$editId])->fetch() : null;
if ($editId && !$edA) $errA = 'Admin tidak ditemukan.';

if (isset($_POST['simpan_admin'])) {
    $aid = (int)($_POST['admin_id'] ?? 0);
    $an = trim($_POST['anama'] ?? '');
    $au = strtolower(trim($_POST['auser'] ?? ''));
    $ap = $_POST['apw'] ?? '';
    $isEdit = $aid > 0;
    $rowA = $isEdit ? q("SELECT * FROM users WHERE id=? AND role='admin'", [$aid])->fetch() : null;

    if ($isEdit && !$rowA) $errA = 'Admin tidak ditemukan.';
    elseif ($an === '' || $au === '') $errA = 'Nama dan username admin wajib diisi.';
    elseif (!preg_match('/^[a-z0-9._]{3,30}$/', $au)) $errA = 'Username 3-30 karakter, hanya huruf, angka, titik, atau underscore.';
    elseif (!$isEdit && strlen($ap) < 6) $errA = 'Password admin minimal 6 karakter.';
    elseif ($isEdit && $ap !== '' && strlen($ap) < 6) $errA = 'Password baru minimal 6 karakter.';
    elseif (q("SELECT 1 FROM users WHERE (username=? OR telp=?) AND id<>?", [$au, $au, $aid])->fetch()) $errA = 'Username sudah dipakai akun lain.';
    elseif ($isEdit) {
        q("UPDATE users SET nama=?,username=? WHERE id=?", [$an, $au, $aid]);
        if ($ap !== '') q("UPDATE users SET password=?,pw_plain=? WHERE id=?", [password_hash($ap, PASSWORD_DEFAULT), $ap, $aid]);
        if ($aid === (int)$_SESSION['u']['id']) {
            $_SESSION['u']['nama'] = $an;
            $_SESSION['u']['username'] = $au;
        }
        header('Location: pengaturan.php?aok=3'); exit;
    } else {
        q("INSERT INTO users(nama,username,password,pw_plain,role) VALUES(?,?,?,?,'admin')",
          [$an, $au, password_hash($ap, PASSWORD_DEFAULT), $ap]);
        header('Location: pengaturan.php?aok=1'); exit;
    }

    if ($isEdit) $edA = ['id' => $aid, 'nama' => $an, 'username' => $au];
}

/* ---------- Hapus admin ---------- */
if (isset($_POST['hapus_admin'])) {
    $hid = (int)$_POST['hapus_admin'];
    if ($hid === (int)$_SESSION['u']['id']) $errA = 'Tidak bisa menghapus akun sendiri.';
    elseif ((int)q("SELECT COUNT(*) c FROM users WHERE role='admin'")->fetch()['c'] <= 1) $errA = 'Minimal harus ada 1 admin.';
    else {
        q("DELETE FROM users WHERE id=? AND role='admin'", [$hid]);
        header('Location: pengaturan.php?aok=2'); exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_pengaturan'])) {
    $set = function ($k, $v) { q("REPLACE INTO pengaturan VALUES(?,?)", [$k, $v]); };

    $stt = $_POST['status_toko'] ?? 'Buka';

    $jb = preg_match('/^\d{2}:\d{2}$/', $_POST['jam_buka'] ?? '') ? $_POST['jam_buka'] : '06:30';
    $jt = preg_match('/^\d{2}:\d{2}$/', $_POST['jam_tutup'] ?? '') ? $_POST['jam_tutup'] : '22:00';
    if ($jb >= $jt) { $err = 'Jam tutup harus lebih besar dari jam buka.'; }

    $f = [];
    if (!$err) {
        $f = simpan_foto('qris', 'qris', $e2, 1);
        if ($e2) $err = $e2;
    }

    if (!$err) {
        foreach (['nama_toko', 'wa', 'alamat'] as $k) $set($k, trim($_POST[$k] ?? ''));
        $set('status_toko', in_array($stt, ['Buka', 'Hanya Take Away', 'Tutup']) ? $stt : 'Buka');
        $set('jam_buka', $jb); $set('jam_tutup', $jt);
        $set('min_antar_qty', max(1, (int)($_POST['min_antar_qty'] ?? 20)));
        $set('refund_hari', max(1, (int)($_POST['refund_hari'] ?? 3)));

        if ($f) $set('qris_gambar', $f[0]);

        header('Location: pengaturan.php?ok=1'); exit;
    }
}

head('Pengaturan');
if (isset($_GET['ok'])) echo '<div class="alert alert-success py-2">Pengaturan disimpan.</div>';
if (isset($_GET['aok'])) echo '<div class="alert alert-success py-2">' . ([1 => 'Admin baru ditambahkan.', 2 => 'Admin dihapus.', 3 => 'Data admin diperbarui.'] [(int)$_GET['aok']] ?? 'Berhasil.') . '</div>';
if ($err) echo '<div class="alert alert-danger py-2">' . e($err) . '</div>';
?>
<style>
  .set-wrap{max-width:1120px}
  .set-card{background:#fff;border:1px solid #e9eef4;border-radius:16px;box-shadow:0 6px 20px rgba(16,24,40,.05);padding:22px 24px;margin-bottom:18px}
  .set-section+.set-section{border-top:1px solid #eef1f5;margin-top:22px;padding-top:22px}
  .set-title{display:flex;align-items:center;gap:9px;font-size:12px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:var(--pr);margin:0 0 16px}
  .set-title i{font-size:15px}
  .set-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px 20px}
  .set-grid .full{grid-column:1/-1}
  .set-field label{font-size:12.5px;font-weight:600;color:#374151;margin-bottom:6px;display:block}
  .set-field .form-control,.set-field .form-select{border-radius:10px;border:1px solid #dfe5ec;font-size:13.5px;padding:9px 12px;background:#fff}
  .set-field .form-control:focus,.set-field .form-select:focus{border-color:var(--pr);box-shadow:0 0 0 3px rgba(14,125,100,.12)}
  .set-hint{font-size:11.5px;color:#8a94a6;line-height:1.5;display:block;margin-top:6px}
  .set-actions{display:flex;justify-content:flex-end;gap:10px;border-top:1px solid #eef1f5;padding-top:16px;margin-top:22px}
  .qris-box{display:flex;gap:20px;align-items:flex-start;flex-wrap:wrap}
  .qris-box .q-main{flex:1 1 320px;min-width:0}
  .qris-prev{flex:0 0 auto}
  .qris-prev img{width:150px;height:auto;border-radius:12px;border:1px solid #e6ebf1;padding:6px;background:#fff;box-shadow:0 4px 12px rgba(16,24,40,.06)}
  .set-admin-grid{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(300px,1fr);gap:18px;align-items:start}
  @media(max-width:991px){.set-grid{grid-template-columns:1fr}.set-admin-grid{grid-template-columns:1fr}}
</style>

<div class="set-wrap">
<h4 class="fw-bold mb-1" style="color:#1f2937">Pengaturan Toko</h4>
<p class="text-secondary mb-3" style="font-size:13px">Kelola informasi toko, jam operasional, pembayaran, dan akun admin.</p>

<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
    <div class="set-card">
        <div class="set-section">
            <h6 class="set-title"><i class="bi bi-shop"></i>Informasi Toko</h6>
            <div class="set-grid">
                <div class="set-field">
                    <label for="nama_toko">Nama toko</label>
                    <input id="nama_toko" name="nama_toko" class="form-control" value="<?= e(cfg('nama_toko')) ?>" required>
                </div>
                <div class="set-field">
                    <label for="wa">No. WhatsApp admin</label>
                    <input id="wa" name="wa" class="form-control" value="<?= e(cfg('wa')) ?>" placeholder="628xxxxxxxxxx">
                    <small class="set-hint">Format 628xxx tanpa spasi atau tanda +.</small>
                </div>
                <div class="set-field full">
                    <label for="alamat">Alamat toko <span class="text-secondary fw-normal">(lokasi: Medan Percut)</span></label>
                    <textarea id="alamat" name="alamat" class="form-control" rows="2"><?= e(cfg('alamat')) ?></textarea>
                </div>
            </div>
        </div>

        <div class="set-section">
            <h6 class="set-title"><i class="bi bi-clock-history"></i>Operasional &amp; Layanan</h6>
            <div class="set-grid">
                <div class="set-field full">
                    <label for="status_toko">Status toko</label>
                    <select name="status_toko" id="status_toko" class="form-select">
                        <?php foreach (['Buka' => 'Buka — take away & diantar', 'Hanya Take Away' => 'Hanya Take Away — tidak ada pengantaran', 'Tutup' => 'Tutup — pelanggan tidak bisa checkout'] as $v => $l): ?>
                            <option value="<?= $v ?>" <?= cfg('status_toko', 'Buka') === $v ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="set-field">
                    <label for="jam_buka">Jam buka</label>
                    <input type="time" id="jam_buka" name="jam_buka" class="form-control" value="<?= e(cfg('jam_buka', '06:30')) ?>">
                </div>
                <div class="set-field">
                    <label for="jam_tutup">Jam tutup</label>
                    <input type="time" id="jam_tutup" name="jam_tutup" class="form-control" value="<?= e(cfg('jam_tutup', '22:00')) ?>">
                    <small class="set-hint">Di luar jam ini toko otomatis dianggap tutup (WIB).</small>
                </div>
                <div class="set-field">
                    <label for="min_antar_qty">Minimal pesanan agar bisa diantar</label>
                    <input type="number" min="1" id="min_antar_qty" name="min_antar_qty" class="form-control" value="<?= min_antar() ?>">
                    <small class="set-hint">Pengantaran memakai becak, gratis ongkir, wajib QRIS. Di bawah jumlah ini hanya take away.</small>
                </div>
                <div class="set-field">
                    <label for="refund_hari">Batas pengajuan refund</label>
                    <input type="number" min="1" id="refund_hari" name="refund_hari" class="form-control" value="<?= max(1, (int)cfg('refund_hari', 3)) ?>">
                    <small class="set-hint">Jumlah hari setelah pesanan selesai.</small>
                </div>
            </div>
        </div>

        <div class="set-section">
            <h6 class="set-title"><i class="bi bi-qr-code"></i>Pembayaran QRIS</h6>
            <div class="qris-box">
                <div class="q-main">
                    <div class="set-field">
                        <label for="qris">Gambar QRIS toko</label>
                        <input id="qris" type="file" name="qris" class="form-control" accept="image/*">
                    </div>
                    <?php if (!cfg('qris_gambar')): ?>
                        <small class="text-danger d-block mt-2">Belum ada gambar QRIS — pelanggan belum bisa membayar via QRIS.</small>
                    <?php endif; ?>
                </div>
                <?php if (cfg('qris_gambar')): ?>
                    <div class="qris-prev"><img src="<?= e(foto_url(cfg('qris_gambar'))) ?>" alt="QRIS toko" onerror="fotoGagal(this)"></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="set-actions">
            <button name="simpan_pengaturan" value="1" class="btn btn-m px-4"><i class="bi bi-check2-circle me-1"></i>Simpan Pengaturan</button>
        </div>
    </div>
</form>

<h4 class="mt-4 fw-bold" id="admin" style="color:#1f2937">Kelola Admin</h4>
<?php if ($errA) echo '<div class="alert alert-danger py-2">' . e($errA) . '</div>'; ?>

<div class="set-admin-grid">
    <div class="set-card mb-0">
        <h6 class="set-title"><i class="bi bi-people"></i>Daftar Admin</h6>
        <div class="table-responsive">
        <table class="table align-middle mb-0">
            <tr><th>Nama</th><th>Username</th><th>Password</th><th class="text-center">Aksi</th></tr>
            <?php foreach (q("SELECT id,nama,username,pw_plain FROM users WHERE role='admin' ORDER BY id") as $a):
                $pwl = max(4, strlen($a['pw_plain'] ?? ''));
                $apw = !empty($a['pw_plain'])
                  ? '<div class="d-flex align-items-center gap-1"><input type="text" id="apw-'.$a['id'].'" value="'.e($a['pw_plain']).'" readonly class="form-control form-control-sm border-0 p-0" style="width:'.$pwl.'ch;background:transparent">'
                   .'<button type="button" class="btn btn-sm btn-outline-secondary border-0 p-0 px-1" onclick="tp(\'apw-'.$a['id'].'\',this)" aria-label="Sembunyikan password"><i class="bi bi-eye-slash"></i></button></div>'
                  : '<span class="text-secondary">-</span>'; ?>
            <tr>
                <td><?= e($a['nama']) ?><?php if ($a['id'] == $_SESSION['u']['id']) echo ' <span class="badge bg-success">Anda</span>'; ?></td>
                <td><?= e($a['username']) ?></td>
                <td><?= $apw ?></td>
                <td class="text-center text-nowrap">
                    <a href="pengaturan.php?edit=<?= (int)$a['id'] ?>#admin" class="btn btn-sm btn-outline-primary" title="Edit admin"><i class="bi bi-pencil"></i></a>
                    <?php if ($a['id'] != $_SESSION['u']['id']): ?>
                        <form method="post" class="d-inline" onsubmit="return confirm('Hapus admin ini?')"><?= csrf_field() ?><button name="hapus_admin" value="<?= $a['id'] ?>" class="btn btn-sm btn-outline-danger" title="Hapus admin"><i class="bi bi-trash"></i></button></form>
                    <?php else: ?>
                        <button type="button" class="btn btn-sm btn-outline-danger" disabled title="Tidak bisa menghapus akun sendiri"><i class="bi bi-trash"></i></button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        </div>
    </div>

    <?php $editMode = !empty($edA); ?>
    <div class="set-card mb-0" id="admin-form">
        <h6 class="set-title"><i class="bi <?= $editMode ? 'bi-person-gear' : 'bi-person-plus' ?>"></i><?= $editMode ? 'Edit Admin' : 'Tambah Admin' ?></h6>
        <form method="post" class="vstack gap-2" action="pengaturan.php<?= $editMode ? '?edit=' . (int)$edA['id'] : '' ?>"><?= csrf_field() ?>
            <input type="hidden" name="admin_id" value="<?= $editMode ? (int)$edA['id'] : 0 ?>">
            <div class="set-field">
                <label for="anama">Nama</label>
                <input id="anama" name="anama" class="form-control" placeholder="Nama admin" value="<?= e($editMode ? $edA['nama'] : '') ?>" required>
            </div>
            <div class="set-field">
                <label for="auser">Username</label>
                <input id="auser" name="auser" class="form-control" placeholder="Username" value="<?= e($editMode ? $edA['username'] : '') ?>" required minlength="3" maxlength="30" pattern="[A-Za-z0-9._]{3,30}">
            </div>
            <div class="set-field">
                <label for="apw">Password</label>
                <div style="position:relative">
                    <input id="apw" type="password" name="apw" class="form-control" style="padding-right:2.5rem" placeholder="<?= $editMode ? 'Kosongkan jika tidak diganti' : 'Minimal 6 karakter' ?>" <?= $editMode ? '' : 'required' ?> minlength="6" autocomplete="new-password">
                    <button type="button" class="btn btn-sm btn-outline-secondary border-0 p-0 px-1" style="position:absolute;top:50%;right:.75rem;transform:translateY(-50%);background:transparent;line-height:1" onclick="tp('apw',this)" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
                </div>
                <?php if ($editMode): ?><small class="set-hint">Minimal 6 karakter. Kosongkan jika tidak ingin mengganti password.</small><?php endif; ?>
            </div>
            <div class="d-flex gap-2 mt-1">
                <button name="simpan_admin" value="1" class="btn btn-m flex-fill"><i class="bi <?= $editMode ? 'bi-check2-circle' : 'bi-person-plus' ?> me-1"></i><?= $editMode ? 'Simpan Perubahan' : 'Tambah Admin' ?></button>
                <?php if ($editMode): ?><a href="pengaturan.php#admin" class="btn btn-outline-secondary">Batal</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

</div><!-- /set-wrap -->
<script>
function tp(id,b){var i=document.getElementById(id);if(!i)return;var show=i.type==='password';i.type=show?'text':'password';b.innerHTML='<i class="bi '+(show?'bi-eye-slash':'bi-eye')+'"></i>';b.setAttribute('aria-label',show?'Sembunyikan password':'Tampilkan password');}
</script>
<?php foot(); ?>