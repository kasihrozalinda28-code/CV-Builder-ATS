
<?php
// TEMPLATE CV CREATIVE PURPLE

if (!isset($cv) || !is_array($cv)) {
    die("Data CV tidak ditemukan.");
}

$pendidikan = $pendidikan ?? [];
$pengalaman = $pengalaman ?? [];
$organisasi = $organisasi ?? [];
$keterampilan = $keterampilan ?? [];
$sertifikat = $sertifikat ?? [];
$proyek = $proyek ?? [];

function escPurple($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function tanggalPurple($tanggal) {
    if (empty($tanggal)) {
        return '';
    }

    $waktu = strtotime($tanggal);
    return $waktu ? date('M Y', $waktu) : $tanggal;
}

$fotoPurple = $foto_url ?? '';

if (!$fotoPurple && !empty($cv['foto'])) {
    $fotoPurple = 'uploads/' . basename($cv['foto']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>CV Creative Purple - <?= escPurple($cv['nama_lengkap'] ?? '') ?></title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px;
    background: #f0edf7;
    font-family: Arial, Helvetica, sans-serif;
    color: #342b45;
    line-height: 1.6;
}

.cv-container {
    max-width: 950px;
    min-height: 1100px;
    margin: auto;
    background: #fff;
    box-shadow: 0 6px 25px rgba(57, 35, 85, .13);
    overflow: hidden;
}

/* HEADER */
.header {
    background: linear-gradient(125deg, #49236f, #7546a5);
    color: #fff;
    padding: 45px 48px;
    position: relative;
    display: flex;
    align-items: center;
    gap: 28px;
}

.header::after {
    content: "";
    position: absolute;
    width: 210px;
    height: 210px;
    border: 35px solid rgba(255,255,255,.08);
    border-radius: 50%;
    right: -65px;
    top: -85px;
}

.profile-photo {
    width: 135px;
    height: 145px;
    object-fit: cover;
    border-radius: 50%;
    border: 5px solid #e8d8ff;
    position: relative;
    z-index: 1;
}

.header-info {
    position: relative;
    z-index: 1;
    min-width: 0;
}

.header h1 {
    font-size: 29px;
    line-height: 1.3;
    margin: 0 0 10px;
    letter-spacing: .5px;
    overflow-wrap: anywhere;
}

.header .judul {
    display: inline-block;
    padding: 7px 14px;
    background: rgba(255,255,255,.17);
    border: 1px solid rgba(255,255,255,.35);
    border-radius: 20px;
    color: #f0e3ff;
    font-size: 12px;
}

/* KONTAK */
.contact-area {
    padding: 22px 42px;
    background: #f6f1fc;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
}

.contact-card {
    background: white;
    border: 1px solid #e9def5;
    border-radius: 8px;
    padding: 12px;
    min-width: 0;
}

.contact-card strong {
    display: block;
    color: #7546a5;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 4px;
}

.contact-card span {
    font-size: 11px;
    overflow-wrap: anywhere;
}

/* KONTEN */
.content {
    padding: 35px 42px;
}

.section {
    margin-bottom: 30px;
}

.section-heading {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 17px;
}

.section-number {
    width: 32px;
    height: 32px;
    flex-shrink: 0;
    border-radius: 9px;
    background: #7546a5;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: bold;
}

.section-heading h2 {
    color: #49236f;
    font-size: 15px;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin: 0;
    flex: 1;
    border-bottom: 2px solid #e6d6f6;
    padding-bottom: 8px;
}

.section > p {
    color: #62566f;
    font-size: 12px;
    line-height: 1.9;
    white-space: pre-line;
    overflow-wrap: anywhere;
    margin: 0 0 0 44px;
}

/* ITEM */
.item {
    margin: 0 0 18px 44px;
    padding: 14px 17px;
    background: #faf8fd;
    border-radius: 8px;
    border-left: 4px solid #a77bd0;
    break-inside: avoid;
}

.item h3 {
    color: #49236f;
    font-size: 13px;
    margin: 0 0 5px;
}

.subtitle {
    color: #795a9a;
    font-size: 11px;
    font-weight: bold;
}

.date {
    display: inline-block;
    color: #fff;
    background: #8b62b4;
    border-radius: 12px;
    padding: 3px 9px;
    font-size: 10px;
    margin: 7px 0;
}

.description {
    color: #62566f;
    font-size: 11px;
    line-height: 1.8;
    white-space: pre-line;
    overflow-wrap: anywhere;
    margin: 5px 0;
}

/* KETERAMPILAN */
.skills {
    margin-left: 44px;
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
}

.skill {
    background: #eee4f8;
    color: #58347b;
    border: 1px solid #d9c5ed;
    border-radius: 20px;
    padding: 7px 13px;
    font-size: 11px;
}

.skill-type {
    color: #8965a9;
    font-size: 10px;
    margin-left: 3px;
}

/* SERTIFIKAT */
.certificate-list {
    margin-left: 44px;
}

.certificate {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    background: #faf8fd;
    border: 1px solid #e9def5;
    border-radius: 8px;
    padding: 13px;
    margin-bottom: 13px;
    break-inside: avoid;
}

.certificate-info {
    flex: 1;
    min-width: 0;
}

.certificate strong {
    display: block;
    color: #49236f;
    font-size: 12px;
}

.certificate p {
    color: #62566f;
    font-size: 11px;
    margin: 5px 0;
}

.certificate-photo {
    width: 115px;
    max-height: 130px;
    object-fit: contain;
    background: white;
    border: 1px solid #e2d8eb;
    border-radius: 5px;
}

/* FOOTER */
.footer {
    padding: 15px 42px;
    background: #49236f;
    color: #e8d8ff;
    text-align: center;
    font-size: 10px;
    letter-spacing: 2px;
}

@media(max-width: 650px) {
    body {
        padding: 10px;
    }

    .header {
        flex-direction: column;
        text-align: center;
        padding: 30px 20px;
    }

    .header h1 {
        font-size: 23px;
    }

    .contact-area {
        padding: 18px;
        grid-template-columns: 1fr 1fr;
    }

    .content {
        padding: 25px 18px;
    }

    .item,
    .section > p,
    .skills,
    .certificate-list {
        margin-left: 0;
    }

    .certificate {
        flex-direction: column;
    }

    .certificate-photo {
        width: 150px;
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
    .footer,
    .section-number,
    .date {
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

        <?php if (!empty($fotoPurple)): ?>
            <img src="<?= escPurple($fotoPurple) ?>"
                 class="profile-photo"
                 alt="Foto Profil">
        <?php endif; ?>

        <div class="header-info">
            <h1><?= escPurple($cv['nama_lengkap'] ?? '') ?></h1>

            <div class="judul">
                <?= escPurple($cv['judul_cv'] ?? 'Curriculum Vitae') ?>
            </div>
        </div>

    </header>

    <!-- KONTAK -->
    <div class="contact-area">

        <?php
        $kontakPurple = [
            'Email' => $cv['email_cv'] ?? '',
            'Nomor HP' => $cv['nomor_hp'] ?? '',
            'Alamat' => $cv['alamat'] ?? '',
            'Kota' => $cv['kota'] ?? '',
            'LinkedIn' => $cv['linkedin'] ?? '',
            'Portofolio' => $cv['portofolio'] ?? ''
        ];
        ?>

        <?php foreach ($kontakPurple as $label => $nilai): ?>
            <?php if (!empty($nilai)): ?>
                <div class="contact-card">
                    <strong><?= escPurple($label) ?></strong>
                    <span><?= escPurple($nilai) ?></span>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

    </div>

    <main class="content">

        <!-- PROFIL -->
        <?php if (!empty($cv['profil_singkat'])): ?>
        <section class="section">
            <div class="section-heading">
                <span class="section-number">01</span>
                <h2>Tentang Saya</h2>
            </div>

            <p><?= escPurple($cv['profil_singkat']) ?></p>
        </section>
        <?php endif; ?>

        <!-- PENDIDIKAN -->
        <?php if (!empty($pendidikan)): ?>
        <section class="section">
            <div class="section-heading">
                <span class="section-number">02</span>
                <h2>Pendidikan</h2>
            </div>

            <?php foreach ($pendidikan as $item): ?>
            <div class="item">

                <h3><?= escPurple($item['nama_institusi'] ?? '') ?></h3>

                <div class="subtitle">
                    <?= escPurple($item['jenjang'] ?? '') ?>
                    <?= !empty($item['jurusan']) ? ' - ' . escPurple($item['jurusan']) : '' ?>
                </div>

                <div class="date">
                    <?= escPurple($item['tahun_masuk'] ?? '') ?>
                    -
                    <?= escPurple($item['tahun_selesai'] ?? '') ?>
                </div>

                <?php if (isset($item['ipk']) && $item['ipk'] !== '' && $item['ipk'] !== null): ?>
                    <p class="description">IPK: <?= escPurple($item['ipk']) ?></p>
                <?php endif; ?>

            </div>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>

        <!-- PENGALAMAN -->
        <?php if (!empty($pengalaman)): ?>
        <section class="section">
            <div class="section-heading">
                <span class="section-number">03</span>
                <h2>Pengalaman Kerja</h2>
            </div>

            <?php foreach ($pengalaman as $item): ?>
            <div class="item">

                <h3><?= escPurple($item['posisi'] ?? '') ?></h3>

                <div class="subtitle">
                    <?= escPurple($item['nama_perusahaan'] ?? '') ?>
                </div>

                <div class="date">
                    <?= escPurple(tanggalPurple($item['tanggal_mulai'] ?? '')) ?>
                    -
                    <?= escPurple(tanggalPurple($item['tanggal_selesai'] ?? '')) ?>
                </div>

                <?php if (!empty($item['lokasi'])): ?>
                    <p class="description">Lokasi: <?= escPurple($item['lokasi']) ?></p>
                <?php endif; ?>

                <?php if (!empty($item['deskripsi'])): ?>
                    <p class="description"><?= escPurple($item['deskripsi']) ?></p>
                <?php endif; ?>

            </div>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>

        <!-- ORGANISASI -->
        <?php if (!empty($organisasi)): ?>
        <section class="section">
            <div class="section-heading">
                <span class="section-number">04</span>
                <h2>Organisasi</h2>
            </div>

            <?php foreach ($organisasi as $item): ?>
            <div class="item">

                <h3><?= escPurple($item['nama_organisasi'] ?? '') ?></h3>

                <div class="subtitle">
                    <?= escPurple($item['jabatan'] ?? '') ?>
                </div>

                <div class="date">
                    <?= escPurple(tanggalPurple($item['tanggal_mulai'] ?? '')) ?>
                    -
                    <?= escPurple(tanggalPurple($item['tanggal_selesai'] ?? '')) ?>
                </div>

                <?php if (!empty($item['deskripsi'])): ?>
                    <p class="description"><?= escPurple($item['deskripsi']) ?></p>
                <?php endif; ?>

            </div>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>

        <!-- KETERAMPILAN -->
        <?php if (!empty($keterampilan)): ?>
        <section class="section">
            <div class="section-heading">
                <span class="section-number">05</span>
                <h2>Keterampilan</h2>
            </div>

            <div class="skills">
                <?php foreach ($keterampilan as $item): ?>
                    <span class="skill">
                        <?= escPurple($item['nama_keterampilan'] ?? '') ?>

                        <?php if (!empty($item['jenis_keterampilan'])): ?>
                            <span class="skill-type">
                                (<?= escPurple($item['jenis_keterampilan']) ?>)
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
            <div class="section-heading">
                <span class="section-number">06</span>
                <h2>Sertifikat</h2>
            </div>

            <div class="certificate-list">
                <?php foreach ($sertifikat as $item): ?>
                <div class="certificate">

                    <div class="certificate-info">
                        <strong><?= escPurple($item['nama_sertifikat'] ?? '') ?></strong>

                        <?php if (!empty($item['penerbit'])): ?>
                            <p>Penerbit: <?= escPurple($item['penerbit']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($item['tahun'])): ?>
                            <p>Tahun: <?= escPurple($item['tahun']) ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($item['foto_sertifikat'])): ?>
                        <img src="<?= escPurple($item['foto_sertifikat']) ?>"
                             class="certificate-photo"
                             alt="Foto Sertifikat">
                    <?php endif; ?>

                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- PROYEK -->
        <?php if (!empty($proyek)): ?>
        <section class="section">
            <div class="section-heading">
                <span class="section-number">07</span>
                <h2>Proyek</h2>
            </div>

            <?php foreach ($proyek as $item): ?>
            <div class="item">

                <h3><?= escPurple($item['nama_proyek'] ?? '') ?></h3>

                <?php if (!empty($item['peran'])): ?>
                    <div class="subtitle">
                        Peran: <?= escPurple($item['peran']) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($item['deskripsi'])): ?>
                    <p class="description"><?= escPurple($item['deskripsi']) ?></p>
                <?php endif; ?>

                <?php if (!empty($item['teknologi'])): ?>
                    <p class="description">
                        <strong>Teknologi:</strong>
                        <?= escPurple(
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

    <footer class="footer">
        CURRICULUM VITAE
    </footer>

</div>

</body>
</html>
