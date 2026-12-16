<?php
// ================================
// AUTH SIWARGA
// ================================
require_once __DIR__ . '/config.php';

// ---- Path dari folder utama proyek (SIWARGA) ----
const LOGIN_PATH  = '/PAGES/login.php';
const LOGOUT_PATH = '/PAGES/logout.php';
const DASHBOARD_PATH = [
    'super_admin' => '/PAGES/SUPER ADMIN/dashboard.php',
    'admin'       => '/PAGES/ADMIN/dashboard.php',
    'warga'       => '/PAGES/USER/dashboard.php',
];

// URL folder proyek terhadap document root (contoh XAMPP: "/SIWARGA").
// dirname(__DIR__) = naik satu level dari folder CONFIG ke folder utama proyek.
$docRoot = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
define('BASE_URL', rtrim(substr(str_replace('\\', '/', dirname(__DIR__)), strlen($docRoot)), '/'));

// (cookie ga kebaca sama JS)
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function url(string $path): string
{
    return BASE_URL . str_replace(' ', '%20', $path);
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function keluar(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// Wajib login. Status akun dan role dicek ulang ke database setiap halaman dibuka,
// jadi akun yang dinonaktifkan atau diubah rolenya langsung berlaku.
function wajib_login(): void
{
    global $pdo;

    if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
        redirect(LOGIN_PATH);
    }

    $stmt = $pdo->prepare('SELECT u.is_active, r.kode AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || !$user['is_active']) {
        keluar();
        redirect(LOGIN_PATH);
    }
    $_SESSION['role'] = $user['role'];
}

// Contoh: wajib_role('super_admin');  atau  wajib_role('super_admin', 'admin');
function wajib_role(string ...$role): void
{
    wajib_login();
    if (!in_array($_SESSION['role'], $role, true)) {
        // Salah halaman: kembalikan ke dashboard miliknya sendiri
        redirect(DASHBOARD_PATH[$_SESSION['role']] ?? LOGIN_PATH);
    }
}
