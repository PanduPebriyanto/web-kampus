<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

// ===== AUTO-CREATE TABEL cetak_log (bypass phpMyAdmin) =====
$log_status = 'ok';
try {
    $conn->query("CREATE TABLE IF NOT EXISTS cetak_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaksi_id INT NOT NULL,
        no_pesanan VARCHAR(50) NOT NULL,
        total DECIMAL(15,2) DEFAULT 0,
        admin_id INT,
        admin_nama VARCHAR(100),
        metode VARCHAR(20) DEFAULT 'browser',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_trx (transaksi_id),
        INDEX idx_waktu (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {
    $log_status = 'error';
}

$awal = $_GET['mulai'] ?? date('Y-m-01');
$akhir = $_GET['selesai'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $awal)) $awal = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $akhir)) $akhir = date('Y-m-d');
$a = $conn->real_escape_string($awal);
$b = $conn->real_escape_string($akhir);

$logs = null; $total_cetak = 0; $total_omzet = 0;
if ($log_status === 'ok') {
    try {
        $logs = $conn->query("SELECT * FROM cetak_log WHERE DATE(created_at) BETWEEN '$a' AND '$b' ORDER BY created_at DESC");
        $total_cetak = $conn->query("SELECT COUNT(*) c FROM cetak_log WHERE DATE(created_at) BETWEEN '$a' AND '$b'")->fetch_assoc()['c'] ?? 0;
        $total_omzet = $conn->query("SELECT COALESCE(SUM(total),0) t FROM cetak_log WHERE DATE(created_at) BETWEEN '$a' AND '$b'")->fetch_assoc()['t'] ?? 0;
    } catch (Exception $e) {
        $log_status = 'error';
    }
}

$server_ip = SERVER_IP ?? $_SERVER['SERVER_ADDR'] ?? 'localhost';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Riwayat Cetak Struk</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#eef2f7; color:#0f172a; }
.sidebar { width:260px; background:linear-gradient(180deg,#0a1628 0%,#1e3a8a 100%); color:#fff; position:fixed; height:100vh; padding:20px 16px; overflow-y:auto; z-index:200; transition:transform .3s ease; }
.sidebar::-webkit-scrollbar { width:5px; } .sidebar::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.2); border-radius:3px; }
.sidebar .brand { display:flex; align-items:center; gap:12px; margin-bottom:22px; padding:0 6px; }
.sidebar .brand .b-logo { width:44px; height:44px; border-radius:12px; object-fit:contain; background:rgba(255,255,255,0.1); border:1.5px solid rgba(255,255,255,0.2); padding:6px; }
.sidebar .brand h2 { font-size:17px; line-height:1.2; margin:0; color:#fff; } .sidebar .brand h2 span { color:#22d3ee; }
.sidebar .admin-card { background:rgba(255,255,255,0.07); border:1px solid rgba(255,255,255,0.1); border-radius:14px; padding:14px; text-align:center; margin-bottom:18px; }
.sidebar .admin-card .av { width:56px; height:56px; border-radius:50%; margin:0 auto 8px; border:2.5px solid #22d3ee; background:rgba(255,255,255,0.1); display:flex; align-items:center; justify-content:center; font-size:24px; object-fit:cover; }
.sidebar .admin-card .nm { font-weight:700; font-size:14px; color:#fff; } .sidebar .admin-card .ip { font-size:10.5px; color:rgba(255,255,255,0.55); margin-top:2px; font-family:Consolas,monospace; }
.sidebar .section-title { font-size:10px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1.5px; margin:16px 8px 6px; }
.sidebar a { display:flex; align-items:center; gap:11px; color:rgba(255,255,255,0.7); text-decoration:none; padding:11px 14px; margin-bottom:3px; border-radius:10px; font-size:13.5px; position:relative; transition:all .25s; }
.sidebar a .mi { width:20px; text-align:center; font-size:15px; }
.sidebar a:hover { background:rgba(255,255,255,0.08); color:#fff; transform:translateX(4px); }
.sidebar a.active { background:linear-gradient(90deg,rgba(34,211,238,0.2),rgba(6,182,212,0.08)); color:#22d3ee; font-weight:700; }
.sidebar a.active::before { content:''; position:absolute; left:0; top:20%; height:60%; width:3px; background:#22d3ee; border-radius:0 3px 3px 0; box-shadow:0 0 8px #22d3ee; }
.sidebar .logout-btn { display:flex; align-items:center; justify-content:center; gap:8px; margin-top:18px; padding:12px; border-radius:10px; background:linear-gradient(135deg,#ef4444,#dc2626); color:#fff; text-decoration:none; font-weight:700; font-size:13px; }
.hamburger { display:none; position:fixed; top:14px; left:14px; z-index:300; width:44px; height:44px; border:none; border-radius:12px; background:linear-gradient(135deg,#1e3a8a,#0ea5e9); color:#fff; font-size:20px; cursor:pointer; }
.overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:150; } .overlay.show { display:block; }
.content { margin-left:260px; padding:24px; }

.hero { color:#fff; border-radius:20px; padding:26px 30px; background:linear-gradient(135deg,#1e3a8a,#0ea5e9); margin-bottom:22px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; }
.hero h1 { font-size:22px; font-weight:800; } .hero p { font-size:13px; opacity:.85; margin-top:3px; }
.btn-back-hero { background:rgba(255,255,255,0.18); border:1px solid rgba(255,255,255,0.3); color:#fff; padding:10px 18px; border-radius:10px; text-decoration:none; font-size:13px; font-weight:700; }

.stats-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:16px; margin-bottom:22px; }
.stat { background:#fff; border-radius:14px; padding:18px; box-shadow:0 2px 10px rgba(0,0,0,0.05); border-left:4px solid var(--ac); }
.stat .lbl { font-size:11px; color:#64748b; font-weight:600; }
.stat .val { font-size:22px; font-weight:800; color:#0f172a; margin-top:4px; }
.stat.c1{--ac:#1a73e8;} .stat.c2{--ac:#16a34a;} .stat.c3{--ac:#8b5cf6;}

.panel { background:#fff; border-radius:16px; padding:22px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:22px; }
.panel h3 { font-size:16px; font-weight:700; margin-bottom:14px; }
.form-filter { display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; margin-bottom:18px; }
.form-group label { display:block; font-size:12px; color:#64748b; font-weight:600; margin-bottom:6px; }
.form-group input { padding:10px 12px; border:1.5px solid #e5e7eb; border-radius:10px; font-size:13px; outline:none; }
.form-group input:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.12); }
.btn { padding:9px 16px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:8px; font-size:12px; font-weight:700; border:none; cursor:pointer; display:inline-block; transition:all .25s; }
.btn:hover { transform:translateY(-2px); }
.btn-success { background:linear-gradient(135deg,#16a34a,#15803d); }
.btn-back { background:#95a5a6; }
.btn-sm { padding:6px 10px; font-size:11px; }
.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th, td { padding:12px 10px; text-align:left; border-bottom:1px solid #eef2f7; font-size:13px; }
th { background:#f8fafc; color:#475569; font-weight:700; font-size:11.5px; text-transform:uppercase; }
tbody tr:hover { background:#f0f7ff; }
.badge { padding:4px 11px; border-radius:20px; font-size:11px; font-weight:700; }
.badge.browser { background:#e3f2fd; color:#0d47a1; }
.badge.bluetooth { background:#ede9fe; color:#5b21b6; }
.empty { text-align:center; color:#94a3b8; padding:36px; } .empty .em { font-size:46px; display:block; margin-bottom:10px; }

.alert-warn { background:#fef3c7; color:#92400e; border:1px solid #fde68a; padding:16px; border-radius:12px; margin-bottom:18px; font-size:13px; }
.alert-warn b { display:block; margin-bottom:6px; font-size:14px; }

@media (max-width:767px) {
    .hamburger { display:flex; align-items:center; justify-content:center; }
    .sidebar { transform:translateX(-100%); width:250px; } .sidebar.open { transform:translateX(0); }
    .content { margin-left:0; padding:70px 14px 24px; }
    .stats-grid { grid-template-columns:1fr; }
    th, td { padding:10px 8px; font-size:12px; }
}
</style>
</head>
<body>

<button class="hamburger" onclick="toggleSidebar()">☰</button>
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<div class="sidebar" id="sidebar">
    <div class="brand">
        <img src="../assets/img/logo-warung.jpeg" class="b-logo">
        <h2>Admin<br><span>Koperasi</span></h2>
    </div>
    <div class="admin-card">
        <?php if (!empty($admin['foto_profil'])): ?>
            <img src="../uploads/profil/<?= $admin['foto_profil'] ?>" class="av">
        <?php else: ?>
            <div class="av">👤</div>
        <?php endif; ?>
        <div class="nm"><?= htmlspecialchars($admin['nama']) ?></div>
        <div class="ip">🖥️ <?= htmlspecialchars($server_ip) ?></div>
    </div>
    <div class="section-title">📊 Utama</div>
    <a href="dashboard.php"><span class="mi">📊</span>Dashboard</a>
    <a href="pesanan.php"><span class="mi">🛒</span>Kelola Pesanan</a>
    <a href="riwayat-cetak.php" class="active"><span class="mi">🧾</span>Riwayat Cetak</a>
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
        <div>
            <h1>🧾 Riwayat Cetak Struk</h1>
            <p>Periode <?= date('d/m/Y', strtotime($awal)) ?> - <?= date('d/m/Y', strtotime($akhir)) ?></p>
        </div>
        <a href="dashboard.php" class="btn-back-hero">← Dashboard</a>
    </div>

    <?php if ($log_status === 'error'): ?>
    <div class="alert-warn">
        <b>⚠️ Tabel riwayat belum bisa dibuat</b>
        Koneksi database bermasalah. Coba refresh halaman ini lagi. Jika tetap error, cek MySQL di XAMPP Control Panel.
    </div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat c1"><div class="lbl">🧾 Total Struk Dicetak</div><div class="val"><?= $total_cetak ?></div></div>
        <div class="stat c2"><div class="lbl">💰 Total Omzet Tercetak</div><div class="val">Rp <?= number_format($total_omzet,0,',','.') ?></div></div>
        <div class="stat c3"><div class="lbl">📅 Periode</div><div class="val" style="font-size:13px;"><?= date('d/m/Y', strtotime($awal)) ?></div></div>
    </div>

    <div class="panel">
        <h3>🔍 Filter Periode</h3>
        <form method="GET" class="form-filter">
            <div class="form-group"><label>Dari Tanggal</label><input type="date" name="mulai" value="<?= $awal ?>"></div>
            <div class="form-group"><label>Sampai Tanggal</label><input type="date" name="selesai" value="<?= $akhir ?>"></div>
            <div class="form-group"><button type="submit" class="btn btn-success">🔍 Tampilkan</button></div>
            <div class="form-group"><a href="?" class="btn btn-back">Reset</a></div>
        </form>

        <?php if ($logs && $logs->num_rows > 0): ?>
        <div class="table-wrap"><table>
            <thead>
                <tr><th>Waktu Cetak</th><th>No. Pesanan</th><th>Total</th><th>Kasir</th><th>Metode</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php while($l = $logs->fetch_assoc()): ?>
            <tr>
                <td><?= date('d/m/Y H:i', strtotime($l['created_at'])) ?></td>
                <td><strong><?= $l['no_pesanan'] ?></strong></td>
                <td>Rp <?= number_format($l['total'],0,',','.') ?></td>
                <td><?= htmlspecialchars($l['admin_nama']) ?></td>
                <td><span class="badge <?= $l['metode'] ?>"><?= ucfirst($l['metode']) ?></span></td>
                <td><a href="struk.php?id=<?= $l['transaksi_id'] ?>&auto=1" target="_blank" class="btn btn-sm">👁️ Lihat Struk</a></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table></div>
        <?php elseif ($log_status === 'ok'): ?>
        <div class="empty"><span class="em">📭</span>Belum ada struk yang dicetak pada periode ini.<br><small>Cetak 1 struk dulu, lalu refresh halaman ini.</small></div>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('overlay').classList.toggle('show');}
</script>
</body>
</html>