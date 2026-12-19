<?php
session_start();
include '../config/database.php';

$error = '';
$nik = $username = $nama = '';

// ===== HANDLER AJAX: TAMBAH DEPARTEMEN =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax_tambah_dept'])) {
    header('Content-Type: application/json; charset=utf-8');
    $nama_dept = trim($_POST['nama_dept'] ?? '');
    if (empty($nama_dept)) {
        echo json_encode(['success' => false, 'message' => 'Nama departemen tidak boleh kosong']);
        exit();
    }
    $cek = $conn->prepare("SELECT id FROM departemen WHERE nama = ?");
    $cek->bind_param("s", $nama_dept);
    $cek->execute();
    if ($cek->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Departemen "' . $nama_dept . '" sudah ada']);
        exit();
    }
    $ins = $conn->prepare("INSERT INTO departemen (nama) VALUES (?)");
    $ins->bind_param("s", $nama_dept);
    if ($ins->execute()) {
        echo json_encode(['success' => true, 'id' => $conn->insert_id, 'nama' => $nama_dept, 'message' => 'Departemen berhasil ditambahkan']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan ke database']);
    }
    exit();
}

$dept_list = $conn->query("SELECT id, nama FROM departemen ORDER BY nama");

// ===== PROSES DAFTAR (LANGSUNG, TANPA OTP) =====
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nik      = trim($_POST['nik'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $nama     = trim($_POST['nama'] ?? '');
    $dept_id  = (int)($_POST['departemen_id'] ?? 0);
    $pass     = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (empty($nik) || empty($username) || empty($nama) || empty($pass) || empty($confirm) || !$dept_id) {
        $error = 'Mohon lengkapi semua data wajib (*)';
    } elseif (strlen($pass) < 6) {
        $error = 'Kata sandi minimal 6 karakter';
    } elseif (!preg_match('/[A-Za-z]/', $pass) || !preg_match('/[0-9]/', $pass)) {
        $error = 'Kata sandi harus campuran angka dan huruf';
    } elseif ($pass !== $confirm) {
        $error = 'Konfirmasi kata sandi tidak sama';
    } elseif (empty($_POST['setuju'])) {
        $error = 'Kamu harus menyetujui syarat & ketentuan';
    } else {
        // Cek duplikat
        $stmt = $conn->prepare("SELECT id FROM karyawan WHERE nik = ? OR username = ?");
        $stmt->bind_param("ss", $nik, $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'NIK atau Username sudah terdaftar';
        } else {
            // Upload foto (opsional)
            $foto = null;
            if (!empty($_FILES['foto']['name'])) {
                $ext  = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                $info = @getimagesize($_FILES['foto']['tmp_name']);
                if ($info && in_array($ext, ['jpg','jpeg','png']) && $_FILES['foto']['size'] < 2*1024*1024) {
                    $nama_file = 'k' . preg_replace('/[^a-z0-9]/i','',$username) . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['foto']['tmp_name'], '../uploads/profil/' . $nama_file)) {
                        $foto = $nama_file;
                    }
                }
            }
            // Simpan LANGSUNG ke database (status aktif, tanpa OTP)
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $ins = $conn->prepare("INSERT INTO karyawan (nik, username, nama, departemen_id, password, foto_profil, status) VALUES (?,?,?,?,?,?, 'aktif')");
            $ins->bind_param("sssiss", $nik, $username, $nama, $dept_id, $hash, $foto);
            if ($ins->execute()) {
                $_SESSION['daftar_berhasil'] = $nama;
                header("Location: sukses.php");
                exit();
            } else {
                $error = 'Gagal menyimpan data: ' . $ins->error;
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
<title>Pendaftaran Akun</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#f5f7fa; }
.app { max-width:520px; margin:0 auto; min-height:100vh; background:#fff; }

/* TOPBAR */
.topbar { display:flex; align-items:center; gap:12px; padding:16px; border-bottom:1px solid #f0f0f0; }
.topbar a { font-size:22px; color:#333; text-decoration:none; }
.topbar h1 { font-size:17px; color:#111; font-weight:600; }

/* BODY */
.body { padding:20px 16px 40px; }
.body h2 { font-size:22px; color:#111; margin-bottom:8px; }
.body .sub { font-size:13px; color:#666; margin-bottom:20px; line-height:1.5; }
.alert { background:#fdecea; color:#b71c1c; padding:12px; border-radius:10px; font-size:13px; margin-bottom:16px; }
.form-grid { display:grid; grid-template-columns:1fr; gap:0 18px; }
.full { grid-column:1 / -1; }
.field { border:1.5px solid #e5e7eb; border-radius:12px; padding:10px 14px; margin-bottom:14px; transition:border .2s; background:#fff; }
.field:focus-within { border-color:#1a73e8; }
.field label { display:block; font-size:11px; color:#888; margin-bottom:2px; }
.field label .req { color:#e74c3c; }
.field input, .field select { width:100%; border:none; outline:none; font-size:15px; color:#111; background:transparent; }
.pw-wrap { display:flex; align-items:center; }
.pw-wrap input { flex:1; }
.eye { cursor:pointer; font-size:18px; color:#999; user-select:none; }
.rules { margin:4px 0 18px; }
.rules p { font-size:13px; font-weight:700; color:#333; margin-bottom:8px; }
.rule { display:flex; align-items:center; gap:8px; font-size:13px; color:#999; margin-bottom:6px; transition:color .2s; }
.rule .dot { width:18px; height:18px; border-radius:50%; background:#c4cdd5; color:#fff; font-size:11px; display:flex; align-items:center; justify-content:center; transition:background .2s; flex-shrink:0; }
.rule.ok { color:#333; }
.rule.ok .dot { background:#16a34a; }
.agree { display:flex; gap:10px; align-items:flex-start; font-size:12.5px; color:#444; margin:18px 0; line-height:1.5; }
.agree input { margin-top:2px; width:18px; height:18px; accent-color:#1a73e8; }
.agree a { color:#1a73e8; }
.btn { width:100%; padding:15px; background:#1a73e8; color:#fff; border:none; border-radius:12px; font-size:15px; font-weight:700; cursor:pointer; }
.btn:active { opacity:.85; }
.btn-login { display:block; text-align:center; margin-top:14px; font-size:13px; color:#666; text-decoration:none; }
.btn-login a { color:#1a73e8; font-weight:600; text-decoration:none; }

/* TOMBOL TAMBAH DEPARTEMEN */
.btn-add-dept { width:42px; height:42px; border:1.5px solid #1a73e8; background:#e3f2fd; color:#1a73e8; border-radius:10px; font-size:18px; font-weight:700; cursor:pointer; flex-shrink:0; transition:all .2s; }
.btn-add-dept:hover { background:#1a73e8; color:#fff; }

/* MODAL */
.dept-modal-bg { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center; padding:20px; }
.dept-modal-bg.show { display:flex; }
.dept-modal { background:#fff; border-radius:16px; padding:24px; width:100%; max-width:400px; }
.dept-modal h3 { font-size:17px; color:#111; margin-bottom:8px; }
.dept-modal p { font-size:13px; color:#666; margin-bottom:16px; line-height:1.5; }
.dept-modal .fg { margin-bottom:14px; }
.dept-modal .fg label { display:block; font-size:12px; color:#64748b; margin-bottom:5px; font-weight:600; }
.dept-modal .fg input { width:100%; padding:11px 13px; border:1.5px solid #e5e7eb; border-radius:10px; font-size:14px; outline:none; }
.dept-modal .fg input:focus { border-color:#1a73e8; }
.dept-modal-btns { display:flex; gap:10px; }
.dept-modal-btns button { flex:1; padding:12px; border:none; border-radius:10px; font-size:14px; font-weight:700; cursor:pointer; }
.dept-modal-btns .btn-cancel { background:#f1f5f9; color:#64748b; }
.dept-modal-btns .btn-save { background:#1a73e8; color:#fff; }
.dept-modal-btns .btn-save:disabled { background:#d7dde4; color:#9aa5b1; }
.dept-msg { font-size:12px; margin-top:8px; padding:8px; border-radius:8px; display:none; }
.dept-msg.error { display:block; background:#fdecea; color:#b71c1c; }
.dept-msg.success { display:block; background:#d4edda; color:#155724; }

/* HERO (mobile hidden) */
.hero { display:none; }

/* ===== DESKTOP: FULL LAYAR + SPLIT ===== */
@media (min-width: 1024px) {
    .app { max-width:100% !important; display:grid; grid-template-columns:1.1fr 1fr; min-height:100vh; }

    .hero { display:flex; flex-direction:column; justify-content:center; padding:60px 70px; position:relative; overflow:hidden; color:#fff;
        background:
            radial-gradient(circle at 20% 30%, rgba(255,255,255,0.15) 0%, transparent 50%),
            radial-gradient(circle at 80% 70%, rgba(255,255,255,0.1) 0%, transparent 40%),
            linear-gradient(135deg,#1e3a8a 0%,#1a73e8 40%,#0ea5e9 100%); }
    .hero::before { content:''; position:absolute; inset:0; background-image:radial-gradient(circle, rgba(255,255,255,0.08) 1px, transparent 1px); background-size:24px 24px; pointer-events:none; }
    .blob { position:absolute; border-radius:50%; filter:blur(60px); opacity:.5; pointer-events:none; animation:float 8s ease-in-out infinite; }
    .blob-1 { width:300px; height:300px; background:#60a5fa; top:-80px; right:-80px; }
    .blob-2 { width:250px; height:250px; background:#3b82f6; bottom:-60px; left:-60px; animation-delay:2s; }
    @keyframes float { 0%,100%{transform:translate(0,0) scale(1);} 50%{transform:translate(20px,-20px) scale(1.1);} }
    .badge-trust { display:inline-flex; align-items:center; gap:8px; background:rgba(255,255,255,0.15); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.2); padding:8px 16px; border-radius:30px; font-size:12px; font-weight:600; margin-bottom:28px; width:fit-content; position:relative; z-index:2; }
    .badge-trust .dot { width:8px; height:8px; background:#4ade80; border-radius:50%; animation:pulse-dot 2s infinite; }
    @keyframes pulse-dot { 0%,100%{opacity:1;} 50%{opacity:.4;} }
    .logo-wrap { position:relative; width:110px; height:110px; margin-bottom:24px; z-index:2; }
    .logo-icon { width:110px; height:110px; background:rgba(255,255,255,0.15); backdrop-filter:blur(10px); border:2px solid rgba(255,255,255,0.3); border-radius:24px; display:flex; align-items:center; justify-content:center; box-shadow:0 10px 40px rgba(0,0,0,0.2); animation:logo-float 4s ease-in-out infinite; object-fit:contain; padding:10px; }
    @keyframes logo-float { 0%,100%{transform:translateY(0);} 50%{transform:translateY(-8px);} }
    .hero h2 { font-size:38px; line-height:1.2; margin-bottom:14px; font-weight:800; letter-spacing:-.5px; position:relative; z-index:2; }
    .hero h2 .highlight { background:linear-gradient(90deg,#fbbf24,#f59e0b); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
    .hero .subtitle { font-size:15px; opacity:.9; line-height:1.6; max-width:440px; margin-bottom:28px; position:relative; z-index:2; }
    .features { display:flex; flex-direction:column; gap:12px; position:relative; z-index:2; }
    .feature { display:flex; align-items:center; gap:14px; background:rgba(255,255,255,0.1); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.15); padding:14px 18px; border-radius:14px; font-size:14px; font-weight:500; transition:all .3s; }
    .feature:hover { background:rgba(255,255,255,0.18); transform:translateX(6px); }
    .feature .check { width:28px; height:28px; background:linear-gradient(135deg,#4ade80,#22c55e); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:14px; flex-shrink:0; box-shadow:0 4px 12px rgba(74,222,128,0.4); }
    .deco-cart { position:absolute; right:-30px; bottom:-30px; font-size:220px; opacity:.08; transform:rotate(-15deg); pointer-events:none; z-index:1; }

    .right-panel { grid-column:2; overflow-y:auto; background:#fff; width:100%; }
    .topbar { padding:20px 50px; }
    .topbar h1 { font-size:18px; }
    .body { padding:30px 50px 50px; max-width:100% !important; }
    .body h2 { font-size:28px; }
    .body .sub { font-size:14px; max-width:560px; }
    .form-grid { grid-template-columns:1fr 1fr; }
    .btn { max-width:360px; }
}

/* TABLET */
@media (min-width: 768px) and (max-width: 1023px) {
    .app { max-width:640px !important; box-shadow:0 0 40px rgba(0,0,0,0.1); }
    .form-grid { grid-template-columns:1fr 1fr; }
}
</style>
</head>
<body>
<div class="app">

    <!-- KIRI: HERO -->
    <div class="hero">
        <div class="blob blob-1"></div>
        <div class="blob blob-2"></div>
        <div class="deco-cart">🛒</div>
        <div class="badge-trust"><span class="dot"></span><span>Bergabung dengan Koperasi Resmi</span></div>
        <div class="logo-wrap"><img src="../assets/img/logo-warung.jpeg" alt="Warung Koperasi" class="logo-icon"></div>
        <h2>Buat Akun<br><span class="highlight">Warung Koperasi</span></h2>
        <p class="subtitle">Daftar sebagai karyawan PT. Induro Internasional untuk mulai belanja kebutuhan kantor dengan sistem potong gaji.</p>
        <div class="features">
            <div class="feature"><span class="check">✓</span><span>Registrasi cepat, langsung aktif</span></div>
            <div class="feature"><span class="check">✓</span><span>Limit belanja transparan per periode</span></div>
            <div class="feature"><span class="check">✓</span><span>Bayar otomatis via potong gaji</span></div>
        </div>
    </div>

    <!-- KANAN: FORM -->
    <div class="right-panel">
        <div class="topbar">
            <a href="login.php">←</a>
            <h1>Pendaftaran Akun</h1>
        </div>
        <div class="body">
            <h2>Atur Kata Sandi</h2>
            <p class="sub">Lengkapi data di bawah ini untuk membuat akun Warung Koperasi PT. Induro Internasional.</p>

            <?php if ($error): ?><div class="alert">⚠️ <?= $error ?></div><?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="field">
                        <label>NIK <span class="req">*</span></label>
                        <input type="text" name="nik" value="<?= htmlspecialchars($nik) ?>" placeholder="Masukkan NIK" required>
                    </div>
                    <div class="field">
                        <label>Username <span class="req">*</span></label>
                        <input type="text" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="Masukkan username menggunakan nik" required>
                    </div>
                    <div class="field">
                        <label>Nama Lengkap <span class="req">*</span></label>
                        <input type="text" name="nama" value="<?= htmlspecialchars($nama) ?>" placeholder="Masukkan Nama Lengkap" required>
                    </div>
                    <div class="field">
                        <label>Departemen <span class="req">*</span></label>
                        <div style="display:flex; gap:8px; align-items:center;">
                            <select name="departemen_id" id="deptSelect" required style="flex:1;">
                                <option value="">Pilih Departemen</option>
                                <?php while($d = $dept_list->fetch_assoc()): ?>
                                <option value="<?= $d['id'] ?>" <?= ($_POST['departemen_id'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['nama']) ?></option>
                                <?php endwhile; ?>
                            </select>
                            <button type="button" class="btn-add-dept" onclick="openDeptModal()" title="Tambah departemen baru">➕</button>
                        </div>
                        <small style="font-size:11px; color:#999; display:block; margin-top:4px;">Tidak ada di list? Klik ➕ untuk tambah departemen baru.</small>
                    </div>
                    <div class="field">
                        <label>Kata Sandi <span class="req">*</span></label>
                        <div class="pw-wrap">
                            <input type="password" id="pass" name="password" placeholder="Masukkan Kata Sandi" required>
                            <span class="eye" onclick="togglePw('pass', this)">👁️</span>
                        </div>
                    </div>
                    <div class="field">
                        <label>Konfirmasi Kata Sandi <span class="req">*</span></label>
                        <div class="pw-wrap">
                            <input type="password" id="confirm" name="confirm_password" placeholder="Masukkan Konfirmasi Kata Sandi" required>
                            <span class="eye" onclick="togglePw('confirm', this)">👁️</span>
                        </div>
                    </div>

                    <div class="rules full">
                        <p>Kata Sandi wajib mengandung</p>
                        <div class="rule" id="r1"><span class="dot">✓</span> Minimum 6 Karakter</div>
                        <div class="rule" id="r2"><span class="dot">✓</span> Terdapat campuran angka dan huruf</div>
                        <div class="rule" id="r3"><span class="dot">✓</span> Kata Sandi baru dan konfirmasi sama</div>
                    </div>

                    <div class="field full">
                        <label>Foto Profil (Opsional)</label>
                        <input type="file" name="foto" accept="image/*" style="font-size:13px; padding-top:4px;">
                    </div>

                    <label class="agree full">
                        <input type="checkbox" name="setuju" required>
                        <span>Dengan mendaftar, saya menyetujui <a href="#">syarat &amp; ketentuan</a> Warung Koperasi PT. Induro Internasional</span>
                    </label>

                    <div class="full">
                        <button type="submit" class="btn">Simpan dan Daftar</button>
                        <p class="btn-login">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
                    </div>
                </div>
            </form>
        </div>
    </div>

</div>

<!-- MODAL TAMBAH DEPARTEMEN -->
<div class="dept-modal-bg" id="deptModal">
    <div class="dept-modal">
        <h3>➕ Tambah Departemen Baru</h3>
        <p>Masukkan nama departemen yang belum ada di list. Data akan langsung tersimpan ke database.</p>
        <div class="fg">
            <label>Nama Departemen</label>
            <input type="text" id="namaDeptInput" placeholder="Contoh: Logistik, R&D, dll" maxlength="50">
        </div>
        <div class="dept-msg" id="deptMsg"></div>
        <div class="dept-modal-btns">
            <button type="button" class="btn-cancel" onclick="closeDeptModal()">Batal</button>
            <button type="button" class="btn-save" id="btnSimpanDept" onclick="simpanDept()">💾 Simpan</button>
        </div>
    </div>
</div>

<script>
function togglePw(id, el) {
    const i = document.getElementById(id);
    i.type = i.type === 'password' ? 'text' : 'password';
    el.textContent = i.type === 'password' ? '👁️' : '🙈';
}
const pass = document.getElementById('pass'), conf = document.getElementById('confirm');
function cek() {
    document.getElementById('r1').classList.toggle('ok', pass.value.length >= 6);
    document.getElementById('r2').classList.toggle('ok', /[A-Za-z]/.test(pass.value) && /[0-9]/.test(pass.value));
    document.getElementById('r3').classList.toggle('ok', pass.value !== '' && pass.value === conf.value);
}
pass.addEventListener('input', cek);
conf.addEventListener('input', cek);

function openDeptModal() {
    document.getElementById('deptModal').classList.add('show');
    document.getElementById('namaDeptInput').value = '';
    document.getElementById('namaDeptInput').focus();
    hideDeptMsg();
}
function closeDeptModal() { document.getElementById('deptModal').classList.remove('show'); }
function showDeptMsg(type, text) { const m = document.getElementById('deptMsg'); m.className = 'dept-msg ' + type; m.textContent = text; }
function hideDeptMsg() { const m = document.getElementById('deptMsg'); m.className = 'dept-msg'; m.textContent = ''; }
function simpanDept() {
    const nama = document.getElementById('namaDeptInput').value.trim();
    const btn = document.getElementById('btnSimpanDept');
    if (nama === '') { showDeptMsg('error', '⚠️ Nama departemen tidak boleh kosong'); return; }
    btn.disabled = true; btn.textContent = '⏳ Menyimpan...';
    const formData = new FormData();
    formData.append('ajax_tambah_dept', '1');
    formData.append('nama_dept', nama);
    fetch('register.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const select = document.getElementById('deptSelect');
                const option = document.createElement('option');
                option.value = data.id; option.textContent = data.nama; option.selected = true;
                select.appendChild(option);
                showDeptMsg('success', '✅ Departemen "' + data.nama + '" ditambahkan');
                setTimeout(closeDeptModal, 1000);
            } else { showDeptMsg('error', '⚠️ ' + data.message); }
        })
        .catch(err => showDeptMsg('error', '⚠️ Koneksi gagal: ' + err.message))
        .finally(() => { btn.disabled = false; btn.textContent = '💾 Simpan'; });
}
document.getElementById('namaDeptInput').addEventListener('keypress', (e) => { if (e.key === 'Enter') { e.preventDefault(); simpanDept(); } });
document.getElementById('deptModal').addEventListener('click', (e) => { if (e.target.id === 'deptModal') closeDeptModal(); });
</script>
</body>
</html>