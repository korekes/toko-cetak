<?php
$pageTitle = 'Edit Profil - Arafah Printing';
require_once __DIR__ . '/config/db.php';

// Proteksi halaman: Wajib login
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'profile.php';
    header('Location: login.php');
    exit;
}

$userId  = $_SESSION['user_id'];
$success = '';
$error   = '';
$errors  = [];

// Mengambil data pengguna terbaru
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: logout.php');
    exit;
}

$isGoogleOnly = empty($user['password']);

// Handle Request POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ==========================================
    // UPDATE INFORMASI PROFIL
    // ==========================================
    if ($action === 'update_profile') {
        $nama  = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (empty($nama)) {
            $errors[] = 'Nama tidak boleh kosong.';
        }
        if (empty($email)) {
            $errors[] = 'Email tidak boleh kosong.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }

        if (empty($errors)) {
            // Cek keunikan email (abaikan akun milik sendiri)
            $stmtChk = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmtChk->execute([$email, $userId]);
            if ($stmtChk->fetch()) {
                $errors[] = 'Email sudah digunakan oleh akun lain.';
            }
        }

        if (empty($errors)) {
            $pdo->prepare("UPDATE users SET nama = ?, email = ?, phone = ? WHERE id = ?")
                ->execute([$nama, $email, $phone, $userId]);

            $_SESSION['nama']  = $nama;
            $_SESSION['email'] = $email;

            // Memperbarui data lokal setelah query sukses
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            $success = 'profile';
        } else {
            $error = implode(' ', $errors);
        }
    }

    // ==========================================
    // PERBARUI KEAMANAN / PASSWORD
    // ==========================================
    if ($action === 'change_password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass     = $_POST['new_password'] ?? '';
        $newPass2    = $_POST['new_password2'] ?? '';

        if (strlen($newPass) < 6) {
            $errors[] = 'Password baru minimal berdurasi 6 karakter.';
        }
        if ($newPass !== $newPass2) {
            $errors[] = 'Konfirmasi konfirmasi password tidak cocok.';
        }

        if ($isGoogleOnly) {
            if (empty($errors)) {
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
                    ->execute([password_hash($newPass, PASSWORD_DEFAULT), $userId]);
                
                $stmt->execute([$userId]);
                $user = $stmt->fetch();
                $isGoogleOnly = false;
                $success = 'password';
            }
        } else {
            if (empty($currentPass)) {
                $errors[] = 'Password saat ini wajib diisi.';
            } elseif (!password_verify($currentPass, $user['password'])) {
                $errors[] = 'Password saat ini yang Anda masukkan salah.';
            }

            if (empty($errors)) {
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
                    ->execute([password_hash($newPass, PASSWORD_DEFAULT), $userId]);
                $success = 'password';
            }
        }

        if (!empty($errors)) {
            $error = implode(' ', $errors);
        }
    }
}

// Mengambil kalkulasi metrik riwayat pesanan
$stmtStats = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai,
        SUM(CASE WHEN status = 'diproses' THEN 1 ELSE 0 END) as diproses,
        SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) as menunggu,
        COALESCE(SUM(CASE WHEN status = 'selesai' THEN total ELSE 0 END), 0) as total_belanja
    FROM orders WHERE user_id = ?
");
$stmtStats->execute([$userId]);
$stats = $stmtStats->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<div class="min-h-screen bg-gray-50 dark:bg-gray-900 transition-colors duration-300 py-8 px-4">
    <div class="max-w-5xl mx-auto">

        <!-- Page Header -->
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <a href="index.php" class="inline-flex items-center gap-1.5 text-sm text-gray-500 dark:text-gray-400 hover:text-primary dark:hover:text-primary-light mb-2 transition-colors">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Beranda
                </a>
                <h1 class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white">Profil Saya</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Kelola informasi akun, preferensi tema, dan keamanan</p>
            </div>
            
            <!-- Dark Mode Toggle Switch Card -->
            <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 shadow-sm flex items-center justify-between gap-4 self-start sm:self-auto">
                <div class="flex items-center gap-2">
                    <i data-lucide="moon" class="w-4 h-4 text-gray-500 dark:text-primary-light"></i>
                    <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Mode Gelap</span>
                </div>
                <button type="button" id="themeToggleBtn" class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent bg-gray-200 dark:bg-primary transition-colors duration-200 ease-in-out focus:outline-none">
                    <span id="themeToggleBall" class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out translate-x-0 dark:translate-x-5"></span>
                </button>
            </div>
        </div>

        <!-- Toast Notifications -->
        <?php if ($success === 'profile'): ?>
        <div id="successToast" class="mb-5 p-4 bg-green-50 dark:bg-green-950/40 border border-green-200 dark:border-green-900/60 rounded-xl flex items-center gap-3 text-green-700 dark:text-green-300 text-sm animate-fade-in">
            <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0 text-green-500"></i>
            <span><strong>Berhasil!</strong> Profil kamu telah diperbarui.</span>
            <button onclick="this.parentElement.remove()" class="ml-auto text-green-400 hover:text-green-600 dark:hover:text-green-400"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
        <?php elseif ($success === 'password'): ?>
        <div id="successToast" class="mb-5 p-4 bg-green-50 dark:bg-green-950/40 border border-green-200 dark:border-green-900/60 rounded-xl flex items-center gap-3 text-green-700 dark:text-green-300 text-sm animate-fade-in">
            <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0 text-green-500"></i>
            <span><strong>Berhasil!</strong> Kredensial password baru disimpan.</span>
            <button onclick="this.parentElement.remove()" class="ml-auto text-green-400 hover:text-green-600 dark:hover:text-green-400"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="mb-5 p-4 bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-900/60 rounded-xl flex items-center gap-3 text-red-700 dark:text-red-300 text-sm animate-fade-in">
            <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0 text-red-500"></i>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
        <?php endif; ?>

        <div class="grid lg:grid-cols-3 gap-6">

            <!-- ===== LEFTSIDE BAR: Avatar & Statistics ===== -->
            <div class="space-y-5">
                <!-- Avatar Card -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-6 text-center transition-colors">
                    <div class="relative inline-block mb-4">
                        <div class="w-24 h-24 bg-gradient-to-br from-primary to-primary-dark rounded-full flex items-center justify-center mx-auto shadow-lg shadow-primary/30">
                            <span class="text-white text-4xl font-black"><?= strtoupper(substr(htmlspecialchars($user['nama']), 0, 1)) ?></span>
                        </div>
                        <?php if (!empty($user['google_id'])): ?>
                        <div class="absolute -bottom-1 -right-1 w-7 h-7 bg-white dark:bg-gray-700 rounded-full border-2 border-white dark:border-gray-800 flex items-center justify-center shadow">
                            <svg class="w-4 h-4" viewBox="0 0 24 24">
                                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/>
                                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                            </svg>
                        </div>
                        <?php endif; ?>
                    </div>

                    <h2 class="font-black text-gray-900 dark:text-white text-lg leading-tight"><?= htmlspecialchars($user['nama']) ?></h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5 break-all"><?= htmlspecialchars($user['email']) ?></p>

                    <?php if (!empty($user['google_id'])): ?>
                    <div class="mt-3 inline-flex items-center gap-1.5 px-3 py-1 bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900/50 rounded-full text-xs font-semibold text-blue-700 dark:text-blue-400">
                        <i data-lucide="chrome" class="w-3 h-3 text-blue-500"></i> Terhubung via Google
                    </div>
                    <?php endif; ?>

                    <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700 text-left space-y-2">
                        <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                            <i data-lucide="shield" class="w-3.5 h-3.5 text-primary"></i>
                            <span>Hak Akses: <strong class="text-gray-700 dark:text-gray-300 capitalize"><?= htmlspecialchars($user['role']) ?></strong></span>
                        </div>
                        <?php if (!empty($user['phone'])): ?>
                        <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                            <i data-lucide="phone" class="w-3.5 h-3.5 text-primary"></i>
                            <span><?= htmlspecialchars($user['phone']) ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                            <i data-lucide="calendar" class="w-3.5 h-3.5 text-primary"></i>
                            <span>Registrasi: <?= date('M Y', strtotime($user['created_at'] ?? 'now')) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Statistics Area -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5 transition-colors">
                    <h3 class="font-bold text-gray-900 dark:text-white text-sm mb-4 flex items-center gap-2">
                        <i data-lucide="bar-chart-2" class="w-4 h-4 text-primary"></i> Analisis Pesanan
                    </h3>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="bg-gray-50 dark:bg-gray-900/50 rounded-xl p-3 text-center">
                            <div class="text-2xl font-black text-gray-900 dark:text-white"><?= (int)$stats['total'] ?></div>
                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Total Orders</div>
                        </div>
                        <div class="bg-green-50 dark:bg-green-950/20 rounded-xl p-3 text-center">
                            <div class="text-2xl font-black text-green-700 dark:text-green-400"><?= (int)$stats['selesai'] ?></div>
                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Selesai</div>
                        </div>
                        <div class="bg-blue-50 dark:bg-blue-950/20 rounded-xl p-3 text-center">
                            <div class="text-2xl font-black text-blue-700 dark:text-blue-400"><?= (int)$stats['diproses'] ?></div>
                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Diproses</div>
                        </div>
                        <div class="bg-amber-50 dark:bg-amber-950/20 rounded-xl p-3 text-center">
                            <div class="text-2xl font-black text-amber-700 dark:text-amber-400"><?= (int)$stats['menunggu'] ?></div>
                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Menunggu</div>
                        </div>
                    </div>
                    <div class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-700">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-500 dark:text-gray-400">Total Akumulasi Belanja</span>
                            <span class="font-black text-primary dark:text-primary-light">Rp <?= number_format($stats['total_belanja'], 0, ',', '.') ?></span>
                        </div>
                    </div>
                    <a href="my_orders.php" class="mt-3 block w-full text-center py-2 text-xs font-semibold text-primary dark:text-primary-light border border-primary/30 dark:border-primary/50 rounded-xl hover:bg-primary hover:text-white dark:hover:bg-primary-dark transition-all">
                        Lihat Semua Transaksi →
                    </a>
                </div>
            </div>

            <!-- ===== RIGHTSIDE BAR: Workspace Panels ===== -->
            <div class="lg:col-span-2 space-y-5">
                
                <!-- Tab Switching Structure -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden transition-colors">
                    <div class="flex border-b border-gray-100 dark:border-gray-700" id="tabNav">
                        <button onclick="switchTab('info')" id="tab-info"
                            class="tab-btn flex-1 py-4 text-sm font-bold flex items-center justify-center gap-2 border-b-2 border-primary text-primary dark:text-primary-light transition-all">
                            <i data-lucide="user" class="w-4 h-4"></i>
                            <span class="hidden sm:inline">Informasi Pribadi</span>
                            <span class="sm:hidden">Profil</span>
                        </button>
                        <button onclick="switchTab('password')" id="tab-password"
                            class="tab-btn flex-1 py-4 text-sm font-bold flex items-center justify-center gap-2 border-b-2 border-transparent text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300 transition-all">
                            <i data-lucide="lock" class="w-4 h-4"></i>
                            <span class="hidden sm:inline">Kredensial Keamanan</span>
                            <span class="sm:hidden">Sandi</span>
                        </button>
                    </div>

                    <!-- CONTAINER TAB: Personal Info Form -->
                    <div id="panel-info" class="p-6">
                        <form method="POST" id="formProfile">
                            <input type="hidden" name="action" value="update_profile">
                            <div class="space-y-5">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                        Nama Lengkap <span class="text-primary">*</span>
                                    </label>
                                    <div class="relative">
                                        <i data-lucide="user" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"></i>
                                        <input type="text" name="nama" required
                                            value="<?= htmlspecialchars($user['nama']) ?>"
                                            class="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                        Alamat Email <span class="text-primary">*</span>
                                    </label>
                                    <div class="relative">
                                        <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"></i>
                                        <input type="email" name="email" required
                                            value="<?= htmlspecialchars($user['email']) ?>"
                                            class="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all">
                                    </div>
                                    <?php if (!empty($user['google_id'])): ?>
                                    <p class="mt-1.5 text-xs text-blue-600 dark:text-blue-400 flex items-center gap-1">
                                        <i data-lucide="info" class="w-3.5 h-3.5"></i> Autentikasi utama terhubung dengan Google OAuth.
                                    </p>
                                    <?php endif; ?>
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                        Nomor Telepon / WA <span class="text-gray-400 font-normal text-xs">(opsional)</span>
                                    </label>
                                    <div class="relative">
                                        <i data-lucide="phone" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"></i>
                                        <input type="tel" name="phone"
                                            value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                                            class="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all"
                                            placeholder="08xxxxxxxxxx">
                                    </div>
                                </div>

                                <div class="pt-2 flex items-center gap-3">
                                    <button type="submit"
                                        class="flex-1 sm:flex-none px-6 py-2.5 bg-primary hover:bg-primary-dark text-white font-bold rounded-xl transition-all shadow-md shadow-primary/25 text-sm flex items-center justify-center gap-2">
                                        <i data-lucide="save" class="w-4 h-4"></i> Simpan Data
                                    </button>
                                    <button type="reset"
                                        class="px-5 py-2.5 text-sm font-semibold text-gray-500 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-900 transition-all">
                                        Reset
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- CONTAINER TAB: Security Form -->
                    <div id="panel-password" class="p-6 hidden">
                        <?php if ($isGoogleOnly): ?>
                        <div class="mb-5 p-4 bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900/50 rounded-xl flex items-start gap-3 text-sm">
                            <i data-lucide="info" class="w-5 h-5 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5"></i>
                            <div>
                                <p class="font-bold text-blue-800 dark:text-blue-300 mb-0.5">Konfigurasi Akses Mandiri</p>
                                <p class="text-blue-700 dark:text-blue-400">Akun Anda dibuat via Google Single Sign-On. Anda dapat menambahkan password konvensional di bawah ini untuk mengaktifkan opsi login ganda.</p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <form method="POST" id="formPassword">
                            <input type="hidden" name="action" value="change_password">
                            <div class="space-y-5">
                                <?php if (!$isGoogleOnly): ?>
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                        Password Saat Ini <span class="text-primary">*</span>
                                    </label>
                                    <div class="relative">
                                        <i data-lucide="lock" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"></i>
                                        <input type="password" name="current_password" id="currentPass"
                                            class="w-full pl-10 pr-11 py-2.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all">
                                        <button type="button" onclick="togglePass('currentPass','eyeCurrentPass')"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                                            <i data-lucide="eye" id="eyeCurrentPass" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                        <?= $isGoogleOnly ? 'Buat Sandi Baru' : 'Sandi Baru baru' ?> <span class="text-primary">*</span>
                                    </label>
                                    <div class="relative">
                                        <i data-lucide="lock-keyhole" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"></i>
                                        <input type="password" name="new_password" id="newPass"
                                            class="w-full pl-10 pr-11 py-2.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all"
                                            placeholder="Minimal 6 karakter"
                                            oninput="checkStrength(this.value)">
                                        <button type="button" onclick="togglePass('newPass','eyeNewPass')"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                                            <i data-lucide="eye" id="eyeNewPass" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                    
                                    <!-- Dynamic Strength Indicator Meter -->
                                    <div class="mt-2.5 space-y-1.5 hidden" id="strengthArea">
                                        <div class="flex gap-1">
                                            <div class="h-1.5 flex-1 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden"><div id="bar1" class="h-full w-0 rounded-full transition-all duration-300"></div></div>
                                            <div class="h-1.5 flex-1 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden"><div id="bar2" class="h-full w-0 rounded-full transition-all duration-300"></div></div>
                                            <div class="h-1.5 flex-1 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden"><div id="bar3" class="h-full w-0 rounded-full transition-all duration-300"></div></div>
                                            <div class="h-1.5 flex-1 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden"><div id="bar4" class="h-full w-0 rounded-full transition-all duration-300"></div></div>
                                        </div>
                                        <p id="strengthLabel" class="text-xs"></p>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                        Ulangi Password Baru <span class="text-primary">*</span>
                                    </label>
                                    <div class="relative">
                                        <i data-lucide="lock-keyhole" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"></i>
                                        <input type="password" name="new_password2" id="confirmPass"
                                            class="w-full pl-10 pr-11 py-2.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-sm text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all"
                                            oninput="checkMatch()">
                                        <button type="button" onclick="togglePass('confirmPass','eyeConfirmPass')"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                                            <i data-lucide="eye" id="eyeConfirmPass" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                    <p id="matchLabel" class="text-xs mt-1.5 hidden"></p>
                                </div>

                                <div class="pt-2">
                                    <button type="submit"
                                        class="w-full sm:w-auto px-6 py-2.5 bg-primary hover:bg-primary-dark text-white font-bold rounded-xl transition-all shadow-md shadow-primary/25 text-sm flex items-center justify-center gap-2">
                                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                                        <?= $isGoogleOnly ? 'Aktifkan Akses Password' : 'Ganti Password Account' ?>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Danger / Account Utility Area -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-red-100 dark:border-red-950/40 shadow-sm p-5 transition-colors">
                    <h3 class="font-bold text-red-600 dark:text-red-400 text-sm mb-3 flex items-center gap-2">
                        <i data-lucide="alert-triangle" class="w-4 h-4"></i> Manajemen Akun
                    </h3>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <a href="logout.php"
                            class="flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-semibold text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-900 transition-all">
                            <i data-lucide="log-out" class="w-4 h-4"></i> Keluar (Sign Out)
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// =========================================================================
// SINKRONISASI & INSTANSIASI DARK MODE (Local Storage & Tailwind Classes)
// =========================================================================
const themeToggleBtn = document.getElementById('themeToggleBtn');
const themeToggleBall = document.getElementById('themeToggleBall');

// Sinkronisasi status awal tombol switch dark mode
if (document.documentElement.classList.contains('dark')) {
    themeToggleBall.classList.replace('translate-x-0', 'translate-x-5');
}

themeToggleBtn.addEventListener('click', () => {
    if (document.documentElement.classList.contains('dark')) {
        document.documentElement.classList.remove('dark');
        localStorage.setItem('theme', 'light');
        themeToggleBall.classList.replace('translate-x-5', 'translate-x-0');
    } else {
        document.documentElement.classList.add('dark');
        localStorage.setItem('theme', 'dark');
        themeToggleBall.classList.replace('translate-x-0', 'translate-x-5');
    }
});

// ---- Tab System Operations ----
function switchTab(tab) {
    ['info','password'].forEach(function(t) {
        var btn   = document.getElementById('tab-' + t);
        var panel = document.getElementById('panel-' + t);
        if (t === tab) {
            btn.classList.add('border-primary', 'text-primary', 'dark:text-primary-light');
            btn.classList.remove('border-transparent', 'text-gray-400', 'dark:text-gray-500');
            panel.classList.remove('hidden');
        } else {
            btn.classList.remove('border-primary', 'text-primary', 'dark:text-primary-light');
            btn.classList.add('border-transparent', 'text-gray-400', 'dark:text-gray-500');
            panel.classList.add('hidden');
        }
    });
}

// Otomatis pindah tab ke kolom keamanan jika server merespons dengan error password
<?php if (!empty($error) && ($_POST['action'] ?? '') === 'change_password'): ?>
switchTab('password');
<?php endif; ?>

// ---- Visibility Password Manager ----
function togglePass(inputId, iconId) {
    var input = document.getElementById(inputId);
    var icon  = document.getElementById(iconId);
    if (input.type === 'password') {
        input.type = 'text';
        icon.setAttribute('data-lucide', 'eye-off');
    } else {
        input.type = 'password';
        icon.setAttribute('data-lucide', 'eye');
    }
    lucide.createIcons({ nodes: [icon.parentElement] });
}

// ---- Live Password Strength Tracker ----
function checkStrength(val) {
    var area = document.getElementById('strengthArea');
    if(val.length === 0) {
        area.classList.add('hidden');
        return;
    }
    area.classList.remove('hidden');

    var score = 0;
    if (val.length >= 6)  score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
    if (/[0-9]/.test(val) || /[^A-Za-z0-9]/.test(val)) score++;

    var colors = ['bg-red-500','bg-orange-500','bg-yellow-500','bg-green-500'];
    var labels = ['Kriteria sandi terlalu lemah','Keamanan: Cukup','Keamanan: Kuat','Keamanan: Sangat kuat'];
    var lColors = ['text-red-500','text-orange-500','text-yellow-500','text-green-500'];

    for (var i = 1; i <= 4; i++) {
        var bar = document.getElementById('bar' + i);
        if (i <= score) {
            bar.className = 'h-full rounded-full transition-all duration-300 w-full ' + colors[score - 1];
        } else {
            bar.className = 'h-full rounded-full transition-all duration-300 w-0 bg-gray-100 dark:bg-gray-700';
        }
    }

    var lbl = document.getElementById('strengthLabel');
    lbl.textContent = labels[score - 1] || labels[0];
    lbl.className = 'text-xs font-medium ' + (lColors[score - 1] || lColors[0]);
}

// ---- Live Cross-Check Validation Match Password ----
function checkMatch() {
    var np  = document.getElementById('newPass').value;
    var cp  = document.getElementById('confirmPass').value;
    var lbl = document.getElementById('matchLabel');
    if (cp.length === 0) { lbl.classList.add('hidden'); return; }
    lbl.classList.remove('hidden');
    if (np === cp) {
        lbl.textContent = '✓ Konfirmasi password cocok';
        lbl.className = 'text-xs mt-1.5 font-medium text-green-600 dark:text-green-400';
    } else {
        lbl.textContent = '✗ Konfirmasi password tidak cocok';
        lbl.className = 'text-xs mt-1.5 font-medium text-red-500 dark:text-red-400';
    }
}

// Efek auto dismiss notifikasi banner flash data
var toast = document.getElementById('successToast');
if (toast) {
    setTimeout(function() {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.4s ease';
        setTimeout(function(){ toast.remove(); }, 400);
    }, 4000);
}
</script>

<script>lucide.createIcons();</script>