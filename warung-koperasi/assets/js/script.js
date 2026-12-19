/* ============================================
   WARUNG KOPERASI - GLOBAL SCRIPTS
   ============================================ */

document.addEventListener('DOMContentLoaded', function() {
    
    // 1. Konfirmasi Hapus Data
    // Tambahkan class "btn-delete" pada tombol hapus di HTML
    const deleteButtons = document.querySelectorAll('.btn-delete, a[href*="hapus"]');
    deleteButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('⚠️ Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.')) {
                e.preventDefault();
            }
        });
    });

    // 2. Format Angka ke Rupiah (untuk input field)
    const rupiahInputs = document.querySelectorAll('.format-rupiah');
    rupiahInputs.forEach(input => {
        input.addEventListener('keyup', function(e) {
            this.value = formatRupiah(this.value, 'Rp. ');
        });
    });

    // 3. Auto-hide Alert setelah 5 detik
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });

    // 4. Prevent Double Submit pada Form
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '⏳ Memproses...';
            }
        });
    });
});

// Helper: Format Rupiah
function formatRupiah(angka, prefix) {
    var number_string = angka.replace(/[^,\d]/g, '').toString(),
        split = number_string.split(','),
        sisa = split[0].length % 3,
        rupiah = split[0].substr(0, sisa),
        ribuan = split[0].substr(sisa).match(/\d{3}/gi);

    if (ribuan) {
        separator = sisa ? '.' : '';
        rupiah += separator + ribuan.join('.');
    }

    rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
    return prefix == undefined ? rupiah : (rupiah ? 'Rp. ' + rupiah : '');
}

// Helper: Hitung Total Otomatis (untuk form keranjang/kerugian)
function hitungTotal(harga, jumlah) {
    return parseInt(harga) * parseInt(jumlah);
}