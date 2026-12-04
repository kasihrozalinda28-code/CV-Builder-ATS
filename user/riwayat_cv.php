
<?php
session_start();
require_once '../koneksi.php';

// ==========================================
// PEMERIKSAAN HAK AKSES USER
// ==========================================
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role_id']) ||
    $_SESSION['role_id'] != 2
) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// ==========================================
// TOKEN KEAMANAN
// ==========================================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

// ==========================================
// FUNGSI AMAN
// ==========================================
function amanRiwayat($data)
{
    return htmlspecialchars((string)($data ?? ''), ENT_QUOTES, 'UTF-8');
}

// ==========================================
// AMBIL DATA PROFIL USER
// ==========================================
$stmtUser = mysqli_prepare(
    $conn,
    "SELECT nama, email, foto_profil
     FROM users
     WHERE user_id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmtUser, "i", $user_id);
mysqli_stmt_execute($stmtUser);

$data_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtUser));

mysqli_stmt_close($stmtUser);

$nama_user = $data_user['nama'] ?? 'Pengguna';
$email_user = $data_user['email'] ?? '';
$foto = $data_user['foto_profil'] ?? '';

$foto_path = "uploads/profil/" . rawurlencode($foto);

$foto_tersedia = (
    $foto !== '' &&
    is_file(__DIR__ . "/uploads/profil/" . basename($foto))
);

// ==========================================
// AMBIL DATA RIWAYAT CV
// ==========================================
$sql = "
    SELECT
        cv.cv_id,
        cv.judul_cv,
        cv.nama_lengkap,
        cv.tanggal_dibuat,
        cv.template_id,
        template.nama_template
    FROM cv
    LEFT JOIN template
        ON cv.template_id = template.template_id
    WHERE cv.user_id = ?
    ORDER BY cv.cv_id DESC
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$data_cv = [];

while ($row = mysqli_fetch_assoc($result)) {
    $data_cv[] = $row;
}

mysqli_stmt_close($stmt);

$total_cv = count($data_cv);

// ==========================================
// PESAN NOTIFIKASI
// ==========================================
$pesan = '';
$jenis_pesan = '';

if (isset($_GET['berhasil'])) {
    $pesan = 'CV berhasil disimpan.';
    $jenis_pesan = 'success';
} elseif (isset($_GET['berhasil_edit'])) {
    $pesan = 'CV berhasil diperbarui.';
    $jenis_pesan = 'success';
} elseif (isset($_GET['berhasil_hapus'])) {
    $pesan = 'CV berhasil dihapus.';
    $jenis_pesan = 'success';
} elseif (isset($_GET['berhasil_template'])) {
    $pesan = 'Template CV berhasil diganti.';
    $jenis_pesan = 'success';
} elseif (isset($_GET['gagal_hapus'])) {
    $pesan = 'CV gagal dihapus.';
    $jenis_pesan = 'error';
} elseif (isset($_GET['gagal'])) {
    $pesan = 'Terjadi kesalahan. Silakan coba kembali.';
    $jenis_pesan = 'error';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat CV - CV Builder ATS</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f1f5fb;
            color: #26364b;
        }

        a {
            text-decoration: none;
        }

        /* =================================
           HEADER
        ================================= */
        .top-header {
            height: 76px;
            background: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 5%;
            border-bottom: 1px solid #e8edf5;
            box-shadow: 0 2px 10px rgba(16, 45, 89, 0.04);
        }

        .header-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #102d59;
            font-size: 20px;
            font-weight: bold;
        }

        .brand-icon {
            width: 39px;
            height: 39px;
            background: #2465bd;
            color: white;
            border-radius: 11px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 20px;
        }

        .header-profile {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 7px 13px;
            background: #f7f9fd;
            border: 1px solid #edf1f7;
            border-radius: 30px;
        }

        .profile-avatar {
            width: 39px;
            height: 39px;
            min-width: 39px;
            border-radius: 50%;
            background: #dceaff;
            color: #0756b7;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: bold;
            overflow: hidden;
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-info {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .profile-name {
            font-size: 13px;
            font-weight: bold;
            color: #102d59;
        }

        .profile-role {
            font-size: 11px;
            color: #8995a8;
        }

        /* =================================
           MAIN CONTENT
        ================================= */
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 35px 30px 45px;
        }

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 22px;
            font-size: 12px;
            color: #8a97aa;
        }

        .breadcrumb a {
            color: #2465bd;
        }

        /* =================================
           JUDUL HALAMAN
        ================================= */
        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 27px;
        }

        .heading-text h1 {
            font-size: 27px;
            color: #102d59;
            margin-bottom: 9px;
        }

        .heading-text p {
            font-size: 14px;
            color: #8290a5;
            line-height: 1.6;
        }

        .new-cv-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: #2465bd;
            color: white;
            padding: 12px 19px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: bold;
            box-shadow: 0 4px 10px rgba(36, 101, 189, 0.18);
            transition: 0.2s;
        }

        .new-cv-button:hover {
            background: #174f9e;
            transform: translateY(-2px);
        }

        /* =================================
           SUMMARY CARD
        ================================= */
        .summary-card {
            position: relative;
            overflow: hidden;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(120deg, #102d59, #2465bd);
            border-radius: 15px;
            padding: 25px 30px;
            margin-bottom: 30px;
            color: white;
            box-shadow: 0 7px 20px rgba(16, 45, 89, 0.12);
        }

        .summary-card::after {
            content: "";
            position: absolute;
            width: 180px;
            height: 180px;
            border: 30px solid rgba(255,255,255,0.07);
            border-radius: 50%;
            right: 90px;
            top: -100px;
        }

        .summary-info {
            position: relative;
            z-index: 1;
        }

        .summary-info p {
            font-size: 13px;
            color: #d5e5ff;
            margin-bottom: 10px;
        }

        .summary-info h2 {
            font-size: 34px;
            margin-bottom: 7px;
        }

        .summary-info span {
            font-size: 12px;
            color: #d5e5ff;
        }

        .summary-icon {
            position: relative;
            z-index: 1;
            width: 65px;
            height: 65px;
            background: rgba(255,255,255,0.16);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 17px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 30px;
        }

        /* =================================
           NOTIFIKASI
        ================================= */
        .message {
            padding: 15px 18px;
            border-radius: 9px;
            margin-bottom: 22px;
            font-size: 13px;
        }

        .message.success {
            background: #e7f8ed;
            color: #18733b;
            border: 1px solid #c4ebd0;
        }

        .message.error {
            background: #fdecec;
            color: #b42318;
            border: 1px solid #f5c5c5;
        }

        /* =================================
           BAGIAN DAFTAR CV
        ================================= */
        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 19px;
        }

        .section-heading h2 {
            font-size: 18px;
            color: #102d59;
        }

        .section-heading span {
            font-size: 12px;
            color: #8995a8;
        }

        .cv-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        /* =================================
           CV CARD
        ================================= */
        .cv-card {
            background: white;
            border: 1px solid #e9eef6;
            border-radius: 13px;
            padding: 22px;
            box-shadow: 0 4px 14px rgba(16, 45, 89, 0.045);
            transition: 0.2s;
        }

        .cv-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 9px 22px rgba(16, 45, 89, 0.09);
            border-color: #cbdcf4;
        }

        .cv-card-top {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 20px;
        }

        .cv-document-icon {
            width: 53px;
            height: 58px;
            min-width: 53px;
            background: #eaf2ff;
            color: #2465bd;
            border-radius: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 27px;
        }

        .cv-title-area {
            flex: 1;
            min-width: 0;
        }

        .cv-title-area h3 {
            font-size: 16px;
            color: #102d59;
            margin: 3px 0 8px;
            overflow-wrap: anywhere;
        }

        .cv-title-area p {
            font-size: 12px;
            color: #8995a8;
        }

        .cv-status {
            display: inline-block;
            background: #e7f8ed;
            color: #21834a;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
            white-space: nowrap;
        }

        .cv-divider {
            height: 1px;
            background: #edf0f5;
            margin-bottom: 17px;
        }

        .cv-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 17px;
            margin-bottom: 21px;
        }

        .detail-item label {
            display: block;
            font-size: 11px;
            color: #98a3b3;
            margin-bottom: 7px;
        }

        .detail-item p {
            font-size: 12px;
            font-weight: bold;
            color: #34445b;
            overflow-wrap: anywhere;
        }

        .template-label {
            display: inline-block;
            background: #edf4ff;
            color: #2465bd;
            padding: 6px 9px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: bold;
        }

        /* =================================
           TOMBOL AKSI
        ================================= */
        .action-list {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }

        .action-button {
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            min-height: 36px;
            padding: 8px 7px;
            border-radius: 7px;
            border: none;
            cursor: pointer;
            font-family: Arial, sans-serif;
            font-size: 11px;
            font-weight: bold;
            color: white;
            transition: 0.2s;
        }

        .action-button:hover {
            opacity: 0.86;
            transform: translateY(-1px);
        }

        .btn-preview {
            background: #2465bd;
        }

        .btn-edit {
            background: #e09b24;
        }

        .btn-template {
            background: #159b83;
        }

        .btn-download {
            background: #52647c;
        }

        .btn-delete {
            background: #dc4444;
        }

        .delete-form {
            margin: 0;
            width: 100%;
        }

        /* =================================
           EMPTY STATE
        ================================= */
        .empty-history {
            background: white;
            border: 1px solid #e9eef6;
            border-radius: 14px;
            padding: 65px 20px;
            text-align: center;
            box-shadow: 0 4px 14px rgba(16, 45, 89, 0.04);
        }

        .empty-icon {
            width: 78px;
            height: 78px;
            background: #edf4ff;
            color: #2465bd;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 35px;
            margin: 0 auto 20px;
        }

        .empty-history h3 {
            font-size: 18px;
            color: #102d59;
            margin-bottom: 10px;
        }

        .empty-history p {
            color: #8995a8;
            font-size: 13px;
            margin-bottom: 23px;
        }

        /* =================================
           FOOTER
        ================================= */
        .page-footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e2e9f3;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: #52647c;
            font-size: 13px;
            font-weight: bold;
        }

        .back-button:hover {
            color: #2465bd;
        }

        .footer-text {
            font-size: 11px;
            color: #9aa5b5;
        }

        /* =================================
           RESPONSIVE
        ================================= */
        @media (max-width: 800px) {
            .cv-grid {
                grid-template-columns: 1fr;
            }

            .main-container {
                padding: 25px 20px 35px;
            }
        }

        @media (max-width: 520px) {
            .top-header {
                padding: 0 17px;
                height: 68px;
            }

            .header-brand {
                font-size: 16px;
            }

            .brand-icon {
                width: 34px;
                height: 34px;
                font-size: 17px;
            }

            .profile-info {
                display: none;
            }

            .main-container {
                padding: 22px 15px 30px;
            }

            .heading-text h1 {
                font-size: 23px;
            }

            .summary-card {
                padding: 21px;
            }

            .summary-info h2 {
                font-size: 29px;
            }

            .summary-icon {
                width: 52px;
                height: 52px;
                font-size: 24px;
            }

            .cv-card {
                padding: 17px;
            }

            .action-list {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .page-footer {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<!-- =================================
     HEADER ATAS
================================= -->
<header class="top-header">

    <div class="header-brand">
        <div class="brand-icon">▤</div>
        <span>CV Builder ATS</span>
    </div>

    <div class="header-profile">

        <div class="profile-avatar">
            <?php if ($foto_tersedia): ?>
                <img
                    src="<?= amanRiwayat($foto_path) ?>"
                    alt="Foto Profil"
                >
            <?php else: ?>
                <?= strtoupper(substr($nama_user, 0, 1)) ?>
            <?php endif; ?>
        </div>

        <div class="profile-info">
            <span class="profile-name">
                <?= amanRiwayat($nama_user) ?>
            </span>

            <span class="profile-role">
                Pengguna
            </span>
        </div>

    </div>

</header>

<!-- =================================
     KONTEN UTAMA
================================= -->
<main class="main-container">

    <div class="breadcrumb">
        <a href="dashboard.php">Dashboard</a>
        <span>›</span>
        <span>Riwayat CV</span>
    </div>

    <!-- JUDUL HALAMAN -->
    <div class="page-heading">

        <div class="heading-text">
            <h1>Riwayat CV Saya</h1>
            <p>
                Kelola dan lihat semua CV yang sudah kamu buat dan simpan.
            </p>
        </div>

        <a href="buat_cv.php" class="new-cv-button">
            <span>+</span>
            Buat CV Baru
        </a>

    </div>

    <!-- RINGKASAN -->
    <div class="summary-card">

        <div class="summary-info">
            <p>Total CV yang kamu miliki</p>
            <h2><?= $total_cv ?></h2>
            <span>
                Semua CV yang sudah dibuat tersimpan di sini.
            </span>
        </div>

        <div class="summary-icon">
            ▤
        </div>

    </div>

    <!-- NOTIFIKASI -->
    <?php if ($pesan !== ''): ?>
        <div class="message <?= amanRiwayat($jenis_pesan) ?>">
            <?= amanRiwayat($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- JUDUL DAFTAR -->
    <div class="section-heading">
        <h2>Daftar CV</h2>
        <span><?= $total_cv ?> CV tersimpan</span>
    </div>

    <!-- =================================
         DAFTAR KARTU CV
    ================================== -->
    <?php if ($total_cv > 0): ?>

        <div class="cv-grid">

            <?php foreach ($data_cv as $cv): ?>

                <div class="cv-card">

                    <div class="cv-card-top">

                        <div class="cv-document-icon">
                            ▤
                        </div>

                        <div class="cv-title-area">

                            <h3>
                                <?= amanRiwayat($cv['judul_cv']) ?>
                            </h3>

                            <p>
                                Dibuat:
                                <?= !empty($cv['tanggal_dibuat'])
                                    ? date(
                                        'd M Y',
                                        strtotime($cv['tanggal_dibuat'])
                                    )
                                    : '-' ?>
                            </p>

                        </div>

                        <span class="cv-status">
                            Tersimpan
                        </span>

                    </div>

                    <div class="cv-divider"></div>

                    <div class="cv-details">

                        <div class="detail-item">
                            <label>Nama Lengkap</label>
                            <p>
                                <?= amanRiwayat($cv['nama_lengkap']) ?>
                            </p>
                        </div>

                        <div class="detail-item">
                            <label>Template CV</label>
                            <span class="template-label">
                                <?= amanRiwayat(
                                    $cv['nama_template'] ?? 'Tidak tersedia'
                                ) ?>
                            </span>
                        </div>

                    </div>

                    <!-- TOMBOL AKSI -->
                    <div class="action-list">

                        <a
                            href="preview_cv.php?id=<?= (int)$cv['cv_id'] ?>"
                            class="action-button btn-preview"
                        >
                            Preview
                        </a>

                        <a
                            href="edit_cv.php?id=<?= (int)$cv['cv_id'] ?>"
                            class="action-button btn-edit"
                        >
                            Edit CV
                        </a>

                        <a
                            href="ganti_template.php?id=<?= (int)$cv['cv_id'] ?>"
                            class="action-button btn-template"
                        >
                            Ganti Template
                        </a>

                        <a
                            href="preview_cv.php?id=<?= (int)$cv['cv_id'] ?>&download=1"
                            class="action-button btn-download"
                        >
                            Unduh PDF
                        </a>

                        <form
                            action="hapus_cv.php"
                            method="POST"
                            class="delete-form"
                            onsubmit="return confirm('Apakah kamu yakin ingin menghapus CV ini?');"
                        >

                            <input
                                type="hidden"
                                name="cv_id"
                                value="<?= (int)$cv['cv_id'] ?>"
                            >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= amanRiwayat($csrf_token) ?>"
                            >

                            <button
                                type="submit"
                                class="action-button btn-delete"
                                style="width:100%;"
                            >
                                Hapus
                            </button>

                        </form>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <!-- TAMPILAN JIKA BELUM ADA CV -->
        <div class="empty-history">

            <div class="empty-icon">
                ▤
            </div>

            <h3>Belum Ada CV</h3>

            <p>
                Kamu belum memiliki CV yang tersimpan.
                Mulai buat CV pertamamu sekarang.
            </p>

            <a href="buat_cv.php" class="new-cv-button">
                + Buat CV Sekarang
            </a>

        </div>

    <?php endif; ?>

    <!-- FOOTER -->
    <div class="page-footer">

        <a href="dashboard.php" class="back-button">
            ← Kembali ke Dashboard
        </a>

        <span class="footer-text">
            CV Builder ATS © <?= date('Y') ?>
        </span>

    </div>

</main>

</body>
</html>
