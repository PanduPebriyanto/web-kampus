<?php $active_page = isset($active) ? $active : ''; ?>
<style>
/* ============ BOTTOM NAV (HP: full lebar) ============ */
.bottom-nav {
    position: fixed; bottom: 0; left: 0; right: 0; height: 65px;
    background: #ffffff; display: flex; justify-content: space-around;
    align-items: center; box-shadow: 0 -2px 10px rgba(0,0,0,0.05);
    z-index: 1000; border-top: 1px solid #f0f0f0;
}
.nav-item {
    display: flex; flex-direction: column; align-items: center;
    text-decoration: none; color: #94a3b8; font-size: 11px;
    font-weight: 600; width: 20%;
}
.nav-item .icon { font-size: 22px; margin-bottom: 4px; }
.nav-item.active { color: #1a73e8; }
.nav-item.center-btn .icon {
    background: #1a73e8; color: #fff; width: 45px; height: 45px;
    border-radius: 50%; display: flex; align-items: center;
    justify-content: center; margin-top: -25px;
    box-shadow: 0 4px 10px rgba(26,115,232,0.3); font-size: 20px;
}

/* ============ TABLET (768–1023px) ============ */
@media (min-width: 768px) and (max-width: 1023px) {
    .app { max-width: 760px !important; }
    .products { grid-template-columns: repeat(3, 1fr) !important; }
    .bottom-nav { left: 50%; right: auto; transform: translateX(-50%); width: 760px; border-radius: 16px 16px 0 0; }
}

/* ============ DESKTOP (>=1024px): FULL LAYAR ============ */
@media (min-width: 1024px) {
    body { background: #f5f7fa; }
    .app {
        max-width: 100% !important;   /* ← kunci full layar */
        box-shadow: none !important;
        padding-bottom: 90px !important;
    }

    /* Topbar / header */
    .topbar, .hdr { padding-left: 40px !important; padding-right: 40px !important; border-radius: 0 !important; }
    .topbar h1, .topbar h2, .hdr h1 { font-size: 20px !important; }
    .searchbar input { font-size: 14px !important; }

    /* Grid produk: adaptif 4-8 kolom */
    .products {
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)) !important;
        gap: 18px !important;
        padding-left: 40px !important; padding-right: 40px !important;
    }
    .prod-img { height: 160px !important; }
    .prod-body .nm { font-size: 14px !important; }
    .prod-body .pr { font-size: 15px !important; }

    /* Quick action */
    .quick { margin-left: 40px !important; margin-right: 40px !important; gap: 16px !important; }
    .quick a { padding: 20px 10px !important; font-size: 12px !important; }
    .quick .ic { width: 52px !important; height: 52px !important; font-size: 24px !important; }

    /* Kartu dashboard */
    .balance, .banner { margin-left: 40px !important; margin-right: 40px !important; }
    .balance .angka { font-size: 30px !important; }
    .slide { min-width: calc(100% - 80px) !important; padding: 26px !important; }
    .slide h3 { font-size: 22px !important; }
    .section { margin-left: 40px !important; margin-right: 40px !important; }
    .cat-scroll { padding-left: 40px !important; padding-right: 40px !important; }
    .cat-card { min-width: 140px !important; padding: 18px 12px !important; font-size: 12px !important; }
    .cat-card .em { font-size: 32px !important; }

    /* List transaksi (dashboard & riwayat) */
    .order-card, .tx { margin-left: 40px !important; margin-right: 40px !important; }
    .order-card { padding: 16px !important; }

    /* Keranjang */
    .item, .summary, .limit-card { margin-left: 40px !important; margin-right: 40px !important; }
    .btn-update, .btn-checkout { width: calc(100% - 80px) !important; margin-left: 40px !important; }

    /* Status */
    .status-card, .timeline, .items-card, .total-card { margin-left: 40px !important; margin-right: 40px !important; }

    /* Profil */
    .card { margin-left: 40px !important; margin-right: 40px !important; }

    /* Filter riwayat */
    .pills, .filter-row { padding-left: 40px !important; padding-right: 40px !important; }

    /* Bottom nav: full lebar layar */
    .bottom-nav { width: 100% !important; left: 0 !important; right: 0 !important; transform: none !important; border-radius: 0 !important; }
}
</style>
<div class="bottom-nav">
    <a href="dashboard.php" class="nav-item <?= $active_page=='beranda'?'active':'' ?>">
        <span class="icon">🏠</span>Beranda
    </a>
    <a href="katalog.php" class="nav-item <?= $active_page=='belanja'?'active':'' ?>">
        <span class="icon">🛒</span>Belanja
    </a>
    <a href="keranjang.php" class="nav-item center-btn <?= $active_page=='keranjang'?'active':'' ?>">
        <span class="icon">🧺</span>
    </a>
    <a href="riwayat.php" class="nav-item <?= $active_page=='transaksi'?'active':'' ?>">
        <span class="icon">📋</span>Transaksi
    </a>
    <a href="profil.php" class="nav-item <?= $active_page=='akun'?'active':'' ?>">
        <span class="icon">👤</span>Akun
    </a>
</div>