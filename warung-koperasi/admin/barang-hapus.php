<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: barang.php");
    exit();
}

// Ambil data barang
$barang = $conn->query("SELECT * FROM barang WHERE id=$id")->fetch_assoc();
if (!$barang) {
    echo "Barang tidak ditemukan.";
    exit();
}

// Hapus file foto (kolom 'foto', BUKAN 'foto_produk')
if (!empty($barang['foto'])) {
    $file_path = '../uploads/barang/' . $barang['foto'];
    if (file_exists($file_path)) {
        unlink($file_path);
    }
}

// Hapus dari database
$conn->query("DELETE FROM barang WHERE id=$id");

// Log aktivitas
log_admin_activity($conn, $admin['id'], 'Hapus Barang', "Menghapus barang: {$barang['nama']} (ID: $id)");

// Redirect
header("Location: barang.php?msg=deleted");
exit();
?>