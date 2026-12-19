<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

$cari = trim($_GET['cari'] ?? '');
$where = '';
if ($cari !== '') {
    $c = $conn->real_escape_string($cari);
    $where = "WHERE nama LIKE '%$c%' OR kode_barang LIKE '%$c%' OR kategori LIKE '%$c%'";
}

$barang_list = $conn->query("SELECT * FROM barang $where ORDER BY nama");

$stat_total = $conn->query("SELECT COUNT(*) c FROM barang")->fetch_assoc()['c'] ?? 0;
$stat_stok = $conn->query("SELECT COALESCE(SUM(stok),0) t FROM barang")->fetch_assoc()['t'] ?? 0;
$stat_nilai = $conn->query("SELECT COALESCE(SUM(stok*harga_beli),0) t FROM barang")->fetch_assoc()['t'] ?? 0;
$stat_kategori = $conn->query("SELECT COUNT(DISTINCT kategori) c FROM barang WHERE kategori IS NOT NULL")->fetch_assoc()['c'] ?? 0;
$stat_menipis = $conn->query("SELECT COUNT(*) c FROM barang WHERE stok <= 5")->fetch_assoc()['c'] ?? 0;

$server_ip = SERVER_IP ?? $_SERVER['SERVER_ADDR'] ?? 'localhost';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Data Barang</title>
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

.stats-grid { display:grid; grid-template-columns:repeat(5,1fr); gap:14px; margin-bottom:22px; }
.stat { background:#fff; border-radius:14px; padding:18px; box-shadow:0 2px 10px rgba(0,0,0,0.05); transition:all .3s; border-left:4px solid var(--ac); }
.stat:hover { transform:translateY(-5px); box-shadow:0 12px 28px rgba(0,0,0,0.1); }
.stat .ic { font-size:24px; margin-bottom:8px; transition:transform .3s; }
.stat:hover .ic { transform:scale(1.15) rotate(-5deg); }
.stat .lbl { font-size:11.5px; color:#64748b; font-weight:600; }
.stat .val { font-size:24px; font-weight:800; color:#0f172a; margin-top:2px; }
.stat .sub { font-size:10px; color:#94a3b8; margin-top:2px; }
.stat.c1{--ac:#1a73e8;} .stat.c2{--ac:#16a34a;} .stat.c3{--ac:#f59e0b;} .stat.c4{--ac:#8b5cf6;} .stat.c5{--ac:#ef4444;}

.panel { background:#fff; border-radius:16px; padding:22px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:22px; }
.panel h3 { color:#0f172a; font-size:16px; font-weight:700; margin-bottom:16px; display:flex; align-items:center; gap:8px; }

.search-box { position:relative; margin-bottom:20px; }
.search-box input { width:100%; padding:12px 14px 12px 44px; border:1.5px solid #e5e7eb; border-radius:12px; font-size:14px; outline:none; transition:all .3s; }
.search-box input:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.12); transform:translateY(-1px); }
.search-box .si { position:absolute; left:14px; top:50%; transform:translateY(-50%); font-size:16px; opacity:.5; }

.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th, td { padding:12px 10px; text-align:left; border-bottom:1px solid #eef2f7; font-size:13px; }
th { background:#f8fafc; color:#475569; font-weight:700; font-size:11.5px; text-transform:uppercase; letter-spacing:.5px; }
tbody tr { transition:all .2s; }
tbody tr:hover { background:#f0f7ff; transform:translateX(3px); }
.foto { width:40px; height:40px; border-radius:8px; object-fit:cover; background:#e2e8f0; display:flex; align-items:center; justify-content:center; font-size:17px; border:2px solid #e5e7eb; }
.stok-badge { display:inline-block; padding:3px 10px; border-radius:12px; font-size:11px; font-weight:700; background:#d4edda; color:#155724; transition:transform .3s; }
.stok-badge:hover { transform:scale(1.1); }
.stok-badge.low { background:#fef3c7; color:#d97706; }
.stok-badge.critical { background:#f8d7da; color:#721c24; animation:pulse-dot 2s infinite; }
.kode { font-family:Consolas,monospace; font-size:11.5px; color:#64748b; }

.btn { padding:8px 16px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:8px; font-size:12px; font-weight:700; border:none; cursor:pointer; display:inline-block; box-shadow:0 3px 10px rgba(26,115,232,0.3); transition:all .25s; position:relative; overflow:hidden; }
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(26,115,232,0.45); }
.btn-success { background:linear-gradient(135deg,#16a34a,#15803d); }
.btn-warning { background:linear-gradient(135deg,#f59e0b,#d97706); }
.btn-danger { background:linear-gradient(135deg,#ef4444,#dc2626); }
.btn-purple { background:linear-gradient(135deg,#8b5cf6,#7c3aed); }
.btn-back { background:#95a5a6; box-shadow:none; }
.btn-icon { padding:5px 8px; font-size:11px; }
.header-actions { display:flex; gap:10px; flex-wrap:wrap; }
.empty { text-align:center; color:#94a3b8; padding:36px; font-size:13px; } .empty .em { font-size:46px; display:block; margin-bottom:10px; animation:float 3s ease-in-out infinite; }
@keyframes float { 0%,100%{transform:translateY(0);} 50%{transform:translateY(-10px);} }

.modal-bg { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:3000; align-items:center; justify-content:center; padding:20px; }
.modal-bg.show { display:flex; }
.modal { background:#fff; border-radius:16px; padding:26px; width:100%; max-width:440px; box-shadow:0 20px 60px rgba(0,0,0,0.3); }
.modal h3 { font-size:18px; color:#0f172a; margin-bottom:8px; }
.modal p { font-size:13px; color:#666; margin-bottom:16px; }
.modal code { background:#f1f5f9; padding:2px 6px; border-radius:4px; font-size:12px; color:#1a73e8; }
.fg { margin-bottom:16px; } .fg label { display:block; margin-bottom:6px; font-weight:600; color:#64748b; font-size:12px; }
.fg input { width:100%; padding:11px 13px; border:1.5px solid #e5e7eb; border-radius:10px; font-size:14px; outline:none; }
.fg input:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.12); }
.modal-btns { display:flex; gap:10px; margin-top:18px; }
.modal-btns button { flex:1; padding:12px; border:none; border-radius:10px; font-size:14px; font-weight:700; cursor:pointer; }
.btn-cancel { background:#f1f5f9; color:#64748b; }
.btn-confirm { background:#1a73e8; color:#fff; }

@media (min-width:768px) and (max-width:1023px) {
    .sidebar { width:210px; padding:16px 12px; } .content { margin-left:210px; padding:18px; }
    .stats-grid { grid-template-columns:repeat(3,1fr); }
}
@media (max-width:767px) {
    .hamburger { display:flex; align-items:center; justify-content:center; } .sidebar { transform:translateX(-100%); width:250px; } .sidebar.open { transform:translateX(0); }
    .content { margin-left:0; padding:70px 14px 24px; }
    .stats-grid { grid-template-columns:repeat(2,1fr); gap:10px; }
    .stat { padding:14px; } .stat .val { font-size:20px; }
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
    <a href="barang.php" class="active"><span class="mi">📦</span>Data Barang</a>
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
                <div class="av">📦</div>
                <div><h1>Data Barang</h1><p>Kelola katalog produk warung koperasi · <?= $stat_total ?> item terdaftar</p></div>
            </div>
            <div class="hero-clock"><div class="time" id="clock">--:--:--</div><div class="date" id="date">--</div></div>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat c1 animate-on-scroll"><div class="ic">📦</div><div class="lbl">Total Barang</div><div class="val counter" data-target="<?= $stat_total ?>">0</div><div class="sub">Item terdaftar</div></div>
        <div class="stat c2 animate-on-scroll"><div class="ic">📊</div><div class="lbl">Total Stok</div><div class="val counter" data-target="<?= $stat_stok ?>">0</div><div class="sub">Unit tersedia</div></div>
        <div class="stat c3 animate-on-scroll"><div class="ic">💰</div><div class="lbl">Nilai Inventori</div><div class="val" style="font-size:18px;">Rp <?= number_format($stat_nilai,0,',','.') ?></div><div class="sub">Harga beli × stok</div></div>
        <div class="stat c4 animate-on-scroll"><div class="ic">🏷️</div><div class="lbl">Kategori</div><div class="val counter" data-target="<?= $stat_kategori ?>">0</div><div class="sub">Jenis produk</div></div>
        <div class="stat c5 animate-on-scroll"><div class="ic">⚠️</div><div class="lbl">Stok Menipis</div><div class="val counter" data-target="<?= $stat_menipis ?>">0</div><div class="sub">≤ 5 unit</div></div>
    </div>

    <div class="panel animate-on-scroll">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
            <h3 style="margin:0;">🔍 Cari Barang</h3>
            <div class="header-actions" style="margin:0;">
                <a href="barang-tambah.php" class="btn btn-success">+ Tambah</a>
                <a href="dashboard.php" class="btn btn-back">← Kembali</a>
            </div>
        </div>

        <form method="GET" class="search-box">
            <span class="si">🔍</span>
            <input type="text" name="cari" value="<?= htmlspecialchars($cari) ?>" placeholder="Cari nama, kode, atau kategori...">
        </form>

        <?php if ($barang_list->num_rows > 0): ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Foto</th><th>Kode</th><th>Nama</th><th>Kategori</th><th>Harga Beli</th><th>Harga Jual</th><th>Stok</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php while($b = $barang_list->fetch_assoc()):
                $stok_class = $b['stok'] <= 5 ? 'critical' : ($b['stok'] <= 20 ? 'low' : '');
            ?>
                <tr class="animate-on-scroll">
                    <td><?php if(!empty($b['foto'])): ?><img src="../uploads/barang/<?= $b['foto'] ?>" class="foto"><?php else: ?><div class="foto">📦</div><?php endif; ?></td>
                    <td><span class="kode"><?= $b['kode_barang'] ?></span></td>
                    <td><strong><?= htmlspecialchars($b['nama']) ?></strong></td>
                    <td><?= htmlspecialchars($b['kategori'] ?? '-') ?></td>
                    <td>Rp <?= number_format($b['harga_beli'] ?? 0,0,',','.') ?></td>
                    <td><strong>Rp <?= number_format($b['harga_jual'] ?? 0,0,',','.') ?></strong></td>
                    <td><span class="stok-badge <?= $stok_class ?>"><?= $b['stok'] ?></span></td>
                    <td>
                        <a href="barang-edit.php?id=<?= $b['id'] ?>" class="btn btn-warning btn-icon" title="Edit">✏️</a>
                        <button class="btn btn-success btn-icon" title="Barang Masuk" onclick="openStok(<?= $b['id'] ?>,'<?= htmlspecialchars($b['nama'],ENT_QUOTES) ?>','<?= (int)$b['stok'] ?>','masuk')">📥</button>
                        <button class="btn btn-warning btn-icon" title="Barang Keluar" onclick="openStok(<?= $b['id'] ?>,'<?= htmlspecialchars($b['nama'],ENT_QUOTES) ?>','<?= (int)$b['stok'] ?>','keluar')">📤</button>
                        <a href="barang-upload.php?id=<?= $b['id'] ?>" class="btn btn-purple btn-icon" title="Upload Foto">⬆️</a>
                        <a href="barang-hapus.php?id=<?= $b['id'] ?>" class="btn btn-danger btn-icon" title="Hapus" onclick="return confirm('Hapus barang ini?')">🗑️</a>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table></div>
        <?php else: ?>
        <div class="empty"><span class="em">📦</span>Tidak ada barang<?= $cari?' dengan pencarian "'.htmlspecialchars($cari).'"':'' ?>.</div>
        <?php endif; ?>
    </div>
</div>

<div class="modal-bg" id="modalStok">
    <div class="modal">
        <h3 id="stokTitle">📦 Update Stok</h3>
        <p>Barang: <b id="stokNama"></b> · Stok saat ini: <code id="stokNow"></code></p>
        <form method="POST" action="barang-stok.php">
            <input type="hidden" name="barang_id" id="stokId">
            <input type="hidden" name="arah" id="stokArah">
            <div class="fg"><label>Jumlah (unit)</label><input type="number" name="jumlah" id="stokJumlah" min="1" required placeholder="Contoh: 10"></div>
            <div class="fg"><label>Keterangan (opsional)</label><input type="text" name="keterangan" placeholder="Contoh: restok dari supplier"></div>
            <div class="modal-btns">
                <button type="button" class="btn-cancel" onclick="closeModal('modalStok')">Batal</button>
                <button type="submit" class="btn-confirm" id="stokSubmit">✓ Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('overlay').classList.toggle('show');}
function tick(){const n=new Date();document.getElementById('clock').textContent=[n.getHours(),n.getMinutes(),n.getSeconds()].map(x=>String(x).padStart(2,'0')).join(':');const h=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'],b=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];document.getElementById('date').textContent=h[n.getDay()]+', '+n.getDate()+' '+b[n.getMonth()]+' '+n.getFullYear();}
tick();setInterval(tick,1000);

function openStok(id,nama,stok,arah){
    document.getElementById('stokId').value=id;
    document.getElementById('stokArah').value=arah;
    document.getElementById('stokNama').textContent=nama;
    document.getElementById('stokNow').textContent=stok;
    document.getElementById('stokJumlah').value='';
    document.getElementById('stokJumlah').focus();
    const t=document.getElementById('stokTitle'), s=document.getElementById('stokSubmit');
    if(arah==='masuk'){ t.textContent='📥 Barang Masuk'; s.style.background='linear-gradient(135deg,#16a34a,#15803d)'; s.textContent='✓ Tambah Stok'; }
    else { t.textContent='📤 Barang Keluar'; s.style.background='linear-gradient(135deg,#f59e0b,#d97706)'; s.textContent='✓ Kurangi Stok'; }
    document.getElementById('modalStok').classList.add('show');
}
function closeModal(x){document.getElementById(x).classList.remove('show');}
document.querySelectorAll('.modal-bg').forEach(m=>m.addEventListener('click',e=>{if(e.target===m) m.classList.remove('show');}));
</script>
<script src="../assets/js/micro-animations.js"></script>
</body>
</html>