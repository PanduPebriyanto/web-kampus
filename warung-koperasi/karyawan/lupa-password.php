<?php
session_start();
include '../config/database.php';

$error = ''; $success = '';
$username = $nik = $nomor_hp = '';
$hasil_cek = null;

// ===== CEK TABEL & KOLOM (ANTI-ERROR) =====
$ada_tabel = $conn->query("SHOW TABLES LIKE 'permintaan_reset'");
$ada_tabel = ($ada_tabel && $ada_tabel->num_rows > 0);

$cek_kolom_hp = $conn->query("SHOW COLUMNS FROM karyawan LIKE 'nomor_hp'");
$ada_kolom_hp = ($cek_kolom_hp && $cek_kolom_hp->num_rows > 0);

// ===== AJUKAN PERMINTAAN =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajukan'])) {
    $username = trim($_POST['username'] ?? '');
    $nik      = trim($_POST['nik'] ?? '');
    $nomor_hp = trim($_POST['nomor_hp'] ?? '');

    if (!$ada_tabel) {
        $error = 'Sistem reset belum aktif. Hubungi admin.';
    } elseif (empty($username) || empty($nik)) {
        $error = 'Username dan NIK wajib diisi.';
    } else {
        // Verifikasi identitas ganda: username + NIK harus cocok
        $st = $conn->prepare("SELECT id, username, nik FROM karyawan WHERE username = ? AND nik = ?");
        $st->bind_param("ss", $username, $nik);
        $st->execute();
        $user = $st->get_result()->fetch_assoc();

        if (!$user) {
            $error = 'Username & NIK tidak cocok. Periksa kembali.';
        } else {
            // Tolak jika masih ada permintaan pending
            $cp = $conn->prepare("SELECT id FROM permintaan_reset WHERE karyawan_id = ? AND status = 'pending'");
            $cp->bind_param("i", $user['id']);
            $cp->execute();
            if ($cp->get_result()->num_rows > 0) {
                $error = 'Permintaan kamu masih diproses admin. Silakan cek status.';
            } else {
                $ins = $conn->prepare("INSERT INTO permintaan_reset (karyawan_id, username, nik, nomor_hp, status, created_at) VALUES (?,?,?,?,'pending',NOW())");
                $ins->bind_param("isss", $user['id'], $username, $nik, $nomor_hp);
                if ($ins->execute()) {
                    $success = 'Permintaan terkirim! Tunggu admin memproses, lalu cek status di bawah.';
                } else {
                    $error = 'Gagal mengirim permintaan.';
                }
            }
        }
    }
}

// ===== CEK STATUS =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cek'])) {
    $username = trim($_POST['cek_username'] ?? '');
    $nik      = trim($_POST['cek_nik'] ?? '');
    if ($ada_tabel && $username && $nik) {
        $st = $conn->prepare("SELECT * FROM permintaan_reset WHERE username = ? AND nik = ? ORDER BY created_at DESC LIMIT 1");
        $st->bind_param("ss", $username, $nik);
        $st->execute();
        $hasil_cek = $st->get_result()->fetch_assoc();
        if (!$hasil_cek) {
            $error = 'Belum ada permintaan untuk username & NIK tersebut.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lupa Password</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#f5f7fa; }
.app { max-width:520px; margin:0 auto; min-height:100vh; background:#fff; }

/* TOPBAR */
.topbar { display:flex; align-items:center; gap:12px; padding:16px; border-bottom:1px solid #f0f0f0; }
.topbar a { font-size:22px; color:#333; text-decoration:none; }
.topbar h1 { font-size:17px; color:#111; font-weight:600; }

/* BODY */
.body { padding:24px 20px 40px; }
.body h2 { font-size:24px; color:#111; margin-bottom:8px; }
.body .sub { font-size:13px; color:#666; margin-bottom:24px; line-height:1.5; }
.alert { padding:12px; border-radius:10px; font-size:13px; margin-bottom:16px; }
.alert-err { background:#fdecea; color:#b71c1c; }
.alert-ok { background:#d4edda; color:#155724; }

.field { border:1.5px solid #e5e7eb; border-radius:12px; padding:10px 14px; margin-bottom:14px; transition:border .2s; background:#fff; }
.field:focus-within { border-color:#1a73e8; }
.field label { display:block; font-size:11px; color:#888; margin-bottom:2px; }
.field label .req { color:#e74c3c; }
.field input { width:100%; border:none; outline:none; font-size:15px; color:#111; background:transparent; }

.btn { width:100%; padding:15px; background:#1a73e8; color:#fff; border:none; border-radius:12px; font-size:15px; font-weight:700; cursor:pointer; }
.btn:active { opacity:.85; }
.btn-outline { background:#fff; color:#1a73e8; border:1.5px solid #1a73e8; }

.divider { display:flex; align-items:center; gap:12px; margin:28px 0; color:#94a3b8; font-size:12px; font-weight:600; }
.divider::before, .divider::after { content:''; flex:1; height:1px; background:#e5e7eb; }

/* HASIL CEK */
.result { border-radius:14px; padding:18px; margin-top:18px; }
.result.pending { background:#fff8e1; border:1px solid #ffe082; }
.result.selesai { background:#e8f5e9; border:1px solid #a5d6a7; }
.result.ditolak { background:#fdecea; border:1px solid #f5c6cb; }
.result h4 { font-size:15px; margin-bottom:8px; display:flex; align-items:center; gap:8px; }
.result p { font-size:13px; color:#555; line-height:1.5; }
.pass-display { background:#fff; border:1.5px dashed #1a73e8; border-radius:10px; padding:14px; margin-top:12px; text-align:center; }
.pass-display b { font-size:24px; letter-spacing:4px; color:#0f172a; font-family:'Consolas',monospace; }
.pass-display small { display:block; font-size:11px; color:#999; margin-top:4px; }
.status-pill { display:inline-block; padding:3px 10px; border-radius:10px; font-size:11px; font-weight:700; margin-left:auto; }
.status-pill.pending { background:#fff3cd; color:#856404; }
.status-pill.selesai { background:#d4edda; color:#155724; }
.status-pill.ditolak { background:#f8d7da; color:#721c24; }

/* HERO (mobile hidden) */
.hero { display:none; }

/* ===== DESKTOP: FULL LAYAR + SPLIT ===== */
@media (min-width: 1024px) {
    .app { max-width:100% !important; display:grid; grid-template-columns:1.1fr 1fr; min-height:100vh; }

    .hero { display:flex; flex-direction:column; justify-content:center; padding:60px 70px; position:relative; overflow:hidden; color:#fff;
        background: radial-gradient(circle at 20% 30%, rgba(255,255,255,0.15) 0%, transparent 50%),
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
    .feature .check { width:28px; height:28px; background:linear-gradient(135deg,#4ade80,#22c55e); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:14px; flex-shrink:0; }
    .deco { position:absolute; right:-30px; bottom:-30px; font-size:220px; opacity:.08; pointer-events:none; z-index:1; }

    .right-panel { grid-column:2; overflow-y:auto; background:#fff; }
    .topbar { padding:20px 50px; }
    .topbar h1 { font-size:18px; }
    .body { padding: 40px 60px 60px !important; max-width: 100% !important; }
    .body h2 { font-size:30px; }
    .body .sub { font-size:14px; }
    .btn { max-width:360px; }
}

@media (min-width: 768px) and (max-width: 1023px) {
    .app { max-width:640px !important; box-shadow:0 0 40px rgba(0,0,0,0.1); }
}
</style>
</head>
<body>
<div class="app">

    <!-- KIRI: HERO -->
    <div class="hero">
        <div class="blob blob-1"></div>
        <div class="blob blob-2"></div>
        <div class="deco">🔐</div>
        <div class="badge-trust"><span class="dot"></span><span>Verifikasi Identitas Ganda</span></div>
        <div class="logo-wrap"><img src="../assets/img/logo-warung.jpeg" alt="Warung Koperasi" class="logo-icon"></div>
        <h2>Lupa<br><span class="highlight">Password?</span></h2>
        <p class="subtitle">Tenang, akunmu aman. Ajukan permintaan reset, lalu admin akan menyetujui dan membuatkan password baru untukmu.</p>
        <div class="features">
            <div class="feature"><span class="check">✓</span><span>Verifikasi pakai Username + NIK</span></div>
            <div class="feature"><span class="check">✓</span><span>Disetujui langsung oleh admin</span></div>
            <div class="feature"><span class="check">✓</span><span>Cek status kapan saja</span></div>
        </div>
    </div>

    <!-- KANAN: FORM -->
    <div class="right-panel">
        <div class="topbar">
            <a href="login.php">←</a>
            <h1>Lupa Password</h1>
        </div>
        <div class="body">
            <h2>Reset Password</h2>
            <p class="sub">Lupa kata sandi? Ajukan permintaan reset. Admin akan memproses permintaanmu, lalu kamu bisa cek hasilnya di sini.</p>

            <?php if ($error): ?><div class="alert alert-err">⚠️ <?= $error ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-ok">✅ <?= $success ?></div><?php endif; ?>

            <!-- FORM AJUKAN -->
            <form method="POST">
                <div class="field">
                    <label>Username <span class="req">*</span></label>
                    <input type="text" name="username" id="aj_username" value="<?= htmlspecialchars($username) ?>" placeholder="Username akun kamu" required>
                </div>
                <div class="field">
                    <label>NIK <span class="req">*</span></label>
                    <input type="text" name="nik" id="aj_nik" value="<?= htmlspecialchars($nik) ?>" placeholder="NIK untuk verifikasi" required>
                </div>
                <div class="field">
                    <label>Nomor HP (WhatsApp)</label>
                    <input type="tel" name="nomor_hp" value="<?= htmlspecialchars($nomor_hp) ?>" placeholder="081234567890 (opsional)">
                </div>
                <button type="submit" name="ajukan" class="btn">📨 Ajukan Permintaan Reset</button>
            </form>

            <div class="divider">ATAU CEK STATUS</div>

            <!-- FORM CEK -->
            <form method="POST">
                <div class="field">
                    <label>Username</label>
                    <input type="text" name="cek_username" value="<?= htmlspecialchars($_POST['cek_username'] ?? '') ?>" placeholder="Username" required>
                </div>
                <div class="field">
                    <label>NIK</label>
                    <input type="text" name="cek_nik" value="<?= htmlspecialchars($_POST['cek_nik'] ?? '') ?>" placeholder="NIK" required>
                </div>
                <button type="submit" name="cek" class="btn btn-outline">🔍 Cek Status Permintaan</button>
            </form>

            <!-- HASIL CEK -->
            <?php if ($hasil_cek): ?>
            <div class="result <?= $hasil_cek['status'] ?>">
                <h4>
                    <?php if ($hasil_cek['status']=='pending'): ?>⏳ Menunggu Admin
                    <?php elseif ($hasil_cek['status']=='selesai'): ?>✅ Sudah Direset
                    <?php else: ?>❌ Ditolak<?php endif; ?>
                    <span class="status-pill <?= $hasil_cek['status'] ?>"><?= ucfirst($hasil_cek['status']) ?></span>
                </h4>
                <p>Permintaan dibuat: <?= date('d/m/Y H:i', strtotime($hasil_cek['created_at'])) ?></p>

                <?php if ($hasil_cek['status']=='pending'): ?>
                    <p style="margin-top:8px;">Permintaanmu sedang diproses admin. Silakan cek kembali beberapa saat lagi.</p>
                <?php elseif ($hasil_cek['status']=='selesai'): ?>
                    <p style="margin-top:8px;">Password barumu sudah siap. Gunakan untuk login, lalu segera ganti dengan password pilihanmu.</p>
                    <div class="pass-display">
                        <b><?= htmlspecialchars($hasil_cek['password_baru']) ?></b>
                        <small>Mode demo — di produksi dikirim via WhatsApp/email</small>
                    </div>
                    <a href="login.php" class="btn" style="display:block; text-align:center; text-decoration:none; margin-top:14px;">🔓 Login Sekarang</a>
                <?php else: ?>
                    <p style="margin-top:8px;">Permintaan ditolak: <?= htmlspecialchars($hasil_cek['keterangan'] ?? 'Tidak ada keterangan') ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div>
    </div>

</div>
</body>
</html>