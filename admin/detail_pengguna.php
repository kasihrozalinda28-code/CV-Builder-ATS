
<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../auth/login.php");
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    die("ID pengguna tidak valid.");
}

$stmt = mysqli_prepare($conn, 
    "SELECT user_id, nama, email, tanggal_daftar
     FROM users
     WHERE user_id = ? AND role_id = 2"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$pengguna = mysqli_fetch_assoc($result);

if (!$pengguna) {
    die("Data pengguna tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pengguna - CV Builder ATS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<div class="sidebar">
    <div class="sidebar-logo">
        <span style="font-size:28px;">📄</span>
        <span>CV Builder ATS</span>
    </div>

    <nav class="sidebar-menu">
        <a href="dashboard.php">🏠 Dashboard</a>
        <a href="kelola_pengguna.php" class="active">👥 Kelola Pengguna</a>
        <a href="kelola_template.php">📄 Kelola Template</a>
        <a href="data_cv.php">📋 Data CV</a>
        <a href="pengaturan.php">⚙ Pengaturan</a>
    </nav>

    <a href="../auth/logout.php" class="sidebar-logout">
        ⇥ Logout
    </a>
</div>

<div class="main-content">

    <div class="topbar">
        <div>
            <h1 class="page-title">Detail Pengguna</h1>
            <p class="page-subtitle">
                Informasi akun pengguna yang terdaftar
            </p>
        </div>

        <div>👤 <strong>Admin</strong></div>
    </div>

    <div class="form-card">

        <h2 style="margin-bottom:25px;">Informasi Akun</h2>

        <div class="form-group">
            <label>ID Pengguna</label>
            <input class="form-control"
                   value="<?php echo htmlspecialchars($pengguna['user_id']); ?>"
                   readonly>
        </div>

        <div class="form-group">
            <label>Nama Lengkap</label>
            <input class="form-control"
                   value="<?php echo htmlspecialchars($pengguna['nama']); ?>"
                   readonly>
        </div>

        <div class="form-group">
            <label>Email</label>
            <input class="form-control"
                   value="<?php echo htmlspecialchars($pengguna['email']); ?>"
                   readonly>
        </div>

        <div class="form-group">
            <label>Tanggal Bergabung</label>
            <input class="form-control"
                   value="<?php echo date('d F Y', strtotime($pengguna['tanggal_daftar'])); ?>"
                   readonly>
        </div>

        <div class="form-group">
            <label>Status Akun</label>
            <input class="form-control" value="Terdaftar" readonly>
        </div>

        <a href="kelola_pengguna.php" class="btn">
            ← Kembali ke Kelola Pengguna
        </a>

    </div>

</div>

</body>
</html>
