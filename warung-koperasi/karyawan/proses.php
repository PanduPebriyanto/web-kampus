<?php
require_once '../auth/check-session.php';
check_karyawan_session();

if (empty($_SESSION['cart'])) {
    header("Location: katalog.php");
    exit();
}

$karyawan_id = $_SESSION['karyawan_id'];
$cart = $_SESSION['cart'];

// Mulai Transaksi Database (Untuk mencegah race condition)
$conn->begin_transaction();

try {
    $total = 0;
    $no_pesanan = generate_no_pesanan($conn);
    
    // 1. Validasi Stok & Hitung Total (LOCKING ROWS)
    $ids = implode(',', array_keys($cart));
    $result = $conn->query("SELECT * FROM barang WHERE id IN ($ids) FOR UPDATE");
    
    $items_valid = [];
    while($b = $result->fetch_assoc()) {
        $qty_requested = $cart[$b['id']];
        if ($b['stok'] < $qty_requested) {
            throw new Exception("Stok {$b['nama']} tidak mencukupi! Tersedia: {$b['stok']}, Diminta: $qty_requested");
        }
        $subtotal = $b['harga_jual'] * $qty_requested;
        $total += $subtotal;
        $items_valid[] = ['id' => $b['id'], 'qty' => $qty_requested, 'harga' => $b['harga_jual'], 'nama' => $b['nama'], 'stok_sebelum' => $b['stok']];
    }
    
    // 2. Insert Transaksi
    $stmt = $conn->prepare("INSERT INTO transaksi (no_pesanan, karyawan_id, total, status, metode_pembayaran) VALUES (?, ?, ?, 'baru', 'potong_gaji')");
    $stmt->bind_param("sid", $no_pesanan, $karyawan_id, $total);
    $stmt->execute();
    $transaksi_id = $conn->insert_id;
    
    // 3. Insert Detail & Update Stok
    foreach($items_valid as $item) {
        $subtotal = $item['harga'] * $item['qty'];
        $stmt = $conn->prepare("INSERT INTO detail_transaksi (transaksi_id, barang_id, jumlah, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiidd", $transaksi_id, $item['id'], $item['qty'], $item['harga'], $subtotal);
        $stmt->execute();
        
        $stok_baru = $item['stok_sebelum'] - $item['qty'];
        $conn->query("UPDATE barang SET stok = $stok_baru WHERE id = {$item['id']}");
        
        // Log Stok
        log_stok_change($conn, $item['id'], 'pesanan', $item['qty'], $item['stok_sebelum'], $stok_baru, "Pesanan $no_pesanan", null);
    }
    
    $conn->commit();
    $_SESSION['last_transaksi_id'] = $transaksi_id;
    $_SESSION['cart'] = [];
    header("Location: sukses.php");
    exit();
    
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['error'] = $e->getMessage();
    header("Location: keranjang.php");
    exit();
}
?>