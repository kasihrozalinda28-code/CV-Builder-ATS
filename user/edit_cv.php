
<?php
session_start();
require_once "../koneksi.php";

// ==================================================
// 1. CEK LOGIN USER
// ==================================================
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role_id']) ||
    $_SESSION['role_id'] != 2
) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: riwayat_cv.php");
    exit;
}

$cv_id = (int) $_GET['id'];

// ==================================================
// 2. FUNGSI MENGAMBIL SATU DATA
// ==================================================
function ambilSatu($conn, $sql, $types = "", ...$params)
{
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die("Query gagal: " . mysqli_error($conn));
    }

    if ($types !== "") {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return $data ?: [];
}

// ==================================================
// 3. FUNGSI MENGAMBIL BANYAK DATA
// ==================================================
function ambilBanyak($conn, $sql, $types = "", ...$params)
{
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die("Query gagal: " . mysqli_error($conn));
    }

    if ($types !== "") {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $data = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }

    mysqli_stmt_close($stmt);

    return $data;
}

// ==================================================
// 4. MENGAMBIL DATA CV UTAMA
// ==================================================
$cv = ambilSatu(
    $conn,
    "SELECT * FROM cv WHERE cv_id = ? AND user_id = ?",
    "ii",
    $cv_id,
    $user_id
);

if (empty($cv)) {
    die("CV tidak ditemukan atau bukan milik akun kamu.");
}

// ==================================================
// 5. MENGAMBIL DATA PENDIDIKAN
// ==================================================
$pendidikan = ambilSatu(
    $conn,
    "SELECT * FROM pendidikan WHERE cv_id = ? LIMIT 1",
    "i",
    $cv_id
);

// ==================================================
// 6. MENGAMBIL DATA PENGALAMAN KERJA
// ==================================================
$pengalaman = ambilSatu(
    $conn,
    "SELECT * FROM pengalaman_kerja WHERE cv_id = ? LIMIT 1",
    "i",
    $cv_id
);

// ==================================================
// 7. MENGAMBIL DATA ORGANISASI
// ==================================================
$organisasi = ambilSatu(
    $conn,
    "SELECT * FROM organisasi WHERE cv_id = ? LIMIT 1",
    "i",
    $cv_id
);

// ==================================================
// 8. MENGAMBIL DATA KETERAMPILAN
// ==================================================
$keterampilan = ambilBanyak(
    $conn,
    "SELECT * FROM keterampilan WHERE cv_id = ?",
    "i",
    $cv_id
);

if (empty($keterampilan)) {
    $keterampilan = [
        [
            "nama_keterampilan" => "",
            "jenis_keterampilan" => ""
        ]
    ];
}

// ==================================================
// 9. MENGAMBIL DATA SERTIFIKAT
// ==================================================
$sertifikat = ambilSatu(
    $conn,
    "SELECT * FROM sertifikat WHERE cv_id = ? LIMIT 1",
    "i",
    $cv_id
);

// ==================================================
// 10. MENGAMBIL DATA PROYEK
// ==================================================
$proyek = ambilSatu(
    $conn,
    "SELECT * FROM proyek WHERE cv_id = ? LIMIT 1",
    "i",
    $cv_id
);

// ==================================================
// 11. MENGAMBIL TEKNOLOGI PROYEK
// ==================================================
$teknologi = [];

if (!empty($proyek['proyek_id'])) {
    $teknologi = ambilBanyak(
        $conn,
        "SELECT nama_teknologi FROM proyek_teknologi WHERE proyek_id = ?",
        "i",
        (int) $proyek['proyek_id']
    );
}

$daftarTeknologi = [];

foreach ($teknologi as $item) {
    $daftarTeknologi[] = $item['nama_teknologi'];
}

$teknologi_proyek = implode(", ", $daftarTeknologi);

// ==================================================
// 12. MENGAMBIL TEMPLATE AKTIF
// ==================================================
$templates = ambilBanyak(
    $conn,
    "SELECT template_id, nama_template, deskripsi
     FROM template
     WHERE status = 'aktif'
     OR template_id = ?
     ORDER BY template_id ASC",
    "i",
    (int) $cv['template_id']
);

// Fungsi keamanan output
function e($nilai)
{
    return htmlspecialchars((string) ($nilai ?? ""), ENT_QUOTES, "UTF-8");
}

// Mengisi nilai default
function nilai($data, $kolom)
{
    return e($data[$kolom] ?? "");
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit CV - CV Builder ATS</title>

<link rel="stylesheet" href="../assets/css/style.css">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f3f6fc;
    font-family: Arial, sans-serif;
    color: #26344d;
}

.edit-container {
    max-width: 1050px;
    margin: 35px auto;
    padding: 20px;
}

.edit-header {
    margin-bottom: 25px;
}

.edit-header h1 {
    color: #10244a;
    margin-bottom: 8px;
}

.edit-header p {
    color: #71809b;
}

.edit-card {
    background: white;
    padding: 30px;
    border-radius: 13px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.06);
}

.step-navigation {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 30px;
}

.step-button {
    border: none;
    background: #e8edf6;
    color: #52627b;
    padding: 10px 14px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 13px;
}

.step-button.active {
    background: #075be8;
    color: white;
}

.form-step {
    display: none;
}

.form-step.active {
    display: block;
}

.form-step h2 {
    color: #10244a;
    margin-top: 0;
    margin-bottom: 8px;
}

.step-description {
    color: #71809b;
    margin-bottom: 25px;
    font-size: 14px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.form-group {
    margin-bottom: 18px;
}

.form-group.full {
    grid-column: 1 / -1;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #26344d;
    font-weight: 600;
    font-size: 14px;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px 13px;
    border: 1px solid #dce3ef;
    border-radius: 7px;
    outline: none;
    font-size: 14px;
    font-family: Arial, sans-serif;
    background: white;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: #075be8;
}

.form-group textarea {
    min-height: 110px;
    resize: vertical;
}

.current-photo {
    margin-top: 10px;
    color: #71809b;
    font-size: 13px;
}

.current-photo img {
    display: block;
    max-width: 110px;
    max-height: 110px;
    object-fit: cover;
    border-radius: 8px;
    margin-top: 8px;
}

.skill-item {
    display: grid;
    grid-template-columns: 1fr 1fr auto;
    gap: 10px;
    margin-bottom: 12px;
}

.skill-item input,
.skill-item select {
    min-width: 0;
    padding: 12px;
    border: 1px solid #dce3ef;
    border-radius: 7px;
}

.remove-skill {
    border: none;
    background: #fee2e2;
    color: #b91c1c;
    border-radius: 7px;
    padding: 0 13px;
    cursor: pointer;
}

.add-skill {
    border: none;
    background: #eaf1ff;
    color: #075be8;
    padding: 11px 15px;
    border-radius: 7px;
    cursor: pointer;
}

.template-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.template-option {
    border: 2px solid #e1e8f2;
    border-radius: 10px;
    padding: 18px;
    cursor: pointer;
}

.template-option:has(input:checked) {
    border-color: #075be8;
    background: #f1f6ff;
}

.template-option input {
    margin-right: 8px;
}

.template-option h3 {
    color: #10244a;
    margin: 12px 0 6px;
    font-size: 16px;
}

.template-option p {
    color: #71809b;
    font-size: 13px;
    line-height: 1.5;
}

.navigation-buttons {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #e5eaf2;
}

.nav-button {
    border: none;
    border-radius: 7px;
    padding: 12px 20px;
    cursor: pointer;
    font-size: 14px;
}

.prev-button {
    background: #e9eef7;
    color: #10244a;
}

.next-button,
.save-button {
    background: #075be8;
    color: white;
}

.save-button {
    display: none;
}

.cancel-button {
    display: inline-block;
    margin-top: 18px;
    color: #71809b;
    text-decoration: none;
    font-size: 14px;
}

@media(max-width: 700px) {
    .edit-container {
        padding: 12px;
    }

    .edit-card {
        padding: 18px;
    }

    .form-grid,
    .template-grid {
        grid-template-columns: 1fr;
    }

    .skill-item {
        grid-template-columns: 1fr;
    }

    .step-navigation {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
    }

    .step-button {
        padding: 9px 5px;
    }
}
</style>
</head>

<body>

<div class="edit-container">

    <div class="edit-header">
        <h1>Edit CV</h1>
        <p>Perbarui informasi CV yang sudah kamu buat.</p>
    </div>

    <div class="edit-card">

        <div class="step-navigation">
            <button type="button" class="step-button active" onclick="keTahap(0)">1. Pribadi</button>
            <button type="button" class="step-button" onclick="keTahap(1)">2. Profil</button>
            <button type="button" class="step-button" onclick="keTahap(2)">3. Pendidikan</button>
            <button type="button" class="step-button" onclick="keTahap(3)">4. Pengalaman</button>
            <button type="button" class="step-button" onclick="keTahap(4)">5. Organisasi</button>
            <button type="button" class="step-button" onclick="keTahap(5)">6. Keterampilan</button>
            <button type="button" class="step-button" onclick="keTahap(6)">7. Sertifikat</button>
            <button type="button" class="step-button" onclick="keTahap(7)">8. Proyek</button>
            <button type="button" class="step-button" onclick="keTahap(8)">9. Template</button>
        </div>

        <form action="update_cv.php" method="POST" enctype="multipart/form-data" id="formEdit">

            <input type="hidden" name="cv_id" value="<?= $cv_id ?>">

            <!-- ================================== -->
            <!-- TAHAP 1: DATA PRIBADI -->
            <!-- ================================== -->
            <section class="form-step active">

                <h2>Informasi Pribadi</h2>
                <p class="step-description">
                    Perbarui informasi dasar yang akan ditampilkan pada CV.
                </p>

                <div class="form-grid">

                    <div class="form-group full">
                        <label>Judul CV</label>
                        <input type="text" name="judul_cv" value="<?= nilai($cv, 'judul_cv') ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" value="<?= nilai($cv, 'nama_lengkap') ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email_cv" value="<?= nilai($cv, 'email_cv') ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Nomor HP</label>
                        <input type="text" name="nomor_hp" value="<?= nilai($cv, 'nomor_hp') ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Kota</label>
                        <input type="text" name="kota" value="<?= nilai($cv, 'kota') ?>">
                    </div>

                    <div class="form-group full">
                        <label>Alamat</label>
                        <textarea name="alamat"><?= nilai($cv, 'alamat') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>LinkedIn</label>
                        <input type="text" name="linkedin" value="<?= nilai($cv, 'linkedin') ?>">
                    </div>

                    <div class="form-group">
                        <label>Portofolio</label>
                        <input type="text" name="portofolio" value="<?= nilai($cv, 'portofolio') ?>">
                    </div>

                    <div class="form-group full">
                        <label>Foto Profil Baru (Opsional)</label>
                        <input type="file" name="foto" accept=".jpg,.jpeg,.png">

                        <?php if (!empty($cv['foto'])): ?>
                            <div class="current-photo">
                                Foto saat ini:
                                <img
                                    src="<?= e($cv['foto']) ?>"
                                    alt="Foto profil saat ini"
                                >
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            </section>

            <!-- ================================== -->
            <!-- TAHAP 2: PROFIL -->
            <!-- ================================== -->
            <section class="form-step">

                <h2>Profil Singkat</h2>
                <p class="step-description">
                    Tuliskan ringkasan tentang diri dan kemampuanmu.
                </p>

                <div class="form-group">
                    <label>Deskripsi Profil</label>
                    <textarea
                        name="profil_singkat"
                        rows="7"
                        placeholder="Tuliskan ringkasan profil kamu..."
                    ><?= nilai($cv, 'profil_singkat') ?></textarea>
                </div>

            </section>

            <!-- ================================== -->
            <!-- TAHAP 3: PENDIDIKAN -->
            <!-- ================================== -->
            <section class="form-step">

                <h2>Riwayat Pendidikan</h2>
                <p class="step-description">
                    Perbarui informasi pendidikan kamu.
                </p>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Nama Institusi</label>
                        <input type="text" name="nama_institusi" value="<?= nilai($pendidikan, 'nama_institusi') ?>">
                    </div>

                    <div class="form-group">
                        <label>Jurusan</label>
                        <input type="text" name="jurusan" value="<?= nilai($pendidikan, 'jurusan') ?>">
                    </div>

                    <div class="form-group">
                        <label>Jenjang Pendidikan</label>
                        <input type="text" name="jenjang" value="<?= nilai($pendidikan, 'jenjang') ?>">
                    </div>

                    <div class="form-group">
                        <label>Tahun Masuk</label>
                        <input type="number" name="tahun_masuk" value="<?= nilai($pendidikan, 'tahun_masuk') ?>">
                    </div>

                    <div class="form-group">
                        <label>Tahun Selesai</label>
                        <input type="number" name="tahun_selesai" value="<?= nilai($pendidikan, 'tahun_selesai') ?>">
                    </div>

                    <div class="form-group">
                        <label>IPK</label>
                        <input type="text" name="ipk" value="<?= nilai($pendidikan, 'ipk') ?>">
                    </div>

                </div>
            </section>

            <!-- ================================== -->
            <!-- TAHAP 4: PENGALAMAN KERJA -->
            <!-- ================================== -->
            <section class="form-step">

                <h2>Pengalaman Kerja</h2>
                <p class="step-description">
                    Perbarui pengalaman kerja atau magang.
                </p>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Nama Perusahaan</label>
                        <input type="text" name="nama_perusahaan" value="<?= nilai($pengalaman, 'nama_perusahaan') ?>">
                    </div>

                    <div class="form-group">
                        <label>Posisi</label>
                        <input type="text" name="posisi" value="<?= nilai($pengalaman, 'posisi') ?>">
                    </div>

                    <div class="form-group">
                        <label>Lokasi Kerja</label>
                        <input type="text" name="lokasi_kerja" value="<?= nilai($pengalaman, 'lokasi') ?>">
                    </div>

                    <div class="form-group">
                        <label>Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai_kerja" value="<?= nilai($pengalaman, 'tanggal_mulai') ?>">
                    </div>

                    <div class="form-group">
                        <label>Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai_kerja" value="<?= nilai($pengalaman, 'tanggal_selesai') ?>">
                    </div>

                    <div class="form-group full">
                        <label>Deskripsi Pekerjaan</label>
                        <textarea name="deskripsi_kerja"><?= nilai($pengalaman, 'deskripsi') ?></textarea>
                    </div>

                </div>
            </section>

            <!-- ================================== -->
            <!-- TAHAP 5: ORGANISASI -->
            <!-- ================================== -->
            <section class="form-step">

                <h2>Pengalaman Organisasi</h2>
                <p class="step-description">
                    Perbarui pengalaman organisasi kamu.
                </p>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Nama Organisasi</label>
                        <input type="text" name="nama_organisasi" value="<?= nilai($organisasi, 'nama_organisasi') ?>">
                    </div>

                    <div class="form-group">
                        <label>Jabatan</label>
                        <input type="text" name="jabatan_organisasi" value="<?= nilai($organisasi, 'jabatan') ?>">
                    </div>

                    <div class="form-group">
                        <label>Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai_organisasi" value="<?= nilai($organisasi, 'tanggal_mulai') ?>">
                    </div>

                    <div class="form-group">
                        <label>Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai_organisasi" value="<?= nilai($organisasi, 'tanggal_selesai') ?>">
                    </div>

                    <div class="form-group full">
                        <label>Deskripsi Organisasi</label>
                        <textarea name="deskripsi_organisasi"><?= nilai($organisasi, 'deskripsi') ?></textarea>
                    </div>

                </div>
            </section>

            <!-- ================================== -->
            <!-- TAHAP 6: KETERAMPILAN -->
            <!-- ================================== -->
            <section class="form-step">

                <h2>Keterampilan</h2>
                <p class="step-description">
                    Perbarui keterampilan yang ingin ditampilkan.
                </p>

                <div id="daftarKeterampilan">

                    <?php foreach ($keterampilan as $skill): ?>

                        <div class="skill-item">

                            <input
                                type="text"
                                name="nama_keterampilan[]"
                                placeholder="Nama keterampilan"
                                value="<?= nilai($skill, 'nama_keterampilan') ?>"
                            >

                            <select name="jenis_keterampilan[]">
                                <option value="">Pilih jenis</option>

                                <option value="Hard Skill"
                                    <?= ($skill['jenis_keterampilan'] ?? '') === 'Hard Skill' ? 'selected' : '' ?>>
                                    Hard Skill
                                </option>

                                <option value="Soft Skill"
                                    <?= ($skill['jenis_keterampilan'] ?? '') === 'Soft Skill' ? 'selected' : '' ?>>
                                    Soft Skill
                                </option>

                            </select>

                            <button
                                type="button"
                                class="remove-skill"
                                onclick="hapusSkill(this)"
                            >
                                Hapus
                            </button>

                        </div>

                    <?php endforeach; ?>

                </div>

                <button
                    type="button"
                    class="add-skill"
                    onclick="tambahSkill()"
                >
                    + Tambah Keterampilan
                </button>

            </section>

            <!-- ================================== -->
            <!-- TAHAP 7: SERTIFIKAT -->
            <!-- ================================== -->
            <section class="form-step">

                <h2>Sertifikat</h2>
                <p class="step-description">
                    Perbarui informasi sertifikat yang dimiliki.
                </p>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Nama Sertifikat</label>
                        <input type="text" name="nama_sertifikat" value="<?= nilai($sertifikat, 'nama_sertifikat') ?>">
                    </div>

                    <div class="form-group">
                        <label>Penerbit</label>
                        <input type="text" name="penerbit" value="<?= nilai($sertifikat, 'penerbit') ?>">
                    </div>

                    <div class="form-group">
                        <label>Tahun</label>
                        <input type="number" name="tahun_sertifikat" value="<?= nilai($sertifikat, 'tahun') ?>">
                    </div>

                    <div class="form-group">
                        <label>Foto Sertifikat Baru (Opsional)</label>
                        <input type="file" name="foto_sertifikat" accept=".jpg,.jpeg,.png">

                        <?php if (!empty($sertifikat['foto_sertifikat'])): ?>
                            <div class="current-photo">
                                Foto sertifikat saat ini:
                                <img
                                    src="<?= e($sertifikat['foto_sertifikat']) ?>"
                                    alt="Foto sertifikat"
                                >
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            </section>

            <!-- ================================== -->
            <!-- TAHAP 8: PROYEK -->
            <!-- ================================== -->
            <section class="form-step">

                <h2>Proyek</h2>
                <p class="step-description">
                    Perbarui informasi proyek yang pernah dikerjakan.
                </p>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Nama Proyek</label>
                        <input type="text" name="nama_proyek" value="<?= nilai($proyek, 'nama_proyek') ?>">
                    </div>

                    <div class="form-group">
                        <label>Peran dalam Proyek</label>
                        <input type="text" name="peran_proyek" value="<?= nilai($proyek, 'peran') ?>">
                    </div>

                    <div class="form-group full">
                        <label>Deskripsi Proyek</label>
                        <textarea name="deskripsi_proyek"><?= nilai($proyek, 'deskripsi') ?></textarea>
                    </div>

                    <div class="form-group full">
                        <label>Teknologi yang Digunakan</label>
                        <input
                            type="text"
                            name="teknologi_proyek"
                            value="<?= e($teknologi_proyek) ?>"
                            placeholder="Contoh: HTML, CSS, PHP, MySQL"
                        >
                        <small>Pisahkan setiap teknologi menggunakan tanda koma.</small>
                    </div>

                </div>
            </section>

            <!-- ================================== -->
            <!-- TAHAP 9: TEMPLATE -->
            <!-- ================================== -->
            <section class="form-step">

                <h2>Pilih Template CV</h2>
                <p class="step-description">
                    Pilih desain template untuk CV kamu.
                </p>

                <div class="template-grid">

                    <?php foreach ($templates as $template): ?>

                        <label class="template-option">

                            <input
                                type="radio"
                                name="template_id"
                                value="<?= (int) $template['template_id'] ?>"
                                <?= (
                                    (int) $template['template_id'] ===
                                    (int) $cv['template_id']
                                ) ? 'checked' : '' ?>
                                required
                            >

                            <h3>
                                <?= e($template['nama_template']) ?>
                            </h3>

                            <p>
                                <?= e($template['deskripsi'] ?? 'Template CV') ?>
                            </p>

                        </label>

                    <?php endforeach; ?>

                </div>

            </section>

            <!-- ================================== -->
            <!-- TOMBOL NAVIGASI -->
            <!-- ================================== -->
            <div class="navigation-buttons">

                <button
                    type="button"
                    class="nav-button prev-button"
                    id="prevButton"
                    onclick="ubahTahap(-1)"
                    style="display:none;"
                >
                    Sebelumnya
                </button>

                <button
                    type="button"
                    class="nav-button next-button"
                    id="nextButton"
                    onclick="ubahTahap(1)"
                >
                    Selanjutnya
                </button>

                <button
                    type="submit"
                    class="nav-button save-button"
                    id="saveButton"
                >
                    Simpan Perubahan CV
                </button>

            </div>

        </form>

        <a href="riwayat_cv.php" class="cancel-button">
            ← Kembali ke Riwayat CV
        </a>

    </div>

</div>

<script>
// ========================================
// NAVIGASI 9 TAHAP
// ========================================

let tahapSekarang = 0;

const semuaTahap = document.querySelectorAll(".form-step");
const semuaTombolTahap = document.querySelectorAll(".step-button");

const tombolSebelumnya = document.getElementById("prevButton");
const tombolSelanjutnya = document.getElementById("nextButton");
const tombolSimpan = document.getElementById("saveButton");

function tampilkanTahap(index) {

    semuaTahap.forEach((tahap, i) => {
        tahap.classList.toggle("active", i === index);
    });

    semuaTombolTahap.forEach((tombol, i) => {
        tombol.classList.toggle("active", i === index);
    });

    tombolSebelumnya.style.display =
        index === 0 ? "none" : "inline-block";

    tombolSelanjutnya.style.display =
        index === semuaTahap.length - 1 ? "none" : "inline-block";

    tombolSimpan.style.display =
        index === semuaTahap.length - 1 ? "inline-block" : "none";

    tahapSekarang = index;

    window.scrollTo({
        top: 0,
        behavior: "smooth"
    });
}

function keTahap(index) {
    if (index < 0 || index >= semuaTahap.length) {
        return;
    }

    tampilkanTahap(index);
}

function ubahTahap(arah) {

    const tahapBaru = tahapSekarang + arah;

    if (tahapBaru < 0 || tahapBaru >= semuaTahap.length) {
        return;
    }

    // Periksa input wajib pada tahap saat ini
    if (arah > 0) {
        const inputWajib = semuaTahap[tahapSekarang].querySelectorAll("[required]");

        for (const input of inputWajib) {
            if (!input.checkValidity()) {
                input.reportValidity();
                return;
            }
        }
    }

    tampilkanTahap(tahapBaru);
}

// ========================================
// TAMBAH KETERAMPILAN
// ========================================

function tambahSkill() {

    const daftar = document.getElementById("daftarKeterampilan");

    const item = document.createElement("div");

    item.className = "skill-item";

    item.innerHTML = `
        <input
            type="text"
            name="nama_keterampilan[]"
            placeholder="Nama keterampilan"
        >

        <select name="jenis_keterampilan[]">
            <option value="">Pilih jenis</option>
            <option value="Hard Skill">Hard Skill</option>
            <option value="Soft Skill">Soft Skill</option>
        </select>

        <button
            type="button"
            class="remove-skill"
            onclick="hapusSkill(this)"
        >
            Hapus
        </button>
    `;

    daftar.appendChild(item);
}

// ========================================
// HAPUS KETERAMPILAN
// ========================================

function hapusSkill(tombol) {

    const daftar = document.getElementById("daftarKeterampilan");

    const semuaSkill = daftar.querySelectorAll(".skill-item");

    if (semuaSkill.length <= 1) {
        alert("Minimal harus tersedia satu kolom keterampilan.");
        return;
    }

    tombol.closest(".skill-item").remove();
}

// ========================================
// KONFIRMASI SIMPAN
// ========================================

document.getElementById("formEdit").addEventListener("submit", function(event) {

    if (!this.checkValidity()) {
        event.preventDefault();
        this.reportValidity();
        return;
    }

    if (!confirm("Apakah kamu yakin ingin menyimpan perubahan CV?")) {
        event.preventDefault();
    }

});

// Tampilkan tahap pertama
tampilkanTahap(0);

</script>

</body>
</html>
