<?php
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn() || !isAdmin()) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Kelola Produk - Admin Arafah Printing';
$success = '';
$error = '';

// ==============================
// PROSES HAPUS PRODUK
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_product') {
    $prod_id = (int)($_POST['product_id'] ?? 0);
    
    $stmt = $pdo->prepare("SELECT gambar FROM products WHERE id = ?");
    $stmt->execute([$prod_id]);
    $product = $stmt->fetch();

    if ($product) {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        if ($stmt->execute([$prod_id])) {
            // Opsional: Hapus file fisik jika bukan berupa tautan external URL
            if (!empty($product['gambar']) && file_exists(__DIR__ . '/../' . $product['gambar']) && !filter_var($product['gambar'], FILTER_VALIDATE_URL)) {
                @unlink(__DIR__ . '/../' . $product['gambar']);
            }
            $success = 'Produk berhasil dihapus.';
        } else {
            $error = 'Gagal menghapus produk.';
        }
    } else {
        $error = 'Produk tidak ditemukan.';
    }
}

// Ambil semua produk dengan kalkulasi rentang harga terendah & tertinggi
$stmt = $pdo->query("
    SELECT p.*, 
           LEAST(
               COALESCE(MIN(ps.price), 0), 
               COALESCE((SELECT MIN(pst.price) FROM product_size_tiers pst INNER JOIN product_sizes ps2 ON pst.product_size_id = ps2.id WHERE ps2.product_id = p.id), 999999999)
           ) as min_price,
           GREATEST(
               COALESCE(MAX(ps.price), 0),
               COALESCE((SELECT MAX(pst.price) FROM product_size_tiers pst INNER JOIN product_sizes ps2 ON pst.product_size_id = ps2.id WHERE ps2.product_id = p.id), 0)
           ) as max_price
    FROM products p
    LEFT JOIN product_sizes ps ON p.id = ps.product_id
    GROUP BY p.id
    ORDER BY p.nama ASC
");
$products = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-slate-50 dark:bg-slate-900 py-8 px-4 transition-colors duration-300">
    <div class="max-w-7xl mx-auto">

        <!-- Header Panel -->
        <div class="mb-8 fade-up flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-slate-900 dark:text-white flex items-center gap-2.5">
                    <i data-lucide="package" class="w-6 h-6 text-admin dark:text-red-500"></i> Kelola Produk
                </h1>
                <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">Daftar produk dan konfigurasi layanan percetakan</p>
            </div>
            <a href="product_form.php" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-admin dark:bg-red-600 text-white font-bold rounded-xl hover:bg-admin-light dark:hover:bg-red-500 transition-all shadow-md shadow-red-900/10 dark:shadow-none text-sm group">
                <i data-lucide="plus" class="w-4 h-4 group-hover:rotate-90 transition-transform duration-200"></i> Tambah Produk
            </a>
        </div>

        <!-- Flash Messages / Toast Alerts Alternate -->
        <?php if ($success): ?>
            <div class="mb-6 p-4 bg-green-50 dark:bg-green-950/30 border border-green-200 dark:border-green-900/50 text-green-700 dark:text-green-400 text-sm rounded-xl flex items-center gap-2.5 fade-up">
                <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0 text-green-500"></i> 
                <span class="font-medium"><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-900/50 text-red-700 dark:text-red-400 text-sm rounded-xl flex items-center gap-2.5 fade-up">
                <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0 text-red-500"></i> 
                <span class="font-medium"><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- Tabel Data Kontainer -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm overflow-hidden fade-up transition-colors duration-300">
            <div class="overflow-x-auto admin-scrollbar">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-600 dark:text-slate-400 border-b border-slate-200 dark:border-slate-700">
                        <tr>
                            <th class="px-6 py-4 text-left font-bold tracking-wide uppercase text-[11px]">Produk</th>
                            <th class="px-6 py-4 text-left font-bold tracking-wide uppercase text-[11px]">Layanan / Kategori</th>
                            <th class="px-6 py-4 text-center font-bold tracking-wide uppercase text-[11px]">Rentang Harga</th>
                            <th class="px-6 py-4 text-center font-bold tracking-wide uppercase text-[11px]">Rating</th>
                            <th class="px-6 py-4 text-center font-bold tracking-wide uppercase text-[11px]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="5" class="py-16 text-center text-slate-400 dark:text-slate-500">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-700/50 flex items-center justify-center mx-auto mb-3">
                                        <i data-lucide="package-open" class="w-6 h-6 text-slate-400 dark:text-slate-500"></i>
                                    </div>
                                    <p class="font-semibold text-sm">Belum ada produk terdaftar</p>
                                    <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">Klik tombol tambah produk untuk mengisinya.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $p): ?>
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/30 transition-colors">
                                    
                                    <!-- Kolom Detail Produk -->
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-4">
                                            <div class="w-12 h-12 bg-slate-100 dark:bg-slate-700 rounded-xl overflow-hidden flex-shrink-0 border border-slate-200 dark:border-slate-600 relative group">
                                                <?php if(!empty($p['gambar'])): ?>
                                                    <img src="../<?= htmlspecialchars($p['gambar']) ?>" class="w-full h-full object-cover" alt="<?= htmlspecialchars($p['nama']) ?>" onerror="this.src='../images/placeholder.png';">
                                                <?php else: ?>
                                                    <div class="w-full h-full flex items-center justify-center bg-slate-200 dark:bg-slate-700 text-slate-400 dark:text-slate-500">
                                                        <i data-lucide="image" class="w-5 h-5"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="font-bold text-slate-800 dark:text-slate-200 truncate max-w-[220px] mb-0.5"><?= htmlspecialchars($p['nama']) ?></div>
                                                <div class="text-xs text-slate-400 dark:text-slate-500 truncate max-w-[220px]"><?= htmlspecialchars($p['deskripsi'] ?? 'Tidak ada deskripsi.') ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <!-- Kolom Kategori -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if (!empty($p['category_name'])): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-admin/10 dark:bg-red-500/10 text-admin dark:text-red-400 text-xs font-bold rounded-lg border border-transparent dark:border-red-500/20">
                                                <i data-lucide="<?= $p['category_icon'] ?? 'printer' ?>" class="w-3 h-3"></i> 
                                                <?= htmlspecialchars($p['category_name']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 dark:bg-slate-700 text-slate-400 dark:text-slate-500 text-xs font-medium rounded-lg">
                                                <i data-lucide="folder-minus" class="w-3 h-3"></i> Tanpa Kategori
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <!-- Kolom Harga -->
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <?php if (!empty($p['min_price']) && $p['min_price'] > 0): ?>
                                            <?php if ($p['min_price'] == $p['max_price'] || empty($p['max_price']) || $p['max_price'] == 999999999): ?>
                                                <div class="font-bold text-admin dark:text-red-400"><?= formatRupiah($p['min_price']) ?></div>
                                            <?php else: ?>
                                                <div class="font-bold text-admin dark:text-red-400"><?= formatRupiah($p['min_price']) ?></div>
                                                <div class="text-[10px] text-slate-400 dark:text-slate-500 font-medium">s/d <?= formatRupiah($p['max_price']) ?></div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="text-xs text-slate-400 dark:text-slate-500 italic font-medium">Belum diatur</div>
                                        <?php endif; ?>
                                        <div class="text-[10px] bg-slate-100 dark:bg-slate-700/60 text-slate-500 dark:text-slate-400 px-1.5 py-0.5 rounded inline-block mt-1 font-semibold">
                                            Per <?= htmlspecialchars($p['satuan'] ?? 'pcs') ?>
                                        </div>
                                    </td>
                                    
                                    <!-- Kolom Rating -->
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-50 dark:bg-amber-950/20 border border-amber-100 dark:border-amber-900/30 rounded-lg text-xs font-bold text-amber-600 dark:text-amber-400">
                                            <i data-lucide="star" class="w-3 h-3 fill-amber-500 text-amber-500 dark:fill-amber-400 dark:text-amber-400"></i> 
                                            <?= number_format($p['rating'] ?? 5.0, 1) ?>
                                        </div>
                                    </td>
                                    
                                    <!-- Kolom Aksi / Kontrol -->
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <a href="product_form.php?id=<?= $p['id'] ?>" class="p-2 rounded-xl text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-950/30 transition-all" title="Edit Data Produk">
                                                <i data-lucide="pencil" class="w-4 h-4"></i>
                                            </a>
                                            <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus produk \'<?= htmlspecialchars(addslashes($p['nama'])) ?>\'? Semua data ukuran terkait juga akan terpengaruh.')" class="inline">
                                                <input type="hidden" name="action" value="delete_product">
                                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                                <button type="submit" class="p-2 rounded-xl text-slate-400 dark:text-slate-500 hover:text-red-600 dark:hover:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 transition-all" title="Hapus Produk">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>

                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>
</body>
</html>