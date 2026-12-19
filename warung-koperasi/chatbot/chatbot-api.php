<?php
session_start();
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

// ===== DETEKSI ROLE DARI SESSION (aman, tidak bisa di-spoof client) =====
$role = null; $uid = null;
if (isset($_SESSION['admin_id']))    { $role='admin';    $uid=(int)$_SESSION['admin_id']; }
elseif (isset($_SESSION['karyawan_id'])) { $role='karyawan'; $uid=(int)$_SESSION['karyawan_id']; }

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
$msg  = trim($data['message'] ?? '');
if ($msg === '') { out('Silakan ketik pertanyaanmu 🙂', ['Cara belanja','Cek limit saya','Status pesanan']); }
$t = mb_strtolower($msg);

// ===== HELPER =====
function out($reply,$quick=[]){ echo json_encode(['reply'=>$reply,'quick'=>$quick], JSON_UNESCAPED_UNICODE); exit(); }
function has($t,$arr){ foreach($arr as $k){ if(mb_strpos($t,$k)!==false) return true; } return false; }
function rp($n){ return 'Rp '.number_format($n,0,',','.'); }
function safe($conn,$sql){ $r=@$conn->query($sql); return ($r && $r->num_rows>0)? $r->fetch_assoc() : null; }

// ===== DATA PERIODE + LIMIT (karyawan) =====
function get_periode($conn){
    $p = safe($conn,"SELECT mulai,selesai FROM periode WHERE aktif=1 ORDER BY id DESC LIMIT 1");
    return $p ?: ['mulai'=>date('Y-m-01'),'selesai'=>date('Y-m-t')];
}
function get_limit_global($conn){
    $r = safe($conn,"SELECT value_setting FROM pengaturan WHERE key_setting='limit_periode_global'");
    return $r ? (float)$r['value_setting'] : 1500000;
}

// ===== INTENT KARYAWAN =====
if ($role==='karyawan') {
    if (has($t,['limit','sisa','kuota','budget','saldo belanja'])) {
        $per=get_periode($conn); $lg=get_limit_global($conn);
        $k=safe($conn,"SELECT limit_periode FROM karyawan WHERE id=$uid");
        $ef=($k && $k['limit_periode']!==null)?(float)$k['limit_periode']:$lg;
        $m=$conn->real_escape_string($per['mulai']); $s=$conn->real_escape_string($per['selesai']);
        $b=safe($conn,"SELECT COALESCE(SUM(total),0) b FROM transaksi WHERE karyawan_id=$uid AND status NOT IN ('batal','dibatalkan') AND DATE(created_at) BETWEEN '$m' AND '$s'");
        $belanja=$b?(float)$b['b']:0; $sisa=max(0,$ef-$belanja); $pakai=$ef>0?round($belanja/$ef*100):0;
        out("📊 <b>Limit Belanja Kamu</b><br>Periode: ".date('d/m/Y',strtotime($per['mulai']))." - ".date('d/m/Y',strtotime($per['selesai'])).
            "<br>Total belanja: <b>".rp($belanja)."</b><br>Limit: ".rp($ef)."<br>Sisa: <b>".rp($sisa)."</b> (terpakai $pakai%)",
            ['Cara belanja','Status pesanan','Ganti password']);
    }
    if (has($t,['pesanan','status pesanan','riwayat','cek pesanan','sudah sampai','proses'])) {
        $r=@$conn->query("SELECT no_pesanan,status,total,created_at FROM transaksi WHERE karyawan_id=$uid ORDER BY created_at DESC LIMIT 4");
        if($r && $r->num_rows>0){ $list=''; while($x=$r->fetch_assoc()){ $list .= "• <b>".$x['no_pesanan']."</b> — ".ucfirst($x['status'])." · ".rp($x['total'])." (".date('d/m H:i',strtotime($x['created_at'])).")<br>"; }
            out("🧾 <b>3 Pesanan Terakhir:</b><br>".$list, ['Cek limit saya','Cara belanja']);
        } else out("Kamu belum punya pesanan. Yuk mulai belanja! 🛒", ['Cara belanja']);
    }
    if (has($t,['cara belanja','belanja','pesan','order','gimana beli','beli'])) {
        out("🛒 <b>Cara belanja:</b><br>1. Buka menu <b>Belanja</b><br>2. Pilih barang & atur jumlah<br>3. Cek keranjang → <b>Pesan</b><br>4. Status jadi <b>Baru</b>, admin memproses<br>5. Bayar otomatis via <b>potong gaji</b> 💳", ['Cek limit saya','Status pesanan']);
    }
    if (has($t,['bayar','potong gaji','pembayaran','gimana bayar'])) {
        out("💳 Pembayaran di sini <b>otomatis lewat potong gaji bulanan</b>. Kamu nggak perlu transfer — total belanja tiap periode dipotong dari gaji.", ['Cek limit saya','Cara belanja']);
    }
    if (has($t,['lupa password','reset','ganti password','password lupa'])) {
        out("🔑 Untuk reset password, buka halaman <b>Lupa Password</b> di form login, isi Username + NIK, lalu ajukan. Admin akan memproses dan password baru muncul saat kamu cek status.", ['Cek status reset','Cara belanja']);
    }
    if (has($t,['daftar','registrasi','buat akun','sign up'])) {
        out("📝 Mau bikin akun? Klik <b>Daftar di sini</b> di halaman login, isi NIK, Username, Nama, Departemen, & kata sandi. Akun langsung aktif.", ['Cara belanja']);
    }
    if (has($t,['jam','operasional','buka','tutup','kapan'])) {
        out("🕐 Warung Koperasi melayani via sistem <b>24 jam</b> lewat HP. Pengambilan barang saat jam operasional kantor. Hubungi admin untuk detail.", ['Cara belanja','Kontak admin']);
    }
    if (has($t,['kontak','hubungi','admin','telepon','wa'])) {
        out("📞 Silakan hubungi <b>admin koperasi</b> (Budi Santoso) via grup WA kantor atau langsung ke ruang koperasi.", ['Cara belanja']);
    }
}
// ===== INTENT ADMIN =====
elseif ($role==='admin') {
    if (has($t,['omzet','pendapatan','penjualan hari','hari ini'])) {
        $hari=date('Y-m-d');
        $o=safe($conn,"SELECT COALESCE(SUM(total),0) t, COUNT(*) c FROM transaksi WHERE DATE(created_at)='$hari' AND status NOT IN ('batal','dibatalkan')");
        out("💵 <b>Omzet Hari Ini:</b> ".rp($o['t'] ?? 0)."<br>Jumlah transaksi: ".($o['c'] ?? 0), ['Stok menipis','Pesanan pending','Laporan laba']);
    }
    if (has($t,['stok','menipis','inventori','habis','barang'])) {
        $s=safe($conn,"SELECT COUNT(*) c FROM barang WHERE stok<=5");
        $tot=safe($conn,"SELECT COUNT(*) c FROM barang");
        out("📦 <b>Stok:</b> ".($tot['c']??0)." item terdaftar, <b>".($s['c']??0)." item menipis</b> (≤5). Cek di menu Data Barang.", ['Omzet hari ini','Pesanan pending']);
    }
    if (has($t,['pesanan','pending','baru','belum diproses'])) {
        $p=safe($conn,"SELECT COUNT(*) c FROM transaksi WHERE status IN ('baru','diproses')");
        out("🧾 Pesanan menunggu diproses: <b>".($p['c']??0)."</b>. Buka menu Kelola Pesanan untuk memproses.", ['Omzet hari ini','Stok menipis']);
    }
    if (has($t,['laba','rugi','laba bersih','keuntungan'])) {
        $m=date('Y-m-01'); $s=date('Y-m-d');
        $o=safe($conn,"SELECT COALESCE(SUM(total),0) t FROM transaksi WHERE DATE(created_at) BETWEEN '$m' AND '$s' AND status NOT IN ('batal','dibatalkan')");
        out("💰 Buka menu <b>Laba Rugi</b> untuk rincian lengkap. Estimasi omzet bulan ini: <b>".rp($o['t']??0)."</b>", ['Omzet hari ini','Stok menipis']);
    }
    if (has($t,['karyawan','daftar karyawan'])) {
        $k=safe($conn,"SELECT COUNT(*) c FROM karyawan WHERE status='aktif'");
        out("👥 Karyawan aktif: <b>".($k['c']??0)."</b>. Kelola di menu Data Karyawan.", ['Pesanan pending','Stok menipis']);
    }
    if (has($t,['bisa apa','fitur','bantuan','help','menu'])) {
        out("🤖 Aku bisa bantu: <b>omzet hari ini</b>, <b>stok menipis</b>, <b>pesanan pending</b>, <b>laba rugi</b>, dan <b>jumlah karyawan</b>. Coba tanya salah satu!", ['Omzet hari ini','Stok menipis','Pesanan pending']);
    }
}

// ===== INTENT UMUM (semua role / belum login) =====
if (has($t,['halo','hai','hi','hello','assalam','pagi','siang','sore','malam'])) {
    out("Halo! 👋 Aku Asisten Warung Koperasi PT. Induro Internasional. Ada yang bisa kubantu?", $role==='admin'?['Omzet hari ini','Stok menipis','Pesanan pending']:['Cara belanja','Cek limit saya','Status pesanan']);
}
if (has($t,['terima kasih','makasih','thanks','thx','sip','mantap'])) {
    out("Sama-sama! 😊 Senang bisa bantu. Ada lagi?", $role==='admin'?['Bisa apa saja?']:['Cara belanja']);
}
if (has($t,['dada','bye','selamat','selesai','ok','oke'])) {
    out("Sampai jumpa! 👋 Semoga hari produktif. Buka aku lagi kapan pun butuh.");
}

// ===== FALLBACK =====
out("Hmm, aku belum paham maksudmu 🤔. Coba pilih salah satu di bawah, atau ketik pertanyaan yang lebih spesifik.",
    $role==='admin'?['Bisa apa saja?','Omzet hari ini','Stok menipis']:['Cara belanja','Cek limit saya','Status pesanan','Lupa password']);
?>