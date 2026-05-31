<?php require_once __DIR__ . '/../config/db.php'; ?>
<?php 
$midtransClientKey = '';
if (file_exists(__DIR__ . '/../config/midtrans.php')) {
    require_once __DIR__ . '/../config/midtrans.php';
    $midtransClientKey = defined('MIDTRANS_CLIENT_KEY') ? MIDTRANS_CLIENT_KEY : '';
}

$unreadCount = 0;
if (isLoggedIn()) {
    try {
        if (isAdmin()) {
            $stmtUnread = $pdo->query("SELECT COUNT(*) FROM direct_messages WHERE sender_role = 'customer' AND is_read = 0");
            $unreadCount = (int)$stmtUnread->fetchColumn();
        } else {
            $stmtUnread = $pdo->prepare("SELECT COUNT(*) FROM direct_messages WHERE user_id = ? AND sender_role = 'admin' AND is_read = 0");
            $unreadCount = (int)$stmtUnread->execute([$_SESSION['user_id']]) ? (int)$stmtUnread->fetchColumn() : 0;
        }
    } catch (Exception $e) { $unreadCount = 0; }
}

$currentPath = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Arafah Printing - Percetakan Online' ?></title>

    <!-- PENCEGAHAN FLASH (FOUC) - WAJIB DI ATAS SEMUA CSS -->
    <script>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary:   { DEFAULT:'#E57373', dark:'#D32F2F', light:'#FFCDD2', 50:'#FFF5F5' },
                        accent:    { DEFAULT:'#FFF176', dark:'#FBC02D', light:'#FFF9C4', 50:'#FFFDE7' },
                        admin:     { DEFAULT:'#B71C1C', light:'#C62828', lighter:'#D32F2F', bg:'#7f1d1d', accent:'#FBC02D' },
                        surface:   { DEFAULT:'#FEFEFE', muted:'#F9FAFB', border:'#E5E7EB' },
                    },
                    fontFamily: { sans: ['Plus Jakarta Sans','sans-serif'] },
                }
            }
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <?php if (!isAdmin()): ?>
    	<link rel="icon" type="image/x-icon" href="images/logo.png">
    <?php else :?>
    	<link rel="icon" type="image/x-icon" href="../images/logo.png">
    <?php endif; ?>

    <style>
        .fade-up{opacity:0;transform:translateY(24px);transition:opacity .6s ease,transform .6s ease}
        .fade-up.visible{opacity:1;transform:translateY(0)}
        .bg-dots{background-image:radial-gradient(circle,#E5737318 1.2px,transparent 1.2px);background-size:28px 28px}
        .dark .bg-dots{background-image:radial-gradient(circle,#ffffff08 1.2px,transparent 1.2px)}
        .bg-dots-admin{background-image:radial-gradient(circle,#D32F2F15 1.2px,transparent 1.2px);background-size:28px 28px}
        .toast-enter{transform:translateX(120%)}
        .toast-show{transform:translateX(0)}
        ::-webkit-scrollbar{width:6px}
        ::-webkit-scrollbar-track{background:#f1f1f1}
        ::-webkit-scrollbar-thumb{background:#E57373;border-radius:3px}
        .dark ::-webkit-scrollbar-track{background:#1e293b}
        .dark ::-webkit-scrollbar-thumb{background:#475569}
        .admin-scrollbar::-webkit-scrollbar-thumb{background:#B71C1C}
        .hero-gradient{background:linear-gradient(135deg,#FFF5F5 0%,#FFFDE7 40%,#FFFFFF 100%)}
        .dark .hero-gradient{background:linear-gradient(135deg,#0f172a 0%,#1e1b4b 40%,#0f172a 100%)}
        .card-hover{transition:transform .3s ease,box-shadow .3s ease}
        .card-hover:hover{transform:translateY(-6px);box-shadow:0 20px 40px rgba(229,115,115,.15)}
        .dark .card-hover:hover{box-shadow:0 20px 40px rgba(0,0,0,.4)}
        .file-drop-zone{border:2px dashed #E57373;transition:border-color .3s,background .3s}
        .file-drop-zone.dragover{border-color:#D32F2F;background:#FFF5F5}
        .dark .file-drop-zone{border-color:#ef4444}
        .dark .file-drop-zone.dragover{border-color:#f87171;background:rgba(127,29,29,.2)}
        @keyframes badge-pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.2)}}
        .badge-pulse{animation:badge-pulse 2s infinite}
        .nav-link-admin{position:relative}
        .nav-link-admin::after{content:'';position:absolute;bottom:-2px;left:50%;transform:translateX(-50%);width:0;height:2px;background:#FBC02D;border-radius:1px;transition:width .3s}
        .dark .nav-link-admin::after{background:#F87171} /* Garis bawah aktif merah terang pada mode gelap */
        .nav-link-admin:hover::after,.nav-link-admin.active::after{width:100%}
    </style>
</head>
<body class="font-sans text-gray-800 dark:text-gray-200 bg-slate-50 dark:bg-slate-900 antialiased transition-colors duration-300">

<?php if (!isAdmin()): ?>

<!-- ===================== NAVIGASI USER ===================== -->
<nav class="sticky top-0 z-50 bg-white/80 dark:bg-slate-900/80 backdrop-blur-md border-b border-gray-100 dark:border-slate-800 transition-all duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">

            <!-- Logo -->
            <a href="index.php" class="flex items-center gap-2 group">
                <div class="w-10 h-10 bg-primary/10 rounded-xl flex items-center justify-center group-hover:scale-105 transition-transform">
                    <img src="images/logo.png" alt="Logo" class="w-8 h-8 object-contain">
                </div>
                <span class="text-lg font-black tracking-tight text-gray-900 dark:text-white ">Arafah<span class="text-primary">Printing</span></span>
            </a>

            <!-- Desktop Nav Links -->
            <div class="hidden md:flex items-center gap-6">
                <a href="index.php" class="text-sm font-semibold transition-colors <?= $currentPath === 'index.php' ? 'text-primary' : 'text-gray-600 dark:text-gray-300 hover:text-primary dark:hover:text-primary' ?>">Beranda</a>
                <a href="services.php" class="text-sm font-semibold transition-colors <?= $currentPath === 'services.php' ? 'text-primary' : 'text-gray-600 dark:text-gray-300 hover:text-primary dark:hover:text-primary' ?>">Layanan</a>
                <?php if (isLoggedIn()): ?>
                    <a href="my_orders.php" class="text-sm font-semibold transition-colors flex items-center gap-1.5 <?= $currentPath === 'my_orders.php' ? 'text-primary' : 'text-gray-600 dark:text-gray-300 hover:text-primary dark:hover:text-primary' ?>">
                        <i data-lucide="package" class="w-4 h-4"></i> Pesanan Saya
                    </a>
                <?php endif; ?>
            </div>

            <!-- Desktop Right Actions -->
            <div class="hidden md:flex items-center gap-4">
                
                <!-- TOGGLE DARK MODE DESKTOP (USER) -->
                <button class="themeToggleDesktopBtn p-2 rounded-xl text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors" title="Ganti Tema" aria-label="Toggle dark mode">
                    <i data-lucide="sun" class="w-5 h-5 hidden dark:block text-amber-400"></i>
                    <i data-lucide="moon" class="w-5 h-5 block dark:hidden"></i>
                </button>

                <?php if (isLoggedIn()): ?>
                    <a href="pesan.php" class="relative p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors" title="Chat Admin">
                        <i data-lucide="message-circle" class="w-5 h-5 text-gray-600 dark:text-gray-300"></i>
                        <?php if ($unreadCount > 0): ?>
                            <span class="absolute -top-0.5 -right-0.5 w-5 h-5 bg-primary text-white text-[10px] font-bold rounded-full flex items-center justify-center badge-pulse"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                        <?php endif; ?>
                    </a>

                    <!-- User Dropdown -->
                    <div class="relative pl-2 border-l border-gray-200 dark:border-slate-800" id="userDropdownWrap">
                        <button onclick="toggleUserDropdown()" class="flex items-center gap-2 px-2 py-1.5 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 transition-all">
                            <div class="w-7 h-7 bg-primary/20 rounded-lg flex items-center justify-center">
                                <span class="text-primary text-xs font-bold"><?= strtoupper(substr($_SESSION['nama'], 0, 1)) ?></span>
                            </div>
                            <span class="text-sm font-semibold text-gray-700 dark:text-gray-200 max-w-[100px] truncate hidden sm:inline"><?= htmlspecialchars($_SESSION['nama']) ?></span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-gray-400 transition-transform" id="dropdownChevron"></i>
                        </button>
                        <div id="userDropdown" class="hidden absolute right-0 top-14 w-56 bg-white dark:bg-slate-800 rounded-xl shadow-xl border border-gray-100 dark:border-slate-700 py-1.5 z-50">
                            <div class="px-4 py-2 border-b border-gray-100 dark:border-slate-700 mb-1">
                                <p class="text-xs font-bold text-gray-900 dark:text-white truncate"><?= htmlspecialchars($_SESSION['nama']) ?></p>
                                <p class="text-[11px] text-gray-400 truncate"><?= htmlspecialchars($_SESSION['email']) ?></p>
                            </div>
                            <a href="profile.php" class="flex items-center gap-2.5 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700/50 transition-colors"><i data-lucide="user-circle" class="w-4 h-4 text-gray-400"></i> Edit Profil</a>
                            <a href="pesan.php" class="flex items-center gap-2.5 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700/50 transition-colors"><i data-lucide="message-circle" class="w-4 h-4 text-gray-400"></i> Chat Admin</a>
                            <a href="my_orders.php" class="flex items-center gap-2.5 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700/50 transition-colors"><i data-lucide="package" class="w-4 h-4 text-gray-400"></i> Pesanan Saya</a>
                            <hr class="my-1 border-gray-100 dark:border-slate-700">
                            <a href="logout.php" class="flex items-center gap-2.5 px-4 py-2 text-sm text-red-500 hover:bg-red-50 dark:hover:bg-red-950/30 transition-colors"><i data-lucide="log-out" class="w-4 h-4"></i> Keluar</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="text-sm font-semibold text-gray-600 dark:text-gray-300 hover:text-primary transition-colors">Masuk</a>
                    <a href="register.php" class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-bold text-white bg-primary rounded-xl hover:bg-primary-dark transition-all shadow-sm shadow-primary/25">Daftar</a>
                <?php endif; ?>
            </div>

            <!-- Mobile Hamburger -->
            <button class="mobileMenuBtnClass md:hidden p-2 rounded-xl text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors">
                <i data-lucide="menu" class="w-6 h-6"></i>
            </button>
        </div>
    </div>

    <!-- Mobile Menu User -->
    <div class="mobileMenuClass md:hidden hidden border-t border-gray-100 dark:border-slate-800 bg-white dark:bg-slate-900">
        <div class="px-4 py-3 space-y-1">
            <a href="index.php" class="block px-3 py-2 rounded-xl text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors">Beranda</a>
            <a href="services.php" class="block px-3 py-2 rounded-xl text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors">Layanan Cetak</a>

            <!-- TOGGLE DARK MODE MOBILE (USER)  -->
            <div class="flex items-center justify-between px-3 py-2 rounded-xl">
                <span class="flex items-center gap-2 text-sm font-semibold text-gray-700 dark:text-gray-300">
                    <i data-lucide="sun" class="w-4 h-4 text-amber-400 hidden dark:block"></i>
                    <i data-lucide="moon" class="w-4 h-4 block dark:hidden"></i>
                    <span class="dark:hidden">Mode Gelap</span>
                    <span class="hidden dark:inline">Mode Terang</span>
                </span>
                <button type="button" role="switch" aria-checked="false" class="themeToggleMobileBtn relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out bg-gray-200 dark:bg-primary focus:outline-none">
                    <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition-transform duration-200 ease-in-out translate-x-0 dark:translate-x-5"></span>
                </button>
            </div>

            <?php if (isLoggedIn()): ?>
                <a href="pesan.php" class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors">
                    <span class="flex items-center gap-2"><i data-lucide="message-circle" class="w-4 h-4 text-gray-400"></i> Chat Admin</span>
                    <?php if ($unreadCount > 0): ?><span class="w-5 h-5 bg-primary text-white text-[10px] font-bold rounded-full flex items-center justify-center"><?= $unreadCount ?></span><?php endif; ?>
                </a>
                <a href="my_orders.php" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors"><i data-lucide="package" class="w-4 h-4 text-gray-400"></i> Pesanan Saya</a>
            <?php endif; ?>

            <hr class="my-2 border-gray-100 dark:border-slate-800">

            <?php if (isLoggedIn()): ?>
                <a href="profile.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-gray-50 dark:bg-slate-800/60 border border-gray-100 dark:border-slate-700 mb-2">
                    <div class="w-9 h-9 bg-primary/20 rounded-lg flex items-center justify-center flex-shrink-0"><span class="text-primary text-sm font-bold"><?= strtoupper(substr($_SESSION['nama'], 0, 1)) ?></span></div>
                    <div class="flex-1 min-w-0"><p class="text-sm font-bold text-gray-900 dark:text-white truncate"><?= htmlspecialchars($_SESSION['nama']) ?></p><p class="text-[11px] text-gray-400">Edit Profil →</p></div>
                </a>
                <a href="logout.php" class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-bold text-red-500 hover:bg-red-50 dark:hover:bg-red-950/20 transition-colors"><i data-lucide="log-out" class="w-4 h-4"></i> Keluar</a>
            <?php else: ?>
                <a href="login.php" class="block px-3 py-2 rounded-xl text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 text-center">Masuk</a>
                <a href="register.php" class="block px-3 py-2.5 rounded-xl text-sm font-bold text-white bg-primary text-center shadow-sm">Daftar Sekarang</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<?php else: ?>

<!-- ===================== NAVIGASI ADMIN (BACKGROUND INDIGO, TEXT & LOGO MERAH ARAFAH) ===================== -->
<nav class="sticky top-0 z-50 bg-admin/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-red-900/40 dark:border-slate-800 shadow-md transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">

            <!-- Logo Admin (Background tetap gelap, Teks/Aksen berubah Merah) -->
            <a href="index.php" class="flex items-center gap-2.5 group">
                <div class="w-10 h-10 bg-white/10 dark:bg-red-500/10 rounded-xl flex items-center justify-center group-hover:scale-105 transition-transform border border-white/10 dark:border-red-500/20">
                    <img src="../images/logo.png" alt="Logo" class="w-8 h-8 object-contain">
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-lg font-black tracking-tight text-white dark:text-white">Arafah <span class="text-admin-accent dark:text-red-500">Printing</span></span>
                    <span class="hidden sm:inline-flex px-2 py-0.5 bg-admin-accent dark:bg-red-500/20 text-admin dark:text-red-400 text-[9px] font-black rounded uppercase tracking-wider border border-transparent dark:border-red-500/30">Admin</span>
                </div>
            </a>

            <!-- Desktop Nav Admin (Text merah saat active, background tetap bawaan Indigo) -->
            <div class="hidden md:flex items-center gap-1">
                <a href="index.php" class="nav-link-admin <?= $currentPath === 'index.php' ? 'active text-white bg-white/10 dark:bg-slate-800 dark:text-red-400' : 'text-red-100 dark:text-slate-400 hover:text-white dark:hover:text-red-400 hover:bg-white/5 dark:hover:bg-slate-800/50' ?> flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Dashboard
                </a>
                <a href="pesan.php" class="nav-link-admin <?= $currentPath === 'pesan.php' ? 'active text-white bg-white/10 dark:bg-slate-800 dark:text-red-400' : 'text-red-100 dark:text-slate-400 hover:text-white dark:hover:text-red-400 hover:bg-white/5 dark:hover:bg-slate-800/50' ?> flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all">
                    <i data-lucide="message-circle" class="w-4 h-4"></i> Chat
                    <?php if ($unreadCount > 0): ?>
                        <span class="w-4 h-4 bg-admin-accent dark:bg-red-600 text-admin dark:text-white text-[10px] font-bold rounded-full flex items-center justify-center badge-pulse"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="products.php" class="nav-link-admin <?= $currentPath === 'products.php' ? 'active text-white bg-white/10 dark:bg-slate-800 dark:text-red-400' : 'text-red-100 dark:text-slate-400 hover:text-white dark:hover:text-red-400 hover:bg-white/5 dark:hover:bg-slate-800/50' ?> flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all">
                    <i data-lucide="package" class="w-4 h-4"></i> Produk
                </a>
                <a href="categories.php" class="nav-link-admin <?= $currentPath === 'categories.php' ? 'active text-white bg-white/10 dark:bg-slate-800 dark:text-red-400' : 'text-red-100 dark:text-slate-400 hover:text-white dark:hover:text-red-400 hover:bg-white/5 dark:hover:bg-slate-800/50' ?> flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all">
                    <i data-lucide="tags" class="w-4 h-4"></i> Kategori
                </a>
            </div>

            <!-- Desktop Right Admin -->
            <div class="hidden md:flex items-center gap-3">
                
                <!-- TOGGLE DARK MODE DESKTOP (ADMIN) -->
                <button class="themeToggleDesktopBtn p-2 rounded-xl text-red-100 dark:text-slate-400 hover:bg-white/10 dark:hover:bg-slate-800 transition-colors" title="Ganti Tema" aria-label="Toggle dark mode">
                    <i data-lucide="sun" class="w-5 h-5 hidden dark:block text-amber-400"></i>
                    <i data-lucide="moon" class="w-5 h-5 block dark:hidden"></i>
                </button>

                <a href="pesan.php" class="relative p-2 rounded-xl hover:bg-white/10 dark:hover:bg-slate-800 transition-colors" title="Chat Pelanggan">
                    <i data-lucide="message-circle" class="w-5 h-5 text-red-100 dark:text-slate-400"></i>
                    <?php if ($unreadCount > 0): ?>
                        <span class="absolute -top-0.5 -right-0.5 w-4 h-4 bg-admin-accent dark:bg-red-600 text-admin dark:text-white text-[9px] font-bold rounded-full flex items-center justify-center badge-pulse"><?= $unreadCount ?></span>
                    <?php endif; ?>
                </a>

                <div class="flex items-center gap-2.5 pl-3 border-l border-white/10 dark:border-slate-800">
                    <div class="w-8 h-8 bg-white/10 dark:bg-slate-800 rounded-lg flex items-center justify-center border border-white/10 dark:border-slate-700">
                        <i data-lucide="shield-check" class="w-4 h-4 text-admin-accent dark:text-red-400"></i>
                    </div>
                    <div class="hidden lg:block">
                        <div class="text-xs font-bold text-white dark:text-slate-200 leading-none mb-0.5"><?= htmlspecialchars($_SESSION['nama']) ?></div>
                        <div class="text-[10px] text-red-200/70 dark:text-red-400/60">Administrator</div>
                    </div>
                </div>

                <a href="../logout.php" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-red-100 dark:text-slate-300 border border-white/10 dark:border-slate-700 rounded-xl hover:text-admin-accent dark:hover:text-red-400 hover:border-admin-accent/40 dark:hover:border-red-500/40 hover:bg-white/5 dark:hover:bg-slate-800 transition-all">
                    <i data-lucide="log-out" class="w-4 h-4"></i> <span class="hidden sm:inline">Keluar</span>
                </a>
            </div>

            <!-- Mobile Hamburger Admin -->
            <button class="mobileMenuBtnClass md:hidden p-2 rounded-xl text-red-100 dark:text-slate-400 hover:bg-white/10 dark:hover:bg-slate-800 transition-colors">
                <i data-lucide="menu" class="w-6 h-6"></i>
            </button>
        </div>
    </div>

    <!-- Mobile Menu Admin (Background Slate/Indigo, Teks merah aksen) -->
    <div class="mobileMenuClass md:hidden hidden border-t border-red-900/40 dark:border-slate-800 bg-admin-bg dark:bg-slate-900">
        <div class="px-4 py-3 space-y-1">
            <div class="px-3 py-2.5 mb-2 bg-white/5 dark:bg-slate-800 rounded-xl flex items-center gap-3 border border-white/5 dark:border-slate-700">
                <div class="w-9 h-9 bg-white/10 dark:bg-slate-700 rounded-lg flex items-center justify-center border border-white/5 dark:border-slate-600"><i data-lucide="shield-check" class="w-4 h-4 text-admin-accent dark:text-red-400"></i></div>
                <div>
                    <div class="text-sm font-bold text-white dark:text-slate-200"><?= htmlspecialchars($_SESSION['nama']) ?></div>
                    <div class="text-[10px] text-red-200/70 dark:text-red-400/60">Administrator</div>
                </div>
            </div>

            <a href="index.php" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-semibold text-red-100 dark:text-slate-300 hover:text-white dark:hover:text-red-400 hover:bg-white/5 dark:hover:bg-slate-800 transition-all"><i data-lucide="layout-dashboard" class="w-4 h-4 text-red-300 dark:text-slate-400"></i> Dashboard</a>
            <a href="pesan.php" class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-semibold text-red-100 dark:text-slate-300 hover:text-white dark:hover:text-red-400 hover:bg-white/5 dark:hover:bg-slate-800 transition-all">
                <span class="flex items-center gap-3"><i data-lucide="message-circle" class="w-4 h-4 text-red-300 dark:text-slate-400"></i> Chat</span>
                <?php if ($unreadCount > 0): ?><span class="w-5 h-5 bg-admin-accent dark:bg-red-600 text-admin dark:text-white text-[10px] font-bold rounded-full flex items-center justify-center"><?= $unreadCount ?></span><?php endif; ?>
            </a>
            <a href="products.php" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-semibold text-red-100 dark:text-slate-300 hover:text-white dark:hover:text-red-400 hover:bg-white/5 dark:hover:bg-slate-800 transition-all"><i data-lucide="package" class="w-4 h-4 text-red-300 dark:text-slate-400"></i> Produk</a>
            <a href="categories.php" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-semibold text-red-100 dark:text-slate-300 hover:text-white dark:hover:text-red-400 hover:bg-white/5 dark:hover:bg-slate-800 transition-all"><i data-lucide="tags" class="w-4 h-4 text-red-300 dark:text-slate-400"></i> Kategori</a>
            
            <!-- TOGGLE DARK MODE MOBILE (ADMIN)  -->
            <div class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-semibold text-red-100 dark:text-slate-300">
                <span class="flex items-center gap-3">
                    <i data-lucide="sun" class="w-4 h-4 text-amber-400 hidden dark:block"></i>
                    <i data-lucide="moon" class="w-4 h-4 block dark:hidden"></i>
                    <span class="dark:hidden">Mode Gelap</span>
                    <span class="hidden dark:inline">Mode Terang</span>
                </span>
                <button type="button" role="switch" class="themeToggleMobileBtn relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out bg-white/20 dark:bg-indigo-600 focus:outline-none">
                    <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition-transform duration-200 ease-in-out translate-x-0 dark:translate-x-5"></span>
                </button>
            </div>

            <hr class="my-2 border-red-900/40 dark:border-slate-800">
            <a href="../logout.php" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-semibold text-admin-accent dark:text-red-400 hover:bg-white/5 dark:hover:bg-slate-800 transition-all"><i data-lucide="log-out" class="w-4 h-4"></i> Keluar</a>
        </div>
    </div>
</nav>
<?php endif; ?>


<div id="toastContainer" class="fixed top-20 right-4 z-[100] space-y-2"></div>

<script>
    // ============================================
    // MOBILE MENU TOGGLE (Gunakan Class Selector)
    // ============================================
    document.querySelectorAll('.mobileMenuBtnClass').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.mobileMenuClass').forEach(menu => {
                menu.classList.toggle('hidden');
            });
        });
    });

    // ============================================
    // USER DROPDOWN (desktop)
    // ============================================
    function toggleUserDropdown() {
        var dd = document.getElementById('userDropdown');
        if (dd) dd.classList.toggle('hidden');
    }
    document.addEventListener('click', function(e) {
        var wrap = document.getElementById('userDropdownWrap');
        var dd   = document.getElementById('userDropdown');
        if (wrap && dd && !wrap.contains(e.target)) dd.classList.add('hidden');
    });

    // ============================================
    // DARK MODE TOGGLE — BACKGROUND TETAP INDIGO (SLATE)
    // ============================================
    function syncMobileToggleState(isDark) {
        document.querySelectorAll('.themeToggleMobileBtn').forEach(btn => {
            const circle = btn.querySelector('span');
            if (isDark) {
                btn.setAttribute('aria-checked', 'true');
                btn.classList.remove('bg-gray-200', 'bg-white/20');
                btn.classList.add('bg-indigo-600');
                circle?.classList.remove('translate-x-0');
                circle?.classList.add('translate-x-5');
            } else {
                btn.setAttribute('aria-checked', 'false');
                btn.classList.remove('bg-indigo-600');
                const isAdminNav = document.querySelector('nav').classList.contains('bg-admin/95') || document.querySelector('nav').classList.contains('dark:bg-slate-900/95');
                if (btn.closest('nav').classList.contains('dark:bg-slate-900/95') === false && window.location.pathname.includes('/admin/')) {
                    btn.classList.add('bg-white/20');
                } else {
                    btn.classList.add('bg-gray-200');
                }
                circle?.classList.remove('translate-x-5');
                circle?.classList.add('translate-x-0');
            }
        });
    }

    function toggleTheme() {
        const html = document.documentElement;
        const isDark = html.classList.contains('dark');

        if (isDark) {
            html.classList.remove('dark');
            localStorage.theme = 'light';
            syncMobileToggleState(false);
        } else {
            html.classList.add('dark');
            localStorage.theme = 'dark';
            syncMobileToggleState(true);
        }

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    document.querySelectorAll('.themeToggleDesktopBtn').forEach(btn => btn.addEventListener('click', toggleTheme));
    document.querySelectorAll('.themeToggleMobileBtn').forEach(btn => btn.addEventListener('click', toggleTheme));

    document.addEventListener('DOMContentLoaded', () => {
        const isDark = document.documentElement.classList.contains('dark');
        syncMobileToggleState(isDark);
        
        document.querySelectorAll('.fade-up').forEach(el => observer.observe(el));
    });

    // ============================================
    // TOAST NOTIFIKASI
    // ============================================
    function showToast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        if(!container) return;
        const toast = document.createElement('div');
        const isDark = document.documentElement.classList.contains('dark');
        const isAdminNav = !document.querySelector('nav').classList.contains('bg-white/80');
        
        let bgClass;
        if (type === 'success') {
            bgClass = isDark ? 'bg-indigo-600 text-white' : (isAdminNav ? 'bg-admin-accent text-admin' : 'bg-primary text-white');
        } else if (type === 'error') {
            bgClass = 'bg-red-600 text-white';
        } else {
            bgClass = isDark ? 'bg-slate-800 text-slate-200' : (isAdminNav ? 'bg-admin-lighter text-white' : 'bg-accent-dark text-white');
        }
        const iconName = type === 'success' ? 'check-circle' : type === 'error' ? 'x-circle' : 'info';
        toast.className = `flex items-center gap-2 px-5 py-3 rounded-xl shadow-lg text-sm font-semibold ${bgClass} toast-enter transition-transform duration-300`;
        toast.innerHTML = `<i data-lucide="${iconName}" class="w-4 h-4"></i> ${message}`;
        container.appendChild(toast);
        lucide.createIcons({ nodes: [toast] });
        requestAnimationFrame(() => toast.classList.replace('toast-enter', 'toast-show'));
        setTimeout(() => {
            toast.classList.replace('toast-show', 'toast-enter');
            setTimeout(() => toast.remove(), 300);
        }, 3500);
    }

    // ============================================
    // ANIMASI SCROLL FADE-UP
    // ============================================
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('visible'); });
    }, { threshold: 0.15 });
</script>