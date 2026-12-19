<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

// ===== HANDLE TAMBAH =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['catat'])) {
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $barang_id = (int)($_POST['barang_id'] ?? 0);
    $jumlah = (int)($_POST['jumlah'] ?? 0);
    $jenis = $_POST['jenis'] ?? 'Rusak';
    $keterangan = trim($_POST['keterangan'] ?? '');

    if ($barang_id > 0 && $jumlah > 0) {
        $barang = $conn->query("SELECT * FROM barang WHERE id = $barang_id")->fetch_assoc();
        if ($barang) {
            $total_kerugian = $jumlah * ($barang['harga_beli'] ?? 0);
            $ins = $conn->prepare("INSERT INTO kerugian (tanggal, barang_id, jumlah, jenis, keterangan, total_kerugian, admin_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $ins->bind_param("siissdi", $tanggal, $barang_id, $jumlah, $jenis, $keterangan, $total_kerugian, $admin['id']);
            if ($ins->execute()) {
                // Kurangi stok
                $conn->query("UPDATE barang SET stok = stok - $jumlah WHERE id = $barang_id");
                log_admin_activity($conn, $_SESSION['admin_id'], 'Catat Kerugian', "Mencatat kerugian {$barang['nama']} x$jumlah ($jenis)");
                header("Location: kerugian.php"); exit();
            }
        }
    }
}

// ===== HANDLE HAPUS =====
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $conn->query("DELETE FROM kerugian WHERE id = $id");
    log_admin_activity($conn, $_SESSION['admin_id'], 'Hapus Kerugian', "Menghapus kerugian ID $id");
    header("Location: kerugian.php"); exit();
}

// ===== CEK TABEL =====
$ada_tabel = $conn->query("SHOW TABLES LIKE 'kerugian'");
$ada_tabel = ($ada_tabel && $ada_tabel->num_rows > 0);

$total_kerugian = 0;
$kerugian_list = null;
$barang_list = null;

if ($ada_tabel) {
    $total_kerugian = $conn->query("SELECT COALESCE(SUM(total_kerugian),0) t FROM kerugian")->fetch_assoc()['t'] ?? 0;
    $kerugian_list = $conn->query("SELECT k.*, b.nama as barang_nama, b.kode_barang, a.nama as admin_nama 
        FROM kerugian k 
        LEFT JOIN barang b ON k.barang_id = b.id 
        LEFT JOIN admin a ON k.admin_id = a.id 
        ORDER BY k.tanggal DESC");
    $barang_list = $conn->query("SELECT id, nama, harga_beli FROM barang ORDER BY nama");
}

$server_ip = SERVER_IP ?? $_SERVER['SERVER_ADDR'] ?? 'localhost';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Kerugian Barang</title>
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

.total-banner { background:linear-gradient(135deg,#ef4444,#dc2626); color:#fff; border-radius:16px; padding:24px; text-align:center; margin-bottom:22px; box-shadow:0 4px 20px rgba(239,68,68,0.3); }
.total-banner .lbl { font-size:13px; opacity:.9; margin-bottom:6px; }
.total-banner .val { font-size:32px; font-weight:800; }

.panel { background:#fff; border-radius:16px; padding:22px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:22px; }
.panel h3 { color:#0f172a; font-size:16px; font-weight:700; margin-bottom:16px; display:flex; align-items:center; gap:8px; }

.form-row { display:grid; grid-template-columns:repeat(5,1fr); gap:12px; align-items:flex-end; }
.form-group { margin-bottom:0; } .form-group label { display:block; margin-bottom:6px; font-weight:600; color:#555; font-size:12px; }
.form-group input, .form-group select { width:100%; padding:11px 13px; border:1.5px solid #e5e7eb; border-radius:10px; font-size:14px; outline:none; background:#fff; }
.form-group input:focus, .form-group select:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.12); }

.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th, td { padding:12px 10px; text-align:left; border-bottom:1px solid #eef2f7; font-size:13px; }
th { background:#f8fafc; color:#475569; font-weight:700; font-size:11.5px; text-transform:uppercase; letter-spacing:.5px; }
tbody tr { transition:background .2s; } tbody tr:hover { background:#f0f7ff; }
.badge { padding:4px 11px; border-radius:20px; font-size:11px; font-weight:700; display:inline-block; }
.badge.rusak { background:#f8d7da; color:#721c24; }
.badge.hilang { background:#fff3cd; color:#856404; }

.btn { padding:8px 16px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:8px; font-size:12px; font-weight:700; border:none; cursor:pointer; display:inline-block; box-shadow:0 3px 10px rgba(26,115,232,0.3); transition:all .25s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(26,115,232,0.45); }
.btn-danger { background:linear-gradient(135deg,#ef4444,#dc2626); }
.btn-back { background:#95a5a6; box-shadow:none; }
.btn-sm { padding:5px 10px; font-size:11px; }

.header-actions { display:flex; gap:10px; flex-wrap:wrap; }

.empty { text-align:center; color:#94a3b8; padding:36px; font-size:13px; } .empty .em { font-size:46px; display:block; margin-bottom:10px; }

@media (min-width:768px) and (max-width:1023px) {
    .sidebar { width:210px; padding:16px 12px; } .content { margin-left:210px; padding:18px; }
    .form-row { grid-template-columns:repeat(3,1fr); }
}
@media (max-width:767px) {
    .hamburger { display:flex; } .sidebar { transform:translateX(-100%); width:250px; box-shadow:10px 0 40px rgba(0,0,0,0.3); } .sidebar.open { transform:translateX(0); }
    .content { margin-left:0; padding:70px 14px 24px; }
    .hero { padding:22px 18px; } .hero-greet h1 { font-size:19px; } .hero-greet .av { width:52px; height:52px; font-size:24px; } .hero-clock { display:none; }
    .form-row { grid-template-columns:1fr; }
    .total-banner .val { font-size:24px; }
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
    <a href="kerugian.php" class="active"><span class="mi">⚠️</span>Kerugian Barang</a>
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
        <div class="hblob hblob-1"></div>
        <div class="hblob hblob-2"></div>
        <div class="hero-inner">
            <div class="hero-greet">
                <div class="av">⚠️</div>
                <div>
                    <h1>Kerugian Barang</h1>
                    <p>Catat barang rusak/hilang untuk perhitungan laba rugi</p>
                </div>
            </div>
            <div class="hero-clock">
                <div class="time" id="clock">--:--:--</div>
                <div class="date" id="date">--</div>
            </div>
        </div>
    </div>

    <div class="total-banner">
        <div class="lbl">⚠️ TOTAL AKUMULASI KERUGIAN</div>
        <div class="val">Rp <?= number_format($total_kerugian,0,',','.') ?></div>
    </div>

    <div class="panel">
        <h3>➕ Catat Kerugian Baru</h3>
        <form method="POST" class="form-row">
            <div class="form-group"><label>Tanggal</label><input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required></div>
            <div class="form-group"><label>Barang</label>
                <select name="barang_id" required>
                    <option value="">-- Pilih --</option>
                    <?php if ($barang_list): while($b = $barang_list->fetch_assoc()): ?>
                    <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['nama']) ?> (Rp <?= number_format($b['harga_beli'],0,',','.') ?>)</option>
                    <?php endwhile; endif; ?>
                </select>
            </div>
            <div class="form-group"><label>Jumlah</label><input type="number" name="jumlah" required min="1"></div>
            <div class="form-group"><label>Jenis</label>
                <select name="jenis" required>
                    <option value="Rusak">Rusak</option>
                    <option value="Hilang">Hilang</option>
                    <option value="Kadaluarsa">Kadaluarsa</option>
                </select>
            </div>
            <div class="form-group"><label>Keterangan</label><input type="text" name="keterangan" placeholder="Alasan..."></div>
            <div class="form-group"><button type="submit" name="catat" class="btn btn-danger">+ Catat</button></div>
        </form>
    </div>

    <div class="panel">
        <h3>📋 Riwayat Kerugian</h3>
        <?php if ($ada_tabel && $kerugian_list && $kerugian_list->num_rows > 0): ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Tanggal</th><th>Kode</th><th>Barang</th><th>Jenis</th><th>Jumlah</th><th>Kerugian</th><th>Keterangan</th><th>Admin</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php while($k = $kerugian_list->fetch_assoc()): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($k['tanggal'])) ?></td>
                    <td><code style="font-size:11px;color:#64748b;"><?= $k['kode_barang'] ?? '-' ?></code></td>
                    <td><strong><?= htmlspecialchars($k['barang_nama'] ?? '-') ?></strong></td>
                    <td><span class="badge <?= strtolower($k['jenis']) ?>"><?= $k['jenis'] ?></span></td>
                    <td><?= $k['jumlah'] ?></td>
                    <td style="font-weight:700; color:#ef4444;">Rp <?= number_format($k['total_kerugian'],0,',','.') ?></td>
                    <td><?= htmlspecialchars($k['keterangan'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($k['admin_nama'] ?? '-') ?></td>
                    <td><a href="?hapus=<?= $k['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus catatan ini?')">🗑️</a></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table></div>
        <?php else: ?>
        <div class="empty"><span class="em">⚠️</span>Belum ada catatan kerugian.</div>
        <?php endif; ?>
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