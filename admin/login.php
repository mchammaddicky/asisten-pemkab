<?php
require_once 'auth.php';
require_once '../config/database.php';

startSecureSession();

// Jika sudah login dan sesi masih aktif, langsung arahkan ke dashboard
if (isAdminLoggedIn() && !isSessionExpired()) {
    $_SESSION['last_activity'] = time();
    header('Location: admin.php');
    exit;
}

// Jika sesi sebelumnya sudah kedaluwarsa, bersihkan lalu mulai sesi baru untuk form login
if (isAdminLoggedIn() && isSessionExpired()) {
    destroyAdminSession();
    startSecureSession();
}

$maxAttempts   = 5;
$lockoutWindow = 900; // 15 menit (detik)
$errorMessage  = '';
$infoMessage   = '';
$usernameInput = '';

if (isset($_GET['timeout']) && $_GET['timeout'] === '1') {
    $infoMessage = 'Sesi Anda telah berakhir karena tidak aktif selama 30 menit. Silakan login kembali.';
} elseif (isset($_GET['logout']) && $_GET['logout'] === '1') {
    $infoMessage = 'Anda berhasil keluar dari dashboard admin.';
}

// Hapus catatan percobaan login lama (> 24 jam) agar tabel tetap ringan
$conn->query("DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken     = $_POST['csrf_token'] ?? '';
    $usernameInput = trim($_POST['username'] ?? '');
    $passwordInput = $_POST['password'] ?? '';
    $clientIp      = getClientIp();

    if (!verifyCsrfToken($csrfToken)) {
        $errorMessage = 'Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        // Cek jumlah percobaan gagal dalam 15 menit terakhir
        $stmtCheck = $conn->prepare(
            "SELECT COUNT(*) AS gagal, MAX(attempted_at) AS terakhir
             FROM login_attempts
             WHERE ip_address = ? AND attempted_at >= (NOW() - INTERVAL ? SECOND)"
        );
        $stmtCheck->bind_param('si', $clientIp, $lockoutWindow);
        $stmtCheck->execute();
        $attemptData = $stmtCheck->get_result()->fetch_assoc();
        $stmtCheck->close();

        $jumlahGagal = (int)($attemptData['gagal'] ?? 0);

        if ($jumlahGagal >= $maxAttempts) {
            $terakhirTs = strtotime($attemptData['terakhir']);
            $sisaDetik  = max(1, ($terakhirTs + $lockoutWindow) - time());
            $sisaMenit  = (int)ceil($sisaDetik / 60);
            $errorMessage = "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$sisaMenit} menit.";
        } elseif ($usernameInput === '' || $passwordInput === '') {
            $errorMessage = 'Username dan password wajib diisi.';
        } else {
            // Cari akun admin berdasarkan username
            $stmtUser = $conn->prepare(
                "SELECT id, username, nama_lengkap, password_hash
                 FROM admin_users
                 WHERE username = ?
                 LIMIT 1"
            );
            $stmtUser->bind_param('s', $usernameInput);
            $stmtUser->execute();
            $user = $stmtUser->get_result()->fetch_assoc();
            $stmtUser->close();

            if ($user && password_verify($passwordInput, $user['password_hash'])) {
                // Login berhasil: hapus riwayat gagal untuk IP ini
                $stmtClear = $conn->prepare("DELETE FROM login_attempts WHERE ip_address = ?");
                $stmtClear->bind_param('s', $clientIp);
                $stmtClear->execute();
                $stmtClear->close();

                // Perbarui hash password otomatis jika algoritma PHP diperbarui
                if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                    $newHash = password_hash($passwordInput, PASSWORD_DEFAULT);
                    $stmtRehash = $conn->prepare("UPDATE admin_users SET password_hash = ? WHERE id = ?");
                    $stmtRehash->bind_param('si', $newHash, $user['id']);
                    $stmtRehash->execute();
                    $stmtRehash->close();
                }

                // Regenerasi ID sesi untuk mencegah Session Fixation
                session_regenerate_id(true);

                $_SESSION['admin_id']       = (int)$user['id'];
                $_SESSION['admin_username'] = $user['username'];
                $_SESSION['admin_nama']     = $user['nama_lengkap'] ?: $user['username'];
                $_SESSION['last_activity']  = time();
                $_SESSION['csrf_token']     = bin2hex(random_bytes(32));

                header('Location: admin.php');
                exit;
            } else {
                // Login gagal: catat percobaan ke database
                $stmtLog = $conn->prepare(
                    "INSERT INTO login_attempts (ip_address, username, attempted_at) VALUES (?, ?, NOW())"
                );
                $stmtLog->bind_param('ss', $clientIp, $usernameInput);
                $stmtLog->execute();
                $stmtLog->close();

                $sisaPercobaan = max(0, $maxAttempts - ($jumlahGagal + 1));
                if ($sisaPercobaan > 0) {
                    $errorMessage = "Username atau password salah. Sisa percobaan: {$sisaPercobaan} kali.";
                } else {
                    $errorMessage = 'Username atau password salah. Akses login dikunci sementara selama 15 menit.';
                }
            }
        }
    }
}

$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Asisten Pemkab Bandung</title>
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body class="login-body">

    <div class="login-wrapper">
        <div class="login-card">
            <div class="login-header">
                <img src="../images/logo1.webp" alt="Logo Pemkab Bandung" class="login-logo" onerror="this.style.display='none'">
                <h1>Asisten Pemkab Bandung</h1>
                <p>Portal Login Administrator</p>
            </div>

            <?php if ($infoMessage !== ''): ?>
                <div class="alert alert-info" role="alert">
                    <?= htmlspecialchars($infoMessage, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert-error" role="alert">
                    <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="login-form" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="<?= htmlspecialchars($usernameInput, ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="Masukkan username admin"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        required
                    >
                </div>

                <button type="submit" class="btn-login">Masuk ke Dashboard</button>
            </form>

            <div class="login-footer">
                <a href="../index.php">&larr; Kembali ke Portal Warga</a>
            </div>
        </div>
    </div>

</body>
</html>