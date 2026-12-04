
<?php
session_start();
include '../koneksi.php';

// ======================================
// CEK LOGIN ADMIN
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
// FUNGSI BANTU
// ======================================

function hitungDataDashboard($conn, $sql) {
    $hasil = mysqli_query($conn, $sql);

    if (!$hasil) {
        return 0;
    }

    $data = mysqli_fetch_assoc($hasil);
    return (int)($data['total'] ?? 0);
}

function aman($nilai) {
    return htmlspecialchars(
        (string)($nilai ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// ======================================
// STATISTIK DASHBOARD
// ======================================

// Total pengguna
$total_user = hitungDataDashboard(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role_id = 2"
);

// Total CV
$total_cv = hitungDataDashboard(
    $conn,
    "SELECT COUNT(*) AS total
     FROM cv"
);

// Total template aktif
$total_template = hitungDataDashboard(
    $conn,
    "SELECT COUNT(*) AS total
     FROM template
     WHERE status = 'aktif'"
);

// Total download CV
$total_download = hitungDataDashboard(
    $conn,
    "SELECT COUNT(*) AS total
     FROM download_cv"
);

// ======================================
// DATA GRAFIK CV PER BULAN
// ======================================

$bulan_nama = [
    'Jan', 'Feb', 'Mar', 'Apr',
    'Mei', 'Jun', 'Jul', 'Agu',
    'Sep', 'Okt', 'Nov', 'Des'
];

$jumlah_bulan = array_fill(0, 12, 0);

$statistik = mysqli_query($conn, "
    SELECT
        MONTH(tanggal_dibuat) AS bulan,
        COUNT(*) AS total
    FROM cv
    WHERE YEAR(tanggal_dibuat) = YEAR(CURDATE())
    GROUP BY MONTH(tanggal_dibuat)
    ORDER BY bulan
");

if ($statistik) {
    while ($baris = mysqli_fetch_assoc($statistik)) {
        $index = (int)$baris['bulan'] - 1;

        if ($index >= 0 && $index < 12) {
            $jumlah_bulan[$index] = (int)$baris['total'];
        }
    }
}

// ======================================
// AKTIVITAS TERBARU
// ======================================

$aktivitas = mysqli_query($conn, "
    SELECT
        cv.cv_id,
        cv.nama_lengkap,
        cv.judul_cv,
        cv.tanggal_dibuat,
        users.nama AS nama_pengguna
    FROM cv
    INNER JOIN users
        ON cv.user_id = users.user_id
    ORDER BY cv.cv_id DESC
    LIMIT 4
");

// ======================================
// CV TERBARU
// ======================================

$cv_terbaru = mysqli_query($conn, "
    SELECT
        cv.cv_id,
        cv.judul_cv,
        cv.nama_lengkap,
        cv.tanggal_dibuat,
        users.nama AS nama_pengguna,
        template.nama_template
    FROM cv
    INNER JOIN users
        ON cv.user_id = users.user_id
    INNER JOIN template
        ON cv.template_id = template.template_id
    ORDER BY cv.cv_id DESC
    LIMIT 5
");

// ======================================
// NAMA ADMIN
// ======================================

$nama_admin = $_SESSION['nama'] ?? 'Administrator';

// ======================================
// MENGAMBIL LOGO APLIKASI
// ======================================

$logoAplikasi = '';

$queryLogo = mysqli_query($conn, "
    SELECT logo_aplikasi
    FROM pengaturan_aplikasi
    WHERE id = 1
    LIMIT 1
");

if ($queryLogo && mysqli_num_rows($queryLogo) > 0) {
    $dataLogo = mysqli_fetch_assoc($queryLogo);
    $logoAplikasi = $dataLogo['logo_aplikasi'] ?? '';
}

// Memastikan file logo benar-benar tersedia
$logoTersedia = (
    !empty($logoAplikasi) &&
    is_file(__DIR__ . '/' . $logoAplikasi)
);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin - CV Builder ATS</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

    <link rel="stylesheet"
          href="../assets/css/admin.css">

    <link rel="preconnect"
          href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>

/* ======================================
   LAYOUT DASHBOARD ADMIN
====================================== */

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f3f6fd;
    font-family: 'Inter', Arial, sans-serif;
    color: #10244a;
}

.admin-sidebar {
    width: 230px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: linear-gradient(
        180deg,
        #092b58,
        #102f5b
    );
    color: white;
    padding: 20px 14px;
    display: flex;
    flex-direction: column;
    z-index: 100;
}

.admin-logo {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 8px 28px;
    font-size: 16px;
    font-weight: 800;
}

.admin-logo-icon {
    font-size: 27px;
}

.admin-menu {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.admin-menu a {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 12px 13px;
    border-radius: 8px;
    color: #e4edfb;
    text-decoration: none;
    font-size: 12px;
    font-weight: 500;
    transition: 0.2s;
}

.admin-menu a:hover,
.admin-menu a.active {
    background: #1459df;
    color: white;
}

.admin-menu-icon {
    width: 19px;
    font-size: 16px;
    text-align: center;
}

.admin-logout {
    margin-top: auto;
    padding-top: 18px;
    border-top: 1px solid rgba(255,255,255,0.15);
}

.admin-logout a {
    display: block;
    padding: 12px;
    color: white;
    text-decoration: none;
    font-size: 12px;
}

/* ======================================
   MAIN CONTENT
====================================== */

.admin-main {
    margin-left: 230px;
    padding: 25px 28px;
    min-height: 100vh;
}

.admin-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 25px;
}

.admin-heading h1 {
    font-size: 25px;
    font-weight: 800;
    margin: 0 0 6px;
    color: #10244a;
}

.admin-heading p {
    font-size: 12px;
    color: #71809b;
    margin: 0;
}

/* ======================================
   PROFIL ADMIN DAN LOGO
====================================== */

.admin-profile {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 12px;
    font-weight: 600;
}

.admin-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #eaf1ff;
    color: #2465bd;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    font-weight: 800;
    overflow: hidden;
    flex-shrink: 0;
}

.admin-avatar img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

/* ======================================
   IKON NOTIFIKASI
====================================== */

.admin-notification {
    font-size: 19px;
    text-decoration: none;
    color: #10244a;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* ======================================
   STATISTIK
====================================== */

.admin-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 14px;
    margin-bottom: 20px;
}

.admin-stat-card {
    background: white;
    border: 1px solid #e0e8f6;
    border-radius: 11px;
    padding: 17px;
    box-shadow: 0 3px 12px rgba(25,65,130,0.05);
    min-height: 105px;
}

.admin-stat-top {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 9px;
}

.admin-stat-icon {
    width: 35px;
    height: 35px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
}

.icon-blue {
    background: #e5efff;
    color: #2875f5;
}

.icon-green {
    background: #e1f7ed;
    color: #34ae82;
}

.icon-purple {
    background: #f0eaff;
    color: #9364e8;
}

.icon-orange {
    background: #fff0e4;
    color: #f18b39;
}

.admin-stat-label {
    font-size: 11px;
    color: #536582;
}

.admin-stat-number {
    font-size: 25px;
    font-weight: 800;
    color: #0b2049;
    margin-left: 45px;
}

/* ======================================
   PANEL GRAFIK DAN AKTIVITAS
====================================== */

.admin-content-grid {
    display: grid;
    grid-template-columns: 1.65fr 1fr;
    gap: 15px;
    margin-bottom: 20px;
}

.admin-panel {
    background: white;
    border: 1px solid #e0e8f6;
    border-radius: 11px;
    padding: 17px;
    box-shadow: 0 3px 12px rgba(25,65,130,0.05);
}

.admin-panel-title {
    font-size: 14px;
    font-weight: 800;
    margin: 0 0 17px;
    color: #10244a;
}

.admin-chart-wrapper {
    height: 220px;
    position: relative;
}

/* ======================================
   AKTIVITAS TERBARU
====================================== */

.activity-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 11px 0;
    border-bottom: 1px solid #edf1f8;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-avatar {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    background: #e5efff;
    color: #2875f5;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 16px;
}

.activity-info {
    flex: 1;
    min-width: 0;
}

.activity-name {
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 4px;
}

.activity-desc {
    font-size: 10px;
    color: #71809b;
}

.activity-date {
    font-size: 9px;
    color: #71809b;
    white-space: nowrap;
}

/* ======================================
   TABEL CV TERBARU
====================================== */

.admin-table-panel {
    background: white;
    border: 1px solid #e0e8f6;
    border-radius: 11px;
    padding: 17px;
    box-shadow: 0 3px 12px rgba(25,65,130,0.05);
}

.admin-table-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 15px;
}

.admin-table-header h2 {
    font-size: 14px;
    font-weight: 800;
    margin: 0;
}

.admin-view-all {
    color: #1459df;
    text-decoration: none;
    font-size: 11px;
    font-weight: 700;
}

.admin-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.admin-table {
    width: 100%;
    border-collapse: collapse;
}

.admin-table th {
    background: #edf3ff;
    color: #142b55;
    padding: 12px;
    font-size: 11px;
    text-align: left;
    border: 1px solid #dce5f5;
}

.admin-table td {
    padding: 12px;
    font-size: 11px;
    border: 1px solid #e2e9f5;
    color: #263b60;
}

.admin-table tr:hover td {
    background: #f8faff;
}

.admin-empty {
    text-align: center;
    padding: 25px !important;
    color: #71809b !important;
}

/* ======================================
   NAVIGASI ANTAR HALAMAN
====================================== */

.page-navigation {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-top: 22px;
    padding: 15px 18px;
    background: white;
    border: 1px solid #dce6f5;
    border-radius: 10px;
}

.nav-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 16px;
    background: #2465bd;
    color: white;
    text-decoration: none;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    transition: 0.2s;
}

.nav-button:hover {
    background: #174c96;
}

.nav-button.disabled {
    background: #e5ebf4;
    color: #a0aec0;
    cursor: not-allowed;
}

.nav-indicator {
    color: #617895;
    font-size: 12px;
    font-weight: 600;
}

/* ======================================
   RESPONSIVE
====================================== */

@media (max-width: 1050px) {
    .admin-stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .admin-content-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 700px) {
    .admin-sidebar {
        width: 190px;
    }

    .admin-main {
        margin-left: 190px;
        padding: 15px;
    }

    .admin-heading h1 {
        font-size: 20px;
    }

    .admin-stats {
        grid-template-columns: 1fr;
    }

    .admin-topbar {
        align-items: flex-start;
        gap: 12px;
    }
}

@media (max-width: 500px) {
    .page-navigation {
        padding: 12px;
    }

    .nav-button {
        padding: 9px 11px;
        font-size: 10px;
    }

    .nav-indicator {
        font-size: 10px;
    }
}

    </style>

</head>

<body>

<!-- ======================================
     SIDEBAR
====================================== -->

<aside class="admin-sidebar">

    <div class="admin-logo">
        <span class="admin-logo-icon">📄</span>
        <span>CV Builder ATS</span>
    </div>

    <nav class="admin-menu">

        <a href="dashboard.php" class="active">
            <span class="admin-menu-icon">🏠</span>
            Dashboard
        </a>

        <a href="kelola_pengguna.php">
            <span class="admin-menu-icon">👥</span>
            Kelola Pengguna
        </a>

        <a href="kelola_template.php">
            <span class="admin-menu-icon">📄</span>
            Kelola Template
        </a>

        <a href="data_cv.php">
            <span class="admin-menu-icon">📋</span>
            Data CV
        </a>

        <a href="pengaturan.php">
            <span class="admin-menu-icon">⚙️</span>
            Pengaturan
        </a>

    </nav>

    <div class="admin-logout">
        <a href="../auth/logout.php">
            ⇥ &nbsp; Logout
        </a>
    </div>

</aside>


<!-- ======================================
     MAIN CONTENT
====================================== -->

<main class="admin-main">

    <!-- HEADER -->

    <header class="admin-topbar">

        <div class="admin-heading">

            <h1>Dashboard Admin</h1>

            <p>Ringkasan informasi sistem</p>

        </div>

        <div class="admin-profile">

            <a href="notifikasi.php"
               class="admin-notification"
               title="Notifikasi">🔔</a>

            <div class="admin-avatar">

                <?php if ($logoTersedia): ?>

                    <img
                        src="<?php echo aman($logoAplikasi); ?>"
                        alt="Logo Aplikasi">

                <?php else: ?>

                    A

                <?php endif; ?>

            </div>

            <span><?php echo aman($nama_admin); ?>⌄</span>

        </div>

    </header>


    <!-- ======================================
         KARTU STATISTIK
    ====================================== -->

    <section class="admin-stats">

        <!-- TOTAL PENGGUNA -->

        <div class="admin-stat-card">

            <div class="admin-stat-top">

                <div class="admin-stat-icon icon-blue">
                    👥
                </div>

                <span class="admin-stat-label">
                    Total Pengguna
                </span>

            </div>

            <div class="admin-stat-number">
                <?php echo number_format($total_user, 0, ',', '.'); ?>
            </div>

        </div>


        <!-- TOTAL CV -->

        <div class="admin-stat-card">

            <div class="admin-stat-top">

                <div class="admin-stat-icon icon-green">
                    📄
                </div>

                <span class="admin-stat-label">
                    Total CV Dibuat
                </span>

            </div>

            <div class="admin-stat-number">
                <?php echo number_format($total_cv, 0, ',', '.'); ?>
            </div>

        </div>


        <!-- TEMPLATE AKTIF -->

        <div class="admin-stat-card">

            <div class="admin-stat-top">

                <div class="admin-stat-icon icon-purple">
                    ▣
                </div>

                <span class="admin-stat-label">
                    Template Aktif
                </span>

            </div>

            <div class="admin-stat-number">
                <?php echo number_format($total_template, 0, ',', '.'); ?>
            </div>

        </div>


        <!-- TOTAL DOWNLOAD CV -->

        <div class="admin-stat-card">

            <div class="admin-stat-top">

                <div class="admin-stat-icon icon-orange">
                    ↓
                </div>

                <span class="admin-stat-label">
                    Total Download CV
                </span>

            </div>

            <div class="admin-stat-number">
                <?php echo number_format($total_download, 0, ',', '.'); ?>
            </div>

        </div>

    </section>


    <!-- ======================================
         GRAFIK DAN AKTIVITAS
    ====================================== -->

    <section class="admin-content-grid">

        <!-- GRAFIK -->

        <div class="admin-panel">

            <h2 class="admin-panel-title">
                Grafik Penggunaan CV
            </h2>

            <div class="admin-chart-wrapper">

                <canvas id="grafikCV"></canvas>

            </div>

        </div>


        <!-- AKTIVITAS -->

        <div class="admin-panel">

            <h2 class="admin-panel-title">
                Aktivitas Terbaru
            </h2>

            <?php if ($aktivitas && mysqli_num_rows($aktivitas) > 0): ?>

                <?php while ($data = mysqli_fetch_assoc($aktivitas)): ?>

                    <div class="activity-item">

                        <div class="activity-avatar">
                            👤
                        </div>

                        <div class="activity-info">

                            <div class="activity-name">
                                <?php echo aman($data['nama_pengguna']); ?>
                            </div>

                            <div class="activity-desc">
                                Membuat CV baru
                            </div>

                        </div>

                        <div class="activity-date">

                            <?php
                            echo !empty($data['tanggal_dibuat'])
                                ? date(
                                    'd/m/Y',
                                    strtotime($data['tanggal_dibuat'])
                                )
                                : '-';
                            ?>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p style="font-size:12px;color:#71809b;">
                    Belum ada aktivitas terbaru.
                </p>

            <?php endif; ?>

        </div>

    </section>


    <!-- ======================================
         TABEL CV TERBARU
    ====================================== -->

    <section class="admin-table-panel">

        <div class="admin-table-header">

            <h2>CV Terbaru</h2>

            <a href="data_cv.php" class="admin-view-all">
                Lihat Semua →
            </a>

        </div>

        <div class="admin-table-wrapper">

            <table class="admin-table">

                <thead>

                    <tr>
                        <th>No.</th>
                        <th>Nama Pengguna</th>
                        <th>Nama CV</th>
                        <th>Template</th>
                        <th>Tanggal Dibuat</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($cv_terbaru && mysqli_num_rows($cv_terbaru) > 0): ?>

                        <?php
                        $no = 1;

                        while ($data = mysqli_fetch_assoc($cv_terbaru)):
                        ?>

                            <tr>

                                <td>
                                    <?php echo $no++; ?>
                                </td>

                                <td>
                                    <?php echo aman($data['nama_pengguna']); ?>
                                </td>

                                <td>
                                    <?php echo aman($data['judul_cv']); ?>
                                </td>

                                <td>
                                    <?php echo aman($data['nama_template']); ?>
                                </td>

                                <td>

                                    <?php
                                    echo !empty($data['tanggal_dibuat'])
                                        ? date(
                                            'd/m/Y',
                                            strtotime($data['tanggal_dibuat'])
                                        )
                                        : '-';
                                    ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="admin-empty">
                                Belum ada CV yang dibuat pengguna.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- ======================================
         NAVIGASI HALAMAN
    ====================================== -->

    <div class="page-navigation">

        <span class="nav-button disabled">
            ← Sebelumnya
        </span>

        <div class="nav-indicator">
            Halaman <strong>Dashboard</strong>
        </div>

        <a href="kelola_pengguna.php" class="nav-button">
            Selanjutnya →
        </a>

    </div>

</main>


<!-- ======================================
     GRAFIK CHART JS
====================================== -->

<script>

const grafik = document.getElementById('grafikCV');

new Chart(grafik, {

    type: 'line',

    data: {

        labels: <?php echo json_encode(array_values($bulan_nama)); ?>,

        datasets: [{

            label: 'Jumlah CV',

            data: <?php echo json_encode(array_values($jumlah_bulan)); ?>,

            borderColor: '#2168ed',

            backgroundColor: 'rgba(33, 104, 237, 0.10)',

            borderWidth: 2,

            fill: true,

            tension: 0.35,

            pointRadius: 3,

            pointBackgroundColor: '#2168ed',

            pointBorderColor: '#ffffff',

            pointBorderWidth: 2

        }]

    },

    options: {

        responsive: true,

        maintainAspectRatio: false,

        plugins: {

            legend: {
                display: false
            }

        },

        scales: {

            y: {

                beginAtZero: true,

                ticks: {
                    precision: 0
                },

                grid: {
                    color: '#edf1f8'
                }

            },

            x: {

                grid: {
                    display: false
                }

            }

        }

    }

});

</script>

</body>
</html>
