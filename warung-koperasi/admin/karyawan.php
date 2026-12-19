<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

// ===== HANDLE HAPUS KARYAWAN (CASCADE + ATOMIK) =====
$error_hapus = '';
if ($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['hapus_karyawan'])) {
    $hid = (int)($_POST['hapus_id'] ?? 0);
    $force = isset($_POST['force']) ? 1 : 0;

    $q = $conn->prepare("SELECT id,nama,username,foto_profil FROM karyawan WHERE id=?");
    $q->bind_param("i",$hid); $q->execute();
    $del = $q->get_result()->fetch_assoc();

    if (!$del) {
        $error_hapus = 'Karyawan tidak ditemukan.';
    } else {
        $ct = $conn->prepare("SELECT COUNT(*) c FROM transaksi WHERE karyawan_id=?");
        $ct->bind_param("i",$hid); $ct->execute();
        $jml_trx = (int)($ct->get_result()->fetch_assoc()['c'] ?? 0);

        if ($jml_trx > 0 && !$force) {
            $error_hapus = 'Karyawan ini punya '.$jml_trx.' transaksi. Centang konfirmasi untuk menghapus riwayat.';
        } else {
            $conn->begin_transaction();
            try {
                $d1 = $conn->prepare("DELETE dt FROM detail_transaksi dt JOIN transaksi t ON dt.transaksi_id=t.id WHERE t.karyawan_id=?");
                $d1->bind_param("i",$hid); $d1->execute();

                $d2 = $conn->prepare("DELETE FROM transaksi WHERE karyawan_id=?");
                $d2->bind_param("i",$hid); $d2->execute();

                $ck = $conn->query("SHOW TABLES LIKE 'permintaan_reset'");
                if ($ck && $ck->num_rows > 0) {
                    $d3 = $conn->prepare("DELETE FROM permintaan_reset WHERE karyawan_id=?");
                    $d3->bind_param("i",$hid); $d3->execute();
                }

                $d4 = $conn->prepare("DELETE FROM karyawan WHERE id=?");
                $d4->bind_param("i",$hid); $d4->execute();

                $conn->commit();

                if (!empty($del['foto_profil'])) {
                    $fp = '../uploads/profil/' . $del['foto_profil'];
                    if (file_exists($fp)) @unlink($fp);
                }

                log_admin_activity($conn, $_SESSION['admin_id'], 'Hapus Karyawan',
                    "Menghapus karyawan '{$del['username']}' (ID $hid)" . ($jml_trx>0 ? " + $jml_trx transaksi" : ""));

                header("Location: karyawan.php?deleted=".urlencode($del['nama']));
                exit();
            } catch (Exception $e) {
                $conn->rollback();
                $error_hapus = 'Gagal hapus: ' . $e->getMessage();
            }
        }
    }
}

// ===== NONAKTIF / AKTIF =====
if (isset($_GET['nonaktifkan'])) {
    $id = (int)$_GET['nonaktifkan'];
    $conn->query("UPDATE karyawan SET status='nonaktif' WHERE id=$id");
    log_admin_activity($conn, $_SESSION['admin_id'], 'Nonaktifkan Karyawan', "Menonaktifkan akun karyawan ID: $id");
    header("Location: karyawan.php"); exit();
}
if (isset($_GET['aktifkan'])) {
    $id = (int)$_GET['aktifkan'];
    $conn->query("UPDATE karyawan SET status='aktif' WHERE id=$id");
    log_admin_activity($conn, $_SESSION['admin_id'], 'Aktifkan Karyawan', "Mengaktifkan akun karyawan ID: $id");
    header("Location: karyawan.php"); exit();
}

// ===== SEARCH & FILTER =====
$cari = trim($_GET['cari'] ?? '');
$filter_status = $_GET['status'] ?? 'semua';
$where = [];
if ($cari !== '') {
    $c = $conn->real_escape_string($cari);
    $where[] = "(k.nama LIKE '%$c%' OR k.username LIKE '%$c%' OR k.nik LIKE '%$c%')";
}
if ($filter_status != 'semua') {
    $fs = $conn->real_escape_string($filter_status);
    $where[] = "k.status = '$fs'";
}
$where_sql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

$karyawan_list = $conn->query("SELECT k.*, d.nama as dept_nama,
    (SELECT COUNT(*) FROM transaksi t WHERE t.karyawan_id=k.id) as jml_transaksi
    FROM karyawan k JOIN departemen d ON k.departemen_id = d.id $where_sql ORDER BY k.created_at DESC");

// ===== STATISTIK =====
$stat_total    = $conn->query("SELECT COUNT(*) c FROM karyawan")->fetch_assoc()['c'] ?? 0;
$stat_aktif    = $conn->query("SELECT COUNT(*) c FROM karyawan WHERE status='aktif'")->fetch_assoc()['c'] ?? 0;
$stat_nonaktif = $conn->query("SELECT COUNT(*) c FROM karyawan WHERE status='nonaktif'")->fetch_assoc()['c'] ?? 0;
$stat_dept     = $conn->query("SELECT COUNT(DISTINCT departemen_id) c FROM karyawan")->fetch_assoc()['c'] ?? 0;

$deleted_msg = $_GET['deleted'] ?? '';
$server_ip = SERVER_IP ?? $_SERVER['SERVER_ADDR'] ?? 'localhost';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Karyawan</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#eef2f7; color:#0f172a; }

/* ===== SIDEBAR ===== */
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

/* ===== HERO ===== */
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

/* ===== STATS ===== */
.stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:24px; }
.stat { background:#fff; border-radius:16px; padding:20px; box-shadow:0 2px 10px rgba(0,0,0,0.05); transition:all .3s; border-left:4px solid var(--ac); }
.stat:hover { transform:translateY(-5px); box-shadow:0 12px 28px rgba(0,0,0,0.1); }
.stat .ic { width:48px; height:48px; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:22px; background:var(--acbg); color:var(--ac); margin-bottom:12px; }
.stat .lbl { font-size:12.5px; color:#64748b; font-weight:600; }
.stat .val { font-size:28px; font-weight:800; color:#0f172a; margin-top:4px; }
.stat .sub { font-size:11px; color:#94a3b8; margin-top:3px; }
.stat.c1{--ac:#1a73e8;--acbg:#e3f2fd;} .stat.c2{--ac:#16a34a;--acbg:#dcfce7;} .stat.c3{--ac:#ef4444;--acbg:#fee2e2;} .stat.c4{--ac:#8b5cf6;--acbg:#ede9fe;}

/* ===== PANEL ===== */
.panel { background:#fff; border-radius:16px; padding:22px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:22px; }
.panel h3 { color:#0f172a; font-size:16px; font-weight:700; margin-bottom:16px; display:flex; align-items:center; gap:8px; }

/* ===== SEARCH + FILTER ===== */
.search-filter { display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap; align-items:flex-end; }
.search-box { flex:1; min-width:220px; position:relative; }
.search-box input { width:100%; padding:11px 14px 11px 42px; border:1.5px solid #e5e7eb; border-radius:12px; font-size:14px; outline:none; background:#fff; transition:all .2s; }
.search-box input:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.12); }
.search-box .si { position:absolute; left:14px; top:50%; transform:translateY(-50%); font-size:16px; opacity:.5; }
.filter-select { padding:11px 14px; border:1.5px solid #e5e7eb; border-radius:12px; font-size:14px; outline:none; background:#fff; cursor:pointer; }
.filter-select:focus { border-color:#1a73e8; }

/* ===== TABLE ===== */
.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th, td { padding:12px 10px; text-align:left; border-bottom:1px solid #eef2f7; font-size:13px; }
th { background:#f8fafc; color:#475569; font-weight:700; font-size:11.5px; text-transform:uppercase; letter-spacing:.5px; position:sticky; top:0; }
tbody tr { transition:background .2s; } tbody tr:hover { background:#f0f7ff; }
.foto { width:40px; height:40px; border-radius:50%; object-fit:cover; background:#e2e8f0; display:flex; align-items:center; justify-content:center; font-size:17px; border:2px solid #e5e7eb; flex-shrink:0; }
.badge { padding:4px 11px; border-radius:20px; font-size:11px; font-weight:700; display:inline-block; }
.badge-aktif { background:#d4edda; color:#155724; }
.badge-nonaktif { background:#f8d7da; color:#721c24; }
.username-cell { font-family:Consolas,monospace; font-size:12px; color:#1a73e8; }
.nik-cell { font-family:Consolas,monospace; font-size:11px; color:#94a3b8; }
.trx-pill { display:inline-block; padding:2px 8px; border-radius:10px; font-size:10px; font-weight:700; background:#e3f2fd; color:#1a73e8; }
.trx-pill.zero { background:#f1f5f9; color:#94a3b8; }

/* ===== BUTTONS ===== */
.btn { padding:8px 16px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:8px; font-size:12px; font-weight:700; border:none; cursor:pointer; display:inline-block; margin-right:5px; box-shadow:0 3px 10px rgba(26,115,232,0.3); transition:all .25s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(26,115,232,0.45); }
.btn-danger { background:linear-gradient(135deg,#ef4444,#dc2626); box-shadow:0 3px 10px rgba(239,68,68,0.3); }
.btn-warning { background:linear-gradient(135deg,#f59e0b,#d97706); box-shadow:0 3px 10px rgba(245,158,11,0.3); }
.btn-success { background:linear-gradient(135deg,#16a34a,#15803d); box-shadow:0 3px 10px rgba(22,163,74,0.3); }
.btn-back { background:#95a5a6; box-shadow:none; }
.btn-sm { padding:6px 10px; font-size:11px; }
.btn-icon { padding:6px 9px; font-size:11px; margin-right:4px; }

.empty { text-align:center; color:#94a3b8; padding:36px; font-size:13px; } .empty .em { font-size:46px; display:block; margin-bottom:10px; }

/* ===== ALERT ===== */
.alert { padding:14px 16px; border-radius:12px; font-size:13px; margin-bottom:18px; display:flex; align-items:center; gap:10px; }
.alert-ok { background:#d4edda; color:#155724; border:1px solid #a5d6a7; }
.alert-err { background:#fdecea; color:#b71c1c; border:1px solid #f5c6cb; }

/* ===== MODAL ===== */
.modal-bg { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:3000; align-items:center; justify-content:center; padding:20px; }
.modal-bg.show { display:flex; }
.modal { background:#fff; border-radius:16px; padding:26px; width:100%; max-width:440px; box-shadow:0 20px 60px rgba(0,0,0,0.3); }
.modal h3 { font-size:18px; color:#0f172a; margin-bottom:8px; }
.modal p { font-size:13px; color:#666; margin-bottom:16px; line-height:1.5; }
.modal code { background:#f1f5f9; padding:2px 6px; border-radius:4px; font-size:12px; color:#1a73e8; }
.modal-btns { display:flex; gap:10px; margin-top:18px; }
.modal-btns button { flex:1; padding:12px; border:none; border-radius:10px; font-size:14px; font-weight:700; cursor:pointer; }
.btn-cancel { background:#f1f5f9; color:#64748b; }

/* ===== MODAL HAPUS (DANGER) ===== */
.danger-box { background:#fef2f2; border:1px solid #fecaca; border-radius:12px; padding:16px; margin-bottom:16px; }
.danger-box .warn { display:flex; align-items:center; gap:10px; font-size:14px; font-weight:800; color:#b91c1c; margin-bottom:8px; }
.danger-box .warn .big { font-size:22px; }
.danger-box .info { font-size:12.5px; color:#7f1d1d; line-height:1.6; }
.danger-box .info strong { color:#b91c1c; }
.danger-box .trx-count { display:inline-block; background:#b91c1c; color:#fff; padding:2px 10px; border-radius:12px; font-size:12px; font-weight:800; }
.confirm-check { display:flex; gap:10px; align-items:flex-start; font-size:13px; color:#444; margin-top:14px; line-height:1.5; cursor:pointer; }
.confirm-check input { margin-top:2px; width:18px; height:18px; accent-color:#ef4444; flex-shrink:0; }
.btn-delete-confirm { background:linear-gradient(135deg,#ef4444,#dc2626); color:#fff; }
.btn-delete-confirm:disabled { background:#fca5a5; cursor:not-allowed; transform:none; box-shadow:none; }

/* ===== RESPONSIVE ===== */
@media (min-width:768px) and (max-width:1023px) {
    .sidebar { width:210px; padding:16px 12px; } .content { margin-left:210px; padding:18px; }
    .stats-grid { grid-template-columns:repeat(2,1fr); }
}
@media (max-width:767px) {
    .hamburger { display:flex; } .sidebar { transform:translateX(-100%); width:250px; box-shadow:10px 0 40px rgba(0,0,0,0.3); } .sidebar.open { transform:translateX(0); }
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
    <a href="pesanan.php"><span class="mi">🛒</span>Kelola Pesanan</a>
    <a href="permintaan-reset.php"><span class="mi">🔑</span>Permintaan Reset</a>
    <div class="section-title">📦 Master</div>
    <a href="barang.php"><span class="mi">📦</span>Data Barang</a>
    <a href="karyawan.php" class="active"><span class="mi">👥</span>Data Karyawan</a>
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

    <!-- HERO -->
    <div class="hero">
        <div class="hblob hblob-1"></div>
        <div class="hblob hblob-2"></div>
        <div class="hero-inner">
            <div class="hero-greet">
                <div class="av">👥</div>
                <div>
                    <h1>Manajemen Karyawan</h1>
                    <p>Kelola data karyawan, aktifkan/nonaktifkan, dan hapus akun</p>
                </div>
            </div>
            <div class="hero-clock">
                <div class="time" id="clock">--:--:--</div>
                <div class="date" id="date">--</div>
            </div>
        </div>
    </div>

    <?php if ($deleted_msg): ?><div class="alert alert-ok">🗑️ Akun "<strong><?= htmlspecialchars($deleted_msg) ?></strong>" berhasil dihapus permanen.</div><?php endif; ?>
    <?php if ($error_hapus): ?><div class="alert alert-err">⚠️ <?= $error_hapus ?></div><?php endif; ?>

    <!-- STATS -->
    <div class="stats-grid">
        <div class="stat c1"><div class="ic">👥</div><div class="lbl">Total Karyawan</div><div class="val"><?= $stat_total ?></div><div class="sub">Terdaftar di sistem</div></div>
        <div class="stat c2"><div class="ic">✅</div><div class="lbl">Aktif</div><div class="val"><?= $stat_aktif ?></div><div class="sub">Dapat login & belanja</div></div>
        <div class="stat c3"><div class="ic">🚫</div><div class="lbl">Nonaktif</div><div class="val"><?= $stat_nonaktif ?></div><div class="sub">Akun dinonaktifkan</div></div>
        <div class="stat c4"><div class="ic">🏢</div><div class="lbl">Departemen</div><div class="val"><?= $stat_dept ?></div><div class="sub">Unit kerja aktif</div></div>
    </div>

    <!-- PANEL TABLE -->
    <div class="panel">
        <h3>📋 Daftar Karyawan Terdaftar (<?= $karyawan_list->num_rows ?>)</h3>

        <form method="GET" class="search-filter">
            <div class="search-box">
                <span class="si">🔍</span>
                <input type="text" name="cari" value="<?= htmlspecialchars($cari) ?>" placeholder="Cari nama, username, atau NIK...">
            </div>
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="semua" <?= $filter_status=='semua'?'selected':'' ?>>Semua Status</option>
                <option value="aktif" <?= $filter_status=='aktif'?'selected':'' ?>>✅ Aktif</option>
                <option value="nonaktif" <?= $filter_status=='nonaktif'?'selected':'' ?>>🚫 Nonaktif</option>
            </select>
            <button type="submit" class="btn">🔍 Cari</button>
            <?php if ($cari || $filter_status!='semua'): ?>
                <a href="karyawan.php" class="btn btn-back">✕ Reset</a>
            <?php endif; ?>
        </form>

        <?php if ($karyawan_list->num_rows > 0): ?>
        <div class="table-wrap"><table>
            <thead>
                <tr><th>Foto</th><th>NIK</th><th>Nama</th><th>Departemen</th><th>Username</th><th>Transaksi</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php while($k = $karyawan_list->fetch_assoc()): ?>
                <tr>
                    <td><?php if($k['foto_profil']): ?><img src="../uploads/profil/<?= $k['foto_profil'] ?>" class="foto"><?php else: ?><div class="foto">👤</div><?php endif; ?></td>
                    <td><span class="nik-cell"><?= $k['nik'] ?></span></td>
                    <td><strong><?= htmlspecialchars($k['nama']) ?></strong></td>
                    <td><?= htmlspecialchars($k['dept_nama']) ?></td>
                    <td><span class="username-cell"><?= $k['username'] ?></span></td>
                    <td><span class="trx-pill <?= $k['jml_transaksi']==0?'zero':'' ?>"><?= $k['jml_transaksi'] ?> trx</span></td>
                    <td><span class="badge badge-<?= $k['status'] ?>"><?= ucfirst($k['status']) ?></span></td>
                    <td>
                        <?php if($k['status']=='aktif'): ?>
                            <a href="?nonaktifkan=<?= $k['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Nonaktifkan karyawan ini?')">🚫 Nonaktifkan</a>
                        <?php else: ?>
                            <a href="?aktifkan=<?= $k['id'] ?>" class="btn btn-sm btn-warning">✅ Aktifkan</a>
                        <?php endif; ?>
                        <button class="btn btn-sm btn-icon" style="background:linear-gradient(135deg,#ef4444,#b91c1c);box-shadow:0 3px 10px rgba(239,68,68,0.3);" title="Hapus Permanen"
                            onclick="openHapus(<?= $k['id'] ?>,'<?= htmlspecialchars($k['nama'],ENT_QUOTES) ?>','<?= htmlspecialchars($k['username'],ENT_QUOTES) ?>','<?= (int)$k['jml_transaksi'] ?>')">🗑️</button>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table></div>
        <?php else: ?>
        <div class="empty"><span class="em">🔍</span>Tidak ada karyawan<?= ($cari||$filter_status!='semua')?' yang cocok dengan filter':'' ?>.</div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL HAPUS -->
<div class="modal-bg" id="modalHapus">
    <div class="modal">
        <h3 style="color:#b91c1c;">🗑️ Hapus Karyawan Permanen</h3>
        <p>Akun: <b id="hNama"></b> (<code id="hUser"></code>)</p>

        <div class="danger-box">
            <div class="warn"><span class="big">⚠️</span> Tindakan ini tidak bisa dibatalkan!</div>
            <div class="info" id="hInfo"></div>
        </div>

        <form method="POST" id="formHapus">
            <input type="hidden" name="hapus_karyawan" value="1">
            <input type="hidden" name="hapus_id" id="hId">
            <input type="hidden" name="force" id="hForce" value="0">
            <label class="confirm-check" id="hCheckWrap" style="display:none;">
                <input type="checkbox" id="hConfirm" onchange="cekHapus()">
                <span>Saya paham seluruh riwayat transaksi karyawan ini akan <strong>dihapus permanen</strong> dan tidak dapat dipulihkan.</span>
            </label>
            <div class="modal-btns">
                <button type="button" class="btn-cancel" onclick="closeModal('modalHapus')">Batal</button>
                <button type="submit" class="btn-delete-confirm" id="hSubmit">🗑️ Hapus Permanen</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleSidebar(){ document.getElementById('sidebar').classList.toggle('open'); document.getElementById('overlay').classList.toggle('show'); }
function tick(){ const n=new Date(); document.getElementById('clock').textContent=[n.getHours(),n.getMinutes(),n.getSeconds()].map(x=>String(x).padStart(2,'0')).join(':'); const h=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'],b=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des']; document.getElementById('date').textContent=h[n.getDay()]+', '+n.getDate()+' '+b[n.getMonth()]+' '+n.getFullYear(); }
tick(); setInterval(tick,1000);

// Hapus
function openHapus(id,nama,user,trx){
    document.getElementById('hId').value=id;
    document.getElementById('hNama').textContent=nama;
    document.getElementById('hUser').textContent=user;
    const info=document.getElementById('hInfo');
    const checkWrap=document.getElementById('hCheckWrap');
    const confirmBox=document.getElementById('hConfirm');
    const submit=document.getElementById('hSubmit');
    confirmBox.checked=false;
    document.getElementById('hForce').value='0';
    if(trx>0){
        info.innerHTML='Karyawan ini memiliki <span class="trx-count">'+trx+' transaksi</span>. Menghapus akun akan ikut menghapus seluruh riwayat transaksinya. Pertimbangkan menggunakan <strong>Nonaktifkan</strong> agar data tetap tersimpan.';
        checkWrap.style.display='flex';
        submit.disabled=true;
    } else {
        info.innerHTML='Karyawan ini <strong>belum memiliki transaksi</strong>. Akun akan dihapus bersih dari sistem.';
        checkWrap.style.display='none';
        submit.disabled=false;
    }
    document.getElementById('modalHapus').classList.add('show');
}
function cekHapus(){
    document.getElementById('hSubmit').disabled = !document.getElementById('hConfirm').checked;
    document.getElementById('hForce').value = document.getElementById('hConfirm').checked ? '1' : '0';
}

function closeModal(x){ document.getElementById(x).classList.remove('show'); }
document.querySelectorAll('.modal-bg').forEach(m=>m.addEventListener('click',e=>{ if(e.target===m) m.classList.remove('show'); }));
</script>
</body>
</html>