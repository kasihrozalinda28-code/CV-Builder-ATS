
<?php
// TEMPLATE CV MINIMALIST ATS

if (!isset($cv) || !is_array($cv)) {
    die("Data CV tidak ditemukan.");
}

$pendidikan = $pendidikan ?? [];
$pengalaman = $pengalaman ?? [];
$organisasi = $organisasi ?? [];
$keterampilan = $keterampilan ?? [];
$sertifikat = $sertifikat ?? [];
$proyek = $proyek ?? [];

function escMinimalist($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function tanggalMinimalist($tanggal) {
    if (empty($tanggal)) {
        return '';
    }

    $waktu = strtotime($tanggal);

    return $waktu ? date('M Y', $waktu) : $tanggal;
}

// Foto profil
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

<title>CV - <?= escMinimalist($cv['nama_lengkap'] ?? '') ?></title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px;
    background: #e9edf2;
    font-family: Arial, Helvetica, sans-serif;
    color: #222;
    line-height: 1.55;
}

.cv-container {
    width: 100%;
    max-width: 850px;
    min-height: 1100px;
    margin: auto;
    padding: 55px 65px;
    background: #fff;
    box-shadow: 0 3px 15px rgba(0,0,0,.10);
}

/* HEADER */
.header {
    display: flex;
    align-items: center;
    gap: 25px;
    padding-bottom: 25px;
    border-bottom: 3px solid #222;
}

.profile-photo {
    width: 115px;
    height: 125px;
    object-fit: cover;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.header-info {
    flex: 1;
    min-width: 0;
}

.header h1 {
    margin: 0 0 5px;
    font-size: 29px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    overflow-wrap: anywhere;
}

.cv-title {
    margin-bottom: 12px;
    color: #555;
    font-size: 13px;
    letter-spacing: 2px;
    text-transform: uppercase;
}

.contact {
    color: #555;
    font-size: 11px;
    line-height: 1.9;
    overflow-wrap: anywhere;
}

.contact span {
    display: inline-block;
    margin-right: 12px;
}

/* SECTION */
.section {
    margin-top: 25px;
    break-inside: auto;
}

.section h2 {
    margin: 0 0 13px;
    padding-bottom: 7px;
    border-bottom: 1.5px solid #333;
    color: #222;
    font-size: 15px;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
}

.section p {
    margin: 5px 0;
    font-size: 12px;
}

/* ITEM */
.item {
    margin-bottom: 17px;
    break-inside: avoid;
}

.item h3 {
    margin: 0;
    font-size: 13px;
    font-weight: 700;
}

.subtitle {
    margin-top: 3px;
    color: #444;
    font-size: 12px;
    font-weight: 600;
}

.date {
    margin-top: 3px;
    color: #777;
    font-size: 11px;
}

.description {
    margin-top: 6px;
    color: #444;
    font-size: 12px;
    white-space: pre-line;
}

/* SKILLS */
.skills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.skill {
    display: inline-block;
    padding: 5px 10px;
    border: 1px solid #888;
    border-radius: 3px;
    color: #333;
    font-size: 11px;
}

/* FOTO SERTIFIKAT */
.certificate-photo {
    display: block;
    width: 100%;
    max-width: 350px;
    height: auto;
    max-height: 450px;
    margin-top: 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    object-fit: contain;
}

/* PRINT */
@page {
    size: A4;
    margin: 15mm;
}

@media print {
    body {
        padding: 0;
        background: white;
    }

    .cv-container {
        max-width: 100%;
        min-height: auto;
        padding: 0;
        box-shadow: none;
    }

    .section {
        break-inside: auto;
    }

    .item {
        break-inside: avoid;
    }

    .certificate-photo {
        max-width: 300px;
        max-height: 400px;
        break-inside: avoid;
    }
}

/* RESPONSIVE */
@media(max-width: 600px) {
    body {
        padding: 10px;
    }

    .cv-container {
        padding: 25px 20px;
    }

    .header {
        align-items: flex-start;
        gap: 15px;
    }

    .profile-photo {
        width: 85px;
        height: 100px;
    }

    .header h1 {
        font-size: 20px;
    }

    .cv-title {
        font-size: 10px;
    }

    .certificate-photo {
        max-width: 100%;
    }
}
</style>
</head>

<body>

<div class="cv-container">

    <!-- IDENTITAS PENGGUNA -->
    <header class="header">

        <?php if (!empty($fotoUrl)): ?>
            <img
                src="<?= escMinimalist($fotoUrl) ?>"
                class="profile-photo"
                alt="Foto Profil"
            >
        <?php endif; ?>

        <div class="header-info">

            <h1>
                <?= escMinimalist($cv['nama_lengkap'] ?? '') ?>
            </h1>

            <div class="cv-title">
                Curriculum Vitae
            </div>

            <div class="contact">

                <?php if (!empty($cv['email_cv'])): ?>
                    <span><?= escMinimalist($cv['email_cv']) ?></span>
                <?php endif; ?>

                <?php if (!empty($cv['nomor_hp'])): ?>
                    <span><?= escMinimalist($cv['nomor_hp']) ?></span>
                <?php endif; ?>

                <?php if (!empty($cv['alamat'])): ?>
                    <br>
                    <?= escMinimalist($cv['alamat']) ?>
                <?php endif; ?>

                <?php if (!empty($cv['kota'])): ?>
                    <span><?= escMinimalist($cv['kota']) ?></span>
                <?php endif; ?>

                <?php if (!empty($cv['linkedin'])): ?>
                    <br>
                    LinkedIn: <?= escMinimalist($cv['linkedin']) ?>
                <?php endif; ?>

                <?php if (!empty($cv['portofolio'])): ?>
                    <br>
                    Portofolio: <?= escMinimalist($cv['portofolio']) ?>
                <?php endif; ?>

            </div>
        </div>

    </header>

    <!-- PROFIL SINGKAT -->
    <?php if (!empty($cv['profil_singkat'])): ?>
    <section class="section">

        <h2>Profil Singkat</h2>

        <p>
            <?= nl2br(escMinimalist($cv['profil_singkat'])) ?>
        </p>

    </section>
    <?php endif; ?>

    <!-- PENDIDIKAN -->
    <?php if (!empty($pendidikan)): ?>
    <section class="section">

        <h2>Pendidikan</h2>

        <?php foreach ($pendidikan as $item): ?>
        <div class="item">

            <h3>
                <?= escMinimalist($item['nama_institusi'] ?? '') ?>
            </h3>

            <div class="subtitle">
                <?= escMinimalist($item['jenjang'] ?? '') ?>

                <?php if (!empty($item['jurusan'])): ?>
                    - <?= escMinimalist($item['jurusan']) ?>
                <?php endif; ?>
            </div>

            <div class="date">
                <?= escMinimalist($item['tahun_masuk'] ?? '') ?>

                <?php if (!empty($item['tahun_selesai'])): ?>
                    - <?= escMinimalist($item['tahun_selesai']) ?>
                <?php endif; ?>
            </div>

            <?php if (!empty($item['ipk'])): ?>
                <p>IPK: <?= escMinimalist($item['ipk']) ?></p>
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
                <?= escMinimalist($item['posisi'] ?? '') ?>
            </h3>

            <div class="subtitle">
                <?= escMinimalist($item['nama_perusahaan'] ?? '') ?>
            </div>

            <div class="date">
                <?= tanggalMinimalist($item['tanggal_mulai'] ?? '') ?>

                <?php if (!empty($item['tanggal_selesai'])): ?>
                    - <?= tanggalMinimalist($item['tanggal_selesai']) ?>
                <?php endif; ?>
            </div>

            <?php if (!empty($item['lokasi'])): ?>
                <p><?= escMinimalist($item['lokasi']) ?></p>
            <?php endif; ?>

            <?php if (!empty($item['deskripsi'])): ?>
                <div class="description">
                    <?= nl2br(escMinimalist($item['deskripsi'])) ?>
                </div>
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
                <?= escMinimalist($item['nama_organisasi'] ?? '') ?>
            </h3>

            <div class="subtitle">
                <?= escMinimalist($item['jabatan'] ?? '') ?>
            </div>

            <div class="date">
                <?= tanggalMinimalist($item['tanggal_mulai'] ?? '') ?>

                <?php if (!empty($item['tanggal_selesai'])): ?>
                    - <?= tanggalMinimalist($item['tanggal_selesai']) ?>
                <?php endif; ?>
            </div>

            <?php if (!empty($item['deskripsi'])): ?>
                <div class="description">
                    <?= nl2br(escMinimalist($item['deskripsi'])) ?>
                </div>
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

                    <?= escMinimalist($item['nama_keterampilan'] ?? '') ?>

                    <?php if (!empty($item['jenis_keterampilan'])): ?>
                        (<?= escMinimalist($item['jenis_keterampilan']) ?>)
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
        <div class="item">

            <h3>
                <?= escMinimalist($item['nama_sertifikat'] ?? '') ?>
            </h3>

            <?php if (!empty($item['penerbit'])): ?>
                <div class="subtitle">
                    <?= escMinimalist($item['penerbit']) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($item['tahun'])): ?>
                <div class="date">
                    Tahun: <?= escMinimalist($item['tahun']) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($item['foto_sertifikat'])): ?>
                <img
                    src="<?= escMinimalist($item['foto_sertifikat']) ?>"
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
                <?= escMinimalist($item['nama_proyek'] ?? '') ?>
            </h3>

            <?php if (!empty($item['peran'])): ?>
                <div class="subtitle">
                    Peran: <?= escMinimalist($item['peran']) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($item['deskripsi'])): ?>
                <div class="description">
                    <?= nl2br(escMinimalist($item['deskripsi'])) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($item['teknologi'])): ?>
                <p>
                    Teknologi:
                    <?= escMinimalist(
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
