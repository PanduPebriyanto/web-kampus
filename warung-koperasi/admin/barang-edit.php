<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);
$server_ip = defined('SERVER_IP') ? SERVER_IP : ($_SERVER['SERVER_ADDR'] ?? 'localhost');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$error=''; $success='';

$barang = $conn->query("SELECT * FROM barang WHERE id=$id")->fetch_assoc();
if (!$barang) { echo 'Barang tidak ditemukan.'; exit(); }

if ($_SERVER['REQUEST_METHOD']=='POST') {
    $kode = trim($_POST['kode_barang'] ?? $barang['kode_barang']);
    $nama = trim($_POST['nama'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $hb = (float)($_POST['harga_beli'] ?? 0);
    $hj = (float)($_POST['harga_jual'] ?? 0);

    if ($nama==='') $error='Nama barang wajib diisi.';
    else {
        $foto = $barang['foto'];
        if (!empty($_FILES['foto']['name'])) {
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            $info = @getimagesize($_FILES['foto']['tmp_name']);
            if ($info && in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG]) && $_FILES['foto']['size'] < 2*1024*1024) {
                $dir='../uploads/barang/'; if(!is_dir($dir)) mkdir($dir,0777,true);
                $nf = preg_replace('/[^a-z0-9]/i','',$kode).'_'.time().'.'.$ext;
                if (move_uploaded_file($_FILES['foto']['tmp_name'],$dir.$nf)) { if(!empty($foto)&&file_exists($dir.$foto)) unlink($dir.$foto); $foto=$nf; }
            } else $error='Foto harus JPG/PNG valid, maks 2MB.';
        }
        if (empty($error)) {
            $st=$conn->prepare("UPDATE barang SET kode_barang=?, nama=?, kategori=?, harga_beli=?, harga_jual=?, foto=? WHERE id=?");
            $st->bind_param("ssssssi",$kode,$nama,$kategori,$hb,$hj,$foto,$id);
            if ($st->execute()) { $success='✅ Barang diperbarui.'; log_admin_activity($conn,$admin['id'],'Edit Barang',"Mengedit: $nama"); }
            else $error='Gagal: '.$st->error;
        }
    }
}
$margin = $barang['harga_jual'] - $barang['harga_beli'];
$margin_pct = $barang['harga_beli']>0 ? round($margin/$barang['harga_beli']*100,1) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Edit Barang</title>
<style>
.hero { position:relative; overflow:hidden; color:#fff; border-radius:20px; padding:28px 30px; background:radial-gradient(circle at 15% 30%, rgba(255,255,255,0.14) 0%, transparent 45%), linear-gradient(135deg,#1e3a8a 0%,#1a73e8 55%,#0ea5e9 100%); margin-bottom:24px; }
.hero::before { content:''; position:absolute; inset:0; background-image:radial-gradient(circle, rgba(255,255,255,0.07) 1px, transparent 1px); background-size:22px 22px; }
.hblob { position:absolute; border-radius:50%; filter:blur(50px); opacity:.45; animation:hfloat 9s ease-in-out infinite; }
.hblob-1 { width:220px; height:220px; background:#22d3ee; top:-70px; right:5%; }
@keyframes hfloat { 0%,100%{transform:translate(0,0) scale(1);} 50%{transform:translate(25px,-20px) scale(1.12);} }
.hero-inner { position:relative; z-index:2; display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; }
.hero-greet { display:flex; align-items:center; gap:16px; }
.hero-greet .av { width:64px; height:64px; border-radius:50%; border:3px solid rgba(255,255,255,0.6); background:rgba(255,255,255,0.15); display:flex; align-items:center; justify-content:center; font-size:28px; animation:apulse 3s infinite; }
@keyframes apulse { 0%,100%{transform:scale(1);} 50%{transform:scale(1.06);} }
.hero-greet h1 { font-size:22px; font-weight:800; } .hero-greet p { font-size:12.5px; opacity:.85; margin-top:3px; }
.hero-clock .time { font-size:24px; font-weight:800; font-family:Consolas,monospace; } .hero-clock .date { font-size:12px; opacity:.8; }
.grid-2 { display:grid; grid-template-columns:1.4fr 1fr; gap:22px; }
.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
.fg { margin-bottom:0; } .fg.full { grid-column:1/-1; }
.fg label { display:block; margin-bottom:6px; font-weight:600; color:#475569; font-size:12px; }
.fg input, .fg select { width:100%; padding:12px 14px; border:1.5px solid #e5e7eb; border-radius:10px; font-size:14px; outline:none; transition:all .2s; }
.fg input:focus, .fg select:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.12); }
.actions { display:flex; gap:10px; margin-top:20px; flex-wrap:wrap; }
/* ===== PREVIEW ===== */
.preview { text-align:center; }
.preview .frame { width:160px; height:160px; border-radius:18px; object-fit:cover; background:#f1f5f9; border:3px solid #22d3ee; box-shadow:0 0 24px rgba(34,211,238,0.3); margin-bottom:12px; }
.preview .ph { width:160px; height:160px; border-radius:18px; background:#f1f5f9; border:3px dashed #cbd5e1; display:flex; align-items:center; justify-content:center; font-size:60px; margin:0 auto 12px; }
/* ===== MARGIN CARD ===== */
.margin-card { background:linear-gradient(135deg,#f59e0b,#d97706); color:#fff; border-radius:14px; padding:18px; text-align:center; margin-top:18px; box-shadow:0 6px 20px rgba(245,158,11,0.35); }
.margin-card .lbl { font-size:11px; letter-spacing:1px; opacity:.9; } .margin-card .val { font-size:24px; font-weight:800; margin-top:4px; } .margin-card .pct { font-size:12px; opacity:.85; margin-top:2px; }
.stok-tag { display:inline-block; margin-top:14px; padding:6px 14px; border-radius:20px; font-size:12px; font-weight:700; background:#e3f2fd; color:#1a73e8; }
@media (max-width:1023px){ .grid-2{grid-template-columns:1fr;} }
@media (max-width:767px){ .form-grid{grid-template-columns:1fr;} }
</style>
</head>
<body>
<?php $active='barang'; include '../partials/admin-sidebar.php'; ?>

<div class="content">
    <div class="hero">
        <div class="hblob hblob-1"></div>
        <div class="hero-inner">
            <div class="hero-greet"><div class="av">✏️</div><div><h1>Edit Barang: <?= htmlspecialchars($barang['nama']) ?></h1><p>Perbarui data produk warung koperasi</p></div></div>
            <div class="hero-clock"><div class="time" id="clock">--:--:--</div><div class="date" id="date">--</div></div>
        </div>
    </div>

    <?php if($success): ?><div class="alert alert-ok"><?= $success ?></div><?php endif; ?>
    <?php if($error): ?><div class="alert alert-err">⚠️ <?= $error ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="grid-2">
            <div class="panel">
                <h3>📝 Data Barang</h3>
                <div class="form-grid">
                    <div class="fg"><label>🏷️ Kode Barang</label><input type="text" name="kode_barang" value="<?= htmlspecialchars($barang['kode_barang']) ?>"></div>
                    <div class="fg"><label>📂 Kategori</label><input type="text" name="kategori" value="<?= htmlspecialchars($barang['kategori'] ?? '') ?>"></div>
                    <div class="fg full"><label>📦 Nama Barang</label><input type="text" name="nama" value="<?= htmlspecialchars($barang['nama']) ?>" required></div>
                    <div class="fg"><label>💰 Harga Beli</label><input type="number" name="harga_beli" id="hb" value="<?= (int)$barang['harga_beli'] ?>" min="0" oninput="hitungMargin()"></div>
                    <div class="fg"><label>💵 Harga Jual</label><input type="number" name="harga_jual" id="hj" value="<?= (int)$barang['harga_jual'] ?>" min="0" oninput="hitungMargin()"></div>
                    <div class="fg full"><label>🖼️ Ganti Foto (Kosongkan jika tidak ingin mengubah)</label><input type="file" name="foto" accept="image/*"></div>
                </div>
                <div class="actions">
                    <button type="submit" class="btn btn-success">💾 Simpan Perubahan</button>
                    <a href="barang.php" class="btn btn-back">Batal</a>
                </div>
            </div>

            <div class="panel">
                <h3>👁️ Preview</h3>
                <div class="preview">
                    <?php if($barang['foto']): ?><img id="pv" class="frame" src="../uploads/barang/<?= $barang['foto'] ?>"><?php else: ?><div class="ph" id="pv">📦</div><?php endif; ?>
                    <div style="font-weight:800;font-size:16px;"><?= htmlspecialchars($barang['nama']) ?></div>
                    <div style="font-size:12px;color:#64748b;margin-top:4px;"><?= htmlspecialchars($barang['kategori'] ?? '-') ?></div>
                    <div class="stok-tag">Stok: <?= $barang['stok'] ?> unit</div>
                </div>
                <div class="margin-card">
                    <div class="lbl">MARGIN PER UNIT</div>
                    <div class="val" id="mval">Rp <?= number_format($margin,0,',','.') ?></div>
                    <div class="pct" id="mpct"><?= $margin_pct ?>% dari harga beli</div>
                </div>
            </div>
        </div>
    </form>
</div>
<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('overlay').classList.toggle('show');}
function tick(){const n=new Date();document.getElementById('clock').textContent=[n.getHours(),n.getMinutes(),n.getSeconds()].map(x=>String(x).padStart(2,'0')).join(':');const h=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'],b=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];document.getElementById('date').textContent=h[n.getDay()]+', '+n.getDate()+' '+b[n.getMonth()]+' '+n.getFullYear();}
tick();setInterval(tick,1000);
function hitungMargin(){const hb=+document.getElementById('hb').value||0, hj=+document.getElementById('hj').value||0; const m=hj-hb; const p=hb>0?(m/hb*100).toFixed(1):0; document.getElementById('mval').textContent='Rp '+m.toLocaleString('id-ID'); document.getElementById('mpct').textContent=p+'% dari harga beli';}
// preview foto live
document.querySelector('input[name=foto]').addEventListener('change',function(){const f=this.files[0]; if(f){const r=new FileReader(); r.onload=e=>{const el=document.getElementById('pv'); if(el.tagName==='IMG'){el.src=e.target.result;} else {const img=document.createElement('img'); img.className='frame'; img.id='pv'; img.src=e.target.result; el.replaceWith(img);}}; r.readAsDataURL(f);}});
</script>
</body>
</html>