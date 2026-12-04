
<?php
// TEMPLATE CV ELEGANT BEIGE

if (!isset($cv) || !is_array($cv)) {
    die("Data CV tidak ditemukan.");
}

$pendidikan = $pendidikan ?? [];
$pengalaman = $pengalaman ?? [];
$organisasi = $organisasi ?? [];
$keterampilan = $keterampilan ?? [];
$sertifikat = $sertifikat ?? [];
$proyek = $proyek ?? [];

function escBeige($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function tanggalBeige($tanggal) {
    if (empty($tanggal)) {
        return '';
    }

    $waktu = strtotime($tanggal);
    return $waktu ? date('M Y', $waktu) : $tanggal;
}

$fotoBeige = $foto_url ?? '';

if (!$fotoBeige && !empty($cv['foto'])) {
    $fotoBeige = 'uploads/' . basename($cv['foto']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>CV Elegant Beige - <?= escBeige($cv['nama_lengkap'] ?? '') ?></title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px;
    background: #eee9df;
    font-family: Georgia, 'Times New Roman', serif;
    color: #51483e;
    line-height: 1.6;
}

.cv-container {
    max-width: 950px;
    min-height: 1100px;
    margin: auto;
    background: #fffdf8;
    box-shadow: 0 6px 25px rgba(65, 52, 36, .12);
}

/* HEADER */
.header {
    padding: 42px 48px;
    background: #e8dfd0;
    display: flex;
    align-items: center;
    gap: 30px;
    border-bottom: 1px solid #c6b79f;
}

.profile-photo {
    width: 135px;
    height: 155px;
    object-fit: cover;
    border: 5px solid #fffdf8;
    box-shadow: 0 3px 12px rgba(75, 60, 40, .15);
}

.header-info {
    min-width: 0;
}

.header h1 {
    color: #4b4033;
    font-size: 30px;
    line-height: 1.3;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin: 0 0 10px;
    overflow-wrap: anywhere;
}

.header .judul {
    color: #927653;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 3px;
}

/* KONTAK */
.contact {
    padding: 22px 48px;
    background: #f7f3eb;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px 25px;
    border-bottom: 1px solid #e2d8c8;
}

.contact-item {
    min-width: 0;
    font-size: 11px;
    overflow-wrap: anywhere;
}

.contact-item strong {
    display: block;
    color: #96764e;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1.2px;
}

/* KONTEN DUA KOLOM */
.content {
    display: grid;
    grid-template-columns: 1fr 1.35fr;
    gap: 35px;
    padding: 38px 48px;
}

.left-column,
.right-column {
    min-width: 0;
}

.section {
    margin-bottom: 30px;
}

.section h2 {
    color: #765c3d;
    font-size: 15px;
    text-transform: uppercase;
    letter-spacing: 2px;
    border-bottom: 1px solid #b99d78;
    padding-bottom: 10px;
    margin: 0 0 17px;
}

.section > p {
    color: #62594e;
    font-size: 12px;
    line-height: 1.9;
    white-space: pre-line;
    overflow-wrap: anywhere;
}

/* ITEM */
.item {
    margin-bottom: 21px;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee7dc;
    break-inside: avoid;
}

.item h3 {
    color: #4b4033;
    font-size: 13px;
    margin: 0 0 5px;
}

.subtitle {
    color: #94744d;
    font-size: 11px;
    font-style: italic;
}

.date {
    color: #9b8a74;
    font-size: 10px;
    margin: 5px 0;
}

.description {
    color: #62594e;
    font-size: 11px;
    line-height: 1.8;
    white-space: pre-line;
    overflow-wrap: anywhere;
    margin: 6px 0;
}

/* KETERAMPILAN */
.skill-item {
    padding: 9px 12px;
    margin-bottom: 9px;
    background: #f5f0e7;
    border-left: 3px solid #a78b65;
    font-size: 11px;
}

.skill-name {
    display: block;
    color: #594a38;
    font-weight: bold;
}

.skill-type {
    color: #9a8060;
    font-size: 10px;
}

/* SERTIFIKAT */
.certificate {
    margin-bottom: 15px;
    padding: 12px;
    background: #f8f5ee;
    border: 1px solid #e5dac9;
    break-inside: avoid;
}

.certificate strong {
    display: block;
    color: #594a38;
    font-size: 11px;
}

.certificate p {
    font-size: 10px;
    margin: 5px 0;
}

.certificate-photo {
    display: block;
    width: 100%;
    max-width: 180px;
    max-height: 160px;
    object-fit: contain;
    margin-top: 10px;
    background: white;
    border: 1px solid #e5dac9;
}

/* FOOTER */
.footer {
    background: #e8dfd0;
    color: #806b4e;
    padding: 14px;
    text-align: center;
    font-size: 10px;
    letter-spacing: 3px;
    border-top: 1px solid #c6b79f;
}

@media(max-width: 700px) {
    body {
        padding: 10px;
    }

    .header {
        flex-direction: column;
        text-align: center;
        padding: 28px;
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
        gap: 0;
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
    .contact,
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

        <?php if (!empty($fotoBeige)): ?>
            <img src="<?= escBeige($fotoBeige) ?>"
                 class="profile-photo"
                 alt="Foto Profil">
        <?php endif; ?>

        <div class="header-info">
            <h1><?= escBeige($cv['nama_lengkap'] ?? '') ?></h1>

            <div class="judul">
                <?= escBeige($cv['judul_cv'] ?? 'Curriculum Vitae') ?>
            </div>
        </div>

    </header>

    <!-- KONTAK -->
    <div class="contact">

        <?php
        $kontakBeige = [
            'Email' => $cv['email_cv'] ?? '',
            'Nomor HP' => $cv['nomor_hp'] ?? '',
            'Alamat' => $cv['alamat'] ?? '',
            'Kota' => $cv['kota'] ?? '',
            'LinkedIn' => $cv['linkedin'] ?? '',
            'Portofolio' => $cv['portofolio'] ?? ''
        ];
        ?>

        <?php foreach ($kontakBeige as $label => $nilai): ?>
            <?php if (!empty($nilai)): ?>
                <div class="contact-item">
                    <strong><?= escBeige($label) ?></strong>
                    <?= escBeige($nilai) ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

    </div>

    <main class="content">

        <!-- KOLOM KIRI -->
        <div class="left-column">

            <!-- PROFIL -->
            <?php if (!empty($cv['profil_singkat'])): ?>
            <section class="section">
                <h2>Profil</h2>
                <p><?= escBeige($cv['profil_singkat']) ?></p>
            </section>
            <?php endif; ?>

            <!-- KETERAMPILAN -->
            <?php if (!empty($keterampilan)): ?>
            <section class="section">
                <h2>Keahlian</h2>

                <?php foreach ($keterampilan as $item): ?>
                <div class="skill-item">

                    <span class="skill-name">
                        <?= escBeige($item['nama_keterampilan'] ?? '') ?>
                    </span>

                    <?php if (!empty($item['jenis_keterampilan'])): ?>
                        <span class="skill-type">
                            <?= escBeige($item['jenis_keterampilan']) ?>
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

                    <h3><?= escBeige($item['nama_institusi'] ?? '') ?></h3>

                    <div class="subtitle">
                        <?= escBeige($item['jenjang'] ?? '') ?>
                        <?= !empty($item['jurusan']) ? ' - ' . escBeige($item['jurusan']) : '' ?>
                    </div>

                    <div class="date">
                        <?= escBeige($item['tahun_masuk'] ?? '') ?>
                        -
                        <?= escBeige($item['tahun_selesai'] ?? '') ?>
                    </div>

                    <?php if (isset($item['ipk']) && $item['ipk'] !== '' && $item['ipk'] !== null): ?>
                        <p class="description">IPK: <?= escBeige($item['ipk']) ?></p>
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

                    <strong><?= escBeige($item['nama_sertifikat'] ?? '') ?></strong>

                    <?php if (!empty($item['penerbit'])): ?>
                        <p>Penerbit: <?= escBeige($item['penerbit']) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($item['tahun'])): ?>
                        <p>Tahun: <?= escBeige($item['tahun']) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($item['foto_sertifikat'])): ?>
                        <img src="<?= escBeige($item['foto_sertifikat']) ?>"
                             class="certificate-photo"
                             alt="Foto Sertifikat">
                    <?php endif; ?>

                </div>
                <?php endforeach; ?>

            </section>
            <?php endif; ?>

        </div>

        <!-- KOLOM KANAN -->
        <div class="right-column">

            <!-- PENGALAMAN KERJA -->
            <?php if (!empty($pengalaman)): ?>
            <section class="section">
                <h2>Pengalaman Kerja</h2>

                <?php foreach ($pengalaman as $item): ?>
                <div class="item">

                    <h3><?= escBeige($item['posisi'] ?? '') ?></h3>

                    <div class="subtitle">
                        <?= escBeige($item['nama_perusahaan'] ?? '') ?>
                    </div>

                    <div class="date">
                        <?= escBeige(tanggalBeige($item['tanggal_mulai'] ?? '')) ?>
                        -
                        <?= escBeige(tanggalBeige($item['tanggal_selesai'] ?? '')) ?>
                    </div>

                    <?php if (!empty($item['lokasi'])): ?>
                        <p class="description">Lokasi: <?= escBeige($item['lokasi']) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($item['deskripsi'])): ?>
                        <p class="description"><?= escBeige($item['deskripsi']) ?></p>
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

                    <h3><?= escBeige($item['nama_organisasi'] ?? '') ?></h3>

                    <div class="subtitle">
                        <?= escBeige($item['jabatan'] ?? '') ?>
                    </div>

                    <div class="date">
                        <?= escBeige(tanggalBeige($item['tanggal_mulai'] ?? '')) ?>
                        -
                        <?= escBeige(tanggalBeige($item['tanggal_selesai'] ?? '')) ?>
                    </div>

                    <?php if (!empty($item['deskripsi'])): ?>
                        <p class="description"><?= escBeige($item['deskripsi']) ?></p>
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

                    <h3><?= escBeige($item['nama_proyek'] ?? '') ?></h3>

                    <?php if (!empty($item['peran'])): ?>
                        <div class="subtitle">
                            Peran: <?= escBeige($item['peran']) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($item['deskripsi'])): ?>
                        <p class="description"><?= escBeige($item['deskripsi']) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($item['teknologi'])): ?>
                        <p class="description">
                            <strong>Teknologi:</strong>
                            <?= escBeige(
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
