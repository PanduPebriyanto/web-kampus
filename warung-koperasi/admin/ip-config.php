<?php
session_start();
include '../config/database.php';
include '../auth/check-session.php';
check_admin_session();
$ip_file = '../config/ip_config.txt';
$current_ip = trim(file_get_contents($ip_file));
$msg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_ip = trim($_POST['new_ip']);
    if ($new_ip === 'localhost' || filter_var($new_ip, FILTER_VALIDATE_IP)) {
        file_put_contents($ip_file, $new_ip);
        $msg = "✅ IP berhasil diubah menjadi $new_ip. Refresh halaman untuk melihat perubahan.";
    } else $msg = "❌ Format IP tidak valid!";
}
?>
<!DOCTYPE html>
<html><head><title>IP Configuration</title>
<style>
body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; padding: 20px; display: flex; justify-content: center; }
.box { background: white; padding: 30px; border-radius: 10px; width: 100%; max-width: 500px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
.btn { padding: 10px 20px; background: #00b894; color: white; border: none; border-radius: 5px; cursor: pointer; width: 100%; margin-top: 10px;}
.btn-back { background: #95a5a6; text-decoration: none; padding: 10px; display: block; text-align: center; color: white; border-radius: 5px; margin-top: 10px;}
input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box;}
.ip-display { background: #e3f2fd; padding: 20px; border-radius: 8px; text-align: center; margin: 20px 0; }
.ip-display .ip { font-size: 28px; font-weight: bold; color: #2980b9; font-family: monospace; }
</style></head>
<body>
<div class="box">
    <h2>🌐 Konfigurasi IP Server</h2>
    <div class="ip-display">
        <div style="font-size:12px;color:#666;margin-bottom:5px;">IP Saat Ini:</div>
        <div class="ip"><?= $current_ip ?></div>
    </div>
    <p style="font-size:12px;color:#7f8c8d;">Ubah IP ini jika alamat IP komputer server berubah (misal saat pindah WiFi).</p>
    <?php if ($msg): ?><div style="padding:10px;background:#e8f8f5;border-radius:5px;margin:10px 0;"><?= $msg ?></div><?php endif; ?>
    <form method="POST">
        <label><strong>Masukkan IP Baru:</strong></label>
        <input type="text" name="new_ip" value="<?= $current_ip ?>" required>
        <button type="submit" class="btn">💾 Simpan IP</button>
    </form>
    <a href="dashboard.php" class="btn-back">← Kembali ke Dashboard</a>
</div>
</body></html>