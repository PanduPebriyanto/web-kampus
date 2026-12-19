<?php
session_start();
include '../config/database.php';

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi';
    } else {
        $stmt = $conn->prepare("SELECT id, nama, username, password, status FROM karyawan WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 0) {
            $error = 'Username tidak ditemukan';
        } else {
            $user = $result->fetch_assoc();
            if ($user['status'] != 'aktif') {
                $error = 'Akun tidak aktif. Hubungi admin.';
            } elseif (!password_verify($password, $user['password'])) {
                $error = 'Password salah';
            } else {
                $_SESSION['karyawan_id'] = $user['id'];
                $_SESSION['karyawan_nama'] = $user['nama'];
                header("Location: dashboard.php");
                exit();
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
<title>Masuk - Warung Koperasi</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#e2e8f0; }
.app { max-width:520px; margin:0 auto; min-height:100vh; background:#fff; }
@media (max-width:767px) { body { background:#fff; } }

.topbar { display:flex; align-items:center; gap:12px; padding:16px; border-bottom:1px solid #f0f0f0; }
.topbar a { font-size:22px; color:#333; text-decoration:none; }
.topbar h1 { font-size:17px; color:#111; font-weight:600; }

.body { padding:24px 20px 40px; }
.body h2 { font-size:28px; color:#111; margin-bottom:10px; }
.body .sub { font-size:14px; color:#666; line-height:1.6; margin-bottom:28px; }
.field { border:1.5px solid #e5e7eb; border-radius:12px; padding:12px 14px; margin-bottom:14px; background:#fff; transition:border .2s; }
.field:focus-within { border-color:#1a73e8; }
.field input { width:100%; border:none; outline:none; font-size:15px; color:#111; background:transparent; }
.btn { width:100%; padding:15px; background:#1a73e8; color:#fff; border:none; border-radius:12px; font-size:15px; font-weight:700; cursor:pointer; margin-top:8px; transition:all .2s; }
.btn:hover { background:#0d47a1; transform:translateY(-1px); box-shadow:0 6px 20px rgba(26,115,232,0.3); }
.btn:active { opacity:.85; }
.alert { background:#fdecea; color:#b71c1c; padding:12px; border-radius:10px; font-size:13px; margin-bottom:16px; }
.footer { text-align:center; margin-top:18px; font-size:13px; color:#666; }
.footer a { color:#1a73e8; text-decoration:none; font-weight:600; }
.footer a:hover { text-decoration:underline; }
.link-lupa { display:inline-flex; align-items:center; gap:6px; padding:10px 20px; background:#fef3c7; color:#92400e; border:1px solid #fbbf24; border-radius:10px; text-decoration:none; font-size:13px; font-weight:600; transition:all .2s; }
.link-lupa:hover { background:#fde68a; transform:translateY(-1px); box-shadow:0 4px 12px rgba(251,191,36,0.3); }

/* TOMBOL KEMBALI (selalu tampil, di bawah form) */
.btn-back-home { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; max-width:360px; margin:22px auto 0; padding:13px; background:#f1f5f9; color:#475569; border:1.5px solid #e2e8f0; border-radius:12px; text-decoration:none; font-size:14px; font-weight:700; transition:all .25s; }
.btn-back-home:hover { background:#e2e8f0; color:#0f172a; transform:translateY(-2px); box-shadow:0 6px 16px rgba(0,0,0,0.08); }

.hero { display:none; }

@media (min-width: 768px) and (max-width: 1023px) {
    .app { max-width:640px !important; box-shadow:0 0 40px rgba(0,0,0,0.1); }
}

@media (min-width: 1024px) {
    body { background:#f5f7fa; }
    .app { max-width:100% !important; display:grid; grid-template-columns:1.1fr 1fr; min-height:100vh; background:#fff; }

    .hero { display:flex; flex-direction:column; justify-content:center; padding:70px 80px; position:relative; overflow:hidden; color:#fff;
        background:
            radial-gradient(circle at 20% 30%, rgba(255,255,255,0.15) 0%, transparent 50%),
            radial-gradient(circle at 80% 70%, rgba(255,255,255,0.1) 0%, transparent 40%),
            linear-gradient(135deg, #1e3a8a 0%, #1a73e8 40%, #0ea5e9 100%); }
    .hero::before { content:''; position:absolute; inset:0; background-image:radial-gradient(circle, rgba(255,255,255,0.08) 1px, transparent 1px); background-size:24px 24px; pointer-events:none; }
    .blob { position:absolute; border-radius:50%; filter:blur(60px); opacity:0.5; pointer-events:none; animation:float 8s ease-in-out infinite; }
    .blob-1 { width:300px; height:300px; background:#60a5fa; top:-80px; right:-80px; }
    .blob-2 { width:250px; height:250px; background:#3b82f6; bottom:-60px; left:-60px; animation-delay:2s; }
    .blob-3 { width:180px; height:180px; background:#06b6d4; top:40%; right:20%; animation-delay:4s; opacity:0.3; }
    @keyframes float { 0%,100%{transform:translate(0,0) scale(1);} 50%{transform:translate(20px,-20px) scale(1.1);} }
    .badge-trust { display:inline-flex; align-items:center; gap:8px; background:rgba(255,255,255,0.15); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.2); padding:8px 16px; border-radius:30px; font-size:12px; font-weight:600; margin-bottom:28px; width:fit-content; position:relative; z-index:2; }
    .badge-trust .dot { width:8px; height:8px; background:#4ade80; border-radius:50%; animation:pulse-dot 2s infinite; }
    @keyframes pulse-dot { 0%,100%{opacity:1;} 50%{opacity:0.4;} }
    .logo-wrap { position:relative; width:90px; height:90px; margin-bottom:24px; z-index:2; }
    .logo-icon { width:90px; height:90px; background:rgba(255,255,255,0.15); backdrop-filter:blur(10px); border:2px solid rgba(255,255,255,0.3); border-radius:24px; display:flex; align-items:center; justify-content:center; box-shadow:0 10px 40px rgba(0,0,0,0.2); animation:logo-float 4s ease-in-out infinite; object-fit:contain; padding:10px; }
    @keyframes logo-float { 0%,100%{transform:translateY(0);} 50%{transform:translateY(-8px);} }
    .hero h2 { font-size:42px; line-height:1.15; margin-bottom:16px; font-weight:800; letter-spacing:-0.5px; position:relative; z-index:2; }
    .hero h2 .highlight { background:linear-gradient(90deg,#fbbf24,#f59e0b); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
    .hero .subtitle { font-size:16px; opacity:0.9; line-height:1.6; max-width:440px; margin-bottom:32px; position:relative; z-index:2; }
    .features { display:flex; flex-direction:column; gap:12px; position:relative; z-index:2; }
    .feature { display:flex; align-items:center; gap:14px; background:rgba(255,255,255,0.1); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.15); padding:14px 18px; border-radius:14px; font-size:14px; font-weight:500; transition:all .3s; }
    .feature:hover { background:rgba(255,255,255,0.18); transform:translateX(6px); }
    .feature .check { width:28px; height:28px; background:linear-gradient(135deg,#4ade80,#22c55e); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:14px; flex-shrink:0; box-shadow:0 4px 12px rgba(74,222,128,0.4); }
    .stats-row { display:flex; gap:28px; margin-top:36px; padding-top:28px; border-top:1px solid rgba(255,255,255,0.15); position:relative; z-index:2; }
    .stat-item .num { font-size:26px; font-weight:800; display:block; margin-bottom:2px; }
    .stat-item .lbl { font-size:11px; opacity:0.8; text-transform:uppercase; letter-spacing:0.5px; }
    .deco-cart { position:absolute; right:-30px; bottom:-30px; font-size:220px; opacity:0.08; transform:rotate(-15deg); pointer-events:none; z-index:1; }
    .particle { position:absolute; background:rgba(255,255,255,0.3); border-radius:50%; pointer-events:none; animation:particle-float linear infinite; }
    .p1 { width:6px; height:6px; top:15%; left:10%; animation-duration:12s; }
    .p2 { width:4px; height:4px; top:60%; left:85%; animation-duration:15s; animation-delay:2s; }
    .p3 { width:8px; height:8px; top:80%; left:20%; animation-duration:18s; animation-delay:4s; }
    .p4 { width:5px; height:5px; top:30%; left:70%; animation-duration:14s; animation-delay:1s; }
    @keyframes particle-float { 0%{transform:translateY(0) translateX(0); opacity:0;} 10%{opacity:1;} 90%{opacity:1;} 100%{transform:translateY(-100vh) translateX(50px); opacity:0;} }

    .right-panel { grid-column:2; background:#fff; width:100%; display:flex; flex-direction:column; }
    .topbar { padding:24px 60px !important; border-bottom:1px solid #f0f0f0; }
    .topbar h1 { font-size:18px; }
    .body { flex:1; display:flex; flex-direction:column; justify-content:center; padding:40px 60px !important; max-width:100% !important; width:100%; }
    .body h2 { font-size:32px; }
    .body .sub { font-size:14px; max-width:100%; }
    .field { padding:14px 16px; margin-bottom:16px; }
    .field input { font-size:16px; }
    .btn { max-width:100% !important; padding:16px; font-size:16px; }
    .btn-back-home { max-width:360px; }
}
</style>
</head>
<body>
<div class="app">

    <!-- KIRI: HERO -->
    <div class="hero">
        <div class="blob blob-1"></div>
        <div class="blob blob-2"></div>
        <div class="blob blob-3"></div>
        <div class="particle p1"></div>
        <div class="particle p2"></div>
        <div class="particle p3"></div>
        <div class="particle p4"></div>
        <div class="deco-cart">🛒</div>
        <div class="badge-trust"><span class="dot"></span><span>Trusted by 100+ Karyawan PT. Induro</span></div>
        <div class="logo-wrap"><img src="../assets/img/logo-warung.jpeg" alt="Warung Koperasi" class="logo-icon"></div>
        <h2>Warung Koperasi<br><span class="highlight">PT. Induro Internasional</span></h2>
        <p class="subtitle">Belanja kebutuhan kantor lebih mudah, bayar otomatis dari potongan gaji bulanan.</p>
        <div class="features">
            <div class="feature"><span class="check">✓</span><span>Belanja kapan saja, tanpa tunai</span></div>
            <div class="feature"><span class="check">✓</span><span>Limit & riwayat transparan</span></div>
            <div class="feature"><span class="check">✓</span><span>Pembayaran via potong gaji</span></div>
        </div>
        <div class="stats-row">
            <div class="stat-item"><span class="num">500+</span><span class="lbl">Produk</span></div>
            <div class="stat-item"><span class="num">100+</span><span class="lbl">Karyawan</span></div>
        </div>
    </div>

    <!-- KANAN: PANEL PUTIH -->
    <div class="right-panel">
        <div class="topbar">
            <a href="../index.php">←</a>
            <h1>Masuk atau Daftar Akun</h1>
        </div>

        <div class="body">
            <h2>Halo, silakan masuk!</h2>
            <p class="sub">Gunakan username untuk masuk ke akun Warung Koperasi PT. Induro Internasional.</p>

            <?php if ($error): ?><div class="alert">⚠️ <?= $error ?></div><?php endif; ?>

            <form method="POST">
                <div class="field">
                    <input type="text" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="Masukkan username" required autofocus>
                </div>
                <div class="field">
                    <input type="password" name="password" placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="btn">Lanjut</button>
            </form>

            <div class="footer">
                Belum punya akun? <a href="register.php">Daftar di sini</a>
            </div>
            <div class="footer">
                <a href="lupa-password.php" class="link-lupa">🔑 Lupa password? Klik di sini</a>
            </div>

            <!-- TOMBOL KEMBALI (pasti muncul di semua layar) -->
            <a href="../index.php" class="btn-back-home">← Kembali ke Beranda</a>
        </div>
    </div>

</div>
</body>
</html>