
<?php
session_start();
require_once '../koneksi.php';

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

function amanNotif($nilai) {
    return htmlspecialchars(
        (string)($nilai ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// ======================================
// PENGATURAN NOTIFIKASI
// ======================================

$userId = (int)$_SESSION['user_id'];

$pengaturan = [
    'notifikasi_pengguna' => 1,
    'notifikasi_cv' => 1,
    'notifikasi_sistem' => 1
];

$stmtPengaturan = mysqli_prepare($conn, "
    SELECT
        notifikasi_pengguna,
        notifikasi_cv,
        notifikasi_sistem
    FROM pengaturan_notifikasi
    WHERE user_id = ?
    LIMIT 1
");

if ($stmtPengaturan) {
    mysqli_stmt_bind_param($stmtPengaturan, "i", $userId);
    mysqli_stmt_execute($stmtPengaturan);

    $hasilPengaturan = mysqli_stmt_get_result($stmtPengaturan);
    $dataPengaturan = mysqli_fetch_assoc($hasilPengaturan);

    if ($dataPengaturan) {
        $pengaturan = $dataPengaturan;
    }

    mysqli_stmt_close($stmtPengaturan);
}

// ======================================
// MENGAMBIL NOTIFIKASI PENGGUNA BARU
// ======================================

$daftarNotifikasi = [];

if ((int)$pengaturan['notifikasi_pengguna'] === 1) {

    $queryPengguna = mysqli_query($conn, "
        SELECT
            user_id,
            nama,
            tanggal_daftar
        FROM users
        WHERE role_id = 2
        ORDER BY user_id DESC
        LIMIT 10
    ");

    if ($queryPengguna) {
        while ($data = mysqli_fetch_assoc($queryPengguna)) {
            $daftarNotifikasi[] = [
                'judul' => 'Pengguna Baru',
                'pesan' => $data['nama'] . ' telah mendaftar akun.',
                'tanggal' => $data['tanggal_daftar'],
                'ikon' => '👤',
                'jenis' => 'pengguna',
                'id' => $data['user_id']
            ];
        }
    }
}

// ======================================
// MENGAMBIL NOTIFIKASI CV BARU
// ======================================

if ((int)$pengaturan['notifikasi_cv'] === 1) {

    $queryCV = mysqli_query($conn, "
        SELECT
            cv.cv_id,
            cv.judul_cv,
            cv.tanggal_dibuat,
            users.nama AS nama_pengguna
        FROM cv
        INNER JOIN users
            ON cv.user_id = users.user_id
        ORDER BY cv.cv_id DESC
        LIMIT 10
    ");

    if ($queryCV) {
        while ($data = mysqli_fetch_assoc($queryCV)) {
            $daftarNotifikasi[] = [
                'judul' => 'CV Baru',
                'pesan' => $data['nama_pengguna'] .
                           ' membuat CV ' .
                           $data['judul_cv'] . '.',
                'tanggal' => $data['tanggal_dibuat'],
                'ikon' => '📄',
                'jenis' => 'cv',
                'id' => $data['cv_id']
            ];
        }
    }
}

// ======================================
// URUTKAN NOTIFIKASI BERDASARKAN TANGGAL
// ======================================

usort($daftarNotifikasi, function ($a, $b) {
    return strtotime($b['tanggal'] ?? '') <=>
           strtotime($a['tanggal'] ?? '');
});

$daftarNotifikasi = array_slice($daftarNotifikasi, 0, 20);

$namaAdmin = $_SESSION['nama'] ?? 'Administrator';

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Notifikasi Admin - CV Builder ATS</title>

    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">

    <style>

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
        background: linear-gradient(180deg, #092b58, #102f5b);
        color: white;
        padding: 20px 14px;
        display: flex;
        flex-direction: column;
    }

    .admin-logo {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 8px 28px;
        font-size: 16px;
        font-weight: 800;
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
    }

    .admin-menu a:hover,
    .admin-menu a.active {
        background: #1459df;
        color: white;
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

    .admin-main {
        margin-left: 230px;
        padding: 25px 28px;
        min-height: 100vh;
    }

    .topbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
    }

    .topbar h1 {
        font-size: 25px;
        margin: 0 0 6px;
    }

    .topbar p {
        font-size: 12px;
        color: #71809b;
        margin: 0;
    }

    .admin-name {
        font-size: 12px;
        font-weight: 700;
    }

    .notification-panel {
        background: white;
        border: 1px solid #e0e8f6;
        border-radius: 11px;
        padding: 22px;
        box-shadow: 0 3px 12px rgba(25,65,130,0.05);
    }

    .panel-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 18px;
    }

    .panel-header h2 {
        font-size: 15px;
        margin: 0;
    }

    .notification-count {
        background: #e5efff;
        color: #2465bd;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
    }

    .notification-item {
        display: flex;
        align-items: center;
        gap: 13px;
        padding: 16px 0;
        border-bottom: 1px solid #edf1f8;
    }

    .notification-item:last-child {
        border-bottom: none;
    }

    .notification-icon {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        background: #eaf1ff;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 20px;
        flex-shrink: 0;
    }

    .notification-info {
        flex: 1;
    }

    .notification-info h3 {
        font-size: 12px;
        margin: 0 0 5px;
    }

    .notification-info p {
        font-size: 11px;
        color: #71809b;
        margin: 0 0 5px;
    }

    .notification-date {
        font-size: 10px;
        color: #9aa8bd;
    }

    .empty {
        text-align: center;
        padding: 45px 15px;
        color: #71809b;
        font-size: 12px;
    }

    .back-button {
        display: inline-block;
        margin-top: 20px;
        padding: 10px 16px;
        background: #2465bd;
        color: white;
        text-decoration: none;
        border-radius: 7px;
        font-size: 12px;
        font-weight: 600;
    }

    @media(max-width:700px) {
        .admin-sidebar {
            width: 190px;
        }

        .admin-main {
            margin-left: 190px;
            padding: 15px;
        }
    }

    </style>

</head>

<body>

<aside class="admin-sidebar">

    <div class="admin-logo">
        <span>📄</span>
        <span>CV Builder ATS</span>
    </div>

    <nav class="admin-menu">

        <a href="dashboard.php">🏠 Dashboard</a>

        <a href="kelola_pengguna.php">👥 Kelola Pengguna</a>

        <a href="kelola_template.php">📄 Kelola Template</a>

        <a href="data_cv.php">📋 Data CV</a>

        <a href="pengaturan.php">⚙️ Pengaturan</a>

        <a href="notifikasi.php" class="active">🔔 Notifikasi</a>

    </nav>

    <div class="admin-logout">
        <a href="../auth/logout.php">⇥ &nbsp; Logout</a>
    </div>

</aside>

<main class="admin-main">

    <header class="topbar">

        <div>
            <h1>Notifikasi</h1>
            <p>Pemberitahuan aktivitas CV Builder ATS</p>
        </div>

        <div class="admin-name">
            🔔 &nbsp;
            <?php echo amanNotif($namaAdmin); ?> ⌄
        </div>

    </header>

    <section class="notification-panel">

        <div class="panel-header">

            <h2>Aktivitas Terbaru</h2>

            <span class="notification-count">
                <?php echo count($daftarNotifikasi); ?> Aktivitas
            </span>

        </div>

        <?php if (count($daftarNotifikasi) > 0): ?>

            <?php foreach ($daftarNotifikasi as $notif): ?>

                <div class="notification-item">

                    <div class="notification-icon">
                        <?php echo $notif['ikon']; ?>
                    </div>

                    <div class="notification-info">

                        <h3>
                            <?php echo amanNotif($notif['judul']); ?>
                        </h3>

                        <p>
                            <?php echo amanNotif($notif['pesan']); ?>
                        </p>

                        <span class="notification-date">
                            <?php
                            echo !empty($notif['tanggal'])
                                ? date(
                                    'd/m/Y H:i',
                                    strtotime($notif['tanggal'])
                                )
                                : '-';
                            ?>
                        </span>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">
                <div style="font-size:35px;margin-bottom:10px;">
                    🔔
                </div>

                <strong>Belum ada notifikasi</strong>

                <p>Belum ada aktivitas yang perlu ditampilkan.</p>
            </div>

        <?php endif; ?>

    </section>

    <a href="dashboard.php" class="back-button">
        ← Kembali ke Dashboard
    </a>

</main>

</body>
</html>
