<?php
require_once '../auth/check-session.php';
check_admin_session();
$admin = get_admin_data($conn);

$id = (int)($_GET['id'] ?? 0);
$transaksi = $conn->query("SELECT t.*, k.nama as karyawan_nama, k.nik, d.nama as dept_nama 
    FROM transaksi t JOIN karyawan k ON t.karyawan_id=k.id 
    JOIN departemen d ON k.departemen_id=d.id WHERE t.id=$id")->fetch_assoc();

if (!$transaksi) { echo '<script>alert("Pesanan tidak ditemukan");window.close();</script>'; exit(); }

$kol_harga = $conn->query("SHOW COLUMNS FROM barang LIKE 'harga_jual'")->num_rows > 0 ? 'b.harga_jual' : 'b.harga';
$items = $conn->query("SELECT dt.*, b.nama as barang_nama, b.kode_barang, $kol_harga as harga_satuan 
    FROM detail_transaksi dt JOIN barang b ON dt.barang_id=b.id 
    WHERE dt.transaksi_id=$id ORDER BY dt.id");

$total_qty = 0; $list_item = [];
while ($it = $items->fetch_assoc()) {
    $total_qty += (int)$it['jumlah'];
    $list_item[] = ['nama'=>$it['barang_nama'],'qty'=>(int)$it['jumlah'],'harga'=>(int)$it['harga_satuan'],'subtotal'=>(int)$it['subtotal']];
}
$no_struk = 'S' . date('YmdHis');
$auto_print = isset($_GET['auto']);

// ===== CATAT LOG CETAK STRUK (AMAN — tidak crash kalau tabel belum ada) =====
try {
    $cek_tabel = $conn->query("SHOW TABLES LIKE 'cetak_log'");
    if ($cek_tabel && $cek_tabel->num_rows > 0) {
        $metode_cetak = 'browser';
        $mid = (int)($_SESSION['admin_id'] ?? 0);
        $mn = $admin['nama'] ?? '';
        $lg = $conn->prepare("INSERT INTO cetak_log (transaksi_id, no_pesanan, total, admin_id, admin_nama, metode) VALUES (?,?,?,?,?,?)");
        $lg->bind_param("isidss", $id, $transaksi['no_pesanan'], $transaksi['total'], $mid, $mn, $metode_cetak);
        $lg->execute();
    }
} catch (Exception $e) {
    // Diamkan — struk tetap jalan walau log gagal
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Struk <?= $transaksi['no_pesanan'] ?></title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
html, body { height:100%; }
body { font-family:'Courier New', Courier, monospace; color:#000; }
.center { text-align:center; } .bold { font-weight:bold; } .big { font-weight:bold; }
.row { display:flex; justify-content:space-between; }
.dash { border-top:1px dashed #000; margin:4px 0; }
.item { margin-bottom:4px; } .item .nm { font-weight:bold; text-transform:uppercase; }

.toolbar { position:fixed; top:12px; right:12px; background:#fff; border:1px solid #ccc; padding:8px; border-radius:10px; box-shadow:0 4px 14px rgba(0,0,0,0.12); z-index:99; }
.toolbar button { padding:8px 14px; margin:2px; border:none; border-radius:8px; cursor:pointer; font-size:13px; font-weight:700; transition:all .2s; }
.toolbar button:hover { transform:translateY(-2px); }
.t-p { background:#1a73e8; color:#fff; } .t-c { background:#ef4444; color:#fff; }

/* ===== TAMPILAN LAYAR (RESPONSIF) ===== */
@media screen {
    body { background:#e2e8f0; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:70px 16px 30px; }
    .struk { width:58mm; min-height:450px; font-size:10px; line-height:1.45; padding:5mm 3mm; background:#fff; box-shadow:0 8px 30px rgba(0,0,0,0.18); border-radius:4px; display:flex; flex-direction:column; }
    .big { font-size:13px; }
    .spacer { flex:1; }
    .footer-space { height:20px; }
    @media (max-width:480px) { body { padding:64px 10px 24px; } .struk { width:100%; max-width:62mm; } .toolbar { top:8px; right:8px; padding:6px; } .toolbar button { padding:6px 10px; font-size:12px; } }
    @media (min-width:768px) { .struk { width:72mm; min-height:500px; font-size:12px; padding:6mm 4mm; } .big { font-size:15px; } }
    @media (min-width:1100px) { .struk { width:82mm; min-height:550px; font-size:13.5px; padding:7mm 5mm; } .big { font-size:17px; } }
}

/* ===== CETAK: FULL KERTAS A4 ===== */
@media print {
    @page { size: A4 portrait; margin: 0; }
    body { background:#fff; display:block; padding:0; min-height:0; }
    .struk {
        width: 186mm;
        min-height: 273mm;
        font-size: 16px;
        line-height: 1.8;
        padding: 12mm 12mm;
        background:#fff;
        box-shadow:none;
        border-radius:0;
        display:flex;
        flex-direction:column;
        margin:0 auto;
    }
    .big { font-size: 30px; }
    .item .nm { font-size: 17px; }
    .row { font-size: 16px; }
    .dash { border-top:1px dashed #000; margin:6px 0; }
    .spacer { flex:1; }
    .footer-space { height:30px; }
    .toolbar { display:none !important; }
}
</style>
</head>
<body>

<div class="toolbar">
    <button class="t-p" onclick="window.print()">🖨️ Cetak</button>
    <button class="t-c" onclick="window.close()">✕ Tutup</button>
</div>

<div class="struk">
    <div class="center">
        <div class="big">Warung Koperasi</div>
        <div>Jl. Raya Ps. Kemis, Suka Harja,</div>
        <div>Kec. Sindang Jaya, Kab Tangerang,</div>
        <div>Banten 15560</div>
        <div>No. Telp 08135152635</div>
        <div><?= $no_struk ?></div>
    </div>
    <div class="dash"></div>
    <div class="row"><span><?= date('Y-m-d', strtotime($transaksi['created_at'])) ?></span><span><?= htmlspecialchars($admin['nama']) ?></span></div>
    <div class="row"><span><?= date('H:i:s', strtotime($transaksi['created_at'])) ?></span><span><?= htmlspecialchars($transaksi['karyawan_nama']) ?></span></div>
    <div class="row"><span></span><span><?= htmlspecialchars($transaksi['dept_nama']) ?></span></div>
    <div>No.<?= $transaksi['no_pesanan'] ?></div>
    <div class="dash"></div>
    <?php $no=1; $sub_all=0; foreach($list_item as $it): $sub_all+=$it['subtotal']; ?>
    <div class="item">
        <div class="nm"><?= $no++ ?>. <?= htmlspecialchars($it['nama']) ?></div>
        <div class="row"><span><?= $it['qty'] ?> x <?= number_format($it['harga'],0,',','.') ?></span><span>Rp <?= number_format($it['subtotal'],0,',','.') ?></span></div>
    </div>
    <?php endforeach; ?>
    <div class="dash"></div>
    <div>Total QTY : <?= $total_qty ?></div>
    <div class="row"><span>Sub Total</span><span>Rp <?= number_format($sub_all,0,',','.') ?></span></div>
    <div class="row bold"><span>Total</span><span>Rp <?= number_format($transaksi['total'],0,',','.') ?></span></div>
    <div class="row"><span>Potong Gaji</span><span>Rp <?= number_format($transaksi['total'],0,',','.') ?></span></div>
    <div class="row"><span>Kembali</span><span>Rp 0</span></div>
    <div class="dash"></div>

    <div class="spacer"></div>

    <div class="center">Terimakasih Telah Berbelanja</div>
    <div class="footer-space"></div>
</div>

<?php if ($auto_print): ?>
<script>window.addEventListener('load',()=>setTimeout(()=>window.print(),500));</script>
<?php endif; ?>

</body>
</html>