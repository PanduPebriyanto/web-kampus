<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    $tanggal_mulai = $_GET['mulai'] ?? date('Y-m-01');
    $tanggal_selesai = $_GET['selesai'] ?? date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_mulai)) $tanggal_mulai = date('Y-m-01');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_selesai)) $tanggal_selesai = date('Y-m-d');
    if (strtotime($tanggal_mulai) > strtotime($tanggal_selesai)) { $tmp=$tanggal_mulai; $tanggal_mulai=$tanggal_selesai; $tanggal_selesai=$tmp; }
    $mulai_safe = $conn->real_escape_string($tanggal_mulai);
    $selesai_safe = $conn->real_escape_string($tanggal_selesai);

    $stat = $conn->query("SELECT COUNT(*) as jml_transaksi, COALESCE(SUM(total),0) as omzet, COALESCE(AVG(total),0) as rata_rata, COALESCE(SUM(CASE WHEN status='selesai' THEN 1 ELSE 0 END),0) as selesai, COALESCE(SUM(CASE WHEN status IN ('batal','dibatalkan') THEN 1 ELSE 0 END),0) as batal FROM transaksi WHERE DATE(created_at) BETWEEN '$mulai_safe' AND '$selesai_safe'")->fetch_assoc();
    $item = $conn->query("SELECT COALESCE(SUM(dt.jumlah),0) as jml_item FROM detail_transaksi dt JOIN transaksi t ON dt.transaksi_id=t.id WHERE DATE(t.created_at) BETWEEN '$mulai_safe' AND '$selesai_safe' AND t.status NOT IN ('batal','dibatalkan')")->fetch_assoc()['jml_item'];
    $terlaris = $conn->query("SELECT b.nama, b.kode_barang, SUM(dt.jumlah) as total_terjual, SUM(dt.subtotal) as total_pendapatan FROM detail_transaksi dt JOIN transaksi t ON dt.transaksi_id=t.id JOIN barang b ON dt.barang_id=b.id WHERE DATE(t.created_at) BETWEEN '$mulai_safe' AND '$selesai_safe' AND t.status NOT IN ('batal','dibatalkan') GROUP BY b.id ORDER BY total_terjual DESC LIMIT 10");
    $per_dept = $conn->query("SELECT d.nama as dept, COUNT(t.id) as jml_transaksi, COALESCE(SUM(t.total),0) as total_belanja FROM transaksi t JOIN karyawan k ON t.karyawan_id=k.id JOIN departemen d ON k.departemen_id=d.id WHERE DATE(t.created_at) BETWEEN '$mulai_safe' AND '$selesai_safe' AND t.status NOT IN ('batal','dibatalkan') GROUP BY d.id ORDER BY total_belanja DESC");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Laporan_Penjualan_' . $tanggal_mulai . '_' . $tanggal_selesai . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['LAPORAN PENJUALAN WARUNG KOPERASI']);
    fputcsv($out, ['PT. Induro Internasional']);
    fputcsv($out, ['Periode: ' . date('d/m/Y', strtotime($tanggal_mulai)) . ' s/d ' . date('d/m/Y', strtotime($tanggal_selesai))]);
    fputcsv($out, []);
    fputcsv($out, ['=== STATISTIK ===']);
    fputcsv($out, ['Metric','Value']);
    fputcsv($out, ['Total Transaksi', $stat['jml_transaksi']]);
    fputcsv($out, ['Total Omzet', 'Rp ' . number_format($stat['omzet'],0,',','.')]);
    fputcsv($out, ['Item Terjual', $item]);
    fputcsv($out, ['Rata-rata/Transaksi', 'Rp ' . number_format($stat['rata_rata'],0,',','.')]);
    fputcsv($out, ['Selesai', $stat['selesai']]);
    fputcsv($out, ['Batal', $stat['batal']]);
    fputcsv($out, []);
    fputcsv($out, ['=== BARANG TERLARIS ===']);
    fputcsv($out, ['No','Nama','Kode','Terjual','Pendapatan']);
    $no=1; while($b=$terlaris->fetch_assoc()) fputcsv($out, [$no++, $b['nama'], $b['kode_barang'], $b['total_terjual'].' pcs', 'Rp '.number_format($b['total_pendapatan'],0,',','.')]);
    fputcsv($out, []);
    fputcsv($out, ['=== PER DEPARTEMEN ===']);
    fputcsv($out, ['Departemen','Transaksi','Total Belanja']);
    while($d=$per_dept->fetch_assoc()) fputcsv($out, [$d['dept'], $d['jml_transaksi'].'x', 'Rp '.number_format($d['total_belanja'],0,',','.')]);
    fclose($out); exit();
}

$tanggal_mulai = $_GET['mulai'] ?? date('Y-m-01');
$tanggal_selesai = $_GET['selesai'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_mulai)) $tanggal_mulai = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_selesai)) $tanggal_selesai = date('Y-m-d');
if (strtotime($tanggal_mulai) > strtotime($tanggal_selesai)) { $tmp=$tanggal_mulai; $tanggal_mulai=$tanggal_selesai; $tanggal_selesai=$tmp; }
$mulai_safe = $conn->real_escape_string($tanggal_mulai);
$selesai_safe = $conn->real_escape_string($tanggal_selesai);

$stat = $conn->query("SELECT COUNT(*) as jml_transaksi, COALESCE(SUM(total),0) as omzet, COALESCE(AVG(total),0) as rata_rata, COALESCE(SUM(CASE WHEN status='selesai' THEN 1 ELSE 0 END),0) as selesai, COALESCE(SUM(CASE WHEN status IN ('batal','dibatalkan') THEN 1 ELSE 0 END),0) as batal FROM transaksi WHERE DATE(created_at) BETWEEN '$mulai_safe' AND '$selesai_safe'")->fetch_assoc();
$item = $conn->query("SELECT COALESCE(SUM(dt.jumlah),0) as jml_item FROM detail_transaksi dt JOIN transaksi t ON dt.transaksi_id=t.id WHERE DATE(t.created_at) BETWEEN '$mulai_safe' AND '$selesai_safe' AND t.status NOT IN ('batal','dibatalkan')")->fetch_assoc()['jml_item'];
$terlaris = $conn->query("SELECT b.nama, b.kode_barang, SUM(dt.jumlah) as total_terjual, SUM(dt.subtotal) as total_pendapatan FROM detail_transaksi dt JOIN transaksi t ON dt.transaksi_id=t.id JOIN barang b ON dt.barang_id=b.id WHERE DATE(t.created_at) BETWEEN '$mulai_safe' AND '$selesai_safe' AND t.status NOT IN ('batal','dibatalkan') GROUP BY b.id ORDER BY total_terjual DESC LIMIT 10");
$per_dept = $conn->query("SELECT d.nama as dept, COUNT(t.id) as jml_transaksi, COALESCE(SUM(t.total),0) as total_belanja FROM transaksi t JOIN karyawan k ON t.karyawan_id=k.id JOIN departemen d ON k.departemen_id=d.id WHERE DATE(t.created_at) BETWEEN '$mulai_safe' AND '$selesai_safe' AND t.status NOT IN ('batal','dibatalkan') GROUP BY d.id ORDER BY total_belanja DESC");
$transaksi_list = $conn->query("SELECT t.*, k.nama as karyawan_nama, d.nama as dept_nama FROM transaksi t JOIN karyawan k ON t.karyawan_id=k.id JOIN departemen d ON k.departemen_id=d.id WHERE DATE(t.created_at) BETWEEN '$mulai_safe' AND '$selesai_safe' ORDER BY t.created_at DESC");

$server_ip = SERVER_IP ?? $_SERVER['SERVER_ADDR'] ?? 'localhost';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Laporan Penjualan</title>
<link rel="stylesheet" href="../assets/css/micro-animations.css">
<link rel="stylesheet" href="../assets/css/visual-feedback.css">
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

.stats-grid { display:grid; grid-template-columns:repeat(6,1fr); gap:14px; margin-bottom:22px; }
.stat { background:#fff; border-radius:14px; padding:18px; box-shadow:0 2px 10px rgba(0,0,0,0.05); transition:all .3s cubic-bezier(0.4, 0, 0.2, 1); border-left:4px solid var(--ac); cursor:default; }
.stat:hover { transform:translateY(-5px) scale(1.02); box-shadow:0 12px 28px rgba(0,0,0,0.12); }
.stat .lbl { font-size:11px; color:#64748b; font-weight:600; }
.stat .val { font-size:22px; font-weight:800; color:#0f172a; margin-top:4px; transition:color .3s; }
.stat:hover .val { color:var(--ac); }
.stat.c1{--ac:#1a73e8;} .stat.c2{--ac:#16a34a;} .stat.c3{--ac:#8b5cf6;} .stat.c4{--ac:#f59e0b;} .stat.c5{--ac:#16a34a;} .stat.c6{--ac:#ef4444;}

.panel { background:#fff; border-radius:16px; padding:22px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:22px; transition:all .3s; }
.panel:hover { box-shadow:0 8px 24px rgba(0,0,0,0.08); }
.panel h3 { color:#0f172a; font-size:16px; font-weight:700; margin-bottom:16px; display:flex; align-items:center; gap:8px; }

.form-filter { display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; }
.form-group { margin-bottom:0; } .form-group label { display:block; margin-bottom:6px; font-weight:600; color:#555; font-size:12px; }
.form-group input { padding:10px 12px; border:1.5px solid #e5e7eb; border-radius:10px; font-size:13px; outline:none; transition:all .3s; }
.form-group input:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.12); transform:translateY(-1px); }

.btn { padding:9px 16px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:8px; font-size:12px; font-weight:700; border:none; cursor:pointer; display:inline-block; box-shadow:0 3px 10px rgba(26,115,232,0.3); transition:all .25s; position:relative; overflow:hidden; }
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(26,115,232,0.45); }
.btn:active { transform:translateY(0) scale(0.98); }
.btn-success { background:linear-gradient(135deg,#16a34a,#15803d); }
.btn-warning { background:linear-gradient(135deg,#f59e0b,#d97706); }
.btn-back { background:#95a5a6; box-shadow:none; }
.btn-sm { padding:5px 10px; font-size:11px; }

.grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:22px; }

.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th, td { padding:12px 10px; text-align:left; border-bottom:1px solid #eef2f7; font-size:13px; }
th { background:#f8fafc; color:#475569; font-weight:700; font-size:11.5px; text-transform:uppercase; letter-spacing:.5px; }
tbody tr { transition:all .2s; } tbody tr:hover { background:#f0f7ff; transform:translateX(3px); }
.badge { padding:4px 11px; border-radius:20px; font-size:11px; font-weight:700; display:inline-block; transition:transform .3s; }
.badge:hover { transform:scale(1.1); }
.badge.baru { background:#fff3cd; color:#856404; }
.badge.diproses { background:#cce5ff; color:#004085; }
.badge.siap { background:#e2e3f5; color:#383d85; }
.badge.selesai { background:#d4edda; color:#155724; }
.badge.batal, .badge.dibatalkan { background:#f8d7da; color:#721c24; }
.rangking { display:inline-block; width:22px; height:22px; line-height:22px; text-align:center; border-radius:50%; background:#e3f2fd; color:#0c5460; font-size:11px; font-weight:bold; transition:transform .3s; }
.rangking:hover { transform:scale(1.2); }
.rangking.gold { background:#ffd700; color:#7a5c00; box-shadow:0 0 12px rgba(255,215,0,0.5); }
.rangking.silver { background:#c0c0c0; color:#555; box-shadow:0 0 12px rgba(192,192,192,0.5); }
.rangking.bronze { background:#cd7f32; color:#fff; box-shadow:0 0 12px rgba(205,127,50,0.5); }
.empty { text-align:center; color:#94a3b8; padding:36px; font-size:13px; } .empty .em { font-size:46px; display:block; margin-bottom:10px; animation:float 3s ease-in-out infinite; }
@keyframes float { 0%,100%{transform:translateY(0);} 50%{transform:translateY(-10px);} }

.header-actions { display:flex; gap:10px; flex-wrap:wrap; }

.animate-on-scroll { opacity:0; transform:translateY(30px); transition:all 0.6s cubic-bezier(0.4, 0, 0.2, 1); }
.animate-on-scroll.visible { opacity:1; transform:translateY(0); }
.counter { display:inline-block; }

@media (min-width:768px) and (max-width:1023px) {
    .sidebar { width:210px; padding:16px 12px; } .content { margin-left:210px; padding:18px; }
    .stats-grid { grid-template-columns:repeat(3,1fr); } .grid-2 { grid-template-columns:1fr; }
}
@media (max-width:767px) {
    .hamburger { display:flex; align-items:center; justify-content:center; } .sidebar { transform:translateX(-100%); width:250px; } .sidebar.open { transform:translateX(0); }
    .content { margin-left:0; padding:70px 14px 24px; }
    .stats-grid { grid-template-columns:repeat(2,1fr); gap:10px; }
    .stat { padding:14px; } .stat .val { font-size:18px; }
    .hero { padding:22px 18px; } .hero-greet h1 { font-size:19px; } .hero-greet .av { width:52px; height:52px; font-size:24px; } .hero-clock { display:none; }
    .grid-2 { grid-template-columns:1fr; }
    .form-filter { flex-direction:column; align-items:stretch; }
    th, td { padding:10px 8px; font-size:12px; }
}

/* ============================================
   PRINT MODE — SEMBUNYIKAN ELEMEN BERAT
   Ini yang bikin print CEPAT & tidak kosong
   ============================================ */
@media print {
    @page {
        size: A4 landscape;
        margin: 10mm;
    }

    /* Sembunyikan semua elemen UI yang tidak perlu dicetak */
    .sidebar, .hamburger, .overlay, .toast-wrap,
    #loadingOverlay, .hero, .stats-grid,
    .form-filter, .header-actions, .btn,
    .no-print, .empty .em, .modal-bg {
        display: none !important;
    }

    /* Reset layout konten — hapus margin sidebar */
    .content {
        margin-left: 0 !important;
        padding: 0 !important;
        max-width: 100% !important;
    }

    /* Matikan semua animasi & shadow (berat render) */
    * {
        animation: none !important;
        box-shadow: none !important;
        transition: none !important;
        text-shadow: none !important;
    }

    /* Panel jadi polos dengan border tipis */
    .panel {
        box-shadow: none !important;
        border: 1px solid #ddd;
        page-break-inside: avoid;
        margin-bottom: 12px !important;
        padding: 12px !important;
    }

    /* Tabel jangan terpotong antar halaman */
    table { page-break-inside: auto; width: 100%; }
    tr { page-break-inside: avoid; }
    thead { display: table-header-group; }
    tbody tr:hover { background: transparent !important; transform: none !important; }
    th, td { padding: 6px 8px !important; font-size: 11px !important; }

    /* Grid jadi 1 kolom saat print */
    .grid-2 {
        grid-template-columns: 1fr !important;
        gap: 12px !important;
    }

    /* Badge tetap terlihat (border tipis) */
    .badge { border: 1px solid #ccc; }
    .rangking { box-shadow: none !important; }

    /* Body putih polos */
    body {
        background: #fff !important;
        color: #000 !important;
    }

    /* Elemen animate-on-scroll WAJIB terlihat saat print */
    .animate-on-scroll {
        opacity: 1 !important;
        transform: none !important;
    }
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
    <a href="permintaan-reset.php"><span class="mi">🔑</span>Permintaan Reset</a>
    <div class="section-title">📦 Master</div>
    <a href="barang.php"><span class="mi">📦</span>Data Barang</a>
    <a href="karyawan.php"><span class="mi">👥</span>Data Karyawan</a>
    <a href="departemen.php"><span class="mi">🏢</span>Departemen</a>
    <div class="section-title">💰 Keuangan</div>
    <a href="laba-rugi.php"><span class="mi">💰</span>Laba Rugi</a>
    <a href="biaya-pendapatan.php"><span class="mi">💸</span>Biaya Operasional</a>
    <a href="kerugian.php"><span class="mi">⚠️</span>Kerugian Barang</a>
    <a href="laporan.php" class="active"><span class="mi">📈</span>Laporan Penjualan</a>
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
                <div class="av">📈</div>
                <div><h1>Laporan Penjualan</h1><p>Periode <?= date('d/m/Y', strtotime($tanggal_mulai)) ?> - <?= date('d/m/Y', strtotime($tanggal_selesai)) ?></p></div>
            </div>
            <div class="hero-clock"><div class="time" id="clock">--:--:--</div><div class="date" id="date">--</div></div>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat c1 animate-on-scroll"><div class="lbl">🧾 Total Transaksi</div><div class="val counter" data-target="<?= (int)$stat['jml_transaksi'] ?>">0</div></div>
        <div class="stat c2 animate-on-scroll"><div class="lbl">💵 Total Omzet</div><div class="val">Rp <?= number_format($stat['omzet'],0,',','.') ?></div></div>
        <div class="stat c3 animate-on-scroll"><div class="lbl">📦 Item Terjual</div><div class="val counter" data-target="<?= (int)$item ?>">0</div></div>
        <div class="stat c4 animate-on-scroll"><div class="lbl">📊 Rata-rata/Trx</div><div class="val">Rp <?= number_format($stat['rata_rata'],0,',','.') ?></div></div>
        <div class="stat c5 animate-on-scroll"><div class="lbl">✅ Selesai</div><div class="val counter" data-target="<?= (int)$stat['selesai'] ?>">0</div></div>
        <div class="stat c6 animate-on-scroll"><div class="lbl">❌ Batal</div><div class="val counter" data-target="<?= (int)$stat['batal'] ?>">0</div></div>
    </div>

    <div class="panel animate-on-scroll">
        <h3>🔍 Filter Periode Laporan</h3>
        <form method="GET" class="form-filter">
            <div class="form-group"><label>Dari Tanggal</label><input type="date" name="mulai" value="<?= $tanggal_mulai ?>"></div>
            <div class="form-group"><label>Sampai Tanggal</label><input type="date" name="selesai" value="<?= $tanggal_selesai ?>"></div>
            <div class="form-group"><button type="submit" class="btn btn-success ripple">🔍 Tampilkan</button></div>
            <div class="form-group"><a href="?mulai=<?= date('Y-m-01') ?>&selesai=<?= date('Y-m-d') ?>" class="btn ripple">Bulan Ini</a></div>
            <div class="form-group"><a href="?mulai=<?= date('Y-m-01', strtotime('first day of last month')) ?>&selesai=<?= date('Y-m-t', strtotime('last day of last month')) ?>" class="btn ripple">Bulan Lalu</a></div>
            <div class="form-group" style="margin-left:auto;">
                <div class="header-actions">
                    <button type="button" onclick="handlePrint()" class="btn ripple">🖨️ Cetak</button>
                    <a href="?export=csv&mulai=<?= $tanggal_mulai ?>&selesai=<?= $tanggal_selesai ?>" class="btn btn-success ripple" onclick="return handleExport()">📊 Export Excel</a>
                    <a href="dashboard.php" class="btn btn-back ripple">← Kembali</a>
                </div>
            </div>
        </form>
    </div>

    <div class="panel animate-on-scroll" style="font-size:12px;color:#666;">📅 Periode laporan: <strong><?= date('d/m/Y', strtotime($tanggal_mulai)) ?></strong> s/d <strong><?= date('d/m/Y', strtotime($tanggal_selesai)) ?></strong></div>

    <div class="grid-2">
        <div class="panel animate-on-scroll">
            <h3>🏆 Barang Terlaris (Top 10)</h3>
            <?php if ($terlaris->num_rows > 0): ?>
            <div class="table-wrap"><table>
                <thead><tr><th>#</th><th>Barang</th><th>Terjual</th><th>Pendapatan</th></tr></thead>
                <tbody>
                    <?php $no=1; while($b=$terlaris->fetch_assoc()): ?>
                    <tr>
                        <td><span class="rangking <?= $no==1?'gold':($no==2?'silver':($no==3?'bronze':'')) ?>"><?= $no++ ?></span></td>
                        <td><strong><?= htmlspecialchars($b['nama']) ?></strong><br><small style="color:#999;"><?= htmlspecialchars($b['kode_barang']) ?></small></td>
                        <td><?= $b['total_terjual'] ?> pcs</td>
                        <td>Rp <?= number_format($b['total_pendapatan'],0,',','.') ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table></div>
            <?php else: ?><div class="empty"><span class="em">📭</span>Belum ada transaksi pada periode ini.</div><?php endif; ?>
        </div>

        <div class="panel animate-on-scroll">
            <h3>🏢 Belanja per Departemen</h3>
            <?php if ($per_dept->num_rows > 0): ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Departemen</th><th>Transaksi</th><th>Total Belanja</th></tr></thead>
                <tbody>
                    <?php while($d=$per_dept->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($d['dept']) ?></strong></td>
                        <td><?= $d['jml_transaksi'] ?>x</td>
                        <td>Rp <?= number_format($d['total_belanja'],0,',','.') ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table></div>
            <?php else: ?><div class="empty"><span class="em">📭</span>Belum ada data per departemen.</div><?php endif; ?>
        </div>
    </div>

    <div class="panel animate-on-scroll">
        <h3>📋 Detail Transaksi (<?= $transaksi_list->num_rows ?> data)</h3>
        <?php if ($transaksi_list->num_rows > 0): ?>
        <div class="table-wrap"><table>
            <thead><tr><th>No. Pesanan</th><th>Tanggal</th><th>Karyawan</th><th>Dept</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php while($t=$transaksi_list->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= $t['no_pesanan'] ?></strong></td>
                    <td><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></td>
                    <td><?= htmlspecialchars($t['karyawan_nama']) ?></td>
                    <td><?= htmlspecialchars($t['dept_nama']) ?></td>
                    <td>Rp <?= number_format($t['total'],0,',','.') ?></td>
                    <td><span class="badge <?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span></td>
                    <td><a href="pesanan-detail.php?id=<?= $t['id'] ?>" class="btn btn-sm ripple">Detail</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table></div>
        <?php else: ?><div class="empty"><span class="em">📭</span>Tidak ada transaksi pada periode ini.</div><?php endif; ?>
    </div>
</div>

<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('overlay').classList.toggle('show');}
function tick(){const n=new Date();document.getElementById('clock').textContent=[n.getHours(),n.getMinutes(),n.getSeconds()].map(x=>String(x).padStart(2,'0')).join(':');const h=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'],b=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];document.getElementById('date').textContent=h[n.getDay()]+', '+n.getDate()+' '+b[n.getMonth()]+' '+n.getFullYear();}
tick();setInterval(tick,1000);

// ===== SCROLL REVEAL =====
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, idx) => {
        if (entry.isIntersecting) {
            setTimeout(() => entry.target.classList.add('visible'), idx * 80);
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.1, rootMargin: '0px 0px -30px 0px' });
document.querySelectorAll('.animate-on-scroll').forEach(el => observer.observe(el));

// ===== COUNTER ANIMATION =====
function animateCounter(el, target, duration = 1200) {
    const start = performance.now();
    function update(now) {
        const elapsed = now - start;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        el.textContent = Math.floor(eased * target).toLocaleString('id-ID');
        if (progress < 1) requestAnimationFrame(update);
    }
    requestAnimationFrame(update);
}

const counterObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            const target = parseInt(entry.target.dataset.target) || 0;
            animateCounter(entry.target, target);
            counterObserver.unobserve(entry.target);
        }
    });
});
document.querySelectorAll('.counter').forEach(el => counterObserver.observe(el));

// ===== RIPPLE EFFECT =====
document.querySelectorAll('.ripple').forEach(btn => {
    btn.addEventListener('click', function(e) {
        const ripple = document.createElement('span');
        const rect = this.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        ripple.style.cssText = `position:absolute;border-radius:50%;background:rgba(255,255,255,0.5);width:${size}px;height:${size}px;left:${e.clientX-rect.left-size/2}px;top:${e.clientY-rect.top-size/2}px;transform:scale(0);animation:rippleAnim .6s linear;pointer-events:none;`;
        this.style.position = 'relative';
        this.appendChild(ripple);
        setTimeout(() => ripple.remove(), 600);
    });
});
const rippleStyle = document.createElement('style');
rippleStyle.textContent = '@keyframes rippleAnim{to{transform:scale(4);opacity:0;}}';
document.head.appendChild(rippleStyle);

// ===== TOAST NOTIFICATION =====
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    const colors = { success: '#16a34a', error: '#ef4444', warning: '#f59e0b', info: '#06b6d4' };
    const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };
    toast.style.cssText = `position:fixed;top:20px;right:20px;background:#fff;color:#0f172a;padding:14px 20px;border-radius:12px;box-shadow:0 10px 40px rgba(0,0,0,0.2);display:flex;align-items:center;gap:12px;z-index:9999;animation:toastIn .4s ease;border-left:4px solid ${colors[type]};font-size:14px;font-weight:600;max-width:400px;`;
    toast.innerHTML = `<span style="font-size:20px;">${icons[type]}</span><span>${message}</span>`;
    document.body.appendChild(toast);
    setTimeout(() => {
        toast.style.animation = 'toastOut .3s ease forwards';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

const toastStyle = document.createElement('style');
toastStyle.textContent = '@keyframes toastIn{from{opacity:0;transform:translateX(100%);}to{opacity:1;transform:translateX(0);}}@keyframes toastOut{to{opacity:0;transform:translateX(100%);}}';
document.head.appendChild(toastStyle);

// ============================================
// PRINT — LANGSUNG, TANPA OVERLAY/SETTIMEOUT
// Ini yang bikin print CEPAT & tidak kosong
// ============================================
function handlePrint() {
    // window.print() itu SINKRON — browser pause render sendiri.
    // Tidak perlu setTimeout, tidak perlu loading overlay.
    // Overlay justru bikin halaman kosong saat print.
    window.print();
}

// ===== EXPORT — tanpa loading overlay (download instan) =====
function handleExport() {
    showToast('File Excel sedang diunduh', 'info');
    return true;
}

// ===== WELCOME TOAST =====
window.addEventListener('load', () => {
    setTimeout(() => {
        showToast('📊 Laporan Periode <?= date('d/m/Y', strtotime($tanggal_mulai)) ?> - <?= date('d/m/Y', strtotime($tanggal_selesai)) ?>', 'info');
    }, 600);
});

// ===== HOVER EFFECT STAT CARDS =====
document.querySelectorAll('.stat').forEach(stat => {
    stat.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-5px) scale(1.02)';
    });
    stat.addEventListener('mouseleave', function() {
        this.style.transform = '';
    });
});

// ===== KEYBOARD SHORTCUT (ESC) =====
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        document.querySelectorAll('[style*="z-index:9997"], [style*="z-index:9998"]').forEach(el => {
            el.style.animation = 'fadeIn .3s ease reverse';
            setTimeout(() => el.remove(), 300);
        });
    }
});

console.log('✅ Laporan page loaded (print optimized)');
</script>
<script src="../assets/js/micro-animations.js"></script>
</body>
</html>