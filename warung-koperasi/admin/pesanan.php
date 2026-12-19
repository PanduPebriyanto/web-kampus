<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

$cari = trim($_GET['cari'] ?? '');
$filter_status = $_GET['status'] ?? 'semua';
$where = [];
if ($cari !== '') { $c = $conn->real_escape_string($cari); $where[] = "(t.no_pesanan LIKE '%$c%' OR k.nama LIKE '%$c%')"; }

switch ($filter_status) {
    case 'belum':     $where[] = "t.status = 'baru'"; break;
    case 'diproses':  $where[] = "t.status IN ('diproses','siap')"; break;
    case 'selesai':   $where[] = "t.status = 'selesai'"; break;
    case 'batal':     $where[] = "t.status IN ('batal','dibatalkan')"; break;
    default: break;
}
$where_sql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

$pesanan_list = $conn->query("SELECT t.*, k.nama as karyawan_nama, d.nama as dept_nama FROM transaksi t JOIN karyawan k ON t.karyawan_id=k.id JOIN departemen d ON k.departemen_id=d.id $where_sql ORDER BY t.created_at DESC");

$stat_total    = $conn->query("SELECT COUNT(*) c FROM transaksi")->fetch_assoc()['c'] ?? 0;
$stat_belum    = $conn->query("SELECT COUNT(*) c FROM transaksi WHERE status='baru'")->fetch_assoc()['c'] ?? 0;
$stat_diproses = $conn->query("SELECT COUNT(*) c FROM transaksi WHERE status IN ('diproses','siap')")->fetch_assoc()['c'] ?? 0;
$stat_selesai  = $conn->query("SELECT COUNT(*) c FROM transaksi WHERE status='selesai'")->fetch_assoc()['c'] ?? 0;
$stat_batal    = $conn->query("SELECT COUNT(*) c FROM transaksi WHERE status IN ('batal','dibatalkan')")->fetch_assoc()['c'] ?? 0;
$stat_omzet    = $conn->query("SELECT COALESCE(SUM(total),0) t FROM transaksi WHERE status NOT IN ('batal','dibatalkan')")->fetch_assoc()['t'] ?? 0;
$stat_pending  = $stat_belum + $stat_diproses;

$server_ip = SERVER_IP ?? $_SERVER['SERVER_ADDR'] ?? 'localhost';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Kelola Pesanan</title>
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
.sidebar .logout-btn { display:flex; align-items:center; justify-content:center; gap:8px; margin-top:18px; padding:12px; border-radius:10px; background:linear-gradient(135deg,#ef4444,#dc2626); color:#fff; text-decoration:none; font-weight:700; font-size:13px; }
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
.hero-clock .time { font-size:26px; font-weight:800; font-family:Consolas,monospace; }
.hero-clock .date { font-size:12px; opacity:.8; margin-top:2px; }

.stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:24px; }
.stat { background:#fff; border-radius:16px; padding:20px; box-shadow:0 2px 10px rgba(0,0,0,0.05); transition:all .3s; border-left:4px solid var(--ac); }
.stat:hover { transform:translateY(-5px); box-shadow:0 12px 28px rgba(0,0,0,0.1); }
.stat .ic { width:48px; height:48px; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:22px; background:var(--acbg); color:var(--ac); margin-bottom:12px; transition:transform .3s; }
.stat:hover .ic { transform:scale(1.1) rotate(-5deg); }
.stat .lbl { font-size:12.5px; color:#64748b; font-weight:600; }
.stat .val { font-size:28px; font-weight:800; color:#0f172a; margin-top:4px; }
.stat .sub { font-size:11px; color:#94a3b8; margin-top:3px; }
.stat.c1{--ac:#1a73e8;--acbg:#e3f2fd;} .stat.c2{--ac:#16a34a;--acbg:#dcfce7;} .stat.c3{--ac:#f59e0b;--acbg:#fef3c7;} .stat.c4{--ac:#8b5cf6;--acbg:#ede9fe;}

.panel { background:#fff; border-radius:16px; padding:22px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:22px; }
.panel h3 { color:#0f172a; font-size:16px; font-weight:700; margin-bottom:16px; display:flex; align-items:center; gap:8px; }
.panel-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:12px; }

.quick-tabs { display:flex; gap:8px; flex-wrap:wrap; }
.qtab { display:inline-flex; align-items:center; gap:6px; padding:7px 14px; border-radius:20px; background:#f1f5f9; color:#475569; font-size:12px; font-weight:600; text-decoration:none; border:1.5px solid transparent; transition:all .3s cubic-bezier(.4,0,.2,1); cursor:pointer; }
.qtab:hover { transform:translateY(-2px); box-shadow:0 4px 12px rgba(0,0,0,0.08); }
.qtab:active { transform:scale(0.95); }
.qtab .cnt { background:rgba(0,0,0,0.08); padding:1px 8px; border-radius:10px; font-size:11px; font-weight:800; }
.qtab.active { transform:translateY(-1px); box-shadow:0 4px 12px rgba(0,0,0,0.1); }
.qtab.active .cnt { background:rgba(255,255,255,0.3); color:#fff; }
.qtab.all.active { background:#475569; color:#fff; border-color:#475569; }
.qtab.belum.active { background:#1a73e8; color:#fff; border-color:#1a73e8; }
.qtab.diproses.active { background:#f59e0b; color:#fff; border-color:#f59e0b; }
.qtab.selesai.active { background:#16a34a; color:#fff; border-color:#16a34a; }
.qtab.batal.active { background:#ef4444; color:#fff; border-color:#ef4444; }

.search-filter { display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap; align-items:flex-end; }
.search-box { flex:1; min-width:220px; position:relative; }
.search-box input { width:100%; padding:11px 14px 11px 42px; border:1.5px solid #e5e7eb; border-radius:12px; font-size:14px; outline:none; transition:all .3s; }
.search-box input:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.12); transform:translateY(-1px); }
.search-box .si { position:absolute; left:14px; top:50%; transform:translateY(-50%); font-size:16px; opacity:.5; }

.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th, td { padding:12px 10px; text-align:left; border-bottom:1px solid #eef2f7; font-size:13px; }
th { background:#f8fafc; color:#475569; font-weight:700; font-size:11.5px; text-transform:uppercase; letter-spacing:.5px; }
tbody tr { transition:all .2s; }
tbody tr:hover { background:#f0f7ff; transform:translateX(3px); }

/* ===== BADGE PROGRESS ITEM ===== */
.progress-badge { 
    display:inline-flex; 
    align-items:center; 
    gap:6px; 
    padding:4px 10px; 
    border-radius:20px; 
    font-size:11px; 
    font-weight:700; 
    background:#f1f5f9; 
    color:#475569; 
    transition:all .3s; 
}
.progress-badge:hover { transform:scale(1.05); }
.progress-badge .bar-mini { 
    width:40px; 
    height:6px; 
    background:#e5e7eb; 
    border-radius:3px; 
    overflow:hidden; 
    display:inline-block; 
}
.progress-badge .bar-fill { 
    height:100%; 
    border-radius:3px; 
    transition:width .5s ease; 
}
.progress-badge.done { background:#dcfce7; color:#15803d; }
.progress-badge.done .bar-fill { background:#16a34a; }
.progress-badge.partial { background:#fef3c7; color:#92400e; }
.progress-badge.partial .bar-fill { background:#f59e0b; }
.progress-badge.empty { background:#fee2e2; color:#b91c1c; }
.progress-badge.empty .bar-fill { background:#ef4444; }

.badge { padding:4px 11px; border-radius:20px; font-size:11px; font-weight:700; display:inline-block; transition:transform .3s; }
.badge:hover { transform:scale(1.1); }
.badge.baru { background:#fff3cd; color:#856404; }
.badge.diproses { background:#cce5ff; color:#004085; }
.badge.siap { background:#e2e3f5; color:#383d85; }
.badge.selesai { background:#d4edda; color:#155724; }
.badge.batal, .badge.dibatalkan { background:#f8d7da; color:#721c24; }

.btn { padding:8px 16px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:8px; font-size:12px; font-weight:700; border:none; cursor:pointer; display:inline-block; box-shadow:0 3px 10px rgba(26,115,232,0.3); transition:all .25s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(26,115,232,0.45); }
.btn-back { background:#95a5a6; box-shadow:none; }
.btn-sm { padding:6px 10px; font-size:11px; }

.empty { text-align:center; color:#94a3b8; padding:36px; font-size:13px; } .empty .em { font-size:46px; display:block; margin-bottom:10px; animation:float 3s ease-in-out infinite; }
@keyframes float { 0%,100%{transform:translateY(0);} 50%{transform:translateY(-10px);} }

@media (min-width:768px) and (max-width:1023px) {
    .sidebar { width:210px; padding:16px 12px; } .content { margin-left:210px; padding:18px; }
    .stats-grid { grid-template-columns:repeat(2,1fr); }
}
@media (max-width:767px) {
    .hamburger { display:flex; align-items:center; justify-content:center; } .sidebar { transform:translateX(-100%); width:250px; } .sidebar.open { transform:translateX(0); }
    .content { margin-left:0; padding:70px 14px 24px; }
    .stats-grid { grid-template-columns:repeat(2,1fr); gap:12px; }
    .stat { padding:15px; } .stat .val { font-size:22px; } .stat .ic { width:40px; height:40px; font-size:19px; }
    .hero { padding:22px 18px; } .hero-greet h1 { font-size:19px; } .hero-greet .av { width:52px; height:52px; font-size:24px; } .hero-clock { display:none; }
    .search-filter { flex-direction:column; align-items:stretch; }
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
    <a href="pesanan.php" class="active"><span class="mi">🛒</span>Kelola Pesanan<?php if ($stat_pending>0): ?><span class="pill"><?= $stat_pending ?></span><?php endif; ?></a>
    <a href="permintaan-reset.php"><span class="mi">🔑</span>Permintaan Reset</a>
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
                <div class="av">🛒</div>
                <div><h1>Kelola Pesanan</h1><p>Kelola semua pesanan dari karyawan · <?= $stat_total ?> total transaksi</p></div>
            </div>
            <div class="hero-clock"><div class="time" id="clock">--:--:--</div><div class="date" id="date">--</div></div>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat c1 animate-on-scroll"><div class="ic">🧾</div><div class="lbl">Total Pesanan</div><div class="val counter" data-target="<?= $stat_total ?>">0</div><div class="sub">Semua transaksi</div></div>
        <div class="stat c2 animate-on-scroll"><div class="ic">✅</div><div class="lbl">Selesai</div><div class="val counter" data-target="<?= $stat_selesai ?>">0</div><div class="sub">Tuntas diproses</div></div>
        <div class="stat c3 animate-on-scroll"><div class="ic">⏳</div><div class="lbl">Pending</div><div class="val counter" data-target="<?= $stat_pending ?>">0</div><div class="sub">Perlu diproses</div></div>
        <div class="stat c4 animate-on-scroll"><div class="ic">💰</div><div class="lbl">Total Omzet</div><div class="val" style="font-size:18px;">Rp <?= number_format($stat_omzet,0,',','.') ?></div><div class="sub">Semua waktu</div></div>
    </div>

    <div class="panel animate-on-scroll">
        <div class="panel-head">
            <h3>📋 Daftar Pesanan (<?= $pesanan_list->num_rows ?>)</h3>
            <div class="quick-tabs">
                <a href="pesanan.php" class="qtab all <?= $filter_status=='semua'?'active':'' ?>">📋 Semua <span class="cnt"><?= $stat_total ?></span></a>
                <a href="pesanan.php?status=belum" class="qtab belum <?= $filter_status=='belum'?'active':'' ?>">🔵 Belum Proses <span class="cnt"><?= $stat_belum ?></span></a>
                <a href="pesanan.php?status=diproses" class="qtab diproses <?= $filter_status=='diproses'?'active':'' ?>">🟡 Diproses <span class="cnt"><?= $stat_diproses ?></span></a>
                <a href="pesanan.php?status=selesai" class="qtab selesai <?= $filter_status=='selesai'?'active':'' ?>">🟢 Selesai <span class="cnt"><?= $stat_selesai ?></span></a>
                <a href="pesanan.php?status=batal" class="qtab batal <?= $filter_status=='batal'?'active':'' ?>">🔴 Dibatalkan <span class="cnt"><?= $stat_batal ?></span></a>
            </div>
        </div>

        <form method="GET" class="search-filter">
            <input type="hidden" name="status" value="<?= htmlspecialchars($filter_status) ?>">
            <div class="search-box">
                <span class="si">🔍</span>
                <input type="text" name="cari" value="<?= htmlspecialchars($cari) ?>" placeholder="Cari no. pesanan atau nama karyawan...">
            </div>
            <button type="submit" class="btn">🔍 Cari</button>
            <?php if ($cari || $filter_status!='semua'): ?><a href="pesanan.php" class="btn btn-back">✕ Reset</a><?php endif; ?>
        </form>

        <?php if ($pesanan_list->num_rows > 0): ?>
        <div class="table-wrap"><table>
            <thead>
                <tr>
                    <th>No. Pesanan</th>
                    <th>Karyawan</th>
                    <th>Dept</th>
                    <th>Total</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Progress Item</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php while($p = $pesanan_list->fetch_assoc()): 
                // Hitung progress item untuk pesanan ini
                $item_stats = $conn->query("SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status_item='selesai' THEN 1 ELSE 0 END) as selesai,
                    SUM(CASE WHEN status_item='siap' THEN 1 ELSE 0 END) as siap,
                    SUM(CASE WHEN status_item='diproses' THEN 1 ELSE 0 END) as diproses,
                    SUM(CASE WHEN status_item='belum' THEN 1 ELSE 0 END) as belum,
                    SUM(CASE WHEN status_item='batal' THEN 1 ELSE 0 END) as batal
                    FROM detail_transaksi WHERE transaksi_id={$p['id']}")->fetch_assoc();
                
                $total_item = (int)($item_stats['total'] ?? 0);
                $selesai_item = (int)($item_stats['selesai'] ?? 0);
                $siap_item = (int)($item_stats['siap'] ?? 0);
                $done_item = $selesai_item + $siap_item;
                $pct_item = $total_item > 0 ? round(($done_item / $total_item) * 100) : 0;
                
                // Tentukan class badge
                if ($total_item == 0) {
                    $pclass = 'empty';
                    $plabel = '0 item';
                } elseif ($pct_item == 100) {
                    $pclass = 'done';
                    $plabel = "$done_item/$total_item ✓";
                } elseif ($pct_item > 0) {
                    $pclass = 'partial';
                    $plabel = "$done_item/$total_item";
                } else {
                    $pclass = 'empty';
                    $plabel = "0/$total_item";
                }
            ?>
                <tr class="animate-on-scroll">
                    <td><strong><?= $p['no_pesanan'] ?></strong></td>
                    <td><?= htmlspecialchars($p['karyawan_nama']) ?></td>
                    <td><?= htmlspecialchars($p['dept_nama']) ?></td>
                    <td>Rp <?= number_format($p['total'],0,',','.') ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
                    <td><span class="badge <?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
                    <td>
                        <?php if ($total_item > 0): ?>
                        <div class="progress-badge <?= $pclass ?>" title="<?= $done_item ?> dari <?= $total_item ?> item selesai">
                            <span class="bar-mini"><span class="bar-fill" style="width:<?= $pct_item ?>%"></span></span>
                            <span><?= $plabel ?></span>
                        </div>
                        <?php else: ?>
                        <span style="font-size:11px; color:#94a3b8;">—</span>
                        <?php endif; ?>
                    </td>
                    <td><a href="pesanan-detail.php?id=<?= $p['id'] ?>" class="btn btn-sm">Detail</a></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table></div>
        <?php else: ?>
        <div class="empty"><span class="em">📭</span>Tidak ada pesanan<?= ($cari||$filter_status!='semua')?' yang cocok dengan filter':'' ?>.</div>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('overlay').classList.toggle('show');}
function tick(){const n=new Date();document.getElementById('clock').textContent=[n.getHours(),n.getMinutes(),n.getSeconds()].map(x=>String(x).padStart(2,'0')).join(':');const h=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'],b=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];document.getElementById('date').textContent=h[n.getDay()]+', '+n.getDate()+' '+b[n.getMonth()]+' '+n.getFullYear();}
tick();setInterval(tick,1000);
</script>
<script src="../assets/js/micro-animations.js"></script>
</body>
</html>