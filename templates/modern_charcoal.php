
<?php
// TEMPLATE CV MODERN CHARCOAL

if (!isset($cv) || !is_array($cv)) {
    die("Data CV tidak ditemukan.");
}

$pendidikan = $pendidikan ?? [];
$pengalaman = $pengalaman ?? [];
$organisasi = $organisasi ?? [];
$keterampilan = $keterampilan ?? [];
$sertifikat = $sertifikat ?? [];
$proyek = $proyek ?? [];

function escCharcoal($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function tanggalCharcoal($tanggal) {
    if (empty($tanggal)) {
        return '';
    }

    $waktu = strtotime($tanggal);
    return $waktu ? date('M Y', $waktu) : $tanggal;
}

$fotoCharcoal = $foto_url ?? '';

if (!$fotoCharcoal && !empty($cv['foto'])) {
    $fotoCharcoal = 'uploads/' . basename($cv['foto']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>CV Modern Charcoal - <?= escCharcoal($cv['nama_lengkap'] ?? '') ?></title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px;
    background: #e5e7eb;
    font-family: Arial, Helvetica, sans-serif;
    color: #30343b;
    line-height: 1.6;
}

.cv-container {
    max-width: 950px;
    min-height: 1100px;
    margin: auto;
    background: #ffffff;
    box-shadow: 0 6px 25px rgba(0,0,0,.14);
}

/* HEADER */
.header {
    background: #252a31;
    color: white;
    padding: 48px;
    display: flex;
    align-items: center;
    gap: 30px;
    border-bottom: 8px solid #aeb5bf;
}

.profile-photo {
    width: 140px;
    height: 155px;
    object-fit: cover;
    border: 4px solid #d7dbe1;
    filter: grayscale(15%);
}

.header-info {
    min-width: 0;
}

.header h1 {
    color: #ffffff;
    font-size: 31px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    line-height: 1.3;
    margin: 0 0 10px;
    overflow-wrap: anywhere;
}

.header .judul {
    color: #c2c8d0;
    font-size: 13px;
    letter-spacing: 2px;
    text-transform: uppercase;
}

/* KONTAK */
.contact {
    background: #f1f2f4;
    padding: 23px 48px;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px 25px;
    border-bottom: 1px solid #d8dce2;
}

.contact-item {
    min-width: 0;
    font-size: 11px;
    color: #414750;
    overflow-wrap: anywhere;
}

.contact-item strong {
    display: block;
    color: #252a31;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
}

/* KONTEN */
.content {
    display: grid;
    grid-template-columns: 280px 1fr;
    gap: 35px;
    padding: 38px 48px;
}

.sidebar,
.main-content {
    min-width: 0;
}

.sidebar {
    padding-right: 25px;
    border-right: 1px solid #dfe2e7;
}

.section {
    margin-bottom: 30px;
}

.section h2 {
    color: #252a31;
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 1.4px;
    padding-bottom: 10px;
    border-bottom: 3px solid #aeb5bf;
    margin: 0 0 17px;
}

.section > p {
    font-size: 12px;
    color: #555e69;
    line-height: 1.9;
    white-space: pre-line;
    overflow-wrap: anywhere;
}

/* ITEM */
.item {
    margin-bottom: 22px;
    padding: 0 0 15px 16px;
    border-left: 3px solid #8d959f;
    border-bottom: 1px solid #e7e9ec;
    break-inside: avoid;
}

.item h3 {
    color: #252a31;
    font-size: 14px;
    margin: 0 0 5px;
}

.subtitle {
    color: #737c88;
    font-size: 12px;
    font-weight: bold;
}

.date {
    color: #929aa4;
    font-size: 10px;
    margin: 6px 0;
    text-transform: uppercase;
    letter-spacing: .5px;
}

.description {
    color: #555e69;
    font-size: 11px;
    line-height: 1.8;
    white-space: pre-line;
    overflow-wrap: anywhere;
    margin: 5px 0;
}

/* KETERAMPILAN */
.skill {
    display: block;
    padding: 8px 10px;
    margin-bottom: 9px;
    background: #f1f2f4;
    border-left: 3px solid #8d959f;
    color: #30343b;
    font-size: 11px;
}

.skill-type {
    display: block;
    color: #818994;
    font-size: 10px;
    margin-top: 3px;
}

/* SERTIFIKAT */
.certificate {
    padding: 12px;
    margin-bottom: 14px;
    background: #f5f6f7;
    border: 1px solid #e0e3e7;
    break-inside: avoid;
}

.certificate strong {
    display: block;
    color: #30343b;
    font-size: 11px;
}

.certificate p {
    color: #737c88;
    font-size: 10px;
    margin: 5px 0;
}

.certificate-photo {
    display: block;
    width: 100%;
    max-width: 190px;
    max-height: 170px;
    object-fit: contain;
    margin-top: 10px;
    background: white;
    border: 1px solid #d8dce2;
}

/* TEKNOLOGI */
.project-tech {
    color: #414750;
    font-weight: bold;
}

/* FOOTER */
.footer {
    background: #252a31;
    color: #c2c8d0;
    padding: 15px;
    text-align: center;
    font-size: 10px;
    letter-spacing: 3px;
}

@media(max-width: 700px) {
    body {
        padding: 10px;
    }

    .header {
        flex-direction: column;
        text-align: center;
        padding: 30px 20px;
    }

    .header h1 {
        font-size: 24px;
    }

    .contact {
        padding: 20px;
        grid-template-columns: 1fr 1fr;
    }

    .content {
        grid-template-columns: 1fr;
        padding: 28px;
    }

    .sidebar {
        border-right: none;
        border-bottom: 1px solid #dfe2e7;
        padding: 0 0 20px;
    }
}

@media print {
    @page {
        size: A4;
        margin: 0;
    }

    body {
        padding: 0;
        background: white;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .cv-container {
        max-width: 100%;
        box-shadow: none;
    }

    .header,
    .footer {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .section,
    .item,
    .certificate {
        break-inside: avoid;
    }
}
</style>
</head>

<body>

<div class="cv-container">

    <!-- HEADER -->
    <header class="header">

        <?php if (!empty($fotoCharcoal)): ?>
            <img src="<?= escCharcoal($fotoCharcoal) ?>"
                 class="profile-photo"
                 alt="Foto Profil">
        <?php endif; ?>

        <div class="header-info">
            <h1><?= escCharcoal($cv['nama_lengkap'] ?? '') ?></h1>

            <div class="judul">
                <?= escCharcoal($cv['judul_cv'] ?? 'Curriculum Vitae') ?>
            </div>
        </div>

    </header>

    <!-- KONTAK -->
    <div class="contact">

        <?php
        $kontakCharcoal = [
            'Email' => $cv['email_cv'] ?? '',
            'Nomor HP' => $cv['nomor_hp'] ?? '',
            'Alamat' => $cv['alamat'] ?? '',
            'Kota' => $cv['kota'] ?? '',
            'LinkedIn' => $cv['linkedin'] ?? '',
            'Portofolio' => $cv['portofolio'] ?? ''
        ];
        ?>

        <?php foreach ($kontakCharcoal as $label => $nilai): ?>
            <?php if (!empty($nilai)): ?>
                <div class="contact-item">
                    <strong><?= escCharcoal($label) ?></strong>
                    <?= escCharcoal($nilai) ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

    </div>

    <main class="content">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <!-- PROFIL -->
            <?php if (!empty($cv['profil_singkat'])): ?>
            <section class="section">
                <h2>Profil</h2>
                <p><?= escCharcoal($cv['profil_singkat']) ?></p>
            </section>
            <?php endif; ?>

            <!-- KETERAMPILAN -->
            <?php if (!empty($keterampilan)): ?>
            <section class="section">
                <h2>Keahlian</h2>

                <?php foreach ($keterampilan as $item): ?>
                    <div class="skill">

                        <strong>
                            <?= escCharcoal($item['nama_keterampilan'] ?? '') ?>
                        </strong>

                        <?php if (!empty($item['jenis_keterampilan'])): ?>
                            <span class="skill-type">
                                <?= escCharcoal($item['jenis_keterampilan']) ?>
                            </span>
                        <?php endif; ?>

                    </div>
                <?php endforeach; ?>

            </section>
            <?php endif; ?>

            <!-- PENDIDIKAN -->
            <?php if (!empty($pendidikan)): ?>
            <section class="section">
                <h2>Pendidikan</h2>

                <?php foreach ($pendidikan as $item): ?>
                <div class="item">

                    <h3><?= escCharcoal($item['nama_institusi'] ?? '') ?></h3>

                    <div class="subtitle">
                        <?= escCharcoal($item['jenjang'] ?? '') ?>
                        <?= !empty($item['jurusan']) ? ' - ' . escCharcoal($item['jurusan']) : '' ?>
                    </div>

                    <div class="date">
                        <?= escCharcoal($item['tahun_masuk'] ?? '') ?>
                        -
                        <?= escCharcoal($item['tahun_selesai'] ?? '') ?>
                    </div>

                    <?php if (isset($item['ipk']) && $item['ipk'] !== '' && $item['ipk'] !== null): ?>
                        <p class="description">IPK: <?= escCharcoal($item['ipk']) ?></p>
                    <?php endif; ?>

                </div>
                <?php endforeach; ?>

            </section>
            <?php endif; ?>

            <!-- SERTIFIKAT -->
            <?php if (!empty($sertifikat)): ?>
            <section class="section">
                <h2>Sertifikat</h2>

                <?php foreach ($sertifikat as $item): ?>
                <div class="certificate">

                    <strong>
                        <?= escCharcoal($item['nama_sertifikat'] ?? '') ?>
                    </strong>

                    <?php if (!empty($item['penerbit'])): ?>
                        <p>Penerbit: <?= escCharcoal($item['penerbit']) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($item['tahun'])): ?>
                        <p>Tahun: <?= escCharcoal($item['tahun']) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($item['foto_sertifikat'])): ?>
                        <img src="<?= escCharcoal($item['foto_sertifikat']) ?>"
                             class="certificate-photo"
                             alt="Foto Sertifikat">
                    <?php endif; ?>

                </div>
                <?php endforeach; ?>

            </section>
            <?php endif; ?>

        </aside>

        <!-- KONTEN UTAMA -->
        <div class="main-content">

            <!-- PENGALAMAN KERJA -->
            <?php if (!empty($pengalaman)): ?>
            <section class="section">
                <h2>Pengalaman Kerja</h2>

                <?php foreach ($pengalaman as $item): ?>
                <div class="item">

                    <h3><?= escCharcoal($item['posisi'] ?? '') ?></h3>

                    <div class="subtitle">
                        <?= escCharcoal($item['nama_perusahaan'] ?? '') ?>
                    </div>

                    <div class="date">
                        <?= escCharcoal(tanggalCharcoal($item['tanggal_mulai'] ?? '')) ?>
                        -
                        <?= escCharcoal(tanggalCharcoal($item['tanggal_selesai'] ?? '')) ?>
                    </div>

                    <?php if (!empty($item['lokasi'])): ?>
                        <p class="description">
                            Lokasi: <?= escCharcoal($item['lokasi']) ?>
                        </p>
                    <?php endif; ?>

                    <?php if (!empty($item['deskripsi'])): ?>
                        <p class="description">
                            <?= escCharcoal($item['deskripsi']) ?>
                        </p>
                    <?php endif; ?>

                </div>
                <?php endforeach; ?>

            </section>
            <?php endif; ?>

            <!-- ORGANISASI -->
            <?php if (!empty($organisasi)): ?>
            <section class="section">
                <h2>Pengalaman Organisasi</h2>

                <?php foreach ($organisasi as $item): ?>
                <div class="item">

                    <h3><?= escCharcoal($item['nama_organisasi'] ?? '') ?></h3>

                    <div class="subtitle">
                        <?= escCharcoal($item['jabatan'] ?? '') ?>
                    </div>

                    <div class="date">
                        <?= escCharcoal(tanggalCharcoal($item['tanggal_mulai'] ?? '')) ?>
                        -
                        <?= escCharcoal(tanggalCharcoal($item['tanggal_selesai'] ?? '')) ?>
                    </div>

                    <?php if (!empty($item['deskripsi'])): ?>
                        <p class="description">
                            <?= escCharcoal($item['deskripsi']) ?>
                        </p>
                    <?php endif; ?>

                </div>
                <?php endforeach; ?>

            </section>
            <?php endif; ?>

            <!-- PROYEK -->
            <?php if (!empty($proyek)): ?>
            <section class="section">
                <h2>Proyek</h2>

                <?php foreach ($proyek as $item): ?>
                <div class="item">

                    <h3><?= escCharcoal($item['nama_proyek'] ?? '') ?></h3>

                    <?php if (!empty($item['peran'])): ?>
                        <div class="subtitle">
                            Peran: <?= escCharcoal($item['peran']) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($item['deskripsi'])): ?>
                        <p class="description">
                            <?= escCharcoal($item['deskripsi']) ?>
                        </p>
                    <?php endif; ?>

                    <?php if (!empty($item['teknologi'])): ?>
                        <p class="description">
                            <span class="project-tech">Teknologi:</span>
                            <?= escCharcoal(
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

        </div>

    </main>

    <footer class="footer">
        CURRICULUM VITAE
    </footer>

</div>

</body>
</html>
