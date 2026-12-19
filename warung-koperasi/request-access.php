<?php
$ip_file = __DIR__ . '/config/ip_whitelist.php';
$success = '';
$error = '';
$client_ip = $_SERVER['REMOTE_ADDR'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = trim($_POST['nama']);
    $departemen = trim($_POST['departemen']);
    $no_hp = trim($_POST['no_hp']);
    
    if (empty($nama) || empty($departemen)) {
        $error = "❌ Nama dan departemen wajib diisi!";
    } else {
        $content = file_get_contents($ip_file);
        
        if (strpos($content, "'$client_ip'") !== false) {
            $success = "⚠️ IP Anda sudah terdaftar! Silakan refresh halaman utama.";
        } else {
            $content = str_replace(
                '// Tambahkan IP lain sesuai kebutuhan',
                "'$client_ip',  // $nama - $departemen\n    // Tambahkan IP lain sesuai kebutuhan",
                $content
            );
            file_put_contents($ip_file, $content);
            $success = "✅ Akses berhasil didaftarkan! Silakan buka aplikasi lagi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Akses - Warung Koperasi</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: linear-gradient(135deg, #0f2027 0%, #203a43 50%, #2c5364 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .box { background: white; padding: 30px; border-radius: 15px; max-width: 450px; width: 100%; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
        .icon { text-align: center; font-size: 50px; margin-bottom: 15px; }
        h1 { text-align: center; color: #0f2027; margin-bottom: 10px; font-size: 22px; }
        .subtitle { text-align: center; color: #666; margin-bottom: 25px; font-size: 13px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #555; font-size: 14px; }
        .form-group input, .form-group select { width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 8px; font-size: 14px; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #00ffc8; }
        .btn { width: 100%; padding: 14px; background: linear-gradient(135deg, #00ffc8 0%, #00b894 100%); color: #0f2027; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; margin-top: 10px; }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 15px; font-size: 14px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        .ip-info { background: #e3f2fd; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; border-left: 4px solid #2196F3; }
        .ip-info .ip { font-family: monospace; font-size: 18px; font-weight: bold; color: #2980b9; margin-top: 5px; }
        .links { text-align: center; margin-top: 20px; }
        .links a { color: #00b894; text-decoration: none; font-size: 14px; margin: 0 10px; }
    </style>
</head>
<body>
    <div class="box">
        <div class="icon">🔑</div>
        <h1>Request Akses Aplikasi</h1>
        <p class="subtitle">Warung Koperasi PT. Induro Internasional</p>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
            <a href="index.php" class="btn">🏪 Buka Aplikasi Sekarang</a>
        <?php else: ?>
            <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
            
            <div class="ip-info">
                <div style="font-size:13px;color:#666;">IP Perangkat Anda:</div>
                <div class="ip"><?= $client_ip ?></div>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label>👤 Nama Lengkap</label>
                    <input type="text" name="nama" required placeholder="Contoh: Ahmad Rizki">
                </div>
                <div class="form-group">
                    <label>🏢 Departemen</label>
                    <select name="departemen" required>
                        <option value="">-- Pilih --</option>
                        <option value="Produksi">Produksi</option>
                        <option value="Gudang">Gudang</option>
                        <option value="IT">IT</option>
                        <option value="HRD">HRD</option>
                        <option value="Keuangan">Keuangan</option>
                        <option value="Maintenance">Maintenance</option>
                        <option value="QC">Quality Control</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>📱 No. HP</label>
                    <input type="text" name="no_hp" placeholder="08xxxxxxxxxx">
                </div>
                <button type="submit" class="btn">✓ DAFTARKAN AKSES</button>
            </form>
        <?php endif; ?>
        
        <div class="links">
            <a href="index.php">🏠 Beranda</a>
        </div>
    </div>
</body>
</html>