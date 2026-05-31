<?php
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn() || !isAdmin()) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Kelola Layanan - Admin CetakKu';

// ==============================
// PROSES HAPUS LAYANAN
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_category') {
    $cat_id = (int)($_POST['category_id'] ?? 0);

    // Cek apakah ada produk di kategori ini
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
    $stmt->execute([$cat_id]);
    $productCount = $stmt->fetchColumn();

    if ($productCount > 0) {
        $_SESSION['flash_error'] = "Gagal menghapus! Masih ada {$productCount} produk dalam layanan ini. Hapus atau pindahkan produk terlebih dahulu.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        if ($stmt->execute([$cat_id])) {
            $_SESSION['flash_success'] = 'Layanan berhasil dihapus.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $_SESSION['flash_error'] = 'Gagal menghapus layanan.';
        }
    }
    header('Location: categories.php'); 
    exit;
}

// Ambil semua kategori dengan jumlah produk
$stmt = $pdo->query("
    SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id = c.id) AS product_count 
    FROM categories c 
    ORDER BY c.name ASC
");
$categories = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-slate-50 dark:bg-slate-900 py-8 px-4 transition-colors duration-300">
    <div class="max-w-5xl mx-auto">

        <!-- Header -->
        <div class="mb-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 fade-up">
            <div>
                <h1 class="text-2xl font-black text-slate-900 dark:text-white flex items-center gap-2">
                    <i data-lucide="tags" class="w-6 h-6 text-admin dark:text-red-500"></i> Kelola Layanan
                </h1>
                <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">Tambah, edit, atau hapus kategori layanan percetakan</p>
            </div>
            <a href="category_form.php" class="inline-flex items-center gap-2 px-5 py-2.5 bg-admin dark:bg-red-600 text-white font-bold rounded-xl hover:bg-admin-light dark:hover:bg-red-500 transition-all shadow-md text-sm flex-shrink-0">
                <i data-lucide="plus" class="w-4 h-4"></i> Tambah Layanan
            </a>
        </div>

        <!-- Flash Message Success -->
        <?php if (isset($_SESSION['flash_success'])): ?>
            <div class="mb-6 p-4 bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900/40 text-emerald-700 dark:text-emerald-400 text-sm rounded-xl flex items-center gap-2 fade-up">
                <i data-lucide="check-circle" class="w-4 h-4 flex-shrink-0"></i> 
                <span><?= htmlspecialchars($_SESSION['flash_success']) ?></span>
            </div>
            <?php unset($_SESSION['flash_success']); ?>
        <?php endif; ?>

        <!-- Flash Message Error -->
        <?php if (isset($_SESSION['flash_error'])): ?>
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-900/40 text-red-700 dark:text-red-400 text-sm rounded-xl flex items-center gap-2 fade-up">
                <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i> 
                <span><?= htmlspecialchars($_SESSION['flash_error']) ?></span>
            </div>
            <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>

        <!-- Daftar Layanan Card -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm overflow-hidden fade-up transition-colors duration-300">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-900/50 text-slate-600 dark:text-slate-400 border-b border-slate-100 dark:border-slate-700">
                        <tr>
                            <th class="px-5 py-3.5 text-left font-semibold w-20">Ikon</th>
                            <th class="px-5 py-3.5 text-left font-semibold">Nama Layanan</th>
                            <th class="px-5 py-3.5 text-left font-semibold">Deskripsi</th>
                            <th class="px-5 py-3.5 text-center font-semibold w-36">Jumlah Produk</th>
                            <th class="px-5 py-3.5 text-center font-semibold w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        <?php if (empty($categories)): ?>
                            <tr>
                                <td colspan="5" class="py-16 text-center text-slate-400 dark:text-slate-500">
                                    <div class="w-16 h-16 bg-slate-100 dark:bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-4">
                                        <i data-lucide="tags" class="w-8 h-8 text-slate-300 dark:text-slate-600"></i>
                                    </div>
                                    <p class="font-medium text-slate-700 dark:text-slate-300">Belum ada layanan ditemukan.</p>
                                    <p class="text-xs mt-1 text-slate-500 dark:text-slate-400">Klik tombol "Tambah Layanan" untuk memulai membuat kategori baru.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($categories as $cat): ?>
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-900/40 transition-colors group">
                                    <td class="px-5 py-4">
                                        <div class="w-10 h-10 bg-admin/10 dark:bg-red-500/10 rounded-xl flex items-center justify-center transition-colors">
                                            <i data-lucide="<?= htmlspecialchars($cat['icon'] ?: 'box') ?>" class="w-5 h-5 text-admin dark:text-red-400"></i>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 font-bold text-slate-800 dark:text-slate-200">
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </td>
                                    <td class="px-5 py-4 text-slate-500 dark:text-slate-400 text-xs max-w-xs truncate">
                                        <?= htmlspecialchars($cat['description'] ?? '-') ?>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <span class="inline-flex items-center justify-center min-w-[2rem] h-7 px-2.5 rounded-full text-xs font-bold <?= $cat['product_count'] > 0 ? 'bg-admin/10 text-admin dark:bg-red-500/20 dark:text-red-400' : 'bg-slate-100 text-slate-400 dark:bg-slate-700 dark:text-slate-500' ?>">
                                            <?= $cat['product_count'] ?>
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <a href="category_form.php?id=<?= $cat['id'] ?>" class="p-2 rounded-lg text-slate-400 dark:text-slate-500 hover:text-blue-500 dark:hover:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-950/30 transition-all" title="Edit Layanan">
                                                <i data-lucide="pencil" class="w-4 h-4"></i>
                                            </a>
                                            <form method="POST" onsubmit="return confirm('Yakin ingin menghapus layanan ini?\nJika ada produk terkait, sistem akan menolak otomatis.')" class="inline">
                                                <input type="hidden" name="action" value="delete_category">
                                                <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                                                <button type="submit" class="p-2 rounded-lg text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 transition-all" title="Hapus Layanan">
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

