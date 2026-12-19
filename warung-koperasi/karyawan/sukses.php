<?php
require_once '../auth/check-session.php';
check_karyawan_session();
$transaksi_id = $_SESSION['last_transaksi_id'] ?? 0;
if (!$transaksi_id) { header("Location: dashboard.php"); exit(); }

$transaksi = $conn->query("SELECT * FROM transaksi WHERE id = $transaksi_id")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Pesanan Berhasil</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
body { background: linear-gradient(135deg, #10b981 0%, #059669 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
.box { background: white; padding: 40px; border-radius: 20px; text-align: center; max-width: 500px; width: 100%; box-shadow: 0 20px 60px rgba(0,0,0,0.2); }
.icon { font-size: 80px; margin-bottom: 20px; }
h1 { color: #10b981; margin-bottom: 15px; font-size: 28px; }
p { color: #666; margin-bottom: 20px; line-height: 1.6; }
.info-box { background: #f0fdf4; padding: 20px; border-radius: 12px; margin: 20px 0; border: 2px solid #10b981; }
.info-box .label { font-size: 12px; color: #666; text-transform: uppercase; }
.info-box .value { font-size: 24px; font-weight: bold; color: #0f172a; margin-top: 5px; font-family: monospace; }
.btn { display: inline-block; padding: 12px 25px; background: #10b981; color: white; text-decoration: none; border-radius: 8px; font-weight: bold; margin: 5px; }
.btn:hover { background: #059669; }
.btn-secondary { background: #64748b; }
</style>
</head>
<body>
<div class="box">
    <div class="icon">✅</div>
    <h1>Pesanan Berhasil!</h1>
    <p>Pesanan kamu telah diterima. Silakan tunggu notifikasi dari admin koperasi untuk pengambilan barang.</p>
    
    <div class="info-box">
        <div class="label">Nomor Pesanan Kamu</div>
        <div class="value"><?= $transaksi['no_pesanan'] ?></div>
    </div>
    
    <p style="font-size:14px;"><strong>Total Potong Gaji:</strong> Rp <?= number_format($transaksi['total'], 0, ',', '.') ?></p>
    
    <div style="margin-top:30px;">
        <a href="status.php?id=<?= $transaksi_id ?>" class="btn">📦 Cek Status</a>
        <a href="katalog.php" class="btn btn-secondary">🛒 Belanja Lagi</a>
    </div>
</div>
</body>
</html>