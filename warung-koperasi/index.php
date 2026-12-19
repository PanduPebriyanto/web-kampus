<?php
session_start();
// Cek jika sudah login, redirect ke dashboard
if (isset($_SESSION['karyawan_id'])) {
    header("Location: karyawan/dashboard.php");
    exit();
}
if (isset($_SESSION['admin_id'])) {
    header("Location: admin/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PT. Induro Internasional - Warung Koperasi</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body {
    background: #0a1628;
    color: #fff;
    min-height: 100vh;
    overflow-x: hidden;
    position: relative;
}

/* ===== ANIMATED BACKGROUND ===== */
.bg-gradient {
    position: fixed;
    inset: 0;
    background: 
        radial-gradient(ellipse at 20% 50%, rgba(30, 58, 138, 0.4) 0%, transparent 50%),
        radial-gradient(ellipse at 80% 20%, rgba(59, 130, 246, 0.3) 0%, transparent 50%),
        radial-gradient(ellipse at 40% 80%, rgba(14, 165, 233, 0.2) 0%, transparent 50%),
        linear-gradient(180deg, #0a1628 0%, #1e3a8a 50%, #0f172a 100%);
    z-index: 0;
}

/* Floating blobs */
.blob {
    position: fixed;
    border-radius: 50%;
    filter: blur(80px);
    opacity: 0.4;
    pointer-events: none;
    z-index: 1;
}
.blob-1 { width: 400px; height: 400px; background: #1e40af; top: -100px; left: -100px; animation: float1 12s ease-in-out infinite; }
.blob-2 { width: 350px; height: 350px; background: #3b82f6; bottom: -80px; right: -80px; animation: float2 15s ease-in-out infinite; }
.blob-3 { width: 280px; height: 280px; background: #0ea5e9; top: 40%; left: 60%; animation: float3 18s ease-in-out infinite; opacity: 0.3; }

@keyframes float1 { 0%,100%{transform:translate(0,0) scale(1);} 50%{transform:translate(50px,30px) scale(1.1);} }
@keyframes float2 { 0%,100%{transform:translate(0,0) scale(1);} 50%{transform:translate(-40px,-50px) scale(1.15);} }
@keyframes float3 { 0%,100%{transform:translate(0,0) scale(1);} 50%{transform:translate(-60px,40px) scale(0.9);} }

/* Particles */
.particle {
    position: fixed;
    background: rgba(255,255,255,0.15);
    border-radius: 50%;
    pointer-events: none;
    z-index: 1;
    animation: rise linear infinite;
}
@keyframes rise {
    0% { transform: translateY(100vh) translateX(0); opacity: 0; }
    10% { opacity: 1; }
    90% { opacity: 1; }
    100% { transform: translateY(-100px) translateX(30px); opacity: 0; }
}

/* ===== MAIN CONTENT ===== */
.container {
    position: relative;
    z-index: 10;
    max-width: 1200px;
    margin: 0 auto;
    padding: 40px 20px;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
}

/* ===== HERO SECTION ===== */
.hero {
    text-align: center;
    margin-bottom: 50px;
    animation: fadeInDown 1s ease;
}
@keyframes fadeInDown { from{opacity:0; transform:translateY(-30px);} to{opacity:1; transform:translateY(0);} }

.logo-wrap {
    width: 140px;
    height: 140px;
    margin: 0 auto 24px;
    position: relative;
}
.logo-circle {
    width: 140px;
    height: 140px;
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(20px);
    border: 2px solid rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 0 60px rgba(59, 130, 246, 0.5);
    animation: logoPulse 3s ease-in-out infinite;
    position: relative;
    overflow: hidden;
}
.logo-circle::before {
    content: '';
    position: absolute;
    inset: -50%;
    background: conic-gradient(from 0deg, transparent, rgba(59,130,246,0.3), transparent);
    animation: rotate 4s linear infinite;
}
@keyframes rotate { to { transform: rotate(360deg); } }
@keyframes logoPulse { 0%,100%{transform:scale(1);} 50%{transform:scale(1.05);} }

.logo-circle img {
    width: 110px;
    height: 110px;
    object-fit: contain;
    border-radius: 50%;
    position: relative;
    z-index: 2;
}

.hero h1 {
    font-size: 48px;
    font-weight: 800;
    margin-bottom: 12px;
    letter-spacing: -1px;
}
.hero h1 .white { color: #fff; }
.hero h1 .cyan { color: #06b6d4; text-shadow: 0 0 30px rgba(6,182,212,0.5); }

.hero .subtitle {
    font-size: 14px;
    color: rgba(255,255,255,0.6);
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 16px;
}
.hero .desc {
    font-size: 16px;
    color: rgba(255,255,255,0.8);
    max-width: 600px;
    margin: 0 auto 32px;
    line-height: 1.6;
}

/* ===== MAIN BUTTON ===== */
.btn-masuk {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    padding: 18px 48px;
    background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);
    color: #fff;
    text-decoration: none;
    border-radius: 50px;
    font-size: 18px;
    font-weight: 700;
    letter-spacing: 1px;
    box-shadow: 0 10px 40px rgba(6,182,212,0.4);
    transition: all 0.3s;
    position: relative;
    overflow: hidden;
    cursor: pointer;
    border: none;
}
.btn-masuk::before {
    content: '';
    position: absolute;
    top: 0; left: -100%;
    width: 100%; height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.5s;
}
.btn-masuk:hover::before { left: 100%; }
.btn-masuk:hover {
    transform: translateY(-3px);
    box-shadow: 0 15px 50px rgba(6,182,212,0.6);
}
.btn-masuk:active { transform: translateY(-1px); }

/* ===== LOGIN CHOICE (hidden by default) ===== */
.login-choice {
    display: none;
    animation: fadeInUp 0.5s ease;
    margin-bottom: 40px;
}
.login-choice.show { display: block; }
@keyframes fadeInUp { from{opacity:0; transform:translateY(30px);} to{opacity:1; transform:translateY(0);} }

.login-choice h3 {
    font-size: 28px;
    margin-bottom: 24px;
    color: #06b6d4;
    text-align: center;
}
.login-cards {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    max-width: 900px;
    margin: 0 auto;
}
.login-card {
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 20px;
    padding: 32px 24px;
    text-align: center;
    text-decoration: none;
    color: #fff;
    transition: all 0.3s;
    cursor: pointer;
}
.login-card:hover {
    background: rgba(255,255,255,0.1);
    border-color: #06b6d4;
    transform: translateY(-8px);
    box-shadow: 0 20px 60px rgba(6,182,212,0.3);
}
.login-card .icon {
    font-size: 48px;
    margin-bottom: 16px;
}
.login-card h4 {
    font-size: 18px;
    margin-bottom: 8px;
    color: #06b6d4;
}
.login-card p {
    font-size: 13px;
    color: rgba(255,255,255,0.7);
    line-height: 1.5;
}

.btn-kembali {
    display: inline-block;
    margin-top: 24px;
    padding: 10px 24px;
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.2);
    color: #fff;
    text-decoration: none;
    border-radius: 10px;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.3s;
}
.btn-kembali:hover { background: rgba(255,255,255,0.2); }

/* ===== FEATURES GRID ===== */
.features {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 20px;
    width: 100%;
    max-width: 1100px;
    margin-top: 20px;
}
.feature-card {
    background: rgba(255,255,255,0.03);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 16px;
    padding: 28px 24px;
    transition: all 0.4s;
    position: relative;
    overflow: hidden;
}
.feature-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 3px;
    background: linear-gradient(90deg, #06b6d4, #3b82f6);
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.4s;
}
.feature-card:hover::before { transform: scaleX(1); }
.feature-card:hover {
    background: rgba(255,255,255,0.06);
    border-color: rgba(6,182,212,0.3);
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
}
.feature-card .icon {
    font-size: 36px;
    margin-bottom: 16px;
}
.feature-card h4 {
    font-size: 14px;
    color: #06b6d4;
    margin-bottom: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.feature-card p {
    font-size: 13px;
    color: rgba(255,255,255,0.7);
    line-height: 1.6;
}

/* ===== FOOTER ===== */
.footer {
    margin-top: 60px;
    padding-top: 30px;
    border-top: 1px solid rgba(255,255,255,0.1);
    text-align: center;
    font-size: 12px;
    color: rgba(255,255,255,0.5);
    width: 100%;
}
.footer a { color: #06b6d4; text-decoration: none; }

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
    .hero h1 { font-size: 32px; }
    .hero .desc { font-size: 14px; }
    .btn-masuk { padding: 16px 36px; font-size: 16px; }
    .login-cards { grid-template-columns: 1fr; }
    .features { grid-template-columns: 1fr; }
    .logo-wrap { width: 120px; height: 120px; }
    .logo-circle { width: 120px; height: 120px; }
    .logo-circle img { width: 95px; height: 95px; }
}
</style>
</head>
<body>

<!-- Background -->
<div class="bg-gradient"></div>
<div class="blob blob-1"></div>
<div class="blob blob-2"></div>
<div class="blob blob-3"></div>

<!-- Particles (generated by JS) -->
<div id="particles"></div>

<div class="container">

    <!-- HERO -->
    <div class="hero">
        <div class="logo-wrap">
            <div class="logo-circle">
                <img src="assets/img/logo-warung.jpeg" alt="Warung Koperasi">
            </div>
        </div>
        <h1><span class="white">PT. INDURO</span> <span class="cyan">INTERNASIONAL</span></h1>
        <div class="subtitle">Warung Koperasi Management System</div>
        <p class="desc">Sistem warung koperasi modern untuk manajemen transaksi karyawan PT. Induro Internasional. Hanya dapat diakses lewat WiFi warung koperasi saja.</p>

        <button class="btn-masuk" id="btnMasuk" onclick="showLogin()">
            🔓 Masuk Sistem
        </button>
    </div>

    <!-- LOGIN CHOICE -->
    <div class="login-choice" id="loginChoice">
        <h3>Pilih Jenis Login</h3>
        <div class="login-cards">
            <a href="karyawan/login.php" class="login-card">
                <div class="icon">👤</div>
                <h4>Login Karyawan</h4>
                <p>Belanja online, lihat katalog produk, dan riwayat transaksi</p>
            </a>
            <a href="admin/login.php" class="login-card">
                <div class="icon">👨‍💼</div>
                <h4>Login Admin</h4>
                <p>Kelola produk, proses pesanan, dan monitoring transaksi</p>
            </a>
            <a href="karyawan/register.php" class="login-card">
                <div class="icon">📝</div>
                <h4>Daftar Baru</h4>
                <p>Registrasi akun karyawan baru untuk mulai belanja</p>
            </a>
        </div>
        <div style="text-align:center;">
            <button class="btn-kembali" onclick="hideLogin()">← Kembali</button>
        </div>
    </div>

    <!-- FEATURES -->
    <div class="features">
        <div class="feature-card">
            <div class="icon">🛒</div>
            <h4>Belanja Online</h4>
            <p>Karyawan dapat memesan barang kapan saja melalui HP atau tablet. Katalog lengkap dengan foto produk dan stok real-time.</p>
        </div>
        <div class="feature-card">
            <div class="icon">📋</div>
            <h4>Kelola Pesanan</h4>
            <p>Admin dapat memproses pesanan dengan sistem antrian nomor pesanan. Foto profil karyawan untuk verifikasi identitas.</p>
        </div>
        <div class="feature-card">
            <div class="icon">🖨️</div>
            <h4>Cetak Struk Bluetooth</h4>
            <p>Integrasi printer thermal via Bluetooth. Struk otomatis tercetak saat transaksi selesai. Support printer 58mm/80mm.</p>
        </div>
        <div class="feature-card">
            <div class="icon">📊</div>
            <h4>Dashboard Real-Time</h4>
            <p>Monitoring omzet, transaksi, dan stok menipis secara real-time. Notifikasi Telegram untuk pesanan baru.</p>
        </div>
        <div class="feature-card">
            <div class="icon">🔒</div>
            <h4>Keamanan Terjamin</h4>
            <p>Session 7 hari, password ter-hash bcrypt, foto profil wajib, dan log aktivitas admin untuk audit trail.</p>
        </div>
    </div>

    <!-- FOOTER -->
    <div class="footer">
        <p>&copy; 2026 PT. Induro Internasional. All rights reserved.</p>
        <p>Version <strong style="color:#06b6d4;">1.0.0</strong> | Local Network: localhost</p>
    </div>

</div>

<script>
// Generate particles
const particlesContainer = document.getElementById('particles');
for (let i = 0; i < 20; i++) {
    const p = document.createElement('div');
    p.className = 'particle';
    p.style.width = Math.random() * 4 + 2 + 'px';
    p.style.height = p.style.width;
    p.style.left = Math.random() * 100 + '%';
    p.style.animationDuration = Math.random() * 10 + 10 + 's';
    p.style.animationDelay = Math.random() * 5 + 's';
    particlesContainer.appendChild(p);
}

// Toggle login choice
function showLogin() {
    document.getElementById('btnMasuk').style.display = 'none';
    document.getElementById('loginChoice').classList.add('show');
    document.getElementById('loginChoice').scrollIntoView({ behavior: 'smooth', block: 'center' });
}
function hideLogin() {
    document.getElementById('loginChoice').classList.remove('show');
    document.getElementById('btnMasuk').style.display = 'inline-flex';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

</body>
</html>