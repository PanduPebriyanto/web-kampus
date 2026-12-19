<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

// ===== AUTO-DETECT KOLOM =====
$kolom_tanggal = 'created_at'; // default
$kolom_barang = 'barang_id';
$kolom_admin = 'admin_id';
$kolom_jenis = 'jenis';
$kolom_jumlah = 'jumlah';
$kolom_stok_awal = 'stok_awal';
$kolom_stok_akhir = 'stok_akhir';
$kolom_keterangan = 'keterangan';

$cek = $conn->query("SHOW COLUMNS FROM log_stok");
if ($cek) {
    while ($col = $cek->fetch_assoc()) {
        $f = $col['Field'];
        if (in_array($f, ['tanggal', 'created_at', 'waktu', 'tgl', 'log_date'])) $kolom_tanggal = $f;
        if (in_array($f, ['barang_id', 'id_barang', 'produk_id'])) $kolom_barang = $f;
        if (in_array($f, ['admin_id', 'user_id'])) $kolom_admin = $f;
        if (in_array($f, ['jenis', 'tipe', 'type', 'aksi'])) $kolom_jenis = $f;
        if (in_array($f, ['jumlah', 'qty', 'quantity'])) $kolom_jumlah = $f;
        if (in_array($f, ['stok_awal', 'stokawal', 'stok_sebelum'])) $kolom_stok_awal = $f;
        if (in_array($f, ['stok_akhir', 'stokakhir', 'stok_sesudah'])) $kolom_stok_akhir = $f;
        if (in_array($f, ['keterangan', 'ket', 'note', 'deskripsi'])) $kolom_keterangan = $f;
    }
}

// ===== FILTER =====
$filter_barang = $_GET['barang_id'] ?? '';
$where = '';
if ($filter_barang !== '') {
    $fb = (int)$filter_barang;
    $where = "WHERE ls.$kolom_barang = $fb";
}

// ===== QUERY =====
$logs = $conn->query("SELECT ls.*, b.nama as barang_nama, b.kode_barang, a.nama as admin_nama 
    FROM log_stok ls 
    LEFT JOIN barang b ON ls.$kolom_barang = b.id 
    LEFT JOIN admin a ON ls.$kolom_admin = a.id 
    $where ORDER BY ls.$kolom_tanggal DESC LIMIT 200");

$total_logs = $conn->query("SELECT COUNT(*) c FROM log_stok")->fetch_assoc()['c'] ?? 0;
$barang_list = $conn->query("SELECT id, nama FROM barang ORDER BY nama");

$server_ip = SERVER_IP ?? $_SERVER['SERVER_ADDR'] ?? 'localhost';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Log Stok</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#eef2f7; color:#0f172a; }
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

.stats-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:14px; margin-bottom:22px; }
.stat { background:#fff; border-radius:14px; padding:18px; box-shadow:0 2px 10px rgba(0,0,0,0.05); transition:all .3s; border-left:4px solid var(--ac); }
.stat:hover { transform:translateY(-5px); box-shadow:0 12px 28px rgba(0,0,0,0.1); }
.stat .ic { font-size:24px; margin-bottom:8px; }
.stat .lbl { font-size:11.5px; color:#64748b; font-weight:600; }
.stat .val { font-size:26px; font-weight:800; color:#0f172a; margin-top:2px; }
.stat .sub { font-size:10px; color:#94a3b8; margin-top:2px; }
.stat.c1 { --ac:#1a73e8; } .stat.c2 { --ac:#8b5cf6; }

.panel { background:#fff; border-radius:16px; padding:22px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:22px; }
.panel h3 { color:#0f172a; font-size:16px; font-weight:700; margin-bottom:16px; display:flex; align-items:center; gap:8px; }

.form-filter { display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; }
.form-group { margin-bottom:0; } .form-group label { display:block; margin-bottom:6px; font-weight:600; color:#555; font-size:12px; }
.form-group select { padding:10px 12px; border:1.5px solid #e5e7eb; border-radius:10px; font-size:13px; outline:none; background:#fff; min-width:200px; }
.form-group select:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.12); }

.btn { padding:9px 16px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:8px; font-size:12px; font-weight:700; border:none; cursor:pointer; display:inline-block; box-shadow:0 3px 10px rgba(26,115,232,0.3); transition:all .25s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(26,115,232,0.45); }
.btn-success { background:linear-gradient(135deg,#16a34a,#15803d); }
.btn-back { background:#95a5a6; box-shadow:none; }

.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th, td { padding:12px 10px; text-align:left; border-bottom:1px solid #eef2f7; font-size:13px; }
th { background:#f8fafc; color:#475569; font-weight:700; font-size:11.5px; text-transform:uppercase; letter-spacing:.5px; }
tbody tr { transition:background .2s; } tbody tr:hover { background:#f0f7ff; }
.badge { padding:4px 11px; border-radius:20px; font-size:11px; font-weight:700; display:inline-block; }
.badge.masuk { background:#d4edda; color:#155724; }
.badge.keluar, .badge.rusak { background:#f8d7da; color:#721c24; }
.badge.pesanan { background:#cce5ff; color:#004085; }
.kode { font-family:Consolas,monospace; font-size:11px; color:#64748b; }
.log-time { font-size:11px; color:#94a3b8; font-family:Consolas,monospace; }

.empty { text-align:center; color:#94a3b8; padding:36px; font-size:13px; } .empty .em { font-size:46px; display:block; margin-bottom:10px; }

@media (min-width:768px) and (max-width:1023px) {
    .sidebar { width:210px; padding:16px 12px; } .content { margin-left:210px; padding:18px; }
}
@media (max-width:767px) {
    .hamburger { display:flex; } .sidebar { transform:translateX(-100%); width:250px; box-shadow:10px 0 40px rgba(0,0,0,0.3); } .sidebar.open { transform:translateX(0); }
    .content { margin-left:0; padding:70px 14px 24px; }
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
    <a href="laba-rugi.php"><span class="mi">💰</span>Laba Rugi</a>
    <a href="biaya-pendapatan.php"><span class="mi">💸</span>Biaya Operasional</a>
    <a href="kerugian.php"><span class="mi">⚠️</span>Kerugian Barang</a>
    <a href="laporan.php"><span class="mi">📈</span>Laporan Penjualan</a>
    <a href="pengaturan-limit.php"><span class="mi">💳</span>Limit Belanja</a>
    <div class="section-title">⚙️ Sistem</div>
    <a href="log-aktivitas.php"><span class="mi">📋</span>Log Aktivitas</a>
    <a href="log-stok.php" class="active"><span class="mi">📦</span>Log Stok</a>
    <a href="settings.php"><span class="mi">⚙️</span>Settings</a>
    <a href="ganti-password.php"><span class="mi">🔑</span>Ganti Password</a>
    <a href="logout.php" class="logout-btn">🚪 Logout</a>
</div>

<div class="content">

    <div class="hero">
        <div class="hblob hblob-1"></div>
        <div class="hblob hblob-2"></div>
        <div class="hero-inner">
            <div class="hero-greet">
                <div class="av">📦</div>
                <div>
                    <h1>Log Perubahan Stok</h1>
                    <p>Riwayat masuk/keluar stok barang · <?= $total_logs ?> entri</p>
                </div>
            </div>
            <div class="hero-clock">
                <div class="time" id="clock">--:--:--</div>
                <div class="date" id="date">--</div>
            </div>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat c1"><div class="ic">📊</div><div class="lbl">Total Log Stok</div><div class="val"><?= $total_logs ?></div><div class="sub">Entri tercatat</div></div>
        <div class="stat c2"><div class="ic">📦</div><div class="lbl">Barang Termonitor</div><div class="val"><?= $barang_list->num_rows ?></div><div class="sub">Item aktif</div></div>
    </div>

    <div class="panel">
        <h3>🔍 Filter Log Stok</h3>
        <form method="GET" class="form-filter">
            <div class="form-group">
                <label>Pilih Barang</label>
                <select name="barang_id" onchange="this.form.submit()">
                    <option value="">-- Semua Barang --</option>
                    <?php $barang_list->data_seek(0); while($b=$barang_list->fetch_assoc()): ?>
                    <option value="<?= $b['id'] ?>" <?= $filter_barang==$b['id']?'selected':'' ?>><?= htmlspecialchars($b['nama']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group"><button type="submit" class="btn btn-success">🔍 Filter</button></div>
            <?php if ($filter_barang !== ''): ?><div class="form-group"><a href="log-stok.php" class="btn btn-back">✕ Reset</a></div><?php endif; ?>
        </form>
    </div>

    <div class="panel">
        <h3>📜 Riwayat Perubahan Stok</h3>
        <?php if ($logs->num_rows > 0): ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Waktu</th><th>Kode</th><th>Barang</th><th>Jenis</th><th>Jumlah</th><th>Stok Awal</th><th>Stok Akhir</th><th>Keterangan</th><th>Admin</th></tr></thead>
            <tbody>
            <?php while($l=$logs->fetch_assoc()):
                $jenis_val = $l[$kolom_jenis] ?? '-';
                $jumlah_val = $l[$kolom_jumlah] ?? '-';
                $stok_awal_val = $l[$kolom_stok_awal] ?? '-';
                $stok_akhir_val = $l[$kolom_stok_akhir] ?? '-';
                $ket_val = $l[$kolom_keterangan] ?? '-';
                $badge_class = strtolower($jenis_val);
                if (!in_array($badge_class, ['masuk','keluar','rusak','pesanan'])) $badge_class = 'masuk';
            ?>
                <tr>
                    <td class="log-time"><?= date('d/m/Y H:i', strtotime($l[$kolom_tanggal])) ?></td>
                    <td><span class="kode"><?= $l['kode_barang'] ?? '-' ?></span></td>
                    <td><strong><?= htmlspecialchars($l['barang_nama'] ?? '-') ?></strong></td>
                    <td><span class="badge <?= $badge_class ?>"><?= ucfirst($jenis_val) ?></span></td>
                    <td style="font-weight:700;"><?= $jumlah_val ?></td>
                    <td><?= $stok_awal_val ?></td>
                    <td><strong><?= $stok_akhir_val ?></strong></td>
                    <td><?= htmlspecialchars($ket_val) ?></td>
                    <td><?= htmlspecialchars($l['admin_nama'] ?? '-') ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table></div>
        <?php else: ?><div class="empty"><span class="em">📦</span>Belum ada log stok.</div><?php endif; ?>
    </div>

</div>

<script>
function toggleSidebar(){ document.getElementById('sidebar').classList.toggle('open'); document.getElementById('overlay').classList.toggle('show'); }
function tick(){
    const now = new Date();
    document.getElementById('clock').textContent = String(now.getHours()).padStart(2,'0')+':'+String(now.getMinutes()).padStart(2,'0')+':'+String(now.getSeconds()).padStart(2,'0');
    const hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    const bln = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    document.getElementById('date').textContent = hari[now.getDay()]+', '+now.getDate()+' '+bln[now.getMonth()]+' '+now.getFullYear();
}
tick(); setInterval(tick, 1000);
</script>
</body>
</html>