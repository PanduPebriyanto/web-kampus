<?php
session_start();
include '../config/database.php';
include '../auth/check-session.php';
check_karyawan_session();
$k = get_karyawan_data($conn);

if (!isset($_SESSION['keranjang'])) $_SESSION['keranjang'] = [];

// ===== HANDLER AJAX =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'update' && isset($_POST['qty'])) {
        $qty = (int)$_POST['qty'];
        if ($qty <= 0) {
            unset($_SESSION['keranjang'][$id]);
        } else {
            $b = $conn->query("SELECT stok FROM barang WHERE id=$id")->fetch_assoc();
            if ($b && $qty <= (int)$b['stok']) {
                $_SESSION['keranjang'][$id] = $qty;
            }
        }
        echo json_encode(['success' => true, 'jumlah' => array_sum($_SESSION['keranjang'])]);
        exit();
    }

    if ($action === 'remove') {
        unset($_SESSION['keranjang'][$id]);
        echo json_encode(['success' => true, 'jumlah' => array_sum($_SESSION['keranjang'])]);
        exit();
    }

    if ($action === 'clear') {
        $_SESSION['keranjang'] = [];
        echo json_encode(['success' => true, 'jumlah' => 0]);
        exit();
    }

    if ($action === 'checkout') {
        if (empty($_SESSION['keranjang'])) {
            echo json_encode(['success' => false, 'message' => 'Keranjang kosong']);
            exit();
        }

        $ids = implode(',', array_keys($_SESSION['keranjang']));
        $barang_list = $conn->query("SELECT * FROM barang WHERE id IN ($ids)");
        $total = 0;
        $items = [];

        while ($b = $barang_list->fetch_assoc()) {
            $qty = $_SESSION['keranjang'][$b['id']];
            $harga = $b['harga_jual'] ?? $b['harga'] ?? 0;
            $subtotal = $harga * $qty;
            $total += $subtotal;
            $items[] = ['id' => $b['id'], 'qty' => $qty, 'subtotal' => $subtotal];

            // Kurangi stok
            $conn->query("UPDATE barang SET stok = stok - $qty WHERE id = {$b['id']}");
        }

        // Buat transaksi
        $no_pesanan = 'TRX-' . date('YmdHis');
        $stmt = $conn->prepare("INSERT INTO transaksi (no_pesanan, karyawan_id, total, status, created_at) VALUES (?, ?, ?, 'baru', NOW())");
        $stmt->bind_param("sid", $no_pesanan, $k['id'], $total);
        $stmt->execute();
        $transaksi_id = $conn->insert_id;

        // Simpan detail
        foreach ($items as $item) {
            $stmt = $conn->prepare("INSERT INTO detail_transaksi (transaksi_id, barang_id, jumlah, subtotal) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiid", $transaksi_id, $item['id'], $item['qty'], $item['subtotal']);
            $stmt->execute();
        }

        $_SESSION['keranjang'] = [];
        echo json_encode(['success' => true, 'message' => 'Pesanan berhasil dibuat', 'no_pesanan' => $no_pesanan]);
        exit();
    }
}

// Hitung total
$total = 0;
$items = [];
if (!empty($_SESSION['keranjang'])) {
    $ids = implode(',', array_keys($_SESSION['keranjang']));
    $barang_list = $conn->query("SELECT * FROM barang WHERE id IN ($ids)");
    while ($b = $barang_list->fetch_assoc()) {
        $qty = $_SESSION['keranjang'][$b['id']];
        $harga = $b['harga_jual'] ?? $b['harga'] ?? 0;
        $subtotal = $harga * $qty;
        $total += $subtotal;
        $items[] = array_merge($b, ['qty' => $qty, 'subtotal' => $subtotal]);
    }
}

$jumlah_keranjang = array_sum($_SESSION['keranjang']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Keranjang Belanja</title>
<link rel="stylesheet" href="../assets/css/micro-animations.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; -webkit-tap-highlight-color:transparent; }
body { background:#e2e8f0; }
.app { max-width:520px; margin:0 auto; min-height:100vh; background:#f5f7fa; padding-bottom:100px; box-shadow:0 0 40px rgba(0,0,0,0.08); }
@media (max-width:767px){ body{background:#f5f7fa;} .app{box-shadow:none;} }
@media (min-width:1024px){ .app{max-width:1200px !important; padding-bottom:120px !important; box-shadow:0 0 60px rgba(0,0,0,0.12) !important;} }

.topbar { background:linear-gradient(135deg,#1a73e8,#0d47a1); color:#fff; padding:16px; border-radius:0 0 22px 22px; position:relative; z-index:10; }
.topbar h1 { font-size:19px; font-weight:700; }
.topbar-row { display:flex; justify-content:space-between; align-items:center; }
.top-icons a { color:#fff; text-decoration:none; font-size:20px; margin-left:12px; }

.cart-items { padding:16px; }
.cart-item { background:#fff; border-radius:14px; padding:14px; margin-bottom:12px; display:flex; gap:12px; box-shadow:0 1px 5px rgba(0,0,0,0.06); transition:all .3s; position:relative; z-index:5; }
.cart-item:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(0,0,0,0.1); }
.cart-item img { width:70px; height:70px; border-radius:10px; object-fit:cover; background:#f1f5f9; }
.cart-item .info { flex:1; }
.cart-item .nama { font-size:14px; font-weight:700; color:#0f172a; margin-bottom:4px; }
.cart-item .harga { font-size:13px; color:#f57c00; font-weight:800; }
.cart-item .qty-control { display:flex; align-items:center; gap:8px; margin-top:8px; }
.qty-btn { width:32px; height:32px; border:none; border-radius:8px; background:#e3f2fd; color:#1a73e8; font-size:18px; font-weight:700; cursor:pointer; transition:all .2s; display:flex; align-items:center; justify-content:center; }
.qty-btn:hover { background:#1a73e8; color:#fff; transform:scale(1.1); }
.qty-btn:active { transform:scale(0.95); }
.qty-btn:disabled { background:#f1f5f9; color:#94a3b8; cursor:not-allowed; }
.qty { font-size:16px; font-weight:700; min-width:30px; text-align:center; }
.remove-btn { color:#ef4444; background:none; border:none; font-size:12px; cursor:pointer; margin-left:auto; padding:6px 10px; border-radius:8px; transition:all .2s; display:flex; align-items:center; gap:4px; }
.remove-btn:hover { background:#fdecea; transform:scale(1.05); }
.remove-btn:active { transform:scale(0.95); }

.cart-summary { background:#fff; border-radius:14px; padding:16px; margin:0 16px 16px; box-shadow:0 1px 5px rgba(0,0,0,0.06); position:relative; z-index:5; }
.cart-summary .row { display:flex; justify-content:space-between; margin-bottom:8px; font-size:14px; }
.cart-summary .total { font-size:18px; font-weight:800; color:#0f172a; border-top:1px solid #e5e7eb; padding-top:12px; margin-top:12px; }

.checkout-btn { width:calc(100% - 32px); margin:0 16px 16px; padding:16px; background:linear-gradient(135deg,#16a34a,#15803d); color:#fff; border:none; border-radius:12px; font-size:16px; font-weight:700; cursor:pointer; box-shadow:0 4px 14px rgba(22,163,74,0.35); transition:all .3s; position:relative; z-index:5; }
.checkout-btn:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(22,163,74,0.5); }
.checkout-btn:active { transform:scale(0.98); }
.checkout-btn:disabled { background:#94a3b8; cursor:not-allowed; transform:none; }
.checkout-btn.loading { opacity:0.7; pointer-events:none; }

.empty-cart { text-align:center; padding:60px 20px; color:#94a3b8; }
.empty-cart .icon { font-size:64px; margin-bottom:16px; animation:float 3s ease-in-out infinite; }
@keyframes float { 0%,100%{transform:translateY(0);} 50%{transform:translateY(-10px);} }

.toast-wrap { position:fixed; bottom:100px; left:50%; transform:translateX(-50%); z-index:9999; display:flex; flex-direction:column; gap:8px; width:90%; max-width:420px; pointer-events:none; }
.toast { background:#0f172a; color:#fff; padding:12px 16px; border-radius:12px; font-size:13px; box-shadow:0 6px 20px rgba(0,0,0,0.25); display:flex; align-items:center; gap:10px; animation:toastIn .4s ease; pointer-events:auto; }
.toast.ok { background:linear-gradient(135deg,#16a34a,#15803d); }
.toast.err { background:linear-gradient(135deg,#ef4444,#dc2626); }
@keyframes toastIn { from{opacity:0;transform:translate(-50%,30px);} to{opacity:1;transform:translate(-50%,0);} }
.toast.hide { animation:toastOut .3s ease forwards; }
@keyframes toastOut { to{opacity:0;transform:translate(-50%,30px);} }

/* Loading overlay */
.loading-overlay { position:fixed; inset:0; background:rgba(10,22,40,0.8); backdrop-filter:blur(8px); display:none; align-items:center; justify-content:center; z-index:9998; }
.loading-overlay.show { display:flex; }
.loading-spinner { width:60px; height:60px; border:4px solid rgba(255,255,255,0.1); border-top-color:#06b6d4; border-radius:50%; animation:spin 1s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.loading-text { color:#fff; margin-top:16px; font-size:14px; }
</style>
</head>
<body>
<div class="app">
    <div class="topbar">
        <div class="topbar-row">
            <h1>🛒 Keranjang Belanja</h1>
            <div class="top-icons">
                <a href="katalog.php">🔙</a>
            </div>
        </div>
    </div>

    <?php if (empty($items)): ?>
    <div class="empty-cart">
        <div class="icon">🛒</div>
        <h3>Keranjang Kosong</h3>
        <p style="margin-top:8px;">Yuk mulai belanja!</p>
        <a href="katalog.php" style="display:inline-block;margin-top:16px;padding:12px 24px;background:#1a73e8;color:#fff;border-radius:10px;text-decoration:none;font-weight:700;">Mulai Belanja</a>
    </div>
    <?php else: ?>
    <div class="cart-items">
        <?php foreach ($items as $item): ?>
        <div class="cart-item">
            <?php if (!empty($item['foto'])): ?>
                <img src="../uploads/barang/<?= $item['foto'] ?>" alt="<?= htmlspecialchars($item['nama']) ?>">
            <?php else: ?>
                <div style="width:70px;height:70px;border-radius:10px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;font-size:32px;">📦</div>
            <?php endif; ?>
            <div class="info">
                <div class="nama"><?= htmlspecialchars($item['nama']) ?></div>
                <div class="harga">Rp <?= number_format($item['harga_jual'] ?? $item['harga'] ?? 0, 0, ',', '.') ?></div>
                <div class="qty-control">
                    <button class="qty-btn" onclick="updateQty(<?= $item['id'] ?>, <?= $item['qty'] - 1 ?>)" <?= $item['qty'] <= 1 ? 'disabled' : '' ?>>−</button>
                    <span class="qty"><?= $item['qty'] ?></span>
                    <button class="qty-btn" onclick="updateQty(<?= $item['id'] ?>, <?= $item['qty'] + 1 ?>)">+</button>
                    <button class="remove-btn" onclick="removeItem(<?= $item['id'] ?>)">🗑️ Hapus</button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="cart-summary">
        <div class="row"><span>Subtotal</span><span>Rp <?= number_format($total, 0, ',', '.') ?></span></div>
        <div class="row"><span>Biaya Admin</span><span>Rp 0</span></div>
        <div class="row total"><span>Total</span><span>Rp <?= number_format($total, 0, ',', '.') ?></span></div>
    </div>

    <button class="checkout-btn" onclick="checkout()">💳 Checkout (Potong Gaji)</button>
    <?php endif; ?>
</div>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay">
    <div style="text-align:center;">
        <div class="loading-spinner"></div>
        <div class="loading-text">Memproses...</div>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-wrap" id="toastWrap"></div>

<?php $active = 'belanja'; include '../partials/bottom-nav.php'; ?>

<script>
// ===== TOAST NOTIFICATION =====
function showToast(type, text) {
    const wrap = document.getElementById('toastWrap');
    const t = document.createElement('div');
    t.className = 'toast ' + type;
    t.innerHTML = '<span>' + (type==='ok'?'✅':'⚠️') + '</span><span>' + text + '</span>';
    wrap.appendChild(t);
    setTimeout(() => { 
        t.classList.add('hide'); 
        setTimeout(() => t.remove(), 300); 
    }, 2200);
}

// ===== LOADING OVERLAY =====
function showLoading(msg = 'Memproses...') {
    const overlay = document.getElementById('loadingOverlay');
    overlay.querySelector('.loading-text').textContent = msg;
    overlay.classList.add('show');
}

function hideLoading() {
    document.getElementById('loadingOverlay').classList.remove('show');
}

// ===== UPDATE QUANTITY =====
function updateQty(id, qty) {
    if (qty < 1) {
        removeItem(id);
        return;
    }
    
    showLoading('Mengupdate jumlah...');
    
    fetch('keranjang.php', { 
        method: 'POST', 
        headers: {'Content-Type': 'application/x-www-form-urlencoded'}, 
        body: 'action=update&id=' + id + '&qty=' + qty 
    })
    .then(r => r.json())
    .then(data => { 
        hideLoading();
        if (data.success) {
            showToast('ok', 'Jumlah diupdate');
            location.reload();
        } else {
            showToast('err', 'Gagal update');
        }
    })
    .catch(err => {
        hideLoading();
        showToast('err', 'Koneksi gagal');
        console.error(err);
    });
}

// ===== REMOVE ITEM =====
function removeItem(id) {
    if (!confirm('Yakin ingin menghapus item ini?')) return;
    
    showLoading('Menghapus item...');
    
    fetch('keranjang.php', { 
        method: 'POST', 
        headers: {'Content-Type': 'application/x-www-form-urlencoded'}, 
        body: 'action=remove&id=' + id 
    })
    .then(r => r.json())
    .then(data => { 
        hideLoading();
        if (data.success) {
            showToast('ok', 'Item dihapus');
            location.reload();
        } else {
            showToast('err', 'Gagal hapus');
        }
    })
    .catch(err => {
        hideLoading();
        showToast('err', 'Koneksi gagal');
        console.error(err);
    });
}

// ===== CHECKOUT =====
function checkout() {
    if (!confirm('Buat pesanan dengan potong gaji?\n\nTotal: Rp <?= number_format($total, 0, ',', '.') ?>')) return;
    
    const btn = document.querySelector('.checkout-btn');
    btn.disabled = true;
    btn.classList.add('loading');
    btn.textContent = '⏳ Memproses...';
    
    showLoading('Membuat pesanan...');
    
    fetch('keranjang.php', { 
        method: 'POST', 
        headers: {'Content-Type': 'application/x-www-form-urlencoded'}, 
        body: 'action=checkout' 
    })
    .then(r => r.json())
    .then(data => {
        hideLoading();
        btn.disabled = false;
        btn.classList.remove('loading');
        btn.textContent = '💳 Checkout (Potong Gaji)';
        
        if (data.success) {
            showToast('ok', data.message);
            setTimeout(() => location.href = 'status.php', 1500);
        } else {
            showToast('err', data.message);
        }
    })
    .catch(err => {
        hideLoading();
        btn.disabled = false;
        btn.classList.remove('loading');
        btn.textContent = '💳 Checkout (Potong Gaji)';
        showToast('err', 'Koneksi gagal, coba lagi');
        console.error(err);
    });
}

// ===== TEST: Pastikan JS loaded =====
console.log('✅ Keranjang page loaded');
console.log('🔧 Functions available:', typeof updateQty, typeof removeItem, typeof checkout);
</script>
</body>
</html>