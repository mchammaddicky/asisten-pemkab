<?php

include "config/database.php";

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if ($query === '') {
    echo json_encode([
        "status" => "error",
        "message" => "Pertanyaan kosong"
    ]);
    exit;
}

$sql = "SELECT * FROM layanan 
        WHERE nama_layanan LIKE ?
        OR deskripsi LIKE ?
        OR persyaratan LIKE ?
        OR prosedur LIKE ?";

$stmt = mysqli_prepare($conn, $sql);

$search = "%" . $query . "%";

mysqli_stmt_bind_param(
    $stmt,
    "ssss",
    $search,
    $search,
    $search,
    $search
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$data = [];

while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

echo json_encode([
    "status" => "success",
    "jumlah" => count($data),
    "data" => $data
], JSON_UNESCAPED_UNICODE);

?>