<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

// ===== HANDLE TAMBAH =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
    $nama = trim($_POST['nama'] ?? '');
    if ($nama !== '') {
        $cek = $conn->prepare("SELECT id FROM departemen WHERE nama = ?");
        $cek->bind_param("s", $nama); $cek->execute();
        if ($cek->get_result()->num_rows == 0) {
            $ins = $conn->prepare("INSERT INTO departemen (nama) VALUES (?)");
            $ins->bind_param("s", $nama);
            if ($ins->execute()) {
                log_admin_activity($conn, $_SESSION['admin_id'], 'Tambah Departemen', "Menambah departemen '$nama'");
                header("Location: departemen.php"); exit();
            }
        }
    }
}

// ===== HANDLE EDIT =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    $id = (int)($_POST['id'] ?? 0);
    $nama = trim($_POST['nama'] ?? '');
    if ($id > 0 && $nama !== '') {
        $up = $conn->prepare("UPDATE departemen SET nama = ? WHERE id = ?");
        $up->bind_param("si", $nama, $id);
        if ($up->execute()) {
            log_admin_activity($conn, $_SESSION['admin_id'], 'Edit Departemen', "Mengubah departemen ID $id menjadi '$nama'");
            header("Location: departemen.php"); exit();
        }
    }
}

// ===== HANDLE HAPUS =====
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $conn->query("DELETE FROM departemen WHERE id = $id");
    log_admin_activity($conn, $_SESSION['admin_id'], 'Hapus Departemen', "Menghapus departemen ID $id");
    header("Location: departemen.php"); exit();
}

$dept_list = $conn->query("SELECT d.*, (SELECT COUNT(*) FROM karyawan WHERE departemen_id = d.id AND status = 'aktif') as jml_aktif FROM departemen d ORDER BY nama");
$stat_total = $conn->query("SELECT COUNT(*) c FROM departemen")->fetch_assoc()['c'] ?? 0;
$stat_karyawan = $conn->query("SELECT COUNT(*) c FROM karyawan")->fetch_assoc()['c'] ?? 0;

$server_ip = SERVER_IP ?? $_SERVER['SERVER_ADDR'] ?? 'localhost';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Data Departemen</title>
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

.info-box { background:#e3f2fd; border:1px solid #bbdefb; color:#0d47a1; padding:12px 14px; border-radius:12px; font-size:13px; margin-bottom:16px; }

.form-row { display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; }
.form-group { flex:1; min-width:200px; }
.form-group label { display:block; margin-bottom:6px; font-weight:600; color:#555; font-size:12px; }
.form-group input { width:100%; padding:11px 13px; border:1.5px solid #e5e7eb; border-radius:10px; font-size:14px; outline:none; }
.form-group input:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.12); }

.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th, td { padding:12px 10px; text-align:left; border-bottom:1px solid #eef2f7; font-size:13px; }
th { background:#f8fafc; color:#475569; font-weight:700; font-size:11.5px; text-transform:uppercase; letter-spacing:.5px; }
tbody tr { transition:background .2s; } tbody tr:hover { background:#f0f7ff; }
.jml-badge { display:inline-block; padding:3px 10px; border-radius:12px; font-size:11px; font-weight:700; background:#e3f2fd; color:#1a73e8; }

.btn { padding:8px 16px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:8px; font-size:12px; font-weight:700; border:none; cursor:pointer; display:inline-block; box-shadow:0 3px 10px rgba(26,115,232,0.3); transition:all .25s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(26,115,232,0.45); }
.btn-success { background:linear-gradient(135deg,#16a34a,#15803d); }
.btn-warning { background:linear-gradient(135deg,#f59e0b,#d97706); }
.btn-danger { background:linear-gradient(135deg,#ef4444,#dc2626); }
.btn-back { background:#95a5a6; box-shadow:none; }
.btn-sm { padding:5px 10px; font-size:11px; }

.header-actions { display:flex; gap:10px; flex-wrap:wrap; }

.empty { text-align:center; color:#94a3b8; padding:36px; font-size:13px; } .empty .em { font-size:46px; display:block; margin-bottom:10px; }

@media (min-width:768px) and (max-width:1023px) {
    .sidebar { width:210px; padding:16px 12px; } .content { margin-left:210px; padding:18px; }
}
@media (max-width:767px) {
    .hamburger { display:flex; } .sidebar { transform:translateX(-100%); width:250px; box-shadow:10px 0 40px rgba(0,0,0,0.3); } .sidebar.open { transform:translateX(0); }
    .content { margin-left:0; padding:70px 14px 24px; }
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
    <a href="permintaan-reset.php"><span class="mi">🔑</span>Permintaan Reset</a>
    <div class="section-title">📦 Master</div>
    <a href="barang.php"><span class="mi">📦</span>Data Barang</a>
    <a href="karyawan.php"><span class="mi">👥</span>Data Karyawan</a>
    <a href="departemen.php" class="active"><span class="mi">🏢</span>Departemen</a>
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
        <div class="hblob hblob-1"></div>
        <div class="hblob hblob-2"></div>
        <div class="hero-inner">
            <div class="hero-greet">
                <div class="av">🏢</div>
                <div>
                    <h1>Data Departemen</h1>
                    <p>Kelola unit kerja karyawan · <?= $stat_total ?> departemen aktif</p>
                </div>
            </div>
            <div class="hero-clock">
                <div class="time" id="clock">--:--:--</div>
                <div class="date" id="date">--</div>
            </div>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat c1"><div class="ic">🏢</div><div class="lbl">Total Departemen</div><div class="val"><?= $stat_total ?></div><div class="sub">Unit kerja terdaftar</div></div>
        <div class="stat c2"><div class="ic">👥</div><div class="lbl">Total Karyawan</div><div class="val"><?= $stat_karyawan ?></div><div class="sub">Tersebar di departemen</div></div>
    </div>

    <div class="panel">

        <h3>➕ Tambah Departemen Baru</h3>
        <form method="POST" class="form-row">
            <div class="form-group">
                <input type="text" name="nama" placeholder="Nama Departemen (Contoh: Produksi)" required>
            </div>
            <button type="submit" name="tambah" class="btn btn-success">+ Tambah</button>
        </form>
    </div>

    <div class="panel">
        <h3>📋 Daftar Departemen</h3>
        <?php if ($dept_list->num_rows > 0): ?>
        <div class="table-wrap"><table>
            <thead><tr><th>No</th><th>Nama Departemen</th><th>Jumlah Karyawan Aktif</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php $no = 1; while($d = $dept_list->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><strong><?= htmlspecialchars($d['nama']) ?></strong></td>
                    <td><span class="jml-badge"><?= $d['jml_aktif'] ?> Orang</span></td>
                    <td>
                        <button class="btn btn-warning btn-sm" onclick="openEdit(<?= $d['id'] ?>,'<?= htmlspecialchars($d['nama'],ENT_QUOTES) ?>')">✏️ Edit</button>
                        <a href="?hapus=<?= $d['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus departemen ini?')">🗑️ Hapus</a>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table></div>
        <?php else: ?>
        <div class="empty"><span class="em">🏢</span>Belum ada departemen.</div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL EDIT -->
<div class="modal-bg" id="modalEdit" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:3000; align-items:center; justify-content:center; padding:20px;">
    <div class="modal" style="background:#fff; border-radius:16px; padding:26px; width:100%; max-width:440px; box-shadow:0 20px 60px rgba(0,0,0,0.3);">
        <h3 style="font-size:18px; color:#0f172a; margin-bottom:16px;">✏️ Edit Departemen</h3>
        <form method="POST">
            <input type="hidden" name="edit" value="1">
            <input type="hidden" name="id" id="editId">
            <div class="form-group" style="margin-bottom:16px;">
                <label>Nama Departemen</label>
                <input type="text" name="nama" id="editNama" required>
            </div>
            <div style="display:flex; gap:10px;">
                <button type="button" class="btn btn-back" onclick="closeEdit()" style="flex:1;">Batal</button>
                <button type="submit" class="btn btn-success" style="flex:1;">💾 Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleSidebar(){ document.getElementById('sidebar').classList.toggle('open'); document.getElementById('overlay').classList.toggle('show'); }
function openEdit(id,nama){ document.getElementById('editId').value=id; document.getElementById('editNama').value=nama; document.getElementById('modalEdit').style.display='flex'; }
function closeEdit(){ document.getElementById('modalEdit').style.display='none'; }
function tick(){
    const now = new Date();
    document.getElementById('clock').textContent = String(now.getHours()).padStart(2,'0')+':'+String(now.getMinutes()).padStart(2,'0')+':'+String(now.getSeconds()).padStart(2,'0');
    const hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    const bln = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    document.getElementById('date').textContent = hari[now.getDay()]+', '+now.getDate()+' '+bln[now.getMonth()]+' '+now.getFullYear();
}
tick(); setInterval(tick, 1000);
document.getElementById('modalEdit').addEventListener('click',e=>{ if(e.target.id==='modalEdit') closeEdit(); });
</script>
</body>
</html>