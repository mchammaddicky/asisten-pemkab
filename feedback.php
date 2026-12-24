<?php
error_reporting(0);
ini_set('display_errors', 0);

header("Content-Type: application/json; charset=UTF-8");

include "config/database.php";

$input = json_decode(file_get_contents("php://input"), true);

$pertanyaan = isset($input["pertanyaan"]) ? trim($input["pertanyaan"]) : "";
$jawaban = isset($input["jawaban"]) ? trim($input["jawaban"]) : "";
$rating = isset($input["rating"]) ? trim($input["rating"]) : "";

if (($rating !== "up" && $rating !== "down") || !$conn) {
    echo json_encode(["status" => "error", "message" => "Data tidak valid"]);
    exit;
}

$p_clean = mysqli_real_escape_string($conn, $pertanyaan);
$j_clean = mysqli_real_escape_string($conn, $jawaban);
$r_clean = mysqli_real_escape_string($conn, $rating);

$sql = "INSERT INTO feedback (pertanyaan, jawaban, rating) VALUES ('$p_clean', '$j_clean', '$r_clean')";

if (mysqli_query($conn, $sql)) {
    echo json_encode(["status" => "success", "message" => "Terima kasih atas masukan Anda!"]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal menyimpan feedback"]);
}
?>