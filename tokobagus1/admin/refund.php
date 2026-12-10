<?php
require_once __DIR__ . '/../layout.php';
need('admin');

/* =========================================================
   ADMIN: proses refund status
   ========================================================= */
if (isset($_POST['rid']) && !isset($_POST['pesan_teks'])) {
    $r = q("SELECT * FROM refund WHERE id=?", [(int)$_POST['rid']])->fetch();
    $new = $_POST['status'] ?? '';
    $ok = [
        'Diajukan'  => ['Disetujui', 'Ditolak'],
        'Disetujui' => ['Dana Dikembalikan'],
    ];
    if ($r && in_array($new, $ok[$r['status']] ?? [])) {
        q("UPDATE refund SET status=?,catatan_admin=?,tgl_proses=NOW() WHERE id=?",
          [$new, mb_substr(trim($_POST['catatan'] ?? ''), 0, 250) ?: null, $r['id']]);
        if ($new === 'Disetujui' && !empty($_POST['restock'])) {
            // pesanan yang sudah Dibatalkan sudah mendapat kembalian stok penuh saat dibatalkan
            $stokTerkembalilah = (int)(q("SELECT (status='Dibatalkan') k FROM transaksi WHERE id=?",[$r['transaksi_id']])->fetch()['k'] ?? 0);
            if (!$stokTerkembalilah) {
                foreach (q("SELECT item_id,qty FROM refund_item WHERE refund_id=?", [$r['id']]) as $ri) {
                    q("UPDATE produk SET stok=stok+? WHERE id=(SELECT produk_id FROM transaksi_item WHERE id=?)", [$ri['qty'], $ri['item_id']]);
                }
            }
        }
        flash('ok', 'Refund #' . $r['id'] . ' diperbarui menjadi ' . e($new) . '.');
    } else {
        flash('err', 'Perubahan status tidak valid.');
    }
    header('Location: refund.php');
    exit;
}

/* =========================================================
   ADMIN: kirim pesan refund
   ========================================================= */
if (isset($_POST['pesan_teks'], $_POST['pesan_rid'])) {
    $rid = (int)$_POST['pesan_rid'];
    $pesan = trim((string)$_POST['pesan_teks']);
    $pesan = function_exists('mb_substr') ? mb_substr($pesan, 0, 1000) : substr($pesan, 0, 1000);

    // Pastikan refund benar-benar ada sebelum menyimpan pesan.
    $r = q("SELECT id FROM refund WHERE id=?", [$rid])->fetch();
    if (!$r) {
        flash('err', 'Refund tidak ditemukan.');
        header('Location: refund.php');
        exit;
    }
    if (refund_pesan_kirim($rid, (int)($_SESSION['u']['id'] ?? 0), 'admin', $pesan)) {
        flash('ok', 'Pesan terkirim.');
    } else {
        flash('err', 'Pesan tidak boleh kosong.');
    }
    header("Location: refund.php?pesan=$rid");
    exit;
}

/* Parameter URL memakai "pesan" (bukan "chat") agar tidak diblokir hosting free. */
$chatId = (int)($_GET['pesan'] ?? 0);
$chatRefund = null;
$chatMessages = [];
if ($chatId) {
    $chatRefund = q("SELECT r.*, u.nama, u.telp, t.metode_bayar, t.total FROM refund r JOIN users u ON u.id=r.user_id JOIN transaksi t ON t.id=r.transaksi_id WHERE r.id=?", [$chatId])->fetch();
    if ($chatRefund) {
        $chatMessages = refund_pesan_ambil($chatId);
    }
}

$list = q("SELECT r.*,u.nama,u.telp,t.metode_bayar,t.total t_total FROM refund r
           JOIN users u ON u.id=r.user_id JOIN transaksi t ON t.id=r.transaksi_id
           ORDER BY FIELD(r.status,'Diajukan','Disetujui','Dana Dikembalikan','Ditolak'), r.id DESC")->fetchAll();

head('Refund');?>
<style>
  .rf-wrap{max-width:1120px}
  .rf-card{background:#fff;border:1px solid #e9eef4;border-radius:20px;box-shadow:0 8px 28px rgba(16,24,40,.06);margin-bottom:20px;overflow:hidden;transition:.2s}
  .rf-card:hover{box-shadow:0 14px 36px rgba(16,24,40,.10);transform:translateY(-1px)}
  .rf-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;padding:20px 24px;background:linear-gradient(180deg,#fbfdfc,#fff);border-bottom:1px solid #eff2f6}
  .rf-who{display:flex;gap:12px;min-width:0}
  .rf-ic{width:40px;height:40px;border-radius:12px;background:#e9f7f1;color:#0e7d64;display:inline-flex;align-items:center;justify-content:center;font-size:17px;flex:0 0 auto}
  .rf-code{font-weight:700;font-size:15.5px;color:#1f2937;line-height:1.3}
  .rf-code .sep{color:#c3cad4;font-weight:500;margin:0 4px}
  .rf-code .trx{color:#0e7d64;font-weight:700}
  .rf-meta{display:flex;flex-wrap:wrap;gap:4px 16px;font-size:12.5px;color:#8a94a6;margin-top:6px}
  .rf-meta span{display:inline-flex;align-items:center;gap:5px;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .rf-sub{font-size:12.5px;color:#8a94a6;margin-top:6px;line-height:1.5}
  .rf-badge{display:inline-flex;align-items:center;gap:6px;padding:6px 13px;border-radius:999px;font-size:12px;font-weight:600;white-space:nowrap;flex:0 0 auto}
  .rf-badge::before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
  .rf-b-wait{background:#fff7e6;color:#b45309}
  .rf-b-ok{background:#e8f1ff;color:#1d4ed8}
  .rf-b-done{background:#e8f7ee;color:#15803d}
  .rf-b-no{background:#fdecec;color:#b42318}
  .rf-body{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(300px,1fr);gap:28px;padding:22px 24px}
  @media(max-width:991px){.rf-body{grid-template-columns:1fr;gap:22px}}
  .rf-label{font-size:10.5px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:#98a2b3;margin-bottom:7px;display:block}
  .rf-reason{background:#fafbfc;border:1px solid #eef1f5;border-left:3px solid #0e7d64;border-radius:12px;padding:12px 14px;font-size:13.5px;color:#374151;line-height:1.55}
  .rf-reason b{color:#1f2937}
  .rf-items{border:1px solid #eef1f5;border-radius:12px;overflow:hidden}
  .rf-item{display:flex;justify-content:space-between;gap:12px;padding:11px 14px;font-size:13px;border-bottom:1px solid #f4f6f8;background:#fff}
  .rf-item:last-child{border-bottom:0}
  .rf-item .nm{color:#374151}
  .rf-item .pr{font-weight:600;color:#1f2a44;white-space:nowrap}
  .rf-total{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:14px;padding:13px 16px;border-radius:14px;background:#f0f9f5;border:1px dashed #bfe3d4}
  .rf-total .t{font-size:12px;color:#6b7280;line-height:1.4}
  .rf-total .v{font-size:19px;font-weight:800;color:#1f2a44;white-space:nowrap}
  .rf-note{font-size:12px;color:#8a94a6;margin-top:8px;display:flex;align-items:flex-start;gap:6px}
  .rf-photos{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}
  .rf-photos a{display:inline-flex}
  .rf-photos img{width:84px;height:84px;object-fit:cover;border-radius:12px;border:1px solid #e6ebf1;transition:.15s}
  .rf-photos a:hover img{transform:scale(1.03);box-shadow:0 6px 16px rgba(16,24,40,.15)}
  .rf-foto-missing{display:inline-flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;width:84px;height:84px;border-radius:12px;border:1px dashed #d7dee8;background:#f7f9fb;color:#98a2b3;font-size:10px;text-align:center;line-height:1.2}
  .rf-foto-missing i{font-size:18px}
  .rf-side{background:#f8fbfa;border:1px solid #e6f0eb;border-radius:16px;padding:18px;align-self:start;display:grid;gap:14px}
  .rf-side-title{display:flex;align-items:center;gap:8px;font-size:10.5px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:#0e7d64}
  .rf-side form{display:grid;gap:12px}
  .rf-field{display:grid;gap:6px}
  .rf-field label{font-size:10.5px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:#98a2b3;margin:0}
  .rf-side .form-select,.rf-side .form-control{border-radius:10px;border:1px solid #dfe5ec;font-size:13.5px;padding:9px 12px;background:#fff}
  .rf-side .form-select:focus,.rf-side .form-control:focus{border-color:#0e7d64;box-shadow:0 0 0 3px rgba(14,125,100,.12)}
  .rf-check{display:flex;gap:8px;align-items:flex-start;font-size:12.5px;color:#4b5563;line-height:1.45}
  .rf-check input{margin-top:2px}
  .rf-save{width:100%;border:0;border-radius:10px;padding:11px 14px;font-weight:600;font-size:14px;color:#fff;background:var(--pr);box-shadow:0 4px 12px rgba(14,125,100,.25);transition:.15s}
  .rf-save:hover{background:var(--pr-d);transform:translateY(-1px);box-shadow:0 8px 20px rgba(14,125,100,.35);color:#fff}
  .rf-wrap .rf-chatbtn{display:flex;align-items:center;justify-content:center;gap:8px;border:0;background:var(--pr);color:#fff;border-radius:10px;padding:11px 14px;font-weight:600;font-size:13.5px;text-decoration:none;box-shadow:0 4px 12px rgba(14,125,100,.25);transition:.15s}
  .rf-wrap .rf-chatbtn:hover{background:var(--pr-d);color:#fff;transform:translateY(-1px);box-shadow:0 8px 20px rgba(14,125,100,.35)}
  .rf-wrap .rf-chatbtn .cnt{background:#fff;color:#b42318;font-weight:700;font-size:11.5px;border-radius:999px;padding:2px 9px;line-height:1.5}
  .rf-wrap .rf-chatbtn .cnt.read{background:rgba(255,255,255,.22);color:#fff}
  .rf-done{font-size:13px;color:#6b7280;line-height:1.6;background:#fff;border:1px solid #eef1f5;border-radius:12px;padding:12px 14px}
  .rf-done .ok{color:#0e7d64}
  .rf-chatcard{background:#fff;border:1px solid #e9eef4;border-radius:20px;box-shadow:0 8px 28px rgba(16,24,40,.06);padding:22px 24px;margin-bottom:20px}
  .rf-chathead{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;border-bottom:1px solid #f0f2f5;padding-bottom:14px;margin-bottom:14px}
  .rf-chatbox{max-height:400px;overflow-y:auto;padding:14px;border:1px solid #eef1f5;border-radius:14px;background:#fafbfc;margin-bottom:14px;display:flex;flex-direction:column;gap:12px}
  .rf-msgrow{display:flex;flex-direction:column;gap:4px;max-width:78%}
  .rf-msgrow.me{align-self:flex-end;align-items:flex-end}
  .rf-msgrow.you{align-self:flex-start;align-items:flex-start}
  .rf-msg{padding:10px 14px;border-radius:14px;font-size:13.5px;line-height:1.45}
  .rf-msgrow.me .rf-msg{background:#fff;border:1px solid #e9edf2;color:#1f2937;border-bottom-right-radius:4px}
  .rf-msgrow.you .rf-msg{background:#fff;border:1px solid #e9edf2;color:#1f2937;border-bottom-left-radius:4px}
  .rf-time{font-size:11px;color:#98a2b3}
  .rf-chat-form{display:flex;gap:10px}
  .rf-chat-form .form-control{flex:1;border-radius:10px;border:1px solid #dfe5ec;font-size:14px;padding:10px 14px;background:#fff}
  .rf-chat-form .form-control:focus{border-color:#0e7d64;box-shadow:0 0 0 3px rgba(14,125,100,.12)}
  .rf-chat-form .btn-m{border-radius:10px;padding:10px 20px;font-weight:600}
  .rf-empty{background:#fff;border:1px dashed #dbe2ea;border-radius:16px;padding:34px;text-align:center;color:#8a94a6}
  .rf-empty i{font-size:28px;display:block;margin-bottom:8px;color:#b6c0cc}
</style>

<div class="rf-wrap">
<?php $nDiajukan = (int)q("SELECT COUNT(*) c FROM refund WHERE status='Diajukan'")->fetch()['c']; ?>
<div class="d-flex align-items-center flex-wrap gap-2 mb-1">
    <h4 class="mb-0 fw-bold" style="color:#1f2937">Pengembalian Dana (Refund)</h4>
    <?php if ($nDiajukan): ?><span class="rf-badge rf-b-wait"><?= $nDiajukan ?> menunggu</span><?php endif; ?>
</div>
<p class="text-secondary mb-3" style="font-size:13px">Kelola pengajuan pengembalian dana dari pelanggan.</p>

<?php if (!$list): ?>
    <div class="rf-empty"><i class="bi bi-inbox"></i>Belum ada pengajuan refund.</div>
<?php else: ?>
    <?php foreach ($list as $r): ?>
        <?php
        $its = q("SELECT r.*,i.satuan FROM refund_item r LEFT JOIN transaksi_item i ON i.id=r.item_id WHERE r.refund_id=?", [$r['id']])->fetchAll();
        $chatCount = q("SELECT COUNT(*) c FROM refund_chat WHERE refund_id=?", [$r['id']])->fetch()['c'];
        $unreadAdmin = q("SELECT COUNT(*) c FROM refund_chat WHERE refund_id=? AND role='pelanggan' AND tgl > (SELECT COALESCE(MAX(tgl), '1970-01-01') FROM refund_chat WHERE refund_id=? AND role='admin')", [$r['id'], $r['id']])->fetch()['c'];
        $stClass = ['Diajukan' => 'rf-b-wait', 'Disetujui' => 'rf-b-ok', 'Dana Dikembalikan' => 'rf-b-done', 'Ditolak' => 'rf-b-no'][$r['status']] ?? 'rf-b-wait';
        $opsi = ['Diajukan' => ['Disetujui', 'Ditolak'], 'Disetujui' => ['Dana Dikembalikan']][$r['status']] ?? [];
        ?>
        <div class="rf-card">
            <div class="rf-head">
                <div class="rf-who">
                    <span class="rf-ic"><i class="bi bi-arrow-counterclockwise"></i></span>
                    <div>
                        <div class="rf-code">Refund #<?= $r['id'] ?><span class="sep">·</span><span class="trx"><?= noTrx($r['transaksi_id']) ?></span></div>
                        <div class="rf-meta">
                            <span><i class="bi bi-person"></i> <?= e($r['nama']) ?></span>
                            <span><i class="bi bi-telephone"></i> <?= e($r['telp']) ?></span>
                            <span><i class="bi bi-clock"></i> <?= tgl_id($r['tgl']) ?></span>
                        </div>
                    </div>
                </div>
                <span class="rf-badge <?= $stClass ?>"><?= e($r['status']) ?></span>
            </div>

            <div class="rf-body">
                <div>
                    <span class="rf-label">Alasan pengajuan</span>
                    <div class="rf-reason">
                        <b><?= e($r['alasan']) ?></b>
                        <?php if (trim($r['detail']) !== ''): ?><div class="mt-1"><?= nl2br(e($r['detail'])) ?></div><?php endif; ?>
                    </div>

                    <span class="rf-label" style="margin-top:16px">Item yang direfund</span>
                    <div class="rf-items">
                        <?php foreach ($its as $i): ?>
                            <div class="rf-item"><span class="nm"><?= e($i['nama']) ?> <span class="text-secondary">× <?= $i['qty'] ?> <?= e(sat($i)) ?></span></span><span class="pr"><?= rp($i['qty'] * $i['harga']) ?></span></div>
                        <?php endforeach; ?>
                        <?php if (!$its): ?><div class="rf-item"><span class="nm">Pembatalan pesanan (seluruh pesanan)</span></div><?php endif; ?>
                    </div>

                    <div class="rf-total">
                        <span class="t">Jumlah refund · bayar awal <b><?= e($r['metode_bayar']) ?></b></span>
                        <span class="v"><?= rp($r['jumlah']) ?></span>
                    </div>
                    <div class="rf-note"><i class="bi bi-info-circle"></i><span><?= $r['metode_bayar'] === 'QRIS' ? 'Kembalikan via transfer / e-wallet ke nomor pelanggan.' : 'Kembalikan tunai di toko.' ?></span></div>

                    <?php $fotos = foto_list($r['foto']); if ($fotos): ?>
                        <span class="rf-label" style="margin-top:16px">Foto bukti</span>
                        <div class="rf-photos">
                            <?php foreach ($fotos as $f):
                                if (!foto_ada($f)): ?>
                                    <span class="rf-foto-missing"><i class="bi bi-image"></i>Foto tidak ditemukan</span>
                                <?php else:
                                    $fu = e(foto_url($f)); ?>
                                    <a href="<?= $fu ?>" target="_blank" rel="noopener"><img src="<?= $fu ?>" alt="Bukti refund" loading="lazy" onerror="fotoGagal(this)"></a>
                                <?php endif; endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="rf-side">
                    <?php if ($opsi): ?>
                        <div class="rf-side-title"><i class="bi bi-sliders"></i> Tindakan Admin</div>
                        <form method="post"><?= csrf_field() ?>
                            <input type="hidden" name="rid" value="<?= $r['id'] ?>">
                            <div class="rf-field">
                                <label for="st-<?= $r['id'] ?>">Ubah status</label>
                                <select name="status" id="st-<?= $r['id'] ?>" class="form-select">
                                    <?php foreach ($opsi as $o): ?><option><?= $o ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="rf-field">
                                <label for="ct-<?= $r['id'] ?>">Catatan untuk pelanggan</label>
                                <input name="catatan" id="ct-<?= $r['id'] ?>" class="form-control" maxlength="250" placeholder="Opsional" value="<?= e($r['catatan_admin']) ?>">
                            </div>
                            <?php if ($r['status'] === 'Diajukan' && $its): ?>
                                <label class="rf-check"><input type="checkbox" name="restock" value="1"> Kembalikan barang ke stok (jika disetujui & masih layak jual)</label>
                            <?php endif; ?>
                            <button class="rf-save"><i class="bi bi-check2-circle me-1"></i> Simpan Status</button>
                        </form>
                    <?php else: ?>
                        <div class="rf-side-title"><i class="bi bi-check2-circle"></i> Status Refund</div>
                        <div class="rf-done">
                            <i class="bi bi-check-circle-fill ok"></i>
                            <b>Selesai diproses</b><?= $r['tgl_proses'] ? ' pada ' . tgl_id($r['tgl_proses']) : '' ?>
                            <?php if ($r['catatan_admin']): ?><br><span class="text-secondary">Catatan: <?= e($r['catatan_admin']) ?></span><?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <a href="refund.php?pesan=<?= $r['id'] ?>" class="rf-chatbtn">
                        <i class="bi bi-chat-dots"></i> Pesan
                        <?php if ($chatCount > 0): ?>
                            <span class="cnt<?= $unreadAdmin > 0 ? '' : ' read' ?>"><?= $unreadAdmin > 0 ? $unreadAdmin : $chatCount ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
        </div>

        <?php if ($chatRefund && (int)$chatRefund['id'] === (int)$r['id']): ?>
        <div class="rf-chatcard" id="chatPanel" style="margin-top:-8px">
            <div class="rf-chathead">
                <div class="rf-who">
                    <span class="rf-ic"><i class="bi bi-chat-dots"></i></span>
                    <div>
                        <div class="rf-code">Pesan Refund #R<?= $chatRefund['id'] ?><span class="sep">·</span><span class="trx"><?= noTrx($chatRefund['transaksi_id']) ?></span></div>
                        <div class="rf-sub"><?= e($chatRefund['nama']) ?> · <?= e($chatRefund['telp']) ?> · Status: <?= e($chatRefund['status']) ?></div>
                    </div>
                </div>
                <a class="btn btn-sm btn-outline-secondary" href="refund.php" style="border-radius:10px"><i class="bi bi-x-lg"></i> Tutup</a>
            </div>

            <div class="rf-sub" style="margin:-2px 0 10px"><i class="bi bi-clock-history"></i> Pesan chat otomatis dihapus setelah 24 jam.</div>

            <div id="chatBox" class="rf-chatbox">
                <?php if (!$chatMessages): ?>
                    <p class="text-secondary small text-center my-3 mb-0">Belum ada percakapan.</p>
                <?php else: ?>
                    <?php foreach ($chatMessages as $c): ?>
                        <div class="rf-msgrow <?= $c['role'] === 'admin' ? 'me' : 'you' ?>">
                            <div class="rf-msg"><?= nl2br(e($c['pesan'])) ?></div>
                            <div class="rf-time"><?= tgl_id($c['tgl']) ?> WIB</div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <form method="post" class="rf-chat-form"><?= csrf_field() ?>
                <input type="hidden" name="pesan_rid" value="<?= $chatId ?>">
                <input type="text" name="pesan_teks" class="form-control" placeholder="Ketik balasan untuk pelanggan..." maxlength="1000" required autocomplete="off">
                <button type="submit" class="btn btn-m"><i class="bi bi-send"></i> Kirim</button>
            </form>
        </div>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>
</div>
<?php if ($chatRefund): ?>
<script>
(function(){
    var b = document.getElementById('chatBox');
    var p = document.getElementById('chatPanel');
    if (!b) return;
    var rid = <?= (int)$chatId ?>;
    var lastSig = '';
    var emptyHtml = '<p class="text-secondary small text-center my-3 mb-0">Belum ada percakapan.</p>';

    if (p) p.scrollIntoView({behavior: 'smooth', block: 'center'});

    function nearBottom(){
        return (b.scrollHeight - b.scrollTop - b.clientHeight) < 80;
    }
    function row(m){
        var mine = m.role === 'admin';
        var wrap = document.createElement('div');
        wrap.className = 'rf-msgrow ' + (mine ? 'me' : 'you');

        var msg = document.createElement('div');
        msg.className = 'rf-msg';
        msg.style.whiteSpace = 'pre-wrap';
        msg.textContent = m.pesan;

        var time = document.createElement('div');
        time.className = 'rf-time';
        time.textContent = m.tgl;

        wrap.appendChild(msg);
        wrap.appendChild(time);
        return wrap;
    }
    function render(msgs){
        var sig = JSON.stringify(msgs);
        if (sig === lastSig) return;
        var stick = nearBottom();
        lastSig = sig;
        b.innerHTML = '';
        if (!msgs.length) {
            b.innerHTML = emptyHtml;
        } else {
            msgs.forEach(function(m){ b.appendChild(row(m)); });
        }
        if (stick) b.scrollTop = b.scrollHeight;
    }
    function refresh(){
        fetch('../pelanggan/refund_pesan_isi.php?id=' + rid, {cache: 'no-store', headers: {'Accept': 'application/json'}})
            .then(function(r){ return r.ok ? r.json() : null; })
            .then(function(d){ if (d && d.ok) render(d.messages || []); })
            .catch(function(){});
    }

    b.scrollTop = b.scrollHeight;
    setInterval(refresh, 7000);
    window.addEventListener('focus', refresh);
    document.addEventListener('visibilitychange', function(){
        if (!document.hidden) refresh();
    });
})();
</script>
<?php endif; ?>
<?php foot(); ?>