<?php
require_once '../auth/check-session.php';
check_admin_session();

$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
if ($id > 0) {
    // Auto-detect kolom
    $ada = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'struk_printed'")->num_rows > 0;
    if ($ada) {
        $conn->query("UPDATE transaksi SET struk_printed=1 WHERE id=$id");
    }
    log_admin_activity($conn, $_SESSION['admin_id'], 'Cetak Struk', "Transaksi #$id");
}
echo json_encode(['success' => true]);
exit();