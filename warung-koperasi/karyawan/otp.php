<?php
session_start();
include '../config/database.php';

// Fallback konstanta (biar nggak fatal error kalau belum ada di config)
if (!defined('FONNTE_TOKEN')) define('FONNTE_TOKEN', 'abc123def456');
if (!defined('FONNTE_API'))   define('FONNTE_API', 'https://api.fonnte.com/send');

if (empty($_SESSION['otp_register'])) {
    header("Location: register.php"); exit();
}

$error = '';
$otp = &$_SESSION['otp_register'];
$d = $otp['data'];
$nomor_hp = $d['nomor_hp'] ?? '';
$nama_user = $d['nama'] ?? 'Pengguna';

// Format nomor ke 62xxx
$nomor_fonnte = '';
if ($nomor_hp) {
    $nomor_fonnte = preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $nomor_hp));
}

// ===== FUNGSI KIRIM VIA FONNTE =====
function kirim_otp_fonnte($nomor, $kode, $nama) {
    if (FONNTE_TOKEN === 'abc123def456') {
        return ['status' => false, 'reason' => 'token_belum_diatur'];
    }
    $pesan = "Halo {$nama}! 👋\n\nKode OTP Warung Koperasi PT. Induro Internasional:\n\n🔐 *{$kode}*\n\nBerlaku 2 menit. Jangan bagikan ke siapapun.\n\n— Tim Warung Koperasi";
    $ch = curl_init(FONNTE_API);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Authorization: ' . FONNTE_TOKEN],
        CURLOPT_POSTFIELDS => ['target' => $nomor, 'message' => $pesan, 'country' => 'ID'],
        CURLOPT_TIMEOUT => 15
    ]);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    if ($curl_error) return ['status' => false, 'reason' => 'curl_error'];
    $result = json_decode($response, true);
    if ($http_code == 200 && ($result['status'] ?? false) == true) {
        return ['status' => true];
    }
    return ['status' => false, 'reason' => $result['reason'] ?? 'device_offline'];
}

// ===== KIRIM ULANG =====
if (isset($_POST['kirim_ulang'])) {
    if ($otp['percobaan'] >= 3) {
        $error = 'Batas permintaan tercapai. Silakan daftar ulang.';
    } else {
        $otp['kode'] = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otp['expired'] = time() + 120;
        $otp['percobaan']++;
        if ($nomor_fonnte) {
            $otp['last_send_status'] = kirim_otp_fonnte($nomor_fonnte, $otp['kode'], $nama_user);
        }
    }
}

// ===== KIRIM PERTAMA =====
if (!isset($otp['sudah_dikirim'])) {
    if ($nomor_fonnte) {
        $otp['last_send_status'] = kirim_otp_fonnte($nomor_fonnte, $otp['kode'], $nama_user);
    }
    $otp['sudah_dikirim'] = true;
}

$send_status = $otp['last_send_status'] ?? null;
$otp_terkirim = ($send_status && $send_status['status'] === true);
$token_belum = ($send_status && ($send_status['reason'] ?? '') === 'token_belum_diatur');

// ===== VERIFIKASI =====
if (isset($_POST['verifikasi'])) {
    $input = implode('', array_map(fn($i) => $_POST['d'.$i] ?? '', range(1,6)));
    if ($input !== $otp['kode']) {
        $error = 'Kode OTP salah. Coba lagi.';
    } else {
        $cek_otp = $conn->query("SHOW COLUMNS FROM karyawan LIKE 'otp_verified'");
        $ada_otp = ($cek_otp && $cek_otp->num_rows > 0);
        if ($ada_otp) {
            $stmt = $conn->prepare("INSERT INTO karyawan (nik, username, nama, email, nomor_hp, departemen_id, password, foto_profil, status, otp_verified) VALUES (?,?,?,?,?,?,?,?,'aktif',1)");
            $stmt->bind_param("sssssiss", $d['nik'], $d['username'], $d['nama'], $d['email'], $d['nomor_hp'], $d['dept_id'], $d['hash'], $d['foto']);
        } else {
            $stmt = $conn->prepare("INSERT INTO karyawan (nik, username, nama, email, nomor_hp, departemen_id, password, foto_profil, status) VALUES (?,?,?,?,?,?,?,?,'aktif')");
            $stmt->bind_param("sssssiss", $d['nik'], $d['username'], $d['nama'], $d['email'], $d['nomor_hp'], $d['dept_id'], $d['hash'], $d['foto']);
        }
        if ($stmt->execute()) {
            unset($_SESSION['otp_register']);
            $_SESSION['daftar_berhasil'] = $d['nama'];
            header("Location: sukses.php"); exit();
        } else {
            $error = 'Gagal menyimpan data: ' . $stmt->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kode OTP</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#f5f7fa; }
.app { max-width:520px; margin:0 auto; min-height:100vh; background:#fff; }

.topbar { display:flex; align-items:center; gap:12px; padding:16px; border-bottom:1px solid #f0f0f0; }
.topbar a { font-size:22px; color:#333; text-decoration:none; }
.topbar h1 { font-size:17px; font-weight:600; }
.body { padding:28px 24px; }
.body h2 { font-size:24px; margin-bottom:8px; }
.body .sub { font-size:13px; color:#666; margin-bottom:26px; line-height:1.5; }
.alert { background:#fdecea; color:#b71c1c; padding:12px; border-radius:10px; font-size:13px; margin-bottom:16px; }

/* Info box */
.info { padding:14px; border-radius:12px; font-size:13px; margin-bottom:22px; line-height:1.6; }
.info.success { background:#e8f5e9; border:1px solid #a5d6a7; color:#1b5e20; }
.info.demo { background:#fff8e1; border:1px solid #ffe082; color:#8d6e00; }
.info b { font-size:15px; letter-spacing:2px; color:#111; }
.info .wa-icon { font-size:18px; vertical-align:middle; margin-right:4px; }

.boxes { display:flex; gap:10px; justify-content:center; margin-bottom:28px; }
.boxes input { width:48px; height:56px; text-align:center; font-size:22px; font-weight:700; border:1.5px solid #e5e7eb; border-radius:10px; outline:none; color:#111; }
.boxes input:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,.12); }
.btn { width:100%; padding:15px; border:none; border-radius:12px; font-size:15px; font-weight:700; cursor:pointer; }
.btn-primary { background:#1a73e8; color:#fff; }
.btn-primary:disabled { background:#d7dde4; color:#9aa5b1; cursor:not-allowed; }
.resend { text-align:center; margin-top:18px; font-size:13px; color:#666; }
.resend button { background:none; border:none; color:#1a73e8; font-weight:700; cursor:pointer; font-size:13px; }
.limit { text-align:center; font-size:12px; color:#999; margin-top:10px; }

/* HERO mobile hidden */
.hero { display:none; }

/* ===== DESKTOP: FULL LAYAR + SPLIT ===== */
@media (min-width:1024px) {
    .app {
        max-width:100% !important;
        display:grid;
        grid-template-columns:1.1fr 1fr;
        min-height:100vh;
    }
    .hero {
        display:flex; flex-direction:column; justify-content:center;
        padding:60px 70px; position:relative; overflow:hidden; color:#fff;
        background:
            radial-gradient(circle at 20% 30%, rgba(255,255,255,0.15) 0%, transparent 50%),
            radial-gradient(circle at 80% 70%, rgba(255,255,255,0.1) 0%, transparent 40%),
            linear-gradient(135deg,#1e3a8a 0%,#1a73e8 40%,#0ea5e9 100%);
    }
    .hero::before {
        content:''; position:absolute; inset:0;
        background-image:radial-gradient(circle, rgba(255,255,255,0.08) 1px, transparent 1px);
        background-size:24px 24px; pointer-events:none;
    }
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
    .feature { display:flex; align-items:center; gap:14px; background:rgba(255,255,255,0.1); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.15); padding:14px 18px; border-radius:14px; font-size:14px; font-weight:500; }
    .feature .check { width:28px; height:28px; background:linear-gradient(135deg,#4ade80,#22c55e); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:14px; flex-shrink:0; }
    .deco { position:absolute; right:-30px; bottom:-30px; font-size:220px; opacity:.08; pointer-events:none; z-index:1; }

    .right-panel { grid-column:2; overflow-y:auto; background:#fff; }
    .topbar { padding:20px 50px; }
    .body { padding:40px 50px; max-width:560px; margin:0 auto; }
    .body h2 { font-size:30px; }
    .boxes input { width:60px; height:68px; font-size:26px; }
    .btn { max-width:360px; margin:0 auto; display:block; }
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
        <div class="badge-trust"><span class="dot"></span><span>Verifikasi Keamanan</span></div>
        <div class="logo-wrap"><img src="../assets/img/logo-warung.jpeg" alt="Warung Koperasi" class="logo-icon"></div>
        <h2>Verifikasi<br><span class="highlight">Akun Kamu</span></h2>
        <p class="subtitle">Masukkan kode OTP 6 digit untuk menyelesaikan pendaftaran. Kode ini adalah bukti bahwa nomor HP benar milikmu.</p>
        <div class="features">
            <div class="feature"><span class="check">✓</span><span>Kode berlaku 2 menit</span></div>
            <div class="feature"><span class="check">✓</span><span>Bisa kirim ulang maks 3x</span></div>
            <div class="feature"><span class="check">✓</span><span>Jangan bagikan ke siapapun</span></div>
        </div>
    </div>

    <!-- KANAN: FORM -->
    <div class="right-panel">
        <div class="topbar">
            <a href="register.php">←</a>
            <h1>Verifikasi Akun</h1>
        </div>
        <div class="body">
            <h2>Kode OTP</h2>
            <p class="sub">Silakan masukkan kode yang telah dikirim untuk menyelesaikan pendaftaran akun kamu.</p>

            <?php if ($error): ?><div class="alert">⚠️ <?= $error ?></div><?php endif; ?>

            <?php if ($otp_terkirim): ?>
                <div class="info success">
                    <span class="wa-icon">✅</span>
                    Kode OTP telah dikirim ke WhatsApp <b><?= htmlspecialchars($nomor_hp) ?></b>.
                    <br><small>Cek inbox WhatsApp kamu ya!</small>
                </div>
            <?php elseif (!$nomor_hp): ?>
                <div class="info demo">
                    📱 <b>Nomor HP belum diisi</b><br>
                    Kode OTP kamu: <b><?= $otp['kode'] ?></b><br>
                    <small>Di produksi, kode dikirim via WhatsApp. Untuk demo, gunakan kode di atas.</small>
                </div>
            <?php elseif ($token_belum): ?>
                <div class="info demo">
                    🧪 <b>Mode Demo Aktif</b><br>
                    WhatsApp gateway belum dikonfigurasi, jadi kode ditampilkan di sini.<br>
                    Kode OTP kamu: <b><?= $otp['kode'] ?></b><br>
                    <small>Untuk kirim ke WA asli: isi token Fonnte di <code>config/database.php</code>.</small>
                </div>
            <?php else: ?>
                <div class="info demo">
                    📶 <b>Belum terkirim via WhatsApp</b><br>
                    Kemungkinan device WA offline. Kode OTP kamu: <b><?= $otp['kode'] ?></b><br>
                    <small>Pastikan device Fonnte online di dashboard.fonnte.com.</small>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="boxes">
                    <?php for($i=1; $i<=6; $i++): ?>
                    <input type="text" inputmode="numeric" maxlength="1" name="d<?= $i ?>" id="d<?= $i ?>" <?= $i==1?'autofocus':'' ?>>
                    <?php endfor; ?>
                </div>
                <button type="submit" name="verifikasi" class="btn btn-primary" id="btnVerif" disabled>Verifikasi</button>
            </form>

            <div class="resend">
                <?php $sisa = max(0, $otp['expired'] - time()); ?>
                Kirim ulang kode OTP <span id="timer" style="color:#1a73e8;font-weight:700;"><?= $sisa ?></span>
                <?php if ($otp['percobaan'] < 3): ?>
                <button type="submit" name="kirim_ulang" id="btnUlang" form="formUlang" style="display:none;">Kirim Ulang</button>
                <?php endif; ?>
            </div>
            <div class="limit">Batas permintaan: <?= $otp['percobaan'] ?>/3</div>
        </div>
    </div>

</div>
<form method="POST" id="formUlang"></form>
<script>
const inputs = [...document.querySelectorAll('.boxes input')];
const btn = document.getElementById('btnVerif');
inputs.forEach((inp, idx) => {
    inp.addEventListener('input', () => {
        inp.value = inp.value.replace(/\D/g,'');
        if (inp.value && idx < 5) inputs[idx+1].focus();
        btn.disabled = !inputs.every(i => i.value.length === 1);
    });
    inp.addEventListener('keydown', e => {
        if (e.key === 'Backspace' && !inp.value && idx > 0) inputs[idx-1].focus();
    });
});
let sisa = <?= $sisa ?>;
const timer = document.getElementById('timer');
const iv = setInterval(() => {
    sisa--;
    timer.textContent = sisa > 0 ? String(sisa).padStart(2,'0') : '00';
    if (sisa <= 0) {
        clearInterval(iv);
        timer.parentElement.innerHTML = 'Kode kedaluwarsa. ';
        <?php if ($otp['percobaan'] < 3): ?>
        document.getElementById('btnUlang').style.display = 'inline';
        <?php else: ?>
        timer.parentElement.innerHTML += 'Batas tercapai. <a href="register.php" style="color:#1a73e8;">Daftar ulang</a>';
        <?php endif; ?>
    }
}, 1000);
</script>
</body>
</html>