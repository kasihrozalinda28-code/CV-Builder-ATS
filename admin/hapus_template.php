
<?php
session_start();
require_once '../koneksi.php';

// ======================================
// PEMERIKSAAN LOGIN ADMIN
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

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !isset($_POST['id']) ||
    !ctype_digit((string) $_POST['id'])
) {
    header("Location: kelola_template.php?pesan=id_tidak_valid");
    exit;
}

$id = (int) $_POST['id'];

// ======================================
// MEMERIKSA DATA TEMPLATE
// ======================================

$stmt = mysqli_prepare(
    $conn,
    "SELECT nama_template FROM template WHERE template_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$template = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$template) {
    header("Location: kelola_template.php?pesan=template_tidak_ditemukan");
    exit;
}

// ======================================
// MEMERIKSA PENGGUNAAN TEMPLATE PADA CV
// ======================================

$cek = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS jumlah FROM cv WHERE template_id = ?"
);

mysqli_stmt_bind_param($cek, "i", $id);
mysqli_stmt_execute($cek);

$hasil = mysqli_stmt_get_result($cek);
$data = mysqli_fetch_assoc($hasil);

mysqli_stmt_close($cek);

if ((int) $data['jumlah'] > 0) {
    header("Location: kelola_template.php?pesan=template_digunakan");
    exit;
}

// ======================================
// MENGHAPUS TEMPLATE
// ======================================

$hapus = mysqli_prepare(
    $conn,
    "DELETE FROM template WHERE template_id = ?"
);

mysqli_stmt_bind_param($hapus, "i", $id);

if (mysqli_stmt_execute($hapus) && mysqli_stmt_affected_rows($hapus) > 0) {

    mysqli_stmt_close($hapus);

    header("Location: kelola_template.php?pesan=hapus_berhasil");
    exit;

} else {

    mysqli_stmt_close($hapus);

    header("Location: kelola_template.php?pesan=hapus_gagal");
    exit;
}
?>
