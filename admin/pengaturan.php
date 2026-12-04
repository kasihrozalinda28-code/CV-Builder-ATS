
<?php
session_start();
require_once '../koneksi.php';

// ==========================================
// PEMERIKSAAN HAK AKSES ADMIN
// ==========================================
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role_id']) ||
    $_SESSION['role_id'] != 1
) {
    header("Location: ../auth/login.php");
    exit;
}

$id = (int) $_SESSION['user_id'];

$pesan = "";
$jenis_pesan = "";

$tab = $_GET['tab'] ?? 'informasi';

$daftar_tab = ['informasi', 'keamanan', 'notifikasi'];

if (!in_array($tab, $daftar_tab, true)) {
    $tab = 'informasi';
}

// ==========================================
// TOKEN CSRF
// ==========================================
if (empty($_SESSION['csrf_pengaturan'])) {
    $_SESSION['csrf_pengaturan'] = bin2hex(random_bytes(32));
}

// ==========================================
// MEMBUAT TABEL OTOMATIS
// ==========================================
$sqlAplikasi = "
CREATE TABLE IF NOT EXISTS pengaturan_aplikasi (
    id INT PRIMARY KEY,
    nama_aplikasi VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    logo_aplikasi VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB
";

if (!mysqli_query($conn, $sqlAplikasi)) {
    die("Gagal membuat tabel pengaturan aplikasi: " . mysqli_error($conn));
}

$sqlNotifikasi = "
CREATE TABLE IF NOT EXISTS pengaturan_notifikasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    notifikasi_pengguna TINYINT(1) NOT NULL DEFAULT 1,
    notifikasi_cv TINYINT(1) NOT NULL DEFAULT 1,
    notifikasi_sistem TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB
";

if (!mysqli_query($conn, $sqlNotifikasi)) {
    die("Gagal membuat tabel notifikasi: " . mysqli_error($conn));
}

// Memastikan data pengaturan aplikasi tersedia
mysqli_query($conn, "
    INSERT IGNORE INTO pengaturan_aplikasi
    (id, nama_aplikasi, deskripsi)
    VALUES (
        1,
        'CV Builder ATS',
        'Sistem pembuatan Curriculum Vitae yang profesional dan ATS-friendly.'
    )
");

// Memastikan pengaturan notifikasi admin tersedia
$stmtAwal = mysqli_prepare($conn, "
    INSERT IGNORE INTO pengaturan_notifikasi
    (user_id)
    VALUES (?)
");

mysqli_stmt_bind_param($stmtAwal, "i", $id);
mysqli_stmt_execute($stmtAwal);
mysqli_stmt_close($stmtAwal);

// ==========================================
// FUNGSI OUTPUT AMAN
// ==========================================
function aman($data) {
    return htmlspecialchars(
        (string)($data ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// ==========================================
// MENGAMBIL DATA PENGATURAN APLIKASI
// ==========================================
$resultAplikasi = mysqli_query($conn, "
    SELECT *
    FROM pengaturan_aplikasi
    WHERE id = 1
");

$aplikasi = mysqli_fetch_assoc($resultAplikasi);

// ==========================================
// PROSES FORM
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_pengaturan'], $token)) {

        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
        $jenis_pesan = "error";

    } else {

        $aksi = $_POST['aksi'] ?? '';

        // ======================================
        // SIMPAN INFORMASI APLIKASI
        // ======================================
        if ($aksi === 'informasi') {

            $nama = trim($_POST['nama_aplikasi'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');

            $logoLama = $aplikasi['logo_aplikasi'] ?? null;
            $logoBaru = $logoLama;
            $fileBaru = null;

            if ($nama === '' || $deskripsi === '') {

                $pesan = "Nama aplikasi dan deskripsi wajib diisi.";
                $jenis_pesan = "error";

            } elseif (strlen($nama) > 100) {

                $pesan = "Nama aplikasi maksimal 100 karakter.";
                $jenis_pesan = "error";

            } else {

                // PROSES UPLOAD LOGO
                if (
                    isset($_FILES['logo_aplikasi']) &&
                    $_FILES['logo_aplikasi']['error'] !== UPLOAD_ERR_NO_FILE
                ) {

                    $file = $_FILES['logo_aplikasi'];

                    if ($file['error'] !== UPLOAD_ERR_OK) {

                        $pesan = "Upload logo gagal.";
                        $jenis_pesan = "error";

                    } elseif ($file['size'] > 2 * 1024 * 1024) {

                        $pesan = "Ukuran logo maksimal 2 MB.";
                        $jenis_pesan = "error";

                    } else {

                        $infoGambar = @getimagesize($file['tmp_name']);
                        $tipe = $infoGambar['mime'] ?? '';

                        $ekstensi = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp'
                        ];

                        if (
                            !$infoGambar ||
                            !isset($ekstensi[$tipe])
                        ) {

                            $pesan = "Logo harus berupa JPG, PNG, atau WEBP.";
                            $jenis_pesan = "error";

                        } else {

                            $folderLogo = __DIR__ . '/uploads/logo_aplikasi/';

                            if (
                                !is_dir($folderLogo) &&
                                !mkdir($folderLogo, 0755, true)
                            ) {

                                $pesan = "Folder penyimpanan logo gagal dibuat.";
                                $jenis_pesan = "error";

                            } else {

                                $namaFile = 'logo_' .
                                    bin2hex(random_bytes(12)) .
                                    '.' . $ekstensi[$tipe];

                                $tujuan = $folderLogo . $namaFile;

                                if (
                                    move_uploaded_file(
                                        $file['tmp_name'],
                                        $tujuan
                                    )
                                ) {

                                    $logoBaru = 'uploads/logo_aplikasi/' . $namaFile;
                                    $fileBaru = $tujuan;

                                } else {

                                    $pesan = "Logo gagal disimpan.";
                                    $jenis_pesan = "error";

                                }
                            }
                        }
                    }
                }

                // SIMPAN KE DATABASE
                if ($jenis_pesan !== 'error') {

                    $stmt = mysqli_prepare($conn, "
                        UPDATE pengaturan_aplikasi
                        SET nama_aplikasi = ?,
                            deskripsi = ?,
                            logo_aplikasi = ?
                        WHERE id = 1
                    ");

                    mysqli_stmt_bind_param(
                        $stmt,
                        "sss",
                        $nama,
                        $deskripsi,
                        $logoBaru
                    );

                    if (mysqli_stmt_execute($stmt)) {

                        $pesan = "Informasi aplikasi berhasil diperbarui.";
                        $jenis_pesan = "success";

                        $aplikasi['nama_aplikasi'] = $nama;
                        $aplikasi['deskripsi'] = $deskripsi;
                        $aplikasi['logo_aplikasi'] = $logoBaru;

                        // Hapus logo lama setelah logo baru berhasil disimpan
                        if (
                            $fileBaru !== null &&
                            !empty($logoLama)
                        ) {

                            $pathLama = __DIR__ . '/' . $logoLama;

                            if (is_file($pathLama)) {
                                unlink($pathLama);
                            }
                        }

                    } else {

                        $pesan = "Gagal menyimpan informasi aplikasi.";
                        $jenis_pesan = "error";

                        if ($fileBaru && is_file($fileBaru)) {
                            unlink($fileBaru);
                        }
                    }

                    mysqli_stmt_close($stmt);
                }
            }

            $tab = 'informasi';
        }

        // ======================================
        // GANTI KATA SANDI ADMIN
        // ======================================
        elseif ($aksi === 'keamanan') {

            $passwordBaru = $_POST['password_baru'] ?? '';
            $konfirmasi = $_POST['konfirmasi_password'] ?? '';

            if ($passwordBaru === '' || $konfirmasi === '') {

                $pesan = "Kata sandi baru dan konfirmasi wajib diisi.";
                $jenis_pesan = "error";

            } elseif (strlen($passwordBaru) < 8) {

                $pesan = "Kata sandi minimal 8 karakter.";
                $jenis_pesan = "error";

            } elseif ($passwordBaru !== $konfirmasi) {

                $pesan = "Konfirmasi kata sandi tidak cocok.";
                $jenis_pesan = "error";

            } else {

                $hash = password_hash(
                    $passwordBaru,
                    PASSWORD_DEFAULT
                );

                $stmt = mysqli_prepare($conn, "
                    UPDATE users
                    SET password_hash = ?
                    WHERE user_id = ? AND role_id = 1
                ");

                mysqli_stmt_bind_param(
                    $stmt,
                    "si",
                    $hash,
                    $id
                );

                if (mysqli_stmt_execute($stmt)) {

                    $pesan = "Kata sandi admin berhasil diperbarui.";
                    $jenis_pesan = "success";

                } else {

                    $pesan = "Gagal memperbarui kata sandi.";
                    $jenis_pesan = "error";
                }

                mysqli_stmt_close($stmt);
            }

            $tab = 'keamanan';
        }

        // ======================================
        // SIMPAN PENGATURAN NOTIFIKASI
        // ======================================
        elseif ($aksi === 'notifikasi') {

            $pengguna = isset($_POST['notifikasi_pengguna']) ? 1 : 0;
            $cv = isset($_POST['notifikasi_cv']) ? 1 : 0;
            $sistem = isset($_POST['notifikasi_sistem']) ? 1 : 0;

            $stmt = mysqli_prepare($conn, "
                UPDATE pengaturan_notifikasi
                SET notifikasi_pengguna = ?,
                    notifikasi_cv = ?,
                    notifikasi_sistem = ?
                WHERE user_id = ?
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "iiii",
                $pengguna,
                $cv,
                $sistem,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {

                $pesan = "Pengaturan notifikasi berhasil disimpan.";
                $jenis_pesan = "success";

            } else {

                $pesan = "Gagal menyimpan pengaturan notifikasi.";
                $jenis_pesan = "error";
            }

            mysqli_stmt_close($stmt);

            $tab = 'notifikasi';
        }
    }
}

// ==========================================
// MENGAMBIL DATA NOTIFIKASI
// ==========================================
$stmtNotif = mysqli_prepare($conn, "
    SELECT *
    FROM pengaturan_notifikasi
    WHERE user_id = ?
");

mysqli_stmt_bind_param($stmtNotif, "i", $id);
mysqli_stmt_execute($stmtNotif);

$resultNotif = mysqli_stmt_get_result($stmtNotif);
$notifikasi = mysqli_fetch_assoc($resultNotif);

mysqli_stmt_close($stmtNotif);

// ==========================================
// MENGAMBIL NAMA ADMIN
// ==========================================
$stmtAdmin = mysqli_prepare($conn, "
    SELECT nama
    FROM users
    WHERE user_id = ? AND role_id = 1
");

mysqli_stmt_bind_param($stmtAdmin, "i", $id);
mysqli_stmt_execute($stmtAdmin);

$resultAdmin = mysqli_stmt_get_result($stmtAdmin);
$admin = mysqli_fetch_assoc($resultAdmin);

mysqli_stmt_close($stmtAdmin);

if (!$admin) {
    die("Data administrator tidak ditemukan.");
}

$namaAdmin = $admin['nama'];
$logo = $aplikasi['logo_aplikasi'] ?? '';

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pengaturan Sistem - CV Builder ATS</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #edf3fc;
    color: #203452;
}

.admin-layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */

.sidebar {
    width: 235px;
    min-width: 235px;
    background: #102d59;
    color: white;
    padding: 20px 14px;
    display: flex;
    flex-direction: column;
}

.brand {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 9px 30px;
}

.brand-icon {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: #e7efff;
    color: #174b91;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    font-weight: bold;
    overflow: hidden;
}

.brand-icon img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.brand h2 {
    font-size: 15px;
    white-space: nowrap;
}

.menu-label {
    font-size: 10px;
    color: #a9bedb;
    letter-spacing: 1.3px;
    padding: 0 12px;
    margin-bottom: 12px;
}

.sidebar a {
    display: flex;
    align-items: center;
    gap: 12px;
    color: #d5e2f4;
    text-decoration: none;
    padding: 12px;
    margin-bottom: 6px;
    border-radius: 8px;
    font-size: 13px;
    transition: .2s;
}

.sidebar a:hover {
    background: rgba(255,255,255,.10);
}

.sidebar a.active {
    background: #2465bd;
    color: white;
    font-weight: 600;
}

.menu-icon {
    width: 20px;
    text-align: center;
    font-size: 16px;
}

.sidebar-bottom {
    margin-top: auto;
    padding-top: 25px;
}

.sidebar-bottom a {
    color: #f2caca;
}

/* KONTEN */

.main-content {
    flex: 1;
    min-width: 0;
    padding: 25px 30px;
}

/* CARD */

.settings-card {
    background: white;
    border: 1px solid #dce6f5;
    border-radius: 13px;
    padding: 25px;
    box-shadow: 0 3px 12px rgba(35,65,110,.045);
}

.card-heading {
    margin-bottom: 22px;
}

.card-heading h2 {
    font-size: 18px;
    color: #1c3d6b;
    margin-bottom: 6px;
}

.card-heading p {
    color: #8293aa;
    font-size: 12px;
    line-height: 1.6;
}

/* TAB */

.tabs {
    display: flex;
    gap: 25px;
    border-bottom: 1px solid #dce6f5;
    margin-bottom: 22px;
    flex-wrap: wrap;
}

.tab {
    display: inline-block;
    padding: 12px 3px;
    color: #7185a0;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    border-bottom: 2px solid transparent;
    transition: .2s;
}

.tab:hover {
    color: #2465bd;
}

.tab.active {
    color: #2465bd;
    border-bottom-color: #2465bd;
}

/* GRID */

.information-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 20px;
}

.information-box {
    background: #fbfcff;
    border: 1px solid #e2eaf6;
    border-radius: 10px;
    padding: 20px;
}

.information-box h3 {
    font-size: 14px;
    color: #25466f;
    margin-bottom: 18px;
}

/* FORM */

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    color: #425875;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
}

.form-control {
    width: 100%;
    padding: 11px 12px;
    border: 1px solid #dce6f5;
    border-radius: 7px;
    background: white;
    color: #425875;
    font-family: inherit;
    font-size: 12px;
}

.form-control:focus {
    outline: none;
    border-color: #3478d0;
    box-shadow: 0 0 0 2px rgba(52,120,208,.08);
}

textarea.form-control {
    resize: vertical;
    min-height: 110px;
}

small {
    display: block;
    color: #8796aa;
    font-size: 10px;
    margin-top: 7px;
}

/* LOGO */

.logo-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 245px;
    background: white;
    border: 1px solid #e2eaf6;
    border-radius: 9px;
    padding: 20px;
}

.logo-preview {
    width: 110px;
    height: 110px;
    border-radius: 15px;
    background: #edf4ff;
    color: #2465bd;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 48px;
    margin-bottom: 15px;
    overflow: hidden;
}

.logo-preview img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.logo-title {
    font-size: 13px;
    font-weight: 600;
    color: #31527e;
    text-align: center;
}

.logo-description {
    font-size: 10px;
    color: #8293aa;
    text-align: center;
    margin-top: 7px;
}

/* TOMBOL */

.form-actions {
    display: flex;
    gap: 10px;
    margin-top: 22px;
    flex-wrap: wrap;
}

.btn {
    border: none;
    padding: 11px 18px;
    border-radius: 7px;
    font-family: inherit;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: .2s;
}

.btn-simpan {
    background: #2465bd;
    color: white;
}

.btn-simpan:hover {
    background: #174c96;
}

.btn-reset {
    background: #edf2fa;
    color: #31527e;
}

.btn-reset:hover {
    background: #dfe8f6;
}

/* PESAN */

.pesan {
    padding: 13px 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 12px;
    line-height: 1.5;
}

.pesan.success {
    background: #e2f7e9;
    border: 1px solid #b9e7c7;
    color: #176b35;
}

.pesan.error {
    background: #fee8e8;
    border: 1px solid #f4c5c5;
    color: #b42323;
}

/* INFORMASI */

.account-info {
    margin-top: 22px;
    background: #f0f5fd;
    border: 1px solid #dce6f5;
    border-radius: 9px;
    padding: 16px;
}

.account-info h3 {
    font-size: 13px;
    color: #25466f;
    margin-bottom: 8px;
}

.account-info p {
    font-size: 11px;
    color: #7185a0;
    line-height: 1.7;
}

/* NOTIFIKASI */

.notification-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 17px 0;
    border-bottom: 1px solid #e8eef7;
}

.notification-item:last-child {
    border-bottom: none;
}

.notification-text strong {
    display: block;
    font-size: 13px;
    color: #31527e;
    margin-bottom: 5px;
}

.notification-text p {
    color: #8293aa;
    font-size: 11px;
    line-height: 1.5;
}

.notification-item input {
    width: 18px;
    height: 18px;
    accent-color: #2465bd;
    cursor: pointer;
    flex-shrink: 0;
}

/* NAVIGASI */

.page-navigation {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 25px;
    padding: 15px 18px;
    background: white;
    border: 1px solid #dce6f5;
    border-radius: 10px;
}

.nav-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 16px;
    background: #2465bd;
    color: white;
    text-decoration: none;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    transition: .2s;
}

.nav-button:hover {
    background: #174c96;
}

.nav-indicator {
    color: #617895;
    font-size: 12px;
    font-weight: 600;
}

.nav-indicator strong {
    color: #2465bd;
}

/* RESPONSIVE */

@media(max-width: 800px) {
    .information-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 750px) {

    .admin-layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        min-width: 0;
        padding: 15px;
    }

    .brand {
        padding-bottom: 18px;
    }

    .sidebar a {
        display: inline-flex;
        margin: 3px;
        padding: 9px;
    }

    .menu-label,
    .sidebar-bottom {
        display: none;
    }

    .main-content {
        padding: 18px;
    }

    .settings-card {
        padding: 17px;
    }

    .page-navigation {
        padding: 12px;
        gap: 8px;
    }

    .nav-button {
        padding: 9px 11px;
        font-size: 11px;
    }
}

</style>

</head>

<body>

<div class="admin-layout">

    <!-- ======================================
         SIDEBAR
    ======================================= -->

    <aside class="sidebar">

        <div class="brand">

            <div class="brand-icon">

                <?php if (!empty($logo) && is_file(__DIR__ . '/' . $logo)): ?>

                    <img src="<?= aman($logo) ?>" alt="Logo">

                <?php else: ?>

                    ▤

                <?php endif; ?>

            </div>

            <h2>CV Builder ATS</h2>

        </div>

        <div class="menu-label">MENU UTAMA</div>

        <a href="dashboard.php">
            <span class="menu-icon">⌂</span>
            Dashboard
        </a>

        <a href="kelola_pengguna.php">
            <span class="menu-icon">♙</span>
            Kelola Pengguna
        </a>

        <a href="kelola_template.php">
            <span class="menu-icon">▤</span>
            Kelola Template
        </a>

        <a href="data_cv.php">
            <span class="menu-icon">▣</span>
            Data CV
        </a>

        <a href="pengaturan.php" class="active">
            <span class="menu-icon">⚙</span>
            Pengaturan
        </a>

        <div class="sidebar-bottom">

            <a href="../auth/logout.php">
                <span class="menu-icon">⇥</span>
                Logout
            </a>

        </div>

    </aside>

    <!-- ======================================
         KONTEN UTAMA
    ======================================= -->

    <main class="main-content">

        <?php
        $judulHalaman = 'Pengaturan Sistem';
        $deskripsiHalaman = 'Kelola informasi, keamanan, dan notifikasi aplikasi.';

        include __DIR__ . '/header.php';
        ?>

        <section class="settings-card">

            <div class="card-heading">

                <h2>Pengaturan Administrator</h2>

                <p>
                    Kelola informasi aplikasi dan pengaturan administrator.
                </p>

            </div>

            <!-- NAVIGASI TAB -->

            <div class="tabs">

                <a
                    href="pengaturan.php?tab=informasi"
                    class="tab <?= $tab === 'informasi' ? 'active' : '' ?>"
                >
                    ▣ Informasi Akun
                </a>

                <a
                    href="pengaturan.php?tab=keamanan"
                    class="tab <?= $tab === 'keamanan' ? 'active' : '' ?>"
                >
                    ♙ Keamanan
                </a>

                <a
                    href="pengaturan.php?tab=notifikasi"
                    class="tab <?= $tab === 'notifikasi' ? 'active' : '' ?>"
                >
                    ♧ Notifikasi
                </a>

            </div>

            <?php if ($pesan !== ''): ?>

                <div class="pesan <?= aman($jenis_pesan) ?>">
                    <?= aman($pesan) ?>
                </div>

            <?php endif; ?>

            <!-- ==================================
                 TAB INFORMASI APLIKASI
            =================================== -->

            <?php if ($tab === 'informasi'): ?>

                <form
                    method="POST"
                    enctype="multipart/form-data"
                    action="pengaturan.php?tab=informasi"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= aman($_SESSION['csrf_pengaturan']) ?>"
                    >

                    <input
                        type="hidden"
                        name="aksi"
                        value="informasi"
                    >

                    <div class="information-grid">

                        <div class="information-box">

                            <h3>Informasi Aplikasi</h3>

                            <div class="form-group">

                                <label>Nama Aplikasi</label>

                                <input
                                    type="text"
                                    name="nama_aplikasi"
                                    class="form-control"
                                    value="<?= aman($aplikasi['nama_aplikasi']) ?>"
                                    maxlength="100"
                                    placeholder="Masukkan nama aplikasi"
                                    required
                                >

                            </div>

                            <div class="form-group">

                                <label>Deskripsi Aplikasi</label>

                                <textarea
                                    name="deskripsi"
                                    class="form-control"
                                    placeholder="Masukkan deskripsi aplikasi"
                                    required
                                ><?= aman($aplikasi['deskripsi']) ?></textarea>

                            </div>

                            <div class="form-group">

                                <label>Upload Logo Aplikasi</label>

                                <input
                                    type="file"
                                    name="logo_aplikasi"
                                    class="form-control"
                                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                >

                                <small>
                                    Format JPG, PNG, atau WEBP. Maksimal 2 MB.
                                    Kosongkan jika tidak ingin mengganti logo.
                                </small>

                            </div>

                            <div class="form-actions">

                                <button
                                    type="submit"
                                    class="btn btn-simpan"
                                >
                                    Simpan Perubahan
                                </button>

                                <button
                                    type="reset"
                                    class="btn btn-reset"
                                >
                                    Reset
                                </button>

                            </div>

                        </div>

                        <div class="information-box">

                            <h3>Preview Logo Aplikasi</h3>

                            <div class="logo-box">

                                <div class="logo-preview">

                                    <?php if (
                                        !empty($logo) &&
                                        is_file(__DIR__ . '/' . $logo)
                                    ): ?>

                                        <img
                                            src="<?= aman($logo) ?>"
                                            alt="Logo Aplikasi"
                                        >

                                    <?php else: ?>

                                        ▤

                                    <?php endif; ?>

                                </div>

                                <div class="logo-title">
                                    <?= aman($aplikasi['nama_aplikasi']) ?>
                                </div>

                                <div class="logo-description">
                                    <?= aman($aplikasi['deskripsi']) ?>
                                </div>

                            </div>

                            <div class="account-info">

                                <h3>Informasi</h3>

                                <p>
                                    Logo dan informasi aplikasi akan digunakan
                                    sebagai identitas sistem CV Builder ATS.
                                </p>

                            </div>

                        </div>

                    </div>

                </form>

            <?php endif; ?>

            <!-- ==================================
                 TAB KEAMANAN
            =================================== -->

            <?php if ($tab === 'keamanan'): ?>

                <div class="information-box">

                    <h3>Pengaturan Keamanan</h3>

                    <p style="font-size:12px;color:#8293aa;margin-bottom:20px;line-height:1.6;">
                        Gunakan bagian ini untuk mengganti kata sandi akun administrator.
                    </p>

                    <form
                        method="POST"
                        action="pengaturan.php?tab=keamanan"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= aman($_SESSION['csrf_pengaturan']) ?>"
                        >

                        <input
                            type="hidden"
                            name="aksi"
                            value="keamanan"
                        >

                        <div class="form-group">

                            <label>Kata Sandi Baru</label>

                            <input
                                type="password"
                                name="password_baru"
                                class="form-control"
                                minlength="8"
                                placeholder="Masukkan kata sandi baru"
                                autocomplete="new-password"
                                required
                            >

                            <small>
                                Kata sandi minimal 8 karakter.
                            </small>

                        </div>

                        <div class="form-group">

                            <label>Konfirmasi Kata Sandi Baru</label>

                            <input
                                type="password"
                                name="konfirmasi_password"
                                class="form-control"
                                minlength="8"
                                placeholder="Masukkan ulang kata sandi baru"
                                autocomplete="new-password"
                                required
                            >

                        </div>

                        <div class="form-actions">

                            <button
                                type="submit"
                                class="btn btn-simpan"
                            >
                                Simpan Kata Sandi
                            </button>

                            <button
                                type="reset"
                                class="btn btn-reset"
                            >
                                Reset
                            </button>

                        </div>

                    </form>

                </div>

                <div class="account-info">

                    <h3>Perlindungan Akun</h3>

                    <p>
                        Pastikan kata sandi yang digunakan minimal 8 karakter
                        dan tidak mudah ditebak. Perubahan kata sandi dilakukan
                        untuk akun administrator yang sedang login.
                    </p>

                </div>

            <?php endif; ?>

            <!-- ==================================
                 TAB NOTIFIKASI
            =================================== -->

            <?php if ($tab === 'notifikasi'): ?>

                <div class="information-box">

                    <h3>Pengaturan Notifikasi</h3>

                    <p style="font-size:12px;color:#8293aa;margin-bottom:15px;line-height:1.6;">
                        Atur jenis notifikasi yang ingin diaktifkan pada sistem.
                    </p>

                    <form
                        method="POST"
                        action="pengaturan.php?tab=notifikasi"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= aman($_SESSION['csrf_pengaturan']) ?>"
                        >

                        <input
                            type="hidden"
                            name="aksi"
                            value="notifikasi"
                        >

                        <div class="notification-item">

                            <div class="notification-text">

                                <strong>Notifikasi Pengguna Baru</strong>

                                <p>
                                    Pengaturan pemberitahuan ketika pengguna baru
                                    mendaftarkan akun.
                                </p>

                            </div>

                            <input
                                type="checkbox"
                                name="notifikasi_pengguna"
                                value="1"
                                <?= $notifikasi['notifikasi_pengguna'] ? 'checked' : '' ?>
                            >

                        </div>

                        <div class="notification-item">

                            <div class="notification-text">

                                <strong>Notifikasi CV Baru</strong>

                                <p>
                                    Pengaturan pemberitahuan ketika pengguna
                                    membuat CV baru.
                                </p>

                            </div>

                            <input
                                type="checkbox"
                                name="notifikasi_cv"
                                value="1"
                                <?= $notifikasi['notifikasi_cv'] ? 'checked' : '' ?>
                            >

                        </div>

                        <div class="notification-item">

                            <div class="notification-text">

                                <strong>Notifikasi Aktivitas Sistem</strong>

                                <p>
                                    Pengaturan pemberitahuan mengenai aktivitas
                                    dan perubahan pada sistem.
                                </p>

                            </div>

                            <input
                                type="checkbox"
                                name="notifikasi_sistem"
                                value="1"
                                <?= $notifikasi['notifikasi_sistem'] ? 'checked' : '' ?>
                            >

                        </div>

                        <div class="form-actions">

                            <button
                                type="submit"
                                class="btn btn-simpan"
                            >
                                Simpan Pengaturan
                            </button>

                            <button
                                type="reset"
                                class="btn btn-reset"
                            >
                                Reset
                            </button>

                        </div>

                    </form>

                </div>

                <div class="account-info">

                    <h3>Informasi Notifikasi</h3>

                    <p>
                        Pengaturan ini menyimpan pilihan jenis notifikasi
                        administrator. Pengiriman notifikasi otomatis melalui
                        email atau sistem pemberitahuan belum diaktifkan.
                    </p>

                </div>

            <?php endif; ?>

        </section>

        <!-- NAVIGASI HALAMAN -->

        <div class="page-navigation">

            <a href="data_cv.php" class="nav-button">
                ← Sebelumnya
            </a>

            <div class="nav-indicator">
                Halaman <strong>4</strong> / 4
            </div>

            <span
                class="nav-button"
                style="background:#e5ebf4;color:#a0aec0;"
            >
                Selanjutnya →
            </span>

        </div>

    </main>

</div>

</body>
</html>
