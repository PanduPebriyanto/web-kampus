<?php
session_start();
include '../config/database.php';
include '../auth/check-session.php';
require_once '../config/periode.php';
check_karyawan_session();
$k = get_karyawan_data($conn);

// ===== PERIODE & STATISTIK =====
$periode = get_periode_berjalan($conn);
if ($periode['aktif']) {
    $pm = $periode['mulai']; $ps = $periode['selesai'];
} else {
    $pm = date('Y-m-01'); $ps = date('Y-m-t');
}

$belanja_periode = $conn->query("SELECT COALESCE(SUM(total),0) t FROM transaksi 
    WHERE karyawan_id={$k['id']} AND status NOT IN ('batal','dibatalkan')
    AND DATE(created_at) BETWEEN '$pm' AND '$ps'")->fetch_assoc()['t'] ?? 0;

$limit_global = (float)($conn->query("SELECT value_setting FROM pengaturan WHERE key_setting='limit_periode_global'")->fetch_assoc()['value_setting'] ?? 1500000);
$limit = $k['limit_periode'] !== null ? (float)$k['limit_periode'] : $limit_global;
$sisa = max(0, $limit - $belanja_periode);
$persen_pakai = $limit > 0 ? min(100, round(($belanja_periode / $limit) * 100)) : 0;

$pesanan_aktif = $conn->query("SELECT COUNT(*) c FROM transaksi 
    WHERE karyawan_id={$k['id']} AND status IN ('baru','diproses','siap')")->fetch_assoc()['c'];

// ===== BARANG POPULER =====
$cek_kolom_status = $conn->query("SHOW COLUMNS FROM barang LIKE 'status'");
$where_status = ($cek_kolom_status && $cek_kolom_status->num_rows > 0) ? "AND b.status = 'aktif'" : '';

$populer = $conn->query("SELECT b.*, SUM(dt.jumlah) as terjual
    FROM barang b JOIN detail_transaksi dt ON b.id = dt.barang_id
    WHERE b.stok > 0 $where_status
    GROUP BY b.id ORDER BY terjual DESC LIMIT 8");

// Kategori
$kolom_kategori = $conn->query("SHOW COLUMNS FROM barang LIKE 'kategori'");
$kategori_list = ($kolom_kategori && $kolom_kategori->num_rows > 0)
    ? $conn->query("SELECT DISTINCT kategori FROM barang WHERE kategori IS NOT NULL AND kategori != '' ORDER BY kategori")
    : null;

// Transaksi terbaru
$terbaru = $conn->query("SELECT * FROM transaksi WHERE karyawan_id={$k['id']} ORDER BY created_at DESC LIMIT 3");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Warung Koperasi - Beranda</title>
<link rel="stylesheet" href="../assets/css/micro-animations.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; -webkit-tap-highlight-color:transparent; }
body { background:#e2e8f0; }
.app { max-width:520px; margin:0 auto; min-height:100vh; background:#f5f7fa; padding-bottom:80px; position:relative; box-shadow:0 0 40px rgba(0,0,0,0.08); }
@media (max-width:767px) { body { background:#f5f7fa; } .app { box-shadow:none; } }

/* ===== TOPBAR ===== */
.topbar { background:linear-gradient(135deg,#1a73e8 0%,#0d47a1 100%); color:#fff; padding:16px 16px 20px; border-radius:0 0 22px 22px; position:relative; overflow:hidden; }
.topbar::before { content:''; position:absolute; inset:0; background-image:radial-gradient(circle, rgba(255,255,255,0.08) 1px, transparent 1px); background-size:20px 20px; pointer-events:none; }
.topbar-row { display:flex; justify-content:space-between; align-items:center; position:relative; z-index:2; }
.greet { display:flex; align-items:center; gap:10px; }
.greet img, .greet .ph { width:42px; height:42px; border-radius:50%; object-fit:cover; border:2px solid rgba(255,255,255,0.7); background:rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center; font-size:20px; }
.greet h2 { font-size:16px; font-weight:700; }
.greet p { font-size:11px; opacity:0.85; }
.top-icons { display:flex; gap:14px; font-size:20px; }
.top-icons a { color:#fff; text-decoration:none; position:relative; transition:transform .3s; }
.top-icons a:hover { transform:scale(1.2) rotate(10deg); }
.top-icons .dot { position:absolute; top:-2px; right:-4px; width:8px; height:8px; background:#ff5252; border-radius:50%; border:2px solid #1a73e8; animation:pulse-dot 2s infinite; }
@keyframes pulse-dot { 0%,100%{opacity:1;transform:scale(1);} 50%{opacity:.5;transform:scale(1.3);} }
.searchbar { margin-top:14px; display:flex; align-items:center; gap:8px; background:#fff; border-radius:24px; padding:11px 16px; box-shadow:0 2px 8px rgba(0,0,0,0.12); position:relative; z-index:2; transition:all .3s; }
.searchbar:focus-within { box-shadow:0 4px 16px rgba(26,115,232,0.3); transform:translateY(-1px); }
.searchbar input { border:none; outline:none; flex:1; font-size:13px; color:#333; background:transparent; }
.searchbar .cam { font-size:16px; color:#94a3b8; text-decoration:none; transition:transform .3s; }
.searchbar .cam:hover { transform:scale(1.2) rotate(-15deg); }

/* ===== TABS ===== */
.tabs { display:flex; gap:8px; overflow-x:auto; padding:14px 16px 4px; scrollbar-width:none; }
.tabs::-webkit-scrollbar { display:none; }
.tab { padding:8px 16px; border-radius:20px; background:#fff; color:#555; font-size:12px; font-weight:600; white-space:nowrap; text-decoration:none; border:1px solid #e5e7eb; transition:all .3s cubic-bezier(.4,0,.2,1); }
.tab:hover { transform:translateY(-2px); box-shadow:0 4px 12px rgba(0,0,0,0.08); }
.tab.active { background:#1a73e8; color:#fff; border-color:#1a73e8; box-shadow:0 4px 12px rgba(26,115,232,0.3); }

/* ===== BANNER ===== */
.banner { margin:12px 16px 0; border-radius:16px; overflow-x:auto; display:flex; scroll-snap-type:x mandatory; scrollbar-width:none; }
.banner::-webkit-scrollbar { display:none; }
.slide { min-width:calc(100% - 32px); margin-right:8px; scroll-snap-align:center; border-radius:16px; padding:18px; color:#fff; position:relative; overflow:hidden; transition:transform .3s; }
.slide:hover { transform:scale(1.02); }
.slide:nth-child(1) { background:linear-gradient(135deg,#ff9800,#f57c00); }
.slide:nth-child(2) { background:linear-gradient(135deg,#7c3aed,#5b21b6); }
.slide h3 { font-size:16px; margin-bottom:4px; }
.slide p { font-size:12px; opacity:0.9; margin-bottom:10px; }
.slide .cta { display:inline-block; background:#fff; color:#333; padding:6px 14px; border-radius:16px; font-size:11px; font-weight:700; text-decoration:none; transition:all .3s; }
.slide .cta:hover { transform:translateY(-2px); box-shadow:0 4px 12px rgba(0,0,0,0.2); }
.slide .emoji-bg { position:absolute; right:10px; bottom:-10px; font-size:70px; opacity:0.25; animation:float 4s ease-in-out infinite; }
@keyframes float { 0%,100%{transform:translateY(0) rotate(0);} 50%{transform:translateY(-8px) rotate(5deg);} }

/* ===== KARTU SALDO ===== */
.balance { margin:14px 16px 0; background:#fff; border-radius:16px; padding:16px; box-shadow:0 1px 6px rgba(0,0,0,0.06); transition:all .3s; }
.balance:hover { transform:translateY(-3px); box-shadow:0 8px 20px rgba(0,0,0,0.1); }
.balance-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; }
.balance-head .lbl { font-size:12px; color:#64748b; font-weight:600; }
.balance-head .periode { font-size:10px; color:#94a3b8; }
.balance .angka { font-size:24px; font-weight:800; color:#0f172a; transition:all .3s; }
.balance:hover .angka { color:#1a73e8; }
.balance .sisa { font-size:11px; color:#16a34a; margin-top:2px; }
.bar { height:8px; background:#eef2f7; border-radius:6px; margin-top:12px; overflow:hidden; }
.bar-fill { height:100%; border-radius:6px; transition:width 1.2s cubic-bezier(.4,0,.2,1); animation:fillBar 1.5s ease-out; }
@keyframes fillBar { from{width:0;} }
.bar-fill.ok { background:linear-gradient(90deg,#22c55e,#16a34a); }
.bar-fill.warn { background:linear-gradient(90deg,#f59e0b,#d97706); }
.bar-fill.danger { background:linear-gradient(90deg,#ef4444,#dc2626); }
.bar-label { display:flex; justify-content:space-between; font-size:10px; color:#94a3b8; margin-top:5px; }

/* ===== QUICK ACTIONS ===== */
.quick { display:grid; grid-template-columns:repeat(4,1fr); gap:10px; margin:16px 16px 4px; }
.quick a { background:#fff; border-radius:14px; padding:13px 4px; text-align:center; text-decoration:none; color:#333; font-size:10.5px; font-weight:600; box-shadow:0 1px 5px rgba(0,0,0,0.06); transition:all .3s cubic-bezier(.4,0,.2,1); position:relative; overflow:hidden; }
.quick a::before { content:''; position:absolute; inset:0; background:linear-gradient(135deg,rgba(26,115,232,0.1),rgba(14,165,233,0.05)); opacity:0; transition:opacity .3s; }
.quick a:hover { transform:translateY(-4px); box-shadow:0 8px 20px rgba(0,0,0,0.12); }
.quick a:hover::before { opacity:1; }
.quick a:active { transform:scale(0.95); }
.quick .ic { font-size:20px; display:flex; align-items:center; justify-content:center; width:42px; height:42px; border-radius:50%; margin:0 auto 7px; transition:all .3s; }
.quick a:hover .ic { transform:scale(1.15) rotate(-5deg); }
.quick .ic.b1 { background:#e3f2fd; }
.quick .ic.b2 { background:#fff3e0; }
.quick .ic.b3 { background:#f3e8ff; }
.quick .ic.b4 { background:#e8f5e9; }
.quick .badge-num { display:inline-block; background:#e74c3c; color:#fff; font-size:9px; border-radius:8px; padding:1px 5px; margin-left:3px; animation:pulse-dot 2s infinite; }

/* ===== SECTION ===== */
.section { margin:20px 16px 8px; display:flex; justify-content:space-between; align-items:center; }
.section h3 { font-size:15px; color:#0f172a; font-weight:700; }
.section a { font-size:12px; color:#1a73e8; text-decoration:none; font-weight:600; transition:all .3s; }
.section a:hover { transform:translateX(4px); color:#0d47a1; }

/* ===== KATEGORI ===== */
.cat-scroll { display:flex; gap:10px; overflow-x:auto; padding:4px 16px 10px; scrollbar-width:none; }
.cat-scroll::-webkit-scrollbar { display:none; }
.cat-card { min-width:104px; background:#fff; border-radius:14px; padding:14px 8px; text-align:center; text-decoration:none; color:#333; box-shadow:0 1px 5px rgba(0,0,0,0.06); font-size:11px; font-weight:600; transition:all .3s cubic-bezier(.4,0,.2,1); }
.cat-card:hover { transform:translateY(-4px) scale(1.05); box-shadow:0 8px 20px rgba(0,0,0,0.12); }
.cat-card .em { font-size:26px; display:block; margin-bottom:7px; transition:transform .3s; }
.cat-card:hover .em { transform:scale(1.2) rotate(-10deg); }

/* ===== PRODUK GRID ===== */
.products { display:grid; grid-template-columns:repeat(2,1fr); gap:12px; padding:4px 16px 16px; }
.prod { background:#fff; border-radius:14px; overflow:hidden; text-decoration:none; color:#333; box-shadow:0 1px 6px rgba(0,0,0,0.06); display:flex; flex-direction:column; transition:all .3s cubic-bezier(.4,0,.2,1); }
.prod:hover { transform:translateY(-4px); box-shadow:0 12px 24px rgba(0,0,0,0.12); }
.prod-img-wrap { overflow:hidden; position:relative; }
.prod-img { width:100%; height:110px; object-fit:cover; background:#f1f5f9; display:flex; align-items:center; justify-content:center; font-size:40px; transition:transform .5s ease; }
.prod:hover .prod-img { transform:scale(1.1); }
.prod-body { padding:10px; flex:1; display:flex; flex-direction:column; }
.prod-body .nm { font-size:12.5px; font-weight:700; margin-bottom:3px; line-height:1.3; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
.prod-body .pr { font-size:13px; color:#f57c00; font-weight:800; margin-top:auto; transition:color .3s; }
.prod:hover .prod-body .pr { color:#d84315; }
.prod-body .stok { font-size:10px; color:#94a3b8; margin-top:2px; }
.prod-add { margin:0 10px 10px; background:#e3f2fd; color:#1a73e8; border:none; border-radius:8px; padding:8px; font-size:11px; font-weight:700; cursor:pointer; transition:all .3s; position:relative; overflow:hidden; }
.prod-add:hover { background:#1a73e8; color:#fff; transform:translateY(-2px); box-shadow:0 4px 12px rgba(26,115,232,0.3); }
.prod-add:active { transform:scale(0.95); }

/* ===== ORDER LIST ===== */
.order-card { background:#fff; border-radius:14px; padding:14px; margin:4px 16px 10px; box-shadow:0 1px 5px rgba(0,0,0,0.06); display:flex; justify-content:space-between; align-items:center; text-decoration:none; color:#333; transition:all .3s cubic-bezier(.4,0,.2,1); border-left:3px solid transparent; }
.order-card:hover { transform:translateX(4px); box-shadow:0 6px 16px rgba(0,0,0,0.1); border-left-color:#1a73e8; }
.order-card .no { font-size:12.5px; font-weight:700; color:#0f172a; }
.order-card .tgl { font-size:10.5px; color:#94a3b8; margin-top:3px; }
.order-card .kanan { text-align:right; }
.order-card .tot { font-size:13px; font-weight:800; color:#1a73e8; }
.badge { display:inline-block; padding:3px 9px; border-radius:10px; font-size:9.5px; font-weight:700; margin-top:4px; transition:transform .3s; }
.badge:hover { transform:scale(1.1); }
.badge.baru { background:#fff3cd; color:#856404; }
.badge.diproses { background:#cce5ff; color:#004085; }
.badge.siap { background:#e2e3f5; color:#383d85; }
.badge.selesai { background:#d4edda; color:#155724; }
.empty { text-align:center; color:#94a3b8; font-size:12px; padding:24px; }

/* ===== ANIMATE ON SCROLL ===== */
.animate-on-scroll { opacity:0; transform:translateY(20px); transition:all .6s cubic-bezier(.4,0,.2,1); }
.animate-on-scroll.visible { opacity:1; transform:translateY(0); }

/* ===== RESPONSIVE ===== */
@media (min-width: 1024px) {
    .app { max-width:1200px !important; padding-bottom:90px !important; box-shadow:0 0 60px rgba(0,0,0,0.12) !important; }
    .topbar { padding:20px 28px !important; border-radius:0 !important; }
    .topbar h2 { font-size:18px !important; }
    .searchbar input { font-size:14px !important; }
    .products { grid-template-columns:repeat(4,1fr) !important; gap:16px !important; padding:4px 28px 20px !important; }
    .prod-img { height:150px !important; }
    .prod-body .nm { font-size:14px !important; }
    .prod-body .pr { font-size:15px !important; }
    .quick { grid-template-columns:repeat(4,1fr) !important; gap:14px !important; margin:18px 28px 4px !important; }
    .quick a { padding:18px 8px !important; font-size:12px !important; }
    .quick .ic { width:50px !important; height:50px !important; font-size:24px !important; }
    .balance { margin:16px 28px 0 !important; padding:20px !important; }
    .balance .angka { font-size:28px !important; }
    .banner { margin:14px 28px 0 !important; }
    .slide { min-width:calc(100% - 56px) !important; padding:24px !important; }
    .slide h3 { font-size:20px !important; }
    .section { margin:22px 28px 8px !important; }
    .cat-scroll { padding:4px 28px 10px !important; }
    .cat-card { min-width:130px !important; padding:18px 10px !important; font-size:12px !important; }
    .cat-card .em { font-size:32px !important; }
    .order-card { margin:4px 28px 10px !important; padding:16px !important; }
    .order-card .no { font-size:14px !important; }
    .order-card .tot { font-size:15px !important; }
}

@media (min-width: 768px) and (max-width: 1023px) {
    .app { max-width:720px !important; }
    .products { grid-template-columns:repeat(3,1fr) !important; }
}
</style>
</head>
<body>
<div class="app">

    <!-- TOPBAR -->
    <div class="topbar">
        <div class="topbar-row">
            <div class="greet">
                <?php if ($k['foto_profil']): ?>
                    <img src="../uploads/profil/<?= $k['foto_profil'] ?>" alt="foto">
                <?php else: ?>
                    <div class="ph">👤</div>
                <?php endif; ?>
                <div>
                    <h2>👋 Halo, <?= htmlspecialchars($k['nama']) ?>!</h2>
                    <p>🏢 <?= htmlspecialchars($k['dept_nama']) ?> · Karyawan PT. Induro</p>
                </div>
            </div>
            <div class="top-icons">
                <a href="status.php">🔔<?php if ($pesanan_aktif > 0): ?><span class="dot"></span><?php endif; ?></a>
            </div>
        </div>
        <form action="katalog.php" method="GET" class="searchbar">
            <span>🔍</span>
            <input type="text" name="cari" placeholder="Cari barang di Warung Koperasi...">
            <a href="katalog.php" class="cam" style="text-decoration:none;">📷</a>
        </form>
    </div>

    <!-- TABS -->
    <div class="tabs">
        <a href="katalog.php" class="tab active">🛍️ Semua</a>
        <?php if ($kategori_list && $kategori_list->num_rows > 0): ?>
            <?php while($kat = $kategori_list->fetch_assoc()): ?>
            <a href="katalog.php?kategori=<?= urlencode($kat['kategori']) ?>" class="tab"><?= htmlspecialchars($kat['kategori']) ?></a>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

    <!-- BANNER -->
    <div class="banner">
        <div class="slide">
            <h3>Belanja Koperasi, Potong Gaji!</h3>
            <p>Bayar nanti otomatis dari gaji bulanan. Tanpa ribet.</p>
            <a href="katalog.php" class="cta">Mulai Belanja</a>
            <span class="emoji-bg">🛒</span>
        </div>
        <div class="slide">
            <h3>Limit Belanja Periode Ini</h3>
            <p>Periode <?= date('d/m/Y', strtotime($pm)) ?> - <?= date('d/m/Y', strtotime($ps)) ?></p>
            <a href="riwayat.php" class="cta">Lihat Riwayat</a>
            <span class="emoji-bg">💳</span>
        </div>
    </div>

    <!-- KARTU SALDO -->
    <div class="balance animate-on-scroll">
        <div class="balance-head">
            <span class="lbl">💰 Sisa Limit Belanja</span>
            <span class="periode">Periode berjalan</span>
        </div>
        <div class="angka counter" data-target="<?= (int)$sisa ?>">Rp 0</div>
        <div class="sisa">Terpakai Rp <?= number_format($belanja_periode, 0, ',', '.') ?> dari Rp <?= number_format($limit, 0, ',', '.') ?></div>
        <div class="bar">
            <div class="bar-fill <?= $persen_pakai >= 90 ? 'danger' : ($persen_pakai >= 70 ? 'warn' : 'ok') ?>" style="width:<?= $persen_pakai ?>%"></div>
        </div>
        <div class="bar-label"><span>0%</span><span><?= $persen_pakai ?>% terpakai</span><span>100%</span></div>
    </div>

    <!-- QUICK ACTIONS -->
    <div class="quick">
        <a href="katalog.php" class="animate-on-scroll"><span class="ic b1">🛒</span>Belanja</a>
        <a href="status.php" class="animate-on-scroll"><span class="ic b2">⏳</span>Status<?= $pesanan_aktif > 0 ? '<span class="badge-num">'.$pesanan_aktif.'</span>' : '' ?></a>
        <a href="riwayat.php" class="animate-on-scroll"><span class="ic b3">📋</span>Riwayat</a>
        <a href="profil.php" class="animate-on-scroll"><span class="ic b4">👤</span>Profil</a>
    </div>

    <!-- KATEGORI -->
    <?php if ($kategori_list && $kategori_list->num_rows > 0): ?>
    <div class="section">
        <h3>🧺 Kategori Belanja</h3>
        <a href="katalog.php">Lihat Semua</a>
    </div>
    <div class="cat-scroll">
        <?php $emos = ['🍜','🧴','🥤','🍫','🧻','🍚','☕','🍪']; $i = 0; ?>
        <?php while($kat = $kategori_list->fetch_assoc()): ?>
        <a class="cat-card animate-on-scroll" href="katalog.php?kategori=<?= urlencode($kat['kategori']) ?>">
            <span class="em"><?= $emos[$i % count($emos)] ?></span>
            <?= htmlspecialchars($kat['kategori']) ?>
        </a>
        <?php $i++; endwhile; ?>
    </div>
    <?php endif; ?>

    <!-- BARANG POPULER -->
    <div class="section">
        <h3>🔥 Barang Populer</h3>
        <a href="katalog.php">Lihat Semua</a>
    </div>
    <div class="products">
        <?php if ($populer && $populer->num_rows > 0): ?>
            <?php while($b = $populer->fetch_assoc()): ?>
            <a class="prod animate-on-scroll" href="katalog.php?id=<?= $b['id'] ?>">
                <div class="prod-img-wrap">
                    <?php if (!empty($b['foto'])): ?>
                        <img class="prod-img" src="../uploads/barang/<?= $b['foto'] ?>" alt="<?= htmlspecialchars($b['nama']) ?>">
                    <?php else: ?>
                        <div class="prod-img">📦</div>
                    <?php endif; ?>
                </div>
                <div class="prod-body">
                    <div class="nm"><?= htmlspecialchars($b['nama']) ?></div>
                    <div class="stok">Stok: <?= $b['stok'] ?> · Terjual: <?= $b['terjual'] ?></div>
                    <div class="pr">Rp <?= number_format($b['harga_jual'], 0, ',', '.') ?></div>
                </div>
                <button class="prod-add ripple" onclick="event.preventDefault(); location.href='keranjang.php?add=<?= $b['id'] ?>';">+ Keranjang</button>
            </a>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty" style="grid-column:1/-1;">Belum ada barang. Jadilah pembeli pertama! 🎉</div>
        <?php endif; ?>
    </div>

    <!-- TRANSAKSI TERBARU -->
    <div class="section">
        <h3>🕐 Transaksi Terbaru</h3>
        <a href="riwayat.php">Lihat Semua</a>
    </div>
    <?php if ($terbaru->num_rows > 0): ?>
        <?php while($t = $terbaru->fetch_assoc()): ?>
        <a class="order-card animate-on-scroll" href="status.php?id=<?= $t['id'] ?>">
            <div>
                <div class="no"><?= $t['no_pesanan'] ?></div>
                <div class="tgl"><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></div>
            </div>
            <div class="kanan">
                <div class="tot">Rp <?= number_format($t['total'], 0, ',', '.') ?></div>
                <span class="badge <?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span>
            </div>
        </a>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty">Belum ada transaksi. <a href="katalog.php" style="color:#1a73e8;">Mulai belanja →</a></div>
    <?php endif; ?>

</div>

<?php $active = 'beranda'; include '../partials/bottom-nav.php'; ?>
<?php include '../partials/chatbot.php'; ?>

<script>
// ===== MICRO ANIMATIONS JS =====

// 1. Intersection Observer untuk fade-in on scroll
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, idx) => {
        if (entry.isIntersecting) {
            setTimeout(() => entry.target.classList.add('visible'), idx * 80);
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.1, rootMargin: '0px 0px -30px 0px' });

document.querySelectorAll('.animate-on-scroll').forEach(el => observer.observe(el));

// 2. Counter Animation untuk Sisa Limit
function animateCounter(el, target, duration = 1200) {
    const start = performance.now();
    function update(now) {
        const elapsed = now - start;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        const current = Math.floor(eased * target);
        el.textContent = 'Rp ' + current.toLocaleString('id-ID');
        if (progress < 1) requestAnimationFrame(update);
    }
    requestAnimationFrame(update);
}

const counterEl = document.querySelector('.counter');
if (counterEl) {
    const target = parseInt(counterEl.dataset.target) || 0;
    const counterObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounter(entry.target, target);
                counterObserver.unobserve(entry.target);
            }
        });
    });
    counterObserver.observe(counterEl);
}

// 3. Ripple Effect untuk Buttons
document.querySelectorAll('.ripple, .prod-add').forEach(btn => {
    btn.addEventListener('click', function(e) {
        const ripple = document.createElement('span');
        const rect = this.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        ripple.style.cssText = `position:absolute;border-radius:50%;background:rgba(255,255,255,0.5);width:${size}px;height:${size}px;left:${e.clientX-rect.left-size/2}px;top:${e.clientY-rect.top-size/2}px;transform:scale(0);animation:ripple-anim .6s linear;pointer-events:none;`;
        this.style.position = 'relative';
        this.appendChild(ripple);
        setTimeout(() => ripple.remove(), 600);
    });
});

// Tambah keyframes ripple dinamis
const style = document.createElement('style');
style.textContent = '@keyframes ripple-anim{to{transform:scale(4);opacity:0;}}';
document.head.appendChild(style);

// 4. Toast Notification (bisa dipanggil dari mana saja)
window.showToast = function(message, type = 'success') {
    const toast = document.createElement('div');
    toast.style.cssText = `position:fixed;bottom:90px;left:50%;transform:translateX(-50%);background:${type==='success'?'#16a34a':'#ef4444'};color:#fff;padding:12px 20px;border-radius:12px;font-size:13px;font-weight:600;box-shadow:0 8px 24px rgba(0,0,0,0.2);z-index:9999;animation:toastIn .4s ease;`;
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => {
        toast.style.animation = 'toastOut .4s ease forwards';
        setTimeout(() => toast.remove(), 400);
    }, 2500);
};

const toastStyle = document.createElement('style');
toastStyle.textContent = '@keyframes toastIn{from{opacity:0;transform:translate(-50%,30px);}to{opacity:1;transform:translate(-50%,0);}}@keyframes toastOut{to{opacity:0;transform:translate(-50%,30px);}}';
document.head.appendChild(toastStyle);

// 5. Welcome Toast
setTimeout(() => {
    showToast(`👋 Halo, <?= htmlspecialchars($k['nama'], JSON_HEX_APOS | JSON_HEX_QUOT) ?>!`, 'success');
}, 800);
</script>
</body>
</html>