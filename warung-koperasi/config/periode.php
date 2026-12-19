<?php
/**
 * Helper: Periode Berjalan (Versi Simple - Admin Set Manual)
 * Admin atur tanggal mulai & selesai via menu Pengaturan Limit
 */

function get_periode_berjalan($conn) {
    $pm = $conn->query("SELECT value_setting FROM pengaturan WHERE key_setting = 'periode_mulai'")->fetch_assoc()['value_setting'] ?? '';
    $ps = $conn->query("SELECT value_setting FROM pengaturan WHERE key_setting = 'periode_selesai'")->fetch_assoc()['value_setting'] ?? '';
    
    // Validasi
    if (!empty($pm) && !empty($ps) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $pm) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $ps)) {
        if (strtotime($pm) < strtotime($ps)) {
            return ['mulai' => $pm, 'selesai' => $ps, 'aktif' => true];
        }
    }
    
    // Belum diset admin
    return ['mulai' => null, 'selesai' => null, 'aktif' => false];
}

function format_periode_label($mulai, $selesai) {
    if (empty($mulai) || empty($selesai)) return 'Belum diset';
    return date('d/m/Y', strtotime($mulai)) . ' - ' . date('d/m/Y', strtotime($selesai));
}
?>