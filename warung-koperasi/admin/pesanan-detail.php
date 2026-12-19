<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

$id = (int)($_GET['id'] ?? 0);
$transaksi = $conn->query("SELECT t.*, k.nama as karyawan_nama, k.nik, k.foto_profil, d.nama as dept_nama 
    FROM transaksi t 
    JOIN karyawan k ON t.karyawan_id=k.id 
    JOIN departemen d ON k.departemen_id=d.id 
    WHERE t.id=$id")->fetch_assoc();

if (!$transaksi) {
    echo '<script>alert("Pesanan tidak ditemukan"); location.href="pesanan.php";</script>';
    exit();
}

// Kolom harga barang (anti-error)
$kol_harga = $conn->query("SHOW COLUMNS FROM barang LIKE 'harga_jual'")->num_rows > 0 ? 'b.harga_jual' : 'b.harga';

// ===== LABEL STATUS SERAGAM =====
$label_status = [
    'baru'      => '⚪ Belum',
    'diproses'  => '🔵 Diproses',
    'siap'      => '🟣 Siap',
    'selesai'   => '🟢 Selesai',
    'batal'     => '🔴 Dibatalkan',
    'dibatalkan'=> '🔴 Dibatalkan'
];

// ===== HANDLER AJAX: UPDATE STATUS PER ITEM =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax_update_item'])) {
    header('Content-Type: application/json; charset=utf-8');
    $item_id = (int)($_POST['item_id'] ?? 0);
    $status_baru = $_POST['status_item'] ?? '';
    $valid_status = ['belum','diproses','siap','selesai','batal'];

    if (!in_array($status_baru, $valid_status)) {
        echo json_encode(['success'=>false,'message'=>'Status tidak valid']);
        exit();
    }

    $st = $conn->prepare("SELECT dt.*, t.karyawan_id FROM detail_transaksi dt JOIN transaksi t ON dt.transaksi_id=t.id WHERE dt.id=?");
    $st->bind_param("i", $item_id);
    $st->execute();
    $item = $st->get_result()->fetch_assoc();

    if (!$item) {
        echo json_encode(['success'=>false,'message'=>'Item tidak ditemukan']);
        exit();
    }

    $status_lama = $item['status_item'] ?? 'belum';
    $trx_id = $item['transaksi_id'];
    $qty = (int)$item['jumlah'];
    $barang_id = (int)$item['barang_id'];

    // ===== LOGIKA STOK =====
    if ($status_lama !== 'batal' && $status_baru === 'batal') {
        $conn->query("UPDATE barang SET stok = stok + $qty WHERE id = $barang_id");
    } elseif ($status_lama === 'batal' && $status_baru !== 'batal') {
        $cek = $conn->query("SELECT stok FROM barang WHERE id=$barang_id")->fetch_assoc();
        if (!$cek || (int)$cek['stok'] < $qty) {
            echo json_encode(['success'=>false,'message'=>'Stok tidak cukup untuk mengaktifkan item']);
            exit();
        }
        $conn->query("UPDATE barang SET stok = stok - $qty WHERE id = $barang_id");
    }

    $up = $conn->prepare("UPDATE detail_transaksi SET status_item=? WHERE id=?");
    $up->bind_param("si", $status_baru, $item_id);
    $up->execute();

    // ===== AUTO-RECALCULATE STATUS PESANAN UTAMA =====
    $all = $conn->query("SELECT status_item FROM detail_transaksi WHERE transaksi_id=$trx_id")->fetch_all(MYSQLI_ASSOC);
    $statuses = array_column($all, 'status_item');
    $total_item = count($statuses);
    $jml_batal   = count(array_filter($statuses, fn($s) => $s === 'batal'));
    $jml_selesai = count(array_filter($statuses, fn($s) => $s === 'selesai'));
    $jml_siap    = count(array_filter($statuses, fn($s) => $s === 'siap'));
    $jml_belum   = count(array_filter($statuses, fn($s) => $s === 'belum'));

    if ($jml_batal == $total_item) {
        $status_utama = 'batal';
    } elseif ($jml_selesai + $jml_batal == $total_item) {
        $status_utama = 'selesai';
    } elseif ($jml_belum == $total_item - $jml_batal) {
        $status_utama = 'baru';
    } else {
        $status_utama = 'diproses';
    }

    $new_total = $conn->query("SELECT COALESCE(SUM(subtotal),0) t FROM detail_transaksi WHERE transaksi_id=$trx_id AND status_item != 'batal'")->fetch_assoc()['t'];
    $conn->query("UPDATE transaksi SET status='$status_utama', total=$new_total WHERE id=$trx_id");

    log_admin_activity($conn, $_SESSION['admin_id'], 'Update Status Item',
        "Item #$item_id → $status_baru (Pesanan {$transaksi['no_pesanan']})");

    // ===== PROGRESS = (SIAP + SELESAI) / TOTAL =====
    $progress_val = $total_item > 0 ? round((($jml_siap + $jml_selesai) / $total_item) * 100) : 0;

    echo json_encode([
        'success' => true,
        'status_pesanan' => $status_utama,
        'status_label' => $label_status[$status_utama] ?? $status_utama,
        'total_baru' => (float)$new_total,
        'progress' => $progress_val,
        'message' => 'Status item diperbarui'
    ]);
    exit();
}

// ===== HANDLER: UPDATE STATUS PESANAN MANUAL (SESSION FLASH) =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $status_baru = $_POST['status_baru'] ?? '';
    if (in_array($status_baru, ['baru','diproses','siap','selesai','batal'])) {
        $conn->query("UPDATE transaksi SET status='$status_baru' WHERE id=$id");
        log_admin_activity($conn, $_SESSION['admin_id'], 'Update Status Pesanan', "Pesanan {$transaksi['no_pesanan']} → $status_baru");
        $_SESSION['flash_msg'] = '✅ Status pesanan berhasil diperbarui';
        header("Location: pesanan-detail.php?id=$id");
        exit();
    }
}

// ===== HANDLER: HAPUS ITEM (SESSION FLASH) =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['hapus_item'])) {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $st = $conn->prepare("SELECT dt.*, t.status as trx_status FROM detail_transaksi dt JOIN transaksi t ON dt.transaksi_id=t.id WHERE dt.id=?");
    $st->bind_param("i", $item_id);
    $st->execute();
    $item = $st->get_result()->fetch_assoc();
    
    if ($item && $item['trx_status'] !== 'selesai') {
        if (($item['status_item'] ?? 'belum') !== 'batal') {
            $conn->query("UPDATE barang SET stok = stok + {$item['jumlah']} WHERE id = {$item['barang_id']}");
        }
        $conn->query("DELETE FROM detail_transaksi WHERE id=$item_id");
        $new_total = $conn->query("SELECT COALESCE(SUM(subtotal),0) t FROM detail_transaksi WHERE transaksi_id=$id AND status_item != 'batal'")->fetch_assoc()['t'];
        $conn->query("UPDATE transaksi SET total=$new_total WHERE id=$id");
        log_admin_activity($conn, $_SESSION['admin_id'], 'Hapus Item Pesanan', "Item #$item_id dari {$transaksi['no_pesanan']}");
        $_SESSION['flash_msg'] = '🗑️ Item berhasil dihapus';
    } else {
        $_SESSION['flash_msg'] = '⚠️ Item tidak bisa dihapus (pesanan sudah selesai)';
    }
    header("Location: pesanan-detail.php?id=$id");
    exit();
}

// ===== AMBIL DATA ITEM =====
$items = $conn->query("SELECT dt.*, b.nama as barang_nama, b.kode_barang, $kol_harga as harga_satuan 
    FROM detail_transaksi dt 
    JOIN barang b ON dt.barang_id=b.id 
    WHERE dt.transaksi_id=$id");

// ===== HITUNG PROGRESS (SIAP + SELESAI = DONE) =====
$all_items = $conn->query("SELECT status_item FROM detail_transaksi WHERE transaksi_id=$id")->fetch_all(MYSQLI_ASSOC);
$total_items = count($all_items);
$done_items = count(array_filter($all_items, fn($i) => in_array($i['status_item'], ['siap','selesai'])));
$progress = $total_items > 0 ? round(($done_items / $total_items) * 100) : 0;

$server_ip = SERVER_IP ?? $_SERVER['SERVER_ADDR'] ?? 'localhost';

// ===== BACA FLASH MESSAGE =====
$flash_msg = $_SESSION['flash_msg'] ?? '';
unset($_SESSION['flash_msg']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Detail Pesanan</title>
<link rel="stylesheet" href="../assets/css/micro-animations.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#eef2f7; color:#0f172a; }
.sidebar { width:260px; background:linear-gradient(180deg,#0a1628 0%,#1e3a8a 100%); color:#fff; position:fixed; height:100vh; padding:20px 16px; overflow-y:auto; z-index:200; transition:transform .3s ease; }
.sidebar::-webkit-scrollbar { width:5px; } .sidebar::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.2); border-radius:3px; }
.sidebar .brand { display:flex; align-items:center; gap:12px; margin-bottom:22px; padding:0 6px; }
.sidebar .brand .b-logo { width:44px; height:44px; border-radius:12px; object-fit:contain; background:rgba(255,255,255,0.1); border:1.5px solid rgba(255,255,255,0.2); padding:6px; }
.sidebar .brand h2 { font-size:17px; line-height:1.2; margin:0; color:#fff; } .sidebar .brand h2 span { color:#22d3ee; }
.sidebar .admin-card { background:rgba(255,255,255,0.07); border:1px solid rgba(255,255,255,0.1); border-radius:14px; padding:14px; text-align:center; margin-bottom:18px; }
.sidebar .admin-card .av { width:56px; height:56px; border-radius:50%; margin:0 auto 8px; border:2.5px solid #22d3ee; background:rgba(255,255,255,0.1); display:flex; align-items:center; justify-content:center; font-size:24px; object-fit:cover; }
.sidebar .admin-card .nm { font-weight:700; font-size:14px; color:#fff; } .sidebar .admin-card .ip { font-size:10.5px; color:rgba(255,255,255,0.55); margin-top:2px; font-family:Consolas,monospace; }
.sidebar .section-title { font-size:10px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1.5px; margin:16px 8px 6px; }
.sidebar a { display:flex; align-items:center; gap:11px; color:rgba(255,255,255,0.7); text-decoration:none; padding:11px 14px; margin-bottom:3px; border-radius:10px; font-size:13.5px; position:relative; transition:all .25s; }
.sidebar a .mi { width:20px; text-align:center; font-size:15px; transition:transform .3s; }
.sidebar a:hover { background:rgba(255,255,255,0.08); color:#fff; transform:translateX(4px); }
.sidebar a:hover .mi { transform:rotate(360deg); }
.sidebar a.active { background:linear-gradient(90deg,rgba(34,211,238,0.2),rgba(6,182,212,0.08)); color:#22d3ee; font-weight:700; }
.sidebar a.active::before { content:''; position:absolute; left:0; top:20%; height:60%; width:3px; background:#22d3ee; border-radius:0 3px 3px 0; box-shadow:0 0 8px #22d3ee; }
.sidebar .logout-btn { display:flex; align-items:center; justify-content:center; gap:8px; margin-top:18px; padding:12px; border-radius:10px; background:linear-gradient(135deg,#ef4444,#dc2626); color:#fff; text-decoration:none; font-weight:700; font-size:13px; }
.hamburger { display:none; position:fixed; top:14px; left:14px; z-index:300; width:44px; height:44px; border:none; border-radius:12px; background:linear-gradient(135deg,#1e3a8a,#0ea5e9); color:#fff; font-size:20px; cursor:pointer; }
.overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:150; } .overlay.show { display:block; }
.content { margin-left:260px; padding:24px; }

.hero { position:relative; overflow:hidden; color:#fff; border-radius:20px; padding:28px 30px; background:radial-gradient(circle at 15% 30%, rgba(255,255,255,0.14) 0%, transparent 45%), linear-gradient(135deg,#1e3a8a 0%,#1a73e8 55%,#0ea5e9 100%); margin-bottom:24px; }
.hero::before { content:''; position:absolute; inset:0; background-image:radial-gradient(circle, rgba(255,255,255,0.07) 1px, transparent 1px); background-size:22px 22px; pointer-events:none; }
.hblob { position:absolute; border-radius:50%; filter:blur(50px); opacity:.45; pointer-events:none; animation:hfloat 9s ease-in-out infinite; }
.hblob-1 { width:220px; height:220px; background:#22d3ee; top:-70px; right:5%; }
.hblob-2 { width:180px; height:180px; background:#3b82f6; bottom:-60px; left:30%; animation-delay:3s; }
@keyframes hfloat { 0%,100%{transform:translate(0,0) scale(1);} 50%{transform:translate(25px,-20px) scale(1.12);} }
.hero-inner { position:relative; z-index:2; display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; }
.hero-greet { display:flex; align-items:center; gap:16px; }
.hero-greet .av { width:64px; height:64px; border-radius:50%; border:3px solid rgba(255,255,255,0.6); background:rgba(255,255,255,0.15); display:flex; align-items:center; justify-content:center; font-size:28px; box-shadow:0 0 24px rgba(34,211,238,0.5); animation:apulse 3s ease-in-out infinite; }
@keyframes apulse { 0%,100%{transform:scale(1);} 50%{transform:scale(1.06);} }
.hero-greet h1 { font-size:24px; font-weight:800; }
.hero-greet p { font-size:13px; opacity:.85; margin-top:3px; }
.btn-back-hero { background:rgba(255,255,255,0.18); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.3); color:#fff; padding:10px 18px; border-radius:10px; text-decoration:none; font-size:13px; font-weight:700; transition:all .25s; display:inline-flex; align-items:center; gap:7px; }
.btn-back-hero:hover { background:rgba(255,255,255,0.3); transform:translateX(-3px); }

.panel { background:#fff; border-radius:16px; padding:22px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:22px; }
.panel h3 { color:#0f172a; font-size:16px; font-weight:700; margin-bottom:16px; display:flex; align-items:center; gap:8px; }

.info-card { display:flex; align-items:center; gap:16px; padding:16px; background:linear-gradient(135deg,#f0f9ff,#e0f2fe); border-radius:14px; margin-bottom:20px; border:1px solid #bae6fd; }
.info-card img { width:64px; height:64px; border-radius:50%; object-fit:cover; border:3px solid #1a73e8; box-shadow:0 0 20px rgba(26,115,232,0.2); }
.info-card .ph { width:64px; height:64px; border-radius:50%; background:#e3f2fd; display:flex; align-items:center; justify-content:center; font-size:28px; border:3px solid #1a73e8; }
.info-card .nm { font-size:18px; font-weight:800; color:#0f172a; }
.info-card .meta { font-size:12px; color:#475569; margin-top:4px; }
.info-card .meta span { margin-right:12px; }

.progress-wrap { margin-bottom:20px; }
.progress-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; font-size:13px; font-weight:600; color:#475569; }
.progress-head .pct { font-size:20px; font-weight:800; color:#1a73e8; }
.progress-bar { height:12px; background:#e5e7eb; border-radius:10px; overflow:hidden; position:relative; }
.progress-fill { height:100%; background:linear-gradient(90deg,#1a73e8,#0ea5e9,#22d3ee); border-radius:10px; transition:width 1s cubic-bezier(.4,0,.2,1); position:relative; overflow:hidden; }
.progress-fill::after { content:''; position:absolute; inset:0; background:linear-gradient(90deg,transparent,rgba(255,255,255,0.4),transparent); animation:shimmer 2s infinite; }
@keyframes shimmer { 0%{transform:translateX(-100%);} 100%{transform:translateX(100%);} }
.progress-stats { display:flex; gap:16px; margin-top:10px; flex-wrap:wrap; }
.pstat { display:flex; align-items:center; gap:6px; font-size:11px; color:#64748b; font-weight:600; }
.pstat .dot { width:10px; height:10px; border-radius:50%; }
.dot.belum { background:#cbd5e1; } .dot.diproses { background:#3b82f6; } .dot.siap { background:#8b5cf6; } .dot.selesai { background:#16a34a; } .dot.batal { background:#ef4444; }

.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th, td { padding:12px 10px; text-align:left; border-bottom:1px solid #eef2f7; font-size:13px; vertical-align:middle; }
th { background:#f8fafc; color:#475569; font-weight:700; font-size:11.5px; text-transform:uppercase; letter-spacing:.5px; }
tbody tr { transition:all .2s; }
tbody tr:hover { background:#f0f7ff; }
tbody tr.row-batal { opacity:0.55; background:#fef2f2; }
tbody tr.row-batal td .nama-barang { text-decoration:line-through; }
tbody tr.row-selesai { background:#f0fdf4; }
tbody tr.row-siap { background:#faf5ff; }
.item-img { width:44px; height:44px; border-radius:8px; object-fit:cover; background:#f1f5f9; display:flex; align-items:center; justify-content:center; font-size:20px; }
.kode-barang { font-family:Consolas,monospace; font-size:11px; color:#94a3b8; }
.nama-barang { font-weight:700; color:#0f172a; }
.qty-pill { display:inline-block; padding:3px 10px; background:#e3f2fd; color:#1a73e8; border-radius:10px; font-weight:700; font-size:12px; }
.subtotal { font-weight:800; color:#f57c00; }

.status-select { padding:7px 10px; border:1.5px solid #e5e7eb; border-radius:8px; font-size:12px; font-weight:600; outline:none; cursor:pointer; background:#fff; transition:all .2s; min-width:120px; }
.status-select:focus { border-color:#1a73e8; box-shadow:0 0 0 3px rgba(26,115,232,0.1); }
.status-select.s-belum { background:#f1f5f9; color:#475569; border-color:#cbd5e1; }
.status-select.s-diproses { background:#dbeafe; color:#1e40af; border-color:#93c5fd; }
.status-select.s-siap { background:#ede9fe; color:#5b21b6; border-color:#c4b5fd; }
.status-select.s-selesai { background:#dcfce7; color:#15803d; border-color:#86efac; }
.status-select.s-batal { background:#fee2e2; color:#b91c1c; border-color:#fca5a5; }

.btn-update { padding:7px 12px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; border:none; border-radius:8px; font-size:11px; font-weight:700; cursor:pointer; transition:all .25s; box-shadow:0 3px 10px rgba(26,115,232,0.3); }
.btn-update:hover { transform:translateY(-2px); box-shadow:0 6px 14px rgba(26,115,232,0.45); }
.btn-update:active { transform:scale(0.95); }
.btn-update:disabled { background:#94a3b8; cursor:wait; transform:none; box-shadow:none; }

.btn-hapus { padding:7px 10px; background:linear-gradient(135deg,#ef4444,#dc2626); color:#fff; border:none; border-radius:8px; cursor:pointer; transition:all .25s; font-size:13px; }
.btn-hapus:hover { transform:translateY(-2px) scale(1.05); box-shadow:0 6px 14px rgba(239,68,68,0.4); }
.btn-hapus:active { transform:scale(0.9); }

.total-box { background:linear-gradient(135deg,#16a34a,#15803d); color:#fff; border-radius:14px; padding:20px; display:flex; justify-content:space-between; align-items:center; margin-top:16px; box-shadow:0 8px 24px rgba(22,163,74,0.3); }
.total-box .lbl { font-size:12px; opacity:0.9; text-transform:uppercase; letter-spacing:1px; }
.total-box .val { font-size:28px; font-weight:800; }

.badge { padding:4px 11px; border-radius:20px; font-size:11px; font-weight:700; display:inline-block; transition:transform .3s; }
.badge:hover { transform:scale(1.1); }
.badge.baru { background:#fff3cd; color:#856404; }
.badge.diproses { background:#cce5ff; color:#004085; }
.badge.siap { background:#e2e3f5; color:#383d85; }
.badge.selesai { background:#d4edda; color:#155724; }
.badge.batal, .badge.dibatalkan { background:#f8d7da; color:#721c24; }

.btn { padding:10px 18px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; text-decoration:none; border-radius:10px; font-size:13px; font-weight:700; border:none; cursor:pointer; display:inline-flex; align-items:center; gap:7px; box-shadow:0 3px 10px rgba(26,115,232,0.3); transition:all .25s; }
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(26,115,232,0.45); }
.btn-success { background:linear-gradient(135deg,#16a34a,#15803d); }
.btn-back { background:#95a5a6; box-shadow:none; }
.btn-purple { background:linear-gradient(135deg,#8b5cf6,#7c3aed); }

.alert { padding:14px 16px; border-radius:12px; font-size:13px; margin-bottom:18px; display:flex; align-items:center; gap:10px; animation:slideDown .4s ease; transition:opacity .4s, transform .4s; }
.alert-ok { background:#d4edda; color:#155724; border:1px solid #a5d6a7; }
.alert-fade-out { opacity:0; transform:translateY(-10px); }
@keyframes slideDown { from{opacity:0;transform:translateY(-10px);} to{opacity:1;transform:translateY(0);} }

.toast-wrap { position:fixed; top:20px; right:20px; z-index:9999; display:flex; flex-direction:column; gap:10px; max-width:360px; }
.toast { background:#fff; color:#0f172a; padding:14px 18px; border-radius:12px; box-shadow:0 10px 40px rgba(0,0,0,0.2); display:flex; align-items:center; gap:10px; animation:toastIn .4s ease; border-left:4px solid var(--tc); font-size:13px; font-weight:600; }
.toast.ok { --tc:#16a34a; } .toast.err { --tc:#ef4444; } .toast.info { --tc:#06b6d4; }
@keyframes toastIn { from{opacity:0;transform:translateX(100%);} to{opacity:1;transform:translateX(0);} }
.toast.hide { animation:toastOut .3s ease forwards; }
@keyframes toastOut { to{opacity:0;transform:translateX(100%);} }

.animate-on-scroll { opacity:0; transform:translateY(20px); transition:all .6s cubic-bezier(.4,0,.2,1); }
.animate-on-scroll.visible { opacity:1; transform:translateY(0); }

@media (min-width:768px) and (max-width:1023px) {
    .sidebar { width:210px; padding:16px 12px; } .content { margin-left:210px; padding:18px; }
}
@media (max-width:767px) {
    .hamburger { display:flex; align-items:center; justify-content:center; } .sidebar { transform:translateX(-100%); width:250px; } .sidebar.open { transform:translateX(0); }
    .content { margin-left:0; padding:70px 14px 24px; }
    .hero { padding:22px 18px; } .hero-greet h1 { font-size:19px; } .hero-greet .av { width:52px; height:52px; font-size:24px; }
    .info-card { flex-direction:column; text-align:center; }
    th, td { padding:10px 6px; font-size:11px; }
    .status-select { min-width:90px; font-size:11px; padding:6px 8px; }
    .total-box { flex-direction:column; gap:8px; text-align:center; }
}
</style>
</head>
<body>

<button class="hamburger" onclick="toggleSidebar()">☰</button>
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<div class="sidebar" id="sidebar">
    <div class="brand">
        <img src="../assets/img/logo-warung.jpeg" class="b-logo" alt="logo">
        <h2>Admin<br><span>Koperasi</span></h2>
    </div>
    <div class="admin-card">
        <?php if (!empty($admin['foto_profil'])): ?>
            <img src="../uploads/profil/<?= $admin['foto_profil'] ?>" class="av" alt="foto">
        <?php else: ?>
            <div class="av">👤</div>
        <?php endif; ?>
        <div class="nm"><?= htmlspecialchars($admin['nama']) ?></div>
        <div class="ip">🖥️ <?= htmlspecialchars($server_ip) ?></div>
    </div>
    <div class="section-title">📊 Utama</div>
    <a href="dashboard.php"><span class="mi">📊</span>Dashboard</a>
    <a href="pesanan.php" class="active"><span class="mi">🛒</span>Kelola Pesanan</a>
    <a href="permintaan-reset.php"><span class="mi">🔑</span>Permintaan Reset</a>
    <div class="section-title">📦 Master</div>
    <a href="barang.php"><span class="mi">📦</span>Data Barang</a>
    <a href="karyawan.php"><span class="mi">👥</span>Data Karyawan</a>
    <a href="departemen.php"><span class="mi">🏢</span>Departemen</a>
    <div class="section-title">💰 Keuangan</div>
    <a href="laba-rugi.php"><span class="mi">💰</span>Laba Rugi</a>
    <a href="biaya-pendapatan.php"><span class="mi">💸</span>Biaya Operasional</a>
    <a href="kerugian.php"><span class="mi">⚠️</span>Kerugian Barang</a>
    <a href="laporan.php"><span class="mi">📈</span>Laporan Penjualan</a>
    <a href="pengaturan-limit.php"><span class="mi">💳</span>Limit Belanja</a>
    <div class="section-title">⚙️ Sistem</div>
    <a href="log-aktivitas.php"><span class="mi">📋</span>Log Aktivitas</a>
    <a href="log-stok.php"><span class="mi">📦</span>Log Stok</a>
    <a href="settings.php"><span class="mi">⚙️</span>Settings</a>
    <a href="ganti-password.php"><span class="mi">🔑</span>Ganti Password</a>
    <a href="logout.php" class="logout-btn">🚪 Logout</a>
</div>

<div class="content">
    <div class="hero">
        <div class="hblob hblob-1"></div><div class="hblob hblob-2"></div>
        <div class="hero-inner">
            <div class="hero-greet">
                <div class="av">📦</div>
                <div>
                    <h1>Detail Pesanan</h1>
                    <p><?= $transaksi['no_pesanan'] ?> · <?= date('d/m/Y H:i', strtotime($transaksi['created_at'])) ?></p>
                </div>
            </div>
            <a href="pesanan.php" class="btn-back-hero">← Kembali</a>
        </div>
    </div>

    <?php if (!empty($flash_msg)): ?>
    <div class="alert alert-ok" id="flashAlert"><?= $flash_msg ?></div>
    <?php endif; ?>

    <!-- INFO KARYAWAN -->
    <div class="panel animate-on-scroll">
        <h3>👤 Informasi Pemesan</h3>
        <div class="info-card">
            <?php if (!empty($transaksi['foto_profil'])): ?>
                <img src="../uploads/profil/<?= $transaksi['foto_profil'] ?>" alt="foto">
            <?php else: ?>
                <div class="ph">👤</div>
            <?php endif; ?>
            <div>
                <div class="nm"><?= htmlspecialchars($transaksi['karyawan_nama']) ?></div>
                <div class="meta">
                    <span>🔢 NIK: <?= $transaksi['nik'] ?></span>
                    <span>🏢 Dept: <?= htmlspecialchars($transaksi['dept_nama']) ?></span>
                </div>
                <div class="meta">
                    <span>📅 Pesanan: <?= date('d/m/Y H:i', strtotime($transaksi['created_at'])) ?></span>
                    <span>💳 <?= htmlspecialchars($transaksi['metode_pembayaran'] ?? 'potong_gaji') ?></span>
                </div>
            </div>
            <div style="margin-left:auto;">
                <span class="badge <?= $transaksi['status'] ?>" id="statusBadge"><?= $label_status[$transaksi['status']] ?? ucfirst($transaksi['status']) ?></span>
            </div>
        </div>

        <div class="progress-wrap">
            <div class="progress-head">
                <span>📊 Progress Pesanan <small style="font-weight:400;color:#94a3b8;">(Siap + Selesai)</small></span>
                <span class="pct" id="progressPct"><?= $progress ?>%</span>
            </div>
            <div class="progress-bar">
                <div class="progress-fill" id="progressFill" style="width:<?= $progress ?>%"></div>
            </div>
            <div class="progress-stats" id="progressStats"></div>
        </div>
    </div>

    <!-- DAFTAR BARANG -->
    <div class="panel animate-on-scroll">
        <h3>📦 Daftar Barang <span style="font-size:11px; color:#94a3b8; font-weight:500;">(update status per barang)</span></h3>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Barang</th>
                    <th>Harga</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                    <th>Status Item</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="itemTable">
            <?php while($it = $items->fetch_assoc()): 
                $s = $it['status_item'] ?? 'belum';
                $row_class = $s === 'batal' ? 'row-batal' : ($s === 'selesai' ? 'row-selesai' : ($s === 'siap' ? 'row-siap' : ''));
            ?>
                <tr class="<?= $row_class ?>" data-item-id="<?= $it['id'] ?>" data-status="<?= $s ?>">
                    <td>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <?php if (!empty($it['foto'])): ?>
                                <img class="item-img" src="../uploads/barang/<?= $it['foto'] ?>" alt="">
                            <?php else: ?>
                                <div class="item-img">📦</div>
                            <?php endif; ?>
                            <div>
                                <div class="nama-barang"><?= htmlspecialchars($it['barang_nama']) ?></div>
                                <div class="kode-barang"><?= $it['kode_barang'] ?></div>
                            </div>
                        </div>
                    </td>
                    <td>Rp <?= number_format($it['harga_satuan'],0,',','.') ?></td>
                    <td><span class="qty-pill"><?= $it['jumlah'] ?>x</span></td>
                    <td class="subtotal">Rp <?= number_format($it['subtotal'],0,',','.') ?></td>
                    <td>
                        <select class="status-select s-<?= $s ?>" id="sel-<?= $it['id'] ?>" onchange="changeColor(this)">
                            <option value="belum" <?= $s=='belum'?'selected':'' ?>>⚪ Belum</option>
                            <option value="diproses" <?= $s=='diproses'?'selected':'' ?>>🔵 Diproses</option>
                            <option value="siap" <?= $s=='siap'?'selected':'' ?>>🟣 Siap</option>
                            <option value="selesai" <?= $s=='selesai'?'selected':'' ?>>🟢 Selesai</option>
                            <option value="batal" <?= $s=='batal'?'selected':'' ?>>🔴 Dibatalkan</option>
                        </select>
                    </td>
                    <td>
                        <div style="display:flex; gap:6px;">
                            <button class="btn-update" onclick="updateItem(<?= $it['id'] ?>)">✓ Update</button>
                            <button class="btn-hapus" onclick="hapusItem(<?= $it['id'] ?>)" title="Hapus item">🗑️</button>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        </div>

        <div class="total-box" id="totalBox">
            <div><div class="lbl">Total Pesanan</div></div>
            <div class="val" id="totalVal">Rp <?= number_format($transaksi['total'],0,',','.') ?></div>
        </div>
    </div>

    <!-- UPDATE STATUS PESANAN (MANUAL OVERRIDE) -->
    <div class="panel animate-on-scroll">
        <h3>⚙️ Update Status Pesanan (Manual)</h3>
        <p style="font-size:12px; color:#64748b; margin-bottom:14px;">💡 Status pesanan otomatis ter-update dari status item. Gunakan ini hanya untuk override manual.</p>
        <form method="POST" style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
            <div style="flex:1; min-width:200px;">
                <label style="display:block; font-size:12px; color:#64748b; margin-bottom:6px; font-weight:600;">Status Pesanan</label>
                <select name="status_baru" style="width:100%; padding:11px 14px; border:1.5px solid #e5e7eb; border-radius:10px; font-size:14px; outline:none;">
                    <?php foreach (['baru'=>'⚪ Belum','diproses'=>'🔵 Diproses','siap'=>'🟣 Siap','selesai'=>'🟢 Selesai','batal'=>'🔴 Dibatalkan'] as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= $transaksi['status']==$k?'selected':'' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" name="update_status" class="btn btn-success">✓ Update Status</button>
           <a href="struk-bluetooth.php?id=<?= $id ?>" target="_blank" class="btn btn-success" style="text-decoration:none;">📡 Cetak Thermal BT</a>
           <a href="struk.php?id=<?= $id ?>&auto=1" target="_blank" class="btn btn-purple" style="text-decoration:none;">🖨️ Cetak (Browser)</a>
        </form>
    </div>
</div>

<div class="toast-wrap" id="toastWrap"></div>

<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('overlay').classList.toggle('show');}

// ===== LABEL STATUS (seragam) =====
const labelMap = {baru:'⚪ Belum', diproses:'🔵 Diproses', siap:'🟣 Siap', selesai:'🟢 Selesai', batal:'🔴 Dibatalkan'};

// ===== AUTO-HILANGKAN ALERT =====
const flashAlert = document.getElementById('flashAlert');
if (flashAlert) {
    setTimeout(() => {
        flashAlert.classList.add('alert-fade-out');
        setTimeout(() => flashAlert.remove(), 400);
    }, 4000);
}

// ===== TOAST =====
function showToast(type, text) {
    const wrap = document.getElementById('toastWrap');
    const t = document.createElement('div');
    t.className = 'toast ' + type;
    t.innerHTML = '<span>' + (type==='ok'?'✅':type==='err'?'❌':'ℹ️') + '</span><span>' + text + '</span>';
    wrap.appendChild(t);
    setTimeout(() => { t.classList.add('hide'); setTimeout(()=>t.remove(), 300); }, 2500);
}

// ===== UBAH WARNA DROPDOWN =====
function changeColor(sel) {
    sel.className = 'status-select s-' + sel.value;
}

// ===== UPDATE STATUS ITEM (AJAX) =====
function updateItem(itemId) {
    const sel = document.getElementById('sel-' + itemId);
    const status = sel.value;
    const btn = sel.closest('tr').querySelector('.btn-update');
    const originalText = btn.textContent;
    
    btn.disabled = true;
    btn.textContent = '⏳...';
    
    const body = new URLSearchParams();
    body.append('ajax_update_item', '1');
    body.append('item_id', itemId);
    body.append('status_item', status);
    
    fetch('pesanan-detail.php?id=<?= $id ?>', { method: 'POST', body: body })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.textContent = originalText;
            
            if (data.success) {
                showToast('ok', 'Status item diperbarui');
                const row = sel.closest('tr');
                row.dataset.status = status;
                row.classList.remove('row-batal', 'row-selesai', 'row-siap');
                if (status === 'batal') row.classList.add('row-batal');
                else if (status === 'selesai') row.classList.add('row-selesai');
                else if (status === 'siap') row.classList.add('row-siap');
                
                const badge = document.getElementById('statusBadge');
                badge.className = 'badge ' + data.status_pesanan;
                badge.textContent = labelMap[data.status_pesanan] || data.status_pesanan;
                
                document.getElementById('totalVal').textContent = 'Rp ' + data.total_baru.toLocaleString('id-ID');
                document.getElementById('progressFill').style.width = data.progress + '%';
                document.getElementById('progressPct').textContent = data.progress + '%';
                
                btn.style.background = 'linear-gradient(135deg,#16a34a,#15803d)';
                btn.textContent = '✓ OK';
                setTimeout(() => {
                    btn.style.background = '';
                    btn.textContent = originalText;
                }, 1500);
                
                updateProgressStats();
            } else {
                showToast('err', data.message);
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.textContent = originalText;
            showToast('err', 'Koneksi gagal');
            console.error(err);
        });
}

// ===== STATISTIK PROGRESS (SIAP + SELESAI = DONE) =====
function updateProgressStats() {
    const rows = document.querySelectorAll('#itemTable tr');
    let c = { belum:0, diproses:0, siap:0, selesai:0, batal:0 };
    rows.forEach(r => {
        const s = r.dataset.status;
        if (c[s] !== undefined) c[s]++;
    });
    const total = rows.length;
    const done = c.siap + c.selesai;
    const pct = total > 0 ? Math.round((done / total) * 100) : 0;
    
    document.getElementById('progressStats').innerHTML = `
        <div class="pstat"><span class="dot belum"></span>Belum: ${c.belum}</div>
        <div class="pstat"><span class="dot diproses"></span>Diproses: ${c.diproses}</div>
        <div class="pstat"><span class="dot siap"></span>Siap: ${c.siap}</div>
        <div class="pstat"><span class="dot selesai"></span>Selesai: ${c.selesai}</div>
        <div class="pstat"><span class="dot batal"></span>Batal: ${c.batal}</div>
        <div class="pstat" style="margin-left:auto; font-weight:800; color:#1a73e8;">📊 ${done}/${total} = ${pct}%</div>
    `;
}
updateProgressStats();

// ===== HAPUS ITEM =====
function hapusItem(itemId) {
    if (!confirm('Yakin hapus item ini? Stok akan dikembalikan.')) return;
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="hapus_item" value="1">
        <input type="hidden" name="item_id" value="${itemId}">
    `;
    document.body.appendChild(form);
    form.submit();
}

// ===== SCROLL REVEAL =====
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, idx) => {
        if (entry.isIntersecting) {
            setTimeout(() => entry.target.classList.add('visible'), idx * 80);
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.1 });
document.querySelectorAll('.animate-on-scroll').forEach(el => observer.observe(el));
</script>
</body>
</html>