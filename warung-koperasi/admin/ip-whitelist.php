<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/check-session.php';

check_admin_session();

$whitelist_file = __DIR__ . '/../config/ip_whitelist.php';
$success = '';
$error = '';

// Handle Tambah IP
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_ip'])) {
    $ip_baru = trim($_POST['ip_baru']);
    $keterangan = trim($_POST['keterangan']);
    
    if (!filter_var($ip_baru, FILTER_VALIDATE_IP)) {
        $error = "❌ Format IP tidak valid!";
    } else {
        // Baca file whitelist saat ini
        $content = file_get_contents($whitelist_file);
        
        // Cek apakah IP sudah ada
        if (strpos($content, "'$ip_baru'") !== false) {
            $error = "❌ IP sudah terdaftar!";
        } else {
            // Tambahkan IP ke array
            $content = str_replace(
                '// Tambahkan IP lain sesuai kebutuhan',
                "'$ip_baru',  // $keterangan\n    // Tambahkan IP lain sesuai kebutuhan",
                $content
            );
            file_put_contents($whitelist_file, $content);
            $success = "✅ IP $ip_baru berhasil ditambahkan!";
        }
    }
}

// Handle Hapus IP
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['hapus_ip'])) {
    $ip_hapus = trim($_POST['ip_hapus']);
    $content = file_get_contents($whitelist_file);
    
    // Hapus baris yang mengandung IP
    $lines = explode("\n", $content);
    $new_lines = array_filter($lines, function($line) use ($ip_hapus) {
        return strpos($line, "'$ip_hapus'") === false;
    });
    
    file_put_contents($whitelist_file, implode("\n", $new_lines));
    $success = "✅ IP $ip_hapus berhasil dihapus!";
}

// Baca daftar IP yang terdaftar
$content = file_get_contents($whitelist_file);
preg_match_all("/'(\d+\.\d+\.\d+\.\d+)'.*?\/\/\s*(.*)/", $content, $matches);
$registered_ips = [];
for ($i = 0; $i < count($matches[1]); $i++) {
    $registered_ips[] = [
        'ip' => $matches[1][$i],
        'keterangan' => trim($matches[2][$i])
    ];
}

// Baca log blocked access
$log_file = __DIR__ . '/../logs/blocked_access.log';
$blocked_logs = [];
if (file_exists($log_file)) {
    $logs = file($log_file, FILE_IGNORE_NEW_LINES);
    $blocked_logs = array_slice(array_reverse($logs), 0, 50); // 50 terakhir
}

// IP client saat ini
$client_ip = $_SERVER['REMOTE_ADDR'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>IP Whitelist Manager</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: #f4f6f9; }
        .sidebar { width: 250px; background: #0f2027; color: white; position: fixed; height: 100%; padding: 20px; box-sizing: border-box; }
        .sidebar h2 { text-align: center; margin-bottom: 20px; color: #00ffc8; }
        .sidebar a { display: block; color: #a0aec0; text-decoration: none; padding: 12px; margin-bottom: 5px; border-radius: 5px; font-size: 14px; }
        .sidebar a:hover, .sidebar a.active { background: #203a43; color: #00ffc8; }
        .content { margin-left: 250px; padding: 30px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .header h1 { color: #0f2027; }
        .btn { padding: 8px 15px; background: #00b894; color: white; text-decoration: none; border-radius: 5px; border: none; cursor: pointer; }
        .btn-back { background: #95a5a6; }
        .btn-success { background: #27ae60; }
        .btn-danger { background: #e74c3c; }
        .panel { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .panel h2 { color: #0f2027; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; margin-bottom: 15px; }
        .form-row { display: grid; grid-template-columns: 2fr 2fr 1fr; gap: 10px; align-items: end; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #555; }
        .form-group input { width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 15px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; font-size: 13px; }
        th { background: #0f2027; color: white; }
        .badge { padding: 4px 8px; border-radius: 10px; font-size: 11px; font-weight: bold; }
        .badge-allowed { background: #d4edda; color: #155724; }
        .badge-blocked { background: #f8d7da; color: #721c24; }
        .info-box { background: #e3f2fd; padding: 12px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; color: #0c5460; border-left: 4px solid #2196F3; }
        .current-ip { background: #fff3cd; padding: 12px; border-radius: 8px; margin-bottom: 15px; font-size: 14px; color: #856404; border-left: 4px solid #ffc107; }
        .log-box { background: #2c3e50; color: #ecf0f1; padding: 15px; border-radius: 8px; font-family: monospace; font-size: 12px; max-height: 300px; overflow-y: auto; }
        .log-box div { padding: 5px 0; border-bottom: 1px solid #34495e; }
    </style>
</head>
<body>
<div class="sidebar">
    <h2>🏪 Admin Koperasi</h2>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="pesanan.php">🛒 Kelola Pesanan</a>
    <a href="barang.php">📦 Data Barang</a>
    <a href="karyawan.php">👥 Data Karyawan</a>
    <a href="departemen.php">🏢 Departemen</a>
    <a href="laba-rugi.php">💰 Laba Rugi</a>
    <a href="biaya-pendapatan.php">💸 Biaya Operasional</a>
    <a href="kerugian.php">⚠️ Kerugian Barang</a>
    <a href="laporan.php">📈 Laporan Penjualan</a>
    <a href="log-aktivitas.php">📋 Log Aktivitas</a>
    <a href="settings.php">⚙️ Settings</a>
    <a href="ip-config.php">🌐 IP Config</a>
    <a href="ip-whitelist.php" class="active">🔒 IP Whitelist</a>
    <a href="ganti-password.php">🔑 Ganti Password</a>
    <a href="reset-password.php">🔄 Reset Pass Karyawan</a>
    <a href="logout.php" style="background:#c0392b;color:white;text-align:center;margin-top:20px;">🚪 Logout</a>
</div>
<div class="content">
    <div class="header">
        <h1>🔒 IP Whitelist Manager</h1>
        <a href="dashboard.php" class="btn btn-back">← Kembali ke Dashboard</a>
    </div>
    
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    
    <div class="current-ip">
        <strong>📱 IP Perangkat Anda Saat Ini:</strong> <code style="background:white;padding:3px 8px;border-radius:3px;"><?= $client_ip ?></code>
        <br><small>Klik tombol di bawah untuk menambahkan IP ini ke whitelist</small>
    </div>
    
    <div class="panel">
        <h2>➕ Tambah IP Baru</h2>
        <div class="info-box">
            <strong>ℹ️ Info:</strong> Hanya IP yang terdaftar yang bisa mengakses aplikasi. Tambahkan IP perangkat karyawan/admin yang diizinkan.
        </div>
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>Alamat IP</label>
                    <input type="text" name="ip_baru" placeholder="Contoh: 192.168.0.103" required>
                </div>
                <div class="form-group">
                    <label>Keterangan</label>
                    <input type="text" name="keterangan" placeholder="Contoh: HP Admin Budi" required>
                </div>
                <div class="form-group">
                    <button type="submit" name="tambah_ip" class="btn btn-success" style="width:100%;">+ Tambah</button>
                </div>
            </div>
            <div style="text-align:center;margin-top:10px;">
                <button type="button" onclick="document.querySelector('input[name=ip_baru]').value='<?= $client_ip ?>';document.querySelector('input[name=keterangan]').focus();" class="btn" style="background:#3498db;">
                    📱 Tambah IP Saya (<?= $client_ip ?>)
                </button>
            </div>
        </form>
    </div>
    
    <div class="panel">
        <h2>📋 Daftar IP Terdaftar (<?= count($registered_ips) ?>)</h2>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Alamat IP</th>
                    <th>Keterangan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($registered_ips as $index => $item): ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td><code><?= $item['ip'] ?></code></td>
                    <td><?= htmlspecialchars($item['keterangan']) ?></td>
                    <td><span class="badge badge-allowed">✅ Diizinkan</span></td>
                    <td>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Yakin hapus IP <?= $item['ip'] ?>?')">
                            <input type="hidden" name="ip_hapus" value="<?= $item['ip'] ?>">
                            <button type="submit" name="hapus_ip" class="btn btn-danger" style="padding:5px 10px;font-size:11px;">🗑️ Hapus</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($registered_ips) == 0): ?>
                <tr>
                    <td colspan="5" style="text-align:center;padding:20px;color:#999;">
                        Belum ada IP terdaftar. Semua perangkat bisa akses.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div class="panel">
        <h2>🚫 Log Akses Ditolak (50 Terakhir)</h2>
        <?php if (count($blocked_logs) > 0): ?>
        <div class="log-box">
            <?php foreach ($blocked_logs as $log): ?>
                <div><?= htmlspecialchars($log) ?></div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p style="color:#999;text-align:center;padding:20px;">Belum ada akses yang ditolak.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>