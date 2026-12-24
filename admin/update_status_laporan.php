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

// Tangkap dan Validasi Parameter Input
$id      = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$status  = isset($_POST['status']) ? trim((string)$_POST['status']) : '';
$catatan = isset($_POST['catatan']) ? trim((string)$_POST['catatan']) : '';
$adminId = (int)($_SESSION['admin_id'] ?? 0);

if ($id <= 0 || $status === '' || $adminId <= 0) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Parameter ID, Status, atau sesi admin tidak valid.',
    ]);
    exit;
}

// Validasi Pilihan Status yang Diperbolehkan
$allowed_status = ['Pending', 'Proses', 'Selesai'];
if (!in_array($status, $allowed_status, true)) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Nilai status tidak valid.',
    ]);
    exit;
}

// Batasi panjang catatan agar wajar
$maxCatatan = 1000;
$panjangCatatan = function_exists('mb_strlen')
    ? mb_strlen($catatan, 'UTF-8')
    : strlen($catatan);

if ($panjangCatatan > $maxCatatan) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => "Catatan tindak lanjut maksimal {$maxCatatan} karakter.",
    ]);
    exit;
}

// Cek status saat ini di database
$stmtCek = $conn->prepare("SELECT status FROM laporan_warga WHERE id = ? LIMIT 1");
$stmtCek->bind_param('i', $id);
$stmtCek->execute();
$currentRow = $stmtCek->get_result()->fetch_assoc();
$stmtCek->close();

if (!$currentRow) {
    $conn->close();
    http_response_code(404);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Laporan tidak ditemukan.',
    ]);
    exit;
}

$statusLama    = $currentRow['status'];
$statusBerubah = ($status !== $statusLama);
$adaCatatan    = ($catatan !== '');

// Tolak jika status tidak berubah dan catatan kosong
if (!$statusBerubah && !$adaCatatan) {
    $conn->close();
    echo json_encode([
        'status'  => 'error',
        'message' => 'Silakan ubah status atau isi catatan tindak lanjut terlebih dahulu.',
    ]);
    exit;
}

$conn->begin_transaction();

try {
    // 1. Update status di laporan_warga hanya jika status berubah
    if ($statusBerubah) {
        $stmtUpdate = $conn->prepare("UPDATE laporan_warga SET status = ? WHERE id = ?");
        $stmtUpdate->bind_param('si', $status, $id);
        $stmtUpdate->execute();
        $stmtUpdate->close();
    }

    // 2. Simpan entri baru ke laporan_riwayat
    $catatanDb = $adaCatatan ? $catatan : null;
    $stmtRiwayat = $conn->prepare(
        "INSERT INTO laporan_riwayat (laporan_id, status, catatan, admin_id)
         VALUES (?, ?, ?, ?)"
    );
    $stmtRiwayat->bind_param('issi', $id, $status, $catatanDb, $adminId);
    $stmtRiwayat->execute();
    $stmtRiwayat->close();

    $conn->commit();

    if ($statusBerubah && $adaCatatan) {
        $pesan = 'Status dan catatan tindak lanjut berhasil disimpan.';
    } elseif ($statusBerubah) {
        $pesan = 'Status laporan berhasil diperbarui.';
    } else {
        $pesan = 'Catatan tindak lanjut berhasil ditambahkan.';
    }

    echo json_encode([
        'status'         => 'success',
        'message'        => $pesan,
        'status_berubah' => $statusBerubah,
    ]);
} catch (Throwable $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Gagal menyimpan perubahan ke database.',
    ]);
}

$conn->close();