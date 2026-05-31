<?php
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn() || !isAdmin()) {
    header('Location: ../login.php');
    exit;
}

$isEdit = false;
$category = [
    'id' => '', 'name' => '', 'icon' => 'printer', 'description' => ''
];

// Cek mode edit berdasarkan parameter URL
if (isset($_GET['id'])) {
    $isEdit = true;
    $pageTitle = 'Edit Layanan - Admin CetakKu';
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $catData = $stmt->fetch();
    if ($catData) {
        $category = $catData;
    } else {
        header('Location: categories.php'); 
        exit;
    }
} else {
    $pageTitle = 'Tambah Layanan - Admin CetakKu';
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = (int)($_POST['id'] ?? 0);
    $name        = trim($_POST['name'] ?? '');
    $icon        = trim($_POST['icon'] ?? 'printer');
    $description = trim($_POST['description'] ?? '');

    // Validasi nama wajib diisi
    if (empty($name)) {
        $error = 'Nama layanan wajib diisi.';
    } else {
        // Cek duplikat nama layanan (kecuali untuk dirinya sendiri saat edit)
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ? AND id != ?");
        $stmt->execute([$name, $id]);
        if ($stmt->fetch()) {
            $error = 'Layanan dengan nama tersebut sudah ada.';
        } else {
            if ($id > 0) {
                // Proses Update
                $stmt = $pdo->prepare("UPDATE categories SET name = ?, icon = ?, description = ? WHERE id = ?");
                if ($stmt->execute([$name, $icon, $description, $id])) {
                    $_SESSION['flash_success'] = 'Layanan berhasil diperbarui.';
                    header('Location: categories.php'); 
                    exit;
                }
            } else {
                // Proses Insert
                $stmt = $pdo->prepare("INSERT INTO categories (name, icon, description) VALUES (?, ?, ?)");
                if ($stmt->execute([$name, $icon, $description])) {
                    $_SESSION['flash_success'] = 'Layanan baru berhasil ditambahkan.';
                    header('Location: categories.php'); 
                    exit;
                }
            }
            $error = 'Terjadi kesalahan saat menyimpan data.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-slate-50 dark:bg-slate-900 py-8 px-4 transition-colors duration-300">
    <div class="max-w-2xl mx-auto">

        <div class="mb-8 fade-up">
            <a href="categories.php" class="inline-flex items-center gap-1 text-sm text-slate-500 dark:text-slate-400 hover:text-admin dark:hover:text-red-400 transition-colors mb-3">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Daftar Layanan
            </a>
            <h1 class="text-2xl font-black text-slate-900 dark:text-white flex items-center gap-2">
                <i data-lucide="<?= $isEdit ? 'pencil' : 'plus-circle' ?>" class="w-6 h-6 text-admin dark:text-red-500"></i>
                <?= $isEdit ? 'Edit Layanan' : 'Tambah Layanan Baru' ?>
            </h1>
            <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">
                <?= $isEdit ? 'Perbarui detail kategori layanan percetakan.' : 'Buat kategori layanan baru untuk mengelompokkan produk.' ?>
            </p>
        </div>

        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-900/40 text-red-700 dark:text-red-400 text-sm rounded-xl flex items-center gap-2 fade-up">
                <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i> 
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm p-6 sm:p-8 space-y-6 fade-up transition-colors duration-300">
            
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= (int)$category['id'] ?>">
            <?php endif; ?>

            <div class="flex items-center gap-4 p-4 bg-slate-50 dark:bg-slate-900/50 rounded-xl border border-dashed border-slate-200 dark:border-slate-700 transition-colors">
                <div class="w-14 h-14 bg-admin/10 dark:bg-red-500/10 rounded-xl flex items-center justify-center flex-shrink-0 transition-colors">
                    <i id="iconPreview" data-lucide="<?= htmlspecialchars($category['icon'] ?: 'printer') ?>" class="w-7 h-7 text-admin dark:text-red-400"></i>
                </div>
                <div>
                    <div id="namePreview" class="font-bold text-slate-800 dark:text-slate-200 truncate max-w-md"><?= htmlspecialchars($category['name']) ?: 'Nama Layanan' ?></div>
                    <div class="text-xs text-slate-400 dark:text-slate-500">Preview tampilan komponen kartu di halaman utama</div>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Layanan <span class="text-admin dark:text-red-500">*</span></label>
                    <input type="text" name="name" id="nameInput" required value="<?= htmlspecialchars($category['name']) ?>" 
                           class="w-full px-4 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-admin/30 dark:focus:ring-red-500/30 focus:border-admin dark:focus:border-red-500 transition-all placeholder-slate-400 dark:placeholder-slate-600"
                           placeholder="Contoh: Cetak Spanduk">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Ikon Lucide</label>
                    <input type="text" name="icon" id="iconInput" value="<?= htmlspecialchars($category['icon']) ?>" 
                           class="w-full px-4 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-admin/30 dark:focus:ring-red-500/30 focus:border-admin dark:focus:border-red-500 transition-all placeholder-slate-400 dark:placeholder-slate-600"
                           placeholder="Contoh: printer, copy, file-text">
                    <p class="text-xs text-slate-400 dark:text-slate-500 mt-1.5">Lihat referensi nama di <a href="https://lucide.dev/icons/" target="_blank" class="text-admin dark:text-red-400 underline font-medium hover:text-admin-light transition-colors">lucide.dev/icons</a></p>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Deskripsi Singkat</label>
                <textarea name="description" rows="3" 
                          class="w-full px-4 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-admin/30 dark:focus:ring-red-500/30 focus:border-admin dark:focus:border-red-500 transition-all resize-none placeholder-slate-400 dark:placeholder-slate-600"
                          placeholder="Jelaskan spesifikasi atau lingkup layanan singkat ini..."><?= htmlspecialchars($category['description'] ?? '') ?></textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700/60">
                <a href="categories.php" class="px-6 py-2.5 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 font-bold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-900 transition-all text-sm">Batal</a>
                <button type="submit" class="px-8 py-2.5 bg-admin dark:bg-red-600 text-white font-bold rounded-xl hover:bg-admin-light dark:hover:bg-red-500 transition-all shadow-md shadow-admin/10 dark:shadow-red-900/20 text-sm">
                    <?= $isEdit ? 'Simpan Perubahan' : 'Tambah Layanan' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // ============================================
    // Logika Live Preview Komponen Utama
    // ============================================
    const nameInput = document.getElementById('nameInput');
    const iconInput = document.getElementById('iconInput');
    const namePreview = document.getElementById('namePreview');
    const iconPreview = document.getElementById('iconPreview');

    if (nameInput && namePreview) {
        nameInput.addEventListener('input', () => {
            namePreview.textContent = nameInput.value.trim() || 'Nama Layanan';
        });
    }

    if (iconInput && iconPreview) {
        iconInput.addEventListener('input', () => {
            const iconName = iconInput.value.trim() || 'printer';
            
            // Perbarui atribut penanda lucide
            iconPreview.setAttribute('data-lucide', iconName);
            
            // Render ulang node spesifik agar tidak merusak elemen ikon global lainnya
            if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
                lucide.createIcons({ nodes: [iconPreview] });
            }
        });
    }
});
</script>

