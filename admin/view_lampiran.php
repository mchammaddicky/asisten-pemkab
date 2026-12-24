<?php
require_once 'auth.php';
requireAdminPage();

$requestedFile = $_GET['file'] ?? '';
$safeFilename  = basename($requestedFile);

// Tolak nama file kosong, tersembunyi (seperti .htaccess), atau mengandung karakter mencurigakan
if ($safeFilename === '' || $safeFilename[0] === '.' || $safeFilename !== $requestedFile) {
    http_response_code(400);
    exit('Nama file tidak valid.');
}

$uploadsDir = realpath(__DIR__ . '/../uploads');
if ($uploadsDir === false) {
    http_response_code(404);
    exit('Direktori lampiran tidak ditemukan.');
}

$filePath = realpath($uploadsDir . DIRECTORY_SEPARATOR . $safeFilename);

// Pastikan file benar-benar ada dan berada di dalam folder uploads/
if ($filePath === false || strpos($filePath, $uploadsDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($filePath)) {
    http_response_code(404);
    exit('File lampiran tidak ditemukan.');
}

// Deteksi tipe MIME file asli
$mimeType = 'application/octet-stream';
if (function_exists('finfo_open')) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo !== false) {
        $detected = finfo_file($finfo, $filePath);
        if (is_string($detected) && $detected !== '') {
            $mimeType = $detected;
        }
        finfo_close($finfo);
    }
}

// Hanya tipe gambar aman dan PDF yang ditampilkan langsung (inline).
// File lain (termasuk HTML/SVG/PHP) dipaksa unduh sebagai binary agar tidak dieksekusi browser.
$safeInlineMimes = [
    'image/jpeg',
    'image/png',
    'image/gif',
    'image/webp',
    'application/pdf',
];

if (in_array($mimeType, $safeInlineMimes, true)) {
    $disposition = 'inline';
} else {
    $mimeType    = 'application/octet-stream';
    $disposition = 'attachment';
}

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($filePath));
header('Content-Disposition: ' . $disposition . '; filename="' . addslashes($safeFilename) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');

readfile($filePath);
exit;