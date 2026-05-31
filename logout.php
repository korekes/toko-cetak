<?php
require_once __DIR__ . '/config/db.php';

// Hapus semua session
 $_SESSION = [];
session_destroy();

// Redirect ke halaman utama
header('Location: index.php');
exit;