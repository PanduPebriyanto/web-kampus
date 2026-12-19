<?php
include '../config/database.php';

echo "<div style='font-family:sans-serif;padding:20px;'>";
echo "<h2>🔧 Install Tabel cetak_log</h2>";
echo "<p><b>Folder file ini:</b> " . __DIR__ . "</p>";

$sql = "CREATE TABLE IF NOT EXISTS cetak_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaksi_id INT NOT NULL,
    no_pesanan VARCHAR(50) NOT NULL,
    total DECIMAL(15,2) DEFAULT 0,
    admin_id INT,
    admin_nama VARCHAR(100),
    metode VARCHAR(20) DEFAULT 'browser',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_trx (transaksi_id),
    INDEX idx_waktu (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    echo "<h3 style='color:#16a34a;'>✅ Tabel cetak_log BERHASIL dibuat!</h3>";
    echo "<p>Sekarang buka <b>struk.php?id=2&auto=1</b> lagi → tidak ada fatal error.</p>";
    echo "<p>Setelah itu <b>HAPUS</b> file install-cetak-log.php ini.</p>";
} else {
    echo "<h3 style='color:#ef4444;'>❌ Gagal: " . $conn->error . "</h3>";
}
echo "</div>";
?>