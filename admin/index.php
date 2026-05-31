<?php
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn() || !isAdmin()) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Dashboard Admin - CetakKu';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $orderId = (int)$_POST['order_id'];
    $status  = $_POST['status'];
    $allowed = ['menunggu', 'diproses', 'selesai', 'dibatalkan'];

    if (in_array($status, $allowed)) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $orderId]);
        $updateSuccess = true;
    }
}

$totalOrders  = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$menunggu     = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='menunggu'")->fetchColumn();
$diproses     = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='diproses'")->fetchColumn();
$selesai      = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='selesai'")->fetchColumn();
$totalRevenue = $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='selesai'")->fetchColumn();

// Ambil data pesanan terurut berdasarkan status bayar dan tanggal masuk
$stmt = $pdo->query("
    SELECT o.*, p.nama AS product_nama, u.nama AS user_nama,
           (SELECT COUNT(*) FROM chat_messages cm WHERE cm.order_id = o.id AND cm.sender_id != {$_SESSION['user_id']} AND cm.is_read = 0) AS unread_chat
    FROM orders o
    JOIN products p ON o.product_id = p.id
    JOIN users u ON o.user_id = u.id
    ORDER BY o.is_paid ASC, o.created_at DESC
");
$orders = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-slate-50 dark:bg-slate-900 py-8 px-4 sm:px-6 transition-colors duration-300">
    <div class="max-w-7xl mx-auto">

        <!-- Header -->
        <div class="mb-8 animate-fade-in">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">Dashboard Admin</h1>
                    <p class="text-slate-500 dark:text-slate-400 mt-1 text-sm">Kelola pesanan dan update status pengerjaan secara real-time</p>
                </div>
                <div>
                    <a href="pesan.php" class="inline-flex items-center gap-2.5 px-5 py-2.5 bg-primary text-white font-bold rounded-xl hover:bg-primary-dark transition-all shadow-md shadow-primary/20 text-sm group">
                        <i data-lucide="message-circle" class="w-4 h-4 transition-transform group-hover:scale-110"></i> 
                        <span>Pesan Pelanggan</span>
                        <?php
                        $uc = getUnreadCount($pdo, $_SESSION['user_id'], 'admin');
                        if ($uc > 0): ?>
                            <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1 bg-accent text-accent-dark text-[10px] font-black rounded-full ml-1">
                                <?= $uc > 9 ? '9+' : $uc ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Statistik Grid -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
            <?php
            $stats = [
                ['label' => 'Total Pesanan', 'value' => $totalOrders, 'icon' => 'package', 'bg' => 'bg-indigo-50 dark:bg-indigo-950/40', 'text' => 'text-indigo-600 dark:text-indigo-400'],
                ['label' => 'Menunggu', 'value' => $menunggu, 'icon' => 'clock', 'bg' => 'bg-amber-50 dark:bg-amber-950/40', 'text' => 'text-amber-600 dark:text-amber-400'],
                ['label' => 'Diproses', 'value' => $diproses, 'icon' => 'loader', 'bg' => 'bg-blue-50 dark:bg-blue-950/40', 'text' => 'text-blue-600 dark:text-blue-400'],
                ['label' => 'Selesai', 'value' => $selesai, 'icon' => 'check-circle', 'bg' => 'bg-emerald-50 dark:bg-emerald-950/40', 'text' => 'text-emerald-600 dark:text-emerald-400'],
                ['label' => 'Pendapatan', 'value' => formatRupiah($totalRevenue), 'icon' => 'wallet', 'bg' => 'bg-purple-50 dark:bg-purple-950/40', 'text' => 'text-purple-600 dark:text-purple-400', 'colSpan' => 'col-span-2 lg:col-span-1'],
            ];
            foreach ($stats as $i => $s): ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/60 dark:border-slate-700/60 p-5 shadow-sm transition-colors duration-300 <?= $s['colSpan'] ?? '' ?>">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-9 h-9 <?= $s['bg'] ?> <?= $s['text'] ?> rounded-xl flex items-center justify-center shadow-sm">
                            <i data-lucide="<?= $s['icon'] ?>" class="w-4 h-4"></i>
                        </div>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-semibold tracking-wide uppercase"><?= $s['label'] ?></span>
                    </div>
                    <div class="text-xl font-black text-slate-800 dark:text-slate-100 truncate"><?= $s['value'] ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (isset($updateSuccess)): ?>
            <div class="mb-6 p-4 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/30 text-emerald-800 dark:text-emerald-400 text-sm rounded-xl flex items-center gap-2.5 animate-fade-in">
                <i data-lucide="check-circle" class="w-4 h-4 flex-shrink-0"></i> 
                <span class="font-medium">Status pesanan berhasil diperbarui secara aman.</span>
            </div>
        <?php endif; ?>

        <!-- Tabel Kontainer -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/60 dark:border-slate-700/60 shadow-sm overflow-hidden transition-colors duration-300">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
                <h2 class="font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                    <i data-lucide="list" class="w-5 h-5 text-primary"></i> Semua Daftar Pesanan
                </h2>
                <span class="text-xs font-semibold px-2.5 py-1 bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 rounded-lg">
                    Total: <?= count($orders) ?>
                </span>
            </div>

            <?php if (empty($orders)): ?>
                <div class="py-16 text-center text-slate-400 dark:text-slate-500">
                    <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3 stroke-[1.5]"></i>
                    <p class="font-medium text-sm">Belum ada data pesanan yang masuk ke database.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50/70 dark:bg-slate-700/40 text-slate-600 dark:text-slate-400 border-b border-slate-100 dark:border-slate-700 text-xs tracking-wider uppercase font-semibold">
                            <tr>
                                <th class="px-4 py-3.5 text-center w-12">#</th>
                                <th class="px-4 py-3.5">Pelanggan</th>
                                <th class="px-4 py-3.5">Spesifikasi Produk</th>
                                <th class="px-4 py-3.5 text-center">Qty</th>
                                <th class="px-4 py-3.5">Rincian Biaya</th>
                                <th class="px-4 py-3.5 text-center">Metode Kirim</th>
                                <th class="px-4 py-3.5 text-center">Status Bayar</th>
                                <th class="px-4 py-3.5 text-center">Berkas</th>
                                <th class="px-4 py-3.5 text-center">Status Kerja</th>
                                <th class="px-4 py-3.5 text-center">Diskusi</th>
                                <th class="px-4 py-3.5 text-right pr-6">Manajemen Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60 text-slate-700 dark:text-slate-300">
                            <?php 
                            $no = 1;
                            $payMap = [
                                'cash'             => 'COD', 
                                'qris'             => 'QRIS', 
                                'gopay'            => 'GoPay', 
                                'shopeepay'        => 'ShopeePay', 
                                'ovo'              => 'OVO', 
                                'dana'             => 'DANA',
                                'transfer_bca'     => 'Bank BCA', 
                                'transfer_bni'     => 'Bank BNI', 
                                'transfer_bri'     => 'Bank BRI', 
                                'transfer_mandiri' => 'Bank Mandiri'
                            ];
                            
                            foreach ($orders as $o):
                                $sc = getStatusInfo($o['status']);
                                // Map warna status kerja agar ramah dark mode
                                $statusColors = [
                                    'menunggu'   => 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 border border-amber-200/40 dark:border-amber-900/40',
                                    'diproses'   => 'bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 border border-blue-200/40 dark:border-blue-900/40',
                                    'selesai'    => 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200/40 dark:border-emerald-900/40',
                                    'dibatalkan' => 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200/40 dark:border-rose-900/40'
                                ];
                                $badgeClass = $statusColors[$o['status']] ?? 'bg-slate-100 text-slate-700';
                            ?>
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-700/20 transition-colors">
                                    <td class="px-4 py-4 text-center font-medium text-slate-400 dark:text-slate-500"><?= $no++ ?></td>
                                    <td class="px-4 py-4">
                                        <div class="font-bold text-slate-800 dark:text-slate-200"><?= htmlspecialchars($o['user_nama']) ?></div>
                                        <?php if ($o['metode_pengiriman'] === 'kirim_rumah' && $o['alamat_pengiriman']): ?>
                                            <div class="text-[11px] text-slate-400 dark:text-slate-500 mt-1 max-w-[160px] truncate flex items-center gap-1" title="<?= htmlspecialchars($o['alamat_pengiriman']) ?>">
                                                <span>📍</span> <span class="truncate"><?= htmlspecialchars($o['alamat_pengiriman']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-4 max-w-[140px] truncate font-medium text-slate-800 dark:text-slate-200">
                                        <?= htmlspecialchars($o['product_nama']) ?>
                                    </td>
                                    <td class="px-4 py-4 text-center font-semibold text-slate-600 dark:text-slate-400"><?= $o['qty'] ?></td>
                                    <td class="px-4 py-4">
                                        <div class="font-bold text-primary dark:text-indigo-400"><?= formatRupiah($o['total']) ?></div>
                                        <?php if ($o['ongkir'] > 0): ?>
                                            <div class="text-[10px] text-slate-400 dark:text-slate-500 mt-0.5">+ Ongkir <?= formatRupiah($o['ongkir']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <?php if ($o['metode_pengiriman'] === 'kirim_rumah'): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-400 text-xs font-bold rounded-md">🚚 Kirim</span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-blue-50 dark:bg-blue-950/30 text-blue-700 dark:text-blue-400 text-xs font-bold rounded-md">🏪 Ambil</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <div class="flex flex-col items-center gap-1">
                                            <?php if ($o['is_paid'] == 1): ?>
                                                <span class="inline-flex items-center text-emerald-600 dark:text-emerald-400 text-xs font-bold">✓ Lunas</span>
                                            <?php elseif ($o['metode_pembayaran'] === 'cash'): ?>
                                                <span class="inline-flex items-center text-slate-400 dark:text-slate-500 text-xs font-medium">COD</span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2 py-0.5 bg-rose-50 dark:bg-rose-950/30 text-rose-600 dark:text-rose-400 text-[10px] font-bold rounded">Belum</span>
                                            <?php endif; ?>
                                            <span class="text-[10px] text-slate-400 dark:text-slate-500 font-medium">(<?= $payMap[$o['metode_pembayaran']] ?? '-' ?>)</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <?php if ($o['file_path']): ?>
                                            <a href="../../uploads/<?= $o['file_path'] ?>" target="_blank" 
                                               class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 hover:bg-primary hover:text-white dark:hover:bg-primary dark:hover:text-white transition-all shadow-sm" title="Unduh Berkas Cetak">
                                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-slate-300 dark:text-slate-600 font-medium">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-bold tracking-wide <?= $badgeClass ?>">
                                            <?= ucfirst($o['status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <a href="../pesan.php?order_id=<?= $o['id'] ?>" class="relative inline-flex items-center justify-center w-9 h-9 rounded-xl bg-slate-50 dark:bg-slate-700/50 hover:bg-primary/10 dark:hover:bg-primary/20 text-slate-500 dark:text-slate-400 hover:text-primary dark:hover:text-indigo-400 transition-all border border-slate-200/40 dark:border-slate-700" title="Buka Ruang Diskusi">
                                            <i data-lucide="message-square" class="w-4 h-4"></i>
                                            <?php if (($o['unread_chat'] ?? 0) > 0): ?>
                                                <span class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 bg-rose-500 text-white text-[9px] font-black rounded-full flex items-center justify-center shadow-sm animate-bounce">
                                                    <?= $o['unread_chat'] ?>
                                                </span>
                                            <?php endif; ?>
                                        </a>
                                    </td>
                                    <td class="px-4 py-4 text-right pr-6">
                                        <form method="POST" class="inline-flex items-center gap-1.5 justify-end">
                                            <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                            <select name="status" class="text-xs bg-slate-50 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-lg px-2 py-1.5 focus:outline-none focus:ring-2 focus:ring-primary/20 text-slate-800 dark:text-slate-200 font-medium">
                                                <?php foreach (['menunggu','diproses','selesai','dibatalkan'] as $s): ?>
                                                    <option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="px-3 py-1.5 bg-primary hover:bg-primary-dark text-white text-[11px] font-bold rounded-lg transition-all shadow-sm shadow-primary/10 active:scale-95">
                                                Save
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Pastikan icon lucide ter-render dengan sempurna
    document.addEventListener("DOMContentLoaded", function() {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>

