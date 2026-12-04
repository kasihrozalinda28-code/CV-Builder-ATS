
<?php
// TEMPLATE CV MODERN BLUE

if (!isset($cv) || !is_array($cv)) {
    die("Data CV tidak ditemukan.");
}

$pendidikan = $pendidikan ?? [];
$pengalaman = $pengalaman ?? [];
$organisasi = $organisasi ?? [];
$keterampilan = $keterampilan ?? [];
$sertifikat = $sertifikat ?? [];
$proyek = $proyek ?? [];

function escBlue($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function tanggalBlue($tanggal) {
    if (empty($tanggal)) {
        return '';
    }

    $waktu = strtotime($tanggal);

    return $waktu ? date('M Y', $waktu) : $tanggal;
}

$fotoUrl = $foto_url ?? '';

if (!$fotoUrl && !empty($cv['foto'])) {
    $fotoUrl = 'uploads/' . basename($cv['foto']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>CV - <?= escBlue($cv['nama_lengkap'] ?? '') ?></title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px;
    background: #e8edf5;
    font-family: Arial, Helvetica, sans-serif;
    color: #26364b;
    line-height: 1.5;
}

.cv-container {
    width: 100%;
    max-width: 950px;
    min-height: 1100px;
    margin: auto;
    background: #ffffff;
    display: grid;
    grid-template-columns: 290px 1fr;
    box-shadow: 0 5px 25px rgba(0, 0, 0, 0.12);
}

/* SIDEBAR */
.sidebar {
    background: linear-gradient(180deg, #123b68, #092b50);
    color: #ffffff;
    padding: 40px 27px;
}

.profile-photo {
    width: 135px;
    height: 155px;
    object-fit: cover;
    display: block;
    margin: 0 auto 24px;
    border: 4px solid #ffffff;
    border-radius: 10px;
}

.sidebar h1 {
    text-align: center;
    font-size: 24px;
    line-height: 1.4;
    margin: 0 0 10px;
    overflow-wrap: anywhere;
}

.cv-label {
    text-align: center;
    color: #b9d8f5;
    font-size: 12px;
    margin-bottom: 30px;
}

.sidebar-section {
    margin-top: 28px;
}

.sidebar-section h2 {
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 1.2px;
    border-bottom: 2px solid #77b8f5;
    padding-bottom: 9px;
    margin-bottom: 14px;
}

.sidebar p {
    font-size: 12px;
    line-height: 1.8;
    overflow-wrap: anywhere;
    margin: 7px 0;
}

.contact-label {
    color: #a9d3fa;
    font-weight: bold;
}

.skill-item {
    margin-bottom: 13px;
}

.skill {
    display: inline-block;
    background: rgba(255,255,255,.13);
    border: 1px solid rgba(255,255,255,.35);
    border-radius: 5px;
    padding: 6px 9px;
    margin: 3px;
    font-size: 11px;
}

.skill-type {
    display: block;
    color: #a9d3fa;
    font-size: 10px;
    margin: 3px 4px;
}

/* SERTIFIKAT */
.certificate-item {
    margin-bottom: 20px;
    break-inside: avoid;
}

.certificate-item strong {
    font-size: 12px;
    display: block;
    overflow-wrap: anywhere;
}

.certificate-item p {
    margin: 3px 0;
    font-size: 11px;
}

.certificate-photo {
    display: block;
    width: 100%;
    max-width: 220px;
    height: auto;
    max-height: 250px;
    margin-top: 10px;
    border: 2px solid rgba(255,255,255,.65);
    border-radius: 5px;
    object-fit: contain;
    background: #ffffff;
}

/* KONTEN UTAMA */
.main-content {
    padding: 48px 38px;
    min-width: 0;
}

.main-header {
    border-bottom: 3px solid #1d75c7;
    padding-bottom: 18px;
    margin-bottom: 30px;
}

.main-header h2 {
    color: #123b68;
    font-size: 25px;
    margin: 0;
    letter-spacing: 1px;
}

.main-header p {
    color: #6c829b;
    font-size: 12px;
    margin: 6px 0 0;
}

.main-section {
    margin-bottom: 30px;
}

.main-section h2 {
    color: #14518b;
    font-size: 16px;
    text-transform: uppercase;
    letter-spacing: 1px;
    border-bottom: 2px solid #1d75c7;
    padding-bottom: 9px;
    margin-bottom: 17px;
}

.main-section > p {
    font-size: 12px;
    line-height: 1.9;
    white-space: pre-line;
    color: #43556b;
    overflow-wrap: anywhere;
}

.item {
    margin-bottom: 21px;
    padding: 3px 0 3px 15px;
    border-left: 3px solid #7eb9ed;
    break-inside: avoid;
}

.item h3 {
    font-size: 14px;
    color: #183e68;
    margin: 0 0 5px;
}

.subtitle {
    font-size: 12px;
    font-weight: bold;
    color: #4d6c8c;
    margin-bottom: 5px;
}

.date {
    font-size: 11px;
    color: #7b8794;
    margin-bottom: 7px;
}

.description {
    font-size: 12px;
    line-height: 1.8;
    white-space: pre-line;
    color: #43556b;
    margin: 5px 0;
    overflow-wrap: anywhere;
}

.project-tech {
    color: #14518b;
    font-size: 11px;
    font-weight: bold;
}

/* RESPONSIVE */
@media(max-width: 700px) {
    body {
        padding: 10px;
    }

    .cv-container {
        grid-template-columns: 1fr;
    }

    .sidebar {
        padding: 30px;
    }

    .main-content {
        padding: 30px 25px;
    }

    .certificate-photo {
        max-width: 250px;
    }
}

/* CETAK CV */
@media print {
    @page {
        size: A4;
        margin: 0;
    }

    body {
        padding: 0;
        background: #ffffff;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .cv-container {
        max-width: 100%;
        min-height: 100vh;
        box-shadow: none;
    }

    .sidebar {
        background: #123b68 !important;
        color: #ffffff !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .certificate-photo {
        max-width: 200px;
        max-height: 220px;
    }

    .main-section,
    .item,
    .sidebar-section,
    .certificate-item {
        break-inside: avoid;
    }
}
</style>
</head>

<body>

<div class="cv-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <?php if (!empty($fotoUrl)): ?>
            <img
                src="<?= escBlue($fotoUrl) ?>"
                class="profile-photo"
                alt="Foto Profil"
            >
        <?php endif; ?>

        <h1><?= escBlue($cv['nama_lengkap'] ?? '') ?></h1>

        <div class="cv-label">
            <?= escBlue($cv['judul_cv'] ?? 'Curriculum Vitae') ?>
        </div>

        <!-- INFORMASI KONTAK -->
        <div class="sidebar-section">

            <h2>Informasi Kontak</h2>

            <?php if (!empty($cv['email_cv'])): ?>
                <p>
                    <span class="contact-label">Email</span><br>
                    <?= escBlue($cv['email_cv']) ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($cv['nomor_hp'])): ?>
                <p>
                    <span class="contact-label">Nomor HP</span><br>
                    <?= escBlue($cv['nomor_hp']) ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($cv['alamat'])): ?>
                <p>
                    <span class="contact-label">Alamat</span><br>
                    <?= escBlue($cv['alamat']) ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($cv['kota'])): ?>
                <p>
                    <span class="contact-label">Kota</span><br>
                    <?= escBlue($cv['kota']) ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($cv['linkedin'])): ?>
                <p>
                    <span class="contact-label">LinkedIn</span><br>
                    <?= escBlue($cv['linkedin']) ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($cv['portofolio'])): ?>
                <p>
                    <span class="contact-label">Portofolio</span><br>
                    <?= escBlue($cv['portofolio']) ?>
                </p>
            <?php endif; ?>

        </div>

        <!-- KETERAMPILAN -->
        <?php if (!empty($keterampilan)): ?>
        <div class="sidebar-section">

            <h2>Keterampilan</h2>

            <?php foreach ($keterampilan as $item): ?>
                <div class="skill-item">

                    <span class="skill">
                        <?= escBlue($item['nama_keterampilan'] ?? '') ?>
                    </span>

                    <?php if (!empty($item['jenis_keterampilan'])): ?>
                        <span class="skill-type">
                            <?= escBlue($item['jenis_keterampilan']) ?>
                        </span>
                    <?php endif; ?>

                </div>
            <?php endforeach; ?>

        </div>
        <?php endif; ?>

        <!-- SERTIFIKAT DENGAN FOTO -->
        <?php if (!empty($sertifikat)): ?>
        <div class="sidebar-section">

            <h2>Sertifikat</h2>

            <?php foreach ($sertifikat as $item): ?>
                <div class="certificate-item">

                    <?php if (!empty($item['nama_sertifikat'])): ?>
                        <strong>
                            <?= escBlue($item['nama_sertifikat']) ?>
                        </strong>
                    <?php endif; ?>

                    <?php if (!empty($item['penerbit'])): ?>
                        <p>
                            Penerbit: <?= escBlue($item['penerbit']) ?>
                        </p>
                    <?php endif; ?>

                    <?php if (!empty($item['tahun'])): ?>
                        <p>
                            Tahun: <?= escBlue($item['tahun']) ?>
                        </p>
                    <?php endif; ?>

                    <?php if (!empty($item['foto_sertifikat'])): ?>
                        <img
                            src="<?= escBlue($item['foto_sertifikat']) ?>"
                            class="certificate-photo"
                            alt="Foto Sertifikat"
                        >
                    <?php endif; ?>

                </div>
            <?php endforeach; ?>

        </div>
        <?php endif; ?>

    </aside>

    <!-- KONTEN UTAMA -->
    <main class="main-content">

        <div class="main-header">
            <h2>CURRICULUM VITAE</h2>
            <p>Professional Profile</p>
        </div>

        <!-- PROFIL -->
        <?php if (!empty($cv['profil_singkat'])): ?>
        <section class="main-section">

            <h2>Profil Profesional</h2>

            <p><?= escBlue($cv['profil_singkat']) ?></p>

        </section>
        <?php endif; ?>

        <!-- PENDIDIKAN -->
        <?php if (!empty($pendidikan)): ?>
        <section class="main-section">

            <h2>Pendidikan</h2>

            <?php foreach ($pendidikan as $item): ?>
            <div class="item">

                <h3>
                    <?= escBlue($item['nama_institusi'] ?? '') ?>
                </h3>

                <div class="subtitle">
                    <?= escBlue($item['jenjang'] ?? '') ?>

                    <?php if (!empty($item['jurusan'])): ?>
                        - <?= escBlue($item['jurusan']) ?>
                    <?php endif; ?>
                </div>

                <?php if (!empty($item['tahun_masuk']) || !empty($item['tahun_selesai'])): ?>
                    <div class="date">
                        <?= escBlue($item['tahun_masuk'] ?? '') ?>
                        -
                        <?= escBlue($item['tahun_selesai'] ?? '') ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($item['ipk']) && $item['ipk'] !== '' && $item['ipk'] !== null): ?>
                    <p class="description">
                        IPK: <?= escBlue($item['ipk']) ?>
                    </p>
                <?php endif; ?>

            </div>
            <?php endforeach; ?>

        </section>
        <?php endif; ?>

        <!-- PENGALAMAN KERJA -->
        <?php if (!empty($pengalaman)): ?>
        <section class="main-section">

            <h2>Pengalaman Kerja</h2>

            <?php foreach ($pengalaman as $item): ?>
            <div class="item">

                <h3>
                    <?= escBlue($item['posisi'] ?? '') ?>
                </h3>

                <div class="subtitle">
                    <?= escBlue($item['nama_perusahaan'] ?? '') ?>
                </div>

                <div class="date">
                    <?= escBlue(tanggalBlue($item['tanggal_mulai'] ?? '')) ?>
                    -
                    <?= escBlue(tanggalBlue($item['tanggal_selesai'] ?? '')) ?>
                </div>

                <?php if (!empty($item['lokasi'])): ?>
                    <p class="description">
                        Lokasi: <?= escBlue($item['lokasi']) ?>
                    </p>
                <?php endif; ?>

                <?php if (!empty($item['deskripsi'])): ?>
                    <p class="description">
                        <?= escBlue($item['deskripsi']) ?>
                    </p>
                <?php endif; ?>

            </div>
            <?php endforeach; ?>

        </section>
        <?php endif; ?>

        <!-- ORGANISASI -->
        <?php if (!empty($organisasi)): ?>
        <section class="main-section">

            <h2>Pengalaman Organisasi</h2>

            <?php foreach ($organisasi as $item): ?>
            <div class="item">

                <h3>
                    <?= escBlue($item['nama_organisasi'] ?? '') ?>
                </h3>

                <div class="subtitle">
                    <?= escBlue($item['jabatan'] ?? '') ?>
                </div>

                <div class="date">
                    <?= escBlue(tanggalBlue($item['tanggal_mulai'] ?? '')) ?>
                    -
                    <?= escBlue(tanggalBlue($item['tanggal_selesai'] ?? '')) ?>
                </div>

                <?php if (!empty($item['deskripsi'])): ?>
                    <p class="description">
                        <?= escBlue($item['deskripsi']) ?>
                    </p>
                <?php endif; ?>

            </div>
            <?php endforeach; ?>

        </section>
        <?php endif; ?>

        <!-- PROYEK -->
        <?php if (!empty($proyek)): ?>
        <section class="main-section">

            <h2>Proyek</h2>

            <?php foreach ($proyek as $item): ?>
            <div class="item">

                <h3>
                    <?= escBlue($item['nama_proyek'] ?? '') ?>
                </h3>

                <?php if (!empty($item['peran'])): ?>
                    <div class="subtitle">
                        Peran: <?= escBlue($item['peran']) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($item['deskripsi'])): ?>
                    <p class="description">
                        <?= escBlue($item['deskripsi']) ?>
                    </p>
                <?php endif; ?>

                <?php if (!empty($item['teknologi'])): ?>
                    <p class="description">
                        <span class="project-tech">
                            Teknologi yang Digunakan:
                        </span>

                        <?= escBlue(
                            is_array($item['teknologi'])
                            ? implode(', ', $item['teknologi'])
                            : $item['teknologi']
                        ) ?>
                    </p>
                <?php endif; ?>

            </div>
            <?php endforeach; ?>

        </section>
        <?php endif; ?>

    </main>

</div>

</body>
</html>
