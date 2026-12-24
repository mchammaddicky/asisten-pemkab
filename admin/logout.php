<?php
require_once 'auth.php';
startSecureSession();

// Hanya izinkan logout melalui POST + CSRF token
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (isAdminLoggedIn() && !isSessionExpired()) {
        header('Location: admin.php');
    } else {
        header('Location: login.php');
    }
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (!verifyCsrfToken($csrfToken)) {
    http_response_code(403);
    exit('Permintaan logout ditolak: token keamanan (CSRF) tidak valid.');
}

destroyAdminSession();
header('Location: login.php?logout=1');
exit;