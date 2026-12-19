<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

function check_karyawan_session() {
    if (!isset($_SESSION['karyawan_id'])) {
        header("Location: " . BASE_URL . "/karyawan/login.php");
        exit();
    }
}

function check_admin_session() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: " . BASE_URL . "/admin/login.php");
        exit();
    }
}

function get_karyawan_data($conn) {
    $id = $_SESSION['karyawan_id'];
    return $conn->query("SELECT k.*, d.nama as dept_nama 
        FROM karyawan k JOIN departemen d ON k.departemen_id = d.id 
        WHERE k.id = $id")->fetch_assoc();
}

function get_admin_data($conn) {
    $id = $_SESSION['admin_id'];
    return $conn->query("SELECT * FROM admin WHERE id = $id")->fetch_assoc();
}

function log_admin_activity($conn, $admin_id, $aksi, $keterangan, $ip_address = '') {
    // Pastikan tabel ada (anti-error)
    $cek = $conn->query("SHOW TABLES LIKE 'log_aktivitas'");
    if (!$cek || $cek->num_rows == 0) {
        // Tabel belum ada, skip logging
        return false;
    }

    // Pakai prepared statement — tanda kutip di $keterangan aman otomatis
    $ip = $ip_address ?: ($_SERVER['REMOTE_ADDR'] ?? '');
    $stmt = $conn->prepare("INSERT INTO log_aktivitas (admin_id, aksi, keterangan, ip_address, created_at) VALUES (?, ?, ?, ?, NOW())");
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param("isss", $admin_id, $aksi, $keterangan, $ip);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function log_stok_change($conn, $barang_id, $jenis, $jumlah, $stok_sebelum, $stok_sesudah, $keterangan, $admin_id = null) {
    $admin_val = $admin_id ? (int)$admin_id : 'NULL';
    $keterangan = $conn->real_escape_string($keterangan);
    $conn->query("INSERT INTO log_stok (barang_id, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan, admin_id) 
                  VALUES ($barang_id, '$jenis', $jumlah, $stok_sebelum, $stok_sesudah, '$keterangan', $admin_val)");
}

function generate_no_pesanan($conn) {
    $date = date('Ymd');
    $prefix = "TRX-$date-";
    $result = $conn->query("SELECT no_pesanan FROM transaksi WHERE no_pesanan LIKE '$prefix%' ORDER BY id DESC LIMIT 1");
    if ($result->num_rows > 0) {
        $last = $result->fetch_assoc()['no_pesanan'];
        $last_num = (int)substr($last, -3);
        $new_num = str_pad($last_num + 1, 3, '0', STR_PAD_LEFT);
    } else {
        $new_num = '001';
    }
    return $prefix . $new_num;
}
?>