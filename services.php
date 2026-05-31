<?php
$pageTitle = 'Layanan Cetak - CetakKu';
require_once __DIR__ . '/config/db.php';

// Ambil semua kategori unik dari tabel categories
$kategoriResult = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$kategoriList   = $kategoriResult->fetchAll();

// Parameter filter dari URL & Sanitisasi Awal
$searchQuery      = trim($_GET['q'] ?? '');
$selectedKategori = trim($_GET['kategori'] ?? '');
$hargaMin         = $_GET['harga_min'] ?? '';
$hargaMax         = $_GET['harga_max'] ?? '';

// Validasi harga agar konsisten dengan query SQL
$hasHargaMin = is_numeric($hargaMin) && $hargaMin >= 0;
$hasHargaMax = is_numeric($hargaMax) && $hargaMax >= 0;

// Cek apakah ada filter aktif
$isFiltered = !empty($searchQuery) || !empty($selectedKategori) || $hasHargaMin || $hasHargaMax;

// Build query dengan prepared statement
$where  = ["1=1"];
$params = [];

if (!empty($searchQuery)) {
    $where[]  = "(nama LIKE ? OR deskripsi LIKE ? OR category_name LIKE ?)";
    $params[] = "%{$searchQuery}%";
    $params[] = "%{$searchQuery}%";
    $params[] = "%{$searchQuery}%";
}

if (!empty($selectedKategori)) {
    $where[]  = "category_name = ?";
    $params[] = $selectedKategori;
}

if ($hasHargaMin) {
    $where[] = "calculated_min_price >= ?";
    $params[] = (float)$hargaMin;
}

if ($hasHargaMax) {
    $where[] = "calculated_min_price <= ?"; 
    $params[] = (float)$hargaMax;
}

$whereClause = implode(' AND ', $where);

$baseSql = "
    SELECT p.*, c.name AS category_name, c.icon AS category_icon,
           COALESCE(min_t.min_price, p.harga) AS calculated_min_price,
           COALESCE(max_t.max_price, p.harga) AS calculated_max_price
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN (
        SELECT product_id, MAX(price) as max_price FROM product_sizes GROUP BY product_id
    ) max_t ON max_t.product_id = p.id
    LEFT JOIN (
        SELECT product_id, MIN(price) as min_price FROM (
            SELECT product_id, price FROM product_sizes
            UNION ALL
            SELECT ps.product_id, pst.price FROM product_size_tiers pst INNER JOIN product_sizes ps ON pst.product_size_id = ps.id
        ) AS all_prices
        GROUP BY product_id
    ) min_t ON min_t.product_id = p.id
";

$sql = "SELECT * FROM ({$baseSql}) AS filtered_products WHERE {$whereClause} ORDER BY category_name ASC, nama ASC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (Exception $e) {
    die("Terjadi kesalahan database: " . $e->getMessage());
}

$kategoriCounts = [];
$stmtCnt = $pdo->query("SELECT category_id, COUNT(*) as cnt FROM products GROUP BY category_id");
while ($row = $stmtCnt->fetch()) {
    $kategoriCounts[$row['category_id']] = (int)$row['cnt'];
}

require_once __DIR__ . '/includes/header.php';
?>

    <div class="min-h-screen bg-gray-50 dark:bg-slate-900 text-gray-900 dark:text-gray-100 transition-colors duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

            <div class="mb-8 fade-up">
                <div class="flex items-center gap-2 text-xs sm:text-sm text-gray-400 dark:text-gray-500 mb-3">
                    <a href="index.php" class="hover:text-primary transition-colors">Beranda</a>
                    <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                    <span class="text-gray-700 dark:text-gray-300 font-medium">Layanan Cetak</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-gray-900 dark:text-white">Layanan Cetak</h1>
                <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">Temukan layanan percetakan sesuai kebutuhan Anda</p>
            </div>

            <div class="flex flex-col lg:flex-row gap-8">

                <aside id="filterSidebar" class="w-full lg:w-72 flex-shrink-0 hidden lg:block fade-up">
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 shadow-sm overflow-hidden lg:sticky lg:top-24 transition-all duration-300">

                        <div class="hidden lg:flex px-5 py-4 border-b border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-800/60 items-center justify-between">
                            <h2 class="font-bold text-gray-900 dark:text-white flex items-center gap-2 text-sm sm:text-base">
                                <i data-lucide="sliders-horizontal" class="w-4 h-4 text-primary"></i> Filter Layanan
                            </h2>
                            <?php if ($isFiltered): ?>
                                <a href="services.php" class="text-xs text-primary dark:text-red-400 font-bold hover:underline">Reset</a>
                            <?php endif; ?>
                        </div>

                        <form method="GET" action="services.php" id="filterForm" class="p-5 space-y-6">
                            <div>
                                <label class="block text-[11px] font-bold text-gray-400 dark:text-gray-400 uppercase tracking-wider mb-2">Cari Layanan</label>
                                <div class="relative">
                                    <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 dark:text-gray-500"></i>
                                    <input type="text" name="q" id="searchInput" value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"
                                           placeholder="Nama layanan..."
                                           class="w-full pl-10 pr-9 py-2.5 bg-white dark:bg-slate-700 border border-gray-200 dark:border-slate-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-primary/20 dark:focus:ring-primary/40 focus:border-primary transition-all">
                                    <?php if (!empty($searchQuery)): ?>
                                        <button type="button" id="clearSearchBtn" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 dark:text-gray-500 hover:text-red-500 dark:hover:text-red-400 transition-colors" title="Hapus pencarian">
                                            <i data-lucide="x" class="w-4 h-4"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-gray-400 dark:text-gray-400 uppercase tracking-wider mb-3">Kategori</label>
                                <div class="space-y-1 max-h-[280px] overflow-y-auto pr-1">
                                    <?php 
                                    $allCatQuery = http_build_query(array_filter(['q' => $searchQuery, 'harga_min' => $hargaMin, 'harga_max' => $hargaMax]));
                                    ?>
                                    <a href="services.php?<?= htmlspecialchars($allCatQuery, ENT_QUOTES, 'UTF-8') ?>"
                                       class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all <?= empty($selectedKategori) ? 'bg-primary/10 text-primary dark:bg-primary/20 dark:text-red-400 border border-primary/10' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700/60' ?>">
                                        <span class="flex items-center gap-2">
                                            <i data-lucide="layout-grid" class="w-4 h-4"></i> Semua Layanan
                                        </span>
                                        <span class="text-xs <?= empty($selectedKategori) ? 'font-bold' : 'text-gray-400' ?>"><?= array_sum($kategoriCounts) ?></span>
                                    </a>

                                    <?php foreach ($kategoriList as $cat):
                                        $isActive = $selectedKategori === $cat['name'];
                                        $count    = $kategoriCounts[$cat['id']] ?? 0;
                                        $catQuery = http_build_query(array_filter(['q' => $searchQuery, 'kategori' => $cat['name'], 'harga_min' => $hargaMin, 'harga_max' => $hargaMax]));
                                    ?>
                                        <a href="services.php?<?= htmlspecialchars($catQuery, ENT_QUOTES, 'UTF-8') ?>"
                                           class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive ? 'bg-primary/10 text-primary dark:bg-primary/20 dark:text-red-400 border border-primary/10' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700/60' ?>">
                                            <span class="flex items-center gap-2">
                                                <i data-lucide="<?= htmlspecialchars($cat['icon'] ?: 'printer', ENT_QUOTES, 'UTF-8') ?>" class="w-4 h-4"></i> <?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                            <span class="text-xs <?= $isActive ? 'font-bold' : 'text-gray-400' ?>"><?= $count ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-gray-400 dark:text-gray-400 uppercase tracking-wider mb-3">Rentang Harga</label>
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-400">Rp</span>
                                        <input type="number" name="harga_min" value="<?= htmlspecialchars($hargaMin, ENT_QUOTES, 'UTF-8') ?>"
                                               placeholder="Min" min="0"
                                               class="w-full pl-9 pr-2 py-2.5 bg-white dark:bg-slate-700 border border-gray-200 dark:border-slate-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all">
                                    </div>
                                    <span class="text-gray-300 dark:text-slate-600">—</span>
                                    <div class="flex-1 relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-400">Rp</span>
                                        <input type="number" name="harga_max" value="<?= htmlspecialchars($hargaMax, ENT_QUOTES, 'UTF-8') ?>"
                                               placeholder="Max" min="0"
                                               class="w-full pl-9 pr-2 py-2.5 bg-white dark:bg-slate-700 border border-gray-200 dark:border-slate-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all">
                                    </div>
                                </div>
                            </div>

                            <div class="flex gap-2 pt-2 border-t border-gray-100 dark:border-slate-700/60">
                                <button type="submit"
                                        class="flex-1 py-2.5 bg-primary hover:bg-red-500 text-white font-bold rounded-xl transition-all text-sm shadow-md shadow-primary/10 flex items-center justify-center gap-1.5">
                                    <i data-lucide="filter" class="w-4 h-4"></i> Terapkan
                                </button>
                                <a href="services.php"
                                   class="px-4 py-2.5 border border-gray-200 dark:border-slate-600 text-gray-600 dark:text-gray-300 font-medium rounded-xl hover:bg-gray-50 dark:hover:bg-slate-700 transition-all text-sm">
                                    Reset
                                </a>
                            </div>
                        </form>
                    </div>
                </aside>

                <main class="flex-1 min-w-0 fade-up" style="transition-delay:0.1s">

                    <button id="mobileFilterBtn" class="lg:hidden w-full mb-5 inline-flex items-center justify-center gap-2 px-5 py-3.5 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-xl shadow-sm font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-slate-700/80 transition-all relative">
                        <i data-lucide="sliders-horizontal" class="w-5 h-5 text-primary"></i>
                        <span id="filterBtnText">Tampilkan Filter</span>
                        <?php if ($isFiltered): ?>
                            <span class="absolute top-3 right-4 w-2 h-2 bg-primary rounded-full animate-ping"></span>
                        <?php endif; ?>
                    </button>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
                        <div>
                            <?php if (!empty($selectedKategori)): ?>
                                <h2 class="text-lg sm:text-xl font-black text-gray-900 dark:text-white flex items-center gap-2">
                                    <span class="w-1.5 h-5 bg-primary rounded-full"></span>
                                    Kategori: <?= htmlspecialchars($selectedKategori, ENT_QUOTES, 'UTF-8') ?>
                                </h2>
                            <?php elseif (!empty($searchQuery)): ?>
                                <h2 class="text-lg sm:text-xl font-black text-gray-900 dark:text-white flex items-center gap-2">
                                    <span class="w-1.5 h-5 bg-primary rounded-full"></span>
                                    Hasil pencarian: "<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"
                                </h2>
                            <?php else: ?>
                                <h2 class="text-lg sm:text-xl font-black text-gray-900 dark:text-white flex items-center gap-2">
                                    <span class="w-1.5 h-5 bg-primary rounded-full"></span>
                                    Semua Layanan Cetak
                                </h2>
                            <?php endif; ?>
                            <p class="text-xs sm:text-sm text-gray-400 dark:text-gray-500 mt-0.5"><?= count($products) ?> layanan ditemukan</p>
                        </div>
                    </div>

                    <?php if (empty($products)): ?>
                        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 p-12 text-center transition-colors duration-300">
                            <div class="w-16 h-16 bg-gray-50 dark:bg-slate-700/50 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-gray-100 dark:border-slate-600">
                                <i data-lucide="search-x" class="w-8 h-8 text-gray-300 dark:text-slate-500"></i>
                            </div>
                            <h3 class="text-base font-bold text-gray-800 dark:text-gray-200 mb-1">Layanan Tidak Ditemukan</h3>
                            <p class="text-gray-400 dark:text-gray-500 text-xs mb-5 max-w-xs mx-auto">Tidak ada katalog cetak yang sesuai kriteria pencarian Anda saat ini.</p>
                            <a href="services.php" class="inline-flex items-center gap-1.5 px-4 py-2 bg-primary text-white text-xs font-bold rounded-xl hover:bg-primary-dark transition-all shadow-sm">
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> Reset Filter
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-5">
                            <?php foreach ($products as $i => $p):
                                $catIcon = $p['category_icon'] ?: 'printer';
                                $catName = $p['category_name'] ?: 'Umum';

                                $fullStars  = floor($p['rating'] ?? 0);
                                $halfStar   = (($p['rating'] ?? 0) - $fullStars) >= 0.3;
                                $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);

                                $minPrice = $p['calculated_min_price'] ?? $p['harga'];
                                $maxPrice = $p['calculated_max_price'] ?? $p['harga'];

                                $hargaDisplay = formatRupiah($minPrice);
                                if (!empty($maxPrice) && $maxPrice > $minPrice) {
                                    $hargaDisplay = formatRupiah($minPrice) . ' - ' . formatRupiah($maxPrice);
                                }
                                $satuanDisplay = '/' . ($p['satuan'] ?? 'pcs');
                            ?>
                                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700/80 overflow-hidden card-hover shadow-sm group transition-all duration-300 flex flex-col justify-between" style="transition-delay:<?= ($i%6)*0.05 ?>s">
                                    <div>
                                        <div class="relative h-44 bg-gray-100 dark:bg-slate-700 overflow-hidden border-b border-gray-100 dark:border-slate-700">
                                            <img src="<?= htmlspecialchars($p['gambar'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($p['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                                 loading="lazy"
                                                 onerror="this.style.display='none'; this.parentElement.classList.add('animate-pulse'); this.parentElement.innerHTML+='<div class=\'flex flex-col items-center justify-center h-full\'><i data-lucide=\'image\' class=\'w-10 h-10 text-gray-300 dark:text-slate-600 mb-1\'></i><span class=\'text-[11px] text-gray-400 font-semibold tracking-wider uppercase\'>Arafah Printing</span></div>';lucide.createIcons();">
                                            <span class="absolute top-3 left-3 inline-flex items-center gap-1.5 px-2.5 py-1 bg-white/90 dark:bg-slate-900/90 backdrop-blur-sm rounded-lg text-[11px] font-bold text-gray-700 dark:text-gray-300 shadow-sm transition-transform group-hover:-translate-y-0.5 duration-300">
                                                <i data-lucide="<?= htmlspecialchars($catIcon, ENT_QUOTES, 'UTF-8') ?>" class="w-3.5 h-3.5 text-primary dark:text-red-400"></i> <?= htmlspecialchars($catName, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </div>

                                        <div class="p-4 pb-2">
                                            <h3 class="font-bold text-gray-900 dark:text-white text-[15px] leading-snug line-clamp-2 min-h-[2.5rem] group-hover:text-primary dark:group-hover:text-red-400 transition-colors">
                                                <?= htmlspecialchars($p['nama'], ENT_QUOTES, 'UTF-8') ?>
                                            </h3>

                                            <div class="flex items-center gap-1.5 mt-2">
                                                <div class="flex items-center gap-0.5">
                                                    <?php for ($s = 0; $s < $fullStars; $s++): ?>
                                                        <i data-lucide="star" class="w-3.5 h-3.5 text-amber-400 fill-amber-400"></i>
                                                    <?php endfor; ?>
                                                    <?php if ($halfStar): ?>
                                                        <i data-lucide="star-half" class="w-3.5 h-3.5 text-amber-400 fill-amber-400"></i>
                                                    <?php endif; ?>
                                                    <?php for ($s = 0; $s < $emptyStars; $s++): ?>
                                                        <i data-lucide="star" class="w-3.5 h-3.5 text-gray-200 dark:text-slate-600"></i>
                                                    <?php endfor; ?>
                                                </div>
                                                <span class="text-xs font-bold text-gray-500 dark:text-gray-400 mt-0.5"><?= number_format($p['rating'] ?? 0, 1) ?></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="p-4 pt-2">
                                        <div class="mb-3.5">
                                            <span class="block text-[10px] text-gray-400 dark:text-gray-500 font-bold uppercase tracking-wider mb-0.5">Mulai Harga</span>
                                            <span class="text-base font-extrabold text-primary dark:text-red-400 tracking-tight"><?= htmlspecialchars($hargaDisplay, ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="text-xs text-gray-400 dark:text-gray-500 font-semibold"><?= htmlspecialchars($satuanDisplay, ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>

                                        <?php if (isLoggedIn() && !isAdmin()): ?>
                                            <a href="order.php?product_id=<?= (int)$p['id'] ?>"
                                               class="w-full inline-flex items-center justify-center gap-2 py-2.5 bg-primary hover:bg-red-500 text-white font-bold rounded-xl transition-all shadow-md shadow-primary/10 text-sm group/btn">
                                                <i data-lucide="shopping-cart" class="w-4 h-4 group-hover/btn:scale-110 transition-transform"></i> Pesan Sekarang
                                            </a>
                                        <?php elseif (isAdmin()): ?>
                                            <span class="w-full inline-flex items-center justify-center gap-2 py-2.5 bg-gray-50 dark:bg-slate-700/50 text-gray-400 dark:text-slate-500 font-bold rounded-xl text-xs border border-dashed border-gray-200 dark:border-slate-600 cursor-default">
                                                <i data-lucide="eye-off" class="w-4 h-4"></i> Pratinjau Admin
                                            </span>
                                        <?php else: ?>
                                            <a href="login.php"
                                               class="w-full inline-flex items-center justify-center gap-2 py-2.5 border border-primary/30 text-primary dark:text-red-400 dark:border-red-400/30 font-bold rounded-xl hover:bg-primary hover:text-white dark:hover:bg-primary dark:hover:text-white transition-all text-sm">
                                                <i data-lucide="log-in" class="w-4 h-4"></i> Masuk & Order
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
    (function() {
        const filterSidebar = document.getElementById('filterSidebar');
        const mobileFilterBtn = document.getElementById('mobileFilterBtn');
        const filterBtnText = document.getElementById('filterBtnText');
        const filterForm = document.getElementById('filterForm');
        const searchInput = document.getElementById('searchInput');
        const clearSearchBtn = document.getElementById('clearSearchBtn');
        const hargaMinInput = filterForm.querySelector('input[name="harga_min"]');
        const hargaMaxInput = filterForm.querySelector('input[name="harga_max"]');

        if (mobileFilterBtn && filterSidebar) {
            mobileFilterBtn.addEventListener('click', () => {
                const isHidden = filterSidebar.classList.contains('hidden');
                if (isHidden) {
                    filterSidebar.classList.remove('hidden');
                    filterSidebar.classList.add('block');
                    filterBtnText.textContent = 'Sembunyikan Filter';
                    
                    mobileFilterBtn.classList.add('border-primary', 'text-primary', 'bg-primary/5', 'dark:bg-primary/10', 'dark:border-primary', 'dark:text-primary');
                    mobileFilterBtn.classList.remove('border-gray-200', 'text-gray-700', 'bg-white', 'dark:border-slate-700', 'dark:text-gray-200', 'dark:bg-slate-800');
                    
                    filterSidebar.scrollIntoView({ behavior: 'smooth', block: 'start' });
                } else {
                    filterSidebar.classList.add('hidden');
                    filterSidebar.classList.remove('block');
                    filterBtnText.textContent = 'Tampilkan Filter';
                    
                    mobileFilterBtn.classList.remove('border-primary', 'text-primary', 'bg-primary/5', 'dark:bg-primary/10', 'dark:border-primary', 'dark:text-primary');
                    mobileFilterBtn.classList.add('border-gray-200', 'text-gray-700', 'bg-white', 'dark:border-slate-700', 'dark:text-gray-200', 'dark:bg-slate-800');
                }
            });
        }

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) {
                filterSidebar.classList.remove('hidden');
                filterSidebar.classList.add('lg:block');
                if (mobileFilterBtn) {
                    filterBtnText.textContent = 'Tampilkan Filter';
                    mobileFilterBtn.classList.remove('border-primary', 'text-primary', 'bg-primary/5', 'dark:bg-primary/10', 'dark:border-primary', 'dark:text-primary');
                    mobileFilterBtn.classList.add('border-gray-200', 'text-gray-700', 'bg-white', 'dark:border-slate-700', 'dark:text-gray-200', 'dark:bg-slate-800');
                }
            } else {
                if (mobileFilterBtn && !mobileFilterBtn.classList.contains('border-primary')) {
                    filterSidebar.classList.add('hidden');
                }
            }
        });

        let debounceTimer;
        
        // Mencegah debounce dobel ketika menekan tombol 'Enter' manual
        filterForm.addEventListener('submit', () => {
            clearTimeout(debounceTimer);
        });

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    filterForm.submit();
                }, 700);
            });
        }

        if (clearSearchBtn && searchInput) {
            clearSearchBtn.addEventListener('click', () => {
                searchInput.value = '';
                filterForm.submit();
            });
        }

        [hargaMinInput, hargaMaxInput].forEach(input => {
            if (input) {
                input.addEventListener('change', () => {
                    filterForm.submit();
                });
            }
        });
    })();
    </script>

<script>lucide.createIcons();</script>