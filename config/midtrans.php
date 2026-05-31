<?php
// ============================================
// Konfigurasi Midtrans (Hardcore Mode)
// ============================================

// Load Single File Client
require_once __DIR__ . '/MidtransClient.php';

// Load secrets dari .env (jangan hardcode di sini!)
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value);
    }
}
define('MIDTRANS_SERVER_KEY', $_ENV['MIDTRANS_SERVER_KEY'] ?? '');
define('MIDTRANS_CLIENT_KEY', $_ENV['MIDTRANS_CLIENT_KEY'] ?? '');

// false = Sandbox (Testing), true = Production (Uang Asli)
define('MIDTRANS_IS_PRODUCTION', false);

// Inisialisasi Client (bisa dipakai di semua file)
 $midtrans = new MidtransClient(MIDTRANS_SERVER_KEY, MIDTRANS_IS_PRODUCTION);