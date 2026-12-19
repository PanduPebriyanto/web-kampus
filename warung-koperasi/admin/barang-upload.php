<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);
$server_ip = defined('SERVER_IP') ? SERVER_IP : ($_SERVER['SERVER_ADDR'] ?? 'localhost');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$error=''; $success='';

$barang = $conn->query("SELECT * FROM barang WHERE id=$id")->fetch_assoc();
if (!$barang) { echo "Barang tidak ditemukan."; exit(); }

if ($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['upload'])) {
    if (empty($_FILES['foto']['name'])) $error='Pilih file foto terlebih dahulu.';
    else {
        $ext  = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $info = @getimagesize($_FILES['foto']['tmp_name']);
        if (!$info) $error='File bukan gambar yang valid.';
        elseif (!in_array($ext,['jpg','jpeg','png'])) $error='Format harus JPG atau PNG.';
        elseif ($_FILES['foto']['size'] > 2*1024*1024) $error='Ukuran maksimal 2MB.';
        else {
            $dir='../uploads/barang/'; if(!is_dir($dir)) mkdir($dir,0777,true);
            $nf = preg_replace('/[^a-z0-9]/i','',$barang['kode_barang']).'_'.time().'.'.$ext;
            if (move_uploaded_file($_FILES['foto']['tmp_name'],$dir.$nf)) {
                if(!empty($barang['foto']) && file_exists($dir.$barang['foto'])) unlink($dir.$barang['foto']);
                $st=$conn->prepare("UPDATE barang SET foto=? WHERE id=?");
                $st->bind_param("si",$nf,$id);
                if($st->execute()){ $success='✅ Foto berhasil diupload.'; log_admin_activity($conn,$admin['id'],'Upload Foto Barang',"Upload foto: {$barang['nama']}"); $barang['foto']=$nf; }
                else $error='Gagal update database.';
            } else $error='Gagal upload file.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Upload Foto Barang</title>
<style>
.content { margin-left:260px !important; padding:24px !important; max-width:100% !important; }
.panel { max-width:100% !important; width:100% !important; }
.upload-wrap { display:grid; grid-template-columns:1fr 1fr; gap:22px; align-items:start; }
@media (max-width:1023px){ .upload-wrap { grid-template-columns:1fr; } }
@media (max-width:767px){ .content { margin-left:0 !important; padding:70px 14px 24px !important; } }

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

/* ===== DROPZONE ===== */
.dropzone { border:2.5px dashed #cbd5e1; border-radius:16px; padding:40px 20px; text-align:center; background:#f8fafc; transition:all .25s; cursor:pointer; }
.dropzone:hover, .dropzone.drag { border-color:#1a73e8; background:#e3f2fd; }
.dropzone .dz-ic { font-size:54px; margin-bottom:12px; }
.dropzone .dz-t { font-size:15px; font-weight:700; color:#475569; }
.dropzone .dz-s { font-size:12px; color:#94a3b8; margin-top:6px; }
.dropzone input[type=file] { display:none; }

/* ===== PREVIEW ===== */
.preview { text-align:center; padding:24px; background:#f8fafc; border-radius:14px; }
.preview img, .preview .ph { width:200px; height:200px; border-radius:18px; object-fit:cover; border:4px solid #22d3ee; box-shadow:0 0 30px rgba(34,211,238,0.4); margin:0 auto 16px; display:flex; align-items:center; justify-content:center; font-size:80px; background:#e2e8f0; }
.preview .nm { font-size:18px; font-weight:800; } .preview .kd { font-size:13px; color:#64748b; margin-top:4px; font-family:Consolas,monospace; }

.btn { padding:12px 24px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:11px; font-size:14px; font-weight:700; border:none; cursor:pointer; display:inline-flex; align-items:center; gap:8px; box-shadow:0 4px 14px rgba(26,115,232,0.35); transition:all .25s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(26,115,232,0.5); }
.btn-success { background:linear-gradient(135deg,#16a34a,#15803d); }
.btn-back { background:#95a5a6; box-shadow:none; }
.alert { padding:14px 16px; border-radius:12px; font-size:13px; margin-bottom:18px; }
.alert-ok { background:#d4edda; color:#155724; border:1px solid #a5d6a7; }
.alert-err { background:#fdecea; color:#b71c1c; border:1px solid #f5c6cb; }
.v2badge { position:absolute; top:14px; right:16px; z-index:3; background:rgba(255,255,255,0.2); border:1px solid rgba(255,255,255,0.3); color:#fff; font-size:10px; font-weight:800; padding:4px 10px; border-radius:20px; letter-spacing:1px; }
</style>
</head>
<body>
<?php $active='barang'; include '../partials/admin-sidebar.php'; ?>

<div class="content">
    <div class="hero">
        <div class="hblob hblob-1"></div><div class="hblob hblob-2"></div>
        <span class="v2badge">✅ v2 TERPASANG</span>
        <div class="hero-inner">
            <div class="hero-greet"><div class="av">⬆️</div><div><h1>Upload Foto Barang</h1><p><?= htmlspecialchars($barang['nama']) ?></p></div></div>
            <div class="hero-right">
                <div class="hero-clock"><div class="time" id="clock">--:--:--</div><div class="date" id="date">--</div></div>
                <a href="barang.php" class="btn-back-hero">← Kembali</a>
            </div>
        </div>
    </div>

    <?php if($success): ?><div class="alert alert-ok"><?= $success ?></div><?php endif; ?>
    <?php if($error): ?><div class="alert alert-err">⚠️ <?= $error ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="upload-wrap">
            <div class="panel">
                <h3>📤 Pilih Foto Baru</h3>
                <label class="dropzone" id="dz">
                    <div class="dz-ic">🖼️</div>
                    <div class="dz-t">Klik atau seret file ke sini</div>
                    <div class="dz-s">Format: JPG / PNG | Maksimal: 2MB</div>
                    <input type="file" name="foto" id="fileInput" accept="image/*">
                </label>
                <div id="fileName" style="margin-top:14px; font-size:13px; color:#1a73e8; font-weight:700; text-align:center;"></div>
                <div style="display:flex; gap:10px; margin-top:20px; flex-wrap:wrap;">
                    <button type="submit" name="upload" class="btn btn-success">⬆️ Upload Foto</button>
                    <a href="barang.php" class="btn btn-back">← Kembali</a>
                </div>
            </div>

            <div class="panel">
                <h3>👁️ Foto Saat Ini</h3>
                <div class="preview">
                    <?php if(!empty($barang['foto'])): ?>
                        <img id="pv" src="../uploads/barang/<?= $barang['foto'] ?>" alt="foto">
                    <?php else: ?>
                        <div class="ph" id="pv">📦</div>
                    <?php endif; ?>
                    <div class="nm"><?= htmlspecialchars($barang['nama']) ?></div>
                    <div class="kd">Kode: <?= htmlspecialchars($barang['kode_barang']) ?></div>
                </div>
            </div>
        </div>
    </form>
</div>
<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('overlay').classList.toggle('show');}
function tick(){const n=new Date();document.getElementById('clock').textContent=[n.getHours(),n.getMinutes(),n.getSeconds()].map(x=>String(x).padStart(2,'0')).join(':');const h=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'],b=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];document.getElementById('date').textContent=h[n.getDay()]+', '+n.getDate()+' '+b[n.getMonth()]+' '+n.getFullYear();}
tick();setInterval(tick,1000);

// Dropzone interaktif
const dz=document.getElementById('dz'), fi=document.getElementById('fileInput'), fn=document.getElementById('fileName');
fi.addEventListener('change',()=>{ if(fi.files[0]){ fn.textContent='📎 '+fi.files[0].name; preview(fi.files[0]); }});
['dragover','dragenter'].forEach(e=>dz.addEventListener(e,ev=>{ev.preventDefault(); dz.classList.add('drag');}));
['dragleave','drop'].forEach(e=>dz.addEventListener(e,ev=>{ev.preventDefault(); dz.classList.remove('drag');}));
dz.addEventListener('drop',ev=>{ if(ev.dataTransfer.files[0]){ fi.files=ev.dataTransfer.files; fn.textContent='📎 '+ev.dataTransfer.files[0].name; preview(ev.dataTransfer.files[0]); }});
function preview(f){ const r=new FileReader(); r.onload=e=>{ const el=document.getElementById('pv'); if(el.tagName==='IMG'){el.src=e.target.result;} else {const img=document.createElement('img'); img.id='pv'; img.src=e.target.result; el.replaceWith(img);} }; r.readAsDataURL(f); }
</script>
</body>
</html>