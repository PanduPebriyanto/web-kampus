<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);
$server_ip = defined('SERVER_IP') ? SERVER_IP : ($_SERVER['SERVER_ADDR'] ?? 'localhost');

$error=''; $success='';

if ($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['update_profil'])) {
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $foto  = $admin['foto_profil'] ?? null;

    if ($nama==='') $error='Nama lengkap wajib diisi.';
    else {
        if (!empty($_FILES['foto']['name'])) {
            $ext  = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            $info = @getimagesize($_FILES['foto']['tmp_name']);
            if ($info && in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG]) && $_FILES['foto']['size'] < 2*1024*1024) {
                $dir='../uploads/profil/'; if(!is_dir($dir)) mkdir($dir,0777,true);
                $nf='admin_'.$admin['id'].'_'.time().'.'.$ext;
                if (move_uploaded_file($_FILES['foto']['tmp_name'],$dir.$nf)) {
                    if(!empty($foto)&&file_exists($dir.$foto)) unlink($dir.$foto);
                    $foto=$nf;
                } else $error='Gagal simpan foto.';
            } else $error='Foto harus JPG/PNG valid, maks 2MB.';
        }
        if (empty($error)) {
            $st=$conn->prepare("UPDATE admin SET nama=?, email=?, no_hp=?, foto_profil=? WHERE id=?");
            $st->bind_param("ssssi",$nama,$email,$no_hp,$foto,$admin['id']);
            if($st->execute()){ $success='✅ Profil berhasil diperbarui.'; log_admin_activity($conn,$admin['id'],'Update Profil','Admin memperbarui profil'); }
            else $error='Gagal: '.$st->error;
        }
    }
    $admin = get_admin_data($conn); // refresh
}

if (isset($_POST['hapus_foto'])) {
    if(!empty($admin['foto_profil'])){
        $dir='../uploads/profil/';
        if(file_exists($dir.$admin['foto_profil'])) unlink($dir.$admin['foto_profil']);
        $conn->query("UPDATE admin SET foto_profil=NULL WHERE id={$admin['id']}");
        log_admin_activity($conn,$admin['id'],'Hapus Foto Profil','Admin menghapus foto profil');
        $admin = get_admin_data($conn);
        $success='✅ Foto dihapus.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Edit Profil Admin</title>
<style>
/* ===== JAMIN FULL-WIDTH (double safety) ===== */
.content { margin-left:260px !important; padding:24px !important; max-width:100% !important; }
.panel { max-width:100% !important; width:100% !important; }
.form-wrap { display:grid; grid-template-columns:1.3fr 1fr; gap:22px; }
@media (max-width:1023px){ .form-wrap { grid-template-columns:1fr; } }
@media (max-width:767px){ .content { margin-left:0 !important; padding:70px 14px 24px !important; } }

/* ===== HERO ===== */
.hero { position:relative; overflow:hidden; color:#fff; border-radius:20px; padding:28px 30px; background:radial-gradient(circle at 15% 30%, rgba(255,255,255,0.14) 0%, transparent 45%), linear-gradient(135deg,#1e3a8a 0%,#1a73e8 55%,#0ea5e9 100%); margin-bottom:24px; }
.hero::before { content:''; position:absolute; inset:0; background-image:radial-gradient(circle, rgba(255,255,255,0.07) 1px, transparent 1px); background-size:22px 22px; pointer-events:none; }
.hblob { position:absolute; border-radius:50%; filter:blur(50px); opacity:.45; pointer-events:none; animation:hfloat 9s ease-in-out infinite; }
.hblob-1 { width:220px; height:220px; background:#22d3ee; top:-70px; right:5%; }
.hblob-2 { width:180px; height:180px; background:#3b82f6; bottom:-60px; left:30%; animation-delay:3s; }
@keyframes hfloat { 0%,100%{transform:translate(0,0) scale(1);} 50%{transform:translate(25px,-20px) scale(1.12);} }
.hero-inner { position:relative; z-index:2; display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; }
.hero-greet { display:flex; align-items:center; gap:16px; }
.hero-greet .av { width:64px; height:64px; border-radius:50%; border:3px solid rgba(255,255,255,0.6); background:rgba(255,255,255,0.15); display:flex; align-items:center; justify-content:center; font-size:28px; box-shadow:0 0 24px rgba(34,211,238,0.5); animation:apulse 3s ease-in-out infinite; }
@keyframes apulse { 0%,100%{transform:scale(1);} 50%{transform:scale(1.06);} }
.hero-greet h1 { font-size:24px; font-weight:800; margin:0; }
.hero-greet p { font-size:13px; opacity:.85; margin-top:3px; }
.hero-right { display:flex; align-items:center; gap:16px; }
.hero-clock { text-align:right; }
.hero-clock .time { font-size:24px; font-weight:800; font-family:Consolas,monospace; }
.hero-clock .date { font-size:12px; opacity:.8; margin-top:2px; }
.btn-back-hero { background:rgba(255,255,255,0.18); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.3); color:#fff; padding:10px 18px; border-radius:10px; text-decoration:none; font-size:13px; font-weight:700; transition:all .25s; display:inline-flex; align-items:center; gap:7px; }
.btn-back-hero:hover { background:rgba(255,255,255,0.3); transform:translateX(-3px); }

/* ===== FORM ===== */
.fg { margin-bottom:18px; } .fg label { display:block; margin-bottom:7px; font-weight:600; color:#475569; font-size:13px; }
.fg input { width:100%; padding:12px 14px; border:1.5px solid #e5e7eb; border-radius:11px; font-size:14px; outline:none; transition:all .2s; }
.fg input:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.12); }
.fg input[readonly] { background:#f8fafc; color:#94a3b8; }
.hint { font-size:11px; color:#94a3b8; margin-top:5px; }

/* ===== PREVIEW FOTO ===== */
.preview { text-align:center; padding:24px; background:#f8fafc; border-radius:14px; }
.preview img, .preview .ph { width:150px; height:150px; border-radius:50%; object-fit:cover; border:4px solid #22d3ee; box-shadow:0 0 30px rgba(34,211,238,0.4); margin:0 auto 16px; display:flex; align-items:center; justify-content:center; font-size:60px; background:#e2e8f0; }
.preview .nm { font-size:18px; font-weight:800; } .preview .un { font-size:13px; color:#64748b; margin-top:2px; }

.btn { padding:12px 24px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:11px; font-size:14px; font-weight:700; border:none; cursor:pointer; display:inline-flex; align-items:center; gap:8px; box-shadow:0 4px 14px rgba(26,115,232,0.35); transition:all .25s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(26,115,232,0.5); }
.btn-success { background:linear-gradient(135deg,#16a34a,#15803d); }
.btn-danger { background:linear-gradient(135deg,#ef4444,#dc2626); }
.btn-back { background:#95a5a6; box-shadow:none; }
.alert { padding:14px 16px; border-radius:12px; font-size:13px; margin-bottom:18px; }
.alert-ok { background:#d4edda; color:#155724; border:1px solid #a5d6a7; }
.alert-err { background:#fdecea; color:#b71c1c; border:1px solid #f5c6cb; }
.v2badge { position:absolute; top:14px; right:16px; z-index:3; background:rgba(255,255,255,0.2); border:1px solid rgba(255,255,255,0.3); color:#fff; font-size:10px; font-weight:800; padding:4px 10px; border-radius:20px; letter-spacing:1px; }
</style>
</head>
<body>
<?php $active='settings'; include '../partials/admin-sidebar.php'; ?>

<div class="content">
    <div class="hero">
        <div class="hblob hblob-1"></div><div class="hblob hblob-2"></div>
        <span class="v2badge">✅ v2 TERPASANG</span>
        <div class="hero-inner">
            <div class="hero-greet"><div class="av">⚙️</div><div><h1>Edit Profil Admin</h1><p>Perbarui data profil akun admin Anda</p></div></div>
            <div class="hero-right">
                <div class="hero-clock"><div class="time" id="clock">--:--:--</div><div class="date" id="date">--</div></div>
                <a href="dashboard.php" class="btn-back-hero">← Kembali</a>
            </div>
        </div>
    </div>

    <?php if($success): ?><div class="alert alert-ok"><?= $success ?></div><?php endif; ?>
    <?php if($error): ?><div class="alert alert-err">⚠️ <?= $error ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-wrap">
            <div class="panel">
                <h3>🔒 Data Profil</h3>
                <div class="fg"><label>🆔 ID Admin</label><input type="text" value="<?= $admin['id'] ?>" readonly></div>
                <div class="fg"><label>👤 Username (tidak bisa diubah)</label><input type="text" value="<?= htmlspecialchars($admin['username']) ?>" readonly></div>
                <div class="fg"><label>📝 Nama Lengkap *</label><input type="text" name="nama" value="<?= htmlspecialchars($admin['nama']) ?>" required></div>
                <div class="fg"><label>📧 Email</label><input type="email" name="email" value="<?= htmlspecialchars($admin['email'] ?? '') ?>"></div>
                <div class="fg"><label>📱 No. HP</label><input type="tel" name="no_hp" value="<?= htmlspecialchars($admin['no_hp'] ?? '') ?>"></div>
                <div class="fg"><label>🏷️ Level</label><input type="text" value="<?= htmlspecialchars($admin['level'] ?? 'Admin') ?>" readonly></div>
                <div class="fg"><label>📅 Bergabung Sejak</label><input type="text" value="<?= $admin['created_at'] ? date('d/m/Y H:i', strtotime($admin['created_at'])) : '-' ?>" readonly></div>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <button type="submit" name="update_profil" class="btn btn-success">💾 Simpan Perubahan</button>
                    <a href="dashboard.php" class="btn btn-back">← Kembali</a>
                </div>
            </div>

            <div class="panel">
                <h3>🖼️ Foto Profil</h3>
                <div class="preview">
                    <?php if(!empty($admin['foto_profil'])): ?>
                        <img src="../uploads/profil/<?= $admin['foto_profil'] ?>" alt="foto">
                    <?php else: ?>
                        <div class="ph">👤</div>
                    <?php endif; ?>
                    <div class="nm"><?= htmlspecialchars($admin['nama']) ?></div>
                    <div class="un">@<?= htmlspecialchars($admin['username']) ?></div>
                </div>
                <div class="fg" style="margin-top:18px;"><label>📤 Ganti Foto</label><input type="file" name="foto" accept="image/*"><div class="hint">Format: JPG/PNG | Maksimal: 2MB</div></div>
                <?php if(!empty($admin['foto_profil'])): ?>
                    <button type="submit" name="hapus_foto" class="btn btn-danger" onclick="return confirm('Hapus foto profil?')" style="width:100%; justify-content:center;">🗑️ Hapus Foto</button>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>
<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('overlay').classList.toggle('show');}
function tick(){const n=new Date();document.getElementById('clock').textContent=[n.getHours(),n.getMinutes(),n.getSeconds()].map(x=>String(x).padStart(2,'0')).join(':');const h=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'],b=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];document.getElementById('date').textContent=h[n.getDay()]+', '+n.getDate()+' '+b[n.getMonth()]+' '+n.getFullYear();}
tick();setInterval(tick,1000);
</script>
</body>
</html>