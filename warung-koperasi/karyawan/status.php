<?php
session_start();
include '../config/database.php';
include '../auth/check-session.php';
check_karyawan_session();
$k = get_karyawan_data($conn);

$id = (int)($_GET['id'] ?? 0);
$transaksi = null;
$detail = [];

if ($id > 0) {
    $transaksi = $conn->query("SELECT * FROM transaksi WHERE id=$id AND karyawan_id={$k['id']}")->fetch_assoc();
    if ($transaksi) {
        $detail = $conn->query("SELECT dt.*, b.nama, b.kode_barang FROM detail_transaksi dt JOIN barang b ON dt.barang_id=b.id WHERE dt.transaksi_id=$id")->fetch_all(MYSQLI_ASSOC);
    }
}

// Semua transaksi user
$all_trx = $conn->query("SELECT * FROM transaksi WHERE karyawan_id={$k['id']} ORDER BY created_at DESC LIMIT 20");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Status Pesanan</title>
<link rel="stylesheet" href="../assets/css/micro-animations.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#e2e8f0; }
.app { max-width:520px; margin:0 auto; min-height:100vh; background:#f5f7fa; padding-bottom:80px; }
@media (max-width:767px){ body{background:#f5f7fa;} .app{box-shadow:none;} }
@media (min-width:1024px){ .app{max-width:1200px !important; box-shadow:0 0 60px rgba(0,0,0,0.12) !important;} }

.topbar { background:linear-gradient(135deg,#1a73e8,#0d47a1); color:#fff; padding:16px; border-radius:0 0 22px 22px; }
.topbar h1 { font-size:19px; font-weight:700; }

.status-tracker { background:#fff; border-radius:16px; padding:20px; margin:16px; box-shadow:0 1px 6px rgba(0,0,0,0.06); }
.stepper { display:flex; justify-content:space-between; position:relative; margin:20px 0; }
.stepper::before { content:''; position:absolute; top:15px; left:0; right:0; height:3px; background:#e5e7eb; z-index:1; }
.step { flex:1; text-align:center; position:relative; z-index:2; }
.step .dot { width:32px; height:32px; border-radius:50%; background:#e5e7eb; color:#94a3b8; display:flex; align-items:center; justify-content:center; margin:0 auto 8px; font-size:14px; font-weight:700; transition:all .3s; }
.step.done .dot { background:linear-gradient(135deg,#16a34a,#15803d); color:#fff; box-shadow:0 4px 12px rgba(22,163,74,0.4); }
.step.active .dot { background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; box-shadow:0 0 0 5px rgba(26,115,232,0.2); animation:pulse 2s infinite; }
@keyframes pulse { 0%,100%{transform:scale(1);} 50%{transform:scale(1.1);} }
.step .lbl { font-size:11px; color:#64748b; font-weight:600; }
.step.done .lbl, .step.active .lbl { color:#0f172a; }

.order-detail { background:#fff; border-radius:16px; padding:20px; margin:0 16px 16px; box-shadow:0 1px 6px rgba(0,0,0,0.06); }
.order-detail h3 { font-size:16px; font-weight:700; margin-bottom:12px; color:#0f172a; }
.detail-row { display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f1f5f9; font-size:13px; }
.detail-row:last-child { border-bottom:none; }
.detail-row .label { color:#64748b; }
.detail-row .value { font-weight:700; color:#0f172a; }

.item-list { margin-top:12px; }
.item { display:flex; gap:12px; padding:12px 0; border-bottom:1px solid #f1f5f9; }
.item:last-child { border-bottom:none; }
.item img { width:50px; height:50px; border-radius:8px; object-fit:cover; background:#f1f5f9; }
.item .info { flex:1; }
.item .nama { font-size:13px; font-weight:700; }
.item .meta { font-size:11px; color:#94a3b8; margin-top:2px; }
.item .subtotal { font-size:13px; font-weight:800; color:#f57c00; }

.total-box { background:linear-gradient(135deg,#16a34a,#15803d); color:#fff; border-radius:12px; padding:16px; margin-top:16px; display:flex; justify-content:space-between; align-items:center; }
.total-box .lbl { font-size:12px; opacity:0.9; }
.total-box .val { font-size:20px; font-weight:800; }

.badge { display:inline-block; padding:4px 11px; border-radius:20px; font-size:11px; font-weight:700; }
.badge.baru { background:#fff3cd; color:#856404; }
.badge.diproses { background:#cce5ff; color:#004085; }
.badge.siap { background:#e2e3f5; color:#383d85; }
.badge.selesai { background:#d4edda; color:#155724; }
.badge.dibatalkan { background:#f8d7da; color:#721c24; }

.empty { text-align:center; padding:60px 20px; color:#94a3b8; }
.empty .icon { font-size:64px; margin-bottom:16px; animation:float 3s ease-in-out infinite; }
@keyframes float { 0%,100%{transform:translateY(0);} 50%{transform:translateY(-10px);} }
</style>
</head>
<body>
<div class="app">
    <div class="topbar">
        <h1>📋 Status Pesanan</h1>
    </div>

    <?php if ($transaksi): ?>
    <div class="status-tracker animate-on-scroll">
        <h3 style="font-size:16px;font-weight:700;margin-bottom:4px;"><?= $transaksi['no_pesanan'] ?></h3>
        <p style="font-size:12px;color:#64748b;"><?= date('d/m/Y H:i', strtotime($transaksi['created_at'])) ?></p>
        
        <?php
        $statuses = ['baru','diproses','siap','selesai'];
        $current_idx = array_search($transaksi['status'], $statuses);
        if ($current_idx === false) $current_idx = 0;
        $labels = ['🆕 Baru','⏳ Diproses','📦 Siap','✅ Selesai'];
        ?>
        <div class="stepper">
            <?php for ($i=0; $i<4; $i++): ?>
            <div class="step <?= $i<$current_idx?'done':($i==$current_idx?'active':'') ?>">
                <div class="dot"><?= $i<$current_idx?'✓':($i+1) ?></div>
                <div class="lbl"><?= $labels[$i] ?></div>
            </div>
            <?php endfor; ?>
        </div>
    </div>

    <div class="order-detail animate-on-scroll">
        <h3>📦 Detail Pesanan</h3>
        <?php foreach ($detail as $d): ?>
        <div class="item">
            <?php if (!empty($d['foto'])): ?>
                <img src="../uploads/barang/<?= $d['foto'] ?>" alt="<?= htmlspecialchars($d['nama']) ?>">
            <?php else: ?>
                <div style="width:50px;height:50px;border-radius:8px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;font-size:24px;">📦</div>
            <?php endif; ?>
            <div class="info">
                <div class="nama"><?= htmlspecialchars($d['nama']) ?></div>
                <div class="meta"><?= $d['jumlah'] ?> x Rp <?= number_format($d['subtotal']/$d['jumlah'], 0, ',', '.') ?></div>
            </div>
            <div class="subtotal">Rp <?= number_format($d['subtotal'], 0, ',', '.') ?></div>
        </div>
        <?php endforeach; ?>

        <div class="total-box">
            <div><div class="lbl">TOTAL PESANAN</div></div>
            <div class="val">Rp <?= number_format($transaksi['total'], 0, ',', '.') ?></div>
        </div>
    </div>
    <?php else: ?>
    <div class="empty">
        <div class="icon">📭</div>
        <h3>Tidak ada pesanan</h3>
        <p style="margin-top:8px;">Pilih pesanan dari daftar di bawah</p>
    </div>
    <?php endif; ?>

    <div style="padding:0 16px;">
        <h3 style="font-size:15px;font-weight:700;margin-bottom:12px;">🕐 Riwayat Pesanan</h3>
        <?php if ($all_trx && $all_trx->num_rows > 0): ?>
            <?php while($t = $all_trx->fetch_assoc()): ?>
            <a href="status.php?id=<?= $t['id'] ?>" style="display:block;background:#fff;border-radius:12px;padding:14px;margin-bottom:10px;text-decoration:none;color:#333;box-shadow:0 1px 5px rgba(0,0,0,0.06);transition:all .3s;" class="animate-on-scroll" onmouseover="this.style.transform='translateX(4px)'" onmouseout="this.style.transform=''">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <div style="font-size:13px;font-weight:700;"><?= $t['no_pesanan'] ?></div>
                        <div style="font-size:11px;color:#94a3b8;margin-top:2px;"><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:13px;font-weight:800;color:#1a73e8;">Rp <?= number_format($t['total'], 0, ',', '.') ?></div>
                        <span class="badge <?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span>
                    </div>
                </div>
            </a>
            <?php endwhile; ?>
        <?php else: ?>
        <div class="empty" style="padding:30px;">
            <div class="icon" style="font-size:48px;">📭</div>
            Belum ada pesanan
        </div>
        <?php endif; ?>
    </div>
</div>

<?php $active = 'status'; include '../partials/bottom-nav.php'; ?>
<script src="../assets/js/micro-animations.js"></script>
<script>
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