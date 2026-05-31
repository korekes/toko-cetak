<?php
// ============================================
// API Chat Umum — AJAX Endpoint (Support Admin & Customer)
// ============================================
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

 $userId = (int)$_SESSION['user_id'];
 $role   = $_SESSION['role'];

try {
    switch ($_SERVER['REQUEST_METHOD']) {

        // ==============================
        // GET: Ambil pesan
        // ==============================
        case 'GET':
            $afterId = (int)($_GET['after'] ?? 0);
            $isAdminRequest = isset($_GET['admin']) && $_GET['admin'] == 1 && $role === 'admin';
            $targetUserId = (int)($_GET['target_user_id'] ?? 0);

            if ($isAdminRequest && $targetUserId > 0) {
                // ADMIN: Ambil pesan customer tertentu
                $stmt = $pdo->prepare("
                    SELECT dm.id, dm.sender_id, u.nama AS sender_name, dm.sender_role, dm.message, dm.is_read, dm.created_at
                    FROM direct_messages dm
                    JOIN users u ON dm.sender_id = u.id
                    WHERE dm.user_id = ? AND dm.id > ?
                    ORDER BY dm.created_at ASC
                ");
                $stmt->execute([$targetUserId, $afterId]);

                // Tandai pesan customer sebagai sudah dibaca oleh admin
                $stmtUpd = $pdo->prepare("UPDATE direct_messages SET is_read = 1 WHERE user_id = ? AND sender_role = 'customer' AND is_read = 0");
                $stmtUpd->execute([$targetUserId]);

            } else {
                // CUSTOMER: Ambil chat miliknya sendiri
                $stmt = $pdo->prepare("
                    SELECT dm.id, dm.sender_id, u.nama AS sender_name, dm.sender_role, dm.message, dm.is_read, dm.created_at
                    FROM direct_messages dm
                    JOIN users u ON dm.sender_id = u.id
                    WHERE dm.user_id = ? AND dm.id > ?
                    ORDER BY dm.created_at ASC
                ");
                $stmt->execute([$userId, $afterId]);

                // Tandai pesan admin sebagai sudah dibaca oleh customer
                $stmtUpd = $pdo->prepare("UPDATE direct_messages SET is_read = 1 WHERE user_id = ? AND sender_role = 'admin' AND is_read = 0");
                $stmtUpd->execute([$userId]);
            }

            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['messages' => $messages]);
            break;

        // ==============================
        // POST: Kirim pesan baru
        // ==============================
        case 'POST':
            $message = trim($_POST['message'] ?? '');
            $isAdminRequest = isset($_POST['admin']) && $_POST['admin'] == 1 && $role === 'admin';
            $targetUserId = (int)($_POST['target_user_id'] ?? 0);

            if (empty($message)) {
                echo json_encode(['error' => 'Pesan wajib diisi']);
                exit;
            }

            if ($isAdminRequest && $targetUserId > 0) {
                // ADMIN mengirim pesan ke customer
                $stmtIns = $pdo->prepare("INSERT INTO direct_messages (user_id, sender_id, sender_role, message) VALUES (?, ?, 'admin', ?)");
                $stmtIns->execute([$targetUserId, $userId, $message]);
            } else {
                // CUSTOMER mengirim pesan
                $stmtIns = $pdo->prepare("INSERT INTO direct_messages (user_id, sender_id, sender_role, message) VALUES (?, ?, 'customer', ?)");
                $stmtIns->execute([$userId, $userId, $message]);
            }

            // Ambil pesan yang baru disimpan
            $newId = $pdo->lastInsertId();
            $stmtNew = $pdo->prepare("
                SELECT dm.id, dm.sender_id, u.nama AS sender_name, dm.sender_role, dm.message, dm.is_read, dm.created_at
                FROM direct_messages dm
                JOIN users u ON dm.sender_id = u.id
                WHERE dm.id = ?
            ");
            $stmtNew->execute([$newId]);
            $newMessage = $stmtNew->fetch(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'message' => $newMessage]);
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>