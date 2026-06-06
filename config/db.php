<?php
// ============================================
// SESSION - sebelum apapun
// ============================================
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    ini_set('session.gc_maxlifetime', 86400);
    ini_set('session.cookie_lifetime', 86400);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', $isHttps ? '1' : '0');
    ini_set('session.cookie_path', '/');

    session_name('ARAFAH_SESS');
    session_start();
}

// ============================================
// Koneksi Database - baca dari ENV Render
// ============================================
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

// Render MySQL (via PlanetScale atau Render MySQL add-on)
$host   = getenv('DB_HOST')     ?: 'localhost';
$dbname = getenv('DB_DATABASE') ?: 'arafah_print';
$user   = getenv('DB_USER')     ?: 'root';
$pass   = getenv('DB_PASSWORD') ?: '';
$port   = getenv('DB_PORT')     ?: '3306';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function formatRupiah($angka): string
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function getUnreadCount(PDO $pdo, int $user_id, string $role): int
{
    if ($role === 'admin') {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM direct_messages
            WHERE sender_role = 'customer' AND is_read = 0
        ");
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM direct_messages
            WHERE user_id = ? AND sender_role = 'admin' AND is_read = 0
        ");
        $stmt->execute([$user_id]);
    }
    return (int)$stmt->fetchColumn();
}

function timeAgo(string $datetime): string
{
    $now  = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);

    if ($diff->y > 0) return $diff->y . ' tahun lalu';
    if ($diff->m > 0) return $diff->m . ' bulan lalu';
    if ($diff->d > 0) return $diff->d . ' hari lalu';
    if ($diff->h > 0) return $diff->h . ' jam lalu';
    if ($diff->i > 0) return $diff->i . ' menit lalu';
    return 'Baru saja';
}

function getStatusInfo(string $status): array
{
    $map = [
        'menunggu'   => ['label' => 'Menunggu Konfirmasi', 'color' => 'bg-amber-100 text-amber-700', 'icon' => 'clock',        'step' => 1],
        'diproses'   => ['label' => 'Sedang Diproses',     'color' => 'bg-blue-100 text-blue-700',   'icon' => 'loader',       'step' => 2],
        'selesai'    => ['label' => 'Selesai',             'color' => 'bg-green-100 text-green-700', 'icon' => 'check-circle', 'step' => 3],
        'dibatalkan' => ['label' => 'Dibatalkan',          'color' => 'bg-red-100 text-red-700',     'icon' => 'x-circle',    'step' => 0],
    ];
    return $map[$status] ?? $map['menunggu'];
}