
<?php
// TEMPLATE CV PROFESSIONAL NAVY

if (!isset($cv) || !is_array($cv)) {
    die("Data CV tidak ditemukan.");
}

$pendidikan = $pendidikan ?? [];
$pengalaman = $pengalaman ?? [];
$organisasi = $organisasi ?? [];
$keterampilan = $keterampilan ?? [];
$sertifikat = $sertifikat ?? [];
$proyek = $proyek ?? [];

function escNavy($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function tanggalNavy($tanggal) {
    if (empty($tanggal)) {
        return '';
    }

    $waktu = strtotime($tanggal);
    return $waktu ? date('M Y', $waktu) : $tanggal;
}

$fotoNavy = $foto_url ?? '';

if (!$fotoNavy && !empty($cv['foto'])) {
    $fotoNavy = 'uploads/' . basename($cv['foto']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CV Professional Navy - <?= escNavy($cv['nama_lengkap'] ?? '') ?></title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px;
    background: #e9edf3;
    font-family: Arial, Helvetica, sans-serif;
    color: #26364b;
    line-height: 1.6;
}

.cv-container {
    max-width: 950px;
    min-height: 1100px;
    margin: auto;
    background: #fff;
    box-shadow: 0 5px 25px rgba(0,0,0,.12);
}

/* HEADER */
.header {
    background: #142b49;
    color: white;
    padding: 42px 48px;
    display: flex;
    align-items: center;
    gap: 30px;
    border-bottom: 7px solid #c49b54;
}

.profile-photo {
    width: 145px;
    height: 165px;
    object-fit: cover;
    border: 4px solid white;
    border-radius: 5px;
}

.header-info {
    min-width: 0;
}

.header h1 {
    font-size: 30px;
    margin: 0 0 8px;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    overflow-wrap: anywhere;
}

.header .judul {
    color: #d7bd8d;
    font-size: 14px;
    letter-spacing: 2px;
    text-transform: uppercase;
}

/* KONTAK */
.contact {
    background: #f2f4f7;
    padding: 22px 48px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px 25px;
    border-bottom: 1px solid #dce2e9;
}

.contact-item {
    font-size: 12px;
    overflow-wrap: anywhere;
}

.contact-item strong {
    color: #142b49;
    display: block;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
}

/* KONTEN */
.content {
    padding: 35px 48px 45px;
}

.section {
    margin-bottom: 30px;
}

.section h2 {
    color: #142b49;
    font-size: 16px;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    border-bottom: 2px solid #c49b54;
    padding-bottom: 9px;
    margin: 0 0 17px;
}

.section > p {
    font-size: 13px;
    color: #526174;
    line-height: 1.9;
    white-space: pre-line;
    overflow-wrap: anywhere;
}

.item {
    margin-bottom: 21px;
    padding-left: 18px;
    border-left: 3px solid #c49b54;
    break-inside: avoid;
}

.item h3 {
    color: #142b49;
    font-size: 14px;
    margin: 0 0 4px;
}

.subtitle {
    color: #65758a;
    font-size: 12px;
    font-weight: bold;
}

.date {
    color: #9a7b43;
    font-size: 11px;
    margin: 5px 0;
}

.description {
    color: #526174;
    font-size: 12px;
    line-height: 1.8;
    white-space: pre-line;
    overflow-wrap: anywhere;
    margin: 5px 0;
}

/* KETERAMPILAN */
.skills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.skill {
    background: #edf1f6;
    color: #142b49;
    border: 1px solid #d4dce7;
    padding: 7px 12px;
    border-radius: 3px;
    font-size: 11px;
}

.skill-type {
    color: #8a7148;
    font-size: 10px;
    margin-left: 4px;
}

/* SERTIFIKAT */
.certificate {
    display: inline-block;
    vertical-align: top;
    width: 45%;
    margin: 0 3% 18px 0;
    padding: 13px;
    background: #f5f6f8;
    border: 1px solid #dce2e9;
    break-inside: avoid;
}

.certificate strong {
    display: block;
    color: #142b49;
    font-size: 12px;
}

.certificate p {
    font-size: 11px;
    margin: 5px 0;
}

.certificate-photo {
    display: block;
    width: 100%;
    max-width: 190px;
    max-height: 180px;
    object-fit: contain;
    margin-top: 10px;
    background: white;
}

/* FOOTER */
.footer {
    background: #142b49;
    height: 12px;
    border-top: 3px solid #c49b54;
}

@media(max-width: 650px) {
    body {
        padding: 10px;
    }

    .header {
        padding: 25px;
        flex-direction: column;
        text-align: center;
    }

    .header h1 {
        font-size: 23px;
    }

    .contact {
        padding: 20px;
        grid-template-columns: 1fr;
    }

    .content {
        padding: 25px;
    }

    .certificate {
        width: 100%;
        margin-right: 0;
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

        <?php if (!empty($fotoNavy)): ?>
            <img src="<?= escNavy($fotoNavy) ?>"
                 class="profile-photo"
                 alt="Foto Profil">
        <?php endif; ?>

        <div class="header-info">
            <h1><?= escNavy($cv['nama_lengkap'] ?? '') ?></h1>

            <div class="judul">
                <?= escNavy($cv['judul_cv'] ?? 'Curriculum Vitae') ?>
            </div>
        </div>

    </header>

    <!-- INFORMASI KONTAK -->
    <div class="contact">

        <?php
        $kontak = [
            'Email' => $cv['email_cv'] ?? '',
            'Nomor HP' => $cv['nomor_hp'] ?? '',
            'Alamat' => $cv['alamat'] ?? '',
            'Kota' => $cv['kota'] ?? '',
            'LinkedIn' => $cv['linkedin'] ?? '',
            'Portofolio' => $cv['portofolio'] ?? ''
        ];
        ?>

        <?php foreach ($kontak as $label => $nilai): ?>
            <?php if (!empty($nilai)): ?>
                <div class="contact-item">
                    <strong><?= escNavy($label) ?></strong>
                    <?= escNavy($nilai) ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

    </div>

    <main class="content">

        <!-- PROFIL -->
        <?php if (!empty($cv['profil_singkat'])): ?>
        <section class="section">
            <h2>Profil Profesional</h2>
            <p><?= escNavy($cv['profil_singkat']) ?></p>
        </section>
        <?php endif; ?>

        <!-- PENDIDIKAN -->
        <?php if (!empty($pendidikan)): ?>
        <section class="section">
            <h2>Riwayat Pendidikan</h2>

            <?php foreach ($pendidikan as $item): ?>
            <div class="item">

                <h3><?= escNavy($item['nama_institusi'] ?? '') ?></h3>

                <div class="subtitle">
                    <?= escNavy($item['jenjang'] ?? '') ?>
                    <?= !empty($item['jurusan']) ? ' - ' . escNavy($item['jurusan']) : '' ?>
                </div>

                <div class="date">
                    <?= escNavy($item['tahun_masuk'] ?? '') ?>
                    -
                    <?= escNavy($item['tahun_selesai'] ?? '') ?>
                </div>

                <?php if (isset($item['ipk']) && $item['ipk'] !== '' && $item['ipk'] !== null): ?>
                    <p class="description">IPK: <?= escNavy($item['ipk']) ?></p>
                <?php endif; ?>

            </div>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>

        <!-- PENGALAMAN KERJA -->
        <?php if (!empty($pengalaman)): ?>
        <section class="section">
            <h2>Pengalaman Kerja</h2>

            <?php foreach ($pengalaman as $item): ?>
            <div class="item">

                <h3><?= escNavy($item['posisi'] ?? '') ?></h3>

                <div class="subtitle">
                    <?= escNavy($item['nama_perusahaan'] ?? '') ?>
                </div>

                <div class="date">
                    <?= escNavy(tanggalNavy($item['tanggal_mulai'] ?? '')) ?>
                    -
                    <?= escNavy(tanggalNavy($item['tanggal_selesai'] ?? '')) ?>
                </div>

                <?php if (!empty($item['lokasi'])): ?>
                    <p class="description">Lokasi: <?= escNavy($item['lokasi']) ?></p>
                <?php endif; ?>

                <?php if (!empty($item['deskripsi'])): ?>
                    <p class="description"><?= escNavy($item['deskripsi']) ?></p>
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

                <h3><?= escNavy($item['nama_organisasi'] ?? '') ?></h3>

                <div class="subtitle">
                    <?= escNavy($item['jabatan'] ?? '') ?>
                </div>

                <div class="date">
                    <?= escNavy(tanggalNavy($item['tanggal_mulai'] ?? '')) ?>
                    -
                    <?= escNavy(tanggalNavy($item['tanggal_selesai'] ?? '')) ?>
                </div>

                <?php if (!empty($item['deskripsi'])): ?>
                    <p class="description"><?= escNavy($item['deskripsi']) ?></p>
                <?php endif; ?>

            </div>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>

        <!-- KETERAMPILAN -->
        <?php if (!empty($keterampilan)): ?>
        <section class="section">
            <h2>Keterampilan</h2>

            <div class="skills">
                <?php foreach ($keterampilan as $item): ?>
                    <span class="skill">
                        <?= escNavy($item['nama_keterampilan'] ?? '') ?>

                        <?php if (!empty($item['jenis_keterampilan'])): ?>
                            <span class="skill-type">
                                (<?= escNavy($item['jenis_keterampilan']) ?>)
                            </span>
                        <?php endif; ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- SERTIFIKAT -->
        <?php if (!empty($sertifikat)): ?>
        <section class="section">
            <h2>Sertifikat</h2>

            <?php foreach ($sertifikat as $item): ?>
            <div class="certificate">

                <strong><?= escNavy($item['nama_sertifikat'] ?? '') ?></strong>

                <?php if (!empty($item['penerbit'])): ?>
                    <p>Penerbit: <?= escNavy($item['penerbit']) ?></p>
                <?php endif; ?>

                <?php if (!empty($item['tahun'])): ?>
                    <p>Tahun: <?= escNavy($item['tahun']) ?></p>
                <?php endif; ?>

                <?php if (!empty($item['foto_sertifikat'])): ?>
                    <img src="<?= escNavy($item['foto_sertifikat']) ?>"
                         class="certificate-photo"
                         alt="Foto Sertifikat">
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

                <h3><?= escNavy($item['nama_proyek'] ?? '') ?></h3>

                <?php if (!empty($item['peran'])): ?>
                    <div class="subtitle">
                        Peran: <?= escNavy($item['peran']) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($item['deskripsi'])): ?>
                    <p class="description"><?= escNavy($item['deskripsi']) ?></p>
                <?php endif; ?>

                <?php if (!empty($item['teknologi'])): ?>
                    <p class="description">
                        <strong>Teknologi:</strong>
                        <?= escNavy(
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

    <div class="footer"></div>

</div>

</body>
</html>
