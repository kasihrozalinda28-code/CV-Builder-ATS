
<?php
session_start();
include '../koneksi.php';

// ==========================================
// PEMERIKSAAN HAK AKSES ADMIN
// ==========================================
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role_id']) ||
    $_SESSION['role_id'] != 1
) {
    header("Location: ../auth/login.php");
    exit;
}

// ==========================================
// MENGAMBIL DATA CV PENGGUNA
// ==========================================
$query = mysqli_query($conn, "
    SELECT
        cv.cv_id,
        cv.judul_cv,
        cv.nama_lengkap,
        cv.email_cv,
        cv.tanggal_dibuat,
        users.nama AS nama_pengguna,
        template.nama_template
    FROM cv
    INNER JOIN users
        ON cv.user_id = users.user_id
    INNER JOIN template
        ON cv.template_id = template.template_id
    ORDER BY cv.cv_id DESC
");

if (!$query) {
    die("Gagal mengambil data CV: " . mysqli_error($conn));
}

$dataCV = [];

while ($row = mysqli_fetch_assoc($query)) {
    $dataCV[] = $row;
}

// ==========================================
// FUNGSI KEAMANAN OUTPUT
// ==========================================
function aman($data) {
    return htmlspecialchars(
        (string)($data ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$totalCV = count($dataCV);
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Data CV - CV Builder ATS</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #edf3fc;
    color: #203452;
}

/* ==========================================
   LAYOUT
========================================== */

.admin-layout {
    display: flex;
    min-height: 100vh;
}

/* ==========================================
   SIDEBAR
========================================== */

.sidebar {
    width: 235px;
    min-width: 235px;
    background: #102d59;
    color: white;
    padding: 20px 14px;
    display: flex;
    flex-direction: column;
}

.brand {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 9px 30px;
}

.brand-icon {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: #e7efff;
    color: #174b91;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    font-weight: bold;
}

.brand h2 {
    font-size: 15px;
    white-space: nowrap;
}

.menu-label {
    font-size: 10px;
    color: #a9bedb;
    letter-spacing: 1.3px;
    padding: 0 12px;
    margin-bottom: 12px;
}

.sidebar a {
    display: flex;
    align-items: center;
    gap: 12px;
    color: #d5e2f4;
    text-decoration: none;
    padding: 12px;
    margin-bottom: 6px;
    border-radius: 8px;
    font-size: 13px;
    transition: .2s;
}

.sidebar a:hover {
    background: rgba(255,255,255,.10);
}

.sidebar a.active {
    background: #2465bd;
    color: white;
    font-weight: 600;
}

.menu-icon {
    width: 20px;
    text-align: center;
    font-size: 16px;
}

.sidebar-bottom {
    margin-top: auto;
    padding-top: 25px;
}

.sidebar-bottom a {
    color: #f2caca;
}

/* ==========================================
   KONTEN UTAMA
========================================== */

.main-content {
    flex: 1;
    min-width: 0;
    padding: 25px 30px;
}

/* ==========================================
   CARD TABEL
========================================== */

.table-container {
    background: white;
    padding: 23px;
    border: 1px solid #dce6f5;
    border-radius: 13px;
    box-shadow: 0 3px 12px rgba(35, 65, 110, .045);
}

.table-header {
    margin-bottom: 18px;
}

.table-header h2 {
    font-size: 18px;
    color: #1c3d6b;
    margin-bottom: 5px;
}

.table-header p {
    font-size: 12px;
    color: #8293aa;
}

/* ==========================================
   PENCARIAN
========================================== */

.search-box {
    position: relative;
    margin-bottom: 15px;
}

.search-box input {
    width: 100%;
    padding: 11px 14px 11px 37px;
    border: 1px solid #dce6f5;
    border-radius: 8px;
    outline: none;
    font-family: inherit;
    font-size: 12px;
}

.search-box input:focus {
    border-color: #3478d0;
}

.search-icon {
    position: absolute;
    left: 13px;
    top: 9px;
    color: #7d91ac;
    font-size: 16px;
}

/* ==========================================
   TABEL
========================================== */

.table-responsive {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

thead {
    background: #edf3fc;
}

th {
    padding: 12px 10px;
    color: #27466f;
    font-size: 11px;
    text-align: left;
    white-space: nowrap;
    border-top: 1px solid #dce6f5;
    border-bottom: 1px solid #dce6f5;
}

td {
    padding: 12px 10px;
    font-size: 11px;
    color: #52647c;
    border-bottom: 1px solid #edf1f7;
}

tbody tr:hover {
    background: #f8faff;
}

td strong {
    color: #243d60;
}

.btn-lihat {
    display: inline-block;
    padding: 6px 11px;
    border: none;
    border-radius: 5px;
    background: #2465bd;
    color: white;
    font-size: 10px;
    font-weight: 600;
    cursor: pointer;
}

.btn-lihat:hover {
    background: #174c96;
}

.empty-data {
    text-align: center;
    padding: 30px;
    color: #8493a8;
}

/* ==========================================
   NAVIGASI HALAMAN
========================================== */

.page-navigation {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-top: 25px;
}

.nav-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 17px;
    min-width: 135px;
    background: white;
    border: 1px solid #dce6f5;
    border-radius: 8px;
    color: #31527e;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    transition: .2s;
}

.nav-button:hover {
    background: #2465bd;
    border-color: #2465bd;
    color: white;
}

.nav-page-info {
    text-align: center;
    font-size: 12px;
    color: #31527e;
}

.nav-page-info strong {
    font-weight: 700;
}

/* ==========================================
   MODAL DETAIL
========================================== */

.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    inset: 0;
    background: rgba(12, 31, 58, .55);
    padding: 20px;
    align-items: center;
    justify-content: center;
}

.modal.show {
    display: flex;
}

.modal-content {
    width: 100%;
    max-width: 480px;
    background: white;
    border-radius: 13px;
    padding: 25px;
    box-shadow: 0 10px 35px rgba(0,0,0,.15);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.modal-header h2 {
    font-size: 18px;
    color: #17365f;
}

.btn-close {
    border: none;
    background: #edf3fc;
    color: #31527e;
    width: 30px;
    height: 30px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 17px;
}

.detail-row {
    padding: 12px 0;
    border-bottom: 1px solid #edf1f7;
}

.detail-row label {
    display: block;
    color: #8293aa;
    font-size: 11px;
    margin-bottom: 5px;
}

.detail-row strong {
    font-size: 13px;
    color: #294568;
    overflow-wrap: anywhere;
}

/* ==========================================
   RESPONSIVE
========================================== */

@media(max-width: 750px) {

    .admin-layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        min-width: 0;
        padding: 15px;
    }

    .brand {
        padding-bottom: 18px;
    }

    .sidebar a {
        display: inline-flex;
        margin: 3px;
        padding: 9px;
    }

    .menu-label,
    .sidebar-bottom {
        display: none;
    }

    .main-content {
        padding: 18px;
    }

    .table-container {
        padding: 15px;
    }

    .nav-button {
        min-width: 0;
        padding: 9px 11px;
        font-size: 11px;
    }
}

</style>

</head>

<body>

<div class="admin-layout">

    <!-- ======================================
         SIDEBAR
    ======================================= -->

    <aside class="sidebar">

        <div class="brand">

            <div class="brand-icon">▤</div>

            <h2>CV Builder ATS</h2>

        </div>

        <div class="menu-label">MENU UTAMA</div>

        <a href="dashboard.php">

            <span class="menu-icon">⌂</span>
            Dashboard

        </a>

        <a href="kelola_pengguna.php">

            <span class="menu-icon">♙</span>
            Kelola Pengguna

        </a>

        <a href="kelola_template.php">

            <span class="menu-icon">▤</span>
            Kelola Template

        </a>

        <a href="data_cv.php" class="active">

            <span class="menu-icon">▣</span>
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
    ======================================= -->

    <main class="main-content">

        <?php
        $judulHalaman = 'Data CV Pengguna';
        $deskripsiHalaman = 'Daftar CV yang telah dibuat oleh pengguna';

        include __DIR__ . '/header.php';
        ?>

        <!-- TABEL DATA CV -->

        <section class="table-container">

            <div class="table-header">

                <h2>Daftar CV Pengguna</h2>

                <p>
                    Informasi CV yang tersimpan dalam sistem CV Builder ATS.
                </p>

            </div>

            <!-- PENCARIAN -->

            <div class="search-box">

                <span class="search-icon">⌕</span>

                <input
                    type="text"
                    id="searchInput"
                    placeholder="Cari nama pengguna atau judul CV..."
                >

            </div>

            <!-- TABEL -->

            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>
                            <th>No.</th>
                            <th>Nama Pengguna</th>
                            <th>Nama CV</th>
                            <th>Template</th>
                            <th>Tanggal Dibuat</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>

                    <tbody id="tabelCV">

                    <?php if ($totalCV > 0): ?>

                        <?php foreach ($dataCV as $index => $data): ?>

                            <tr class="baris-cv">

                                <td>
                                    <?= $index + 1 ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= aman($data['nama_pengguna']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= aman($data['judul_cv']) ?>
                                </td>

                                <td>
                                    <?= aman($data['nama_template']) ?>
                                </td>

                                <td>
                                    <?= !empty($data['tanggal_dibuat'])
                                        ? date('d/m/Y', strtotime($data['tanggal_dibuat']))
                                        : '-' ?>
                                </td>

                                <td>

                                    <button
                                        type="button"
                                        class="btn-lihat"
                                        onclick="lihatDetail(this)"

                                        data-judul="<?= aman($data['judul_cv']) ?>"
                                        data-pengguna="<?= aman($data['nama_pengguna']) ?>"
                                        data-nama="<?= aman($data['nama_lengkap']) ?>"
                                        data-email="<?= aman($data['email_cv']) ?>"
                                        data-template="<?= aman($data['nama_template']) ?>"

                                        data-tanggal="<?= !empty($data['tanggal_dibuat'])
                                            ? date('d/m/Y', strtotime($data['tanggal_dibuat']))
                                            : '-' ?>"
                                    >
                                        Lihat
                                    </button>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="6" class="empty-data">
                                Belum ada CV yang dibuat oleh pengguna.
                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- NAVIGASI HALAMAN ADMIN -->

        <div class="page-navigation">

            <a href="kelola_template.php" class="nav-button">
                ← Sebelumnya
            </a>

            <div class="nav-page-info">
                Halaman <strong>3/4</strong>
            </div>

            <a href="pengaturan.php" class="nav-button">
                Selanjutnya →
            </a>

        </div>

    </main>

</div>

<!-- ======================================
     MODAL DETAIL CV
======================================= -->

<div class="modal" id="modalDetail">

    <div class="modal-content">

        <div class="modal-header">

            <h2>Detail CV Pengguna</h2>

            <button
                type="button"
                class="btn-close"
                onclick="tutupDetail()"
            >
                ×
            </button>

        </div>

        <div class="detail-row">

            <label>Nama Pengguna</label>

            <strong id="detailPengguna"></strong>

        </div>

        <div class="detail-row">

            <label>Judul CV</label>

            <strong id="detailJudul"></strong>

        </div>

        <div class="detail-row">

            <label>Nama Lengkap pada CV</label>

            <strong id="detailNama"></strong>

        </div>

        <div class="detail-row">

            <label>Email CV</label>

            <strong id="detailEmail"></strong>

        </div>

        <div class="detail-row">

            <label>Template</label>

            <strong id="detailTemplate"></strong>

        </div>

        <div class="detail-row">

            <label>Tanggal Dibuat</label>

            <strong id="detailTanggal"></strong>

        </div>

    </div>

</div>

<script>

// ==========================================
// FITUR PENCARIAN
// ==========================================

const searchInput = document.getElementById('searchInput');
const semuaBaris = document.querySelectorAll('.baris-cv');

searchInput.addEventListener('input', function() {

    const kataKunci = this.value.toLowerCase();

    semuaBaris.forEach(baris => {

        const isiBaris = baris.textContent.toLowerCase();

        if (isiBaris.includes(kataKunci)) {
            baris.style.display = '';
        } else {
            baris.style.display = 'none';
        }

    });

});

// ==========================================
// MODAL DETAIL CV
// ==========================================

function lihatDetail(tombol) {

    document.getElementById('detailPengguna').textContent =
        tombol.dataset.pengguna;

    document.getElementById('detailJudul').textContent =
        tombol.dataset.judul;

    document.getElementById('detailNama').textContent =
        tombol.dataset.nama;

    document.getElementById('detailEmail').textContent =
        tombol.dataset.email;

    document.getElementById('detailTemplate').textContent =
        tombol.dataset.template;

    document.getElementById('detailTanggal').textContent =
        tombol.dataset.tanggal;

    document.getElementById('modalDetail').classList.add('show');

}

// Menutup modal
function tutupDetail() {

    document.getElementById('modalDetail').classList.remove('show');

}

// Menutup modal jika area luar diklik
document.getElementById('modalDetail').addEventListener('click', function(event) {

    if (event.target === this) {
        tutupDetail();
    }

});

</script>

</body>
</html>
