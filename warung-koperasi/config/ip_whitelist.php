<?php
/**
 * IP Whitelist - Subnet Based
 * Warung Koperasi PT. Induro Internasional
 */

// Subnet yang diizinkan (3 oktet pertama)
// Semua IP dalam subnet ini otomatis boleh akses
$allowed_subnets = ['192.168.0'];

// Ambil IP client
$client_ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

// Deteksi subnet client
$client_subnet = implode('.', array_slice(explode('.', $client_ip), 0, 3));

// Cek apakah subnet diizinkan
if (!in_array($client_subnet, $allowed_subnets)) {
    // Log akses ditolak
    $log_file = __DIR__ . '/../logs/blocked_access.log';
    $log_dir = dirname($log_file);
    if (!is_dir($log_dir)) mkdir($log_dir, 0755, true);
    
    $log_entry = date('Y-m-d H:i:s') . " | IP: $client_ip | Subnet: $client_subnet | Reason: Subnet tidak diizinkan\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND);
    
    // Tampilkan halaman blokir
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Akses Ditolak</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
            body { 
                background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); 
                min-height: 100vh; 
                display: flex; 
                align-items: center; 
                justify-content: center;
                padding: 20px;
            }
            .box {
                background: white;
                padding: 40px 30px;
                border-radius: 15px;
                text-align: center;
                max-width: 500px;
                width: 100%;
                box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            }
            .icon { font-size: 70px; margin-bottom: 15px; }
            h1 { color: #e74c3c; margin-bottom: 15px; font-size: 26px; }
            p { color: #666; margin-bottom: 12px; line-height: 1.6; font-size: 14px; }
            .ip-info { 
                background: #f8f9fa; 
                padding: 15px; 
                border-radius: 8px; 
                margin: 20px 0;
                border: 2px solid #e74c3c;
            }
            .ip-info .label { font-size: 12px; color: #888; text-transform: uppercase; }
            .ip-info .ip { 
                font-family: monospace; 
                font-size: 20px; 
                font-weight: bold; 
                color: #e74c3c; 
                margin-top: 5px;
            }
            .solution-box {
                background: #d4edda;
                padding: 15px;
                border-radius: 8px;
                margin: 15px 0;
                color: #155724;
                font-size: 13px;
                border-left: 4px solid #28a745;
                text-align: left;
            }
            .solution-box h3 { font-size: 14px; margin-bottom: 8px; }
            .solution-box ol { margin-left: 20px; }
            .solution-box li { margin-bottom: 5px; }
            .contact { 
                background: #e3f2fd; 
                padding: 15px; 
                border-radius: 8px; 
                margin-top: 20px;
                color: #0c5460;
                font-size: 13px;
            }
        </style>
    </head>
    <body>
        <div class="box">
            <div class="icon">🚫</div>
            <h1>Akses Ditolak</h1>
            <p>Perangkat Anda <strong>tidak berada dalam jaringan</strong> Warung Koperasi PT. Induro Internasional.</p>
            
            <div class="ip-info">
                <div class="label">📱 IP Perangkat Anda</div>
                <div class="ip"><?= $client_ip ?></div>
                <div style="font-size:13px;color:#666;margin-top:8px;">Subnet: <?= $client_subnet ?>.x</div>
            </div>
            
            <div class="solution-box">
                <h3>✅ Solusi:</h3>
                <ol>
                    <li>Pastikan HP terhubung ke <strong>WiFi Kantor</strong> (bukan WiFi rumah/data seluler)</li>
                    <li>Cek nama WiFi di Settings → WiFi</li>
                    <li>Matikan Data Seluler agar tidak bentrok</li>
                    <li>Refresh halaman ini setelah connect WiFi kantor</li>
                </ol>
            </div>
            
            <div class="contact">
                <strong>📞 Kontak IT Support:</strong><br>
                Ext: 1234 | Email: it@induro.com
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}
?>