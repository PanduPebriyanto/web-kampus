<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

$tanggal_mulai = $_GET['mulai'] ?? date('Y-m-01');
$tanggal_selesai = $_GET['selesai'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_mulai)) $tanggal_mulai = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_selesai)) $tanggal_selesai = date('Y-m-d');
if (strtotime($tanggal_mulai) > strtotime($tanggal_selesai)) { $tmp=$tanggal_mulai; $tanggal_mulai=$tanggal_selesai; $tanggal_selesai=$tmp; }
$mulai_safe = $conn->real_escape_string($tanggal_mulai);
$selesai_safe = $conn->real_escape_string($tanggal_selesai);

$ada_tabel_biaya = $conn->query("SHOW TABLES LIKE 'biaya'");
$ada_tabel_biaya = ($ada_tabel_biaya && $ada_tabel_biaya->num_rows > 0);
$ada_tabel_kerugian = $conn->query("SHOW TABLES LIKE 'kerugian'");
$ada_tabel_kerugian = ($ada_tabel_kerugian && $ada_tabel_kerugian->num_rows > 0);
$ada_harga_beli = $conn->query("SHOW COLUMNS FROM barang LIKE 'harga_beli'");
$ada_harga_beli = ($ada_harga_beli && $ada_harga_beli->num_rows > 0);

$pendapatan = $conn->query("SELECT COALESCE(SUM(total),0) t FROM transaksi WHERE DATE(created_at) BETWEEN '$mulai_safe' AND '$selesai_safe' AND status NOT IN ('batal','dibatalkan')")->fetch_assoc()['t'] ?? 0;
$hpp = 0;
if ($ada_harga_beli) $hpp = $conn->query("SELECT COALESCE(SUM(dt.jumlah * b.harga_beli),0) t FROM detail_transaksi dt JOIN barang b ON dt.barang_id=b.id JOIN transaksi t ON dt.transaksi_id=t.id WHERE DATE(t.created_at) BETWEEN '$mulai_safe' AND '$selesai_safe' AND t.status NOT IN ('batal','dibatalkan')")->fetch_assoc()['t'] ?? 0;
$biaya = 0;
if ($ada_tabel_biaya) $biaya = $conn->query("SELECT COALESCE(SUM(jumlah),0) t FROM biaya WHERE DATE(tanggal) BETWEEN '$mulai_safe' AND '$selesai_safe'")->fetch_assoc()['t'] ?? 0;
$kerugian = 0;
if ($ada_tabel_kerugian) $kerugian = $conn->query("SELECT COALESCE(SUM(total_kerugian),0) t FROM kerugian WHERE DATE(tanggal) BETWEEN '$mulai_safe' AND '$selesai_safe'")->fetch_assoc()['t'] ?? 0;

$laba_kotor = $pendapatan - $hpp;
$laba_bersih = $laba_kotor - $biaya - $kerugian;
$margin = $pendapatan > 0 ? round(($laba_bersih / $pendapatan) * 100, 2) : 0;

$server_ip = SERVER_IP ?? $_SERVER['SERVER_ADDR'] ?? 'localhost';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Laporan Laba Rugi</title>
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

.stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:22px; }
.stat { background:#fff; border-radius:14px; padding:18px; box-shadow:0 2px 10px rgba(0,0,0,0.05); transition:all .3s; border-left:4px solid var(--ac); }
.stat:hover { transform:translateY(-5px); box-shadow:0 12px 28px rgba(0,0,0,0.1); }
.stat .lbl { font-size:11.5px; color:#64748b; font-weight:600; }
.stat .val { font-size:24px; font-weight:800; color:#0f172a; margin-top:4px; }
.stat .sub { font-size:10px; color:#94a3b8; margin-top:2px; }
.stat.c1{--ac:#1a73e8;} .stat.c2{--ac:#f59e0b;} .stat.c3{--ac:#16a34a;} .stat.c4{--ac:#8b5cf6;}
.stat.neg { --ac:#ef4444; }

.panel { background:#fff; border-radius:16px; padding:22px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:22px; }
.panel h3 { color:#0f172a; font-size:16px; font-weight:700; margin-bottom:16px; display:flex; align-items:center; gap:8px; }

.form-filter { display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; }
.form-group { margin-bottom:0; } .form-group label { display:block; margin-bottom:6px; font-weight:600; color:#555; font-size:12px; }
.form-group input { padding:11px 13px; border:1.5px solid #e5e7eb; border-radius:10px; font-size:14px; outline:none; transition:all .3s; }
.form-group input:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.12); transform:translateY(-1px); }

.btn { padding:11px 18px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:10px; font-size:13px; font-weight:700; border:none; cursor:pointer; display:inline-block; box-shadow:0 3px 10px rgba(26,115,232,0.3); transition:all .25s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(26,115,232,0.45); }
.btn-success { background:linear-gradient(135deg,#16a34a,#15803d); }
.btn-warning { background:linear-gradient(135deg,#f59e0b,#d97706); }
.btn-back { background:#95a5a6; box-shadow:none; }

.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th, td { padding:12px 10px; text-align:left; border-bottom:1px solid #eef2f7; font-size:13px; }
th { background:#f8fafc; color:#475569; font-weight:700; font-size:11.5px; text-transform:uppercase; letter-spacing:.5px; }
tbody tr:hover { background:#f0f7ff; }
.row-highlight { background:#f0f7ff !important; font-weight:700; }
.row-total { background:linear-gradient(135deg,#16a34a,#15803d); color:#fff; font-weight:800; font-size:14px; }
.row-total td { color:#fff; border-bottom:none; }
.row-loss { background:linear-gradient(135deg,#ef4444,#dc2626); color:#fff; font-weight:800; font-size:14px; }
.row-loss td { color:#fff; border-bottom:none; }
.text-right { text-align:right; }
.text-green { color:#16a34a; }
.text-red { color:#ef4444; }

.info-box { background:#e3f2fd; border:1px solid #bbdefb; color:#0d47a1; padding:12px 14px; border-radius:12px; font-size:13px; margin-bottom:16px; }

@media (min-width:768px) and (max-width:1023px) {
    .sidebar { width:210px; padding:16px 12px; } .content { margin-left:210px; padding:18px; }
    .stats-grid { grid-template-columns:repeat(2,1fr); }
}
@media (max-width:767px) {
    .hamburger { display:flex; align-items:center; justify-content:center; } .sidebar { transform:translateX(-100%); width:250px; } .sidebar.open { transform:translateX(0); }
    .content { margin-left:0; padding:70px 14px 24px; }
    .stats-grid { grid-template-columns:repeat(2,1fr); gap:10px; }
    .stat { padding:14px; } .stat .val { font-size:20px; }
    .hero { padding:22px 18px; } .hero-greet h1 { font-size:19px; } .hero-greet .av { width:52px; height:52px; font-size:24px; } .hero-clock { display:none; }
    .form-filter { flex-direction:column; align-items:stretch; }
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
    <a href="permintaan-reset.php"><span class="mi">🔑</span>Permintaan Reset</a>
    <div class="section-title">📦 Master</div>
    <a href="barang.php"><span class="mi">📦</span>Data Barang</a>
    <a href="karyawan.php"><span class="mi">👥</span>Data Karyawan</a>
    <a href="departemen.php"><span class="mi">🏢</span>Departemen</a>
    <div class="section-title">💰 Keuangan</div>
    <a href="laba-rugi.php" class="active"><span class="mi">💰</span>Laba Rugi</a>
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
                <div class="av">💰</div>
                <div><h1>Laporan Laba Rugi</h1><p>Periode <?= date('d/m/Y', strtotime($tanggal_mulai)) ?> - <?= date('d/m/Y', strtotime($tanggal_selesai)) ?></p></div>
            </div>
            <div class="hero-clock"><div class="time" id="clock">--:--:--</div><div class="date" id="date">--</div></div>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat c1 animate-on-scroll"><div class="lbl">💵 Total Pendapatan</div><div class="val">Rp <?= number_format($pendapatan,0,',','.') ?></div><div class="sub">Penjualan bersih</div></div>
        <div class="stat c2 animate-on-scroll"><div class="lbl">📦 HPP</div><div class="val">Rp <?= number_format($hpp,0,',','.') ?></div><div class="sub">Harga Pokok Penjualan</div></div>
        <div class="stat <?= $laba_kotor>=0?'c3':'c4 neg' ?> animate-on-scroll"><div class="lbl">📊 Laba Kotor</div><div class="val">Rp <?= number_format($laba_kotor,0,',','.') ?></div><div class="sub">Pendapatan - HPP</div></div>
        <div class="stat <?= $laba_bersih>=0?'c3':'c4 neg' ?> animate-on-scroll"><div class="lbl">💰 Laba Bersih</div><div class="val">Rp <?= number_format($laba_bersih,0,',','.') ?></div><div class="sub">Margin: <?= $margin ?>%</div></div>
    </div>

    <div class="panel animate-on-scroll">
        <h3>📅 Pilih Periode</h3>
        <form method="GET" class="form-filter">
            <div class="form-group"><label>Bulan & Tahun</label><input type="month" name="mulai" value="<?= substr($tanggal_mulai,0,7) ?>"></div>
            <div class="form-group"><button type="submit" class="btn btn-success">🔍 Tampilkan</button></div>
            <div class="form-group"><a href="?mulai=<?= date('Y-m-01') ?>&selesai=<?= date('Y-m-d') ?>" class="btn">Bulan Ini</a></div>
        </form>
    </div>

    <div class="panel animate-on-scroll">
        <h3>📊 Laporan Laba Rugi - <?= date('F Y', strtotime($tanggal_mulai)) ?></h3>
        <div class="table-wrap"><table>
            <tr><td colspan="2" style="font-weight:800; background:#f8fafc;">A. PENDAPATAN</td><td class="text-right text-green" style="font-weight:800;">Rp <?= number_format($pendapatan,0,',','.') ?></td></tr>
            <tr><td></td><td>Penjualan Barang</td><td class="text-right">Rp <?= number_format($pendapatan,0,',','.') ?></td></tr>
            <tr><td colspan="2" style="font-weight:800; background:#f8fafc;">B. HARGA POKOK PENJUALAN (HPP)</td><td class="text-right text-red" style="font-weight:800;">(Rp <?= number_format($hpp,0,',','.') ?>)</td></tr>
            <tr class="row-highlight"><td colspan="2" style="font-weight:800;">C. LABA KOTOR (A - B)</td><td class="text-right" style="font-weight:800; color:<?= $laba_kotor>=0?'#16a34a':'#ef4444' ?>;">Rp <?= number_format($laba_kotor,0,',','.') ?></td></tr>
            <tr><td colspan="2" style="font-weight:800; background:#f8fafc;">D. BIAYA OPERASIONAL</td><td class="text-right text-red" style="font-weight:800;">(Rp <?= number_format($biaya,0,',','.') ?>)</td></tr>
            <tr><td colspan="2" style="font-weight:800; background:#f8fafc;">E. KERUGIAN BARANG</td><td class="text-right text-red" style="font-weight:800;">(Rp <?= number_format($kerugian,0,',','.') ?>)</td></tr>
            <tr class="<?= $laba_bersih>=0?'row-total':'row-loss' ?>">
                <td colspan="2">F. LABA BERSIH (C - D - E)</td>
                <td class="text-right">Rp <?= number_format($laba_bersih,0,',','.') ?></td>
            </tr>
            <tr><td></td><td style="font-style:italic;">Margin Laba Bersih</td><td class="text-right" style="font-weight:700;"><?= $margin ?>%</td></tr>
        </table></div>
        <div style="margin-top:20px; display:flex; gap:10px; flex-wrap:wrap;">
            <a href="biaya-pendapatan.php" class="btn btn-warning">💸 Tambah Biaya</a>
            <a href="kerugian.php" class="btn btn-warning">⚠️ Tambah Kerugian</a>
        </div>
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