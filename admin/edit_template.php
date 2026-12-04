
<?php
session_start();
require_once "../koneksi.php";

// ======================================
// PEMERIKSAAN HAK AKSES ADMIN
// ======================================

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role_id']) ||
    $_SESSION['role_id'] != 1
) {
    header("Location: ../auth/login.php");
    exit;
}

// ======================================
// MEMERIKSA ID TEMPLATE
// ======================================

if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    header("Location: kelola_template.php");
    exit;
}

$id = (int) $_GET['id'];

// ======================================
// FUNGSI KEAMANAN
// ======================================

function aman($data)
{
    return htmlspecialchars((string)($data ?? ''), ENT_QUOTES, 'UTF-8');
}

// ======================================
// MENGAMBIL DATA TEMPLATE
// ======================================

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM template WHERE template_id = ?"
);

if (!$stmt) {
    die("Gagal menyiapkan query: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$template = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$template) {
    die("Template tidak ditemukan.");
}

// ======================================
// DATA AWAL FORM
// ======================================

$error = "";

$nama = $template['nama_template'];
$deskripsi = $template['deskripsi'] ?? '';
$file_template = $template['file_template'];
$status = $template['status'] ?? 'aktif';
$gambar = $template['gambar_preview'] ?? '';

// ======================================
// PROSES SIMPAN PERUBAHAN
// ======================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama_template'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $file_template = trim($_POST['file_template'] ?? '');
    $status = trim($_POST['status'] ?? '');

    // ----------------------------------
    // VALIDASI NAMA TEMPLATE
    // ----------------------------------

    if ($nama === '') {
        $error = "Nama template wajib diisi.";
    }

    // ----------------------------------
    // VALIDASI DESKRIPSI
    // ----------------------------------

    elseif ($deskripsi === '') {
        $error = "Deskripsi template wajib diisi.";
    }

    // ----------------------------------
    // VALIDASI FILE PHP
    // ----------------------------------

    elseif (
        strtolower(pathinfo($file_template, PATHINFO_EXTENSION)) !== 'php' ||
        basename($file_template) !== $file_template
    ) {
        $error = "Nama file harus menggunakan ekstensi .php, contoh: minimalist.php.";
    }

    // ----------------------------------
    // VALIDASI STATUS
    // ----------------------------------

    elseif (!in_array($status, ['aktif', 'tidak aktif'], true)) {
        $error = "Status template tidak valid.";
    }

    // ----------------------------------
    // MEMERIKSA FILE DI FOLDER TEMPLATES
    // ----------------------------------

    elseif (!is_file(__DIR__ . "/../templates/" . $file_template)) {
        $error = "File PHP tidak ditemukan di folder templates. Periksa kembali nama file.";
    }

    else {

        // ======================================
        // PROSES UPLOAD GAMBAR
        // ======================================

        if (
            isset($_FILES['gambar_preview']) &&
            $_FILES['gambar_preview']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES['gambar_preview']['error'] !== UPLOAD_ERR_OK) {

                $error = "Gagal mengunggah gambar.";

            } else {

                $ukuran = $_FILES['gambar_preview']['size'];
                $tmp = $_FILES['gambar_preview']['tmp_name'];

                $tipe = mime_content_type($tmp);

                $tipe_valid = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png'
                ];

                if ($ukuran > 2 * 1024 * 1024) {

                    $error = "Ukuran gambar maksimal 2 MB.";

                } elseif (!isset($tipe_valid[$tipe])) {

                    $error = "Gambar harus berformat JPG atau PNG.";

                } else {

                    $folder = __DIR__ . "/../assets/images/";

                    if (!is_dir($folder)) {

                        $error = "Folder assets/images tidak ditemukan.";

                    } elseif (!is_writable($folder)) {

                        $error = "Folder assets/images tidak dapat ditulisi.";

                    } else {

                        $namaGambar = "template_" .
                            bin2hex(random_bytes(8)) . "." .
                            $tipe_valid[$tipe];

                        $tujuan = $folder . $namaGambar;

                        if (move_uploaded_file($tmp, $tujuan)) {

                            $gambar = "assets/images/" . $namaGambar;

                        } else {

                            $error = "Gambar gagal disimpan.";

                        }
                    }
                }
            }
        }

        // ======================================
        // UPDATE DATABASE
        // ======================================

        if ($error === '') {

            $update = mysqli_prepare(
                $conn,
                "UPDATE template
                 SET nama_template = ?,
                     deskripsi = ?,
                     file_template = ?,
                     gambar_preview = ?,
                     status = ?
                 WHERE template_id = ?"
            );

            if (!$update) {

                $error = "Query update gagal: " . mysqli_error($conn);

            } else {

                mysqli_stmt_bind_param(
                    $update,
                    "sssssi",
                    $nama,
                    $deskripsi,
                    $file_template,
                    $gambar,
                    $status,
                    $id
                );

                if (mysqli_stmt_execute($update)) {

                    mysqli_stmt_close($update);

                    header("Location: kelola_template.php?pesan=edit_berhasil");
                    exit;

                } else {

                    $error = "Gagal menyimpan perubahan: " .
                        mysqli_stmt_error($update);

                    mysqli_stmt_close($update);
                }
            }
        }
    }
}

// ======================================
// NAMA ADMIN
// ======================================

$namaAdmin = $_SESSION['nama'] ?? 'Administrator';

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Template - CV Builder ATS</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f5f7f6;
    color: #263b31;
}

.admin-layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */

.sidebar {
    width: 255px;
    min-width: 255px;
    background: #183d2b;
    color: white;
    padding: 28px 18px;
    display: flex;
    flex-direction: column;
}

.brand {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 0 10px 35px;
}

.brand-icon {
    width: 39px;
    height: 39px;
    border-radius: 11px;
    background: #d9f2df;
    color: #245b39;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
    font-weight: bold;
}

.brand h2 {
    font-size: 19px;
}

.menu-label {
    font-size: 10px;
    color: #a9c4b1;
    letter-spacing: 1.5px;
    padding: 0 12px;
    margin-bottom: 12px;
}

.sidebar a {
    display: flex;
    align-items: center;
    gap: 13px;
    color: #d5e5da;
    text-decoration: none;
    padding: 13px 14px;
    margin-bottom: 7px;
    border-radius: 9px;
    font-size: 14px;
}

.sidebar a:hover {
    background: rgba(255,255,255,.10);
    color: white;
}

.sidebar a.active {
    background: #d9f2df;
    color: #245b39;
    font-weight: 600;
}

.menu-icon {
    width: 20px;
    text-align: center;
    font-size: 17px;
}

.sidebar-bottom {
    margin-top: auto;
    padding-top: 25px;
}

.sidebar-bottom a {
    color: #f3c5c5;
}

/* KONTEN */

.main-content {
    flex: 1;
    min-width: 0;
    padding: 30px 35px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 27px;
}

.page-title h1 {
    font-size: 27px;
    color: #234b34;
    margin-bottom: 7px;
}

.page-title p {
    font-size: 14px;
    color: #84918a;
}

.admin-profile {
    display: flex;
    align-items: center;
    gap: 11px;
    background: white;
    padding: 9px 15px;
    border: 1px solid #e7ece8;
    border-radius: 12px;
}

.admin-avatar {
    width: 36px;
    height: 36px;
    background: #dff1e3;
    color: #28623e;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

.admin-info strong {
    display: block;
    font-size: 13px;
}

.admin-info small {
    color: #87948c;
    font-size: 11px;
}

/* FORM */

.edit-container {
    max-width: 850px;
    margin: 0 auto;
}

.edit-card {
    background: white;
    padding: 30px;
    border: 1px solid #e8ede9;
    border-radius: 14px;
    box-shadow: 0 3px 15px rgba(0,0,0,.04);
}

.edit-card h2 {
    color: #294a35;
    font-size: 21px;
    margin-bottom: 8px;
}

.edit-card > p {
    color: #84918a;
    font-size: 13px;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-weight: 600;
    font-size: 13px;
    margin-bottom: 8px;
    color: #294a35;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce5df;
    border-radius: 8px;
    font-size: 14px;
    font-family: inherit;
    outline: none;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    border-color: #398354;
    box-shadow: 0 0 0 3px rgba(57,131,84,.10);
}

.form-group textarea {
    min-height: 110px;
    resize: vertical;
}

.form-group small {
    display: block;
    color: #87948c;
    font-size: 11px;
    margin-top: 7px;
}

.gambar-lama {
    width: 180px;
    max-height: 230px;
    object-fit: contain;
    display: block;
    margin-top: 10px;
    padding: 5px;
    border: 1px solid #e1e8e2;
    border-radius: 8px;
    background: #f8faf8;
}

.gambar-tidak-ada {
    color: #89948d;
    font-size: 12px;
    margin-top: 8px;
}

.pesan-error {
    background: #fee2e2;
    color: #b42323;
    padding: 13px 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 13px;
    line-height: 1.6;
}

.edit-actions {
    display: flex;
    gap: 12px;
    margin-top: 28px;
    flex-wrap: wrap;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    border-radius: 8px;
    padding: 12px 20px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    font-family: inherit;
}

.btn-simpan {
    background: #286b43;
    color: white;
}

.btn-simpan:hover {
    background: #1d5233;
}

.btn-kembali {
    background: #e8f0ea;
    color: #28623e;
}

.btn-kembali:hover {
    background: #dce9df;
}

/* RESPONSIVE */

@media(max-width: 750px) {
    .admin-layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        min-width: 0;
        padding: 18px;
    }

    .brand {
        padding-bottom: 20px;
    }

    .sidebar a {
        display: inline-flex;
        margin: 3px;
        padding: 10px;
    }

    .menu-label,
    .sidebar-bottom {
        display: none;
    }

    .main-content {
        padding: 20px;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }
}

</style>

</head>

<body>

<div class="admin-layout">

    <aside class="sidebar">

        <div class="brand">
            <div class="brand-icon">CV</div>
            <h2>CV Builder ATS</h2>
        </div>

        <div class="menu-label">MENU UTAMA</div>

        <a href="dashboard.php">
            <span class="menu-icon">▦</span>
            Dashboard
        </a>

        <a href="kelola_pengguna.php">
            <span class="menu-icon">♙</span>
            Kelola Pengguna
        </a>

        <a href="kelola_template.php" class="active">
            <span class="menu-icon">▤</span>
            Kelola Template
        </a>

        <a href="data_cv.php">
            <span class="menu-icon">▧</span>
            Data CV
        </a>

        <a href="pengaturan.php">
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

    <main class="main-content">

        <header class="topbar">

            <div class="page-title">
                <h1>Edit Template</h1>
                <p>Perbarui informasi template CV.</p>
            </div>

            <div class="admin-profile">

                <div class="admin-avatar">
                    <?= aman(strtoupper(substr($namaAdmin, 0, 1))) ?>
                </div>

                <div class="admin-info">
                    <strong><?= aman($namaAdmin) ?></strong>
                    <small>Admin</small>
                </div>

            </div>

        </header>

        <div class="edit-container">

            <div class="edit-card">

                <h2>Edit Template CV</h2>

                <p>
                    Silakan ubah informasi template di bawah ini.
                </p>

                <?php if ($error !== ''): ?>
                    <div class="pesan-error">
                        <?= aman($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">

                    <div class="form-group">

                        <label>Nama Template</label>

                        <input
                            type="text"
                            name="nama_template"
                            maxlength="100"
                            value="<?= aman($nama) ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Deskripsi Template</label>

                        <textarea
                            name="deskripsi"
                            maxlength="255"
                            required
                        ><?= aman($deskripsi) ?></textarea>

                    </div>

                    <div class="form-group">

                        <label>Nama File PHP Template</label>

                        <input
                            type="text"
                            name="file_template"
                            value="<?= aman($file_template) ?>"
                            placeholder="contoh: minimalist.php"
                            required
                        >

                        <small>
                            Masukkan nama file yang tersedia di folder templates.
                            Contoh: minimalist.php atau modern_blue.php.
                        </small>

                    </div>

                    <div class="form-group">

                        <label>Gambar Preview Saat Ini</label>

                        <?php if (!empty($gambar)): ?>

                            <img
                                src="../<?= aman(ltrim($gambar, '/')) ?>"
                                class="gambar-lama"
                                alt="Preview template"
                            >

                        <?php else: ?>

                            <p class="gambar-tidak-ada">
                                Belum ada gambar preview tersimpan.
                            </p>

                        <?php endif; ?>

                    </div>

                    <div class="form-group">

                        <label>Ganti Gambar Preview (Opsional)</label>

                        <input
                            type="file"
                            name="gambar_preview"
                            accept=".jpg,.jpeg,.png"
                        >

                        <small>
                            Format JPG atau PNG, maksimal 2 MB.
                            Kosongkan jika tidak ingin mengganti gambar.
                        </small>

                    </div>

                    <div class="form-group">

                        <label>Status Template</label>

                        <select name="status" required>

                            <option
                                value="aktif"
                                <?= $status === 'aktif' ? 'selected' : '' ?>
                            >
                                Aktif
                            </option>

                            <option
                                value="tidak aktif"
                                <?= $status === 'tidak aktif' ? 'selected' : '' ?>
                            >
                                Tidak Aktif
                            </option>

                        </select>

                    </div>

                    <div class="edit-actions">

                        <button
                            type="submit"
                            class="btn btn-simpan"
                        >
                            Simpan Perubahan
                        </button>

                        <a
                            href="kelola_template.php"
                            class="btn btn-kembali"
                        >
                            Kembali
                        </a>

                    </div>

                </form>

            </div>

        </div>

    </main>

</div>

</body>
</html>
