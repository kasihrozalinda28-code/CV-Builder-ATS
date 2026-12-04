
<?php
session_start();
include '../koneksi.php';

// ======================================
// 1. PEMERIKSAAN HAK AKSES USER
// ======================================
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role_id']) ||
    $_SESSION['role_id'] != 2
) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// ======================================
// 2. FUNGSI KEAMANAN OUTPUT
// ======================================
function amanDashboard($data) {
    return htmlspecialchars(
        (string)($data ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// ======================================
// 3. AMBIL DATA PROFIL USER
// ======================================
$stmt = mysqli_prepare($conn, "
    SELECT nama, email, foto_profil, tanggal_daftar
    FROM users
    WHERE user_id = ?
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$data_user = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

if (!$data_user) {
    die("Data pengguna tidak ditemukan.");
}

$nama = $data_user['nama'] ?? 'Pengguna';
$email = $data_user['email'] ?? '';
$foto = $data_user['foto_profil'] ?? '';

// ======================================
// 4. CEK FOTO PROFIL
// ======================================
$foto_path = "uploads/profil/" . rawurlencode($foto);

$foto_tersedia = (
    $foto !== '' &&
    is_file(
        __DIR__ . "/uploads/profil/" . basename($foto)
    )
);

// ======================================
// 5. TOTAL CV
// ======================================
$stmt = mysqli_prepare($conn, "
    SELECT COUNT(*) AS total
    FROM cv
    WHERE user_id = ?
");

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$total_cv = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
)['total'] ?? 0;

mysqli_stmt_close($stmt);

// ======================================
// 6. TOTAL DOWNLOAD
// ======================================
$total_download = 0;

$cekTabel = mysqli_query(
    $conn,
    "SHOW TABLES LIKE 'download_cv'"
);

if ($cekTabel && mysqli_num_rows($cekTabel) > 0) {

    $stmt = mysqli_prepare($conn, "
        SELECT COUNT(*) AS total
        FROM download_cv
        WHERE user_id = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);

    $total_download = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    )['total'] ?? 0;

    mysqli_stmt_close($stmt);
}

// ======================================
// 7. TANGGAL BERGABUNG
// ======================================
$tanggalBergabung = '-';

if (!empty($data_user['tanggal_daftar'])) {
    $tanggalBergabung = date(
        'M Y',
        strtotime($data_user['tanggal_daftar'])
    );
}

// ======================================
// 8. TEMPLATE FAVORIT
// ======================================
$stmt = mysqli_prepare($conn, "
    SELECT
        t.nama_template,
        COUNT(*) AS jumlah
    FROM cv c
    JOIN template t
        ON c.template_id = t.template_id
    WHERE c.user_id = ?
    GROUP BY t.template_id, t.nama_template
    ORDER BY jumlah DESC
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$template_favorit = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

// ======================================
// 9. CV TERBARU
// ======================================
$stmt = mysqli_prepare($conn, "
    SELECT
        cv_id,
        judul_cv,
        tanggal_dibuat
    FROM cv
    WHERE user_id = ?
    ORDER BY cv_id DESC
    LIMIT 3
");

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$cv_terbaru = mysqli_stmt_get_result($stmt);

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard - CV Builder ATS</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f2f5fc;
    color: #18345c;
}

/* LAYOUT */
.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */
.sidebar {
    width: 235px;
    min-width: 235px;
    background: linear-gradient(180deg, #073d86, #102c59);
    color: white;
    padding: 20px 14px;
    display: flex;
    flex-direction: column;
}

.brand {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 9px 35px;
}

.brand-icon {
    width: 37px;
    height: 37px;
    background: white;
    color: #0756b7;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
}

.brand h2 {
    font-size: 14px;
    white-space: nowrap;
}

.menu-label {
    color: #a9c4e9;
    font-size: 10px;
    letter-spacing: 1.3px;
    padding: 0 12px;
    margin-bottom: 12px;
}

.sidebar-menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    margin-bottom: 7px;
    color: #dce9fa;
    text-decoration: none;
    border-radius: 8px;
    font-size: 13px;
    transition: .2s;
}

.sidebar-menu a:hover {
    background: rgba(255,255,255,.12);
}

.sidebar-menu a.active {
    background: #0867e8;
    color: white;
    font-weight: 600;
    box-shadow: 0 3px 10px rgba(0,0,0,.12);
}

.menu-icon {
    width: 20px;
    text-align: center;
    font-size: 17px;
}

.sidebar-logout {
    margin-top: auto;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    color: #f5dede;
    text-decoration: none;
    font-size: 13px;
    border-radius: 8px;
}

.sidebar-logout:hover {
    background: rgba(255,255,255,.12);
}

/* KONTEN */
.main-content {
    flex: 1;
    min-width: 0;
    padding: 25px 28px;
}

/* TOPBAR */
.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 22px;
}

.page-title {
    font-size: 24px;
    color: #122f5b;
    margin-bottom: 5px;
}

.page-subtitle {
    color: #8090a9;
    font-size: 12px;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 17px;
}

.notification {
    color: #173b70;
    font-size: 20px;
}

.profile {
    display: flex;
    align-items: center;
    gap: 9px;
    background: white;
    padding: 7px 11px;
    border: 1px solid #e0e8f5;
    border-radius: 10px;
    font-size: 12px;
}

/* FOTO PROFIL */
.avatar {
    width: 38px;
    height: 38px;
    min-width: 38px;
    border-radius: 50%;
    background: #dceaff;
    color: #0756b7;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 15px;
    overflow: hidden;
}

.avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}

/* STATISTIK */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 13px;
    margin-bottom: 20px;
}

.stat-card {
    background: white;
    border: 1px solid #e2eaf6;
    border-radius: 12px;
    padding: 17px 15px;
    box-shadow: 0 3px 12px rgba(32, 65, 110, .045);
    min-height: 115px;
}

.stat-icon {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    margin-bottom: 10px;
}

.icon-blue {
    background: #e7f0ff;
    color: #0864df;
}

.icon-orange {
    background: #fff1dc;
    color: #e99a18;
}

.icon-purple {
    background: #f0eaff;
    color: #8657e9;
}

.stat-card h3 {
    color: #506482;
    font-size: 11px;
    font-weight: 500;
    margin-bottom: 5px;
}

.stat-card strong {
    color: #142e56;
    font-size: 21px;
}

/* KART SAPAAN */
.welcome-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 23px 25px;
    margin-bottom: 20px;
    border: 1px solid #dce8fb;
    border-radius: 13px;
    background: linear-gradient(110deg, #e4efff, #f7f9ff);
    overflow: hidden;
}

.welcome-card h2 {
    color: #17365f;
    font-size: 18px;
    margin-bottom: 10px;
}

.welcome-card p {
    color: #61738e;
    font-size: 12px;
    line-height: 1.6;
    margin-bottom: 17px;
}

.btn-primary {
    display: inline-block;
    padding: 10px 15px;
    background: #0864df;
    color: white;
    text-decoration: none;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    transition: .2s;
}

.btn-primary:hover {
    background: #064cae;
}

.welcome-illustration {
    width: 155px;
    min-width: 100px;
    height: 120px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 75px;
}

/* CARD CV TERBARU */
.card {
    background: white;
    padding: 21px;
    border: 1px solid #e1e9f5;
    border-radius: 13px;
    box-shadow: 0 3px 12px rgba(32, 65, 110, .04);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 14px;
}

.card-header h2 {
    font-size: 16px;
    color: #193961;
}

.link-all {
    color: #0864df;
    text-decoration: none;
    font-size: 11px;
    font-weight: 600;
}

.link-all:hover {
    text-decoration: underline;
}

/* ITEM CV */
.cv-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 14px 0;
    border-bottom: 1px solid #edf1f7;
}

.cv-item:last-child {
    border-bottom: none;
}

.cv-info {
    display: flex;
    align-items: center;
    gap: 13px;
    min-width: 0;
}

.cv-icon {
    width: 39px;
    height: 42px;
    min-width: 39px;
    border-radius: 8px;
    background: #e9f1ff;
    color: #0864df;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.cv-info strong {
    display: block;
    font-size: 12px;
    color: #233f65;
    overflow-wrap: anywhere;
}

.cv-info p {
    color: #8291a8;
    font-size: 10px;
    margin-top: 6px;
}

.cv-label {
    color: #0864df;
    font-size: 11px;
    font-weight: 600;
}

.empty-data {
    padding: 25px 0;
    color: #8291a8;
    font-size: 12px;
    text-align: center;
}

/* RESPONSIVE */
@media(max-width: 1050px) {
    .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 750px) {
    .layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        min-width: 0;
        padding: 14px;
    }

    .brand {
        padding-bottom: 17px;
    }

    .sidebar-menu {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
    }

    .sidebar-menu a {
        padding: 9px;
        margin: 0;
        font-size: 11px;
    }

    .sidebar-logout {
        margin-top: 10px;
    }

    .main-content {
        padding: 18px;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .stats-grid {
        gap: 10px;
    }

    .stat-card {
        padding: 13px;
    }

    .welcome-card {
        padding: 18px;
    }

    .welcome-illustration {
        width: 90px;
        font-size: 55px;
    }
}

@media(max-width: 420px) {
    .stats-grid {
        grid-template-columns: 1fr 1fr;
    }

    .stat-card strong {
        font-size: 17px;
    }

    .welcome-illustration {
        display: none;
    }

    .cv-label {
        display: none;
    }
}

</style>

</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">
            <div class="brand-icon">▤</div>
            <h2>CV Builder ATS</h2>
        </div>

        <div class="menu-label">MENU UTAMA</div>

        <nav class="sidebar-menu">

            <a href="dashboard.php" class="active">
                <span class="menu-icon">⌂</span>
                Dashboard
            </a>

            <a href="buat_cv.php">
                <span class="menu-icon">✚</span>
                Buat CV
            </a>

            <a href="riwayat_cv.php">
                <span class="menu-icon">◷</span>
                Riwayat CV
            </a>

            <a href="pengaturan.php">
                <span class="menu-icon">⚙</span>
                Pengaturan
            </a>

        </nav>

        <a href="../auth/logout.php" class="sidebar-logout">
            <span class="menu-icon">⇥</span>
            Logout
        </a>

    </aside>

    <!-- KONTEN UTAMA -->
    <main class="main-content">

        <!-- TOPBAR -->
        <header class="topbar">

            <div>
                <h1 class="page-title">Dashboard</h1>

                <p class="page-subtitle">
                    Ringkasan aktivitas akun Anda
                </p>
            </div>

            <div class="topbar-right">

                <span class="notification">♧</span>

                <div class="profile">

                    <div class="avatar">

                        <?php if ($foto_tersedia): ?>

                            <img
                                src="<?= amanDashboard($foto_path) ?>"
                                alt="Foto Profil"
                            >

                        <?php else: ?>

                            <?= strtoupper(substr($nama, 0, 1)) ?>

                        <?php endif; ?>

                    </div>

                    <strong>
                        <?= amanDashboard($nama) ?>⌄
                    </strong>

                </div>

            </div>

        </header>

        <!-- KARTU STATISTIK -->
        <section class="stats-grid">

            <div class="stat-card">

                <div class="stat-icon icon-blue">♟</div>

                <h3>Total CV</h3>

                <strong><?= (int)$total_cv ?></strong>

            </div>

            <div class="stat-card">

                <div class="stat-icon icon-blue">↓</div>

                <h3>Total Download</h3>

                <strong><?= (int)$total_download ?></strong>

            </div>

            <div class="stat-card">

                <div class="stat-icon icon-orange">☆</div>

                <h3>Template Favorit</h3>

                <strong style="font-size:17px;">

                    <?= $template_favorit
                        ? amanDashboard($template_favorit['nama_template'])
                        : 'Belum ada' ?>

                </strong>

            </div>

            <div class="stat-card">

                <div class="stat-icon icon-purple">▦</div>

                <h3>Bergabung Sejak</h3>

                <strong style="font-size:17px;">

                    <?= amanDashboard($tanggalBergabung) ?>

                </strong>

            </div>

        </section>

        <!-- KARTU SAPAAN -->
        <section class="welcome-card">

            <div>

                <h2>
                    Halo, <?= amanDashboard($nama) ?>! 👋
                </h2>

                <p>
                    Mulai buat CV baru sekarang dan tingkatkan
                    peluang karier Anda.
                </p>

                <a href="buat_cv.php" class="btn-primary">
                    Buat CV Sekarang →
                </a>

            </div>

            <div class="welcome-illustration">
                👩‍💻
            </div>

        </section>

        <!-- CV TERBARU -->
        <section class="card">

            <div class="card-header">

                <h2>CV Terbaru Anda</h2>

                <a href="riwayat_cv.php" class="link-all">
                    Lihat Semua →
                </a>

            </div>

            <?php if (mysqli_num_rows($cv_terbaru) > 0): ?>

                <?php while ($cv = mysqli_fetch_assoc($cv_terbaru)): ?>

                    <div class="cv-item">

                        <div class="cv-info">

                            <div class="cv-icon">
                                ▤
                            </div>

                            <div>

                                <strong>
                                    <?= amanDashboard($cv['judul_cv']) ?>
                                </strong>

                                <p>
                                    Dibuat pada

                                    <?php
                                    echo !empty($cv['tanggal_dibuat'])
                                        ? date(
                                            'd M Y',
                                            strtotime($cv['tanggal_dibuat'])
                                        )
                                        : '-';
                                    ?>
                                </p>

                            </div>

                        </div>

                        <span class="cv-label">
                            CV Saya
                        </span>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="empty-data">
                    Belum ada CV yang dibuat.
                    Silakan mulai membuat CV pertama Anda.
                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
