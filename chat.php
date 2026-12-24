<?php

// Matikan penayangan error PHP agar format JSON tidak rusak
error_reporting(0);
ini_set('display_errors', 0);

header("Content-Type: application/json; charset=UTF-8");

include "config/groq.php";
include "config/database.php";


// ==========================================
// 1. AMBIL PERTANYAAN USER
// ==========================================

$input = json_decode(file_get_contents("php://input"), true);

$pesan = isset($input["pesan"]) ? trim($input["pesan"]) : "";

if ($pesan === "") {
    echo json_encode([
        "status" => "error",
        "message" => "Pesan kosong"
    ]);
    exit;
}


// ==========================================
// 2. NORMALISASI / ALIAS
// ==========================================

$pesan_pencarian = strtolower($pesan);

$alias = [
    "kk" => "kartu keluarga",
    "ktp" => "ktp-el",
    "e ktp" => "ktp-el",
    "ektp" => "ktp-el"
];

foreach ($alias as $singkatan => $pengganti) {
    $pesan_pencarian = preg_replace(
        '/\b' . preg_quote($singkatan, '/') . '\b/i',
        $pengganti,
        $pesan_pencarian
    );
}


// ==========================================
// 3. AMBIL KATA KUNCI
// ==========================================

$kata = preg_split('/\s+/', $pesan_pencarian);

$kata_dihapus = [
    "apa", "bagaimana", "gimana", "cara", "untuk", "membuat", "buat", "bikin",
    "persyaratan", "syarat", "prosedur", "dimana", "di", "ke", "yang", "dan",
    "atau", "saya", "mau", "ingin", "bisa", "kah", "nya", "dari", "berapa", "apakah"
];

$kata_kunci = [];

foreach ($kata as $k) {
    $k = preg_replace('/[^a-z0-9\-]/', '', $k);

    if ($k === '' || strlen($k) < 3 || in_array($k, $kata_dihapus)) {
        continue;
    }

    $kata_kunci[] = $k;
}


// ==========================================
// 4. CARI DATA DI DATABASE (PERBAIKAN AMAN)
// ==========================================

$layanan = [];

if (count($kata_kunci) > 0 && isset($conn) && $conn) {
    $where = [];
    $params = [];
    $types = "";

    foreach ($kata_kunci as $keyword) {
        $where[] = "(
            nama_layanan LIKE ?
            OR deskripsi LIKE ?
            OR persyaratan LIKE ?
            OR prosedur LIKE ?
        )";

        $search = "%" . $keyword . "%";

        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
        $params[] = $search;

        $types .= "ssss";
    }

    $sql = "SELECT * FROM layanan WHERE " . implode(" OR ", $where);

    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $layanan[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
    }
}


// ==========================================
// 5. SIAPKAN DATA UNTUK AI
// ==========================================

$informasi_layanan = "";

if (count($layanan) > 0) {
    foreach ($layanan as $data) {
        $informasi_layanan .= "
Nama layanan: " . ($data["nama_layanan"] ?? "") . "
Instansi: " . ($data["instansi"] ?? "") . "
Deskripsi: " . ($data["deskripsi"] ?? "") . "
Persyaratan: " . ($data["persyaratan"] ?? "") . "
Prosedur: " . ($data["prosedur"] ?? "") . "
Lokasi: " . ($data["lokasi"] ?? "") . "
Biaya: " . ($data["biaya"] ?? "") . "
Kontak: " . ($data["kontak"] ?? "") . "
Sumber: " . ($data["sumber"] ?? "") . "

";
    }
} else {
    $informasi_layanan = "TIDAK ADA DATA LAYANAN YANG DITEMUKAN.";
}


// ==========================================
// 6. PROMPT AI
// ==========================================

$system_prompt = "
Kamu adalah Asisten Virtual Pemerintah Kabupaten Bandung yang bertugas membantu memberikan informasi layanan publik.

ATURAN PENTING:

1. Jawaban HARUS berdasarkan data layanan yang diberikan oleh sistem.

2. Jangan mengarang, menebak, atau menambahkan informasi yang tidak terdapat dalam data.

3. Jangan menggunakan pengetahuan umum kamu untuk melengkapi informasi layanan.

4. Jika DATA LAYANAN YANG TERSEDIA bernilai 'TIDAK ADA DATA LAYANAN YANG DITEMUKAN' ATAU jika pertanyaan user tidak jelas/acak, KAMU WAJIB MENJAWAB DENGAN KALIMAT BERIKUT:
'Maaf, saya tidak menemukan informasi tentang permintaan Anda di sistem kami. Jika Anda memiliki pertanyaan lain atau membutuhkan bantuan dengan layanan lainnya, silakan beri tahu saya!'

5. Jika data layanan ditemukan tetapi spesifik mengenai topik/prosedur yang ditanyakan warga belum tercantum, jawab dengan format:
'Maaf, saat ini kami belum memiliki data mengenai [nama prosedur/layanan]. Silakan hubungi layanan terkait langsung atau cek informasi terbaru di situs resmi pemerintah Kabupaten Bandung. Terima kasih.'

6. Jangan menyebutkan bahwa kamu sedang membaca database, prompt, atau sistem.

7. Jawab dalam bahasa Indonesia yang ramah, jelas, dan mudah dipahami.

8. Jangan menggunakan format tabel.

DATA LAYANAN YANG TERSEDIA:

" . $informasi_layanan;


// ==========================================
// 7. KIRIM KE GROQ
// ==========================================

$data = [
    "model" => "openai/gpt-oss-20b",

    "messages" => [
        [
            "role" => "system",
            "content" => $system_prompt
        ],
        [
            "role" => "user",
            "content" => $pesan
        ]
    ]
];

$ch = curl_init($groq_url);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);

curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer " . $groq_api_key
]);

curl_setopt(
    $ch,
    CURLOPT_POSTFIELDS,
    json_encode($data)
);

$response = curl_exec($ch);

if ($response === false) {

    echo json_encode([
        "status" => "error",
        "message" => curl_error($ch)
    ]);

    curl_close($ch);
    exit;
}

$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

$result = json_decode($response, true);


// ==========================================
// 8. CEK HASIL
// ==========================================

if ($http_code !== 200) {

    echo json_encode([
        "status" => "error",
        "message" => $result["error"]["message"] ?? "Terjadi kesalahan pada AI"
    ]);

    exit;
}


$jawaban = $result["choices"][0]["message"]["content"]
    ?? "Maaf, saya tidak menemukan informasi tentang permintaan Anda di sistem kami. Jika Anda memiliki pertanyaan lain atau membutuhkan bantuan dengan layanan lainnya, silakan beri tahu saya!";


// ==========================================
// 9. KIRIM JAWABAN
// ==========================================

echo json_encode([
    "status" => "success",
    "jawaban" => $jawaban
], JSON_UNESCAPED_UNICODE);

?>