
<?php
session_start();
include '../koneksi.php';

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
// FUNGSI KEAMANAN OUTPUT
// ======================================
function amanPengguna($nilai) {
    return htmlspecialchars(
        (string)($nilai ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// ======================================
// JUDUL HEADER
// ======================================
$judulHalaman = 'Kelola Pengguna';
$deskripsiHalaman = 'Lihat dan pantau data pengguna CV Builder ATS';

// ======================================
// PENCARIAN PENGGUNA
// ======================================
$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {

    $stmt = mysqli_prepare($conn, "
        SELECT *
        FROM users
        WHERE role_id = 2
        AND (nama LIKE ? OR email LIKE ?)
        ORDER BY user_id DESC
    ");

    if (!$stmt) {
        die("Gagal menyiapkan pencarian: " . mysqli_error($conn));
    }

    $kataCari = "%" . $cari . "%";

    mysqli_stmt_bind_param(
        $stmt,
        "ss",
        $kataCari,
        $kataCari
    );

    mysqli_stmt_execute($stmt);
    $query = mysqli_stmt_get_result($stmt);

} else {

    $query = mysqli_query($conn, "
        SELECT *
        FROM users
        WHERE role_id = 2
        ORDER BY user_id DESC
    ");

    if (!$query) {
        die("Gagal mengambil data pengguna: " . mysqli_error($conn));
    }
}

// ======================================
// MENGHITUNG TOTAL PENGGUNA
// ======================================
$totalQuery = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM users
    WHERE role_id = 2
");

$totalPengguna = 0;

if ($totalQuery) {
    $totalData = mysqli_fetch_assoc($totalQuery);
    $totalPengguna = (int)($totalData['total'] ?? 0);
}

// ======================================
// MENENTUKAN KOLOM TANGGAL
// ======================================
$kolomTanggal = null;

$pilihanTanggal = [
    'tanggal_daftar',
    'created_at',
    'tanggal_dibuat'
];

$kolomQuery = mysqli_query($conn, "SHOW COLUMNS FROM users");

if ($kolomQuery) {

    $namaKolom = [];

    while ($kolom = mysqli_fetch_assoc($kolomQuery)) {
        $namaKolom[] = $kolom['Field'];
    }

    foreach ($pilihanTanggal as $pilihan) {

        if (in_array($pilihan, $namaKolom, true)) {
            $kolomTanggal = $pilihan;
            break;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Kelola Pengguna - CV Builder ATS</title>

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

/* ======================================
   SIDEBAR
====================================== */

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

/* ======================================
   KONTEN UTAMA
====================================== */

.main-content {
    flex: 1;
    min-width: 0;
    padding: 25px 30px;
}

/* ======================================
   STATISTIK
====================================== */

.summary-card {
    background: white;
    border: 1px solid #dce6f5;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 22px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 3px 12px rgba(35,65,110,.04);
}

.summary-icon {
    width: 48px;
    height: 48px;
    background: #e8f0ff;
    color: #2465bd;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
}

.summary-info p {
    color: #8293aa;
    font-size: 12px;
    margin-bottom: 5px;
}

.summary-info h2 {
    color: #17365f;
    font-size: 23px;
}

/* ======================================
   CARD TABEL
====================================== */

.content-card {
    background: white;
    border: 1px solid #dce6f5;
    border-radius: 13px;
    padding: 23px;
    box-shadow: 0 3px 12px rgba(35,65,110,.045);
}

.card-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.card-heading h2 {
    color: #1c3d6b;
    font-size: 17px;
    margin-bottom: 5px;
}

.card-heading p {
    color: #8293aa;
    font-size: 12px;
}

/* ======================================
   PENCARIAN
====================================== */

.search-form {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.search-input {
    width: 250px;
    max-width: 100%;
    padding: 10px 12px;
    border: 1px solid #dce6f5;
    border-radius: 7px;
    font-family: inherit;
    font-size: 12px;
    outline: none;
}

.search-input:focus {
    border-color: #3478d0;
}

.search-button {
    padding: 10px 16px;
    background: #2465bd;
    color: white;
    border: none;
    border-radius: 7px;
    font-family: inherit;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.search-button:hover {
    background: #174c96;
}

.reset-search {
    padding: 10px 13px;
    background: #edf2fa;
    color: #31527e;
    border-radius: 7px;
    text-decoration: none;
    font-size: 12px;
}

/* ======================================
   TABEL
====================================== */

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

thead {
    background: #f1f5fc;
}

th {
    color: #526985;
    font-size: 11px;
    font-weight: 600;
    text-align: left;
    padding: 14px 13px;
    border-bottom: 1px solid #dce6f5;
    white-space: nowrap;
}

td {
    padding: 14px 13px;
    border-bottom: 1px solid #edf1f7;
    color: #536983;
    font-size: 12px;
}

tbody tr:hover {
    background: #f9fbff;
}

tbody tr:last-child td {
    border-bottom: none;
}

.user-name {
    color: #25466f;
    font-weight: 600;
}

.user-id {
    color: #8293aa;
    font-size: 11px;
}

/* ======================================
   STATUS
====================================== */

.status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    background: #e2f7e9;
    color: #176b35;
    font-size: 10px;
    font-weight: 600;
}

/* ======================================
   DETAIL
====================================== */

.btn-detail {
    display: inline-block;
    padding: 7px 12px;
    background: #e8f0ff;
    color: #2465bd;
    border-radius: 6px;
    text-decoration: none;
    font-size: 11px;
    font-weight: 600;
    transition: .2s;
}

.btn-detail:hover {
    background: #d5e4fc;
}

/* ======================================
   DATA KOSONG
====================================== */

.empty-data {
    text-align: center;
    padding: 35px 15px;
    color: #8293aa;
    font-size: 13px;
}

.empty-icon {
    font-size: 32px;
    margin-bottom: 10px;
}

/* ======================================
   KETERANGAN
====================================== */

.table-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-top: 18px;
    padding-top: 15px;
    border-top: 1px solid #edf1f7;
    color: #8293aa;
    font-size: 11px;
    flex-wrap: wrap;
}

/* ======================================
   NAVIGASI HALAMAN
====================================== */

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

/* ======================================
   RESPONSIVE
====================================== */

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

    .content-card {
        padding: 16px;
    }

    .card-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .search-form {
        width: 100%;
    }

    .search-input {
        flex: 1;
        width: auto;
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
    ====================================== -->

    <aside class="sidebar">

        <div class="brand">

            <div class="brand-icon">▤</div>

            <h2>CV Builder ATS</h2>

        </div>

        <div class="menu-label">MENU UTAMA</div>

        <a href="dashboard.php">

            <span class="menu-icon">⌂</span>

            Dashboard

        </a>

        <a href="kelola_pengguna.php" class="active">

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


    <!-- ======================================
         KONTEN UTAMA
    ====================================== -->

    <main class="main-content">

        <!-- HEADER ADMIN DARI FILE TERPISAH -->
        <?php include 'header.php'; ?>


        <!-- ======================================
             JUMLAH PENGGUNA
        ====================================== -->

        <section class="summary-card">

            <div class="summary-icon">
                ♙
            </div>

            <div class="summary-info">

                <p>Total Pengguna Terdaftar</p>

                <h2>
                    <?= number_format($totalPengguna, 0, ',', '.') ?>
                </h2>

            </div>

        </section>


        <!-- ======================================
             DAFTAR PENGGUNA
        ====================================== -->

        <section class="content-card">

            <div class="card-heading">

                <div>

                    <h2>Daftar Pengguna</h2>

                    <p>
                        Informasi akun pengguna yang telah melakukan registrasi.
                    </p>

                </div>

                <!-- FORM PENCARIAN -->

                <form method="GET" action="" class="search-form">

                    <input
                        type="text"
                        name="cari"
                        class="search-input"
                        placeholder="Cari nama atau email..."
                        value="<?= amanPengguna($cari) ?>"
                    >

                    <button type="submit" class="search-button">
                        Cari
                    </button>

                    <?php if ($cari !== ''): ?>

                        <a href="kelola_pengguna.php" class="reset-search">
                            Reset
                        </a>

                    <?php endif; ?>

                </form>

            </div>


            <!-- TABEL PENGGUNA -->

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>No.</th>
                            <th>ID Pengguna</th>
                            <th>Nama Lengkap</th>
                            <th>Email</th>

                            <?php if ($kolomTanggal !== null): ?>
                                <th>Tanggal Daftar</th>
                            <?php endif; ?>

                            <th>Status</th>
                            <th>Aksi</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php
                    $nomor = 1;
                    $jumlahDitampilkan = 0;
                    ?>

                    <?php if ($query && mysqli_num_rows($query) > 0): ?>

                        <?php while ($pengguna = mysqli_fetch_assoc($query)): ?>

                            <?php

                            $jumlahDitampilkan++;

                            $tanggalTampil = '-';

                            if (
                                $kolomTanggal !== null &&
                                !empty($pengguna[$kolomTanggal])
                            ) {

                                $timestamp = strtotime(
                                    $pengguna[$kolomTanggal]
                                );

                                if ($timestamp !== false) {
                                    $tanggalTampil = date(
                                        'd/m/Y',
                                        $timestamp
                                    );
                                }
                            }

                            $statusPengguna = 'Aktif';

                            if (
                                isset($pengguna['status']) &&
                                $pengguna['status'] !== ''
                            ) {

                                $statusPengguna = ucfirst(
                                    strtolower($pengguna['status'])
                                );

                            }

                            ?>

                            <tr>

                                <td>
                                    <?= $nomor++ ?>
                                </td>

                                <td>

                                    <span class="user-id">
                                        #<?= amanPengguna($pengguna['user_id']) ?>
                                    </span>

                                </td>

                                <td>

                                    <span class="user-name">
                                        <?= amanPengguna($pengguna['nama']) ?>
                                    </span>

                                </td>

                                <td>
                                    <?= amanPengguna($pengguna['email']) ?>
                                </td>

                                <?php if ($kolomTanggal !== null): ?>

                                    <td>
                                        <?= amanPengguna($tanggalTampil) ?>
                                    </td>

                                <?php endif; ?>

                                <td>

                                    <span class="status">
                                        <?= amanPengguna($statusPengguna) ?>
                                    </span>

                                </td>

                                <td>

                                    <a
                                        href="detail_pengguna.php?id=<?= (int)$pengguna['user_id'] ?>"
                                        class="btn-detail"
                                    >
                                        Detail
                                    </a>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td
                                colspan="<?= $kolomTanggal !== null ? 7 : 6 ?>"
                                class="empty-data"
                            >

                                <div class="empty-icon">♙</div>

                                <?php if ($cari !== ''): ?>

                                    Tidak ada pengguna yang sesuai dengan pencarian.

                                <?php else: ?>

                                    Belum ada pengguna yang terdaftar.

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>


            <!-- INFORMASI TABEL -->

            <div class="table-footer">

                <span>
                    Menampilkan <?= $jumlahDitampilkan ?> data pengguna
                </span>

                <span>
                    Data pengguna hanya dapat dilihat oleh Administrator.
                </span>

            </div>

        </section>


        <!-- ======================================
             NAVIGASI MENU
        ====================================== -->

        <div class="page-navigation">

            <a href="dashboard.php" class="nav-button">
                ← Sebelumnya
            </a>

            <div class="nav-indicator">
                Halaman <strong>1</strong> / 4
            </div>

            <a href="kelola_template.php" class="nav-button">
                Selanjutnya →
            </a>

        </div>

    </main>

</div>

</body>

</html>

<?php

if (isset($stmt) && $stmt instanceof mysqli_stmt) {
    mysqli_stmt_close($stmt);
}

?>
