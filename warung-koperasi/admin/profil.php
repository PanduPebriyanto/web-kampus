<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/check-session.php';

check_admin_session();

$admin_id = $_SESSION['admin_id'];
$admin = $conn->query("SELECT * FROM admin WHERE id = $admin_id")->fetch_assoc();

$success = '';
$error = '';

// Handle Hapus Foto
if (isset($_POST['hapus_foto'])) {
    require_once __DIR__ . '/../auth/helpers.php';
    
    if ($admin['foto_profil']) {
        delete_file('profil', $admin['foto_profil']);
        $conn->query("UPDATE admin SET foto_profil = NULL WHERE id = $admin_id");
        $success = "✅ Foto profil berhasil dihapus!";
        $admin = $conn->query("SELECT * FROM admin WHERE id = $admin_id")->fetch_assoc();
    } else {
        $error = "❌ Tidak ada foto untuk dihapus!";
    }
}

// Handle Update Profil
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['hapus_foto'])) {
    $nama = $conn->real_escape_string($_POST['nama']);
    $email = $conn->real_escape_string($_POST['email']);
    $no_hp = $conn->real_escape_string($_POST['no_hp']);
    
    // Upload foto jika ada
    $foto_update = '';
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] == 0) {
        require_once __DIR__ . '/../auth/helpers.php';
        $new_foto = upload_file($_FILES['foto_profil'], 'profil', 'ADMIN_' . $admin_id . '_');
        if ($new_foto) {
            if ($admin['foto_profil']) delete_file('profil', $admin['foto_profil']);
            $foto_update = ", foto_profil = '$new_foto'";
        }
    }
    
    $conn->query("UPDATE admin SET nama='$nama', email='$email', no_hp='$no_hp' $foto_update WHERE id=$admin_id");
    $_SESSION['admin_nama'] = $nama;
    $success = "✅ Profil berhasil diupdate!";
    $admin = $conn->query("SELECT * FROM admin WHERE id = $admin_id")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Profil Admin - Warung Koperasi</title>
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
        .btn-warning { background: #f39c12; color: #333; }
        .panel { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); max-width: 700px; }
        .panel h2 { color: #0f2027; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #555; }
        .form-group input { width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        .form-group input[readonly] { background: #f8f9fa; color: #666; }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 15px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        .foto-container { text-align: center; margin-bottom: 20px; position: relative; }
        .foto-preview { width: 150px; height: 150px; border-radius: 50%; object-fit: cover; margin: 10px auto; border: 4px solid #00b894; }
        .foto-placeholder { width: 150px; height: 150px; border-radius: 50%; background: #e0e0e0; display: flex; align-items: center; justify-content: center; font-size: 60px; margin: 10px auto; }
        .btn-hapus-foto { 
            display: inline-block; 
            margin-top: 10px; 
            padding: 8px 20px; 
            background: #e74c3c; 
            color: white; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            font-size: 14px;
        }
        .btn-hapus-foto:hover { background: #c0392b; }
        .info-box { background: #e3f2fd; padding: 12px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; color: #0c5460; border-left: 4px solid #2196F3; }
        .foto-actions { text-align: center; margin-top: 10px; }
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
    <a href="profil.php" class="active">👤 Profil Saya</a>
    <a href="ganti-password.php">🔑 Ganti Password</a>
    <a href="logout.php" style="background:#c0392b;color:white;text-align:center;margin-top:20px;">🚪 Logout</a>
</div>
<div class="content">
    <div class="header">
        <h1>👤 Profil Admin</h1>
        <a href="dashboard.php" class="btn btn-back">← Kembali ke Dashboard</a>
    </div>
    
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    
    <div class="panel">
        <h2>📋 Edit Profil Admin</h2>
        
        <div class="info-box">
            <strong>ℹ️ Info:</strong> Ubah nama Anda di sini agar sesuai dengan nama asli petugas koperasi. Perubahan akan langsung terlihat di dashboard.
        </div>
        
        <div class="foto-container">
            <?php if ($admin['foto_profil']): ?>
                <img src="../uploads/profil/<?= $admin['foto_profil'] ?>" class="foto-preview" id="fotoPreview">
                <div class="foto-actions">
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus foto profil?')">
                        <button type="submit" name="hapus_foto" class="btn-hapus-foto">🗑️ Hapus Foto</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="foto-placeholder">👨‍💼</div>
                <p style="color:#999;font-size:13px;margin-top:10px;">Belum ada foto profil</p>
            <?php endif; ?>
        </div>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>🆔 ID Admin</label>
                <input type="text" value="<?= $admin['id'] ?>" readonly>
            </div>
            
            <div class="form-group">
                <label>👤 Username (tidak bisa diubah)</label>
                <input type="text" value="<?= htmlspecialchars($admin['username']) ?>" readonly>
            </div>
            
            <div class="form-group">
                <label>📝 Nama Lengkap <span style="color:red;">*</span></label>
                <input type="text" name="nama" value="<?= htmlspecialchars($admin['nama']) ?>" required placeholder="Masukkan nama lengkap Anda">
            </div>
            
            <div class="form-group">
                <label>📧 Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($admin['email'] ?? '') ?>" placeholder="Contoh: admin@induro.com">
            </div>
            
            <div class="form-group">
                <label>📱 No. HP</label>
                <input type="text" name="no_hp" value="<?= htmlspecialchars($admin['no_hp'] ?? '') ?>" placeholder="Contoh: 081234567890">
            </div>
            
            <div class="form-group">
                <label>📸 <?= $admin['foto_profil'] ? 'Ganti Foto Profil' : 'Upload Foto Profil' ?></label>
                <input type="file" name="foto_profil" accept="image/*" onchange="previewFoto(this)">
                <small style="color:#666;">Format: JPG/PNG, Max: 2MB</small>
            </div>
            
            <div class="form-group">
                <label>🏷️ Level</label>
                <input type="text" value="<?= ucfirst($admin['level']) ?>" readonly style="background:#f8f9fa;">
            </div>
            
            <div class="form-group">
                <label>📅 Bergabung Sejak</label>
                <input type="text" value="<?= date('d/m/Y H:i', strtotime($admin['created_at'])) ?>" readonly style="background:#f8f9fa;">
            </div>
            
            <button type="submit" class="btn btn-success" style="width:100%;padding:12px;font-size:16px;">✓ Simpan Perubahan</button>
        </form>
    </div>
</div>

<script>
function previewFoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const container = document.querySelector('.foto-container');
            container.innerHTML = '<img src="' + e.target.result + '" class="foto-preview" id="fotoPreview"><div class="foto-actions"><p style="color:#27ae60;font-size:13px;">✓ Foto baru akan disimpan saat klik "Simpan Perubahan"</p></div>';
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
</body>
</html>