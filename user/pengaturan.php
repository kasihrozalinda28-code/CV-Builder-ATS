
<?php
session_start();
require_once "../koneksi.php";

// ==========================================
// 1. CEK LOGIN USER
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

$pesan = "";
$jenis_pesan = "";

// ==========================================
// 2. CSRF TOKEN
// ==========================================
if (empty($_SESSION['csrf_pengaturan'])) {
    $_SESSION['csrf_pengaturan'] = bin2hex(random_bytes(32));
}

// ==========================================
// 3. FUNGSI AMBIL DATA USER
// ==========================================
function ambilDataUser($conn, $user_id)
{
    $query = mysqli_prepare($conn, "
        SELECT nama, email, tanggal_daftar, password_hash, foto_profil
        FROM users
        WHERE user_id = ?
    ");

    mysqli_stmt_bind_param($query, "i", $user_id);
    mysqli_stmt_execute($query);

    $hasil = mysqli_stmt_get_result($query);
    $data = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($query);

    return $data;
}

$data = ambilDataUser($conn, $user_id);

if (!$data) {
    die("Data akun tidak ditemukan.");
}

// ==========================================
// 4. PROSES FORM
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_pengaturan'],
            $_POST['csrf_token']
        )
    ) {
        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
        $jenis_pesan = "error";

    } else {

        $aksi = $_POST['aksi'] ?? '';

        // ==================================
        // A. SIMPAN PROFIL DAN FOTO
        // ==================================
        if ($aksi === 'profil') {

            $nama = trim($_POST['nama'] ?? '');
            $email = trim($_POST['email'] ?? '');

            $foto_lama = $data['foto_profil'] ?? '';
            $foto_baru = $foto_lama;
            $file_foto_baru = null;

            if ($nama === '' || $email === '') {

                $pesan = "Nama dan email wajib diisi.";
                $jenis_pesan = "error";

            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

                $pesan = "Format email tidak valid.";
                $jenis_pesan = "error";

            } else {

                // CEK EMAIL DUPLIKAT
                $cek = mysqli_prepare($conn, "
                    SELECT user_id
                    FROM users
                    WHERE email = ? AND user_id != ?
                ");

                mysqli_stmt_bind_param($cek, "si", $email, $user_id);
                mysqli_stmt_execute($cek);

                $hasil_cek = mysqli_stmt_get_result($cek);
                $email_duplikat = mysqli_num_rows($hasil_cek) > 0;

                mysqli_stmt_close($cek);

                if ($email_duplikat) {

                    $pesan = "Email sudah digunakan akun lain.";
                    $jenis_pesan = "error";

                } else {

                    // UPLOAD FOTO PROFIL
                    if (
                        isset($_FILES['foto_profil']) &&
                        $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE
                    ) {

                        if ($_FILES['foto_profil']['error'] !== UPLOAD_ERR_OK) {

                            $pesan = "Foto gagal diunggah. Silakan coba lagi.";
                            $jenis_pesan = "error";

                        } elseif ($_FILES['foto_profil']['size'] > 2 * 1024 * 1024) {

                            $pesan = "Ukuran foto maksimal 2 MB.";
                            $jenis_pesan = "error";

                        } else {

                            $tmp = $_FILES['foto_profil']['tmp_name'];

                            $info_gambar = @getimagesize($tmp);

                            $finfo = finfo_open(FILEINFO_MIME_TYPE);
                            $mime = finfo_file($finfo, $tmp);
                            finfo_close($finfo);

                            $format_diizinkan = [
                                'image/jpeg' => 'jpg',
                                'image/png' => 'png',
                                'image/webp' => 'webp'
                            ];

                            if (
                                $info_gambar === false ||
                                !isset($format_diizinkan[$mime])
                            ) {

                                $pesan = "Format foto harus JPG, PNG, atau WEBP.";
                                $jenis_pesan = "error";

                            } else {

                                $folder = __DIR__ . "/uploads/profil/";

                                if (!is_dir($folder)) {
                                    mkdir($folder, 0755, true);
                                }

                                $nama_file = bin2hex(random_bytes(16))
                                    . "." . $format_diizinkan[$mime];

                                $tujuan = $folder . $nama_file;

                                if (move_uploaded_file($tmp, $tujuan)) {

                                    $foto_baru = $nama_file;
                                    $file_foto_baru = $tujuan;

                                } else {

                                    $pesan = "Foto gagal disimpan. Periksa folder uploads/profil.";
                                    $jenis_pesan = "error";
                                }
                            }
                        }
                    }

                    // SIMPAN PROFIL KE DATABASE
                    if ($pesan === '') {

                        $update = mysqli_prepare($conn, "
                            UPDATE users
                            SET nama = ?,
                                email = ?,
                                foto_profil = ?
                            WHERE user_id = ?
                        ");

                        mysqli_stmt_bind_param(
                            $update,
                            "sssi",
                            $nama,
                            $email,
                            $foto_baru,
                            $user_id
                        );

                        if (mysqli_stmt_execute($update)) {

                            mysqli_stmt_close($update);

                            // HAPUS FOTO LAMA
                            if (
                                $foto_lama !== '' &&
                                $foto_lama !== $foto_baru
                            ) {
                                $path_lama = __DIR__
                                    . "/uploads/profil/"
                                    . basename($foto_lama);

                                if (is_file($path_lama)) {
                                    unlink($path_lama);
                                }
                            }

                            $_SESSION['nama'] = $nama;

                            header("Location: pengaturan.php?status=profil");
                            exit;

                        } else {

                            mysqli_stmt_close($update);

                            // HAPUS FOTO BARU JIKA DATABASE GAGAL
                            if (
                                $file_foto_baru !== null &&
                                is_file($file_foto_baru)
                            ) {
                                unlink($file_foto_baru);
                            }

                            $pesan = "Gagal memperbarui profil.";
                            $jenis_pesan = "error";
                        }
                    }
                }
            }
        }

        // ==================================
        // B. GANTI KATA SANDI
        // ==================================
        elseif ($aksi === 'password') {

            $password_baru = $_POST['password_baru'] ?? '';
            $konfirmasi = $_POST['konfirmasi_password'] ?? '';

            if (
                $password_baru === '' ||
                $konfirmasi === ''
            ) {

                $pesan = "Kata sandi baru dan konfirmasi wajib diisi.";
                $jenis_pesan = "error";

            } elseif (strlen($password_baru) < 8) {

                $pesan = "Kata sandi baru minimal 8 karakter.";
                $jenis_pesan = "error";

            } elseif ($password_baru !== $konfirmasi) {

                $pesan = "Konfirmasi kata sandi baru tidak sama.";
                $jenis_pesan = "error";

            } else {

                $hash_baru = password_hash(
                    $password_baru,
                    PASSWORD_DEFAULT
                );

                $update = mysqli_prepare($conn, "
                    UPDATE users
                    SET password_hash = ?
                    WHERE user_id = ?
                ");

                mysqli_stmt_bind_param(
                    $update,
                    "si",
                    $hash_baru,
                    $user_id
                );

                if (mysqli_stmt_execute($update)) {

                    mysqli_stmt_close($update);

                    header("Location: pengaturan.php?status=password");
                    exit;

                } else {

                    mysqli_stmt_close($update);

                    $pesan = "Gagal mengganti kata sandi.";
                    $jenis_pesan = "error";
                }
            }
        }
    }

    // AMBIL ULANG DATA SETELAH PROSES POST
    $data = ambilDataUser($conn, $user_id);
}

// ==========================================
// 5. PESAN BERHASIL
// ==========================================
if (isset($_GET['status'])) {

    if ($_GET['status'] === 'profil') {
        $pesan = "Profil dan foto berhasil diperbarui.";
        $jenis_pesan = "success";
    }

    if ($_GET['status'] === 'password') {
        $pesan = "Kata sandi berhasil diperbarui.";
        $jenis_pesan = "success";
    }
}

// ==========================================
// 6. DATA TAMPILAN
// ==========================================
$nama_tampil = htmlspecialchars($data['nama'] ?? '');
$email_tampil = htmlspecialchars($data['email'] ?? '');

// ==========================================
// KONVERSI WAKTU DATABASE KE WIB
// ==========================================
$tanggal_bergabung_tampil = '-';

if (!empty($data['tanggal_daftar'])) {
    try {
        $tanggal = new DateTime(
            $data['tanggal_daftar'],
            new DateTimeZone('-08:00')
        );

        $tanggal->setTimezone(
            new DateTimeZone('Asia/Jakarta')
        );

        $tanggal_bergabung_tampil = $tanggal->format('d-m-Y H:i:s');

    } catch (Exception $e) {
        $tanggal_bergabung_tampil = $data['tanggal_daftar'];
    }
}

$foto = $data['foto_profil'] ?? '';

$foto_path = "uploads/profil/" . rawurlencode($foto);

$foto_tersedia = (
    $foto !== '' &&
    is_file(__DIR__ . "/uploads/profil/" . basename($foto))
);

?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pengaturan Akun - CV Builder ATS</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f7fc;
    color: #263449;
}

/* SIDEBAR */
.sidebar {
    width: 250px;
    height: 100vh;
    background: #173b72;
    color: white;
    position: fixed;
    left: 0;
    top: 0;
    padding: 28px 18px;
}

.logo {
    font-size: 21px;
    font-weight: bold;
    margin-bottom: 42px;
    padding-left: 10px;
}

.logo i {
    margin-right: 9px;
    color: #83b7ff;
}

.menu-title {
    font-size: 11px;
    color: #a9c2e5;
    margin: 20px 10px 12px;
    letter-spacing: 1px;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 13px;
    color: #dce8f8;
    text-decoration: none;
    padding: 14px 13px;
    border-radius: 8px;
    margin-bottom: 7px;
    font-size: 14px;
    transition: .2s;
}

.menu a:hover,
.menu a.active {
    background: #2c5590;
    color: white;
}

.menu a i {
    width: 19px;
    text-align: center;
}

/* MAIN */
.main {
    margin-left: 250px;
    padding: 35px 40px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.topbar h1 {
    font-size: 25px;
    color: #193c70;
}

.topbar p {
    color: #78869a;
    font-size: 13px;
    margin-top: 7px;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 11px;
    font-size: 14px;
    font-weight: bold;
}

.user-avatar-small {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #dceaff;
    color: #24518e;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.user-avatar-small img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* LAYOUT */
.settings-layout {
    display: grid;
    grid-template-columns: 300px minmax(0, 1fr);
    gap: 25px;
    align-items: start;
}

.card {
    background: white;
    border-radius: 13px;
    padding: 25px;
    box-shadow: 0 3px 15px rgba(20, 52, 95, .06);
}

.card-heading {
    display: flex;
    align-items: center;
    gap: 12px;
    padding-bottom: 19px;
    margin-bottom: 22px;
    border-bottom: 1px solid #edf0f5;
}

.card-icon {
    width: 42px;
    height: 42px;
    background: #e8f1ff;
    color: #24518e;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 9px;
    font-size: 18px;
}

.card-heading h2 {
    font-size: 17px;
    color: #203e6d;
}

.card-heading p {
    font-size: 11px;
    color: #8995a6;
    margin-top: 5px;
}

/* PROFIL */
.profile-card {
    text-align: center;
}

.profile-photo {
    width: 175px;
    height: 175px;
    border-radius: 50%;
    background: #e8f1ff;
    border: 4px solid #e0ebfa;
    margin: 5px auto 17px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    color: #3971b5;
    font-size: 62px;
}

.profile-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}

.profile-card h2 {
    font-size: 19px;
    color: #203e6d;
    margin-bottom: 7px;
    word-break: break-word;
}

.profile-email {
    font-size: 12px;
    color: #8995a6;
    word-break: break-word;
    margin-bottom: 18px;
}

.badge-user {
    display: inline-block;
    background: #e8f1ff;
    color: #24569a;
    padding: 7px 15px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    margin-bottom: 22px;
}

.upload-box {
    border-top: 1px solid #edf0f5;
    padding-top: 20px;
    text-align: left;
}

.upload-box label {
    display: block;
    color: #42536a;
    font-size: 12px;
    font-weight: bold;
    margin-bottom: 10px;
}

.upload-box input {
    width: 100%;
    font-size: 11px;
    color: #66758a;
}

.upload-help {
    color: #929eae;
    font-size: 10px;
    margin-top: 9px;
    line-height: 1.5;
}

/* FORM */
.form-group {
    margin-bottom: 19px;
}

.form-group label {
    display: block;
    font-size: 12px;
    font-weight: bold;
    color: #42536a;
    margin-bottom: 9px;
}

.form-group input {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #dce3ed;
    border-radius: 7px;
    outline: none;
    font-size: 13px;
    color: #34445a;
    background: white;
}

.form-group input:focus {
    border-color: #3476c5;
    box-shadow: 0 0 0 3px rgba(52, 118, 197, .1);
}

.form-group input[readonly] {
    background: #f3f5f8;
    color: #778397;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 18px;
}

/* BUTTON */
.button-area {
    display: flex;
    justify-content: flex-end;
    margin-top: 10px;
}

.btn-save {
    background: #24569a;
    color: white;
    border: none;
    padding: 13px 22px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: bold;
    cursor: pointer;
}

.btn-save:hover {
    background: #173e76;
}

/* PASSWORD */
.password-card {
    margin-top: 25px;
}

.password-section h3 {
    font-size: 16px;
    color: #203e6d;
    margin-bottom: 7px;
}

.password-section > p {
    font-size: 11px;
    color: #8995a6;
    margin-bottom: 19px;
}

/* ALERT */
.alert {
    padding: 13px 16px;
    border-radius: 7px;
    font-size: 13px;
    margin-bottom: 20px;
}

.alert.success {
    background: #e6f6ed;
    color: #207447;
    border: 1px solid #bce5ce;
}

.alert.error {
    background: #fff0f0;
    color: #b52c2c;
    border: 1px solid #f0c5c5;
}

/* RESPONSIVE */
@media(max-width: 1050px) {
    .settings-layout {
        grid-template-columns: 260px minmax(0, 1fr);
        gap: 18px;
    }

    .main {
        padding: 28px 25px;
    }
}

@media(max-width: 800px) {
    .sidebar {
        width: 210px;
    }

    .main {
        margin-left: 210px;
    }

    .settings-layout {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 600px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .main {
        margin-left: 0;
        padding: 20px;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
        gap: 15px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">

    <div class="logo">
        <i class="fa-solid fa-file-lines"></i>
        CV Builder ATS
    </div>

    <div class="menu-title">MENU UTAMA</div>

    <div class="menu">

        <a href="dashboard.php">
            <i class="fa-solid fa-house"></i>
            Dashboard
        </a>

        <a href="buat_cv.php">
            <i class="fa-solid fa-file-circle-plus"></i>
            Buat CV
        </a>

        <a href="riwayat_cv.php">
            <i class="fa-solid fa-clock-rotate-left"></i>
            Riwayat CV
        </a>

        <a href="pengaturan.php" class="active">
            <i class="fa-solid fa-gear"></i>
            Pengaturan Akun
        </a>

    </div>

    <div class="menu-title">AKUN</div>

    <div class="menu">
        <a href="../auth/logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            Keluar
        </a>
    </div>

</div>

<!-- MAIN -->
<div class="main">

    <div class="topbar">

        <div>
            <h1>Pengaturan Akun</h1>
            <p>Kelola profil dan informasi akun Anda.</p>
        </div>

        <div class="user-info">

            <div class="user-avatar-small">

                <?php if ($foto_tersedia): ?>

                    <img
                        src="<?= htmlspecialchars($foto_path); ?>"
                        alt="Foto profil"
                    >

                <?php else: ?>

                    <i class="fa-solid fa-user"></i>

                <?php endif; ?>

            </div>

            <span><?= $nama_tampil; ?></span>

        </div>

    </div>

    <!-- PESAN NOTIFIKASI -->
    <?php if ($pesan !== ''): ?>

        <div class="alert <?= $jenis_pesan === 'success' ? 'success' : 'error'; ?>">
            <?= htmlspecialchars($pesan); ?>
        </div>

    <?php endif; ?>

    <!-- FORM PROFIL DAN FOTO -->
    <form method="POST" action="" enctype="multipart/form-data">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_pengaturan']); ?>"
        >

        <input type="hidden" name="aksi" value="profil">

        <div class="settings-layout">

            <!-- KOLOM KIRI -->
            <div class="card profile-card">

                <div class="card-heading">

                    <div class="card-icon">
                        <i class="fa-solid fa-user"></i>
                    </div>

                    <div style="text-align:left;">
                        <h2>Profil Pengguna</h2>
                        <p>Foto dan identitas akun.</p>
                    </div>

                </div>

                <div class="profile-photo">

                    <?php if ($foto_tersedia): ?>

                        <img
                            src="<?= htmlspecialchars($foto_path); ?>"
                            alt="Foto Profil"
                        >

                    <?php else: ?>

                        <i class="fa-solid fa-user"></i>

                    <?php endif; ?>

                </div>

                <h2><?= $nama_tampil; ?></h2>

                <p class="profile-email">
                    <?= $email_tampil; ?>
                </p>

                <span class="badge-user">
                    <i class="fa-solid fa-user-check"></i>
                    Akun User
                </span>

                <div class="upload-box">

                    <label for="foto_profil">
                        <i class="fa-solid fa-camera"></i>
                        Ubah Foto Profil
                    </label>

                    <input
                        type="file"
                        name="foto_profil"
                        id="foto_profil"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    >

                    <p class="upload-help">
                        Format JPG, PNG, atau WEBP.
                        Ukuran maksimal 2 MB.
                        Foto diperbarui setelah tombol Simpan Perubahan ditekan.
                    </p>

                </div>

            </div>

            <!-- KOLOM KANAN -->
            <div class="card">

                <div class="card-heading">

                    <div class="card-icon">
                        <i class="fa-solid fa-id-card"></i>
                    </div>

                    <div>
                        <h2>Informasi Akun</h2>
                        <p>Perbarui informasi pribadi akun Anda.</p>
                    </div>

                </div>

                <div class="form-grid">

                    <div class="form-group">

                        <label>Nama Lengkap</label>

                        <input
                            type="text"
                            name="nama"
                            value="<?= $nama_tampil; ?>"
                            maxlength="100"
                            placeholder="Masukkan nama lengkap"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Alamat Email</label>

                        <input
                            type="email"
                            name="email"
                            value="<?= $email_tampil; ?>"
                            maxlength="100"
                            placeholder="Masukkan email"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Tanggal Bergabung</label>

                        <input
                            type="text"
                            value="<?= htmlspecialchars($tanggal_bergabung_tampil); ?>"
                            readonly
                        >

                    </div>

                </div>

                <div class="button-area">

                    <button type="submit" class="btn-save">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Simpan Perubahan
                    </button>

                </div>

            </div>

        </div>

    </form>

    <!-- FORM GANTI PASSWORD -->
    <div class="card password-card">

        <div class="card-heading">

            <div class="card-icon">
                <i class="fa-solid fa-lock"></i>
            </div>

            <div>
                <h2>Keamanan Akun</h2>
                <p>Ganti kata sandi akun Anda.</p>
            </div>

        </div>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_pengaturan']); ?>"
            >

            <input type="hidden" name="aksi" value="password">

            <div class="password-section">

                <h3>Ganti Kata Sandi</h3>

                <p>
                    Masukkan kata sandi baru dan konfirmasi
                    kata sandi untuk memperbarui keamanan akun Anda.
                </p>

                <div class="form-grid">

                    <div class="form-group">

                        <label>Kata Sandi Baru</label>

                        <input
                            type="password"
                            name="password_baru"
                            placeholder="Masukkan kata sandi baru"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Konfirmasi Kata Sandi Baru</label>

                        <input
                            type="password"
                            name="konfirmasi_password"
                            placeholder="Ulangi kata sandi baru"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                    </div>

                </div>

            </div>

            <div class="button-area">

                <button type="submit" class="btn-save">
                    <i class="fa-solid fa-key"></i>
                    Ganti Kata Sandi
                </button>

            </div>

        </form>

    </div>

</div>

</body>
</html>
