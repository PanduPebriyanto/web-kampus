<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);
require_once '../config/periode.php';

$success=''; $error='';
$server_ip = defined('SERVER_IP') ? SERVER_IP : ($_SERVER['SERVER_ADDR'] ?? 'localhost');

// Periode berjalan
$periode = function_exists('get_periode_berjalan') ? get_periode_berjalan($conn) : ['aktif'=>0,'mulai'=>date('Y-m-01'),'selesai'=>date('Y-m-t')];
$pm = $periode['mulai']; $ps = $periode['selesai'];

$ada_tabel_periode = $conn->query("SHOW TABLES LIKE 'periode'");
$ada_tabel_periode = ($ada_tabel_periode && $ada_tabel_periode->num_rows > 0);

$ada_kolom_limit = $conn->query("SHOW COLUMNS FROM karyawan LIKE 'limit_periode'");
$ada_kolom_limit = ($ada_kolom_limit && $ada_kolom_limit->num_rows > 0);

// ===== SIMPAN PERIODE =====
if (isset($_POST['simpan_periode'])) {
    $m = $_POST['mulai'] ?? date('Y-m-01');
    $s = $_POST['selesai'] ?? date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$m) || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$s)) $error='Format tanggal tidak valid.';
    elseif (strtotime($m) > strtotime($s)) $error='Tanggal mulai tidak boleh setelah selesai.';
    else {
        if ($ada_tabel_periode) {
            $upd = $conn->query("UPDATE periode SET mulai='$m', selesai='$s', aktif=1");
            if ($upd && $conn->affected_rows == 0) {
                $conn->query("INSERT INTO periode (mulai, selesai, aktif) VALUES ('$m','$s',1)");
            }
            $pm=$m; $ps=$s; $success='✅ Periode berhasil disimpan.';
        } else {
            foreach (['periode_mulai'=>$m,'periode_selesai'=>$s] as $k=>$v) {
                $ex = $conn->query("SELECT id FROM pengaturan WHERE key_setting='$k'");
                if ($ex && $ex->num_rows>0) { $st=$conn->prepare("UPDATE pengaturan SET value_setting=? WHERE key_setting=?"); $st->bind_param("ss",$v,$k); $st->execute(); }
                else { $st=$conn->prepare("INSERT INTO pengaturan (key_setting,value_setting) VALUES (?,?)"); $st->bind_param("ss",$k,$v); $st->execute(); }
            }
            $success='✅ Periode berhasil disimpan.';
        }
        log_admin_activity($conn,$admin['id'],'Update Periode',"Periode: $m s/d $s");
    }
}

// ===== SIMPAN LIMIT GLOBAL =====
if (isset($_POST['simpan_limit_global'])) {
    $val = (float)($_POST['limit_global'] ?? 0);
    if ($val <= 0) $error='Limit harus lebih dari 0.';
    else {
        $ex = $conn->query("SELECT id FROM pengaturan WHERE key_setting='limit_periode_global'");
        if ($ex && $ex->num_rows>0) { $st=$conn->prepare("UPDATE pengaturan SET value_setting=? WHERE key_setting='limit_periode_global'"); $st->bind_param("s",$val); $st->execute(); }
        else { $st=$conn->prepare("INSERT INTO pengaturan (key_setting,value_setting) VALUES ('limit_periode_global',?)"); $st->bind_param("s",$val); $st->execute(); }
        $success='✅ Limit global diperbarui: Rp '.number_format($val,0,',','.');
        log_admin_activity($conn,$admin['id'],'Update Limit Global',"Limit Rp $val");
    }
}

// ===== SET LIMIT KHUSUS =====
if (isset($_POST['set_limit']) && $ada_kolom_limit) {
    $kid = (int)$_POST['karyawan_id'];
    $lv = (float)($_POST['limit'] ?? 0);
    $st = $conn->prepare("UPDATE karyawan SET limit_periode=? WHERE id=?");
    $st->bind_param("di",$lv,$kid);
    if ($st->execute()) { $success='✅ Limit khusus diperbarui.'; log_admin_activity($conn,$admin['id'],'Set Limit Khusus',"Karyawan ID $kid = Rp $lv"); }
    else $error='Gagal: '.$st->error;
}

$limit_global = (float)($conn->query("SELECT value_setting FROM pengaturan WHERE key_setting='limit_periode_global'")->fetch_assoc()['value_setting'] ?? 1500000);

if ($ada_kolom_limit) {
    $karyawan_rows = $conn->query("SELECT k.id,k.nama,k.limit_periode,d.nama as dept,
        (SELECT COALESCE(SUM(total),0) FROM transaksi WHERE karyawan_id=k.id AND status NOT IN ('batal','dibatalkan') AND DATE(created_at) BETWEEN '$pm' AND '$ps') as belanja
        FROM karyawan k JOIN departemen d ON k.departemen_id=d.id ORDER BY k.nama");
} else {
    $karyawan_rows = $conn->query("SELECT k.id,k.nama,NULL as limit_periode,d.nama as dept,
        (SELECT COALESCE(SUM(total),0) FROM transaksi WHERE karyawan_id=k.id AND status NOT IN ('batal','dibatalkan') AND DATE(created_at) BETWEEN '$pm' AND '$ps') as belanja
        FROM karyawan k JOIN departemen d ON k.departemen_id=d.id ORDER BY k.nama");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Pengaturan Limit & Periode</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#eef2f7; color:#0f172a; }

/* ===== HERO ===== */
.hero { position:relative; overflow:hidden; color:#fff; border-radius:20px; padding:28px 30px; background:radial-gradient(circle at 15% 30%, rgba(255,255,255,0.14) 0%, transparent 45%), linear-gradient(135deg,#1e3a8a 0%,#1a73e8 55%,#0ea5e9 100%); margin-bottom:24px; }
.hero::before { content:''; position:absolute; inset:0; background-image:radial-gradient(circle, rgba(255,255,255,0.07) 1px, transparent 1px); background-size:22px 22px; pointer-events:none; }
.hblob { position:absolute; border-radius:50%; filter:blur(50px); opacity:.45; pointer-events:none; animation:hfloat 9s ease-in-out infinite; }
.hblob-1 { width:220px; height:220px; background:#22d3ee; top:-70px; right:5%; }
.hblob-2 { width:180px; height:180px; background:#3b82f6; bottom:-60px; left:30%; animation-delay:3s; }
@keyframes hfloat { 0%,100%{transform:translate(0,0) scale(1);} 50%{transform:translate(25px,-20px) scale(1.12);} }
.hero-inner { position:relative; z-index:2; display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; }
.hero-greet { display:flex; align-items:center; gap:16px; }
.hero-greet .av { width:64px; height:64px; border-radius:50%; border:3px solid rgba(255,255,255,0.6); background:rgba(255,255,255,0.15); display:flex; align-items:center; justify-content:center; font-size:28px; box-shadow:0 0 24px rgba(34,211,238,0.5); animation:apulse 3s ease-in-out infinite; }
@keyframes apulse { 0%,100%{transform:scale(1);} 50%{transform:scale(1.06);} }
.hero-greet h1 { font-size:24px; font-weight:800; }
.hero-greet p { font-size:13px; opacity:.85; margin-top:3px; }
.hero-clock { text-align:right; }
.hero-clock .time { font-size:26px; font-weight:800; font-family:Consolas,monospace; letter-spacing:1px; }
.hero-clock .date { font-size:12px; opacity:.8; margin-top:2px; }

/* ===== STATS ===== */
.stats-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-bottom:22px; }
.stat { background:#fff; border-radius:14px; padding:18px; box-shadow:0 2px 10px rgba(0,0,0,0.05); border-left:4px solid var(--ac); transition:all .3s; }
.stat:hover { transform:translateY(-5px); box-shadow:0 12px 28px rgba(0,0,0,0.1); }
.stat .ic { font-size:24px; margin-bottom:6px; }
.stat .lbl { font-size:11.5px; color:#64748b; font-weight:600; }
.stat .val { font-size:22px; font-weight:800; color:#0f172a; margin-top:2px; }
.stat.c1{--ac:#1a73e8;} .stat.c2{--ac:#16a34a;} .stat.c3{--ac:#f59e0b;}

/* ===== PANEL ===== */
.panel { background:#fff; border-radius:16px; padding:22px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:22px; }
.panel h3 { color:#0f172a; font-size:16px; font-weight:700; margin-bottom:16px; display:flex; align-items:center; gap:8px; }

/* ===== FORM ===== */
.form-grid { display:grid; grid-template-columns:1fr 1fr auto; gap:14px; align-items:end; }
.form-grid-2 { display:grid; grid-template-columns:1fr auto; gap:14px; align-items:end; }
.fg { margin:0; } .fg label { display:block; margin-bottom:6px; font-weight:600; color:#475569; font-size:12px; }
.fg input { width:100%; padding:11px 13px; border:1.5px solid #e5e7eb; border-radius:10px; font-size:14px; outline:none; transition:all .2s; }
.fg input:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.12); }

/* ===== PROGRESS BAR ===== */
.pbar { height:7px; background:#eef2f7; border-radius:6px; margin-top:6px; overflow:hidden; min-width:120px; }
.pbar span { display:block; height:100%; border-radius:6px; transition:width .5s ease; }
.pbar .ok{background:linear-gradient(90deg,#22c55e,#16a34a);}
.pbar .warn{background:linear-gradient(90deg,#f59e0b,#d97706);}
.pbar .dng{background:linear-gradient(90deg,#ef4444,#dc2626);}

/* ===== STATUS ===== */
.status-aman { color:#16a34a; font-weight:700; }
.status-dekat { color:#f59e0b; font-weight:700; }
.status-lebih { color:#ef4444; font-weight:700; }

/* ===== TABLE ===== */
.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th, td { padding:12px 10px; text-align:left; border-bottom:1px solid #eef2f7; font-size:13px; }
th { background:#f8fafc; color:#475569; font-weight:700; font-size:11.5px; text-transform:uppercase; letter-spacing:.5px; }
tbody tr { transition:background .2s; } tbody tr:hover { background:#f0f7ff; }

/* ===== BUTTONS ===== */
.btn { padding:9px 16px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:8px; font-size:12px; font-weight:700; border:none; cursor:pointer; display:inline-block; box-shadow:0 3px 10px rgba(26,115,232,0.3); transition:all .25s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(26,115,232,0.45); }
.btn-success { background:linear-gradient(135deg,#16a34a,#15803d); }
.btn-back { background:#95a5a6; box-shadow:none; }
.btn-sm { padding:7px 10px; font-size:11px; }

.limit-cell input { width:120px; padding:7px 9px; border:1.5px solid #e5e7eb; border-radius:8px; font-size:12px; }
.limit-cell { display:flex; gap:6px; align-items:center; }

.alert { padding:14px 16px; border-radius:12px; font-size:13px; margin-bottom:18px; }
.alert-ok { background:#d4edda; color:#155724; border:1px solid #a5d6a7; }
.alert-err { background:#fdecea; color:#b71c1c; border:1px solid #f5c6cb; }

.info-box { background:#e3f2fd; border:1px solid #bbdefb; color:#0d47a1; padding:12px 14px; border-radius:12px; font-size:12px; margin-bottom:16px; }

/* ===== RESPONSIVE ===== */
@media (min-width:768px) and (max-width:1023px) {
    .stats-grid { grid-template-columns:repeat(2,1fr); }
}
@media (max-width:767px) {
    .stats-grid { grid-template-columns:1fr; gap:10px; }
    .stat { padding:14px; } .stat .val { font-size:18px; }
    .hero { padding:22px 18px; } .hero-greet h1 { font-size:19px; } .hero-greet .av { width:52px; height:52px; font-size:24px; } .hero-clock { display:none; }
    .form-grid, .form-grid-2 { grid-template-columns:1fr; }
    th, td { padding:10px 8px; font-size:12px; }
}
</style>
</head>
<body>
<?php $active='limit'; include '../partials/admin-sidebar.php'; ?>

<div class="content">

    <!-- HERO -->
    <div class="hero">
        <div class="hblob hblob-1"></div>
        <div class="hblob hblob-2"></div>
        <div class="hero-inner">
            <div class="hero-greet">
                <div class="av">💳</div>
                <div>
                    <h1>Pengaturan Limit & Periode</h1>
                    <p>Kelola periode belanja & limit karyawan</p>
                </div>
            </div>
            <div class="hero-clock">
                <div class="time" id="clock">--:--:--</div>
                <div class="date" id="date">--</div>
            </div>
        </div>
    </div>

    <?php if($success): ?><div class="alert alert-ok"><?= $success ?></div><?php endif; ?>
    <?php if($error): ?><div class="alert alert-err">⚠️ <?= $error ?></div><?php endif; ?>

    <!-- STATS -->
    <div class="stats-grid">
        <div class="stat c1">
            <div class="ic">📅</div>
            <div class="lbl">Periode Berjalan</div>
            <div class="val" style="font-size:15px;"><?= date('d/m/Y',strtotime($pm)) ?> - <?= date('d/m/Y',strtotime($ps)) ?></div>
        </div>
        <div class="stat c2">
            <div class="ic">🌐</div>
            <div class="lbl">Limit Global</div>
            <div class="val">Rp <?= number_format($limit_global,0,',','.') ?></div>
        </div>
        <div class="stat c3">
            <div class="ic">👥</div>
            <div class="lbl">Karyawan</div>
            <div class="val"><?= $karyawan_rows->num_rows ?></div>
        </div>
    </div>

    <!-- PERIODE -->
    <div class="panel">
        <h3>📅 Periode Berjalan</h3>
        <p style="font-size:12.5px;color:#64748b;margin-bottom:16px;">Tentukan tanggal mulai & selesai periode belanja saat ini. Periode ini akan digunakan untuk menghitung total belanja karyawan dan validasi limit.</p>
        <form method="POST" class="form-grid">
            <div class="fg"><label>📆 Tanggal Mulai</label><input type="date" name="mulai" value="<?= $pm ?>"></div>
            <div class="fg"><label>📆 Tanggal Selesai</label><input type="date" name="selesai" value="<?= $ps ?>"></div>
            <div class="fg"><button type="submit" name="simpan_periode" class="btn btn-success">✓ Simpan Periode</button></div>
        </form>
    </div>

    <!-- LIMIT GLOBAL -->
    <div class="panel">
        <h3>🌐 Limit Belanja Global (Default Semua Karyawan)</h3>
        <form method="POST" class="form-grid-2">
            <div class="fg"><label>Limit per Periode (Rp)</label><input type="number" name="limit_global" value="<?= (int)$limit_global ?>" min="0"></div>
            <div class="fg"><button type="submit" name="simpan_limit_global" class="btn btn-success">✓ Simpan Limit Global</button></div>
        </form>
    </div>

    <!-- LIMIT PER KARYAWAN -->
    <div class="panel">
        <h3>👥 Total Belanja & Limit per Karyawan</h3>
        <div class="info-box">ℹ️ Data dihitung berdasarkan periode berjalan: <strong><?= date('d/m/Y',strtotime($pm)) ?> - <?= date('d/m/Y',strtotime($ps)) ?></strong></div>
        <div class="table-wrap"><table>
            <thead><tr><th>Nama</th><th>Dept</th><th>Belanja Periode Ini</th><th>Limit Efektif</th><th>Status</th><th>Set Limit Khusus</th></tr></thead>
            <tbody>
            <?php while($k=$karyawan_rows->fetch_assoc()):
                $ef = $k['limit_periode']!==null ? (float)$k['limit_periode'] : $limit_global;
                $pct = $ef>0 ? min(100, round($k['belanja']/$ef*100)) : 0;
                $cls = $pct>=90?'dng':($pct>=70?'warn':'ok');
                $st = $pct>=100?'<span class="status-lebih">Melebihi</span>':($pct>=70?'<span class="status-dekat">Dekat</span>':'<span class="status-aman">Aman</span>');
            ?>
                <tr>
                    <td><strong><?= htmlspecialchars($k['nama']) ?></strong></td>
                    <td><?= htmlspecialchars($k['dept']) ?></td>
                    <td>
                        Rp <?= number_format($k['belanja'],0,',','.') ?>
                        <div class="pbar"><span class="<?= $cls ?>" style="width:<?= $pct ?>%"></span></div>
                    </td>
                    <td>Rp <?= number_format($ef,0,',','.') ?> <small style="color:#94a3b8;">(<?= $k['limit_periode']!==null?'khusus':'global' ?>)</small></td>
                    <td><?= $st ?></td>
                    <td>
                        <form method="POST" class="limit-cell">
                            <input type="hidden" name="karyawan_id" value="<?= $k['id'] ?>">
                            <input type="number" name="limit" value="<?= (int)($k['limit_periode'] ?? $limit_global) ?>">
                            <button type="submit" name="set_limit" class="btn btn-success btn-sm">✓</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table></div>
    </div>

</div>

<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('overlay').classList.toggle('show');}
function tick(){const n=new Date();document.getElementById('clock').textContent=[n.getHours(),n.getMinutes(),n.getSeconds()].map(x=>String(x).padStart(2,'0')).join(':');const h=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'],b=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];document.getElementById('date').textContent=h[n.getDay()]+', '+n.getDate()+' '+b[n.getMonth()]+' '+n.getFullYear();}
tick();setInterval(tick,1000);
</script>
</body>
</html>