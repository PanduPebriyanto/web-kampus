<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);
$server_ip = defined('SERVER_IP') ? SERVER_IP : ($_SERVER['SERVER_ADDR'] ?? 'localhost');

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan'])) {
    $kode     = trim($_POST['kode_barang'] ?? '');
    $nama     = trim($_POST['nama'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $hb       = (float)($_POST['harga_beli'] ?? 0);
    $hj       = (float)($_POST['harga_jual'] ?? 0);
    $stok     = (int)($_POST['stok'] ?? 0);

    if ($kode === '' || $nama === '') $error = 'Kode & Nama barang wajib diisi.';
    elseif ($hj < $hb) $error = 'Harga jual tidak boleh lebih kecil dari harga beli.';
    else {
        // Cek duplikat kode
        $cek = $conn->prepare("SELECT id FROM barang WHERE kode_barang = ?");
        $cek->bind_param("s", $kode); $cek->execute();
        if ($cek->get_result()->num_rows > 0) $error = 'Kode barang sudah digunakan.';
        else {
            $foto = null;
            if (!empty($_FILES['foto']['name'])) {
                $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                $info = @getimagesize($_FILES['foto']['tmp_name']);
                if ($info && in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG]) && $_FILES['foto']['size'] < 2*1024*1024) {
                    $dir = '../uploads/barang/'; if(!is_dir($dir)) mkdir($dir,0777,true);
                    $foto = preg_replace('/[^a-z0-9]/i','',$kode).'_'.time().'.'.$ext;
                    if (!move_uploaded_file($_FILES['foto']['tmp_name'],$dir.$foto)) { $foto=null; $error='Foto gagal diupload.'; }
                } else $error = 'Foto harus JPG/PNG valid, maks 2MB.';
            }
            if (empty($error)) {
                $st = $conn->prepare("INSERT INTO barang (kode_barang,nama,kategori,harga_beli,harga_jual,stok,foto) VALUES (?,?,?,?,?,?,?)");
                $st->bind_param("sssddis",$kode,$nama,$kategori,$hb,$hj,$stok,$foto);
                if ($st->execute()) {
                    $success = '✅ Barang berhasil ditambahkan.';
                    log_admin_activity($conn,$admin['id'],'Tambah Barang',"Menambah barang: $nama (kode: $kode)");
                    // Reset form
                    $kode=$nama=$kategori=''; $hb=$hj=0; $stok=0;
                } else $error = 'Gagal simpan: '.$st->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Tambah Barang Baru</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#eef2f7; color:#0f172a; }

/* ===== SIDEBAR ===== */
.sidebar { width:260px; background:linear-gradient(180deg,#0a1628 0%,#1e3a8a 100%); color:#fff; position:fixed; height:100vh; padding:20px 16px; overflow-y:auto; z-index:200; transition:transform .3s ease; }
.sidebar::-webkit-scrollbar { width:5px; } .sidebar::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.2); border-radius:3px; }
.sidebar .brand { display:flex; align-items:center; gap:12px; margin-bottom:22px; padding:0 6px; }
.sidebar .brand .b-logo { width:44px; height:44px; border-radius:12px; object-fit:contain; background:rgba(255,255,255,0.1); border:1.5px solid rgba(255,255,255,0.2); padding:6px; box-shadow:0 0 20px rgba(6,182,212,0.3); }
.sidebar .brand h2 { font-size:17px; line-height:1.2; margin:0; color:#fff; } .sidebar .brand h2 span { color:#22d3ee; }
.sidebar .admin-card { background:rgba(255,255,255,0.07); border:1px solid rgba(255,255,255,0.1); border-radius:14px; padding:14px; text-align:center; margin-bottom:18px; }
.sidebar .admin-card .av { width:56px; height:56px; border-radius:50%; object-fit:cover; margin:0 auto 8px; border:2.5px solid #22d3ee; box-shadow:0 0 18px rgba(34,211,238,0.4); background:rgba(255,255,255,0.1); display:flex; align-items:center; justify-content:center; font-size:24px; }
.sidebar .admin-card .nm { font-weight:700; font-size:14px; color:#fff; } .sidebar .admin-card .ip { font-size:10.5px; color:rgba(255,255,255,0.55); margin-top:2px; font-family:Consolas,monospace; }
.sidebar .section-title { font-size:10px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1.5px; margin:16px 8px 6px; }
.sidebar a { display:flex; align-items:center; gap:11px; color:rgba(255,255,255,0.7); text-decoration:none; padding:11px 14px; margin-bottom:3px; border-radius:10px; font-size:13.5px; position:relative; transition:all .25s; }
.sidebar a .mi { width:20px; text-align:center; font-size:15px; }
.sidebar a:hover { background:rgba(255,255,255,0.08); color:#fff; transform:translateX(4px); }
.sidebar a.active { background:linear-gradient(90deg,rgba(34,211,238,0.2),rgba(6,182,212,0.08)); color:#22d3ee; font-weight:700; }
.sidebar a.active::before { content:''; position:absolute; left:0; top:20%; height:60%; width:3px; background:#22d3ee; border-radius:0 3px 3px 0; box-shadow:0 0 8px #22d3ee; }
.sidebar .logout-btn { display:flex; align-items:center; justify-content:center; gap:8px; margin-top:18px; padding:12px; border-radius:10px; background:linear-gradient(135deg,#ef4444,#dc2626); color:#fff; text-decoration:none; font-weight:700; font-size:13px; box-shadow:0 4px 14px rgba(239,68,68,0.35); transition:all .25s; }
.sidebar .logout-btn:hover { transform:translateY(-2px); box-shadow:0 6px 18px rgba(239,68,68,0.5); }
.hamburger { display:none; position:fixed; top:14px; left:14px; z-index:300; width:44px; height:44px; border:none; border-radius:12px; background:linear-gradient(135deg,#1e3a8a,#0ea5e9); color:#fff; font-size:20px; cursor:pointer; box-shadow:0 4px 14px rgba(14,165,233,0.4); align-items:center; justify-content:center; }
.overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:150; } .overlay.show { display:block; }

/* ===== CONTENT ===== */
.content { margin-left:260px; padding:24px; animation:pgIn .5s ease; }
@keyframes pgIn { from{opacity:0; transform:translateY(12px);} to{opacity:1; transform:translateY(0);} }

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
.hero-greet h1 { font-size:24px; font-weight:800; }
.hero-greet p { font-size:13px; opacity:.85; margin-top:3px; }
.hero-right { display:flex; align-items:center; gap:16px; }
.hero-clock { text-align:right; }
.hero-clock .time { font-size:26px; font-weight:800; font-family:Consolas,monospace; letter-spacing:1px; }
.hero-clock .date { font-size:12px; opacity:.8; margin-top:2px; }
.btn-back-hero { background:rgba(255,255,255,0.18); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.3); color:#fff; padding:10px 18px; border-radius:10px; text-decoration:none; font-size:13px; font-weight:700; transition:all .25s; display:inline-flex; align-items:center; gap:7px; }
.btn-back-hero:hover { background:rgba(255,255,255,0.3); transform:translateX(-3px); }

/* ===== PANEL ===== */
.panel { background:#fff; border-radius:16px; padding:28px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:22px; }
.panel h3 { color:#0f172a; font-size:16px; font-weight:700; margin-bottom:20px; display:flex; align-items:center; gap:8px; padding-bottom:12px; border-bottom:2px solid #f1f5f9; }

/* ===== FORM GRID ===== */
.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
.fg { margin-bottom:0; }
.fg.full { grid-column:1/-1; }
.fg label { display:block; margin-bottom:7px; font-weight:600; color:#475569; font-size:13px; }
.fg label .req { color:#ef4444; }
.fg input { width:100%; padding:12px 14px; border:1.5px solid #e5e7eb; border-radius:11px; font-size:14px; outline:none; transition:all .2s; background:#fff; }
.fg input:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.12); }
.fg .hint { font-size:11px; color:#94a3b8; margin-top:5px; }

/* ===== PREVIEW FOTO ===== */
.preview-box { background:#f8fafc; border:2px dashed #cbd5e1; border-radius:14px; padding:20px; text-align:center; transition:all .25s; }
.preview-box:hover { border-color:#1a73e8; background:#e3f2fd; }
.preview-box img { width:180px; height:180px; border-radius:14px; object-fit:cover; border:3px solid #22d3ee; box-shadow:0 0 20px rgba(34,211,238,0.3); margin-bottom:10px; }
.preview-box .ph { width:180px; height:180px; border-radius:14px; background:#e2e8f0; border:3px dashed #cbd5e1; display:flex; align-items:center; justify-content:center; font-size:70px; margin:0 auto 10px; }
.preview-box .lbl { font-size:12px; color:#64748b; }

/* ===== BUTTONS ===== */
.btn { padding:12px 24px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:11px; font-size:14px; font-weight:700; border:none; cursor:pointer; display:inline-flex; align-items:center; gap:8px; box-shadow:0 4px 14px rgba(26,115,232,0.35); transition:all .25s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(26,115,232,0.5); }
.btn-success { background:linear-gradient(135deg,#16a34a,#15803d); box-shadow:0 4px 14px rgba(22,163,74,0.35); }
.btn-back { background:#95a5a6; box-shadow:none; }
.actions { display:flex; gap:12px; margin-top:24px; flex-wrap:wrap; padding-top:20px; border-top:2px solid #f1f5f9; }

/* ===== ALERT ===== */
.alert { padding:14px 16px; border-radius:12px; font-size:13px; margin-bottom:18px; display:flex; align-items:center; gap:10px; }
.alert-ok { background:#d4edda; color:#155724; border:1px solid #a5d6a7; }
.alert-err { background:#fdecea; color:#b71c1c; border:1px solid #f5c6cb; }

/* ===== RESPONSIVE ===== */
@media (min-width:768px) and (max-width:1023px) {
    .sidebar { width:210px; padding:16px 12px; } .content { margin-left:210px; padding:18px; }
}
@media (max-width:767px) {
    .hamburger { display:flex; } .sidebar { transform:translateX(-100%); width:250px; box-shadow:10px 0 40px rgba(0,0,0,0.3); } .sidebar.open { transform:translateX(0); }
    .content { margin-left:0; padding:70px 14px 24px; }
    .hero { padding:22px 18px; } .hero-greet h1 { font-size:19px; } .hero-greet .av { width:52px; height:52px; font-size:24px; } .hero-clock { display:none; }
    .form-grid { grid-template-columns:1fr; }
    .panel { padding:18px; }
    .preview-box img, .preview-box .ph { width:140px; height:140px; font-size:50px; }
}
</style>
</head>
<body>

<button class="hamburger" onclick="toggleSidebar()">☰</button>
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <div class="brand">
        <img src="../assets/img/logo-warung.jpeg" class="b-logo" alt="logo">
        <h2>Admin<br><span>Koperasi</span></h2>
    </div>
    <div class="admin-card">
        <?php if (!empty($admin['foto_profil'])): ?>
            <img src="../uploads/profil/<?= $admin['foto_profil'] ?>" class="av" alt="foto">
        <?php else: ?>
            <div class="av">👤</div>
        <?php endif; ?>
        <div class="nm"><?= htmlspecialchars($admin['nama']) ?></div>
        <div class="ip">🖥️ <?= htmlspecialchars($server_ip) ?></div>
    </div>
    <div class="section-title">📊 Utama</div>
    <a href="dashboard.php"><span class="mi">📊</span>Dashboard</a>
    <a href="pesanan.php"><span class="mi">🛒</span>Kelola Pesanan</a>
    <a href="permintaan-reset.php"><span class="mi">🔑</span>Permintaan Reset</a>
    <div class="section-title">📦 Master</div>
    <a href="barang.php" class="active"><span class="mi">📦</span>Data Barang</a>
    <a href="karyawan.php"><span class="mi">👥</span>Data Karyawan</a>
    <a href="departemen.php"><span class="mi">🏢</span>Departemen</a>
    <div class="section-title">💰 Keuangan</div>
    <a href="laba-rugi.php"><span class="mi">💰</span>Laba Rugi</a>
    <a href="biaya-pendapatan.php"><span class="mi">💸</span>Biaya Operasional</a>
    <a href="kerugian.php"><span class="mi">⚠️</span>Kerugian Barang</a>
    <a href="laporan.php"><span class="mi">📈</span>Laporan Penjualan</a>
    <a href="pengaturan-limit.php"><span class="mi">💳</span>Limit Belanja</a>
    <div class="section-title">⚙️ Sistem</div>
    <a href="log-aktivitas.php"><span class="mi">📋</span>Log Aktivitas</a>
    <a href="log-stok.php"><span class="mi">📦</span>Log Stok</a>
    <a href="settings.php"><span class="mi">⚙️</span>Settings</a>
    <a href="ganti-password.php"><span class="mi">🔑</span>Ganti Password</a>
    <a href="logout.php" class="logout-btn">🚪 Logout</a>
</div>

<!-- CONTENT -->
<div class="content">

    <!-- HERO -->
    <div class="hero">
        <div class="hblob hblob-1"></div><div class="hblob hblob-2"></div>
        <div class="hero-inner">
            <div class="hero-greet">
                <div class="av">➕</div>
                <div>
                    <h1>Tambah Barang Baru</h1>
                    <p>Isi data produk untuk ditambahkan ke katalog warung koperasi</p>
                </div>
            </div>
            <div class="hero-right">
                <div class="hero-clock"><div class="time" id="clock">--:--:--</div><div class="date" id="date">--</div></div>
                <a href="barang.php" class="btn-back-hero">← Kembali</a>
            </div>
        </div>
    </div>

    <?php if($success): ?><div class="alert alert-ok"><?= $success ?></div><?php endif; ?>
    <?php if($error): ?><div class="alert alert-err">⚠️ <?= $error ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-grid">
            <div class="panel">
                <h3>📝 Data Barang</h3>
                <div class="form-grid" style="gap:16px;">
                    <div class="fg">
                        <label>🏷️ Kode Barang (SKU) <span class="req">*</span></label>
                        <input type="text" name="kode_barang" value="<?= htmlspecialchars($kode ?? '') ?>" placeholder="Contoh: IND-GOR-001" required>
                        <div class="hint">Kode unik untuk identifikasi (bisa untuk barcode)</div>
                    </div>
                    <div class="fg">
                        <label>📂 Kategori <span class="req">*</span></label>
                        <input type="text" name="kategori" value="<?= htmlspecialchars($kategori ?? '') ?>" placeholder="Contoh: Mie Instan, Minuman, Rokok" required>
                    </div>
                    <div class="fg full">
                        <label>📦 Nama Barang <span class="req">*</span></label>
                        <input type="text" name="nama" value="<?= htmlspecialchars($nama ?? '') ?>" placeholder="Contoh: Indomie Goreng" required>
                    </div>
                    <div class="fg">
                        <label>💰 Harga Beli <span class="req">*</span></label>
                        <input type="number" name="harga_beli" id="hb" value="<?= (int)($hb ?? 0) ?>" min="0" placeholder="0" oninput="hitungMargin()">
                    </div>
                    <div class="fg">
                        <label>💵 Harga Jual <span class="req">*</span></label>
                        <input type="number" name="harga_jual" id="hj" value="<?= (int)($hj ?? 0) ?>" min="0" placeholder="0" oninput="hitungMargin()">
                    </div>
                    <div class="fg full">
                        <label>📊 Stok Awal</label>
                        <input type="number" name="stok" value="<?= (int)($stok ?? 0) ?>" min="0" placeholder="0">
                    </div>
                </div>
            </div>

            <div class="panel">
                <h3>🖼️ Foto Barang</h3>
                <div class="preview-box" id="previewBox">
                    <div class="ph" id="previewImg">📦</div>
                    <div class="lbl">Belum ada foto</div>
                </div>
                <div class="fg" style="margin-top:18px;">
                    <label>📤 Pilih Foto (Opsional)</label>
                    <input type="file" name="foto" id="fotoInput" accept="image/*">
                    <div class="hint">Format: JPG/PNG | Maksimal: 2MB</div>
                </div>
            </div>
        </div>

        <div class="panel" style="background:linear-gradient(135deg,#f0f9ff,#e0f2fe); border-left:4px solid #1a73e8;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                <div>
                    <div style="font-size:12px; color:#64748b; margin-bottom:4px;">💡 MARGIN PER UNIT</div>
                    <div style="font-size:22px; font-weight:800; color:#0f172a;" id="marginVal">Rp 0</div>
                    <div style="font-size:12px; color:#64748b;" id="marginPct">0% dari harga beli</div>
                </div>
                <div class="actions" style="margin:0; border:none; padding:0;">
                    <button type="submit" name="simpan" class="btn btn-success">💾 Simpan Barang</button>
                    <a href="barang.php" class="btn btn-back">Batal</a>
                </div>
            </div>
        </div>
    </form>

</div>

<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('overlay').classList.toggle('show');}
function tick(){const n=new Date();document.getElementById('clock').textContent=[n.getHours(),n.getMinutes(),n.getSeconds()].map(x=>String(x).padStart(2,'0')).join(':');const h=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'],b=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];document.getElementById('date').textContent=h[n.getDay()]+', '+n.getDate()+' '+b[n.getMonth()]+' '+n.getFullYear();}
tick();setInterval(tick,1000);

// Preview foto live
document.getElementById('fotoInput').addEventListener('change',function(e){
    const f=e.target.files[0];
    if(f){
        const r=new FileReader();
        r.onload=ev=>{
            const box=document.getElementById('previewBox');
            const img=document.createElement('img');
            img.src=ev.target.result;
            const ph=box.querySelector('.ph');
            if(ph) ph.replaceWith(img);
            else { const old=box.querySelector('img'); if(old) old.src=ev.target.result; }
            box.querySelector('.lbl').textContent=f.name;
        };
        r.readAsDataURL(f);
    }
});

// Hitung margin real-time
function hitungMargin(){
    const hb=+document.getElementById('hb').value||0;
    const hj=+document.getElementById('hj').value||0;
    const m=hj-hb;
    const p=hb>0?(m/hb*100).toFixed(1):0;
    document.getElementById('marginVal').textContent='Rp '+m.toLocaleString('id-ID');
    document.getElementById('marginPct').textContent=p+'% dari harga beli';
    const mv=document.getElementById('marginVal');
    if(m<0) mv.style.color='#ef4444';
    else if(m>0) mv.style.color='#16a34a';
    else mv.style.color='#0f172a';
}
</script>
</body>
</html>