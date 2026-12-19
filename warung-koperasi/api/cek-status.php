<?php
header('Content-Type: application/json');
include '../config/database.php';

$transaksi_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($transaksi_id == 0) {
    echo json_encode(['error' => 'ID tidak valid']);
    exit;
}

$transaksi = $conn->query("SELECT status FROM transaksi WHERE id = $transaksi_id")->fetch_assoc();

if (!$transaksi) {
    echo json_encode(['error' => 'Pesanan tidak ditemukan']);
    exit;
}

echo json_encode(['status' => $transaksi['status']]);
?>