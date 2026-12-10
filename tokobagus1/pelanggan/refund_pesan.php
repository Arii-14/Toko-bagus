<?php
require_once __DIR__ . '/../layout.php';
need('pelanggan'); // wajib login sebagai pelanggan untuk membuka percakapan refund

/* Catatan: nama file sengaja TIDAK memakai kata "chat".
   Hosting free seperti InfinityFree/iFastNet memblokir URL yang mengandung
   kata tersebut dan langsung menampilkan 403 Forbidden. */

$uid  = (int)($_SESSION['u']['id'] ?? 0);
$role = (string)($_SESSION['u']['role'] ?? '');
$rid  = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$err  = '';

if ($uid <= 0 || $role !== 'pelanggan') {
    header('Location: ' . url_login());
    exit;
}

/* Verifikasi akses: pelanggan hanya boleh membuka refund miliknya sendiri. */
$refund = q("SELECT r.*, t.tgl AS tgl_transaksi, t.metode_bayar, t.total
    FROM refund r
    JOIN transaksi t ON t.id = r.transaksi_id
    WHERE r.id=? AND r.user_id=?", [$rid, $uid])->fetch();

if (!$refund) {
    flash('err', 'Percakapan refund tidak ditemukan atau bukan milik akun Anda.');
    header('Location: refund.php');
    exit;
}

/* Proses kirim pesan */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!refund_pesan_kirim($rid, $uid, 'pelanggan', $_POST['pesan'] ?? '')) {
        $err = 'Pesan tidak boleh kosong.';
    } else {
        flash('ok', 'Pesan terkirim.');
        header('Location: refund_pesan.php?id=' . $rid);
        exit;
    }
}

/* Ambil riwayat percakapan (logika sama dengan sisi admin). */
$chat = refund_pesan_ambil($rid);

head('Pesan Refund #' . $rid, 'refund');
?>
<p class="mb-2"><a class="gh-see" href="refund.php"><i class="bi bi-arrow-left"></i> Kembali ke Pengembalian Dana</a></p>
<h2 class="gh-h"><i class="bi bi-chat-dots"></i> Pesan Refund #R<?= $rid ?> · <?= noTrx($refund['transaksi_id']) ?></h2>

<?php if ($err): ?>
<div class="gh-note n-err"><i class="bi bi-exclamation-circle"></i><div><?= e($err) ?></div></div>
<?php endif; ?>

<div class="gh-card" style="max-width:720px">
    <div class="gh-kv mb-3 small">
        <dt>Alasan</dt><dd><?= e($refund['alasan']) ?></dd>
        <dt>Jumlah</dt><dd><?= rp($refund['jumlah']) ?></dd>
        <dt>Status</dt><dd><?= badge_refund($refund['status']) ?></dd>
        <?php if ($refund['catatan_admin']): ?>
        <dt>Catatan Admin</dt><dd><?= e($refund['catatan_admin']) ?></dd>
        <?php endif; ?>
    </div>

    <div id="chatBox" style="max-height:400px;overflow-y:auto;margin-bottom:16px;padding:8px;border:1px solid var(--bd);border-radius:8px;background:#fafafa">
        <?php if (!$chat): ?>
            <p class="text-secondary small text-center mt-3 mb-0">Belum ada percakapan. Mulai pesan di bawah.</p>
        <?php else: ?>
            <?php foreach ($chat as $c): ?>
                <?php $mine = $c['role'] === 'pelanggan'; ?>
                <div class="mb-3" style="<?= $mine ? 'text-align:right' : '' ?>">
                    <div class="d-inline-block p-2 rounded" style="max-width:80%;background:var(--pr);color:#fff">
                        <div><?= nl2br(e($c['pesan'])) ?></div>
                    </div>
                    <div class="small text-muted mt-1" style="<?= $mine ? 'text-align:right' : '' ?>">
                        <?= $mine ? 'Anda' : 'Admin' ?> · <?= tgl_id($c['tgl']) ?> WIB
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <form method="post" class="d-flex gap-2"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $rid ?>">
        <input type="text" name="pesan" class="gh-input flex-grow-1" placeholder="Ketik pesan..." maxlength="1000" required autocomplete="off">
        <button type="submit" class="gh-btn"><i class="bi bi-send"></i> Kirim</button>
    </form>
    <p class="small text-secondary mt-2 mb-0">Admin akan membalas segera. Pesan otomatis dihapus setelah 24 jam.</p>
</div>

<script>
(function(){
    var box = document.getElementById('chatBox');
    if (!box) return;
    var rid = <?= (int)$rid ?>;
    var lastSig = '';
    var emptyHtml = '<p class="text-secondary small text-center mt-3 mb-0">Belum ada percakapan. Mulai pesan di bawah.</p>';

    function nearBottom(){
        return (box.scrollHeight - box.scrollTop - box.clientHeight) < 80;
    }
    function row(m){
        var mine = m.role === 'pelanggan';
        var wrap = document.createElement('div');
        wrap.className = 'mb-3';
        if (mine) wrap.style.textAlign = 'right';

        var bubble = document.createElement('div');
        bubble.className = 'd-inline-block p-2 rounded';
        bubble.style.maxWidth = '80%';
        bubble.style.background = 'var(--pr)';
        bubble.style.color = '#fff';
        bubble.style.whiteSpace = 'pre-wrap';
        bubble.textContent = m.pesan;

        var meta = document.createElement('div');
        meta.className = 'small text-muted mt-1';
        if (mine) meta.style.textAlign = 'right';
        meta.textContent = (mine ? 'Anda' : 'Admin') + ' · ' + m.tgl;

        wrap.appendChild(bubble);
        wrap.appendChild(meta);
        return wrap;
    }
    function render(msgs){
        var sig = JSON.stringify(msgs);
        if (sig === lastSig) return;
        var stick = nearBottom();
        lastSig = sig;
        box.innerHTML = '';
        if (!msgs.length) {
            box.innerHTML = emptyHtml;
        } else {
            msgs.forEach(function(m){ box.appendChild(row(m)); });
        }
        if (stick) box.scrollTop = box.scrollHeight;
    }
    function refresh(){
        fetch('refund_pesan_isi.php?id=' + rid, {cache: 'no-store', headers: {'Accept': 'application/json'}})
            .then(function(r){ return r.ok ? r.json() : null; })
            .then(function(d){ if (d && d.ok) render(d.messages || []); })
            .catch(function(){});
    }

    box.scrollTop = box.scrollHeight;
    setInterval(refresh, 7000);
    window.addEventListener('focus', refresh);
    document.addEventListener('visibilitychange', function(){
        if (!document.hidden) refresh();
    });
})();
</script>
<?php foot(); ?>
