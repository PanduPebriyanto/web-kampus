<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/check-session.php';
check_admin_session();

$whitelist_file = __DIR__ . '/../config/ip_whitelist.php';
$success = '';
$error = '';

// Baca konfigurasi saat ini
$content = file_get_contents($whitelist_file);

// Extract allowed_subnets
preg_match('/\$allowed_subnets\s*=\s*\[(.*?)\];/s', $content, $subnet_match);
$subnet_lines = array_filter(array_map('trim', explode(',', $subnet_match[1] ?? '')), function($l) {
    return !empty($l) && strpos($l, '//') !== 0;
});
$allowed_subnets = array_map(function($l) {
    preg_match("/'([^']+)'/", $l, $m);
    return $m[1] ?? '';
}, $subnet_lines);
$allowed_subnets = array_filter($allowed_subnets);

// Extract blocked_ips
preg_match('/\$blocked_ips\s*=\s*\[(.*?)\];/s', $content, $blocked_match);
$blocked_lines = array_filter(array_map('trim', explode(',', $blocked_match[1] ?? '')), function($l) {
    return !empty($l) && strpos($l, '//') !== 0;
});
$blocked_ips = array_map(function($l) {
    preg_match("/'([^']+)'/", $l, $m);
    return $m[1] ?? '';
}, $blocked_lines);
$blocked_ips = array_filter($blocked_ips);

// Extract security_mode
preg_match("/\\\$security_mode\s*=\s*'([^']+)'/", $content, $mode_match);
$security_mode = $mode_match[1] ?? 'subnet';

// Handle Tambah Subnet
if (isset($_POST['tambah_subnet'])) {
    $subnet_baru = trim($_POST['subnet_baru']);
    if (!preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}$/', $subnet_baru)) {
        $error = "❌ Format subnet tidak valid! Contoh: 192.168.0";
    } elseif (in_array($subnet_baru, $allowed_subnets)) {
        $error = "❌ Subnet sudah ada!";
    } else {
        $content = str_replace(
            '// WiFi Kantor Backup (opsional)',
            "'$subnet_baru',   // Subnet baru\n    // WiFi Kantor Backup (opsional)",
            $content
        );
        file_put_contents($whitelist_file, $content);
        $success = "✅ Subnet $subnet_baru berhasil ditambahkan!";
        header("Location: network-security.php");
        exit();
    }
}

// Handle Hapus Subnet
if (isset($_POST['hapus_subnet'])) {
    $subnet_hapus = trim($_POST['subnet_hapus']);
    $content = str_replace("'$subnet_hapus',", '', $content);
    file_put_contents($whitelist_file, $content);
    $success = "✅ Subnet $subnet_hapus berhasil dihapus!";
    header("Location: network-security.php");
    exit();
}

// Handle Ubah Mode Security
if (isset($_POST['ubah_mode'])) {
    $mode_baru = $_POST['mode_baru'];
    $content = preg_replace(
        "/\\\$security_mode\s*=\s*'[^']+'/",
        "\$security_mode = '$mode_baru'",
        $content
    );
    file_put_contents($whitelist_file, $content);
    $success = "✅ Mode security diubah ke: $mode_baru";
    header("Location: network-security.php");
    exit();
}

// Handle Tambah Blocked IP
if (isset($_POST['tambah_blocked'])) {
    $ip_baru = trim($_POST['ip_blocked']);
    if (!filter_var($ip_baru, FILTER_VALIDATE_IP)) {
        $error = "❌ Format IP tidak valid!";
    } else {
        $content = str_replace(
            '// \'192.168.0.150\',',
            "'$ip_baru',  // Blocked\n    // '192.168.0.150',",
            $content
        );
        file_put_contents($whitelist_file, $content);
        $success = "✅ IP $ip_baru berhasil diblokir!";
        header("Location: network-security.php");
        exit();
    }
}

// Baca log blocked access
$log_file = __DIR__ . '/../logs/blocked_access.log';
$blocked_logs = [];
if (file_exists($log_file)) {
    $logs = file($log_file, FILE_IGNORE_NEW_LINES);
    $blocked_logs = array_slice(array_reverse($logs), 0, 30);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Network Security Manager</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: #f4f6f9; }
        .sidebar { width: 250px; background: #0f2027; color: white; position: fixed; height: 100%; padding: 20px; box-sizing: border-box; overflow-y: auto; }
        .sidebar h2 { text-align: center; margin-bottom: 20px; color: #00ffc8; }
        .sidebar a { display: block; color: #a0aec0; text-decoration: none; padding: 12px; margin-bottom: 5px; border-radius: 5px; font-size: 14px; }
        .sidebar a:hover, .sidebar a.active { background: #203a43; color: #00ffc8; }
        .content { margin-left: 250px; padding: 30px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .btn { padding: 8px 15px; background: #00b894; color: white; text-decoration: none; border-radius: 5px; border: none; cursor: pointer; }
        .btn-back { background: #95a5a6; }
        .btn-success { background: #27ae60; }
        .btn-danger { background: #e74c3c; }
        .panel { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .panel h2 { color: #0f2027; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; margin-bottom: 15px; }
        .form-row { display: grid; grid-template-columns: 2fr 1fr; gap: 10px; align-items: end; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #555; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 15px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; font-size: 13px; }
        th { background: #0f2027; color: white; }
        .badge { padding: 4px 8px; border-radius: 10px; font-size: 11px; font-weight: bold; }
        .badge-allowed { background: #d4edda; color: #155724; }
        .badge-blocked { background: #f8d7da; color: #721c24; }
        .mode-active { background: #00b894; color: white; padding: 5px 10px; border-radius: 5px; font-size: 12px; font-weight: bold; }
        .mode-inactive { background: #e0e0e0; color: #666; padding: 5px 10px; border-radius: 5px; font-size: 12px; }
        .info-box { background: #e3f2fd; padding: 12px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; color: #0c5460; border-left: 4px solid #2196F3; }
        .log-box { background: #2c3e50; color: #ecf0f1; padding: 15px; border-radius: 8px; font-family: monospace; font-size: 11px; max-height: 300px; overflow-y: auto; }
        .log-box div { padding: 5px 0; border-bottom: 1px solid #34495e; word-wrap: break-word; }
        .mode-buttons { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
        .mode-btn { padding: 15px; border: 2px solid #ddd; border-radius: 8px; cursor: pointer; text-align: center; transition: all 0.3s; }
        .mode-btn.active { border-color: #00b894; background: #e8f5e9; }
        .mode-btn h4 { color: #0f2027; margin-bottom: 5px; }
        .mode-btn p { font-size: 11px; color: #666; }
    </style>
</head>
<body>
<div class="sidebar">
    <h2>🏪 Admin Panel</h2>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="pesanan.php">🛒 Kelola Pesanan</a>
    <a href="barang.php">📦 Data Barang</a>
    <a href="karyawan.php">👥 Data Karyawan</a>
    <a href="laba-rugi.php">💰 Laba Rugi</a>
    <a href="log-aktivitas.php">📋 Log Aktivitas</a>
    <a href="network-security.php" class="active">🌐 Network Security</a>
    <a href="settings.php">⚙️ Settings</a>
    <a href="logout.php" style="background:#c0392b;color:white;text-align:center;margin-top:20px;">🚪 Logout</a>
</div>
<div class="content">
    <div class="header">
        <h1>🌐 Network Security Manager</h1>
        <a href="dashboard.php" class="btn btn-back">← Dashboard</a>
    </div>
    
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    
    <div class="info-box">
        <strong>ℹ️ Info:</strong> Sistem menggunakan <strong>Subnet-Based Access Control</strong>. Semua perangkat dalam subnet yang diizinkan (misal: 192.168.0.x) bisa otomatis mengakses aplikasi. Ini lebih praktis daripada whitelist IP satu-satu untuk lingkungan LAN kantor.
    </div>
    
    <!-- MODE SECURITY -->
    <div class="panel">
        <h2>🎛️ Mode Security</h2>
        <form method="POST">
            <div class="mode-buttons">
                <div class="mode-btn <?= $security_mode=='subnet'?'active':'' ?>" onclick="document.querySelector('input[name=mode_baru]').value='subnet';this.form.submit();">
                    <h4>🌐 Subnet Mode</h4>
                    <p>Semua IP dalam subnet boleh akses<br><strong>Rekomendasi untuk LAN kantor</strong></p>
                </div>
                <div class="mode-btn <?= $security_mode=='whitelist'?'active':'' ?>" onclick="document.querySelector('input[name=mode_baru]').value='whitelist';this.form.submit();">
                    <h4>📋 Whitelist Mode</h4>
                    <p>Hanya IP spesifik yang boleh akses<br>Untuk keamanan ketat</p>
                </div>
                <div class="mode-btn <?= $security_mode=='hybrid'?'active':'' ?>" onclick="document.querySelector('input[name=mode_baru]').value='hybrid';this.form.submit();">
                    <h4>🔀 Hybrid Mode</h4>
                    <p>Subnet ATAU whitelist<br>Fleksibel</p>
                </div>
            </div>
            <input type="hidden" name="mode_baru" value="<?= $security_mode ?>">
        </form>
    </div>
    
    <!-- SUBNET DIIZINKAN -->
    <div class="panel">
        <h2>🌍 Subnet yang Diizinkan (<?= count($allowed_subnets) ?>)</h2>
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>Subnet Baru (contoh: 192.168.0)</label>
                    <input type="text" name="subnet_baru" placeholder="192.168.0" required>
                </div>
                <button type="submit" name="tambah_subnet" class="btn btn-success">+ Tambah Subnet</button>
            </div>
        </form>
        <table>
            <thead><tr><th>No</th><th>Subnet</th><th>Range IP</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($allowed_subnets as $i => $subnet): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><code><?= $subnet ?></code></td>
                <td><code><?= $subnet ?>.0</code> - <code><?= $subnet ?>.255</code></td>
                <td>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus subnet <?= $subnet ?>?')">
                        <input type="hidden" name="subnet_hapus" value="<?= $subnet ?>">
                        <button type="submit" name="hapus_subnet" class="btn btn-danger" style="padding:5px 10px;font-size:11px;">🗑️ Hapus</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($allowed_subnets) == 0): ?>
            <tr><td colspan="4" style="text-align:center;color:#999;">Belum ada subnet</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- BLOCKED IP -->
    <div class="panel">
        <h2>🚫 IP yang Diblokir (<?= count($blocked_ips) ?>)</h2>
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>IP yang Diblokir</label>
                    <input type="text" name="ip_blocked" placeholder="192.168.0.150" required>
                </div>
                <button type="submit" name="tambah_blocked" class="btn btn-danger">🚫 Blokir IP</button>
            </div>
        </form>
        <?php if (count($blocked_ips) > 0): ?>
        <table>
            <thead><tr><th>No</th><th>IP Diblokir</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($blocked_ips as $i => $ip): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><code style="color:#e74c3c;"><?= $ip ?></code></td>
                <td><span class="badge badge-blocked">🚫 Blocked</span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p style="color:#999;text-align:center;padding:15px;">Tidak ada IP yang diblokir.</p>
        <?php endif; ?>
    </div>
    
    <!-- LOG BLOCKED ACCESS -->
    <div class="panel">
        <h2>📊 Log Akses Ditolak (30 Terakhir)</h2>
        <?php if (count($blocked_logs) > 0): ?>
        <div class="log-box">
            <?php foreach ($blocked_logs as $log): ?>
            <div><?= htmlspecialchars($log) ?></div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p style="color:#999;text-align:center;padding:15px;">Belum ada akses yang ditolak.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>