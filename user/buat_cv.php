
<?php
session_start();

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role_id']) ||
    $_SESSION['role_id'] != 2
) {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../koneksi.php';

// ======================================
// DATA USER DAN FOTO PROFIL
// ======================================
$user_id = (int) $_SESSION['user_id'];

$stmtUser = mysqli_prepare($conn, "
    SELECT nama, email, foto_profil
    FROM users
    WHERE user_id = ?
    LIMIT 1
");

mysqli_stmt_bind_param($stmtUser, "i", $user_id);
mysqli_stmt_execute($stmtUser);

$data_user = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmtUser)
);

mysqli_stmt_close($stmtUser);

if (!$data_user) {
    die("Data pengguna tidak ditemukan.");
}

$nama_user = $data_user['nama'] ?? 'Pengguna';
$foto = $data_user['foto_profil'] ?? '';

$foto_path = "uploads/profil/" . rawurlencode($foto);

$foto_tersedia = (
    $foto !== '' &&
    is_file(__DIR__ . "/uploads/profil/" . basename($foto))
);

// ======================================
// AMBIL TEMPLATE AKTIF
// ======================================
$template = mysqli_query(
    $conn,
    "SELECT template_id, nama_template, deskripsi
     FROM template
     WHERE status = 'aktif'
     ORDER BY template_id ASC"
);

if (!$template) {
    die("Gagal mengambil template: " . mysqli_error($conn));
}

$daftar_template = [];

while ($row = mysqli_fetch_assoc($template)) {
    $daftar_template[] = $row;
}

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Buat CV - CV Builder ATS</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f4f7fc;
    color: #29384d;
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */
.sidebar {
    width: 250px;
    background: #173b70;
    color: white;
    position: fixed;
    left: 0;
    top: 0;
    bottom: 0;
    padding: 27px 18px;
}

.logo {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 0 8px 25px;
    border-bottom: 1px solid rgba(255,255,255,.15);
}

.logo-icon {
    width: 42px;
    height: 42px;
    background: white;
    color: #2365b5;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 19px;
}

.logo h2 {
    font-size: 16px;
}

.logo p {
    color: #c5d7ef;
    font-size: 11px;
    margin-top: 4px;
}

.menu-title {
    font-size: 11px;
    color: #a9c1e1;
    margin: 30px 10px 13px;
    letter-spacing: 1px;
    font-weight: 600;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 13px;
    text-decoration: none;
    color: #d9e6f7;
    padding: 13px 14px;
    border-radius: 9px;
    margin-bottom: 7px;
    font-size: 14px;
    transition: .2s;
}

.menu a:hover {
    background: rgba(255,255,255,.12);
}

.menu a.active {
    background: white;
    color: #1d579e;
    font-weight: 600;
}

.menu-icon {
    width: 21px;
    text-align: center;
    font-size: 18px;
}

/* KONTEN */
.main {
    margin-left: 250px;
    width: calc(100% - 250px);
    padding: 35px 42px;
}

/* HEADER */
.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 18px;
    margin-bottom: 27px;
}

.header h1 {
    color: #183c70;
    font-size: 25px;
    margin-bottom: 7px;
}

.header p {
    font-size: 13px;
    color: #8592a4;
}

.header-right {
    display: flex;
    align-items: center;
    gap: 15px;
}

.header-label {
    padding: 10px 16px;
    border-radius: 9px;
    background: white;
    border: 1px solid #e5ebf3;
    color: #315b91;
    font-size: 13px;
}

/* PROFIL HEADER */
.user-profile {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 7px 12px 7px 7px;
    background: white;
    border: 1px solid #e5ebf3;
    border-radius: 10px;
    color: #294b76;
    font-size: 12px;
}

.user-avatar {
    width: 38px;
    height: 38px;
    min-width: 38px;
    border-radius: 50%;
    background: #dceaff;
    color: #0756b7;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    font-weight: bold;
    overflow: hidden;
}

.user-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}

/* FORM */
.form-container {
    max-width: 1100px;
    margin: auto;
}

.progress-card,
.step-navigation,
.form-card {
    background: white;
    border: 1px solid #e5ebf3;
    border-radius: 13px;
}

.progress-card {
    padding: 22px 25px;
    margin-bottom: 18px;
}

.progress-top {
    display: flex;
    justify-content: space-between;
    margin-bottom: 14px;
}

.progress-top strong {
    color: #244a7d;
    font-size: 14px;
}

.progress-number {
    color: #2875c7;
    font-size: 13px;
    font-weight: 600;
}

.progress-track {
    height: 8px;
    border-radius: 20px;
    background: #e9eff7;
    overflow: hidden;
}

.progress-fill {
    width: 11.11%;
    height: 100%;
    background: #2875c7;
    transition: .3s;
}

.step-navigation {
    display: grid;
    grid-template-columns: repeat(9, 1fr);
    gap: 8px;
    padding: 20px 13px;
    margin-bottom: 18px;
}

.step-indicator {
    text-align: center;
    color: #98a4b4;
    font-size: 10px;
}

.step-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #edf1f6;
    color: #7c8ba0;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 8px;
    font-size: 12px;
    font-weight: 600;
}

.step-indicator.active {
    color: #2368b2;
    font-weight: 600;
}

.step-indicator.active .step-circle {
    background: #2875c7;
    color: white;
}

.step-indicator.done .step-circle {
    background: #dcecff;
    color: #2368b2;
}

.form-card {
    padding: 30px;
    min-height: 440px;
}

.step-panel {
    display: none;
}

.step-panel.active {
    display: block;
    animation: fade .25s ease;
}

@keyframes fade {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.section-heading {
    border-bottom: 1px solid #edf0f5;
    padding-bottom: 20px;
    margin-bottom: 25px;
}

.section-heading h2 {
    font-size: 20px;
    color: #244a7d;
    margin-bottom: 8px;
}

.section-heading p {
    color: #8491a3;
    font-size: 13px;
    line-height: 1.6;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 21px 24px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group.full {
    grid-column: 1 / -1;
}

.form-group label {
    font-size: 13px;
    font-weight: 600;
    color: #354a65;
}

.required {
    color: #e05252;
}

.optional {
    color: #9aa6b5;
    font-size: 11px;
    font-weight: normal;
}

input, select, textarea {
    width: 100%;
    border: 1px solid #dce4ee;
    border-radius: 8px;
    padding: 12px 13px;
    background: white;
    color: #34445a;
    font-family: inherit;
    font-size: 13px;
    outline: none;
}

input:focus, select:focus, textarea:focus {
    border-color: #4389d2;
    box-shadow: 0 0 0 3px rgba(67,137,210,.1);
}

textarea {
    min-height: 115px;
    resize: vertical;
    line-height: 1.6;
}

input[type="file"] {
    background: #f8fafd;
    padding: 10px;
}

.help-text {
    color: #98a3b2;
    font-size: 11px;
}

/* KETERAMPILAN */
.skill-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.skill-item {
    padding: 20px;
    border: 1px solid #e1e8f1;
    background: #fafcff;
    border-radius: 10px;
}

.skill-item-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 17px;
    align-items: center;
}

.skill-item-header strong {
    color: #315987;
    font-size: 13px;
}

.btn-remove {
    border: none;
    background: #fff0f0;
    color: #d44b4b;
    padding: 7px 11px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 11px;
}

.btn-add {
    margin-top: 16px;
    border: 1px dashed #4389d2;
    background: #f2f8ff;
    color: #286bb0;
    padding: 12px 16px;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
}

/* TEMPLATE */
.template-list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.template-card {
    display: block;
    border: 1px solid #dce5f0;
    border-radius: 10px;
    padding: 19px;
    cursor: pointer;
    background: white;
}

.template-card:hover {
    border-color: #6ca1d8;
}

.template-card.selected {
    border: 2px solid #2875c7;
    background: #f3f8ff;
    padding: 18px;
}

.template-card input {
    width: auto;
    margin-right: 7px;
    accent-color: #2875c7;
}

.template-card strong {
    color: #2d4e75;
    font-size: 14px;
}

.template-card p {
    color: #8592a3;
    font-size: 12px;
    line-height: 1.6;
    margin: 10px 0 0 24px;
}

.template-empty {
    padding: 20px;
    background: #fff8e8;
    border-radius: 8px;
    color: #94702b;
    font-size: 13px;
}

/* FOOTER FORM */
.form-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid #edf0f5;
}

.btn {
    padding: 12px 21px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 9px;
}

.btn-prev {
    background: #edf1f6;
    color: #53657b;
}

.btn-next, .btn-submit {
    background: #2875c7;
    color: white;
}

.btn-next:hover, .btn-submit:hover {
    background: #1d5fa7;
}

.btn-submit:disabled {
    background: #aabbd0;
    cursor: not-allowed;
}

.back-dashboard {
    display: inline-block;
    margin-top: 20px;
    color: #4679b4;
    font-size: 13px;
    text-decoration: none;
}

@media(max-width: 900px) {
    .sidebar {
        width: 210px;
    }

    .main {
        margin-left: 210px;
        width: calc(100% - 210px);
        padding: 25px;
    }

    .step-navigation {
        grid-template-columns: repeat(5, 1fr);
        row-gap: 16px;
    }
}

@media(max-width: 650px) {
    .layout {
        display: block;
    }

    .sidebar {
        position: relative;
        width: 100%;
        min-height: auto;
    }

    .main {
        margin-left: 0;
        width: 100%;
        padding: 20px 13px;
    }

    .header {
        align-items: flex-start;
        flex-direction: column;
    }

    .header-right {
        width: 100%;
        flex-wrap: wrap;
    }

    .form-grid, .template-list {
        grid-template-columns: 1fr;
    }

    .step-navigation {
        grid-template-columns: repeat(3, 1fr);
    }

    .form-card {
        padding: 20px 15px;
    }
}

</style>

</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="logo">
            <div class="logo-icon">CV</div>
            <div>
                <h2>CV Builder ATS</h2>
                <p>Professional Resume Maker</p>
            </div>
        </div>

        <div class="menu-title">MENU UTAMA</div>

        <nav class="menu">

            <a href="dashboard.php">
                <span class="menu-icon">⌂</span>
                Dashboard
            </a>

            <a href="buat_cv.php" class="active">
                <span class="menu-icon">＋</span>
                Buat CV
            </a>

            <a href="riwayat_cv.php">
                <span class="menu-icon">▤</span>
                Riwayat CV
            </a>

            <a href="pengaturan.php">
                <span class="menu-icon">⚙</span>
                Pengaturan Akun
            </a>

        </nav>

    </aside>


    <main class="main">

        <div class="header">

            <div>
                <h1>Buat CV Baru</h1>
                <p>Lengkapi informasi secara bertahap untuk membuat CV profesional.</p>
            </div>

            <div class="header-right">

                <div class="header-label">
                    CV Builder ATS
                </div>

                <!-- FOTO PROFIL DAN NAMA USER -->
                <div class="user-profile">

                    <div class="user-avatar">

                        <?php if ($foto_tersedia): ?>

                            <img
                                src="<?= e($foto_path) ?>"
                                alt="Foto Profil"
                            >

                        <?php else: ?>

                            <?= e(strtoupper(substr($nama_user, 0, 1))) ?>

                        <?php endif; ?>

                    </div>

                    <strong><?= e($nama_user) ?> ⌄</strong>

                </div>

            </div>

        </div>


        <div class="form-container">

            <form
                id="formCV"
                action="simpan_cv.php"
                method="POST"
                enctype="multipart/form-data"
            >

                <div class="progress-card">

                    <div class="progress-top">
                        <strong id="judulTahap">1. Informasi Pribadi</strong>
                        <span class="progress-number" id="nomorTahap">1 dari 9</span>
                    </div>

                    <div class="progress-track">
                        <div class="progress-fill" id="progressFill"></div>
                    </div>

                </div>


                <div class="step-navigation">

                    <?php
                    $namaTahap = [
                        'Pribadi',
                        'Profil',
                        'Pendidikan',
                        'Kerja',
                        'Organisasi',
                        'Skill',
                        'Sertifikat',
                        'Proyek',
                        'Template'
                    ];

                    foreach ($namaTahap as $i => $nama):
                    ?>

                        <div class="step-indicator <?= $i === 0 ? 'active' : ''; ?>">
                            <div class="step-circle"><?= $i + 1; ?></div>
                            <?= e($nama); ?>
                        </div>

                    <?php endforeach; ?>

                </div>


                <div class="form-card">

                    <!-- 1 INFORMASI PRIBADI -->
                    <section class="step-panel active" data-title="Informasi Pribadi">

                        <div class="section-heading">
                            <h2>1. Informasi Pribadi</h2>
                            <p>Masukkan informasi dasar yang akan ditampilkan pada CV.</p>
                        </div>

                        <div class="form-grid">

                            <div class="form-group full">
                                <label>Judul CV <span class="required">*</span></label>
                                <input type="text" name="judul_cv" placeholder="Contoh: CV Web Developer" required>
                            </div>

                            <div class="form-group">
                                <label>Nama Lengkap <span class="required">*</span></label>
                                <input type="text" name="nama_lengkap" placeholder="Nama lengkap" required>
                            </div>

                            <div class="form-group">
                                <label>Email <span class="required">*</span></label>
                                <input type="email" name="email_cv" placeholder="nama@email.com" required>
                            </div>

                            <div class="form-group">
                                <label>Nomor HP <span class="required">*</span></label>
                                <input type="text" name="nomor_hp" placeholder="08xxxxxxxxxx" required>
                            </div>

                            <div class="form-group">
                                <label>Kota</label>
                                <input type="text" name="kota" placeholder="Kota">
                            </div>

                            <div class="form-group full">
                                <label>Alamat</label>
                                <textarea name="alamat" placeholder="Alamat tempat tinggal"></textarea>
                            </div>

                            <div class="form-group">
                                <label>LinkedIn <span class="optional">(Opsional)</span></label>
                                <input type="url" name="linkedin" placeholder="https://linkedin.com/in/...">
                            </div>

                            <div class="form-group">
                                <label>Portofolio <span class="optional">(Opsional)</span></label>
                                <input type="url" name="portofolio" placeholder="https://...">
                            </div>

                            <div class="form-group full">
                                <label>Foto Profil <span class="optional">(Opsional)</span></label>
                                <input type="file" name="foto" accept=".jpg,.jpeg,.png">
                                <span class="help-text">Format JPG, JPEG, dan PNG.</span>
                            </div>

                        </div>

                    </section>


                    <!-- 2 PROFIL SINGKAT -->
                    <section class="step-panel" data-title="Profil Singkat">

                        <div class="section-heading">
                            <h2>2. Profil Singkat</h2>
                            <p>Ceritakan gambaran singkat mengenai diri dan kemampuan Anda.</p>
                        </div>

                        <div class="form-grid">
                            <div class="form-group full">
                                <label>Deskripsi Diri</label>
                                <textarea name="profil_singkat" rows="7" placeholder="Ceritakan tentang diri, latar belakang, dan kemampuan Anda..."></textarea>
                            </div>
                        </div>

                    </section>


                    <!-- 3 PENDIDIKAN -->
                    <section class="step-panel" data-title="Pendidikan">

                        <div class="section-heading">
                            <h2>3. Pendidikan</h2>
                            <p>Masukkan riwayat pendidikan Anda.</p>
                        </div>

                        <div class="form-grid">

                            <div class="form-group">
                                <label>Nama Institusi</label>
                                <input type="text" name="nama_institusi" placeholder="Nama sekolah atau universitas">
                            </div>

                            <div class="form-group">
                                <label>Jurusan</label>
                                <input type="text" name="jurusan" placeholder="Nama jurusan">
                            </div>

                            <div class="form-group">
                                <label>Jenjang Pendidikan</label>
                                <select name="jenjang">
                                    <option value="">Pilih Jenjang</option>
                                    <option value="SMA/SMK">SMA/SMK</option>
                                    <option value="D3">D3</option>
                                    <option value="D4">D4</option>
                                    <option value="S1">S1</option>
                                    <option value="S2">S2</option>
                                    <option value="S3">S3</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Tahun Masuk</label>
                                <input type="number" name="tahun_masuk" placeholder="2022">
                            </div>

                            <div class="form-group">
                                <label>Tahun Selesai</label>
                                <input type="number" name="tahun_selesai" placeholder="2026">
                            </div>

                            <div class="form-group">
                                <label>IPK <span class="optional">(Opsional)</span></label>
                                <input type="number" name="ipk" min="0" max="4" step="0.01" placeholder="3.75">
                            </div>

                        </div>

                    </section>


                    <!-- 4 PENGALAMAN KERJA -->
                    <section class="step-panel" data-title="Pengalaman Kerja">

                        <div class="section-heading">
                            <h2>4. Pengalaman Kerja</h2>
                            <p>Masukkan pengalaman kerja atau magang jika ada.</p>
                        </div>

                        <div class="form-grid">

                            <div class="form-group">
                                <label>Nama Perusahaan</label>
                                <input type="text" name="nama_perusahaan" placeholder="Nama perusahaan">
                            </div>

                            <div class="form-group">
                                <label>Posisi</label>
                                <input type="text" name="posisi" placeholder="Contoh: Web Developer">
                            </div>

                            <div class="form-group">
                                <label>Lokasi</label>
                                <input type="text" name="lokasi_kerja" placeholder="Lokasi pekerjaan">
                            </div>

                            <div class="form-group">
                                <label>Tanggal Mulai</label>
                                <input type="date" name="tanggal_mulai_kerja">
                            </div>

                            <div class="form-group">
                                <label>Tanggal Selesai</label>
                                <input type="date" name="tanggal_selesai_kerja">
                            </div>

                            <div class="form-group full">
                                <label>Deskripsi Pekerjaan</label>
                                <textarea name="deskripsi_kerja" placeholder="Jelaskan pekerjaan dan tanggung jawab..."></textarea>
                            </div>

                        </div>

                    </section>


                    <!-- 5 ORGANISASI -->
                    <section class="step-panel" data-title="Pengalaman Organisasi">

                        <div class="section-heading">
                            <h2>5. Pengalaman Organisasi</h2>
                            <p>Tambahkan pengalaman organisasi atau kepanitiaan.</p>
                        </div>

                        <div class="form-grid">

                            <div class="form-group">
                                <label>Nama Organisasi</label>
                                <input type="text" name="nama_organisasi" placeholder="Nama organisasi">
                            </div>

                            <div class="form-group">
                                <label>Jabatan</label>
                                <input type="text" name="jabatan_organisasi" placeholder="Contoh: Sekretaris">
                            </div>

                            <div class="form-group">
                                <label>Tanggal Mulai</label>
                                <input type="date" name="tanggal_mulai_organisasi">
                            </div>

                            <div class="form-group">
                                <label>Tanggal Selesai</label>
                                <input type="date" name="tanggal_selesai_organisasi">
                            </div>

                            <div class="form-group full">
                                <label>Deskripsi Kegiatan</label>
                                <textarea name="deskripsi_organisasi" placeholder="Jelaskan kegiatan dan tanggung jawab..."></textarea>
                            </div>

                        </div>

                    </section>


                    <!-- 6 KETERAMPILAN -->
                    <section class="step-panel" data-title="Keterampilan">

                        <div class="section-heading">
                            <h2>6. Keterampilan</h2>
                            <p>Tambahkan keterampilan yang Anda kuasai.</p>
                        </div>

                        <div class="skill-list" id="daftar-keterampilan">

                            <div class="skill-item">

                                <div class="skill-item-header">
                                    <strong>Keterampilan 1</strong>
                                    <button type="button" class="btn-remove" onclick="hapusKeterampilan(this)">Hapus</button>
                                </div>

                                <div class="form-grid">

                                    <div class="form-group">
                                        <label>Nama Keterampilan</label>
                                        <input type="text" name="nama_keterampilan[]" placeholder="Contoh: HTML">
                                    </div>

                                    <div class="form-group">
                                        <label>Jenis Keterampilan</label>
                                        <select name="jenis_keterampilan[]">
                                            <option value="">Pilih Jenis</option>
                                            <option value="Hard Skill">Hard Skill</option>
                                            <option value="Soft Skill">Soft Skill</option>
                                        </select>
                                    </div>

                                </div>

                            </div>

                        </div>

                        <button type="button" class="btn-add" onclick="tambahKeterampilan()">
                            + Tambah Keterampilan
                        </button>

                    </section>


                    <!-- 7 SERTIFIKAT -->
                    <section class="step-panel" data-title="Sertifikat">

                        <div class="section-heading">
                            <h2>7. Sertifikat</h2>
                            <p>Tambahkan sertifikat yang pernah diperoleh.</p>
                        </div>

                        <div class="form-grid">

                            <div class="form-group">
                                <label>Nama Sertifikat</label>
                                <input type="text" name="nama_sertifikat" placeholder="Nama sertifikat">
                            </div>

                            <div class="form-group">
                                <label>Penerbit</label>
                                <input type="text" name="penerbit" placeholder="Nama penerbit">
                            </div>

                            <div class="form-group">
                                <label>Tahun</label>
                                <input type="number" name="tahun_sertifikat" placeholder="2025">
                            </div>

                            <div class="form-group">
                                <label>Foto Sertifikat</label>
                                <input type="file" name="foto_sertifikat" accept=".jpg,.jpeg,.png">
                                <span class="help-text">Format JPG, JPEG, atau PNG.</span>
                            </div>

                        </div>

                    </section>


                    <!-- 8 PROYEK -->
                    <section class="step-panel" data-title="Proyek">

                        <div class="section-heading">
                            <h2>8. Proyek</h2>
                            <p>Masukkan proyek yang pernah dikerjakan.</p>
                        </div>

                        <div class="form-grid">

                            <div class="form-group">
                                <label>Nama Proyek</label>
                                <input type="text" name="nama_proyek" placeholder="Nama proyek">
                            </div>

                            <div class="form-group">
                                <label>Peran dalam Proyek</label>
                                <input type="text" name="peran_proyek" placeholder="Contoh: Programmer">
                            </div>

                            <div class="form-group full">
                                <label>Deskripsi Proyek</label>
                                <textarea name="deskripsi_proyek" placeholder="Jelaskan proyek yang dikerjakan..."></textarea>
                            </div>

                            <div class="form-group full">
                                <label>Teknologi yang Digunakan</label>
                                <input type="text" name="teknologi_proyek" placeholder="PHP, MySQL, HTML, CSS">
                            </div>

                        </div>

                    </section>


                    <!-- 9 PILIH TEMPLATE -->
                    <section class="step-panel" data-title="Pilih Template CV">

                        <div class="section-heading">
                            <h2>9. Pilih Template CV</h2>
                            <p>Pilih desain CV yang ingin digunakan.</p>
                        </div>

                        <?php if (count($daftar_template) > 0): ?>

                            <div class="template-list">

                                <?php foreach ($daftar_template as $data): ?>

                                    <label class="template-card">

                                        <div>
                                            <input
                                                type="radio"
                                                name="template_id"
                                                value="<?= e($data['template_id']); ?>"
                                                required
                                            >

                                            <strong><?= e($data['nama_template']); ?></strong>
                                        </div>

                                        <p><?= e($data['deskripsi']); ?></p>

                                    </label>

                                <?php endforeach; ?>

                            </div>

                        <?php else: ?>

                            <div class="template-empty">
                                Belum ada template aktif. Silakan hubungi admin.
                            </div>

                        <?php endif; ?>

                    </section>


                    <div class="form-footer">

                        <button
                            type="button"
                            class="btn btn-prev"
                            id="btnPrev"
                            onclick="tahapSebelumnya()"
                            style="visibility:hidden;"
                        >
                            ← Sebelumnya
                        </button>

                        <button
                            type="button"
                            class="btn btn-next"
                            id="btnNext"
                            onclick="tahapSelanjutnya()"
                        >
                            Selanjutnya →
                        </button>

                        <button
                            type="submit"
                            class="btn btn-submit"
                            id="btnSubmit"
                            style="display:none;"
                            <?= count($daftar_template) === 0 ? 'disabled' : ''; ?>
                        >
                            Simpan CV ✓
                        </button>

                    </div>

                </div>

            </form>

            <a href="dashboard.php" class="back-dashboard">
                ← Kembali ke Dashboard
            </a>

        </div>

    </main>

</div>


<script>

let tahapAktif = 0;

const semuaTahap = document.querySelectorAll('.step-panel');
const semuaIndikator = document.querySelectorAll('.step-indicator');

const judulTahap = document.getElementById('judulTahap');
const nomorTahap = document.getElementById('nomorTahap');
const progressFill = document.getElementById('progressFill');

const btnPrev = document.getElementById('btnPrev');
const btnNext = document.getElementById('btnNext');
const btnSubmit = document.getElementById('btnSubmit');

const formCV = document.getElementById('formCV');

const totalTahap = semuaTahap.length;

const daftarJudul = [
    "Informasi Pribadi",
    "Profil Singkat",
    "Pendidikan",
    "Pengalaman Kerja",
    "Pengalaman Organisasi",
    "Keterampilan",
    "Sertifikat",
    "Proyek",
    "Pilih Template CV"
];

function tampilkanTahap(index) {

    semuaTahap.forEach((tahap, i) => {
        tahap.classList.toggle('active', i === index);
    });

    semuaIndikator.forEach((indikator, i) => {

        indikator.classList.remove('active', 'done');

        if (i === index) {
            indikator.classList.add('active');
        } else if (i < index) {
            indikator.classList.add('done');
        }

    });

    judulTahap.textContent =
        (index + 1) + ". " + daftarJudul[index];

    nomorTahap.textContent =
        (index + 1) + " dari " + totalTahap;

    progressFill.style.width =
        ((index + 1) / totalTahap * 100) + "%";

    btnPrev.style.visibility =
        index === 0 ? 'hidden' : 'visible';

    if (index === totalTahap - 1) {
        btnNext.style.display = 'none';
        btnSubmit.style.display = 'inline-flex';
    } else {
        btnNext.style.display = 'inline-flex';
        btnSubmit.style.display = 'none';
    }

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}

function periksaTahap() {

    const tahapSekarang = semuaTahap[tahapAktif];

    const inputWajib =
        tahapSekarang.querySelectorAll('[required]');

    for (const input of inputWajib) {

        if (!input.checkValidity()) {
            input.reportValidity();
            return false;
        }

    }

    return true;
}

function tahapSelanjutnya() {

    if (!periksaTahap()) {
        return;
    }

    if (tahapAktif < totalTahap - 1) {
        tahapAktif++;
        tampilkanTahap(tahapAktif);
    }

}

function tahapSebelumnya() {

    if (tahapAktif > 0) {
        tahapAktif--;
        tampilkanTahap(tahapAktif);
    }

}

function tambahKeterampilan() {

    const daftar =
        document.getElementById('daftar-keterampilan');

    const jumlah =
        daftar.querySelectorAll('.skill-item').length + 1;

    const item = document.createElement('div');
    item.className = 'skill-item';

    const header = document.createElement('div');
    header.className = 'skill-item-header';

    const judul = document.createElement('strong');
    judul.textContent = 'Keterampilan ' + jumlah;

    const tombol = document.createElement('button');
    tombol.type = 'button';
    tombol.className = 'btn-remove';
    tombol.textContent = 'Hapus';

    tombol.onclick = function() {
        hapusKeterampilan(this);
    };

    header.appendChild(judul);
    header.appendChild(tombol);

    const grid = document.createElement('div');
    grid.className = 'form-grid';

    grid.innerHTML = `
        <div class="form-group">
            <label>Nama Keterampilan</label>
            <input type="text" name="nama_keterampilan[]" placeholder="Contoh: CSS">
        </div>

        <div class="form-group">
            <label>Jenis Keterampilan</label>
            <select name="jenis_keterampilan[]">
                <option value="">Pilih Jenis</option>
                <option value="Hard Skill">Hard Skill</option>
                <option value="Soft Skill">Soft Skill</option>
            </select>
        </div>
    `;

    item.appendChild(header);
    item.appendChild(grid);

    daftar.appendChild(item);

}

function hapusKeterampilan(tombol) {

    const daftar =
        document.getElementById('daftar-keterampilan');

    if (daftar.querySelectorAll('.skill-item').length <= 1) {
        alert('Minimal tersedia satu kolom keterampilan.');
        return;
    }

    tombol.closest('.skill-item').remove();

}

document.querySelectorAll('input[name="template_id"]').forEach(input => {

    input.addEventListener('change', function() {

        document.querySelectorAll('.template-card').forEach(kartu => {
            kartu.classList.remove('selected');
        });

        this.closest('.template-card').classList.add('selected');

    });

});

formCV.addEventListener('submit', function(event) {

    if (tahapAktif !== totalTahap - 1) {
        event.preventDefault();
        tahapSelanjutnya();
        return;
    }

    if (!formCV.checkValidity()) {
        event.preventDefault();
        formCV.reportValidity();
    }

});

tampilkanTahap(0);

</script>

</body>
</html>
