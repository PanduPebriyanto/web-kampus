<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

$success = ''; $error = '';

// ===== TAMBAH KATEGORI =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
    $nama = $conn->real_escape_string(trim($_POST['nama']));
    if (empty($nama)) {
        $error = '❌ Nama kategori wajib diisi!';
    } else {
        $cek = $conn->query("SELECT id FROM kategori_biaya WHERE nama = '$nama'");
        if ($cek->num_rows > 0) {
            $error = "❌ Kategori '$nama' sudah ada!";
        } else {
            $conn->query("INSERT INTO kategori_biaya (nama) VALUES ('$nama')");
            log_admin_activity($conn, $_SESSION['admin_id'], 'Tambah Kategori Biaya', $nama);
            $success = "✅ Kategori '$nama' berhasil ditambahkan!";
        }
    }
}

// ===== EDIT KATEGORI (rename, data biaya ikut berubah) =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    $id = (int)$_POST['id'];
    $nama_baru = $conn->real_escape_string(trim($_POST['nama']));
    $lama = $conn->query("SELECT nama FROM kategori_biaya WHERE id = $id")->fetch_assoc();
    
    if ($lama && !empty($nama_baru)) {
        $cek = $conn->query("SELECT id FROM kategori_biaya WHERE nama = '$nama_baru' AND id != $id");
        if ($cek->num_rows > 0) {
            $error = "❌ Kategori '$nama_baru' sudah ada!";
        } else {
            $conn->query("UPDATE kategori_biaya SET nama = '$nama_baru' WHERE id = $id");
            // Update juga data biaya lama yang pakai nama lama
            $lama_safe = $conn->real_escape_string($lama['nama']);
            $conn->query("UPDATE biaya_operasional SET kategori = '$nama_baru' WHERE kategori = '$lama_safe'");
            log_admin_activity($conn, $_SESSION['admin_id'], 'Edit Kategori Biaya', "'{$lama['nama']}' → '$nama_baru'");
            $success = "✅ Kategori diubah jadi '$nama_baru'. Data biaya lama ikut diperbarui!";
        }
    }
}

// ===== HAPUS KATEGORI =====
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $kat = $conn->query("SELECT nama FROM kategori_biaya WHERE id = $id")->fetch_assoc();
    if ($kat) {
        $conn->query("DELETE FROM kategori_biaya WHERE id = $id");
        log_admin_activity($conn, $_SESSION['admin_id'], 'Hapus Kategori Biaya', $kat['nama']);
        $success = "✅ Kategori '{$kat['nama']}' dihapus. (Data biaya lama tetap tersimpan, hanya saran datalist hilang)";
    }
}

$kategori_list = $conn->query("SELECT k.*, 
    (SELECT COUNT(*) FROM biaya_operasional WHERE kategori = k.nama) as jml_pakai 
    FROM kategori_biaya k ORDER BY k.nama");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kelola Kategori Biaya</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#f4f6f9; }
.sidebar { width:250px; background:#0f172a; color:white; position:fixed; height:100%; padding:20px; box-sizing:border-box; overflow-y:auto; }
.sidebar h2 { text-align:center; margin-bottom:20px; color:#00ffc8; font-size:20px; }
.admin-info { background:rgba(255,255,255,0.1); padding:15px; border-radius:8px; margin-bottom:20px; text-align:center; }
.admin-info .nama { font-weight:bold; font-size:14px; }
.sidebar a { display:block; color:#94a3b8; text-decoration:none; padding:12px; margin-bottom:5px; border-radius:5px; font-size:14px; }
.sidebar a:hover, .sidebar a.active { background:#1e293b; color:#00ffc8; }
.sidebar .section-title { font-size:11px; color:#64748b; text-transform:uppercase; margin:15px 0 5px; letter-spacing:1px; }
.content { margin-left:250px; padding:30px; }
.header { display:flex; justify-content:space-between; align-items:center; margin-bottom:30px; flex-wrap:wrap; gap:10px; }
.header h1 { color:#0f172a; font-size:28px; }
.panel { background:white; padding:25px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:20px; }
.panel h3 { color:#0f172a; margin-bottom:20px; padding-bottom:10px; border-bottom:2px solid #f0f0f0; }
.form-add { display:flex; gap:10px; flex-wrap:wrap; }
.form-add input { flex:1; min-width:200px; padding:10px; border:2px solid #ddd; border-radius:6px; }
.btn { padding:10px 20px; background:#00b894; color:white; text-decoration:none; border-radius:6px; font-size:13px; border:none; cursor:pointer; display:inline-block; }
.btn:hover { background:#00a884; }
.btn-sm { padding:5px 10px; font-size:11px; }
.btn-back { background:#95a5a6; }
.btn-warning { background:#f39c12; }
.btn-danger { background:#e74c3c; }
table { width:100%; border-collapse:collapse; }
th, td { padding:12px; text-align:left; border-bottom:1px solid #eee; font-size:13px; }
th { background:#f8f9fa; color:#0f172a; font-weight:600; }
.alert { padding:12px; border-radius:8px; margin-bottom:15px; font-size:14px; }
.alert-success { background:#d4edda; color:#155724; }
.alert-error { background:#f8d7da; color:#721c24; }
.info-box { background:#e3f2fd; padding:12px; border-radius:8px; margin-bottom:15px; font-size:12px; color:#0c5460; border-left:4px solid #2196F3; }
.edit-form { display:flex; gap:5px; align-items:center; }
.edit-form input { padding:6px; border:2px solid #ddd; border-radius:5px; width:160px; }
.pakai-badge { background:#e3f2fd; color:#0c5460; padding:3px 8px; border-radius:10px; font-size:11px; }
.empty { text-align:center; color:#999; padding:30px; }

@media (max-width:768px) {
    body { overflow-x:hidden; }
    .sidebar { position:fixed; top:0; left:0; width:110px; height:100vh; padding:10px 5px; z-index:999; }
    .sidebar h2 { font-size:11px; margin-bottom:8px; }
    .admin-info { display:none; }
    .sidebar a { padding:6px 2px; font-size:9px; margin-bottom:2px; text-align:center; }
    .sidebar .section-title { font-size:8px; text-align:center; margin:6px 0 2px; }
    .content { margin-left:110px; width:calc(100% - 110px); padding:10px 8px; }
    .header h1 { font-size:16px; }
    .btn { padding:6px 10px; font-size:10px; }
    .panel { padding:10px; margin-bottom:10px; }
    .panel h3 { font-size:13px; margin-bottom:10px; }
    .form-add { flex-direction:column; }
    .form-add input { width:100%; min-width:0; }
    .panel table, .table-wrap { display:block; overflow-x:auto; white-space:nowrap; -webkit-overflow-scrolling:touch; }
    th, td { padding:6px 5px; font-size:10px; }
    .edit-form input { width:100px; padding:4px; font-size:10px; }
    .alert { font-size:10px; padding:8px; }
    .info-box { font-size:10px; }
}
@media (max-width:480px) {
    .sidebar { width:100px; }
    .content { margin-left:100px; width:calc(100% - 100px); }
    .header h1 { font-size:14px; }
}
</style>
</head>
<body>
<div class="sidebar">
    <h2>🏪 Admin Koperasi</h2>
    <div class="admin-info"><div class="nama"><?= htmlspecialchars($admin['nama']) ?></div></div>
    <div class="section-title">📊 Utama</div>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="pesanan.php">🛒 Pesanan</a>
    <div class="section-title">📦 Master</div>
    <a href="barang.php">📦 Barang</a>
    <a href="karyawan.php">👥 Karyawan</a>
    <a href="departemen.php">🏢 Dept</a>
    <div class="section-title">💰 Keuangan</div>
    <a href="laba-rugi.php">💰 Laba Rugi</a>
    <a href="biaya-pendapatan.php" class="active">💸 Biaya</a>
    <a href="kerugian.php">⚠️ Kerugian</a>
    <a href="laporan.php">📈 Laporan</a>
    <a href="pengaturan-limit.php">💳 Limit Belanja</a>
    <div class="section-title">⚙️ Sistem</div>
    <a href="log-aktivitas.php">📋 Log Akt</a>
    <a href="log-stok.php">📦 Log Stok</a>
    <a href="settings.php">⚙️ Settings</a>
    <a href="ganti-password.php">🔑 Password</a>
    <a href="logout.php" style="background:#c0392b;color:white;text-align:center;margin-top:10px;">🚪 Logout</a>
</div>

<div class="content">
    <div class="header">
        <h1>🏷️ Kelola Kategori Biaya</h1>
        <a href="biaya-pendapatan.php" class="btn btn-back">← Kembali ke Biaya</a>
    </div>
    
    <div class="info-box">
        ℹ️ Kategori ini muncul sebagai <strong>saran (autocomplete)</strong> saat input biaya. 
        Admin bebas ketik kategori baru — otomatis tersimpan di sini.
    </div>
    
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    
    <div class="panel">
        <h3>➕ Tambah Kategori Baru</h3>
        <form method="POST" class="form-add">
            <input type="text" name="nama" placeholder="Nama kategori (Contoh: Internet & WiFi)" required>
            <button type="submit" name="tambah" class="btn">+ Tambah</button>
        </form>
    </div>
    
    <div class="panel">
        <h3>📋 Daftar Kategori</h3>
        <?php if ($kategori_list->num_rows > 0): ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>No</th><th>Nama Kategori</th><th>Dipakai</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php $no=1; while($k = $kategori_list->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><strong><?= htmlspecialchars($k['nama']) ?></strong></td>
                    <td><span class="pakai-badge"><?= $k['jml_pakai'] ?> transaksi</span></td>
                    <td>
                        <form method="POST" class="edit-form" style="display:inline-flex;">
                            <input type="hidden" name="id" value="<?= $k['id'] ?>">
                            <input type="text" name="nama" value="<?= htmlspecialchars($k['nama']) ?>" required>
                            <button type="submit" name="edit" class="btn btn-sm btn-warning">✏️</button>
                        </form>
                        <a href="?hapus=<?= $k['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus kategori ini? Data biaya lama tetap ada.')">🗑️</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
        <div class="empty">Belum ada kategori.</div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>