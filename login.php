<?php
// Pastikan session dimulai di paling atas sebelum output apa pun
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = 'Masuk - Arafah Printing';
require_once __DIR__ . '/config/db.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (empty($email) || empty($pass)) {
        $error = 'empty_fields';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = 'not_registered';
        } elseif (!empty($user['password']) && password_verify($pass, $user['password'])) {
            // Regenerasi ID Sesi untuk keamanan dari Session Hijacking
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];

            if ($_SESSION['role'] === 'admin') {
                header('Location: admin/index.php');
            } else {
                $redirect = $_SESSION['redirect_after_login'] ?? 'index.php';
                unset($_SESSION['redirect_after_login']);
                header('Location: ' . $redirect);
            }
            exit;
        } elseif (!empty($user['password']) && !password_verify($pass, $user['password'])) {
            $error = !empty($user['google_id']) ? 'wrong_password_has_google' : 'wrong_password';
        } elseif (empty($user['password']) && !empty($user['google_id'])) {
            $error = 'google_only';
        } else {
            $error = 'wrong_password';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

    <div class="min-h-[80vh] flex items-center justify-center bg-dots dark:bg-slate-900 py-12 px-4 transition-colors duration-300">
        <div class="w-full max-w-md fade-up">
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-xl dark:shadow-none border border-gray-200 dark:border-slate-700 p-8 transition-colors duration-300">
                
                <!-- Header Kartu -->
                <div class="text-center mb-8">
                    <div class="w-14 h-14 bg-primary/10 dark:bg-primary/20 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="log-in" class="w-7 h-7 text-primary"></i>
                    </div>
                    <h1 class="text-2xl font-black text-gray-900 dark:text-white">Masuk ke Akun</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Silakan masuk untuk melanjutkan pemesanan</p>
                </div>

                <!-- Notifikasi Kondisional -->
                <?php if ($error === 'empty_fields'): ?>
                    <div class="mb-5 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl text-sm flex items-center gap-2 text-red-700 dark:text-red-400 animate-shake">
                        <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i>
                        <span>Email dan password wajib diisi.</span>
                    </div>

                <?php elseif ($error === 'not_registered'): ?>
                    <div class="mb-5 p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-300 dark:border-amber-800 rounded-xl text-sm transition-colors duration-300 animate-shake">
                        <div class="flex items-center gap-2 font-bold text-amber-800 dark:text-amber-300 mb-1">
                            <i data-lucide="user-x" class="w-4 h-4 flex-shrink-0"></i>
                            Akun belum terdaftar
                        </div>
                        <p class="text-amber-700 dark:text-amber-400 mb-3">Email <strong class="break-all"><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></strong> tidak ditemukan di sistem kami.</p>
                        <div class="flex gap-2">
                            <a href="register.php" class="flex-1 text-center py-2.5 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-lg text-xs transition shadow-sm">
                                Daftar Sekarang
                            </a>
                            <a href="auth/google-callback.php" class="flex-1 text-center py-2.5 bg-white dark:bg-slate-700 border border-gray-200 dark:border-slate-600 hover:bg-gray-50 dark:hover:bg-slate-600 text-gray-700 dark:text-gray-200 font-bold rounded-lg text-xs transition flex items-center justify-center gap-1.5 shadow-sm">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                                Gunakan Google
                            </a>
                        </div>
                    </div>

                <?php elseif ($error === 'wrong_password'): ?>
                    <div class="mb-5 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl text-sm transition-colors duration-300 animate-shake">
                        <div class="flex items-center gap-2 font-bold text-red-700 dark:text-red-400 mb-1">
                            <i data-lucide="lock-keyhole" class="w-4 h-4 flex-shrink-0"></i>
                            Password salah
                        </div>
                        <p class="text-red-600 dark:text-red-400">Password tidak sesuai. Periksa kembali penggunaan huruf besar/kecil (*Caps Lock*).</p>
                    </div>

                <?php elseif ($error === 'wrong_password_has_google'): ?>
                    <div class="mb-5 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl text-sm transition-colors duration-300 animate-shake">
                        <div class="flex items-center gap-2 font-bold text-red-700 dark:text-red-400 mb-2">
                            <i data-lucide="lock-keyhole" class="w-4 h-4 flex-shrink-0"></i>
                            Password tidak cocok
                        </div>
                        <p class="text-red-600 dark:text-red-400 mb-3">Password Anda salah. Akun Anda terhubung dengan Google, Anda bisa masuk secara instan:</p>
                        <a href="auth/google-callback.php" class="flex items-center justify-center gap-2 py-2.5 bg-white dark:bg-slate-700 border border-red-200 dark:border-slate-600 hover:bg-gray-50 dark:hover:bg-slate-600 text-red-600 dark:text-red-400 font-bold rounded-xl text-xs transition shadow-sm">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                            Masuk dengan Google
                        </a>
                    </div>

                <?php elseif ($error === 'google_only'): ?>
                    <div class="mb-5 p-4 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl text-sm transition-colors duration-300 animate-shake">
                        <div class="flex items-center gap-2 font-bold text-blue-800 dark:text-blue-300 mb-1">
                            <i data-lucide="info" class="w-4 h-4 flex-shrink-0"></i>
                            Gunakan Autentikasi Google
                        </div>
                        <p class="text-blue-700 dark:text-blue-400 mb-3">
                            Email <strong><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></strong> terdaftar via metode Google tunggal (belum memiliki password manual).
                        </p>
                        <a href="auth/google-callback.php" class="flex items-center justify-center gap-2 py-2.5 bg-white dark:bg-slate-700 border border-blue-300 dark:border-blue-700 hover:bg-blue-50 dark:hover:bg-slate-600 text-blue-800 dark:text-blue-300 font-bold rounded-xl text-sm transition shadow-sm">
                            <svg class="w-4 h-4" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                            Masuk lewat Google
                        </a>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-2 text-center">
                            Anda bisa menyetel kata sandi baru di halaman <a href="profile.php" class="font-bold underline text-blue-500">Pengaturan Profil</a> setelah masuk.
                        </p>
                    </div>
                <?php endif; ?>

                <!-- Tombol Utama OAuth Google -->
                <a href="auth/google-callback.php"
                   class="w-full flex items-center justify-center gap-3 py-2.5 px-4 border-2 border-gray-200 dark:border-slate-600 rounded-xl hover:border-gray-300 dark:hover:border-slate-500 hover:bg-gray-50 dark:hover:bg-slate-700 transition-all text-sm font-semibold text-gray-700 dark:text-gray-300 mb-5 shadow-sm">
                    <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                    </svg>
                    <span>Masuk dengan Google</span>
                </a>

                <!-- Divider -->
                <div class="flex items-center gap-3 mb-5">
                    <div class="flex-1 h-px bg-gray-200 dark:bg-slate-700"></div>
                    <span class="text-xs text-gray-400 dark:text-gray-500 font-medium whitespace-nowrap">atau masuk dengan email</span>
                    <div class="flex-1 h-px bg-gray-200 dark:bg-slate-700"></div>
                </div>

                <!-- Form Login Kredensial -->
                <form method="POST" class="space-y-5">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5">Email</label>
                        <div class="relative">
                            <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 dark:text-gray-500"></i>
                            <input type="email" name="email" required value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                                   class="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-slate-700 border border-gray-200 dark:border-slate-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                                   placeholder="nama@email.com">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5">Password</label>
                        <div class="relative">
                            <i data-lucide="lock" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 dark:text-gray-500"></i>
                            <input type="password" name="password" id="passwordInput" required
                                   class="w-full pl-10 pr-10 py-2.5 bg-white dark:bg-slate-700 border border-gray-200 dark:border-slate-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                                   placeholder="Masukkan password">
                            <button type="button" id="togglePassword"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300 transition-colors p-1" 
                                    title="Tampilkan/Sembunyikan Password">
                                <i data-lucide="eye" class="w-4 h-4" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit"
                            class="w-full py-3 bg-primary hover:bg-red-600 text-white font-bold rounded-xl transition-all shadow-md shadow-primary/20 hover:shadow-lg text-sm tracking-wide">
                        Masuk
                    </button>
                </form>

                <p class="mt-6 text-center text-sm text-gray-500 dark:text-gray-400">
                    Belum punya akun?
                    <a href="register.php" class="text-primary font-bold hover:underline ml-0.5">Daftar di sini</a>
                </p>
            </div>
        </div>
    </div>

    <!-- Script Handling UI -->
    <script>
    (function() {
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('passwordInput');
        const eyeIcon = document.getElementById('eyeIcon');

        if (togglePassword && passwordInput && eyeIcon) {
            togglePassword.addEventListener('click', function(e) {
                // Mencegah submit form tidak sengaja
                e.preventDefault(); 
                
                // Ubah tipe input
                const isPassword = passwordInput.type === 'password';
                passwordInput.type = isPassword ? 'text' : 'password';
                
                // Perbarui attribute Lucide icon secara dinamis
                eyeIcon.setAttribute('data-lucide', isPassword ? 'eye-off' : 'eye');
                lucide.createIcons();
                
                // Kembalikan fokus ke input teks agar ketikan tidak terputus
                passwordInput.focus();
            });
        }
    })();
    </script>

<script>lucide.createIcons();</script>