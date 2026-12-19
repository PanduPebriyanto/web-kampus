<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

function generate_password($len = 8) {
    $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
    $angka = '23456789'; $pool = $huruf . $angka;
    $pass = $huruf[random_int(0,strlen($huruf)-1)] . $angka[random_int(0,strlen($angka)-1)];
    for ($i=2;$i<$len;$i++) $pass .= $pool[random_int(0,strlen($pool)-1)];
    return str_shuffle($pass);
}

$error=''; $flash=null;

// ===== PROSES RESET =====
if (isset($_POST['proses_reset'])) {
    $req_id=(int)($_POST['req_id']??0); $mode=$_POST['mode']??'random';
    $wajib=isset($_POST['wajib_ganti'])?1:0; $pass_baru='';

    $rq=$conn->prepare("SELECT * FROM permintaan_reset WHERE id=?");
    $rq->bind_param("i",$req_id); $rq->execute(); $req=$rq->get_result()->fetch_assoc();

    if(!$req) $error='Permintaan tidak ditemukan.';
    elseif($req['status']!='pending') $error='Permintaan sudah diproses.';
    else {
        if($mode==='random') $pass_baru=generate_password(8);
        else {
            $pass_baru=$_POST['password_baru']??'';
            if(strlen($pass_baru)<6 || !preg_match('/[A-Za-z]/',$pass_baru) || !preg_match('/[0-9]/',$pass_baru))
                $error='Password min 6 karakter & campuran huruf+angka.';
        }
        if(empty($error)) {
            $hash=password_hash($pass_baru,PASSWORD_BCRYPT);
            $up=$conn->prepare("UPDATE karyawan SET password=? WHERE id=?");
            $up->bind_param("si",$hash,$req['karyawan_id']); $up->execute();
            $fin=$conn->prepare("UPDATE permintaan_reset SET status='selesai', password_baru=?, diproses_admin_id=?, diproses_at=NOW() WHERE id=?");
            $fin->bind_param("sii",$pass_baru,$admin['id'],$req_id); $fin->execute();
            log_admin_activity($conn,$_SESSION['admin_id'],'Reset Password (Permintaan)',"Reset '{$req['username']}' dari permintaan ID $req_id");
            $flash=['nama'=>$req['username'],'pass'=>$pass_baru];
        }
    }
}

// ===== TOLAK =====
if (isset($_POST['tolak'])) {
    $req_id=(int)($_POST['req_id']??0); $ket=trim($_POST['keterangan']??'Ditolak admin');
    $up=$conn->prepare("UPDATE permintaan_reset SET status='ditolak', keterangan=?, diproses_admin_id=?, diproses_at=NOW() WHERE id=?");
    $up->bind_param("sii",$ket,$admin['id'],$req_id); $up->execute();
    log_admin_activity($conn,$_SESSION['admin_id'],'Tolak Permintaan Reset',"Tolak permintaan ID $req_id: $ket");
    header("Location: permintaan-reset.php"); exit();
}

$ada_tabel=$conn->query("SHOW TABLES LIKE 'permintaan_reset'");
$ada_tabel=($ada_tabel && $ada_tabel->num_rows>0);
$pending = ($ada_tabel) ? $conn->query("SELECT * FROM permintaan_reset WHERE status='pending' ORDER BY created_at ASC") : null;
$riwayat = ($ada_tabel) ? $conn->query("SELECT * FROM permintaan_reset WHERE status!='pending' ORDER BY diproses_at DESC LIMIT 20") : null;
$jml_pending = $pending ? $pending->num_rows : 0;
$jml_riwayat = $riwayat ? $riwayat->num_rows : 0;

$server_ip = defined('SERVER_IP') ? SERVER_IP : ($_SERVER['SERVER_ADDR'] ?? 'localhost');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Permintaan Reset Password</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#eef2f7; color:#0f172a; }

/* SIDEBAR */
.sidebar { width:260px; background:linear-gradient(180deg,#0a1628 0%,#1e3a8a 100%); color:#fff; position:fixed; height:100vh; padding:20px 16px; overflow-y:auto; z-index:200; transition:transform .3s ease; }
.sidebar::-webkit-scrollbar { width:5px; } .sidebar::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.2); border-radius:3px; }
.sidebar .brand { display:flex; align-items:center; gap:12px; margin-bottom:22px; padding:0 6px; }
.sidebar .brand .b-logo { width:44px; height:44px; border-radius:12px; object-fit:contain; background:rgba(255,255,255,0.1); border:1.5px solid rgba(255,255,255,0.2); padding:6px; box-shadow:0 0 20px rgba(6,182,212,0.3); }
.sidebar .brand h2 { font-size:17px; line-height:1.2; margin:0; color:#fff; } .sidebar .brand h2 span { color:#22d3ee; }
.sidebar .admin-card { background:rgba(255,255,255,0.07); border:1px solid rgba(255,255,255,0.1); border-radius:14px; padding:14px; text-align:center; margin-bottom:18px; }
.sidebar .admin-card .av { width:56px; height:56px; border-radius:50%; object-fit:cover; margin:0 auto 8px; border:2.5px solid #22d3ee; box-shadow:0 0 18px rgba(34,211,238,0.4); background:rgba(255,255,255,0.1); display:flex; align-items:center; justify-content:center; font-size:24px; }
.sidebar .admin-card .nm { font-weight:700; font-size:14px; color:#fff; } .sidebar .admin-card .ip { font-size:10.5px; color:rgba(255,255,255,0.55); margin-top:2px; font-family:Consolas,monospace; }
.sidebar .section-title { font-size:10px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1.5px; margin:16px 8px 6px; }
.sidebar a { display:flex; align-items:center; gap:11px; color:rgba(255,255,255,0.7); text-decoration:none; padding:11px 14px; margin-bottom:3px; border-radius:10px; font-size:13.5px; position:relative; transition:all .25s; }
.sidebar a .mi { width:20px; text-align:center; font-size:15px; }
.sidebar a:hover { background:rgba(255,255,255,0.08); color:#fff; transform:translateX(4px); }
.sidebar a.active { background:linear-gradient(90deg,rgba(34,211,238,0.2),rgba(6,182,212,0.08)); color:#22d3ee; font-weight:700; }
.sidebar a.active::before { content:''; position:absolute; left:0; top:20%; height:60%; width:3px; background:#22d3ee; border-radius:0 3px 3px 0; box-shadow:0 0 8px #22d3ee; }
.sidebar .logout-btn { display:flex; align-items:center; justify-content:center; gap:8px; margin-top:18px; padding:12px; border-radius:10px; background:linear-gradient(135deg,#ef4444,#dc2626); color:#fff; text-decoration:none; font-weight:700; font-size:13px; box-shadow:0 4px 14px rgba(239,68,68,0.35); transition:all .25s; }
.sidebar .logout-btn:hover { transform:translateY(-2px); box-shadow:0 6px 18px rgba(239,68,68,0.5); }
.hamburger { display:none; position:fixed; top:14px; left:14px; z-index:300; width:44px; height:44px; border:none; border-radius:12px; background:linear-gradient(135deg,#1e3a8a,#0ea5e9); color:#fff; font-size:20px; cursor:pointer; box-shadow:0 4px 14px rgba(14,165,233,0.4); align-items:center; justify-content:center; }
.overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:150; } .overlay.show { display:block; }

.content { margin-left:260px; padding:24px; animation:pgIn .5s ease; }
@keyframes pgIn { from{opacity:0; transform:translateY(12px);} to{opacity:1; transform:translateY(0);} }

/* HERO */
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
.hero-right { display:flex; align-items:center; gap:16px; }
.hero-clock { text-align:right; }
.hero-clock .time { font-size:26px; font-weight:800; font-family:Consolas,monospace; letter-spacing:1px; }
.hero-clock .date { font-size:12px; opacity:.8; margin-top:2px; }
.btn-back-hero { background:rgba(255,255,255,0.18); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.3); color:#fff; padding:10px 18px; border-radius:10px; text-decoration:none; font-size:13px; font-weight:700; transition:all .25s; display:inline-flex; align-items:center; gap:7px; }
.btn-back-hero:hover { background:rgba(255,255,255,0.3); transform:translateX(-3px); }

/* STATS */
.stats-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:16px; margin-bottom:22px; }
.stat { background:#fff; border-radius:16px; padding:22px; box-shadow:0 2px 10px rgba(0,0,0,0.05); display:flex; align-items:center; gap:18px; transition:all .3s; border-left:4px solid var(--ac); }
.stat:hover { transform:translateY(-5px); box-shadow:0 12px 28px rgba(0,0,0,0.1); }
.stat .ic { width:56px; height:56px; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:26px; background:var(--acbg); color:var(--ac); flex-shrink:0; }
.stat .lbl { font-size:13px; color:#64748b; font-weight:600; }
.stat .val { font-size:30px; font-weight:800; color:#0f172a; margin-top:2px; }
.stat.c1{--ac:#f59e0b; --acbg:#fef3c7;} .stat.c2{--ac:#16a34a; --acbg:#dcfce7;}

/* PANEL */
.panel { background:#fff; border-radius:16px; padding:22px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:22px; }
.panel-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; padding-bottom:14px; border-bottom:2px solid #f1f5f9; }
.panel-head h3 { color:#0f172a; font-size:16px; font-weight:700; display:flex; align-items:center; gap:8px; margin:0; }
.panel-head .count-pill { background:#fef3c7; color:#d97706; font-size:12px; font-weight:700; padding:4px 12px; border-radius:20px; }
.panel-head .count-pill.green { background:#dcfce7; color:#16a34a; }

/* TABLE */
.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th, td { padding:13px 10px; text-align:left; border-bottom:1px solid #eef2f7; font-size:13px; }
th { background:#f8fafc; color:#475569; font-weight:700; font-size:11.5px; text-transform:uppercase; letter-spacing:.5px; }
tbody tr { transition:background .2s; } tbody tr:hover { background:#f0f7ff; }
.username-cell { font-weight:700; color:#1a73e8; font-family:Consolas,monospace; }
.nik-cell { font-family:Consolas,monospace; font-size:12px; color:#64748b; }
.time-cell { font-size:12px; color:#94a3b8; }

/* BADGE */
.badge { padding:4px 11px; border-radius:20px; font-size:11px; font-weight:700; display:inline-block; }
.badge-pending { background:#fff3cd; color:#856404; }
.badge-selesai { background:#d4edda; color:#155724; }
.badge-ditolak { background:#f8d7da; color:#721c24; }

/* BUTTONS */
.btn { padding:8px 16px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:8px; font-size:12px; font-weight:700; border:none; cursor:pointer; display:inline-block; box-shadow:0 3px 10px rgba(26,115,232,0.3); transition:all .25s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(26,115,232,0.45); }
.btn-success { background:linear-gradient(135deg,#16a34a,#15803d); box-shadow:0 3px 10px rgba(22,163,74,0.3); }
.btn-danger { background:linear-gradient(135deg,#ef4444,#dc2626); box-shadow:0 3px 10px rgba(239,68,68,0.3); }
.btn-back { background:#95a5a6; box-shadow:none; }
.btn-sm { padding:6px 12px; font-size:11px; }

/* EMPTY STATE */
.empty { text-align:center; padding:48px 20px; color:#94a3b8; }
.empty .em { font-size:56px; display:block; margin-bottom:14px; opacity:.6; }
.empty .em-t { font-size:15px; font-weight:700; color:#64748b; margin-bottom:6px; }
.empty .em-s { font-size:13px; color:#94a3b8; }

/* ALERT */
.alert { padding:14px 16px; border-radius:12px; font-size:13px; margin-bottom:18px; display:flex; align-items:center; gap:10px; }
.alert-ok { background:#d4edda; color:#155724; border:1px solid #a5d6a7; }
.alert-err { background:#fdecea; color:#b71c1c; border:1px solid #f5c6cb; }

/* MODAL */
.modal-bg { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:3000; align-items:center; justify-content:center; padding:20px; }
.modal-bg.show { display:flex; }
.modal { background:#fff; border-radius:16px; padding:26px; width:100%; max-width:440px; box-shadow:0 20px 60px rgba(0,0,0,0.3); }
.modal h3 { font-size:18px; color:#0f172a; margin-bottom:8px; }
.modal p { font-size:13px; color:#666; margin-bottom:16px; line-height:1.5; }
.modal code { background:#f1f5f9; padding:2px 6px; border-radius:4px; font-size:12px; color:#1a73e8; }
.fg { margin-bottom:16px; } .fg label { display:block; margin-bottom:6px; font-weight:600; color:#64748b; font-size:12px; }
.fg input[type=text] { width:100%; padding:11px 13px; border:1.5px solid #e5e7eb; border-radius:10px; font-size:14px; outline:none; }
.fg input[type=text]:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.12); }
.radio-row { display:flex; flex-direction:column; gap:8px; }
.radio-opt { display:flex; align-items:center; gap:10px; padding:12px; border:1.5px solid #e5e7eb; border-radius:10px; cursor:pointer; font-size:13px; font-weight:600; color:#333; transition:all .2s; }
.radio-opt:has(input:checked) { border-color:#1a73e8; background:#e3f2fd; color:#1a73e8; }
.radio-opt input { accent-color:#1a73e8; }
.agree { display:flex; gap:10px; align-items:flex-start; font-size:12.5px; color:#444; margin:16px 0; }
.agree input { margin-top:2px; width:18px; height:18px; accent-color:#1a73e8; }
.modal-btns { display:flex; gap:10px; margin-top:18px; }
.modal-btns button { flex:1; padding:12px; border:none; border-radius:10px; font-size:14px; font-weight:700; cursor:pointer; }
.btn-cancel { background:#f1f5f9; color:#64748b; } .btn-confirm { background:#1a73e8; color:#fff; }
.pass-box { display:flex; align-items:center; justify-content:space-between; background:#f8fafc; border:1.5px dashed #1a73e8; border-radius:10px; padding:14px 16px; margin:14px 0; }
.pass-box span { font-size:20px; font-weight:800; letter-spacing:2px; color:#0f172a; font-family:Consolas,monospace; }
.pass-box button { background:#e3f2fd; color:#1a73e8; border:none; border-radius:8px; padding:7px 12px; font-size:12px; font-weight:700; cursor:pointer; }

/* RESPONSIVE */
@media (min-width:768px) and (max-width:1023px) {
    .sidebar { width:210px; padding:16px 12px; } .content { margin-left:210px; padding:18px; }
}
@media (max-width:767px) {
    .hamburger { display:flex; } .sidebar { transform:translateX(-100%); width:250px; box-shadow:10px 0 40px rgba(0,0,0,0.3); } .sidebar.open { transform:translateX(0); }
    .content { margin-left:0; padding:70px 14px 24px; }
    .stats-grid { grid-template-columns:1fr; }
    .hero { padding:22px 18px; } .hero-greet h1 { font-size:19px; } .hero-greet .av { width:52px; height:52px; font-size:24px; } .hero-clock { display:none; }
    th, td { padding:10px 8px; font-size:12px; }
}
</style>
</head>
<body>

<button class="hamburger" onclick="toggleSidebar()">☰</button>
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<div class="sidebar" id="sidebar">
    <div class="brand">
        <img src="../assets/img/logo-warung.jpeg" class="b-logo" alt="logo">
        <h2>Admin<br><span>Koperasi</span></h2>
    </div>
    <div class="admin-card">
        <?php if (!empty($admin['foto_profil'])): ?>
            <img src="../uploads/profil/<?= $admin['foto_profil'] ?>" class="av" alt="foto">
        <?php else: ?>
            <div class="av">👤</div>
        <?php endif; ?>
        <div class="nm"><?= htmlspecialchars($admin['nama']) ?></div>
        <div class="ip">🖥️ <?= htmlspecialchars($server_ip) ?></div>
    </div>
    <div class="section-title">📊 Utama</div>
    <a href="dashboard.php"><span class="mi">📊</span>Dashboard</a>
    <a href="pesanan.php"><span class="mi">🛒</span>Kelola Pesanan</a>
    <a href="permintaan-reset.php" class="active"><span class="mi">🔑</span>Permintaan Reset</a>
    <div class="section-title">📦 Master</div>
    <a href="barang.php"><span class="mi">📦</span>Data Barang</a>
    <a href="karyawan.php"><span class="mi">👥</span>Data Karyawan</a>
    <a href="departemen.php"><span class="mi">🏢</span>Departemen</a>
    <div class="section-title">💰 Keuangan</div>
    <a href="laba-rugi.php"><span class="mi">💰</span>Laba Rugi</a>
    <a href="biaya-pendapatan.php"><span class="mi">💸</span>Biaya Operasional</a>
    <a href="kerugian.php"><span class="mi">⚠️</span>Kerugian Barang</a>
    <a href="laporan.php"><span class="mi">📈</span>Laporan Penjualan</a>
    <a href="pengaturan-limit.php"><span class="mi">💳</span>Limit Belanja</a>
    <div class="section-title">⚙️ Sistem</div>
    <a href="log-aktivitas.php"><span class="mi">📋</span>Log Aktivitas</a>
    <a href="log-stok.php"><span class="mi">📦</span>Log Stok</a>
    <a href="settings.php"><span class="mi">⚙️</span>Settings</a>
    <a href="ganti-password.php"><span class="mi">🔑</span>Ganti Password</a>
    <a href="logout.php" class="logout-btn">🚪 Logout</a>
</div>

<div class="content">

    <!-- HERO -->
    <div class="hero">
        <div class="hblob hblob-1"></div><div class="hblob hblob-2"></div>
        <div class="hero-inner">
            <div class="hero-greet">
                <div class="av">🔑</div>
                <div><h1>Permintaan Reset Password</h1><p>Kelola permintaan reset dari karyawan yang lupa password</p></div>
            </div>
            <div class="hero-right">
                <div class="hero-clock"><div class="time" id="clock">--:--:--</div><div class="date" id="date">--</div></div>
                <a href="dashboard.php" class="btn-back-hero">← Kembali</a>
            </div>
        </div>
    </div>

    <?php if($error): ?><div class="alert alert-err">⚠️ <?= $error ?></div><?php endif; ?>

    <!-- STATS -->
    <div class="stats-grid">
        <div class="stat c1">
            <div class="ic">⏳</div>
            <div><div class="lbl">Menunggu Diproses</div><div class="val"><?= $jml_pending ?></div></div>
        </div>
        <div class="stat c2">
            <div class="ic">✅</div>
            <div><div class="lbl">Riwayat Diproses</div><div class="val"><?= $jml_riwayat ?></div></div>
        </div>
    </div>

    <!-- PANEL PENDING -->
    <div class="panel">
        <div class="panel-head">
            <h3>⏳ Menunggu Diproses</h3>
            <span class="count-pill"><?= $jml_pending ?> permintaan</span>
        </div>
        <?php if ($pending && $pending->num_rows > 0): ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Username</th><th>NIK</th><th>No. HP</th><th>Diajukan</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php while($p = $pending->fetch_assoc()): ?>
                <tr>
                    <td><span class="username-cell"><?= htmlspecialchars($p['username']) ?></span></td>
                    <td><span class="nik-cell"><?= htmlspecialchars($p['nik']) ?></span></td>
                    <td><?= htmlspecialchars($p['nomor_hp'] ?: '-') ?></td>
                    <td class="time-cell"><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
                    <td>
                        <button class="btn btn-success btn-sm" onclick="openProses(<?= $p['id'] ?>,'<?= htmlspecialchars($p['username'],ENT_QUOTES) ?>')">🔑 Proses</button>
                        <button class="btn btn-danger btn-sm" onclick="openTolak(<?= $p['id'] ?>)">❌ Tolak</button>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table></div>
        <?php else: ?>
        <div class="empty">
            <span class="em">✨</span>
            <div class="em-t">Tidak ada permintaan reset</div>
            <div class="em-s">Semua permintaan sudah diproses. Halaman ini akan terisi otomatis saat karyawan mengajukan reset.</div>
        </div>
        <?php endif; ?>
    </div>

    <!-- PANEL RIWAYAT -->
    <div class="panel">
        <div class="panel-head">
            <h3>📋 Riwayat Permintaan</h3>
            <span class="count-pill green"><?= $jml_riwayat ?> entri</span>
        </div>
        <?php if ($riwayat && $riwayat->num_rows > 0): ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Username</th><th>NIK</th><th>Status</th><th>Diproses</th><th>Keterangan</th></tr></thead>
            <tbody>
            <?php while($r = $riwayat->fetch_assoc()): ?>
                <tr>
                    <td><span class="username-cell"><?= htmlspecialchars($r['username']) ?></span></td>
                    <td><span class="nik-cell"><?= htmlspecialchars($r['nik']) ?></span></td>
                    <td><span class="badge badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                    <td class="time-cell"><?= $r['diproses_at'] ? date('d/m/Y H:i', strtotime($r['diproses_at'])) : '-' ?></td>
                    <td><?= htmlspecialchars($r['keterangan'] ?? '-') ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table></div>
        <?php else: ?>
        <div class="empty">
            <span class="em">📭</span>
            <div class="em-t">Belum ada riwayat</div>
            <div class="em-s">Permintaan yang sudah diproses akan tampil di sini.</div>
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- MODAL PROSES -->
<div class="modal-bg" id="modalProses">
    <div class="modal">
        <h3>🔑 Proses Reset Password</h3>
        <p>Reset untuk: <code id="pUser"></code></p>
        <form method="POST">
            <input type="hidden" name="proses_reset" value="1">
            <input type="hidden" name="req_id" id="pId">
            <div class="fg">
                <label>Metode Password Baru</label>
                <div class="radio-row">
                    <label class="radio-opt"><input type="radio" name="mode" value="manual" onchange="toggleMode()"> ✏️ Input Manual</label>
                </div>
            </div>
            <div class="fg" id="manualBox" style="display:none;"><label>Password Baru</label><input type="text" name="password_baru" placeholder="Min 6 karakter, huruf+angka" minlength="6"></div>
            <label class="agree"><input type="checkbox" name="wajib_ganti" checked><span>Wajib ganti saat login pertama</span></label>
            <div class="modal-btns">
                <button type="button" class="btn-cancel" onclick="closeModal('modalProses')">Batal</button>
                <button type="submit" class="btn-confirm">🔑 Reset & Selesai</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL TOLAK -->
<div class="modal-bg" id="modalTolak">
    <div class="modal">
        <h3 style="color:#e74c3c;">❌ Tolak Permintaan</h3>
        <p>Beri alasan penolakan (akan terlihat oleh karyawan saat cek status).</p>
        <form method="POST">
            <input type="hidden" name="tolak" value="1">
            <input type="hidden" name="req_id" id="tId">
            <div class="fg"><label>Alasan</label><input type="text" name="keterangan" placeholder="Contoh: data tidak cocok" required></div>
            <div class="modal-btns">
                <button type="button" class="btn-cancel" onclick="closeModal('modalTolak')">Batal</button>
                <button type="submit" class="btn-confirm" style="background:#e74c3c;">Tolak</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL SUKSES -->
<?php if ($flash): ?>
<div class="modal-bg show" id="modalSukses">
    <div class="modal">
        <h3 style="color:#16a34a;">✅ Password Berhasil Direset</h3>
        <p>Karyawan <code><?= htmlspecialchars($flash['nama']) ?></code> kini bisa login. Sampaikan password ini via WhatsApp/telepon.</p>
        <div class="pass-box"><span id="passResult"><?= htmlspecialchars($flash['pass']) ?></span><button type="button" onclick="copyPass()">📋 Salin</button></div>
        <div class="modal-btns"><button type="button" class="btn-confirm" onclick="closeModal('modalSukses')">Selesai</button></div>
    </div>
</div>
<?php endif; ?>

<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('overlay').classList.toggle('show');}
function tick(){const n=new Date();document.getElementById('clock').textContent=[n.getHours(),n.getMinutes(),n.getSeconds()].map(x=>String(x).padStart(2,'0')).join(':');const h=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'],b=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];document.getElementById('date').textContent=h[n.getDay()]+', '+n.getDate()+' '+b[n.getMonth()]+' '+n.getFullYear();}
tick();setInterval(tick,1000);

function openProses(id,user){document.getElementById('pId').value=id;document.getElementById('pUser').textContent=user;document.getElementById('modalProses').classList.add('show');}
function openTolak(id){document.getElementById('tId').value=id;document.getElementById('modalTolak').classList.add('show');}
function closeModal(x){document.getElementById(x).classList.remove('show');}
function toggleMode(){document.getElementById('manualBox').style.display=document.querySelector('input[name=mode][value=manual]').checked?'block':'none';}
function copyPass(){const t=document.getElementById('passResult').textContent;navigator.clipboard.writeText(t).then(()=>{const b=document.querySelector('.pass-box button');b.textContent='✅ Tersalin';setTimeout(()=>b.textContent='📋 Salin',1500);});}
document.querySelectorAll('.modal-bg').forEach(m=>m.addEventListener('click',e=>{if(e.target===m) m.classList.remove('show');}));
</script>
</body>
</html>