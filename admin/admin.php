<?php
// -----------------------------------------------------------------------------
// 1. CEK AUTENTIKASI, KONEKSI & HELPER QUERY/PAGINATION
// -----------------------------------------------------------------------------
require_once 'auth.php';
requireAdminPage();

require_once '../config/database.php';

date_default_timezone_set('Asia/Jakarta');

/**
 * Validasi format tanggal YYYY-MM-DD dari query parameter.
 */
function validateDateParam(string $date): string
{
    $date = trim($date);
    if ($date === '') {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if ($dt && $dt->format('Y-m-d') === $date) {
        return $date;
    }
    return '';
}

/**
 * Potong panjang kata kunci pencarian agar tetap aman dan wajar.
 */
function sanitizeSearchInput(string $value, int $maxLen = 150): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    return function_exists('mb_substr')
        ? mb_substr($value, 0, $maxLen, 'UTF-8')
        : substr($value, 0, $maxLen);
}

/**
 * Escape wildcard LIKE menggunakan karakter escape '|'.
 */
function escapeLikePattern(string $value): string
{
    return '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], $value) . '%';
}

/**
 * Bind parameter dinamis untuk mysqli_stmt (kompatibel PHP 7.0 - 8.4+).
 */
function bindStatementParams(mysqli_stmt $stmt, string $types, array $params): void
{
    if ($types === '' || empty($params)) {
        return;
    }
    $refs = [];
    foreach ($params as $key => $value) {
        $refs[$key] = &$params[$key];
    }
    array_unshift($refs, $types);
    call_user_func_array([$stmt, 'bind_param'], $refs);
}

/**
 * Bangun URL admin.php dengan mempertahankan parameter tabel lain + anchor panel.
 */
function buildAdminUrl(array $currentParams, array $overrides = [], string $hash = ''): string
{
    $merged = array_merge($currentParams, $overrides);
    foreach ($merged as $key => $val) {
        if ($val === '' || $val === null) {
            unset($merged[$key]);
        }
    }
    $queryString = http_build_query($merged);
    $url = 'admin.php' . ($queryString !== '' ? '?' . $queryString : '');
    if ($hash !== '') {
        $url .= '#' . ltrim($hash, '#');
    }
    return $url;
}

/**
 * Render keterangan jumlah hasil dan navigasi pagination.
 */
function renderPaginationBar(
    int $currentPage,
    int $totalPages,
    int $totalRows,
    int $totalAll,
    int $perPage,
    bool $isFiltered,
    string $pageParam,
    array $allParams,
    string $hash,
    string $itemLabel
): string {
    if ($totalRows <= 0) {
        return '';
    }

    $from = (($currentPage - 1) * $perPage) + 1;
    $to   = min($totalRows, $currentPage * $perPage);

    $infoHtml = 'Menampilkan <strong>' . number_format($from) . '&ndash;' . number_format($to) . '</strong>'
        . ' dari <strong>' . number_format($totalRows) . '</strong> '
        . htmlspecialchars($itemLabel, ENT_QUOTES, 'UTF-8');

    if ($isFiltered) {
        $infoHtml .= ' <span class="info-total-note">(hasil filter dari total ' . number_format($totalAll) . ' data)</span>';
    }

    $navItems = [];

    // Tombol Sebelumnya
    if ($currentPage > 1) {
        $prevOverride = [$pageParam => ($currentPage - 1 > 1 ? $currentPage - 1 : '')];
        $prevUrl = htmlspecialchars(buildAdminUrl($allParams, $prevOverride, $hash), ENT_QUOTES, 'UTF-8');
        $navItems[] = '<a href="' . $prevUrl . '" class="page-btn page-prev" data-panel-hash="' . htmlspecialchars($hash, ENT_QUOTES, 'UTF-8') . '">&laquo; Sebelumnya</a>';
    } else {
        $navItems[] = '<span class="page-btn page-prev is-disabled" aria-disabled="true">&laquo; Sebelumnya</span>';
    }

    // Daftar nomor halaman dengan elipsis jika halaman banyak
    $pageNumbers = [1];
    $windowStart = max(2, $currentPage - 2);
    $windowEnd   = min($totalPages - 1, $currentPage + 2);
    for ($p = $windowStart; $p <= $windowEnd; $p++) {
        $pageNumbers[] = $p;
    }
    if ($totalPages > 1) {
        $pageNumbers[] = $totalPages;
    }
    $pageNumbers = array_values(array_unique($pageNumbers));
    sort($pageNumbers);

    $prevNum = 0;
    foreach ($pageNumbers as $p) {
        if ($prevNum > 0 && ($p - $prevNum) > 1) {
            $navItems[] = '<span class="page-ellipsis" aria-hidden="true">&hellip;</span>';
        }
        if ($p === $currentPage) {
            $navItems[] = '<span class="page-btn page-num is-active" aria-current="page">' . $p . '</span>';
        } else {
            $pOverride = [$pageParam => ($p > 1 ? $p : '')];
            $pUrl = htmlspecialchars(buildAdminUrl($allParams, $pOverride, $hash), ENT_QUOTES, 'UTF-8');
            $navItems[] = '<a href="' . $pUrl . '" class="page-btn page-num" data-panel-hash="' . htmlspecialchars($hash, ENT_QUOTES, 'UTF-8') . '">' . $p . '</a>';
        }
        $prevNum = $p;
    }

    // Tombol Berikutnya
    if ($currentPage < $totalPages) {
        $nextUrl = htmlspecialchars(buildAdminUrl($allParams, [$pageParam => $currentPage + 1], $hash), ENT_QUOTES, 'UTF-8');
        $navItems[] = '<a href="' . $nextUrl . '" class="page-btn page-next" data-panel-hash="' . htmlspecialchars($hash, ENT_QUOTES, 'UTF-8') . '">Berikutnya &raquo;</a>';
    } else {
        $navItems[] = '<span class="page-btn page-next is-disabled" aria-disabled="true">Berikutnya &raquo;</span>';
    }

    return '<div class="pagination-bar">'
        . '<div class="pagination-info">' . $infoHtml . '</div>'
        . '<nav class="pagination-nav" aria-label="Navigasi halaman ' . htmlspecialchars($itemLabel, ENT_QUOTES, 'UTF-8') . '">'
        . implode('', $navItems)
        . '</nav>'
        . '</div>';
}

// -----------------------------------------------------------------------------
// 2. DATA PROFIL, SAPAAN & STATISTIK GLOBAL (SELURUH DATA, TANPA FILTER)
// -----------------------------------------------------------------------------
$csrfToken    = generateCsrfToken();
$adminNama    = $_SESSION['admin_nama'] ?? $_SESSION['admin_username'] ?? 'Admin Pemkab';
$adminInitial = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $adminNama) ?: 'A', 0, 1));

$jamMenit = (int)date('Gi');
if ($jamMenit >= 400 && $jamMenit <= 1059) {
    $sapaanWaktu = 'Selamat Pagi';
} elseif ($jamMenit >= 1100 && $jamMenit <= 1459) {
    $sapaanWaktu = 'Selamat Siang';
} elseif ($jamMenit >= 1500 && $jamMenit <= 1829) {
    $sapaanWaktu = 'Selamat Sore';
} else {
    $sapaanWaktu = 'Selamat Malam';
}

$hariList = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$bulanList = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$tanggalHariIni = $hariList[(int)date('w')] . ', ' . (int)date('j') . ' ' . $bulanList[(int)date('n')] . ' ' . date('Y');

// Statistik Global Feedback (seluruh data)
$total_pertanyaan = 0;
$total_up         = 0;
$total_down       = 0;

$q_feedback_stats = mysqli_query($conn, "SELECT rating, COUNT(*) AS total FROM feedback GROUP BY rating");
if ($q_feedback_stats) {
    while ($fb_row = mysqli_fetch_assoc($q_feedback_stats)) {
        $jumlah = (int)$fb_row['total'];
        $total_pertanyaan += $jumlah;
        if (($fb_row['rating'] ?? '') === 'up') {
            $total_up += $jumlah;
        } else {
            $total_down += $jumlah;
        }
    }
}

$tingkat_kepuasan = ($total_pertanyaan > 0) ? round(($total_up / $total_pertanyaan) * 100, 1) : 0;
$persen_kurang    = ($total_pertanyaan > 0) ? round(($total_down / $total_pertanyaan) * 100, 1) : 0;
$donut_up         = ($total_pertanyaan > 0) ? round(($total_up / $total_pertanyaan) * 100, 2) : 0;
$donut_down       = ($total_pertanyaan > 0) ? round(100 - $donut_up, 2) : 0;

// Statistik Global Laporan Warga (seluruh data)
$status_counts = [
    'Pending' => 0,
    'Proses'  => 0,
    'Selesai' => 0,
];
$total_laporan = 0;

$q_status_stats = mysqli_query($conn, "SELECT status, COUNT(*) AS total FROM laporan_warga GROUP BY status");
if ($q_status_stats) {
    while ($st_row = mysqli_fetch_assoc($q_status_stats)) {
        $jumlah = (int)$st_row['total'];
        $st     = $st_row['status'] ?? '';
        $total_laporan += $jumlah;
        if (array_key_exists($st, $status_counts)) {
            $status_counts[$st] = $jumlah;
        }
    }
}

$total_pending = $status_counts['Pending'];
$total_proses  = $status_counts['Proses'];
$total_selesai = $status_counts['Selesai'];

$max_status    = max(1, $total_pending, $total_proses, $total_selesai);
$mid_tick      = ($max_status > 1) ? (int)ceil($max_status / 2) : null;

$bar_pending_h = ($total_pending > 0) ? max(5, round(($total_pending / $max_status) * 100, 1)) : 0;
$bar_proses_h  = ($total_proses > 0)  ? max(5, round(($total_proses / $max_status) * 100, 1))  : 0;
$bar_selesai_h = ($total_selesai > 0) ? max(5, round(($total_selesai / $max_status) * 100, 1)) : 0;

$pct_pending   = ($total_laporan > 0) ? round(($total_pending / $total_laporan) * 100, 1) : 0;
$pct_proses    = ($total_laporan > 0) ? round(($total_proses / $total_laporan) * 100, 1)  : 0;
$pct_selesai   = ($total_laporan > 0) ? round(($total_selesai / $total_laporan) * 100, 1) : 0;

// -----------------------------------------------------------------------------
// 3. PENCARIAN, FILTER & PAGINATION — TABEL laporan_warga (PREFIX: lp_)
// -----------------------------------------------------------------------------
$perPage = 10;

$allowed_lp_status = ['Pending', 'Proses', 'Selesai'];
$lp_q              = isset($_GET['lp_q']) ? sanitizeSearchInput((string)$_GET['lp_q']) : '';
$lp_status_raw     = isset($_GET['lp_status']) ? trim((string)$_GET['lp_status']) : '';
$lp_status         = in_array($lp_status_raw, $allowed_lp_status, true) ? $lp_status_raw : '';
$lp_dari           = isset($_GET['lp_dari']) ? validateDateParam((string)$_GET['lp_dari']) : '';
$lp_sampai         = isset($_GET['lp_sampai']) ? validateDateParam((string)$_GET['lp_sampai']) : '';
$lp_page           = isset($_GET['lp_page']) ? (int)$_GET['lp_page'] : 1;
if ($lp_page < 1) {
    $lp_page = 1;
}

$lp_is_filtered  = ($lp_q !== '' || $lp_status !== '' || $lp_dari !== '' || $lp_sampai !== '');
$lp_has_query    = ($lp_is_filtered || isset($_GET['lp_page']));
$lp_where        = [];
$lp_types        = '';
$lp_params       = [];
$lp_date_warning = '';

if ($lp_q !== '') {
    $lp_like     = escapeLikePattern($lp_q);
    $lp_where[]  = "(nama_warga LIKE ? ESCAPE '|' OR no_hp LIKE ? ESCAPE '|' OR pesan_kendala LIKE ? ESCAPE '|')";
    $lp_types   .= 'sss';
    $lp_params[] = $lp_like;
    $lp_params[] = $lp_like;
    $lp_params[] = $lp_like;
}

if ($lp_status !== '') {
    $lp_where[]  = 'status = ?';
    $lp_types   .= 's';
    $lp_params[] = $lp_status;
}

if ($lp_dari !== '' && $lp_sampai !== '' && $lp_dari > $lp_sampai) {
    $lp_date_warning = 'Tanggal mulai tidak boleh melebihi tanggal selesai. Silakan sesuaikan rentang tanggal atau tekan Reset.';
    $lp_where[] = '1 = 0';
} else {
    if ($lp_dari !== '') {
        $lp_where[]  = 'created_at >= ?';
        $lp_types   .= 's';
        $lp_params[] = $lp_dari . ' 00:00:00';
    }
    if ($lp_sampai !== '') {
        $nextDay = DateTime::createFromFormat('Y-m-d', $lp_sampai);
        $nextDay->modify('+1 day');
        $lp_where[]  = 'created_at < ?';
        $lp_types   .= 's';
        $lp_params[] = $nextDay->format('Y-m-d') . ' 00:00:00';
    }
}

$lp_where_sql = !empty($lp_where) ? 'WHERE ' . implode(' AND ', $lp_where) : '';

if ($lp_is_filtered) {
    $stmt_lp_count = $conn->prepare("SELECT COUNT(*) AS total FROM laporan_warga {$lp_where_sql}");
    bindStatementParams($stmt_lp_count, $lp_types, $lp_params);
    $stmt_lp_count->execute();
    $lp_count_row      = $stmt_lp_count->get_result()->fetch_assoc();
    $lp_total_filtered = (int)($lp_count_row['total'] ?? 0);
    $stmt_lp_count->close();
} else {
    $lp_total_filtered = $total_laporan;
}

$lp_total_pages = max(1, (int)ceil($lp_total_filtered / $perPage));
if ($lp_page > $lp_total_pages) {
    $lp_page = $lp_total_pages;
}
$lp_offset = ($lp_page - 1) * $perPage;

$laporan_rows = [];
if ($lp_total_filtered > 0) {
    $lp_data_types  = $lp_types . 'ii';
    $lp_data_params = array_merge($lp_params, [$perPage, $lp_offset]);
    $stmt_laporan   = $conn->prepare(
        "SELECT id, nama_warga, no_hp, pesan_kendala, lampiran, status, created_at
         FROM laporan_warga
         {$lp_where_sql}
         ORDER BY created_at DESC, id DESC
         LIMIT ? OFFSET ?"
    );
    bindStatementParams($stmt_laporan, $lp_data_types, $lp_data_params);
    $stmt_laporan->execute();
    $res_laporan = $stmt_laporan->get_result();
    if ($res_laporan) {
        while ($r = $res_laporan->fetch_assoc()) {
            $laporan_rows[] = $r;
        }
    }
    $stmt_laporan->close();
}

// -----------------------------------------------------------------------------
// 4. PENCARIAN, FILTER & PAGINATION — TABEL feedback (PREFIX: fb_)
// -----------------------------------------------------------------------------
$allowed_fb_rating = ['up', 'down'];
$fb_q              = isset($_GET['fb_q']) ? sanitizeSearchInput((string)$_GET['fb_q']) : '';
$fb_rating_raw     = isset($_GET['fb_rating']) ? trim((string)$_GET['fb_rating']) : '';
$fb_rating         = in_array($fb_rating_raw, $allowed_fb_rating, true) ? $fb_rating_raw : '';
$fb_dari           = isset($_GET['fb_dari']) ? validateDateParam((string)$_GET['fb_dari']) : '';
$fb_sampai         = isset($_GET['fb_sampai']) ? validateDateParam((string)$_GET['fb_sampai']) : '';
$fb_page           = isset($_GET['fb_page']) ? (int)$_GET['fb_page'] : 1;
if ($fb_page < 1) {
    $fb_page = 1;
}

$fb_is_filtered  = ($fb_q !== '' || $fb_rating !== '' || $fb_dari !== '' || $fb_sampai !== '');
$fb_has_query    = ($fb_is_filtered || isset($_GET['fb_page']));
$fb_where        = [];
$fb_types        = '';
$fb_params       = [];
$fb_date_warning = '';

if ($fb_q !== '') {
    $fb_like     = escapeLikePattern($fb_q);
    $fb_where[]  = "(pertanyaan LIKE ? ESCAPE '|' OR jawaban LIKE ? ESCAPE '|')";
    $fb_types   .= 'ss';
    $fb_params[] = $fb_like;
    $fb_params[] = $fb_like;
}

if ($fb_rating !== '') {
    $fb_where[]  = 'rating = ?';
    $fb_types   .= 's';
    $fb_params[] = $fb_rating;
}

if ($fb_dari !== '' && $fb_sampai !== '' && $fb_dari > $fb_sampai) {
    $fb_date_warning = 'Tanggal mulai tidak boleh melebihi tanggal selesai. Silakan sesuaikan rentang tanggal atau tekan Reset.';
    $fb_where[] = '1 = 0';
} else {
    if ($fb_dari !== '') {
        $fb_where[]  = 'created_at >= ?';
        $fb_types   .= 's';
        $fb_params[] = $fb_dari . ' 00:00:00';
    }
    if ($fb_sampai !== '') {
        $nextDayFb = DateTime::createFromFormat('Y-m-d', $fb_sampai);
        $nextDayFb->modify('+1 day');
        $fb_where[]  = 'created_at < ?';
        $fb_types   .= 's';
        $fb_params[] = $nextDayFb->format('Y-m-d') . ' 00:00:00';
    }
}

$fb_where_sql = !empty($fb_where) ? 'WHERE ' . implode(' AND ', $fb_where) : '';

if ($fb_is_filtered) {
    $stmt_fb_count = $conn->prepare("SELECT COUNT(*) AS total FROM feedback {$fb_where_sql}");
    bindStatementParams($stmt_fb_count, $fb_types, $fb_params);
    $stmt_fb_count->execute();
    $fb_count_row      = $stmt_fb_count->get_result()->fetch_assoc();
    $fb_total_filtered = (int)($fb_count_row['total'] ?? 0);
    $stmt_fb_count->close();
} else {
    $fb_total_filtered = $total_pertanyaan;
}

$fb_total_pages = max(1, (int)ceil($fb_total_filtered / $perPage));
if ($fb_page > $fb_total_pages) {
    $fb_page = $fb_total_pages;
}
$fb_offset = ($fb_page - 1) * $perPage;

$feedback_rows = [];
if ($fb_total_filtered > 0) {
    $fb_data_types  = $fb_types . 'ii';
    $fb_data_params = array_merge($fb_params, [$perPage, $fb_offset]);
    $stmt_feedback  = $conn->prepare(
        "SELECT id, pertanyaan, jawaban, rating, created_at
         FROM feedback
         {$fb_where_sql}
         ORDER BY created_at DESC, id DESC
         LIMIT ? OFFSET ?"
    );
    bindStatementParams($stmt_feedback, $fb_data_types, $fb_data_params);
    $stmt_feedback->execute();
    $res_feedback = $stmt_feedback->get_result();
    if ($res_feedback) {
        while ($r = $res_feedback->fetch_assoc()) {
            $feedback_rows[] = $r;
        }
    }
    $stmt_feedback->close();
}

$conn->close();

// Kumpulan parameter aktif yang sudah dinormalisasi untuk menjaga state antar tabel
$all_query_params = [];
if ($lp_q !== '')      $all_query_params['lp_q']      = $lp_q;
if ($lp_status !== '') $all_query_params['lp_status'] = $lp_status;
if ($lp_dari !== '')   $all_query_params['lp_dari']   = $lp_dari;
if ($lp_sampai !== '') $all_query_params['lp_sampai'] = $lp_sampai;
if ($lp_page > 1)      $all_query_params['lp_page']   = $lp_page;

if ($fb_q !== '')      $all_query_params['fb_q']      = $fb_q;
if ($fb_rating !== '') $all_query_params['fb_rating'] = $fb_rating;
if ($fb_dari !== '')   $all_query_params['fb_dari']   = $fb_dari;
if ($fb_sampai !== '') $all_query_params['fb_sampai'] = $fb_sampai;
if ($fb_page > 1)      $all_query_params['fb_page']   = $fb_page;

$lp_reset_url = buildAdminUrl($all_query_params, [
    'lp_q'      => '',
    'lp_status' => '',
    'lp_dari'   => '',
    'lp_sampai' => '',
    'lp_page'   => '',
], 'panel-laporan');

$fb_reset_url = buildAdminUrl($all_query_params, [
    'fb_q'      => '',
    'fb_rating' => '',
    'fb_dari'   => '',
    'fb_sampai' => '',
    'fb_page'   => '',
], 'log-pertanyaan');

$lp_pagination_html = renderPaginationBar(
    $lp_page,
    $lp_total_pages,
    $lp_total_filtered,
    $total_laporan,
    $perPage,
    $lp_is_filtered,
    'lp_page',
    $all_query_params,
    'panel-laporan',
    'laporan'
);

$fb_pagination_html = renderPaginationBar(
    $fb_page,
    $fb_total_pages,
    $fb_total_filtered,
    $total_pertanyaan,
    $perPage,
    $fb_is_filtered,
    'fb_page',
    $all_query_params,
    'log-pertanyaan',
    'riwayat feedback'
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
    <title>Admin Dashboard - Asisten Pemkab Bandung</title>
    <link rel="stylesheet" href="../css/admin.css?v=4">
</head>
<body>

    <!-- OVERLAY MOBILE SIDEBAR -->
    <div id="sidebarOverlay" class="sidebar-overlay" onclick="toggleSidebar(false)"></div>

    <!-- SIDEBAR -->
    <aside class="sidebar" id="adminSidebar" aria-label="Navigasi Admin">
        <div class="sidebar-brand">
            <div class="brand-identity">
                <div class="sidebar-logo-box">
                    <img src="../images/logo1.webp" alt="Logo Pemkab Bandung" class="sidebar-logo" onerror="this.style.display='none'">
                </div>
                <div class="brand-text">
                    <strong>Asisten Pemkab</strong>
                    <span>Panel Admin Bandung</span>
                </div>
            </div>
            <button type="button" class="btn-close-sidebar" onclick="toggleSidebar(false)" aria-label="Tutup Menu">&times;</button>
        </div>

        <div class="sidebar-section-label">Menu Utama</div>
        <ul class="sidebar-menu">
            <li>
                <a href="#dashboard-top" id="nav-dashboard" class="active" onclick="scrollToDashboard(event)">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="9" rx="1.5"></rect>
                        <rect x="14" y="3" width="7" height="5" rx="1.5"></rect>
                        <rect x="14" y="12" width="7" height="9" rx="1.5"></rect>
                        <rect x="3" y="16" width="7" height="5" rx="1.5"></rect>
                    </svg>
                    <span>Ringkasan Dashboard</span>
                </a>
            </li>
            <li>
                <a href="#panel-laporan" id="nav-laporan" onclick="scrollToLaporan(event)">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                        <line x1="10" y1="9" x2="8" y2="9"></line>
                    </svg>
                    <span>Laporan Kendala Warga</span>
                    <?php if ($total_pending > 0): ?>
                        <span class="sidebar-badge"><?= $total_pending; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="#log-pertanyaan" id="nav-log" onclick="scrollToLog(event)">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    <span>Log &amp; Feedback Bot</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-footer">
            <a href="../index.php" target="_blank" rel="noopener noreferrer" class="sidebar-portal-link">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                    <polyline points="15 3 21 3 21 9"></polyline>
                    <line x1="10" y1="14" x2="21" y2="3"></line>
                </svg>
                <span>Buka Portal Warga</span>
            </a>
            <div class="sidebar-copyright">
                &copy; <?= date('Y'); ?> Pemkab Bandung
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT AREA -->
    <div class="main-content" id="mainContent">

        <!-- TOPBAR -->
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="btn-menu-toggle" onclick="toggleSidebar()" aria-label="Buka Menu">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
                <div class="topbar-title-wrap">
                    <h2>Dashboard Pengelola Portal</h2>
                    <span class="topbar-breadcrumb">Portal Admin / Asisten Layanan Publik</span>
                </div>
            </div>

            <div class="admin-profile">
                <div class="clock-chip" title="Waktu Indonesia Barat">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <span id="liveClock"><?= date('H:i:s'); ?> WIB</span>
                </div>
                <div class="profile-chip">
                    <span class="profile-avatar" aria-hidden="true"><?= htmlspecialchars($adminInitial, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="admin-greeting"><?= htmlspecialchars($adminNama, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <form method="POST" action="logout.php" class="logout-form" onsubmit="return confirm('Apakah Anda yakin ingin keluar?');">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="submit" class="btn-logout">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="content-area">

            <!-- BANNER SAMBUTAN -->
            <section class="welcome-banner animate-in" id="dashboard-top">
                <div class="welcome-content">
                    <span class="welcome-eyebrow">Pemerintah Kabupaten Bandung</span>
                    <h1><?= $sapaanWaktu; ?>, <?= htmlspecialchars($adminNama, ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p class="welcome-date">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <?= htmlspecialchars($tanggalHariIni, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                    <p class="welcome-desc">
                        Pantau performa asisten layanan publik, evaluasi kepuasan masyarakat, dan tindak lanjuti laporan kendala warga secara terpadu.
                    </p>
                </div>
                <div class="welcome-actions">
                    <button type="button" class="btn-banner-primary" onclick="scrollToLaporan(event)">
                        <span>Tinjau Laporan</span>
                        <?php if ($total_pending > 0): ?>
                            <span class="btn-pill-count"><?= $total_pending; ?></span>
                        <?php endif; ?>
                    </button>
                    <button type="button" class="btn-banner-secondary" onclick="scrollToLog(event)">
                        Log Feedback Bot
                    </button>
                </div>
            </section>

            <!-- STATISTIK RINGKAS (4 KARTU BERWARNA — SELURUH DATA) -->
            <section class="stats-grid">
                <div class="stat-card card-blue animate-in delay-1" onclick="scrollToLog(event)">
                    <div class="stat-top">
                        <div>
                            <h4>Total Pertanyaan Masuk</h4>
                            <div class="number"><?= number_format($total_pertanyaan); ?></div>
                        </div>
                        <div class="stat-icon icon-blue" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="stat-foot">
                        <span>Riwayat interaksi chatbot</span>
                        <span class="stat-link">Lihat &rarr;</span>
                    </div>
                </div>

                <div class="stat-card card-green animate-in delay-2" onclick="scrollToLog(event)">
                    <div class="stat-top">
                        <div>
                            <h4>Tingkat Kepuasan</h4>
                            <div class="number"><?= $tingkat_kepuasan; ?><span class="number-unit">%</span></div>
                        </div>
                        <div class="stat-icon icon-green" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="progress-wrapper">
                        <div class="progress-track" role="progressbar" aria-valuenow="<?= $tingkat_kepuasan; ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Tingkat kepuasan feedback warga">
                            <div class="progress-fill" style="width: <?= max(0, min(100, $tingkat_kepuasan)); ?>%;"></div>
                        </div>
                        <div class="progress-caption">
                            <span><?= number_format($total_up); ?> membantu dari <?= number_format($total_pertanyaan); ?> ulasan</span>
                        </div>
                    </div>
                </div>

                <div class="stat-card card-red animate-in delay-3" onclick="scrollToLaporan(event)">
                    <div class="stat-top">
                        <div>
                            <h4>Laporan Pending</h4>
                            <div class="number <?= ($total_pending > 0) ? 'text-danger' : 'text-success'; ?>">
                                <?= number_format($total_pending); ?>
                            </div>
                        </div>
                        <div class="stat-icon icon-red" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                                <line x1="12" y1="9" x2="12" y2="13"></line>
                                <line x1="12" y1="17" x2="12.01" y2="17"></line>
                            </svg>
                        </div>
                    </div>
                    <div class="stat-foot">
                        <span><?= ($total_pending > 0) ? 'Perlu segera ditindaklanjuti' : 'Tidak ada antrean pending'; ?></span>
                        <span class="stat-link">Cek &rarr;</span>
                    </div>
                </div>

                <div class="stat-card card-gold animate-in delay-4" onclick="scrollToLaporan(event)">
                    <div class="stat-top">
                        <div>
                            <h4>Total Laporan Warga</h4>
                            <div class="number"><?= number_format($total_laporan); ?></div>
                        </div>
                        <div class="stat-icon icon-gold" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                            </svg>
                        </div>
                    </div>
                    <div class="stat-foot">
                        <span><?= number_format($total_proses); ?> proses &bull; <?= number_format($total_selesai); ?> selesai</span>
                        <span class="stat-link">Detail &rarr;</span>
                    </div>
                </div>
            </section>

            <!-- GRAFIK RINGKASAN DATA ASLI DATABASE (SELURUH DATA) -->
            <section class="charts-grid animate-in delay-2">
                <!-- Grafik 1: Feedback Membantu vs Kurang -->
                <div class="panel-box chart-card">
                    <div class="panel-header chart-header">
                        <div class="panel-title-group">
                            <h3>Perbandingan Feedback Chatbot</h3>
                            <p class="panel-subtitle">Distribusi penilaian warga dari seluruh respons tersimpan</p>
                        </div>
                        <span class="chip-count chip-green"><?= number_format($total_pertanyaan); ?> Total</span>
                    </div>

                    <div class="donut-layout">
                        <div class="donut-wrapper">
                            <svg class="donut-svg" viewBox="0 0 140 140" role="img" aria-label="Grafik perbandingan feedback membantu dan kurang membantu">
                                <circle class="donut-track" cx="70" cy="70" r="52" pathLength="100"></circle>
                                <?php if ($total_pertanyaan > 0): ?>
                                    <g transform="rotate(-90 70 70)">
                                        <?php if ($total_down > 0): ?>
                                            <circle
                                                class="donut-segment donut-down"
                                                cx="70" cy="70" r="52" pathLength="100"
                                                stroke-dasharray="<?= $donut_down; ?> <?= max(0, 100 - $donut_down); ?>"
                                                stroke-dashoffset="-<?= $donut_up; ?>"
                                            ></circle>
                                        <?php endif; ?>
                                        <?php if ($total_up > 0): ?>
                                            <circle
                                                class="donut-segment donut-up"
                                                cx="70" cy="70" r="52" pathLength="100"
                                                stroke-dasharray="<?= $donut_up; ?> <?= max(0, 100 - $donut_up); ?>"
                                                stroke-dashoffset="0"
                                            ></circle>
                                        <?php endif; ?>
                                    </g>
                                <?php endif; ?>
                            </svg>
                            <div class="donut-center">
                                <strong><?= number_format($total_pertanyaan); ?></strong>
                                <span>Feedback</span>
                            </div>
                        </div>

                        <div class="donut-legend">
                            <div class="legend-item">
                                <div class="legend-head">
                                    <span class="legend-dot dot-green"></span>
                                    <span class="legend-label">Membantu</span>
                                </div>
                                <div class="legend-metrics">
                                    <strong><?= number_format($total_up); ?></strong>
                                    <span class="legend-pct pct-green"><?= $tingkat_kepuasan; ?>%</span>
                                </div>
                                <div class="mini-bar-track">
                                    <div class="mini-bar-fill fill-green" style="width: <?= max(0, min(100, $tingkat_kepuasan)); ?>%;"></div>
                                </div>
                            </div>

                            <div class="legend-item">
                                <div class="legend-head">
                                    <span class="legend-dot dot-red"></span>
                                    <span class="legend-label">Kurang Membantu</span>
                                </div>
                                <div class="legend-metrics">
                                    <strong><?= number_format($total_down); ?></strong>
                                    <span class="legend-pct pct-red"><?= $persen_kurang; ?>%</span>
                                </div>
                                <div class="mini-bar-track">
                                    <div class="mini-bar-fill fill-red" style="width: <?= max(0, min(100, $persen_kurang)); ?>%;"></div>
                                </div>
                            </div>

                            <?php if ($total_pertanyaan === 0): ?>
                                <p class="chart-empty-note">Belum ada feedback yang tercatat di database.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Grafik 2: Distribusi Status Laporan Warga -->
                <div class="panel-box chart-card">
                    <div class="panel-header chart-header">
                        <div class="panel-title-group">
                            <h3>Statistik Status Laporan</h3>
                            <p class="panel-subtitle">Ringkasan jumlah laporan warga berdasarkan tahap penanganan</p>
                        </div>
                        <span class="chip-count chip-gold"><?= number_format($total_laporan); ?> Laporan</span>
                    </div>

                    <div class="bar-chart-box">
                        <div class="bar-y-axis" aria-hidden="true">
                            <span><?= $max_status; ?></span>
                            <span><?= ($mid_tick !== null) ? $mid_tick : '&nbsp;'; ?></span>
                            <span>0</span>
                        </div>

                        <div class="bar-plot-area">
                            <div class="bar-gridlines" aria-hidden="true">
                                <span></span>
                                <span></span>
                                <span></span>
                            </div>

                            <div class="bar-columns">
                                <div class="bar-col" title="Pending: <?= $total_pending; ?> laporan (<?= $pct_pending; ?>%)">
                                    <span class="bar-value val-gold"><?= number_format($total_pending); ?></span>
                                    <div class="bar-track">
                                        <div class="bar-fill bar-gold" style="height: <?= $bar_pending_h; ?>%;"></div>
                                    </div>
                                    <span class="bar-label">Pending</span>
                                    <span class="bar-pct"><?= $pct_pending; ?>%</span>
                                </div>

                                <div class="bar-col" title="Proses: <?= $total_proses; ?> laporan (<?= $pct_proses; ?>%)">
                                    <span class="bar-value val-blue"><?= number_format($total_proses); ?></span>
                                    <div class="bar-track">
                                        <div class="bar-fill bar-blue" style="height: <?= $bar_proses_h; ?>%;"></div>
                                    </div>
                                    <span class="bar-label">Proses</span>
                                    <span class="bar-pct"><?= $pct_proses; ?>%</span>
                                </div>

                                <div class="bar-col" title="Selesai: <?= $total_selesai; ?> laporan (<?= $pct_selesai; ?>%)">
                                    <span class="bar-value val-green"><?= number_format($total_selesai); ?></span>
                                    <div class="bar-track">
                                        <div class="bar-fill bar-green" style="height: <?= $bar_selesai_h; ?>%;"></div>
                                    </div>
                                    <span class="bar-label">Selesai</span>
                                    <span class="bar-pct"><?= $pct_selesai; ?>%</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($total_laporan === 0): ?>
                        <p class="chart-empty-note text-center">Belum ada laporan kendala yang tercatat di database.</p>
                    <?php endif; ?>
                </div>
            </section>

            <!-- PANEL LAPORAN KENDALA WARGA -->
            <section class="panel-box animate-in delay-3" id="panel-laporan" data-has-query="<?= $lp_has_query ? '1' : '0'; ?>">
                <div class="panel-header">
                    <div class="panel-title-wrap">
                        <div class="panel-icon icon-gold" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                                <line x1="12" y1="9" x2="12" y2="13"></line>
                                <line x1="12" y1="17" x2="12.01" y2="17"></line>
                            </svg>
                        </div>
                        <div class="panel-title-group">
                            <h3>Laporan Kendala Warga</h3>
                            <p class="panel-subtitle">10 data per halaman &bull; Pencarian, filter status, dan rentang tanggal diproses di server</p>
                        </div>
                    </div>
                    <button type="button" class="btn-icon-close" onclick="closeLaporan()" title="Tutup Panel">&times;</button>
                </div>

                <!-- TOOLBAR PENCARIAN & FILTER LAPORAN -->
                <form method="GET" action="admin.php#panel-laporan" class="filter-toolbar" id="formFilterLaporan" data-panel-key="laporan">
                    <?php
                        // Pertahankan parameter tabel feedback agar tidak saling mengganggu
                        foreach (['fb_q', 'fb_rating', 'fb_dari', 'fb_sampai', 'fb_page'] as $fbKey):
                            if (isset($all_query_params[$fbKey])):
                    ?>
                        <input type="hidden" name="<?= $fbKey; ?>" value="<?= htmlspecialchars((string)$all_query_params[$fbKey], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php
                            endif;
                        endforeach;
                    ?>

                    <div class="filter-grid">
                        <div class="filter-field filter-search">
                            <label for="lp_q">Cari Laporan</label>
                            <div class="search-input-wrap">
                                <svg class="search-icon" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                                <input
                                    type="text"
                                    id="lp_q"
                                    name="lp_q"
                                    value="<?= htmlspecialchars($lp_q, ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="Nama warga, no. HP, atau isi kendala..."
                                    maxlength="150"
                                >
                            </div>
                        </div>

                        <div class="filter-field filter-select">
                            <label for="lp_status">Status</label>
                            <select id="lp_status" name="lp_status">
                                <option value="">Semua Status</option>
                                <option value="Pending" <?= ($lp_status === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                <option value="Proses" <?= ($lp_status === 'Proses') ? 'selected' : ''; ?>>Proses</option>
                                <option value="Selesai" <?= ($lp_status === 'Selesai') ? 'selected' : ''; ?>>Selesai</option>
                            </select>
                        </div>

                        <div class="filter-field filter-date">
                            <label for="lp_dari">Dari Tanggal</label>
                            <input
                                type="date"
                                id="lp_dari"
                                name="lp_dari"
                                value="<?= htmlspecialchars($lp_dari, ENT_QUOTES, 'UTF-8'); ?>"
                            >
                        </div>

                        <div class="filter-field filter-date">
                            <label for="lp_sampai">Sampai Tanggal</label>
                            <input
                                type="date"
                                id="lp_sampai"
                                name="lp_sampai"
                                value="<?= htmlspecialchars($lp_sampai, ENT_QUOTES, 'UTF-8'); ?>"
                            >
                        </div>

                        <div class="filter-actions">
                            <button type="submit" class="btn-filter">
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                                </svg>
                                Filter
                            </button>
                            <a href="<?= htmlspecialchars($lp_reset_url, ENT_QUOTES, 'UTF-8'); ?>" class="btn-reset" data-panel-hash="panel-laporan">Reset</a>
                        </div>
                    </div>

                    <?php if ($lp_is_filtered): ?>
                        <div class="filter-pills">
                            <span class="filter-pills-label">Filter aktif:</span>
                            <?php if ($lp_q !== ''): ?>
                                <span class="filter-pill">Kata kunci: &ldquo;<?= htmlspecialchars($lp_q, ENT_QUOTES, 'UTF-8'); ?>&rdquo;</span>
                            <?php endif; ?>
                            <?php if ($lp_status !== ''): ?>
                                <span class="filter-pill">Status: <?= htmlspecialchars($lp_status, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                            <?php if ($lp_dari !== ''): ?>
                                <span class="filter-pill">Dari: <?= date('d/m/Y', strtotime($lp_dari)); ?></span>
                            <?php endif; ?>
                            <?php if ($lp_sampai !== ''): ?>
                                <span class="filter-pill">Sampai: <?= date('d/m/Y', strtotime($lp_sampai)); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </form>

                <?php if ($lp_date_warning !== ''): ?>
                    <div class="filter-warning" role="alert">
                        <?= htmlspecialchars($lp_date_warning, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 12%;">Tanggal</th>
                                <th style="width: 14%;">Nama Warga</th>
                                <th style="width: 14%;">No. WhatsApp</th>
                                <th style="width: 28%;">Deskripsi Kendala</th>
                                <th style="width: 11%;">Lampiran</th>
                                <th style="width: 9%;">Status</th>
                                <th style="width: 12%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($laporan_rows)): ?>
                                <?php foreach ($laporan_rows as $row): ?>
                                    <tr>
                                        <td class="text-nowrap td-date">
                                            <?php if (!empty($row['created_at'])): ?>
                                                <?= date('d/m/Y', strtotime($row['created_at'])); ?>
                                                <small class="td-time"><?= date('H:i', strtotime($row['created_at'])); ?> WIB</small>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong class="td-name"><?= htmlspecialchars($row['nama_warga'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                        </td>
                                        <td class="text-nowrap">
                                            <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $row['no_hp']); ?>?text=Halo%20<?= rawurlencode($row['nama_warga']); ?>,%20terkait%20laporan%20Anda" target="_blank" rel="noopener noreferrer" class="link-wa">
                                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                                </svg>
                                                <?= htmlspecialchars($row['no_hp'], ENT_QUOTES, 'UTF-8'); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <div class="deskripsi-clamp"><?= htmlspecialchars($row['pesan_kendala'], ENT_QUOTES, 'UTF-8'); ?></div>
                                        </td>
                                        <td class="text-nowrap">
                                            <?php if (!empty($row['lampiran'])): ?>
                                                <a href="view_lampiran.php?file=<?= rawurlencode(basename($row['lampiran'])); ?>" target="_blank" rel="noopener noreferrer" class="link-file">
                                                    <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                                                    </svg>
                                                    Lihat File
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-nowrap">
                                            <?php if ($row['status'] === 'Pending'): ?>
                                                <span class="badge badge-pending">Pending</span>
                                            <?php elseif ($row['status'] === 'Proses'): ?>
                                                <span class="badge badge-proses">Proses</span>
                                            <?php else: ?>
                                                <span class="badge badge-selesai">Selesai</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-nowrap">
                                            <div class="aksi-group">
                                                <button type="button" onclick="detailLaporan(<?= (int)$row['id']; ?>)" class="btn-action btn-detail">
                                                    Detail
                                                </button>
                                                <button type="button" onclick="hapusLaporan(<?= (int)$row['id']; ?>)" class="btn-action btn-danger-text">
                                                    Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="empty-table-cell">
                                        <div class="empty-state">
                                            <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="11" cy="11" r="8"></circle>
                                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                            </svg>
                                            <?php if ($lp_is_filtered): ?>
                                                <p>Tidak ditemukan laporan kendala yang sesuai dengan pencarian atau filter Anda.</p>
                                                <a href="<?= htmlspecialchars($lp_reset_url, ENT_QUOTES, 'UTF-8'); ?>" class="btn-reset btn-reset-sm" data-panel-hash="panel-laporan">Reset Filter Laporan</a>
                                            <?php else: ?>
                                                <p>Belum ada laporan kendala warga yang masuk.</p>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?= $lp_pagination_html; ?>
            </section>

            <!-- PANEL RIWAYAT PERTANYAAN & FEEDBACK BOT -->
            <section class="panel-box animate-in delay-4" id="log-pertanyaan" data-has-query="<?= $fb_has_query ? '1' : '0'; ?>">
                <div class="panel-header">
                    <div class="panel-title-wrap">
                        <div class="panel-icon icon-blue" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </div>
                        <div class="panel-title-group">
                            <h3>Riwayat Pertanyaan &amp; Feedback Warga</h3>
                            <p class="panel-subtitle">10 data per halaman &bull; Pencarian, filter rating, dan rentang tanggal diproses di server</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeLog()" class="btn-icon-close" title="Tutup Riwayat">&times;</button>
                </div>

                <!-- TOOLBAR PENCARIAN & FILTER FEEDBACK -->
                <form method="GET" action="admin.php#log-pertanyaan" class="filter-toolbar" id="formFilterFeedback" data-panel-key="log">
                    <?php
                        // Pertahankan parameter tabel laporan_warga agar tidak saling mengganggu
                        foreach (['lp_q', 'lp_status', 'lp_dari', 'lp_sampai', 'lp_page'] as $lpKey):
                            if (isset($all_query_params[$lpKey])):
                    ?>
                        <input type="hidden" name="<?= $lpKey; ?>" value="<?= htmlspecialchars((string)$all_query_params[$lpKey], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php
                            endif;
                        endforeach;
                    ?>

                    <div class="filter-grid">
                        <div class="filter-field filter-search">
                            <label for="fb_q">Cari Pertanyaan / Jawaban</label>
                            <div class="search-input-wrap">
                                <svg class="search-icon" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                                <input
                                    type="text"
                                    id="fb_q"
                                    name="fb_q"
                                    value="<?= htmlspecialchars($fb_q, ENT_QUOTES, 'UTF-8'); ?>"
                                    placeholder="Kata kunci pertanyaan warga atau jawaban bot..."
                                    maxlength="150"
                                >
                            </div>
                        </div>

                        <div class="filter-field filter-select">
                            <label for="fb_rating">Rating</label>
                            <select id="fb_rating" name="fb_rating">
                                <option value="">Semua Rating</option>
                                <option value="up" <?= ($fb_rating === 'up') ? 'selected' : ''; ?>>Membantu (up)</option>
                                <option value="down" <?= ($fb_rating === 'down') ? 'selected' : ''; ?>>Kurang (down)</option>
                            </select>
                        </div>

                        <div class="filter-field filter-date">
                            <label for="fb_dari">Dari Tanggal</label>
                            <input
                                type="date"
                                id="fb_dari"
                                name="fb_dari"
                                value="<?= htmlspecialchars($fb_dari, ENT_QUOTES, 'UTF-8'); ?>"
                            >
                        </div>

                        <div class="filter-field filter-date">
                            <label for="fb_sampai">Sampai Tanggal</label>
                            <input
                                type="date"
                                id="fb_sampai"
                                name="fb_sampai"
                                value="<?= htmlspecialchars($fb_sampai, ENT_QUOTES, 'UTF-8'); ?>"
                            >
                        </div>

                        <div class="filter-actions">
                            <button type="submit" class="btn-filter">
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                                </svg>
                                Filter
                            </button>
                            <a href="<?= htmlspecialchars($fb_reset_url, ENT_QUOTES, 'UTF-8'); ?>" class="btn-reset" data-panel-hash="log-pertanyaan">Reset</a>
                        </div>
                    </div>

                    <?php if ($fb_is_filtered): ?>
                        <div class="filter-pills">
                            <span class="filter-pills-label">Filter aktif:</span>
                            <?php if ($fb_q !== ''): ?>
                                <span class="filter-pill">Kata kunci: &ldquo;<?= htmlspecialchars($fb_q, ENT_QUOTES, 'UTF-8'); ?>&rdquo;</span>
                            <?php endif; ?>
                            <?php if ($fb_rating !== ''): ?>
                                <span class="filter-pill">Rating: <?= ($fb_rating === 'up') ? 'Membantu (up)' : 'Kurang (down)'; ?></span>
                            <?php endif; ?>
                            <?php if ($fb_dari !== ''): ?>
                                <span class="filter-pill">Dari: <?= date('d/m/Y', strtotime($fb_dari)); ?></span>
                            <?php endif; ?>
                            <?php if ($fb_sampai !== ''): ?>
                                <span class="filter-pill">Sampai: <?= date('d/m/Y', strtotime($fb_sampai)); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </form>

                <?php if ($fb_date_warning !== ''): ?>
                    <div class="filter-warning" role="alert">
                        <?= htmlspecialchars($fb_date_warning, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 13%;">Waktu</th>
                                <th style="width: 22%;">Pertanyaan Warga</th>
                                <th style="width: 50%;">Jawaban Chatbot</th>
                                <th style="width: 15%;">Rating</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($feedback_rows)): ?>
                                <?php foreach ($feedback_rows as $log): ?>
                                    <?php
                                        $raw_jawaban       = $log['jawaban'] ?: '-';
                                        $jawaban_formatted = htmlspecialchars($raw_jawaban, ENT_QUOTES, 'UTF-8');
                                        $jawaban_formatted = preg_replace('/\*\*(.*?)\*\*/s', '<strong>$1</strong>', $jawaban_formatted);
                                        $jawaban_formatted = nl2br($jawaban_formatted);

                                        $panjang_jawaban   = function_exists('mb_strlen') ? mb_strlen($raw_jawaban, 'UTF-8') : strlen($raw_jawaban);
                                        $jumlah_baris      = substr_count($raw_jawaban, "\n");
                                        $perlu_ringkas     = ($panjang_jawaban > 160 || $jumlah_baris >= 3);
                                        $log_id            = (int)$log['id'];
                                    ?>
                                    <tr>
                                        <td class="align-top text-nowrap td-date">
                                            <?php if (!empty($log['created_at'])): ?>
                                                <?= date('d/m/Y', strtotime($log['created_at'])); ?>
                                                <small class="td-time"><?= date('H:i', strtotime($log['created_at'])); ?> WIB</small>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td class="align-top">
                                            <strong class="td-question"><?= htmlspecialchars($log['pertanyaan'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></strong>
                                        </td>
                                        <td class="align-top">
                                            <div class="jawaban-wrapper">
                                                <div class="jawaban-text<?= $perlu_ringkas ? ' is-collapsed' : ''; ?>" id="jawaban_<?= $log_id; ?>">
                                                    <?= $jawaban_formatted; ?>
                                                </div>
                                                <?php if ($perlu_ringkas): ?>
                                                    <button type="button" class="btn-read-more" onclick="toggleJawaban(<?= $log_id; ?>, this)" aria-expanded="false" aria-controls="jawaban_<?= $log_id; ?>">
                                                        <span class="read-more-label">Lihat selengkapnya</span>
                                                        <svg class="read-more-icon" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <polyline points="6 9 12 15 18 9"></polyline>
                                                        </svg>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="align-top text-nowrap">
                                            <?php if ($log['rating'] === 'up'): ?>
                                                <span class="badge badge-selesai">Membantu</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Kurang</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="empty-table-cell">
                                        <div class="empty-state">
                                            <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="11" cy="11" r="8"></circle>
                                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                            </svg>
                                            <?php if ($fb_is_filtered): ?>
                                                <p>Tidak ditemukan riwayat feedback yang sesuai dengan pencarian atau filter Anda.</p>
                                                <a href="<?= htmlspecialchars($fb_reset_url, ENT_QUOTES, 'UTF-8'); ?>" class="btn-reset btn-reset-sm" data-panel-hash="log-pertanyaan">Reset Filter Feedback</a>
                                            <?php else: ?>
                                                <p>Belum ada riwayat pertanyaan masuk.</p>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?= $fb_pagination_html; ?>
            </section>

        </main>
    </div>

    <!-- MODAL DETAIL LAPORAN WARGA -->
    <div id="modalDetailLaporan" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="judulModalDetail">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title-group">
                    <div class="panel-icon icon-green" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                        </svg>
                    </div>
                    <h3 id="judulModalDetail">Detail Laporan Warga</h3>
                </div>
                <button type="button" onclick="tutupModalDetail()" class="btn-close-modal" aria-label="Tutup Modal">&times;</button>
            </div>

            <div id="isiModalDetail" class="modal-body">
                <p class="text-center text-muted">Memuat data...</p>
            </div>

            <div class="modal-footer">
                <button type="button" onclick="tutupModalDetail()" class="btn-secondary">Tutup</button>
            </div>
        </div>
    </div>

    <!-- SCRIPT KHUSUS ADMIN -->
    <script src="../js/admin.js?v=4"></script>
</body>
</html>