<?php
session_start();
include '../config/database.php';
include '../auth/check-session.php';
check_karyawan_session();
$k = get_karyawan_data($conn);

// ===== INISIALISASI KERANJANG =====
if (!isset($_SESSION['keranjang'])) $_SESSION['keranjang'] = [];
$jumlah_keranjang = array_sum($_SESSION['keranjang']);

// ===== HANDLER AJAX: SIMPAN KE KERANJANG =====
if (($_GET['ajax'] ?? '') === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $id  = (int)($_POST['id'] ?? 0);
    $qty = (int)($_POST['qty'] ?? 1);
    if ($qty < 1) $qty = 1;

    $b = $conn->query("SELECT id, nama, stok FROM barang WHERE id = $id")->fetch_assoc();
    if (!$b) {
        echo json_encode(['success' => false, 'message' => 'Barang tidak ditemukan']);
        exit();
    }
    if ($b['stok'] <= 0) {
        echo json_encode(['success' => false, 'message' => 'Stok ' . $b['nama'] . ' habis']);
        exit();
    }
    $sedang = $_SESSION['keranjang'][$id] ?? 0;
    if ($sedang + $qty > (int)$b['stok']) {
        echo json_encode(['success' => false, 'message' => 'Melebihi stok (' . $b['stok'] . ')']);
        exit();
    }
    $_SESSION['keranjang'][$id] = $sedang + $qty;
    echo json_encode([
        'success' => true,
        'message' => $b['nama'] . ' ditambahkan ke keranjang',
        'jumlah'  => array_sum($_SESSION['keranjang'])
    ]);
    exit();
}

// ===== FILTER & DATA =====
$cari = trim($_GET['cari'] ?? '');
$kategori = trim($_GET['kategori'] ?? '');
$where = ["b.stok > 0"];
if ($cari !== '') {
    $c = $conn->real_escape_string($cari);
    $where[] = "(b.nama LIKE '%$c%' OR b.kode_barang LIKE '%$c%')";
}
if ($kategori !== '') {
    $kat = $conn->real_escape_string($kategori);
    $where[] = "b.kategori = '$kat'";
}
$where_sql = implode(' AND ', $where);

$kol_harga = $conn->query("SHOW COLUMNS FROM barang LIKE 'harga_jual'")->num_rows > 0 ? 'harga_jual' : 'harga';
$kol_foto  = $conn->query("SHOW COLUMNS FROM barang LIKE 'foto'")->num_rows > 0 ? 'foto' : 'gambar';

$barang_list = $conn->query("SELECT b.*, b.$kol_foto as foto_final, b.$kol_harga as harga_final FROM barang b WHERE $where_sql ORDER BY b.nama");
$kategori_list = $conn->query("SHOW COLUMNS FROM barang LIKE 'kategori'")->num_rows > 0
    ? $conn->query("SELECT DISTINCT kategori FROM barang WHERE kategori IS NOT NULL AND kategori != '' ORDER BY kategori")
    : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Katalog Belanja</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; -webkit-tap-highlight-color:transparent; }
body { background:#e2e8f0; }
.app { max-width:520px; margin:0 auto; min-height:100vh; background:#f5f7fa; padding-bottom:80px; box-shadow:0 0 40px rgba(0,0,0,0.08); }
@media (max-width:767px){ body{background:#f5f7fa;} .app{box-shadow:none;} }

/* ===== TOPBAR ===== */
.topbar { background:linear-gradient(135deg,#1a73e8,#0d47a1); color:#fff; padding:16px; border-radius:0 0 22px 22px; position:relative; overflow:hidden; }
.topbar::before { content:''; position:absolute; inset:0; background-image:radial-gradient(circle, rgba(255,255,255,0.08) 1px, transparent 1px); background-size:20px 20px; pointer-events:none; }
.topbar h1 { font-size:19px; font-weight:700; margin-bottom:12px; position:relative; z-index:2; animation:slideInLeft .5s ease; }
@keyframes slideInLeft { from{opacity:0;transform:translateX(-20px);} to{opacity:1;transform:translateX(0);} }
.search-row { display:flex; align-items:center; gap:10px; position:relative; z-index:2; }
.searchbar { flex:1; display:flex; align-items:center; gap:8px; background:#fff; border-radius:24px; padding:11px 16px; box-shadow:0 2px 8px rgba(0,0,0,0.12); transition:all .3s; }
.searchbar:focus-within { box-shadow:0 4px 16px rgba(26,115,232,0.4); transform:translateY(-2px); }
.searchbar input { border:none; outline:none; flex:1; font-size:13px; color:#333; background:transparent; }
.top-icons { display:flex; gap:12px; font-size:20px; }
.top-icons a { color:#fff; text-decoration:none; position:relative; transition:transform .3s; }
.top-icons a:hover { transform:scale(1.2) rotate(-10deg); }
.cart-badge { position:absolute; top:-6px; right:-8px; min-width:18px; height:18px; padding:0 4px; background:#ff5252; color:#fff; font-size:10px; font-weight:700; border-radius:10px; display:flex; align-items:center; justify-content:center; border:2px solid #1a73e8; }
.cart-badge.bump { animation:bump .4s ease; }
@keyframes bump { 0%{transform:scale(1);} 50%{transform:scale(1.5);} 100%{transform:scale(1);} }

/* ===== TABS ===== */
.tabs { display:flex; gap:8px; overflow-x:auto; padding:14px 16px 4px; scrollbar-width:none; }
.tabs::-webkit-scrollbar { display:none; }
.tab { padding:8px 16px; border-radius:20px; background:#fff; color:#555; font-size:12px; font-weight:600; white-space:nowrap; text-decoration:none; border:1px solid #e5e7eb; transition:all .3s cubic-bezier(.4,0,.2,1); }
.tab:hover { transform:translateY(-2px); box-shadow:0 4px 12px rgba(0,0,0,0.08); }
.tab.active { background:#1a73e8; color:#fff; border-color:#1a73e8; box-shadow:0 4px 12px rgba(26,115,232,0.3); }

/* ===== SECTION ===== */
.section { margin:20px 16px 8px; display:flex; justify-content:space-between; align-items:center; }
.section h3 { font-size:15px; color:#0f172a; font-weight:700; }

/* ===== PRODUK GRID ===== */
.products { display:grid; grid-template-columns:repeat(2,1fr); gap:12px; padding:4px 16px 16px; }
.prod { background:#fff; border-radius:14px; overflow:hidden; box-shadow:0 1px 6px rgba(0,0,0,0.06); display:flex; flex-direction:column; transition:all .4s cubic-bezier(.4,0,.2,1); opacity:0; transform:translateY(20px); }
.prod.visible { opacity:1; transform:translateY(0); }
.prod:hover { transform:translateY(-6px); box-shadow:0 12px 24px rgba(0,0,0,0.12); }
.prod-img-wrap { overflow:hidden; position:relative; }
.prod-img { width:100%; height:120px; object-fit:cover; background:#f1f5f9; display:flex; align-items:center; justify-content:center; font-size:40px; transition:transform .5s ease; }
.prod:hover .prod-img { transform:scale(1.1); }
.prod-body { padding:10px; flex:1; display:flex; flex-direction:column; }
.prod-body .nm { font-size:12.5px; font-weight:700; margin-bottom:3px; line-height:1.3; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; color:#111; }
.prod-body .stok { font-size:10px; color:#94a3b8; margin-top:2px; transition:color .3s; }
.prod:hover .prod-body .stok { color:#64748b; }
.prod-body .pr { font-size:13px; color:#f57c00; font-weight:800; margin-top:auto; transition:all .3s; }
.prod:hover .prod-body .pr { color:#d84315; transform:scale(1.05); transform-origin:left; }
.prod-add { margin:0 10px 10px; background:#e3f2fd; color:#1a73e8; border:none; border-radius:8px; padding:9px; font-size:11px; font-weight:700; cursor:pointer; transition:all .3s; position:relative; overflow:hidden; }
.prod-add:hover:not(:disabled) { background:#1a73e8; color:#fff; transform:translateY(-2px); box-shadow:0 4px 12px rgba(26,115,232,0.35); }
.prod-add:active:not(:disabled) { transform:scale(.95); }
.prod-add:disabled { background:#f1f5f9; color:#94a3b8; cursor:wait; }
.prod-add.success { background:#16a34a; color:#fff; }
.prod-add.error { background:#ef4444; color:#fff; }

/* ===== EMPTY STATE ===== */
.empty { text-align:center; color:#94a3b8; padding:40px 20px; animation:fadeIn .6s ease; }
.empty .em-icon { font-size:48px; margin-bottom:12px; animation:float 3s ease-in-out infinite; }
@keyframes float { 0%,100%{transform:translateY(0);} 50%{transform:translateY(-8px);} }
@keyframes fadeIn { from{opacity:0;} to{opacity:1;} }

/* ===== TOAST ===== */
.toast-wrap { position:fixed; bottom:80px; left:50%; transform:translateX(-50%); z-index:3000; display:flex; flex-direction:column; gap:8px; width:90%; max-width:420px; pointer-events:none; }
.toast { background:#0f172a; color:#fff; padding:12px 16px; border-radius:12px; font-size:13px; box-shadow:0 6px 20px rgba(0,0,0,0.25); display:flex; align-items:center; gap:10px; animation:toastIn .4s cubic-bezier(.4,0,.2,1); pointer-events:auto; }
.toast.ok { background:linear-gradient(135deg,#16a34a,#15803d); }
.toast.err { background:linear-gradient(135deg,#ef4444,#dc2626); }
.toast .em { font-size:18px; }
@keyframes toastIn { from{opacity:0;transform:translateY(30px) scale(.9);} to{opacity:1;transform:translateY(0) scale(1);} }
.toast.hide { animation:toastOut .3s ease forwards; }
@keyframes toastOut { to{opacity:0;transform:translateY(30px) scale(.9);} }

/* ===== RIPPLE ===== */
.ripple-effect { position:absolute; border-radius:50%; background:rgba(255,255,255,0.5); transform:scale(0); animation:rippleAnim .6s linear; pointer-events:none; }
@keyframes rippleAnim { to{transform:scale(4);opacity:0;} }

/* ===== RESPONSIVE ===== */
@media (min-width: 1024px) {
    .app { max-width:1200px !important; padding-bottom:90px !important; box-shadow:0 0 60px rgba(0,0,0,0.12) !important; }
    .topbar { padding:20px 28px !important; border-radius:0 !important; }
    .topbar h1 { font-size:22px !important; }
    .products { grid-template-columns:repeat(4,1fr) !important; gap:16px !important; padding:4px 28px 20px !important; }
    .prod-img { height:160px !important; }
    .prod-body .nm { font-size:14px !important; }
    .prod-body .pr { font-size:15px !important; }
    .section { margin:22px 28px 8px !important; }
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
        <h1>🛒 Katalog Belanja</h1>
        <div class="search-row">
            <form action="katalog.php" method="GET" class="searchbar">
                <span>🔍</span>
                <input type="text" name="cari" value="<?= htmlspecialchars($cari) ?>" placeholder="Cari barang...">
            </form>
            <div class="top-icons">
                <a href="riwayat.php" title="Riwayat">📋</a>
                <a href="keranjang.php" id="cartLink" title="Keranjang">🛒
                    <span class="cart-badge" id="cartBadge" <?= $jumlah_keranjang ? '' : 'style="display:none"' ?>><?= $jumlah_keranjang ?></span>
                </a>
            </div>
        </div>
    </div>

    <!-- TABS KATEGORI -->
    <div class="tabs">
        <a href="katalog.php" class="tab <?= $kategori==''?'active':'' ?>">🛍️ Semua</a>
        <?php if ($kategori_list && $kategori_list->num_rows > 0): ?>
            <?php while($kat = $kategori_list->fetch_assoc()): ?>
            <a href="katalog.php?kategori=<?= urlencode($kat['kategori']) ?>" class="tab <?= $kategori==$kat['kategori']?'active':'' ?>"><?= htmlspecialchars($kat['kategori']) ?></a>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

    <!-- SECTION HEADER -->
    <div class="section">
        <h3>📦 Barang Tersedia (<?= $barang_list->num_rows ?>)</h3>
    </div>

    <!-- PRODUK -->
    <?php if ($barang_list->num_rows > 0): ?>
    <div class="products">
        <?php while($b = $barang_list->fetch_assoc()): ?>
        <div class="prod">
            <div class="prod-img-wrap">
                <?php if (!empty($b['foto_final'])): ?>
                    <img class="prod-img" src="../uploads/barang/<?= $b['foto_final'] ?>" alt="<?= htmlspecialchars($b['nama']) ?>" loading="lazy">
                <?php else: ?>
                    <div class="prod-img">📦</div>
                <?php endif; ?>
            </div>
            <div class="prod-body">
                <div class="nm"><?= htmlspecialchars($b['nama']) ?></div>
                <div class="stok">Stok: <?= $b['stok'] ?></div>
                <div class="pr">Rp <?= number_format($b['harga_final'], 0, ',', '.') ?></div>
            </div>
            <button class="prod-add"
                    data-id="<?= $b['id'] ?>"
                    data-nama="<?= htmlspecialchars($b['nama'], ENT_QUOTES) ?>"
                    onclick="addToCart(this)">+ Keranjang</button>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="empty">
        <div class="em-icon">🔍</div>
        Tidak ada barang yang ditemukan.
    </div>
    <?php endif; ?>

</div>

<!-- TOAST CONTAINER -->
<div class="toast-wrap" id="toastWrap"></div>

<?php $active = 'belanja'; include '../partials/bottom-nav.php'; ?>

<script>
const badge = document.getElementById('cartBadge');

// ===== TOAST NOTIFICATION =====
function tampilkanToast(type, text) {
    const wrap = document.getElementById('toastWrap');
    const t = document.createElement('div');
    t.className = 'toast ' + type;
    t.innerHTML = '<span class="em">' + (type==='ok'?'✅':'⚠️') + '</span><span>' + text + '</span>';
    wrap.appendChild(t);
    setTimeout(() => { t.classList.add('hide'); setTimeout(()=>t.remove(), 300); }, 2200);
}

// ===== UPDATE BADGE DENGAN ANIMASI =====
function updateBadge(jumlah) {
    badge.textContent = jumlah;
    badge.style.display = jumlah > 0 ? 'flex' : 'none';
    badge.classList.remove('bump');
    void badge.offsetWidth;
    badge.classList.add('bump');
}

// ===== RIPPLE EFFECT =====
function createRipple(e, element) {
    const ripple = document.createElement('span');
    const rect = element.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height);
    ripple.className = 'ripple-effect';
    ripple.style.width = ripple.style.height = size + 'px';
    ripple.style.left = (e.clientX - rect.left - size/2) + 'px';
    ripple.style.top = (e.clientY - rect.top - size/2) + 'px';
    element.appendChild(ripple);
    setTimeout(() => ripple.remove(), 600);
}

// ===== ADD TO CART =====
function addToCart(btn) {
    const id = btn.dataset.id;
    const nama = btn.dataset.nama;
    const original = btn.textContent;
    
    btn.disabled = true;
    btn.textContent = '⏳ Menyimpan...';

    const body = new URLSearchParams();
    body.append('id', id);
    body.append('qty', 1);

    fetch('katalog.php?ajax=add', { method: 'POST', body: body })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                tampilkanToast('ok', data.message);
                updateBadge(data.jumlah);
                btn.classList.add('success');
                btn.textContent = '✓ Ditambahkan';
                setTimeout(() => {
                    btn.classList.remove('success');
                    btn.textContent = original;
                }, 1500);
            } else {
                tampilkanToast('err', data.message);
                btn.classList.add('error');
                btn.textContent = '✗ Gagal';
                setTimeout(() => {
                    btn.classList.remove('error');
                    btn.textContent = original;
                }, 1500);
            }
        })
        .catch(() => tampilkanToast('err', 'Koneksi gagal, coba lagi'))
        .finally(() => { btn.disabled = false; });
}

// ===== INTERSECTION OBSERVER (FADE-IN ON SCROLL) =====
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, idx) => {
        if (entry.isIntersecting) {
            setTimeout(() => entry.target.classList.add('visible'), idx * 60);
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.05, rootMargin: '0px 0px -30px 0px' });

document.querySelectorAll('.prod').forEach(el => observer.observe(el));

// ===== RIPPLE ON BUTTONS =====
document.querySelectorAll('.prod-add').forEach(btn => {
    btn.addEventListener('click', function(e) {
        createRipple(e, this);
    });
});

// ===== TAB CLICK ANIMATION =====
document.querySelectorAll('.tab').forEach(tab => {
    tab.addEventListener('click', function(e) {
        this.style.transform = 'scale(0.95)';
        setTimeout(() => { this.style.transform = ''; }, 150);
    });
});

// ===== SEARCHBAR FOCUS EFFECT =====
const searchInput = document.querySelector('.searchbar input');
if (searchInput) {
    searchInput.addEventListener('focus', function() {
        this.parentElement.style.transform = 'translateY(-2px)';
    });
    searchInput.addEventListener('blur', function() {
        this.parentElement.style.transform = '';
    });
}

// ===== WELCOME TOAST (jika ada query param) =====
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('added')) {
    setTimeout(() => tampilkanToast('ok', 'Barang ditambahkan ke keranjang!'), 500);
}
</script>
</body>
</html>