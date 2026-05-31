<?php
// ============================================
// Middleware: Redirect jika belum login
// ============================================
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];

    // Cari path login.php relatif terhadap lokasi auth_check.php
    // auth_check.php ada di /includes/, login.php ada di root
    // Jadi selalu satu level di atas includes/
    $scheme    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host      = $_SERVER['HTTP_HOST'];

    // Ambil folder script yang sedang diakses (misal: /chat.php -> /)
    $scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

    // login.php selalu di root project (sejajar dengan chat.php, order.php, dsb)
    // Gunakan __DIR__ untuk mencari path absolut login.php
    $rootPath  = str_replace($_SERVER['DOCUMENT_ROOT'], '', dirname(__DIR__));
    $rootPath  = '/' . trim($rootPath, '/');
    if ($rootPath === '/') $rootPath = '';

    $loginUrl  = $scheme . '://' . $host . $rootPath . '/login.php';

    header('Location: ' . $loginUrl);
    exit;
}