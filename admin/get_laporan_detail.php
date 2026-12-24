<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'auth.php';
requireAdminApi();

require_once '../config/database.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => 'ID Laporan tidak valid.',
    ]);
    exit;
}

// Ambil detail laporan
$stmt =$conn->prepare(
    "SELECT id, nama_warga, no_hp, pesan_kendala, lampiran, status, created_at
     FROM laporan_warga
     WHERE id = ?
     LIMIT 1"
);
$stmt->bind_param('i',$id);
$stmt->execute();$result = $stmt->get_result();$data   = $result->fetch_assoc();$stmt->close();

if (!$data) {$conn->close();
    http_response_code(404);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Data laporan tidak ditemukan.',
    ]);
    exit;
}

// Ambil riwayat tindak lanjut dari yang terbaru
$riwayat = [];
$stmtRiwayat =$conn->prepare(
    "SELECT r.id, r.status, r.catatan, r.created_at,
            COALESCE(NULLIF(a.nama_lengkap, ''), a.username, 'Admin') AS nama_admin
     FROM laporan_riwayat r
     LEFT JOIN admin_users a ON a.id = r.admin_id
     WHERE r.laporan_id = ?
     ORDER BY r.created_at DESC, r.id DESC"
);
$stmtRiwayat->bind_param('i', $id);$stmtRiwayat->execute();
$resRiwayat =$stmtRiwayat->get_result();

while ($row = $resRiwayat->fetch_assoc()) {$riwayat[] = [
        'id'         => (int)$row['id'],
        'status'     => $row['status'],
        'catatan'    => $row['catatan'] ?? '',
        'nama_admin' => $row['nama_admin'],
        'created_at' => date('d/m/Y H:i', strtotime($row['created_at'])),
    ];
}

$stmtRiwayat->close();$conn->close();

echo json_encode([
    'status' => 'success',
    'data'   => [
        'id'            => (int)$data['id'],
        'nama_warga'    => $data['nama_warga'],
        'no_hp'         => $data['no_hp'],
        'pesan_kendala' => $data['pesan_kendala'],
        'lampiran'      => !empty($data['lampiran']) ? basename($data['lampiran']) : '',
        'status'        => $data['status'],
        'created_at'    => date('d/m/Y H:i', strtotime($data['created_at'])),
        'riwayat'       => $riwayat,
    ],
]);