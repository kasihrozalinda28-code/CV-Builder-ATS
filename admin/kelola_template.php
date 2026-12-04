
<?php
session_start();
require_once '../koneksi.php';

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
// FUNGSI KEAMANAN
// ======================================

function aman($data) {
    return htmlspecialchars(
        (string)($data ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// ======================================
// JUDUL HEADER
// ======================================

$judulHalaman = 'Kelola Template';
$deskripsiHalaman = 'Atur dan kelola pilihan desain CV yang tersedia untuk pengguna.';

// ======================================
// MENGAMBIL DATA TEMPLATE
// ======================================

$query = mysqli_query(
    $conn,
    "SELECT * FROM template ORDER BY template_id ASC"
);

if (!$query) {
    die("Gagal mengambil data template: " . mysqli_error($conn));
}

$dataTemplate = [];

while ($row = mysqli_fetch_assoc($query)) {
    $dataTemplate[] = $row;
}

// ======================================
// MENGHITUNG JUMLAH TEMPLATE
// ======================================

$totalTemplate = count($dataTemplate);
$totalAktif = 0;
$totalNonaktif = 0;

foreach ($dataTemplate as $item) {

    if (($item['status'] ?? '') === 'aktif') {
        $totalAktif++;
    } else {
        $totalNonaktif++;
    }

}

// ======================================
// PESAN NOTIFIKASI
// ======================================

$pesan = $_GET['pesan'] ?? '';

$daftarPesan = [

    'id_tidak_valid' => [
        'judul' => 'ID Tidak Valid',
        'isi' => 'ID template tidak valid.',
        'jenis' => 'error'
    ],

    'template_tidak_ditemukan' => [
        'judul' => 'Template Tidak Ditemukan',
        'isi' => 'Template yang dipilih tidak ditemukan.',
        'jenis' => 'error'
    ],

    'template_digunakan' => [
        'judul' => 'Template Tidak Dapat Dihapus',
        'isi' => 'Template masih digunakan oleh CV pengguna. Ubah statusnya menjadi tidak aktif jika tidak ingin digunakan lagi.',
        'jenis' => 'warning'
    ],

    'hapus_berhasil' => [
        'judul' => 'Berhasil!',
        'isi' => 'Template berhasil dihapus.',
        'jenis' => 'success'
    ],

    'hapus_gagal' => [
        'judul' => 'Gagal Menghapus',
        'isi' => 'Template gagal dihapus. Silakan periksa kembali.',
        'jenis' => 'error'
    ]

];

$notifikasi = $daftarPesan[$pesan] ?? null;

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Kelola Template - CV Builder ATS</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f5f7f6;
    color: #263b31;
}

.admin-layout {
    display: flex;
    min-height: 100vh;
}

/* ======================================
   SIDEBAR
====================================== */

.sidebar {
    width: 255px;
    min-width: 255px;
    background: #183d2b;
    color: white;
    padding: 28px 18px;
    display: flex;
    flex-direction: column;
}

.brand {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 0 10px 35px;
}

.brand-icon {
    width: 39px;
    height: 39px;
    border-radius: 11px;
    background: #d9f2df;
    color: #245b39;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
    font-weight: bold;
}

.brand h2 {
    font-size: 19px;
}

.menu-label {
    font-size: 10px;
    color: #a9c4b1;
    letter-spacing: 1.5px;
    padding: 0 12px;
    margin-bottom: 12px;
}

.sidebar a {
    display: flex;
    align-items: center;
    gap: 13px;
    color: #d5e5da;
    text-decoration: none;
    padding: 13px 14px;
    margin-bottom: 7px;
    border-radius: 9px;
    font-size: 14px;
}

.sidebar a:hover {
    background: rgba(255,255,255,.10);
    color: white;
}

.sidebar a.active {
    background: #d9f2df;
    color: #245b39;
    font-weight: 600;
}

.menu-icon {
    width: 20px;
    text-align: center;
    font-size: 17px;
}

.sidebar-bottom {
    margin-top: auto;
    padding-top: 25px;
}

.sidebar-bottom a {
    color: #f3c5c5;
}

/* ======================================
   KONTEN UTAMA
====================================== */

.main-content {
    flex: 1;
    min-width: 0;
    padding: 30px 35px;
}

/* ======================================
   NOTIFIKASI
====================================== */

.alert {
    padding: 14px 17px;
    border-radius: 9px;
    margin-bottom: 22px;
    font-size: 13px;
    line-height: 1.6;
}

.alert strong {
    display: block;
    margin-bottom: 3px;
}

.alert.success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
}

.alert.error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

.alert.warning {
    background: #fff4dc;
    color: #946200;
    border: 1px solid #f5dfaa;
}

/* ======================================
   RINGKASAN
====================================== */

.summary-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 30px;
}

.summary-card {
    background: white;
    border: 1px solid #e9eeea;
    border-radius: 13px;
    padding: 21px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 3px 12px rgba(30, 60, 40, .035);
}

.summary-icon {
    width: 47px;
    height: 47px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
}

.icon-total {
    background: #e5f2e8;
}

.icon-active {
    background: #dcfce7;
}

.icon-inactive {
    background: #fff0e1;
}

.summary-info small {
    color: #84918a;
    font-size: 12px;
}

.summary-info h2 {
    font-size: 23px;
    margin-top: 3px;
    color: #294a35;
}

/* ======================================
   DAFTAR TEMPLATE
====================================== */

.content-card {
    background: white;
    border: 1px solid #e8ede9;
    border-radius: 14px;
    padding: 23px;
    box-shadow: 0 3px 13px rgba(30, 60, 40, .035);
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 22px;
}

.section-heading h2 {
    font-size: 18px;
    color: #294a35;
}

.section-heading p {
    color: #8a968f;
    font-size: 12px;
    margin-top: 5px;
}

/* ======================================
   TOMBOL
====================================== */

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    border: none;
    border-radius: 8px;
    padding: 10px 13px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: .2s;
    font-family: inherit;
}

.btn:hover {
    transform: translateY(-2px);
    filter: brightness(.96);
}

.btn-add {
    background: #286b43;
    color: white;
    padding: 12px 17px;
}

.btn-preview {
    background: #e6f1e9;
    color: #28623e;
}

.btn-edit {
    background: #fff1d9;
    color: #a66a12;
}

.btn-delete {
    background: #fde8e8;
    color: #c13c3c;
}

/* ======================================
   GRID TEMPLATE
====================================== */

.template-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}

.template-card {
    border: 1px solid #e6ece7;
    border-radius: 12px;
    padding: 14px;
    background: #fff;
    transition: .2s;
}

.template-card:hover {
    box-shadow: 0 7px 20px rgba(30, 60, 40, .09);
    transform: translateY(-3px);
}

.template-image {
    width: 100%;
    height: 300px;
    background: #f3f6f3;
    border: 1px solid #edf0ed;
    border-radius: 9px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 15px;
}

.template-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.image-error {
    color: #a34b4b;
    font-size: 12px;
    text-align: center;
    padding: 15px;
}

.template-card h3 {
    font-size: 16px;
    color: #294a35;
    margin-bottom: 7px;
}

.template-card p {
    color: #89948d;
    font-size: 12px;
    line-height: 1.6;
    min-height: 40px;
    margin-bottom: 12px;
}

.card-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.status {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    background: #dcfce7;
    color: #168044;
    font-size: 11px;
    font-weight: 600;
}

.status.nonaktif {
    background: #fee2e2;
    color: #b42323;
}

.template-actions {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
    border-top: 1px solid #edf0ed;
    padding-top: 13px;
}

.template-actions form {
    display: inline;
    margin: 0;
}

/* ======================================
   TEMPLATE KOSONG
====================================== */

.empty-message {
    text-align: center;
    padding: 55px 20px;
    color: #8b968f;
    grid-column: 1 / -1;
}

.empty-message .empty-icon {
    font-size: 40px;
    margin-bottom: 12px;
}

.empty-message h3 {
    color: #385744;
    margin-bottom: 7px;
}

/* ======================================
   NAVIGASI HALAMAN
====================================== */

.page-navigation {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-top: 22px;
    padding: 15px 18px;
    background: white;
    border: 1px solid #dce6df;
    border-radius: 10px;
}

.nav-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 16px;
    background: #286b43;
    color: white;
    text-decoration: none;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    transition: 0.2s;
}

.nav-button:hover {
    background: #1d5233;
}

.nav-indicator {
    color: #617b69;
    font-size: 12px;
    font-weight: 600;
}

/* ======================================
   MODAL PREVIEW
====================================== */

.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    inset: 0;
    background: rgba(15, 35, 24, .72);
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.modal-content {
    position: relative;
    background: white;
    padding: 24px;
    border-radius: 15px;
    max-width: 700px;
    width: 100%;
    max-height: 92vh;
    overflow: auto;
    text-align: center;
}

.modal-content h2 {
    color: #294a35;
    font-size: 20px;
    margin-bottom: 18px;
}

.modal-content img {
    max-width: 100%;
    max-height: 72vh;
    object-fit: contain;
}

.close-modal {
    position: absolute;
    right: 18px;
    top: 12px;
    border: none;
    background: none;
    color: #63746a;
    font-size: 28px;
    cursor: pointer;
}

/* ======================================
   RESPONSIVE
====================================== */

@media(max-width: 1100px) {

    .template-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media(max-width: 750px) {

    .admin-layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        min-width: 0;
        padding: 18px;
    }

    .brand {
        padding-bottom: 20px;
    }

    .sidebar a {
        display: inline-flex;
        margin: 3px;
        padding: 10px;
    }

    .menu-label,
    .sidebar-bottom {
        display: none;
    }

    .main-content {
        padding: 20px;
    }

    .summary-grid {
        grid-template-columns: 1fr;
    }

    .section-heading {
        align-items: flex-start;
        flex-direction: column;
    }

}

@media(max-width: 500px) {

    .template-grid {
        grid-template-columns: 1fr;
    }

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

<div class="admin-layout">

    <!-- ======================================
         SIDEBAR
    ====================================== -->

    <aside class="sidebar">

        <div class="brand">

            <div class="brand-icon">CV</div>

            <h2>CV Builder ATS</h2>

        </div>

        <div class="menu-label">MENU UTAMA</div>

        <a href="dashboard.php">
            <span class="menu-icon">▦</span>
            Dashboard
        </a>

        <a href="kelola_pengguna.php">
            <span class="menu-icon">♙</span>
            Kelola Pengguna
        </a>

        <a href="kelola_template.php" class="active">
            <span class="menu-icon">▤</span>
            Kelola Template
        </a>

        <a href="data_cv.php">
            <span class="menu-icon">▧</span>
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

        <!-- HEADER BERSAMA -->
        <?php include 'header.php'; ?>


        <!-- ======================================
             NOTIFIKASI
        ====================================== -->

        <?php if ($notifikasi): ?>

            <div class="alert <?= aman($notifikasi['jenis']) ?>">

                <strong><?= aman($notifikasi['judul']) ?></strong>

                <?= aman($notifikasi['isi']) ?>

            </div>

        <?php endif; ?>


        <!-- ======================================
             RINGKASAN TEMPLATE
        ====================================== -->

        <section class="summary-grid">

            <div class="summary-card">

                <div class="summary-icon icon-total">▤</div>

                <div class="summary-info">

                    <small>Total Template</small>

                    <h2><?= $totalTemplate ?></h2>

                </div>

            </div>


            <div class="summary-card">

                <div class="summary-icon icon-active">✓</div>

                <div class="summary-info">

                    <small>Template Aktif</small>

                    <h2><?= $totalAktif ?></h2>

                </div>

            </div>


            <div class="summary-card">

                <div class="summary-icon icon-inactive">◷</div>

                <div class="summary-info">

                    <small>Template Tidak Aktif</small>

                    <h2><?= $totalNonaktif ?></h2>

                </div>

            </div>

        </section>


        <!-- ======================================
             DAFTAR TEMPLATE
        ====================================== -->

        <section class="content-card">

            <div class="section-heading">

                <div>

                    <h2>Daftar Template CV</h2>

                    <p>
                        Daftar desain CV yang dapat dikelola oleh Admin.
                    </p>

                </div>

                <a href="tambah_template.php" class="btn btn-add">
                    + Tambah Template
                </a>

            </div>


            <div class="template-grid">

                <?php if (!empty($dataTemplate)): ?>

                    <?php foreach ($dataTemplate as $template): ?>

                        <?php

                        $namaFile = basename(
                            $template['gambar_preview'] ?? ''
                        );

                        $lokasiGambar = "../assets/images/" . $namaFile;

                        $gambarAda = (
                            $namaFile !== '' &&
                            is_file(
                                __DIR__ . "/../assets/images/" . $namaFile
                            )
                        );

                        $judulTemplate = $template['nama_template'] ?? '';

                        $deskripsi = $template['deskripsi']
                            ?? 'Tidak ada deskripsi';

                        $statusAktif = (
                            ($template['status'] ?? '') === 'aktif'
                        );

                        ?>

                        <article class="template-card">

                            <div class="template-image">

                                <?php if ($gambarAda): ?>

                                    <img
                                        src="<?= aman($lokasiGambar) ?>"
                                        alt="<?= aman($judulTemplate) ?>"
                                    >

                                <?php else: ?>

                                    <div class="image-error">
                                        Gambar tidak ditemukan.<br>
                                        Periksa file di folder assets/images.
                                    </div>

                                <?php endif; ?>

                            </div>


                            <h3><?= aman($judulTemplate) ?></h3>

                            <p><?= aman($deskripsi) ?></p>


                            <div class="card-bottom">

                                <?php if ($statusAktif): ?>

                                    <span class="status">
                                        ● Aktif
                                    </span>

                                <?php else: ?>

                                    <span class="status nonaktif">
                                        ● Tidak Aktif
                                    </span>

                                <?php endif; ?>

                            </div>


                            <div class="template-actions">

                                <!-- PREVIEW -->

                                <button
                                    type="button"
                                    class="btn btn-preview"
                                    data-nama="<?= aman($judulTemplate) ?>"
                                    data-gambar="<?= $gambarAda ? '1' : '0' ?>"
                                    data-lokasi="<?= aman($lokasiGambar) ?>"
                                    onclick="bukaPreview(this)"
                                >
                                    Preview
                                </button>


                                <!-- EDIT -->

                                <a
                                    href="edit_template.php?id=<?= (int)$template['template_id'] ?>"
                                    class="btn btn-edit"
                                >
                                    Edit
                                </a>


                                <!-- HAPUS -->

                                <form
                                    action="hapus_template.php"
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus template ini?')"
                                >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$template['template_id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-delete"
                                    >
                                        Hapus
                                    </button>

                                </form>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-message">

                        <div class="empty-icon">▤</div>

                        <h3>Belum Ada Template</h3>

                        <p>
                            Silakan tambahkan template CV terlebih dahulu.
                        </p>

                    </div>

                <?php endif; ?>

            </div>


            <!-- ======================================
                 NAVIGASI HALAMAN
            ====================================== -->

            <div class="page-navigation">

                <a
                    href="kelola_pengguna.php"
                    class="nav-button"
                >
                    ← Sebelumnya
                </a>

                <div class="nav-indicator">
                    Halaman <strong>2/4</strong>
                </div>

                <a
                    href="data_cv.php"
                    class="nav-button"
                >
                    Selanjutnya →
                </a>

            </div>

        </section>

    </main>

</div>


<!-- ======================================
     MODAL PREVIEW
====================================== -->

<div class="modal" id="previewModal">

    <div class="modal-content">

        <button
            class="close-modal"
            type="button"
            onclick="tutupPreview()"
        >
            &times;
        </button>

        <h2 id="judulPreview">
            Preview Template
        </h2>

        <img
            id="gambarPreview"
            src=""
            alt="Preview Template"
            style="display:none;"
        >

        <p
            id="pesanPreview"
            style="display:none;color:#a34b4b;"
        >
            Gambar preview tidak ditemukan.
        </p>

    </div>

</div>


<!-- ======================================
     JAVASCRIPT PREVIEW
====================================== -->

<script>

function bukaPreview(tombol) {

    const nama = tombol.dataset.nama;
    const gambarAda = tombol.dataset.gambar === '1';
    const lokasiGambar = tombol.dataset.lokasi;

    const modal = document.getElementById('previewModal');
    const judul = document.getElementById('judulPreview');
    const gambar = document.getElementById('gambarPreview');
    const pesan = document.getElementById('pesanPreview');

    judul.textContent = nama;

    gambar.style.display = 'none';
    pesan.style.display = 'none';

    gambar.onerror = function() {
        gambar.style.display = 'none';
        pesan.style.display = 'block';
    };

    if (gambarAda) {

        gambar.src = lokasiGambar;
        gambar.style.display = 'block';

    } else {

        pesan.style.display = 'block';

    }

    modal.style.display = 'flex';
}

function tutupPreview() {

    document.getElementById('previewModal').style.display = 'none';

}

// Menutup modal jika bagian luar diklik

document.getElementById('previewModal').addEventListener(
    'click',
    function(event) {

        if (event.target === this) {
            tutupPreview();
        }

    }
);

// Menutup modal menggunakan tombol Escape

document.addEventListener('keydown', function(event) {

    if (event.key === 'Escape') {
        tutupPreview();
    }

});

</script>

</body>

</html>
