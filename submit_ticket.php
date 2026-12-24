<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'config/database.php';

// Pastikan request menggunakan method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Method tidak diizinkan.'
    ]);
    exit;
}

// 1. Tangkap Data dari $_POST (FormData)
$nama_warga    = isset($_POST['nama_warga']) ? trim($_POST['nama_warga']) : '';
$no_hp         = isset($_POST['no_hp']) ? trim($_POST['no_hp']) : '';
$pesan_kendala = isset($_POST['pesan_kendala']) ? trim($_POST['pesan_kendala']) : '';

// Validasi input Wajib
if (empty($nama_warga) || empty($no_hp) || empty($pesan_kendala)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Mohon lengkapi nama, nomor WhatsApp, dan deskripsi kendala.'
    ]);
    exit;
}

// 2. Proses File Lampiran (Jika Ada)
$nama_file_db = NULL;

if (isset($_FILES['lampiran']) && $_FILES['lampiran']['error'] === UPLOAD_ERR_OK) {
    $file_tmp   = $_FILES['lampiran']['tmp_name'];
    $file_name  = $_FILES['lampiran']['name'];
    $file_ext   = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    $ext_diizinkan = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];

    if (in_array($file_ext, $ext_diizinkan)) {
        // Buat nama unik untuk berkas
        $nama_file_db = time() . '_' . preg_replace("/[^a-zA-Z0-9\._-]/", "", $file_name);
        $target_dir   = 'uploads/';

        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        move_uploaded_file($file_tmp, $target_dir . $nama_file_db);
    }
}

// 3. Simpan Ke Database (Prepared Statement untuk Keamanan)
$stmt = mysqli_prepare($conn, "INSERT INTO laporan_warga (nama_warga, no_hp, pesan_kendala, lampiran, status, created_at) VALUES (?, ?, ?, ?, 'Pending', NOW())");

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "ssss", $nama_warga, $no_hp, $pesan_kendala, $nama_file_db);
    
    if (mysqli_stmt_execute($stmt)) {
        echo json_encode([
            'status'  => 'success',
            'message' => 'Laporan pengaduan berhasil disimpan.'
        ]);
    } else {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Gagal menyimpan ke database: ' . mysqli_error($conn)
        ]);
    }
    mysqli_stmt_close($stmt);
} else {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Gagal mempersiapkan query database.'
    ]);
}
?>