
<?php
session_start();
require_once '../koneksi.php';

$pesan = '';
$status_pesan = '';

$nama = '';
$email = '';

if (isset($_SESSION['user_id']) && isset($_SESSION['role_id'])) {
    if ($_SESSION['role_id'] == 1) {
        header("Location: ../admin/dashboard.php");
    } else {
        header("Location: ../user/dashboard.php");
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if ($nama === '' || $email === '' || $password === '' || $konfirmasi === '') {

        $pesan = "Semua kolom wajib diisi!";
        $status_pesan = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $pesan = "Format email tidak valid!";
        $status_pesan = "error";

    } elseif (strlen($password) < 8) {

        $pesan = "Password minimal 8 karakter!";
        $status_pesan = "error";

    } elseif ($password !== $konfirmasi) {

        $pesan = "Konfirmasi password tidak cocok!";
        $status_pesan = "error";

    } else {

        $cek = mysqli_prepare(
            $conn,
            "SELECT user_id FROM users WHERE email = ?"
        );

        mysqli_stmt_bind_param($cek, "s", $email);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {

            $pesan = "Email sudah terdaftar!";
            $status_pesan = "error";

        } else {

            $role = mysqli_query(
                $conn,
                "SELECT role_id FROM role WHERE nama_role = 'user'"
            );

            $data_role = mysqli_fetch_assoc($role);

            if (!$data_role) {

                $pesan = "Role User belum tersedia!";
                $status_pesan = "error";

            } else {

                $role_id = $data_role['role_id'];
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $query = mysqli_prepare(
                    $conn,
                    "INSERT INTO users
                    (role_id, nama, email, password_hash)
                    VALUES (?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $query,
                    "isss",
                    $role_id,
                    $nama,
                    $email,
                    $hash
                );

                if (mysqli_stmt_execute($query)) {

                    $pesan = "Registrasi berhasil! Silakan login.";
                    $status_pesan = "success";

                    $nama = '';
                    $email = '';

                } else {

                    $pesan = "Registrasi gagal. Silakan coba lagi.";
                    $status_pesan = "error";
                }

                mysqli_stmt_close($query);
            }
        }

        mysqli_stmt_close($cek);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar Akun - CV Builder ATS</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            min-height: 100vh;
            background: #f3f6fc;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
        }

        .auth-container {
            width: 100%;
            max-width: 1100px;
            min-height: 690px;
            background: #ffffff;
            border-radius: 22px;
            overflow: hidden;
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            box-shadow: 0 20px 60px rgba(28, 55, 100, 0.12);
        }

        /* BAGIAN KIRI */

        .auth-banner {
            background: linear-gradient(145deg, #102d63, #1769c2);
            color: white;
            padding: 48px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .auth-banner::before {
            content: "";
            position: absolute;
            width: 320px;
            height: 320px;
            border-radius: 50%;
            background: rgba(255,255,255,0.07);
            top: -120px;
            right: -100px;
        }

        .auth-banner::after {
            content: "";
            position: absolute;
            width: 260px;
            height: 260px;
            border-radius: 50%;
            background: rgba(255,255,255,0.06);
            bottom: -100px;
            left: -90px;
        }

        .brand {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-icon {
            width: 45px;
            height: 45px;
            background: white;
            color: #1769c2;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
        }

        .brand h2 {
            font-size: 19px;
            font-weight: 800;
        }

        .brand p {
            font-size: 11px;
            color: #d5e6ff;
            margin-top: 4px;
        }

        .banner-content {
            position: relative;
            z-index: 2;
            margin-top: 25px;
        }

        .banner-content h1 {
            font-size: 31px;
            line-height: 1.35;
            margin-bottom: 14px;
            font-weight: 800;
        }

        .banner-content p {
            font-size: 14px;
            line-height: 1.8;
            color: #dceaff;
            max-width: 410px;
        }

        /* ILUSTRASI PEREMPUAN DAN LAPTOP */

        .illustration {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 430px;
            margin: 10px auto;
        }

        .illustration svg {
            width: 100%;
            height: auto;
            display: block;
        }

        .banner-footer {
            position: relative;
            z-index: 2;
            color: #d5e6ff;
            font-size: 11px;
        }

        /* BAGIAN KANAN */

        .auth-form {
            padding: 45px 65px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-heading {
            margin-bottom: 25px;
        }

        .form-heading h1 {
            color: #172b4d;
            font-size: 29px;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .form-heading p {
            color: #7b879b;
            font-size: 13px;
            line-height: 1.7;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            color: #273b5c;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .input-box {
            position: relative;
        }

        .input-box > i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #8b9bb3;
            font-size: 15px;
        }

        .input-box input {
            width: 100%;
            height: 49px;
            padding: 0 45px;
            border: 1px solid #dce4ef;
            border-radius: 10px;
            outline: none;
            background: #fbfcfe;
            font-size: 13px;
            color: #243650;
            transition: 0.3s;
        }

        .input-box input:focus {
            border-color: #2674d9;
            background: white;
            box-shadow: 0 0 0 3px rgba(38,116,217,0.10);
        }

        .input-box input::placeholder {
            color: #aab5c4;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #8b9bb3;
            font-size: 15px;
        }

        .message {
            border-radius: 9px;
            padding: 12px 14px;
            font-size: 12px;
            margin-bottom: 17px;
            display: flex;
            align-items: center;
            gap: 9px;
            line-height: 1.5;
        }

        .message.error {
            background: #fff0f0;
            border: 1px solid #ffd4d4;
            color: #d93030;
        }

        .message.success {
            background: #eafaf1;
            border: 1px solid #c6efd7;
            color: #16834a;
        }

        .btn-register {
            width: 100%;
            height: 51px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(100deg, #1769c2, #3188e8);
            color: white;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 5px;
            transition: 0.3s;
            box-shadow: 0 7px 18px rgba(36,112,202,0.22);
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(36,112,202,0.30);
        }

        .login-link {
            text-align: center;
            margin-top: 23px;
            font-size: 13px;
            color: #7b879b;
        }

        .login-link a {
            color: #1769c2;
            font-weight: 700;
            text-decoration: none;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .form-bottom {
            text-align: center;
            color: #a0aabb;
            font-size: 11px;
            margin-top: 30px;
        }

        /* RESPONSIVE */

        @media (max-width: 850px) {
            .auth-container {
                max-width: 550px;
                grid-template-columns: 1fr;
            }

            .auth-banner {
                padding: 35px;
                min-height: 400px;
            }

            .banner-content h1 {
                font-size: 25px;
            }

            .illustration {
                max-width: 300px;
            }

            .auth-form {
                padding: 45px 35px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }

            .auth-banner {
                padding: 28px;
                min-height: 350px;
            }

            .banner-content h1 {
                font-size: 22px;
            }

            .auth-form {
                padding: 35px 25px;
            }

            .form-heading h1 {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

<div class="auth-container">

    <!-- BAGIAN KIRI -->
    <div class="auth-banner">

        <div class="brand">
            <div class="brand-icon">
                <i class="fa-solid fa-file-lines"></i>
            </div>

            <div>
                <h2>CV Builder ATS</h2>
                <p>Build Your Professional Future</p>
            </div>
        </div>

        <div class="banner-content">
            <h1>Mulai Langkah Baru<br>Menuju Karier Impianmu</h1>

            <p>
                Bergabunglah bersama CV Builder ATS dan buat
                CV profesional yang menarik, terstruktur,
                serta ramah sistem Applicant Tracking System.
            </p>
        </div>

        <div class="illustration">

            <svg viewBox="0 0 500 350"
                 xmlns="http://www.w3.org/2000/svg">

                <circle cx="250" cy="175" r="145"
                        fill="#ffffff" opacity="0.12"/>

                <circle cx="250" cy="175" r="115"
                        fill="#ffffff" opacity="0.08"/>

                <circle cx="90" cy="95" r="8" fill="#ffd166"/>
                <circle cx="405" cy="90" r="10" fill="#8ed8ff"/>
                <circle cx="410" cy="250" r="7" fill="#ffd166"/>

                <path d="M100 135 L115 135 L115 150"
                      stroke="#ffffff" stroke-width="3"
                      fill="none" opacity="0.7"/>

                <path d="M380 145 L395 145 L395 160"
                      stroke="#ffffff" stroke-width="3"
                      fill="none" opacity="0.7"/>

                <!-- Meja -->
                <rect x="85" y="278" width="330" height="13"
                      rx="6" fill="#d9eaff"/>

                <rect x="115" y="291" width="12" height="35"
                      rx="3" fill="#b5d5f5"/>

                <rect x="373" y="291" width="12" height="35"
                      rx="3" fill="#b5d5f5"/>

                <!-- Kursi -->
                <rect x="160" y="155" width="180" height="125"
                      rx="35" fill="#ffca85"/>

                <rect x="173" y="170" width="155" height="100"
                      rx="25" fill="#f5a95f"/>

                <!-- Rambut belakang -->
                <path d="M170 95
                         C150 25 280 15 310 85
                         C330 135 315 200 280 210
                         L185 190 Z"
                      fill="#342b3b"/>

                <path d="M185 88
                         C185 35 280 35 295 90
                         L285 160 L185 155 Z"
                      fill="#3d3040"/>

                <!-- Leher -->
                <rect x="222" y="150" width="48" height="55"
                      rx="18" fill="#f5bd91"/>

                <!-- Wajah -->
                <ellipse cx="247" cy="119" rx="58" ry="69"
                         fill="#ffd0a8"/>

                <!-- Rambut depan -->
                <path d="M190 110
                         C170 45 220 36 265 43
                         C305 50 315 90 295 120
                         C280 94 265 83 240 82
                         C225 110 205 115 190 110 Z"
                      fill="#342b3b"/>

                <path d="M190 105
                         C175 145 180 190 205 195
                         L195 130 Z"
                      fill="#342b3b"/>

                <!-- Mata -->
                <ellipse cx="226" cy="122" rx="4" ry="5"
                         fill="#493b3b"/>

                <ellipse cx="269" cy="122" rx="4" ry="5"
                         fill="#493b3b"/>

                <!-- Senyum -->
                <path d="M235 145 Q247 155 260 145"
                      stroke="#bd6f65" stroke-width="3"
                      fill="none" stroke-linecap="round"/>

                <!-- Badan -->
                <path d="M205 185
                         C165 190 145 225 145 278
                         L350 278
                         C345 220 320 190 270 185 Z"
                      fill="#edf5ff"/>

                <path d="M225 187 L247 220 L270 187"
                      fill="#4b8fe3"/>

                <!-- Lengan -->
                <path d="M177 207
                         C150 220 155 245 195 265
                         L215 247
                         C195 232 193 220 205 207"
                      fill="#ffd0a8"/>

                <path d="M310 205
                         C345 215 345 240 310 260
                         L290 243
                         C310 228 305 215 290 207"
                      fill="#ffd0a8"/>

                <!-- Laptop -->
                <rect x="145" y="230" width="210" height="9"
                      rx="4" fill="#344b69"/>

                <path d="M165 228 L175 155
                         Q177 148 185 148
                         L315 148
                         Q323 148 325 155
                         L335 228 Z"
                      fill="#e8f2ff"/>

                <path d="M180 219 L188 160
                         L312 160 L320 219 Z"
                      fill="#317cc8"/>

                <rect x="198" y="171" width="105" height="7"
                      rx="3" fill="#ffffff" opacity="0.9"/>

                <rect x="198" y="185" width="75" height="5"
                      rx="2" fill="#b9dcff"/>

                <rect x="198" y="197" width="90" height="5"
                      rx="2" fill="#b9dcff"/>

                <circle cx="250" cy="210" r="7"
                        fill="#ffffff" opacity="0.9"/>

                <!-- Tangan -->
                <path d="M195 249 Q210 237 230 242"
                      stroke="#ffd0a8" stroke-width="12"
                      fill="none" stroke-linecap="round"/>

                <path d="M310 249 Q290 237 275 242"
                      stroke="#ffd0a8" stroke-width="12"
                      fill="none" stroke-linecap="round"/>

                <!-- Bintang -->
                <path d="M110 190 L115 203 L128 208
                         L115 213 L110 226 L105 213
                         L92 208 L105 203 Z"
                      fill="#ffd166"/>

                <path d="M390 175 L394 185 L404 189
                         L394 193 L390 203 L386 193
                         L376 189 L386 185 Z"
                      fill="#ffffff"/>

            </svg>

        </div>

        <div class="banner-footer">
            © <?php echo date('Y'); ?> CV Builder ATS. All rights reserved.
        </div>

    </div>

    <!-- BAGIAN KANAN -->
    <div class="auth-form">

        <div class="form-heading">
            <h1>Buat Akun Baru</h1>

            <p>
                Lengkapi informasi berikut untuk membuat
                akun dan mulai menyusun CV profesional Anda.
            </p>
        </div>

        <?php if ($pesan !== ''): ?>

            <div class="message <?php echo $status_pesan; ?>">

                <?php if ($status_pesan === 'success'): ?>
                    <i class="fa-solid fa-circle-check"></i>
                <?php else: ?>
                    <i class="fa-solid fa-circle-exclamation"></i>
                <?php endif; ?>

                <?php echo htmlspecialchars($pesan); ?>

            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <!-- NAMA -->
            <div class="form-group">
                <label for="nama">Nama Lengkap</label>

                <div class="input-box">
                    <i class="fa-regular fa-user"></i>

                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        placeholder="Masukkan nama lengkap"
                        value="<?php echo htmlspecialchars($nama); ?>"
                        autocomplete="name"
                        required
                    >
                </div>
            </div>

            <!-- EMAIL -->
            <div class="form-group">
                <label for="email">Email Address</label>

                <div class="input-box">
                    <i class="fa-regular fa-envelope"></i>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Masukkan email"
                        value="<?php echo htmlspecialchars($email); ?>"
                        autocomplete="email"
                        required
                    >
                </div>
            </div>

            <!-- PASSWORD -->
            <div class="form-group">
                <label for="password">Password</label>

                <div class="input-box">
                    <i class="fa-solid fa-lock"></i>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Minimal 8 karakter"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                    <span class="toggle-password"
                          onclick="togglePassword('password', 'eyePassword')">

                        <i class="fa-regular fa-eye"
                           id="eyePassword"></i>

                    </span>
                </div>
            </div>

            <!-- KONFIRMASI PASSWORD -->
            <div class="form-group">
                <label for="konfirmasi_password">
                    Konfirmasi Password
                </label>

                <div class="input-box">
                    <i class="fa-solid fa-shield-halved"></i>

                    <input
                        type="password"
                        id="konfirmasi_password"
                        name="konfirmasi_password"
                        placeholder="Ulangi password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                    <span class="toggle-password"
                          onclick="togglePassword('konfirmasi_password', 'eyeKonfirmasi')">

                        <i class="fa-regular fa-eye"
                           id="eyeKonfirmasi"></i>

                    </span>
                </div>
            </div>

            <button type="submit" class="btn-register">
                Buat Akun
                <i class="fa-solid fa-arrow-right"
                   style="margin-left:8px;"></i>
            </button>

        </form>

        <div class="login-link">
            Sudah memiliki akun?
            <a href="login.php">Login di sini</a>
        </div>

        <div class="form-bottom">
            CV Builder ATS - Create Your Professional CV
        </div>

    </div>

</div>

<script>
function togglePassword(inputId, iconId) {

    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);

    if (input.type === "password") {

        input.type = "text";

        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");

    } else {

        input.type = "password";

        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    }
}
</script>

</body>
</html>
