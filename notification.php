<?php
// ============================================
// Webhook / Notification dari Midtrans
// ============================================
require_once __DIR__ . '/config/midtrans.php'; // Load $midtrans
require_once __DIR__ . '/config/db.php';

try {
    // 1. Baca & Verifikasi Signature
    $notif = $midtrans->readNotification();

    // 2. Ambil data
    $transaction_status = $notif->transaction_status;
    $payment_type       = $notif->payment_type;
    $order_id_midtrans  = $notif->order_id;
    $fraud_status       = $notif->fraud_status ?? null;

    // 3. Ekstrak ID Order dari format CK-{id}-{timestamp}
    $parts = explode('-', $order_id_midtrans);
    $orderId = (int)($parts[1] ?? 0);

    if ($orderId <= 0) {
        http_response_code(400); echo 'Invalid Order ID'; exit;
    }

    // 4. Logika Status (Sama seperti sebelumnya)
    if ($transaction_status == 'capture') {
        if ($fraud_status == 'challenge') { $new_status = 'menunggu'; $is_paid = 0; }
        else if ($fraud_status == 'accept') { $new_status = 'diproses'; $is_paid = 1; }
    } else if ($transaction_status == 'settlement') {
        $new_status = 'diproses'; $is_paid = 1;
    } else if ($transaction_status == 'pending') {
        $new_status = 'menunggu'; $is_paid = 0;
    } else if (in_array($transaction_status, ['deny', 'expire', 'cancel'])) {
        $new_status = 'dibatalkan'; $is_paid = 0;
    }

    // 5. Update Database
    $stmt = $pdo->prepare("UPDATE orders SET is_paid=?, status=?, payment_type=?, gateway_transaction_id=? WHERE id=? AND metode_pembayaran!='cash'");
    $stmt->execute([$is_paid, $new_status, $payment_type, $order_id_midtrans, $orderId]);

    http_response_code(200); echo 'OK';

} catch (Exception $e) {
    http_response_code(400);
    echo 'Error: ' . $e->getMessage();
}