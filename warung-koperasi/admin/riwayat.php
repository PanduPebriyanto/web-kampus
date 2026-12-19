<?php
require_once '../auth/check-session.php';
check_admin_session();

$admin = get_admin_data($conn);

$filter = $_GET['status'] ?? 'selesai';
$where = "WHERE t.status = '$filter'";

$riwayat = $conn->query("SELECT t.*, k.nama as karyawan_nama, d.nama as dept_nama, a.nama as admin_nama
    FROM transaksi t 
    JOIN karyawan k ON t.karyawan_id = k.id 
    JOIN departemen d ON k.departemen_id = d.id 
    LEFT JOIN admin a ON t.admin_id = a.id 
    $where
    ORDER BY t.created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Riwayat Transaksi Admin</title>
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
.filter-bar { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
.filter-btn { padding: 8px 16px; background: #e0e0e0; color: #333; text-decoration: none; border-radius: 20px; font-size: 13px; }
.filter-btn.active { background: #00b894; color: white; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; font-size: 13px; }
th { background: #f8f9fa; color: #0f172a; font-weight: 600; }
.badge { padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: bold; }
.badge-selesai { background: #d1ecf1; color: #0c5460; }
.badge-dibatalkan { background: #f8d7da; color: #721c24; }
.btn { padding: 6px 12px; background: #00b894; color: white; text-decoration: none; border-radius: 6px; font-size: 12px; border: none; cursor: pointer; display: inline-block; }
.btn:hover { background: #00a884; }
.btn-back { background: #95a5a6; padding: 10px 20px; }
.empty { text-align: center; color: #999; padding: 30px; }
</style>
</head>
<body>
<div class="sidebar">
    <h2>🏪 Admin Koperasi</h2>
    <div class="admin-info"><div class="nama"><?= htmlspecialchars($admin['nama']) ?></div></div>
    <div class="section-title">📊 Utama</div>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="pesanan.php">🛒 Kelola Pesanan</a>
    <div class="section-title">📦 Data Master</div>
    <a href="barang.php">📦 Data Barang</a>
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
    <a href="riwayat.php" class="active">📜 Riwayat</a>
    <a href="settings.php">⚙️ Settings</a>
    <a href="ganti-password.php">🔑 Ganti Password</a>
    <a href="logout.php" style="background:#c0392b;color:white;text-align:center;margin-top:20px;">🚪 Logout</a>
</div>

<div class="content">
    <div class="header">
        <h1>📜 Riwayat Transaksi</h1>
        <a href="dashboard.php" class="btn btn-back">← Kembali</a>
    </div>
    
    <div class="panel">
        <h3>Filter Riwayat</h3>
        <div class="filter-bar">
            <a href="riwayat.php?status=selesai" class="filter-btn <?= $filter=='selesai'?'active':'' ?>">✅ Selesai</a>
            <a href="riwayat.php?status=dibatalkan" class="filter-btn <?= $filter=='dibatalkan'?'active':'' ?>">❌ Dibatalkan</a>
        </div>
        
        <?php if ($riwayat->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>No. Pesanan</th>
                    <th>Karyawan</th>
                    <th>Dept</th>
                    <th>Total</th>
                    <th>Admin PJ</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $riwayat->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= $row['no_pesanan'] ?></strong></td>
                    <td><?= htmlspecialchars($row['karyawan_nama']) ?></td>
                    <td><?= htmlspecialchars($row['dept_nama']) ?></td>
                    <td>Rp <?= number_format($row['total'], 0, ',', '.') ?></td>
                    <td><?= htmlspecialchars($row['admin_nama'] ?? '-') ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                    <td><span class="badge badge-<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span></td>
                    <td><a href="pesanan-detail.php?id=<?= $row['id'] ?>" class="btn">Detail</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty">Tidak ada riwayat dengan status ini.</div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>