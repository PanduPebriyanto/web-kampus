<?php
// Sidebar + tema global admin. Include di AWAL <body>.
// Set $active sebelum include: 'dashboard','pesanan','permintaan-reset','barang','karyawan',
// 'departemen','laba-rugi','biaya','kerugian','laporan','limit','log','log-stok','settings','password'
$active = $active ?? '';
$pending_count = $pending_count ?? null; // opsional, set di halaman yang mau badge
?>
<style>
/* ============ SIDEBAR NAVY PREMIUM ============ */
.sidebar {
    width:260px !important; background:linear-gradient(180deg,#0a1628 0%,#1e3a8a 100%) !important;
    color:#fff !important; position:fixed !important; height:100vh !important; padding:20px 16px !important;
    overflow-y:auto !important; z-index:200 !important; transition:transform .3s ease !important;
    box-sizing:border-box;
}
.sidebar::-webkit-scrollbar { width:5px; }
.sidebar::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.2); border-radius:3px; }
.sidebar .brand { display:flex; align-items:center; gap:12px; margin-bottom:22px; padding:0 6px; }
.sidebar .brand .b-logo { width:44px; height:44px; border-radius:12px; object-fit:contain; background:rgba(255,255,255,0.1); border:1.5px solid rgba(255,255,255,0.2); padding:6px; box-shadow:0 0 20px rgba(6,182,212,0.3); }
.sidebar .brand h2 { font-size:17px; line-height:1.2; margin:0; color:#fff; }
.sidebar .brand h2 span { color:#22d3ee; }
.sidebar .admin-card { background:rgba(255,255,255,0.07); border:1px solid rgba(255,255,255,0.1); border-radius:14px; padding:14px; text-align:center; margin-bottom:18px; }
.sidebar .admin-card .av { width:56px; height:56px; border-radius:50%; object-fit:cover; margin:0 auto 8px; border:2.5px solid #22d3ee; box-shadow:0 0 18px rgba(34,211,238,0.4); display:flex; align-items:center; justify-content:center; font-size:24px; background:rgba(255,255,255,0.1); }
.sidebar .admin-card .nm { font-weight:700; font-size:14px; color:#fff; }
.sidebar .admin-card .ip { font-size:10.5px; color:rgba(255,255,255,0.55); margin-top:2px; font-family:Consolas,monospace; }
.sidebar .section-title { font-size:10px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1.5px; margin:16px 8px 6px; }
.sidebar a { display:flex !important; align-items:center; gap:11px; color:rgba(255,255,255,0.7) !important; text-decoration:none !important; padding:11px 14px !important; margin-bottom:3px !important; border-radius:10px !important; font-size:13.5px !important; position:relative; transition:all .25s; }
.sidebar a .mi { width:20px; text-align:center; font-size:15px; }
.sidebar a:hover { background:rgba(255,255,255,0.08) !important; color:#fff !important; transform:translateX(4px); }
.sidebar a.active { background:linear-gradient(90deg,rgba(34,211,238,0.2),rgba(6,182,212,0.08)) !important; color:#22d3ee !important; font-weight:700; }
.sidebar a.active::before { content:''; position:absolute; left:0; top:20%; height:60%; width:3px; background:#22d3ee; border-radius:0 3px 3px 0; box-shadow:0 0 8px #22d3ee; }
.sidebar a .pill { margin-left:auto; background:#ef4444; color:#fff; font-size:10px; font-weight:700; padding:2px 8px; border-radius:20px; min-width:20px; text-align:center; }
.sidebar .logout-btn { display:block !important; text-align:center !important; margin-top:18px !important; padding:12px !important; border-radius:10px !important; background:linear-gradient(135deg,#ef4444,#dc2626) !important; color:#fff !important; text-decoration:none !important; font-weight:700 !important; font-size:13px !important; box-shadow:0 4px 14px rgba(239,68,68,0.35); transition:all .25s; justify-content:center; }
.sidebar .logout-btn:hover { transform:translateY(-2px); box-shadow:0 6px 18px rgba(239,68,68,0.5); }

/* ============ HAMBURGER + OVERLAY (mobile) ============ */
.hamburger { display:none; position:fixed; top:14px; left:14px; z-index:300; width:44px; height:44px; border:none; border-radius:12px; background:linear-gradient(135deg,#1e3a8a,#0ea5e9); color:#fff; font-size:20px; cursor:pointer; box-shadow:0 4px 14px rgba(14,165,233,0.4); align-items:center; justify-content:center; }
.overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:150; }
.overlay.show { display:block; }

/* ============ KONTEN: THEMING GLOBAL ============ */
body { background:#eef2f7 !important; color:#0f172a; }
.content { margin-left:260px !important; padding:24px !important; }
.content .header h1, .content h1 { color:#0f172a !important; }
.panel { background:#fff !important; border-radius:16px !important; padding:22px !important; box-shadow:0 2px 10px rgba(0,0,0,0.05) !important; margin-bottom:22px !important; border:none !important; }
.panel h3, .panel .panel-head h3 { font-size:16px !important; font-weight:700 !important; display:flex; align-items:center; gap:8px; border-bottom:none !important; padding-bottom:0 !important; margin-bottom:16px !important; }
table { width:100%; border-collapse:collapse; }
th, td { padding:12px 10px !important; text-align:left; border-bottom:1px solid #eef2f7 !important; font-size:13px !important; }
th { background:#f8fafc !important; color:#475569 !important; font-weight:700 !important; font-size:11.5px !important; text-transform:uppercase; letter-spacing:.5px; }
tbody tr { transition:background .2s; }
tbody tr:hover { background:#f0f7ff; }
.btn { padding:8px 16px !important; background:linear-gradient(135deg,#1a73e8,#0ea5e9) !important; color:#fff !important; text-decoration:none !important; border-radius:8px !important; font-size:12px !important; font-weight:700 !important; border:none !important; cursor:pointer !important; display:inline-block; margin-right:5px; box-shadow:0 3px 10px rgba(26,115,232,0.3); transition:all .25s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(26,115,232,0.45); }
.btn-danger { background:linear-gradient(135deg,#ef4444,#dc2626) !important; box-shadow:0 3px 10px rgba(239,68,68,0.3); }
.btn-warning { background:linear-gradient(135deg,#f59e0b,#d97706) !important; box-shadow:0 3px 10px rgba(245,158,11,0.3); }
.btn-back { background:#95a5a6 !important; box-shadow:none; }
.badge { padding:4px 11px !important; border-radius:20px !important; font-size:11px !important; font-weight:700 !important; display:inline-block; }
.badge-aktif, .badge.selesai, .badge-selesai { background:#d4edda !important; color:#155724 !important; }
.badge-nonaktif, .badge-batal, .badge.batal, .badge.dibatalkan { background:#f8d7da !important; color:#721c24 !important; }
.badge-baru, .badge.baru { background:#fff3cd !important; color:#856404 !important; }
.badge-diproses, .badge.diproses { background:#cce5ff !important; color:#004085 !important; }
.badge-siap, .badge.siap { background:#e2e3f5 !important; color:#383d85 !important; }
.stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:22px; }
.stat-card { background:#fff !important; border-radius:16px !important; padding:20px !important; box-shadow:0 2px 10px rgba(0,0,0,0.05) !important; border-left:4px solid #1a73e8 !important; transition:all .3s; }
.stat-card:hover { transform:translateY(-5px); box-shadow:0 12px 28px rgba(0,0,0,0.1) !important; }
.stat-card .label { font-size:12px; color:#64748b; font-weight:600; }
.stat-card .value { font-size:26px; font-weight:800; color:#0f172a; margin-top:6px; }
.form-group input, .form-group select, .form-filter input, .form-filter select {
    padding:10px 12px !important; border:1.5px solid #e5e7eb !important; border-radius:10px !important; font-size:13px !important; outline:none; background:#fff;
}
.form-group input:focus, .form-group select:focus { border-color:#1a73e8 !important; box-shadow:0 0 0 3px rgba(26,115,232,0.12); }
.grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:22px; }

/* ============ TABLET ============ */
@media (min-width:768px) and (max-width:1023px) {
    .sidebar { width:210px !important; padding:16px 12px !important; }
    .content { margin-left:210px !important; padding:18px !important; }
    .stats-grid { grid-template-columns:repeat(2,1fr); }
    .grid-2 { grid-template-columns:1fr; }
}

/* ============ MOBILE: DRAWER ============ */
@media (max-width:767px) {
    .hamburger { display:flex !important; }
    .sidebar { transform:translateX(-100%) !important; width:250px !important; box-shadow:10px 0 40px rgba(0,0,0,0.3); }
    .sidebar.open { transform:translateX(0) !important; }
    .content { margin-left:0 !important; padding:70px 14px 24px !important; }
    .stats-grid { grid-template-columns:repeat(2,1fr) !important; gap:12px; }
    .grid-2 { grid-template-columns:1fr; }
    .table-wrap, .panel { overflow-x:auto; }
    th, td { padding:10px 8px !important; font-size:12px !important; }
}
</style>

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
        <div class="ip">🖥️ <?= htmlspecialchars(SERVER_IP ?? $_SERVER['SERVER_ADDR'] ?? 'localhost') ?></div>
    </div>

    <div class="section-title">📊 Utama</div>
    <a href="dashboard.php" class="<?= $active=='dashboard'?'active':'' ?>"><span class="mi">📊</span>Dashboard</a>
    <a href="pesanan.php" class="<?= $active=='pesanan'?'active':'' ?>"><span class="mi">🛒</span>Kelola Pesanan<?php if($pending_count>0): ?><span class="pill"><?= $pending_count ?></span><?php endif; ?></a>
    <a href="permintaan-reset.php" class="<?= $active=='permintaan-reset'?'active':'' ?>"><span class="mi">🔑</span>Permintaan Reset</a>

    <div class="section-title">📦 Master</div>
    <a href="barang.php" class="<?= $active=='barang'?'active':'' ?>"><span class="mi">📦</span>Data Barang</a>
    <a href="karyawan.php" class="<?= $active=='karyawan'?'active':'' ?>"><span class="mi">👥</span>Data Karyawan</a>
    <a href="departemen.php" class="<?= $active=='departemen'?'active':'' ?>"><span class="mi">🏢</span>Departemen</a>

    <div class="section-title">💰 Keuangan</div>
    <a href="laba-rugi.php" class="<?= $active=='laba-rugi'?'active':'' ?>"><span class="mi">💰</span>Laba Rugi</a>
    <a href="biaya-pendapatan.php" class="<?= $active=='biaya'?'active':'' ?>"><span class="mi">💸</span>Biaya Operasional</a>
    <a href="kerugian.php" class="<?= $active=='kerugian'?'active':'' ?>"><span class="mi">⚠️</span>Kerugian Barang</a>
    <a href="laporan.php" class="<?= $active=='laporan'?'active':'' ?>"><span class="mi">📈</span>Laporan Penjualan</a>
    <a href="pengaturan-limit.php" class="<?= $active=='limit'?'active':'' ?>"><span class="mi">💳</span>Limit Belanja</a>

    <div class="section-title">⚙️ Sistem</div>
    <a href="log-aktivitas.php" class="<?= $active=='log'?'active':'' ?>"><span class="mi">📋</span>Log Aktivitas</a>
    <a href="log-stok.php" class="<?= $active=='log-stok'?'active':'' ?>"><span class="mi">📦</span>Log Stok</a>
    <a href="settings.php" class="<?= $active=='settings'?'active':'' ?>"><span class="mi">⚙️</span>Settings</a>
    <a href="ganti-password.php" class="<?= $active=='password'?'active':'' ?>"><span class="mi">🔑</span>Ganti Password</a>
    <a href="logout.php" class="logout-btn">🚪 Logout</a>
</div>

<script>
function toggleSidebar(){
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('show');
}
</script>