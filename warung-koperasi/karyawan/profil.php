<?php
session_start();
include '../config/database.php';
include '../auth/check-session.php';
check_karyawan_session();
$k = get_karyawan_data($conn);

// ===== AUTO-DETEKSI KOLOM (anti-error) =====
$kolom_email = $conn->query("SHOW COLUMNS FROM karyawan LIKE 'email'")->num_rows > 0;
$kolom_no_hp = $conn->query("SHOW COLUMNS FROM karyawan LIKE 'no_hp'")->num_rows > 0;

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $nama = trim($_POST['nama'] ?? '');

    if (empty($nama)) {
        $error = 'Nama wajib diisi';
    } else {
        $foto = $k['foto_profil'];
        if (!empty($_FILES['foto']['name'])) {
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            $info = @getimagesize($_FILES['foto']['tmp_name']);
            if ($info && in_array($ext, ['jpg','jpeg','png']) && $_FILES['foto']['size'] < 2*1024*1024) {
                $dir = '../uploads/profil/';
                if (!is_dir($dir)) mkdir($dir, 0777, true);
                $nama_file = 'k'.$k['id'].'_'.time().'.'.$ext;
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $dir.$nama_file)) {
                    if (!empty($foto) && file_exists($dir.$foto)) unlink($dir.$foto);
                    $foto = $nama_file;
                }
            } else {
                $error = 'Foto harus JPG/PNG, maks 2MB';
            }
        }

        if (empty($error)) {
            $fields = ['nama=?', 'foto_profil=?'];
            $values = [$nama, $foto];
            $types = 'ss';
            
            if ($kolom_email) {
                $fields[] = 'email=?';
                $values[] = trim($_POST['email'] ?? '');
                $types .= 's';
            }
            if ($kolom_no_hp) {
                $fields[] = 'no_hp=?';
                $values[] = trim($_POST['no_hp'] ?? '');
                $types .= 's';
            }
            
            $values[] = $k['id'];
            $types .= 'i';
            
            $sql = "UPDATE karyawan SET " . implode(',', $fields) . " WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$values);
            
            if ($stmt->execute()) {
                $success = '✅ Profil berhasil diperbarui';
                $k = get_karyawan_data($conn);
            } else {
                $error = 'Gagal: ' . $stmt->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profil Saya</title>
<link rel="stylesheet" href="../assets/css/micro-animations.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#e2e8f0; }
.app { max-width:520px; margin:0 auto; min-height:100vh; background:#f5f7fa; padding-bottom:80px; }
@media (max-width:767px){ body{background:#f5f7fa;} .app{box-shadow:none;} }
@media (min-width:1024px){ .app{max-width:1200px !important; box-shadow:0 0 60px rgba(0,0,0,0.12) !important;} }

.topbar { background:linear-gradient(135deg,#1a73e8,#0d47a1); color:#fff; padding:16px; border-radius:0 0 22px 22px; }
.topbar h1 { font-size:19px; font-weight:700; }

.profile-header { background:#fff; border-radius:16px; padding:24px; margin:16px; text-align:center; box-shadow:0 1px 6px rgba(0,0,0,0.06); transition:all .3s; }
.profile-header:hover { transform:translateY(-3px); box-shadow:0 8px 20px rgba(0,0,0,0.1); }
.profile-header img { width:100px; height:100px; border-radius:50%; object-fit:cover; border:4px solid #1a73e8; box-shadow:0 0 20px rgba(26,115,232,0.3); margin-bottom:12px; }
.profile-header .ph { width:100px; height:100px; border-radius:50%; background:#e3f2fd; display:flex; align-items:center; justify-content:center; font-size:48px; margin:0 auto 12px; }
.profile-header .nama { font-size:20px; font-weight:800; color:#0f172a; }
.profile-header .dept { font-size:13px; color:#64748b; margin-top:4px; }

.form-section { background:#fff; border-radius:16px; padding:20px; margin:0 16px 16px; box-shadow:0 1px 6px rgba(0,0,0,0.06); }
.form-section h3 { font-size:16px; font-weight:700; margin-bottom:16px; color:#0f172a; display:flex; align-items:center; gap:8px; }
.form-group { margin-bottom:16px; }
.form-group label { display:block; font-size:12px; color:#64748b; font-weight:600; margin-bottom:6px; }
.form-group input { width:100%; padding:12px 14px; border:1.5px solid #e5e7eb; border-radius:10px; font-size:14px; outline:none; transition:all .3s; }
.form-group input:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.1); }

.btn { width:100%; padding:14px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; border:none; border-radius:12px; font-size:15px; font-weight:700; cursor:pointer; box-shadow:0 4px 14px rgba(26,115,232,0.35); transition:all .3s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(26,115,232,0.5); }
.btn:active { transform:scale(0.98); }

.alert { padding:12px 16px; border-radius:12px; font-size:13px; margin-bottom:16px; }
.alert-ok { background:#d4edda; color:#155724; border:1px solid #a5d6a7; }
.alert-err { background:#fdecea; color:#b71c1c; border:1px solid #f5c6cb; }

.info-row { display:flex; justify-content:space-between; padding:12px 0; border-bottom:1px solid #f1f5f9; font-size:13px; }
.info-row:last-child { border-bottom:none; }
.info-row .label { color:#64748b; }
.info-row .value { font-weight:700; color:#0f172a; }

/* ===== TOMBOL PENGATURAN AKUN (kalem) ===== */
.account-btn {
    display:block;
    padding:13px;
    background:#f1f5f9;
    color:#475569;
    border-radius:10px;
    text-align:center;
    text-decoration:none;
    font-weight:700;
    font-size:14px;
    margin-bottom:10px;
    transition:all .3s;
    border:1.5px solid #e5e7eb;
}
.account-btn:last-child { margin-bottom:0; }
.account-btn:hover { transform:translateY(-2px); }
.account-btn.pass:hover { border-color:#1a73e8; color:#1a73e8; background:#e3f2fd; }
.account-btn.out:hover { border-color:#ef4444; color:#ef4444; background:#fee2e2; }

.hidden { display:none !important; }
</style>
</head>
<body>
<div class="app">
    <div class="topbar">
        <h1>👤 Profil Saya</h1>
    </div>

    <?php if ($success): ?><div class="alert alert-ok" style="margin:16px 16px 0;"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-err" style="margin:16px 16px 0;">⚠️ <?= $error ?></div><?php endif; ?>

    <div class="profile-header animate-on-scroll">
        <?php if (!empty($k['foto_profil'])): ?>
            <img src="../uploads/profil/<?= $k['foto_profil'] ?>" alt="foto">
        <?php else: ?>
            <div class="ph">👤</div>
        <?php endif; ?>
        <div class="nama"><?= htmlspecialchars($k['nama']) ?></div>
        <div class="dept">🏢 <?= htmlspecialchars($k['dept_nama'] ?? '-') ?> · NIK: <?= $k['nik'] ?></div>
    </div>

    <div class="form-section animate-on-scroll">
        <h3>📝 Informasi Akun</h3>
        <div class="info-row"><span class="label">Username</span><span class="value"><?= htmlspecialchars($k['username']) ?></span></div>
        <div class="info-row"><span class="label">NIK</span><span class="value"><?= $k['nik'] ?></span></div>
        <div class="info-row"><span class="label">Departemen</span><span class="value"><?= htmlspecialchars($k['dept_nama'] ?? '-') ?></span></div>
        <div class="info-row"><span class="label">Status</span><span class="value" style="color:<?= $k['status']=='aktif'?'#16a34a':'#ef4444' ?>"><?= ucfirst($k['status']) ?></span></div>
        <?php if ($kolom_email && !empty($k['email'])): ?>
        <div class="info-row"><span class="label">Email</span><span class="value"><?= htmlspecialchars($k['email']) ?></span></div>
        <?php endif; ?>
        <?php if ($kolom_no_hp && !empty($k['no_hp'])): ?>
        <div class="info-row"><span class="label">No. HP</span><span class="value"><?= htmlspecialchars($k['no_hp']) ?></span></div>
        <?php endif; ?>
    </div>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-section animate-on-scroll">
            <h3>✏️ Edit Profil</h3>
            <div class="form-group">
                <label>Nama Lengkap *</label>
                <input type="text" name="nama" value="<?= htmlspecialchars($k['nama']) ?>" required>
            </div>
            <?php if ($kolom_email): ?>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($k['email'] ?? '') ?>">
            </div>
            <?php endif; ?>
            <?php if ($kolom_no_hp): ?>
            <div class="form-group">
                <label>No. HP</label>
                <input type="tel" name="no_hp" value="<?= htmlspecialchars($k['no_hp'] ?? '') ?>">
            </div>
            <?php endif; ?>
            <div class="form-group">
                <label>Foto Profil</label>
                <input type="file" name="foto" accept="image/*">
            </div>
            <button type="submit" name="update" class="btn ripple">💾 Simpan Perubahan</button>
        </div>
    </form>

    <!-- ===== PENGATURAN AKUN (pengganti "Zona Berbahaya") ===== -->
    <div class="form-section animate-on-scroll" style="margin-bottom:16px;">
        <h3>⚙️ Pengaturan Akun</h3>
        <a href="lupa-password.php" class="account-btn pass">🔑 Ganti Password</a>
        <a href="logout.php" class="account-btn out">🚪 Keluar</a>
    </div>

</div>

<?php $active = 'profil'; include '../partials/bottom-nav.php'; ?>
<?php include '../partials/chatbot.php'; ?>
<script src="../assets/js/micro-animations.js"></script>
<script>
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, idx) => {
        if (entry.isIntersecting) {
            setTimeout(() => entry.target.classList.add('visible'), idx * 80);
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.1 });
document.querySelectorAll('.animate-on-scroll').forEach(el => observer.observe(el));

<?php if ($success): ?>
setTimeout(() => {
    const toast = document.createElement('div');
    toast.className = 'toast success';
    toast.textContent = '<?= str_replace("'", "\\'", $success) ?>';
    document.body.appendChild(toast);
    setTimeout(() => { toast.classList.add('fade-out'); setTimeout(()=>toast.remove(), 400); }, 2500);
}, 500);
<?php endif; ?>
</script>
</body>
</html>