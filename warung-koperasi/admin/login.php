<?php
session_start();
include '../config/database.php';

$error = '';
$username = '';
$server_ip = defined('SERVER_IP') ? SERVER_IP : 'localhost';

if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi';
    } else {
        $stmt = $conn->prepare("SELECT id, nama, username, password FROM admin WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_nama'] = $admin['nama'];
            header("Location: dashboard.php");
            exit();
        } else {
            $error = 'Username atau password salah';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Admin - Warung Koperasi</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#0a1628; color:#fff; min-height:100vh; overflow-x:hidden; }

.bg-gradient {
    position:fixed; inset:0; z-index:0;
    background:
        radial-gradient(ellipse at 20% 50%, rgba(30,58,138,0.45) 0%, transparent 50%),
        radial-gradient(ellipse at 80% 20%, rgba(59,130,246,0.3) 0%, transparent 50%),
        radial-gradient(ellipse at 40% 80%, rgba(14,165,233,0.22) 0%, transparent 50%),
        linear-gradient(180deg,#0a1628 0%,#1e3a8a 50%,#0f172a 100%);
}
.blob { position:fixed; border-radius:50%; filter:blur(80px); opacity:.4; pointer-events:none; z-index:1; }
.blob-1 { width:420px; height:420px; background:#1e40af; top:-120px; left:-120px; animation:float1 12s ease-in-out infinite; }
.blob-2 { width:360px; height:360px; background:#3b82f6; bottom:-100px; right:-100px; animation:float2 15s ease-in-out infinite; }
.blob-3 { width:280px; height:280px; background:#0ea5e9; top:45%; left:62%; animation:float3 18s ease-in-out infinite; opacity:.28; }
@keyframes float1 { 0%,100%{transform:translate(0,0) scale(1);} 50%{transform:translate(50px,30px) scale(1.1);} }
@keyframes float2 { 0%,100%{transform:translate(0,0) scale(1);} 50%{transform:translate(-40px,-50px) scale(1.15);} }
@keyframes float3 { 0%,100%{transform:translate(0,0) scale(1);} 50%{transform:translate(-60px,40px) scale(0.9);} }
.particle { position:fixed; background:rgba(255,255,255,0.15); border-radius:50%; pointer-events:none; z-index:1; animation:rise linear infinite; }
@keyframes rise { 0%{transform:translateY(100vh) translateX(0); opacity:0;} 10%{opacity:1;} 90%{opacity:1;} 100%{transform:translateY(-100px) translateX(30px); opacity:0;} }

.app { position:relative; z-index:10; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:24px; }

.login-card {
    width:100%; max-width:440px;
    background:rgba(255,255,255,0.06);
    backdrop-filter:blur(24px);
    -webkit-backdrop-filter:blur(24px);
    border:1px solid rgba(255,255,255,0.12);
    border-radius:24px;
    padding:40px 32px;
    box-shadow:0 25px 70px rgba(0,0,0,0.45);
    animation:cardIn .7s ease;
}
@keyframes cardIn { from{opacity:0; transform:translateY(30px) scale(.97);} to{opacity:1; transform:translateY(0) scale(1);} }

.logo-badge {
    width:84px; height:84px; margin:0 auto 18px;
    background:rgba(255,255,255,0.1);
    backdrop-filter:blur(10px);
    border:2px solid rgba(255,255,255,0.25);
    border-radius:50%;
    display:flex; align-items:center; justify-content:center;
    box-shadow:0 0 40px rgba(6,182,212,0.35);
    animation:logoPulse 3s ease-in-out infinite;
    overflow:hidden;
}
.logo-badge img { width:64px; height:64px; object-fit:contain; border-radius:50%; }
@keyframes logoPulse { 0%,100%{transform:scale(1); box-shadow:0 0 40px rgba(6,182,212,0.35);} 50%{transform:scale(1.05); box-shadow:0 0 55px rgba(6,182,212,0.55);} }

.login-card h1 { font-size:24px; text-align:center; margin-bottom:6px; font-weight:800; letter-spacing:.3px; }
.login-card h1 .lock { color:#fbbf24; }
.login-card .tagline { text-align:center; font-size:12.5px; color:rgba(255,255,255,0.6); margin-bottom:28px; }

.alert { background:rgba(239,68,68,0.15); border:1px solid rgba(239,68,68,0.4); color:#fca5a5; padding:12px 14px; border-radius:12px; font-size:13px; margin-bottom:18px; display:flex; align-items:center; gap:8px; }

.fg { margin-bottom:18px; }
.fg label { display:block; font-size:12px; font-weight:600; color:rgba(255,255,255,0.75); margin-bottom:7px; letter-spacing:.3px; }
.input-wrap { position:relative; display:flex; align-items:center; }
.input-wrap .ic { position:absolute; left:14px; font-size:16px; opacity:.6; pointer-events:none; }
.fg input {
    width:100%; padding:13px 44px;
    background:rgba(255,255,255,0.07);
    border:1.5px solid rgba(255,255,255,0.15);
    border-radius:12px;
    color:#fff; font-size:14px; outline:none;
    transition:all .25s;
}
.fg input::placeholder { color:rgba(255,255,255,0.4); }
.fg input:focus { border-color:#06b6d4; background:rgba(255,255,255,0.1); box-shadow:0 0 0 3px rgba(6,182,212,0.2); }
.eye { position:absolute; right:14px; font-size:16px; cursor:pointer; opacity:.7; user-select:none; transition:opacity .2s; }
.eye:hover { opacity:1; }

.btn-login {
    width:100%; padding:15px;
    background:linear-gradient(135deg,#06b6d4 0%,#0891b2 100%);
    color:#fff; border:none; border-radius:12px;
    font-size:15px; font-weight:700; letter-spacing:.5px;
    cursor:pointer; position:relative; overflow:hidden;
    box-shadow:0 8px 28px rgba(6,182,212,0.4);
    transition:all .3s;
    margin-top:6px;
}
.btn-login::before { content:''; position:absolute; top:0; left:-100%; width:100%; height:100%; background:linear-gradient(90deg,transparent,rgba(255,255,255,0.35),transparent); transition:left .5s; }
.btn-login:hover { transform:translateY(-2px); box-shadow:0 12px 36px rgba(6,182,212,0.55); }
.btn-login:hover::before { left:100%; }
.btn-login:active { transform:translateY(0); }

.card-footer { text-align:center; margin-top:22px; font-size:12px; color:rgba(255,255,255,0.5); }
.card-footer .ip { display:inline-block; background:rgba(255,255,255,0.08); padding:4px 12px; border-radius:20px; margin-bottom:12px; font-family:'Consolas',monospace; letter-spacing:.5px; }
.card-footer a { color:#06b6d4; text-decoration:none; font-weight:600; }
.card-footer a:hover { text-decoration:underline; }

.hero { display:none; }

@media (min-width:1024px) {
    .app {
        display:grid;
        grid-template-columns:1.05fr 1fr;
        padding:0;
        align-items:stretch;
    }
    .hero {
        display:flex; flex-direction:column; justify-content:center;
        padding:60px 70px; position:relative; overflow:hidden;
    }
    .hero::before {
        content:''; position:absolute; inset:0;
        background-image:radial-gradient(circle, rgba(255,255,255,0.06) 1px, transparent 1px);
        background-size:26px 26px; pointer-events:none;
    }
    .hero .shield {
        width:96px; height:96px; border-radius:24px;
        background:rgba(255,255,255,0.1); backdrop-filter:blur(10px);
        border:2px solid rgba(255,255,255,0.25);
        display:flex; align-items:center; justify-content:center;
        font-size:48px; margin-bottom:26px;
        box-shadow:0 10px 40px rgba(0,0,0,0.25);
        animation:logo-float 4s ease-in-out infinite;
        position:relative; z-index:2;
    }
    @keyframes logo-float { 0%,100%{transform:translateY(0);} 50%{transform:translateY(-8px);} }
    .hero .badge-sec {
        display:inline-flex; align-items:center; gap:8px;
        background:rgba(255,255,255,0.12); backdrop-filter:blur(10px);
        border:1px solid rgba(255,255,255,0.2);
        padding:8px 16px; border-radius:30px; font-size:12px; font-weight:600;
        margin-bottom:26px; width:fit-content; position:relative; z-index:2;
    }
    .hero .badge-sec .dot { width:8px; height:8px; background:#4ade80; border-radius:50%; animation:pulse-dot 2s infinite; }
    @keyframes pulse-dot { 0%,100%{opacity:1;} 50%{opacity:.4;} }
    .hero h2 { font-size:40px; line-height:1.2; font-weight:800; letter-spacing:-.5px; margin-bottom:14px; position:relative; z-index:2; }
    .hero h2 .highlight { background:linear-gradient(90deg,#fbbf24,#f59e0b); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
    .hero .subtitle { font-size:15px; opacity:.9; line-height:1.6; max-width:460px; margin-bottom:30px; position:relative; z-index:2; }
    .sec-features { display:flex; flex-direction:column; gap:12px; position:relative; z-index:2; }
    .sec-feat {
        display:flex; align-items:center; gap:14px;
        background:rgba(255,255,255,0.08); backdrop-filter:blur(10px);
        border:1px solid rgba(255,255,255,0.14);
        padding:14px 18px; border-radius:14px; font-size:14px; font-weight:500;
        transition:all .3s;
    }
    .sec-feat:hover { background:rgba(255,255,255,0.16); transform:translateX(6px); }
    .sec-feat .ico { width:34px; height:34px; border-radius:10px; background:rgba(6,182,212,0.2); display:flex; align-items:center; justify-content:center; font-size:17px; flex-shrink:0; }
    .deco-shield { position:absolute; right:-40px; bottom:-40px; font-size:260px; opacity:.06; pointer-events:none; z-index:1; }

    .right-panel { grid-column:2; display:flex; align-items:center; justify-content:center; padding:40px; }
    .login-card { max-width:460px; }
}

@media (min-width:768px) and (max-width:1023px) {
    .login-card { max-width:460px; padding:44px 40px; }
}
</style>
</head>
<body>

<div class="bg-gradient"></div>
<div class="blob blob-1"></div>
<div class="blob blob-2"></div>
<div class="blob blob-3"></div>
<div id="particles"></div>

<div class="app">

    <div class="hero">
        <div class="deco-shield">🛡️</div>
        <div class="badge-sec"><span class="dot"></span><span>Secure Admin Access</span></div>
        <div class="shield">🛡️</div>
        <h2>Admin<br><span class="highlight">Warung Koperasi</span></h2>
        <p class="subtitle">Area terbatas untuk pengelola Warung Koperasi. Semua aktivitas Anda tercatat dalam log audit untuk keamanan sistem.</p>
        <div class="sec-features">
            <div class="sec-feat"><span class="ico">🔐</span><span>Autentikasi bcrypt terenkripsi</span></div>
            <div class="sec-feat"><span class="ico">📋</span><span>Log aktivitas admin (audit trail)</span></div>
            <div class="sec-feat"><span class="ico">⚙️</span><span>Kelola produk, pesanan & laporan</span></div>
        </div>
    </div>

    <div class="right-panel">
        <div class="login-card" id="loginCard">
            <div class="logo-badge">
                <img src="../assets/img/logo-warung.jpeg" alt="Warung Koperasi">
            </div>
            <h1><span class="lock">🔐</span> Login Admin</h1>
            <p class="tagline">Warung Koperasi · PT. Induro Internasional</p>

            <?php if ($error): ?><div class="alert">⚠️ <?= $error ?></div><?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="fg">
                    <label>Username</label>
                    <div class="input-wrap">
                        <span class="ic">👤</span>
                        <input type="text" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="Masukkan username" required autofocus>
                    </div>
                </div>
                <div class="fg">
                    <label>Password</label>
                    <div class="input-wrap">
                        <span class="ic">🔒</span>
                        <input type="password" name="password" id="pass" placeholder="Masukkan password" required>
                        <span class="eye" onclick="togglePw()">👁️</span>
                    </div>
                </div>
                <button type="submit" class="btn-login">Masuk</button>
            </form>

            <div class="card-footer">
                <div><a href="../index.php">← Kembali ke Beranda</a></div>
            </div>
        </div>
    </div>

</div>

<script>
const pc = document.getElementById('particles');
for (let i = 0; i < 18; i++) {
    const p = document.createElement('div');
    p.className = 'particle';
    p.style.width = p.style.height = (Math.random() * 4 + 2) + 'px';
    p.style.left = Math.random() * 100 + '%';
    p.style.animationDuration = (Math.random() * 10 + 10) + 's';
    p.style.animationDelay = (Math.random() * 5) + 's';
    pc.appendChild(p);
}

function togglePw() {
    const i = document.getElementById('pass');
    const e = document.querySelector('.eye');
    i.type = i.type === 'password' ? 'text' : 'password';
    e.textContent = i.type === 'password' ? '👁️' : '🙈';
}
</script>
</body>
</html>