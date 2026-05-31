<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db.php';

if (isAdmin()) {
    header('Location: admin/index.php');
    exit;
}

 $pageTitle = 'Pesanan Saya - Arafah Printing';
 $activeTab = $_GET['tab'] ?? 'active';

// ============================================
// HANDLE MIDTRANS CALLBACK REDIRECT
// ============================================
 $midtrans_status_code       = $_GET['status_code'] ?? '';
 $midtrans_transaction_status = $_GET['transaction_status'] ?? '';
 $midtrans_order_id          = $_GET['order_id'] ?? '';

if (!empty($midtrans_status_code) && !empty($midtrans_transaction_status)) {
    $parts = explode('-', $midtrans_order_id);
    $callbackOrderId = (int)($parts[1] ?? 0);

    if ($callbackOrderId > 0) {
        $stmtCheck = $pdo->prepare("SELECT id, status FROM orders WHERE id = ? AND user_id = ?");
        $stmtCheck->execute([$callbackOrderId, $_SESSION['user_id']]);
        $checkOrder = $stmtCheck->fetch();

        if ($checkOrder) {
            switch ($midtrans_status_code) {
                case '200':
                    $_SESSION['flash_success'] = 'Pembayaran berhasil diterima! Pesanan Anda sedang kami proses.';
                    if ($checkOrder['status'] === 'menunggu') {
                        $pdo->prepare("UPDATE orders SET is_paid=1, status='diproses', payment_type='midtrans' WHERE id=?")->execute([$callbackOrderId]);
                    }
                    break;
                case '201':
                    $_SESSION['flash_success'] = 'Menunggu pembayaran. Silakan selesaikan sebelum batas waktu.';
                    break;
                case '407':
                    $_SESSION['flash_error'] = 'Waktu pembayaran telah habis (Expired). Pesanan otomatis dibatalkan.';
                    if ($checkOrder['status'] === 'menunggu') {
                        $pdo->prepare("UPDATE orders SET status='dibatalkan' WHERE id=?")->execute([$callbackOrderId]);
                    }
                    break;
                case '202':
                    $_SESSION['flash_error'] = 'Transaksi ditolak atau dibatalkan.';
                    if ($checkOrder['status'] === 'menunggu') {
                        $pdo->prepare("UPDATE orders SET status='dibatalkan' WHERE id=?")->execute([$callbackOrderId]);
                    }
                    break;
                default:
                    $_SESSION['flash_info'] = 'Status pembayaran: ' . htmlspecialchars($midtrans_transaction_status);
                    break;
            }
        }
    }
    header('Location: my_orders.php');
    exit;
}
// ============================================

// Ambil SEMUA pesanan user untuk menghitung jumlah per tab
 $stmtAll = $pdo->prepare("SELECT status, is_paid, metode_pembayaran FROM orders WHERE user_id = ?");
 $stmtAll->execute([$_SESSION['user_id']]);
 $allOrders = $stmtAll->fetchAll();

 $activeCount = 0;
 $historyCount = 0;
foreach ($allOrders as $row) {
    if (in_array($row['status'], ['menunggu', 'diproses'])) {
        $activeCount++;
    } else {
        $historyCount++;
    }
}

// Ambil pesanan berdasarkan tab yang aktif
 $sql = "
    SELECT o.*, p.nama AS product_nama, p.gambar, p.kategori
    FROM orders o
    JOIN products p ON o.product_id = p.id
    WHERE o.user_id = ?
";

if ($activeTab === 'history') {
    $sql .= " AND o.status IN ('selesai', 'dibatalkan')";
} else {
    $sql .= " AND o.status IN ('menunggu', 'diproses')";
}

 $sql .= " ORDER BY o.created_at DESC";

 $stmt = $pdo->prepare($sql);
 $stmt->execute([$_SESSION['user_id']]);
 $orders = $stmt->fetchAll();

// ============================================
// HITUNG UNREAD MESSAGES (CHAT UMUM PER AKUN)
// ============================================
 $unreadCount = 0;
try {
    $stmtUnread = $pdo->prepare("
        SELECT COUNT(*) AS cnt
        FROM direct_messages
        WHERE user_id = ? AND sender_id != ? AND is_read = 0
    ");
    $stmtUnread->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    $unreadRow = $stmtUnread->fetch();
    if ($unreadRow) {
        $unreadCount = (int)$unreadRow['cnt'];
    }
} catch (Exception $e) {
    $unreadCount = 0;
}

require_once __DIR__ . '/includes/header.php';
?>

    <!-- Ditambahkan transition-colors duration-300 agar pergantian tema mulus -->
    <div class="min-h-screen bg-dots dark:bg-slate-900 py-10 px-4 transition-colors duration-300">
        <div class="max-w-4xl mx-auto">

            <!-- Header -->
            <div class="mb-6 fade-up">
                <h1 class="text-3xl font-black text-gray-900 dark:text-white flex items-center gap-3">
                    <div class="w-11 h-11 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center">
                        <i data-lucide="package" class="w-6 h-6 text-primary"></i>
                    </div>
                    Pesanan Saya
                </h1>
            </div>

            <!-- Flash Messages -->
            <?php if (isset($_SESSION['flash_success'])): ?>
                <div class="mb-6 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 text-sm rounded-xl flex items-center gap-2 fade-up transition-colors duration-300">
                    <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0"></i>
                    <span><?= $_SESSION['flash_success'] ?></span>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['flash_error'])): ?>
                <div class="mb-6 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 text-sm rounded-xl flex items-center gap-2 fade-up transition-colors duration-300">
                    <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
                    <span><?= $_SESSION['flash_error'] ?></span>
                </div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['flash_info'])): ?>
                <div class="mb-6 p-4 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-400 text-sm rounded-xl flex items-center gap-2 fade-up transition-colors duration-300">
                    <i data-lucide="info" class="w-5 h-5 flex-shrink-0"></i>
                    <span><?= $_SESSION['flash_info'] ?></span>
                </div>
                <?php unset($_SESSION['flash_info']); ?>
            <?php endif; ?>

            <!-- ========== TAB NAVIGASI ========== -->
            <div class="flex gap-2 mb-8 fade-up">
                <a href="my_orders.php?tab=active" 
                   class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl text-sm font-bold transition-all shadow-sm border-2 <?= $activeTab === 'active' ? 'bg-primary text-white border-primary shadow-md shadow-primary/20' : 'bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-slate-700 hover:border-primary/40 hover:text-primary dark:hover:text-primary' ?>">
                    <i data-lucide="loader" class="w-4 h-4"></i> Aktif
                    <?php if ($activeCount > 0): ?>
                        <span class="w-6 h-6 rounded-full text-[11px] font-black flex items-center justify-center <?= $activeTab === 'active' ? 'bg-white/30 text-white' : 'bg-primary/10 dark:bg-primary/20 text-primary' ?>"><?= $activeCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="my_orders.php?tab=history" 
                   class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl text-sm font-bold transition-all shadow-sm border-2 <?= $activeTab === 'history' ? 'bg-gray-800 dark:bg-white text-white dark:text-gray-800 border-gray-800 dark:border-slate-200 shadow-md shadow-gray-800/20' : 'bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-slate-700 hover:border-gray-400 dark:hover:border-slate-500 hover:text-gray-800 dark:hover:text-white' ?>">
                    <i data-lucide="history" class="w-4 h-4"></i> Riwayat
                    <?php if ($historyCount > 0): ?>
                        <span class="w-6 h-6 rounded-full text-[11px] font-black flex items-center justify-center <?= $activeTab === 'history' ? 'bg-white/20 dark:bg-gray-800/20 text-white dark:text-gray-800' : 'bg-gray-200 dark:bg-slate-600 text-gray-700 dark:text-gray-300' ?>"><?= $historyCount ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <!-- ========== DAFTAR PESANAN ========== -->
            <?php if (empty($orders)): ?>
                <div class="text-center py-20 bg-white dark:bg-slate-800 rounded-2xl border border-surface-border dark:border-slate-700 fade-up transition-colors duration-300">
                    <div class="w-24 h-24 bg-gray-100 dark:bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i data-lucide="<?= $activeTab === 'history' ? 'archive' : 'inbox' ?>" class="w-10 h-10 text-gray-300 dark:text-gray-500"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-700 dark:text-gray-200 mb-2">
                        <?= $activeTab === 'history' ? 'Belum Ada Riwayat' : 'Belum Ada Pesanan Aktif' ?>
                    </h3>
                    <p class="text-gray-400 dark:text-gray-500 mb-6">
                        <?= $activeTab === 'history' ? 'Pesanan yang sudah selesai atau dibatalkan akan muncul di sini.' : 'Pesanan yang sedang diproses akan muncul di sini.' ?>
                    </p>
                    <?php if ($activeTab === 'active'): ?>
                        <a href="services.php" class="inline-flex items-center gap-2 px-6 py-3 bg-primary text-white font-bold rounded-xl hover:bg-primary-dark transition-all shadow-md shadow-primary/25">
                            <i data-lucide="shopping-bag" class="w-5 h-5"></i> Pesan Sekarang
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="space-y-6">
                    <?php foreach ($orders as $i => $order):
                        $statusInfo = getStatusInfo($order['status']);
                        $currentStep = $statusInfo['step'];
                        $isCancelled = $order['status'] === 'dibatalkan';
                        $isCompleted = $order['status'] === 'selesai';
                        $canCancel   = $order['status'] === 'menunggu' && $order['metode_pembayaran'] === 'cash';
                        
                        $isUnpaid = !$order['is_paid'] && $order['status'] === 'menunggu' && $order['metode_pembayaran'] !== 'cash';
                        $hasSnapToken = !empty($order['snap_token']);

                        $payMap = [
                            'cash'             => 'Bayar di Tempat',
                            'transfer'         => 'Transfer Bank (VA)',
                            'midtrans'         => 'Bayar Online'
                        ];
                        $payLabel = $payMap[$order['metode_pembayaran']] ?? ucfirst(str_replace('_', ' ', $order['metode_pembayaran']));
                    ?>
                        <div class="fade-up bg-white dark:bg-slate-800 rounded-2xl border border-surface-border dark:border-slate-700 shadow-sm dark:shadow-none overflow-hidden <?= ($isCancelled || $isCompleted) ? 'opacity-80 dark:opacity-90' : '' ?> <?= $isUnpaid ? 'ring-2 ring-amber-300 dark:ring-amber-500 ring-offset-2 dark:ring-offset-slate-900' : '' ?> transition-colors duration-300" style="transition-delay:<?= $i*0.08 ?>s">

                            <!-- ====== ROW 1: HEADER ====== -->
                            <div class="p-5 sm:p-6 flex items-start gap-4 border-b border-gray-100 dark:border-slate-700">
                                <div class="w-20 h-20 sm:w-24 sm:h-24 bg-gray-100 dark:bg-slate-700 rounded-xl overflow-hidden flex-shrink-0">
                                    <img src="<?= htmlspecialchars($order['gambar']) ?>" alt="<?= htmlspecialchars($order['product_nama']) ?>" class="w-full h-full object-cover"
                                         onerror="this.style.display='none'; this.parentElement.innerHTML='<div class=\'flex items-center justify-center h-full\'><i data-lucide=\'image-off\' class=\'w-7 h-7 text-gray-300 dark:text-gray-600\'></i></div>';lucide.createIcons();">
                                </div>

                                <div class="flex-1 min-w-0">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <span class="text-[11px] text-gray-400 dark:text-gray-500 font-semibold tracking-wide">ORDER #<?= $order['id'] ?></span>
                                            <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white mt-0.5 leading-snug <?= $isCancelled ? 'line-through text-gray-500 dark:text-gray-400' : '' ?>">
                                                <?= htmlspecialchars($order['product_nama']) ?>
                                            </h3>
                                        </div>
                                        <div class="flex flex-col items-end gap-1.5 flex-shrink-0">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold whitespace-nowrap <?= $statusInfo['color'] ?>">
                                                <i data-lucide="<?= $statusInfo['icon'] ?>" class="w-3 h-3"></i>
                                                <?= $isUnpaid ? 'Belum Bayar' : $statusInfo['label'] ?>
                                            </span>
                                            <?php if ($isUnpaid): ?>
                                                <span class="text-[10px] text-amber-600 dark:text-amber-400 font-semibold animate-pulse">Perlu tindakan</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1"><?= date('d M Y · H:i', strtotime($order['created_at'])) ?></p>
                                </div>
                            </div>

                            <!-- ====== ROW 2: DETAIL GRID ====== -->
                            <div class="px-5 sm:px-6 py-4 grid grid-cols-3 sm:grid-cols-5 gap-3 border-b border-gray-100 dark:border-slate-700 bg-gray-50/50 dark:bg-slate-900/50 text-center transition-colors duration-300">
                                <div>
                                    <div class="flex items-center justify-center gap-1 mb-1"><i data-lucide="hash" class="w-3 h-3 text-gray-400 dark:text-gray-500"></i><span class="text-[10px] text-gray-400 dark:text-gray-500 font-semibold uppercase">Qty</span></div>
                                    <div class="font-bold text-gray-800 dark:text-gray-200 text-sm"><?= $order['qty'] ?></div>
                                </div>
                                <div>
                                    <div class="flex items-center justify-center gap-1 mb-1"><i data-lucide="ruler" class="w-3 h-3 text-gray-400 dark:text-gray-500"></i><span class="text-[10px] text-gray-400 dark:text-gray-500 font-semibold uppercase">Ukuran</span></div>
                                    <div class="font-bold text-gray-800 dark:text-gray-200 text-sm"><?= htmlspecialchars($order['size_name'] ?? '-') ?></div>
                                </div>
                                <div>
                                    <div class="flex items-center justify-center gap-1 mb-1"><i data-lucide="credit-card" class="w-3 h-3 text-gray-400 dark:text-gray-500"></i><span class="text-[10px] text-gray-400 dark:text-gray-500 font-semibold uppercase">Bayar</span></div>
                                    <div class="font-bold text-gray-800 dark:text-gray-200 text-sm truncate"><?= $payLabel ?></div>
                                </div>
                                <div>
                                    <div class="flex items-center justify-center gap-1 mb-1"><i data-lucide="truck" class="w-3 h-3 text-gray-400 dark:text-gray-500"></i><span class="text-[10px] text-gray-400 dark:text-gray-500 font-semibold uppercase">Kirim</span></div>
                                    <div class="font-bold text-gray-800 dark:text-gray-200 text-sm"><?= $order['metode_pengiriman']==='ambil_tempat'?'Ambil':'Antar' ?></div>
                                </div>
                                <div>
                                    <div class="flex items-center justify-center gap-1 mb-1"><i data-lucide="receipt" class="w-3 h-3 text-gray-400 dark:text-gray-500"></i><span class="text-[10px] text-gray-400 dark:text-gray-500 font-semibold uppercase">Admin</span></div>
                                    <div class="font-bold text-gray-800 dark:text-gray-200 text-sm"><?= $order['biaya_admin']>0?formatRupiah($order['biaya_admin']):'Gratis' ?></div>
                                </div>
                            </div>

                            <!-- ====== ROW 3: TOTAL BAYAR ====== -->
                            <div class="px-5 sm:px-6 py-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 border-b border-gray-100 dark:border-slate-700">
                                <div class="flex items-center gap-3">
                                    <div class="text-xs text-gray-400 dark:text-gray-500 font-semibold uppercase tracking-wider">Total Bayar</div>
                                    <div class="text-xl font-black <?= $isUnpaid ? 'text-amber-600 dark:text-amber-400' : 'text-primary' ?>"><?= formatRupiah($order['total']) ?></div>
                                </div>
                                <div class="flex flex-col gap-1.5 text-xs text-gray-500 dark:text-gray-400 sm:text-right w-full sm:w-auto">
                                    <?php if ($order['metode_pengiriman'] === 'kirim_rumah' && $order['alamat_pengiriman']): ?>
                                        <div class="flex items-start gap-1.5 sm:justify-end">
                                            <i data-lucide="map-pin" class="w-3 h-3 text-gray-400 dark:text-gray-500 mt-0.5 flex-shrink-0"></i>
                                            <span class="max-w-[250px] truncate" title="<?= htmlspecialchars($order['alamat_pengiriman']) ?>"><?= htmlspecialchars($order['alamat_pengiriman']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($order['catatan']): ?>
                                        <div class="flex items-start gap-1.5 sm:justify-end">
                                            <i data-lucide="message-square" class="w-3 h-3 text-gray-400 dark:text-gray-500 mt-0.5 flex-shrink-0"></i>
                                            <span class="max-w-[250px] truncate" title="<?= htmlspecialchars($order['catatan']) ?>"><?= htmlspecialchars($order['catatan']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- ====== STATUS: MENUNGGU PEMBAYARAN ====== -->
                            <?php if ($isUnpaid): ?>
                                <div class="px-5 sm:px-6 pb-4 pt-2">
                                    <div class="p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl transition-colors duration-300">
                                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 bg-amber-100 dark:bg-amber-800/40 rounded-full flex items-center justify-center flex-shrink-0">
                                                    <i data-lucide="clock" class="w-5 h-5 text-amber-600 dark:text-amber-400"></i>
                                                </div>
                                                <div>
                                                    <span class="text-sm text-amber-800 dark:text-amber-300 font-bold">Menunggu Pembayaran</span>
                                                    <p class="text-[11px] text-amber-600 dark:text-amber-400 mt-0.5">Pembayaran belum diterima. Pesanan akan diproses setelah pembayaran berhasil.</p>
                                                </div>
                                            </div>
                                            <?php if ($hasSnapToken): ?>
                                                <button type="button" onclick="payMidtrans('<?= $order['snap_token'] ?>')"
                                                        class="inline-flex items-center gap-1.5 px-5 py-2.5 bg-primary text-white text-xs font-bold rounded-lg hover:bg-primary-dark transition-all shadow-md shadow-primary/20 flex-shrink-0 whitespace-nowrap">
                                                    <i data-lucide="credit-card" class="w-3.5 h-3.5"></i> Bayar Sekarang
                                                </button>
                                            <?php else: ?>
                                                <span class="text-[11px] text-amber-500 dark:text-amber-400 font-medium flex-shrink-0">Menyiapkan pembayaran...</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                            <!-- ====== PROGRESS STEPPER ====== -->
                            <?php elseif (!$isCancelled && !$isCompleted): ?>
                                <div class="px-6 pb-5 pt-1">
                                    <div class="flex items-center justify-between relative mt-3">
                                        <div class="absolute top-4 left-[12.5%] right-[12.5%] h-1 bg-gray-200 dark:bg-slate-600 rounded-full">
                                            <div class="h-full bg-primary rounded-full transition-all duration-700" style="width: <?= $currentStep >= 2 ? '50' : '0' ?>%"></div>
                                            <div class="h-full bg-green-500 rounded-full transition-all duration-700 absolute top-0 left-0" style="width: <?= $currentStep >= 3 ? '100' : '0' ?>%"></div>
                                        </div>
                                        <?php
                                        $steps = [1 => ['label' => 'Menunggu', 'icon' => 'clock'], 2 => ['label' => 'Diproses', 'icon' => 'loader'], 3 => ['label' => 'Selesai', 'icon' => 'check-circle']];
                                        foreach ($steps as $stepNum => $step):
                                            $isStepCompleted = $currentStep > $stepNum;
                                            $isStepActive    = $currentStep === $stepNum;
                                        ?>
                                            <div class="relative flex flex-col items-center z-10">
                                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold border-2 transition-all duration-500 <?= $isStepCompleted ? 'bg-green-500 border-green-500 text-white' : ($isStepActive ? 'bg-primary border-primary text-white scale-110 shadow-lg shadow-primary/30' : 'bg-white dark:bg-slate-800 border-gray-300 dark:border-slate-600 text-gray-400 dark:text-gray-500') ?>">
                                                    <?php if ($isStepCompleted): ?><i data-lucide="check" class="w-4 h-4"></i><?php else: ?><i data-lucide="<?= $step['icon'] ?>" class="w-3.5 h-3.5"></i><?php endif; ?>
                                                </div>
                                                <span class="mt-2 text-[11px] font-semibold <?= $isStepActive ? 'text-primary' : ($isStepCompleted ? 'text-green-600 dark:text-green-400' : 'text-gray-400 dark:text-gray-500') ?>"><?= $step['label'] ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                            <!-- ====== RIWAYAT: SELESAI ====== -->
                            <?php elseif ($isCompleted): ?>
                                <div class="px-6 pb-4 pt-2">
                                    <div class="flex items-center gap-2 p-3 bg-green-50 dark:bg-green-900/20 rounded-xl transition-colors duration-300">
                                        <i data-lucide="check-circle" class="w-5 h-5 text-green-500 dark:text-green-400"></i>
                                        <span class="text-sm text-green-700 dark:text-green-400 font-medium">Pesanan telah selesai diproses. Terima kasih!</span>
                                    </div>
                                </div>

                            <!-- ====== RIWAYAT: DIBATALKAN ====== -->
                            <?php elseif ($isCancelled): ?>
                                <div class="px-6 pb-4 pt-2">
                                    <div class="flex items-center gap-2 p-3 bg-red-50 dark:bg-red-900/20 rounded-xl transition-colors duration-300">
                                        <i data-lucide="x-circle" class="w-5 h-5 text-red-500 dark:text-red-400"></i>
                                        <span class="text-sm text-red-600 dark:text-red-400 font-medium">Pesanan ini telah dibatalkan.</span>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- ====== AKSI BAWAH ====== -->
                            <div class="px-5 sm:px-6 py-3.5 bg-gray-50 dark:bg-slate-900/50 border-t border-surface-border dark:border-slate-700 flex items-center justify-between gap-3 transition-colors duration-300">
                                <span class="text-[11px] text-gray-400 dark:text-gray-500"><?= timeAgo($order['created_at']) ?></span>
                                <div class="flex items-center gap-2">
                                    <?php if ($canCancel && !$isUnpaid): ?>
                                        <button type="button" onclick="openCancelModal(<?= $order['id'] ?>, '<?= htmlspecialchars(addslashes($order['product_nama'])) ?>')"
                                                class="inline-flex items-center gap-1.5 px-3.5 py-2 border border-red-300 dark:border-red-800 text-red-500 dark:text-red-400 text-xs font-bold rounded-lg hover:bg-red-50 dark:hover:bg-red-900/30 hover:border-red-400 dark:hover:border-red-700 transition-all">
                                            <i data-lucide="x-circle" class="w-3.5 h-3.5"></i> Batalkan
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($isCompleted || $isCancelled): ?>
                                        <a href="order.php?product_id=<?= $order['product_id'] ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 border border-primary text-primary text-xs font-bold rounded-lg hover:bg-primary hover:text-white transition-all">
                                            <i data-lucide="repeat" class="w-3.5 h-3.5"></i> Pesan Lagi
                                        </a>
                                    <?php endif; ?>

                                    <!-- TOMBOL CHAT -->
                                    <a href="pesan.php"
                                       class="relative inline-flex items-center gap-1.5 px-4 py-2 bg-primary text-white text-xs font-bold rounded-lg hover:bg-primary-dark transition-all shadow-md shadow-primary/20">
                                        <i data-lucide="message-circle" class="w-3.5 h-3.5"></i> Chat
                                        <?php if ($unreadCount > 0): ?>
                                            <span class="absolute -top-1.5 -right-1.5 bg-red-500 text-white text-[9px] font-black rounded-full flex items-center justify-center badge-pulse" style="width:18px;height:18px;"><?= $unreadCount ?></span>
                                        <?php endif; ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ========== MODAL KONFIRMASI PEMBATALAN ========== -->
    <div id="cancelModal" class="fixed inset-0 z-[90] hidden items-center justify-center p-4" style="display:none;">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="closeCancelModal()"></div>
        <div class="relative bg-white dark:bg-slate-800 rounded-2xl shadow-2xl dark:shadow-none max-w-md w-full p-6 sm:p-8 transform scale-95 opacity-0 transition-all duration-300" id="cancelModalBox">
            <div class="w-16 h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mx-auto mb-5">
                <i data-lucide="alert-triangle" class="w-8 h-8 text-red-500 dark:text-red-400"></i>
            </div>
            <h3 class="text-xl font-black text-gray-900 dark:text-white text-center mb-2">Batalkan Pesanan?</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 text-center mb-1">Anda akan membatalkan pesanan untuk:</p>
            <p id="cancelProductName" class="text-base font-bold text-gray-900 dark:text-white text-center mb-4"></p>
            <div class="p-3 bg-red-50 dark:bg-red-900/20 border border-red-100 dark:border-red-800 rounded-xl mb-6 transition-colors duration-300">
                <p class="text-xs text-red-600 dark:text-red-400 text-center leading-relaxed">
                    <strong>Perhatian:</strong> Tindakan ini tidak dapat dibatalkan. Pesanan yang sudah dibatalkan tidak dapat dikembalikan ke status sebelumnya.
                </p>
            </div>
            <form method="POST" action="cancel_order.php" class="flex gap-3">
                <input type="hidden" name="order_id" id="cancelOrderId" value="">
                <button type="button" onclick="closeCancelModal()" class="flex-1 py-3 border border-gray-200 dark:border-slate-600 text-gray-700 dark:text-gray-300 font-bold rounded-xl hover:bg-gray-50 dark:hover:bg-slate-700 transition-all text-sm">Kembali</button>
                <button type="submit" class="flex-1 py-3 bg-red-500 text-white font-bold rounded-xl hover:bg-red-600 transition-all shadow-md shadow-red-500/25 text-sm">Ya, Batalkan</button>
            </form>
        </div>
    </div>

    <!-- ========== MIDTRANS SNAP JS ========== -->
<script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="<?= defined('MIDTRANS_CLIENT_KEY') ? MIDTRANS_CLIENT_KEY : '' ?>"></script>

    <script>
    lucide.createIcons();

    // ============================================
    // MODAL PEMBATALAN
    // ============================================
    const cancelModal    = document.getElementById('cancelModal');
    const cancelModalBox = document.getElementById('cancelModalBox');
    const cancelOrderId  = document.getElementById('cancelOrderId');
    const cancelProductName = document.getElementById('cancelProductName');

    function openCancelModal(orderId, productName) {
        cancelOrderId.value = orderId;
        cancelProductName.textContent = productName;
        cancelModal.style.display = 'flex';
        requestAnimationFrame(() => {
            cancelModalBox.classList.remove('scale-95', 'opacity-0');
            cancelModalBox.classList.add('scale-100', 'opacity-100');
        });
    }

    function closeCancelModal() {
        cancelModalBox.classList.remove('scale-100', 'opacity-100');
        cancelModalBox.classList.add('scale-95', 'opacity-0');
        setTimeout(() => { cancelModal.style.display = 'none'; }, 250);
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && cancelModal.style.display === 'flex') closeCancelModal();
    });

    // ============================================
    // MIDTRANS SNAP PAYMENT
    // ============================================
    function payMidtrans(snapToken) {
        if (!snapToken) {
            if(typeof showToast === 'function') showToast('Token pembayaran tidak valid.', 'error');
            return;
        }

        snap.pay(snapToken, {
            onSuccess: function(result) {
                window.location.href = `my_orders.php?order_id=${result.order_id}&status_code=${result.status_code}&transaction_status=${result.transaction_status}`;
            },
            onPending: function(result) {
                window.location.href = `my_orders.php?order_id=${result.order_id}&status_code=${result.status_code}&transaction_status=${result.transaction_status}`;
            },
            onError: function(result) {
                if(typeof showToast === 'function') showToast('Terjadi kesalahan pada pembayaran.', 'error');
            },
            onClose: function() {
                if(typeof showToast === 'function') showToast('Anda menutup halaman pembayaran.', 'info');
            }
        });
    }
    </script>
