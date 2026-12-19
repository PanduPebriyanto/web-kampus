<?php
function upload_file($file, $folder, $prefix = '') {
    // Debug: tampilkan info file (hapus setelah berhasil)
    // echo "<pre>"; print_r($file); echo "</pre>"; exit;
    
    if (!isset($file) || !is_array($file)) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) {
        error_log("Upload error code: " . $file['error']);
        return null;
    }
    
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($ext, $allowed_ext)) {
        error_log("Extensi tidak diizinkan: $ext");
        return null;
    }
    
    // Batas 5MB (lebih longgar)
    if ($file['size'] > 5 * 1024 * 1024) {
        error_log("File terlalu besar: " . $file['size']);
        return null;
    }
    
    $upload_dir = __DIR__ . "/../uploads/$folder/";
    
    // Buat folder kalau belum ada
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Cek folder writable
    if (!is_writable($upload_dir)) {
        error_log("Folder tidak writable: $upload_dir");
        return null;
    }
    
    $new_filename = $prefix . time() . '_' . rand(1000, 9999) . '.' . $ext;
    $destination = $upload_dir . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $new_filename;
    }
    
    error_log("Gagal move_uploaded_file ke: $destination");
    return null;
}

function delete_file($folder, $filename) {
    if (!$filename) return false;
    $path = __DIR__ . "/../uploads/$folder/$filename";
    if (file_exists($path)) {
        unlink($path);
        return true;
    }
    return false;
}

function format_rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function format_tanggal($tanggal) {
    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return date('d', strtotime($tanggal)) . ' ' . $bulan[date('n', strtotime($tanggal)) - 1] . ' ' . date('Y', strtotime($tanggal));
}
?>