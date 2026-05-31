<?php
 $pageTitle = 'Daftar - Arafah Printing';
require_once __DIR__ . '/config/db.php';

 $error      = '';
 $errorType  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (empty($nama) || empty($email) || empty($pass)) {
        $errorType = 'empty_fields';
        $error     = 'Semua field wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorType = 'invalid_email';
        $error     = 'Format email tidak valid.';
    } elseif (strlen($pass) < 6) {
        $errorType = 'short_password';
        $error     = 'Password minimal 6 karakter.';
    } elseif ($pass !== $pass2) {
        $errorType = 'password_mismatch';
        $error     = 'Konfirmasi password tidak cocok.';
    } else {
        $stmt = $pdo->prepare("SELECT id, google_id, password FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $existing = $stmt->fetch();

        if ($existing) {
            if (!empty($existing['google_id']) && empty($existing['password'])) {
                $errorType = 'google_only';
            } elseif (!empty($existing['google_id']) && !empty($existing['password'])) {
                $errorType = 'already_registered_full';
            } else {
                $errorType = 'already_registered';
            }
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (nama, email, password) VALUES (?, ?, ?)");
            if ($stmt->execute([$nama, $email, $hash])) {
                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['nama']    = $nama;
                $_SESSION['email']   = $email;
                $_SESSION['role']    = 'customer';
                header('Location: index.php');
                exit;
            } else {
                $errorType = 'db_error';
                $error     = 'Terjadi kesalahan. Coba lagi.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

    <!-- Ditambahkan transition-colors duration-300 agar pergantian tema mulus -->
    <div class="min-h-[80vh] flex items-center justify-center bg-dots dark:bg-slate-900 py-12 px-4 transition-colors duration-300">
        <div class="w-full max-w-md fade-up">
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-xl dark:shadow-none border border-surface-border dark:border-slate-700 p-8 transition-colors duration-300">
                
                <!-- Header Kartu -->
                <div class="text-center mb-8">
                    <div class="w-14 h-14 bg-primary/10 dark:bg-primary/20 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="user-plus" class="w-7 h-7 text-primary"></i>
                    </div>
                    <h1 class="text-2xl font-black text-gray-900 dark:text-white">Buat Akun Baru</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Daftar gratis dan mulai pesan cetak</p>
                </div>

                <!-- ===== PESAN ERROR ===== -->

                <?php if ($errorType === 'google_only'): ?>
                    <div class="mb-5 p-4 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl text-sm transition-colors duration-300">
                        <div class="flex items-center gap-2 font-bold text-blue-800 dark:text-blue-300 mb-1">
                            <i data-lucide="info" class="w-4 h-4 flex-shrink-0"></i>
                            Email sudah terdaftar via Google
                        </div>
                        <p class="text-blue-700 dark:text-blue-400 mb-3">
                            Email <strong><?= htmlspecialchars($_POST['email'] ?? '') ?></strong> sudah
                            terdaftar menggunakan akun Google dan belum memiliki password.
                        </p>
                        <div class="space-y-2">
                            <a href="auth/google-callback.php"
                               class="flex items-center justify-center gap-2 w-full py-2.5 bg-white dark:bg-slate-700 border border-blue-300 dark:border-blue-700 hover:bg-blue-50 dark:hover:bg-slate-600 text-blue-800 dark:text-blue-300 font-bold rounded-xl text-sm transition">
                                <svg class="w-4 h-4" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                                Masuk dengan Google
                            </a>
                            <p class="text-xs text-blue-600 dark:text-blue-400 text-center">
                                Setelah masuk, kamu bisa tambah password di
                                <a href="profile.php" class="font-bold underline">Edit Profil</a>.
                            </p>
                        </div>
                    </div>

                <?php elseif ($errorType === 'already_registered_full'): ?>
                    <div class="mb-5 p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-300 dark:border-amber-800 rounded-xl text-sm transition-colors duration-300">
                        <div class="flex items-center gap-2 font-bold text-amber-800 dark:text-amber-300 mb-1">
                            <i data-lucide="user-check" class="w-4 h-4 flex-shrink-0"></i>
                            Akun sudah terdaftar
                        </div>
                        <p class="text-amber-700 dark:text-amber-400 mb-3">
                            Email <strong><?= htmlspecialchars($_POST['email'] ?? '') ?></strong> sudah
                            terdaftar. Kamu bisa masuk dengan password atau Google.
                        </p>
                        <div class="flex gap-2">
                            <a href="login.php"
                               class="flex-1 text-center py-2 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-lg text-xs transition">
                                Masuk dengan Password
                            </a>
                            <a href="auth/google-callback.php"
                               class="flex-1 text-center py-2 bg-white dark:bg-slate-700 border border-amber-300 dark:border-amber-700 hover:bg-amber-50 dark:hover:bg-slate-600 text-amber-800 dark:text-amber-300 font-bold rounded-lg text-xs transition flex items-center justify-center gap-1.5">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                                via Google
                            </a>
                        </div>
                    </div>

                <?php elseif ($errorType === 'already_registered'): ?>
                    <div class="mb-5 p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-300 dark:border-amber-800 rounded-xl text-sm transition-colors duration-300">
                        <div class="flex items-center gap-2 font-bold text-amber-800 dark:text-amber-300 mb-1">
                            <i data-lucide="user-check" class="w-4 h-4 flex-shrink-0"></i>
                            Email sudah terdaftar
                        </div>
                        <p class="text-amber-700 dark:text-amber-400 mb-3">
                            Email <strong><?= htmlspecialchars($_POST['email'] ?? '') ?></strong> sudah
                            memiliki akun. Silakan masuk.
                        </p>
                        <a href="login.php?email=<?= urlencode($_POST['email'] ?? '') ?>"
                           class="block w-full text-center py-2 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-lg text-xs transition">
                            Masuk Sekarang
                        </a>
                    </div>

                <?php elseif ($errorType === 'password_mismatch'): ?>
                    <div class="mb-5 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl text-sm transition-colors duration-300">
                        <div class="flex items-center gap-2 font-bold text-red-700 dark:text-red-400 mb-1">
                            <i data-lucide="lock-keyhole" class="w-4 h-4 flex-shrink-0"></i>
                            Konfirmasi password tidak cocok
                        </div>
                        <p class="text-red-600 dark:text-red-400">Pastikan kedua password yang kamu masukkan sama persis.</p>
                    </div>

                <?php elseif ($error): ?>
                    <div class="mb-5 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 text-sm rounded-xl flex items-center gap-2 transition-colors duration-300">
                        <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <!-- Tombol Google -->
                <a href="auth/google-callback.php"
                   class="w-full flex items-center justify-center gap-3 py-2.5 px-4 border-2 border-gray-200 dark:border-slate-600 rounded-xl hover:border-gray-300 dark:hover:border-slate-500 hover:bg-gray-50 dark:hover:bg-slate-700 transition-all text-sm font-semibold text-gray-700 dark:text-gray-300 mb-5">
                    <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                    </svg>
                    <span>Daftar dengan Google</span>
                </a>

                <!-- Divider -->
                <div class="flex items-center gap-3 mb-5">
                    <div class="flex-1 h-px bg-gray-100 dark:bg-slate-600"></div>
                    <span class="text-xs text-gray-400 dark:text-gray-500 font-medium">atau daftar dengan email</span>
                    <div class="flex-1 h-px bg-gray-100 dark:bg-slate-600"></div>
                </div>

                <!-- Form Daftar -->
                <form method="POST" class="space-y-5">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Nama Lengkap</label>
                        <div class="relative">
                            <i data-lucide="user" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 dark:text-gray-500"></i>
                            <input type="text" name="nama" required value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"
                                   class="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-slate-700 border border-gray-200 dark:border-slate-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all"
                                   placeholder="Nama lengkap Anda">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Email</label>
                        <div class="relative">
                            <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 dark:text-gray-500"></i>
                            <input type="email" name="email" id="emailInput" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                   class="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-slate-700 border border-gray-200 dark:border-slate-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all"
                                   placeholder="nama@email.com">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Password</label>
                        <div class="relative">
                            <i data-lucide="lock" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 dark:text-gray-500"></i>
                            <input type="password" name="password" id="passInput" required
                                   class="w-full pl-10 pr-10 py-2.5 bg-white dark:bg-slate-700 border border-gray-200 dark:border-slate-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all"
                                   placeholder="Minimal 6 karakter"
                                   oninput="checkStrength(this.value)">
                            <button type="button" onclick="togglePass('passInput','eye1')"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300 transition">
                                <i data-lucide="eye" class="w-4 h-4" id="eye1"></i>
                            </button>
                        </div>
                        <!-- Password strength indicator -->
                        <div class="mt-1.5 flex gap-1" id="strengthBars">
                            <div class="h-1 flex-1 rounded-full bg-gray-200 dark:bg-slate-600 transition-all" id="bar1"></div>
                            <div class="h-1 flex-1 rounded-full bg-gray-200 dark:bg-slate-600 transition-all" id="bar2"></div>
                            <div class="h-1 flex-1 rounded-full bg-gray-200 dark:bg-slate-600 transition-all" id="bar3"></div>
                            <div class="h-1 flex-1 rounded-full bg-gray-200 dark:bg-slate-600 transition-all" id="bar4"></div>
                        </div>
                        <p id="strengthLabel" class="text-[11px] text-gray-400 mt-0.5"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Konfirmasi Password</label>
                        <div class="relative">
                            <i data-lucide="lock" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 dark:text-gray-500"></i>
                            <input type="password" name="password2" id="pass2Input" required
                                   class="w-full pl-10 pr-10 py-2.5 bg-white dark:bg-slate-700 border border-gray-200 dark:border-slate-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all"
                                   placeholder="Ulangi password"
                                   oninput="checkMatch()">
                            <button type="button" onclick="togglePass('pass2Input','eye2')"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300 transition">
                                <i data-lucide="eye" class="w-4 h-4" id="eye2"></i>
                            </button>
                        </div>
                        <p id="matchLabel" class="text-[11px] mt-0.5"></p>
                    </div>
                    <button type="submit"
                            class="w-full py-3 bg-primary text-white font-bold rounded-xl hover:bg-primary-dark transition-all shadow-md shadow-primary/25 text-sm">
                        Daftar Sekarang
                    </button>
                </form>

                <p class="mt-6 text-center text-sm text-gray-500 dark:text-gray-400">
                    Sudah punya akun?
                    <a href="login.php" class="text-primary font-semibold hover:underline">Masuk di sini</a>
                </p>
            </div>
        </div>
    </div>

<script>
lucide.createIcons();

// Toggle show/hide password
function togglePass(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    if (input.type === 'password') {
        input.type = 'text';
        icon.setAttribute('data-lucide', 'eye-off');
    } else {
        input.type = 'password';
        icon.setAttribute('data-lucide', 'eye');
    }
    lucide.createIcons();
}

// Password strength checker
function checkStrength(val) {
    const bars   = ['bar1','bar2','bar3','bar4'];
    const label  = document.getElementById('strengthLabel');
    const colors = ['bg-red-400','bg-orange-400','bg-yellow-400','bg-green-500'];
    const labels = ['Sangat lemah','Lemah','Cukup kuat','Kuat'];

    let score = 0;
    if (val.length >= 6)  score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val) && /[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    bars.forEach((id, i) => {
        const el = document.getElementById(id);
        // Menambahkan kelas dark:bg-slate-600 untuk bar yang kosong di dark mode
        el.className = 'h-1 flex-1 rounded-full transition-all ' +
            (i < score ? colors[score - 1] : 'bg-gray-200 dark:bg-slate-600');
    });
    
    label.textContent = val.length ? labels[Math.max(0, score - 1)] : '';
    label.className   = 'text-[11px] mt-0.5 ' +
        (score >= 3 ? 'text-green-600 dark:text-green-400' : score >= 2 ? 'text-yellow-600 dark:text-yellow-400' : 'text-red-500 dark:text-red-400');
}

// Password match checker
function checkMatch() {
    const p1    = document.getElementById('passInput').value;
    const p2    = document.getElementById('pass2Input').value;
    const label = document.getElementById('matchLabel');
    if (!p2) { label.textContent = ''; return; }
    if (p1 === p2) {
        label.textContent = '✓ Password cocok';
        label.className   = 'text-[11px] mt-0.5 text-green-600 dark:text-green-400';
    } else {
        label.textContent = '✗ Password tidak cocok';
        label.className   = 'text-[11px] mt-0.5 text-red-500 dark:text-red-400';
    }
}

// Auto-fill email jika ada di URL (?email=...)
const urlEmail = new URLSearchParams(window.location.search).get('email');
if (urlEmail) document.getElementById('emailInput').value = urlEmail;
</script>

<script>lucide.createIcons();</script>