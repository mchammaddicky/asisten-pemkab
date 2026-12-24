<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'auth.php';
requireAdminApi();

// Validasi Request Method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Method tidak diizinkan.',
    ]);
    exit;
}

// Validasi Token CSRF
$csrfToken = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verifyCsrfToken($csrfToken)) {
    http_response_code(403);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Token keamanan (CSRF) tidak valid. Silakan muat ulang halaman.',
    ]);
    exit;
}

require_once '../config/database.php';

// Tangkap ID Laporan
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => 'ID laporan tidak valid.',
    ]);
    exit;
}

// Ambil nama file lampiran terlebih dahulu
$lampiranFile = '';
$queryGet = $conn->prepare("SELECT lampiran FROM laporan_warga WHERE id = ? LIMIT 1");
$queryGet->bind_param('i', $id);
$queryGet->execute();
$row = $queryGet->get_result()->fetch_assoc();
$queryGet->close();

if (!$row) {
    $conn->close();
    http_response_code(404);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Laporan tidak ditemukan.',
    ]);
    exit;
}

$lampiranFile = $row['lampiran'] ?? '';

$conn->begin_transaction();

try {
    // 1. Hapus semua riwayat tindak lanjut laporan ini
    $stmtRiwayat = $conn->prepare("DELETE FROM laporan_riwayat WHERE laporan_id = ?");
    $stmtRiwayat->bind_param('i', $id);
    $stmtRiwayat->execute();
    $stmtRiwayat->close();

    // 2. Hapus data utama laporan
    $stmt = $conn->prepare("DELETE FROM laporan_warga WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    if ($affected <= 0) {
        $conn->rollback();
        $conn->close();
        http_response_code(404);
        echo json_encode([
            'status'  => 'error',
            'message' => 'Laporan tidak ditemukan.',
        ]);
        exit;
    }

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    $conn->close();
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Gagal menghapus data laporan.',
    ]);
    exit;
}

$conn->close();

// Hapus file lampiran secara aman setelah transaksi database berhasil
if ($lampiranFile !== '') {
    $uploadsDir   = realpath(__DIR__ . '/../uploads');
    $safeFilename = basename($lampiranFile);
    if ($uploadsDir !== false && $safeFilename !== '' && $safeFilename[0] !== '.') {
        $filePath = realpath($uploadsDir . DIRECTORY_SEPARATOR . $safeFilename);
        if ($filePath !== false && strpos($filePath, $uploadsDir . DIRECTORY_SEPARATOR) === 0 && is_file($filePath)) {
            unlink($filePath);
        }
    }
}

echo json_encode([
    'status'  => 'success',
    'message' => 'Laporan beserta riwayat tindak lanjutnya berhasil dihapus.',
]);