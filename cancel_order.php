<?php
// ============================================
// Proses Pembatalan Pesanan oleh User
// ============================================
require_once __DIR__ . '/includes/auth_check.php';

// Hanya terima metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_orders.php');
    exit;
}

 $order_id = (int)($_POST['order_id'] ?? 0);

if (!$order_id) {
    $_SESSION['flash_error'] = 'ID Pesanan tidak valid.';
    header('Location: my_orders.php');
    exit;
}

// Validasi kepemilikan & status pesanan
 $stmt = $pdo->prepare("SELECT id, status FROM orders WHERE id = ? AND user_id = ?");
 $stmt->execute([$order_id, $_SESSION['user_id']]);
 $order = $stmt->fetch();

if (!$order) {
    $_SESSION['flash_error'] = 'Pesanan tidak ditemukan atau bukan milik Anda.';
    header('Location: my_orders.php');
    exit;
}

// Hanya pesanan berstatus "menunggu" yang bisa dibatalkan
if ($order['status'] !== 'menunggu') {
    $_SESSION['flash_error'] = 'Pesanan tidak dapat dibatalkan karena sudah diproses.';
    header('Location: my_orders.php');
    exit;
}

// Eksekusi pembatalan
 $stmt = $pdo->prepare("UPDATE orders SET status = 'dibatalkan' WHERE id = ? AND user_id = ?");

if ($stmt->execute([$order_id, $_SESSION['user_id']])) {
    $_SESSION['flash_success'] = 'Pesanan #' . $order_id . ' berhasil dibatalkan.';
} else {
    $_SESSION['flash_error'] = 'Gagal membatalkan pesanan. Silakan coba lagi.';
}

header('Location: my_orders.php');
exit;