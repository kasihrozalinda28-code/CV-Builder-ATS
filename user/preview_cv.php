
<?php
use Dompdf\Dompdf;
use Dompdf\Options;

session_start();
require_once "../koneksi.php";

// =====================================================
// 1. CEK LOGIN USER
// =====================================================
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role_id']) ||
    $_SESSION['role_id'] != 2
) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// =====================================================
// 2. CEK ID CV
// =====================================================

if (isset($_GET['id']) && $_GET['id'] !== '') {

    // Jika ID diberikan melalui URL
    if (!ctype_digit($_GET['id'])) {
        die("ID CV tidak valid.");
    }

    $cv_id = (int) $_GET['id'];

} else {

    // Jika ID tidak diberikan, ambil CV terbaru milik user
    $stmtTerbaru = mysqli_prepare($conn, "
        SELECT cv_id
        FROM cv
        WHERE user_id = ?
        ORDER BY cv_id DESC
        LIMIT 1
    ");

    if (!$stmtTerbaru) {
        die("Gagal memeriksa data CV: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmtTerbaru, "i", $user_id);
    mysqli_stmt_execute($stmtTerbaru);

    $hasilTerbaru = mysqli_stmt_get_result($stmtTerbaru);
    $dataTerbaru = mysqli_fetch_assoc($hasilTerbaru);

    mysqli_stmt_close($stmtTerbaru);

    if (!$dataTerbaru) {
        die("
            <div style='
                max-width:600px;
                margin:100px auto;
                padding:30px;
                text-align:center;
                font-family:Arial;
                background:#fff;
                border-radius:12px;
                box-shadow:0 3px 15px rgba(0,0,0,.1);
            '>
                <h2>Belum Ada CV</h2>
                <p>Kamu belum membuat CV. Silakan buat CV terlebih dahulu.</p>
                <a href='buat_cv.php'
                   style='
                       display:inline-block;
                       padding:11px 20px;
                       background:#0864df;
                       color:white;
                       text-decoration:none;
                       border-radius:7px;
                   '>
                    Buat CV Sekarang
                </a>
                <br><br>
                <a href='dashboard.php'>Kembali ke Dashboard</a>
            </div>
        ");
    }

    $cv_id = (int) $dataTerbaru['cv_id'];
}

// =====================================================
// 3. AMBIL DATA CV DAN TEMPLATE
// =====================================================
$stmt = mysqli_prepare($conn, "
    SELECT cv.*, template.nama_template, template.file_template
    FROM cv
    INNER JOIN template
        ON cv.template_id = template.template_id
    WHERE cv.cv_id = ? AND cv.user_id = ?
");

if (!$stmt) {
    die("Gagal menyiapkan query: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "ii", $cv_id, $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$cv = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$cv) {
    die("Data CV tidak ditemukan atau kamu tidak memiliki akses.");
}

// =====================================================
// 4. VALIDASI TEMPLATE
// =====================================================
$file_template = basename(
    str_replace("\\", "/", $cv['file_template'])
);

$daftar_template = [
    'minimalist.php',
    'modern_blue.php',
    'elegant_green.php',
    'professional_navy.php',
    'creative_purple.php',
    'elegant_beige.php',
    'modern_charcoal.php'
];

if (!in_array($file_template, $daftar_template, true)) {
    die("File template tidak valid.");
}

$lokasi_template = __DIR__ . "/../templates/" . $file_template;

if (!file_exists($lokasi_template)) {
    die("File desain template tidak ditemukan.");
}

// =====================================================
// 5. FUNGSI AMBIL DATA
// =====================================================
function ambilDataCV($conn, $sql, $cv_id)
{
    $data = [];

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die("Gagal mengambil data: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $cv_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }

    mysqli_stmt_close($stmt);

    return $data;
}

// =====================================================
// 6. DATA PENDIDIKAN
// =====================================================
$pendidikan = ambilDataCV(
    $conn,
    "SELECT * FROM pendidikan
     WHERE cv_id = ?
     ORDER BY pendidikan_id ASC",
    $cv_id
);

// =====================================================
// 7. DATA PENGALAMAN KERJA
// =====================================================
$pengalaman = ambilDataCV(
    $conn,
    "SELECT * FROM pengalaman_kerja
     WHERE cv_id = ?
     ORDER BY pengalaman_id ASC",
    $cv_id
);

// =====================================================
// 8. DATA ORGANISASI
// =====================================================
$organisasi = ambilDataCV(
    $conn,
    "SELECT * FROM organisasi
     WHERE cv_id = ?
     ORDER BY organisasi_id ASC",
    $cv_id
);

// =====================================================
// 9. DATA KETERAMPILAN
// =====================================================
$keterampilan = ambilDataCV(
    $conn,
    "SELECT * FROM keterampilan
     WHERE cv_id = ?
     ORDER BY keterampilan_id ASC",
    $cv_id
);

// =====================================================
// 10. DATA SERTIFIKAT
// =====================================================
$sertifikat = ambilDataCV(
    $conn,
    "SELECT * FROM sertifikat
     WHERE cv_id = ?
     ORDER BY sertifikat_id ASC",
    $cv_id
);

foreach ($sertifikat as &$item) {
    if (!empty($item['foto_sertifikat'])) {
        $item['foto_sertifikat'] =
            'uploads/sertifikat/' .
            basename($item['foto_sertifikat']);
    }
}
unset($item);

// =====================================================
// 11. DATA PROYEK
// =====================================================
$proyek = ambilDataCV(
    $conn,
    "SELECT * FROM proyek
     WHERE cv_id = ?
     ORDER BY proyek_id ASC",
    $cv_id
);

// =====================================================
// 12. TEKNOLOGI PROYEK
// =====================================================
foreach ($proyek as &$row) {

    $stmtTeknologi = mysqli_prepare($conn, "
        SELECT nama_teknologi
        FROM proyek_teknologi
        WHERE proyek_id = ?
        ORDER BY proyek_teknologi_id ASC
    ");

    if (!$stmtTeknologi) {
        die("Gagal mengambil teknologi proyek.");
    }

    $proyek_id = (int) $row['proyek_id'];

    mysqli_stmt_bind_param(
        $stmtTeknologi,
        "i",
        $proyek_id
    );

    mysqli_stmt_execute($stmtTeknologi);

    $hasil = mysqli_stmt_get_result($stmtTeknologi);

    $teknologi = [];

    while ($tech = mysqli_fetch_assoc($hasil)) {
        $teknologi[] = $tech['nama_teknologi'];
    }

    $row['teknologi'] = $teknologi;

    mysqli_stmt_close($stmtTeknologi);
}
unset($row);

// =====================================================
// 13. FOTO PROFIL
// =====================================================
$foto_url = '';

if (!empty($cv['foto'])) {
    $foto_url = 'uploads/' . basename($cv['foto']);
}

// =====================================================
// 14. MEMBUAT HTML TEMPLATE
// =====================================================
ob_start();

include $lokasi_template;

$htmlCV = ob_get_clean();

// =====================================================
// 15. MENGUBAH PATH GAMBAR KE LOKASI LOKAL
// =====================================================
function ubahPathGambarPDF($html, $rootPath)
{
    return preg_replace_callback(
        '/src=(["\'])(.*?)\1/i',
        function ($matches) use ($rootPath) {

            $src = trim(html_entity_decode(
                $matches[2],
                ENT_QUOTES,
                'UTF-8'
            ));

            // Lewati gambar yang bukan file lokal
            if (
                preg_match('/^(data:|https?:|file:)/i', $src) ||
                strpos($src, '//') === 0
            ) {
                return $matches[0];
            }

            $src = str_replace(
                ['/', '\\'],
                DIRECTORY_SEPARATOR,
                $src
            );

            $lokasi = realpath(
                $rootPath . DIRECTORY_SEPARATOR . $src
            );

            if (!$lokasi || !is_file($lokasi)) {
                return $matches[0];
            }

            $lokasi = str_replace('\\', '/', $lokasi);

            if (preg_match('/^[A-Za-z]:\//', $lokasi)) {
                $alamatFile = 'file:///' . $lokasi;
            } else {
                $alamatFile = 'file://' . $lokasi;
            }

            return 'src="' .
                htmlspecialchars(
                    $alamatFile,
                    ENT_QUOTES,
                    'UTF-8'
                ) .
                '"';
        },
        $html
    );
}

// =====================================================
// 16. CSS DASAR PDF
// =====================================================
function cssDasarPDF()
{
    return '
    <style>

    @page {
        size: A4 portrait;
        margin: 12mm;
    }

    html, body {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        background: #ffffff !important;
        font-family: Arial, Helvetica, sans-serif !important;
        color: #333333 !important;
        font-size: 9px !important;
        line-height: 1.45 !important;
    }

    * {
        box-sizing: border-box;
    }

    img {
        display: inline-block !important;
        max-width: 100% !important;
        height: auto;
    }

    .cv-container {
        width: 100% !important;
        max-width: 100% !important;
        min-height: 0 !important;
        height: auto !important;
        margin: 0 !important;
        box-shadow: none !important;
        overflow: visible !important;
    }

    h1, h2, h3 {
        page-break-after: avoid;
    }

    p {
        overflow-wrap: break-word;
        word-wrap: break-word;
    }

    .section,
    .main-section {
        page-break-inside: auto !important;
    }

    .item {
        page-break-inside: auto !important;
    }

    .profile-photo {
        display: block !important;
        max-width: 100% !important;
        height: auto;
    }

    .certificate-photo {
        display: block !important;
        max-width: 130px !important;
        max-height: 100px !important;
        width: auto !important;
        height: auto !important;
    }

    </style>
    ';
}

// =====================================================
// 17. CSS KHUSUS TUJUH TEMPLATE
// =====================================================
function cssTemplatePDF($file_template)
{
    switch ($file_template) {

        // =================================================
        // 1. MINIMALIST
        // =================================================
        case 'minimalist.php':

            return '
            <style>

            @page {
                size: A4 portrait;
                margin: 12mm;
            }

            body {
                font-family: Arial, sans-serif !important;
                color: #222222 !important;
                font-size: 9px !important;
            }

            .cv-container {
                padding: 0 !important;
                background: #ffffff !important;
            }

            .header {
                display: block !important;
                width: 100% !important;
                overflow: hidden !important;
                padding-bottom: 15px !important;
                border-bottom: 2px solid #222222 !important;
            }

            .profile-photo {
                float: left !important;
                display: block !important;
                width: 75px !important;
                height: 85px !important;
                object-fit: cover !important;
                margin: 3px 18px 8px 0 !important;
                border: 1px solid #dddddd !important;
            }

            .header-info {
                display: block !important;
                overflow: hidden !important;
                padding-top: 4px !important;
            }

            .header h1 {
                color: #222222 !important;
                font-size: 21px !important;
                margin: 0 0 5px !important;
            }

            .cv-title {
                color: #555555 !important;
                font-size: 9px !important;
                margin-bottom: 7px !important;
            }

            .contact {
                color: #555555 !important;
                font-size: 8px !important;
                line-height: 1.6 !important;
            }

            .contact span {
                margin-right: 7px !important;
            }

            .section {
                margin-top: 15px !important;
                margin-bottom: 12px !important;
            }

            .section h2 {
                color: #222222 !important;
                font-size: 11px !important;
                letter-spacing: 1px !important;
                border-bottom: 1px solid #333333 !important;
                padding-bottom: 5px !important;
                margin-bottom: 8px !important;
            }

            .section p {
                color: #444444 !important;
                font-size: 9px !important;
                line-height: 1.55 !important;
                white-space: pre-line !important;
            }

            .item {
                margin-bottom: 11px !important;
            }

            .item h3 {
                color: #222222 !important;
                font-size: 10px !important;
                margin: 0 0 4px !important;
            }

            .subtitle {
                color: #444444 !important;
                font-size: 9px !important;
            }

            .date {
                color: #777777 !important;
                font-size: 8px !important;
            }

            .description {
                color: #444444 !important;
                font-size: 8.5px !important;
                line-height: 1.5 !important;
                white-space: pre-line !important;
            }

            .skills {
                display: block !important;
            }

            .skill {
                display: inline-block !important;
                padding: 4px 7px !important;
                margin: 2px !important;
                border: 1px solid #888888 !important;
                color: #333333 !important;
                font-size: 8px !important;
            }

            .certificate-photo {
                max-width: 140px !important;
                max-height: 100px !important;
            }

            </style>
            ';

        // =================================================
        // 2. MODERN BLUE
        // =================================================
        case 'modern_blue.php':

            return '
            <style>

            @page {
                size: A4 portrait;
                margin: 12mm;
            }

            body {
                font-family: Arial, sans-serif !important;
                color: #26364b !important;
                font-size: 10px !important;
            }

            .cv-container {
                display: table !important;
                width: 100% !important;
                max-width: 100% !important;
                min-height: 0 !important;
                padding: 0 !important;
                margin: 0 !important;
                table-layout: fixed !important;
                border-collapse: collapse !important;
                background: #ffffff !important;
            }

            .sidebar {
                display: table-cell !important;
                width: 31% !important;
                vertical-align: top !important;
                background: #123b68 !important;
                color: #ffffff !important;
                padding: 22px 14px !important;
            }

            .main-content {
                display: table-cell !important;
                width: 69% !important;
                vertical-align: top !important;
                padding: 25px 20px !important;
                background: #ffffff !important;
            }

            .sidebar .profile-photo {
                display: block !important;
                width: 105px !important;
                height: 125px !important;
                max-width: 100% !important;
                object-fit: cover !important;
                margin: 0 auto 14px !important;
                border: 3px solid #ffffff !important;
                border-radius: 7px !important;
            }

            .sidebar h1 {
                color: #ffffff !important;
                text-align: center !important;
                font-size: 16px !important;
                margin: 0 0 7px !important;
            }

            .cv-label {
                color: #b9d8f5 !important;
                text-align: center !important;
                font-size: 9px !important;
                margin-bottom: 15px !important;
            }

            .sidebar-section {
                margin-top: 15px !important;
                margin-bottom: 12px !important;
            }

            .sidebar-section h2 {
                color: #ffffff !important;
                font-size: 10px !important;
                border-bottom: 2px solid #77b8f5 !important;
                padding-bottom: 5px !important;
                margin-bottom: 7px !important;
            }

            .sidebar p {
                color: #ffffff !important;
                font-size: 8px !important;
                line-height: 1.5 !important;
                margin: 5px 0 !important;
                word-wrap: break-word !important;
            }

            .contact-label {
                color: #a9d3fa !important;
                font-weight: bold !important;
            }

            .skill-item {
                margin-bottom: 7px !important;
            }

            .skill {
                display: inline-block !important;
                background: #31577d !important;
                border: 1px solid #8db8df !important;
                padding: 4px 6px !important;
                color: #ffffff !important;
                font-size: 8px !important;
            }

            .skill-type {
                display: block !important;
                color: #a9d3fa !important;
                font-size: 7px !important;
            }

            .certificate-item {
                margin-bottom: 9px !important;
            }

            .certificate-item strong {
                display: block !important;
                color: #ffffff !important;
                font-size: 8px !important;
            }

            .certificate-item p {
                color: #ffffff !important;
                font-size: 8px !important;
            }

            .certificate-photo {
                max-width: 110px !important;
                max-height: 85px !important;
                background: #ffffff !important;
            }

            .main-header {
                border-bottom: 3px solid #1d75c7 !important;
                padding-bottom: 10px !important;
                margin-bottom: 15px !important;
            }

            .main-header h2 {
                color: #123b68 !important;
                font-size: 18px !important;
                margin: 0 !important;
            }

            .main-header p {
                color: #6c829b !important;
                font-size: 9px !important;
            }

            .main-section {
                margin-bottom: 15px !important;
            }

            .main-section h2 {
                color: #14518b !important;
                font-size: 11px !important;
                border-bottom: 2px solid #1d75c7 !important;
                padding-bottom: 5px !important;
                margin-bottom: 8px !important;
            }

            .main-section > p {
                color: #43556b !important;
                font-size: 9px !important;
                line-height: 1.5 !important;
                white-space: pre-line !important;
            }

            .item {
                margin-bottom: 11px !important;
                padding-left: 9px !important;
                border-left: 3px solid #7eb9ed !important;
            }

            .item h3 {
                color: #183e68 !important;
                font-size: 10px !important;
                margin: 0 0 4px !important;
            }

            .subtitle {
                color: #4d6c8c !important;
                font-size: 9px !important;
            }

            .date {
                color: #7b8794 !important;
                font-size: 8px !important;
            }

            .description {
                color: #43556b !important;
                font-size: 8.5px !important;
                line-height: 1.5 !important;
                white-space: pre-line !important;
            }

            .project-tech {
                color: #14518b !important;
                font-size: 8px !important;
                font-weight: bold !important;
            }

            </style>
            ';

        // =================================================
        // 3. ELEGANT GREEN
        // =================================================
        case 'elegant_green.php':

            return '
            <style>

            @page {
                size: A4 portrait;
                margin: 12mm;
            }

            body {
                font-family: Georgia, serif !important;
                color: #34443a !important;
                font-size: 9px !important;
            }

            .cv-container {
                padding: 10px 12px !important;
                border-top: 5px solid #557b62 !important;
                background: #ffffff !important;
            }

            .header {
                display: block !important;
                overflow: hidden !important;
                padding-bottom: 13px !important;
                border-bottom: 1px solid #b9cbbb !important;
            }

            .profile-photo {
                float: left !important;
                width: 85px !important;
                height: 95px !important;
                object-fit: cover !important;
                margin: 3px 17px 8px 0 !important;
                border: 2px solid #d6e1d7 !important;
            }

            .header-info {
                display: block !important;
                overflow: hidden !important;
                padding-top: 5px !important;
            }

            .header h1 {
                color: #355b40 !important;
                font-size: 22px !important;
                margin: 0 0 5px !important;
            }

            .cv-title {
                color: #77917b !important;
                font-size: 9px !important;
            }

            .contact {
                padding: 9px 0 !important;
                border-bottom: 1px solid #dce5dc !important;
                font-size: 8px !important;
            }

            .contact span {
                display: inline-block !important;
                margin-right: 8px !important;
            }

            .section {
                margin-top: 14px !important;
                margin-bottom: 12px !important;
            }

            .section h2 {
                color: #41694b !important;
                font-size: 11px !important;
                border-bottom: 1px solid #91ae96 !important;
                padding-bottom: 5px !important;
                margin-bottom: 7px !important;
            }

            .section p {
                color: #536457 !important;
                font-size: 8.5px !important;
                line-height: 1.5 !important;
                white-space: pre-line !important;
            }

            .item {
                margin-bottom: 10px !important;
            }

            .item h3 {
                color: #344f39 !important;
                font-size: 10px !important;
                margin: 0 0 3px !important;
            }

            .subtitle {
                color: #68806b !important;
                font-size: 8px !important;
            }

            .date {
                color: #8b9d8b !important;
                font-size: 8px !important;
            }

            .description {
                color: #536457 !important;
                font-size: 8.5px !important;
                line-height: 1.5 !important;
                white-space: pre-line !important;
            }

            .skills {
                display: block !important;
            }

            .skill {
                display: inline-block !important;
                padding: 4px 7px !important;
                margin: 2px !important;
                background: #edf3ed !important;
                border: 1px solid #cbdaca !important;
                color: #416449 !important;
                font-size: 8px !important;
            }

            .certificate-item {
                margin-bottom: 9px !important;
                padding: 7px !important;
                background: #f3f7f2 !important;
                border: 1px solid #dce8db !important;
            }

            .certificate-photo {
                max-width: 125px !important;
                max-height: 95px !important;
            }

            </style>
            ';

        // =================================================
        // 4. PROFESSIONAL NAVY
        // =================================================
        case 'professional_navy.php':

            return '
            <style>

            @page {
                size: A4 portrait;
                margin: 12mm;
            }

            body {
                font-family: Arial, sans-serif !important;
                color: #26364b !important;
                font-size: 9px !important;
            }

            .cv-container {
                padding: 0 !important;
                background: #ffffff !important;
            }

            .header {
                display: block !important;
                overflow: hidden !important;
                padding: 18px 20px !important;
                background: #142b49 !important;
                color: #ffffff !important;
                border-bottom: 5px solid #c49b54 !important;
            }

            .profile-photo {
                float: left !important;
                width: 88px !important;
                height: 100px !important;
                object-fit: cover !important;
                margin: 2px 18px 8px 0 !important;
                border: 3px solid #ffffff !important;
            }

            .header-info {
                display: block !important;
                overflow: hidden !important;
                padding-top: 8px !important;
            }

            .header h1 {
                color: #ffffff !important;
                font-size: 21px !important;
                margin: 0 0 5px !important;
            }

            .header .judul {
                color: #d7bd8d !important;
                font-size: 9px !important;
            }

            .contact {
                display: block !important;
                padding: 10px 15px !important;
                background: #f2f4f7 !important;
            }

            .contact-item {
                display: inline-block !important;
                width: 47% !important;
                vertical-align: top !important;
                padding: 4px !important;
                font-size: 8px !important;
            }

            .contact-item strong {
                color: #142b49 !important;
                font-size: 7px !important;
            }

            .content {
                padding: 17px 12px !important;
            }

            .section {
                margin-bottom: 14px !important;
            }

            .section h2 {
                color: #142b49 !important;
                font-size: 11px !important;
                border-bottom: 2px solid #c49b54 !important;
                padding-bottom: 5px !important;
                margin-bottom: 8px !important;
            }

            .section > p {
                color: #526174 !important;
                font-size: 8.5px !important;
                line-height: 1.5 !important;
            }

            .item {
                margin-bottom: 10px !important;
                padding-left: 9px !important;
                border-left: 2px solid #c49b54 !important;
            }

            .item h3 {
                color: #142b49 !important;
                font-size: 10px !important;
                margin: 0 0 3px !important;
            }

            .subtitle {
                color: #65758a !important;
                font-size: 8px !important;
            }

            .date {
                color: #9a7b43 !important;
                font-size: 8px !important;
            }

            .description {
                color: #526174 !important;
                font-size: 8.5px !important;
                line-height: 1.5 !important;
                white-space: pre-line !important;
            }

            .skills {
                display: block !important;
            }

            .skill {
                display: inline-block !important;
                background: #edf1f6 !important;
                color: #142b49 !important;
                border: 1px solid #d4dce7 !important;
                padding: 4px 7px !important;
                margin: 2px !important;
                font-size: 8px !important;
            }

            .skill-type {
                color: #8a7148 !important;
                font-size: 7px !important;
            }

            .certificate {
                display: inline-block !important;
                vertical-align: top !important;
                width: 46% !important;
                margin: 0 2% 8px 0 !important;
                padding: 7px !important;
                background: #f5f6f8 !important;
                border: 1px solid #dce2e9 !important;
            }

            .certificate strong {
                color: #142b49 !important;
                font-size: 8px !important;
            }

            .certificate p {
                font-size: 7.5px !important;
            }

            .certificate-photo {
                max-width: 110px !important;
                max-height: 85px !important;
            }

            .footer {
                background: #142b49 !important;
                border-top: 2px solid #c49b54 !important;
            }

            </style>
            ';

        // =================================================
        // 5. CREATIVE PURPLE
        // =================================================
        case 'creative_purple.php':

            return '
            <style>

            @page {
                size: A4 portrait;
                margin: 12mm;
            }

            body {
                color: #393047 !important;
                font-family: Arial, sans-serif !important;
                font-size: 9px !important;
            }

            .cv-container {
                padding: 0 !important;
                background: #ffffff !important;
            }

            .header {
                display: block !important;
                overflow: hidden !important;
                padding: 18px !important;
                background: #653b86 !important;
                color: #ffffff !important;
            }

            .profile-photo {
                float: left !important;
                width: 85px !important;
                height: 85px !important;
                object-fit: cover !important;
                margin: 3px 17px 8px 0 !important;
                border: 3px solid #ffffff !important;
                border-radius: 50% !important;
            }

            .header-info {
                display: block !important;
                overflow: hidden !important;
                padding-top: 12px !important;
            }

            .header h1,
            .header .judul {
                color: #ffffff !important;
            }

            .header h1 {
                font-size: 21px !important;
                margin: 0 0 5px !important;
            }

            .judul {
                font-size: 10px !important;
            }

            .contact-area {
                display: block !important;
                padding: 12px 15px !important;
                background: #f5eff9 !important;
            }

            .contact-card {
                display: inline-block !important;
                width: 31% !important;
                vertical-align: top !important;
                padding: 5px !important;
                margin: 2px 1% 4px 0 !important;
                font-size: 8px !important;
                color: #51415e !important;
                word-wrap: break-word !important;
            }

            .content {
                padding: 16px 15px !important;
            }

            .section {
                margin-bottom: 15px !important;
            }

            .section-heading {
                color: #633b83 !important;
                font-size: 12px !important;
                border-bottom: 2px solid #a77ac5 !important;
                padding-bottom: 5px !important;
                margin-bottom: 8px !important;
            }

            .section-number {
                color: #8d5eae !important;
            }

            .item {
                margin-bottom: 10px !important;
                padding-left: 8px !important;
                border-left: 2px solid #a77ac5 !important;
            }

            .item h3 {
                color: #49315c !important;
                font-size: 10px !important;
                margin: 0 0 3px !important;
            }

            .subtitle {
                color: #715c80 !important;
                font-size: 8.5px !important;
            }

            .date {
                color: #9875aa !important;
                font-size: 8px !important;
            }

            .description {
                color: #51475a !important;
                font-size: 8.5px !important;
                line-height: 1.5 !important;
                white-space: pre-line !important;
            }

            .skills {
                display: block !important;
            }

            .skill {
                display: inline-block !important;
                padding: 4px 7px !important;
                margin: 2px !important;
                background: #f1e8f7 !important;
                color: #583875 !important;
                border: 1px solid #d5bde5 !important;
                font-size: 8px !important;
            }

            .skill-type {
                font-size: 7px !important;
            }

            .certificate-list {
                display: block !important;
            }

            .certificate {
                display: inline-block !important;
                width: 47% !important;
                vertical-align: top !important;
                margin: 0 2% 9px 0 !important;
                padding: 8px !important;
                background: #f8f4fa !important;
                border: 1px solid #e4d8ec !important;
            }

            .certificate-info {
                font-size: 8px !important;
            }

            .certificate-photo {
                max-width: 120px !important;
                max-height: 85px !important;
            }

            .footer {
                padding: 9px !important;
                background: #653b86 !important;
                color: #ffffff !important;
                font-size: 8px !important;
            }

            </style>
            ';

        // =================================================
        // 6. ELEGANT BEIGE
        // =================================================
        case 'elegant_beige.php':

            return '
            <style>

            @page {
                size: A4 portrait;
                margin: 12mm;
            }

            body {
                color: #51483d !important;
                font-family: Georgia, serif !important;
                font-size: 9px !important;
            }

            .cv-container {
                padding: 0 !important;
                background: #ffffff !important;
            }

            .header {
                display: block !important;
                overflow: hidden !important;
                padding: 17px !important;
                background: #e9dfce !important;
                border-bottom: 2px solid #b8a68b !important;
            }

            .profile-photo {
                float: left !important;
                width: 85px !important;
                height: 100px !important;
                object-fit: cover !important;
                margin: 2px 17px 8px 0 !important;
                border: 2px solid #ffffff !important;
            }

            .header-info {
                display: block !important;
                overflow: hidden !important;
                padding-top: 12px !important;
            }

            .header h1 {
                color: #493e32 !important;
                font-size: 21px !important;
                margin: 0 0 5px !important;
            }

            .judul {
                color: #88765f !important;
                font-size: 9px !important;
            }

            .contact {
                display: block !important;
                padding: 10px 12px !important;
                background: #f7f3ec !important;
            }

            .contact-item {
                display: inline-block !important;
                width: 31% !important;
                vertical-align: top !important;
                padding: 4px !important;
                font-size: 8px !important;
                word-wrap: break-word !important;
            }

            .content {
                display: table !important;
                width: 100% !important;
                table-layout: fixed !important;
                padding: 15px 5px !important;
            }

            .left-column,
            .right-column {
                display: table-cell !important;
                vertical-align: top !important;
                padding: 0 8px !important;
            }

            .left-column {
                width: 43% !important;
            }

            .right-column {
                width: 57% !important;
            }

            .section {
                margin-bottom: 14px !important;
            }

            .section h2 {
                color: #6c5942 !important;
                font-size: 11px !important;
                border-bottom: 1px solid #b8a68b !important;
                padding-bottom: 5px !important;
                margin-bottom: 7px !important;
            }

            .item {
                margin-bottom: 9px !important;
            }

            .item h3 {
                color: #493e32 !important;
                font-size: 9.5px !important;
                margin: 0 0 3px !important;
            }

            .subtitle {
                color: #796b58 !important;
                font-size: 8px !important;
            }

            .date {
                color: #9a8568 !important;
                font-size: 7.5px !important;
            }

            .description,
            .section p {
                color: #5d5348 !important;
                font-size: 8px !important;
                line-height: 1.5 !important;
                white-space: pre-line !important;
            }

            .skill-item {
                margin-bottom: 5px !important;
            }

            .skill-name {
                color: #574a3a !important;
                font-size: 8px !important;
            }

            .skill-type {
                color: #927d61 !important;
                font-size: 7px !important;
            }

            .certificate {
                margin-bottom: 8px !important;
                padding: 6px !important;
                background: #f7f3ec !important;
                border: 1px solid #e3d9c8 !important;
            }

            .certificate-photo {
                max-width: 105px !important;
                max-height: 80px !important;
            }

            .footer {
                padding: 8px !important;
                background: #e9dfce !important;
            }

            </style>
            ';

        // =================================================
        // 7. MODERN CHARCOAL
        // =================================================
        case 'modern_charcoal.php':

            return '
            <style>

            @page {
                size: A4 portrait;
                margin: 12mm;
            }

            body {
                font-family: Arial, sans-serif !important;
                color: #30343b !important;
                font-size: 8.5px !important;
            }

            .cv-container {
                padding: 0 !important;
                background: #ffffff !important;
            }

            .header {
                display: block !important;
                overflow: hidden !important;
                padding: 18px 20px !important;
                background: #252a31 !important;
                border-bottom: 5px solid #aeb5bf !important;
            }

            .profile-photo {
                float: left !important;
                width: 85px !important;
                height: 95px !important;
                object-fit: cover !important;
                margin: 2px 18px 8px 0 !important;
                border: 3px solid #d7dbe1 !important;
            }

            .header-info {
                display: block !important;
                overflow: hidden !important;
                padding-top: 10px !important;
            }

            .header h1 {
                color: #ffffff !important;
                font-size: 21px !important;
                margin: 0 0 5px !important;
            }

            .header .judul {
                color: #c2c8d0 !important;
                font-size: 9px !important;
            }

            .contact {
                display: block !important;
                padding: 10px 15px !important;
                background: #f1f2f4 !important;
            }

            .contact-item {
                display: inline-block !important;
                width: 31% !important;
                vertical-align: top !important;
                padding: 4px !important;
                font-size: 8px !important;
                word-wrap: break-word !important;
            }

            .contact-item strong {
                font-size: 7px !important;
            }

            .content {
                display: table !important;
                width: 100% !important;
                table-layout: fixed !important;
                padding: 15px 10px !important;
            }

            .sidebar,
            .main-content {
                display: table-cell !important;
                vertical-align: top !important;
            }

            .sidebar {
                width: 34% !important;
                padding-right: 12px !important;
                border-right: 1px solid #dfe2e7 !important;
            }

            .main-content {
                width: 66% !important;
                padding-left: 15px !important;
            }

            .section {
                margin-bottom: 14px !important;
            }

            .section h2 {
                color: #252a31 !important;
                font-size: 10px !important;
                border-bottom: 2px solid #aeb5bf !important;
                padding-bottom: 5px !important;
                margin-bottom: 8px !important;
            }

            .section > p {
                color: #555e69 !important;
                font-size: 8px !important;
                line-height: 1.5 !important;
            }

            .item {
                margin-bottom: 10px !important;
                padding: 0 0 7px 8px !important;
                border-left: 2px solid #8d959f !important;
                border-bottom: 1px solid #e7e9ec !important;
            }

            .item h3 {
                color: #252a31 !important;
                font-size: 9px !important;
                margin: 0 0 3px !important;
            }

            .subtitle {
                color: #737c88 !important;
                font-size: 8px !important;
            }

            .date {
                color: #929aa4 !important;
                font-size: 7px !important;
            }

            .description {
                color: #555e69 !important;
                font-size: 7.8px !important;
                line-height: 1.5 !important;
                white-space: pre-line !important;
            }

            .skill {
                display: block !important;
                padding: 5px !important;
                margin-bottom: 5px !important;
                background: #f1f2f4 !important;
                border-left: 2px solid #8d959f !important;
                color: #30343b !important;
                font-size: 8px !important;
            }

            .skill-type {
                display: block !important;
                color: #818994 !important;
                font-size: 7px !important;
            }

            .certificate {
                padding: 7px !important;
                margin-bottom: 7px !important;
                background: #f5f6f7 !important;
                border: 1px solid #e0e3e7 !important;
            }

            .certificate strong {
                font-size: 8px !important;
            }

            .certificate p {
                font-size: 7px !important;
            }

            .certificate-photo {
                max-width: 110px !important;
                max-height: 85px !important;
            }

            .footer {
                background: #252a31 !important;
                color: #c2c8d0 !important;
                padding: 8px !important;
                text-align: center !important;
                font-size: 8px !important;
            }

            </style>
            ';

        default:
            return '';
    }
}

// =====================================================
// 18. PROSES DOWNLOAD PDF
// =====================================================
if (isset($_GET['download']) && $_GET['download'] == '1') {

    $autoload = __DIR__ . '/../vendor/autoload.php';

    if (!file_exists($autoload)) {
        die("Library Dompdf belum ditemukan. Periksa folder vendor.");
    }

    require_once $autoload;

    $rootPath = realpath(__DIR__ . '/..');

    if (!$rootPath) {
        die("Folder utama proyek tidak ditemukan.");
    }

    // Mengubah gambar menjadi path lokal
    $htmlPDF = ubahPathGambarPDF($htmlCV, $rootPath);

    // Menggabungkan CSS PDF
    $cssPDF = cssDasarPDF() . cssTemplatePDF($file_template);

    // Memasukkan CSS ke dalam HTML
    if (stripos($htmlPDF, '</head>') !== false) {

        $htmlPDF = str_ireplace(
            '</head>',
            $cssPDF . '</head>',
            $htmlPDF
        );

    } else {

        $htmlPDF = '<!DOCTYPE html>
        <html>
        <head>
        <meta charset="UTF-8">
        ' . $cssPDF . '
        </head>
        <body>' . $htmlPDF . '</body>
        </html>';
    }

    // Menghapus tombol dan JavaScript
    $htmlPDF = preg_replace(
        '/<button\b[^>]*>.*?<\/button>/is',
        '',
        $htmlPDF
    );

    $htmlPDF = preg_replace(
        '/<script\b[^>]*>.*?<\/script>/is',
        '',
        $htmlPDF
    );

    // Menghapus elemen iframe
    $htmlPDF = preg_replace(
        '/<iframe\b[^>]*>.*?<\/iframe>/is',
        '',
        $htmlPDF
    );

    // Pengaturan Dompdf
    $options = new Options();

    $options->set('isRemoteEnabled', false);
    $options->set('isHtml5ParserEnabled', true);
    $options->set('chroot', $rootPath);
    $options->set('defaultFont', 'Arial');
    $options->set('dpi', 96);
    $options->set('isPhpEnabled', false);

    $dompdf = new Dompdf($options);

    $dompdf->loadHtml($htmlPDF, 'UTF-8');

    $dompdf->setPaper('A4', 'portrait');

    // Membuat PDF
    try {

        $dompdf->render();

    } catch (Throwable $e) {

        die(
            "Gagal membuat PDF: " .
            htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
        );
    }

    // Mencatat aktivitas download
    $stmtDownload = mysqli_prepare($conn, "
        INSERT INTO download_cv (user_id, cv_id)
        VALUES (?, ?)
    ");

    if ($stmtDownload) {

        mysqli_stmt_bind_param(
            $stmtDownload,
            "ii",
            $user_id,
            $cv_id
        );

        mysqli_stmt_execute($stmtDownload);

        mysqli_stmt_close($stmtDownload);
    }

    // Mengunduh PDF
    $namaFile = 'CV_' . $cv_id . '.pdf';

    $dompdf->stream($namaFile, [
        'Attachment' => true
    ]);

    exit;
}

// =====================================================
// 19. TOMBOL UNDUH DI HALAMAN PREVIEW
// =====================================================
$tombolUnduh = '
<style>
.tombol-unduh-cv {
    position: fixed;
    top: 18px;
    right: 20px;
    z-index: 99999;
    padding: 11px 18px;
    border: none;
    border-radius: 8px;
    background: #0864df;
    color: white;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 3px 10px rgba(0,0,0,.15);
}

.tombol-unduh-cv:hover {
    background: #064cae;
}
</style>

<button
    type="button"
    class="tombol-unduh-cv"
    onclick="window.location.href=\'preview_cv.php?id=' . $cv_id . '&download=1\'"
>
    &#8595; Unduh PDF
</button>
';

// =====================================================
// 20. TAMPILKAN PREVIEW CV
// =====================================================
if (stripos($htmlCV, '</body>') !== false) {

    $htmlCV = str_ireplace(
        '</body>',
        $tombolUnduh . '</body>',
        $htmlCV
    );

} else {

    $htmlCV .= $tombolUnduh;
}

echo $htmlCV;
