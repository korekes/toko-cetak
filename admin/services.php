<?php
 $pageTitle = 'Layanan Cetak - CetakKu';
require_once __DIR__ . '/../config/db.php';

// Ambil semua kategori unik
 $kategoriResult = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
 $kategoriList   = $kategoriResult->fetchAll();

// Parameter filter dari URL
 $searchQuery   = trim($_GET['q'] ?? '');
 $selectedKategori = $_GET['kategori'] ?? '';
 $hargaMin      = $_GET['harga_min'] ?? '';
 $hargaMax      = $_GET['harga_max'] ?? '';

// Build query dengan prepared statement
 $where  = ["1=1"];
 $params = [];

if (!empty($searchQuery)) {
    $where[]  = "(p.nama LIKE ? OR p.deskripsi LIKE ? OR p.kategori LIKE ?)";
    $params[] = "%{$searchQuery}%";
    $params[] = "%{$searchQuery}%";
    $params[] = "%{$searchQuery}%";
}

if (!empty($selectedKategori)) {
    $where[]  = "p.kategori = ?";
    $params[] = $selectedKategori;
}

if (is_numeric($hargaMin) && $hargaMin >= 0) {
    $where[]  = "p.harga >= ?";
    $params[] = (float)$hargaMin;
}

if (is_numeric($hargaMax) && $hargaMax >= 0) {
    $where[]  = "p.harga <= ?";
    $params[] = (float)$hargaMax;
}

 $whereClause = implode(' AND ', $where);

 $sql = "SELECT * FROM products p WHERE {$whereClause} ORDER BY p.kategori ASC, p.nama ASC";
 $stmt = $pdo->prepare($sql);
 $stmt->execute($params);
 $products = $stmt->fetchAll();

// Hitung jumlah per kategori untuk badge
 $kategoriCounts = [];
 $stmtCnt = $pdo->query("SELECT category_id, COUNT(*) as cnt FROM products GROUP BY category_id");
while ($row = $stmtCnt->fetch()) {
    $kategoriCounts[$row['category_id']] = (int)$row['cnt'];
}


require_once __DIR__ . '/../includes/header.php';
?>

    <div class="min-h-screen bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

            <!-- Breadcrumb & Header -->
            <div class="mb-6 fade-up">
                <div class="flex items-center gap-2 text-sm text-gray-400 mb-3">
                    <a href="index.php" class="hover:text-primary transition-colors">Beranda</a>
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    <span class="text-gray-700 font-medium">Layanan Cetak</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-gray-900">Layanan Cetak</h1>
                <p class="text-gray-500 text-sm mt-1">Temukan layanan percetakan sesuai kebutuhan Anda</p>
            </div>

            <div class="flex flex-col lg:flex-row gap-8">

                <!-- ============================================ -->
                <!-- SIDEBAR FILTER -->
                <!-- ============================================ -->
                <aside class="w-full lg:w-72 flex-shrink-0 fade-up">
                    <div class="bg-white rounded-2xl border border-surface-border shadow-sm overflow-hidden sticky top-24">

                        <!-- Judul Sidebar -->
                        <div class="px-5 py-4 border-b border-surface-border bg-gray-50">
                            <h2 class="font-bold text-gray-900 flex items-center gap-2">
                                <i data-lucide="sliders-horizontal" class="w-5 h-5 text-primary"></i> Filter Layanan
                            </h2>
                        </div>

                        <form method="GET" action="services.php" id="filterForm" class="p-5 space-y-6">

                            <!-- Search -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Cari Layanan</label>
                                <div class="relative">
                                    <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"></i>
                                    <input type="text" name="q" value="<?= htmlspecialchars($searchQuery) ?>"
                                           placeholder="Nama layanan..."
                                           class="w-full pl-10 pr-9 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all">
                                    <?php if (!empty($searchQuery)): ?>
                                        <a href="services.php?<?= http_build_query(array_filter(['kategori' => $selectedKategori, 'harga_min' => $hargaMin, 'harga_max' => $hargaMax])) ?>"
                                           class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-red-500 transition-colors" title="Hapus pencarian">
                                            <i data-lucide="x" class="w-4 h-4"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Kategori -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Kategori</label>
                                <div class="space-y-1.5">
                                    <!-- Semua -->
                                    <a href="services.php?<?= http_build_query(array_filter(['q' => $searchQuery, 'harga_min' => $hargaMin, 'harga_max' => $hargaMax])) ?>"
                                       class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all <?= empty($selectedKategori) ? 'bg-primary/10 text-primary border border-primary/20' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-800' ?>">
                                        <span class="flex items-center gap-2">
                                            <i data-lucide="layout-grid" class="w-4 h-4"></i> Semua
                                        </span>
                                        <span class="text-xs <?= empty($selectedKategori) ? 'text-primary font-bold' : 'text-gray-400' ?>"><?= array_sum($kategoriCounts) ?></span>
                                    </a>

                                    <?php foreach ($kategoriList as $cat): 
                                        $isActive = isset($_GET['kategori']) && $_GET['kategori'] === $cat['name'];
                                        $count = $kategoriCounts[$cat['id']] ?? 0;
                                    ?>
                                        <a href="services.php?<?= http_build_query(array_filter(['q' => $searchQuery, 'kategori' => $cat['name'], 'harga_min' => $hargaMin, 'harga_max' => $hargaMax])) ?>"
                                        class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive ? 'bg-primary/10 text-primary border border-primary/20' : 'text-gray-600 hover:bg-gray-50' ?>">
                                            <span class="flex items-center gap-2">
                                                <i data-lucide="<?= $cat['icon'] ?>" class="w-4 h-4"></i> <?= $cat['name'] ?>
                                            </span>
                                            <span class="text-xs <?= $isActive ? 'text-primary font-bold' : 'text-gray-400' ?>"><?= $count ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Rentang Harga -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Rentang Harga</label>
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400">Rp</span>
                                        <input type="number" name="harga_min" value="<?= htmlspecialchars($hargaMin) ?>"
                                               placeholder="Min" min="0"
                                               class="w-full pl-9 pr-2 py-2.5 border border-gray-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all">
                                    </div>
                                    <span class="text-gray-300">—</span>
                                    <div class="flex-1 relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400">Rp</span>
                                        <input type="number" name="harga_max" value="<?= htmlspecialchars($hargaMax) ?>"
                                               placeholder="Max" min="0"
                                               class="w-full pl-9 pr-2 py-2.5 border border-gray-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all">
                                    </div>
                                </div>
                            </div>

                            <!-- Tombol Aksi -->
                            <div class="flex gap-2">
                                <button type="submit"
                                        class="flex-1 py-2.5 bg-primary text-white font-bold rounded-xl hover:bg-primary-dark transition-all text-sm shadow-md shadow-primary/20 flex items-center justify-center gap-1.5">
                                    <i data-lucide="filter" class="w-4 h-4"></i> Terapkan
                                </button>
                                <a href="services.php"
                                   class="px-4 py-2.5 border border-gray-200 text-gray-600 font-medium rounded-xl hover:bg-gray-50 transition-all text-sm">
                                    Reset
                                </a>
                            </div>
                        </form>
                    </div>
                </aside>

                <!-- ============================================ -->
                <!-- KONTEN UTAMA: DAFTAR LAYANAN -->
                <!-- ============================================ -->
                <main class="flex-1 min-w-0 fade-up" style="transition-delay:0.1s">

                    <!-- Header Hasil -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
                        <div>
                            <?php if (!empty($selectedKategori)): ?>
                                <h2 class="text-xl font-black text-gray-900 flex items-center gap-2">
                                    <span class="w-1.5 h-6 bg-primary rounded-full"></span>
                                    Kategori: <?= htmlspecialchars($selectedKategori) ?>
                                </h2>
                            <?php elseif (!empty($searchQuery)): ?>
                                <h2 class="text-xl font-black text-gray-900 flex items-center gap-2">
                                    <span class="w-1.5 h-6 bg-primary rounded-full"></span>
                                    Hasil pencarian: "<?= htmlspecialchars($searchQuery) ?>"
                                </h2>
                            <?php else: ?>
                                <h2 class="text-xl font-black text-gray-900 flex items-center gap-2">
                                    <span class="w-1.5 h-6 bg-primary rounded-full"></span>
                                    Semua Layanan
                                </h2>
                            <?php endif; ?>
                            <p class="text-sm text-gray-400 mt-0.5"><?= count($products) ?> layanan ditemukan</p>
                        </div>
                    </div>

                    <?php if (empty($products)): ?>
                        <!-- Empty State -->
                        <div class="bg-white rounded-2xl border border-surface-border p-12 text-center">
                            <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-5">
                                <i data-lucide="search-x" class="w-9 h-9 text-gray-300"></i>
                            </div>
                            <h3 class="text-lg font-bold text-gray-700 mb-2">Layanan Tidak Ditemukan</h3>
                            <p class="text-gray-400 text-sm mb-5 max-w-sm mx-auto">Tidak ada layanan yang sesuai dengan filter Anda. Coba ubah kriteria pencarian atau reset filter.</p>
                            <a href="services.php" class="inline-flex items-center gap-2 px-5 py-2.5 bg-primary text-white font-bold rounded-xl hover:bg-primary-dark transition-all text-sm">
                                <i data-lucide="rotate-ccw" class="w-4 h-4"></i> Reset Filter
                            </a>
                        </div>
                    <?php else: ?>
                        <!-- Grid Layanan -->
                        <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-5">
                            <?php foreach ($products as $i => $p):
                                // Tentukan ikon kategori
                                $icons = [
                                    'Fotokopi'          => 'copy',
                                    'Cetak Banner'      => 'maximize',
                                    'Cetak Undangan'    => 'mail-heart',
                                    'Cetak Kartu Nama'  => 'credit-card',
                                    'Cetak Brosur'      => 'book-open',
                                    'Cetak Stiker'      => 'sticker',
                                    'Cetak ATK'         => 'pen-tool',
                                ];
                                $catIcon = $icons[$p['kategori']] ?? 'printer';

                                // Rating bintang
                                $fullStars  = floor($p['rating']);
                                $halfStar   = ($p['rating'] - $fullStars) >= 0.3;
                                $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);

                                // Harga range display
                                $hargaDisplay = formatRupiah($p['harga']);
                                if (!empty($p['harga_max']) && $p['harga_max'] > $p['harga']) {
                                    $hargaDisplay = formatRupiah($p['harga']) . ' - ' . formatRupiah($p['harga_max']);
                                }
                                $satuanDisplay = '/' . ($p['satuan'] ?? 'pcs');
                            ?>
                                <div class="bg-white rounded-2xl border border-surface-border overflow-hidden card-hover shadow-sm group flex flex-col h-full" style="transition-delay:<?= ($i%6)*0.06 ?>s">

                                    <!-- Gambar Produk -->
                                    <div class="relative h-44 bg-gray-100 overflow-hidden">
                                        <img src="../<?= htmlspecialchars($p['gambar']) ?>" alt="<?= htmlspecialchars($p['nama']) ?>"
                                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                             loading="lazy"
                                             onerror="this.style.display='none'; this.parentElement.innerHTML+='<div class=\'flex flex-col items-center justify-center h-full\'><i data-lucide=\'printer\' class=\'w-12 h-12 text-gray-200 mb-2\'></i><span class=\'text-xs text-gray-300\'>No Image</span></div>';lucide.createIcons();">
                                        <!-- Badge Kategori -->
                                        <span class="absolute top-3 left-3 inline-flex items-center gap-1 px-2.5 py-1 bg-white/90 backdrop-blur-sm rounded-lg text-[11px] font-bold text-gray-700 shadow-sm">
                                            <i data-lucide="<?= $catIcon ?>" class="w-3 h-3 text-primary"></i> <?= htmlspecialchars($p['kategori']) ?>
                                        </span>
                                    </div>

                                    <!-- Info Produk -->
                                    <div class="p-4 flex flex-col flex-1">
                                        <h3 class="font-bold text-gray-900 text-[15px] leading-snug mb-1.5 line-clamp-2 min-h-[2.5rem]">
                                            <?= htmlspecialchars($p['nama']) ?>
                                        </h3>

                                        <!-- Rating -->
                                        <div class="flex items-center gap-1.5 mb-3">
                                            <div class="flex items-center gap-0.5">
                                                <?php for ($s = 0; $s < $fullStars; $s++): ?>
                                                    <i data-lucide="star" class="w-3.5 h-3.5 text-amber-400 fill-amber-400"></i>
                                                <?php endfor; ?>
                                                <?php if ($halfStar): ?>
                                                    <i data-lucide="star-half" class="w-3.5 h-3.5 text-amber-400 fill-amber-400"></i>
                                                <?php endif; ?>
                                                <?php for ($s = 0; $s < $emptyStars; $s++): ?>
                                                    <i data-lucide="star" class="w-3.5 h-3.5 text-gray-200"></i>
                                                <?php endfor; ?>
                                            </div>
                                            <span class="text-xs font-semibold text-gray-600"><?= number_format($p['rating'], 1) ?></span>
                                        </div>

                                        <!-- Harga -->
                                        <div class="mb-4">
                                            <span class="text-10 font-black text-primary"><?= $hargaDisplay ?></span>
                                            <span class="text-10 text-gray-400 font-medium"><?= $satuanDisplay ?></span>
                                        </div>

                                        <!-- Tombol -->
                                        <?php if (isLoggedIn() && !isAdmin()): ?>
                                            <a href="order.php?product_id=<?= $p['id'] ?>"
                                               class="mt-auto w-full inline-flex items-center justify-center gap-2 py-2.5 bg-primary text-white font-bold rounded-xl hover:bg-primary-dark transition-all shadow-md shadow-primary/20 text-sm group/btn">
                                                <i data-lucide="shopping-cart" class="w-4 h-4 group-hover/btn:scale-110 transition-transform"></i> Pesan
                                            </a>
                                        <?php elseif (isAdmin()): ?>
                                            <span class="mt-auto w-full inline-flex items-center justify-center gap-2 py-2.5 bg-gray-100 text-gray-400 font-semibold rounded-xl text-sm cursor-default">
                                                <i data-lucide="eye-off" class="w-4 h-4"></i> Mode Admin
                                            </span>
                                        <?php else: ?>
                                            <a href="login.php"
                                               class="mt-auto w-full inline-flex items-center justify-center gap-2 py-2.5 border border-primary text-primary font-bold rounded-xl hover:bg-primary hover:text-white transition-all text-sm">
                                                <i data-lucide="log-in" class="w-4 h-4"></i> Masuk untuk Pesan
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </main>
            </div>
        </div>
    </div>

    <script>
    // ============================================
    // Live search: submit otomatis saat mengetik
    // dengan debounce 500ms
    // ============================================
    (function() {
        const form = document.getElementById('filterForm');
        const searchInput = form.querySelector('input[name="q"]');

        let debounceTimer;

        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                form.submit();
            }, 600);
        });

        // Harga min/max juga auto-submit saat berubah
        const hargaMinInput = form.querySelector('input[name="harga_min"]');
        const hargaMaxInput = form.querySelector('input[name="harga_max"]');

        [hargaMinInput, hargaMaxInput].forEach(input => {
            input.addEventListener('change', () => {
                form.submit();
            });
        });
    })();
    </script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>