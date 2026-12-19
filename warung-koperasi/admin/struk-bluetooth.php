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

$struk_data = [
    'toko' => 'Warung Koperasi',
    'alamat' => 'Jl. Raya Ps. Kemis, Suka Harja,',
    'alamat2' => 'Kec. Sindang Jaya, Kab Tangerang,',
    'alamat3' => 'Banten 15560',
    'telp' => '08135152635',
    'no_struk' => 'S' . date('YmdHis'),
    'tanggal' => date('Y-m-d', strtotime($transaksi['created_at'])),
    'waktu' => date('H:i:s', strtotime($transaksi['created_at'])),
    'kasir' => $admin['nama'],
    'karyawan' => $transaksi['karyawan_nama'],
    'alamat_karyawan' => $transaksi['dept_nama'],
    'no_trx' => $transaksi['no_pesanan'],
    'items' => $list_item,
    'total_qty' => $total_qty,
    'sub_total' => (int)$transaksi['total'],
    'total' => (int)$transaksi['total'],
    'bayar' => (int)$transaksi['total'],
    'kembali' => 0
];

// ===== CATAT LOG RIWAYAT CETAK STRUK (AMAN — tidak crash kalau tabel belum ada) =====
try {
    $cek_tabel = $conn->query("SHOW TABLES LIKE 'cetak_log'");
    if ($cek_tabel && $cek_tabel->num_rows > 0) {
        $metode_cetak = 'bluetooth';
        $mid = (int)($_SESSION['admin_id'] ?? 0);
        $mn = $admin['nama'] ?? '';
        $lg = $conn->prepare("INSERT INTO cetak_log (transaksi_id, no_pesanan, total, admin_id, admin_nama, metode) VALUES (?,?,?,?,?,?)");
        $lg->bind_param("isidss", $id, $transaksi['no_pesanan'], $transaksi['total'], $mid, $mn, $metode_cetak);
        $lg->execute();
    }
} catch (Exception $e) {
    // Diamkan — halaman tetap jalan walau log gagal
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cetak Thermal Bluetooth - <?= $transaksi['no_pesanan'] ?></title>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#eef2f7; min-height:100vh; padding:20px; }

.wrapper { max-width:1200px; margin:0 auto; display:flex; gap:24px; align-items:flex-start; justify-content:center; flex-wrap:wrap; }

.container { flex:0 0 380px; background:#fff; border-radius:20px; padding:28px; box-shadow:0 10px 40px rgba(0,0,0,0.1); text-align:center; }
.icon-big { font-size:56px; margin-bottom:10px; }
h2 { font-size:18px; color:#0f172a; margin-bottom:6px; }
.desc { font-size:12px; color:#64748b; margin-bottom:18px; line-height:1.5; }
.status-box { padding:12px; border-radius:10px; margin-bottom:16px; font-size:12px; font-weight:600; text-align:left; }
.status-box.idle { background:#f1f5f9; color:#475569; }
.status-box.connecting { background:#fef3c7; color:#92400e; }
.status-box.connected { background:#dcfce7; color:#15803d; }
.status-box.error { background:#fee2e2; color:#b91c1c; }
.status-box.printing { background:#dbeafe; color:#1e40af; }
.btn { width:100%; padding:12px; border:none; border-radius:10px; font-size:13px; font-weight:700; cursor:pointer; margin-bottom:8px; transition:all .25s; display:flex; align-items:center; justify-content:center; gap:8px; }
.btn:hover { transform:translateY(-2px); box-shadow:0 6px 16px rgba(0,0,0,0.15); }
.btn:active { transform:scale(0.98); }
.btn:disabled { background:#e2e8f0; color:#94a3b8; cursor:not-allowed; transform:none; box-shadow:none; }
.btn-connect { background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; }
.btn-print { background:linear-gradient(135deg,#16a34a,#15803d); color:#fff; }
.btn-test { background:#f1f5f9; color:#475569; }

.preview-wrapper { flex:0 0 320px; }
.preview-title { font-size:13px; font-weight:700; color:#0f172a; margin-bottom:10px; display:flex; align-items:center; gap:6px; }
.preview-title::before { content:'👁️'; }

.struk { width:58mm; background:#fff; color:#000; font-family:'Courier New', Courier, monospace; font-size:9px; line-height:1.4; padding:4mm 3mm; box-shadow:0 6px 24px rgba(0,0,0,0.15); border-radius:3px; display:flex; flex-direction:column; margin:0 auto; }
.struk .center { text-align:center; }
.struk .bold { font-weight:bold; }
.struk .big { font-size:11px; font-weight:bold; }
.struk .row { display:flex; justify-content:space-between; }
.struk .dash { border-top:1px dashed #000; margin:2px 0; }
.struk .item { margin-bottom:2px; }
.struk .item .nm { font-weight:bold; text-transform:uppercase; }
.struk .spacer { flex:1; }

@media (max-width:767px) {
    body { padding:12px; }
    .wrapper { flex-direction:column; align-items:center; gap:16px; }
    .container { flex:1 1 100%; max-width:100%; padding:20px; }
    .preview-wrapper { flex:1 1 100%; max-width:100%; }
    .struk { width:100%; max-width:62mm; font-size:9px; }
    .icon-big { font-size:48px; }
    h2 { font-size:16px; }
}
@media (min-width:768px) and (max-width:1023px) {
    .wrapper { gap:20px; }
    .container { flex:0 0 340px; padding:24px; }
    .preview-wrapper { flex:0 0 280px; }
    .struk { width:62mm; font-size:9.5px; padding:5mm 3mm; }
    .struk .big { font-size:12px; }
}
@media (min-width:1024px) and (max-width:1439px) {
    .wrapper { gap:24px; }
    .container { flex:0 0 360px; padding:26px; }
    .preview-wrapper { flex:0 0 300px; }
    .struk { width:66mm; font-size:10px; padding:5mm 3mm; }
    .struk .big { font-size:13px; }
}
@media (min-width:1440px) {
    .wrapper { gap:32px; }
    .container { flex:0 0 380px; padding:28px; }
    .preview-wrapper { flex:0 0 320px; }
    .struk { width:72mm; font-size:10.5px; padding:6mm 4mm; }
    .struk .big { font-size:14px; }
}
</style>
</head>
<body>

<div class="wrapper">
    <!-- CARD KONTROL -->
    <div class="container">
        <div class="icon-big">📡</div>
        <h2>Cetak Thermal Bluetooth</h2>
        <p class="desc">Hubungkan printer thermal bluetooth, lalu cetak struk <b><?= $transaksi['no_pesanan'] ?></b></p>
        <div class="status-box idle" id="status">⏳ Menunggu koneksi...</div>
        <button class="btn btn-connect" id="btnConnect" onclick="connectPrinter()">🔗 Connect Printer</button>
        <button class="btn btn-print" id="btnPrint" onclick="printStruk()" disabled>🖨️ Cetak Struk</button>
        <button class="btn btn-test" id="btnTest" onclick="testPrint()" disabled>🧪 Test Print</button>
    </div>

    <!-- PREVIEW STRUK -->
    <div class="preview-wrapper">
        <div class="preview-title">Preview Hasil Cetak (58mm)</div>
        <div class="struk">
            <div class="center">
                <div class="big">Warung Koperasi</div>
                <div>Jl. Raya Ps. Kemis, Suka Harja,</div>
                <div>Kec. Sindang Jaya, Kab Tangerang,</div>
                <div>Banten 15560</div>
                <div>No. Telp 08135152635</div>
                <div><?= $struk_data['no_struk'] ?></div>
            </div>
            <div class="dash"></div>
            <div class="row"><span><?= $struk_data['tanggal'] ?></span><span><?= htmlspecialchars($struk_data['kasir']) ?></span></div>
            <div class="row"><span><?= $struk_data['waktu'] ?></span><span><?= htmlspecialchars($struk_data['karyawan']) ?></span></div>
            <div class="row"><span></span><span><?= htmlspecialchars($struk_data['alamat_karyawan']) ?></span></div>
            <div>No.<?= $struk_data['no_trx'] ?></div>
            <div class="dash"></div>
            <?php $no=1; foreach($list_item as $it): ?>
            <div class="item">
                <div class="nm"><?= $no++ ?>. <?= htmlspecialchars($it['nama']) ?></div>
                <div class="row"><span><?= $it['qty'] ?> x <?= number_format($it['harga'],0,',','.') ?></span><span>Rp <?= number_format($it['subtotal'],0,',','.') ?></span></div>
            </div>
            <?php endforeach; ?>
            <div class="dash"></div>
            <div>Total QTY : <?= $total_qty ?></div>
            <div class="row"><span>Sub Total</span><span>Rp <?= number_format($struk_data['sub_total'],0,',','.') ?></span></div>
            <div class="row bold"><span>Total</span><span>Rp <?= number_format($struk_data['total'],0,',','.') ?></span></div>
            <div class="row"><span>Potong Gaji</span><span>Rp <?= number_format($struk_data['bayar'],0,',','.') ?></span></div>
            <div class="row"><span>Kembali</span><span>Rp 0</span></div>
            <div class="dash"></div>
            <div class="spacer"></div>
            <div class="center">Terimakasih Telah Berbelanja</div>
        </div>
    </div>
</div>

<script>
const strukData = <?= json_encode($struk_data, JSON_UNESCAPED_UNICODE) ?>;
const ESC = 0x1B, GS = 0x1D, W = 32;

function ascii(str){const b=[];for(let i=0;i<str.length;i++)b.push(str.charCodeAt(i)&0xFF);return b;}
function padR(s,n){s=String(s);return s.length>=n?s.slice(0,n):s+' '.repeat(n-s.length);}
function fmt(n){return n.toLocaleString('id-ID');}

function generateEscpos(d,isTest=false){
    const b=[];
    b.push(ESC,0x40);
    if(isTest){
        b.push(ESC,0x61,0x01,ESC,0x21,0x11);
        b.push(...ascii('TEST PRINT'),0x0A);
        b.push(ESC,0x21,0x00);
        b.push(...ascii(d.toko),0x0A,...ascii('Koneksi OK!'),0x0A);
        b.push(ESC,0x64,0x03,GS,0x56,0x42,0x00);
        return new Uint8Array(b);
    }
    b.push(ESC,0x61,0x01,ESC,0x21,0x11);
    b.push(...ascii(d.toko),0x0A,ESC,0x21,0x00);
    b.push(...ascii(d.alamat),0x0A,...ascii(d.alamat2),0x0A,...ascii(d.alamat3),0x0A);
    b.push(...ascii('No. Telp '+d.telp),0x0A,...ascii(d.no_struk),0x0A);
    b.push(...ascii('--------------------------------'),0x0A);
    b.push(ESC,0x61,0x00);
    b.push(...ascii(padR(d.tanggal,16)+d.kasir),0x0A);
    b.push(...ascii(padR(d.waktu,16)+d.karyawan),0x0A);
    b.push(...ascii(padR('',16)+d.alamat_karyawan),0x0A);
    b.push(...ascii('No.'+d.no_trx),0x0A);
    b.push(...ascii('--------------------------------'),0x0A);
    d.items.forEach((it,i)=>{
        b.push(ESC,0x21,0x08);
        b.push(...ascii((i+1)+'. '+it.nama),0x0A);
        b.push(ESC,0x21,0x00);
        const left=it.qty+' x '+fmt(it.harga);
        const right='Rp '+fmt(it.subtotal);
        b.push(...ascii(padR(left,W-right.length)+right),0x0A);
    });
    b.push(...ascii('--------------------------------'),0x0A);
    b.push(...ascii('Total QTY : '+d.total_qty),0x0A);
    b.push(...ascii(padR('Sub Total',16)+'Rp '+fmt(d.sub_total)),0x0A);
    b.push(ESC,0x21,0x08);
    b.push(...ascii(padR('Total',16)+'Rp '+fmt(d.total)),0x0A);
    b.push(ESC,0x21,0x00);
    b.push(...ascii(padR('Potong Gaji',16)+'Rp '+fmt(d.bayar)),0x0A);
    b.push(...ascii(padR('Kembali',16)+'Rp '+fmt(d.kembali)),0x0A);
    b.push(...ascii('--------------------------------'),0x0A);
    b.push(ESC,0x61,0x01);
    b.push(...ascii('Terimakasih Telah Berbelanja'),0x0A);
    b.push(ESC,0x64,0x04,GS,0x56,0x42,0x00);
    return new Uint8Array(b);
}

let device=null,characteristic=null;
const SERVICES=['0000ff00-0000-1000-8000-00805f9b34fb','000018f0-0000-1000-8000-00805f9b34fb','49535343-fe7d-4ae5-8fa9-9fafd205e455','e7810a71-73ae-4c6d-87f9-f7af6c5a0e9d'];

function setStatus(t,x){const e=document.getElementById('status');e.className='status-box '+t;e.textContent=x;}

async function connectPrinter(){
    if(!navigator.bluetooth){setStatus('error','❌ Browser tidak support Web Bluetooth. Pakai Chrome/Edge.');return;}
    try{
        setStatus('connecting','🔄 Mencari printer...');
        device=await navigator.bluetooth.requestDevice({filters:[{services:SERVICES},{namePrefix:['MPT','XP','58','OK','CASH','GOOJ','EPPOS','BT']}],optionalServices:['battery_service','0000ff00-0000-1000-8000-00805f9b34fb']});
        setStatus('connecting','🔌 Menghubungkan ke '+device.name+'...');
        const server=await device.gatt.connect();let svc=null;
        for(const u of SERVICES){try{svc=await server.getPrimaryService(u);break;}catch(e){}}
        if(!svc){const services=await server.getPrimaryServices();for(const s of services){const chars=await s.getCharacteristics();for(const c of chars){if(c.properties.write||c.properties.writeWithoutResponse){svc=s;characteristic=c;break;}}if(characteristic)break;}}
        else{const chars=await svc.getCharacteristics();for(const c of chars){if(c.properties.write||c.properties.writeWithoutResponse){characteristic=c;break;}}}
        if(!characteristic){setStatus('error','❌ Tidak ada characteristic writable.');return;}
        device.addEventListener('gattserverdisconnected',()=>{setStatus('error','⚠️ Printer terputus. Connect lagi.');document.getElementById('btnPrint').disabled=true;document.getElementById('btnTest').disabled=true;});
        setStatus('connected','✅ Terhubung: '+device.name);
        document.getElementById('btnPrint').disabled=false;document.getElementById('btnTest').disabled=false;
        document.getElementById('btnConnect').textContent='🔗 Ganti Printer';
    }catch(err){setStatus('error','❌ Gagal: '+err.message);}
}

async function sendToPrinter(bytes){
    if(!characteristic)throw new Error('Belum terhubung');
    const noResp = characteristic.properties.writeWithoutResponse;
    const CHUNK = 20;
    for(let i=0;i<bytes.length;i+=CHUNK){const chunk = bytes.slice(i, i+CHUNK); if(noResp){await characteristic.writeValueWithoutResponse(chunk);}else{await characteristic.writeValue(chunk);} await new Promise(r=>setTimeout(r, noResp?3:8));}
}

async function printStruk(){try{setStatus('printing','🖨️ Mencetak struk...');await sendToPrinter(generateEscpos(strukData));setStatus('connected','✅ Struk berhasil dicetak!');}catch(err){setStatus('error','❌ Gagal: '+err.message);}}
async function testPrint(){try{setStatus('printing','🧪 Test print...');await sendToPrinter(generateEscpos(strukData,true));setStatus('connected','✅ Test print berhasil!');}catch(err){setStatus('error','❌ Test gagal: '+err.message);}}
</script>
</body>
</html>