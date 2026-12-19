<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

$hari_ini = date('Y-m-d');
$omzet_hari = $conn->query("SELECT COALESCE(SUM(total),0) t FROM transaksi WHERE DATE(created_at)='$hari_ini' AND status NOT IN ('batal','dibatalkan')")->fetch_assoc()['t'] ?? 0;
$selesai = $conn->query("SELECT COUNT(*) c FROM transaksi WHERE status='selesai'")->fetch_assoc()['c'] ?? 0;
$pending = $conn->query("SELECT COUNT(*) c FROM transaksi WHERE status IN ('baru','diproses')")->fetch_assoc()['c'] ?? 0;
$stok_menipis = $conn->query("SELECT COUNT(*) c FROM barang WHERE stok <= 5")->fetch_assoc()['c'] ?? 0;
$total_karyawan = $conn->query("SELECT COUNT(*) c FROM karyawan")->fetch_assoc()['c'] ?? 0;
$total_barang = $conn->query("SELECT COUNT(*) c FROM barang")->fetch_assoc()['c'] ?? 0;

// ===== AUTO-DETECT KOLOM struk_printed =====
$ada_kolom_struk = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'struk_printed'")->num_rows > 0;
if (!$ada_kolom_struk) {
    @ $conn->query("ALTER TABLE transaksi ADD COLUMN struk_printed TINYINT(1) DEFAULT 0 AFTER status");
    $ada_kolom_struk = true;
}

$chart = [];
for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i days"));
    $nama_hari = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'][(int)date('w', strtotime($tgl))];
    $val = $conn->query("SELECT COALESCE(SUM(total),0) t FROM transaksi WHERE DATE(created_at)='$tgl' AND status NOT IN ('batal','dibatalkan')")->fetch_assoc()['t'] ?? 0;
    $chart[] = ['hari'=>$nama_hari, 'val'=>$val];
}
$max_chart = max(array_column($chart, 'val'));
if ($max_chart <= 0) $max_chart = 1;

// Pesanan aktif (baru, diproses, siap)
$pesanan = $conn->query("SELECT t.*, k.nama as karyawan_nama, d.nama as dept_nama FROM transaksi t JOIN karyawan k ON t.karyawan_id=k.id JOIN departemen d ON k.departemen_id=d.id WHERE t.status IN ('baru','diproses','siap') ORDER BY t.created_at DESC LIMIT 10");

// ===== RIWAYAT BELANJA (transaksi selesai, 10 terbaru) =====
$riwayat = $conn->query("SELECT t.*, k.nama as karyawan_nama, d.nama as dept_nama FROM transaksi t JOIN karyawan k ON t.karyawan_id=k.id JOIN departemen d ON k.departemen_id=d.id WHERE t.status='selesai' ORDER BY t.created_at DESC LIMIT 10");

// ===== RIWAYAT STRUK (transaksi selesai, 10 terbaru) =====
$riwayat_struk = $conn->query("SELECT t.*, k.nama as karyawan_nama, d.nama as dept_nama FROM transaksi t JOIN karyawan k ON t.karyawan_id=k.id JOIN departemen d ON k.departemen_id=d.id WHERE t.status='selesai' ORDER BY t.created_at DESC LIMIT 10");

// Hitung total struk yang sudah dicetak
$total_struk = $conn->query("SELECT COUNT(*) c FROM transaksi WHERE status='selesai' AND struk_printed=1")->fetch_assoc()['c'] ?? 0;

$server_ip = SERVER_IP ?? $_SERVER['SERVER_ADDR'] ?? 'localhost';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Admin</title>
<link rel="stylesheet" href="../assets/css/micro-animations.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#eef2f7; color:#0f172a; }
.sidebar { width:260px; background:linear-gradient(180deg,#0a1628 0%,#1e3a8a 100%); color:#fff; position:fixed; height:100vh; padding:20px 16px; overflow-y:auto; z-index:200; transition:transform .3s ease; }
.sidebar::-webkit-scrollbar { width:5px; } .sidebar::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.2); border-radius:3px; }
.sidebar .brand { display:flex; align-items:center; gap:12px; margin-bottom:22px; padding:0 6px; }
.sidebar .brand .b-logo { width:44px; height:44px; border-radius:12px; object-fit:contain; background:rgba(255,255,255,0.1); border:1.5px solid rgba(255,255,255,0.2); padding:6px; }
.sidebar .brand h2 { font-size:17px; line-height:1.2; margin:0; color:#fff; } .sidebar .brand h2 span { color:#22d3ee; }
.sidebar .admin-card { background:rgba(255,255,255,0.07); border:1px solid rgba(255,255,255,0.1); border-radius:14px; padding:14px; text-align:center; margin-bottom:18px; }
.sidebar .admin-card .av { width:56px; height:56px; border-radius:50%; margin:0 auto 8px; border:2.5px solid #22d3ee; background:rgba(255,255,255,0.1); display:flex; align-items:center; justify-content:center; font-size:24px; }
.sidebar .admin-card .nm { font-weight:700; font-size:14px; color:#fff; } .sidebar .admin-card .ip { font-size:10.5px; color:rgba(255,255,255,0.55); margin-top:2px; font-family:Consolas,monospace; }
.sidebar .section-title { font-size:10px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1.5px; margin:16px 8px 6px; }
.sidebar a { display:flex; align-items:center; gap:11px; color:rgba(255,255,255,0.7); text-decoration:none; padding:11px 14px; margin-bottom:3px; border-radius:10px; font-size:13.5px; position:relative; transition:all .25s; }
.sidebar a .mi { width:20px; text-align:center; font-size:15px; transition:transform .3s; }
.sidebar a:hover { background:rgba(255,255,255,0.08); color:#fff; transform:translateX(4px); }
.sidebar a:hover .mi { transform:rotate(360deg); }
.sidebar a.active { background:linear-gradient(90deg,rgba(34,211,238,0.2),rgba(6,182,212,0.08)); color:#22d3ee; font-weight:700; }
.sidebar a.active::before { content:''; position:absolute; left:0; top:20%; height:60%; width:3px; background:#22d3ee; border-radius:0 3px 3px 0; box-shadow:0 0 8px #22d3ee; }
.sidebar a .pill { margin-left:auto; background:#ef4444; color:#fff; font-size:10px; font-weight:700; padding:2px 8px; border-radius:20px; min-width:20px; text-align:center; animation:pulse-dot 2s infinite; }
@keyframes pulse-dot { 0%,100%{opacity:1;} 50%{opacity:0.6;} }
.sidebar .logout-btn { display:flex; align-items:center; justify-content:center; gap:8px; margin-top:18px; padding:12px; border-radius:10px; background:linear-gradient(135deg,#ef4444,#dc2626); color:#fff; text-decoration:none; font-weight:700; font-size:13px; box-shadow:0 4px 14px rgba(239,68,68,0.35); transition:all .25s; }
.sidebar .logout-btn:hover { transform:translateY(-2px); box-shadow:0 6px 18px rgba(239,68,68,0.5); }
.hamburger { display:none; position:fixed; top:14px; left:14px; z-index:300; width:44px; height:44px; border:none; border-radius:12px; background:linear-gradient(135deg,#1e3a8a,#0ea5e9); color:#fff; font-size:20px; cursor:pointer; }
.overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:150; } .overlay.show { display:block; }
.content { margin-left:260px; padding:24px; }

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

.stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:24px; }
.stat { background:#fff; border-radius:16px; padding:20px; box-shadow:0 2px 10px rgba(0,0,0,0.05); transition:all .3s; border-left:4px solid var(--ac); position:relative; overflow:hidden; }
.stat::after { content:''; position:absolute; top:0; left:0; width:100%; height:4px; background:var(--ac); transform:scaleX(0); transform-origin:left; transition:transform .35s; }
.stat:hover::after { transform:scaleX(1); }
.stat:hover { transform:translateY(-5px); box-shadow:0 12px 28px rgba(0,0,0,0.1); }
.stat .ic { width:48px; height:48px; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:22px; background:var(--acbg); color:var(--ac); margin-bottom:12px; transition:transform .3s; }
.stat:hover .ic { transform:scale(1.1) rotate(-5deg); }
.stat .lbl { font-size:12.5px; color:#64748b; font-weight:600; }
.stat .val { font-size:28px; font-weight:800; color:#0f172a; margin-top:4px; }
.stat .sub { font-size:11px; color:#94a3b8; margin-top:3px; }
.stat.c1{--ac:#1a73e8;--acbg:#e3f2fd;} .stat.c2{--ac:#16a34a;--acbg:#dcfce7;} .stat.c3{--ac:#f59e0b;--acbg:#fef3c7;} .stat.c4{--ac:#ef4444;--acbg:#fee2e2;}

.panel { background:#fff; border-radius:16px; padding:22px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:22px; }
.panel h3 { color:#0f172a; font-size:16px; font-weight:700; margin-bottom:16px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; }
.panel h3 .title { display:flex; align-items:center; gap:8px; }
.panel h3 .count { font-size:12px; color:#94a3b8; font-weight:500; }
.panel h3 .view-all { font-size:12px; color:#1a73e8; text-decoration:none; font-weight:600; transition:all .25s; }
.panel h3 .view-all:hover { color:#0ea5e9; transform:translateX(3px); }

.chart { display:flex; align-items:flex-end; gap:10px; height:170px; padding:10px 4px 0; }
.bar-wrap { flex:1; display:flex; flex-direction:column; align-items:center; gap:8px; height:100%; justify-content:flex-end; }
.bar { width:100%; max-width:46px; border-radius:8px 8px 0 0; background:linear-gradient(180deg,#22d3ee,#1a73e8); position:relative; transition:height .8s cubic-bezier(.2,.8,.2,1); min-height:4px; cursor:pointer; }
.bar:hover { filter:brightness(1.12); transform:scaleY(1.05); transform-origin:bottom; }
.bar .tip { position:absolute; bottom:calc(100% + 6px); left:50%; transform:translateX(-50%) scale(.8); background:#0f172a; color:#fff; font-size:10px; padding:4px 8px; border-radius:6px; white-space:nowrap; opacity:0; transition:all .2s; pointer-events:none; }
.bar:hover .tip { opacity:1; transform:translateX(-50%) scale(1); }
.bar-lbl { font-size:11px; color:#94a3b8; font-weight:600; }

.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th, td { padding:12px 10px; text-align:left; border-bottom:1px solid #eef2f7; font-size:13px; }
th { background:#f8fafc; color:#475569; font-weight:700; font-size:11.5px; text-transform:uppercase; letter-spacing:.5px; }
tbody tr { transition:background .2s; }
tbody tr:hover { background:#f0f7ff; }
.badge { padding:4px 11px; border-radius:20px; font-size:11px; font-weight:700; display:inline-block; transition:transform .3s; }
.badge:hover { transform:scale(1.1); }
.badge.baru { background:#fff3cd; color:#856404; }
.badge.diproses { background:#cce5ff; color:#004085; }
.badge.siap { background:#e2e3f5; color:#383d85; }
.badge.selesai { background:#d4edda; color:#155724; }
.badge.batal, .badge.dibatalkan { background:#f8d7da; color:#721c24; }

/* ===== TOMBOL DETAIL ===== */
.btn-detail { padding:7px 16px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:8px; font-size:12px; font-weight:700; box-shadow:0 3px 10px rgba(26,115,232,0.3); transition:all .25s; display:inline-block; }
.btn-detail:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(26,115,232,0.45); }

/* ===== TOMBOL STRUK (2 JENIS) ===== */
.btn-struk-group { display:flex; gap:6px; flex-wrap:wrap; }
.btn-browser { padding:6px 12px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:8px; font-size:11px; font-weight:700; box-shadow:0 3px 10px rgba(26,115,232,0.3); transition:all .25s; display:inline-flex; align-items:center; gap:5px; border:none; cursor:pointer; }
.btn-browser:hover { transform:translateY(-2px); box-shadow:0 6px 14px rgba(26,115,232,0.45); }
.btn-thermal { padding:6px 12px; background:linear-gradient(135deg,#8b5cf6,#7c3aed); color:#fff; text-decoration:none; border-radius:8px; font-size:11px; font-weight:700; box-shadow:0 3px 10px rgba(139,92,246,0.3); transition:all .25s; display:inline-flex; align-items:center; gap:5px; border:none; cursor:pointer; }
.btn-thermal:hover { transform:translateY(-2px); box-shadow:0 6px 14px rgba(139,92,246,0.45); }

.grid-2 { display:grid; grid-template-columns:1.4fr 1fr; gap:22px; margin-bottom:22px; }
.mini-stat { display:flex; flex-direction:column; gap:14px; }
.mini-row { display:flex; align-items:center; gap:14px; background:#f8fafc; border-radius:12px; padding:14px 16px; transition:all .3s; }
.mini-row:hover { transform:translateX(4px); background:#e3f2fd; }
.mini-row .mi { width:42px; height:42px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; transition:transform .3s; }
.mini-row:hover .mi { transform:scale(1.1) rotate(-5deg); }
.mini-row .mi.b1 { background:#e3f2fd; color:#1a73e8; }
.mini-row .mi.b2 { background:#dcfce7; color:#16a34a; }
.mini-row .mi.b3 { background:#fef3c7; color:#d97706; }
.mini-row .t { font-size:12px; color:#64748b; }
.mini-row .v { font-size:18px; font-weight:800; color:#0f172a; }

.empty { text-align:center; color:#94a3b8; padding:36px; font-size:13px; }
.empty .em { font-size:46px; display:block; margin-bottom:10px; animation:float 3s ease-in-out infinite; }
@keyframes float { 0%,100%{transform:translateY(0);} 50%{transform:translateY(-10px);} }

@media (min-width:768px) and (max-width:1023px) {
    .sidebar { width:210px; padding:16px 12px; }
    .content { margin-left:210px; padding:18px; }
    .stats-grid { grid-template-columns:repeat(2,1fr); }
    .grid-2 { grid-template-columns:1fr; }
}
@media (max-width:767px) {
    .hamburger { display:flex; align-items:center; justify-content:center; }
    .sidebar { transform:translateX(-100%); width:250px; box-shadow:10px 0 40px rgba(0,0,0,0.3); }
    .sidebar.open { transform:translateX(0); }
    .content { margin-left:0; padding:70px 14px 24px; }
    .hero { padding:22px 18px; border-radius:16px; }
    .hero-greet h1 { font-size:19px; }
    .hero-greet .av { width:52px; height:52px; font-size:24px; }
    .hero-clock { display:none; }
    .stats-grid { grid-template-columns:repeat(2,1fr); gap:12px; }
    .stat { padding:15px; }
    .stat .ic { width:40px; height:40px; font-size:19px; }
    .stat .val { font-size:22px; }
    .grid-2 { grid-template-columns:1fr; }
    .chart { height:140px; gap:6px; }
    .bar { max-width:34px; }
    th, td { padding:10px 8px; font-size:12px; }
    .btn-struk-group { flex-direction:column; }
    .btn-browser, .btn-thermal { width:100%; justify-content:center; }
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
    <a href="dashboard.php" class="active"><span class="mi">📊</span>Dashboard</a>
    <a href="pesanan.php"><span class="mi">🛒</span>Kelola Pesanan<?php if ($pending>0): ?><span class="pill"><?= $pending ?></span><?php endif; ?></a>
    <a href="permintaan-reset.php"><span class="mi">🔑</span>Permintaan Reset</a>
    <a href="riwayat-cetak.php"><span class="mi">🧾</span>Riwayat Cetak Struk</a>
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
    <div class="hero">
        <div class="hblob hblob-1"></div><div class="hblob hblob-2"></div>
        <div class="hero-inner">
            <div class="hero-greet">
                <?php if (!empty($admin['foto_profil'])): ?>
                    <img src="../uploads/profil/<?= $admin['foto_profil'] ?>" class="av" alt="foto">
                <?php else: ?>
                    <div class="av">👤</div>
                <?php endif; ?>
                <div>
                    <h1>Selamat Datang, <?= htmlspecialchars($admin['nama']) ?>! 👋</h1>
                    <p>Anda sedang bertugas melayani karyawan.</p>
                </div>
            </div>
            <div class="hero-clock">
                <div class="time" id="clock">--:--:--</div>
                <div class="date" id="date">--</div>
            </div>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat c1 animate-on-scroll">
            <div class="ic">💵</div>
            <div class="lbl">Omzet Hari Ini</div>
            <div class="val counter" data-target="<?= (int)$omzet_hari ?>">0</div>
            <div class="sub">Transaksi hari ini</div>
        </div>
        <div class="stat c2 animate-on-scroll">
            <div class="ic">✅</div>
            <div class="lbl">Transaksi Selesai</div>
            <div class="val counter" data-target="<?= (int)$selesai ?>">0</div>
            <div class="sub">Pesanan tuntas</div>
        </div>
        <div class="stat c3 animate-on-scroll">
            <div class="ic">⏳</div>
            <div class="lbl">Pesanan Pending</div>
            <div class="val counter" data-target="<?= (int)$pending ?>">0</div>
            <div class="sub">Menunggu proses</div>
        </div>
        <div class="stat c4 animate-on-scroll">
            <div class="ic">⚠️</div>
            <div class="lbl">Stok Menipis</div>
            <div class="val counter" data-target="<?= (int)$stok_menipis ?>">0</div>
            <div class="sub">Perlu restok</div>
        </div>
    </div>

    <div class="grid-2">
        <div class="panel animate-on-scroll">
            <h3><span class="title">📈 Omzet 7 Hari Terakhir</span></h3>
            <div class="chart">
                <?php foreach ($chart as $c): 
                    $h = round(($c['val'] / $max_chart) * 100);
                    if ($h < 2 && $c['val'] > 0) $h = 2;
                ?>
                <div class="bar-wrap">
                    <div class="bar" style="height:<?= $h ?>%">
                        <span class="tip">Rp <?= number_format($c['val'],0,',','.') ?></span>
                    </div>
                    <div class="bar-lbl"><?= $c['hari'] ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="panel animate-on-scroll">
            <h3><span class="title">🗂️ Ringkasan Data</span></h3>
            <div class="mini-stat">
                <div class="mini-row"><div class="mi b1">👥</div><div><div class="t">Total Karyawan</div><div class="v"><?= $total_karyawan ?> orang</div></div></div>
                <div class="mini-row"><div class="mi b2">📦</div><div><div class="t">Total Barang</div><div class="v"><?= $total_barang ?> item</div></div></div>
                <div class="mini-row"><div class="mi b3">🛒</div><div><div class="t">Pesanan Aktif</div><div class="v"><?= $pending ?> pesanan</div></div></div>
                <div class="mini-row"><div class="mi" style="background:#ede9fe;color:#8b5cf6;">🧾</div><div><div class="t">Struk Tercetak</div><div class="v"><?= $total_struk ?> struk</div></div></div>
            </div>
        </div>
    </div>

    <!-- PESANAN AKTIF -->
    <div class="panel animate-on-scroll">
        <h3>
            <span class="title">🛒 Pesanan Aktif <span class="count">(<?= $pesanan->num_rows ?>)</span></span>
            <a href="pesanan.php" class="view-all">Lihat Semua →</a>
        </h3>
        <?php if ($pesanan && $pesanan->num_rows > 0): ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>No. Pesanan</th><th>Nama</th><th>Dept</th><th>Total</th><th>Waktu</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php while($p = $pesanan->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= $p['no_pesanan'] ?></strong></td>
                    <td><?= htmlspecialchars($p['karyawan_nama']) ?></td>
                    <td><?= htmlspecialchars($p['dept_nama']) ?></td>
                    <td>Rp <?= number_format($p['total'],0,',','.') ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
                    <td><span class="badge <?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
                    <td><a href="pesanan-detail.php?id=<?= $p['id'] ?>" class="btn-detail">Detail</a></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
        <div class="empty"><span class="em">📭</span>Tidak ada pesanan aktif.</div>
        <?php endif; ?>
    </div>

    <!-- RIWAYAT BELANJA -->
    <div class="panel animate-on-scroll">
        <h3>
            <span class="title">📚 Riwayat Belanja <span class="count">(10 terbaru)</span></span>
            <a href="laporan.php" class="view-all">Lihat Laporan →</a>
        </h3>
        <?php if ($riwayat && $riwayat->num_rows > 0): ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>No. Pesanan</th><th>Nama</th><th>Dept</th><th>Total</th><th>Waktu Selesai</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php while($r = $riwayat->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= $r['no_pesanan'] ?></strong></td>
                    <td><?= htmlspecialchars($r['karyawan_nama']) ?></td>
                    <td><?= htmlspecialchars($r['dept_nama']) ?></td>
                    <td>Rp <?= number_format($r['total'],0,',','.') ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
                    <td><span class="badge selesai">Selesai</span></td>
                    <td><a href="pesanan-detail.php?id=<?= $r['id'] ?>" class="btn-detail">Detail</a></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
        <div class="empty"><span class="em">📭</span>Belum ada transaksi selesai.</div>
        <?php endif; ?>
    </div>

    <!-- RIWAYAT STRUK -->
    <div class="panel animate-on-scroll">
        <h3>
            <span class="title">🧾 Riwayat Struk Belanja <span class="count">(10 terbaru)</span></span>
            <a href="riwayat-cetak.php" class="view-all">Lihat Semua →</a>
        </h3>
        <?php if ($riwayat_struk && $riwayat_struk->num_rows > 0): ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>No. Pesanan</th><th>Nama</th><th>Total</th><th>Tanggal</th><th>Status Struk</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php while($s = $riwayat_struk->fetch_assoc()): 
                $sudah_cetak = !empty($s['struk_printed']);
            ?>
                <tr>
                    <td><strong><?= $s['no_pesanan'] ?></strong></td>
                    <td><?= htmlspecialchars($s['karyawan_nama']) ?></td>
                    <td>Rp <?= number_format($s['total'],0,',','.') ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($s['created_at'])) ?></td>
                    <td>
                        <?php if ($sudah_cetak): ?>
                            <span class="badge selesai">✅ Sudah Dicetak</span>
                        <?php else: ?>
                            <span class="badge baru">⏳ Belum Dicetak</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="btn-struk-group">
                            <a href="struk.php?id=<?= $s['id'] ?>&auto=1" target="_blank" class="btn-browser">🖨️ Browser</a>
                            <a href="struk-bluetooth.php?id=<?= $s['id'] ?>" target="_blank" class="btn-thermal">📡 Thermal</a>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
        <div class="empty"><span class="em">📭</span>Belum ada struk yang dicetak.</div>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('overlay').classList.toggle('show');}
function tick(){const n=new Date();document.getElementById('clock').textContent=[n.getHours(),n.getMinutes(),n.getSeconds()].map(x=>String(x).padStart(2,'0')).join(':');const h=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'],b=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];document.getElementById('date').textContent=h[n.getDay()]+', '+n.getDate()+' '+b[n.getMonth()]+' '+n.getFullYear();}
tick();setInterval(tick,1000);
</script>
<script src="../assets/js/micro-animations.js"></script>

<?php include '../partials/chatbot.php'; ?>

</body>
</html>