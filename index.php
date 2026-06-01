<?php
$pageTitle = 'Arafah - Percetakan Online Terpercaya';
require_once __DIR__ . '/includes/header.php';

// Ambil data produk
$queryPopuler = "SELECT id, nama, deskripsi, harga, gambar FROM products ORDER BY id DESC LIMIT 4";
$stmt = $pdo->prepare($queryPopuler);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div id="loading-screen" class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-slate-50 dark:bg-slate-900 transition-all duration-500">
    <div class="relative flex items-center justify-center">
        <div class="w-16 h-16 border-4 border-slate-200 dark:border-slate-700 border-t-admin dark:border-t-red-500 rounded-full animate-spin"></div>
        <div class="absolute text-admin dark:text-red-500">
            <i data-lucide="printer" class="w-6 h-6 animate-pulse"></i>
        </div>
    </div>
    <h2 class="mt-4 text-sm font-bold text-slate-700 dark:text-slate-200 tracking-wide">
        Menyiapkan Dasbor Anda...
    </h2>
    <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">Harap tunggu sebentar</p>
</div>

    <!-- ========== HERO SECTION ========== -->
    <section class="hero-gradient bg-dots relative overflow-hidden transition-colors duration-300">
        <!-- Dekorasi lingkaran -->
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-primary/10 dark:bg-primary/5 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-20 -left-20 w-72 h-72 bg-accent/20 dark:bg-amber-500/5 rounded-full blur-3xl"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 md:py-32">
            <div class="grid md:grid-cols-2 gap-12 items-center">
                <!-- Teks Hero -->
                <div class="fade-up">
                    <div class="inline-flex items-center gap-2 bg-white dark:bg-slate-800 px-4 py-1.5 rounded-full shadow-sm border border-primary/20 dark:border-slate-700 mb-6">
                        <span class="w-2 h-2 bg-primary rounded-full animate-pulse"></span>
                        <span class="text-xs font-semibold text-primary dark:text-red-400 tracking-wide uppercase">Percetakan Online Terpercaya</span>
                    </div>
                    <h1 class="text-4xl md:text-5xl lg:text-6xl font-black text-gray-900 dark:text-white leading-tight tracking-tight">
                        Wujudkan Desain<br>
                        <span class="text-primary dark:text-red-400">Cetak Terbaik</span><br>
                        Anda Bersama Kami
                    </h1>
                    <p class="mt-6 text-base md:text-lg text-gray-600 dark:text-gray-300 leading-relaxed max-w-lg">
                        Dari kartu nama hingga banner besar, kami cetak dengan presisi tinggi dan harga bersahabat. Upload desain, pesan online, terima di rumah.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-4">
                        <a href="services.php" class="inline-flex items-center gap-2 px-7 py-3.5 text-sm font-bold text-white bg-primary rounded-xl hover:bg-red-500 transition-all shadow-lg shadow-primary/30 hover:shadow-xl hover:shadow-primary/40 hover:-translate-y-0.5">
                            <i data-lucide="shopping-bag" class="w-4 h-4"></i> Pesan Sekarang
                        </a>
                        <a href="#keunggulan" class="inline-flex items-center gap-2 px-7 py-3.5 text-sm font-bold text-gray-700 dark:text-gray-200 bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 hover:border-primary dark:hover:border-primary hover:text-primary dark:hover:text-primary transition-all hover:-translate-y-0.5 shadow-sm">
                            <i data-lucide="help-circle" class="w-4 h-4"></i> Pelajari Lebih
                        </a>
                    </div>
                    <!-- Statistik mini -->
                    <div class="mt-12 flex gap-8 border-t border-gray-200/60 dark:border-slate-800 pt-8">
                        <div>
                            <div class="text-2xl md:text-3xl font-black text-gray-900 dark:text-white">5K+</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400 font-semibold mt-1">Pesanan Selesai</div>
                        </div>
                        <div>
                            <div class="text-2xl md:text-3xl font-black text-gray-900 dark:text-white">99%</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400 font-semibold mt-1">Kepuasan Pelanggan</div>
                        </div>
                        <div>
                            <div class="text-2xl md:text-3xl font-black text-gray-900 dark:text-white">24j</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400 font-semibold mt-1">Proses Cepat</div>
                        </div>
                    </div>
                </div>

                <!-- Ilustrasi Hero -->
                <div class="fade-up hidden md:flex justify-center" style="transition-delay:0.2s">
                    <div class="relative group">
                        <div class="w-80 h-80 bg-accent/30 dark:bg-amber-500/10 rounded-3xl rotate-6 absolute inset-0 transition-transform group-hover:rotate-12 duration-300"></div>
                        <div class="w-80 h-80 bg-primary/10 dark:bg-red-500/5 rounded-3xl -rotate-3 absolute inset-0 transition-transform group-hover:-rotate-6 duration-300"></div>
                        <div class="relative w-80 h-80 bg-white dark:bg-slate-800 rounded-3xl shadow-xl dark:border dark:border-slate-700 flex flex-col items-center justify-center p-8 border border-gray-100">
                            <div class="w-16 h-16 bg-primary/10 rounded-2xl flex items-center justify-center mb-4 text-primary">
                                <i data-lucide="printer" class="w-8 h-8"></i>
                            </div>
                            <div class="text-center w-full">
                                <div class="text-xs font-bold text-gray-400 dark:text-gray-400 mb-2 uppercase tracking-wider">Preview Proyek</div>
                                <div class="w-full h-28 bg-gradient-to-br from-primary/10 to-accent/20 dark:from-slate-700 dark:to-slate-900 rounded-xl flex items-center justify-center border border-gray-100 dark:border-slate-700">
                                    <i data-lucide="image" class="w-8 h-8 text-primary/40 dark:text-slate-500"></i>
                                </div>
                                <div class="mt-4 flex items-center gap-2 justify-center">
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping"></span>
                                    <span class="text-xs text-gray-600 dark:text-gray-300 font-bold">Siap Cetak Kilat</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========== KEUNGGULAN ========== -->
    <section id="keunggulan" class="py-20 bg-white dark:bg-slate-900 transition-colors duration-300 border-b border-gray-100 dark:border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16 fade-up">
                <span class="inline-block px-4 py-1 bg-amber-100 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 text-xs font-bold rounded-full uppercase tracking-wider mb-3">Kenapa Kami</span>
                <h2 class="text-3xl md:text-4xl font-black text-gray-900 dark:text-white">Keunggulan Arafah Printing</h2>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php
                $features = [
                    ['icon' => 'zap',         'title' => 'Proses Cepat',   'desc' => 'Pengerjaan 1-3 hari kerja. Pilihan express same day tersedia.'],
                    ['icon' => 'shield-check','title' => 'Kualitas Tinggi','desc' => 'Mesin cetak terbaru dengan resolusi dan akurasi warna terbaik.'],
                    ['icon' => 'truck',       'title' => 'Antar ke Rumah', 'desc' => 'Gratis ongkir untuk wilayah Desa Tempel, Kec. Wedung, Kab. Demak.'],
                    ['icon' => 'wallet',      'title' => 'Harga Terjangkau','desc' => 'Harga ramah kantong. Diskon volume untuk pemesanan grosir.'],
                ];
                foreach ($features as $i => $f): ?>
                    <div class="fade-up p-6 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-gray-100 dark:border-slate-800 card-hover transition-all duration-300" style="transition-delay:<?= $i*0.1 ?>s">
                        <div class="w-12 h-12 bg-primary/10 dark:bg-primary/20 rounded-xl flex items-center justify-center mb-4">
                            <i data-lucide="<?= $f['icon'] ?>" class="w-5 h-5 text-primary"></i>
                        </div>
                        <h3 class="font-bold text-gray-900 dark:text-white mb-2"><?= $f['title'] ?></h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= $f['desc'] ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ========== PRODUK POPULER ========== -->
    <section class="py-20 bg-slate-50 dark:bg-slate-900/60 transition-colors duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Header Section -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end mb-12 fade-up">
                <div>
                    <span class="inline-block px-4 py-1 bg-red-100 dark:bg-red-500/10 text-admin dark:text-red-400 text-xs font-bold rounded-full uppercase tracking-wider mb-3">Katalog</span>
                    <h2 class="text-3xl md:text-4xl font-black text-slate-900 dark:text-white">Produk Terpopuler</h2>
                </div>
                <a href="services.php" class="mt-4 sm:mt-0 inline-flex items-center gap-1.5 text-sm font-bold text-admin dark:text-red-400 hover:text-admin-light dark:hover:text-red-300 hover:gap-2.5 transition-all">
                    Lihat Semua Layanan <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
            </div>

            <!-- Grid Produk -->
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php if (!empty($products)): ?>
                    <?php foreach ($products as $product): ?>
                        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 overflow-hidden card-hover transition-all duration-300 flex flex-col justify-between shadow-sm">

                            <!-- Area Konten & Foto -->
                            <div>
                                <div class="relative bg-slate-100 dark:bg-slate-700 aspect-[4/3] w-full flex items-center justify-center text-slate-400 overflow-hidden">
                                    <?php if (!empty($product['gambar'])): ?>
                                        <?php 
                                            // Cek apakah di DB tersimpan URL utuh (picsum) atau sekadar path internal (uploads/ / images/)
                                            $gambarPath = (strpos($product['gambar'], 'http') === 0) ? $product['gambar'] : $product['gambar']; 
                                        ?>
                                        <img src="<?= htmlspecialchars($gambarPath) ?>" 
                                             alt="<?= htmlspecialchars($product['nama']) ?>" 
                                             class="object-cover w-full h-full transform hover:scale-105 transition-transform duration-500"
                                             loading="lazy">
                                    <?php else: ?>
                                        <i data-lucide="package" class="w-12 h-12 stroke-1 text-slate-300 dark:text-slate-600"></i>
                                    <?php endif; ?>
                                </div>

                                <div class="p-5">
                                    <h3 class="font-bold text-slate-900 dark:text-white line-clamp-1 mb-1">
                                        <?= htmlspecialchars($product['nama'] ?? 'Produk Cetak') ?>
                                    </h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed">
                                        <?= htmlspecialchars($product['deskripsi'] ?? 'Layanan cetak kustom berkualitas tinggi.') ?>
                                    </p>
                                </div>
                            </div>

                            <!-- Area Harga & Tombol Order -->
                            <div class="px-5 pb-5 pt-3 border-t border-slate-50 dark:border-slate-700/60 flex items-center justify-between bg-white dark:bg-slate-800 transition-colors">
                                <div>
                                    <span class="block text-[10px] text-slate-400 dark:text-slate-500 font-bold uppercase tracking-wider">Mulai dari</span>
                                    <span class="text-sm font-extrabold text-admin dark:text-red-400">
                                        Rp <?= number_format($product['harga'] ?? 0, 0, ',', '.') ?>
                                    </span>
                                </div>

                                <a href="order.php?id=<?= (int)$product['id'] ?>" 
                                   class="p-2.5 bg-slate-50 dark:bg-slate-700 hover:bg-admin dark:hover:bg-red-600 text-slate-600 dark:text-slate-200 hover:text-white dark:hover:text-white rounded-xl transition-all shadow-sm" 
                                   title="Pesan <?= htmlspecialchars($product['nama']) ?>">
                                    <i data-lucide="circle-fading-plus" class="w-4 h-4"></i>
                                </a>
                            </div>

                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Empty State jika array kosong -->
                    <div class="col-span-full bg-white dark:bg-slate-800 rounded-2xl p-16 text-center border border-slate-100 dark:border-slate-700/60 shadow-sm">
                        <div class="w-16 h-16 bg-slate-100 dark:bg-slate-700/50 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="layers" class="w-8 h-8 text-slate-400 dark:text-slate-500"></i>
                        </div>
                        <p class="text-sm font-bold text-slate-700 dark:text-slate-300">Belum ada produk cetak yang tersedia</p>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">Silakan kembali beberapa saat lagi.</p>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </section>

    <!-- ========== CTA ========== -->
    <section class="py-20 bg-white dark:bg-slate-900 transition-colors duration-300">
        <div class="max-w-4xl mx-auto px-4 text-center fade-up">
            <div class="bg-gradient-to-br from-primary to-red-500 dark:from-slate-800 dark:to-slate-850 rounded-3xl p-10 md:p-16 relative overflow-hidden shadow-xl shadow-primary/10 dark:shadow-none border border-transparent dark:border-slate-700">
                <div class="absolute inset-0 bg-dots opacity-10"></div>
                <div class="relative">
                    <h2 class="text-3xl md:text-4xl font-black text-white mb-4">Siap Mencetak Sekarang?</h2>
                    <p class="text-white/80 dark:text-gray-300 mb-8 max-w-md mx-auto text-sm md:text-base">Daftar gratis, pilih jenis layanan, dan upload aset desain Anda langsung dalam hitungan menit.</p>
                    <?php if (isLoggedIn()): ?>
                        <a href="services.php" class="inline-flex items-center gap-2 px-8 py-4 bg-white dark:bg-slate-900 text-gray-900 dark:text-white font-bold rounded-xl hover:bg-gray-50 dark:hover:bg-slate-800 transition-all shadow-md hover:-translate-y-0.5 text-sm">
                            <i data-lucide="printer" class="w-4 h-4 text-primary"></i> Lihat Semua Produk
                        </a>
                    <?php else: ?>
                        <a href="register.php" class="inline-flex items-center gap-2 px-8 py-4 bg-amber-400 hover:bg-amber-300 text-gray-900 font-bold rounded-xl transition-all shadow-md hover:-translate-y-0.5 text-sm">
                            <i data-lucide="user-plus" class="w-4 h-4"></i> Daftar Akun Gratis
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Pastikan icon lucide di dalam loading ter-render
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    const loadingScreen = document.getElementById('loading-screen');
    
    if (loadingScreen) {
        // Berikan delay buatan agar animasi loading terasa (misal: 1500ms / 1.5 detik)
        setTimeout(() => {
            // Tambahkan efek fade-out menggunakan class Tailwind
            loadingScreen.classList.add('opacity-0', 'pointer-events-none');
            
            // Hapus elemen dari DOM setelah animasi fade-out selesai (500ms sesuai duration-500)
            setTimeout(() => {
                loadingScreen.remove();
            }, 500);
            
        }, 1500);
    }
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>