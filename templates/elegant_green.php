
<?php
// TEMPLATE CV ELEGANT GREEN

if (!isset($cv) || !is_array($cv)) {
    die("Data CV tidak ditemukan.");
}

$pendidikan = $pendidikan ?? [];
$pengalaman = $pengalaman ?? [];
$organisasi = $organisasi ?? [];
$keterampilan = $keterampilan ?? [];
$sertifikat = $sertifikat ?? [];
$proyek = $proyek ?? [];

function escGreen($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function tanggalGreen($tanggal) {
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

<title>CV - <?= escGreen($cv['nama_lengkap'] ?? '') ?></title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px;
    background: #edf1ed;
    font-family: Georgia, 'Times New Roman', serif;
    color: #34463a;
    line-height: 1.6;
}

.cv-container {
    width: 100%;
    max-width: 850px;
    min-height: 1100px;
    margin: auto;
    padding: 55px 65px;
    background: #fff;
    border-top: 12px solid #52765d;
    box-shadow: 0 4px 18px rgba(0,0,0,.10);
}

.header {
    display: flex;
    align-items: center;
    gap: 25px;
    padding-bottom: 28px;
    border-bottom: 1px solid #bdcbbf;
}

.profile-photo {
    width: 115px;
    height: 135px;
    object-fit: cover;
    border-radius: 8px;
    border: 3px solid #d7e3d8;
}

.header-info {
    flex: 1;
    min-width: 0;
}

.header h1 {
    color: #315b3e;
    font-size: 30px;
    margin: 0 0 8px;
    letter-spacing: 1px;
    overflow-wrap: anywhere;
}

.cv-title {
    font-family: Arial, sans-serif;
    font-size: 11px;
    color: #52765d;
    margin-bottom: 8px;
    text-transform: uppercase;
    letter-spacing: 2px;
}

.contact {
    font-family: Arial, sans-serif;
    font-size: 11px;
    color: #68766b;
    line-height: 1.9;
    overflow-wrap: anywhere;
}

.section {
    margin-top: 27px;
}

.section h2 {
    color: #426b4c;
    font-size: 16px;
    text-transform: uppercase;
    letter-spacing: 2px;
    border-bottom: 2px solid #9bb69e;
    padding-bottom: 7px;
    margin-bottom: 15px;
}

.section p {
    font-size: 13px;
    margin: 5px 0;
}

.item {
    margin-bottom: 18px;
    break-inside: avoid;
}

.item h3 {
    color: #315b3e;
    font-size: 15px;
    margin: 0;
}

.subtitle {
    font-family: Arial, sans-serif;
    font-size: 12px;
    font-weight: bold;
    color: #647968;
    margin-top: 3px;
}

.date {
    font-family: Arial, sans-serif;
    font-size: 11px;
    color: #829083;
    margin-top: 3px;
}

.description {
    font-family: Arial, sans-serif;
    font-size: 12px;
    line-height: 1.7;
    margin-top: 7px;
    white-space: pre-line;
    overflow-wrap: anywhere;
}

.skills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.skill {
    font-family: Arial, sans-serif;
    background: #edf4ed;
    border: 1px solid #c7d8c8;
    color: #426b4c;
    border-radius: 20px;
    padding: 6px 12px;
    font-size: 11px;
}

/* FOTO SERTIFIKAT */
.certificate-item {
    margin-bottom: 20px;
    break-inside: avoid;
}

.certificate-photo {
    display: block;
    width: 100%;
    max-width: 350px;
    max-height: 450px;
    height: auto;
    margin-top: 12px;
    border: 1px solid #c7d8c8;
    border-radius: 6px;
    padding: 4px;
    background: #ffffff;
    object-fit: contain;
}

/* RESPONSIVE */
@media(max-width: 600px) {
    body {
        padding: 10px;
    }

    .cv-container {
        padding: 25px;
    }

    .header {
        align-items: flex-start;
        flex-direction: column;
    }

    .header h1 {
        font-size: 24px;
    }

    .certificate-photo {
        max-width: 100%;
    }
}

/* CETAK CV */
@page {
    size: A4;
    margin: 15mm;
}

@media print {
    body {
        padding: 0;
        background: white;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .cv-container {
        box-shadow: none;
        max-width: 100%;
        min-height: auto;
        padding: 0;
        border-top: 8px solid #52765d;
    }

    .section,
    .item,
    .certificate-item {
        break-inside: avoid;
    }

    .certificate-photo {
        max-width: 300px;
        max-height: 400px;
    }
}
</style>
</head>

<body>

<div class="cv-container">

    <!-- IDENTITAS -->
    <header class="header">

        <?php if (!empty($fotoUrl)): ?>
            <img
                src="<?= escGreen($fotoUrl) ?>"
                class="profile-photo"
                alt="Foto Profil"
            >
        <?php endif; ?>

        <div class="header-info">

            <h1>
                <?= escGreen($cv['nama_lengkap'] ?? '') ?>
            </h1>

            <div class="cv-title">
                <?= escGreen($cv['judul_cv'] ?? 'Curriculum Vitae') ?>
            </div>

            <div class="contact">

                <?php if (!empty($cv['email_cv'])): ?>
                    <?= escGreen($cv['email_cv']) ?>
                <?php endif; ?>

                <?php if (!empty($cv['nomor_hp'])): ?>
                    | <?= escGreen($cv['nomor_hp']) ?>
                <?php endif; ?>

                <?php if (!empty($cv['alamat'])): ?>
                    <br><?= escGreen($cv['alamat']) ?>
                <?php endif; ?>

                <?php if (!empty($cv['kota'])): ?>
                    | <?= escGreen($cv['kota']) ?>
                <?php endif; ?>

                <?php if (!empty($cv['linkedin'])): ?>
                    <br>LinkedIn: <?= escGreen($cv['linkedin']) ?>
                <?php endif; ?>

                <?php if (!empty($cv['portofolio'])): ?>
                    <br>Portofolio: <?= escGreen($cv['portofolio']) ?>
                <?php endif; ?>

            </div>
        </div>

    </header>

    <!-- PROFIL -->
    <?php if (!empty($cv['profil_singkat'])): ?>
    <section class="section">

        <h2>Profil Singkat</h2>

        <p>
            <?= nl2br(escGreen($cv['profil_singkat'])) ?>
        </p>

    </section>
    <?php endif; ?>

    <!-- PENDIDIKAN -->
    <?php if (!empty($pendidikan)): ?>
    <section class="section">

        <h2>Riwayat Pendidikan</h2>

        <?php foreach ($pendidikan as $item): ?>
        <div class="item">

            <h3>
                <?= escGreen($item['nama_institusi'] ?? '') ?>
            </h3>

            <div class="subtitle">
                <?= escGreen($item['jenjang'] ?? '') ?>

                <?php if (!empty($item['jurusan'])): ?>
                    - <?= escGreen($item['jurusan']) ?>
                <?php endif; ?>
            </div>

            <div class="date">
                <?= escGreen($item['tahun_masuk'] ?? '') ?>

                <?php if (!empty($item['tahun_selesai'])): ?>
                    - <?= escGreen($item['tahun_selesai']) ?>
                <?php endif; ?>
            </div>

            <?php if (isset($item['ipk']) && $item['ipk'] !== '' && $item['ipk'] !== null): ?>
                <p>IPK: <?= escGreen($item['ipk']) ?></p>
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

            <h3>
                <?= escGreen($item['posisi'] ?? '') ?>
            </h3>

            <div class="subtitle">
                <?= escGreen($item['nama_perusahaan'] ?? '') ?>
            </div>

            <div class="date">
                <?= escGreen(tanggalGreen($item['tanggal_mulai'] ?? '')) ?>

                <?php if (!empty($item['tanggal_selesai'])): ?>
                    - <?= escGreen(tanggalGreen($item['tanggal_selesai'])) ?>
                <?php endif; ?>
            </div>

            <?php if (!empty($item['lokasi'])): ?>
                <p><?= escGreen($item['lokasi']) ?></p>
            <?php endif; ?>

            <?php if (!empty($item['deskripsi'])): ?>
                <p class="description">
                    <?= nl2br(escGreen($item['deskripsi'])) ?>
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

            <h3>
                <?= escGreen($item['nama_organisasi'] ?? '') ?>
            </h3>

            <div class="subtitle">
                <?= escGreen($item['jabatan'] ?? '') ?>
            </div>

            <div class="date">
                <?= escGreen(tanggalGreen($item['tanggal_mulai'] ?? '')) ?>

                <?php if (!empty($item['tanggal_selesai'])): ?>
                    - <?= escGreen(tanggalGreen($item['tanggal_selesai'])) ?>
                <?php endif; ?>
            </div>

            <?php if (!empty($item['deskripsi'])): ?>
                <p class="description">
                    <?= nl2br(escGreen($item['deskripsi'])) ?>
                </p>
            <?php endif; ?>

        </div>
        <?php endforeach; ?>

    </section>
    <?php endif; ?>

    <!-- KETERAMPILAN -->
    <?php if (!empty($keterampilan)): ?>
    <section class="section">

        <h2>Keahlian</h2>

        <div class="skills">

            <?php foreach ($keterampilan as $item): ?>
                <span class="skill">

                    <?= escGreen($item['nama_keterampilan'] ?? '') ?>

                    <?php if (!empty($item['jenis_keterampilan'])): ?>
                        (<?= escGreen($item['jenis_keterampilan']) ?>)
                    <?php endif; ?>

                </span>
            <?php endforeach; ?>

        </div>

    </section>
    <?php endif; ?>

    <!-- SERTIFIKAT DENGAN FOTO -->
    <?php if (!empty($sertifikat)): ?>
    <section class="section">

        <h2>Sertifikat</h2>

        <?php foreach ($sertifikat as $item): ?>
        <div class="certificate-item">

            <h3>
                <?= escGreen($item['nama_sertifikat'] ?? '') ?>
            </h3>

            <?php if (!empty($item['penerbit'])): ?>
                <div class="subtitle">
                    Penerbit: <?= escGreen($item['penerbit']) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($item['tahun'])): ?>
                <div class="date">
                    Tahun: <?= escGreen($item['tahun']) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($item['foto_sertifikat'])): ?>
                <img
                    src="<?= escGreen($item['foto_sertifikat']) ?>"
                    class="certificate-photo"
                    alt="Foto Sertifikat"
                >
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

            <h3>
                <?= escGreen($item['nama_proyek'] ?? '') ?>
            </h3>

            <?php if (!empty($item['peran'])): ?>
                <div class="subtitle">
                    Peran: <?= escGreen($item['peran']) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($item['deskripsi'])): ?>
                <p class="description">
                    <?= nl2br(escGreen($item['deskripsi'])) ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($item['teknologi'])): ?>
                <p class="description">
                    Teknologi:

                    <?= escGreen(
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

</body>
</html>
