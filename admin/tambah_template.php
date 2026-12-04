
<?php
session_start();
include '../koneksi.php';

// Pemeriksaan hak akses admin
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role_id']) ||
    $_SESSION['role_id'] != 1
) {
    header("Location: ../auth/login.php");
    exit;
}

$pesan = "";
$jenis_pesan = "";

$nama = "";
$deskripsi = "";
$file_template = "";
$status = "aktif";

// Daftar desain PHP yang tersedia
$daftar_template = [
    'minimalist.php' => 'Minimalist ATS',
    'modern_blue.php' => 'Modern Blue',
    'elegant_green.php' => 'Elegant Green',
    'professional_navy.php' => 'Professional Navy',
    'creative_purple.php' => 'Creative Purple',
    'elegant_beige.php' => 'Elegant Beige',
    'modern_charcoal.php' => 'Modern Charcoal'
];

// Proses tambah template
if (isset($_POST['simpan'])) {

    $nama = trim($_POST['nama_template'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $file_template = trim($_POST['file_template'] ?? '');
    $status = $_POST['status'] ?? '';

    if ($nama === "" || $deskripsi === "" || $file_template === "") {

        $pesan = "Semua data wajib diisi.";
        $jenis_pesan = "error";

    } elseif (!array_key_exists($file_template, $daftar_template)) {

        $pesan = "Silakan pilih desain template yang tersedia.";
        $jenis_pesan = "error";

    } elseif (!in_array($status, ['aktif', 'tidak aktif'], true)) {

        $pesan = "Status template tidak valid.";
        $jenis_pesan = "error";

    } elseif (!is_file(__DIR__ . '/../templates/' . $file_template)) {

        $pesan = "File PHP tidak ditemukan di folder templates.";
        $jenis_pesan = "error";

    } elseif (
        !isset($_FILES['gambar_preview']) ||
        $_FILES['gambar_preview']['error'] !== UPLOAD_ERR_OK
    ) {

        $pesan = "Silakan pilih gambar preview template.";
        $jenis_pesan = "error";

    } else {

        // Memeriksa nama template
        $cek = mysqli_prepare(
            $conn,
            "SELECT template_id FROM template WHERE nama_template = ?"
        );

        mysqli_stmt_bind_param($cek, "s", $nama);
        mysqli_stmt_execute($cek);
        $hasilCek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasilCek) > 0) {

            $pesan = "Nama template sudah digunakan.";
            $jenis_pesan = "error";

        } else {

            $file = $_FILES['gambar_preview'];
            $ukuranMaksimal = 2 * 1024 * 1024;

            // Memeriksa tipe file sebenarnya
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $tipe = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $formatDiizinkan = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png'
            ];

            if (!isset($formatDiizinkan[$tipe])) {

                $pesan = "Gambar harus berformat JPG atau PNG.";
                $jenis_pesan = "error";

            } elseif ($file['size'] > $ukuranMaksimal) {

                $pesan = "Ukuran gambar maksimal 2 MB.";
                $jenis_pesan = "error";

            } else {

                $folder = __DIR__ . '/../assets/images/';

                if (!is_dir($folder)) {
                    mkdir($folder, 0775, true);
                }

                $ekstensi = $formatDiizinkan[$tipe];

                $namaGambar = 'template_' .
                    bin2hex(random_bytes(8)) . '.' . $ekstensi;

                $tujuan = $folder . $namaGambar;

                if (move_uploaded_file($file['tmp_name'], $tujuan)) {

                    $gambarPreview = 'assets/images/' . $namaGambar;

                    $sql = mysqli_prepare(
                        $conn,
                        "INSERT INTO template
                        (nama_template, deskripsi, file_template, gambar_preview, status)
                        VALUES (?, ?, ?, ?, ?)"
                    );

                    mysqli_stmt_bind_param(
                        $sql,
                        "sssss",
                        $nama,
                        $deskripsi,
                        $file_template,
                        $gambarPreview,
                        $status
                    );

                    if (mysqli_stmt_execute($sql)) {

                        header("Location: kelola_template.php?pesan=berhasil");
                        exit;

                    } else {

                        unlink($tujuan);

                        $pesan = "Gagal menyimpan template: " .
                            mysqli_error($conn);

                        $jenis_pesan = "error";
                    }

                    mysqli_stmt_close($sql);

                } else {

                    $pesan = "Gagal mengunggah gambar.";
                    $jenis_pesan = "error";
                }
            }
        }

        mysqli_stmt_close($cek);
    }
}

function aman($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Tambah Template - CV Builder ATS</title>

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
    margin-bottom: 27px;
    gap: 15px;
}

.page-title {
    font-size: 27px;
    color: #234b34;
    margin-bottom: 7px;
}

.page-subtitle {
    color: #84918a;
    font-size: 14px;
}

.admin-profile {
    display: flex;
    align-items: center;
    gap: 10px;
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

/* FORM */
.form-card {
    max-width: 850px;
    background: white;
    padding: 27px;
    border: 1px solid #e8ede9;
    border-radius: 14px;
    box-shadow: 0 3px 13px rgba(30, 60, 40, .035);
}

.form-card h2 {
    color: #294a35;
    margin-bottom: 8px;
    font-size: 21px;
}

.form-description {
    color: #84918a;
    margin-bottom: 25px;
    font-size: 13px;
}

.form-group {
    margin-bottom: 21px;
}

.form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 9px;
    color: #294a35;
    font-size: 14px;
}

.form-control {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce5df;
    border-radius: 8px;
    font-family: inherit;
    font-size: 13px;
    background: white;
}

.form-control:focus {
    outline: none;
    border-color: #398052;
}

textarea.form-control {
    min-height: 110px;
    resize: vertical;
}

small {
    display: block;
    color: #84918a;
    margin-top: 7px;
    font-size: 12px;
}

.pesan {
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 13px;
}

.pesan.error {
    background: #fee2e2;
    color: #b91c1c;
}

.petunjuk {
    background: #eaf5ed;
    color: #28623e;
    padding: 14px;
    border-radius: 8px;
    font-size: 13px;
    line-height: 1.7;
    margin-bottom: 22px;
}

/* PREVIEW GAMBAR */
.preview-container {
    margin-top: 14px;
    display: none;
}

.preview-container img {
    width: 190px;
    max-height: 260px;
    object-fit: contain;
    border: 1px solid #e0e8e2;
    border-radius: 8px;
    padding: 5px;
    background: #f8faf8;
}

.preview-container p {
    font-size: 12px;
    color: #28623e;
    margin-top: 7px;
}

/* TOMBOL */
.form-actions {
    display: flex;
    gap: 12px;
    margin-top: 27px;
    flex-wrap: wrap;
}

.btn {
    border: none;
    padding: 12px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    font-family: inherit;
}

.btn-simpan {
    background: #286b43;
    color: white;
}

.btn-kembali {
    background: #e9f0eb;
    color: #294a35;
}

.btn:hover {
    filter: brightness(.95);
}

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

    .form-card {
        padding: 20px;
    }
}
</style>
</head>

<body>

<div class="admin-layout">

    <!-- SIDEBAR -->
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

    <!-- KONTEN -->
    <main class="main-content">

        <header class="topbar">

            <div>
                <h1 class="page-title">Tambah Template</h1>
                <p class="page-subtitle">
                    Tambahkan desain template CV baru.
                </p>
            </div>

            <div class="admin-profile">
                <div class="admin-avatar">A</div>
                <div>
                    <strong>Administrator</strong><br>
                    <small>Admin</small>
                </div>
            </div>

        </header>

        <div class="form-card">

            <h2>Form Tambah Template CV</h2>

            <p class="form-description">
                Masukkan informasi template yang akan ditambahkan.
            </p>

            <div class="petunjuk">
                Pilih salah satu dari tujuh desain CV yang sudah tersedia.
                Pastikan gambar preview sesuai dengan desain yang dipilih.
            </div>

            <?php if ($pesan !== ""): ?>
                <div class="pesan <?= aman($jenis_pesan) ?>">
                    <?= aman($pesan) ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <div class="form-group">
                    <label>Nama Template</label>

                    <input
                        type="text"
                        name="nama_template"
                        class="form-control"
                        placeholder="Contoh: Professional Navy"
                        value="<?= aman($nama) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Deskripsi Template</label>

                    <textarea
                        name="deskripsi"
                        class="form-control"
                        placeholder="Masukkan deskripsi template CV"
                        required
                    ><?= aman($deskripsi) ?></textarea>
                </div>

                <div class="form-group">
                    <label>Pilih Desain Template</label>

                    <select
                        name="file_template"
                        class="form-control"
                        required
                    >
                        <option value="">-- Pilih Desain CV --</option>

                        <?php foreach ($daftar_template as $file => $label): ?>
                            <option
                                value="<?= aman($file) ?>"
                                <?= $file_template === $file ? 'selected' : '' ?>
                            >
                                <?= aman($label) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <small>
                        Pilih desain yang sudah tersedia di folder templates.
                    </small>
                </div>

                <div class="form-group">

                    <label>Gambar Preview Template</label>

                    <input
                        type="file"
                        name="gambar_preview"
                        id="gambar_preview"
                        class="form-control"
                        accept=".jpg,.jpeg,.png"
                        required
                    >

                    <small>
                        Format JPG atau PNG. Ukuran maksimal 2 MB.
                    </small>

                    <div class="preview-container" id="previewContainer">
                        <img id="previewGambar" src="" alt="Preview Template">
                        <p>Preview gambar yang dipilih</p>
                    </div>

                </div>

                <div class="form-group">
                    <label>Status Template</label>

                    <select name="status" class="form-control" required>
                        <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>
                            Aktif
                        </option>

                        <option value="tidak aktif" <?= $status === 'tidak aktif' ? 'selected' : '' ?>>
                            Tidak Aktif
                        </option>
                    </select>
                </div>

                <div class="form-actions">

                    <button
                        type="submit"
                        name="simpan"
                        class="btn btn-simpan">
                        Simpan Template
                    </button>

                    <a href="kelola_template.php" class="btn btn-kembali">
                        Kembali
                    </a>

                </div>

            </form>

        </div>

    </main>

</div>

<script>
// Menampilkan preview gambar sebelum disimpan
const inputGambar = document.getElementById('gambar_preview');
const previewContainer = document.getElementById('previewContainer');
const previewGambar = document.getElementById('previewGambar');

inputGambar.addEventListener('change', function() {

    const file = this.files[0];

    if (!file) {
        previewContainer.style.display = 'none';
        previewGambar.src = '';
        return;
    }

    const formatDiizinkan = ['image/jpeg', 'image/png'];

    if (!formatDiizinkan.includes(file.type)) {
        alert('Pilih gambar JPG atau PNG.');
        this.value = '';
        previewContainer.style.display = 'none';
        return;
    }

    if (file.size > 2 * 1024 * 1024) {
        alert('Ukuran gambar maksimal 2 MB.');
        this.value = '';
        previewContainer.style.display = 'none';
        return;
    }

    const reader = new FileReader();

    reader.onload = function(event) {
        previewGambar.src = event.target.result;
        previewContainer.style.display = 'block';
    };

    reader.readAsDataURL(file);
});
</script>

</body>
</html>
