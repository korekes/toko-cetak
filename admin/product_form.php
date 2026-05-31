<?php
require_once __DIR__ . '/../config/db.php';

if (!isLoggedIn() || !isAdmin()) {
    header('Location: ../login.php');
    exit;
}

$isEdit = false;
$product = [
    'id' => '', 'nama' => '', 'deskripsi' => '', 'category_id' => '', 
    'satuan' => 'pcs', 'rating' => '4.5', 'gambar' => '', 'require_file' => 1
];
$sizes = [['id' => '', 'size_name' => '', 'price' => '', 'is_default' => 1, 'tiers' => []]];

if (isset($_GET['id'])) {
    $isEdit = true;
    $pageTitle = 'Edit Produk - Admin CetakKu';
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $productData = $stmt->fetch();
    if ($productData) {
        $product = $productData;
        
        $stmtSizes = $pdo->prepare("SELECT * FROM product_sizes WHERE product_id = ? ORDER BY id ASC");
        $stmtSizes->execute([$product['id']]);
        $existingSizes = $stmtSizes->fetchAll();
        
        if (!empty($existingSizes)) {
            $sizes = [];
            foreach ($existingSizes as $es) {
                $stmtTiers = $pdo->prepare("SELECT * FROM product_size_tiers WHERE product_size_id = ? ORDER BY min_qty ASC");
                $stmtTiers->execute([$es['id']]);
                $es['tiers'] = $stmtTiers->fetchAll();
                $sizes[] = $es;
            }
        }
    } else {
        header('Location: products.php'); 
        exit;
    }
} else {
    $pageTitle = 'Tambah Produk - Admin CetakKu';
}

$error = '';
$cats = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id           = (int)($_POST['id'] ?? 0);
    $nama         = trim($_POST['nama'] ?? '');
    $deskripsi    = trim($_POST['deskripsi'] ?? '');
    $category_id  = (int)($_POST['category_id'] ?? 0);
    $satuan       = trim($_POST['satuan'] ?? 'pcs');
    $rating       = (float)($_POST['rating'] ?? 4.5);
    $gambar       = trim($_POST['gambar_url'] ?? '');
    $require_file = isset($_POST['require_file']) && $_POST['require_file'] === '1' ? 1 : 0;

    // Handle File Upload
    if (isset($_FILES['gambar_file']) && $_FILES['gambar_file']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['gambar_file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $newName = uniqid('prod_') . '.' . $ext;
            $uploadPath = __DIR__ . '/../uploads/' . $newName;
            if (move_uploaded_file($_FILES['gambar_file']['tmp_name'], $uploadPath)) {
                $gambar = 'uploads/' . $newName;
            }
        }
    }

    // Handle Sizes & Tiers
    $sizes_input = $_POST['sizes'] ?? [];
    $valid_sizes = [];
    $default_size_index = (int)($_POST['default_size'] ?? 0);
    
    $loop_idx = 0;
    foreach ($sizes_input as $k => $s) {
        $s_name = trim($s['size_name'] ?? '');
        $s_price = (float)($s['price'] ?? 0);
        $s_default = ($loop_idx === $default_size_index) ? 1 : 0;
        
        $valid_tiers = [];
        if (!empty($s['tiers'])) {
            foreach ($s['tiers'] as $t) {
                $t_qty = (int)($t['min_qty'] ?? 0);
                $t_price = (float)($t['price'] ?? 0);
                if ($t_qty > 0 && $t_price > 0) {
                    $valid_tiers[] = ['min_qty' => $t_qty, 'price' => $t_price];
                }
            }
            usort($valid_tiers, function($a, $b) { return $a['min_qty'] - $b['min_qty']; });
        }

        if (!empty($s_name) && $s_price > 0) {
            $valid_sizes[] = [
                'size_name' => $s_name, 
                'price' => $s_price, 
                'is_default' => $s_default, 
                'tiers' => $valid_tiers
            ];
        }
        $loop_idx++;
    }
    
    // Fallback default size jika tidak ada yang terpilih
    if (!empty($valid_sizes)) {
        $has_default = false;
        foreach ($valid_sizes as $vs) {
            if ($vs['is_default']) $has_default = true;
        }
        if (!$has_default) $valid_sizes[0]['is_default'] = 1;
    }

    if (empty($nama) || empty($valid_sizes)) {
        $error = 'Nama produk dan minimal 1 ukuran berkas wajib diisi.';
    } else {
        try {
            $pdo->beginTransaction();

            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE products SET nama=?, deskripsi=?, category_id=?, satuan=?, rating=?, gambar=?, require_file=? WHERE id=?");
                $stmt->execute([$nama, $deskripsi, $category_id > 0 ? $category_id : null, $satuan, $rating, $gambar, $require_file, $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO products (nama, deskripsi, category_id, satuan, rating, gambar, require_file) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$nama, $deskripsi, $category_id > 0 ? $category_id : null, $satuan, $rating, $gambar, $require_file]);
                $id = $pdo->lastInsertId();
            }

            $pdo->prepare("DELETE FROM product_sizes WHERE product_id = ?")->execute([$id]);
            
            $stmtSize = $pdo->prepare("INSERT INTO product_sizes (product_id, size_name, price, is_default) VALUES (?, ?, ?, ?)");
            $stmtTier = $pdo->prepare("INSERT INTO product_size_tiers (product_size_id, min_qty, price) VALUES (?, ?, ?)");
            
            foreach ($valid_sizes as $vs) {
                $stmtSize->execute([$id, $vs['size_name'], $vs['price'], $vs['is_default']]);
                $newSizeId = $pdo->lastInsertId();
                
                if (!empty($vs['tiers'])) {
                    foreach ($vs['tiers'] as $vt) {
                        $stmtTier->execute([$newSizeId, $vt['min_qty'], $vt['price']]);
                    }
                }
            }

            $pdo->commit();
            header('Location: products.php?success=1'); 
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Gagal menyimpan: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-slate-50 dark:bg-slate-900 py-8 px-4 transition-colors duration-300">
    <div class="max-w-3xl mx-auto">
        
        <div class="mb-8 fade-up">
            <a href="products.php" class="inline-flex items-center gap-1 text-sm text-slate-500 dark:text-slate-400 hover:text-admin dark:hover:text-red-400 transition-colors mb-2">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Daftar
            </a>
            <h1 class="text-2xl font-black text-slate-900 dark:text-white flex items-center gap-2">
                <i data-lucide="<?= $isEdit ? 'pencil' : 'plus-circle' ?>" class="w-6 h-6 text-admin dark:text-red-500"></i> 
                <?= $isEdit ? 'Edit Produk' : 'Tambah Produk Baru' ?>
            </h1>
        </div>

        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-900/40 text-red-700 dark:text-red-400 text-sm rounded-xl flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i> 
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm p-6 sm:p-8 space-y-6 fade-up transition-colors duration-300">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= $product['id'] ?>">
            <?php endif; ?>

            <div class="grid sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Produk <span class="text-admin dark:text-red-500">*</span></label>
                    <input type="text" name="nama" required value="<?= htmlspecialchars($product['nama']) ?>" class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-white rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-admin/30 dark:focus:ring-red-500/20">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kategori</label>
                    <select name="category_id" class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-white rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-admin/30 dark:focus:ring-red-500/20">
                        <option value="">-- Tanpa Kategori --</option>
                        <?php foreach ($cats as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $product['category_id'] == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Satuan</label>
                    <input type="text" name="satuan" value="<?= htmlspecialchars($product['satuan']) ?>" class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-white rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-admin/30 dark:focus:ring-red-500/20" placeholder="pcs / lembar / box">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Upload Desain Customer</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        
                        <label class="flex items-center gap-3 p-3.5 border-2 rounded-xl cursor-pointer transition-all <?= ($product['require_file'] ?? 1) ? 'border-admin bg-admin/5 dark:border-red-500 dark:bg-red-500/5' : 'border-slate-200 dark:border-slate-700 hover:border-admin/30 dark:hover:border-slate-600' ?>" id="labelRequire">
                            <input type="radio" name="require_file_radio" value="1" <?= ($product['require_file'] ?? 1) ? 'checked' : '' ?> onchange="setRequireFile(1)" class="accent-admin dark:accent-red-500 mt-0.5 flex-shrink-0">
                            <div>
                                <p class="text-sm font-bold text-slate-900 dark:text-slate-100 flex items-center gap-1.5">Wajib Upload File</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Pembeli harus menyertakan berkas desain cetak</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-3.5 border-2 rounded-xl cursor-pointer transition-all <?= !($product['require_file'] ?? 1) ? 'border-emerald-500 bg-emerald-50 dark:border-emerald-500/80 dark:bg-emerald-950/10' : 'border-slate-200 dark:border-slate-700 hover:border-emerald-300 dark:hover:border-slate-600' ?>" id="labelNoRequire">
                            <input type="radio" name="require_file_radio" value="0" <?= !($product['require_file'] ?? 1) ? 'checked' : '' ?> onchange="setRequireFile(0)" class="accent-emerald-500 mt-0.5 flex-shrink-0">
                            <div>
                                <p class="text-sm font-bold text-slate-900 dark:text-slate-100 flex items-center gap-1.5">Tidak Wajib Upload</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Pembeli bisa memesan langsung tanpa berkas</p>
                            </div>
                        </label>
                        
                    </div>
                    <input type="hidden" name="require_file" id="requireFileInput" value="<?= ($product['require_file'] ?? 1) ? '1' : '0' ?>">
                </div>
            </div>

            <div class="border-t border-slate-100 dark:border-slate-700/60 pt-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-slate-900 dark:text-white flex items-center gap-2 text-sm">
                        <i data-lucide="ruler" class="w-4 h-4 text-admin dark:text-red-500"></i> Ukuran & Konfigurasi Harga <span class="text-admin dark:text-red-500">*</span>
                    </h3>
                    <button type="button" onclick="addSizeRow()" class="text-xs font-bold text-admin dark:text-red-400 hover:underline flex items-center gap-1">
                        <i data-lucide="plus" class="w-3 h-3"></i> Tambah Variasi Ukuran
                    </button>
                </div>

                <div id="sizeContainer" class="space-y-4">
                    <?php foreach ($sizes as $i => $size): ?>
                    <div class="size-row bg-slate-50 dark:bg-slate-900/40 p-4 rounded-xl border border-slate-200 dark:border-slate-700/70 relative">
                        <div class="flex flex-col md:flex-row md:items-end gap-3">
                            <div class="flex-1">
                                <label class="block text-[11px] text-slate-500 dark:text-slate-400 font-semibold mb-1">Nama Ukuran</label>
                                <input type="text" name="sizes[<?= $i ?>][size_name]" required value="<?= htmlspecialchars($size['size_name']) ?>" class="w-full px-3 py-2 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-white rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-admin/30" placeholder="cth: A4, 10R, Custom">
                            </div>
                            <div class="w-full md:w-44">
                                <label class="block text-[11px] text-slate-500 dark:text-slate-400 font-semibold mb-1">Harga Dasar (Rp)</label>
                                <input type="number" name="sizes[<?= $i ?>][price]" required min="0" step="100" value="<?= $size['price'] ?>" class="w-full px-3 py-2 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-white rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-admin/30">
                            </div>
                            <div class="flex items-center h-9 px-2">
                                <label class="flex items-center gap-1.5 text-[11px] text-slate-600 dark:text-slate-300 font-medium whitespace-nowrap cursor-pointer">
                                    <input type="radio" name="default_size" value="<?= $i ?>" <?= ($size['is_default'] ?? 0) ? 'checked' : '' ?> class="accent-admin dark:accent-red-500"> Variasi Utama
                                </label>
                            </div>
                            <button type="button" onclick="removeSizeRow(this)" class="h-9 px-2 text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 transition-colors flex items-center self-end md:self-auto justify-end">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>

                        <div class="mt-4 pl-4 border-l-2 border-admin/30 dark:border-red-500/20">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Potongan Harga Grosir (Opsional)</span>
                                <button type="button" onclick="addTierRow(<?= $i ?>, this)" class="text-[10px] font-bold text-admin dark:text-red-400 hover:underline flex items-center gap-0.5">
                                    <i data-lucide="plus" class="w-3 h-3"></i> Tambah Aturan Grosir
                                </button>
                            </div>
                            <div class="tiers-container space-y-2" id="tiers_<?= $i ?>">
                                <?php if (!empty($size['tiers'])): ?>
                                    <?php foreach ($size['tiers'] as $ti => $tier): ?>
                                    <div class="tier-row flex items-center gap-2">
                                        <div class="flex-1">
                                            <input type="number" name="sizes[<?= $i ?>][tiers][<?= $ti ?>][min_qty]" value="<?= $tier['min_qty'] ?>" required min="1" class="w-full px-2 py-1.5 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-white rounded-lg text-xs focus:outline-none" placeholder="Min Qty (≥100)">
                                        </div>
                                        <div class="flex-1">
                                            <input type="number" name="sizes[<?= $i ?>][tiers][<?= $ti ?>][price]" value="<?= $tier['price'] ?>" required min="0" step="50" class="w-full px-2 py-1.5 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-white rounded-lg text-xs focus:outline-none" placeholder="Harga Satuan Tier (Rp)">
                                        </div>
                                        <button type="button" onclick="this.closest('.tier-row').remove()" class="text-slate-400 dark:text-slate-500 hover:text-red-500"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="border-t border-slate-100 dark:border-slate-700/60 pt-5">
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Deskripsi Singkat Layanan</label>
                <textarea name="deskripsi" rows="3" class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-white rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-admin/30 resize-none"><?= htmlspecialchars($product['deskripsi'] ?? '') ?></textarea>
            </div>

            <div class="border-t border-slate-100 dark:border-slate-700/60 pt-5">
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Gambar Produk/Thumbnail</label>
                <div class="space-y-3">
                    <input type="text" name="gambar_url" value="<?= htmlspecialchars(strpos($product['gambar'], 'http') !== false ? $product['gambar'] : '') ?>" class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-white rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-admin/30" placeholder="Tautan Gambar Eksternal (URL HTTP/HTTPS)">
                    
                    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                        <input type="file" name="gambar_file" accept="image/*" class="w-full text-sm text-slate-500 dark:text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-admin/10 dark:file:bg-red-500/10 file:text-admin dark:file:text-red-400 hover:file:bg-admin/20 cursor-pointer">
                        
                        <?php if ($isEdit && !empty($product['gambar'])): ?>
                            <div class="w-16 h-16 bg-slate-100 dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded-xl overflow-hidden flex-shrink-0">
                                <img src="../<?= htmlspecialchars($product['gambar']) ?>" class="w-full h-full object-cover" onerror="this.style.display='none'">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-5 border-t border-slate-100 dark:border-slate-700/60">
                <a href="products.php" class="px-5 py-2.5 border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-300 font-bold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700 transition-all text-sm">Batal</a>
                <button type="submit" class="px-7 py-2.5 bg-admin dark:bg-red-600 text-white font-bold rounded-xl hover:bg-admin-light dark:hover:bg-red-500 transition-all shadow-md text-sm"><?= $isEdit ? 'Simpan Perubahan' : 'Terbitkan Produk' ?></button>
            </div>
        </form>
    </div>
</div>

<script>
let sizeIndex = <?= count($sizes) ?>;
let tierGlobalIndex = 5000;

function addSizeRow() {
    const container = document.getElementById('sizeContainer');
    const html = `
        <div class="size-row bg-slate-50 dark:bg-slate-900/40 p-4 rounded-xl border border-slate-200 dark:border-slate-700/70 relative">
            <div class="flex flex-col md:flex-row md:items-end gap-3">
                <div class="flex-1">
                    <label class="block text-[11px] text-slate-500 dark:text-slate-400 font-semibold mb-1">Nama Ukuran</label>
                    <input type="text" name="sizes[${sizeIndex}][size_name]" required class="w-full px-3 py-2 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-white rounded-lg text-sm focus:outline-none" placeholder="cth: A4">
                </div>
                <div class="w-full md:w-44">
                    <label class="block text-[11px] text-slate-500 dark:text-slate-400 font-semibold mb-1">Harga Dasar (Rp)</label>
                    <input type="number" name="sizes[${sizeIndex}][price]" required min="0" step="100" class="w-full px-3 py-2 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-white rounded-lg text-sm focus:outline-none">
                </div>
                <div class="flex items-center h-9 px-2">
                    <label class="flex items-center gap-1.5 text-[11px] text-slate-600 dark:text-slate-300 font-medium whitespace-nowrap cursor-pointer">
                        <input type="radio" name="default_size" value="${sizeIndex}" class="accent-admin dark:accent-red-500"> Variasi Utama
                    </label>
                </div>
                <button type="button" onclick="removeSizeRow(this)" class="h-9 px-2 text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 transition-colors flex items-center justify-end">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                </button>
            </div>
            
            <div class="mt-4 pl-4 border-l-2 border-admin/30 dark:border-red-500/20">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Potongan Harga Grosir (Opsional)</span>
                    <button type="button" onclick="addTierRow(${sizeIndex}, this)" class="text-[10px] font-bold text-admin dark:text-red-400 hover:underline flex items-center gap-0.5"><i data-lucide="plus" class="w-3 h-3"></i> Tambah Aturan Grosir</button>
                </div>
                <div class="tiers-container space-y-2" id="tiers_${sizeIndex}"></div>
            </div>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
    sizeIndex++;
    if(typeof lucide !== 'undefined') lucide.createIcons();
}

function addTierRow(sizeIdx, btn) {
    const container = btn.closest('.border-l-2').querySelector('.tiers-container');
    const html = `
        <div class="tier-row flex items-center gap-2">
            <div class="flex-1">
                <input type="number" name="sizes[${sizeIdx}][tiers][${tierGlobalIndex}][min_qty]" required min="1" class="w-full px-2 py-1.5 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-white rounded-lg text-xs focus:outline-none" placeholder="Min Qty (≥100)">
            </div>
            <div class="flex-1">
                <input type="number" name="sizes[${sizeIdx}][tiers][${tierGlobalIndex}][price]" required min="0" step="50" class="w-full px-2 py-1.5 border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-white rounded-lg text-xs focus:outline-none" placeholder="Harga Satuan Tier (Rp)">
            </div>
            <button type="button" onclick="this.closest('.tier-row').remove()" class="text-slate-400 dark:text-slate-500 hover:text-red-500"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
    tierGlobalIndex++;
    if(typeof lucide !== 'undefined') lucide.createIcons();
}

function removeSizeRow(btn) {
    const rows = document.querySelectorAll('.size-row');
    if (rows.length > 1) { 
        btn.closest('.size-row').remove(); 
    } else { 
        alert('Minimal harus menyertakan 1 ukuran produk.'); 
    }
}

function setRequireFile(val) {
    document.getElementById('requireFileInput').value = val;
    const labelReq = document.getElementById('labelRequire');
    const labelNo = document.getElementById('labelNoRequire');
    
    if (val === 1) {
        labelReq.className = "flex items-center gap-3 p-3.5 border-2 rounded-xl cursor-pointer transition-all border-admin bg-admin/5 dark:border-red-500 dark:bg-red-500/5";
        labelNo.className = "flex items-center gap-3 p-3.5 border-2 rounded-xl cursor-pointer transition-all border-slate-200 dark:border-slate-700 hover:border-emerald-300 dark:hover:border-slate-600";
    } else {
        labelNo.className = "flex items-center gap-3 p-3.5 border-2 rounded-xl cursor-pointer transition-all border-emerald-500 bg-emerald-50 dark:border-emerald-500/80 dark:bg-emerald-950/10";
        labelReq.className = "flex items-center gap-3 p-3.5 border-2 rounded-xl cursor-pointer transition-all border-slate-200 dark:border-slate-700 hover:border-admin/30 dark:hover:border-slate-600";
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if(typeof lucide !== 'undefined') lucide.createIcons();
});
</script>

