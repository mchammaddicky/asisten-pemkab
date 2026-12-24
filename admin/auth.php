<?php
// Pengaturan keamanan sesi & autentikasi admin

define('ADMIN_SESSION_TIMEOUT', 1800); // 30 menit (1800 detik)

/**
 * Mengatur header keamanan dasar dan mencegah browser menyimpan cache halaman admin.
 */
function sendSecurityHeaders(): void
{
    if (!headers_sent()) {
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
}

/**
 * Memulai sesi PHP dengan konfigurasi cookie yang aman.
 */
function startSecureSession(): void
{
    sendSecurityHeaders();

    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('ASISTEN_ADMIN_SESS');
    session_start();
}

/**
 * Menghapus sesi dan cookie sesi secara tuntas.
 */
function destroyAdminSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        startSecureSession();
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]
        );
    }

    session_destroy();
}

/**
 * Mengecek apakah admin sedang login.
 */
function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

/**
 * Mengecek apakah sesi sudah melewati batas 30 menit tidak aktif.
 */
function isSessionExpired(): bool
{
    if (!isset($_SESSION['last_activity'])) {
        return true;
    }
    return (time() - (int)$_SESSION['last_activity']) > ADMIN_SESSION_TIMEOUT;
}

/**
 * Membuat / mengambil token CSRF untuk sesi aktif.
 */
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Memverifikasi token CSRF menggunakan hash_equals (tahan timing attack).
 */
function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Proteksi untuk halaman HTML (admin.php, view_lampiran.php).
 * Mengalihkan ke login.php jika belum login atau sesi kedaluwarsa.
 */
function requireAdminPage(): void
{
    startSecureSession();

    if (!isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }

    if (isSessionExpired()) {
        destroyAdminSession();
        header('Location: login.php?timeout=1');
        exit;
    }

    // Perbarui waktu aktivitas terakhir
    $_SESSION['last_activity'] = time();
}

/**
 * Proteksi untuk endpoint API JSON.
 * Mengembalikan HTTP 401 dengan format JSON jika belum login atau sesi kedaluwarsa.
 */
function requireAdminApi(): void
{
    startSecureSession();

    if (!isAdminLoggedIn()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'error',
            'message' => 'Akses ditolak. Silakan login terlebih dahulu.',
        ]);
        exit;
    }

    if (isSessionExpired()) {
        destroyAdminSession();
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'error',
            'message' => 'Sesi telah berakhir karena tidak aktif selama 30 menit. Silakan login kembali.',
        ]);
        exit;
    }

    // Perbarui waktu aktivitas terakhir
    $_SESSION['last_activity'] = time();
}

/**
 * Mengambil alamat IP klien untuk pembatasan percobaan login.
 */
function getClientIp(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}