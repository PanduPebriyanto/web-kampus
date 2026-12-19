<?php
// Set timezone Indonesia (WIB)
date_default_timezone_set('Asia/Jakarta');

// ===== KONFIGURASI IP SERVER =====
$ip_file = __DIR__ . '/ip_config.txt';
$server_ip = file_exists($ip_file) ? trim(file_get_contents($ip_file)) : 'localhost';

// ===== KONFIGURASI DATABASE =====
$host = "localhost";
$user = "root";
$pass = "";
$db   = "warung_koperasi";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("❌ Koneksi database gagal: " . $conn->connect_error);
}
$conn->set_charset("utf8");

// ===== KONSTANTA GLOBAL =====
define('BASE_URL', 'http://' . ($_SERVER['HTTP_HOST'] ?? $server_ip) . '/warung-koperasi');
define('UPLOAD_URL',  BASE_URL . '/uploads');
define('SERVER_IP',   $server_ip);

// ===== WHATSAPP GATEWAY (FONNTE) =====
// Daftar di https://fonnte.com → Device → scan QR → API → copy Token
// Biarkan 'abc123def456' untuk mode demo (OTP tampil di layar)
define('FONNTE_TOKEN', '71a8b9c2d3e4f5a6...');   // ← PASTE DI SINI
define('FONNTE_API',   'https://api.fonnte.com/send');
?>