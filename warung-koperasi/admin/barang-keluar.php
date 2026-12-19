<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

$id = (int)($_GET['id'] ?? 0);
$barang = $conn->query("SELECT * FROM barang WHERE id = $id")->fetch_assoc();
if (!$barang) { header("Location: barang.php"); exit(); }

$success = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $jumlah = (int)$_POST['jumlah'];
    $jenis = $_POST['jenis']; // keluar, rusak, hilang
    $keterangan = $conn->real_escape_string(trim($_POST['keterangan']));
    
    if ($jumlah > 0 && $jumlah <= $barang['stok']) {
        $stok_sebelum = $barang['stok'];
        $stok_sesudah = $stok_sebelum - $jumlah;
        $conn->query("UPDATE barang SET stok = $stok_sesudah WHERE id = $id");
        
        if ($jenis == 'keluar') {
            log_stok_change($conn, $id, 'keluar', $jumlah, $stok_sebelum, $stok_sesudah, $keterangan, $_SESSION['admin_id']);
        } else {
            // Insert ke tabel kerugian_barang juga
            $conn->query("INSERT INTO kerugian_barang (tanggal, barang_id, jumlah, jenis, keterangan, admin_id) VALUES (NOW(), $id, $jumlah, '$jenis', '$keterangan', {$_SESSION['admin_id']})");
            log_stok_change($conn, $id, $jenis, $jumlah, $stok_sebelum, $stok_sesudah, $keterangan, $_SESSION['admin_id']);
        }
        
        log_admin_activity($conn, $_SESSION['admin_id'], 'Barang Keluar', "Mengurangi stok {$barang['nama']} ($jenis) sebanyak $jumlah");
        $success = "✅ Stok berhasil dikurangi! Stok sekarang: $stok_sesudah";
        $barang['stok'] = $stok_sesudah;
    } else {
        $success = '<div class="alert" style="background:#f8d7da;color:#721c24;padding:12px;border-radius:8px;">❌ Jumlah tidak valid atau melebihi stok!</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Barang Keluar</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
body { background: #f4f6f9; }
.sidebar { width: 250px; background: #0f172a; color: white; position: fixed; height: 100%; padding: 20px; box-sizing: border-box; overflow-y: auto; }
.sidebar h2 { text-align: center; margin-bottom: 20px; color: #00ffc8; font-size: 20px; }
.admin-info { background: rgba(255,255,255,0.1); padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
.admin-info .nama { font-weight: bold; font-size: 14px; }
.sidebar a { display: block; color: #94a3b8; text-decoration: none; padding: 12px; margin-bottom: 5px; border-radius: 5px; font-size: 14px; }
.sidebar a:hover, .sidebar a.active { background: #1e293b; color: #00ffc8; }
.sidebar .section-title { font-size: 11px; color: #64748b; text-transform: uppercase; margin: 15px 0 5px; letter-spacing: 1px; }
.content { margin-left: 250px; padding: 30px; }
.header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
.header h1 { color: #0f172a; font-size: 28px; }
.panel { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
.panel h3 { color: #0f172a; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #f0f0f0; }
.info-box { background: #fee2e2; padding: 20px; border-radius: 12px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
.info-box .label { font-size: 12px; color: #64748b; text-transform: uppercase; }
.info-box .value { font-size: 24px; font-weight: bold; color: #0f172a; }
.form-group { margin-bottom: 20px; }
.form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; font-size: 14px; }
.form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 8px; font-size: 14px; }
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #ef4444; }
.btn { padding: 12px 24px; background: #ef4444; color: white; text-decoration: none; border-radius: 8px; font-size: 14px; border: none; cursor: pointer; display: inline-block; margin-right: 10px; }
.btn:hover { background: #dc2626; }
.btn-back { background: #95a5a6; }
</style>
</head>
<body>
<div class="sidebar">
    <h2>🏪 Admin Panel</h2>
    <div class="admin-info"><div class="nama"><?= htmlspecialchars($admin['nama']) ?></div></div>
    <div class="section-title">📊 Utama</div>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="pesanan.php">🛒 Kelola Pesanan</a>
    <div class="section-title">📦 Data Master</div>
    <a href="barang.php" class="active">📦 Data Barang</a>
    <a href="karyawan.php">👥 Data Karyawan</a>
    <a href="departemen.php">🏢 Departemen</a>
    <div class="section-title">💰 Keuangan</div>
    <a href="laba-rugi.php">💰 Laba Rugi</a>
    <a href="biaya-pendapatan.php">💸 Biaya Operasional</a>
    <a href="kerugian.php">⚠️ Kerugian Barang</a>
    <a href="laporan.php">📈 Laporan Penjualan</a>
    <div class="section-title">⚙️ Sistem</div>
    <a href="log-aktivitas.php">📋 Log Aktivitas</a>
    <a href="log-stok.php">📦 Log Stok</a>
    <a href="settings.php">⚙️ Settings</a>
    <a href="ganti-password.php">🔑 Ganti Password</a>
    <a href="logout.php" style="background:#c0392b;color:white;text-align:center;margin-top:20px;">🚪 Logout</a>
</div>

<div class="content">
    <div class="header">
        <h1>📤 Barang Keluar/Rusak: <?= htmlspecialchars($barang['nama']) ?></h1>
        <a href="barang.php" class="btn btn-back">← Kembali</a>
    </div>
    
    <div class="panel">
        <div class="info-box">
            <div>
                <div class="label">Kode Barang</div>
                <div class="value"><?= $barang['kode_barang'] ?></div>
            </div>
            <div>
                <div class="label">Stok Saat Ini</div>
                <div class="value"><?= $barang['stok'] ?></div>
            </div>
        </div>
        
        <?= $success ?>
        
        <form method="POST">
            <div class="form-group">
                <label>📉 Jenis Pengurangan</label>
                <select name="jenis" required>
                    <option value="keluar">Barang Keluar (Retur/Penyesuaian)</option>
                    <option value="rusak">Barang Rusak</option>
                    <option value="hilang">Barang Hilang</option>
                </select>
            </div>
            <div class="form-group">
                <label>➖ Jumlah</label>
                <input type="number" name="jumlah" required min="1" max="<?= $barang['stok'] ?>" placeholder="Maks: <?= $barang['stok'] ?>">
            </div>
            <div class="form-group">
                <label>📝 Keterangan</label>
                <textarea name="keterangan" rows="3" placeholder="Alasan pengurangan stok" required></textarea>
            </div>
            <button type="submit" class="btn">✓ Kurangi Stok</button>
            <a href="barang.php" class="btn btn-back">Batal</a>
        </form>
    </div>
</div>
</body>
</html>