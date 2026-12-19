<?php
session_start();
include '../config/database.php';
include '../auth/check-session.php';
check_admin_session();
$id = (int)$_GET['id'];
$status = $_GET['status'];
$admin_id = $_SESSION['admin_id'];
$admin_nama = $_SESSION['admin_nama'];
if (!in_array($status, ['siap', 'selesai', 'batal'])) { header("Location: pesanan.php"); exit(); }
$sql = "UPDATE transaksi SET status='$status', admin_id=$admin_id";
if ($status == 'siap') $sql .= ", waktu_disiapkan=NOW()";
elseif ($status == 'selesai') $sql .= ", waktu_selesai=NOW()";
$sql .= " WHERE id=$id";
$conn->query($sql);
log_admin_activity($conn, $admin_id, 'UPDATE_STATUS', "Admin $admin_nama mengubah pesanan #$id menjadi $status", $id);
header("Location: pesanan.php");
?>