<?php
// Cek apakah session sudah dimulai
if (session_status() === PHP_SESSION_NONE) {
    // Set session lifetime 7 hari
    $session_lifetime = 7 * 24 * 60 * 60;
    
    ini_set('session.gc_maxlifetime', $session_lifetime);
    session_set_cookie_params([
        'lifetime' => $session_lifetime,
        'path' => '/',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    
    session_start();
}
?>