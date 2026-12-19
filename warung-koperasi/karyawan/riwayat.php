<?php
session_start();
include '../config/database.php';
include '../auth/check-session.php';
check_karyawan_session();
$k = get_karyawan_data($conn);

$filter = $_GET['filter'] ?? 'semua';
$where = "karyawan_id={$k['id']}";
if ($filter != 'semua') $where .= " AND status='$filter'";

$riwayat = $conn->query("SELECT * FROM transaksi WHERE $where ORDER BY created_at DESC");

$stat_total = $conn->query("SELECT COUNT(*) c FROM transaksi WHERE karyawan_id={$k['id']}")->fetch_assoc()['c'] ?? 0;
$stat_selesai = $conn->query("SELECT COUNT(*) c FROM transaksi WHERE karyawan_id={$k['id']} AND status='selesai'")->fetch_assoc()['c'] ?? 0;
$stat_pending = $conn->query("SELECT COUNT(*) c FROM transaksi WHERE karyawan_id={$k['id']} AND status IN ('baru','diproses','siap')")->fetch_assoc()['c'] ?? 0;
$stat_total_belanja = $conn->query("SELECT COALESCE(SUM(total),0) t FROM transaksi WHERE karyawan_id={$k['id']} AND status NOT IN ('batal','dibatalkan')")->fetch_assoc()['t'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Riwayat Transaksi</title>
<link rel="stylesheet" href="../assets/css/micro-animations.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#e2e8f0; }
.app { max-width:520px; margin:0 auto; min-height:100vh; background:#f5f7fa; padding-bottom:80px; }
@media (max-width:767px){ body{background:#f5f7fa;} .app{box-shadow:none;} }
@media (min-width:1024px){ .app{max-width:1200px !important; box-shadow:0 0 60px rgba(0,0,0,0.12) !important;} }

.topbar { background:linear-gradient(135deg,#1a73e8,#0d47a1); color:#fff; padding:16px; border-radius:0 0 22px 22px; }
.topbar h1 { font-size:19px; font-weight:700; }

.stats { display:grid; grid-template-columns:repeat(2,1fr); gap:10px; padding:16px; }
.stat { background:#fff; border-radius:14px; padding:14px; box-shadow:0 1px 5px rgba(0,0,0,0.06); transition:all .3s; border-left:4px solid var(--ac); }
.stat:hover { transform:translateY(-3px); box-shadow:0 6px 16px rgba(0,0,0,0.1); }
.stat.c1{--ac:#1a73e8;} .stat.c2{--ac:#16a34a;} .stat.c3{--ac:#f59e0b;} .stat.c4{--ac:#8b5cf6;}
.stat .lbl { font-size:11px; color:#64748b; font-weight:600; }
.stat .val { font-size:20px; font-weight:800; color:#0f172a; margin-top:4px; }

.filters { display:flex; gap:8px; padding:0 16px 12px; overflow-x:auto; }
.filter { padding:8px 16px; border-radius:20px; background:#fff; color:#555; font-size:12px; font-weight:600; text-decoration:none; border:1px solid #e5e7eb; white-space:nowrap; transition:all .3s; }
.filter:hover { transform:translateY(-2px); box-shadow:0 4px 12px rgba(0,0,0,0.08); }
.filter.active { background:#1a73e8; color:#fff; border-color:#1a73e8; }

.order-list { padding:0 16px 16px; }
.order-card { background:#fff; border-radius:14px; padding:14px; margin-bottom:10px; box-shadow:0 1px 5px rgba(0,0,0,0.06); transition:all .3s; text-decoration:none; color:#333; display:block; }
.order-card:hover { transform:translateX(4px); box-shadow:0 6px 16px rgba(0,0,0,0.1); border-left:3px solid #1a73e8; }
.order-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; }
.order-no { font-size:13px; font-weight:700; color:#0f172a; }
.order-date { font-size:11px; color:#94a3b8; margin-top:2px; }
.order-total { font-size:14px; font-weight:800; color:#1a73e8; }
.badge { display:inline-block; padding:3px 9px; border-radius:10px; font-size:10px; font-weight:700; margin-top:4px; }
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
        <h1>📋 Riwayat Transaksi</h1>
    </div>

    <div class="stats">
        <div class="stat c1 animate-on-scroll"><div class="lbl">Total Pesanan</div><div class="val counter" data-target="<?= $stat_total ?>">0</div></div>
        <div class="stat c2 animate-on-scroll"><div class="lbl">Selesai</div><div class="val counter" data-target="<?= $stat_selesai ?>">0</div></div>
        <div class="stat c3 animate-on-scroll"><div class="lbl">Pending</div><div class="val counter" data-target="<?= $stat_pending ?>">0</div></div>
        <div class="stat c4 animate-on-scroll"><div class="lbl">Total Belanja</div><div class="val" style="font-size:14px;">Rp <?= number_format($stat_total_belanja, 0, ',', '.') ?></div></div>
    </div>

    <div class="filters">
        <a href="riwayat.php" class="filter <?= $filter=='semua'?'active':'' ?>">Semua</a>
        <a href="riwayat.php?filter=baru" class="filter <?= $filter=='baru'?'active':'' ?>">🆕 Baru</a>
        <a href="riwayat.php?filter=diproses" class="filter <?= $filter=='diproses'?'active':'' ?>">⏳ Diproses</a>
        <a href="riwayat.php?filter=siap" class="filter <?= $filter=='siap'?'active':'' ?>">📦 Siap</a>
        <a href="riwayat.php?filter=selesai" class="filter <?= $filter=='selesai'?'active':'' ?>">✅ Selesai</a>
    </div>

    <div class="order-list">
        <?php if ($riwayat && $riwayat->num_rows > 0): ?>
            <?php while($t = $riwayat->fetch_assoc()): ?>
            <a href="status.php?id=<?= $t['id'] ?>" class="order-card animate-on-scroll">
                <div class="order-head">
                    <div>
                        <div class="order-no"><?= $t['no_pesanan'] ?></div>
                        <div class="order-date"><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></div>
                    </div>
                    <div style="text-align:right;">
                        <div class="order-total">Rp <?= number_format($t['total'], 0, ',', '.') ?></div>
                        <span class="badge <?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span>
                    </div>
                </div>
            </a>
            <?php endwhile; ?>
        <?php else: ?>
        <div class="empty">
            <div class="icon">📭</div>
            <h3>Tidak ada riwayat</h3>
            <p style="margin-top:8px;">Belum ada transaksi pada filter ini</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php $active = 'riwayat'; include '../partials/bottom-nav.php'; ?>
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

// Counter animation
document.querySelectorAll('.counter').forEach(el => {
    const target = parseInt(el.dataset.target) || 0;
    const duration = 1000;
    const start = performance.now();
    function update(now) {
        const elapsed = now - start;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        el.textContent = Math.floor(eased * target);
        if (progress < 1) requestAnimationFrame(update);
    }
    requestAnimationFrame(update);
});
</script>
</body>
</html>